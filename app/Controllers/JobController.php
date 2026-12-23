<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Security;
use App\Data\Geo;
use App\Services\JobQuery;
use App\Services\Seo;

final class JobController extends Controller
{
    /**
     * Keyword landing pages: /{slug}-jobs and /{slug}-jobs-in-{location}. Each has its own heading,
     * title and description pattern ({n} = live jobs, {where} = " in Delhi" or ""). Entries with a
     * `canonical` point at the page that lists exactly the same jobs, so there are no duplicates.
     */
    public const SPECIAL = [
        'ngo' => ['label' => 'NGO', 'filters' => [], 'canonical' => 'jobs'],
        'social-sector' => ['label' => 'Social Sector', 'filters' => [], 'canonical' => 'jobs'],
        'development-sector' => ['label' => 'Development Sector', 'filters' => [], 'canonical' => 'jobs'],
        'international-development' => ['label' => 'International Development', 'filters' => ['intl' => 1],
            'h1' => 'International Development Jobs', 'title' => 'International Development Jobs – NGO & INGO Vacancies Worldwide',
            'desc' => 'Find international development jobs{where} with NGOs, INGOs, UN agencies, foundations and multilateral organisations. {n} live vacancies across Asia, Africa and beyond.'],
        'remote-ngo' => ['label' => 'Remote NGO', 'filters' => ['mode' => ['remote']],
            'h1' => 'Remote NGO Jobs', 'title' => 'Remote NGO Jobs – Work From Home Development Sector Jobs',
            'desc' => 'Browse remote NGO jobs{where}: {n} work-from-home roles in programmes, research, communications and fundraising with NGOs and development organisations.'],
        'hybrid-ngo' => ['label' => 'Hybrid NGO', 'filters' => ['mode' => ['hybrid']],
            'h1' => 'Hybrid NGO Jobs', 'title' => 'Hybrid NGO Jobs – Part Office, Part Remote',
            'desc' => 'Find hybrid NGO and development sector jobs{where} that combine office and remote work. {n} live vacancies with NGOs, foundations and social enterprises.'],
        'full-time-ngo' => ['label' => 'Full-time NGO', 'filters' => ['type' => ['FULL_TIME']],
            'h1' => 'Full-time NGO Jobs', 'title' => 'Full-time NGO Jobs – Permanent Development Sector Roles',
            'desc' => 'Explore {n} full-time NGO jobs{where}. Permanent programme, M&E, finance, HR and communications roles with NGOs, foundations and CSR teams.'],
        'part-time-ngo' => ['label' => 'Part-time NGO', 'filters' => ['type' => ['PART_TIME']],
            'h1' => 'Part-time NGO Jobs', 'title' => 'Part-time NGO Jobs – Flexible Social Sector Work',
            'desc' => 'Find part-time NGO jobs{where}: flexible roles with NGOs and development organisations that fit around study, family or other work.'],
        'contract-ngo' => ['label' => 'Contract & Consultancy NGO', 'filters' => ['type' => ['CONTRACTOR']],
            'h1' => 'NGO Consultancy & Contract Jobs', 'title' => 'NGO Consultancy & Contract Jobs – Development Sector Consultants',
            'desc' => 'Browse {n} consultancy and fixed-term contract jobs{where} with NGOs, foundations and development agencies: evaluations, research, training and more.'],
        'ngo-volunteer' => ['label' => 'NGO Volunteer', 'filters' => ['type' => ['VOLUNTEER']],
            'h1' => 'NGO Volunteer Opportunities', 'title' => 'NGO Volunteer Opportunities – Volunteer With NGOs',
            'desc' => 'Find volunteer opportunities with NGOs{where}. Give your time and skills to education, health, environment and community programmes.'],
        'fresher-ngo' => ['label' => 'Fresher NGO', 'filters' => ['exp' => '0-1', 'exp_stated' => 1],
            'h1' => 'NGO Jobs for Freshers', 'title' => 'NGO Jobs for Freshers – Entry Into the Development Sector',
            'desc' => 'Start your social sector career with {n} NGO jobs for freshers{where}: roles needing up to 1 year of experience, plus fellowships and internships.'],
        'entry-level-ngo' => ['label' => 'Entry-Level NGO', 'filters' => ['exp' => '1-3'],
            'h1' => 'Entry-Level NGO Jobs (1–3 Years Experience)', 'title' => 'Entry-Level NGO Jobs for 1–3 Years Experience',
            'desc' => 'Browse {n} entry-level NGO jobs{where} for professionals with 1–3 years of experience: programme associates, coordinators, officers and analysts.'],
        'mid-level-ngo' => ['label' => 'Mid-Level NGO', 'filters' => ['exp' => '3-5'],
            'h1' => 'Mid-Level NGO Jobs (3–5 Years Experience)', 'title' => 'Mid-Level NGO Jobs for 3–5 Years Experience',
            'desc' => 'Find {n} mid-level NGO and development sector jobs{where} for 3–5 years of experience: programme managers, M&E specialists and senior officers.'],
        'senior-ngo' => ['label' => 'Senior NGO', 'filters' => ['exp' => '5-10'],
            'h1' => 'Senior NGO Jobs (5–10 Years Experience)', 'title' => 'Senior NGO Jobs for 5–10 Years Experience',
            'desc' => 'Explore {n} senior NGO jobs{where} for 5–10 years of experience: programme leads, senior managers, technical specialists and state heads.'],
        'ngo-leadership' => ['label' => 'NGO Leadership', 'filters' => ['exp' => '10+'],
            'h1' => 'NGO Leadership Jobs (10+ Years Experience)', 'title' => 'NGO Leadership Jobs – Director & Head Roles',
            'desc' => 'Find NGO leadership jobs{where} for 10+ years of experience: directors, CEOs, country heads and senior leadership roles in the development sector.'],
        // Roles people search for by name (whole words in the job title).
        'programme-officer' => ['label' => 'Programme Officer', 'filters' => ['title_words' => ['programme officer', 'program officer', 'programme associate', 'program associate']],
            'h1' => 'Programme Officer Jobs in NGOs', 'title' => 'Programme Officer Jobs – NGO & Development Sector',
            'desc' => 'Browse {n} programme officer and programme associate jobs{where} with NGOs, foundations, CSR teams and development agencies. Apply on each organisation\'s own site.'],
        'project-manager' => ['label' => 'Project Manager', 'filters' => ['title_words' => ['project manager', 'programme manager', 'program manager', 'project lead', 'programme lead']],
            'h1' => 'NGO Project & Programme Manager Jobs', 'title' => 'NGO Project Manager & Programme Manager Jobs',
            'desc' => 'Find {n} project manager and programme manager jobs{where} in NGOs and international development: lead projects in education, health, livelihoods and more.'],
        'project-coordinator' => ['label' => 'Project Coordinator', 'filters' => ['title_words' => ['coordinator', 'co-ordinator']],
            'h1' => 'NGO Project Coordinator Jobs', 'title' => 'NGO Project Coordinator Jobs – Programme & Field Coordination',
            'desc' => 'Browse {n} project and programme coordinator jobs{where} with NGOs and development organisations, from district coordination to national programmes.'],
        'field-officer' => ['label' => 'Field Officer', 'filters' => ['title_words' => ['field officer', 'field coordinator', 'field associate', 'community mobiliser', 'community mobilizer', 'block coordinator', 'district coordinator', 'cluster coordinator']],
            'h1' => 'NGO Field Officer Jobs', 'title' => 'NGO Field Officer & Community Mobiliser Jobs',
            'desc' => 'Find {n} field officer, community mobiliser and block or district coordinator jobs{where} with NGOs working in rural and urban communities.'],
        'research-associate' => ['label' => 'Research Associate', 'filters' => ['title_words' => ['research associate', 'research assistant', 'research officer', 'research analyst', 'researcher', 'research fellow']],
            'h1' => 'Research Associate Jobs in the Development Sector', 'title' => 'Research Associate & Research Officer Jobs – Development Sector',
            'desc' => 'Browse {n} research associate, research officer and analyst jobs{where} with think tanks, NGOs and research organisations in the development sector.'],
        'un' => ['label' => 'UN', 'filters' => ['org_words' => ['united nations', 'UNDP', 'UNICEF', 'UNHCR', 'UNFPA', 'UN Women', 'UNOPS', 'UNESCO', 'UNEP', 'UNAIDS', 'UN-Habitat', 'UNIDO', 'UNCTAD', 'UNRWA', 'World Food Programme', 'WFP', 'World Health Organization', 'International Labour Organization', 'International Organization for Migration', 'Food and Agriculture Organization', 'IFAD']],
            'h1' => 'UN Jobs – United Nations Agency Vacancies', 'title' => 'UN Jobs – UNDP, UNICEF, WFP & United Nations Vacancies',
            'desc' => 'Find {n} United Nations jobs{where} with UNDP, UNICEF, UNHCR, WFP, UN Women and other UN agencies. Every listing links to the agency\'s own vacancy page.'],
        'csr' => ['label' => 'CSR', 'filters' => ['category' => ['csr']],
            'h1' => 'CSR Jobs', 'title' => 'CSR Jobs – Corporate Social Responsibility Careers',
            'desc' => 'Browse CSR jobs{where} with corporate foundations and CSR teams: programme management, sustainability, partnerships and impact roles.'],
    ];

