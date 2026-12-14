<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;

/**
 * Google Indexing API for job pages (the API Google provides for pages with JobPosting markup).
 *
 * sync() compares the live jobs with what Google was last told (table google_indexing):
 *  - URL_UPDATED for jobs that carry JobPosting markup and are new or changed since the last notice;
 *  - URL_DELETED for jobs Google was told about that are now expired, closed, unpublished or deleted
 *    (those pages are noindex or 404 and carry no markup).
 * Removals go first. A rolling 24-hour cap keeps within Google's default quota of 200 a day.
 */
final class GoogleIndexing
{
    private const SCOPE = 'https://www.googleapis.com/auth/indexing';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const PUBLISH_URL = 'https://indexing.googleapis.com/v3/urlNotifications:publish';
    private const MAX_ATTEMPTS = 5;

    private static ?string $token = null;
    private static int $tokenExp = 0;

    /** The saved service-account key, or null when missing or unusable. */
    public static function key(): ?array
    {
        $raw = trim((string) setting('google_indexing_key', ''));
        if ($raw === '') {
            return null;
        }
        $k = json_decode($raw, true);
        return is_array($k) && !empty($k['client_email']) && !empty($k['private_key']) ? $k : null;
    }

    /** Validates a pasted key; returns an error message or null. */
    public static function checkKey(string $raw): ?string
    {
        $k = json_decode($raw, true);
        if (!is_array($k)) {
            return 'The key is not valid JSON. Paste the whole .json file you downloaded from Google Cloud.';
        }
        if (($k['type'] ?? '') !== 'service_account' || empty($k['client_email']) || empty($k['private_key'])) {
            return 'This is not a service-account key (it needs "type": "service_account", "client_email" and "private_key").';
        }
        if (!openssl_pkey_get_private((string) $k['private_key'])) {
            return 'The private key inside the file could not be read.';
        }
        return null;
    }

    public static function enabled(): bool
    {
        return (string) setting('google_indexing_enabled', '0') === '1' && self::key() !== null;
    }

    public static function live(): bool
    {
        return env('APP_ENV', 'production') === 'production';
    }

    public static function dailyQuota(): int
    {
        $q = (int) setting('google_indexing_daily_quota', 190);
        return $q > 0 ? min(5000, $q) : 190;
    }

    public static function sentLast24h(): int
    {
        return (int) DB::val('SELECT COUNT(*) FROM google_indexing_log WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 1 DAY');
    }

    /** Fingerprint of what Google sees on the page; a change means "tell Google again". */
    private static function hash(array $j): string
    {
        return md5(implode('|', [$j['title'], md5((string) $j['description']), $j['valid_through'], $j['employment_type'], $j['city'], $j['state'], $j['country_code'], $j['work_mode'], $j['salary_min'], $j['salary_max'], $j['org_name'], $j['slug']]));
    }

