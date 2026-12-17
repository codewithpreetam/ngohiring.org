<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Security;
use App\Core\View;
use App\Services\Ads;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $pageType = 'page', int $cacheSeconds = 0): void
    {
        // Only resume an existing session (e.g. to show a flash message); never create one for plain page views.
        if (isset($_COOKIE['ngoh_sess']) || isset($_COOKIE['__Host-ngoh'])) {
            \App\Core\Session::start();
        }
        Security::sendHeaders();
        Ads::$pageType = $pageType;
        header('Vary: Cookie, CF-IPCountry');
        if ($cacheSeconds > 0 && session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE['ngoh_rm']) && env('APP_ENV') === 'production') {
            // Not 'public': Hostinger's CDN ignores Vary: Cookie and would serve the India (₹) page to visitors who chose another
            // country, and keep old pages after a deployment. The server's own page cache (App\Core\PageCache) keeps pages fast.
            header('Cache-Control: private, no-cache');
        } else {
            header('Cache-Control: no-cache, private');
        }
        if (setting('maintenance_mode', '0') === '1' && !str_starts_with(\App\Core\Request::path(), '/adminhiring')) {
            http_response_code(503);
            header('Retry-After: 3600');
            View::render('errors/maintenance', ['seo' => ['title' => 'Back soon', 'robots' => 'noindex']]);
            return;
        }
        $cache = \App\Core\PageCache::begin($cacheSeconds);
        View::render($view, $data);
        if ($cache) {
            \App\Core\PageCache::end($cacheSeconds);
        }
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    /** Uniform response for public form submissions (fetch → JSON, normal post → flash + redirect). */
    protected function formResult(bool $ok, string $message, string $redirectTo): void
    {
        if (\App\Core\Request::wantsJson()) {
            $this->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
            return;
        }
        flash($ok ? 'success' : 'error', $message);
        redirect($redirectTo);
    }
}
