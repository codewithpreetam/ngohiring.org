<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\DB;
use App\Core\Http;
use App\Core\HttpException;

/**
 * Finds an organisation's own logo and stores only its URL (the image is never downloaded to
 * this server). Order of preference:
 *   1. the logo inside the job's JobPosting data (hiringOrganization.logo);
 *   2. a logo set in the source settings (org_logo);
 *   3. the organisation's own page / website: schema.org Organization logo, then apple-touch-icon,
 *      then a large site icon, then an <img> marked as the logo.
 * A logo an admin has set is never replaced. Each organisation is looked up at most once a month.
 */
final class LogoFinder
{
    public const RECHECK_DAYS = 30;

    /**
     * Last resort when the organisation's own website gives no usable logo (or blocks automated visits): a link to
     * Google's public site-icon service for that website. This server never fetches it (Google's robots.txt asks robots not
     * to); visitors' browsers load it like any image, and the page drops icons under 48 px so the initials show instead.
     * A fallback is replaced as soon as a real logo is found.
     */
    public const ICON_SERVICE = 'https://www.google.com/s2/favicons?sz=128&domain=';

    public static function isFallback(?string $url): bool
    {
        return is_string($url) && str_starts_with($url, self::ICON_SERVICE);
    }

    public static function iconServiceUrl(?string $website): ?string
    {
        $host = $website ? self::host($website) : '';
        $host = preg_replace('/^www\d?\./', '', $host) ?? '';
        return $host !== '' && str_contains($host, '.') && preg_match('/^[a-z0-9.-]+$/', $host) && !self::isSocial('https://' . $host)
            ? self::ICON_SERVICE . rawurlencode($host) : null;
    }

    /** Logo URL from a schema.org Organization (string, ImageObject or list of either). */
    public static function fromOrganization(mixed $org, string $base = ''): ?string
    {
        if (!is_array($org)) {
            return null;
        }
        return self::imageUrl($org['logo'] ?? null, $base);
    }

    private static function imageUrl(mixed $v, string $base): ?string
    {
        if (is_string($v)) {
            return self::clean($v, $base);
        }
        if (is_array($v)) {
            if (array_is_list($v)) {
                foreach ($v as $item) {
                    if ($u = self::imageUrl($item, $base)) {
                        return $u;
                    }
                }
                return null;
            }
            foreach (['url', 'contentUrl', '@id'] as $k) {
                if (is_string($v[$k] ?? null) && ($u = self::clean($v[$k], $base))) {
                    return $u;
                }
            }
        }
        return null;
    }

    /** Absolute https URL that can be shown in an <img>, or null. */
    public static function clean(?string $url, string $base = ''): ?string
    {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || str_starts_with($url, 'data:') || strlen($url) > 500) {
            return null;
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (!preg_match('#^https?://#i', $url)) {
            if ($base === '' || !preg_match('#^https?://#i', $base)) {
                return null;
            }
            $url = (new Http())->resolveRelative($base, $url);
        }
        $url = preg_replace('#^http://#i', 'https://', $url) ?? $url; // pages are served over https
        $parts = parse_url($url);
        if (empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || preg_match('/[\s"\'<>]/', $url)) {
            return null;
        }
        return \App\Core\Sanitizer::url($url);
    }

