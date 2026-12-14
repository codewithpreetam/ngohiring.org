<?php
declare(strict_types=1);

namespace App\Core;

/** Security headers (strict CSP with nonce), rate limiting, crypto helpers. */
final class Security
{
    private static ?string $nonce = null;

    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(18));
    }

    public static function sendHeaders(bool $admin = false): void
    {
        if (headers_sent()) {
            return;
        }
        $n = self::nonce();
        // Nonce + strict-dynamic: only our nonce'd scripts (and what they load, e.g. AdSense/Razorpay) run.
        $csp = [
            "default-src 'self'",
            "script-src 'nonce-{$n}' 'strict-dynamic' https: 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "img-src 'self' data: https:",
            "connect-src 'self' https:",
            "frame-src https:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors " . ($admin ? "'none'" : "'self'"),
        ];
        if (Request::isHttps()) {
            $csp[] = 'upgrade-insecure-requests';
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: ' . ($admin ? 'DENY' : 'SAMEORIGIN'));
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self "https://api.razorpay.com"), usb=(), interest-cohort=()');
        header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
        header('X-Permitted-Cross-Domain-Policies: none');
        header_remove('X-Powered-By');
        if ($admin) {
            header('Cache-Control: no-store, private');
            header('X-Robots-Tag: noindex, nofollow');
        }
    }

    /**
     * Fixed-window rate limiter stored in DB. Returns true if allowed.
     */
    public static function rateLimit(string $key, int $max, int $windowSeconds): bool
    {
        $k = substr(hash('sha256', $key), 0, 64);
        try {
            $row = DB::one('SELECT hits, reset_at FROM rate_limits WHERE k = ?', [$k]);
            $now = time();
            if (!$row || strtotime($row['reset_at'] . ' UTC') <= $now) {
                DB::run('REPLACE INTO rate_limits (k, hits, reset_at) VALUES (?, 1, ?)', [$k, gmdate('Y-m-d H:i:s', $now + $windowSeconds)]);
                if (random_int(1, 200) === 1) {
                    DB::run('DELETE FROM rate_limits WHERE reset_at < UTC_TIMESTAMP()');
                }
                return true;
            }
            if ((int) $row['hits'] >= $max) {
                return false;
            }
            DB::run('UPDATE rate_limits SET hits = hits + 1 WHERE k = ?', [$k]);
            return true;
        } catch (\Throwable $e) {
            error_log('Rate limit error: ' . $e->getMessage());
            return true; // fail open rather than lock out the site
        }
    }

    public static function tooMany(): never
    {
        http_response_code(429);
        header('Retry-After: 600');
        exit('Too many requests. Please wait a few minutes and try again.');
    }

    /** Encrypt secrets stored in DB settings using libsodium + APP_KEY. */
    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $key = sodium_crypto_generichash((string) env('APP_KEY', ''), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'enc:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
    }

    public static function decrypt(?string $cipher): string
    {
        if (!$cipher || !str_starts_with($cipher, 'enc:')) {
            return (string) $cipher;
        }
        $raw = base64_decode(substr($cipher, 4), true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $key = sodium_crypto_generichash((string) env('APP_KEY', ''), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        return $plain === false ? '' : $plain;
    }

    public static function token(int $bytes = 24): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && !preg_match('/[\r\n]/', $email);
    }
}
