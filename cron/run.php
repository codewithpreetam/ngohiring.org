<?php
/**
 * Scheduled job collection. Hostinger hPanel > Advanced > Cron Jobs:
 *   0 2,14 * * *   /usr/bin/php /home/USER/ngohiring/cron/run.php
 * Options: --source=ID (one source)  --verbose
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

@set_time_limit(0);
App\Services\Installer::ensureCurrent(); // apply database upgrades from the latest deploy
$opts = getopt('', ['source:', 'verbose']);
$p = new App\Services\Scraper\Pipeline();
$p->setVerbose(isset($opts['verbose']));
$r = $p->run(isset($opts['source']) ? 'manual' : 'cron', isset($opts['source']) ? (int) $opts['source'] : null);
@file_put_contents(BASE_PATH . '/storage/cache/last-cron-run', gmdate('c'));
exit(($r['status'] ?? '') === 'failed' ? 1 : 0);
