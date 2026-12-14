<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Services\CandidateService as CS;
use App\Services\Promotions;

/** Job seekers (candidates), Profile Spotlight, Pro requests and sponsored promotions. */
final class PeopleController extends Base
{
    /* ---------- Candidates ---------- */

    public function candidates(): void
    {
        $this->auth('candidates');
        $spot = $this->q('spotlight', ['none', 'pending_payment', 'active', 'paused', 'expired']);
        $state = $this->q('state', ['active', 'inactive', 'unverified', 'with_cv']);
        $q = $this->q('q');
        $w = ['1=1'];
        $p = [];
        if ($spot) {
            $w[] = 'spotlight_status = :sp';
            $p['sp'] = $spot;
        }
        $w[] = match ($state) {
            'active' => 'is_active = 1', 'inactive' => 'is_active = 0', 'unverified' => 'email_verified_at IS NULL', 'with_cv' => 'cv_path IS NOT NULL', default => '1=1',
        };
        if ($q !== '') {
            $w[] = '(name LIKE :q OR email LIKE :q2 OR phone LIKE :q3 OR headline LIKE :q4 OR city LIKE :q5 OR skills LIKE :q6)';
            foreach (['q', 'q2', 'q3', 'q4', 'q5', 'q6'] as $k) {
                $p[$k] = "%{$q}%";
            }
        }
        $where = implode(' AND ', $w);
        if (isset($_GET['export'])) {
            Audit::log('candidates.export');
            $this->csv('job-seekers-' . gmdate('Ymd') . '.csv', ['ID', 'Name', 'Email', 'Phone', 'Headline', 'City', 'Experience', 'Categories', 'Skills', 'Google', 'Verified', 'Spotlight', 'Spotlight until', 'Newsletter', 'Last login', 'Joined'],
                DB::all("SELECT id, name, email, phone, headline, city, experience_years, preferred_categories, skills, IF(google_sub IS NULL,'no','yes'), IF(email_verified_at IS NULL,'no','yes'), spotlight_status, spotlight_until, marketing_opt_in, last_login_at, created_at FROM candidates WHERE {$where} ORDER BY id DESC", $p));
        }
        $pg = $this->paginate("SELECT COUNT(*) FROM candidates WHERE {$where}", $p, 40);
        $rows = DB::all("SELECT c.*, (SELECT COUNT(*) FROM candidate_saved_jobs s WHERE s.candidate_id = c.id) saved_n, (SELECT COUNT(*) FROM candidate_applications a WHERE a.candidate_id = c.id) applied_n
            FROM candidates c WHERE {$where} ORDER BY c.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $stats = DB::one("SELECT COUNT(*) total, SUM(created_at > UTC_TIMESTAMP() - INTERVAL 7 DAY) week, SUM(google_sub IS NOT NULL) google, SUM(cv_path IS NOT NULL) cvs,
            SUM(spotlight_status = 'active' AND spotlight_until > UTC_TIMESTAMP()) spot, SUM(spotlight_status = 'pending_payment') spot_pending FROM candidates");
        $this->view('people/candidates', ['rows' => $rows, 'pg' => $pg, 'f' => compact('spot', 'state', 'q'), 'stats' => $stats], 'Job seekers');
    }

    public function candidate(array $p): void
    {
        $this->auth('candidates');
        $c = DB::one('SELECT * FROM candidates WHERE id = ?', [(int) $p['id']]);
        if (!$c) {
            abort(404);
        }
        $this->view('people/candidate', [
            'c' => $c,
            'saved' => CS::savedJobs((int) $c['id'], 20),
            'applied' => CS::appliedJobs((int) $c['id'], 20),
            'requests' => DB::all('SELECT * FROM pro_requests WHERE candidate_id = ? ORDER BY id DESC', [$c['id']]),
            'alerts' => DB::all('SELECT * FROM job_alerts WHERE candidate_id = ? OR email = ? ORDER BY id DESC', [$c['id'], $c['email']]),
            'payments' => DB::all("SELECT * FROM payments WHERE candidate_id = ? ORDER BY id DESC", [$c['id']]),
        ], $c['name']);
    }

    public function candidateAction(array $p): void
    {
        $this->auth('candidates');
        $c = DB::one('SELECT * FROM candidates WHERE id = ?', [(int) $p['id']]);
        if (!$c) {
            abort(404);
        }
        $back = admin_url('candidates/' . $c['id']);
        $action = Request::str('action', 30);
        switch ($action) {
            case 'spotlight_activate':
                $days = max(1, min(365, Request::int('days', CS::spotlightDays())));
                if (Request::int('record_payment')) {
                    DB::insert('payments', ['candidate_id' => $c['id'], 'purpose' => 'spotlight', 'provider' => 'manual', 'amount' => (float) Request::str('amount', 12) ?: CS::spotlightPrice(Request::str('currency', 3) === 'USD' ? 'USD' : 'INR'),
                        'currency' => Request::str('currency', 3) === 'USD' ? 'USD' : 'INR', 'status' => 'manual', 'notes' => mb_substr('Recorded by ' . $this->me['name'] . ': ' . Request::str('note', 300), 0, 500), 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                }
                CS::activateSpotlight((int) $c['id'], $days, (bool) Request::int('notify', 1));
                $msg = "Spotlight active for {$days} more days.";
                break;
            case 'spotlight_pause':
                DB::run("UPDATE candidates SET spotlight_status = 'paused', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$c['id']]);
                $msg = 'Spotlight paused (hidden from the site).';
                break;
            case 'spotlight_resume':
                DB::run("UPDATE candidates SET spotlight_status = 'active', updated_at = UTC_TIMESTAMP() WHERE id = ? AND spotlight_until > UTC_TIMESTAMP()", [$c['id']]);
                $msg = 'Spotlight resumed.';
                break;
            case 'spotlight_end':
                DB::run("UPDATE candidates SET spotlight_status = 'expired', spotlight_until = LEAST(COALESCE(spotlight_until, UTC_TIMESTAMP()), UTC_TIMESTAMP()), updated_at = UTC_TIMESTAMP() WHERE id = ?", [$c['id']]);
                $msg = 'Spotlight ended.';
                break;
            case 'deactivate':
                DB::run('UPDATE candidates SET is_active = 0, session_version = session_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$c['id']]);
                $msg = 'Account deactivated and signed out everywhere.';
                break;
            case 'activate':
                DB::run('UPDATE candidates SET is_active = 1, failed_attempts = 0, locked_until = NULL, updated_at = UTC_TIMESTAMP() WHERE id = ?', [$c['id']]);
                $msg = 'Account re-activated.';
                break;
            case 'verify':
                DB::run('UPDATE candidates SET email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()) WHERE id = ?', [$c['id']]);
                $msg = 'Email marked as verified.';
                break;
            case 'reset_link':
                $t = CS::issueToken((int) $c['id'], 'reset', 86400);
                Mailer::send($c['email'], 'Set your ' . setting('site_name', 'NGO Hiring') . ' password', Mailer::template('Set a new password',
                    '<p>Hi ' . e($c['name']) . ', our team sent you this link to set a new password.</p><p><a href="' . e(url('reset-password/' . $t)) . '">Choose a new password</a> (valid for 24 hours).</p>'));
                $msg = 'Password reset link emailed to ' . $c['email'] . '.';
                break;
            case 'notes':
                DB::run('UPDATE candidates SET admin_notes = ? WHERE id = ?', [Request::text('admin_notes', 5000) ?: null, $c['id']]);
                $msg = 'Notes saved.';
                break;
            case 'delete':
                $this->auth('content.delete');
                CS::deleteCv($c['cv_path']);
                foreach (['candidate_saved_jobs', 'candidate_applications', 'candidate_tokens', 'pro_requests'] as $t) {
                    DB::run("DELETE FROM {$t} WHERE candidate_id = ?", [$c['id']]);
                }
                DB::run('UPDATE job_alerts SET candidate_id = NULL WHERE candidate_id = ?', [$c['id']]);
                DB::run('UPDATE payments SET candidate_id = NULL WHERE candidate_id = ?', [$c['id']]);
                DB::run('DELETE FROM candidates WHERE id = ?', [$c['id']]);
                Audit::log('candidate.delete', 'candidate', (int) $c['id'], ['email' => $c['email']]);
                $this->done('Job seeker account deleted.', admin_url('candidates'));
            default:
                $this->done('Unknown action.', $back, 'error');
        }
        Audit::log('candidate.' . $action, 'candidate', (int) $c['id']);
        $this->done($msg, $back);
    }

    public function candidateCv(array $p): void
    {
        $this->auth('candidates');
        $c = DB::one('SELECT * FROM candidates WHERE id = ?', [(int) $p['id']]);
        if (!$c) {
            abort(404);
        }
        Audit::log('candidate.cv_view', 'candidate', (int) $c['id']);
        CS::sendCv($c);
    }

    /* ---------- Pro requests ---------- */

    public function proRequests(): void
    {
        $this->auth('candidates');
        $status = $this->q('status', ['new', 'contacted', 'scheduled', 'completed', 'cancelled']);
        $service = $this->q('service', array_keys(CS::PRO_SERVICES));
        $w = ['1=1'];
        $p = [];
        if ($status) {
            $w[] = 'r.status = :s';
            $p['s'] = $status;
        }
        if ($service) {
            $w[] = 'r.service = :sv';
            $p['sv'] = $service;
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM pro_requests r WHERE {$where}", $p, 40);
        $rows = DB::all("SELECT r.*, c.name, c.email, c.phone, c.headline FROM pro_requests r JOIN candidates c ON c.id = r.candidate_id WHERE {$where} ORDER BY r.status = 'new' DESC, r.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('people/pro-requests', ['rows' => $rows, 'pg' => $pg, 'f' => compact('status', 'service')], 'Pro requests');
    }

    public function proRequestAction(array $p): void
    {
        $this->auth('candidates');
        $r = DB::one('SELECT * FROM pro_requests WHERE id = ?', [(int) $p['id']]);
        if (!$r) {
            abort(404);
        }
        $status = Request::str('status', 20);
        DB::update('pro_requests', [
            'status' => in_array($status, ['new', 'contacted', 'scheduled', 'completed', 'cancelled'], true) ? $status : $r['status'],
            'admin_notes' => Request::text('admin_notes', 5000) ?: null, 'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $r['id']]);
        Audit::log('pro_request.update', 'pro_request', (int) $r['id'], ['status' => $status]);
        $this->done('Request updated.', back_url(admin_url('pro-requests')));
    }

    /* ---------- Promotions (ad strips) ---------- */

    public function promotions(): void
    {
        $this->auth('ads');
        $rows = DB::all("SELECT * FROM promotions ORDER BY FIELD(status,'active','draft','paused'), priority DESC, id DESC");
        $this->view('people/promotions', ['rows' => $rows], 'Promotions & ad strips');
    }

    public function promotionEdit(array $p): void
    {
        $this->auth('ads');
        $r = $p['id'] === 'new' ? ['id' => 0, 'title' => '', 'body' => '', 'cta_label' => 'Learn more', 'url' => '', 'image_url' => '', 'label' => 'Sponsored', 'theme' => 'maroon',
            'placement' => 'top_strip', 'pages' => 'all', 'device' => 'all', 'starts_at' => null, 'ends_at' => null, 'status' => 'draft', 'priority' => 0, 'dismissible' => 1,
            'advertiser_name' => '', 'advertiser_email' => '', 'amount' => '', 'notes' => '', 'impressions' => 0, 'clicks' => 0]
            : DB::one('SELECT * FROM promotions WHERE id = ?', [(int) $p['id']]);
        if (!$r) {
            abort(404);
        }
        $this->view('people/promotion-form', ['r' => $r], $r['id'] ? 'Edit promotion' : 'New promotion');
    }

    public function promotionSave(): void
    {
        $this->auth('ads');
        $id = Request::int('id');
        $pages = array_values(array_intersect(Request::arr('pages'), array_keys(Promotions::PAGES)));
        $data = [
            'title' => Request::str('title', 160),
            'body' => Request::str('body', 400) ?: null,
            'cta_label' => Request::str('cta_label', 40) ?: null,
            'url' => Sanitizer::url(Request::str('url', 1000)),
            'image_url' => Sanitizer::url(Request::str('image_url', 500)),
            'label' => Request::str('label', 30) ?: 'Sponsored',
            'theme' => array_key_exists(Request::str('theme', 20), Promotions::THEMES) ? Request::str('theme', 20) : 'maroon',
            'placement' => array_key_exists(Request::str('placement', 30), Promotions::PLACEMENTS) ? Request::str('placement', 30) : 'top_strip',
            'pages' => !$pages || in_array('all', $pages, true) ? 'all' : implode(',', $pages),
            'device' => in_array(Request::str('device', 10), ['all', 'desktop', 'mobile'], true) ? Request::str('device', 10) : 'all',
            'starts_at' => $this->dt('starts_at'),
            'ends_at' => $this->dt('ends_at'),
            'status' => in_array(Request::str('status', 10), ['draft', 'active', 'paused'], true) ? Request::str('status', 10) : 'draft',
            'priority' => max(-100, min(100, Request::int('priority'))),
            'dismissible' => Request::int('dismissible') ? 1 : 0,
            'advertiser_name' => Request::str('advertiser_name', 160) ?: null,
            'advertiser_email' => Request::str('advertiser_email', 190) ?: null,
            'amount' => is_numeric(Request::str('amount', 12)) ? (float) Request::str('amount', 12) : null,
            'notes' => Request::text('notes', 3000) ?: null,
            'updated_at' => now_utc(),
        ];
        if ($data['title'] === '') {
            $this->done('Please add a title.', admin_url('promotions/' . ($id ?: 'new')), 'error');
        }
        if ($data['ends_at'] && $data['starts_at'] && $data['ends_at'] <= $data['starts_at']) {
            $this->done('The end date must be after the start date.', admin_url('promotions/' . ($id ?: 'new')), 'error');
        }
        if ($id) {
            DB::update('promotions', $data, 'id = :id', ['id' => $id]);
        } else {
            $id = DB::insert('promotions', $data + ['created_at' => now_utc()]);
        }
        \App\Core\Cache::flush();
        Audit::log('promotion.save', 'promotion', $id);
        $this->done('Promotion saved.' . ($data['status'] === 'active' ? ' It is live now (within its dates).' : ''), admin_url('promotions'));
    }

    public function promotionAction(array $p): void
    {
        $this->auth('ads');
        $id = (int) $p['id'];
        $action = Request::str('action', 20);
        match ($action) {
            'activate' => DB::run("UPDATE promotions SET status = 'active', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$id]),
            'pause' => DB::run("UPDATE promotions SET status = 'paused', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$id]),
            'duplicate' => DB::run("INSERT INTO promotions (title, body, cta_label, url, image_url, label, theme, placement, pages, device, starts_at, ends_at, status, priority, dismissible, advertiser_name, advertiser_email, amount, notes, created_at, updated_at)
                SELECT CONCAT(title, ' (copy)'), body, cta_label, url, image_url, label, theme, placement, pages, device, starts_at, ends_at, 'draft', priority, dismissible, advertiser_name, advertiser_email, amount, notes, UTC_TIMESTAMP(), UTC_TIMESTAMP() FROM promotions WHERE id = ?", [$id]),
            'delete' => DB::run('DELETE FROM promotions WHERE id = ?', [$id]),
            default => $this->done('Unknown action.', admin_url('promotions'), 'error'),
        };
        \App\Core\Cache::flush();
        Audit::log('promotion.' . $action, 'promotion', $id);
        $this->done('Promotion updated.', admin_url('promotions'));
    }
    /** One row per person (by email) across job-seeker accounts, job alerts and the newsletter. */
    public function exportUsers(): void
    {
        $this->auth('candidates');
        $cats = [];
        foreach (\App\Core\DB::all("SELECT slug, name FROM categories") as $c) {
            $cats[$c['slug']] = $c['name'];
        }
        $names = static fn (?string $list) => implode('; ', array_map(static fn ($s) => $cats[trim($s)] ?? trim($s), array_filter(explode(',', (string) $list), static fn ($s) => trim($s) !== '')));
        $people = [];
        $row = static function (array &$people, string $email): array {
            return $people[strtolower(trim($email))] ??= [
                'name' => '', 'email' => strtolower(trim($email)), 'phone' => '', 'city' => '', 'state' => '', 'country' => '', 'job_title' => '', 'employer' => '', 'headline' => '',
                'experience' => '', 'education' => '', 'domains' => [], 'positions' => [], 'keywords' => [], 'skills' => '', 'locations' => [], 'modes' => '', 'linkedin' => '',
                'cv' => '', 'spotlight' => '', 'account' => 'No', 'alert' => '', 'newsletter' => '', 'source' => [], 'joined' => '', 'last_login' => '',
            ];
        };
        foreach (\App\Core\DB::all('SELECT * FROM candidates ORDER BY id') as $c) {
            $p = $row($people, $c['email']);
            $p = array_merge($p, [
                'name' => $c['name'], 'phone' => (string) $c['phone'], 'city' => (string) $c['city'], 'state' => (string) $c['state'], 'country' => (string) $c['country_code'],
                'job_title' => (string) $c['job_title'], 'employer' => (string) $c['employer'], 'headline' => (string) $c['headline'],
                'experience' => $c['experience_years'] !== null ? (string) $c['experience_years'] : '', 'education' => (string) $c['education'],
                'skills' => (string) $c['skills'], 'modes' => (string) $c['work_modes'], 'linkedin' => (string) $c['linkedin_url'],
                'cv' => $c['cv_path'] ? admin_url('candidates/' . $c['id'] . '/cv') : '', 'spotlight' => $c['spotlight_status'] !== 'none' ? $c['spotlight_status'] : '',
                'account' => (int) $c['is_active'] === 1 ? 'Yes' : 'Disabled', 'joined' => (string) $c['created_at'], 'last_login' => (string) $c['last_login_at'],
            ]);
            $p['domains'][] = $names($c['preferred_categories']);
            $p['locations'][] = str_replace(',', ';', (string) $c['preferred_locations']);
            if ($c['job_title']) {
                $p['positions'][] = $c['job_title'];
            }
            $p['source'][] = 'Job seeker account';
            $people[$p['email']] = $p;
        }
        foreach (\App\Core\DB::all('SELECT * FROM job_alerts ORDER BY id') as $a) {
            $p = $row($people, $a['email']);
            $p['name'] = $p['name'] ?: (string) $a['name'];
            $p['phone'] = $p['phone'] ?: (string) $a['phone'];
            $p['domains'][] = $names($a['categories']);
            $p['positions'][] = str_replace(',', ';', (string) ($a['positions'] ?? ''));
            $p['keywords'][] = str_replace(',', ';', (string) $a['keywords']);
            $p['locations'][] = str_replace(',', ';', (string) $a['locations']);
            $p['alert'] = trim($p['alert'] . ' ' . ucfirst($a['plan']) . ' (' . str_replace('_', ' ', $a['status']) . ($a['expires_at'] ? ', until ' . substr((string) $a['expires_at'], 0, 10) : '') . ')');
            $p['joined'] = $p['joined'] ?: (string) $a['created_at'];
            $p['source'][] = 'Job alert';
            $people[$p['email']] = $p;
        }
        foreach (\App\Core\DB::all('SELECT * FROM newsletter_subscribers ORDER BY id') as $n) {
            $p = $row($people, $n['email']);
            $p['name'] = $p['name'] ?: (string) $n['name'];
            $p['newsletter'] = $n['status'];
            if (!empty($n['interests'])) {
                $p['domains'][] = (string) $n['interests'];
            }
            $p['joined'] = $p['joined'] ?: (string) $n['created_at'];
            $p['source'][] = 'Newsletter';
            $people[$p['email']] = $p;
        }
        $clean = static fn (array $l) => implode('; ', array_unique(array_filter(array_map('trim', explode(';', implode(';', $l))))));
        $rows = (function () use ($people, $clean) {
            foreach ($people as $p) {
                yield [
                    $p['name'], $p['email'], $p['phone'], $p['city'], $p['state'], $p['country'], $p['job_title'], $p['employer'], $p['headline'], $p['experience'], $p['education'],
                    $clean($p['domains']), $clean($p['positions']), $clean($p['keywords']), $p['skills'], $clean($p['locations']), $p['modes'], $p['linkedin'], $p['cv'],
                    $p['spotlight'], $p['account'], $p['alert'], $p['newsletter'], implode(', ', array_unique($p['source'])), $p['joined'] ? format_date($p['joined'], 'Y-m-d') : '', $p['last_login'] ? format_date($p['last_login'], 'Y-m-d') : '',
                ];
            }
        })();
        \App\Core\Audit::log('users.export', 'people', null, ['rows' => count($people)]);
        $this->csv('ngohiring-users-' . gmdate('Y-m-d') . '.csv', [
            'Name', 'Email', 'Mobile', 'City', 'State', 'Country', 'Current job title', 'Employer', 'Headline', 'Experience (years)', 'Education',
            'Domain of work / cause areas', 'Interested job positions', 'Alert keywords', 'Skills', 'Preferred locations', 'Work modes', 'LinkedIn', 'CV link (admin sign-in needed)',
            'Spotlight', 'Job seeker account', 'Job alert', 'Newsletter', 'Signed up via', 'Joined', 'Last login',
        ], $rows);
    }
}
