<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Security;
use App\Services\AlertService;
use App\Services\NewsletterService;

/** Contact messages, job reports, newsletter and paid alerts. */
final class InboxController extends Base
{
    public const KINDS = ['contact' => 'General', 'service' => 'Recruitment', 'advertise' => 'Advertising', 'career_service' => 'Career services', 'report' => 'Reports'];
    public const MSG_STATUS = ['new' => 'New', 'read' => 'Read', 'replied' => 'Replied', 'archived' => 'Archived', 'spam' => 'Spam'];

    /* ---------- Messages ---------- */

    public function messages(): void
    {
        $this->auth('messages');
        $kind = $this->q('kind', array_keys(self::KINDS));
        $status = $this->q('status', array_keys(self::MSG_STATUS));
        $q = $this->q('q');
        $w = ['1=1'];
        $p = [];
        if ($kind) {
            $w[] = 'kind = :k';
            $p['k'] = $kind;
        }
        if ($status) {
            $w[] = 'status = :s';
            $p['s'] = $status;
        } else {
            $w[] = "status NOT IN ('archived','spam')";
        }
        if ($q !== '') {
            $w[] = '(name LIKE :q OR email LIKE :q2 OR message LIKE :q3 OR organisation LIKE :q4)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%", 'q3' => "%{$q}%", 'q4' => "%{$q}%"];
        }
        $where = implode(' AND ', $w);
        if (isset($_GET['export'])) {
            $this->csv('messages-' . gmdate('Ymd') . '.csv', ['ID', 'Date (UTC)', 'Type', 'Status', 'Name', 'Email', 'Phone', 'Organisation', 'Service', 'Subject', 'Message'],
                DB::all("SELECT id, created_at, kind, status, name, email, phone, organisation, service, subject, message FROM contact_messages WHERE {$where} ORDER BY id DESC LIMIT 20000", $p));
        }
        $pg = $this->paginate("SELECT COUNT(*) FROM contact_messages WHERE {$where}", $p, 30);
        $rows = DB::all("SELECT * FROM contact_messages WHERE {$where} ORDER BY id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $counts = [];
        foreach (DB::all("SELECT kind, COUNT(*) n FROM contact_messages WHERE status = 'new' GROUP BY kind") as $r) {
            $counts[$r['kind']] = (int) $r['n'];
        }
        $this->view('inbox/messages', ['rows' => $rows, 'pg' => $pg, 'filters' => compact('kind', 'status', 'q'), 'counts' => $counts], 'Messages & enquiries');
    }

    public function message(array $p): void
    {
        $this->auth('messages');
        $m = DB::one('SELECT * FROM contact_messages WHERE id = ?', [(int) $p['id']]);
        if (!$m) {
            abort(404);
        }
        if ($m['status'] === 'new') {
            DB::run("UPDATE contact_messages SET status = 'read', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$m['id']]);
            $m['status'] = 'read';
        }
        $this->view('inbox/message', ['m' => $m, 'history' => DB::all('SELECT id, kind, subject, created_at, status FROM contact_messages WHERE email = ? AND id <> ? ORDER BY id DESC LIMIT 10', [$m['email'], $m['id']])], 'Message #' . $m['id']);
    }

    public function messageUpdate(array $p): void
    {
        $this->auth('messages');
        $m = DB::one('SELECT * FROM contact_messages WHERE id = ?', [(int) $p['id']]);
        if (!$m) {
            abort(404);
        }
        $action = Request::str('action', 20);
        if ($action === 'reply') {
            $body = Request::text('reply', 10000);
            if (mb_strlen($body) < 2) {
                $this->done('Write a reply first.', admin_url('messages/' . $m['id']), 'error');
            }
            $subject = 'Re: ' . ($m['subject'] ?: 'Your message to ' . setting('site_name', 'NGO Hiring'));
            $ok = Mailer::send($m['email'], $subject, Mailer::template('Hi ' . $m['name'] . ',', '<p style="white-space:pre-line">' . e($body) . '</p>'), $body);
            if (!$ok) {
                $this->done('Email could not be sent: ' . (Mailer::$lastError ?: 'check SMTP settings'), admin_url('messages/' . $m['id']), 'error');
            }
            $note = trim(($m['admin_notes'] ? $m['admin_notes'] . "\n\n" : '') . '[' . gmdate('Y-m-d H:i') . ' UTC, ' . $this->me['name'] . " replied]\n" . $body);
            DB::update('contact_messages', ['status' => 'replied', 'admin_notes' => $note, 'updated_at' => now_utc()], 'id = :id', ['id' => $m['id']]);
            Audit::log('message.reply', 'message', (int) $m['id']);
            $this->done('Reply sent.', admin_url('messages/' . $m['id']));
        }
        if ($action === 'delete') {
            $this->auth('content.delete');
            DB::run('DELETE FROM contact_messages WHERE id = ?', [$m['id']]);
            Audit::log('message.delete', 'message', (int) $m['id']);
            $this->done('Message deleted.', admin_url('messages'));
        }
        $status = Request::str('status', 20);
        DB::update('contact_messages', [
            'status' => isset(self::MSG_STATUS[$status]) ? $status : $m['status'],
            'admin_notes' => Request::text('admin_notes', 10000) ?: $m['admin_notes'],
            'updated_at' => now_utc(),
        ], 'id = :id', ['id' => $m['id']]);
        $this->done('Updated.', admin_url('messages/' . $m['id']));
    }

    public function messagesBulk(): void
    {
        $this->auth('messages');
        $ids = $this->ids();
        $status = Request::str('action', 20);
        if ($ids && isset(self::MSG_STATUS[$status])) {
            $p = [];
            DB::run('UPDATE contact_messages SET status = :s, updated_at = UTC_TIMESTAMP() WHERE id IN ' . DB::in('id', $ids, $p), $p + ['s' => $status]);
        }
        $this->done('Updated.', back_url(admin_url('messages')));
    }

    /* ---------- Job reports ---------- */

    public function reports(): void
    {
        $this->auth('messages');
        $st = $this->q('status', ['new', 'reviewed', 'actioned']) ?: 'new';
        $rows = DB::all('SELECT r.*, j.title, j.slug, j.status job_status, j.org_name FROM job_reports r LEFT JOIN jobs j ON j.id = r.job_id WHERE r.status = ? ORDER BY r.id DESC LIMIT 300', [$st]);
        $this->view('inbox/reports', ['rows' => $rows, 'status' => $st], 'Job reports');
    }

    public function reportUpdate(array $p): void
    {
        $this->auth('messages');
        $r = DB::one('SELECT * FROM job_reports WHERE id = ?', [(int) $p['id']]);
        if (!$r) {
            abort(404);
        }
        $action = Request::str('action', 20);
        if ($action === 'close_job' && $r['job_id']) {
            DB::run("UPDATE jobs SET status = 'closed', closed_reason = 'Closed by admin', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$r['job_id']]);
            DB::run("UPDATE job_reports SET status = 'actioned' WHERE job_id = ? AND status = 'new'", [$r['job_id']]);
        } else {
            DB::run('UPDATE job_reports SET status = ? WHERE id = ?', [$action === 'actioned' ? 'actioned' : 'reviewed', $r['id']]);
        }
        Audit::log('report.' . $action, 'job_report', (int) $r['id']);
        $this->done('Report updated.', back_url(admin_url('reports')));
    }

    /* ---------- Newsletter ---------- */

    public function subscribers(): void
    {
        $this->auth('newsletter');
        $status = $this->q('status', ['pending', 'subscribed', 'unsubscribed', 'bounced']);
        $q = $this->q('q');
        $w = ['1=1'];
        $p = [];
        if ($status) {
            $w[] = 'status = :s';
            $p['s'] = $status;
        }
        if ($q !== '') {
            $w[] = '(email LIKE :q OR name LIKE :q2)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%"];
        }
        $where = implode(' AND ', $w);
        if (isset($_GET['export'])) {
            Audit::log('newsletter.export', null, null, ['status' => $status]);
            $this->csv('subscribers-' . gmdate('Ymd') . '.csv', ['Email', 'Name', 'Status', 'Source', 'Signed up (UTC)', 'Confirmed (UTC)'],
                DB::all("SELECT email, name, status, source, created_at, confirmed_at FROM newsletter_subscribers WHERE {$where} ORDER BY id DESC", $p));
        }
        $pg = $this->paginate("SELECT COUNT(*) FROM newsletter_subscribers WHERE {$where}", $p, 50);
        $rows = DB::all("SELECT * FROM newsletter_subscribers WHERE {$where} ORDER BY id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $stats = [];
        foreach (DB::all('SELECT status, COUNT(*) n FROM newsletter_subscribers GROUP BY status') as $r) {
            $stats[$r['status']] = (int) $r['n'];
        }
        $growth = DB::all("SELECT DATE(created_at) d, COUNT(*) n FROM newsletter_subscribers WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY GROUP BY DATE(created_at) ORDER BY d");
        $this->view('newsletter/subscribers', ['rows' => $rows, 'pg' => $pg, 'filters' => compact('status', 'q'), 'stats' => $stats, 'growth' => $growth], 'Newsletter subscribers');
    }

    public function subscribersAction(): void
    {
        $this->auth('newsletter');
        $action = Request::str('action', 20);
        if ($action === 'import') {
            $raw = Request::text('emails', 500000);
            if (!empty($_FILES['csv']['tmp_name']) && is_uploaded_file($_FILES['csv']['tmp_name']) && $_FILES['csv']['size'] < 5 * 1024 * 1024) {
                $raw .= "\n" . file_get_contents($_FILES['csv']['tmp_name']);
            }
            preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $raw, $m);
            $added = 0;
            foreach (array_unique(array_map('strtolower', $m[0])) as $email) {
                if (!Security::validEmail($email)) {
                    continue;
                }
                $added += DB::run("INSERT IGNORE INTO newsletter_subscribers (email, status, token, source, confirmed_at, created_at, updated_at) VALUES (?, 'subscribed', ?, 'import', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())",
                    [$email, NewsletterService::token()])->rowCount();
            }
            Audit::log('newsletter.import', null, null, ['added' => $added]);
            $this->done("Imported {$added} new subscriber(s). Only import people who agreed to receive your emails.", admin_url('newsletter'));
        }
        $ids = $this->ids();
        if (!$ids) {
            $this->done('Select subscribers first.', admin_url('newsletter'), 'error');
        }
        $p = [];
        $in = DB::in('id', $ids, $p);
        if ($action === 'delete') {
            DB::run("DELETE FROM newsletter_queue WHERE subscriber_id IN {$in}", $p);
            DB::run("DELETE FROM newsletter_subscribers WHERE id IN {$in}", $p);
        } elseif (in_array($action, ['subscribed', 'unsubscribed'], true)) {
            DB::run("UPDATE newsletter_subscribers SET status = :s, unsubscribed_at = IF(:s2 = 'unsubscribed', UTC_TIMESTAMP(), NULL), confirmed_at = IF(:s3 = 'subscribed', COALESCE(confirmed_at, UTC_TIMESTAMP()), confirmed_at), updated_at = UTC_TIMESTAMP() WHERE id IN {$in}", $p + ['s' => $action, 's2' => $action, 's3' => $action]);
        }
        Audit::log('newsletter.' . $action, null, null, ['ids' => $ids]);
        $this->done('Updated ' . count($ids) . ' subscriber(s).', back_url(admin_url('newsletter')));
    }

    public function campaigns(): void
    {
        $this->auth('newsletter');
        $rows = DB::all('SELECT c.*, (SELECT COUNT(*) FROM newsletter_queue q WHERE q.campaign_id = c.id AND q.status = \'pending\') pending FROM newsletter_campaigns c ORDER BY c.id DESC LIMIT 100');
        $this->view('newsletter/campaigns', ['rows' => $rows, 'audience' => (int) DB::val("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'")], 'Newsletter campaigns');
    }

    public function campaignEdit(array $p): void
    {
        $this->auth('newsletter');
        $c = ($p['id'] ?? 'new') === 'new'
            ? ['id' => 0, 'subject' => 'Weekly update: new NGO & development jobs — {{date}}', 'preheader' => 'Handpicked roles from NGOs, foundations and social enterprises', 'body_html' => '', 'blocks' => json_encode(NewsletterService::defaultBlocks()),
               'include_latest_jobs' => 0, 'status' => 'draft', 'repeat_weeks' => 1, 'repeat_day' => 1, 'repeat_time' => '09:00', 'skip_if_empty' => 1, 'scheduled_at' => null, 'next_run_at' => null, 'last_run_at' => null, 'sent_count' => 0, 'recipients_total' => 0]
            : DB::one('SELECT * FROM newsletter_campaigns WHERE id = ?', [(int) $p['id']]);
        if (!$c) {
            abort(404);
        }
        if (trim((string) ($c['blocks'] ?? '')) === '' || $c['blocks'] === '[]') {
            // Older campaign written in the classic editor: open it as a text block.
            $legacy = [['type' => 'text', 'html' => (string) $c['body_html'], 'align' => 'left']];
            if ((int) $c['include_latest_jobs'] === 1) {
                $legacy[] = ['type' => 'jobs', 'title' => 'Latest opportunities', 'count' => 8, 'days' => 14, 'jtype' => '', 'category' => '', 'remote' => 0, 'featured' => 0, 'more' => ''];
            }
            $c['blocks'] = json_encode($legacy);
        }
        $this->view('newsletter/campaign-form', [
            'c' => $c,
            'audience' => (int) DB::val("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'"),
            'categories' => \App\Services\Blocks::categoryOptions(),
            'noWhatsapp' => trim((string) setting('social_whatsapp', '')) === '',
            'children' => $c['id'] ? DB::all('SELECT id, subject, status, recipients_total, sent_count, created_at FROM newsletter_campaigns WHERE parent_id = ? ORDER BY id DESC LIMIT 10', [$c['id']]) : [],
        ], $c['id'] ? 'Campaign: ' . $c['subject'] : 'New campaign');
    }

    /** Live preview for the builder (returns the email HTML). */
    public function campaignPreview(): void
    {
        $me = $this->auth('newsletter');
        $blocks = \App\Services\Blocks::normalize(Request::text('blocks', 400000));
        $first = trim(explode(' ', (string) $me['name'])[0] ?? '');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo NewsletterService::document(NewsletterService::subject(Request::str('subject', 200)), Request::str('preheader', 200), \App\Services\Blocks::email($blocks, $first), ['token' => 'preview']);
        exit;
    }

    public function campaignSave(): void
    {
        $me = $this->auth('newsletter');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM newsletter_campaigns WHERE id = ?', [$id]) : null;
        if ($old && !in_array($old['status'], ['draft', 'cancelled', 'scheduled', 'recurring'], true)) {
            $this->done('This campaign has already been queued or sent and can no longer be edited.', admin_url('newsletter/campaigns/' . $id), 'error');
        }
        $blocks = \App\Services\Blocks::normalize(Request::text('blocks', 400000));
        $action = Request::str('action', 20);
        $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', Request::str('repeat_time', 5)) ? Request::str('repeat_time', 5) : '09:00';
        $data = [
            'subject' => Request::str('subject', 200),
            'preheader' => Request::str('preheader', 200) ?: null,
            'blocks' => json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'body_html' => '',
            'include_latest_jobs' => 0,
            'repeat_weeks' => max(1, min(8, Request::int('repeat_weeks') ?: 1)),
            'repeat_day' => max(1, min(7, Request::int('repeat_day') ?: 1)),
            'repeat_time' => $time,
            'skip_if_empty' => Request::int('skip_if_empty') ? 1 : 0,
            'updated_at' => now_utc(),
        ];
        if ($data['subject'] === '') {
            $this->done('Subject is required.', back_url(admin_url('newsletter/campaigns')), 'error');
        }
        if (!$blocks) {
            $this->done('Add at least one section to the newsletter.', back_url(admin_url('newsletter/campaigns')), 'error');
        }
        // Saving keeps a scheduled / repeating campaign running with the new content.
        $data['status'] = $old && in_array($old['status'], ['scheduled', 'recurring'], true) && in_array($action, ['save', 'test'], true) ? $old['status'] : 'draft';
        if ($old) {
            DB::update('newsletter_campaigns', $data, 'id = :id', ['id' => $id]);
        } else {
            $id = DB::insert('newsletter_campaigns', $data + ['created_by' => $me['id'], 'created_at' => now_utc()]);
        }
        $back = admin_url('newsletter/campaigns/' . $id);
        $c = DB::one('SELECT * FROM newsletter_campaigns WHERE id = ?', [$id]);
        if ($action === 'test') {
            $to = Security::validEmail(Request::str('test_email', 190)) ? Request::str('test_email', 190) : $me['email'];
            $ok = Mailer::send($to, '[TEST] ' . NewsletterService::subject($c['subject']), NewsletterService::render($c, ['name' => $me['name'], 'token' => 'test', 'email' => $to]));
            $this->done($ok ? 'Test email sent to ' . $to . '.' : 'Test failed: ' . (Mailer::$lastError ?: 'check the email settings'), $back, $ok ? 'success' : 'error');
        }
        if ($action === 'send') {
            DB::update('newsletter_campaigns', ['subject' => mb_substr(NewsletterService::subject($c['subject']), 0, 200), 'scheduled_at' => null], 'id = :id', ['id' => $id]);
            $n = NewsletterService::queue($id);
            Audit::log('newsletter.queue', 'campaign', $id, ['recipients' => $n]);
            $this->done("Queued for {$n} subscribers. Emails go out in batches every time the mail cron runs (or use “Send next batch now”).", admin_url('newsletter/campaigns'));
        }
        if ($action === 'schedule') {
            $at = self::istToUtc(Request::str('send_at', 20));
            if (!$at || strtotime($at . ' UTC') < time() + 120) {
                $this->done('Pick a date and time in the future (IST).', $back, 'error');
            }
            DB::update('newsletter_campaigns', ['status' => 'scheduled', 'scheduled_at' => $at, 'subject' => mb_substr(NewsletterService::subject($c['subject']), 0, 200)], 'id = :id', ['id' => $id]);
            Audit::log('newsletter.schedule', 'campaign', $id, ['at' => $at]);
            $this->done('Scheduled for ' . format_date($at, 'D j M Y, g:i a') . ' IST. It goes out with the next mail cron run after that time.', $back);
        }
        if ($action === 'automate') {
            $next = NewsletterService::nextRun($data['repeat_day'], $time, $data['repeat_weeks']);
            DB::update('newsletter_campaigns', ['status' => 'recurring', 'next_run_at' => $next, 'scheduled_at' => null], 'id = :id', ['id' => $id]);
            Audit::log('newsletter.automate', 'campaign', $id, ['next' => $next]);
            $this->done('Automation on. First send: ' . format_date($next, 'D j M Y, g:i a') . ' IST, then every ' . ($data['repeat_weeks'] === 1 ? 'week' : $data['repeat_weeks'] . ' weeks') . ' with fresh listings.', $back);
        }
        if ($action === 'stop') {
            DB::update('newsletter_campaigns', ['status' => 'draft', 'next_run_at' => null, 'scheduled_at' => null], 'id = :id', ['id' => $id]);
            Audit::log('newsletter.stop', 'campaign', $id);
            $this->done('Stopped. The campaign is a draft again and will not send until you schedule it.', $back);
        }
        Audit::log('newsletter.campaign_save', 'campaign', $id);
        $this->done(in_array($data['status'], ['scheduled', 'recurring'], true) ? 'Saved. The schedule is unchanged.' : 'Campaign saved as draft.', $back);
    }

    private static function istToUtc(string $local): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $local)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $local, new \DateTimeZone('Asia/Kolkata'));
        return $d ? gmdate('Y-m-d H:i:s', $d->getTimestamp()) : null;
    }
    public function campaignAction(array $p): void
    {
        $this->auth('newsletter');
        $id = (int) $p['id'];
        $action = Request::str('action', 20);
        if ($action === 'cancel') {
            DB::run("UPDATE newsletter_campaigns SET status = 'cancelled', updated_at = UTC_TIMESTAMP() WHERE id = ? AND status IN ('queued','sending')", [$id]);
            DB::run("DELETE FROM newsletter_queue WHERE campaign_id = ? AND status = 'pending'", [$id]);
            $this->done('Campaign cancelled. Remaining emails will not be sent.', admin_url('newsletter/campaigns'));
        }
        if ($action === 'process') {
            @set_time_limit(300);
            $n = NewsletterService::processQueue((int) setting('newsletter_batch_size', 100));
            $this->done("Sent {$n} email(s) from the queue.", admin_url('newsletter/campaigns'));
        }
        if ($action === 'duplicate') {
            $c = DB::one('SELECT * FROM newsletter_campaigns WHERE id = ?', [$id]);
            $new = DB::insert('newsletter_campaigns', ['subject' => $c['subject'] . ' (copy)', 'preheader' => $c['preheader'], 'body_html' => $c['body_html'], 'blocks' => $c['blocks'] ?? null, 'repeat_weeks' => $c['repeat_weeks'] ?? 1, 'repeat_day' => $c['repeat_day'] ?? 1, 'repeat_time' => $c['repeat_time'] ?? '09:00', 'include_latest_jobs' => $c['include_latest_jobs'], 'status' => 'draft', 'created_by' => $this->me['id'], 'created_at' => now_utc(), 'updated_at' => now_utc()]);
            $this->done('Campaign duplicated.', admin_url('newsletter/campaigns/' . $new));
        }
        $this->done('Unknown action.', admin_url('newsletter/campaigns'), 'error');
    }

