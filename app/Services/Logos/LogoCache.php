<?php
declare(strict_types=1);

namespace App\Services\Logos;

use App\Core\Http;
use App\Services\Scraper\LogoFinder;

/**
 * Keeps a small, web-optimised copy of each logo on this site (public/uploads/logos/*.webp, at most
 * 256 px wide, never stretched): cards load fast, nothing breaks when the other site changes its
 * files, and visitors' browsers do not contact other sites. SVG logos stay linked (they are already
 * small and are not converted). Images too small to look sharp, or almost blank (a white logo made
 * for a dark header), are rejected so the initials badge shows instead.
 */
final class LogoCache
{
    public const DIR = '/uploads/logos';
    public const MAX_W = 256;
    public const MAX_H = 160;
    /** Small copy for cards and lists (badges of 32-56 px, sharp on 2x screens). */
    public const SMALL = 104;
    public const MIN_SIDE = 40;

    public static function supported(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    public static function isLocal(?string $url): bool
    {
        return is_string($url) && str_starts_with($url, self::DIR . '/');
    }

    /**
     * Download $url and store a resized WebP copy named after $key. Returns the local path
     * ("/uploads/logos/org-12-ab12cd34.webp"), the URL itself for SVG logos, or null if unusable.
     */
    public static function store(Http $http, string $url, string $key): ?string
    {
        $max = $http->maxBytes;
        $http->maxBytes = LogoFinder::MAX_BYTES * 2;
        try {
            $res = $http->get($url, ['Accept: image/avif,image/webp,image/png,image/jpeg,image/svg+xml,image/*;q=0.8']);
        } catch (\Throwable) {
            return null;
        } finally {
            $http->maxBytes = $max;
        }
        if ($res['status'] !== 200 || strlen($res['body']) < 100 || !LogoFinder::looksLikeImage($res['body'], $res['content_type'])) {
            return null;
        }
        $head = strtolower(ltrim(substr($res['body'], 0, 200)));
        if (str_starts_with($head, '<svg') || str_starts_with($head, '<?xml')) {
            return str_starts_with($url, 'https://') ? $url : null; // shown as a linked <img>, never stored here
        }
        return self::fromBytes($res['body'], $key);
    }

    /** Resize and save image bytes. Returns the local path or null. */
    public static function fromBytes(string $bytes, string $key): ?string
    {
        if (!self::supported()) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < self::MIN_SIDE && $h < self::MIN_SIDE) {
            imagedestroy($src);
            return null; // a tiny favicon: blurred when shown
        }
        if (!imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }
        imagealphablending($src, false);
        imagesavealpha($src, true);
        [$x0, $y0, $cw, $ch] = self::contentBox($src, $w, $h);
        if ($cw < 8 || $ch < 8 || self::blank($src, $x0, $y0, $cw, $ch)) {
            imagedestroy($src);
            return null;
        }
        $scale = min(1, self::MAX_W / $cw, self::MAX_H / $ch);
        $nw = max(1, (int) round($cw * $scale));
        $nh = max(1, (int) round($ch * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, $x0, $y0, $nw, $nh, $cw, $ch);
        imagedestroy($src);
        $dir = BASE_PATH . '/public' . self::DIR;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            imagedestroy($dst);
            return null;
        }
        $key = preg_replace('/[^a-z0-9-]+/', '-', strtolower($key)) ?: 'logo';
        $name = $key . '-' . substr(md5($bytes), 0, 8) . '.webp';
        foreach (glob($dir . '/' . $key . '-*.webp') ?: [] as $old) {
            @unlink($old); // an older copy for the same organisation
        }
        $ok = imagewebp($dst, $dir . '/' . $name, 86);
        if ($ok) {
            self::writeSmall($dst, $dir . '/' . substr($name, 0, -5) . '-s.webp');
        }
        imagedestroy($dst);
        return $ok ? self::DIR . '/' . $name : null;
    }

