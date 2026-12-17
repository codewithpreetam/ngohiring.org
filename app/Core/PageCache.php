<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Full-page cache for anonymous visitors (no session, not signed in). Pages are served straight
 * from disk before routing and database work, which makes shared hosting much faster.
 * The CSP nonce is swapped for a placeholder on save and a fresh one is injected on every hit.
 * Any admin save clears the cache (see Admin\Base::done and Cache::flush).
 */
final class PageCache
{
    private const PLACEHOLDER = '__NGOH_NONCE__';
    private const SKIP = ['/adminhiring', '/account', '/api', '/go/', '/login', '/register', '/logout', '/auth', '/promo', '/cron', '/webhooks',
        '/forgot-password', '/reset-password', '/verify-email', '/job-alerts/', '/newsletter/', '/saved-jobs', '/report', '/contact', '/region'];

    private static bool $storeThis = false;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/cache/pages';
    }

    public static function enabled(): bool
    {
        return (env('APP_ENV') === 'production' || env('PAGE_CACHE') === '1') && env('PAGE_CACHE') !== '0';
    }

    private static function eligible(): bool
    {
        if (!self::enabled() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            return false;
        }
        if (isset($_COOKIE['ngoh_sess']) || isset($_COOKIE['__Host-ngoh']) || isset($_COOKIE['ngoh_rm'])) {
            return false;
        }
        $path = Request::path();
        foreach (self::SKIP as $p) {
            if (str_starts_with($path, $p)) {
                return false;
            }
        }
        return strlen((string) ($_SERVER['QUERY_STRING'] ?? '')) <= 300;
    }

    /** Changes on every Git deployment (Hostinger updates .git/FETCH_HEAD), so visitors never get pages cached before an update. */
    private static function deployVersion(): string
    {
        static $v = null;
        if ($v === null) {
            $t = 0;
            foreach (['FETCH_HEAD', 'ORIG_HEAD', 'index'] as $f) {
                $t = max($t, (int) @filemtime(BASE_PATH . '/.git/' . $f));
            }
            $v = (string) $t;
        }
        return $v;
    }

    private static function file(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        // One copy per visitor country: prices, salary filter and the flag menu differ (see App\Services\Region).
        return self::dir() . '/' . sha1($host . '|' . self::deployVersion() . '|' . \App\Services\Region::cacheKey() . '|' . ($_SERVER['REQUEST_URI'] ?? '/')) . '.html';
    }

    /** Serve a cached copy if one is fresh. Called from public/index.php before routing. */
    public static function serve(): void
    {
        if (!self::eligible()) {
            return;
        }
        $f = self::file();
        $fp = @fopen($f, 'rb');
        if (!$fp) {
            return;
        }
        $meta = json_decode((string) fgets($fp), true);
        if (!is_array($meta) || ($meta['exp'] ?? 0) < time() || setting('maintenance_mode', '0') === '1') {
            fclose($fp);
            return;
        }
        $html = (string) stream_get_contents($fp);
        fclose($fp);
        Security::sendHeaders();
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: private, no-cache'); // see Controller::render(): the CDN must not store country-specific pages
        header('Vary: Cookie, CF-IPCountry');
        header('X-Page-Cache: HIT');
        if (!empty($meta['robots'])) {
            header('X-Robots-Tag: ' . $meta['robots']);
        }
        echo str_replace(self::PLACEHOLDER, Security::nonce(), $html);
        exit;
    }

    /** Begin capturing the page that is about to be rendered (if it may be cached). */
    public static function begin(int $ttl): bool
    {
        self::$storeThis = $ttl > 0 && self::eligible() && session_status() !== PHP_SESSION_ACTIVE && http_response_code() === 200;
        if (self::$storeThis) {
            ob_start();
        }
        return self::$storeThis;
    }

    public static function end(int $ttl): void
    {
        if (!self::$storeThis) {
            return;
        }
        self::$storeThis = false;
        $html = (string) ob_get_clean();
        echo $html;
        if (http_response_code() !== 200 || session_status() === PHP_SESSION_ACTIVE || $html === '') {
            return;
        }
        $dir = self::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $nonce = Security::nonce();
        $robots = '';
        foreach (headers_list() as $h) {
            if (stripos($h, 'X-Robots-Tag:') === 0) {
                $robots = trim(substr($h, 13));
            }
        }
        $tmp = self::file() . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, json_encode(['exp' => time() + $ttl, 'robots' => $robots]) . "\n" . str_replace($nonce, self::PLACEHOLDER, $html)) !== false) {
            @rename($tmp, self::file());
        }
    }

    public static function flush(): int
    {
        $n = 0;
        foreach (glob(self::dir() . '/*.html') ?: [] as $f) {
            $n += @unlink($f) ? 1 : 0;
        }
        return $n;
    }
}
