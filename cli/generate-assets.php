<?php
/**
 * Generates favicon/app icons and the default Open Graph image from the master logo.
 *   php cli/generate-assets.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
$base = dirname(__DIR__) . '/public/assets/img';
$logo = imagecreatefrompng($base . '/logo-full.png');
imagealphablending($logo, true);

// App icons: crop the "NGO" mark (with orange arrow) and centre it on a cream square.
$crop = ['x' => 300, 'y' => 120, 'w' => 750, 'h' => 350];
foreach ([512, 192, 180, 32] as $size) {
    $im = imagecreatetruecolor($size, $size);
    imagefill($im, 0, 0, imagecolorallocate($im, 251, 248, 243));
    $w = (int) round($size * 0.84);
    $h = (int) round($w * $crop['h'] / $crop['w']);
    imagecopyresampled($im, $logo, (int) (($size - $w) / 2), (int) (($size - $h) / 2), $crop['x'], $crop['y'], $w, $h, $crop['w'], $crop['h']);
    $name = $size === 180 ? 'apple-touch-icon.png' : ($size === 32 ? 'favicon-32.png' : "icon-{$size}.png");
    imagepng($im, $base . '/' . $name, 9);
    imagedestroy($im);
}

// Open Graph default image 1200x630.
$og = imagecreatetruecolor(1200, 630);
imagefill($og, 0, 0, imagecolorallocate($og, 251, 248, 243));
$maroon = imagecolorallocate($og, 86, 5, 21);
$orange = imagecolorallocate($og, 216, 95, 8);
imagefilledrectangle($og, 0, 600, 1200, 630, $maroon);
imagefilledrectangle($og, 0, 590, 1200, 600, $orange);
$lw = 900;
$lh = (int) round($lw * imagesy($logo) / imagesx($logo));
imagecopyresampled($og, $logo, 150, (int) ((590 - $lh) / 2), 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));
imagepng($og, $base . '/og-default.png', 9);
echo "Assets generated in {$base}\n";
