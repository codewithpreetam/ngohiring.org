<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * XML sitemaps: one index (/sitemap.xml) and one file per content type (/sitemap-jobs.xml …).
 * Each file lists only canonical, indexable, published URLs, with the real last-modified date,
 * using the same rules as the pages themselves (Landings, Seo::landingIndexable, org/opportunity rules).
 */
final class Sitemap
{
    public const PER_FILE = 5000;
    public const OPP_FILES = ['fellowships' => 'fellowship', 'scholarships' => 'scholarship', 'grants' => 'grant', 'schemes' => 'scheme', 'tenders' => 'tender', 'events' => 'event'];
    private const VIS_OPP = "(o.status = 'published' OR (o.status = 'scheduled' AND o.publish_at <= UTC_TIMESTAMP())) AND (o.deadline IS NULL OR o.deadline >= UTC_TIMESTAMP())";
    private const VIS_POST = "(p.status = 'published' OR (p.status = 'scheduled' AND p.publish_at <= UTC_TIMESTAMP())) AND (p.publish_at IS NULL OR p.publish_at <= UTC_TIMESTAMP())";

    /** Child sitemap names that currently have URLs, in a stable order. @return array<int,string> */
    public static function names(): array
    {
        $names = ['pages', 'locations', 'categories', 'organisations'];
        $jobs = self::jobCount();
        for ($i = 1; $i <= max(1, (int) ceil($jobs / self::PER_FILE)); $i++) {
            $names[] = $i === 1 ? 'jobs' : 'jobs-' . $i;
        }
        foreach (self::OPP_FILES as $file => $type) {
            if ((int) DB::val('SELECT COUNT(*) FROM opportunities o WHERE o.type = ? AND ' . self::VIS_OPP, [$type]) > 0) {
                $names[] = $file;
            }
        }
        foreach (['blogs' => 'blog', 'news' => 'news'] as $file => $type) {
            if ((int) DB::val('SELECT COUNT(*) FROM posts p WHERE p.type = ? AND ' . self::VIS_POST, [$type]) > 0) {
                $names[] = $file;
            }
        }
        return $names;
    }

