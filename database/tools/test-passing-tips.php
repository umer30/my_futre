<?php
// CLI: php database/tools/test-passing-tips.php
// PASSING-TIPS-MODULE.md §3 acceptance: 2nd Year Computer Science = Weak 1,3 (32/75) · Average 1,4,6,9 (59) · Topper 75.
// Phir passing-tips-expected.json (saare seeded subjects) se milao, aur har subject: koi PHP warning nahi, total <= total_marks.
// Pehle database/update-passing-tips.sql + update-passing-tips-seed.sql import hone chahiyen.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../includes/passing-tips.php';
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new ErrorException($msg . " ($file:$line)", 0, $no, $file, $line);
});

$pdo = db();
if (!$pdo || !passing_tables_ready($pdo)) { fwrite(STDERR, "DB ya passing tables nahi — SQL import karo.\n"); exit(1); }
$pass = 0; $fail = 0;
$check = static function (string $name, bool $ok, string $extra = '') use (&$pass, &$fail): void {
    $ok ? $pass++ : $fail++;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($extra !== '' ? "  [$extra]" : '') . "\n";
};
$subject = static function (string $class, string $slug) use ($pdo): ?array {
    $st = $pdo->prepare('SELECT s.* FROM subjects s JOIN classes c ON c.id = s.class_id WHERE c.name = ? AND s.slug = ?');
    $st->execute([$class, $slug]);
    return $st->fetch() ?: null;
};
$lq = static fn(array $p): array => array_map(fn($x) => passing_long_label($x), $p['marks']['long_qs']);
$fmt = static fn(array $p): string => implode(',', $p['chapters']) . ' = ' . passing_num($p['marks']['total'])
    . ' (' . passing_num($p['marks']['mcq']) . '/' . passing_num($p['marks']['short']) . '/' . passing_num($p['marks']['long']) . ' ' . implode(' ', array_map(fn($x) => $x['q'], $p['marks']['long_qs'])) . ')';

// --- §3 acceptance: 2nd Year Computer Science ---
$cs = $subject('12', 'computer-science');
$d = $cs ? passing_data($pdo, $cs) : null;
$check('2nd Year CS: plan mode, 75 marks, pass 25', $d && $d['mode'] === 'plan' && (int)$d['scheme']['total_marks'] === 75 && passing_pass_marks(75) === 25);
if ($d) {
    $p = passing_plans($d);
    $want = [
        'weak' => [[1, 3], 32, 4, 12, 16, ['Q-5', 'Q-6']],
        'average' => [[1, 4, 6, 9], 59, 7, 28, 24, ['Q-5', 'Q-7', 'Q-9']],
        'topper' => [[1, 2, 3, 4, 6, 7, 8, 9], 75, 15, 36, 24, null],
    ];
    foreach ($want as $k => [$chs, $tot, $mcq, $short, $long, $qs]) {
        $got = $p[$k];
        $qsGot = array_map(fn($x) => $x['q'], $got['marks']['long_qs']); sort($qsGot, SORT_NATURAL);
        $ok = $got['chapters'] === $chs && (float)$got['marks']['total'] === (float)$tot && (float)$got['marks']['mcq'] === (float)$mcq
            && (float)$got['marks']['short'] === (float)$short && (float)$got['marks']['long'] === (float)$long && ($qs === null || $qsGot === $qs);
        $check("2nd Year CS $k: " . implode(',', $chs) . " = $tot ($mcq/$short/$long)", $ok, $fmt($got));
    }
    $check('2nd Year CS: Ch 5 kisi plan mein nahi (poora bahar + kisi group mein nahi)', !in_array(5, $p['topper']['chapters'], true));
}

// --- Fixture: saare subjects ---
$exp = json_decode((string)file_get_contents(__DIR__ . '/passing-tips-expected.json'), true) ?: [];
$norm = static fn(array $qs): array => (function ($a) { $a = array_map(fn($q) => preg_replace('/^Q-\d+(?=\()/', '', $q), $a); sort($a, SORT_NATURAL); return $a; })($qs);
$mism = [];
foreach ($exp as $e) {
    $s = $subject((string)$e['class'], (string)$e['slug']);
    if (!$s) { $mism[] = "{$e['class']}/{$e['slug']}: subject nahi"; continue; }
    $dd = passing_data($pdo, $s);
    $pp = passing_plans($dd);
    foreach (['weak', 'average', 'topper'] as $k) {
        $g = $pp[$k];
        $ok = $g['chapters'] === $e[$k]['chapters'] && abs($g['marks']['total'] - $e[$k]['total']) < 0.01
            && abs($g['marks']['mcq'] - $e[$k]['mcq']) < 0.01 && abs($g['marks']['short'] - $e[$k]['short']) < 0.01
            && abs($g['marks']['long'] - $e[$k]['long']) < 0.01
            && $norm(array_map(fn($x) => $x['q'], $g['marks']['long_qs'])) === $norm($e[$k]['long_q']);
        if (!$ok) $mism[] = "{$e['class']}/{$e['slug']} $k: mila " . $fmt($g) . ' · chahiye ' . implode(',', $e[$k]['chapters']) . ' = ' . $e[$k]['total'];
    }
}
$check('fixture: ' . count($exp) . ' subjects × 3 plans = passing-tips-expected.json', count($exp) >= 24 && !$mism, implode(' | ', $mism));

// --- Har subject jis ki pairing scheme hai: warning nahi, total <= total_marks, weak >= pass ---
$bad = []; $n = 0; $modes = ['plan' => 0, 'tips' => 0];
$t0 = microtime(true);
foreach ($pdo->query('SELECT s.* FROM subjects s JOIN pairing_schemes p ON p.subject_id = s.id AND p.is_active = 1')->fetchAll() as $s) {
    try {
        $dd = passing_data($pdo, $s);
        $modes[$dd['mode']] = ($modes[$dd['mode']] ?? 0) + 1;
        if ($dd['mode'] !== 'plan') continue;
        $n++;
        $tot = (int)$dd['scheme']['total_marks'];
        foreach (passing_plans($dd) as $k => $p) {
            if ($p['marks']['total'] > $tot + 0.01) $bad[] = "{$s['slug']}#{$s['id']} $k {$p['marks']['total']} > $tot";
            passing_exam_lines($dd, $p);
        }
        passing_chapter_info($dd);
    } catch (Throwable $ex) { $bad[] = "{$s['slug']}#{$s['id']}: " . $ex->getMessage(); }
}
$check("$n plan subjects: koi PHP warning nahi, har plan total <= total_marks (tips mode: {$modes['tips']})", $n >= 24 && !$bad, implode(' | ', $bad));
$check('speed: saare plans < 5 s', microtime(true) - $t0 < 5, round(microtime(true) - $t0, 2) . ' s');

foreach ([['9', 'physics', 'range wale long (Q-5: 1-3)'], ['9', 'chemistry', '(a) / (b) parts'], ['9', 'mathematics', '"ya" + do long groups']] as [$c, $sl, $why]) {
    $s = $subject($c, $sl); $dd = $s ? passing_data($pdo, $s) : null;
    $p = $dd ? passing_plans($dd) : null;
    $check("$c/$sl ($why): weak " . ($p ? $fmt($p['weak']) : '—'), $p && $p['weak']['marks']['total'] >= passing_pass_marks((int)$dd['scheme']['total_marks']) && $p['topper']['marks']['total'] <= (int)$dd['scheme']['total_marks']);
}

echo "\n$pass/" . ($pass + $fail) . " passed\n";
exit($fail ? 1 : 0);
