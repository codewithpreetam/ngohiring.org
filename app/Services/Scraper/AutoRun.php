<?php
declare(strict_types=1);

namespace App\Services\Scraper;

/**
 * Safety net for the twice-daily scraper schedule.
 * The real schedule is the hPanel cron (02:00 & 14:00 UTC). If a run is missed (cron not set up, host hiccup),
 * the first public page view after 12.5 hours starts a run in the background — after the visitor's page has been
 * sent, so nobody waits. Only on servers that can finish the response early (PHP-FPM / LiteSpeed). A lock file
 * stops parallel runs. Turn off with the setting scraper_backup_autorun = 0.
 */
final class AutoRun
{
    private const DUE_AFTER = 45000;   // 12.5 hours
    private const LOCK_TTL = 1800;     // one attempt per 30 minutes at most

    public static function register(): void
    {
        if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        if (!function_exists('fastcgi_finish_request') && !function_exists('litespeed_finish_request')) {
            return;
        }
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if (str_starts_with($path, '/adminhiring') || str_starts_with($path, '/assets') || str_starts_with($path, '/cron')) {
            return;
        }
        $dir = BASE_PATH . '/storage/cache';
        $last = max((int) @filemtime($dir . '/last-scrape-finished'), (int) @filemtime($dir . '/last-cron-run'));
        if ($last > time() - self::DUE_AFTER) {
            return;
        }
        $lock = $dir . '/autorun.lock';
        if ((int) @filemtime($lock) > time() - self::LOCK_TTL) {
            return;
        }
        @touch($lock);
        register_shutdown_function(static function (): void {
            try {
                if (setting('scraper_backup_autorun', '1') !== '1') {
                    return;
                }
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                } elseif (function_exists('litespeed_finish_request')) {
                    litespeed_finish_request();
                }
                ignore_user_abort(true);
                @set_time_limit(300);
                (new Pipeline())->run('cron');
                @file_put_contents(BASE_PATH . '/storage/cache/last-cron-run', gmdate('c'));
            } catch (\Throwable $e) {
                error_log('[scraper autorun] ' . $e->getMessage());
            }
        });
    }
}