    private static function jobCount(): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM jobs j WHERE ' . JobQuery::VISIBLE . ' AND (j.valid_through IS NULL OR j.valid_through >= UTC_TIMESTAMP())');
    }

    /** Last change of anything in one sitemap (for the index file). */
    public static function lastmod(string $name): ?string
    {
        $max = null;
        foreach (self::urls($name) ?? [] as [, $m]) {
            if ($m && ($max === null || $m > $max)) {
                $max = $m;
            }
        }
        return $max;
    }

    /** @return array<int,array{0:string,1:?string}>|null [absolute URL, last modified UTC] or null for an unknown name */
    public static function urls(string $name): ?array
    {
        $out = [];
        $skip = self::excludedPaths();
        $add = static function (string $path, ?string $mod) use (&$out, $skip): void {
            $path = ltrim($path, '/');
            if (!isset($skip['/' . $path]) && !isset($out[$path])) {
                $out[$path] = [url($path), $mod];
            }
        };
        $latestJob = (string) (DB::val('SELECT MAX(j.updated_at) FROM jobs j WHERE ' . JobQuery::VISIBLE) ?: '');
        if ($name === 'pages') {
            $add('', $latestJob ?: null);
            $add('jobs', $latestJob ?: null);
            $add('browse-jobs', $latestJob ?: null);
            $add('organisations', $latestJob ?: null);
            foreach (['services', 'career-services', 'founder', 'job-alerts', 'contact', 'pro', 'advertise', 'candidates'] as $p) {
                $add($p, null);
            }
            $oppLast = DB::all('SELECT o.type, MAX(o.updated_at) m FROM opportunities o WHERE ' . self::VIS_OPP . ' GROUP BY o.type');
            if ($oppLast) {
                $add('opportunities', max(array_column($oppLast, 'm')));
                foreach ($oppLast as $r) {
                    $add(opportunity_types()[$r['type']]['path'], $r['m']);
                }
            }
            foreach (DB::all('SELECT p.type, MAX(p.updated_at) m FROM posts p WHERE ' . self::VIS_POST . ' GROUP BY p.type') as $r) {
                $add($r['type'] === 'blog' ? 'blog' : 'news', $r['m']);
            }
            foreach (DB::all('SELECT slug, updated_at FROM pages') as $r) {
                $add($r['slug'], $r['updated_at']);
            }
        } elseif ($name === 'locations' || $name === 'categories') {
            $kinds = $name === 'locations' ? ['city', 'state', 'country', 'category-city', 'special-city'] : ['category', 'remote-category', 'special'];
            foreach (Landings::indexable() as $l) {
                if (in_array($l['kind'], $kinds, true)) {
                    $add($l['path'], $l['lastmod']);
                }
            }
        } elseif ($name === 'organisations') {
            // Same rule as the organisation page: live jobs, or a real description.
            foreach (DB::all('SELECT o.slug, GREATEST(o.updated_at, COALESCE((SELECT MAX(j.updated_at) FROM jobs j WHERE j.organisation_id = o.id AND ' . JobQuery::VISIBLE . "), o.updated_at)) m
                    FROM organisations o WHERE EXISTS (SELECT 1 FROM jobs j WHERE j.organisation_id = o.id AND " . JobQuery::VISIBLE . ') OR CHAR_LENGTH(COALESCE(o.description, \'\')) >= 120
                    OR (SELECT COUNT(*) FROM opportunities x WHERE x.organisation_id = o.id AND x.status = \'published\' AND (x.deadline IS NULL OR x.deadline >= UTC_TIMESTAMP())) >= 3') as $r) {
                $add('organisations/' . $r['slug'], $r['m']);
            }
        } elseif ($name === 'jobs' || preg_match('/^jobs-(\d+)$/', $name, $m)) {
            $offset = (($m[1] ?? 1) - 1) * self::PER_FILE;
            foreach (DB::all('SELECT j.slug, j.updated_at FROM jobs j WHERE ' . JobQuery::VISIBLE . ' AND (j.valid_through IS NULL OR j.valid_through >= UTC_TIMESTAMP()) ORDER BY j.id DESC LIMIT ' . self::PER_FILE . ' OFFSET ' . (int) $offset) as $r) {
                $add('jobs/' . $r['slug'], $r['updated_at']);
            }
        } elseif (isset(self::OPP_FILES[$name])) {
            $type = self::OPP_FILES[$name];
            foreach (DB::all('SELECT o.slug, o.updated_at FROM opportunities o WHERE o.type = ? AND ' . self::VIS_OPP, [$type]) as $r) {
                $add(opportunity_types()[$type]['path'] . '/' . $r['slug'], $r['updated_at']);
            }
        } elseif ($name === 'blogs' || $name === 'news') {
            foreach (DB::all("SELECT p.slug, p.updated_at FROM posts p WHERE p.type = ? AND (p.canonical_url IS NULL OR p.canonical_url = '') AND " . self::VIS_POST, [$name === 'blogs' ? 'blog' : 'news']) as $r) {
                $add(($name === 'blogs' ? 'blog/' : 'news/') . $r['slug'], $r['updated_at']);
            }
        } else {
            return null;
        }
        return array_values($out);
    }

    /** Every URL in every sitemap. @return array<int,array{0:string,1:?string,2:string}> [url, lastmod, sitemap] */
    public static function all(): array
    {
        $out = [];
        foreach (self::names() as $n) {
            foreach (self::urls($n) ?? [] as [$u, $m]) {
                $out[] = [$u, $m, $n];
            }
        }
        return $out;
    }

    /** Paths an admin marked noindex or pointed elsewhere with a canonical (SEO → Page overrides). */
    private static function excludedPaths(): array
    {
        try {
            $rows = DB::all("SELECT path, robots, canonical_url FROM seo_overrides WHERE robots LIKE 'noindex%' OR (canonical_url IS NOT NULL AND canonical_url <> '')");
        } catch (\Throwable) {
            return [];
        }
        $skip = [];
        foreach ($rows as $r) {
            $own = url(ltrim((string) $r['path'], '/'));
            if (str_starts_with((string) $r['robots'], 'noindex') || rtrim((string) $r['canonical_url'], '/') !== rtrim($own, '/')) {
                $skip[$r['path'] === '/' ? '/' : (string) $r['path']] = true;
            }
        }
        if (isset($skip['/'])) {
            $skip['/'] = true;
        }
        return $skip;
    }
}
