<?php
declare(strict_types=1);

namespace App\Services\Opportunities;

use App\Core\DB;
use App\Core\Http;

/**
 * Development Wala (our partner platform): fellowships, grants, RFPs, scholarships and events,
 * found through its sitemap and read from each page's schema.org data and main text.
 * New pages are read first; a few known ones are re-read each run to pick up changes.
 */
final class DevelopmentWalaAdapter implements AdapterInterface
{
    public const SECTIONS = ['fellowships' => 'fellowship', 'grants' => 'grant', 'rfps' => 'tender', 'scholarships' => 'scholarship', 'events' => 'event'];

    public function hosts(array $cfg): array
    {
        return ['developmentwala.org', 'www.developmentwala.org'];
    }

    public static function externalId(string $url): string
    {
        return 'dw-' . substr(sha1((string) parse_url($url, PHP_URL_PATH)), 0, 20);
    }

    public function fetch(array $cfg, Http $http, callable $log, int $max): iterable
    {
        $base = rtrim((string) ($cfg['base_url'] ?? 'https://developmentwala.org'), '/');
        $sections = array_intersect_key(self::SECTIONS, array_flip((array) ($cfg['sections'] ?? array_keys(self::SECTIONS))));
        $urls = [];
        foreach ((array) ($cfg['sitemaps'] ?? [$base . '/sitemap.xml']) as $sm) {
            $res = $http->get((string) $sm, ['Accept: application/xml,text/xml']);
            if ($res['status'] !== 200) {
                $log('warning', 'sitemap HTTP ' . $res['status']);
                continue;
            }
            preg_match_all('#<loc>\s*([^<\s]+)\s*</loc>#i', (string) $res['body'], $m);
            foreach ($m[1] as $u) {
                $u = html_entity_decode($u);
                if (preg_match('#^https?://(?:www\.)?developmentwala\.org/(' . implode('|', array_keys($sections)) . ')/([^/?\#]+)/?$#i', $u, $mm)) {
                    $urls[$u] = $sections[strtolower($mm[1])];
                }
            }
        }
        if (!$urls) {
            $log('warning', 'no opportunity pages in the sitemap');
            return;
        }
        $ids = array_map([self::class, 'externalId'], array_keys($urls));
        $seen = [];
        foreach (array_chunk($ids, 400) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach (DB::all("SELECT external_id, last_seen_at FROM opportunities WHERE external_id IN ({$in})", $chunk) as $r) {
                $seen[$r['external_id']] = (string) $r['last_seen_at'];
            }
        }
        // New pages first, then the known ones read longest ago.
        $queue = array_keys($urls);
        usort($queue, static function ($a, $b) use ($seen) {
            return [$seen[self::externalId($a)] ?? '', $a] <=> [$seen[self::externalId($b)] ?? '', $b];
        });
        $refresh = (int) ($cfg['refresh_per_run'] ?? 15);
        $done = 0;
        foreach ($queue as $u) {
            $known = isset($seen[self::externalId($u)]);
            if ($done >= $max || ($known && $refresh-- <= 0)) {
                break;
            }
            $res = $http->get($u);
            $done++;
            if ($res['status'] !== 200) {
                $log('warning', 'HTTP ' . $res['status'] . ' for ' . $u);
                continue;
            }
            $row = self::parse((string) $res['body'], $u, $urls[$u], $cfg);
            if ($row) {
                yield $row;
            }
        }
        $log('info', sprintf('%d pages in the sitemap, %d read this run', count($urls), $done));
    }

