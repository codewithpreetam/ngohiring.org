<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Cached navigation/footer link data (internal linking for SEO). */
final class Nav
{
    public static function footer(): array
    {
        $file = BASE_PATH . '/storage/cache/footer-links.php';
        static $mem = null;
        if ($mem !== null) {
            return $mem;
        }
        if (is_file($file) && filemtime($file) > time() - 900) {
            $d = include $file;
            if (is_array($d) && isset($d['countries'])) {
                return $mem = $d;
            }
        }
        $d = ['cities' => [], 'categories' => [], 'countries' => [], 'intl_cities' => []];
        try {
            $v = JobQuery::VISIBLE;
            $d['cities'] = DB::all("SELECT j.city_slug slug, MAX(j.city) name, COUNT(*) n FROM jobs j WHERE {$v} AND j.city_slug IS NOT NULL GROUP BY j.city_slug ORDER BY n DESC LIMIT 14");
            // Indian cities first (primary market), then the rest of the world.
            $d['cities'] = DB::all("SELECT j.city_slug slug, MAX(j.city) name, COUNT(*) n, MAX(j.country_code = 'IN') india FROM jobs j WHERE {$v} AND j.city_slug IS NOT NULL GROUP BY j.city_slug ORDER BY india DESC, n DESC LIMIT 18");
            $d['categories'] = array_values(array_filter(JobQuery::categoryCounts(), static fn ($c) => (int) $c['n'] > 0));
            // For visitors outside India: countries and cities with live jobs abroad.
            $d['countries'] = DB::all("SELECT c.code, c.slug, c.name, COUNT(*) n FROM jobs j JOIN countries c ON c.code = j.country_code WHERE {$v} AND j.country_code <> 'IN' GROUP BY c.code ORDER BY n DESC, c.name LIMIT 40");
            $d['intl_cities'] = DB::all("SELECT j.city_slug slug, MAX(j.city) name, MAX(j.country_code) cc, COUNT(*) n FROM jobs j WHERE {$v} AND j.city_slug IS NOT NULL AND j.country_code <> 'IN' GROUP BY j.city_slug ORDER BY n DESC LIMIT 14");
        } catch (\Throwable) {
        }
        @file_put_contents($file, '<?php return ' . var_export($d, true) . ';', LOCK_EX);
        return $mem = $d;
    }

    /**
     * Live listing counts used to hide empty sections (cause areas, opportunity types, job types) everywhere.
     * Cached for 10 minutes; cleared with the other caches.
     */
    public static function counts(): array
    {
        static $mem = null;
        if ($mem !== null) {
            return $mem;
        }
        $file = BASE_PATH . '/storage/cache/nav-counts.php';
        if (is_file($file) && filemtime($file) > time() - 600) {
            $d = include $file;
            if (is_array($d)) {
                return $mem = $d;
            }
        }
        $d = ['opp' => [], 'cat' => [], 'jobs' => []];
        try {
            foreach (DB::all("SELECT type, COUNT(*) n FROM opportunities WHERE (status = 'published' OR (status = 'scheduled' AND publish_at <= UTC_TIMESTAMP())) GROUP BY type") as $r) {
                $d['opp'][$r['type']] = (int) $r['n'];
            }
            foreach (JobQuery::categoryCounts() as $c) {
                $d['cat'][$c['slug']] = (int) $c['n'];
            }
            $d['jobs'] = [
                'all' => JobQuery::visibleCount(),
                'remote' => JobQuery::fromFilters(['mode' => ['remote']])->count(),
                'intern' => JobQuery::fromFilters(['type' => ['INTERN']])->count(),
                'fresher' => JobQuery::fromFilters(['exp' => '0-1'])->count(),
                'part-time' => JobQuery::fromFilters(['type' => ['PART_TIME']])->count(),
                'contract' => JobQuery::fromFilters(['type' => ['CONTRACTOR']])->count(),
            ];
        } catch (\Throwable) {
            return $mem = $d + ['error' => true];
        }
        @file_put_contents($file, '<?php return ' . var_export($d, true) . ';', LOCK_EX);
        return $mem = $d;
    }

    /** True when a section has at least one live listing (or when counts are unavailable, so nothing disappears by mistake). */
    public static function has(string $group, string $key): bool
    {
        $c = self::counts();
        if (!empty($c['error'])) {
            return true;
        }
        return ($c[$group][$key] ?? 0) > 0;
    }
}
