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
        $source['cfg'] = ['detail_urls' => array_slice(self::order($urls, (int) ($source['id'] ?? 0)), 0, $limit), 'listing_urls' => []];
        yield from parent::fetch($source, $http, $log, $limit);
    }

    /**
     * New vacancies first (never fetched from this source), newest lastmod first; then the ones checked longest ago.
     * A run that stops at its time limit therefore still adds every new job, and the next run carries on where it stopped
     * instead of re-reading the same pages.
     * @param array<string,int> $urls url => lastmod
     * @return string[]
     */
    public static function order(array $urls, int $sourceId): array
    {
        $checked = [];
        if ($sourceId > 0) {
            try {
                foreach (\App\Core\DB::all('SELECT url_hash, updated_at FROM raw_jobs WHERE source_id = ?', [$sourceId]) as $r) {
                    $checked[$r['url_hash']] = (string) $r['updated_at'];
                }
            } catch (\Throwable) {
            }
        }
        $new = [];
        $known = [];
        foreach ($urls as $u => $lastmod) {
            $h = \App\Services\Scraper\Deduplicator::urlHash((string) $u);
            if (isset($checked[$h])) {
                $known[$u] = $checked[$h];
            } else {
                $new[$u] = $lastmod;
            }
        }
        arsort($new);
        asort($known);
        return array_merge(array_map('strval', array_keys($new)), array_map('strval', array_keys($known)));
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
