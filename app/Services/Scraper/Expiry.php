<?php
declare(strict_types=1);

namespace App\Services\Scraper;

use App\Core\DB;
use App\Core\Http;

/**
 * Lifecycle maintenance. Conservative: a single timeout never closes a job.
 *  - deadline passed            -> expired
 *  - source page 404/410 x3     -> closed (only for page-based sources, checked weekly)
 *  - no deadline, very old      -> expired (manual jobs by age; automated only if unseen at source for 14 days)
 *  - opportunities past deadline -> expired
 *  - housekeeping of logs and raw payloads
 */
final class Expiry
{
    public static function run(int $budgetSeconds = 60, ?callable $log = null): int
    {
        $log ??= static fn () => null;
        $start = microtime(true);
        $n = 0;
        $n += DB::run("UPDATE jobs SET status = 'expired', closed_reason = 'Deadline passed', updated_at = UTC_TIMESTAMP()
                       WHERE status IN ('published','scheduled','review') AND valid_through IS NOT NULL AND valid_through < UTC_TIMESTAMP()")->rowCount();
        $days = max(14, (int) setting('expiry_no_deadline_days', 60));
        $n += DB::run("UPDATE jobs SET status = 'expired', closed_reason = 'Older than {$days} days without a deadline', updated_at = UTC_TIMESTAMP()
                       WHERE status = 'published' AND valid_through IS NULL AND posting_type = 'manual' AND COALESCE(date_posted, created_at) < UTC_TIMESTAMP() - INTERVAL {$days} DAY")->rowCount();
        $n += DB::run("UPDATE jobs j SET j.status = 'expired', j.closed_reason = 'Not seen at source for 14 days', j.updated_at = UTC_TIMESTAMP()
                       WHERE j.status = 'published' AND j.valid_through IS NULL AND j.posting_type = 'automated'
                       AND COALESCE(j.date_posted, j.created_at) < UTC_TIMESTAMP() - INTERVAL {$days} DAY
                       AND NOT EXISTS (SELECT 1 FROM job_sources js WHERE js.job_id = j.id AND js.last_seen_at > UTC_TIMESTAMP() - INTERVAL 14 DAY)")->rowCount();
        DB::run("UPDATE opportunities SET status = 'expired', updated_at = UTC_TIMESTAMP() WHERE status IN ('published','scheduled') AND deadline IS NOT NULL AND deadline < UTC_TIMESTAMP()");
        if ($n) {
            $log('info', "Expired {$n} jobs by deadline/age rules");
        }

        // Weekly link checks for page-based sources (APIs are covered by complete-listing closure).
        $http = new Http();
        $http->respectRobots = true;
        $http->timeout = 12;
        $rows = DB::all("SELECT j.id, j.source_url, j.check_failures FROM jobs j
                         JOIN job_sources js ON js.job_id = j.id JOIN sources s ON s.id = js.source_id
                         WHERE j.status = 'published' AND j.posting_type = 'automated' AND s.method IN ('jsonld','sitemap','rss')
                         AND (j.last_checked_at IS NULL OR j.last_checked_at < UTC_TIMESTAMP() - INTERVAL 7 DAY)
                         GROUP BY j.id ORDER BY j.last_checked_at ASC LIMIT 25");
        foreach ($rows as $r) {
            if (microtime(true) - $start > $budgetSeconds) {
                break;
            }
            try {
                $res = $http->get((string) $r['source_url']);
                if (in_array($res['status'], [404, 410], true)) {
                    $fails = (int) $r['check_failures'] + 1;
                    if ($fails >= 3) {
                        DB::run("UPDATE jobs SET status = 'closed', closed_reason = 'Source page removed (HTTP {$res['status']})', last_checked_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?", [$r['id']]);
                        $n++;
                    } else {
                        DB::run('UPDATE jobs SET check_failures = ?, last_checked_at = UTC_TIMESTAMP() WHERE id = ?', [$fails, $r['id']]);
                    }
                } elseif ($res['status'] === 200) {
                    DB::run('UPDATE jobs SET check_failures = 0, last_checked_at = UTC_TIMESTAMP() WHERE id = ?', [$r['id']]);
                }
                // Other statuses (5xx, 403, 429) are treated as temporary: no change.
            } catch (\Throwable) {
                // Network failure: never close on a single failure.
            }
        }

        // Housekeeping (bounded retention).
        DB::run('DELETE FROM scraper_logs WHERE created_at < UTC_TIMESTAMP() - INTERVAL 90 DAY');
        DB::run("DELETE FROM raw_jobs WHERE validation_status <> 'valid' AND job_id IS NULL AND updated_at < UTC_TIMESTAMP() - INTERVAL 30 DAY");
        DB::run('DELETE FROM rate_limits WHERE reset_at < UTC_TIMESTAMP()');
        DB::run('DELETE FROM admin_activity_logs WHERE created_at < UTC_TIMESTAMP() - INTERVAL 365 DAY');
        return $n;
    }
}