    /**
     * Best logo candidates found in a page, best first. $kind says whose page it is:
     *   site    – the organisation's own website: its schema.org logo, app icons, header logo;
     *   board   – the organisation's page on a job-board service (Greenhouse, Lever…): only the
     *             logo image the organisation uploaded, never the service's own icons;
     *   listing – a job or profile page on another site: only the hiring organisation's logo
     *             inside the JobPosting data, never the site's own logo.
     * @return array<int,string>
     */
    public static function fromHtml(string $html, string $pageUrl, string $kind = 'site'): array
    {
        $out = [];
        if ($kind === 'listing') {
            foreach (JsonLd::jobPostings($html) as $p) {
                $out[] = self::fromOrganization($p['hiringOrganization'] ?? null, $pageUrl);
            }
            return array_values(array_unique(array_filter($out)));
        }
        if ($kind === 'board') {
            return array_slice(self::imgLogos($html, $pageUrl, 40), 0, 1);
        }
        // 1. schema.org Organization logo (also inside JobPosting.hiringOrganization)
        if (preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
            foreach ($m[1] as $raw) {
                $data = json_decode(trim($raw), true);
                if (is_array($data)) {
                    self::walkLogos($data, $pageUrl, $out);
                }
            }
        }
        if (preg_match('#<meta[^>]+itemprop=["\']logo["\'][^>]*>#i', $html, $mm) && ($u = self::attr($mm[0], 'content'))) {
            $out[] = self::clean($u, $pageUrl);
        }
        // 2. apple-touch-icon (square, usually 180px) and large site icons
        $icons = [];
        if (preg_match_all('#<link\b[^>]*>#i', $html, $links)) {
            foreach ($links[0] as $tag) {
                $rel = strtolower((string) self::attr($tag, 'rel'));
                $href = self::attr($tag, 'href');
                if (!$href) {
                    continue;
                }
                $size = 0;
                if (preg_match('/(\d+)x\d+/', (string) self::attr($tag, 'sizes'), $s)) {
                    $size = (int) $s[1];
                }
                if (str_contains($rel, 'apple-touch-icon')) {
                    $icons[] = [1000 + ($size ?: 180), $href];
                } elseif (preg_match('/(^|\s)icon(\s|$)/', $rel) && ($size >= 96 || preg_match('/\.svg(\?|$)/i', $href))) {
                    $icons[] = [$size ?: 192, $href];
                }
            }
        }
        usort($icons, static fn ($a, $b) => $b[0] <=> $a[0]);
        foreach ($icons as [, $href]) {
            $out[] = self::clean($href, $pageUrl);
        }
        // 3. an <img> near the top of the page that is clearly the site logo
        foreach (array_slice(self::imgLogos($html, $pageUrl, 25), 0, 1) as $u) {
            $out[] = $u;
        }
        // Skip tiny icons (16–64 px, named so in the file: blurred in the badge) and white or
        // reversed logos (made for dark headers: invisible on the site's white badge).
        $out = array_filter($out, static fn ($u) => $u !== null && !self::unsuitable($u));
        return array_values(array_unique($out));
    }

    private static function unsuitable(string $url): bool
    {
        $path = strtolower(rawurldecode((string) parse_url($url, PHP_URL_PATH)));
        return (bool) (preg_match('/(?<![0-9])(16|24|32|36|48|57|60|64)x\1(?![0-9])/', $path)
            || preg_match('/(^|[^a-z])(white|negative|reverse|reversed|inverse|inverted)([^a-z]|$)/', basename($path)));
    }

    /** <img> tags marked as a logo (class, id, alt or file name), in page order. @return array<int,string> */
    private static function imgLogos(string $html, string $pageUrl, int $scan): array
    {
        $out = [];
        if (preg_match_all('#<img\b[^>]*>#i', $html, $imgs)) {
            foreach (array_slice($imgs[0], 0, $scan) as $tag) {
                $src = self::attr($tag, 'src') ?: self::attr($tag, 'data-src');
                if (!$src || str_starts_with($src, 'data:')) {
                    continue;
                }
                $hint = strtolower(self::attr($tag, 'class') . ' ' . self::attr($tag, 'id') . ' ' . self::attr($tag, 'alt') . ' ' . basename((string) parse_url($src, PHP_URL_PATH)));
                if (str_contains($hint, 'logo') && !preg_match('/partner|sponsor|donor|funder|client|award|powered|greenhouse|lever|ashby|workday/', $hint)) {
                    $out[] = self::clean($src, $pageUrl);
                }
            }
        }
        return array_values(array_filter($out));
    }

    private static function walkLogos(array $node, string $base, array &$out, int $depth = 0): void
    {
        if ($depth > 6) {
            return;
        }
        $types = (array) ($node['@type'] ?? []);
        foreach ($types as $t) {
            if (is_string($t) && preg_match('/Organi[sz]ation|NGO|Corporation|LocalBusiness|Foundation|GovernmentOrganization/i', $t)) {
                if ($u = self::fromOrganization($node, $base)) {
                    $out[] = $u;
                }
                break;
            }
        }
        foreach ($node as $k => $v) {
            if (is_array($v) && $k !== 'logo') {
                self::walkLogos($v, $base, $out, $depth + 1);
            }
        }
    }

