<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Job-seeker accounts. Separate from admin auth (different session keys);
 * a signed "remember me" cookie keeps people signed in for 30 days.
 * Bumping candidates.session_version signs a person out everywhere.
 */
final class CandidateAuth
{
    private const COOKIE = 'ngoh_rm';
    private const REMEMBER_DAYS = 30;
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;
        $hasSession = isset($_COOKIE['ngoh_sess']) || isset($_COOKIE['__Host-ngoh']);
        if ($hasSession) {
            Session::start();
        }
        $id = (int) ($_SESSION['cand_id'] ?? 0);
        if ($id > 0) {
            if (($_SESSION['cand_ua'] ?? '') !== self::uaHash()) {
                return null;
            }
            $u = DB::one('SELECT * FROM candidates WHERE id = ? AND is_active = 1', [$id]);
            if ($u && (int) $u['session_version'] === (int) ($_SESSION['cand_sv'] ?? -1)) {
                return self::$user = $u;
            }
            unset($_SESSION['cand_id'], $_SESSION['cand_sv']);
            return null;
        }
        // Remember-me cookie: id.sv.expiry.hmac
        $c = (string) ($_COOKIE[self::COOKIE] ?? '');
        if ($c !== '' && preg_match('/^(\d+)\.(\d+)\.(\d+)\.([a-f0-9]{64})$/', $c, $m)) {
            [$all, $cid, $sv, $exp, $sig] = $m;
            if ((int) $exp > time() && hash_equals(self::sign("{$cid}.{$sv}.{$exp}"), $sig)) {
                $u = DB::one('SELECT * FROM candidates WHERE id = ? AND is_active = 1', [(int) $cid]);
                if ($u && (int) $u['session_version'] === (int) $sv) {
                    self::startSession($u);
                    return self::$user = $u;
                }
            }
            self::clearCookie();
        }
        return null;
    }

    public static function id(): ?int
    {
        return isset(self::user()['id']) ? (int) self::user()['id'] : null;
    }

    public static function login(array $u, bool $remember = true): void
    {
        Session::start();
        Session::regenerate();
        self::startSession($u);
        DB::update('candidates', ['last_login_at' => now_utc(), 'failed_attempts' => 0, 'locked_until' => null], 'id = :id', ['id' => $u['id']]);
        if ($remember) {
            $exp = time() + self::REMEMBER_DAYS * 86400;
            $val = $u['id'] . '.' . $u['session_version'] . '.' . $exp;
            setcookie(self::COOKIE, $val . '.' . self::sign($val), [
                'expires' => $exp, 'path' => '/', 'secure' => Request::isHttps(), 'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        self::$user = $u;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        Session::start();
        unset($_SESSION['cand_id'], $_SESSION['cand_sv'], $_SESSION['cand_ua']);
        Session::regenerate();
        self::clearCookie();
        self::$user = null;
    }

    /** Sign the person out of every device (password change, account issues). */
    public static function bumpSessions(int $id): void
    {
        DB::run('UPDATE candidates SET session_version = session_version + 1 WHERE id = ?', [$id]);
    }

    /** Require a signed-in candidate; otherwise send them to sign in and come back. */
    public static function require(): array
    {
        $u = self::user();
        if (!$u) {
            $next = Request::path() . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
            redirect(url('login', ['next' => $next]));
        }
        return $u;
    }

    /** Only allow local, relative return paths (prevents open redirects). */
    public static function safeNext(?string $next, string $fallback = '/account'): string
    {
        $next = (string) $next;
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\') || preg_match('/[\r\n]/', $next)) {
            $next = $fallback;
        }
        if (str_starts_with($next, '/adminhiring') || str_starts_with($next, '/login') || str_starts_with($next, '/logout')) {
            $next = $fallback;
        }
        return rtrim(url(''), '/') . $next;
    }

    private static function startSession(array $u): void
    {
        Session::start();
        $_SESSION['cand_id'] = (int) $u['id'];
        $_SESSION['cand_sv'] = (int) $u['session_version'];
        $_SESSION['cand_ua'] = self::uaHash();
    }

    private static function uaHash(): string
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    private static function sign(string $v): string
    {
        return hash_hmac('sha256', 'cand-remember|' . $v, (string) env('APP_KEY', ''));
    }

    private static function clearCookie(): void
    {
        if (!headers_sent()) {
            setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => Request::isHttps(), 'httponly' => true, 'samesite' => 'Lax']);
        }
    }
}
