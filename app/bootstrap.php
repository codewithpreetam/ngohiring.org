<?php
/**
 * NGOHiring bootstrap: autoloader, environment, error handling.
 * Shared-hosting friendly: no Composer required.
 */
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
error_reporting(E_ALL);

foreach (['storage/logs', 'storage/cache', 'storage/raw', 'storage/locks'] as $dir) {
    if (!is_dir(BASE_PATH . '/' . $dir)) {
        @mkdir(BASE_PATH . '/' . $dir, 0750, true);
    }
}

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log('[' . gmdate('c') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n" . ($debug ? $e->getTraceAsString() : '') . "\n");
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES) . '</pre>';
        return;
    }
    $view = BASE_PATH . '/resources/views/errors/500.php';
    if (is_file($view)) {
        include $view;
    } else {
        echo 'Something went wrong. Please try again later.';
    }
});