    /** Old or duplicate landing slugs → the page that lists the same jobs (301). */
    private const SPECIAL_ALIASES = ['work-from-home-ngo' => 'remote-ngo', 'consultancy' => 'contract-ngo', 'ngo-consultancy' => 'contract-ngo',
        'freshers-ngo' => 'fresher-ngo', 'volunteer' => 'ngo-volunteer', 'international' => 'international-development',
        'nonprofit' => 'ngo', 'non-profit' => 'ngo', 'charity' => 'ngo', 'ngo-sector' => 'ngo', 'program-officer' => 'programme-officer', 'program-manager' => 'project-manager',
        'programme-manager' => 'project-manager', 'united-nations' => 'un', 'un-agency' => 'un', 'field-coordinator' => 'field-officer', 'research-officer' => 'research-associate'];

    /** Filters accepted from the query string. */
    private function filters(): array
    {
        $g = $_GET;
        $arr = static fn ($k) => array_values(array_filter(array_map(static fn ($v) => is_string($v) ? mb_substr(trim($v), 0, 80) : '', (array) ($g[$k] ?? [])), static fn ($v) => $v !== ''));
        return [
            'q' => mb_substr(trim((string) (is_string($g['q'] ?? null) ? $g['q'] : '')), 0, 120),
            'location' => mb_substr(trim((string) (is_string($g['location'] ?? null) ? $g['location'] : '')), 0, 80),
            'category' => $arr('category'),
            'org' => is_string($g['org'] ?? null) ? slugify($g['org']) : '',
            'type' => $arr('type'),
            'mode' => $arr('mode'),
            'exp' => is_string($g['exp'] ?? null) ? $g['exp'] : '',
            'posted' => is_string($g['posted'] ?? null) ? $g['posted'] : '',
            'salary' => is_string($g['salary'] ?? null) && is_numeric($g['salary']) ? $g['salary'] : '',
            'salary_usd' => is_string($g['salary_usd'] ?? null) && is_numeric($g['salary_usd']) ? $g['salary_usd'] : '',
            'region' => is_string($g['region'] ?? null) ? mb_substr($g['region'], 0, 40) : '',
            'sort' => in_array($g['sort'] ?? '', ['newest', 'relevance', 'deadline', 'salary'], true) ? $g['sort'] : '',
        ];
    }

