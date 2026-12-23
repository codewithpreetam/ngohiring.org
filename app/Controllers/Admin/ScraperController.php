<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Services\Scraper\Expiry;
use App\Services\Scraper\Pipeline;

/** Job sources, scraper runs, logs, raw records and duplicate review. */
final class ScraperController extends Base
{
    public const METHODS = [
        'greenhouse' => 'Greenhouse job board API', 'lever' => 'Lever postings API', 'ashby' => 'Ashby job board API', 'jsonld' => 'Career pages with JobPosting JSON-LD',
        'sitemap' => 'Sitemap → JobPosting JSON-LD (also Workday, SuccessFactors, Teamtailor)', 'rss' => 'RSS/Atom feed (follows links to JSON-LD)', 'reliefweb' => 'ReliefWeb API',
        'oracle' => 'Oracle Recruiting Cloud API', 'workable' => 'Workable job board API', 'bamboohr' => 'BambooHR careers API',
        'recruitee' => 'Recruitee offers API', 'personio' => 'Personio XML job feed',
    ];
    public const TYPES = ['employer' => 'Employer', 'government' => 'Government', 'multilateral' => 'Multilateral / UN', 'aggregator_api' => 'Aggregator API', 'other' => 'Other'];
    public const PERMS = ['unknown' => 'Unknown — treat as summary only', 'summary_only' => 'Summary + link only', 'full' => 'Full description permitted'];

    /** Example configuration per adapter, shown in the source form. */
    public const CONFIG_HELP = [
        'greenhouse' => '{"board": "givedirectly", "org_name": "GiveDirectly", "default_country": "IN"}',
        'lever' => '{"site": "examplengo", "org_name": "Example NGO", "default_country": "IN"}',
        'ashby' => '{"board": "idinsight", "org_name": "IDinsight", "org_website": "https://www.idinsight.org"}',
        'jsonld' => '{"listing_urls": ["https://example.org/careers"], "link_pattern": "/careers/", "max_listing_pages": 3}',
        'sitemap' => '{"sitemap_url": "https://example.org/sitemap.xml", "url_pattern": "/jobs/"}',
        'rss' => '{"feed_url": "https://example.org/jobs/feed", "follow_links": true, "org_name": "Example NGO", "default_location": "Delhi, India"}',
        'reliefweb' => '{"appname": "your-approved-appname", "countries": ["India"], "limit": 50}',
        'oracle' => '{"host": "hcri.fa.em2.oraclecloud.com", "site": "CX_1", "org_name": "Save the Children International", "org_website": "https://www.savethechildren.net"}',
        'workable' => '{"account": "trocaire", "org_name": "Trócaire", "org_website": "https://www.trocaire.org"}',
        'bamboohr' => '{"company": "actionaidinternational", "org_name": "ActionAid International", "org_website": "https://actionaid.org"}',
        'recruitee' => '{"careers_host": "jobs.crisisgroup.org", "org_name": "International Crisis Group", "org_website": "https://www.crisisgroup.org"}',
        'personio' => '{"company": "fsc", "org_name": "Forest Stewardship Council (FSC)", "org_website": "https://fsc.org", "default_country": "DE"}',
    ];

