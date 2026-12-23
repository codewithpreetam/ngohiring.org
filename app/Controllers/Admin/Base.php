<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Paginator;
use App\Core\Security;
use App\Core\Session;
use App\Core\View;

/** Shared helpers for every admin controller. */
abstract class Base
{
    protected array $me = [];

    /** Require a logged-in admin (and optionally a permission). POST requests are CSRF-checked automatically. */
    protected function auth(?string $perm = null): array
    {
        Session::start();
        Security::sendHeaders(true);
        $this->me = Auth::require($perm);
        \App\Services\Installer::ensureCurrent(); // new tables/columns after a deploy
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
        }
        return $this->me;
    }

    protected function view(string $view, array $data = [], string $title = ''): void
    {
        require_once BASE_PATH . '/app/admin_helpers.php';
        View::render('admin/' . $view, $data + ['title' => $title, 'me' => $this->me], 'layouts/admin');
    }

    protected function done(string $message, string $to, string $type = 'success'): never
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            \App\Core\PageCache::flush(); // any admin change → visitors see it immediately
        }
        flash($type, $message);
        redirect($to);
    }

    protected function paginate(string $countSql, array $params, int $per = 25): Paginator
    {
        return new Paginator((int) DB::val($countSql, $params), $per);
    }

    /** Value of a query-string filter limited to an allow-list. */
    protected function q(string $key, array $allowed = [], int $max = 100): string
    {
        $v = $_GET[$key] ?? '';
        if (!is_string($v)) {
            return '';
        }
        $v = mb_substr(trim($v), 0, $max);
        return $allowed && !in_array($v, $allowed, true) ? '' : $v;
    }

    /** Integer ids from POST ids[] (bulk actions). */
    protected function ids(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), static fn ($i) => $i > 0)));
    }

    protected function csv(string $filename, array $header, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9._-]/i', '', $filename) . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header);
        foreach ($rows as $r) {
            // Neutralise spreadsheet formula injection.
            $r = array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, array_values($r));
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    /** Unique slug for a table. */
    protected function uniqueSlug(string $table, string $base, ?int $exceptId = null, string $extraWhere = '', array $extraParams = []): string
    {
        $base = slugify($base, 150) ?: 'item';
        $slug = $base;
        $i = 2;
        while (true) {
            $params = ['s' => $slug, 'id' => $exceptId ?? 0] + $extraParams;
            $exists = DB::val("SELECT 1 FROM {$table} WHERE slug = :s AND id <> :id {$extraWhere} LIMIT 1", $params);
            if (!$exists) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    /** Parse a datetime-local input (entered in IST) into a UTC DATETIME string. */
    protected function dt(string $key): ?string
    {
        $v = trim((string) ($_POST[$key] ?? ''));
        if ($v === '') {
            return null;
        }
        try {
            $d = new \DateTimeImmutable($v, new \DateTimeZone((string) env('DISPLAY_TZ', 'Asia/Kolkata')));
            return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