    public function index(): void
    {
        $f = $this->filters();
        $total = $this->filtersUsed($f) ? null : JobQuery::fromFilters($f)->count();
        $this->listing($f, [
            'h1' => $this->searchHeading($f),
            'title' => $total !== null ? 'NGO Jobs & Development Sector Vacancies – ' . $total . ' Live Jobs' : null,
            'description' => $total !== null ? 'Search ' . $total . ' live NGO jobs, social sector and international development vacancies. Filter by city, state, country, cause area, experience and remote work.' : null,
            'intro' => null,
            'canonical' => url('jobs'),
            'crumbs' => ['Home' => url('/'), 'Jobs' => null],
            'is_search' => true,
        ]);
    }

    private function filtersUsed(array $f): bool
    {
        return (bool) array_filter([$f['q'], $f['location'], $f['category'], $f['org'], $f['type'], $f['mode'], $f['exp'], $f['posted'], $f['salary'], $f['salary_usd'], $f['region']]);
    }

    private function searchHeading(array $f): string
    {
        $what = $f['q'] !== '' ? ucwords($f['q']) . ' Jobs' : 'NGO & Development Sector Jobs';
        return $what . ($f['location'] !== '' ? ' in ' . ucwords($f['location']) : '');
    }

    /** /jobs-in-delhi, /public-health-jobs, /public-health-jobs-in-mumbai, /remote-ngo-jobs, /remote-public-health-jobs … */
    public function landing(array $p): void
    {
        $catSlug = $p['cat'] ?? null;
        $locSlug = $p['loc'] ?? null;
        if ($catSlug !== null && isset(self::SPECIAL_ALIASES[$catSlug])) {
            $to = self::SPECIAL_ALIASES[$catSlug];
            // Straight to the final page (one redirect, never a chain).
            $dest = isset(self::SPECIAL[$to]['canonical']) ? ($locSlug !== null ? 'jobs-in-' . $locSlug : self::SPECIAL[$to]['canonical']) : $to . '-jobs' . ($locSlug !== null ? '-in-' . $locSlug : '');
            redirect(url($dest) . query_suffix(), 301);
        }
        // Pages that list exactly the same jobs as another page are redirected there (no duplicates).
        if ($catSlug !== null && isset(self::SPECIAL[$catSlug]['canonical'])) {
            redirect(url($locSlug !== null ? 'jobs-in-' . $locSlug : self::SPECIAL[$catSlug]['canonical']) . query_suffix(), 301);
        }
        if ($locSlug === 'remote') {
            redirect(url($catSlug === null ? 'remote-ngo-jobs' : (isset(self::SPECIAL[$catSlug]) ? 'remote-ngo-jobs' : 'remote-' . preg_replace('/^remote-/', '', $catSlug) . '-jobs')) . query_suffix(), 301);
        }
        if ($catSlug !== null && $locSlug !== null && !empty(self::SPECIAL[$catSlug]['filters']['intl'])) {
            redirect(url('jobs-in-' . $locSlug) . query_suffix(), 301);
        }
        $preset = [];
        $catLabel = null;
        $special = null;
        $remote = false;
        if ($catSlug !== null) {
            if (isset(self::SPECIAL[$catSlug])) {
                $special = self::SPECIAL[$catSlug];
                $preset = $special['filters'];
                $catLabel = $special['label'];
            } else {
                // "remote-monitoring-evaluation" = remote jobs in that category.
                $base = $catSlug;
                if (str_starts_with($catSlug, 'remote-')) {
                    $base = substr($catSlug, 7);
                    $remote = true;
                }
                $cat = DB::one("SELECT * FROM categories WHERE kind = 'job' AND slug = ?", [$base]);
                if (!$cat) {
                    abort(404);
                }
                $preset['category'] = [$base];
                if ($remote) {
                    $preset['mode'] = ['remote'];
                }
                $catLabel = ($remote ? 'Remote ' : '') . $cat['name'];
            }
        }
        $locLabel = null;
        if ($locSlug !== null && isset(JobQuery::REGIONS[$locSlug])) {
            $locLabel = JobQuery::REGIONS[$locSlug][0];
            $preset['world_region'] = $locSlug;
        } elseif ($locSlug !== null) {
            $locLabel = $this->locationLabel($locSlug);
            if ($locLabel === null) {
                abort(404);
            }
            $preset['location'] = $locSlug;
        }
        $f = array_merge($this->filters(), $preset);
        $q = JobQuery::fromFilters($f);
        $count = $q->count();
        $facets = $q->facets();
        $where = $locLabel ? ' in ' . $locLabel : '';
        $what = $special['h1'] ?? ($catLabel ? $catLabel . ' Jobs' : 'NGO Jobs');
        $path = ltrim(Request::path(), '/');
        $canonicalPath = $path;
        $h1 = $locLabel && $special && isset($special['h1']) ? preg_replace('/^(.+?)( \(.*\))?$/u', '$1' . $where . '$2', $special['h1']) : $what . $where;
        $combo = $catSlug !== null && $locSlug !== null || $remote;
        $title = $this->landingTitle($special, $catSlug, $catLabel, $locSlug, $locLabel, $facets, $count);
        if (mb_strlen($title) > 60 && str_contains($title, ' – ')) {
            $title = preg_replace('/ – [^–]*$/u', '', $title); // keep the part people search for
        }
        $desc = $this->landingDescription($special, $what, $where, $count, $facets);
        $crumbs = ['Home' => url('/'), 'Jobs' => url('jobs')];
        if ($catLabel && $locLabel && $catSlug) {
            $crumbs[$what] = url($catSlug . '-jobs');
        }
        $crumbs[$h1] = null;
        $customIntro = Seo::intro() !== '';
        $indexable = $canonicalPath === $path && Seo::landingIndexable($count, $combo, $customIntro);
        $this->listing($f, [
            'h1' => $h1,
            'title' => $title,
            'description' => $desc,
            'intro' => $this->landingIntro($what, $where, $count, $facets),
            'canonical' => url($canonicalPath),
            'crumbs' => $crumbs,
            'robots' => $indexable ? null : Seo::NOINDEX,
            'landing' => ['cat' => $catSlug, 'loc' => $locSlug, 'cat_label' => $catLabel, 'loc_label' => $locLabel],
            'facets' => $facets, 'count' => $count,
        ]);
    }

