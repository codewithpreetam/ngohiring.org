<?php
declare(strict_types=1);

namespace App\Core;

/** Admin authentication + role based authorisation. */
final class Auth
{
    public const ROLES = [
        'super_admin' => 'Super Administrator',
        'admin' => 'Administrator',
        'editor' => 'Editor',
        'content_manager' => 'Content Manager',
    ];

    private const PERMS = [
        'content.manage' => ['super_admin', 'admin', 'editor', 'content_manager'],
        'content.publish' => ['super_admin', 'admin', 'editor', 'content_manager'],
        'content.delete' => ['super_admin', 'admin', 'editor'],
        'sources.manage' => ['super_admin', 'admin'],
        'scraper.run' => ['super_admin', 'admin'],
        'messages' => ['super_admin', 'admin', 'editor'],
        'newsletter' => ['super_admin', 'admin', 'editor'],
        'alerts' => ['super_admin', 'admin', 'editor'],
        'candidates' => ['super_admin', 'admin', 'editor'],
        'ads' => ['super_admin', 'admin'],
        'settings' => ['super_admin', 'admin'],
        'logs' => ['super_admin', 'admin'],
        'users' => ['super_admin'],
    ];

    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        Session::start();
        $id = (int) ($_SESSION['admin_id'] ?? 0);
        if ($id <= 0 || empty($_SESSION['admin_2fa_ok'])) {
            return null;
        }
        // Bind session to user agent to reduce hijack value.
        if (($_SESSION['admin_ua'] ?? '') !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
            return null;
        }
        $u = DB::one('SELECT * FROM admin_users WHERE id = ? AND is_active = 1', [$id]);
        if (!$u || (int) $u['session_version'] !== (int) ($_SESSION['admin_sv'] ?? -1)) {
            return null;
        }
        return self::$user = $u;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function can(string $perm): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], self::PERMS[$perm] ?? [], true);
    }

    public static function require(?string $perm = null): array
    {
        $u = self::user();
        if (!$u) {
            redirect(admin_url());
        }
        if ($perm !== null && !self::can($perm)) {
            http_response_code(403);
            View::render('admin/forbidden', ['title' => 'Access denied'], 'layouts/admin');
            exit;
        }
        return $u;
    }

    public static function login(array $user, bool $twoFactorPassed): void
    {
        Session::start();
        Session::regenerate();
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_sv'] = (int) $user['session_version'];
        $_SESSION['admin_ua'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $_SESSION['admin_2fa_ok'] = $twoFactorPassed;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        self::$user = null;
    }

    public static function logout(): void
    {
        Session::start();
        Session::destroy();
        self::$user = null;
    }
}
