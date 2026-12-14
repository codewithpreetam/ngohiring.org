<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\JsonLd;

/**
 * Reads an employer's XML sitemap, picks vacancy URLs (newest first) and extracts JobPosting JSON-LD.
 * config: { "sitemap_url": "https://example.org/sitemap.xml", "url_pattern": "/jobs/" }
 */
final class SitemapAdapter extends JsonLdAdapter
{
    public function hosts(array $source): array
    {
        $h = parent::hosts($source);
        $s = parse_url((string) ($source['cfg']['sitemap_url'] ?? ''), PHP_URL_HOST);
        if ($s) {
            $h[] = $s;
        }
        return $h;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $cfg = $source['cfg'];
        $urls = $this->collect($http, (string) ($cfg['sitemap_url'] ?? ''), (string) ($cfg['url_pattern'] ?? ''), $log, 0);
        arsort($urls);
        $source['cfg'] = ['detail_urls' => array_slice(array_keys($urls), 0, $limit), 'listing_urls' => []];
        yield from parent::fetch($source, $http, $log, $limit);
    }

    /** @return array<string,int> url => lastmod timestamp */
    private function collect(Http $http, string $url, string $pattern, callable $log, int $depth): array
    {
        if ($url === '' || $depth > 1) {
            return [];
        }
        try {
            $res = $http->get($url);
        } catch (\Throwable $e) {
            if ($depth === 0) {
                throw new \RuntimeException('Sitemap fetch failed: ' . $e->getMessage());
            }
            $log('error', 'Sitemap fetch failed: ' . $e->getMessage(), ['url' => $url]);
            return [];
        }
        if ($res['status'] !== 200) {
            if ($depth === 0) {
                throw new \RuntimeException('Sitemap returned HTTP ' . $res['status'] . (in_array($res['status'], [429, 503], true) ? ' (the site is rate-limiting; it will be retried at the next run)' : '') . ': ' . $url);
            }
            $log('error', 'Sitemap HTTP ' . $res['status'], ['url' => $url]);
            return [];
        }
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($res['body'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (!$xml) {
            $log('error', 'Sitemap is not valid XML', ['url' => $url]);
            return [];
        }
        $out = [];
        $name = $xml->getName();
        foreach ($xml->children() as $node) {
            $loc = trim((string) $node->loc);
            if ($loc === '') {
                continue;
            }
            if ($name === 'sitemapindex') {
                $out += $this->collect($http, $loc, $pattern, $log, $depth + 1);
            } elseif ($this->matches($loc, $pattern)) {
                $out[$loc] = (int) (strtotime((string) $node->lastmod) ?: 0);
            }
        }
        return $out;
    }
}