    /** Title in the style "NGO Jobs in Delhi – Latest NGO Vacancies" (the brand is added by the layout). */
    private function landingTitle(?array $special, ?string $catSlug, ?string $catLabel, ?string $locSlug, ?string $locLabel, array $facets, int $count): string
    {
        $where = $locLabel ? ' in ' . $locLabel : '';
        if ($special && isset($special['title'])) {
            if (!$locLabel) {
                return $special['title'];
            }
            if (str_contains($special['title'], ' – ')) {
                return preg_replace('/^(.+?) – (.*)$/u', '$1' . $where . ' – $2', $special['title']);
            }
            // "Entry-Level NGO Jobs for 1–3 Years Experience" → "Entry-Level NGO Jobs in Delhi for 1–3 Years Experience"
            return str_contains($special['title'], ' Jobs') ? preg_replace('/ Jobs\b/u', ' Jobs' . $where, $special['title'], 1) : $special['title'] . $where;
        }
        if ($catLabel && !$special) {
            if ($locLabel) {
                return $catLabel . ' Jobs' . $where . ' – Latest Vacancies';
            }
            // "in India" only when nearly all of these jobs are in India; otherwise "Worldwide".
            $india = 0;
            $all = 0;
            foreach ($facets['country'] ?? [] as $c) {
                $all += (int) $c['n'];
                $india += $c['k'] === 'IN' ? (int) $c['n'] : 0;
            }
            $scope = $all > 0 && $india / $all >= 0.9 ? 'in India' : 'Worldwide';
            $t = $catLabel . ' Jobs ' . $scope;
            return mb_strlen($t) <= 42 ? $t . ' – NGO Vacancies' : $t;
        }
        return ($catLabel && $catLabel !== 'NGO' ? $catLabel . ' Jobs' : 'NGO Jobs') . $where . ' – Latest NGO Vacancies';
    }

