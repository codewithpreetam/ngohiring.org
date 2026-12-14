<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Session-based CSRF check for admin and session forms. */
    public static function verify(): void
    {
        Session::start();
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            http_response_code(419);
            exit('Your session expired or the request was invalid. Please go back, refresh the page and try again.');
        }
        // Same-origin check as defence in depth.
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && $origin !== 'null' && parse_url($origin, PHP_URL_HOST) !== parse_url(base_url(), PHP_URL_HOST)
            && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
            http_response_code(403);
            exit('Cross-origin request blocked.');
        }
    }

    /**
     * Stateless guard for public forms: signed timestamp + honeypot + minimum fill time.
     * Returns null on success or an error message.
     */
    public static function verifyPublic(string $form, int $minSeconds = 3, int $maxAge = 7200): ?string
    {
        if (!empty($_POST['website_url'])) {
            return 'spam';
        }
        $ft = (string) ($_POST['_ft'] ?? '');
        if (!str_contains($ft, '.')) {
            return 'Please refresh the page and try again.';
        }
        [$ts, $sig] = explode('.', $ft, 2);
        $calc = hash_hmac('sha256', $form . '|' . $ts, (string) env('APP_KEY', ''));
        if (!ctype_digit($ts) || !hash_equals($calc, $sig)) {
            return 'Please refresh the page and try again.';
        }
        $age = time() - (int) $ts;
        if ($age < $minSeconds) {
            return 'spam';
        }
        if ($age > $maxAge) {
            return 'This form expired. Please refresh the page and try again.';
        }
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origin !== '' && $origin !== 'null' && parse_url($origin, PHP_URL_HOST) !== parse_url(base_url(), PHP_URL_HOST)
            && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
            return 'Cross-origin request blocked.';
        }
        return null;
    }
}
