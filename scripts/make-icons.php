<?php

/*
|--------------------------------------------------------------------------
| Make app icons from the Pabama logo
|--------------------------------------------------------------------------
|
|   php scripts/make-icons.php
|
| Reads public/images/pabama-logo.png and writes the icons that must be PNG
| (or ICO), all on a white background so the logo's dark swoosh stays visible
| in dark browser tabs:
|   public/favicon.ico (16, 32, 48) - fallback for browsers without SVG icons
|   public/images/apple-touch-icon.png (180) - iPhone home screen
|   public/images/icon-192.png, icon-512.png - Android home screen (manifest)
|     and link previews (Facebook/Messenger don't accept SVG)
| Everything else uses the SVGs: images/pabama-logo.svg (full detail),
| images/pabama-logo-small.svg (headers) and images/favicon.svg (tab icon).
| The logo is scaled to fit, never stretched or recoloured. Without the logo
| file, a plain bus mark is drawn instead so no framework icon remains.
|
*/

if (! extension_loaded('gd')) {
    fwrite(STDERR, "The PHP gd extension is required (enable extension=gd in php.ini).\n");
    exit(1);
}

$root = dirname(__DIR__);
$logoPath = $root.'/public/images/pabama-logo.png';
$out = $root.'/public/images';
@mkdir($out, 0755, true);

$logo = is_file($logoPath) ? imagecreatefrompng($logoPath) : null;

if ($logo) {
    $logo = trimTransparent($logo);
}

/** Crop fully transparent edges so the logo fills the icon. */
function trimTransparent(GdImage $img): GdImage
{
    $w = imagesx($img);
    $h = imagesy($img);
    [$top, $left, $bottom, $right] = [$h, $w, -1, -1];

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) < 120) {
                $top = min($top, $y);
                $bottom = max($bottom, $y);
                $left = min($left, $x);
                $right = max($right, $x);
            }
        }
    }

    if ($bottom < 0) {
        return $img;
    }

    $crop = imagecreatetruecolor($right - $left + 1, $bottom - $top + 1);
    imagealphablending($crop, false);
    imagesavealpha($crop, true);
    imagecopy($crop, $img, 0, 0, $left, $top, $right - $left + 1, $bottom - $top + 1);

    return $crop;
}

/** A square icon: white background, logo centred with padding. */
function icon(?GdImage $logo, int $size, float $padding): GdImage
{
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);
    imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
    imagealphablending($img, true);

    $box = (int) round($size * (1 - 2 * $padding));

    if ($logo) {
        $scale = min($box / imagesx($logo), $box / imagesy($logo));
        $w = max(1, (int) round(imagesx($logo) * $scale));
        $h = max(1, (int) round(imagesy($logo) * $scale));
        imagecopyresampled($img, $logo, intdiv($size - $w, 2), intdiv($size - $h, 2), 0, 0, $w, $h, imagesx($logo), imagesy($logo));

        return $img;
    }

    // Placeholder bus mark in the brand red.
    $red = imagecolorallocate($img, 176, 0, 0);
    $white = imagecolorallocate($img, 255, 255, 255);
    $o = (int) round($size * $padding);
    $s = $size - 2 * $o;
    imagefilledrectangle($img, $o + (int) ($s * .12), $o + (int) ($s * .08), $o + (int) ($s * .88), $o + (int) ($s * .80), $red);
    imagefilledrectangle($img, $o + (int) ($s * .20), $o + (int) ($s * .18), $o + (int) ($s * .80), $o + (int) ($s * .45), $white);
    imagefilledellipse($img, $o + (int) ($s * .30), $o + (int) ($s * .64), max(2, (int) ($s * .12)), max(2, (int) ($s * .12)), $white);
    imagefilledellipse($img, $o + (int) ($s * .70), $o + (int) ($s * .64), max(2, (int) ($s * .12)), max(2, (int) ($s * .12)), $white);
    imagefilledrectangle($img, $o + (int) ($s * .20), $o + (int) ($s * .80), $o + (int) ($s * .32), $o + (int) ($s * .92), $red);
    imagefilledrectangle($img, $o + (int) ($s * .68), $o + (int) ($s * .80), $o + (int) ($s * .80), $o + (int) ($s * .92), $red);

    return $img;
}

function png(GdImage $img): string
{
    ob_start();
    imagepng($img, null, 9);

    return ob_get_clean();
}

$written = [];

foreach (['apple-touch-icon.png' => [180, .12], 'icon-192.png' => [192, .10], 'icon-512.png' => [512, .10]] as $name => [$size, $pad]) {
    file_put_contents("{$out}/{$name}", png(icon($logo, $size, $pad)));
    $written[] = "public/images/{$name}";
}

// favicon.ico with PNG-encoded 16, 32 and 48 px images.
$images = array_map(fn ($size) => [$size, png(icon($logo, $size, .04))], [16, 32, 48]);
$ico = pack('vvv', 0, 1, count($images));
$offset = 6 + 16 * count($images);
$data = '';

foreach ($images as [$size, $bytes]) {
    $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($bytes), $offset + strlen($data));
    $data .= $bytes;
}

file_put_contents($root.'/public/favicon.ico', $ico.$data);
$written[] = 'public/favicon.ico';

echo ($logo ? 'From the Pabama logo: ' : 'Logo not found, drew the placeholder bus mark: ').implode(', ', $written).PHP_EOL;
