<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Core\Security;
use App\Data\Geo;
use App\Services\JobQuery;
use App\Services\Scraper\Classifier;
use App\Services\Scraper\Normalizer;
use App\Services\Scraper\Pipeline;

final class JobsController extends Base
{
    public const STATUSES = ['draft' => 'Draft', 'review' => 'Needs review', 'scheduled' => 'Scheduled', 'published' => 'Published', 'expired' => 'Expired', 'closed' => 'Closed', 'archived' => 'Archived'];

    /** Fields whose manual edits are protected from scraper overwrites. */
    private const TRACKED = ['title', 'org_name', 'description', 'summary', 'city', 'state', 'country_code', 'work_mode', 'employment_type', 'salary_min', 'salary_max',
        'salary_currency', 'salary_unit', 'experience_text', 'experience_min', 'experience_max', 'education', 'valid_through', 'date_posted', 'apply_url', 'apply_email', 'status', 'vacancies'];

    public function index(): void
    {
        $this->auth('content.manage');
        $q = $this->q('q');
        $status = $this->q('status', array_keys(self::STATUSES));
        $type = $this->q('type', ['manual', 'automated']);
        $src = (int) $this->q('source');
        $flag = $this->q('flag', ['featured', 'urgent', 'demo', 'expiring', 'no_category', 'not_eligible']);
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = '(j.title LIKE :q OR j.org_name LIKE :q2 OR j.city LIKE :q3 OR j.id = :qid)';
            $p += ['q' => "%{$q}%", 'q2' => "%{$q}%", 'q3' => "%{$q}%", 'qid' => (int) $q];
        }
        if ($status !== '') {
            $w[] = 'j.status = :st';
            $p['st'] = $status;
        }
        if ($type !== '') {
            $w[] = 'j.posting_type = :pt';
            $p['pt'] = $type;
        }
        if ($src > 0) {
            $w[] = 'EXISTS (SELECT 1 FROM job_sources js WHERE js.job_id = j.id AND js.source_id = :src)';
            $p['src'] = $src;
        }
        $w[] = match ($flag) {
            'featured' => 'j.is_featured = 1', 'urgent' => 'j.is_urgent = 1', 'demo' => 'j.is_demo = 1',
            'expiring' => "j.status = 'published' AND j.valid_through BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP() + INTERVAL 7 DAY",
            'no_category' => 'NOT EXISTS (SELECT 1 FROM job_categories jc WHERE jc.job_id = j.id)',
            'not_eligible' => "j.status = 'published' AND (j.full_description_allowed = 0 OR j.description IS NULL OR CHAR_LENGTH(j.description) < 120)",
            default => '1=1',
        };
        $where = implode(' AND ', $w);
        $sorts = ['id' => 'j.id', 'title' => 'j.title', 'posted' => 'j.date_posted', 'live' => 'COALESCE(j.publish_at, j.created_at)', 'deadline' => 'j.valid_through', 'views' => 'j.views', 'clicks' => 'j.apply_clicks'];
        $sort = $sorts[$_GET['sort'] ?? ''] ?? 'j.id';
        $dir = ($_GET['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        $pg = $this->paginate("SELECT COUNT(*) FROM jobs j WHERE {$where}", $p, 30);
        $jobs = DB::all("SELECT j.id, j.slug, j.title, j.org_name, j.city, j.country_code, j.status, j.posting_type, j.is_featured, j.is_urgent, j.is_demo, j.date_posted,
                j.valid_through, j.views, j.apply_clicks, j.updated_at, COALESCE(j.publish_at, j.created_at) live_at,
                (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM job_categories jc JOIN categories c ON c.id = jc.category_id WHERE jc.job_id = j.id) cats
            FROM jobs j WHERE {$where} ORDER BY {$sort} {$dir} LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $counts = [];
        foreach (DB::all('SELECT status, COUNT(*) n FROM jobs GROUP BY status') as $r) {
            $counts[$r['status']] = (int) $r['n'];
        }
        $this->view('jobs/index', [
            'jobs' => $jobs, 'pg' => $pg, 'counts' => $counts, 'statuses' => self::STATUSES,
            'sources' => DB::all('SELECT id, name FROM sources ORDER BY name'), 'filters' => compact('q', 'status', 'type', 'src', 'flag'),
        ], 'Jobs');
    }

    public function create(): void
    {
        $this->auth('content.manage');
        $this->form(['id' => 0, 'status' => 'draft', 'posting_type' => 'manual', 'country_code' => 'IN', 'salary_currency' => 'INR', 'salary_unit' => 'YEAR',
            'full_description_allowed' => 1, 'date_posted' => now_utc()], [], 'New job');
    }

    public function edit(array $p): void
    {
        $this->auth('content.manage');
        $job = DB::one('SELECT * FROM jobs WHERE id = ?', [(int) $p['id']]);
        if (!$job) {
            abort(404);
        }
        $cats = DB::col('SELECT category_id FROM job_categories WHERE job_id = ?', [$job['id']]);
        $this->form($job, array_map('intval', $cats), 'Edit job #' . $job['id']);
    }

    private function form(array $job, array $catIds, string $title): void
    {
        $id = (int) $job['id'];
        $this->view('jobs/form', [
            'job' => $job, 'catIds' => $catIds, 'statuses' => self::STATUSES,
            'categories' => DB::all("SELECT id, name FROM categories WHERE kind = 'job' ORDER BY sort_order"),
            'countries' => DB::all('SELECT code, name FROM countries ORDER BY name'),
            'orgs' => DB::col('SELECT name FROM organisations ORDER BY name LIMIT 1000'),
            'sources' => $id ? DB::all('SELECT js.*, s.name FROM job_sources js JOIN sources s ON s.id = js.source_id WHERE js.job_id = ?', [$id]) : [],
            'revisions' => $id ? DB::all("SELECT r.id, r.created_at, a.name FROM content_revisions r LEFT JOIN admin_users a ON a.id = r.admin_id WHERE r.entity_type = 'job' AND r.entity_id = ? ORDER BY r.id DESC LIMIT 10", [$id]) : [],
            'reports' => $id ? DB::all('SELECT * FROM job_reports WHERE job_id = ? ORDER BY id DESC LIMIT 10', [$id]) : [],
            'eligibility' => $id ? $this->eligibility($job) : [],
        ], $title);
    }

    /** Explain why a job will / will not get JobPosting structured data. */
    private function eligibility(array $j): array
    {
        $checks = [
            'Status is published' => $j['status'] === 'published',
            'Not past deadline' => !$j['valid_through'] || strtotime($j['valid_through'] . ' UTC') >= time(),
            'Full description allowed (republication permission)' => (int) $j['full_description_allowed'] === 1,
            'Description is at least 80 characters' => mb_strlen(plain_text((string) $j['description'])) >= 80,
            'Has date posted' => (bool) $j['date_posted'],
            'Has hiring organisation' => trim((string) $j['org_name']) !== '',
            'Has a job location (or remote + country)' => (bool) ($j['city'] || $j['state'] || $j['country_code']),
        ];
        return $checks;
    }

    public function save(): void
    {
        $me = $this->auth('content.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM jobs WHERE id = ?', [$id]) : null;
        if ($id && !$old) {
            abort(404);
        }
        $status = Request::str('status', 20);
        if (!isset(self::STATUSES[$status])) {
            $status = 'draft';
        }
        if (in_array($status, ['published', 'scheduled'], true) && !Auth::can('content.publish')) {
            $status = 'review';
        }
        $city = Geo::normaliseCity(Request::str('city', 100)) ?: null;
        $cc = strtoupper(Request::str('country_code', 2)) ?: null;
        if ($cc && !DB::val('SELECT 1 FROM countries WHERE code = ?', [$cc])) {
            $cc = null;
        }
        $state = Request::str('state', 100) ?: ($city && $cc === 'IN' ? Geo::stateForCity($city) : null);
        $mode = Request::str('work_mode', 10);
        $mode = in_array($mode, ['onsite', 'remote', 'hybrid'], true) ? $mode : null;
        $etype = Request::str('employment_type', 20);
        $num = static fn (string $k) => is_numeric($_POST[$k] ?? null) ? (float) $_POST[$k] : null;
        $int = static fn (string $k) => is_numeric($_POST[$k] ?? null) ? max(0, (int) $_POST[$k]) : null;
        $orgName = Request::str('org_name', 200);
        $data = [
            'title' => Request::str('title', 250),
            'org_name' => $orgName,
            'organisation_id' => $orgName !== '' ? Pipeline::organisationId($orgName, null) : null,
            'description' => Sanitizer::html(Request::text('description', 200000)) ?: null,
            'summary' => Request::text('summary', 1000) ?: null,
            'experience_text' => Request::str('experience_text', 200) ?: null,
            'experience_min' => $int('experience_min'),
            'experience_max' => $int('experience_max'),
            'education' => Request::str('education', 200) ?: null,
            'city' => $city, 'city_slug' => $city ? slugify($city) : null,
            'state' => $state, 'state_slug' => $state ? slugify($state) : null,
            'country_code' => $cc, 'region' => Normalizer::region($cc, $mode === 'remote', 1),
            'work_mode' => $mode,
            'employment_type' => isset(JobQuery::TYPES[$etype]) ? $etype : null,
            'salary_min' => $num('salary_min'), 'salary_max' => $num('salary_max'),
            'salary_currency' => preg_match('/^[A-Z]{3}$/', Request::str('salary_currency', 3)) ? Request::str('salary_currency', 3) : null,
            'salary_unit' => in_array(Request::str('salary_unit', 5), ['HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR'], true) ? Request::str('salary_unit', 5) : null,
            'vacancies' => $int('vacancies'),
            'date_posted' => $this->dt('date_posted') ?? ($old['date_posted'] ?? now_utc()),
            'valid_through' => $this->dt('valid_through'),
            'apply_url' => Sanitizer::url(Request::str('apply_url', 1000)),
            'apply_email' => Security::validEmail(Request::str('apply_email', 190)) ? Request::str('apply_email', 190) : null,
            'status' => $status,
            'publish_at' => $status === 'scheduled' ? ($this->dt('publish_at') ?? now_utc())
                : ($status === 'published' ? ($old && $old['status'] === 'published' ? ($old['publish_at'] ?? $old['created_at']) : now_utc()) : null),
            'is_featured' => Request::int('is_featured') ? 1 : 0,
            'is_urgent' => Request::int('is_urgent') ? 1 : 0,
            'full_description_allowed' => Request::int('full_description_allowed') ? 1 : 0,
            'seo_title' => Request::str('seo_title', 200) ?: null,
            'seo_description' => Request::str('seo_description', 320) ?: null,
            'closed_reason' => in_array($status, ['closed', 'expired'], true) ? (Request::str('closed_reason', 200) ?: 'Closed by admin') : null,
            'updated_by' => $me['id'], 'updated_at' => now_utc(),
        ];
        if ($data['title'] === '' || $data['org_name'] === '') {
            $this->done('Title and organisation are required.', $id ? admin_url('jobs/' . $id . '/edit') : admin_url('jobs/new'), 'error');
        }
        if ($data['salary_min'] !== null && $data['salary_max'] !== null && $data['salary_max'] < $data['salary_min']) {
            [$data['salary_min'], $data['salary_max']] = [$data['salary_max'], $data['salary_min']];
        }
        DB::tx(function () use (&$id, $old, $data, $me) {
            if ($old) {
                Audit::revision('job', $id, $old);
                if ($old['posting_type'] === 'automated') {
                    $overrides = json_decode((string) $old['admin_overrides'], true) ?: [];
                    $norm = static function (string $f, mixed $v): string {
                        $v = trim((string) ($v ?? ''));
                        if (in_array($f, ['date_posted', 'valid_through', 'publish_at'], true) && $v !== '') {
                            return substr($v, 0, 16); // datetime-local has minute precision
                        }
                        if (is_numeric($v)) {
                            return (string) (0 + $v);
                        }
                        if ($f === 'salary_currency' || $f === 'salary_unit') {
                            return ''; // defaults; only meaningful alongside a salary figure
                        }
                        return $v;
                    };
                    foreach (self::TRACKED as $f) {
                        if ($norm($f, $old[$f] ?? '') !== $norm($f, $data[$f] ?? '')) {
                            $overrides[] = $f;
                        }
                    }
                    $data['admin_overrides'] = json_encode(array_values(array_unique($overrides)));
                }
                DB::update('jobs', $data, 'id = :id', ['id' => $id]);
            } else {
                $data += ['posting_type' => 'manual', 'created_by' => $me['id'], 'created_at' => now_utc(), 'slug' => 'tmp-' . bin2hex(random_bytes(6))];
                $id = DB::insert('jobs', $data);
            }
            DB::update('jobs', ['slug' => Pipeline::jobSlug($data, $id)], 'id = :id', ['id' => $id]);
            DB::run('DELETE FROM job_locations WHERE job_id = ?', [$id]);
            if ($data['city'] || $data['country_code']) {
                DB::insert('job_locations', ['job_id' => $id, 'city' => $data['city'], 'city_slug' => $data['city_slug'], 'state' => $data['state'], 'country_code' => $data['country_code']]);
            }
            $cats = array_map('intval', Request::arr('categories'));
            DB::run('DELETE FROM job_categories WHERE job_id = ?', [$id]);
            foreach (array_slice($cats, 0, 5) as $c) {
                DB::run('INSERT IGNORE INTO job_categories (job_id, category_id, confidence, is_manual) VALUES (?, ?, 100, 1)', [$id, $c]);
            }
            if (!$cats) {
                Classifier::apply($id, $data['title'], plain_text((string) $data['description']) . ' ' . $data['summary']);
            }
        });
        Audit::log($old ? 'job.update' : 'job.create', 'job', $id, ['status' => $data['status']]);
        @touch(BASE_PATH . '/storage/cache/sitemap-stale');
        $this->done('Job saved.', admin_url('jobs/' . $id . '/edit'));
    }

    public function restore(array $p): void
    {
        $this->auth('content.manage');
        $rev = DB::one("SELECT * FROM content_revisions WHERE id = ? AND entity_type = 'job' AND entity_id = ?", [(int) $p['rev'], (int) $p['id']]);
        $job = DB::one('SELECT * FROM jobs WHERE id = ?', [(int) $p['id']]);
        if (!$rev || !$job) {
            abort(404);
        }
        $data = json_decode($rev['data'], true) ?: [];
        Audit::revision('job', (int) $job['id'], $job);
        $allowed = array_intersect_key($data, array_flip(array_merge(self::TRACKED, ['seo_title', 'seo_description', 'is_featured', 'is_urgent', 'full_description_allowed', 'closed_reason'])));
        $allowed['updated_at'] = now_utc();
        DB::update('jobs', $allowed, 'id = :id', ['id' => $job['id']]);
        Audit::log('job.restore', 'job', (int) $job['id'], ['revision' => (int) $rev['id']]);
        $this->done('Revision restored.', admin_url('jobs/' . $job['id'] . '/edit'));
    }

    public function bulk(): void
    {
        $this->auth('content.manage');
        $ids = $this->ids();
        $action = Request::str('action', 20);
        if (!$ids) {
            $this->done('Select at least one job.', back_url(admin_url('jobs')), 'error');
        }
        $p = [];
        $in = DB::in('id', $ids, $p);
        $now = now_utc();
        switch ($action) {
            case 'publish':
                if (!Auth::can('content.publish')) {
                    abort(403);
                }
                DB::run("UPDATE jobs SET publish_at = IF(status = 'published', COALESCE(publish_at, created_at), :now2), status = 'published', closed_reason = NULL, updated_at = :now WHERE id IN {$in}", $p + ['now' => $now, 'now2' => $now]);
                break;
            case 'draft':
            case 'archived':
            case 'review':
                DB::run("UPDATE jobs SET status = :st, updated_at = :now WHERE id IN {$in}", $p + ['st' => $action, 'now' => $now]);
                break;
            case 'close':
                DB::run("UPDATE jobs SET status = 'closed', closed_reason = 'Closed by admin', updated_at = :now WHERE id IN {$in}", $p + ['now' => $now]);
                break;
            case 'feature':
            case 'unfeature':
                DB::run("UPDATE jobs SET is_featured = :f, updated_at = :now WHERE id IN {$in}", $p + ['f' => $action === 'feature' ? 1 : 0, 'now' => $now]);
                break;
            case 'reclassify':
                foreach (DB::all("SELECT id, title, description, summary FROM jobs WHERE id IN {$in}", $p) as $j) {
                    Classifier::apply((int) $j['id'], $j['title'], plain_text((string) $j['description']) . ' ' . $j['summary']);
                }
                break;
            case 'delete':
                if (!Auth::can('content.delete')) {
                    abort(403);
                }
                DB::tx(function () use ($in, $p) {
                    foreach (['job_categories', 'job_locations', 'job_skills', 'job_sources', 'job_reports'] as $t) {
                        DB::run("DELETE FROM {$t} WHERE job_id IN {$in}", $p);
                    }
                    DB::run("UPDATE raw_jobs SET job_id = NULL WHERE job_id IN {$in}", $p);
                    DB::run("DELETE FROM duplicate_candidates WHERE job_id IN {$in}", $p);
                    $p2 = [];
                    $in2 = DB::in('cid', array_map('intval', array_values($p)), $p2);
                    DB::run("DELETE FROM duplicate_candidates WHERE candidate_job_id IN {$in2}", $p2);
                    DB::run("DELETE FROM jobs WHERE id IN {$in}", $p);
                });
                break;
            default:
                $this->done('Unknown action.', back_url(admin_url('jobs')), 'error');
        }
        Audit::log('job.bulk.' . $action, 'job', null, ['ids' => $ids]);
        @touch(BASE_PATH . '/storage/cache/sitemap-stale');
        $this->done(count($ids) . ' job(s) updated.', back_url(admin_url('jobs')));
    }
}
