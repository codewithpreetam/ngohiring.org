<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/** Builds indexed job search queries (no full-table loads into PHP). */
final class JobQuery
{
    public const VISIBLE = "(j.status = 'published' OR (j.status = 'scheduled' AND j.publish_at <= UTC_TIMESTAMP())) AND (j.publish_at IS NULL OR j.publish_at <= UTC_TIMESTAMP())";

    public const EXPERIENCE = [
        '0-1' => ['Fresher (0–1 yrs)', 0, 1], '1-3' => ['1–3 years', 1, 3], '3-5' => ['3–5 years', 3, 5],
        '5-10' => ['5–10 years', 5, 10], '10+' => ['10+ years', 10, 60],
    ];
    public const POSTED = ['1' => 'Last 24 hours', '3' => 'Last 3 days', '7' => 'Last 7 days', '15' => 'Last 15 days', '30' => 'Last 30 days'];
    public const TYPES = ['FULL_TIME' => 'Full-time', 'PART_TIME' => 'Part-time', 'CONTRACTOR' => 'Contract / Consultancy', 'INTERN' => 'Internship', 'TEMPORARY' => 'Temporary', 'VOLUNTEER' => 'Volunteer'];
    public const MODES = ['onsite' => 'On-site', 'hybrid' => 'Hybrid', 'remote' => 'Remote'];

    public array $where = [self::VISIBLE];
    public array $params = [];
    private bool $hasText = false;
    private string $textExpr = '0';
    /** Extra ordering for visitors outside India: their own country, then remote and other non-India jobs. */
    private string $preferExpr = '';
    private ?string $prefCc = null;

    /**
     * Put the visitor's own country first, then the rest of their region (South Asia, Africa…) and remote jobs.
     * No filtering: every job stays listed. Worldwide visitors get plain newest-first.
     */
    public function preferCountry(string $cc): self
    {
        if ($cc === Region::WORLD || !preg_match('/^[A-Z]{2}$/', $cc)) {
            return $this;
        }
        $this->preferExpr = "(j.country_code = :prefcc) DESC, ";
        $this->prefCc = $cc;
        $codes = self::regionCodes(\App\Data\Geo::COUNTRIES[$cc][1] ?? '');
        if ($codes) {
            $this->preferExpr .= "(j.work_mode = 'remote' OR j.country_code IN ('" . implode("','", $codes) . "')) DESC, ";
        }
        return $this;
    }

    /** Same, for the current visitor. */
    public function forVisitor(): self
    {
        return $this->preferCountry(Region::country());
    }

    /**
     * Region pages (/jobs-in-asia …): slug => [label, Geo regions]. India and South Asia count as Asia.
     */
    public const REGIONS = [
        'asia' => ['Asia', ['India', 'South Asia', 'Asia-Pacific']],
        'south-asia' => ['South Asia', ['India', 'South Asia']],
        'asia-pacific' => ['Asia-Pacific', ['Asia-Pacific']],
        'africa' => ['Africa', ['Africa']],
        'middle-east' => ['the Middle East', ['Middle East']],
        'europe' => ['Europe', ['Europe']],
        'latin-america' => ['Latin America', ['Latin America']],
        'north-america' => ['North America', ['North America']],
    ];

    /** Country codes in one Geo region, or in a region page's set of regions. @return string[] */
    public static function regionCodes(string $region): array
    {
        $regions = isset(self::REGIONS[$region]) ? self::REGIONS[$region][1] : [$region === 'India' ? 'South Asia' : $region, $region === 'South Asia' ? 'India' : $region];
        $out = [];
        foreach (\App\Data\Geo::COUNTRIES as $code => [, $r]) {
            if (in_array($r, $regions, true)) {
                $out[] = $code;
            }
        }
        return $out;
    }

