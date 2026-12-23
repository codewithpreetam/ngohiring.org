<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Sanitizer;

/**
 * Careers pages that organisations submit on the employer and home pages. An admin approves each one; approval turns it
 * into a scraper source, so the organisation's new jobs appear here automatically from then on.
 */
final class CareersPage
{
    /**
     * The scraper settings for a careers page: a job system's own reader where the address shows one
     * (Greenhouse, Lever, Ashby, Workable, Recruitee, Personio, BambooHR), otherwise the page's JobPosting data.
     *
     * @return array{method:string, config:array, allowed_hosts:string}
     */
    public static function detect(string $careersUrl, string $orgName, ?string $website): array
    {
        $host = strtolower((string) parse_url($careersUrl, PHP_URL_HOST));
        $path = trim((string) parse_url($careersUrl, PHP_URL_PATH), '/');
        $first = preg_replace('/[^a-z0-9_.-]/i', '', explode('/', $path)[0] ?? '') ?? '';
        $sub = explode('.', $host)[0] ?? '';
        $base = ['org_name' => $orgName] + ($website ? ['org_website' => $website] : []);
        $m = null;
        if (preg_match('/(^|\.)greenhouse\.io$/', $host) && $first !== '') {
            $m = ['greenhouse', ['board' => $first]];
        } elseif ($host === 'jobs.lever.co' && $first !== '') {
            $m = ['lever', ['site' => $first]];
        } elseif ($host === 'jobs.ashbyhq.com' && $first !== '') {
            $m = ['ashby', ['board' => $first]];
        } elseif ($host === 'apply.workable.com' && $first !== '') {
            $m = ['workable', ['account' => $first]];
        } elseif (str_ends_with($host, '.recruitee.com') && $sub !== '') {
            $m = ['recruitee', ['company' => $sub]];
        } elseif (preg_match('/^([a-z0-9-]+)\.jobs\.personio\.(de|com)$/', $host, $pm)) {
            $m = ['personio', ['company' => $pm[1]]];
        } elseif (str_ends_with($host, '.bamboohr.com') && $sub !== '') {
            $m = ['bamboohr', ['company' => $sub]];
        }
        if ($m) {
            return ['method' => $m[0], 'config' => $m[1] + $base, 'allowed_hosts' => ''];
        }
        $hosts = array_unique(array_filter([$host, $website ? strtolower((string) parse_url($website, PHP_URL_HOST)) : '']));
        return ['method' => 'jsonld', 'config' => ['listing_urls' => [$careersUrl]] + $base, 'allowed_hosts' => implode(',', $hosts)];
    }

    /** A source that already reads this careers page (same address, or the same job-system board). */
    public static function existingSource(string $careersUrl): ?array
    {
        $norm = rtrim(strtolower(preg_replace('#^https?://(www\.)?#i', '', $careersUrl) ?? ''), '/');
        $d = self::detect($careersUrl, '', null);
        $key = array_intersect_key($d['config'], array_flip(['board', 'site', 'account', 'company']));
        foreach (DB::all('SELECT id, name, careers_url, base_url, method, config FROM sources') as $s) {
            if ($key && $s['method'] === $d['method']) {
                $cfg = json_decode((string) $s['config'], true) ?: [];
                if (strcasecmp((string) ($cfg[key($key)] ?? ''), (string) current($key)) === 0) {
                    return $s;
                }
            }
            foreach ([$s['careers_url'], $s['base_url']] as $u) {
                if ($u && rtrim(strtolower(preg_replace('#^https?://(www\.)?#i', '', (string) $u) ?? ''), '/') === $norm) {
                    return $s;
                }
            }
        }
        return null;
    }

    /** Create the scraper source for an approved request; returns its id. */
    public static function approve(array $req, int $adminId): int
    {
        $d = self::detect((string) $req['careers_url'], (string) $req['organisation'], $req['website'] ?: null);
        $now = now_utc();
        $id = DB::insert('sources', [
            'name' => mb_substr((string) $req['organisation'], 0, 150),
            'organisation' => mb_substr((string) $req['organisation'], 0, 200),
            'base_url' => Sanitizer::url((string) ($req['website'] ?: $req['careers_url'])) ?? (string) $req['careers_url'],
            'careers_url' => $req['careers_url'],
            'source_type' => 'employer',
            'method' => $d['method'],
            'config' => json_encode($d['config'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            'allowed_hosts' => $d['allowed_hosts'] ?: null,
            'terms_notes' => 'Submitted by the organisation (' . $req['name'] . ', ' . $req['email'] . ') through the careers-page form on ' . substr((string) $req['created_at'], 0, 10) . '.',
            'republish_permission' => 'summary_only',
            'rate_limit_ms' => 1500, 'max_items' => 50, 'auto_publish' => 1, 'enabled' => 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::insert('source_permissions', ['source_id' => $id, 'permission' => 'summary_only',
            'evidence' => 'The organisation asked us to list jobs from this careers page (request #' . $req['id'] . ' from ' . $req['email'] . ').',
            'recorded_by' => $adminId, 'recorded_at' => $now]);
        DB::update('source_requests', ['status' => 'approved', 'source_id' => $id, 'decided_by' => $adminId, 'decided_at' => $now, 'updated_at' => $now], 'id = :id', ['id' => $req['id']]);
        return $id;
    }
}