    /** @return array{update: array<int,array>, delete: array<int,array>} */
    public static function plan(): array
    {
        $done = [];
        foreach (DB::all('SELECT * FROM google_indexing') as $r) {
            $done[(int) $r['job_id']] = $r;
        }
        $update = [];
        $live = [];
        $jobs = DB::all("SELECT j.*, COALESCE(NULLIF(j.org_name, ''), o.name) org_name FROM jobs j LEFT JOIN organisations o ON o.id = j.organisation_id
                         WHERE j.status IN ('published','scheduled') AND (j.publish_at IS NULL OR j.publish_at <= UTC_TIMESTAMP()) ORDER BY j.date_posted DESC, j.id DESC");
        foreach ($jobs as $j) {
            $j['status'] = 'published';
            if (!Seo::jobEligible($j)) {
                continue;
            }
            $id = (int) $j['id'];
            $live[$id] = true;
            $h = self::hash($j);
            $prev = $done[$id] ?? null;
            if ($prev && $prev['notified_type'] === 'URL_UPDATED' && $prev['hash'] === $h
                && ((int) $prev['ok'] === 1 || (int) $prev['attempts'] >= self::MAX_ATTEMPTS)) {
                continue; // Google already has this version (or it keeps failing).
            }
            $update[$id] = ['job_id' => $id, 'url' => job_url($j), 'hash' => $h];
        }
        $delete = [];
        foreach ($done as $id => $r) {
            if (isset($live[$id])) {
                continue;
            }
            $toldUpdated = $r['notified_type'] === 'URL_UPDATED' && (int) $r['ok'] === 1;
            $retryDelete = $r['notified_type'] === 'URL_DELETED' && (int) $r['ok'] === 0 && (int) $r['attempts'] < self::MAX_ATTEMPTS;
            if ($toldUpdated || $retryDelete) {
                $delete[$id] = ['job_id' => $id, 'url' => $r['url'], 'hash' => ''];
            }
        }
        return ['update' => $update, 'delete' => $delete];
    }

    /**
     * Sends due notifications. Returns counts; does nothing unless enabled and on the production site.
     * @return array{updated:int, deleted:int, failed:int, waiting:int, skipped:?string}
     */
    public static function sync(?int $limit = null): array
    {
        $out = ['updated' => 0, 'deleted' => 0, 'failed' => 0, 'waiting' => 0, 'skipped' => null];
        if (!self::enabled()) {
            $out['skipped'] = 'Google Indexing API is not set up';
            return $out;
        }
        if (!self::live()) {
            $out['skipped'] = 'Not the production site (APP_ENV is not "production")';
            return $out;
        }
        $plan = self::plan();
        $room = max(0, self::dailyQuota() - self::sentLast24h());
        if ($limit !== null) {
            $room = min($room, $limit);
        }
        $queue = array_merge(array_map(static fn ($r) => $r + ['type' => 'URL_DELETED'], array_values($plan['delete'])), array_map(static fn ($r) => $r + ['type' => 'URL_UPDATED'], array_values($plan['update'])));
        $out['waiting'] = max(0, count($queue) - $room);
        $fails = 0;
        foreach (array_slice($queue, 0, $room) as $q) {
            [$ok, $code, $err] = self::publish($q['url'], $q['type']);
            DB::run('INSERT INTO google_indexing_log (url, type, status_code, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())', [mb_substr($q['url'], 0, 500), $q['type'], $code]);
            DB::run('INSERT INTO google_indexing (job_id, url, notified_type, hash, ok, attempts, status_code, error, notified_at)
                     VALUES (:id, :url, :type, :hash, :ok, :att, :code, :err, UTC_TIMESTAMP())
                     ON DUPLICATE KEY UPDATE url = VALUES(url), notified_type = VALUES(notified_type), hash = VALUES(hash), ok = VALUES(ok),
                       attempts = IF(VALUES(ok) = 1, 0, attempts + 1), status_code = VALUES(status_code), error = VALUES(error), notified_at = VALUES(notified_at)', [
                'id' => $q['job_id'], 'url' => mb_substr($q['url'], 0, 500), 'type' => $q['type'], 'hash' => $q['hash'], 'ok' => $ok ? 1 : 0,
                'att' => $ok ? 0 : 1, 'code' => $code, 'err' => $err !== null ? mb_substr($err, 0, 250) : null,
            ]);
            if ($ok) {
                $out[$q['type'] === 'URL_DELETED' ? 'deleted' : 'updated']++;
                $fails = 0;
            } else {
                $out['failed']++;
                \App\Core\Settings::set('google_indexing_last_error', gmdate('Y-m-d H:i') . ' UTC — ' . mb_substr((string) $err, 0, 300));
                // Stop early on auth/quota problems instead of burning through the list.
                if (in_array($code, [0, 401, 403, 429], true) || ++$fails >= 5) {
                    break;
                }
            }
        }
        if ($out['updated'] || $out['deleted']) {
            \App\Core\Settings::set('google_indexing_last_ok', gmdate('Y-m-d H:i') . ' UTC');
        }
        DB::run('DELETE FROM google_indexing_log WHERE created_at < UTC_TIMESTAMP() - INTERVAL 30 DAY');
        return $out;
    }

    /** Fetches an access token; returns null on success or an error message. */
    public static function test(): ?string
    {
        $k = self::key();
        if (!$k) {
            return 'No service-account key saved.';
        }
        try {
            self::token($k);
            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    /** @return array{0:bool,1:int,2:?string} */
    private static function publish(string $url, string $type): array
    {
        try {
            $token = self::token((array) self::key());
            $res = self::http()->request('POST', self::PUBLISH_URL, (string) json_encode(['url' => $url, 'type' => $type], JSON_UNESCAPED_SLASHES), [
                'Content-Type: application/json', 'Authorization: Bearer ' . $token,
            ]);
            if ($res['status'] >= 200 && $res['status'] < 300) {
                return [true, $res['status'], null];
            }
            $msg = json_decode($res['body'], true)['error']['message'] ?? ('HTTP ' . $res['status']);
            if ($res['status'] === 403) {
                $msg .= ' — add the service account as an Owner of the property in Search Console, and enable the Indexing API in Google Cloud.';
            }
            return [false, $res['status'], $msg];
        } catch (\Throwable $e) {
            return [false, 0, $e->getMessage()];
        }
    }

    private static function token(array $k): string
    {
        if (self::$token !== null && time() < self::$tokenExp - 60) {
            return self::$token;
        }
        $now = time();
        $b64 = static fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $unsigned = $b64((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64((string) json_encode([
            'iss' => $k['client_email'], 'scope' => self::SCOPE, 'aud' => self::TOKEN_URL, 'iat' => $now, 'exp' => $now + 3600,
        ]));
        $pk = openssl_pkey_get_private((string) $k['private_key']);
        if (!$pk || !openssl_sign($unsigned, $sig, $pk, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Could not sign with the service-account private key.');
        }
        $res = self::http()->request('POST', self::TOKEN_URL, http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $unsigned . '.' . $b64($sig),
        ]), ['Content-Type: application/x-www-form-urlencoded']);
        $data = json_decode($res['body'], true);
        if ($res['status'] !== 200 || empty($data['access_token'])) {
            throw new \RuntimeException('Google sign-in failed: ' . ($data['error_description'] ?? $data['error'] ?? ('HTTP ' . $res['status'])));
        }
        self::$token = (string) $data['access_token'];
        self::$tokenExp = $now + (int) ($data['expires_in'] ?? 3600);
        return self::$token;
    }

    private static function http(): Http
    {
        $h = new Http();
        $h->respectRobots = false;
        $h->minIntervalMs = 50;
        $h->timeout = 20;
        $h->allowedHosts = ['oauth2.googleapis.com', 'indexing.googleapis.com'];
        return $h;
    }
}
