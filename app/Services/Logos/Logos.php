<?php
declare(strict_types=1);

namespace App\Services\Logos;

use App\Core\DB;
use App\Core\Http;
use App\Services\Scraper\LogoFinder;

/**
 * Logos for every organisation listed on the site. Each employer (jobs) and each organisation behind a
 * fellowship, scholarship, grant, tender or event is one organisation record, and its logo is saved on that
 * record for good: it stays when the organisation has nothing live, and shows again on its next job or
 * opportunity without anyone adding it again.
 *
 * Each run, a little at a time:
 *   0. opportunities are linked to their organisation (created the first time a name is seen);
 *   1. organisations with live jobs or opportunities and no logo: their own website (also found through
 *      their job and opportunity pages), then Wikidata;
 *   2. every logo is kept as a small WebP copy on this site (LogoCache).
 * Nothing is looked up twice within RECHECK_DAYS; a logo set by an admin is never replaced.
 */
final class Logos
{
    public const RECHECK_DAYS = 45;

    /** @var array<int,string>|null organisation id => logo */
    private static ?array $byId = null;
    /** @var array<string,string>|null name key => logo (opportunities not yet linked) */
    private static ?array $map = null;
    /** @var array<string,string>|null name key => website */
    private static ?array $sites = null;

    /** SQL: the organisation has a live job or a live opportunity. */
    public const LISTED = "(EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published')
        OR EXISTS (SELECT 1 FROM opportunities x WHERE x.organisation_id = o.id AND x.status = 'published'))";

    /** Logo for an opportunity: its organisation's (or one with the same name), else ''. */
    public static function forOpportunity(array $o): string
    {
        if (!empty($o['org_logo'])) {
            return (string) $o['org_logo'];
        }
        self::load();
        if (!empty($o['organisation_id']) && isset(self::$byId[(int) $o['organisation_id']])) {
            return self::$byId[(int) $o['organisation_id']];
        }
        $name = trim((string) ($o['provider'] ?? ''));
        return $name === '' ? '' : (self::$map[Wikidata::key($name)] ?? '');
    }

    /** Official website of an opportunity's organisation, or ''. */
    public static function providerWebsite(string $name): string
    {
        self::load();
        return self::$sites[Wikidata::key($name)] ?? '';
    }

    private static function load(): void
    {
        if (self::$byId !== null) {
            return;
        }
        self::$byId = self::$map = self::$sites = [];
        try {
            foreach (DB::all("SELECT id, name, website, logo_url FROM organisations WHERE (logo_url IS NOT NULL AND logo_url <> '' AND logo_url NOT LIKE ?) OR (website IS NOT NULL AND website <> '')", [LogoFinder::ICON_SERVICE . '%']) as $r) {
                $k = Wikidata::key($r['name']);
                if ($r['logo_url'] && !LogoFinder::isFallback($r['logo_url'])) {
                    self::$byId[(int) $r['id']] = $r['logo_url'];
                    self::$map[$k] = $r['logo_url'];
                }
                if ($r['website']) {
                    self::$sites[$k] = $r['website'];
                }
            }
        } catch (\Throwable) {
        }
    }

    private static function reset(): void
    {
        self::$byId = self::$map = self::$sites = null;
    }

    /**
     * Link opportunities to their organisation record (created the first time its name is seen), so the
     * organisation, its logo and its website are kept in one place. @return int opportunities linked
     */
    public static function linkOpportunities(int $limit = 2000): int
    {
        $n = 0;
        foreach (DB::all("SELECT DISTINCT provider FROM opportunities WHERE organisation_id IS NULL AND provider IS NOT NULL AND provider <> '' LIMIT " . max(1, $limit)) as $r) {
            $orgId = \App\Services\Scraper\Pipeline::organisationId((string) $r['provider'], null);
            if ($orgId) {
                $n += DB::run('UPDATE opportunities SET organisation_id = ? WHERE organisation_id IS NULL AND provider = ?', [$orgId, $r['provider']])->rowCount();
            }
        }
        if ($n) {
            self::reset();
        }
        return $n;
    }

    /**
     * Logos found earlier for opportunity providers (the old providers table) move onto their organisation
     * records, which keep them from then on. Safe to run again.
     */
    public static function migrateProviders(): int
    {
        try {
            $rows = DB::all('SELECT * FROM providers');
        } catch (\Throwable) {
            return 0;
        }
        $n = 0;
        foreach ($rows as $p) {
            $orgId = \App\Services\Scraper\Pipeline::organisationId((string) $p['name'], null);
            if (!$orgId) {
                continue;
            }
            if (!empty($p['website'])) {
                DB::run("UPDATE organisations SET website = ? WHERE id = ? AND (website IS NULL OR website = '')", [$p['website'], $orgId]);
            }
            if (!empty($p['logo_url'])) {
                $n += DB::run("UPDATE organisations SET logo_url = ?, logo_origin = ?, logo_source = ?, logo_checked_at = ?, updated_at = ?
                    WHERE id = ? AND (logo_url IS NULL OR logo_url = '' OR logo_url LIKE ?)",
                    [$p['logo_url'], $p['logo_origin'], $p['logo_source'] === 'employer' ? 'website' : $p['logo_source'], now_utc(), now_utc(), $orgId, LogoFinder::ICON_SERVICE . '%'])->rowCount();
            } elseif (($p['logo_source'] ?? '') === 'cleared') {
                DB::run("UPDATE organisations SET logo_source = 'cleared', logo_checked_at = '2999-01-01 00:00:00', wd_checked_at = '2999-01-01 00:00:00' WHERE id = ? AND (logo_url IS NULL OR logo_url = '')", [$orgId]);
            } elseif (!empty($p['checked_at'])) {
                DB::run('UPDATE organisations SET wd_checked_at = COALESCE(wd_checked_at, ?) WHERE id = ?', [$p['checked_at'], $orgId]);
            }
        }
        self::reset();
        return $n;
    }

    /** Coverage figures for the admin page. */
    public static function coverage(): array
    {
        $icon = LogoFinder::ICON_SERVICE . '%';
        $org = DB::one("SELECT COUNT(*) total, SUM(o.logo_url IS NOT NULL AND o.logo_url <> '' AND o.logo_url NOT LIKE ?) has_logo FROM organisations o WHERE " . self::LISTED, [$icon]) ?: [];
        $all = DB::one("SELECT COUNT(*) total, SUM(o.logo_url IS NOT NULL AND o.logo_url <> '' AND o.logo_url NOT LIKE ?) has_logo FROM organisations o", [$icon]) ?: [];
        self::reset();
        $opps = 0;
        $oppWith = 0;
        foreach (DB::all("SELECT organisation_id, provider FROM opportunities WHERE status = 'published'") as $r) {
            $opps++;
            if (self::forOpportunity($r) !== '') {
                $oppWith++;
            }
        }
        $jobs = DB::one("SELECT COUNT(*) n, SUM(o.logo_url IS NOT NULL AND o.logo_url <> '' AND o.logo_url NOT LIKE ?) w FROM jobs j JOIN organisations o ON o.id = j.organisation_id WHERE j.status = 'published'", [$icon]) ?: [];
        return [
            'orgs' => (int) ($org['total'] ?? 0), 'orgs_logo' => (int) ($org['has_logo'] ?? 0),
            'all_orgs' => (int) ($all['total'] ?? 0), 'all_orgs_logo' => (int) ($all['has_logo'] ?? 0),
            'jobs' => (int) ($jobs['n'] ?? 0), 'jobs_logo' => (int) ($jobs['w'] ?? 0),
            'opps' => $opps, 'opps_logo' => $oppWith,
            'local' => (int) DB::val('SELECT COUNT(*) FROM organisations WHERE logo_url LIKE ?', [LogoCache::DIR . '/%']),
        ];
    }

    /**
     * Find and store logos for up to $limit organisations within $seconds.
     * @return array{checked:int, found:int, stored:int}
     */
    public static function run(int $limit = 40, int $seconds = 120, bool $force = false, ?callable $log = null): array
    {
        $stop = microtime(true) + max(10, $seconds);
        $stats = ['checked' => 0, 'found' => 0, 'stored' => 0];
        self::linkOpportunities();
        $site = LogoFinder::http();
        $wd = Wikidata::http();
        $cut = gmdate('Y-m-d H:i:s', time() - ($force ? 3600 : self::RECHECK_DAYS * 86400));
        $icon = LogoFinder::ICON_SERVICE . '%';

        // 0. Logos still linked from other sites are stored here first (faster pages, no other site slowing them down).
        $stats['stored'] = self::localiseRemote($stop - 20, $site, $wd);

        // 1. Organisations with something live and no real logo yet (most listings first).
        $orgs = DB::all("SELECT o.id, o.name, o.website,
                COALESCE(o.country_code,
                    (SELECT j3.country_code FROM jobs j3 WHERE j3.organisation_id = o.id AND j3.status = 'published' AND j3.country_code IS NOT NULL GROUP BY j3.country_code ORDER BY COUNT(*) DESC LIMIT 1),
                    (SELECT COALESCE(x3.country_code, x3.location) FROM opportunities x3 WHERE x3.organisation_id = o.id AND COALESCE(x3.country_code, x3.location) IS NOT NULL GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 1)) cc
            FROM organisations o
            WHERE (o.logo_url IS NULL OR o.logo_url = '' OR o.logo_url LIKE ?) AND (o.wd_checked_at IS NULL OR o.wd_checked_at < ?) AND " . self::LISTED . "
            ORDER BY ((SELECT COUNT(*) FROM jobs j2 WHERE j2.organisation_id = o.id AND j2.status = 'published')
                    + (SELECT COUNT(*) FROM opportunities x2 WHERE x2.organisation_id = o.id AND x2.status = 'published')) DESC, o.id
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

        self::reset();
        return $stats;
    }

    /**
     * Store a local copy of every logo that is still linked from another site, within the time given. A thumbnail
     * from Google Images is dropped (it is low quality and not the organisation's own file) so a proper logo is
     * looked up instead. SVG logos stay linked (small and sharp at any size). A file that cannot be fetched is
     * tried again after a week. @return int logos stored
     */
    public static function localiseRemote(float $until, ?Http $site = null, ?Http $wd = null): int
    {
        $site ??= LogoFinder::http();
        $wd ??= Wikidata::http();
        $n = 0;
        $week = gmdate('Y-m-d H:i:s', time() - 7 * 86400);
        $rows = DB::all("SELECT id, logo_url FROM organisations WHERE logo_url LIKE 'https://%' AND logo_url NOT LIKE ? AND LOWER(logo_url) NOT LIKE '%.svg'
            AND (logo_origin IS NULL OR logo_checked_at IS NULL OR logo_checked_at < ?) ORDER BY id LIMIT 500", [LogoFinder::ICON_SERVICE . '%', $week]);
        foreach ($rows as $o) {
            if (microtime(true) > $until) {
                break;
            }
            $host = strtolower((string) parse_url($o['logo_url'], PHP_URL_HOST));
            if (preg_match('/(^|\.)(gstatic\.com|googleusercontent\.com|google\.[a-z.]+|bing\.net|bing\.com)$/', $host)) {
                DB::run('UPDATE organisations SET logo_url = NULL, logo_origin = NULL, logo_source = NULL, logo_checked_at = NULL, wd_checked_at = NULL WHERE id = ?', [$o['id']]);
                continue;
            }
            $stored = self::localise($o['logo_url'], 'org-' . $o['id'], $site, $wd);
            if ($stored && $stored !== $o['logo_url']) {
                DB::run('UPDATE organisations SET logo_url = ?, logo_origin = ?, logo_checked_at = ? WHERE id = ? AND logo_url = ?', [$stored, $o['logo_url'], now_utc(), $o['id'], $o['logo_url']]);
                $n++;
            } else {
                DB::run('UPDATE organisations SET logo_origin = ?, logo_checked_at = ? WHERE id = ?', [$o['logo_url'], now_utc(), $o['id']]);
            }
        }
        if ($n) {
            self::reset();
        }
        return $n;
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
     * The organisation's own website, from links on its job and opportunity pages (job boards such as Development Wala link to the
     * employer's careers page or application form). Only a site whose name clearly matches the organisation counts.
     */
    public static function siteFromJobPages(int $orgId, string $name, Http $http): ?string
    {
        $urls = array_merge(
            DB::col("SELECT DISTINCT COALESCE(source_url, apply_url) FROM jobs WHERE organisation_id = ? AND status = 'published' AND COALESCE(source_url, apply_url) IS NOT NULL ORDER BY id DESC LIMIT 2", [$orgId]),
            DB::col("SELECT DISTINCT COALESCE(apply_url, source_url) FROM opportunities WHERE organisation_id = ? AND status = 'published' AND COALESCE(apply_url, source_url) IS NOT NULL ORDER BY id DESC LIMIT 1", [$orgId])
        );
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
