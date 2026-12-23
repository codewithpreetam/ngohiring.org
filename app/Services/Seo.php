<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;

/** Central SEO metadata + structured data builders. */
final class Seo
{
    public static function siteName(): string
    {
        return (string) setting('site_name', 'NGO Hiring');
    }

    public const INDEX = 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1';
    public const NOINDEX = 'noindex,follow';

    /** Query parameters that never change what a page shows (tracking, pagination). */
    private const NEUTRAL_PARAMS = ['page', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'msclkid', 'ref', 'mc_cid', 'mc_eid', 'srsltid'];

    private static array $overrideCache = [];

    /** Brand used at the end of page titles ("… | NGOHiring"). */
    public static function brand(): string
    {
        return trim((string) setting('seo_brand', 'NGOHiring')) ?: 'NGOHiring';
    }

    /** "/Jobs-in-Delhi/" → "/jobs-in-delhi": the key used for admin page overrides. */
    public static function normalisePath(string $path): string
    {
        $path = (string) (parse_url($path, PHP_URL_PATH) ?: '/');
        $base = rtrim((string) (parse_url((string) env('APP_URL', ''), PHP_URL_PATH) ?? ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = '/' . trim(mb_strtolower(rawurldecode($path)), '/');
        return $path === '' ? '/' : $path;
    }

    /** Admin override for a URL path (SEO → Page overrides), or null. */
    public static function override(?string $path = null): ?array
    {
        $key = self::normalisePath($path ?? Request::path());
        if (!array_key_exists($key, self::$overrideCache)) {
            try {
                self::$overrideCache[$key] = \App\Core\DB::one('SELECT * FROM seo_overrides WHERE path_hash = ?', [sha1($key)]) ?: null;
            } catch (\Throwable) {
                self::$overrideCache[$key] = null; // table not installed yet
            }
        }
        return self::$overrideCache[$key];
    }

    public static function clearOverrideCache(): void
    {
        self::$overrideCache = [];
    }

    /** Current page number from ?page= (1 when absent). */
    public static function pageNumber(): int
    {
        return max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
    }

    /** True when the URL carries parameters that change the listing (filters, sorting, search). */
    public static function hasVariantParams(): bool
    {
        foreach (array_keys($_GET) as $k) {
            if (!in_array((string) $k, self::NEUTRAL_PARAMS, true)) {
                return true;
            }
        }
        return false;
    }

    /** Heading for the page: an admin override on page 1, otherwise the given default. */
    public static function h1(string $default): string
    {
        $o = self::pageNumber() === 1 ? self::override() : null;
        return trim((string) ($o['h1'] ?? '')) !== '' ? (string) $o['h1'] : $default;
    }

    /** Extra introduction written by an admin for this URL (sanitised HTML), or ''. */
    public static function intro(): string
    {
        $o = self::pageNumber() === 1 ? self::override() : null;
        return trim((string) ($o['intro'] ?? '')) !== '' ? \App\Core\Sanitizer::html((string) $o['intro'], false) : '';
    }

    /** Shorten at a word boundary without a trailing ellipsis when it already ends a sentence. */
    public static function fit(string $text, int $max = 160): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $dot = mb_strrpos($cut, '. ');
        if ($dot !== false && $dot > $max * 0.6) {
            return mb_substr($cut, 0, $dot + 1);
        }
        return str_limit($text, $max - 1);
    }

    /** A long title cut to $max characters keeping its start and its end, which often tell similar items apart. */
    public static function shortTitle(string $title, int $max = 65): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title) ?? '');
        if (mb_strlen($title) <= $max) {
            return $title;
        }
        $tailLen = (int) floor($max * 0.35);
        $tail = mb_substr($title, -$tailLen);
        $sp = mb_strpos($tail, ' ');
        $tail = $sp !== false ? mb_substr($tail, $sp + 1) : $tail;
        $head = mb_substr($title, 0, $max - mb_strlen($tail) - 2);
        $hs = mb_strrpos($head, ' ');
        $head = rtrim($hs !== false && $hs > 10 ? mb_substr($head, 0, $hs) : $head, ' ,;:–-');
        return $head . ' … ' . $tail;
    }

    /**
     * Index rule for job landing pages (city, category, type, experience, remote…).
     * Single-filter pages need `landing_min_jobs` live jobs (default 3); combinations (category in a
     * city, freshers in a city…) need `landing_min_jobs_combo` (default 5). A page with an admin-written
     * introduction counts as having its own content and needs only 1 live job.
     */
    public static function landingIndexable(int $count, bool $combo, bool $customIntro = false): bool
    {
        if ($customIntro) {
            return $count >= 1;
        }
        $min = $combo ? (int) setting('landing_min_jobs_combo', 5) : (int) setting('landing_min_jobs', 3);
        return $count >= max(1, $min);
    }

    /** Normalised meta array consumed by the layout. */
    public static function meta(array $m): array
    {
        $page = self::pageNumber();
        $o = $page === 1 ? self::override() : null;
        $title = trim((string) (($o['title'] ?? '') !== '' ? $o['title'] : ($m['title'] ?? '')));
        $brand = self::brand();
        $site = self::siteName();
        if ($title === '') {
            $full = \App\Controllers\HomeController::TITLE;
        } elseif (str_contains($title, $brand)) {
            $full = $title;
        } elseif ($site !== '' && str_ends_with($title, ' | ' . $site)) {
            $full = mb_substr($title, 0, -mb_strlen(' | ' . $site)) . ' | ' . $brand; // one spelling of the brand everywhere
        } elseif (str_contains($title, $site)) {
            $full = $title;
        } else {
            // The brand is added only when it fits; Google shows the site name beside results anyway.
            // Long generated titles (imported grants, tenders) are cut at a word so search results show them whole.
            $full = mb_strlen($title . ' | ' . $brand) <= 65 ? $title . ' | ' . $brand : (mb_strlen($title) > 68 && !$o ? self::shortTitle($title, 65) : $title);
        }
        $custom = ($o['description'] ?? '') !== '';
        $desc = $custom ? (string) $o['description'] : (string) ($m['description'] ?? setting('site_description', ''));
        // Descriptions written by people are kept (up to 320 characters); generated ones are trimmed to ~160.
        $desc = ($custom || !empty($m['description_keep'])) ? self::fit($desc, 320) : self::fit($desc, 160);
        $canonical = ($o['canonical_url'] ?? '') !== '' ? (string) $o['canonical_url'] : ($m['canonical'] ?? url(ltrim(Request::path(), '/')));
        $robots = ($o['robots'] ?? '') !== '' ? (string) $o['robots'] : ($m['robots'] ?? self::INDEX);
        if (str_starts_with($robots, 'index') && ($o['robots'] ?? '') === '') {
            // Sorted, filtered or searched variants of a page and (unless enabled) page 2+ stay out of the index.
            if (self::hasVariantParams() || ($page > 1 && setting('seo_index_pagination', '0') !== '1')) {
                $robots = self::NOINDEX;
            }
        }
        if ($robots === 'index,follow') {
            $robots = self::INDEX;
        }
        $image = ($o['og_image'] ?? '') !== '' ? (string) $o['og_image'] : ($m['image'] ?? (setting('default_og_image') ?: url('assets/img/og-default.png')));
        $image = self::absUrl($image) ?? url('assets/img/og-default.png'); // social sites need a full address (stored logos are /uploads/… paths)
        return [
            'title' => mb_substr($full, 0, 120),
            'description' => $desc,
            'canonical' => $canonical,
            'robots' => $robots,
            'og_title' => ($o['og_title'] ?? '') !== '' ? (string) $o['og_title'] : ($m['og_title'] ?? mb_substr($full, 0, 120)),
            'og_description' => ($o['og_description'] ?? '') !== '' ? self::fit((string) $o['og_description'], 320) : ($m['og_description'] ?? $desc),
            'og_type' => $m['og_type'] ?? 'website',
            'image' => $image,
            'image_alt' => $m['image_alt'] ?? null,
            'extra_ld' => self::customSchema($o),
            'prev' => $m['prev'] ?? null,
            'next' => $m['next'] ?? null,
            'published' => $m['published'] ?? null,
            'modified' => $m['modified'] ?? null,
            'keywords' => $m['keywords'] ?? null,
        ];
    }

    /** Schema types an admin may add by hand (validated JSON-LD; never JobPosting, which is generated from the job). */
    public const CUSTOM_SCHEMA_TYPES = ['FAQPage', 'WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'ItemList', 'Event', 'Course', 'EducationalOccupationalProgram', 'Organization', 'NGO', 'HowTo'];

    /** @return array<int,array> admin-added JSON-LD blocks for this URL */
    public static function customSchema(?array $o): array
    {
        $raw = trim((string) ($o['schema_json'] ?? ''));
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) && self::validCustomSchema($data) === null ? [$data] : [];
    }

    /** Error message for a hand-written JSON-LD block, or null when it is acceptable. */
    public static function validCustomSchema(mixed $data): ?string
    {
        if (!is_array($data) || array_is_list($data)) {
            return 'Enter one JSON-LD object, e.g. {"@context":"https://schema.org","@type":"FAQPage",…}.';
        }
        if (($data['@context'] ?? '') !== 'https://schema.org' && ($data['@context'] ?? '') !== 'https://schema.org/') {
            return '"@context" must be "https://schema.org".';
        }
        if (!in_array($data['@type'] ?? '', self::CUSTOM_SCHEMA_TYPES, true)) {
            return '"@type" must be one of: ' . implode(', ', self::CUSTOM_SCHEMA_TYPES) . '.';
        }
        return null;
    }

    public static function breadcrumbLd(array $crumbs): array
    {
        $items = [];
        $i = 1;
        foreach ($crumbs as $label => $href) {
            $item = ['@type' => 'ListItem', 'position' => $i++, 'name' => $label];
            if ($href) {
                $item['item'] = $href;
            }
            $items[] = $item;
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** FAQPage structured data from [[question, answer], ...]. */
    public static function faqLd(array $faq): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn ($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(html_entity_decode(strip_tags($qa[1]), ENT_QUOTES, 'UTF-8'))]], $faq),
        ];
    }

    public static function websiteLd(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite', '@id' => base_url() . '/#website', 'url' => base_url() . '/', 'name' => self::siteName(),
                    'description' => setting('site_description', ''), 'inLanguage' => 'en',
                    'publisher' => ['@id' => base_url() . '/#organization'],
                    'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('jobs') . '?q={search_term_string}'], 'query-input' => 'required name=search_term_string'],
                ],
                [
                    '@type' => 'Organization', '@id' => base_url() . '/#organization', 'name' => self::siteName(), 'url' => base_url() . '/',
                    'logo' => ['@type' => 'ImageObject', 'url' => url('assets/img/logo-400.png'), 'width' => 400, 'height' => 150],
                    'sameAs' => array_values(array_filter([setting('social_linkedin'), setting('social_twitter'), setting('social_instagram'), setting('social_facebook'), setting('social_youtube')])),
                    'areaServed' => self::areaServed(),
                    'knowsAbout' => ['NGO jobs', 'Development sector jobs', 'CSR jobs', 'Social sector careers', 'Fellowships', 'Internships', 'Humanitarian jobs'],
                    'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => public_email(), 'availableLanguage' => ['English', 'Hindi']],
                    'founder' => setting('founder_name') ? array_filter(['@type' => 'Person', '@id' => url('founder') . '#person', 'name' => setting('founder_name'), 'url' => url('founder'), 'sameAs' => array_values(array_filter([founder_profile_url(), setting('founder_linkedin_url'), setting('founder_topmate_url')]))]) : null,
                ],
            ],
        ];
    }

    /** Worldwide, Asia first: the countries where most development-sector roles we list are based. */
    public static function areaServed(): array
    {
        $out = [];
        foreach (['India', 'Bangladesh', 'Nepal', 'Sri Lanka', 'Pakistan', 'Bhutan', 'Afghanistan', 'Myanmar', 'Thailand', 'Cambodia', 'Philippines', 'Indonesia', 'Vietnam', 'Timor-Leste', 'Singapore', 'United States', 'United Kingdom', 'Canada', 'Australia', 'Germany', 'France', 'Switzerland', 'Netherlands', 'Belgium',
            'Kenya', 'Uganda', 'Ethiopia', 'Nigeria', 'South Africa', 'Tanzania', 'Rwanda', 'Ghana', 'Democratic Republic of the Congo', 'Mozambique', 'Malawi',
            'United Arab Emirates', 'Jordan', 'Lebanon', 'Philippines', 'Indonesia', 'Thailand', 'Singapore', 'Brazil', 'Mexico', 'Colombia'] as $c) {
            $out[] = ['@type' => 'Country', 'name' => $c];
        }
        return $out;
    }

    /** True if a job page may carry JobPosting markup (active, complete, permitted). */
    public static function jobEligible(array $job): bool
    {
        if ($job['status'] !== 'published' || ($job['valid_through'] && strtotime($job['valid_through'] . ' UTC') < time())) {
            return false;
        }
        if ((int) $job['full_description_allowed'] !== 1 || mb_strlen(plain_text((string) $job['description'])) < 80) {
            return false;
        }
        if (!$job['date_posted'] || trim((string) $job['org_name']) === '') {
            return false;
        }
        // Google needs a place, and for remote jobs the country applicants must live in (never guessed).
        if ($job['work_mode'] === 'remote') {
            return (bool) $job['country_code'] || (bool) $job['city'];
        }
        return $job['city'] || $job['state'] || $job['country_code'];
    }

    public static function jobPostingLd(array $job, ?array $org, array $locations): array
    {
        $ld = [
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => self::jobTitleForGoogle((string) $job['title']),
            'description' => (string) $job['description'],
            'datePosted' => gmdate('Y-m-d\TH:i:sP', (int) strtotime($job['date_posted'] . ' UTC')),
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $job['org_name'],
                'sameAs' => self::absUrl($org['website'] ?? null),
                'logo' => self::absUrl($org['logo_url'] ?? null),
            ]),
            'identifier' => ['@type' => 'PropertyValue', 'name' => $job['org_name'], 'value' => (string) ($job['external_id'] ?: 'NGOH-' . $job['id'])],
            'url' => job_url($job),
            'directApply' => false,
        ];
        if ($job['valid_through']) {
            $ld['validThrough'] = gmdate('Y-m-d\TH:i:sP', (int) strtotime($job['valid_through'] . ' UTC'));
        }
        $types = array_values(array_intersect(array_map('trim', explode(',', strtoupper((string) $job['employment_type']))), ['FULL_TIME', 'PART_TIME', 'CONTRACTOR', 'TEMPORARY', 'INTERN', 'VOLUNTEER', 'PER_DIEM', 'OTHER']));
        if ($types) {
            $ld['employmentType'] = count($types) === 1 ? $types[0] : $types;
        }
        $places = [];
        $locs = $locations ?: [['city' => $job['city'], 'state' => $job['state'], 'country_code' => $job['country_code']]];
        // "Remote" / "Work from home" written as a city is not a place: the job is remote (Google: jobLocationType TELECOMMUTE).
        $remoteWord = '/^(remote|work[\s-]*from[\s-]*home|wfh|anywhere|home[\s-]*based|online|virtual)\b/i';
        $remoteCity = false;
        foreach ($locs as $k => $l) {
            if (!empty($l['city']) && preg_match($remoteWord, trim((string) $l['city']))) {
                $locs[$k]['city'] = null;
                $remoteCity = true;
            }
        }
        if ($remoteCity) {
            $job['work_mode'] = 'remote';
        }
        foreach ($locs as $l) {
            $addr = array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $job['street_address'] ?? null,
                'addressLocality' => $l['city'] ?? null,
                'addressRegion' => $l['state'] ?? null,
                'postalCode' => $job['postal_code'] ?? null,
                'addressCountry' => $l['country_code'] ?? null,
            ]);
            if (count($addr) > 1) {
                $places[] = ['@type' => 'Place', 'address' => $addr];
            }
        }
        if ($job['work_mode'] === 'remote') {
            $ld['jobLocationType'] = 'TELECOMMUTE';
            $ld['applicantLocationRequirements'] = array_values(array_map(
                static fn ($l) => ['@type' => 'Country', 'name' => \App\Data\Geo::COUNTRIES[$l['country_code']][0] ?? $l['country_code']],
                array_filter($locs, static fn ($l) => !empty($l['country_code']))
            ));
            if (!$ld['applicantLocationRequirements']) {
                unset($ld['applicantLocationRequirements']);
            }
            if ($places && array_filter($locs, static fn ($l) => !empty($l['city']))) {
                $ld['jobLocation'] = count($places) === 1 ? $places[0] : $places;
            }
        } elseif ($places) {
            $ld['jobLocation'] = count($places) === 1 ? $places[0] : $places;
        }
        if ($job['salary_min'] !== null || $job['salary_max'] !== null) {
            $val = ['@type' => 'QuantitativeValue', 'unitText' => $job['salary_unit'] ?: 'YEAR'];
            if ($job['salary_min'] !== null && $job['salary_max'] !== null && (float) $job['salary_min'] !== (float) $job['salary_max']) {
                $val['minValue'] = (float) $job['salary_min'];
                $val['maxValue'] = (float) $job['salary_max'];
            } else {
                $val['value'] = (float) ($job['salary_min'] ?? $job['salary_max']);
            }
            $ld['baseSalary'] = ['@type' => 'MonetaryAmount', 'currency' => $job['salary_currency'] ?: 'INR', 'value' => $val];
        }
        if ($job['experience_min'] !== null && (int) $job['experience_min'] > 0) {
            $ld['experienceRequirements'] = ['@type' => 'OccupationalExperienceRequirements', 'monthsOfExperience' => (int) $job['experience_min'] * 12];
        }
        if ($cred = self::credential((string) $job['education'])) {
            $ld['educationRequirements'] = ['@type' => 'EducationalOccupationalCredential', 'credentialCategory' => $cred];
        }
        return $ld;
    }

    /**
     * Job page title: "Programme Manager Jobs at XYZ Foundation, Delhi" (brand added by the layout).
     * Long titles drop the city, then the word "Jobs", so the role and employer stay visible.
     */
    public static function jobTitleTag(array $job, bool $active): string
    {
        $role = self::jobTitleForGoogle((string) $job['title']);
        $org = trim((string) $job['org_name']);
        // City, else the state ("India - Bihar" jobs), so similar vacancies in different places keep different titles.
        $city = trim((string) ($job['city'] ?? '')) ?: trim((string) ($job['state'] ?? ''));
        $at = $city !== '' ? ', ' . $city : '';
        $jobs = preg_match('/\bjobs?$/i', $role) ? $role : $role . ' Jobs';
        // Longest wording that fits ~60 characters; the city stays because it tells similar vacancies apart.
        $t = null;
        foreach ([$jobs . ' at ' . $org . $at, $role . ' at ' . $org . $at] as $try) {
            if (mb_strlen($try) <= 60) {
                $t = $try;
                break;
            }
        }
        $short = self::shortOrgName($org);
        if ($t === null && mb_strlen($role . ' – ' . $short . $at) <= 60) {
            $t = $role . ' – ' . $short . $at;
        }
        if ($t === null && mb_strlen($at) <= 20) {
            $t = str_limit($role, 60 - mb_strlen($at)) . $at; // the employer is in the description and on the page
        }
        $t ??= str_limit($role . ' – ' . $short, 60);
        return $active ? $t : $t . ' (Closed)';
    }

    /**
     * Short form of a long organisation name for titles: the acronym it is known by
     * ("iFOREST (International Forum …)" → "iFOREST", "Society for … – SEARCH" → "SEARCH"), else the name.
     */
    public static function shortOrgName(string $name, int $max = 34): string
    {
        $name = trim($name);
        if (mb_strlen($name) <= $max) {
            return $name;
        }
        if (preg_match('/^(.{2,30}?)\s*\((.+)\)$/u', $name, $m)) {
            return mb_strlen($m[1]) <= $max ? trim($m[1]) : (mb_strlen($m[2]) <= $max ? trim($m[2]) : str_limit($name, $max));
        }
        if (preg_match('/\s[-–]\s*([A-Z][A-Za-z]{1,14})$/u', $name, $m) || preg_match('/\(([A-Z][A-Za-z]{1,14})\)/u', $name, $m)) {
            return $m[1];
        }
        return str_limit($name, $max);
    }

    /** Job meta description from the job's own facts (never invented): role, employer, place, deadline. */
    public static function jobDescription(array $job, string $loc, bool $active): string
    {
        $role = self::jobTitleForGoogle((string) $job['title']);
        $where = $loc !== '' ? ' in ' . $loc : '';
        if (!$active) {
            return self::fit('The ' . $role . ' vacancy at ' . $job['org_name'] . $where . ' has closed. See similar open NGO and development sector jobs and set up a free job alert.', 160);
        }
        $base = 'Explore the ' . $role . ' vacancy at ' . $job['org_name'] . $where . '.';
        $deadline = $job['valid_through'] ? ' Apply by ' . format_date($job['valid_through']) . '.' : '';
        foreach ([' Check responsibilities, eligibility, experience requirements and application details.', ' Check responsibilities, eligibility and how to apply.', ' See details and apply.'] as $tail) {
            if (mb_strlen($base . $tail . $deadline) <= 160) {
                return $base . $tail . $deadline;
            }
        }
        return self::fit($base . $deadline, 160);
    }

    /** Google asks for the plain role title: no "Urgent", "Hiring", job codes or trailing reference numbers. */
    public static function jobTitleForGoogle(string $t): string
    {
        $orig = trim($t);
        $t = preg_replace('/^\s*(urgent(ly)?\s*(hiring|requirement|opening)?|we\s+are\s+hiring|now\s+hiring|hiring|job\s+opening|vacancy|job\s+posting|opening)\s*[:\-–—|]\s*/iu', '', $orig) ?? $orig;
        $t = preg_replace('/\s*[\(\[]\s*(ref|job\s*(id|code|no\.?)|req)[^)\]]*[\)\]]\s*$/iu', '', $t) ?? $t;
        $t = preg_replace('/\s*[-–—|]\s*(urgent|apply now|immediate joining)\s*$/iu', '', $t) ?? $t;
        $t = trim($t, " \t-–—|:");
        return mb_strlen($t) >= 3 ? $t : $orig;
    }

    /** Google's credentialCategory values, mapped from common Indian degree names. */
    private static function credential(string $edu): ?string
    {
        $e = mb_strtolower(trim($edu));
        if ($e === '') {
            return null;
        }
        return match (true) {
            (bool) preg_match('/ph\.?d|doctor|post.?grad|master|m\.?a\b|m\.?sc|msw|mba|pgd|m\.?phil|mph|m\.?tech|m\.?com/', $e) => 'postgraduate degree',
            (bool) preg_match('/bachelor|graduat|b\.?a\b|b\.?sc|bsw|b\.?com|b\.?tech|b\.?e\b|bba|llb|degree/', $e) => 'bachelor degree',
            (bool) preg_match('/diploma|certificate|iti/', $e) => 'professional certificate',
            (bool) preg_match('/12th|10th|higher secondary|high school|matric|intermediate|hsc|ssc/', $e) => 'high school',
            (bool) preg_match('/associate/', $e) => 'associate degree',
            default => null,
        };
    }

    /** The organisation behind an opportunity, with its logo and website when known. */
    public static function providerOrg(array $o): array
    {
        $logo = \App\Services\Logos\Logos::forOpportunity($o);
        $site = \App\Services\Logos\Logos::providerWebsite((string) ($o['provider'] ?? ''));
        return array_filter(['@type' => 'Organization', 'name' => (string) $o['provider'], 'logo' => self::absUrl($logo), 'url' => self::absUrl($site)]);
    }

    /**
     * Structured data that fits each kind of opportunity (schema.org):
     *   fellowship  → EducationalOccupationalProgram (programme with provider, deadline, stipend)
     *   scholarship → MonetaryGrant (an award of money for study) + the funder
     *   grant       → MonetaryGrant (funder, amount)
     *   tender      → Demand (an organisation publicly seeking services or goods: an RFP, EOI or invitation for bids)
     *   event       → Event (dates, online/in person, organiser, offers)
     *   scheme      → GovernmentService
     * Internships and consultancies are jobs: their pages carry JobPosting (INTERN / CONTRACTOR).
     */
    public static function opportunityLd(array $o, string $url, bool $open): ?array
    {
        $desc = str_limit($o['overview'] ?: plain_text((string) $o['description']), 300);
        $org = $o['provider'] ? self::providerOrg($o) : null;
        $deadline = $o['deadline'] ? gmdate('Y-m-d', (int) strtotime($o['deadline'] . ' UTC')) : null;
        $amount = $o['funding_amount'] ? ['@type' => 'MonetaryAmount', 'value' => (float) $o['funding_amount'], 'currency' => $o['currency'] ?: 'USD'] : null;
        $place = $o['location'] ? array_filter(['@type' => $o['country_code'] ? 'Country' : 'Place', 'name' => $o['location']]) : null;
        $image = self::absUrl($o['featured_image'] ?: \App\Services\Logos\Logos::forOpportunity($o)) ?: url('assets/img/og-default.png');
        $base = ['@context' => 'https://schema.org', 'name' => $o['title'], 'description' => $desc, 'url' => $url];
        switch ($o['type']) {
            case 'fellowship':
                return array_filter($base + [
                    '@type' => 'EducationalOccupationalProgram',
                    'programType' => 'Fellowship',
                    'provider' => $org,
                    'applicationDeadline' => $deadline,
                    'applicationStartDate' => $o['opening_date'] ? gmdate('Y-m-d', (int) strtotime($o['opening_date'] . ' UTC')) : null,
                    'financialAidEligible' => $amount ? 'Stipend or funding provided' : null,
                    'offers' => $amount ? ['@type' => 'Offer', 'category' => 'Stipend', 'price' => (float) $o['funding_amount'], 'priceCurrency' => $o['currency'] ?: 'USD'] : null,
                    'programPrerequisites' => $o['eligibility'] ? str_limit(plain_text((string) $o['eligibility']), 300) : null,
                    'educationalProgramMode' => $o['location'] && preg_match('/online|remote|virtual/i', (string) $o['location']) ? 'online' : null,
                    'image' => $image,
                ], static fn ($v) => $v !== null && $v !== '');
            case 'scholarship':
            case 'grant':
                return array_filter($base + [
                    '@type' => 'MonetaryGrant',
                    'funder' => $org,
                    'amount' => $amount,
                    'identifier' => $o['reference_no'] ?: null,
                    'image' => $image,
                    'potentialAction' => $open && $o['apply_url'] ? ['@type' => 'ApplyAction', 'target' => $o['apply_url']] : null,
                ], static fn ($v) => $v !== null && $v !== '');
            case 'tender':
                return array_filter($base + [
                    '@type' => 'Demand',
                    'identifier' => $o['reference_no'] ?: null,
                    'category' => $o['notice_type'] ?: 'Request for proposals',
                    'itemOffered' => ['@type' => 'Service', 'name' => $o['title']],
                    'availabilityEnds' => $o['deadline'] ? gmdate('c', (int) strtotime($o['deadline'] . ' UTC')) : null,
                    'availabilityStarts' => gmdate('c', (int) strtotime(($o['opening_date'] ?: $o['created_at']) . ' UTC')),
                    'eligibleRegion' => $place,
                    'seller' => $org, // in schema.org's Demand, the organisation that publishes the demand
                    'businessFunction' => 'http://purl.org/goodrelations/v1#Buy',
                ], static fn ($v) => $v !== null && $v !== '');
            case 'event':
                if (!$o['event_start']) {
                    return null;
                }
                $mode = ['online' => 'OnlineEventAttendanceMode', 'hybrid' => 'MixedEventAttendanceMode', 'in-person' => 'OfflineEventAttendanceMode'][$o['event_mode'] ?? ''] ?? null;
                $online = ['@type' => 'VirtualLocation', 'url' => $o['apply_url'] ?: $url];
                $physical = ['@type' => 'Place', 'name' => $o['location'] ?: 'See event details', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $o['location'] ?: null, 'addressCountry' => $o['country_code'] ?: null])];
                $location = $o['event_mode'] === 'hybrid' && $o['location'] ? [$physical, $online]
                    : ($o['event_mode'] === 'online' || (!$o['location'] && $o['event_mode'] !== 'in-person') ? $online : $physical);
                return array_filter($base + [
                    '@type' => 'Event',
                    'startDate' => gmdate('c', (int) strtotime($o['event_start'] . ' UTC')),
                    'endDate' => gmdate('c', (int) strtotime(($o['event_end'] ?: $o['event_start']) . ' UTC')),
                    'eventStatus' => 'https://schema.org/EventScheduled',
                    'eventAttendanceMode' => $mode ? 'https://schema.org/' . $mode : null,
                    'location' => $location,
                    'organizer' => $org,
                    'image' => [$image],
                    'offers' => array_filter(['@type' => 'Offer', 'url' => $o['apply_url'] ?: $url, 'availability' => 'https://schema.org/' . ($open ? 'InStock' : 'SoldOut'),
                        'validThrough' => $o['deadline'] ? gmdate('c', (int) strtotime($o['deadline'] . ' UTC')) : null,
                        'price' => $o['funding_amount'] ? null : 0, 'priceCurrency' => $o['funding_amount'] ? null : 'USD']),
                ], static fn ($v) => $v !== null && $v !== '');
            case 'scheme':
                return array_filter($base + [
                    '@type' => 'GovernmentService',
                    'provider' => $org ? ['@type' => 'GovernmentOrganization'] + $org : null,
                    'areaServed' => $place,
                    'serviceType' => 'Government scheme',
                ], static fn ($v) => $v !== null && $v !== '');
        }
        return null;
    }

    private static function absUrl(?string $u): ?string
    {
        $u = trim((string) $u);
        if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return rtrim(base_url(), '/') . $u; // a file on this site (stored logos)
        }
        return $u !== '' && preg_match('#^https?://[^\s/]+\.[^\s]+#i', $u) ? $u : null;
    }

    public static function monthYear(): string
    {
        return format_date(now_utc(), 'M Y');
    }
}
