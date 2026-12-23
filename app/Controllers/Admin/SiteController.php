<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Request;
use App\Core\Sanitizer;
use App\Core\Uploader;

/** Static pages, organisations, categories and the media library. */
final class SiteController extends Base
{
    /* ---------- Pages ---------- */

    public function pages(): void
    {
        $this->auth('content.manage');
        $this->view('pages/index', ['pages' => DB::all('SELECT id, slug, title, show_in_footer, updated_at FROM pages ORDER BY title')], 'Pages');
    }

    public function pageEdit(array $p): void
    {
        $this->auth('content.manage');
        $page = ($p['id'] ?? 'new') === 'new' ? ['id' => 0, 'slug' => '', 'title' => '', 'body' => '', 'seo_title' => '', 'seo_description' => '', 'show_in_footer' => 0]
            : DB::one('SELECT * FROM pages WHERE id = ?', [(int) $p['id']]);
        if (!$page) {
            abort(404);
        }
        if (trim((string) ($page['blocks'] ?? '')) === '' || $page['blocks'] === '[]') {
            // Pages written with the classic editor open as one text block (nothing is lost).
            $page['blocks'] = json_encode(trim((string) $page['body']) !== ''
                ? [['type' => 'text', 'html' => (string) $page['body'], 'align' => 'left']]
                : [['type' => 'heading', 'kicker' => '', 'text' => 'Section heading', 'size' => 'lg', 'align' => 'left'], ['type' => 'text', 'html' => '<p>Start writing here…</p>', 'align' => 'left']]);
        }
        $this->view('pages/form', ['page' => $page, 'categories' => \App\Services\Blocks::categoryOptions()], $page['id'] ? 'Edit page: ' . $page['title'] : 'New page');
    }