    private static function attr(string $tag, string $name): ?string
    {
        if (preg_match('/\s' . preg_quote($name, '/') . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $tag, $m)) {
            return html_entity_decode($m[2] !== '' ? $m[2] : ($m[3] ?? '') . ($m[4] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return null;
    }

    /** Largest logo file accepted: it loads on every job card, so heavy files are skipped. */
    public const MAX_BYTES = 1048576;

    /** True if the URL answers with a real image under 1 MB (the bytes are thrown away, not stored). */
    public static function isImage(Http $http, string $url): bool
    {
        $max = $http->maxBytes;
        $http->maxBytes = self::MAX_BYTES;
        try {
            $res = $http->get($url, ['Accept: image/avif,image/webp,image/png,image/svg+xml,image/*;q=0.8']);
        } catch (HttpException | \Throwable) {
            return false;
        } finally {
            $http->maxBytes = $max;
        }
        return $res['status'] === 200 && strlen($res['body']) >= 100 && self::looksLikeImage($res['body'], $res['content_type']);
    }

    /** Checks the file itself (some storage services label images as application/octet-stream). */
    public static function looksLikeImage(string $bytes, string $type = ''): bool
    {
        $head = substr($bytes, 0, 16);
        if (str_starts_with($head, "\x89PNG") || str_starts_with($head, "\xFF\xD8\xFF") || str_starts_with($head, 'GIF8')
            || (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') || substr($head, 4, 8) === 'ftypavif'
            || str_starts_with($head, "\x00\x00\x01\x00")) {
            return true;
        }
        $text = strtolower(ltrim(substr($bytes, 0, 1024)));
        return (str_starts_with($text, '<svg') || (str_starts_with($text, '<?xml') && str_contains($text, '<svg')))
            && (str_contains(strtolower($type), 'svg') || str_contains(strtolower($type), 'xml') || str_contains(strtolower($type), 'octet'));
    }

    /**
     * Look at the given pages and return the first logo that loads as an image.
     * @param array<int,array{0:string,1:string}> $pages [url, kind] pairs (see fromHtml for kinds)
     */
    public static function discover(Http $http, array $pages): ?string
    {
        $seen = [];
        foreach ($pages as [$page, $kind]) {
            $page = is_string($page) && !self::isSocial($page) ? \App\Core\Sanitizer::url($page) : null;
            if (!$page || isset($seen[$page])) {
                continue;
            }
            $seen[$page] = true;
            try {
                $res = $http->get($page, ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5']);
            } catch (\Throwable) {
                continue;
            }
            if ($res['status'] !== 200 || !str_contains(strtolower($res['content_type']), 'html')) {
                continue;
            }
            foreach (array_slice(self::fromHtml($res['body'], $res['url'], $kind), 0, 3) as $candidate) {
                if (self::isImage($http, $candidate)) {
                    return $candidate;
                }
            }
        }
        return null;
    }

    /**
     * Give the organisation a logo if it has none. $known is a logo already given with the job
     * (trusted as published by the source); $pages are pages to look at otherwise. Returns the
     * logo URL now stored, or null. $budget limits website lookups per run.
     */
    public static function ensure(?int $orgId, ?string $known, array $pages, ?Http $http, int &$budget): ?string
    {
        if (!$orgId) {
            return null;
        }
        $org = DB::one('SELECT logo_url, logo_checked_at FROM organisations WHERE id = ?', [$orgId]);
        if (!$org || (!empty($org['logo_url']) && !self::isFallback($org['logo_url']))) {
            return $org['logo_url'] ?? null;
        }
        $now = now_utc();
        if ($known) {
            DB::run('UPDATE organisations SET logo_url = ?, logo_checked_at = ?, updated_at = ? WHERE id = ? AND (logo_url IS NULL OR logo_url = \'\' OR logo_url LIKE ?)', [$known, $now, $now, $orgId, self::ICON_SERVICE . '%']);
            return $known;
        }
        $recent = $org['logo_checked_at'] && strtotime($org['logo_checked_at'] . ' UTC') > time() - self::RECHECK_DAYS * 86400;
        if ($recent || $budget <= 0 || !$pages || !$http) {
            return null;
        }
        $budget--;
        $found = self::discover($http, $pages);
        DB::run('UPDATE organisations SET logo_url = CASE WHEN ? IS NOT NULL AND (logo_url IS NULL OR logo_url = \'\' OR logo_url LIKE ?) THEN ? ELSE logo_url END, logo_checked_at = ?, updated_at = ? WHERE id = ?',
            [$found, self::ICON_SERVICE . '%', $found, $now, $now, $orgId]);
        return $found;
    }

    /** An Http client for looking at organisation websites (any public host, robots.txt respected). */
    public static function http(): Http
    {
        $http = new Http();
        $http->allowedHosts = null;
        $http->timeout = 12;
        $http->maxBytes = 2 * 1024 * 1024;
        $http->minIntervalMs = 1000;
        return $http;
    }

    /**
     * Find logos for organisations with live jobs that still have none (used after a scraper run
     * and by the admin "Find missing logos" button). @return array{checked:int, found:int}
     */
    public static function backfill(int $limit = 20, ?Http $http = null, bool $force = false, int $seconds = 120): array
    {
        $http ??= self::http();
        $stop = microtime(true) + max(10, $seconds);
        // Forced (admin button): skip only organisations already looked at in the last hour.
        $cut = gmdate('Y-m-d H:i:s', time() - ($force ? 3600 : self::RECHECK_DAYS * 86400));
        $rows = DB::all("SELECT o.id, o.website,
                (SELECT j.source_url FROM jobs j WHERE j.organisation_id = o.id AND j.status = 'published' ORDER BY j.id DESC LIMIT 1) job_url
            FROM organisations o
            WHERE (o.logo_url IS NULL OR o.logo_url = '' OR o.logo_url LIKE ?) AND (o.logo_checked_at IS NULL OR o.logo_checked_at < ?)
              AND EXISTS (SELECT 1 FROM jobs j2 WHERE j2.organisation_id = o.id AND j2.status = 'published')
            ORDER BY o.id LIMIT " . max(1, min(200, $limit)), [self::ICON_SERVICE . '%', $cut]);
        $found = 0;
        $checked = 0;
        foreach ($rows as $r) {
            if (microtime(true) > $stop) {
                break; // the rest are looked up next time
            }
            $checked++;
            $pages = self::pagesFor((int) $r['id'], $r['website'], $r['job_url']);
            $budget = 1;
            if ($force) {
                DB::run('UPDATE organisations SET logo_checked_at = NULL WHERE id = ?', [$r['id']]);
            }
            $logo = self::ensure((int) $r['id'], self::knownFor((int) $r['id']), $pages, $http, $budget);
            if ($logo && !self::isFallback($logo)) {
                $found++;
            } elseif (!$logo && ($icon = self::iconServiceUrl($r['website'] ?: self::trustedSite((int) $r['id'])))) {
                // Only the organisation's known website, never a guessed one, gets the icon-service fallback.
                DB::run('UPDATE organisations SET logo_url = ?, logo_checked_at = ?, updated_at = ? WHERE id = ? AND (logo_url IS NULL OR logo_url = \'\')', [$icon, now_utc(), now_utc(), $r['id']]);
            } elseif (!$pages) {
                DB::run('UPDATE organisations SET logo_checked_at = ? WHERE id = ?', [now_utc(), $r['id']]);
            }
        }
        return ['checked' => $checked, 'found' => $found];
    }

    /** The organisation's own website as an employer source states it (its org_website setting), never a guess. */
    private static function trustedSite(int $orgId): ?string
    {
        $cfg = DB::val("SELECT s.config FROM raw_jobs r JOIN jobs j ON j.id = r.job_id JOIN sources s ON s.id = r.source_id
            WHERE j.organisation_id = ? AND s.source_type = 'employer' ORDER BY r.id DESC LIMIT 1", [$orgId]);
        $site = $cfg ? (json_decode((string) $cfg, true)['org_website'] ?? null) : null;
        return is_string($site) ? \App\Core\Sanitizer::url($site) : null;
    }

    /** A logo already published in a stored JobPosting for this organisation. */
    private static function knownFor(int $orgId): ?string
    {
        $rows = DB::all("SELECT r.payload, r.source_url FROM raw_jobs r JOIN jobs j ON j.id = r.job_id WHERE j.organisation_id = ? AND r.payload LIKE '%\"logo\"%' ORDER BY r.id DESC LIMIT 3", [$orgId]);
        foreach ($rows as $r) {
            $p = json_decode((string) $r['payload'], true);
            if (is_array($p) && ($u = self::fromOrganization($p['hiringOrganization'] ?? null, (string) $r['source_url']))) {
                return $u;
            }
        }
        return null;
    }

    /** Pages worth looking at for an organisation's logo, with their kind. @return array<int,array{0:string,1:string}> */
    private static function pagesFor(int $orgId, ?string $website, ?string $jobUrl): array
    {
        $rows = DB::all("SELECT r.payload, s.source_type, s.method, s.config FROM raw_jobs r JOIN jobs j ON j.id = r.job_id JOIN sources s ON s.id = r.source_id
            WHERE j.organisation_id = ? ORDER BY r.id DESC LIMIT 1", [$orgId]);
        $pages = [];
        foreach ($rows as $r) {
            $p = json_decode((string) $r['payload'], true);
            $source = ['source_type' => $r['source_type'], 'method' => $r['method'], 'cfg' => json_decode((string) $r['config'], true) ?: []];
            $pages = self::pagesForPosting(is_array($p) ? $p : [], $source);
        }
        if (!$website) {
            $name = (string) DB::val('SELECT name FROM organisations WHERE id = ?', [$orgId]);
            $text = implode(' ', DB::col("SELECT description FROM jobs WHERE organisation_id = ? AND status = 'published' AND description IS NOT NULL ORDER BY id DESC LIMIT 3", [$orgId]));
            foreach (self::websiteGuesses($name, $text) as $guess) {
                $pages[] = [$guess, 'site'];
                $pages[] = [str_replace('https://', 'https://www.', $guess), 'site']; // tried only if the bare domain fails
            }
        }
        if ($website) {
            array_unshift($pages, [$website, 'site']);
        }
        if ($jobUrl) {
            $pages[] = [$jobUrl, 'listing']; // the job page itself may carry the employer's logo
        }
        return self::unique($pages);
    }

    /**
     * Pages to look at for the employer of one scraped job, with their kind.
     * @return array<int,array{0:string,1:string}>
     */
    public static function pagesForPosting(array $posting, array $source): array
    {
        $org = is_array($posting['hiringOrganization'] ?? null) ? $posting['hiringOrganization'] : [];
        $cfg = $source['cfg'] ?? [];
        $employer = ($source['source_type'] ?? '') === 'employer';
        $pages = [];
        foreach ((array) ($org['sameAs'] ?? []) as $u) {
            if (is_string($u)) {
                $pages[] = [$u, 'site'];
            }
        }
        if ($employer && !empty($cfg['org_website'])) {
            $pages[] = [(string) $cfg['org_website'], 'site'];
        }
        // hiringOrganization.url is the employer's own site, unless it points at the job site's profile page.
        $sameHost = static fn (string $a, string $b): bool => self::host($a) !== '' && self::host($a) === self::host($b);
        foreach ((array) ($org['url'] ?? []) as $u) {
            if (!is_string($u)) {
                continue;
            }
            $own = $employer || array_filter($pages, static fn ($p) => $sameHost($p[0], $u));
            $pages[] = [$u, $own ? 'site' : 'listing'];
        }
        if (!$employer && is_string($org['name'] ?? null)) {
            foreach (self::websiteGuesses($org['name'], (string) ($posting['description'] ?? '')) as $guess) {
                $pages[] = [$guess, 'site'];
                $pages[] = [str_replace('https://', 'https://www.', $guess), 'site']; // tried only if the bare domain fails
            }
        }
        if ($employer) {
            $board = match ($source['method'] ?? '') {
                'greenhouse' => !empty($cfg['board']) ? 'https://job-boards.greenhouse.io/' . rawurlencode((string) $cfg['board']) : null,
                'lever' => !empty($cfg['site']) ? 'https://jobs.lever.co/' . rawurlencode((string) $cfg['site']) : null,
                default => null,
            };
            if ($board) {
                $pages[] = [$board, 'board'];
            }
        }
        return self::unique($pages);
    }

    /** Words too common in organisation names to identify a website. */
    private const NAME_STOP = ['foundation', 'india', 'indian', 'trust', 'society', 'centre', 'center', 'research', 'development',
        'education', 'educational', 'social', 'international', 'national', 'global', 'initiative', 'project', 'learning', 'community',
        'organisation', 'organization', 'council', 'institute', 'network', 'action', 'rural', 'women', 'children', 'child', 'health',
        'public', 'private', 'limited', 'services', 'sewa', 'sanstha', 'samiti', 'with', 'from', 'every', 'their', 'wing', 'programme',
        'program', 'fellowship', 'association', 'group', 'charitable', 'welfare', 'science', 'policy', 'studies', 'management'];

    /** Shared mail, form and link services: never an organisation's own website. */
    private const SHARED_HOSTS = '/(^|\.)(google|gmail|googlemail|forms\.gle|lnkd\.in|bit\.ly|rb\.gy|tinyurl|cutt\.ly|linkedin|facebook|instagram|twitter|x|youtube|yahoo|outlook|hotmail|live|rediffmail|zoho|zohorecruit|greythr|keka|darwinbox|naukri|indeed|glassdoor|microsoft|office|typeform|jotform|surveymonkey|wa\.me|whatsapp|developmentwala|ngohiring|devnetjobsindia|idealist|reliefweb|myworkdayjobs|greenhouse|lever|ashbyhq|smartrecruiters)\.[a-z.]+$/';

    /**
     * Websites mentioned in a job's text (links and e-mail addresses) whose name clearly matches the
     * organisation, e.g. "Observer Research Foundation (ORF)" → orfonline.org. Shared services
     * (Gmail, Google Forms, LinkedIn…) are ignored. @return array<int,string> home page URLs
     */
    public static function websiteGuesses(string $orgName, string $text): array
    {
        // Links (including href attributes) from the raw HTML; e-mails and bare www. names from the visible text.
        preg_match_all('#https?://([a-z0-9.-]+\.[a-z]{2,})(?=[/:\s"\'<>)\],;?\#]|$)#i', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $u);
        $text = preg_replace('/<[^>]+>/', ' ', $text) ?? $text;
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match_all('/[a-z0-9._%+-]+@([a-z0-9.-]+\.[a-z]{2,})(?=[\s"\'<>)\],;:]|\.(?:\s|$)|$)/i', $text, $e);
        preg_match_all('/\b(?:www\.)([a-z0-9-]+\.[a-z.]{2,})(?=[\s\/"\'<>)\],;:]|\.(?:\s|$)|$)/i', $text, $w);
        $tokens = self::nameTokens($orgName);
        $out = [];
        foreach (array_merge($u[1], $e[1], $w[1]) as $host) {
            $host = rtrim(strtolower($host), '.');
            if (preg_match(self::SHARED_HOSTS, $host)) {
                continue;
            }
            $base = self::registrable($host);
            $label = preg_replace('/\..*$/', '', $base) ?? '';
            $label = str_replace('-', '', $label);
            foreach ($tokens as [$tok, $isAcronym]) {
                if ($isAcronym ? str_starts_with($label, $tok) || $label === $tok : str_contains($label, $tok)) {
                    $out['https://' . $base] = true;
                    break;
                }
            }
        }
        return array_keys($out);
    }

    /** @return array<int,array{0:string,1:bool}> [token, is acronym] */
    private static function nameTokens(string $name): array
    {
        $tokens = [];
        // Acronyms: "(ORF)", "AIF", "SEARCH", "U&I" is too short to be safe.
        if (preg_match_all('/\(([A-Za-z][A-Za-z0-9]{2,9})\)/', $name, $m)) {
            foreach ($m[1] as $a) {
                $tokens[] = [strtolower($a), true];
            }
        }
        if (preg_match_all('/\b([A-Z][A-Z0-9]{2,9})\b/', $name, $m)) {
            foreach ($m[1] as $a) {
                $tokens[] = [strtolower($a), true];
            }
        }
        $plain = strtolower(preg_replace('/\([^)]*\)/', ' ', $name) ?? $name);
        $words = preg_split('/[^a-z0-9]+/', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($words as $w) {
            if (strlen($w) >= 4 && !in_array($w, self::NAME_STOP, true)) {
                $tokens[] = [$w, false];
            }
        }
        $joined = implode('', $words);
        if (strlen($joined) >= 5) {
            $tokens[] = [$joined, false];
        }
        $uniq = [];
        foreach ($tokens as $t) {
            $uniq[$t[0]] = $t;
        }
        return array_values($uniq);
    }

    /** example.org / example.org.in / sub.example.co.in → the registrable domain. */
    private static function registrable(string $host): string
    {
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $parts = explode('.', $host);
        $n = count($parts);
        if ($n <= 2) {
            return $host;
        }
        $two = $parts[$n - 2] . '.' . $parts[$n - 1];
        $keep = preg_match('/^(org|co|ac|gov|net|edu|res|nic|gen|firm|ind|com)\.[a-z]{2}$/', $two) ? 3 : 2;
        return implode('.', array_slice($parts, -$keep));
    }

    private static function host(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';
    }

    /** @param array<int,array{0:string,1:string}> $pages */
    private static function unique(array $pages): array
    {
        $out = [];
        foreach ($pages as [$u, $k]) {
            if (is_string($u) && $u !== '' && !self::isSocial($u) && !isset($out[$u])) {
                $out[$u] = [$u, $k];
            }
        }
        return array_values($out);
    }

    /** Social networks forbid automated access; never fetch them for logos. */
    public static function isSocial(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/(^|\.)(linkedin|facebook|instagram|twitter|x|youtube|glassdoor|indeed|naukri)\.com$/', $host);
    }
}