    public function sources(): void
    {
        $this->auth('sources.manage');
        $sources = DB::all('SELECT s.*, (SELECT COUNT(*) FROM job_sources js JOIN jobs j ON j.id = js.job_id WHERE js.source_id = s.id AND j.status = \'published\') live,
            (SELECT COUNT(*) FROM raw_jobs r WHERE r.source_id = s.id AND r.validation_status = \'invalid\') invalid FROM sources s ORDER BY s.enabled DESC, s.name');
        $requests = DB::all("SELECT * FROM source_requests WHERE status = 'pending' ORDER BY id");
        foreach ($requests as &$r) {
            $r['detected'] = \App\Services\CareersPage::detect((string) $r['careers_url'], (string) $r['organisation'], $r['website'] ?: null)['method'];
            $r['existing'] = \App\Services\CareersPage::existingSource((string) $r['careers_url']);
        }
        unset($r);
        try {
            $oppSources = DB::all("SELECT s.*, (SELECT COUNT(*) FROM opportunities o WHERE o.source_id = s.id AND o.status = 'published' AND (o.deadline IS NULL OR o.deadline >= UTC_TIMESTAMP())) live FROM opportunity_sources s ORDER BY s.enabled DESC, s.name");
        } catch (\Throwable) {
            $oppSources = [];
        }
        $this->view('scraper/sources', ['sources' => $sources, 'requests' => $requests, 'oppSources' => $oppSources], 'Job sources');
    }

    /** Approve a submitted careers page: it becomes an enabled source, and a first test run shows what it finds. */
    public function requestApprove(array $p): void
    {
        $me = $this->auth('sources.manage');
        $r = DB::one("SELECT * FROM source_requests WHERE id = ? AND status = 'pending'", [(int) $p['id']]);
        if (!$r) {
            $this->done('That request was already handled.', admin_url('sources'), 'error');
        }
        $sid = \App\Services\CareersPage::approve($r, (int) $me['id']);
        Audit::log('source.request_approve', 'source', $sid, ['request' => (int) $r['id']]);
        @set_time_limit(120);
        $s = DB::one('SELECT * FROM sources WHERE id = ?', [$sid]);
        $_SESSION['source_test'][$sid] = (new Pipeline())->test($s, 5);
        \App\Core\Mailer::send((string) $r['email'], 'Your careers page is connected to ' . setting('site_name', 'NGO Hiring'),
            \App\Core\Mailer::template('Your jobs will now appear on ' . setting('site_name', 'NGO Hiring'),
                '<p>Hello ' . e((string) $r['name']) . ',</p><p>We have connected the careers page of <strong>' . e((string) $r['organisation']) . '</strong>. New vacancies you publish there will appear on ' . e(setting('site_name', 'NGO Hiring')) . ' automatically, usually within a few hours, and every listing links back to your own page for applications.</p>'
                . '<p>They are also shared on Development Wala\'s job board, WhatsApp channel and social media, free of charge.</p>'));
        \App\Core\PageCache::flush();
        flash('success', 'Approved. The source is enabled; the test below shows what it finds. If it finds nothing, adjust the settings (for example a link pattern) and test again.');
        redirect(admin_url('sources/' . $sid . '/edit#test'));
    }

    public function requestReject(array $p): void
    {
        $me = $this->auth('sources.manage');
        DB::run("UPDATE source_requests SET status = 'rejected', decided_by = ?, decided_at = ?, updated_at = ? WHERE id = ? AND status = 'pending'", [$me['id'], now_utc(), now_utc(), (int) $p['id']]);
        Audit::log('source.request_reject', 'source_request', (int) $p['id']);
        $this->done('Request declined.', admin_url('sources') . '#requests');
    }

    public function sourceEdit(array $p): void
    {
        $this->auth('sources.manage');
        $s = ($p['id'] ?? 'new') === 'new'
            ? ['id' => 0, 'name' => '', 'organisation' => '', 'base_url' => '', 'careers_url' => '', 'source_type' => 'employer', 'method' => 'greenhouse', 'config' => "{\n}", 'allowed_hosts' => '', 'terms_notes' => '', 'republish_permission' => 'summary_only', 'rate_limit_ms' => 1500, 'max_items' => 50, 'auto_publish' => 1, 'enabled' => 0]
            : DB::one('SELECT * FROM sources WHERE id = ?', [(int) $p['id']]);
        if (!$s) {
            abort(404);
        }
        $this->view('scraper/source-form', [
            's' => $s, 'test' => $_SESSION['source_test'][$s['id']] ?? null,
            'perms' => $s['id'] ? DB::all('SELECT sp.*, a.name FROM source_permissions sp LEFT JOIN admin_users a ON a.id = sp.recorded_by WHERE sp.source_id = ? ORDER BY sp.id DESC', [$s['id']]) : [],
            'logs' => $s['id'] ? DB::all('SELECT * FROM scraper_logs WHERE source_id = ? ORDER BY id DESC LIMIT 25', [$s['id']]) : [],
        ], $s['id'] ? 'Source: ' . $s['name'] : 'New source');
        unset($_SESSION['source_test'][$s['id']]);
    }

    public function sourceSave(): void
    {
        $me = $this->auth('sources.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM sources WHERE id = ?', [$id]) : null;
        $method = Request::str('method', 20);
        $config = trim((string) ($_POST['config'] ?? ''));
        $decoded = $config === '' ? [] : json_decode($config, true);
        $back = $id ? admin_url('sources/' . $id . '/edit') : admin_url('sources/new');
        if (!isset(self::METHODS[$method])) {
            $this->done('Choose a collection method.', $back, 'error');
        }
        if (!is_array($decoded)) {
            $this->done('Configuration must be valid JSON (see the example).', $back, 'error');
        }
        $base = Sanitizer::url(Request::str('base_url', 500));
        if (!$base) {
            $this->done('A valid base URL (https://…) is required.', $back, 'error');
        }
        $hosts = implode(',', array_filter(array_map(static fn ($h) => strtolower(preg_replace('/[^a-z0-9.\-]/i', '', trim($h))), explode(',', Request::str('allowed_hosts', 500)))));
        $perm = Request::str('republish_permission', 20);
        $perm = isset(self::PERMS[$perm]) ? $perm : 'summary_only';
        $type = Request::str('source_type', 20);
        $data = [
            'name' => Request::str('name', 150) ?: (parse_url($base, PHP_URL_HOST) ?: 'Source'),
            'organisation' => Request::str('organisation', 200) ?: null,
            'base_url' => $base,
            'careers_url' => Sanitizer::url(Request::str('careers_url', 500)),
            'source_type' => isset(self::TYPES[$type]) ? $type : 'employer',
            'method' => $method,
            'config' => json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            'allowed_hosts' => $hosts ?: null,
            'terms_notes' => Request::text('terms_notes', 5000) ?: null,
            'republish_permission' => $perm,
            'rate_limit_ms' => max(500, min(30000, Request::int('rate_limit_ms', 1500))),
            'max_items' => max(1, min(500, Request::int('max_items', 50))),
            'auto_publish' => Request::int('auto_publish') ? 1 : 0,
            'enabled' => Request::int('enabled') ? 1 : 0,
            'updated_at' => now_utc(),
        ];
        if ($old) {
            DB::update('sources', $data, 'id = :id', ['id' => $id]);
        } else {
            $id = DB::insert('sources', $data + ['created_at' => now_utc()]);
        }
        if (!$old || $old['republish_permission'] !== $perm) {
            DB::insert('source_permissions', ['source_id' => $id, 'permission' => $perm, 'evidence' => Request::text('permission_evidence', 2000) ?: null, 'recorded_by' => $me['id'], 'recorded_at' => now_utc()]);
            DB::run("UPDATE jobs j JOIN job_sources js ON js.job_id = j.id SET j.full_description_allowed = ? WHERE js.source_id = ? AND j.posting_type = 'automated'", [$perm === 'full' ? 1 : 0, $id]);
        }
        Audit::log($old ? 'source.update' : 'source.create', 'source', $id, ['enabled' => $data['enabled'], 'permission' => $perm]);
        $this->done('Source saved.' . ($data['enabled'] ? '' : ' It is disabled — run a test, then enable it.'), admin_url('sources/' . $id . '/edit'));
    }

    public function sourceTest(array $p): void
    {
        $this->auth('scraper.run');
        $s = DB::one('SELECT * FROM sources WHERE id = ?', [(int) $p['id']]);
        if (!$s) {
            abort(404);
        }
        @set_time_limit(120);
        $result = (new Pipeline())->test($s, 5);
        $_SESSION['source_test'][$s['id']] = $result;
        Audit::log('source.test', 'source', (int) $s['id'], ['items' => count($result['items'])]);
        redirect(admin_url('sources/' . $s['id'] . '/edit#test'));
    }

    public function sourceRun(array $p): void
    {
        $me = $this->auth('scraper.run');
        @set_time_limit(600);
        $sid = isset($p['id']) ? (int) $p['id'] : null;
        $r = (new Pipeline())->run('manual', $sid, (int) $me['id']);
        Audit::log('scraper.run', 'source', $sid, $r);
        if (($r['status'] ?? '') === 'skipped') {
            $this->done('Another run is in progress. Try again in a few minutes.', back_url(admin_url('runs')), 'error');
        }
        $msg = sprintf('Run finished: %d found, %d valid, %d new, %d updated, %d invalid, %d errors.', $r['items_found'] ?? 0, $r['items_valid'] ?? 0, $r['items_published'] ?? 0, $r['items_updated'] ?? 0, $r['items_invalid'] ?? 0, $r['errors'] ?? 0);
        $this->done($msg, isset($r['run_id']) ? admin_url('runs/' . $r['run_id']) : admin_url('runs'));
    }

    public function sourceToggle(array $p): void
    {
        $this->auth('sources.manage');
        DB::run('UPDATE sources SET enabled = 1 - enabled, consecutive_failures = 0, updated_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $p['id']]);
        Audit::log('source.toggle', 'source', (int) $p['id']);
        $this->done('Source updated.', back_url(admin_url('sources')));
    }

    /** Read one opportunity source now (fellowships, grants, tenders, events). */
    public function oppSourceRun(array $p): void
    {
        $this->auth('sources.manage');
        @set_time_limit(300);
        $s = DB::one('SELECT * FROM opportunity_sources WHERE id = ?', [(int) $p['id']]);
        if (!$s) {
            abort(404);
        }
        $r = \App\Services\Opportunities\Importer::runSource($s, static fn () => null);
        \App\Services\Opportunities\Importer::cleanup();
        \App\Core\PageCache::flush();
        Audit::log('opportunity_source.run', 'opportunity_source', (int) $s['id']);
        $this->done($s['name'] . ': ' . $r['message'], admin_url('sources') . '#opportunity-sources', $r['status'] === 'failed' ? 'error' : 'success');
    }

    public function oppSourceToggle(array $p): void
    {
        $this->auth('sources.manage');
        DB::run('UPDATE opportunity_sources SET enabled = 1 - enabled, updated_at = UTC_TIMESTAMP() WHERE id = ?', [(int) $p['id']]);
        Audit::log('opportunity_source.toggle', 'opportunity_source', (int) $p['id']);
        $this->done('Opportunity source updated.', admin_url('sources') . '#opportunity-sources');
    }

    public function sourceDelete(array $p): void
    {
        $this->auth('sources.manage');
        $id = (int) $p['id'];
        if (DB::val('SELECT COUNT(*) FROM job_sources WHERE source_id = ?', [$id]) > 0) {
            DB::run('UPDATE sources SET enabled = 0 WHERE id = ?', [$id]);
            $this->done('This source has collected jobs, so it was disabled instead of deleted (provenance is kept).', admin_url('sources'));
        }
        DB::run('DELETE FROM raw_jobs WHERE source_id = ?', [$id]);
        DB::run('DELETE FROM source_permissions WHERE source_id = ?', [$id]);
        DB::run('DELETE FROM sources WHERE id = ?', [$id]);
        Audit::log('source.delete', 'source', $id);
        $this->done('Source deleted.', admin_url('sources'));
    }

    public function expiry(): void
    {
        $this->auth('scraper.run');
        @set_time_limit(300);
        $n = Expiry::run(120);
        Audit::log('scraper.expiry', null, null, ['changed' => $n]);
        $this->done("Expiry check finished: {$n} item(s) expired or closed.", admin_url('runs'));
    }

    public function runs(): void
    {
        $this->auth('logs');
        $pg = $this->paginate('SELECT COUNT(*) FROM scraper_runs', [], 30);
        $runs = DB::all("SELECT r.*, s.name source_name, a.name admin_name FROM scraper_runs r LEFT JOIN sources s ON s.id = r.source_id LEFT JOIN admin_users a ON a.id = r.triggered_by ORDER BY r.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}");
        $cron = is_file(BASE_PATH . '/storage/cache/last-cron-run') ? trim((string) file_get_contents(BASE_PATH . '/storage/cache/last-cron-run')) : null;
        $this->view('scraper/runs', ['runs' => $runs, 'pg' => $pg, 'cron' => $cron], 'Scraper runs');
    }

    public function run(array $p): void
    {
        $this->auth('logs');
        $run = DB::one('SELECT r.*, s.name source_name FROM scraper_runs r LEFT JOIN sources s ON s.id = r.source_id WHERE r.id = ?', [(int) $p['id']]);
        if (!$run) {
            abort(404);
        }
        $level = $this->q('level', ['debug', 'info', 'warning', 'error']);
        $logs = DB::all('SELECT l.*, s.name source_name FROM scraper_logs l LEFT JOIN sources s ON s.id = l.source_id WHERE l.run_id = ?' . ($level ? ' AND l.level = ?' : '') . ' ORDER BY l.id LIMIT 2000', $level ? [$run['id'], $level] : [$run['id']]);
        $this->view('scraper/run', ['run' => $run, 'logs' => $logs, 'level' => $level], 'Run #' . $run['id']);
    }

    public function logs(): void
    {
        $this->auth('logs');
        $level = $this->q('level', ['debug', 'info', 'warning', 'error']);
        $src = (int) $this->q('source');
        $w = ['1=1'];
        $p = [];
        if ($level) {
            $w[] = 'l.level = :lv';
            $p['lv'] = $level;
        }
        if ($src) {
            $w[] = 'l.source_id = :s';
            $p['s'] = $src;
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM scraper_logs l WHERE {$where}", $p, 100);
        $logs = DB::all("SELECT l.*, s.name source_name FROM scraper_logs l LEFT JOIN sources s ON s.id = l.source_id WHERE {$where} ORDER BY l.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('scraper/logs', ['logs' => $logs, 'pg' => $pg, 'level' => $level, 'src' => $src, 'sources' => DB::all('SELECT id, name FROM sources ORDER BY name')], 'Scraper logs');
    }

    public function raw(): void
    {
        $this->auth('logs');
        $st = $this->q('status', ['valid', 'invalid', 'expired']);
        $src = (int) $this->q('source');
        $w = ['1=1'];
        $p = [];
        if ($st) {
            $w[] = 'r.validation_status = :st';
            $p['st'] = $st;
        }
        if ($src) {
            $w[] = 'r.source_id = :s';
            $p['s'] = $src;
        }
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM raw_jobs r WHERE {$where}", $p, 40);
        $rows = DB::all("SELECT r.id, r.source_id, r.source_url, r.validation_status, r.validation_errors, r.job_id, r.fetched_at, r.updated_at, s.name source_name,
                JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.title')) title
            FROM raw_jobs r LEFT JOIN sources s ON s.id = r.source_id WHERE {$where} ORDER BY r.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('scraper/raw', ['rows' => $rows, 'pg' => $pg, 'status' => $st, 'src' => $src, 'sources' => DB::all('SELECT id, name FROM sources ORDER BY name')], 'Raw collected records');
    }

    public function rawShow(array $p): void
    {
        $this->auth('logs');
        $r = DB::one('SELECT r.*, s.name source_name FROM raw_jobs r LEFT JOIN sources s ON s.id = r.source_id WHERE r.id = ?', [(int) $p['id']]);
        if (!$r) {
            abort(404);
        }
        $this->view('scraper/raw-show', ['r' => $r], 'Raw record #' . $r['id']);
    }

    public function duplicates(): void
    {
        $this->auth('content.manage');
        $st = $this->q('status', ['pending', 'merged', 'dismissed']) ?: 'pending';
        $rows = DB::all('SELECT d.*, a.title a_title, a.org_name a_org, a.city a_city, a.status a_status, a.slug a_slug, a.date_posted a_posted,
                b.title b_title, b.org_name b_org, b.city b_city, b.status b_status, b.slug b_slug, b.date_posted b_posted
            FROM duplicate_candidates d LEFT JOIN jobs a ON a.id = d.job_id LEFT JOIN jobs b ON b.id = d.candidate_job_id
            WHERE d.status = ? ORDER BY d.score DESC, d.id DESC LIMIT 200', [$st]);
        $this->view('scraper/duplicates', ['rows' => $rows, 'status' => $st], 'Possible duplicates');
    }

    /** Merge: keep job_id (primary), move provenance from candidate, close candidate. Snapshot allows undo. */
    public function duplicateDecide(array $p): void
    {
        $me = $this->auth('content.manage');
        $d = DB::one('SELECT * FROM duplicate_candidates WHERE id = ?', [(int) $p['id']]);
        if (!$d) {
            abort(404);
        }
        $action = Request::str('action', 20);
        if ($action === 'dismiss') {
            DB::update('duplicate_candidates', ['status' => 'dismissed', 'decided_by' => $me['id'], 'decided_at' => now_utc()], 'id = :id', ['id' => $d['id']]);
        } elseif ($action === 'merge' && $d['status'] === 'pending') {
            $keep = (int) (Request::int('keep') === (int) $d['candidate_job_id'] ? $d['candidate_job_id'] : $d['job_id']);
            self::mergePair($d, $keep, (int) $me['id']);
        } elseif ($action === 'undo' && $d['status'] === 'merged') {
            self::undoMerge($d);
        }
        Audit::log('duplicate.' . $action, 'duplicate', (int) $d['id']);
        $this->done('Done.', back_url(admin_url('duplicates')));
    }

    /** Merge every pair still to review, keeping the better job of each pair (see pickKeeper()). */
    public function duplicatesMergeAll(): void
    {
        $me = $this->auth('content.manage');
        $merged = 0;
        $resolved = 0;
        foreach (DB::all("SELECT * FROM duplicate_candidates WHERE status = 'pending' ORDER BY score DESC, id ASC") as $d) {
            $a = DB::one('SELECT id, status, closed_reason FROM jobs WHERE id = ?', [$d['job_id']]);
            $b = DB::one('SELECT id, status, closed_reason FROM jobs WHERE id = ?', [$d['candidate_job_id']]);
            // One side already merged away (e.g. earlier in this loop) or deleted: nothing left to merge.
            if (!$a || !$b || $a['status'] === 'archived' || $b['status'] === 'archived') {
                DB::update('duplicate_candidates', ['status' => 'merged', 'decided_by' => $me['id'], 'decided_at' => now_utc()], 'id = :id', ['id' => $d['id']]);
                $resolved++;
                continue;
            }
            self::mergePair($d, self::pickKeeper((int) $d['job_id'], (int) $d['candidate_job_id']), (int) $me['id']);
            $merged++;
        }
        Audit::log('duplicate.merge_all', 'duplicate', null, ['merged' => $merged, 'already_resolved' => $resolved]);
        $this->done($merged . ' duplicate pair(s) merged' . ($resolved ? ', ' . $resolved . ' already resolved' : '') . '. Each merge can be undone under Merged.', admin_url('duplicates'));
    }

    /** Keep the live job; then the one with the longer description; then the older one. */
    public static function pickKeeper(int $a, int $b): int
    {
        $rows = [];
        foreach ([$a, $b] as $id) {
            $j = DB::one('SELECT id, status, CHAR_LENGTH(COALESCE(description, \'\')) len FROM jobs WHERE id = ?', [$id]);
            $rows[] = [$j && $j['status'] === 'published' ? 1 : 0, (int) ($j['len'] ?? 0), -$id, $id];
        }
        rsort($rows);
        return (int) $rows[0][3];
    }

    private static function mergePair(array $d, int $keep, int $adminId): void
    {
        $me = ['id' => $adminId];
        $drop = $keep === (int) $d['job_id'] ? (int) $d['candidate_job_id'] : (int) $d['job_id'];
        DB::tx(function () use ($d, $keep, $drop, $me) {
            $snapshot = ['keep' => $keep, 'drop' => $drop, 'drop_status' => DB::val('SELECT status FROM jobs WHERE id = ?', [$drop]),
                'moved_sources' => DB::col('SELECT id FROM job_sources WHERE job_id = ?', [$drop]), 'moved_raw' => DB::col('SELECT id FROM raw_jobs WHERE job_id = ?', [$drop])];
            $p1 = [];
            $ids = DB::col('SELECT id FROM job_sources WHERE job_id = ?', [$drop]);
            foreach ($ids as $jsId) {
                $row = DB::one('SELECT source_id, url_hash FROM job_sources WHERE id = ?', [$jsId]);
                $exists = DB::val('SELECT 1 FROM job_sources WHERE job_id = ? AND source_id = ? AND url_hash = ?', [$keep, $row['source_id'], $row['url_hash']]);
                if (!$exists) {
                    DB::run('UPDATE job_sources SET job_id = ? WHERE id = ?', [$keep, $jsId]);
                }
            }
            DB::run('UPDATE raw_jobs SET job_id = ? WHERE job_id = ?', [$keep, $drop]);
            DB::run("UPDATE jobs SET status = 'archived', closed_reason = ? WHERE id = ?", ['Merged into #' . $keep, $drop]);
            DB::update('duplicate_candidates', ['status' => 'merged', 'decided_by' => $me['id'], 'decided_at' => now_utc(), 'merge_snapshot' => json_encode($snapshot)], 'id = :id', ['id' => $d['id']]);
        });
    }

    private static function undoMerge(array $d): void
    {
        $s = json_decode((string) $d['merge_snapshot'], true) ?: [];
        if ($s) {
            DB::tx(function () use ($s, $d) {
                $pp = [];
                if ($s['moved_sources']) {
                    DB::run('UPDATE job_sources SET job_id = :drop WHERE id IN ' . DB::in('js', $s['moved_sources'], $pp), $pp + ['drop' => $s['drop']]);
                }
                $pp = [];
                if ($s['moved_raw']) {
                    DB::run('UPDATE raw_jobs SET job_id = :drop WHERE id IN ' . DB::in('rj', $s['moved_raw'], $pp), $pp + ['drop' => $s['drop']]);
                }
                DB::run('UPDATE jobs SET status = ?, closed_reason = NULL WHERE id = ?', [$s['drop_status'] ?: 'published', $s['drop']]);
                DB::update('duplicate_candidates', ['status' => 'pending', 'merge_snapshot' => null, 'decided_at' => null, 'decided_by' => null], 'id = :id', ['id' => $d['id']]);
            });
        }
    }
}