    /** Read filters from an array (usually $_GET merged with landing-page presets). */
    public static function fromFilters(array $f): self
    {
        $q = new self();
        $text = trim((string) ($f['q'] ?? ''));
        if ($text !== '') {
            $q->text($text);
        }
        if (!empty($f['location'])) {
            $q->location((string) $f['location']);
        }
        if (!empty($f['world_region']) && isset(self::REGIONS[$f['world_region']])) {
            $codes = self::regionCodes((string) $f['world_region']);
            $q->where[] = "j.country_code IN ('" . implode("','", array_map(static fn ($c) => preg_replace('/[^A-Z]/', '', $c), $codes)) . "')";
        }
        $cats = array_filter((array) ($f['category'] ?? []));
        if ($cats) {
            $p = [];
            $in = DB::in('cat', array_slice($cats, 0, 20), $p);
            $q->params += $p;
            $q->where[] = "EXISTS (SELECT 1 FROM job_categories jc JOIN categories c ON c.id = jc.category_id WHERE jc.job_id = j.id AND c.slug IN {$in})";
        }
        // Role and employer landing pages: words in the job title ("programme officer") or the employer's name (UN agencies), as whole words.
        foreach (['title_words' => 'j.title', 'org_words' => 'j.org_name'] as $key => $col) {
            $words = array_values(array_filter(array_map(static fn ($w) => preg_replace('/[^\p{L}\p{N} &\-]/u', '', (string) $w), (array) ($f[$key] ?? []))));
            if ($words) {
                $q->where[] = $col . ' REGEXP :' . $key;
                $q->params[$key] = '(^|[^[:alnum:]])(' . implode('|', array_map(static fn ($w) => str_replace(' ', '[[:space:]-]+', $w), $words)) . ')([^[:alnum:]]|$)';
            }
        }
        if (!empty($f['org'])) {
            $q->where[] = 'j.organisation_id = (SELECT id FROM organisations WHERE slug = :org)';
            $q->params['org'] = (string) $f['org'];
        }
        $types = array_values(array_intersect((array) ($f['type'] ?? []), array_keys(self::TYPES)));
        if ($types) {
            $p = [];
            $q->where[] = 'j.employment_type IN ' . DB::in('type', $types, $p);
            $q->params += $p;
        }
        $modes = array_values(array_intersect((array) ($f['mode'] ?? []), array_keys(self::MODES)));
        if ($modes) {
            $p = [];
            $q->where[] = 'j.work_mode IN ' . DB::in('mode', $modes, $p);
            $q->params += $p;
        }
        if (!empty($f['exp']) && isset(self::EXPERIENCE[$f['exp']])) {
            [, $lo, $hi] = self::EXPERIENCE[$f['exp']];
            // Search includes jobs that don't state experience; landing pages (exp_stated) only list jobs that say so.
            $q->where[] = $lo === 0
                ? (!empty($f['exp_stated']) ? 'j.experience_min <= :exphi' : '(j.experience_min IS NULL OR j.experience_min <= :exphi)')
                : 'j.experience_min BETWEEN :explo AND :exphi';
            if ($lo !== 0) {
                $q->params['explo'] = $lo;
            }
            $q->params['exphi'] = $hi;
        }
        if (!empty($f['posted']) && isset(self::POSTED[$f['posted']])) {
            $q->where[] = 'j.date_posted >= UTC_TIMESTAMP() - INTERVAL ' . (int) $f['posted'] . ' DAY';
        }
        // Minimum yearly salary: "salary" in lakh rupees (India view), "salary_usd" in thousand US dollars (international view).
        // Salaries in any currency are compared in dollars at approximate rates (Fx).
        $minUsd = null;
        if (!empty($f['salary']) && is_numeric($f['salary'])) {
            $minUsd = (float) $f['salary'] * 100000 * (float) Fx::usdPer('INR');
        } elseif (!empty($f['salary_usd']) && is_numeric($f['salary_usd'])) {
            $minUsd = (float) $f['salary_usd'] * 1000;
        }
        if ($minUsd !== null && $minUsd > 0) {
            $q->where[] = Fx::sqlAnnualUsd() . ' >= :salmin';
            $q->params['salmin'] = round($minUsd, 2);
        }
        if (!empty($f['region'])) {
            $q->where[] = 'j.region = :region';
            $q->params['region'] = (string) $f['region'];
        }
        if (!empty($f['intl'])) {
            // International: jobs located outside India.
            $q->where[] = "j.country_code IS NOT NULL AND j.country_code <> 'IN'";
        }
        if (!empty($f['country'])) {
            $q->where[] = 'j.country_code = :country';
            $q->params['country'] = strtoupper((string) $f['country']);
        }
        if (!empty($f['featured'])) {
            $q->where[] = 'j.is_featured = 1';
        }
        if (!empty($f['since'])) {
            $q->where[] = 'j.publish_at > :since';
            $q->params['since'] = (string) $f['since'];
        }
        return $q;
    }