    /** Description from live data: what the page lists, where, how many, and who is hiring. */
    private function landingDescription(?array $special, string $what, string $where, int $count, array $facets): string
    {
        $orgs = array_slice(array_column($facets['org'] ?? [], 'name'), 0, 2);
        $cats = array_map(static fn ($n) => mb_strtolower(preg_replace('/ & .*$/u', '', $n) ?? $n), array_slice(array_column($facets['category'] ?? [], 'name'), 0, 3));
        if ($special && isset($special['desc'])) {
            $d = strtr($special['desc'], ['{where}' => $where, '{n}' => $count > 0 ? (string) $count : 'New']);
        } else {
            $d = 'Explore the latest ' . lcfirst_keep($what) . $where . '.'
                . ($cats ? ' Find ' . implode(', ', $cats) . ' and other development sector vacancies' : ' Find development sector vacancies')
                . ($orgs ? ' at organisations such as ' . implode(' and ', $orgs) . '.' : ' from trusted organisations.');
        }
        if ($count === 0) {
            $d .= ' Set up a free job alert to hear about new openings first.';
        }
        return Seo::fit($d, 160);
    }

    public function internships(): void
    {
        $f = array_merge($this->filters(), ['type' => ['INTERN']]);
        $count = JobQuery::fromFilters($f)->count();
        $this->listing($f, [
            'h1' => 'NGO Internships',
            'title' => 'NGO Internships – Social Sector & Development Internships',
            'description' => 'Find ' . ($count > 0 ? $count . ' ' : '') . 'NGO internships for students and fresh graduates: paid and unpaid internships with NGOs, foundations, CSR teams and development organisations.',
            'intro' => 'Internships are the most common entry point into the development sector. Browse current openings and apply directly on the organisation\'s website.',
            'canonical' => url('ngo-internships'),
            'crumbs' => ['Home' => url('/'), 'Jobs' => url('jobs'), 'NGO Internships' => null],
            'robots' => Seo::landingIndexable($count, false, Seo::intro() !== '') ? null : Seo::NOINDEX,
            'landing' => ['cat' => 'ngo-internships', 'loc' => null, 'cat_label' => 'NGO Internships', 'loc_label' => null],
            'count' => $count,
        ]);
    }

    private function locationLabel(string $slug): ?string
    {
        if ($slug === 'remote') {
            return 'Remote';
        }
        $alias = Geo::CITY_ALIASES[str_replace('-', ' ', $slug)] ?? null;
        if ($alias) {
            redirect(url(str_replace($slug, slugify($alias), ltrim(Request::path(), '/'))), 301);
        }
        $city = DB::val('SELECT city FROM jobs WHERE city_slug = ? LIMIT 1', [$slug]) ?: DB::val('SELECT city FROM job_locations WHERE city_slug = ? LIMIT 1', [$slug]);
        if ($city) {
            return (string) $city;
        }
        $state = DB::val('SELECT state FROM jobs WHERE state_slug = ? LIMIT 1', [$slug]);
        if ($state) {
            return (string) $state;
        }
        foreach (Geo::INDIAN_STATES as $s) {
            if (slugify($s) === $slug) {
                return $s;
            }
        }
        foreach (array_keys(Geo::CITY_STATE) as $c) {
            if (slugify($c) === $slug) {
                return $c;
            }
        }
        $country = DB::val('SELECT name FROM countries WHERE slug = ?', [$slug]);
        return $country ? (string) $country : null;
    }

    private function landingIntro(string $what, string $where, int $count, array $facets): string
    {
        $orgs = array_slice(array_column($facets['org'] ?? [], 'name'), 0, 4);
        $cats = array_slice(array_column($facets['category'] ?? [], 'name'), 0, 3);
        $s = $count > 0
            ? "There are currently {$count} open " . lcfirst_keep($what) . $where . ' on ' . setting('site_name', 'NGO Hiring') . '.'
            : 'There are no open ' . lcfirst_keep($what) . $where . ' right now — new vacancies are added twice daily, so set up a job alert to be the first to know.';
        if ($orgs) {
            $s .= ' Organisations hiring include ' . implode(', ', $orgs) . '.';
        }
        if ($cats) {
            $s .= ' Popular areas: ' . implode(', ', $cats) . '.';
        }
        return $s;
    }