    private static function writeSmall(\GdImage $im, string $file): bool
    {
        $w = imagesx($im);
        $h = imagesy($im);
        $scale = min(1, self::SMALL / $w, self::SMALL / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $sm = imagecreatetruecolor($nw, $nh);
        imagealphablending($sm, false);
        imagesavealpha($sm, true);
        imagefill($sm, 0, 0, imagecolorallocatealpha($sm, 255, 255, 255, 127));
        imagecopyresampled($sm, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = imagewebp($sm, $file, 82);
        imagedestroy($sm);
        return $ok;
    }

    /** The small copy of a stored logo for cards and lists (made on first use for older copies), else the logo itself. */
    public static function small(string $path): string
    {
        if (!str_starts_with($path, self::DIR . '/') || !str_ends_with($path, '.webp') || str_ends_with($path, '-s.webp')) {
            return $path;
        }
        $small = substr($path, 0, -5) . '-s.webp';
        $file = BASE_PATH . '/public' . $small;
        if (is_file($file)) {
            return $small;
        }
        $full = BASE_PATH . '/public' . $path;
        if (!self::supported() || !is_file($full) || !($im = @imagecreatefromwebp($full))) {
            return $path;
        }
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $ok = self::writeSmall($im, $file);
        imagedestroy($im);
        return $ok ? $small : $path;
    }

    /** The part of the image that is not empty margin (transparent or plain white), so the logo fills its badge. @return array{int,int,int,int} */
    private static function contentBox(\GdImage $im, int $w, int $h): array
    {
        $empty = static function (int $c): bool {
            $a = ($c >> 24) & 0x7F;
            if ($a >= 120) {
                return true;
            }
            return $a < 10 && (($c >> 16) & 0xFF) > 246 && (($c >> 8) & 0xFF) > 246 && ($c & 0xFF) > 246;
        };
        $step = max(1, (int) floor(max($w, $h) / 400));
        $top = 0; $bottom = $h - 1; $left = 0; $right = $w - 1;
        $rowEmpty = static function (int $y) use ($im, $w, $step, $empty): bool {
            for ($x = 0; $x < $w; $x += $step) { if (!$empty(imagecolorat($im, $x, $y))) return false; }
            return true;
        };
        $colEmpty = static function (int $x) use ($im, $h, $step, $empty, &$top, &$bottom): bool {
            for ($y = $top; $y <= $bottom; $y += $step) { if (!$empty(imagecolorat($im, $x, $y))) return false; }
            return true;
        };
        while ($top < $bottom && $rowEmpty($top)) $top++;
        while ($bottom > $top && $rowEmpty($bottom)) $bottom--;
        while ($left < $right && $colEmpty($left)) $left++;
        while ($right > $left && $colEmpty($right)) $right--;
        // Keep a little breathing room around the logo.
        $padX = (int) round(($right - $left + 1) * 0.04);
        $padY = (int) round(($bottom - $top + 1) * 0.04);
        $left = max(0, $left - $padX); $top = max(0, $top - $padY);
        $right = min($w - 1, $right + $padX); $bottom = min($h - 1, $bottom + $padY);
        return [$left, $top, $right - $left + 1, $bottom - $top + 1];
    }

    /** True when almost every pixel is white or see-through (a logo made for dark backgrounds). */
    private static function blank(\GdImage $im, int $x0, int $y0, int $w, int $h): bool
    {
        $seen = 0;
        $ink = 0;
        $sx = max(1, (int) floor($w / 60));
        $sy = max(1, (int) floor($h / 60));
        for ($y = $y0; $y < $y0 + $h; $y += $sy) {
            for ($x = $x0; $x < $x0 + $w; $x += $sx) {
                $c = imagecolorat($im, $x, $y);
                $seen++;
                $a = ($c >> 24) & 0x7F;
                $lum = 0.299 * (($c >> 16) & 0xFF) + 0.587 * (($c >> 8) & 0xFF) + 0.114 * ($c & 0xFF);
                if ($a < 100 && $lum < 225) {
                    $ink++;
                }
            }
        }
        return $seen > 0 && $ink / $seen < 0.015;
    }

    /** Remove a stored copy (when an admin replaces or clears a logo). */
    public static function forget(?string $path): void
    {
        if (!self::isLocal($path)) {
            return;
        }
        $file = realpath(BASE_PATH . '/public' . $path);
        $root = realpath(BASE_PATH . '/public' . self::DIR);
        if ($file && $root && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            @unlink($file);
            @unlink(substr($file, 0, -5) . '-s.webp');
        }
    }
}