    public function pageSave(): void
    {
        $me = $this->auth('content.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM pages WHERE id = ?', [$id]) : null;
        $title = Request::str('title', 200);
        if ($title === '') {
            $this->done('Title is required.', back_url(admin_url('pages')), 'error');
        }
        $reserved = ['jobs', 'blog', 'news', 'adminhiring', 'organisations', 'services', 'contact', 'career-services', 'job-alerts', 'fellowships', 'scholarships', 'grants', 'schemes', 'opportunities', 'report', 'newsletter', 'api', 'feed', 'sitemaps', 'assets', 'uploads'];
        $slug = $old ? $old['slug'] : $this->uniqueSlug('pages', Request::str('slug', 120) ?: $title);
        if (!$old && in_array($slug, $reserved, true)) {
            $slug .= '-page';
        }
        $data = [
            'title' => $title, 'slug' => $slug,
            'blocks' => json_encode($blocks = \App\Services\Blocks::normalize(Request::text('blocks', 800000)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'body' => \App\Services\Blocks::web($blocks),
            'seo_title' => Request::str('seo_title', 200) ?: null,
            'seo_description' => Request::str('seo_description', 320) ?: null,
            'show_in_footer' => Request::int('show_in_footer') ? 1 : 0,
            'updated_by' => $me['id'], 'updated_at' => now_utc(),
        ];
        if ($old) {
            DB::update('pages', $data, 'id = :id', ['id' => $id]);
        } else {
            $id = DB::insert('pages', $data + ['created_at' => now_utc()]);
        }
        Audit::log($old ? 'page.update' : 'page.create', 'page', $id);
        $note = $old ? '' : ' It is live at /' . $slug . '.';
        $this->done('Page saved.' . $note, admin_url('pages/' . $id . '/edit'));
    }

    /** Live preview for the page builder, styled with the public site CSS. */
    public function pagePreview(): void
    {
        $this->auth('content.manage');
        $html = \App\Services\Blocks::web(\App\Services\Blocks::normalize(Request::text('blocks', 800000)));
        ob_start();
        partial('partials/icons');
        $icons = ob_get_clean();
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="' . e(asset('css/app.css')) . '"><style>a{pointer-events:none}</style></head><body>'
            . '<div hidden>' . $icons . '</div><section class="page-head"><div class="container"><h1>' . e(Request::str('title', 200) ?: 'Page title') . '</h1></div></section>'
            . '<div class="container">' . $html . '</div><div style="height:40px"></div></body></html>';
        exit;
    }

    /* ---------- Organisations ---------- */

    public function orgs(): void
    {
        $this->auth('content.manage');
        $q = $this->q('q');
        $flag = $this->q('flag', ['verified', 'featured', 'no_logo', 'listed', 'listed_no_logo']);
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = 'o.name LIKE :q';
            $p['q'] = "%{$q}%";
        }
        $w[] = match ($flag) { 'verified' => 'o.is_verified = 1', 'featured' => 'o.is_featured = 1', 'no_logo' => "(o.logo_url IS NULL OR o.logo_url = '')", 'listed' => \App\Services\Logos\Logos::LISTED,
            'listed_no_logo' => "(o.logo_url IS NULL OR o.logo_url = '') AND " . \App\Services\Logos\Logos::LISTED, default => '1=1' };
        $where = implode(' AND ', $w);
        $pg = $this->paginate("SELECT COUNT(*) FROM organisations o WHERE {$where}", $p, 40);
        $orgs = DB::all("SELECT o.*, (SELECT COUNT(*) FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published') live,
                (SELECT COUNT(*) FROM opportunities x WHERE x.organisation_id = o.id AND x.status = 'published') live_opps
            FROM organisations o WHERE {$where} ORDER BY (live + live_opps) DESC, o.name LIMIT {$pg->perPage} OFFSET {$pg->offset}", $p);
        $this->view('orgs/index', ['orgs' => $orgs, 'pg' => $pg, 'filters' => compact('q', 'flag')], 'Organisations');
    }

    public function orgEdit(array $p): void
    {
        $this->auth('content.manage');
        $org = ($p['id'] ?? 'new') === 'new' ? ['id' => 0, 'name' => '', 'website' => '', 'logo_url' => '', 'description' => '', 'org_type' => '', 'city' => '', 'country_code' => 'IN', 'linkedin_url' => '', 'is_verified' => 0, 'is_featured' => 0]
            : DB::one('SELECT * FROM organisations WHERE id = ?', [(int) $p['id']]);
        if (!$org) {
            abort(404);
        }
        $this->view('orgs/form', ['org' => $org, 'countries' => DB::all('SELECT code, name FROM countries ORDER BY name')], $org['id'] ? 'Edit organisation' : 'New organisation');
    }

    public function orgSave(): void
    {
        $this->auth('content.manage');
        $id = Request::int('id');
        $old = $id ? DB::one('SELECT * FROM organisations WHERE id = ?', [$id]) : null;
        $name = Request::str('name', 200);
        if ($name === '') {
            $this->done('Name is required.', back_url(admin_url('organisations')), 'error');
        }
        $logoIn = Request::str('logo_url', 500);
        // A logo kept on this site (/uploads/…) is a path, not a full address: keep it as it is.
        $logo = preg_match('#^/uploads/[A-Za-z0-9/_.-]+$#', $logoIn) && !str_contains($logoIn, '..') ? $logoIn : Sanitizer::url($logoIn);
        if (!empty($_FILES['logo']['name'])) {
            try {
                $up = Uploader::image($_FILES['logo'], 2 * 1024 * 1024, 600);
                $logo = $up['url'];
                DB::insert('media_library', ['path' => $up['path'], 'original_name' => mb_substr((string) $_FILES['logo']['name'], 0, 255), 'mime' => $up['mime'], 'size' => $up['size'], 'width' => $up['width'], 'height' => $up['height'], 'alt_text' => $name . ' logo', 'uploaded_by' => $this->me['id'], 'created_at' => now_utc()]);
            } catch (\Throwable $e) {
                $this->done('Logo upload failed: ' . $e->getMessage(), back_url(admin_url('organisations')), 'error');
            }
        }
        $cc = strtoupper(Request::str('country_code', 2));
        $data = [
            'name' => $name,
            'website' => Sanitizer::url(Request::str('website', 500)),
            'logo_url' => $logo,
            'description' => Request::text('description', 5000) ?: null,
            'org_type' => Request::str('org_type', 60) ?: null,
            'city' => Request::str('city', 100) ?: null,
            'country_code' => preg_match('/^[A-Z]{2}$/', $cc) ? $cc : null,
            'linkedin_url' => Sanitizer::url(Request::str('linkedin_url', 500)),
            'is_verified' => Request::int('is_verified') ? 1 : 0,
            'is_featured' => Request::int('is_featured') ? 1 : 0,
            'updated_at' => now_utc(),
        ];
        if ($old) {
            DB::update('organisations', $data, 'id = :id', ['id' => $id]);
            if ((string) ($old['logo_url'] ?? '') !== (string) $logo) {
                // Set by hand: never replaced by the automatic finder (an empty logo lets the finder look again).
                DB::run('UPDATE organisations SET logo_source = ?, logo_origin = NULL, logo_checked_at = ?, wd_checked_at = NULL WHERE id = ?', [$logo ? 'admin' : null, $logo ? now_utc() : null, $id]);
            }
            if ($old['name'] !== $name) {
                DB::run('UPDATE jobs SET org_name = ? WHERE organisation_id = ?', [$name, $id]);
            }
        } else {
            $id = DB::insert('organisations', $data + ['slug' => $this->uniqueSlug('organisations', $name), 'created_at' => now_utc()]);
        }
        // Keep a small, fast copy of the logo on this site (an address from another site, or a large upload).
        if ($logo && !\App\Services\Logos\LogoCache::isLocal($logo) && (string) ($old['logo_url'] ?? '') !== (string) $logo && !str_ends_with(strtolower((string) parse_url($logo, PHP_URL_PATH)), '.svg')) {
            $fast = str_starts_with($logo, '/') ? (is_file(BASE_PATH . '/public' . $logo) ? \App\Services\Logos\LogoCache::fromBytes((string) file_get_contents(BASE_PATH . '/public' . $logo), 'org-' . $id) : null)
                : \App\Services\Logos\LogoCache::store(\App\Services\Scraper\LogoFinder::http(), $logo, 'org-' . $id);
            if ($fast && $fast !== $logo) {
                DB::run('UPDATE organisations SET logo_url = ?, logo_origin = ? WHERE id = ?', [$fast, str_starts_with($logo, 'https://') ? $logo : null, $id]);
            }
        }
        Audit::log($old ? 'org.update' : 'org.create', 'organisation', $id);
        $this->done('Organisation saved.', admin_url('organisations/' . $id . '/edit'));
    }

    /** Look up logos (by URL, nothing is downloaded) for organisations with live jobs and no logo. */
    public function orgFindLogos(): void
    {
        $this->auth('content.manage');
        @set_time_limit(180);
        $r = \App\Services\Scraper\LogoFinder::backfill(25, null, true, 60);
        $left = (int) DB::val("SELECT COUNT(*) FROM organisations o WHERE (o.logo_url IS NULL OR o.logo_url = '') AND EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published')");
        Audit::log('find_logos', 'organisation', null, $r);
        \App\Core\Cache::flush();
        if ($r['checked'] === 0) {
            $this->done($left ? "All {$left} organisations without a logo were looked up within the last hour. Their websites gave no usable logo (some block automated visits); filter by “Missing logo” and add a logo URL or upload one by hand."
                : 'Every organisation with live jobs has a logo.', admin_url('organisations'));
        }
        $this->done(sprintf('Checked %d organisations and found %d logos. %d organisations with live jobs still have no logo%s', $r['checked'], $r['found'], $left,
            $left ? ' — press the button again to check more, or add a logo URL by hand.' : '.'), admin_url('organisations'));
    }

    public function orgMerge(): void
    {
        $this->auth('content.delete');
        $from = Request::int('from');
        $into = Request::int('into');
        if (!$from || !$into || $from === $into) {
            $this->done('Choose two different organisations.', back_url(admin_url('organisations')), 'error');
        }
        $target = DB::one('SELECT * FROM organisations WHERE id = ?', [$into]);
        if (!$target) {
            abort(404);
        }
        DB::tx(function () use ($from, $into, $target) {
            DB::run('UPDATE jobs SET organisation_id = ?, org_name = ? WHERE organisation_id = ?', [$into, $target['name'], $from]);
            DB::run('UPDATE opportunities SET organisation_id = ? WHERE organisation_id = ?', [$into, $from]);
            DB::run('DELETE FROM organisations WHERE id = ?', [$from]);
        });
        Audit::log('org.merge', 'organisation', $into, ['from' => $from]);
        $this->done('Organisations merged.', admin_url('organisations/' . $into . '/edit'));
    }

    public function orgDelete(array $p): void
    {
        $this->auth('content.delete');
        $id = (int) $p['id'];
        if (DB::val('SELECT COUNT(*) FROM jobs WHERE organisation_id = ?', [$id]) > 0 || DB::val('SELECT COUNT(*) FROM opportunities WHERE organisation_id = ?', [$id]) > 0) {
            $this->done('This organisation still has jobs or opportunities. Merge it into another organisation instead.', back_url(admin_url('organisations')), 'error');
        }
        DB::run('UPDATE opportunities SET organisation_id = NULL WHERE organisation_id = ?', [$id]);
        DB::run('DELETE FROM organisations WHERE id = ?', [$id]);
        Audit::log('org.delete', 'organisation', $id);
        $this->done('Organisation deleted.', admin_url('organisations'));
    }

    /* ---------- Categories ---------- */

    public function categories(): void
    {
        $this->auth('content.manage');
        $cats = DB::all('SELECT c.*, (SELECT COUNT(*) FROM job_categories jc WHERE jc.category_id = c.id) jobs FROM categories c ORDER BY c.kind, c.sort_order, c.name');
        $this->view('categories', ['cats' => $cats], 'Categories & classification rules');
    }

    public function categorySave(): void
    {
        $this->auth('sources.manage');
        $id = Request::int('id');
        $name = Request::str('name', 120);
        if ($name === '') {
            $this->done('Name is required.', admin_url('categories'), 'error');
        }
        $data = [
            'name' => $name,
            'icon' => preg_replace('/[^a-z0-9-]/', '', Request::str('icon', 40)) ?: null,
            'description' => Request::text('description', 2000) ?: null,
            'keywords' => mb_substr(implode(', ', array_filter(array_map('trim', explode(',', strtolower(Request::text('keywords', 5000)))))), 0, 5000) ?: null,
            'sort_order' => Request::int('sort_order'),
            'updated_at' => now_utc(),
        ];
        if ($id) {
            DB::update('categories', $data, 'id = :id', ['id' => $id]);
        } else {
            $kind = Request::str('kind', 10) === 'content' ? 'content' : 'job';
            $id = DB::insert('categories', $data + ['kind' => $kind, 'slug' => $this->uniqueSlug('categories', $name), 'created_at' => now_utc()]);
        }
        \App\Services\Scraper\Classifier::reset();
        Audit::log('category.save', 'category', $id);
        $this->done('Category saved.', admin_url('categories'));
    }

    public function reclassify(): void
    {
        $this->auth('sources.manage');
        @set_time_limit(300);
        $n = 0;
        foreach (DB::all("SELECT id, title, description, summary FROM jobs WHERE status IN ('published','review','draft','scheduled')") as $j) {
            \App\Services\Scraper\Classifier::apply((int) $j['id'], $j['title'], plain_text((string) $j['description']) . ' ' . $j['summary']);
            $n++;
        }
        Audit::log('category.reclassify_all', null, null, ['jobs' => $n]);
        $this->done("Re-classified {$n} jobs (manual category choices were kept).", admin_url('categories'));
    }

    /* ---------- Media library ---------- */

    public function media(): void
    {
        $this->auth('content.manage');
        $pg = $this->paginate('SELECT COUNT(*) FROM media_library', [], 48);
        $items = DB::all("SELECT m.*, a.name uploader FROM media_library m LEFT JOIN admin_users a ON a.id = m.uploaded_by ORDER BY m.id DESC LIMIT {$pg->perPage} OFFSET {$pg->offset}");
        if (isset($_GET['json'])) {
            header('Content-Type: application/json');
            echo json_encode(['items' => array_map(static fn ($m) => ['id' => (int) $m['id'], 'url' => base_url() . '/' . ltrim($m['path'], '/'), 'alt' => $m['alt_text'], 'w' => $m['width'], 'h' => $m['height']], $items)], JSON_UNESCAPED_SLASHES);
            return;
        }
        $this->view('media', ['items' => $items, 'pg' => $pg], 'Media library');
    }

    public function mediaUpload(): void
    {
        $me = $this->auth('content.manage');
        $json = Request::wantsJson();
        try {
            if (empty($_FILES['file'])) {
                throw new \RuntimeException('No file received.');
            }
            $up = Uploader::image($_FILES['file']);
            $alt = Request::str('alt_text', 255);
            $id = DB::insert('media_library', ['path' => $up['path'], 'original_name' => mb_substr((string) $_FILES['file']['name'], 0, 255), 'mime' => $up['mime'], 'size' => $up['size'], 'width' => $up['width'], 'height' => $up['height'], 'alt_text' => $alt ?: null, 'uploaded_by' => $me['id'], 'created_at' => now_utc()]);
            Audit::log('media.upload', 'media', $id);
            if ($json) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'url' => $up['url'], 'id' => $id], JSON_UNESCAPED_SLASHES);
                return;
            }
            $this->done('Image uploaded and optimised (WebP).', admin_url('media'));
        } catch (\Throwable $e) {
            if ($json) {
                http_response_code(422);
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
                return;
            }
            $this->done('Upload failed: ' . $e->getMessage(), admin_url('media'), 'error');
        }
    }

    public function mediaDelete(array $p): void
    {
        $this->auth('content.delete');
        $m = DB::one('SELECT * FROM media_library WHERE id = ?', [(int) $p['id']]);
        if ($m) {
            $file = realpath(BASE_PATH . '/public/' . ltrim($m['path'], '/'));
            $root = realpath(BASE_PATH . '/public/uploads');
            if ($file && $root && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
                @unlink($file);
            }
            DB::run('DELETE FROM media_library WHERE id = ?', [$m['id']]);
            Audit::log('media.delete', 'media', (int) $m['id'], $m['path']);
        }
        $this->done('Image deleted.', admin_url('media'));
    }
}
