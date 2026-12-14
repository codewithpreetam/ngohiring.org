<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;

/**
 * SEO check: fetches every sitemap URL (plus pages with an admin override) the way a search engine
 * would, and records the title, description, canonical, robots, H1s, images without alt text and
 * structured data. Flags problems and duplicates. Runs daily from cron and from Admin → SEO.
 */
final class SeoAudit
{
    public const TITLE_MIN = 30;
    public const TITLE_MAX = 65;
    public const DESC_MIN = 70;
    public const DESC_MAX = 165;

    /** Plain-words labels for each issue code (also used as the admin filter). */
    public const ISSUES = [
        'status' => 'Page does not load (not 200)',
        'no_title' => 'Missing title',
        'title_short' => 'Title shorter than 30 characters',
        'title_long' => 'Title longer than 65 characters (Google may cut it)',
        'dup_title' => 'Same title as another page',
        'no_desc' => 'Missing meta description',
        'desc_short' => 'Description shorter than 70 characters',
        'desc_long' => 'Description longer than 165 characters (Google may cut it)',
        'dup_desc' => 'Same description as another page',
        'h1_missing' => 'No H1 heading',
        'h1_many' => 'More than one H1 heading',
        'canonical' => 'Canonical points to a different URL',
        'noindex' => 'In the sitemap but marked noindex',
        'img_alt' => 'Images without alt text',
        'ld_invalid' => 'Structured data that is not valid JSON',
        'ld_job_misplaced' => 'JobPosting markup on a page that is not a single job',
    ];

