<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\DB;

/**
 * Multi-signal duplicate detection:
 *  1. same source + same canonical URL  -> same record (update)
 *  2. same canonical apply/source URL across sources -> duplicate
 *  3. same fingerprint (org + normalised title + location) -> duplicate
 *  4. same organisation + very similar title, different location -> ambiguous: admin review
 */
final class Deduplicator
{
    private const TRACKING = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'gh_src', 'lever-source', 'ref', 'source', 'trk', 'mc_cid', 'mc_eid'];

    public static function canonicalUrl(string $url): string
    {
        $p = parse_url(trim($url));
        if (!$p || empty($p['host'])) {
            return trim($url);
        }
        $q = [];
        if (!empty($p['query'])) {
            parse_str($p['query'], $q);
            foreach (array_keys($q) as $k) {
                if (in_array(strtolower((string) $k), self::TRACKING, true) || str_starts_with(strtolower((string) $k), 'utm_')) {
                    unset($q[$k]);
                }
            }
            ksort($q);
        }
        $path = rtrim($p['path'] ?? '/', '/') ?: '/';
        return strtolower($p['scheme'] ?? 'https') . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . $p['port'] : '') . $path . ($q ? '?' . http_build_query($q) : '');
    }

    public static function urlHash(string $url): string
    {
        return sha1(self::canonicalUrl($url));
    }

    public static function normTitle(string $t): string
    {
        $t = mb_strtolower($t);
        $t = preg_replace('/\((?:m|f|m\/f|f\/m|all genders)\)|\b(?:req|ref|job)\s*(?:id|no|#)?\s*[:#-]?\s*[\w-]*\d[\w-]*/u', ' ', $t) ?? $t;
        $t = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t) ?? $t;
        $t = preg_replace('/\b(the|a|an|for|of|and|in|at|to|with|position|vacancy|opening|urgent|hiring)\b/u', ' ', $t) ?? $t;
        return trim(preg_replace('/\s+/', ' ', $t) ?? '');
    }

    public static function normOrg(string $o): string
    {
        $o = mb_strtolower($o);
        $o = preg_replace('/\b(foundation|trust|society|ngo|india|pvt|private|ltd|limited|organisation|organization|inc|the)\b/u', ' ', $o) ?? $o;
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', '', $o) ?? '');
    }

    public static function fingerprint(string $org, string $title, ?string $city, ?string $country): string
    {
        return sha1(self::normOrg($org) . '|' . self::normTitle($title) . '|' . mb_strtolower((string) ($city ?: $country)));
    }

    /** Find an existing canonical job for this record. @return array{job_id:?int, reason:?string} */
    public static function findExisting(array $job): array
    {
        foreach (['apply_url', 'source_url'] as $f) {
            if (!empty($job[$f])) {
                $h = self::urlHash($job[$f]);
                $id = DB::val('SELECT job_id FROM job_sources WHERE url_hash = ? LIMIT 1', [$h]);
                if ($id) {
                    return ['job_id' => (int) $id, 'reason' => 'url'];
                }
            }
        }
        if (!empty($job['fingerprint'])) {
            $id = DB::val("SELECT id FROM jobs WHERE fingerprint = ? AND status NOT IN ('archived') ORDER BY id LIMIT 1", [$job['fingerprint']]);
            if ($id) {
                return ['job_id' => (int) $id, 'reason' => 'fingerprint'];
            }
        }
        return ['job_id' => null, 'reason' => null];
    }

    /** Similar-title jobs at the same organisation (ambiguous duplicates). @return array<int,float> */
    public static function similar(int $jobId, ?int $orgId, string $title): array
    {
        if (!$orgId) {
            return [];
        }
        $out = [];
        $norm = self::normTitle($title);
        foreach (DB::all("SELECT id, title FROM jobs WHERE organisation_id = ? AND id <> ? AND status IN ('published','review','scheduled') ORDER BY id DESC LIMIT 200", [$orgId, $jobId]) as $r) {
            similar_text($norm, self::normTitle($r['title']), $pct);
            if ($pct >= 88) {
                $out[(int) $r['id']] = round($pct, 2);
            }
        }
        return $out;
    }
}
