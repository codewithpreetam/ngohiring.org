<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\JsonLd;

/**
 * Employer career pages that publish schema.org JobPosting JSON-LD.
 * config: {
 *   "listing_urls": ["https://example.org/careers"],   pages that link to individual vacancies
 *   "link_pattern": "/careers/",                      substring or /regex/ a vacancy link must match
 *   "detail_urls": ["https://example.org/jobs/123"],   optional fixed vacancy URLs
 *   "max_listing_pages": 3
 * }
 */
class JsonLdAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        $hosts = [];
        foreach (array_merge([$source['base_url'] ?? '', $source['careers_url'] ?? ''], $source['cfg']['listing_urls'] ?? [], $source['cfg']['detail_urls'] ?? []) as $u) {
            $h = parse_url((string) $u, PHP_URL_HOST);
            if ($h) {
                $hosts[] = $h;
            }
        }
        return $hosts;
    }

    public function isCompleteListing(): bool
    {
        return false;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $cfg = $source['cfg'];
        $seen = [];
        $count = 0;
        $detail = array_values(array_filter((array) ($cfg['detail_urls'] ?? [])));
        $listings = array_values(array_filter((array) ($cfg['listing_urls'] ?? [$source['careers_url'] ?? ''])));
        foreach (array_slice($listings, 0, (int) ($cfg['max_listing_pages'] ?? 3)) as $listUrl) {
            try {
                $res = $http->get($listUrl, ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5']);
            } catch (\Throwable $e) {
                $log('warning', 'Listing fetch failed: ' . $e->getMessage(), ['url' => $listUrl]);
                continue;
            }
            if ($res['status'] !== 200) {
                $log('warning', 'Listing returned HTTP ' . $res['status'], ['url' => $listUrl]);
                continue;
            }
            // Some sites embed JobPosting objects directly on the listing page.
            foreach (JsonLd::jobPostings($res['body']) as $jp) {
                $u = (string) ($jp['url'] ?? '');
                if ($u === '' || isset($seen[$u])) {
                    continue;
                }
                $seen[$u] = true;
                yield ['url' => $u, 'external_id' => self::identifier($jp), 'posting' => $jp];
                if (++$count >= $limit) {
                    return;
                }
            }
            foreach (JsonLd::links($res['body'], $res['url'], [$http, 'resolveRelative']) as $link) {
                if ($this->matches($link, (string) ($cfg['link_pattern'] ?? '')) && $http->hostAllowed((string) parse_url($link, PHP_URL_HOST))) {
                    $detail[] = $link;
                }
            }
        }
        foreach (array_unique($detail) as $url) {
            if ($count >= $limit) {
                return;
            }
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            try {
                $res = $http->get($url, ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5']);
            } catch (\Throwable $e) {
                $log('warning', 'Detail fetch failed: ' . $e->getMessage(), ['url' => $url]);
                continue;
            }
            if (in_array($res['status'], [429, 503], true)) {
                // The site asks us to slow down: stop this source for this run instead of pressing on.
                $log('warning', 'Site is rate-limiting (HTTP ' . $res['status'] . '); stopping this source until the next run', ['url' => $url]);
                return;
            }
            if ($res['status'] !== 200) {
                $log('info', 'Detail returned HTTP ' . $res['status'], ['url' => $url]);
                continue;
            }
            $postings = JsonLd::jobPostings($res['body']);
            if (!$postings) {
                $log('debug', 'No JobPosting JSON-LD found', ['url' => $url]);
                continue;
            }
            $jp = $postings[0];
            $jp['url'] = $jp['url'] ?? $res['url'];
            yield ['url' => $res['url'], 'external_id' => self::identifier($jp), 'posting' => $jp];
            $count++;
        }
    }

    protected function matches(string $url, string $pattern): bool
    {
        if ($pattern === '') {
            return true;
        }
        if ($pattern[0] === '/' && strlen($pattern) > 2 && substr($pattern, -1) === '/') {
            return @preg_match($pattern . 'i', $url) === 1;
        }
        return str_contains($url, $pattern);
    }

    public static function identifier(array $jp): ?string
    {
        $id = $jp['identifier'] ?? null;
        if (is_array($id)) {
            $id = $id['value'] ?? ($id[0]['value'] ?? null);
        }
        return is_scalar($id) && $id !== '' ? mb_substr((string) $id, 0, 190) : null;
    }
}
