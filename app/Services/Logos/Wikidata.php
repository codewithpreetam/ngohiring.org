<?php
declare(strict_types=1);

namespace App\Services\Logos;

use App\Core\Http;

/**
 * Looks an organisation up on Wikidata (the free, openly licensed knowledge base behind Wikipedia)
 * through its official API, which Wikimedia provides for programs like this one. It gives two things:
 *   - the organisation's official website (property P856), used to find the logo on that site;
 *   - its logo image on Wikimedia Commons (property P154), which is freely licensed or a plain
 *     text logo, loaded from upload.wikimedia.org.
 * A match must be exact (the name, or one of its listed other names) and the entry must describe an
 * organisation, so a film, place or person with the same name is never used.
 */
final class Wikidata
{
    private const API = 'https://www.wikidata.org/w/api.php';

    /** Words that show an entry describes an organisation. */
    private const ORG_RE = '/organi[sz]ation|non-?profit|not-for-profit|ngo\b|charit|foundation|trust|society|institute|agency|ministry|department|government|council|association|bank|fund|programme|program|commission|authority|university|college|company|enterprise|social|union|network|think tank|research|cent(re|er)|initiative|federation|corporation|campaign|movement|alliance|platform|organ of|body|office/i';

    /** Entries that are never the organisation even if the name matches. */
    private const NOT_ORG_RE = '/\b(film|album|song|single|novel|book|episode|television|tv series|village|town|river|mountain|lake|species|genus|family name|given name|surname|human|politician|actor|actress|singer|cricketer|footballer|journal article|scholarly article|painting|ship|asteroid|post office|railway station|wikimedia|disambiguation|temple|hindu deity)\b/i';

    /** API client: Wikimedia asks programs to use this API (not to crawl pages), with a descriptive user agent. */
    public static function http(): Http
    {
        $http = new Http();
        $http->allowedHosts = ['www.wikidata.org', 'upload.wikimedia.org'];
        $http->respectRobots = false; // robots.txt there is for crawlers of /w/ pages; the API is the sanctioned way in
        $http->timeout = 12;
        $http->maxBytes = 2 * 1024 * 1024;
        $http->minIntervalMs = 500;
        return $http;
    }

    /**
     * @return array{qid:string, label:string, website:?string, logo:?string}|null
     */
    public static function find(Http $http, string $name, ?string $country = null): ?array
    {
        $variants = self::variants($name);
        if (!$variants) {
            return null;
        }
        $ids = [];
        foreach (array_slice($variants, 0, 2) as $v) {
            $res = self::api($http, ['action' => 'wbsearchentities', 'search' => $v, 'language' => 'en', 'uselang' => 'en', 'type' => 'item', 'limit' => '5']);
            foreach ((array) ($res['search'] ?? []) as $s) {
                if (is_string($s['id'] ?? null)) {
                    $ids[$s['id']] = true;
                }
            }
            if ($ids) {
                break;
            }
        }
        if (!$ids) {
            return null;
        }
        $res = self::api($http, ['action' => 'wbgetentities', 'ids' => implode('|', array_slice(array_keys($ids), 0, 8)), 'props' => 'labels|aliases|descriptions|claims', 'languages' => 'en']);
        $keys = array_map([self::class, 'key'], $variants);
        foreach (array_slice(array_keys($ids), 0, 8) as $qid) {
            $e = $res['entities'][$qid] ?? null;
            if (!is_array($e)) {
                continue;
            }
            $label = (string) ($e['labels']['en']['value'] ?? '');
            $names = array_merge([$label], array_map(static fn ($a) => (string) ($a['value'] ?? ''), (array) ($e['aliases']['en'] ?? [])));
            if (!array_intersect($keys, array_map([self::class, 'key'], $names))) {
                continue;
            }
            $desc = (string) ($e['descriptions']['en']['value'] ?? '');
            $claims = (array) ($e['claims'] ?? []);
            $website = self::claimString($claims, 'P856');
            $logo = self::claimString($claims, 'P154');
            if (preg_match(self::NOT_ORG_RE, $desc)) {
                continue;
            }
            // Short or one-word names are often shared: insist that the entry clearly is an organisation.
            $short = mb_strlen(self::key($name)) <= 6 || !str_contains(trim($name), ' ');
            if (!preg_match(self::ORG_RE, $desc) && ($short || (!$website && !$logo))) {
                continue;
            }
            // Generic public bodies ("Ministry of Health", "Roads Department") exist in many countries: the country must agree.
            // Short acronyms ("ESCOM") are shared too; for these the country must agree. A name that itself names the entry's country ("Central Bank of Syria") is specific.
            [$iso, $cname] = self::countryOf($http, $claims);
            $agrees = $country && ($iso || $cname) && (strtoupper($country) === $iso || self::key($country) === self::key((string) $cname));
            $named = $cname && str_contains(self::key($name), self::key($cname));
            $risky = (preg_match(self::GENERIC_RE, $name) || mb_strlen(self::key($name)) <= 6) && !$named;
            if ($risky && !$agrees) {
                continue;
            }
            if (!$website && !$logo) {
                return null; // the right entry, but nothing useful in it
            }
            return ['qid' => $qid, 'label' => $label, 'website' => $website ? \App\Core\Sanitizer::url($website) : null, 'logo' => $logo ? self::commonsUrl($logo) : null];
        }
        return null;
    }

