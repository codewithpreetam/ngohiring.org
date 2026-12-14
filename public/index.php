<?php
/**
 * Front controller. Only this folder (public/) should be web-accessible.
 * If your host forces public_html as the document root, copy the CONTENTS of public/ into public_html
 * and put the rest of the project one level up (e.g. /home/USER/ngohiring). See docs/DEPLOYMENT.md.
 */
declare(strict_types=1);

$candidates = [
    dirname(__DIR__),                 // standard layout: project/public
    dirname(__DIR__) . '/ngohiring',  // Hostinger: /home/USER/public_html + /home/USER/ngohiring
];
foreach ($candidates as $base) {
    if (is_file($base . '/app/bootstrap.php')) {
        define('BASE_PATH', $base);
        break;
    }
}
if (!defined('BASE_PATH')) {
    http_response_code(500);
    exit('Application files not found. See docs/DEPLOYMENT.md.');
}

require BASE_PATH . '/app/bootstrap.php';

// Built-in PHP server (local dev): serve static files directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

// Old WordPress addresses → their new pages (one 301, before the trailing-slash fix below).
$legacy = App\Services\LegacyRedirects::target((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
if ($legacy !== null) {
    header('Location: ' . base_url() . $legacy, true, 301);
    exit;
}

// One address per page: on the live site, www./alias hosts go to APP_URL's host, and /path/ to /path.
if (PHP_SAPI !== 'cli-server' && env('APP_ENV', 'production') === 'production') {
    $want = (string) parse_url(base_url(), PHP_URL_HOST);
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = (string) parse_url($uri, PHP_URL_PATH);
    $fixPath = strlen($path) > 1 && str_ends_with($path, '/') ? rtrim($path, '/') . substr($uri, strlen($path)) : null;
    if (($want !== '' && $host !== '' && $host !== $want && $host === 'www.' . $want) || $fixPath !== null) {
        header('Location: ' . base_url() . ($fixPath ?? $uri), true, 301);
        exit;
    }
}

App\Services\Scraper\AutoRun::register(); // backup for a missed twice-daily cron run
App\Core\PageCache::serve();

$router = new App\Core\Router();
require BASE_PATH . '/routes/web.php';
$router->dispatch(App\Core\Request::method(), App\Core\Request::path());
