<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Services\IndexNow;
use App\Services\Seo;
use App\Services\SeoAudit;
use App\Services\Sitemap;

/** Admin → SEO: site-wide SEO check, per-page overrides (title, description, H1, robots, social, schema) and indexing status. */
final class SeoController extends Base
{
    public const ROBOTS = ['' => 'Automatic (recommended)', 'index,follow' => 'Index (show in search results)', 'noindex,follow' => 'Noindex (hide from search, follow links)', 'noindex,nofollow' => 'Noindex, nofollow'];
    private const PRIVATE = ['/adminhiring', '/account', '/api', '/go', '/cron', '/install', '/webhooks', '/job-alerts/pay', '/job-alerts/manage', '/newsletter'];

    public function index(): void
    {
        $this->auth('content.manage');
        $issue = $this->q('issue', array_keys(SeoAudit::ISSUES));
        $type = $this->q('type', ['home', 'job', 'landing', 'organisation', 'opportunity', 'article', 'page']);
        $q = trim(Request::str('q', 120, 'get'));
        $where = ['1=1'];
        $params = [];
        if ($issue !== '') {
            $where[] = 'FIND_IN_SET(?, issues)';
            $params[] = $issue;
        } elseif (Request::str('all', 1, 'get') !== '1') {
            $where[] = "issues <> ''";
        }
        if ($type !== '') {
            $where[] = 'page_type = ?';
            $params[] = $type;
        }
        if ($q !== '') {
            $where[] = '(url LIKE ? OR title LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $w = implode(' AND ', $where);
        $pg = $this->paginate('SELECT COUNT(*) FROM seo_audit WHERE ' . $w, $params, 50);
        $rows = DB::all('SELECT * FROM seo_audit WHERE ' . $w . ' ORDER BY page_type, url LIMIT ' . $pg->perPage . ' OFFSET ' . $pg->offset, $params);
        $overrides = DB::all('SELECT path, title, robots, updated_at FROM seo_overrides ORDER BY updated_at DESC LIMIT 200');
        $files = [];
        foreach (Sitemap::names() as $n) {
            $files[$n] = count(Sitemap::urls($n) ?? []);
        }
        $this->view('seo/index', [
            'rows' => $rows, 'pg' => $pg, 'issue' => $issue, 'type' => $type, 'q' => $q, 'counts' => SeoAudit::counts(),
            'last' => json_decode((string) setting('seo_audit_last', ''), true) ?: null,
            'total' => (int) DB::val('SELECT COUNT(*) FROM seo_audit'), 'overrides' => $overrides, 'files' => $files,
            'indexnow' => json_decode((string) setting('indexnow_last', ''), true) ?: null,
            'live' => env('APP_ENV', 'production') === 'production',
        ], 'SEO');
    }

    public function run(): void
    {
        $this->auth('content.manage');
        if (PHP_SAPI === 'cli-server') {
            $this->done('The SEO check fetches this site\'s own pages, which PHP\'s one-request-at-a-time test server cannot do. Run "php cli/seo-audit.php" instead (on Hostinger the button works).', admin_url('seo'), 'error');
        }
        @set_time_limit(300);
        $r = SeoAudit::run(100);
        Audit::log('seo.audit', null, null, ['checked' => $r['checked'], 'issues' => $r['issues']]);
        $this->done($r['error'] ?? "Checked {$r['checked']} pages in {$r['seconds']}s: {$r['issues']} with something to look at." . ($r['checked'] && (json_decode((string) setting('seo_audit_last', ''), true)['complete'] ?? true) === false ? ' Not every page fitted in this run; the daily check covers the rest.' : ''), admin_url('seo'));
    }

    public function edit(): void
    {
        $this->auth('content.manage');
        $path = $this->path(Request::str('path', 500, 'get'));
        $o = DB::one('SELECT * FROM seo_overrides WHERE path_hash = ?', [sha1($path)]);
        $auto = DB::one('SELECT * FROM seo_audit WHERE url_hash = ?', [sha1(url(ltrim($path, '/')))]);
        $this->view('seo/edit', ['path' => $path, 'o' => $o ?: [], 'auto' => $auto, 'robots' => self::ROBOTS, 'types' => Seo::CUSTOM_SCHEMA_TYPES], 'SEO · ' . $path);
    }

    public function save(): void
    {
        $me = $this->auth('content.manage');
        $path = $this->path(Request::str('path', 500));
        $back = admin_url('seo/edit?path=' . rawurlencode($path));
        $robots = Request::str('robots', 30);
        if (!array_key_exists($robots, self::ROBOTS)) {
            $robots = '';
        }
        $schema = trim((string) ($_POST['schema_json'] ?? ''));
        if ($schema !== '') {
            $data = json_decode($schema, true);
            if (($err = Seo::validCustomSchema($data)) !== null) {
                $this->done('Custom schema not saved: ' . $err, $back, 'error');
            }
            $schema = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        $canonical = trim(Request::str('canonical_url', 500));
        if ($canonical !== '' && !preg_match('#^https?://#i', $canonical)) {
            $canonical = url(ltrim($canonical, '/'));
        }
        $canonical = $canonical === '' ? '' : (string) Sanitizer::url($canonical);
        $ogImage = trim(Request::str('og_image', 500));
        $ogImage = $ogImage === '' ? '' : (string) Sanitizer::url($ogImage);
        $intro = trim((string) ($_POST['intro'] ?? ''));
        $fields = [
            'title' => $this->plain('seo_title', 200), 'description' => $this->plain('seo_description', 320), 'h1' => $this->plain('seo_h1', 200),
            'intro' => $intro === '' ? null : Sanitizer::html(mb_substr($intro, 0, 8000), false),
            'canonical_url' => $canonical ?: null, 'robots' => $robots ?: null,
            'og_title' => $this->plain('seo_og_title', 200), 'og_description' => $this->plain('seo_og_description', 320), 'og_image' => $ogImage ?: null,
            'focus_keyword' => $this->plain('focus_keyword', 100), 'schema_json' => $schema ?: null,
        ];
        if (!array_filter($fields, static fn ($v) => $v !== null && $v !== '')) {
            DB::run('DELETE FROM seo_overrides WHERE path_hash = ?', [sha1($path)]);
            $this->done('Nothing set, so this page uses the automatic SEO.', $back);
        }
        $now = now_utc();
        $sets = implode(', ', array_map(static fn ($k) => $k . ' = VALUES(' . $k . ')', array_keys($fields)));
        DB::run('INSERT INTO seo_overrides (path, path_hash, ' . implode(', ', array_keys($fields)) . ', updated_by, created_at, updated_at)
            VALUES (?, ?, ' . implode(', ', array_fill(0, count($fields), '?')) . ', ?, ?, ?) ON DUPLICATE KEY UPDATE ' . $sets . ', updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
            array_merge([$path, sha1($path)], array_values($fields), [(int) $me['id'], $now, $now]));
        Seo::clearOverrideCache();
        \App\Core\Cache::flush();
        Audit::log('seo.override', null, null, ['path' => $path]);
        $this->done('SEO saved for ' . $path . '. It is live now.', $back);
    }

    public function delete(): void
    {
        $this->auth('content.manage');
        $path = $this->path(Request::str('path', 500));
        DB::run('DELETE FROM seo_overrides WHERE path_hash = ?', [sha1($path)]);
        \App\Core\Cache::flush();
        Audit::log('seo.override_delete', null, null, ['path' => $path]);
        $this->done('Back to automatic SEO for ' . $path . '.', admin_url('seo'));
    }

    public function indexNow(): void
    {
        $this->auth('settings');
        $r = IndexNow::sync();
        $this->done($r['skipped'] !== null ? 'Nothing sent: ' . $r['skipped'] . '.' : ($r['sent'] === 0 && $r['status'] === null ? 'Nothing new to send: search engines already have every change.' : 'Sent ' . $r['sent'] . ' URLs to IndexNow: ' . IndexNow::statusText($r['status']) . '.'),
            admin_url('seo'), $r['skipped'] !== null || ($r['status'] !== null && $r['status'] !== 200 && $r['status'] !== 202) ? 'error' : 'success');
    }

    /** A public path of this site, normalised; admin and private paths are refused. */
    private function path(string $raw): string
    {
        $raw = trim($raw);
        if (preg_match('#^https?://#i', $raw)) {
            $host = parse_url($raw, PHP_URL_HOST);
            if ($host !== parse_url(base_url(), PHP_URL_HOST)) {
                $this->done('Enter a page of this site (e.g. /jobs-in-delhi).', admin_url('seo'), 'error');
            }
        }
        $path = Seo::normalisePath($raw === '' ? '/' : $raw);
        foreach (self::PRIVATE as $p) {
            if ($path === $p || str_starts_with($path, $p . '/')) {
                $this->done('That page is private and never indexed, so it has no SEO settings.', admin_url('seo'), 'error');
            }
        }
        return $path;
    }

    private function plain(string $key, int $max): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST[$key] ?? ''))) ?? '');
        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