    /** @return array{checked:int,issues:int,seconds:float,error:?string} */
    public static function run(int $seconds = 240): array
    {
        $start = microtime(true);
        $runAt = now_utc();
        $http = self::http();
        if ($http === null) {
            return ['checked' => 0, 'issues' => 0, 'seconds' => 0.0, 'error' => 'APP_URL is not set'];
        }
        $urls = [];
        foreach (Sitemap::all() as [$u, , $map]) {
            $urls[$u] = $map;
        }
        try {
            foreach (DB::col('SELECT path FROM seo_overrides') as $p) {
                $urls[url(ltrim((string) $p, '/'))] ??= null;
            }
        } catch (\Throwable) {
        }
        $checked = 0;
        foreach ($urls as $u => $map) {
            if (microtime(true) - $start > $seconds) {
                break;
            }
            $row = self::check($http, $u, $map);
            DB::run('REPLACE INTO seo_audit (url_hash, url, page_type, in_sitemap, status_code, title, description, canonical, robots, h1_count, h1, img_no_alt, ld_types, issues, checked_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                sha1($u), mb_substr($u, 0, 1000), $row['type'], $map !== null ? 1 : 0, $row['status'], $row['title'], $row['description'], $row['canonical'], $row['robots'],
                $row['h1_count'], $row['h1'], $row['img_no_alt'], implode(',', $row['ld']), implode(',', $row['issues']), $runAt,
            ]);
            $checked++;
        }
        $complete = $checked === count($urls);
        if ($complete) {
            DB::run('DELETE FROM seo_audit WHERE checked_at < ?', [$runAt]); // pages no longer in the sitemap
        }
        self::markDuplicates();
        $issues = (int) DB::val("SELECT COUNT(*) FROM seo_audit WHERE issues <> ''");
        \App\Core\Settings::set('seo_audit_last', (string) json_encode(['at' => $runAt, 'checked' => $checked, 'total' => count($urls), 'issues' => $issues, 'complete' => $complete]));
        \App\Core\Settings::flush();
        return ['checked' => $checked, 'issues' => $issues, 'seconds' => round(microtime(true) - $start, 1), 'error' => null];
    }

    /** Parse one page. Public so tests can feed it HTML directly. */
    public static function analyse(string $html, string $url, int $status, ?string $map): array
    {
        $r = ['status' => $status, 'type' => self::pageType($url, $map), 'title' => null, 'description' => null, 'canonical' => null, 'robots' => null,
            'h1_count' => 0, 'h1' => null, 'img_no_alt' => 0, 'ld' => [], 'issues' => []];
        if ($status !== 200) {
            $r['issues'][] = 'status';
            return $r;
        }
        $dec = static fn ($s) => trim(html_entity_decode(preg_replace('/\s+/u', ' ', strip_tags((string) $s)) ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
            $r['title'] = mb_substr($dec($m[1]), 0, 300);
        }
        if (preg_match('#<meta\s+name="description"\s+content="([^"]*)"#i', $html, $m)) {
            $r['description'] = mb_substr($dec($m[1]), 0, 400);
        }
        if (preg_match('#<link\s+rel="canonical"\s+href="([^"]*)"#i', $html, $m)) {
            $r['canonical'] = html_entity_decode($m[1], ENT_QUOTES);
        }
        if (preg_match('#<meta\s+name="robots"\s+content="([^"]*)"#i', $html, $m)) {
            $r['robots'] = $m[1];
        }
        preg_match_all('#<h1\b[^>]*>(.*?)</h1>#is', $html, $h);
        $r['h1_count'] = count($h[1]);
        $r['h1'] = $h[1] ? mb_substr($dec($h[1][0]), 0, 300) : null;
        // Body images only (skip the <head> and decorative images marked alt="" on purpose)
        $body = stristr($html, '<body') ?: $html;
        preg_match_all('#<img\b[^>]*>#i', $body, $imgs);
        foreach ($imgs[0] as $tag) {
            if (!preg_match('/\salt\s*=/i', $tag)) {
                $r['img_no_alt']++;
            }
        }
        preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#is', $html, $lds);
        foreach ($lds[1] as $raw) {
            $d = json_decode(html_entity_decode($raw, ENT_NOQUOTES), true);
            if (!is_array($d)) {
                $r['issues'][] = 'ld_invalid';
                continue;
            }
            foreach (isset($d['@graph']) ? $d['@graph'] : [$d] as $node) {
                $t = $node['@type'] ?? null;
                foreach ((array) $t as $one) {
                    $r['ld'][] = (string) $one;
                }
            }
        }
        $r['ld'] = array_values(array_unique($r['ld']));
        $tl = mb_strlen((string) $r['title']);
        $dl = mb_strlen((string) $r['description']);
        if ($tl === 0) {
            $r['issues'][] = 'no_title';
        } elseif ($tl < self::TITLE_MIN) {
            $r['issues'][] = 'title_short';
        } elseif ($tl > self::TITLE_MAX) {
            $r['issues'][] = 'title_long';
        }
        if ($dl === 0) {
            $r['issues'][] = 'no_desc';
        } elseif ($dl < self::DESC_MIN) {
            $r['issues'][] = 'desc_short';
        } elseif ($dl > self::DESC_MAX) {
            $r['issues'][] = 'desc_long';
        }
        if ($r['h1_count'] === 0) {
            $r['issues'][] = 'h1_missing';
        } elseif ($r['h1_count'] > 1) {
            $r['issues'][] = 'h1_many';
        }
        if ($r['canonical'] !== null && rtrim($r['canonical'], '/') !== rtrim($url, '/')) {
            $r['issues'][] = 'canonical';
        }
        if ($map !== null && str_starts_with((string) $r['robots'], 'noindex')) {
            $r['issues'][] = 'noindex';
        }
        if ($r['img_no_alt'] > 0) {
            $r['issues'][] = 'img_alt';
        }
        if (in_array('JobPosting', $r['ld'], true) && $r['type'] !== 'job') {
            $r['issues'][] = 'ld_job_misplaced';
        }
        return $r;
    }

    private static function check(Http $http, string $url, ?string $map): array
    {
        try {
            $res = $http->get($url, ['Accept: text/html']);
            return self::analyse((string) $res['body'], $url, (int) $res['status'], $map);
        } catch (\Throwable $e) {
            return self::analyse('', $url, str_contains($e->getMessage(), 'redirect') ? 301 : 0, $map);
        }
    }

    private static function pageType(string $url, ?string $map): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        return match (true) {
            $path === '' => 'home',
            str_starts_with($path, 'jobs/') => 'job',
            str_starts_with($path, 'organisations/') => 'organisation',
            (bool) preg_match('#^(blog|news)/#', $path) => 'article',
            (bool) preg_match('#^(fellowships|scholarships|grants|schemes)/#', $path) => 'opportunity',
            in_array($map, ['locations', 'categories'], true) => 'landing',
            default => 'page',
        };
    }

    /** Add dup_title / dup_desc to indexable pages that share a title or description. */
    private static function markDuplicates(): void
    {
        DB::run("UPDATE seo_audit SET issues = TRIM(BOTH ',' FROM REPLACE(REPLACE(CONCAT(',', issues, ','), ',dup_title,', ','), ',dup_desc,', ','))");
        foreach (['title' => 'dup_title', 'description' => 'dup_desc'] as $col => $code) {
            $dups = DB::col("SELECT {$col} FROM seo_audit WHERE status_code = 200 AND {$col} IS NOT NULL AND {$col} <> '' AND (robots IS NULL OR robots NOT LIKE 'noindex%') GROUP BY {$col} HAVING COUNT(*) > 1");
            foreach ($dups as $v) {
                DB::run("UPDATE seo_audit SET issues = TRIM(BOTH ',' FROM CONCAT(issues, ',', ?)) WHERE {$col} = ? AND (robots IS NULL OR robots NOT LIKE 'noindex%')", [$code, $v]);
            }
        }
    }

    /** Issue counts for the admin overview. @return array<string,int> */
    public static function counts(): array
    {
        $out = array_fill_keys(array_keys(self::ISSUES), 0);
        foreach (DB::col("SELECT issues FROM seo_audit WHERE issues <> ''") as $list) {
            foreach (explode(',', (string) $list) as $c) {
                if (isset($out[$c])) {
                    $out[$c]++;
                }
            }
        }
        return $out;
    }

    /** Client limited to this site's own host (it may resolve to a private address on the server itself). */
    private static function http(): ?Http
    {
        $host = (string) parse_url(base_url(), PHP_URL_HOST);
        if ($host === '') {
            return null;
        }
        $h = new Http();
        $h->allowedHosts = [$host];
        $h->allowPrivate = true;
        $h->respectRobots = false;
        $h->minIntervalMs = 100;
        $h->timeout = 25;
        $h->maxRedirects = 0;
        return $h;
    }
}