    /** One page → a row, or null. Public for tests. */
    public static function parse(string $html, string $url, string $type, array $cfg = []): ?array
    {
        $ld = self::ldObjects($html);
        $main = null;
        foreach ($ld as $o) {
            $t = (array) ($o['@type'] ?? []);
            if (array_intersect($t, ['JobPosting', 'Event', 'EducationEvent', 'SocialEvent', 'BusinessEvent'])) {
                $main = $o;
                break;
            }
            if (in_array('WebPage', $t, true) && !empty($o['name'])) {
                $main ??= $o;
            }
        }
        $title = trim((string) ($main['title'] ?? $main['name'] ?? ''));
        if ($title === '' && preg_match('#<h1[^>]*>(.*?)</h1>#is', $html, $h)) {
            $title = trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES | ENT_HTML5));
        }
        if ($title === '') {
            return null;
        }
        $body = self::proseContent($html);
        $ldDesc = (string) ($main['description'] ?? '');
        $desc = mb_strlen(strip_tags($body)) > mb_strlen(strip_tags($ldDesc)) ? $body : $ldDesc;
        $provider = $main['hiringOrganization']['name'] ?? $main['about']['name'] ?? $main['organizer']['name'] ?? null;
        $text = html_entity_decode(strip_tags(preg_replace('#<script.*?</script>#is', ' ', $html) ?? ''), ENT_QUOTES | ENT_HTML5);
        $deadline = null;
        if (!empty($main['validThrough'])) {
            $deadline = Importer::dateFrom((string) $main['validThrough']);
        } elseif (preg_match('#Apply by\s+(\d{1,2}\s+[A-Za-z]{3,9}\s+\d{4})#', $text, $dm)) {
            $deadline = Importer::dateFrom($dm[1]);
        } elseif (preg_match('#Deadline:\s*(\d{1,2})/(\d{1,2})/(\d{4})#', $text, $dm)) {
            $deadline = sprintf('%04d-%02d-%02d 23:59:00', $dm[3], $dm[2], $dm[1]);
        }
        $loc = $main['jobLocation'] ?? $main['location'] ?? null;
        $loc = is_array($loc) && array_is_list($loc) ? ($loc[0] ?? null) : $loc;
        $location = null;
        if (is_array($loc)) {
            $a = $loc['address'] ?? [];
            $location = is_array($a) ? implode(', ', array_filter([$a['addressLocality'] ?? null, $a['addressRegion'] ?? null, $a['addressCountry']['name'] ?? (is_string($a['addressCountry'] ?? null) && strlen($a['addressCountry']) > 2 ? $a['addressCountry'] : null)])) : (string) $a;
            $location = $location ?: (string) ($loc['name'] ?? '');
        } elseif (is_string($loc)) {
            $location = $loc;
        }
        $row = [
            'type' => $type === 'grant' || $type === 'fellowship' ? Text::fundingType($title, $type) : $type,
            'external_id' => self::externalId($url),
            'title' => $title,
            'provider' => $provider ? html_entity_decode((string) $provider, ENT_QUOTES | ENT_HTML5) : null,
            'overview' => Text::summary($ldDesc !== '' ? $ldDesc : $desc, 300),
            'description' => Text::html($desc),
            'location' => $location ?: ($cfg['default_location'] ?? 'India'),
            'country_code' => $cfg['default_country'] ?? 'IN',
            'deadline' => $deadline,
            'apply_url' => $url,
            'source_url' => $url,
        ];
        if ($type === 'event') {
            $row['event_start'] = Importer::dateFrom((string) ($main['startDate'] ?? ''), '00:00:00');
            $row['event_end'] = Importer::dateFrom((string) ($main['endDate'] ?? ''), '23:59:00') ?? $row['event_start'];
            $mode = (string) ($main['eventAttendanceMode'] ?? '');
            $row['event_mode'] = str_contains($mode, 'Mixed') ? 'hybrid' : (str_contains($mode, 'Online') ? 'online' : (str_contains($mode, 'Offline') ? 'in-person' : null));
            $row['deadline'] ??= $row['event_end'];
        }
        return $row;
    }

    /** All schema.org objects on a page, flattened. */
    public static function ldObjects(string $html): array
    {
        $out = [];
        preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $m);
        foreach ($m[1] as $json) {
            $d = json_decode(html_entity_decode(trim($json), ENT_NOQUOTES), true);
            if (!is_array($d)) {
                continue;
            }
            $stack = array_is_list($d) ? $d : [$d];
            while ($stack) {
                $o = array_shift($stack);
                if (!is_array($o)) {
                    continue;
                }
                if (isset($o['@graph'])) {
                    array_push($stack, ...(array) $o['@graph']);
                    continue;
                }
                if (array_is_list($o)) {
                    array_push($stack, ...$o);
                    continue;
                }
                $out[] = $o;
            }
        }
        return $out;
    }

    /** The inner HTML of the page's main text block (class "prose-content"). */
    public static function proseContent(string $html): string
    {
        if (!preg_match('#<div[^>]*class="[^"]*\bprose-content\b[^"]*"[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $start = $m[0][1] + strlen($m[0][0]);
        $depth = 1;
        $pos = $start;
        while ($depth > 0 && preg_match('#<(/?)div\b[^>]*>#i', $html, $t, PREG_OFFSET_CAPTURE, $pos)) {
            $depth += $t[1][0] === '/' ? -1 : 1;
            $pos = $t[0][1] + strlen($t[0][0]);
            if ($depth === 0) {
                return substr($html, $start, $t[0][1] - $start);
            }
        }
        return '';
    }
}
