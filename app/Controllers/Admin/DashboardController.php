<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Services\JobQuery;

final class DashboardController extends Base
{
    public function index(): void
    {
        $this->auth();
        $v = JobQuery::VISIBLE;
        $stats = [
            'live' => (int) DB::val("SELECT COUNT(*) FROM jobs j WHERE {$v}"),
            'today' => (int) DB::val('SELECT COUNT(*) FROM jobs WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 1 DAY'),
            'review' => (int) DB::val("SELECT COUNT(*) FROM jobs WHERE status IN ('review','draft')"),
            'expiring' => (int) DB::val("SELECT COUNT(*) FROM jobs j WHERE {$v} AND valid_through BETWEEN UTC_TIMESTAMP() AND UTC_TIMESTAMP() + INTERVAL 7 DAY"),
            'messages' => (int) DB::val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"),
            'reports' => (int) DB::val("SELECT COUNT(*) FROM job_reports WHERE status = 'new'"),
            'duplicates' => (int) DB::val("SELECT COUNT(*) FROM duplicate_candidates WHERE status = 'pending'"),
            'subscribers' => (int) DB::val("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'subscribed'"),
            'alerts_active' => (int) DB::val("SELECT COUNT(*) FROM job_alerts WHERE status = 'active'"),
            'alerts_pending' => (int) DB::val("SELECT COUNT(*) FROM job_alerts WHERE status = 'pending_payment'"),
            'revenue_month' => money_totals(DB::all("SELECT currency, SUM(amount) total FROM payments WHERE status IN ('paid','manual') AND created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01') GROUP BY currency")),
            'clicks_week' => (int) DB::val('SELECT COALESCE(SUM(apply_clicks),0) FROM jobs WHERE updated_at >= UTC_TIMESTAMP() - INTERVAL 7 DAY'),
            'opps' => (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE status = 'published'"),
            'posts' => (int) DB::val("SELECT COUNT(*) FROM posts WHERE status = 'published'"),
        ];
        $daily = [];
        foreach (DB::all("SELECT DATE(created_at) d, COUNT(*) n FROM jobs WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 14 DAY GROUP BY DATE(created_at)") as $r) {
            $daily[$r['d']] = (int) $r['n'];
        }
        $chart = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', time() - $i * 86400);
            $chart[] = ['d' => $d, 'n' => $daily[$d] ?? 0];
        }
        $cron = is_file(BASE_PATH . '/storage/cache/last-cron-run') ? (string) file_get_contents(BASE_PATH . '/storage/cache/last-cron-run') : null;
        $mail = is_file(BASE_PATH . '/storage/cache/last-mail-run') ? (string) file_get_contents(BASE_PATH . '/storage/cache/last-mail-run') : null;
        $this->view('dashboard', [
            'stats' => $stats, 'chart' => $chart, 'cron' => $cron ? trim($cron) : null, 'mailRun' => $mail ? trim($mail) : null,
            'runs' => DB::all('SELECT r.*, s.name source_name FROM scraper_runs r LEFT JOIN sources s ON s.id = r.source_id ORDER BY r.id DESC LIMIT 6'),
            'failing' => DB::all('SELECT id, name, consecutive_failures, last_error FROM sources WHERE enabled = 1 AND consecutive_failures > 0 ORDER BY consecutive_failures DESC LIMIT 5'),
            'messages' => DB::all('SELECT id, kind, name, subject, service, status, created_at FROM contact_messages ORDER BY id DESC LIMIT 6'),
            'newLive' => DB::all("SELECT j.id, j.slug, j.title, j.org_name, j.posting_type, COALESCE(j.publish_at, j.created_at) live_at FROM jobs j WHERE {$v} ORDER BY live_at DESC, j.id DESC LIMIT 8"),
            'lastLive' => DB::val("SELECT MAX(COALESCE(j.publish_at, j.created_at)) FROM jobs j WHERE {$v}"),
            'topJobs' => DB::all("SELECT id, slug, title, org_name, views, apply_clicks FROM jobs j WHERE {$v} ORDER BY views DESC LIMIT 6"),
            'byCat' => DB::all("SELECT c.name, COUNT(*) n FROM jobs j JOIN job_categories jc ON jc.job_id = j.id JOIN categories c ON c.id = jc.category_id WHERE {$v} GROUP BY c.id ORDER BY n DESC LIMIT 8"),
            'weak' => !empty($_SESSION['weak_password']),
            'no2fa' => empty($this->me['totp_secret']),
        ], 'Dashboard');
    }
}
