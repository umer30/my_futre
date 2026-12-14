<?php
// PWA icon generator — PNG icons code se bante hain, taake repo mein
// binary PNG files rakhni na paren (push sirf text files ka hota hai).
// Usage: icon.php?size=192 | 512 | 180, optional &maskable=1
// GD na ho to SVG fallback milta hai.

$size = isset($_GET['size']) ? (int) $_GET['size'] : 192;
if (!in_array($size, [192, 512, 180], true)) {
    $size = 192;
}
$maskable = !empty($_GET['maskable']);

header('Cache-Control: public, max-age=604800, immutable');

if (!function_exists('imagecreatetruecolor')) {
    // ---- SVG fallback (GD missing) ----
    header('Content-Type: image/svg+xml');
    $pad = $maskable ? 112 : 82;          // 512 viewBox par tile inset
    $tile = 512 - ($pad * 2);
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 512 512">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="#2F86FF"/><stop offset="1" stop-color="#0B5ED7"/>'
        . '</linearGradient></defs>'
        . '<rect width="512" height="512" fill="url(#g)"/>'
        . '<rect x="' . $pad . '" y="' . $pad . '" width="' . $tile . '" height="' . $tile . '" rx="64" fill="#FFFFFF"/>'
        . '<text x="256" y="256" font-family="Arial, Helvetica, sans-serif" font-size="190" font-weight="bold"'
        . ' fill="#0B5ED7" text-anchor="middle" dominant-baseline="central">TS</text>'
        . '</svg>';
    exit;
}

// ---- PNG via GD ----
header('Content-Type: image/png');

$img = imagecreatetruecolor($size, $size);

// Royal-blue vertical gradient: #2F86FF (top) -> #0B5ED7 (bottom)
$top = [0x2F, 0x86, 0xFF];
$bottom = [0x0B, 0x5E, 0xD7];
for ($y = 0; $y < $size; $y++) {
    $t = $size > 1 ? $y / ($size - 1) : 0;
    $r = (int) round($top[0] + ($bottom[0] - $top[0]) * $t);
    $g = (int) round($top[1] + ($bottom[1] - $top[1]) * $t);
    $b = (int) round($top[2] + ($bottom[2] - $top[2]) * $t);
    $row = imagecolorallocate($img, $r, $g, $b);
    imageline($img, 0, $y, $size - 1, $y, $row);
}

// White rounded tile center mein; maskable par zyada padding (safe zone).
$pad = (int) round($size * ($maskable ? 0.22 : 0.16));
$tile = $size - ($pad * 2);
$radius = (int) round($tile * 0.20);
$white = imagecolorallocate($img, 255, 255, 255);
$x1 = $pad;
$y1 = $pad;
$x2 = $pad + $tile - 1;
$y2 = $pad + $tile - 1;
// Rounded rect = center rects + 4 corner circles.
imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $white);
imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $white);
foreach ([[$x1 + $radius, $y1 + $radius], [$x2 - $radius, $y1 + $radius],
          [$x1 + $radius, $y2 - $radius], [$x2 - $radius, $y2 - $radius]] as $c) {
    imagefilledellipse($img, $c[0], $c[1], $radius * 2, $radius * 2, $white);
}

// "TS" text: sab se bara built-in font chhote canvas par, phir scale up
// (crisp, bold look; koi font file dependency nahi).
$blue = imagecolorallocate($img, 0x0B, 0x5E, 0xD7);
$font = 5;
$text = 'TS';
$tw = imagefontwidth($font) * strlen($text);
$th = imagefontheight($font);
$small = imagecreatetruecolor($tw + 2, $th + 2);
$transparent = imagecolorallocatealpha($small, 0, 0, 0, 127);
imagefill($small, 0, 0, $transparent);
imagesavealpha($small, true);
$smallBlue = imagecolorallocate($small, 0x0B, 0x5E, 0xD7);
// Bold effect: text ko halka sa offset karke dobara draw karo.
foreach ([[0, 0], [1, 0], [0, 1], [1, 1]] as $o) {
    imagestring($small, $font, 1 + $o[0], 1 + $o[1], $text, $smallBlue);
}
$targetW = (int) round($tile * 0.62);
$targetH = (int) round($targetW * ($th + 2) / ($tw + 2));
$tx = (int) round(($size - $targetW) / 2);
$ty = (int) round(($size - $targetH) / 2);
imagealphablending($img, true);
imagecopyresized($img, $small, $tx, $ty, 0, 0, $targetW, $targetH, $tw + 2, $th + 2);
imagedestroy($small);

imagepng($img);
imagedestroy($img);