    /** Address of a Commons file, as a 250 px PNG/JPEG rendering (SVG logos are rendered to PNG by Wikimedia). */
    public static function commonsUrl(string $file, int $width = 250): string
    {
        $file = str_replace(' ', '_', trim($file));
        $h = md5($file);
        $enc = rawurlencode($file);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $thumb = $width . 'px-' . $enc . (in_array($ext, ['svg', 'tif', 'tiff', 'pdf'], true) ? '.png' : '');
        return 'https://upload.wikimedia.org/wikipedia/commons/thumb/' . $h[0] . '/' . substr($h, 0, 2) . '/' . $enc . '/' . $thumb;
    }

    /** The original file (used when the logo is smaller than the thumbnail asked for). */
    public static function commonsOriginal(string $thumbUrl): ?string
    {
        if (!preg_match('#^(https://upload\.wikimedia\.org/wikipedia/commons/)thumb/(\w/\w\w/[^/]+)/\d+px-#', $thumbUrl, $m)) {
            return null;
        }
        return preg_match('/\.(png|jpe?g|gif|webp)$/i', $m[2]) ? $m[1] . $m[2] : null;
    }

    /** Names to try: as given, without "(ACRONYM)", without "The", without a trailing "India". @return array<int,string> */
    public static function variants(string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $out = [$name];
        $noParen = trim(preg_replace('/\s*\([^)]*\)\s*/', ' ', $name) ?? $name);
        $out[] = $noParen;
        $out[] = preg_replace('/^the\s+/i', '', $noParen) ?? $noParen;
        $out[] = trim(preg_replace('/[\s,–-]+(india)$/i', '', $noParen) ?? $noParen);
        $out[] = trim(preg_replace('/\s*[-–]\s*.*$/u', '', $noParen) ?? $noParen); // "Name - Ministry of Health" → "Name"
        return array_values(array_unique(array_filter($out, static fn ($v) => mb_strlen($v) >= 3)));
    }

    public static function key(string $s): string
    {
        $s = mb_strtolower(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $s = str_replace('&', 'and', $s);
        $s = preg_replace('/^the\s+/', '', $s) ?? $s;
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $s) ?? $s;
    }

    /** Names that many countries' public bodies share. */
    private const GENERIC_RE = '/^(the\s+)?(ministry|department|directorate|office|state|national|central|federal|provincial|regional|municipal|city|county|district|roads|public|government|project|programme|program|implementation|unit|agency|authority|commission|secretariat|bureau|council)\b/i';

    /** ISO code and English name of the entry's country (P17). @return array{0:?string,1:?string} */
    private static function countryOf(Http $http, array $claims): array
    {
        $id = $claims['P17'][0]['mainsnak']['datavalue']['value']['id'] ?? null;
        if (!is_string($id)) {
            return [null, null];
        }
        static $memo = [];
        if (!array_key_exists($id, $memo)) {
            $res = self::api($http, ['action' => 'wbgetentities', 'ids' => $id, 'props' => 'claims|labels', 'languages' => 'en']);
            $code = self::claimString((array) ($res['entities'][$id]['claims'] ?? []), 'P297');
            $memo[$id] = [$code ? strtoupper($code) : null, $res['entities'][$id]['labels']['en']['value'] ?? null];
        }
        return $memo[$id];
    }

    private static function claimString(array $claims, string $p): ?string
    {
        foreach ((array) ($claims[$p] ?? []) as $c) {
            if (($c['rank'] ?? '') === 'deprecated') {
                continue;
            }
            $v = $c['mainsnak']['datavalue']['value'] ?? null;
            if (is_string($v) && $v !== '') {
                return $v;
            }
        }
        return null;
    }

    private static function api(Http $http, array $q): array
    {
        try {
            $res = $http->get(self::API . '?format=json&' . http_build_query($q), ['Accept: application/json']);
        } catch (\Throwable) {
            return [];
        }
        $d = $res['status'] === 200 ? json_decode($res['body'], true) : null;
        return is_array($d) ? $d : [];
    }
}