    /* ---------- Paid alerts ---------- */

    public function alerts(): void
    {
        $this->auth('alerts');
        $status = $this->q('status', ['unconfirmed', 'pending_payment', 'active', 'paused', 'expired', 'cancelled']);
        $plan = $this->q('plan', ['free', 'weekly', 'monthly']);
        $q = $this->q('q');
        $w = ['1=1'];
        $p = [];
        if ($status) {
            $w[] = 'status = :s';
            $p['s'] = $status;
        }
        if ($plan) {
            $w[] = 'plan = :pl';
            $p['pl'] = $plan;
        }
        if ($q !== '') {
            $w[] = '(email LIKE :q OR name LIKE :q2 OR phone LIKE :q3)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%", 'q3' => "%{$q}%"];
        }
        $where = implode(' AND ', $w);
        if (isset($_GET['export'])) {
            Audit::log('alerts.export');
            $this->csv('alerts-' . gmdate('Ymd') . '.csv', ['ID', 'Name', 'Email', 'Phone', 'Plan', 'Frequency', 'Price', 'Status', 'Types', 'Categories', 'Locations', 'Work modes', 'Experience', 'Keywords', 'Positions', 'Starts', 'Expires', 'Sent', 'Created'],
                DB::all("SELECT id, name, email, phone, plan, frequency, price, status, opportunity_types, categories, locations, work_modes, experience, keywords, positions, starts_at, expires_at, sent_count, created_at FROM job_alerts WHERE {$where} ORDER BY id DESC", $p));
        }
        $pg = $this->paginate("SELECT COUNT(*) FROM job_alerts WHERE {$where}", $p, 40);
        $rows = DB::all("SELECT * FROM job_alerts WHERE {$where} ORDER BY id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $revenue = DB::one("SELECT COUNT(*) n FROM payments WHERE status IN ('paid','manual')");
        $revenue['total'] = money_totals(DB::all("SELECT currency, SUM(amount) total FROM payments WHERE status IN ('paid','manual') GROUP BY currency"));
        $this->view('alerts/index', ['rows' => $rows, 'pg' => $pg, 'filters' => compact('status', 'plan', 'q'), 'revenue' => $revenue,
            'payments' => DB::all('SELECT p.*, a.email, a.name FROM payments p LEFT JOIN job_alerts a ON a.id = p.alert_id ORDER BY p.id DESC LIMIT 15')], 'Opportunity alerts');
    }

    public function alertEdit(array $p): void
    {
        $this->auth('alerts');
        $a = DB::one('SELECT * FROM job_alerts WHERE id = ?', [(int) $p['id']]);
        if (!$a) {
            abort(404);
        }
        $since = $a['last_sent_at'] ?: gmdate('Y-m-d H:i:s', time() - 7 * 86400);
        $preview = AlertService::matches($a, $since);
        $this->view('alerts/edit', ['a' => $a, 'preview' => $preview, 'since' => $since,
            'categories' => DB::all("SELECT slug, name FROM categories WHERE kind = 'job' ORDER BY sort_order"),
            'payments' => DB::all('SELECT * FROM payments WHERE alert_id = ? ORDER BY id DESC', [$a['id']])], 'Alert #' . $a['id'] . ' · ' . $a['name']);
    }

    public function alertAction(array $p): void
    {
        $this->auth('alerts');
        $a = DB::one('SELECT * FROM job_alerts WHERE id = ?', [(int) $p['id']]);
        if (!$a) {
            abort(404);
        }
        $action = Request::str('action', 20);
        switch ($action) {
            case 'activate':
                DB::insert('payments', ['alert_id' => $a['id'], 'provider' => 'manual', 'amount' => $a['price'], 'currency' => $a['currency'] ?: 'INR', 'status' => 'manual',
                    'notes' => mb_substr('Marked paid by ' . $this->me['name'] . ': ' . Request::str('note', 300), 0, 500), 'created_at' => now_utc(), 'updated_at' => now_utc()]);
                AlertService::activate((int) $a['id']);
                break;
            case 'cancel':
                DB::run("UPDATE job_alerts SET status = 'cancelled', updated_at = UTC_TIMESTAMP() WHERE id = ?", [$a['id']]);
                break;
            case 'extend':
                $days = max(1, min(365, Request::int('days', 7)));
                DB::run("UPDATE job_alerts SET status = 'active', expires_at = DATE_ADD(GREATEST(COALESCE(expires_at, UTC_TIMESTAMP()), UTC_TIMESTAMP()), INTERVAL ? DAY), starts_at = COALESCE(starts_at, UTC_TIMESTAMP()), updated_at = UTC_TIMESTAMP() WHERE id = ?", [$days, $a['id']]);
                break;
            case 'send_now':
                if ($a['status'] !== 'active') {
                    $this->done('Only active alerts can be sent.', back_url(admin_url('alerts')), 'error');
                }
                $since = $a['last_sent_at'] ?: gmdate('Y-m-d H:i:s', time() - 7 * 86400);
                $items = AlertService::matches($a, $since);
                if (!$items['jobs'] && !$items['opps']) {
                    $this->done('No new matching opportunities since the last email, so nothing was sent.', back_url(admin_url('alerts')), 'error');
                }
                if (!Mailer::send($a['email'], AlertService::previewSubject($a, $items), AlertService::digestHtml($a, $items))) {
                    $this->done('Sending failed: ' . Mailer::$lastError, back_url(admin_url('alerts')), 'error');
                }
                DB::run('UPDATE job_alerts SET last_sent_at = UTC_TIMESTAMP(), sent_count = sent_count + 1 WHERE id = ?', [$a['id']]);
                break;
            case 'pause':
                DB::run("UPDATE job_alerts SET status = 'paused', updated_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'active'", [$a['id']]);
                break;
            case 'resume':
                DB::run("UPDATE job_alerts SET status = 'active', updated_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'paused' AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())", [$a['id']]);
                break;
            case 'activate_free':
                DB::run("UPDATE job_alerts SET price = 0 WHERE id = ?", [$a['id']]);
                AlertService::activate((int) $a['id'], 'This alert was activated for you by our team — complimentary.');
                break;
            case 'delete':
                $this->auth('content.delete');
                DB::run('DELETE FROM job_alerts WHERE id = ?', [$a['id']]);
                break;
            case 'notes':
                DB::run('UPDATE job_alerts SET admin_notes = ? WHERE id = ?', [Request::text('admin_notes', 5000) ?: null, $a['id']]);
                break;
            case 'prefs':
                $freq = Request::str('frequency', 10);
                DB::update('job_alerts', AlertService::prefsFromRequest() + (isset(AlertService::FREQUENCIES[$freq]) ? ['frequency' => $freq] : []) + ['updated_at' => now_utc()], 'id = :id', ['id' => $a['id']]);
                break;
            default:
                $this->done('Unknown action.', admin_url('alerts'), 'error');
        }
        Audit::log('alert.' . $action, 'job_alert', (int) $a['id']);
        $this->done($action === 'send_now' ? 'Digest sent to ' . $a['email'] . '.' : ($action === 'pause' ? 'Alert paused — no emails until you resume it.' : 'Alert updated.'), $action === 'delete' ? admin_url('alerts') : back_url(admin_url('alerts')));
    }

    /** Bulk actions + the automatic-sending switch. */
    public function alertsBulk(): void
    {
        $this->auth('alerts');
        $action = Request::str('action', 30);
        if ($action === 'auto_send') {
            \App\Core\Settings::set('alerts_auto_send', Request::int('value') ? '1' : '0');
            Audit::log('alerts.auto_send', null, null, ['on' => Request::int('value')]);
            $this->done(Request::int('value') ? 'Automatic sending is ON. Due digests go out every hour.' : 'Automatic sending is OFF. Nothing is sent until you switch it back on.', admin_url('alerts'));
        }
        if ($action === 'run_now') {
            $n = AlertService::sendDue(200, true);
            Audit::log('alerts.run_now');
            $this->done("Processed all due alerts: {$n} digest(s) sent.", admin_url('alerts'));
        }
        $ids = $this->ids();
        if (!$ids) {
            $this->done('Select at least one alert.', admin_url('alerts'), 'error');
        }
        $p = [];
        $in = DB::in('id', $ids, $p);
        $sql = match ($action) {
            'pause' => "UPDATE job_alerts SET status = 'paused', updated_at = UTC_TIMESTAMP() WHERE status = 'active' AND id IN {$in}",
            'resume' => "UPDATE job_alerts SET status = 'active', updated_at = UTC_TIMESTAMP() WHERE status = 'paused' AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP()) AND id IN {$in}",
            'cancel' => "UPDATE job_alerts SET status = 'cancelled', updated_at = UTC_TIMESTAMP() WHERE status IN ('active','paused','pending_payment','unconfirmed') AND id IN {$in}",
            default => null,
        };
        if (!$sql) {
            $this->done('Unknown action.', admin_url('alerts'), 'error');
        }
        $n = DB::run($sql, $p)->rowCount();
        Audit::log('alerts.bulk_' . $action, null, null, ['ids' => $ids]);
        $this->done("{$n} alert(s) updated.", admin_url('alerts'));
    }

    /* ---------- Alert email designer ---------- */

    public function alertDesign(): void
    {
        $this->auth('alerts');
        $values = [];
        foreach (AlertService::DESIGN_DEFAULTS as $k => $d) {
            $values[$k] = AlertService::design($k);
        }
        $this->view('alerts/design', ['v' => $values], 'Alert email design');
    }

    public function alertDesignSave(): void
    {
        $this->auth('alerts');
        if (Request::str('action', 20) === 'reset') {
            foreach (array_keys(AlertService::DESIGN_DEFAULTS) as $k) {
                \App\Core\Settings::set($k, null);
            }
            $this->done('Alert email design reset to defaults.', admin_url('alerts/design'));
        }
        foreach (AlertService::DESIGN_DEFAULTS as $k => $d) {
            $v = $k === 'alert_email_promo_html' ? \App\Core\Sanitizer::html(Request::text($k, 5000)) : Request::str($k, 300);
            if ($k === 'alert_email_accent' && !preg_match('/^#[0-9a-f]{6}$/i', $v)) {
                $v = $d;
            }
            if ($k === 'alert_email_cta_url' && $v !== '') {
                $v = (string) \App\Core\Sanitizer::url($v);
            }
            if ($k === 'alert_email_promo_position' && !in_array($v, ['top', 'bottom'], true)) {
                $v = 'bottom';
            }
            \App\Core\Settings::set($k, $v);
        }
        Audit::log('alerts.design');
        if (Request::str('action', 20) === 'test') {
            $to = (string) $this->me['email'];
            [$a, $items] = $this->sampleDigest();
            $a['email'] = $to;
            $ok = Mailer::send($to, '[Test] ' . AlertService::previewSubject($a, $items), AlertService::digestHtml($a, $items));
            $this->done($ok ? "Saved. Test email sent to {$to}." : 'Saved, but the test email failed: ' . Mailer::$lastError, admin_url('alerts/design'), $ok ? 'success' : 'error');
        }
        $this->done('Alert email design saved. All future digests will use it.', admin_url('alerts/design'));
    }

    /** Raw HTML preview of a sample digest, shown in an iframe on the designer page. */
    public function alertPreview(): void
    {
        $this->auth('alerts');
        [$a, $items] = $this->sampleDigest();
        header_remove('Content-Security-Policy');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https: data:; frame-ancestors 'self'");
        header('X-Frame-Options: SAMEORIGIN');
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!-- Subject: ' . e(AlertService::previewSubject($a, $items)) . ' -->' . AlertService::digestHtml($a, $items);
    }

    private function sampleDigest(): array
    {
        $a = ['id' => 0, 'name' => strtok((string) $this->me['name'], ' ') ?: 'Asha', 'email' => (string) $this->me['email'], 'token' => str_repeat('0', 40), 'frequency' => 'weekly',
            'expires_at' => gmdate('Y-m-d H:i:s', time() + 20 * 86400), 'opportunity_types' => 'jobs,fellowships', 'categories' => '', 'locations' => '', 'work_modes' => '',
            'employment_types' => '', 'experience' => '', 'keywords' => '', 'last_sent_at' => null, 'plan' => 'monthly'];
        $items = ['jobs' => \App\Services\JobQuery::fromFilters([])->fetch(5), 'opps' => DB::all("SELECT * FROM opportunities WHERE status = 'published' ORDER BY created_at DESC LIMIT 2")];
        return [$a, $items];
    }
}
