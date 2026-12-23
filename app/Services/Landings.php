<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\JobController;
use App\Core\DB;

/**
 * Every job landing page the site offers (locations, categories, job types, experience levels,
 * remote, and valuable combinations), with its live job count. One list drives the sitemap, the
 * internal links and the SEO audit, so a page is indexable in exactly one place: Seo::landingIndexable().
 */
final class Landings
{
    private const TTL = 1800;
    private static ?array $memo = null;

    /** @return array<string,array{path:string,label:string,kind:string,combo:bool,count:int,lastmod:?string,cat:?string,loc:?string}> keyed by path */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $file = BASE_PATH . '/storage/cache/landings.php';
        if (is_file($file) && filemtime($file) > time() - self::TTL) {
            $data = @include $file;
            if (is_array($data)) {
                return self::$memo = $data;
            }
        }
        $data = self::build();
        @file_put_contents($file, '<?php return ' . var_export($data, true) . ';', LOCK_EX);
        return self::$memo = $data;
    }

    /** Only the pages that should be in Google's index (enough live jobs, or an admin-written intro). */
    public static function indexable(): array
    {
        $intro = [];
        try {
            foreach (DB::col("SELECT path FROM seo_overrides WHERE intro IS NOT NULL AND intro <> ''") as $p) {
                $intro[ltrim((string) $p, '/')] = true;
            }
            $noindex = array_flip(array_map(static fn ($p) => ltrim((string) $p, '/'), DB::col("SELECT path FROM seo_overrides WHERE robots LIKE 'noindex%'")));
            foreach (DB::col("SELECT path FROM seo_overrides WHERE robots LIKE 'index%'") as $p) {
                $intro[ltrim((string) $p, '/')] = true; // admin chose "Index"
            }
        } catch (\Throwable) {
            $noindex = [];
        }
        return array_filter(self::all(), static fn ($l) => !isset($noindex[$l['path']]) && Seo::landingIndexable($l['count'], $l['combo'], isset($intro[$l['path']])));
    }

    private static function build(): array
    {
        $out = [];
        $add = static function (string $path, string $label, string $kind, bool $combo, int $count, ?string $mod, ?string $cat = null, ?string $loc = null) use (&$out): void {
            if ($count > 0 && !isset($out[$path])) {
                $out[$path] = ['path' => $path, 'label' => $label, 'kind' => $kind, 'combo' => $combo, 'count' => $count, 'lastmod' => $mod, 'cat' => $cat, 'loc' => $loc];
            }
        };
        $stats = static function (array $f): array {
            $q = JobQuery::fromFilters($f);
            return [$q->count(), $q->lastModified()];
        };
        $locs = JobQuery::locations(1);
        foreach (['city' => $locs['cities'], 'state' => $locs['states'], 'country' => $locs['countries']] as $kind => $rows) {
            foreach ($rows as $l) {
                if ($l['slug'] === 'remote') {
                    continue; // /jobs-in-remote redirects to /remote-ngo-jobs
                }
                [$n, $m] = $stats(['location' => $l['slug']]);
                $add('jobs-in-' . $l['slug'], 'NGO jobs in ' . $l['name'], $kind, false, $n, $m, null, $l['slug']);
            }
        }
        foreach (JobQuery::REGIONS as $slug => [$label]) {
            [$n, $m] = $stats(['world_region' => $slug]);
            $add('jobs-in-' . $slug, 'NGO jobs in ' . $label, 'region', false, $n, $m, null, $slug);
        }
        $cities = array_column($locs['cities'], 'name', 'slug');
        unset($cities['remote']);
        // Combination pages count exactly as the page does (city, state and secondary locations all match),
        // for cities that have this kind of job or are among the busiest.
        $top = array_slice(array_keys($cities), 0, 15);
        $combos = static function (array $filters) use ($stats, $cities, $top): array {
            $out = [];
            foreach (array_unique(array_merge($top, array_keys(JobQuery::fromFilters($filters)->countBy('j.city_slug')))) as $city) {
                if (isset($cities[$city])) {
                    [$n, $m] = $stats($filters + ['location' => $city]);
                    $out[$city] = [$n, $m];
                }
            }
            return $out;
        };
        foreach (JobQuery::categoryCounts() as $c) {
            if ((int) $c['n'] === 0) {
                continue;
            }
            [$n, $m] = $stats(['category' => [$c['slug']]]);
            $add($c['slug'] . '-jobs', $c['name'] . ' jobs', 'category', false, $n, $m, $c['slug']);
            [$n, $m] = $stats(['category' => [$c['slug']], 'mode' => ['remote']]);
            $add('remote-' . $c['slug'] . '-jobs', 'Remote ' . $c['name'] . ' jobs', 'remote-category', true, $n, $m, 'remote-' . $c['slug']);
            foreach ($combos(['category' => [$c['slug']]]) as $city => [$n, $m]) {
                $add($c['slug'] . '-jobs-in-' . $city, $c['name'] . ' jobs in ' . $cities[$city], 'category-city', true, $n, $m, $c['slug'], $city);
            }
        }
        foreach (JobController::SPECIAL as $slug => $sp) {
            if (isset($sp['canonical'])) {
                continue; // lists the same jobs as /jobs or /jobs-in-…
            }
            [$n, $m] = $stats($sp['filters']);
            $add($slug . '-jobs', $sp['h1'] ?? $sp['label'] . ' jobs', 'special', false, $n, $m, $slug);
            if (!empty($sp['filters']['intl'])) {
                continue; // "international jobs in Kenya" = "jobs in Kenya"
            }
            foreach ($combos($sp['filters']) as $city => [$n, $m]) {
                $add($slug . '-jobs-in-' . $city, preg_replace('/ \(.*\)$/', '', $sp['h1'] ?? $sp['label']) . ' in ' . $cities[$city], 'special-city', true, $n, $m, $slug, $city);
            }
        }
        [$n, $m] = $stats(['type' => ['INTERN']]);
        $add('ngo-internships', 'NGO internships', 'special', false, $n, $m, 'ngo-internships');
        return $out;
    }
}
