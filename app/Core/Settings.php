<?php
declare(strict_types=1);

namespace App\Core;

/** Key/value settings with per-request cache and file cache. */
final class Settings
{
    private static ?array $cache = null;
    private const SECRET_KEYS = ['smtp_password', 'razorpay_key_secret', 'razorpay_webhook_secret', 'resend_api_key', 'google_client_secret', 'google_indexing_key'];

    private static function load(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $file = BASE_PATH . '/storage/cache/settings.php';
        if (is_file($file) && filemtime($file) > time() - 300) {
            $data = include $file;
            if (is_array($data)) {
                return self::$cache = $data;
            }
        }
        try {
            $rows = DB::all('SELECT k, v FROM settings');
        } catch (\Throwable $e) {
            return self::$cache = [];
        }
        $data = [];
        foreach ($rows as $r) {
            $data[$r['k']] = $r['v'];
        }
        @file_put_contents($file, '<?php return ' . var_export($data, true) . ';', LOCK_EX);
        return self::$cache = $data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::load();
        if (!array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default;
        }
        $v = $all[$key];
        return in_array($key, self::SECRET_KEYS, true) ? Security::decrypt($v) : $v;
    }

    public static function set(string $key, ?string $value): void
    {
        if (in_array($key, self::SECRET_KEYS, true) && $value !== null && $value !== '') {
            $value = Security::encrypt($value);
        }
        DB::run('INSERT INTO settings (k, v, updated_at) VALUES (?, ?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_at = UTC_TIMESTAMP()', [$key, $value]);
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = null;
        @unlink(BASE_PATH . '/storage/cache/settings.php');
    }

    public static function isSecret(string $key): bool
    {
        return in_array($key, self::SECRET_KEYS, true);
    }
}
