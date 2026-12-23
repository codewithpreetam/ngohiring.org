<?php
declare(strict_types=1);

namespace App\Services\Logos;

use App\Core\DB;
use App\Core\Http;
use App\Services\Scraper\LogoFinder;

/**
 * Logo coverage for everything listed on the site: employers with live jobs (organisations) and the
 * organisations behind fellowships, scholarships, grants, tenders and events (providers).
 *
 * Each run, a little at a time:
 *   1. employers: their own website and job data (LogoFinder), then Wikidata;
 *   2. opportunity providers: an employer with the same name, then Wikidata, then the official website Wikidata gives;
 *   3. every logo found is stored as a small WebP copy on this site (LogoCache).
 * Nothing is looked up twice within RECHECK_DAYS; a logo set by an admin is never replaced.
 */
final class Logos
{
    public const RECHECK_DAYS = 45;

    /** @var array<string,string>|null name key => logo */
    private static ?array $map = null;

    /** Logo for an opportunity: its organisation's, else its provider's (matched by name), else ''. */
    public static function forOpportunity(array $o): string
    {
        if (!empty($o['org_logo'])) {
            return (string) $o['org_logo'];
        }
        $name = trim((string) ($o['provider'] ?? ''));
        if ($name === '') {
            return '';
        }
        self::$map ??= self::loadMap();
        return self::$map[Wikidata::key($name)] ?? '';
    }

    /** @var array<string,string>|null name key => website */
    private static ?array $sites = null;

    /** Official website of an opportunity's provider (found with its logo), or ''. */
    public static function providerWebsite(string $name): string
    {
        if (self::$sites === null) {
            self::$sites = [];
            try {
                foreach (DB::all("SELECT name, website FROM organisations WHERE website IS NOT NULL AND website <> ''") as $r) {
                    self::$sites[Wikidata::key($r['name'])] = $r['website'];
                }
                foreach (DB::all("SELECT name_key, website FROM providers WHERE website IS NOT NULL AND website <> ''") as $r) {
                    self::$sites[$r['name_key']] = $r['website'];
                }
            } catch (\Throwable) {
            }
        }
        return self::$sites[Wikidata::key($name)] ?? '';
    }

    /** @return array<string,string> */
    private static function loadMap(): array
    {
        $map = [];
        try {
            foreach (DB::all("SELECT name, logo_url FROM organisations WHERE logo_url IS NOT NULL AND logo_url <> '' AND logo_url NOT LIKE ?", [LogoFinder::ICON_SERVICE . '%']) as $r) {
                $map[Wikidata::key($r['name'])] = $r['logo_url'];
            }
            foreach (DB::all("SELECT name_key, logo_url FROM providers WHERE logo_url IS NOT NULL AND logo_url <> ''") as $r) {
                $map[$r['name_key']] = $r['logo_url'];
            }
        } catch (\Throwable) {
        }
        return $map;
    }

