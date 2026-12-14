<?php
/**
 * Installer / migrator (CLI). Idempotent: safe to run again.
 *
 *   php cli/install.php --admin-email=you@example.org --admin-password='StrongPass' [--admin-name="Name"] [--demo]
 *
 * --demo   inserts clearly labelled sample content (is_demo = 1) that can be removed from Admin > Settings.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

$opts = getopt('', ['admin-email:', 'admin-password:', 'admin-name:', 'demo', 'no-schema']);
$opts['demo'] = isset($opts['demo']);
$opts['no-schema'] = isset($opts['no-schema']);

try {
    App\Services\Installer::run($opts, static function (string $m): void { echo $m . PHP_EOL; });
} catch (Throwable $e) {
    fwrite(STDERR, 'Install failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
