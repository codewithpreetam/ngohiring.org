<?php
/**
 * Email queue: job alert digests + newsletter batches. Run hourly:
 *   15 * * * *   /usr/bin/php /home/USER/ngohiring/cron/mail.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';

@set_time_limit(0);
$lock = fopen(BASE_PATH . '/storage/locks/mail.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Mail worker already running\n";
    exit(0);
}
$a = App\Services\AlertService::sendDue(200);
App\Services\CandidateService::expireSpotlights();
$s = App\Services\NewsletterService::runSchedules();
$n = App\Services\NewsletterService::processQueue((int) setting('newsletter_batch_size', 40) * 3);
$g = App\Services\GoogleIndexing::sync();
$x = App\Services\IndexNow::sync();
// Daily SEO check (Admin → SEO shows the results).
$last = json_decode((string) setting('seo_audit_last', ''), true);
if (!is_array($last) || strtotime(($last['at'] ?? '2000-01-01') . ' UTC') < time() - 20 * 3600) {
    $au = App\Services\SeoAudit::run(300);
    echo 'SEO check: ' . ($au['error'] ?? $au['checked'] . ' pages, ' . $au['issues'] . ' with issues') . "\n";
}
echo 'IndexNow (Bing, Yandex and others): ' . ($x['skipped'] ?? $x['sent'] . ' URLs sent, ' . App\Services\IndexNow::statusText($x['status'])) . "\n";
echo "Alerts sent: {$a}, newsletter campaigns started: {$s}, newsletter emails sent: {$n}\n";
echo 'Google Indexing API: ' . ($g['skipped'] ?? "{$g['updated']} updated, {$g['deleted']} removed, {$g['failed']} failed, {$g['waiting']} waiting") . "\n";
@file_put_contents(BASE_PATH . '/storage/cache/last-mail-run', gmdate('c'));
flock($lock, LOCK_UN);
