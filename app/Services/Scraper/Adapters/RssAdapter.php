<?php
declare(strict_types=1);

namespace App\Services\Scraper\Adapters;

use App\Core\Http;
use App\Services\Scraper\JsonLd;
use App\Services\Scraper\LocationParser;

/**
 * RSS 2.0 / Atom vacancy feeds.
 * config: {
 *   "feed_url": "https://example.org/jobs/feed",
 *   "follow_links": true,           fetch each item link and use its JobPosting JSON-LD (recommended)
 *   "org_name": "Example NGO",      used when the feed itself is the only data
 *   "default_location": "Delhi, India"
 * }
 */
final class RssAdapter implements AdapterInterface
{
    public function hosts(array $source): array
    {
        $h = [];
        foreach ([$source['cfg']['feed_url'] ?? '', $source['base_url'] ?? '', $source['careers_url'] ?? ''] as $u) {
            if ($x = parse_url((string) $u, PHP_URL_HOST)) {
                $h[] = $x;
            }
        }
        return $h;
    }

    public function isCompleteListing(): bool
    {
        return false;
    }

    public function fetch(array $source, Http $http, callable $log, int $limit): \Generator
    {
        $cfg = $source['cfg'];
        $res = $http->get((string) ($cfg['feed_url'] ?? ''), ['Accept: application/rss+xml, application/atom+xml, application/xml']);
        if ($res['status'] !== 200) {
            throw new \RuntimeException('Feed returned HTTP ' . $res['status']);
        }
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($res['body'], 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (!$xml) {
            throw new \RuntimeException('Feed is not valid XML');
        }
        $items = [];
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $it) {
                $items[] = [
                    'title' => (string) $it->title, 'link' => (string) $it->link, 'guid' => (string) $it->guid,
                    'description' => (string) ($it->children('content', true)->encoded ?? '') ?: (string) $it->description,
                    'date' => (string) $it->pubDate,
                ];
            }
        } else {
            $xml->registerXPathNamespace('a', 'http://www.w3.org/2005/Atom');
            foreach ($xml->xpath('//a:entry') ?: [] as $en) {
                $link = '';
                foreach ($en->link as $l) {
                    if ((string) $l['rel'] === '' || (string) $l['rel'] === 'alternate') {
                        $link = (string) $l['href'];
                    }
                }
                $items[] = ['title' => (string) $en->title, 'link' => $link, 'guid' => (string) $en->id,
                    'description' => (string) ($en->content ?: $en->summary), 'date' => (string) ($en->published ?: $en->updated)];
            }
        }
        $log('info', 'Feed returned ' . count($items) . ' items');
        $n = 0;
        foreach ($items as $it) {
            if ($n >= $limit || $it['link'] === '') {
                continue;
            }
            $posting = null;
            if (!empty($cfg['follow_links'])) {
                try {
                    $page = $http->get($it['link'], ['Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5']);
                    if ($page['status'] === 200) {
                        $posting = JsonLd::jobPostings($page['body'])[0] ?? null;
                    }
                } catch (\Throwable $e) {
                    $log('warning', 'Item fetch failed: ' . $e->getMessage(), ['url' => $it['link']]);
                }
            }
            if ($posting === null) {
                $posting = [
                    '@type' => 'JobPosting',
                    'title' => trim($it['title']),
                    'description' => $it['description'],
                    'datePosted' => $it['date'] !== '' ? $it['date'] : null,
                    'hiringOrganization' => ['@type' => 'Organization', 'name' => $cfg['org_name'] ?? ($source['organisation'] ?? null)],
                ] + LocationParser::parse((string) ($cfg['default_location'] ?? ''), null);
            }
            $posting['url'] = $posting['url'] ?? $it['link'];
            $n++;
            yield ['url' => $it['link'], 'external_id' => $it['guid'] !== '' ? mb_substr($it['guid'], 0, 190) : null, 'posting' => $posting];
        }
    }
}