    private function listing(array $f, array $ctx): void
    {
        $q = JobQuery::fromFilters($f);
        if ($f['location'] === '' && empty($f['country']) && empty($ctx['no_prefer'])) {
            $q->forVisitor();
        }
        $total = $ctx['count'] ?? $q->count();
        $per = max(5, min(50, (int) setting('jobs_per_page', 20)));
        $pg = new Paginator($total, $per);
        $sort = $f['sort'] ?: ($f['q'] !== '' ? 'relevance' : 'newest');
        $jobs = $q->fetch($per, $pg->offset, $sort);
        $facets = $ctx['facets'] ?? $q->facets();
        $hasFilters = (bool) array_filter([$f['q'], $f['location'], $f['category'], $f['org'], $f['type'], $f['mode'], $f['exp'], $f['posted'], $f['salary'], $f['salary_usd'], $f['region']]);
        $robots = $ctx['robots'] ?? null;
        if (!empty($ctx['is_search']) && $hasFilters) {
            $robots = 'noindex,follow'; // internal search results are not indexed; landing pages are.
        }
        $canonical = $ctx['canonical'] . ($pg->page > 1 ? '?page=' . $pg->page : '');
        $title = $ctx['title'] ?? ($ctx['h1'] . ($total ? ' – ' . $total . ' Vacancies' : ''));
        $faq = !empty($ctx['landing']) && $pg->page === 1 ? $this->landingFaq($ctx['h1'], $total, $facets) : [];
        $ld = [Seo::breadcrumbLd($ctx['crumbs'])];
        if ($faq && $total > 0) {
            $ld[] = Seo::faqLd($faq);
        }
        $this->render('jobs/index', [
            'seo' => [
                'title' => $title . ($pg->page > 1 ? ' – Page ' . $pg->page : ''),
                'description' => $ctx['description'] ?? ('Browse ' . ($total ?: '') . ' NGO jobs, social sector and development sector vacancies across Asia and worldwide. Filter by location, cause area, experience, salary and remote work.'),
                'canonical' => $canonical,
                'robots' => $robots,
                'prev' => $pg->page > 1 ? $pg->url($pg->page - 1) : null,
                'next' => $pg->page < $pg->pages ? $pg->url($pg->page + 1) : null,
            ],
            'ld' => $ld, 'faq' => $faq,
            'crumbs' => $ctx['crumbs'],
            'h1' => $ctx['h1'],
            'intro' => $ctx['intro'],
            'jobs' => $jobs, 'total' => $total, 'pg' => $pg, 'f' => $f, 'facets' => $facets, 'sort' => $sort,
            'categories' => array_values(array_filter(JobQuery::categoryCounts(), static fn ($c) => (int) $c['n'] > 0 || in_array($c['slug'], (array) $f['category'], true))),
            'landing' => $ctx['landing'] ?? null,
            'related' => $this->related($ctx['landing'] ?? null),
            'form_action' => !empty($ctx['is_search']) ? url('jobs') : $ctx['canonical'],
        ], 'listing', 300);
    }

    /** Short, factual FAQ for SEO landing pages (city / cause / remote / internship pages). */
    private function landingFaq(string $h1, int $total, array $facets): array
    {
        $site = (string) setting('site_name', 'NGO Hiring');
        $what = mb_strtolower($h1);
        $what = str_ireplace(['ngo ', ' india', 'csr ', 'm&e '], ['NGO ', ' India', 'CSR ', 'M&E '], $what);
        $orgs = array_slice(array_column($facets['org'] ?? [], 'name'), 0, 5);
        $faq = [
            ["How many {$what} are open right now?", $total > 0
                ? "There are {$total} open {$what} on {$site} today. Listings are checked twice a day and expired vacancies are removed automatically, so everything you see is current."
                : "There are no open {$what} at the moment. New vacancies are added twice a day — set up a job alert and we will email you as soon as one is posted."],
        ];
        if ($orgs) {
            $faq[] = ["Which organisations are hiring for {$what}?", 'Organisations currently hiring include ' . implode(', ', $orgs) . '. Open any listing to read about the organisation and apply on its own website.'];
        }
        $faq[] = ["How do I apply for {$what}?", "Open a listing, read the eligibility and responsibilities, and click Apply. With a free {$site} account you can apply, save jobs and track every application from your dashboard. Applying is always free — never pay anyone for a job."];
        $faq[] = ["Can I get alerts for new {$what}?", 'Yes. <a href="' . e(url('job-alerts')) . '">Job alerts</a> send you new matching jobs daily or weekly, and our free <a href="' . e(url('/')) . '#newsletter">newsletter</a> shares the best openings every week.'];
        return $faq;
    }

    /** Internal links for landing pages (location × category matrix). */
    /**
     * Internal links for listing pages: only to landing pages that are themselves indexable, so
     * visitors and crawlers never land on thin or empty pages. @return array<string,array<int,array{0:string,1:string}>> heading => [[path, label]]
     */
    private function related(?array $landing): array
    {
        $all = \App\Services\Landings::indexable();
        $cur = ltrim(Request::path(), '/');
        $pick = static function (callable $fn, int $max) use ($all, $cur): array {
            $rows = array_filter($all, static fn ($l) => $l['path'] !== $cur && $fn($l));
            uasort($rows, static fn ($a, $b) => $b['count'] <=> $a['count']);
            return array_map(static fn ($l) => [$l['path'], $l['label']], array_values(array_slice($rows, 0, $max)));
        };
        $out = [];
        $cat = $landing['cat'] ?? null;
        $loc = $landing['loc'] ?? null;
        if ($loc) {
            $out['More jobs in ' . ($landing['loc_label'] ?? '')] = $pick(static fn ($l) => $l['loc'] === $loc && $l['combo'], 14);
        }
        if ($cat) {
            $out[($landing['cat_label'] ?? 'These') . ' jobs by city'] = $pick(static fn ($l) => $l['cat'] === $cat && $l['loc'] !== null && $l['loc'] !== $loc, 14);
        }
        $out['NGO jobs by city'] = $pick(static fn ($l) => $l['kind'] === 'city', 16);
        $out['Jobs by state and country'] = $pick(static fn ($l) => in_array($l['kind'], ['state', 'country'], true), 14);
        $out['Jobs by type and experience'] = $pick(static fn ($l) => $l['kind'] === 'special', 14);
        $out['Jobs by sector'] = $pick(static fn ($l) => $l['kind'] === 'category', 18);
        return array_filter($out);
    }

