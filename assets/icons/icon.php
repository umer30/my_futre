<?php
// PWA icon generator — PNG icons code se bante hain, taake repo mein
// binary PNG files rakhni na paren (push sirf text files ka hota hai).
// Usage: icon.php?size=192 | 512 | 180 | 96, optional &maskable=1
// App shortcuts (IP-6.9): &g=make | classes | past | dash — "TS" ki jagah chhota nishan.
// GD na ho to SVG fallback milta hai.

$size = isset($_GET['size']) ? (int) $_GET['size'] : 192;
if (!in_array($size, [192, 512, 180, 96], true)) {
    $size = 192;
}
$maskable = !empty($_GET['maskable']);
$glyph = isset($_GET['g']) && in_array($_GET['g'], ['make', 'classes', 'past', 'dash'], true) ? $_GET['g'] : '';
if ($glyph !== '') {
    $maskable = true; // shortcut icons gol/mask mein dikhte hain: safe zone
}

header('Cache-Control: public, max-age=604800, immutable');

if (!function_exists('imagecreatetruecolor')) {
    // ---- SVG fallback (GD missing) ----
    header('Content-Type: image/svg+xml');
    $pad = $maskable ? 112 : 82;          // 512 viewBox par tile inset
    $tile = 512 - ($pad * 2);
    $k = $tile / 100; // glyph 0-100 tile coordinates
    $P = static function (float $v) use ($pad, $k): string { return (string) round($pad + $v * $k, 1); };
    $glyphSvg = [
        'make' => '<rect x="' . $P(28) . '" y="' . $P(18) . '" width="' . round(44 * $k) . '" height="' . round(64 * $k) . '" rx="' . round(6 * $k) . '" fill="none" stroke="#0B5ED7" stroke-width="' . round(8 * $k) . '"/>'
            . '<path d="M' . $P(50) . ' ' . $P(36) . 'V' . $P(64) . 'M' . $P(36) . ' ' . $P(50) . 'H' . $P(64) . '" stroke="#0B5ED7" stroke-width="' . round(8 * $k) . '" stroke-linecap="round"/>',
        'classes' => '<g fill="#0B5ED7"><rect x="' . $P(24) . '" y="' . $P(24) . '" width="' . round(22 * $k) . '" height="' . round(22 * $k) . '" rx="' . round(5 * $k) . '"/><rect x="' . $P(54) . '" y="' . $P(24) . '" width="' . round(22 * $k) . '" height="' . round(22 * $k) . '" rx="' . round(5 * $k) . '"/><rect x="' . $P(24) . '" y="' . $P(54) . '" width="' . round(22 * $k) . '" height="' . round(22 * $k) . '" rx="' . round(5 * $k) . '"/><rect x="' . $P(54) . '" y="' . $P(54) . '" width="' . round(22 * $k) . '" height="' . round(22 * $k) . '" rx="' . round(5 * $k) . '"/></g>',
        'past' => '<rect x="' . $P(28) . '" y="' . $P(18) . '" width="' . round(44 * $k) . '" height="' . round(64 * $k) . '" rx="' . round(6 * $k) . '" fill="none" stroke="#0B5ED7" stroke-width="' . round(8 * $k) . '"/>'
            . '<path d="M' . $P(38) . ' ' . $P(38) . 'H' . $P(62) . 'M' . $P(38) . ' ' . $P(50) . 'H' . $P(62) . 'M' . $P(38) . ' ' . $P(62) . 'H' . $P(54) . '" stroke="#0B5ED7" stroke-width="' . round(7 * $k) . '" stroke-linecap="round"/>',
        'dash' => '<circle cx="' . $P(50) . '" cy="' . $P(38) . '" r="' . round(13 * $k) . '" fill="#0B5ED7"/><path d="M' . $P(24) . ' ' . $P(80) . 'a' . round(26 * $k) . ' ' . round(22 * $k) . ' 0 0 1 ' . round(52 * $k) . ' 0z" fill="#0B5ED7"/>',
    ];
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 512 512">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="#2F86FF"/><stop offset="1" stop-color="#0B5ED7"/>'
        . '</linearGradient></defs>'
        . '<rect width="512" height="512" fill="url(#g)"/>'
        . '<rect x="' . $pad . '" y="' . $pad . '" width="' . $tile . '" height="' . $tile . '" rx="64" fill="#FFFFFF"/>'
        . ($glyph !== '' ? $glyphSvg[$glyph] : '<text x="256" y="256" font-family="Arial, Helvetica, sans-serif" font-size="190" font-weight="bold"'
        . ' fill="#0B5ED7" text-anchor="middle" dominant-baseline="central">TS</text>')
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

// Shortcut glyph (IP-6.9): tile ke andar 0-100 coordinates par neela nishan, "TS" ki jagah.
if ($glyph !== '') {
    $blue = imagecolorallocate($img, 0x0B, 0x5E, 0xD7);
    $k = $tile / 100;
    $X = static function (float $v) use ($pad, $k): int { return (int) round($pad + $v * $k); };
    imagesetthickness($img, max(2, (int) round(8 * $k)));
    if ($glyph === 'make' || $glyph === 'past') {
        imagerectangle($img, $X(28), $X(18), $X(72), $X(82), $blue);
        if ($glyph === 'make') {
            imageline($img, $X(50), $X(36), $X(50), $X(64), $blue);
            imageline($img, $X(36), $X(50), $X(64), $X(50), $blue);
        } else {
            imagesetthickness($img, max(2, (int) round(7 * $k)));
            imageline($img, $X(38), $X(38), $X(62), $X(38), $blue);
            imageline($img, $X(38), $X(50), $X(62), $X(50), $blue);
            imageline($img, $X(38), $X(62), $X(54), $X(62), $blue);
        }
    } elseif ($glyph === 'classes') {
        foreach ([[24, 24], [54, 24], [24, 54], [54, 54]] as $q) {
            imagefilledrectangle($img, $X($q[0]), $X($q[1]), $X($q[0] + 22), $X($q[1] + 22), $blue);
        }
    } else { // dash: sar + kandhe
        imagefilledellipse($img, $X(50), $X(38), (int) round(26 * $k), (int) round(26 * $k), $blue);
        imagefilledarc($img, $X(50), $X(80), (int) round(52 * $k), (int) round(44 * $k), 180, 360, $blue, IMG_ARC_PIE);
    }
    imagepng($img);
    imagedestroy($img);
    exit;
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
