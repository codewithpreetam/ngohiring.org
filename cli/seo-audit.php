<?php
/**
 * SEO check from the command line: php cli/seo-audit.php [seconds]
 * Fetches every sitemap URL and records titles, descriptions, canonicals, H1s and issues
 * (results in Admin → SEO). The hourly mail cron also runs it once a day.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
@set_time_limit(0);
$r = App\Services\SeoAudit::run(max(30, (int) ($argv[1] ?? 600)));
echo $r['error'] ?? "Checked {$r['checked']} pages in {$r['seconds']}s; {$r['issues']} with something to look at.\n";
foreach (App\Services\SeoAudit::counts() as $code => $n) {
    if ($n) {
        echo str_pad((string) $n, 5, ' ', STR_PAD_LEFT) . '  ' . App\Services\SeoAudit::ISSUES[$code] . "\n";
    }
}
