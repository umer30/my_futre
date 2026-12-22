<?php
declare(strict_types=1);
/**
 * Test paper .txt files ke saare $...$ formulas check karo (includes/math.php ka parser).
 *   php database/tools/check-math.php database/test-papers/10/maths [file ...]
 * Har ghalti: file:line, formula, wajah. Exit 1 agar koi ghalti ho.
 */
if (PHP_SAPI !== 'cli') exit;
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
require __DIR__ . '/../../includes/math.php';

$dir = rtrim($argv[1] ?? '', '/\\');
if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "Usage: php check-math.php <folder> [files]\n"); exit(2); }
$files = array_slice($argv, 2);
$files = $files ? array_map(static fn($f) => str_contains($f, '/') || str_contains($f, '\\') ? $f : "$dir/$f", $files) : glob("$dir/*.txt");
$bad = 0; $count = 0;
foreach ($files as $f) {
    foreach (file($f, FILE_IGNORE_NEW_LINES) ?: [] as $no => $line) {
        if (!str_contains($line, '$')) continue;
        try {
            $parts = math_split($line);
        } catch (MathError $e) {
            echo basename($f) . ':' . ($no + 1) . '  $ ka jora nahi (band nahi hua)' . "\n";
            $bad++;
            continue;
        }
        foreach ($parts as [$k, $v]) {
            if ($k !== 'm') continue;
            $count++;
            if (trim($v) === '') { echo basename($f) . ':' . ($no + 1) . "  khaali \$\$\n"; $bad++; continue; }
            try { math_mathml($v); math_omml($v); }
            catch (MathError $e) { echo basename($f) . ':' . ($no + 1) . '  $' . $v . '$  -> ' . $e->getMessage() . "\n"; $bad++; }
        }
    }
}
echo count($files) . " files, $count formulas, $bad problems\n";
exit($bad ? 1 : 0);
