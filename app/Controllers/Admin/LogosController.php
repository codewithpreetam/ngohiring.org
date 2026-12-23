<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Request;
use App\Services\Logos\LogoCache;
use App\Services\Logos\Logos;
use App\Services\Scraper\LogoFinder;

/**
 * Logo coverage. Every employer and every organisation behind an opportunity is an organisation record that
 * keeps its logo for good, whether or not it has anything live, so a logo is only ever added once.
 */
final class LogosController extends Base
{
    private const COUNTS = "(SELECT COUNT(*) FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published') live_jobs,
        (SELECT COUNT(*) FROM opportunities x WHERE x.organisation_id = o.id AND x.status = 'published') live_opps";

    public function index(): void
    {
        $this->auth('content.manage');
        Logos::linkOpportunities();
        $icon = LogoFinder::ICON_SERVICE . '%';
        $orgs = DB::all('SELECT o.id, o.name, o.slug, o.website, o.logo_url, o.logo_source, ' . self::COUNTS . "
            FROM organisations o
            WHERE (o.logo_url IS NULL OR o.logo_url = '' OR o.logo_url LIKE ?) AND " . Logos::LISTED . '
            ORDER BY (live_jobs + live_opps) DESC, o.name LIMIT 80', [$icon]);
        // Search any organisation, with or without a logo or live listings, to add or replace its logo by hand.
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $found = [];
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $found = DB::all('SELECT o.id, o.name, o.slug, o.website, o.logo_url, o.logo_source, ' . self::COUNTS . ' FROM organisations o WHERE o.name LIKE ? ORDER BY (live_jobs + live_opps) DESC, o.name LIMIT 40', [$like]);
        }
        $this->view('logos/index', ['cov' => Logos::coverage(), 'orgs' => $orgs, 'gd' => LogoCache::supported(), 'q' => $q, 'found' => $found], 'Logos');
    }

    /** Look up more logos now (official websites, Wikidata), about two minutes of work. */
    public function run(): void
    {
        $this->auth('content.manage');
        @set_time_limit(180);
        $a = LogoFinder::backfill(25, null, false, 45);
        $b = Logos::run(40, 75, true);
        Audit::log('logos.run', 'organisation', null, ['site' => $a, 'more' => $b]);
        \App\Core\Cache::flush();
        \App\Core\PageCache::flush();
        $found = $a['found'] + $b['found'];
        $this->done(sprintf('Checked %d organisations and found %d new logos%s. Each logo is saved on its organisation for good. Press the button again to check more.', $a['checked'] + $b['checked'], $found,
            $b['stored'] ? ', and stored ' . $b['stored'] . ' logos as fast local copies' : ''), admin_url('logos'));
    }

    /** Set a logo by hand: an image file, or the address of the organisation's logo. */
    public function set(): void
    {
        $this->auth('content.manage');
        $id = Request::int('id');
        $row = $id ? DB::one('SELECT id, name, logo_url FROM organisations WHERE id = ?', [$id]) : null;
        if (!$row) {
            $this->done('Not found.', admin_url('logos'), 'error');
        }
        $key = 'org-' . $id;
        $logo = null;
        $origin = null;
        if (Request::str('clear', 2) === '1') {
            LogoCache::forget($row['logo_url']);
            // Cleared by hand: the finder does not look again for this one (an admin decision), until a logo is set here.
            DB::run("UPDATE organisations SET logo_url = NULL, logo_origin = NULL, logo_source = 'cleared', logo_checked_at = '2999-01-01 00:00:00', wd_checked_at = '2999-01-01 00:00:00' WHERE id = ?", [$id]);
            Audit::log('logos.clear', 'organisation', $id);
            \App\Core\Cache::flush();
            \App\Core\PageCache::flush();
            $this->done('Logo removed for ' . $row['name'] . '. Its initials show instead.', back_url(admin_url('logos')));
        }
        if (!empty($_FILES['file']['tmp_name']) && ($_FILES['file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) $_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) || $_FILES['file']['size'] > 4 * 1048576 || !is_uploaded_file($_FILES['file']['tmp_name'])) {
                $this->done('Upload a PNG, JPG, WebP or GIF image under 4 MB.', back_url(admin_url('logos')), 'error');
            }
            $logo = LogoCache::fromBytes((string) file_get_contents($_FILES['file']['tmp_name']), $key);
            if (!$logo) {
                $this->done('That image could not be used (too small, or blank on a white background).', back_url(admin_url('logos')), 'error');
            }
        } else {
            $url = LogoFinder::clean(Request::str('url', 500));
            if (!$url) {
                $this->done('Paste the full https:// address of the logo image, or upload the file.', back_url(admin_url('logos')), 'error');
            }
            $logo = LogoCache::store(LogoFinder::http(), $url, $key);
            if (!$logo) {
                $this->done('That address did not give a usable image. Check that it opens an image, not a web page.', back_url(admin_url('logos')), 'error');
            }
            $origin = $url;
        }
        if ($row['logo_url'] !== $logo) {
            LogoCache::forget($row['logo_url']);
        }
        DB::run('UPDATE organisations SET logo_url = ?, logo_origin = ?, logo_source = ?, logo_checked_at = ?, updated_at = ? WHERE id = ?', [$logo, $origin, 'admin', now_utc(), now_utc(), $id]);
        Audit::log('logos.set', 'organisation', $id);
        \App\Core\Cache::flush();
        \App\Core\PageCache::flush();
        $this->done('Logo saved for ' . $row['name'] . '. It shows on all its jobs and opportunities, now and in future.', back_url(admin_url('logos')));
    }
}
