<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = rtrim((string) (parse_url((string) env('APP_URL', ''), PHP_URL_PATH) ?? ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = '/' . trim(rawurldecode($path), '/');
        return $path === '' ? '/' : $path;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /** Trimmed single-line string from GET/POST, capped length. */
    public static function str(string $key, int $max = 255, string $src = 'post'): string
    {
        $arr = $src === 'get' ? $_GET : $_POST;
        $v = $arr[$key] ?? '';
        if (!is_string($v)) {
            return '';
        }
        $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '');
        return mb_substr($v, 0, $max);
    }

    /** Multi-line text (keeps newlines). */
    public static function text(string $key, int $max = 20000): string
    {
        $v = $_POST[$key] ?? '';
        if (!is_string($v)) {
            return '';
        }
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
        return mb_substr(trim($v), 0, $max);
    }

    public static function arr(string $key, string $src = 'post'): array
    {
        $arr = $src === 'get' ? $_GET : $_POST;
        $v = $arr[$key] ?? [];
        if (!is_array($v)) {
            $v = $v === '' ? [] : [$v];
        }
        return array_values(array_filter(array_map(static fn ($x) => is_string($x) ? trim(mb_substr($x, 0, 200)) : '', $v), static fn ($x) => $x !== ''));
    }

    public static function int(string $key, int $default = 0, string $src = 'post'): int
    {
        $arr = $src === 'get' ? $_GET : $_POST;
        $v = $arr[$key] ?? null;
        return is_numeric($v) ? (int) $v : $default;
    }

    public static function ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (env('TRUST_PROXY', 'false') === 'true') {
            $cand = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? (explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0] ?? '');
            $cand = trim($cand);
            if ($cand !== '' && filter_var($cand, FILTER_VALIDATE_IP)) {
                $ip = $cand;
            }
        }
        return $ip;
    }

    /** Privacy-preserving IP hash for logs/anti-abuse. */
    public static function ipHash(): string
    {
        return substr(hash_hmac('sha256', self::ip(), (string) env('APP_KEY', 'k')), 0, 32);
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && env('TRUST_PROXY', 'false') === 'true')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}