    /** Coverage figures for the admin page. */
    public static function coverage(): array
    {
        $icon = LogoFinder::ICON_SERVICE . '%';
        $org = DB::one("SELECT COUNT(*) total, SUM(o.logo_url IS NOT NULL AND o.logo_url <> '' AND o.logo_url NOT LIKE ?) has_logo
            FROM organisations o WHERE EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published')", [$icon]) ?: [];
        self::syncProviders();
        self::$map = null;
        $names = DB::col("SELECT DISTINCT provider FROM opportunities WHERE status = 'published' AND provider IS NOT NULL AND provider <> ''");
        $withLogo = 0;
        foreach ($names as $n) {
            if (self::forOpportunity(['provider' => $n]) !== '') {
                $withLogo++;
            }
        }
        $opps = DB::one("SELECT COUNT(*) n FROM opportunities WHERE status = 'published'") ?: ['n' => 0];
        $oppWith = 0;
        foreach (DB::all("SELECT provider FROM opportunities WHERE status = 'published'") as $r) {
            if (self::forOpportunity($r) !== '') {
                $oppWith++;
            }
        }
        return [
            'orgs' => (int) ($org['total'] ?? 0), 'orgs_logo' => (int) ($org['has_logo'] ?? 0),
            'providers' => count($names), 'providers_logo' => $withLogo,
            'opps' => (int) $opps['n'], 'opps_logo' => $oppWith,
            'local' => (int) DB::val("SELECT COUNT(*) FROM organisations WHERE logo_url LIKE ?", [LogoCache::DIR . '/%'])
                + (int) DB::val("SELECT COUNT(*) FROM providers WHERE logo_url LIKE ?", [LogoCache::DIR . '/%']),
        ];
    }

    /** One provider row for every organisation named on a live opportunity. */
    public static function syncProviders(): void
    {
        $now = now_utc();
        foreach (DB::col("SELECT DISTINCT provider FROM opportunities WHERE status IN ('published','scheduled') AND provider IS NOT NULL AND provider <> ''") as $name) {
            $key = Wikidata::key((string) $name);
            if ($key === '' || strlen($key) > 190) {
                continue;
            }
            DB::run('INSERT IGNORE INTO providers (name, name_key, created_at, updated_at) VALUES (?, ?, ?, ?)', [mb_substr((string) $name, 0, 200), $key, $now, $now]);
        }
    }

    /**
     * Find and store logos for up to $limit employers and providers within $seconds.
     * @return array{checked:int, found:int, stored:int}
     */
    public static function run(int $limit = 40, int $seconds = 120, bool $force = false, ?callable $log = null): array
    {
        $stop = microtime(true) + max(10, $seconds);
        $stats = ['checked' => 0, 'found' => 0, 'stored' => 0];
        $site = LogoFinder::http();
        $wd = Wikidata::http();
        $cut = gmdate('Y-m-d H:i:s', time() - ($force ? 3600 : self::RECHECK_DAYS * 86400));
        $icon = LogoFinder::ICON_SERVICE . '%';

        // 1. Employers with live jobs and no real logo, which their website and job data did not give.
        $orgs = DB::all("SELECT o.id, o.name, o.website, COALESCE(o.country_code, (SELECT j3.country_code FROM jobs j3 WHERE j3.organisation_id = o.id AND j3.status = 'published' AND j3.country_code IS NOT NULL GROUP BY j3.country_code ORDER BY COUNT(*) DESC LIMIT 1)) cc FROM organisations o
            WHERE (o.logo_url IS NULL OR o.logo_url = '' OR o.logo_url LIKE ?) AND (o.wd_checked_at IS NULL OR o.wd_checked_at < ?)
              AND EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published')
            ORDER BY (SELECT COUNT(*) FROM jobs j2 WHERE j2.organisation_id = o.id AND j2.status = 'published') DESC, o.id
            LIMIT " . max(1, $limit), [$icon, $cut]);
        foreach ($orgs as $o) {
            if (microtime(true) > $stop) {
                break;
            }
            $stats['checked']++;
            DB::run('UPDATE organisations SET wd_checked_at = ? WHERE id = ?', [now_utc(), $o['id']]);
            $website = $o['website'] ?: self::siteFromJobPages((int) $o['id'], (string) $o['name'], $site);
            [$logo, $website, $source] = self::lookup($o['name'], $website, $site, $wd, $o['cc'] ?: null);
            if ($website && empty($o['website'])) {
                DB::run("UPDATE organisations SET website = ? WHERE id = ? AND (website IS NULL OR website = '')", [$website, $o['id']]);
            }
            if ($logo) {
                $stored = self::localise($logo, 'org-' . $o['id'], $site, $wd);
                if ($stored) {
                    DB::run("UPDATE organisations SET logo_url = ?, logo_origin = ?, logo_source = ?, logo_checked_at = ?, updated_at = ?
                        WHERE id = ? AND (logo_url IS NULL OR logo_url = '' OR logo_url LIKE ?)", [$stored, $logo, $source, now_utc(), now_utc(), $o['id'], $icon]);
                    $stats['found']++;
                    $log && $log('info', 'Logo found for ' . $o['name'] . ' (' . $source . ').');
                }
            }
        }

        // 2. Organisations behind fellowships, grants, tenders and events.
        self::syncProviders();
        $orgLogos = [];
        foreach (DB::all("SELECT name, logo_url FROM organisations WHERE logo_url IS NOT NULL AND logo_url <> '' AND logo_url NOT LIKE ?", [$icon]) as $r) {
            $orgLogos[Wikidata::key($r['name'])] = $r['logo_url'];
        }
        $provs = DB::all("SELECT p.id, p.name, p.name_key, p.website, (SELECT COALESCE(x2.country_code, x2.location) FROM opportunities x2 WHERE x2.provider = p.name AND COALESCE(x2.country_code, x2.location) IS NOT NULL GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 1) cc FROM providers p
            WHERE (p.logo_url IS NULL OR p.logo_url = '') AND (p.checked_at IS NULL OR p.checked_at < ?)
            ORDER BY (SELECT COUNT(*) FROM opportunities x WHERE x.provider = p.name AND x.status = 'published') DESC, p.id
            LIMIT " . max(1, $limit), [$cut]);
        foreach ($provs as $p) {
            if (microtime(true) > $stop) {
                break;
            }
            $stats['checked']++;
            DB::run('UPDATE providers SET checked_at = ? WHERE id = ?', [now_utc(), $p['id']]);
            if (isset($orgLogos[$p['name_key']])) {
                DB::run('UPDATE providers SET logo_url = ?, logo_source = ?, updated_at = ? WHERE id = ?', [$orgLogos[$p['name_key']], 'employer', now_utc(), $p['id']]);
                $stats['found']++;
                continue;
            }
            [$logo, $website, $source] = self::lookup($p['name'], $p['website'], $site, $wd, $p['cc'] ?: null);
            if ($website && empty($p['website'])) {
                DB::run('UPDATE providers SET website = ? WHERE id = ?', [$website, $p['id']]);
            }
            if ($logo && ($stored = self::localise($logo, 'provider-' . $p['id'], $site, $wd))) {
                DB::run('UPDATE providers SET logo_url = ?, logo_origin = ?, logo_source = ?, updated_at = ? WHERE id = ?', [$stored, $logo, $source, now_utc(), $p['id']]);
                $stats['found']++;
                $log && $log('info', 'Logo found for ' . $p['name'] . ' (' . $source . ').');
            }
        }

        // 3. Keep a fast local copy of logos that are still linked from other sites.
        foreach (DB::all("SELECT id, logo_url FROM organisations WHERE logo_url LIKE 'https://%' AND logo_url NOT LIKE ? AND logo_origin IS NULL
            AND EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = organisations.id AND j.status = 'published') ORDER BY id LIMIT " . max(1, $limit), [$icon]) as $o) {
            if (microtime(true) > $stop) {
                break;
            }
            $stored = self::localise($o['logo_url'], 'org-' . $o['id'], $site, $wd);
            // Remember the original either way, so a file that cannot be stored is not fetched again every run.
            DB::run('UPDATE organisations SET logo_url = ?, logo_origin = ? WHERE id = ? AND logo_url = ?', [$stored ?: $o['logo_url'], $o['logo_url'], $o['id'], $o['logo_url']]);
            if ($stored && $stored !== $o['logo_url']) {
                $stats['stored']++;
            }
        }
        self::$map = null;
        return $stats;
    }

    /**
     * Logo for an organisation name: Wikidata's logo, else the logo on the official website.
     * @return array{0:?string,1:?string,2:string} [logo URL, website, source]
     */
    public static function lookup(string $name, ?string $website, Http $site, Http $wd, ?string $country = null): array
    {
        $hit = Wikidata::find($wd, $name, $country);
        $website = $website ?: ($hit['website'] ?? null);
        if (!empty($hit['logo'])) {
            return [$hit['logo'], $website, 'wikidata'];
        }
        if ($website && !LogoFinder::isSocial($website)) {
            $found = LogoFinder::discover($site, [[$website, 'site']]);
            if ($found) {
                return [$found, $website, 'website'];
            }
        }
        return [null, $website, ''];
    }

    /**
     * The organisation's own website, from links on its job pages (job boards such as Development Wala link to the
     * employer's careers page or application form). Only a site whose name clearly matches the organisation counts.
     */
    public static function siteFromJobPages(int $orgId, string $name, Http $http): ?string
    {
        $urls = DB::col("SELECT DISTINCT COALESCE(source_url, apply_url) FROM jobs WHERE organisation_id = ? AND status = 'published' AND COALESCE(source_url, apply_url) IS NOT NULL ORDER BY id DESC LIMIT 2", [$orgId]);
        foreach ($urls as $u) {
            if (!is_string($u) || LogoFinder::isSocial($u)) {
                continue;
            }
            try {
                $res = $http->get($u, ['Accept: text/html']);
            } catch (\Throwable) {
                continue;
            }
            if ($res['status'] !== 200) {
                continue;
            }
            // Links on the page, plus the subdomain of hosted application forms (indusaction.zohorecruit.com → indusaction).
            $text = $res['body'];
            if (preg_match_all('#https?://([a-z0-9-]+)\.(?:zohorecruit|keka|darwinbox|freshteam|recruitee|bamboohr|breezy|workable|teamtailor)\.[a-z.]+#i', $text, $m)) {
                foreach (array_unique($m[1]) as $sub) {
                    foreach (['.org', '.in', '.org.in', '.com'] as $tld) {
                        $text .= ' https://' . strtolower($sub) . $tld . '/ ';
                    }
                }
            }
            foreach (LogoFinder::websiteGuesses($name, $text) as $guess) {
                if (self::host($guess) === self::host($u)) {
                    continue; // the job board itself
                }
                try {
                    $home = $http->get($guess, ['Accept: text/html']);
                } catch (\Throwable) {
                    continue;
                }
                // The home page must name the organisation, so a guessed domain belonging to someone else is never used.
                if ($home['status'] === 200 && self::pageNames($home['body'], $name)) {
                    return $guess;
                }
            }
        }
        return null;
    }

    private static function host(string $u): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST))) ?? '';
    }

    /** True when the page's title or main text contains the organisation's name (or its acronym in brackets). */
    private static function pageNames(string $html, string $name): bool
    {
        $text = Wikidata::key(mb_substr(strip_tags($html), 0, 200000));
        foreach (Wikidata::variants($name) as $v) {
            $k = Wikidata::key($v);
            if (strlen($k) >= 4 && str_contains($text, $k)) {
                return true;
            }
        }
        return (bool) (preg_match('/\(([A-Za-z]{3,10})\)/', $name, $a) && preg_match('/\b' . preg_quote($a[1], '/') . '\b/', strip_tags($html)));
    }

    /** Store a local copy (falling back to the original file for small Wikimedia images); null if unusable. */
    private static function localise(string $url, string $key, Http $site, Http $wd): ?string
    {
        $wiki = str_starts_with($url, 'https://upload.wikimedia.org/');
        if (!LogoCache::supported()) {
            return $url;
        }
        $stored = LogoCache::store($wiki ? $wd : $site, $url, $key);
        if (!$stored && $wiki && ($orig = Wikidata::commonsOriginal($url))) {
            $stored = LogoCache::store($wd, $orig, $key);
        }
        return $stored;
    }
}