    public function show(array $p): void
    {
        $slug = $p['slug'];
        if (!preg_match('/-(\d+)$/', $slug, $m)) {
            abort(404);
        }
        $job = DB::one('SELECT j.*, c.name AS country_name FROM jobs j LEFT JOIN countries c ON c.code = j.country_code WHERE j.id = ?', [(int) $m[1]]);
        $visible = $job && (in_array($job['status'], ['published', 'expired', 'closed'], true) || ($job['status'] === 'scheduled' && strtotime($job['publish_at'] . ' UTC') <= time()));
        if (!$visible) {
            abort(404);
        }
        if ($job['slug'] !== $slug) {
            redirect(job_url($job), 301);
        }
        if ($job['status'] === 'scheduled') {
            $job['status'] = 'published';
        }
        // Long-closed vacancies answer 410 Gone, so search engines drop them for good.
        $closedAt = $job['valid_through'] && strtotime($job['valid_through'] . ' UTC') < time() ? $job['valid_through'] : ($job['status'] !== 'published' ? $job['updated_at'] : null);
        $goneDays = (int) setting('seo_gone_after_days', 60);
        if ($closedAt && $goneDays > 0 && strtotime($closedAt . ' UTC') < time() - $goneDays * 86400) {
            http_response_code(410);
            header('X-Robots-Tag: noindex');
            \App\Core\Security::sendHeaders();
            \App\Core\View::render('errors/404', ['seo' => ['title' => 'This vacancy has closed', 'robots' => 'noindex,follow'],
                'message' => 'The ' . $job['title'] . ' vacancy at ' . $job['org_name'] . ' closed on ' . format_date($closedAt) . '.']);
            return;
        }
        DB::run('UPDATE jobs SET views = views + 1 WHERE id = ?', [$job['id']]);
        $org = $job['organisation_id'] ? DB::one('SELECT * FROM organisations WHERE id = ?', [$job['organisation_id']]) : null;
        $cats = DB::all('SELECT c.name, c.slug FROM job_categories jc JOIN categories c ON c.id = jc.category_id WHERE jc.job_id = ? ORDER BY jc.confidence DESC', [$job['id']]);
        $locations = DB::all('SELECT city, state, country_code FROM job_locations WHERE job_id = ?', [$job['id']]);
        $sources = DB::all('SELECT s.name, s.organisation, js.source_url FROM job_sources js JOIN sources s ON s.id = js.source_id WHERE js.job_id = ? LIMIT 3', [$job['id']]);
        $active = $job['status'] === 'published' && (!$job['valid_through'] || strtotime($job['valid_through'] . ' UTC') >= time());

        $similarFilters = ['category' => array_slice(array_column($cats, 'slug'), 0, 1)];
        $similar = array_values(array_filter(JobQuery::fromFilters($similarFilters)->fetch(7), static fn ($j) => (int) $j['id'] !== (int) $job['id']));
        if (count($similar) < 3 && $job['city_slug']) {
            foreach (JobQuery::fromFilters(['location' => $job['city_slug']])->fetch(6) as $j) {
                if ((int) $j['id'] !== (int) $job['id']) {
                    $similar[$j['id']] = $j;
                }
            }
        }
        $similar = array_slice(array_values($similar), 0, 6);
        $loc = trim(implode(', ', array_filter([$job['city'], $job['state'] && $job['state'] !== $job['city'] ? $job['state'] : null, $job['country_name']])));
        $crumbs = ['Home' => url('/'), 'Jobs' => url('jobs')];
        if ($job['city_slug']) {
            $crumbs['Jobs in ' . $job['city']] = url('jobs-in-' . $job['city_slug']);
        } elseif ($cats) {
            $crumbs[$cats[0]['name'] . ' Jobs'] = url($cats[0]['slug'] . '-jobs');
        }
        $crumbs[$job['title']] = null;

        $ld = [Seo::breadcrumbLd($crumbs)];
        $eligible = $active && Seo::jobEligible($job);
        if ($eligible) {
            $ld[] = Seo::jobPostingLd($job, $org, $locations);
        }
        $title = $job['seo_title'] ?: Seo::jobTitleTag($job, $active);
        $desc = $job['seo_description'] ?: Seo::jobDescription($job, $loc, $active);
        $this->render('jobs/show', [
            'seo' => [
                'title' => $title, 'description' => $desc, 'canonical' => job_url($job), 'og_type' => 'article',
                'robots' => $active ? null : 'noindex,follow',
                'published' => $job['date_posted'], 'modified' => $job['updated_at'],
                'image' => $org['logo_url'] ?? null,
            ],
            'ld' => $ld, 'crumbs' => $crumbs,
            'job' => $job, 'org' => $org, 'cats' => $cats, 'locations' => $locations, 'sources' => $sources, 'similar' => $similar,
            'active' => $active, 'loc' => $loc, 'eligible' => $eligible,
        ], 'detail', 600);
    }

