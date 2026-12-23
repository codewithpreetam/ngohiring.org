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
            return self::microdata($html);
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
        return $out ?: self::microdata($html);
    }

    /**
     * JobPosting written as schema.org microdata (itemscope/itemprop) instead of JSON-LD, as SAP SuccessFactors career
     * sites do. Turned into the same array shape as JSON-LD. A location given only as "streetAddress" ("harare, Zimbabwe")
     * is read like any other location text.
     */
    public static function microdata(string $html): array
    {
        if (stripos($html, 'schema.org/JobPosting') === false || !class_exists(\DOMDocument::class)) {
            return [];
        }
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new \DOMXPath($doc);
        $out = [];
        foreach ($xp->query('//*[@itemscope][contains(@itemtype, "schema.org/JobPosting")]') ?: [] as $el) {
            $p = self::item($el, $xp);
            // Some career sites (ITU) leave the title out of the markup: use the job's heading, then the share title.
            if (trim((string) ($p['title'] ?? '')) === '') {
                foreach (['.//h1', '//h1', '//meta[@property="og:title"]/@content'] as $q) {
                    $n = $xp->query($q, $el)?->item(0);
                    $t = $n ? trim(preg_replace('/\s+/u', ' ', $n->textContent) ?? '') : '';
                    if ($t !== '') {
                        $p['title'] = $t;
                        break;
                    }
                }
            }
            foreach (['datePosted', 'validThrough'] as $k) {
                if (is_string($p[$k] ?? null) && ($ts = strtotime($p[$k])) !== false) {
                    $p[$k] = gmdate('c', $ts);
                }
            }
            if (is_string($p['hiringOrganization'] ?? null)) {
                $p['hiringOrganization'] = ['@type' => 'Organization', 'name' => trim($p['hiringOrganization'])];
            }
            $addr = $p['jobLocation']['address'] ?? null;
            if (is_array($addr) && empty($addr['addressCountry']) && trim((string) ($addr['streetAddress'] ?? '')) !== '') {
                $text = trim((string) $addr['streetAddress']);
                unset($p['jobLocation']);
                $p = LocationParser::parse($text, null) + $p + ['_location_text' => $text];
            }
            if (!empty($p['title'])) {
                $out[] = $p;
            }
        }
        return $out;
    }

    private static function item(\DOMElement $scope, \DOMXPath $xp, int $depth = 0): array
    {
        $type = preg_replace('#^.*/#', '', (string) $scope->getAttribute('itemtype')) ?: null;
        $out = $type ? ['@type' => $type] : [];
        if ($depth > 4) {
            return $out;
        }
        foreach ($xp->query('.//*[@itemprop]', $scope) ?: [] as $el) {
            // Only properties of this item: the nearest itemscope above the property must be $scope.
            $owner = $el->parentNode;
            while ($owner instanceof \DOMElement && !$owner->hasAttribute('itemscope')) {
                $owner = $owner->parentNode;
            }
            if ($owner !== $scope) {
                continue;
            }
            foreach (preg_split('/\s+/', trim($el->getAttribute('itemprop'))) ?: [] as $prop) {
                if ($prop === '' || isset($out[$prop])) {
                    continue;
                }
                if ($el->hasAttribute('itemscope')) {
                    $out[$prop] = self::item($el, $xp, $depth + 1);
                } elseif ($el->hasAttribute('content')) {
                    $out[$prop] = trim($el->getAttribute('content'));
                } elseif (in_array(strtolower($el->nodeName), ['a', 'link'], true)) {
                    $out[$prop] = trim($el->getAttribute('href'));
                } elseif (strtolower($el->nodeName) === 'time' && $el->hasAttribute('datetime')) {
                    $out[$prop] = trim($el->getAttribute('datetime'));
                } elseif ($prop === 'description') {
                    $inner = '';
                    foreach ($el->childNodes as $c) {
                        $inner .= $el->ownerDocument->saveHTML($c);
                    }
                    $out[$prop] = trim($inner);
                } else {
                    $out[$prop] = trim(preg_replace('/\s+/u', ' ', $el->textContent) ?? '');
                }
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
