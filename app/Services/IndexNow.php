<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;

/**
 * IndexNow: tells Bing, Yandex, Seznam, Naver and Yep the moment a page is added, changed or
 * removed (one request reaches all of them; Bing's index also feeds ChatGPT search and Copilot).
 * Google does not take part in IndexNow: it reads the sitemaps, and jobs also go through GoogleIndexing.
 *
 * Works from the sitemaps, so it covers every indexable page type without hooks in each controller:
 * a URL is sent when it is new, when its lastmod moves on, and once more when it leaves the sitemap.
 */
final class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';
    private const BATCH = 10000; // protocol limit per request

    public static function key(): string
    {
        $k = (string) setting('indexnow_key', '');
        return preg_match('/^[a-zA-Z0-9-]{8,128}$/', $k) ? $k : '';
    }

    /** A fresh random key (stored when the admin switches IndexNow on). */
    public static function newKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function enabled(): bool
    {
        return setting('indexnow_enabled', '0') === '1' && self::key() !== '';
    }

    /** Only the real site may announce URLs (a local or staging copy never does). */
    public static function live(): bool
    {
        return env('APP_ENV', 'production') === 'production' && str_starts_with(base_url(), 'https://');
    }

    /** What would be sent now. @return array{new:array,changed:array,removed:array} each [hash => url] */
    public static function plan(): array
    {
        $now = [];
        foreach (Sitemap::all() as [$url, $mod]) {
            $now[sha1($url)] = [$url, $mod];
        }
        $known = [];
        foreach (DB::all('SELECT url_hash, url, lastmod, in_sitemap FROM indexnow_queue') as $r) {
            $known[$r['url_hash']] = $r;
        }
        $plan = ['new' => [], 'changed' => [], 'removed' => []];
        foreach ($now as $h => [$url, $mod]) {
            if (!isset($known[$h]) || !(int) $known[$h]['in_sitemap']) {
                $plan['new'][$h] = [$url, $mod];
            } elseif ($mod && (!$known[$h]['lastmod'] || $mod > $known[$h]['lastmod'])) {
                $plan['changed'][$h] = [$url, $mod];
            }
        }
        foreach ($known as $h => $r) {
            if ((int) $r['in_sitemap'] && !isset($now[$h])) {
                $plan['removed'][$h] = [$r['url'], $r['lastmod']];
            }
        }
        return $plan;
    }

    /** Send everything that changed. @return array{skipped:?string,sent:int,status:?int} */
    public static function sync(): array
    {
        if (!self::enabled()) {
            return ['skipped' => 'off', 'sent' => 0, 'status' => null];
        }
        if (!self::live()) {
            return ['skipped' => 'not the live site', 'sent' => 0, 'status' => null];
        }
        $plan = self::plan();
        $all = $plan['new'] + $plan['changed'] + $plan['removed'];
        if (!$all) {
            return ['skipped' => null, 'sent' => 0, 'status' => null];
        }
        $sent = 0;
        $status = null;
        foreach (array_chunk($all, self::BATCH, true) as $chunk) {
            $status = self::post(array_values(array_map(static fn ($u) => $u[0], $chunk)));
            if ($status !== 200 && $status !== 202) {
                break; // keep the rest for the next hourly run
            }
            $at = now_utc();
            foreach ($chunk as $h => [$url, $mod]) {
                $in = isset($plan['removed'][$h]) ? 0 : 1;
                DB::run('INSERT INTO indexnow_queue (url_hash, url, lastmod, in_sitemap, queued_at, sent_at, status_code) VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE url = VALUES(url), lastmod = VALUES(lastmod), in_sitemap = VALUES(in_sitemap), sent_at = VALUES(sent_at), status_code = VALUES(status_code)',
                    [$h, mb_substr($url, 0, 1000), $mod, $in, $at, $at, $status]);
                $sent++;
            }
        }
        \App\Core\Settings::set('indexnow_last', (string) json_encode(['at' => now_utc(), 'status' => $status, 'sent' => $sent]));
        \App\Core\Settings::flush();
        return ['skipped' => null, 'sent' => $sent, 'status' => $status];
    }

    /** One IndexNow request. Returns the HTTP status (200/202 = accepted). */
    private static function post(array $urls): int
    {
        $host = (string) parse_url(base_url(), PHP_URL_HOST);
        $http = new Http();
        $http->respectRobots = false;
        $http->timeout = 20;
        $http->allowedHosts = ['api.indexnow.org'];
        try {
            $r = $http->postJson(self::ENDPOINT, ['host' => $host, 'key' => self::key(), 'keyLocation' => url('indexnow-key.txt'), 'urlList' => $urls]);
            return (int) $r['status'];
        } catch (\Throwable $e) {
            error_log('IndexNow: ' . $e->getMessage());
            return 0;
        }
    }

    /** Plain-words meaning of the last reply, for the admin page. */
    public static function statusText(?int $s): string
    {
        return match (true) {
            $s === null => 'Not sent yet',
            $s === 200, $s === 202 => 'Accepted',
            $s === 400 => 'Rejected: badly formed request',
            $s === 403 => 'Rejected: key file not found at ' . url('indexnow-key.txt'),
            $s === 422 => 'Rejected: URLs don\'t belong to this site',
            $s === 429 => 'Too many requests: will retry next hour',
            default => 'No answer (' . $s . '): will retry next hour',
        };
    }
}