    /** Outbound apply redirect (counts clicks; nofollow; only to stored http(s) URLs). */
    public function go(array $p): void
    {
        $job = DB::one('SELECT id, slug, title, org_name, apply_url, apply_email, source_url FROM jobs WHERE id = ?', [(int) $p['id']]);
        $byEmail = isset($_GET['m']) && $job && $job['apply_email'] && filter_var($job['apply_email'], FILTER_VALIDATE_EMAIL);
        $target = $job ? ($job['apply_url'] ?: $job['source_url']) : null;
        if (!$job || (!$byEmail && (!$target || !preg_match('#^https?://#i', $target)))) {
            abort(404);
        }
        header('X-Robots-Tag: noindex, nofollow');
        // Signed-in job seekers only (configurable in Admin → Settings → Candidates).
        $me = \App\Core\CandidateAuth::user();
        if (!$me && setting('auth_require_login_to_apply', '1') === '1') {
            header('Cache-Control: no-store');
            flash('info', 'Sign in or create a free account to apply. It takes 20 seconds with Google.');
            redirect(url('login', ['next' => '/go/' . $job['id'] . ($byEmail ? '?m=1' : ''), 'apply' => $job['id']]));
        }
        if ($me) {
            DB::run('INSERT IGNORE INTO candidate_applications (candidate_id, job_id, created_at) VALUES (?, ?, UTC_TIMESTAMP())', [$me['id'], $job['id']]);
        }
        if (Security::rateLimit('go:' . Request::ipHash() . ':' . $job['id'], 5, 3600)) {
            DB::run('UPDATE jobs SET apply_clicks = apply_clicks + 1 WHERE id = ?', [$job['id']]);
        }
        if ($byEmail) {
            header('Cache-Control: no-store');
            $this->render('jobs/apply-email', ['seo' => ['title' => 'Apply by email: ' . $job['title'], 'robots' => 'noindex,nofollow'], 'job' => $job], 'page');
            return;
        }
        header('Referrer-Policy: origin');
        redirect($target, 302);
    }

    public function report(array $p): void
    {
        $err = Csrf::verifyPublic('report');
        if ($err !== null) {
            $this->formResult(false, $err === 'spam' ? 'Thanks!' : $err, url('jobs'));
            return;
        }
        if (!Security::rateLimit('report:' . Request::ipHash(), 5, 3600)) {
            Security::tooMany();
        }
        $job = DB::one('SELECT id, slug FROM jobs WHERE id = ?', [(int) $p['id']]);
        if (!$job) {
            abort(404);
        }
        $reason = Request::str('reason', 60);
        $allowed = ['expired', 'incorrect', 'fake', 'payment', 'broken_link', 'other'];
        DB::insert('job_reports', [
            'job_id' => $job['id'], 'reason' => in_array($reason, $allowed, true) ? $reason : 'other',
            'details' => Request::text('details', 2000) ?: null,
            'email' => Security::validEmail(Request::str('email', 190)) ? Request::str('email', 190) : null,
            'ip_hash' => Request::ipHash(), 'created_at' => now_utc(),
        ]);
        $this->formResult(true, 'Thank you — our team will review this listing.', job_url($job));
    }

    public function browse(): void
    {
        $locs = JobQuery::locations(1);
        $crumbs = ['Home' => url('/'), 'Browse jobs' => null];
        $this->render('jobs/browse', [
            'seo' => ['title' => 'Browse NGO Jobs by Location, Category & Organisation', 'description' => 'Browse all NGO and development sector jobs by city, state, country, cause area and organisation.'],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs,
            'locs' => $locs, 'cats' => JobQuery::categoryCounts(),
            'orgs' => DB::all('SELECT o.name, o.slug, COUNT(j.id) n FROM organisations o JOIN jobs j ON j.organisation_id = o.id AND ' . JobQuery::VISIBLE . ' GROUP BY o.id ORDER BY o.name'),
            'special' => array_filter(\App\Services\Landings::all(), static fn ($l) => $l['kind'] === 'special'),
        ], 'listing', 600);
    }

    public function saved(): void
    {
        if (\App\Core\CandidateAuth::user()) {
            redirect(url('account/saved'));
        }
        $crumbs = ['Home' => url('/'), 'Saved jobs' => null];
        $this->render('jobs/saved', ['seo' => ['title' => 'Saved jobs', 'robots' => 'noindex,follow'], 'crumbs' => $crumbs, 'ld' => []], 'page');
    }
}