    public function text(string $text): void
    {
        $tokens = array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)) ?: [], static fn ($t) => mb_strlen($t) >= 2);
        $tokens = array_slice(array_values($tokens), 0, 8);
        if (!$tokens) {
            return;
        }
        $long = array_filter($tokens, static fn ($t) => mb_strlen($t) >= 3);
        if (count($long) === count($tokens)) {
            $boolean = implode(' ', array_map(static fn ($t) => '+' . $t . '*', $tokens));
            $this->where[] = '(MATCH(j.title, j.org_name, j.summary, j.city, j.state) AGAINST (:ft IN BOOLEAN MODE) OR j.title LIKE :ftlike)';
            $this->params['ft'] = $boolean;
            $this->params['ftlike'] = '%' . $text . '%';
            $this->hasText = true;
            $this->textExpr = 'MATCH(j.title, j.org_name, j.summary, j.city, j.state) AGAINST (:ftrel)';
            $this->params['ftrel'] = implode(' ', $tokens);
        } else {
            $i = 0;
            foreach ($tokens as $t) {
                $this->where[] = "(j.title LIKE :lk{$i} OR j.org_name LIKE :lk{$i}b)";
                $this->params["lk{$i}"] = '%' . $t . '%';
                $this->params["lk{$i}b"] = '%' . $t . '%';
                $i++;
            }
        }
    }

    public function location(string $loc): void
    {
        $slug = slugify($loc);
        if ($slug === '') {
            return;
        }
        if ($slug === 'remote' || $slug === 'work-from-home') {
            $this->where[] = "j.work_mode = 'remote'";
            return;
        }
        $aliases = \App\Data\Geo::CITY_ALIASES;
        $alias = $aliases[str_replace('-', ' ', $slug)] ?? null;
        if ($alias) {
            $slug = slugify($alias);
        }
        $this->where[] = '(j.city_slug = :loc OR j.state_slug = :loc2 OR j.country_code = (SELECT code FROM countries WHERE slug = :loc3 LIMIT 1)
            OR EXISTS (SELECT 1 FROM job_locations jl WHERE jl.job_id = j.id AND jl.city_slug = :loc4))';
        $this->params += ['loc' => $slug, 'loc2' => $slug, 'loc3' => $slug, 'loc4' => $slug];
    }

    private function whereSql(): string
    {
        return implode(' AND ', $this->where);
    }

    public function count(): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM jobs j WHERE ' . $this->whereSql(), $this->paramsFor('count'));
    }

    private function paramsFor(string $purpose): array
    {
        $p = $this->params;
        if ($purpose !== 'list' || !$this->hasText) {
            unset($p['ftrel']);
        }
        return $p;
    }

    public function fetch(int $limit, int $offset = 0, string $sort = 'newest'): array
    {
        $order = match ($sort) {
            'relevance' => $this->hasText ? "{$this->textExpr} DESC, j.date_posted DESC" : 'j.is_featured DESC, j.date_posted DESC',
            'deadline' => 'j.valid_through IS NULL, j.valid_through ASC, j.date_posted DESC',
            'salary' => Fx::sqlAnnualUsd() . ' IS NULL, ' . Fx::sqlAnnualUsd() . ' DESC, j.date_posted DESC',
            'oldest' => 'j.date_posted ASC',
            default => 'j.is_featured DESC, ' . $this->preferExpr . 'j.date_posted DESC, j.id DESC',
        };
        $sql = 'SELECT j.id, j.slug, j.title, j.org_name, j.organisation_id, j.summary, j.city, j.state, j.country_code, j.region, j.work_mode,
                       j.employment_type, j.salary_min, j.salary_max, j.salary_currency, j.salary_unit, j.date_posted, j.valid_through,
                       j.experience_text, j.is_featured, j.is_urgent, j.is_demo, j.posting_type, o.logo_url, o.slug AS org_slug, c.name AS country_name
                FROM jobs j LEFT JOIN organisations o ON o.id = j.organisation_id LEFT JOIN countries c ON c.code = j.country_code
                WHERE ' . $this->whereSql() . ' ORDER BY ' . $order . ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        $p = $this->params;
        if (!($sort === 'relevance' && $this->hasText)) {
            unset($p['ftrel']);
        }
        if ($this->prefCc !== null && str_contains($order, ':prefcc')) {
            $p['prefcc'] = $this->prefCc;
        }
        return DB::all($sql, $p);
    }

    /** Facet counts for the sidebar. */
    /** Latest change among the matching jobs (for sitemap lastmod). */
    public function lastModified(): ?string
    {
        $v = DB::val('SELECT MAX(j.updated_at) FROM jobs j WHERE ' . $this->whereSql(), $this->paramsFor('count'));
        return $v ? (string) $v : null;
    }

    /** Matching jobs grouped by one column: [value => [count, latest updated_at]]. */
    public function countBy(string $column): array
    {
        if (!in_array($column, ['j.city_slug', 'j.state_slug', 'j.country_code', 'j.employment_type', 'j.work_mode'], true)) {
            throw new \InvalidArgumentException('Unsupported column');
        }
        $out = [];
        foreach (DB::all("SELECT {$column} k, COUNT(*) n, MAX(j.updated_at) m FROM jobs j WHERE " . $this->whereSql() . " AND {$column} IS NOT NULL GROUP BY {$column}", $this->paramsFor('count')) as $r) {
            $out[(string) $r['k']] = [(int) $r['n'], $r['m']];
        }
        return $out;
    }

    public function facets(): array
    {
        $w = $this->whereSql();
        $p = $this->paramsFor('count');
        return [
            'category' => DB::all("SELECT c.slug, c.name, COUNT(*) n FROM jobs j JOIN job_categories jc ON jc.job_id = j.id JOIN categories c ON c.id = jc.category_id WHERE {$w} GROUP BY c.id ORDER BY n DESC LIMIT 25", $p),
            'mode' => DB::all("SELECT j.work_mode k, COUNT(*) n FROM jobs j WHERE {$w} AND j.work_mode IS NOT NULL GROUP BY j.work_mode", $p),
            'type' => DB::all("SELECT j.employment_type k, COUNT(*) n FROM jobs j WHERE {$w} AND j.employment_type IS NOT NULL GROUP BY j.employment_type ORDER BY n DESC", $p),
            'city' => DB::all("SELECT j.city_slug k, MAX(j.city) name, COUNT(*) n FROM jobs j WHERE {$w} AND j.city_slug IS NOT NULL GROUP BY j.city_slug ORDER BY n DESC LIMIT 12", $p),
            'org' => DB::all("SELECT o.slug k, o.name, COUNT(*) n FROM jobs j JOIN organisations o ON o.id = j.organisation_id WHERE {$w} GROUP BY o.id ORDER BY n DESC LIMIT 12", $p),
            'region' => DB::all("SELECT j.region k, COUNT(*) n FROM jobs j WHERE {$w} AND j.region IS NOT NULL GROUP BY j.region ORDER BY n DESC", $p),
            'country' => DB::all("SELECT j.country_code k, COUNT(*) n FROM jobs j WHERE {$w} AND j.country_code IS NOT NULL GROUP BY j.country_code ORDER BY n DESC LIMIT 30", $p),
        ];
    }

    public static function visibleCount(): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM jobs j WHERE ' . self::VISIBLE);
    }

    /** Location index for browse pages / sitemaps. */
    public static function locations(int $min = 1): array
    {
        $v = self::VISIBLE;
        return [
            'cities' => DB::all("SELECT j.city_slug slug, MAX(j.city) name, MAX(j.state) state, MAX(j.country_code) cc, COUNT(*) n FROM jobs j WHERE {$v} AND j.city_slug IS NOT NULL GROUP BY j.city_slug HAVING n >= ? ORDER BY n DESC, name", [$min]),
            'states' => DB::all("SELECT j.state_slug slug, MAX(j.state) name, COUNT(*) n FROM jobs j WHERE {$v} AND j.state_slug IS NOT NULL AND j.country_code = 'IN' GROUP BY j.state_slug HAVING n >= ? ORDER BY n DESC, name", [$min]),
            'countries' => DB::all("SELECT c.slug, c.name, c.code, COUNT(*) n FROM jobs j JOIN countries c ON c.code = j.country_code WHERE {$v} GROUP BY c.code HAVING n >= ? ORDER BY n DESC, c.name", [$min]),
        ];
    }

    public static function categoryCounts(): array
    {
        return DB::all("SELECT c.id, c.slug, c.name, c.icon, COUNT(j.id) n FROM categories c
            LEFT JOIN job_categories jc ON jc.category_id = c.id
            LEFT JOIN jobs j ON j.id = jc.job_id AND " . self::VISIBLE . "
            WHERE c.kind = 'job' GROUP BY c.id ORDER BY c.sort_order");
    }
}
