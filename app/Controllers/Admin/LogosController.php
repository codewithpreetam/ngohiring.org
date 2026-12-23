<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Request;
use App\Services\Logos\LogoCache;
use App\Services\Logos\Logos;
use App\Services\Scraper\LogoFinder;

/** Logo coverage: how many employers and opportunity providers have a logo, and the ones still missing. */
final class LogosController extends Base
{
    public function index(): void
    {
        $this->auth('content.manage');
        $icon = LogoFinder::ICON_SERVICE . '%';
        $orgs = DB::all("SELECT o.id, o.name, o.slug, o.website, o.logo_checked_at, o.wd_checked_at,
                (SELECT COUNT(*) FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published') live
            FROM organisations o
            WHERE (o.logo_url IS NULL OR o.logo_url = '' OR o.logo_url LIKE ?) AND EXISTS (SELECT 1 FROM jobs j2 WHERE j2.organisation_id = o.id AND j2.status = 'published')
            ORDER BY live DESC, o.name LIMIT 60", [$icon]);
        Logos::syncProviders();
        $provs = [];
        foreach (DB::all("SELECT p.id, p.name, p.website, p.checked_at,
                (SELECT COUNT(*) FROM opportunities x WHERE x.provider = p.name AND x.status = 'published') live
            FROM providers p WHERE (p.logo_url IS NULL OR p.logo_url = '') ORDER BY live DESC, p.name LIMIT 200") as $p) {
            if ((int) $p['live'] > 0 && Logos::forOpportunity(['provider' => $p['name']]) === '' && count($provs) < 60) {
                $provs[] = $p;
            }
        }
        // Search any organisation or provider, with or without a logo, to add or replace it by hand.
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $found = [];
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            foreach (DB::all("SELECT id, name, website, logo_url, logo_source, (SELECT COUNT(*) FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published') live FROM organisations o WHERE name LIKE ? ORDER BY live DESC, name LIMIT 25", [$like]) as $r) {
                $found[] = ['org', $r];
            }
            foreach (DB::all("SELECT id, name, website, logo_url, logo_source, (SELECT COUNT(*) FROM opportunities x WHERE x.provider = p.name AND x.status = 'published') live FROM providers p WHERE name LIKE ? ORDER BY live DESC, name LIMIT 25", [$like]) as $r) {
                $found[] = ['provider', $r];
            }
        }
        $this->view('logos/index', ['cov' => Logos::coverage(), 'orgs' => $orgs, 'provs' => $provs, 'gd' => LogoCache::supported(), 'q' => $q, 'found' => $found], 'Logos');
    }

    /** Look up more logos now (Wikidata, official websites), about a minute of work. */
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
        $this->done(sprintf('Checked %d organisations and found %d new logos%s. Press the button again to check more.', $a['checked'] + $b['checked'], $found,
            $b['stored'] ? ', and stored ' . $b['stored'] . ' logos as fast local copies' : ''), admin_url('logos'));
    }

    /** Set a logo by hand: an image file, or the address of the organisation's logo. */
    public function set(): void
    {
        $this->auth('content.manage');
        $kind = Request::str('kind', 10) === 'provider' ? 'provider' : 'org';
        $id = Request::int('id');
        $table = $kind === 'provider' ? 'providers' : 'organisations';
        $row = $id ? DB::one("SELECT id, name, logo_url FROM {$table} WHERE id = ?", [$id]) : null;
        if (!$row) {
            $this->done('Not found.', admin_url('logos'), 'error');
        }
        $key = $kind . '-' . $id;
        $logo = null;
        $origin = null;
        if (Request::str('clear', 2) === '1') {
            LogoCache::forget($row['logo_url']);
            // Cleared by hand: the finder does not look again for this one (an admin decision), until a logo is set here.
            $table === 'providers'
                ? DB::run("UPDATE providers SET logo_url = NULL, logo_origin = NULL, logo_source = 'cleared', checked_at = '2999-01-01 00:00:00' WHERE id = ?", [$id])
                : DB::run("UPDATE organisations SET logo_url = NULL, logo_origin = NULL, logo_source = 'cleared', logo_checked_at = '2999-01-01 00:00:00', wd_checked_at = '2999-01-01 00:00:00' WHERE id = ?", [$id]);
            Audit::log('logos.clear', $kind === 'provider' ? 'provider' : 'organisation', $id);
            \App\Core\Cache::flush();
            \App\Core\PageCache::flush();
            $this->done('Logo removed for ' . $row['name'] . '. Its initials show instead.', back_url(admin_url('logos')));
        }
        if (!empty($_FILES['file']['tmp_name']) && ($_FILES['file']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) $_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true) || $_FILES['file']['size'] > 4 * 1048576 || !is_uploaded_file($_FILES['file']['tmp_name'])) {
                $this->done('Upload a PNG, JPG, WebP or GIF image under 4 MB.', admin_url('logos'), 'error');
            }
            $logo = LogoCache::fromBytes((string) file_get_contents($_FILES['file']['tmp_name']), $key);
            if (!$logo) {
                $this->done('That image could not be used (too small, or blank on a white background).', admin_url('logos'), 'error');
            }
        } else {
            $url = LogoFinder::clean(Request::str('url', 500));
            if (!$url) {
                $this->done('Paste the full https:// address of the logo image, or upload the file.', admin_url('logos'), 'error');
            }
            $logo = LogoCache::store(LogoFinder::http(), $url, $key);
            if (!$logo) {
                $this->done('That address did not give a usable image. Check that it opens an image, not a web page.', admin_url('logos'), 'error');
            }
            $origin = $url;
        }
        if ($row['logo_url'] !== $logo) {
            LogoCache::forget($row['logo_url']);
        }
        if ($kind === 'provider') {
            DB::run('UPDATE providers SET logo_url = ?, logo_origin = ?, logo_source = ?, updated_at = ? WHERE id = ?', [$logo, $origin, 'admin', now_utc(), $id]);
        } else {
            DB::run('UPDATE organisations SET logo_url = ?, logo_origin = ?, logo_source = ?, logo_checked_at = ?, updated_at = ? WHERE id = ?', [$logo, $origin, 'admin', now_utc(), now_utc(), $id]);
        }
        Audit::log('logos.set', $kind === 'provider' ? 'provider' : 'organisation', $id);
        \App\Core\Cache::flush();
        \App\Core\PageCache::flush();
        $this->done('Logo saved for ' . $row['name'] . '.', back_url(admin_url('logos')));
    }
}
