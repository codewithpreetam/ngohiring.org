<?php
declare(strict_types=1);

namespace App\Services\Scraper;

/** Extracts schema.org JobPosting objects from HTML JSON-LD blocks. */
final class JsonLd
{
    /** @return array<int,array> */
    public static function jobPostings(string $html): array
    {
        $out = [];
        if (!preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
            return [];
        }
        foreach ($m[1] as $raw) {
            $raw = trim(html_entity_decode($raw, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') === $raw ? $raw : $raw);
            $raw = preg_replace('/^\s*<!--|-->\s*$/', '', $raw) ?? $raw;
            $raw = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $raw) ?? $raw;
            $data = json_decode($raw, true);
            if (!is_array($data)) {
                // Lenient: remove trailing commas.
                $data = json_decode(preg_replace('/,\s*([}\]])/', '$1', $raw) ?? '', true);
            }
            if (is_array($data)) {
                self::walk($data, $out);
            }
        }
        return $out;
    }

    private static function walk(array $node, array &$out, int $depth = 0): void
    {
        if ($depth > 6) {
            return;
        }
        $type = $node['@type'] ?? null;
        $types = is_array($type) ? $type : [$type];
        foreach ($types as $t) {
            if (is_string($t) && strcasecmp(preg_replace('#^.*/#', '', $t) ?? '', 'JobPosting') === 0) {
                $out[] = $node;
                return;
            }
        }
        foreach ($node as $k => $v) {
            if (is_array($v) && ($k === '@graph' || array_is_list($node) || $k === 'mainEntity' || $k === 'itemListElement' || $k === 'item')) {
                self::walk($v, $out, $depth + 1);
            }
        }
    }

    /** Extract anchor hrefs from HTML. */
    public static function links(string $html, string $baseUrl, callable $resolve): array
    {
        $links = [];
        if (preg_match_all('#<a\s[^>]*href=["\']([^"\'\#]+)["\']#i', $html, $m)) {
            foreach ($m[1] as $href) {
                $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($href === '' || preg_match('#^(mailto|tel|javascript):#i', $href)) {
                    continue;
                }
                $links[] = $resolve($baseUrl, $href);
            }
        }
        return array_values(array_unique($links));
    }
}
