<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Secure image upload: checks size, extension, real MIME (finfo), image dimensions,
 * re-encodes with GD (strips embedded payloads/metadata) and stores with a random name.
 */
final class Uploader
{
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** @return array{path:string,url:string,mime:string,size:int,width:int,height:int} */
    public static function image(array $file, int $maxBytes = 4194304, int $maxDim = 2400): array
    {
        if (!isset($file['error'], $file['tmp_name']) || is_array($file['error'])) {
            throw new \RuntimeException('Invalid upload.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE ? 'File is too large.' : 'Upload failed.');
        }
        if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
            throw new \RuntimeException('Invalid upload.');
        }
        if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            throw new \RuntimeException('Image must be under ' . round($maxBytes / 1048576, 1) . ' MB.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            throw new \RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
        if (!isset(self::MIMES[$mime])) {
            throw new \RuntimeException('File content is not a supported image.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 10000 || $info[1] > 10000) {
            throw new \RuntimeException('Image dimensions are invalid.');
        }
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            'image/gif' => @imagecreatefromgif($file['tmp_name']),
        };
        if (!$src) {
            throw new \RuntimeException('Could not process image.');
        }
        [$w, $h] = [$info[0], $info[1]];
        if ($w > $maxDim || $h > $maxDim) {
            $ratio = min($maxDim / $w, $maxDim / $h);
            $nw = (int) round($w * $ratio);
            $nh = (int) round($h * $ratio);
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
            [$w, $h] = [$nw, $nh];
        }
        $dir = 'uploads/' . gmdate('Y/m');
        $abs = BASE_PATH . '/public/' . $dir;
        if (!is_dir($abs) && !mkdir($abs, 0755, true) && !is_dir($abs)) {
            throw new \RuntimeException('Upload folder is not writable.');
        }
        // Always save as WebP (smaller) unless PNG with transparency is better kept.
        $name = bin2hex(random_bytes(12)) . '.webp';
        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);
        if (!imagewebp($src, $abs . '/' . $name, 82)) {
            imagedestroy($src);
            throw new \RuntimeException('Could not save image.');
        }
        imagedestroy($src);
        return [
            'path' => $dir . '/' . $name,
            'url' => url($dir . '/' . $name),
            'mime' => 'image/webp',
            'size' => (int) filesize($abs . '/' . $name),
            'width' => $w,
            'height' => $h,
        ];
    }
}
