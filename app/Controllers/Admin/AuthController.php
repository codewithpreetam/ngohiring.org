<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\DB;
use App\Core\Request;
use App\Core\Security;
use App\Core\Session;
use App\Core\Totp;
use App\Core\View;

final class AuthController extends Base
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function login(): void
    {
        Session::start();
        Security::sendHeaders(true);
        if (Auth::user()) {
            redirect(admin_url('dashboard'));
        }
        View::render('admin/login', ['title' => 'Sign in', 'step' => empty($_SESSION['pending_2fa']) ? 'password' : '2fa'], null);
    }

    public function doLogin(): void
    {
        Session::start();
        Security::sendHeaders(true);
        Csrf::verify();
        $ipKey = 'login-ip:' . Request::ipHash();
        if (!Security::rateLimit($ipKey, 20, 900)) {
            $this->fail('Too many sign-in attempts from your network. Please wait 15 minutes.');
        }
        $email = strtolower(Request::str('email', 190));
        $password = (string) ($_POST['password'] ?? '');
        $u = $email !== '' ? DB::one('SELECT * FROM admin_users WHERE email = ?', [$email]) : null;
        if ($u && $u['locked_until'] && strtotime($u['locked_until'] . ' UTC') > time()) {
            Audit::log('login.locked', 'admin_user', (int) $u['id'], null, (int) $u['id']);
            $this->fail('This account is temporarily locked after repeated failed attempts. Try again in ' . self::LOCK_MINUTES . ' minutes.');
        }
        // Always run password_verify to keep timing uniform.
        $hash = $u['password_hash'] ?? password_hash(random_bytes(8), PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $u && (int) $u['is_active'] === 1;
        if (!$ok) {
            if ($u) {
                $fails = (int) $u['failed_attempts'] + 1;
                DB::update('admin_users', [
                    'failed_attempts' => $fails >= self::MAX_ATTEMPTS ? 0 : $fails,
                    'locked_until' => $fails >= self::MAX_ATTEMPTS ? gmdate('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60) : null,
                ], 'id = :id', ['id' => $u['id']]);
                Audit::log('login.failed', 'admin_user', (int) $u['id'], null, (int) $u['id']);
            }
            usleep(random_int(200000, 500000));
            $this->fail('Incorrect email or password.');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('admin_users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]);
        }
        DB::update('admin_users', ['failed_attempts' => 0, 'locked_until' => null], 'id = :id', ['id' => $u['id']]);
        if (!empty($u['totp_secret'])) {
            Session::regenerate();
            $_SESSION['pending_2fa'] = ['id' => (int) $u['id'], 'at' => time(), 'tries' => 0];
            redirect(admin_url());
        }
        $this->complete($u, $password);
    }

    public function twoFactor(): void
    {
        Session::start();
        Security::sendHeaders(true);
        Csrf::verify();
        $p = $_SESSION['pending_2fa'] ?? null;
        if (!$p || time() - (int) $p['at'] > 300 || (int) $p['tries'] >= 5) {
            unset($_SESSION['pending_2fa']);
            $this->fail('Your verification step expired. Please sign in again.');
        }
        $u = DB::one('SELECT * FROM admin_users WHERE id = ? AND is_active = 1', [$p['id']]);
        $secret = $u ? \App\Core\Security::decrypt($u['totp_secret']) : '';
        $code = preg_replace('/\D/', '', Request::str('code', 10));
        if (!$u || $secret === '' || !Totp::verify($secret, $code)) {
            $_SESSION['pending_2fa']['tries'] = (int) $p['tries'] + 1;
            Audit::log('login.2fa_failed', 'admin_user', (int) $p['id'], null, (int) $p['id']);
            flash('error', 'That code is not valid. Check your authenticator app and try again.');
            redirect(admin_url());
        }
        unset($_SESSION['pending_2fa']);
        $this->complete($u, null);
    }

    public function cancel2fa(): void
    {
        Session::start();
        Csrf::verify();
        unset($_SESSION['pending_2fa']);
        redirect(admin_url());
    }

    private function complete(array $u, ?string $password): never
    {
        Auth::login($u, true);
        DB::update('admin_users', ['last_login_at' => now_utc(), 'last_login_ip' => Request::ipHash()], 'id = :id', ['id' => $u['id']]);
        Audit::log('login.success', 'admin_user', (int) $u['id'], null, (int) $u['id']);
        if ($password !== null && (strlen($password) < 10 || in_array($password, ['123456', 'password', '12345678', 'admin123'], true))) {
            $_SESSION['weak_password'] = true;
        }
        $to = $_SESSION['after_login'] ?? admin_url('dashboard');
        unset($_SESSION['after_login']);
        redirect(str_starts_with($to, admin_url()) ? $to : admin_url('dashboard'));
    }

    public function logout(): void
    {
        Session::start();
        Csrf::verify();
        Audit::log('logout', 'admin_user', Auth::id());
        Auth::logout();
        Session::start();
        flash('success', 'You have been signed out.');
        redirect(admin_url());
    }

    private function fail(string $msg): never
    {
        flash('error', $msg);
        redirect(admin_url());
    }
}
