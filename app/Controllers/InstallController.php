<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Security;
use App\Services\Installer;

/**
 * One-time web installer for hosts without SSH: https://ngohiring.org/install/<INSTALL_TOKEN>
 * Works only while INSTALL_TOKEN (24+ characters) is set in .env and storage/installed.lock does not exist.
 * After a successful run it writes the lock file; remove INSTALL_TOKEN from .env afterwards.
 * To upgrade later (new code), delete the lock file, run it again, and remove it again — or use the CLI.
 */
final class InstallController
{
    public function show(array $p): void
    {
        $this->guard($p['token']);
        $this->page($p['token']);
    }

    public function run(array $p): void
    {
        $this->guard($p['token']);
        Csrf::verify();
        if (!Security::rateLimit('install', 5, 600)) {
            Security::tooMany();
        }
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $upgrade = !empty($_POST['upgrade_only']);
        if (!$upgrade && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10)) {
            $this->page($p['token'], 'Enter a valid email and a password of at least 10 characters.');
            return;
        }
        $log = [];
        try {
            Installer::run([
                'admin-email' => $upgrade ? '' : $email,
                'admin-password' => $upgrade ? '' : $pass,
                'admin-name' => $name !== '' ? $name : 'Super Admin',
                'demo' => !empty($_POST['demo']),
                'no-schema' => false,
            ], static function (string $m) use (&$log): void { $log[] = $m; });
        } catch (\Throwable $e) {
            error_log('[install] ' . $e->getMessage());
            if ($e instanceof \PDOException) {
                $log = array_merge($log, self::dbDiagnosis($e));
            }
            $this->page($p['token'], 'Installation stopped: ' . $e->getMessage() . ' — check the database details in .env and try again.', $log);
            return;
        }
        @file_put_contents(Installer::lockFile(), 'installed ' . gmdate('c') . "\n");
        $this->page($p['token'], null, $log, true);
    }

    /**
     * What the installer read from .env, to find a database problem without SSH. Never shows the password itself,
     * only its length and whether it starts or ends with a space or quote. Only reachable with the install token.
     * @return string[]
     */
    private static function dbDiagnosis(\PDOException $e): array
    {
        $file = BASE_PATH . '/.env';
        $raw = is_file($file) ? (string) file_get_contents($file) : '';
        $count = static fn (string $k): int => preg_match_all('/^\s*' . $k . '\s*=/m', $raw);
        $pass = (string) env('DB_PASS', '');
        $out = ['', 'What the installer read from ' . $file . (is_file($file) ? '' : ' (FILE NOT FOUND)') . ':'];
        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER'] as $k) {
            $out[] = '  ' . $k . ' = "' . (string) env($k, '') . '"' . ($count($k) > 1 ? '  (appears ' . $count($k) . ' times; the LAST one is used)' : '');
        }
        $edge = $pass !== '' && (preg_match('/^[\s"\'`]|[\s"\'`]$/', $pass) === 1);
        $out[] = '  DB_PASS = ' . ($pass === '' ? 'EMPTY' : strlen($pass) . ' characters') . ($edge ? '  (WARNING: starts or ends with a space or quote mark)' : '') . ($count('DB_PASS') > 1 ? '  (appears ' . $count('DB_PASS') . ' times; the LAST one is used)' : '');
        // Which host answers with these credentials? (5-second limit each.)
        foreach (array_unique(['localhost', '127.0.0.1', (string) env('DB_HOST', 'localhost')]) as $h) {
            try {
                new \PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $h, env('DB_PORT', '3306'), env('DB_NAME', '')), (string) env('DB_USER', ''), $pass, [\PDO::ATTR_TIMEOUT => 5, \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
                $out[] = '  Test with host "' . $h . '": CONNECTED' . ($h !== env('DB_HOST', 'localhost') ? '  → set DB_HOST=' . $h . ' in .env' : '');
            } catch (\Throwable $t) {
                $out[] = '  Test with host "' . $h . '": ' . preg_replace('/\s+/', ' ', $t->getMessage());
            }
        }
        $code = (int) ($e->errorInfo[1] ?? 0);
        $out[] = '';
        $out[] = match (true) {
            $code === 1045 => 'MySQL rejected this user + password. In hPanel → Databases → MySQL Databases, change the password of ' . env('DB_USER', '') . ' (letters and numbers only), paste it after DB_PASS= and save .env.',
            in_array($code, [1044, 1049], true) => 'The user cannot open this database. Check DB_NAME is the full name (with the u…_ prefix) and that the user is linked to that database in hPanel.',
            $code === 2002 => 'No database server at this host. Use DB_HOST=localhost.',
            default => 'Check the four values above against hPanel → Databases → MySQL Databases.',
        };
        return $out;
    }

    private function guard(string $token): void
    {
        if (!Installer::webAllowed($token)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            header('Cache-Control: no-store');
            $t = (string) env('INSTALL_TOKEN', '');
            // Only someone who already has the correct token learns why it is closed.
            if ($t !== '' && hash_equals($t, $token) && is_file(Installer::lockFile())) {
                exit('The installer is locked. Delete the file storage/installed.lock (in File Manager: public_html/storage/installed.lock), then reload this page.');
            }
            exit('Not found');
        }
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }

    private function page(string $token, ?string $error = null, array $log = [], bool $done = false): void
    {
        Security::sendHeaders(true);
        header('Content-Type: text/html; charset=utf-8');
        $action = e(url('install/' . $token));
        $csrf = csrf_field();
        $nonce = e(Security::nonce());
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Install NGO Hiring</title>';
        echo '<style nonce="' . $nonce . '">body{font:16px/1.6 system-ui,Segoe UI,Arial,sans-serif;background:#faf6f1;color:#2b1d16;margin:0;padding:32px 16px}main{max-width:560px;margin:auto;background:#fff;border:1px solid #eadfd4;border-radius:16px;padding:28px}h1{margin:0 0 6px;color:#6b0f1a}label{display:block;font-weight:600;margin:14px 0 4px}input[type=email],input[type=text],input[type=password]{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #d9cabd;border-radius:10px;font:inherit}button{margin-top:18px;background:#6b0f1a;color:#fff;border:0;border-radius:10px;padding:12px 18px;font:inherit;font-weight:700;cursor:pointer}.err{background:#fdecea;color:#8a1c12;padding:10px 12px;border-radius:10px}.ok{background:#e9f6ee;color:#14532d;padding:10px 12px;border-radius:10px}pre{background:#f6f1eb;padding:12px;border-radius:10px;white-space:pre-wrap;font-size:.85rem}small{color:#6b5a50}.chk{display:flex;gap:8px;align-items:center;font-weight:400}</style></head><body><main>';
        echo '<h1>Install NGO Hiring</h1><p><small>Creates the database tables, default settings and your super-admin account. Safe to run again.</small></p>';
        if ($error) {
            echo '<p class="err">' . e($error) . '</p>';
        }
        if ($log) {
            echo '<pre>' . e(implode("\n", $log)) . '</pre>';
        }
        if ($done) {
            echo '<p class="ok"><strong>Installation complete.</strong> The installer is now locked.</p>';
            echo '<ol><li>Remove <code>INSTALL_TOKEN</code> from <code>.env</code>.</li><li>Sign in at <a href="' . e(url('adminhiring')) . '">' . e(url('adminhiring')) . '</a> and turn on two-factor authentication.</li><li>Set up the cron jobs described in docs/DEPLOYMENT.md.</li></ol>';
        } else {
            echo '<form method="post" action="' . $action . '">' . $csrf;
            echo '<label for="name">Your name</label><input id="name" name="name" type="text" maxlength="100" autocomplete="name">';
            echo '<label for="email">Super-admin email</label><input id="email" name="email" type="email" maxlength="190" autocomplete="username">';
            echo '<label for="password">Password (10+ characters)</label><input id="password" name="password" type="password" minlength="10" autocomplete="new-password">';
            echo '<label class="chk"><input type="checkbox" name="demo" value="1"> Add labelled sample content (can be removed later)</label>';
            echo '<label class="chk"><input type="checkbox" name="upgrade_only" value="1"> Upgrade only — keep existing admin accounts (leave email and password empty)</label>';
            echo '<button type="submit">Install / upgrade</button></form>';
        }
        echo '</main></body></html>';
        exit;
    }
}
