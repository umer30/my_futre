<?php
// CLI (ek dafa, pairing data badle to dobara):
//   php database/tools/build-passing-tips.php > database/update-passing-tips-seed.sql
// pairing_scheme_rows.attempt_rule (free text) -> passing_groups + passing_items (structured), PASSING-TIPS-MODULE.md §2.
// MCQ / short: includes/pairing-schemes.php ka pairing_rule_parse(). Long: neeche pt_parse_long().
// Jo row parse na ho: database/tools/passing-tips-manual.php (official pairing PDF dekh kar haath se).
// Validation fail = SQL nahi likhti, stderr par subject + row, exit 1.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../includes/pairing-schemes.php';

$pdo = db();
if (!$pdo) { fwrite(STDERR, "DB connection nahi.\n"); exit(1); }
$year = pairing_session_year();
$manual = require __DIR__ . '/passing-tips-manual.php';
// Language / tips-only subjects: chapter plan nahi banta (page par "Exam tips").
$tipsOnly = ['english', 'urdu', 'islamiyat', 'islamiat', 'tarjuma-tul-quran', 'ethics'];

/** "Ch 6 ya Ch 9" -> '6|9', "1-3" / "7, 8" -> '1,2,3' / '7,8', "baab 2" -> '2'; samajh na aaye to null. */
function pt_needs(string $text): ?string {
    $t = trim(preg_replace('/\b(?:Ch|Chapters?|Units?|Baab)\b\.?/i', '', $text));
    if ($t === '') return null;
    if (preg_match('/\bya\b/i', $t)) {
        $alts = [];
        foreach (preg_split('/\s+ya\s+/i', $t) as $a) {
            if (!preg_match('/^\d+$/', trim($a))) return null;
            $alts[] = (int)trim($a);
        }
        return implode('|', $alts);
    }
    $list = pairing_num_list($t);
    return $list ? implode(',', $list) : null;
}

/** Needs string ke saare chapter numbers. */
function pt_needs_chapters(string $needs): array {
    return array_map('intval', preg_split('/[|,]/', $needs));
}

/**
 * Long row: "5 mein se 3 karo, har sawal 8 marks · Q-5 Ch 1 · Q-7 Ch 6 ya Ch 9",
 * "3 mein se 2 karo, (a) 5 + (b) 4 · Q-5: 1 / 2", "Q-5: (a) Ch 1 (b) Ch 8 ya 11", "Q-5: 1-3",
 * "(i) Ch 1 (ii) Ch 2 …" (ek sawal ke andar choices). Returns [total, attempt, partMarks|null, questions] ya error string.
 */
function pt_parse_long(string $rule, string $label, float $rowMarks): array|string {
    $head = null; $parts = null; $each = null; $qs = [];
    $baseQ = preg_match('/^Q-(\d+)/i', trim($label), $m) ? 'Q-' . $m[1] : 'Q';
    foreach (preg_split('/\s*·\s*/u', trim($rule)) as $seg) {
        $seg = trim($seg);
        if ($seg === '') continue;
        if (preg_match('/\(a\)\s*(?:[a-z]+\s+)?(\d+(?:\.\d+)?)\s*\+\s*\(b\)\s*(?:[a-z]+\s+)?(\d+(?:\.\d+)?)/i', $seg, $m)) {
            $parts = ['a' => (float)$m[1], 'b' => (float)$m[2]];
        }
        if (preg_match('/\bhar\s+sawal\s+(\d+(?:\.\d+)?)\b/i', $seg, $m)) $each = (float)$m[1];
        if (preg_match('/^(\d+)\s+mein\s+se\s+(\d+)\s+karo\b/i', $seg, $m)) { $head = [(int)$m[1], (int)$m[2]]; continue; }
        if (preg_match('/^\(i\)/i', $seg)) { // ek sawal, andar (i) (ii) … har ek alag choice
            if (!preg_match_all('/\(([ivx]+)\)\s*([^()]+)/i', $seg, $mm, PREG_SET_ORDER)) return 'roman choices';
            foreach ($mm as $x) {
                $needs = pt_needs($x[2]);
                if ($needs === null) return 'roman needs: ' . $x[2];
                $qs[] = ['q' => $baseQ . '(' . strtolower($x[1]) . ')', 'items' => [['part' => '', 'needs' => $needs]]];
            }
            continue;
        }
        if (preg_match('/^Q-(\d+)\s*:?\s*(.+)$/i', $seg, $m)) {
            $q = 'Q-' . $m[1]; $body = trim($m[2]);
            if (preg_match('/^\(a\)\s*(.+?)\s*\(b\)\s*(.+)$/i', $body, $p)) {
                $na = pt_needs($p[1]); $nb = pt_needs($p[2]);
                if ($na === null || $nb === null) return "parts: $seg";
                $qs[] = ['q' => $q, 'items' => [['part' => 'a', 'needs' => $na], ['part' => 'b', 'needs' => $nb]]];
            } elseif (str_contains($body, '/')) {
                [$pa, $pb] = array_map('trim', explode('/', $body, 2));
                $na = pt_needs($pa); $nb = pt_needs($pb);
                if ($na === null || $nb === null) return "slash: $seg";
                $qs[] = ['q' => $q, 'items' => [['part' => 'a', 'needs' => $na], ['part' => 'b', 'needs' => $nb]]];
            } else {
                $n = pt_needs($body);
                if ($n === null) return "whole: $seg";
                $qs[] = ['q' => $q, 'items' => [['part' => '', 'needs' => $n]]];
            }
            continue;
        }
        if ($parts || $each !== null) continue; // sirf marks ki baat
        if (preg_match('/^\(?a\)?\s+aur\s+\(?b\)?|alag chapters/i', $seg)) continue;
        return "samajh nahi aaya: $seg";
    }
    if (!$head) return 'head (N mein se M karo) nahi';
    return [$head[0], $head[1], $parts, $qs];
}

/** pairing_row_kind() + Urdu labels (Mukhtasar = short, Mufassal = long). */
function pt_kind(array $row): string {
    $k = pairing_row_kind($row);
    if ($k !== 'other') return $k;
    $t = $row['question_label'] . ' ' . $row['section'];
    if (preg_match('/mukhtasar/i', $t)) return 'short';
    if (preg_match('/mufassal|tafseeli/i', $t)) return 'long';
    return 'other';
}

/** "Q-5 to Q-7 Detailed" -> 'Q-5..Q-7', "Q-8, Q-9 Long" / "Q-8 / Q-9" -> 'Q-8..Q-9', "Q-2 Short" -> 'Q-2'. */
function pt_q_label(string $label): string {
    preg_match_all('/Q-(\d+)/i', $label, $m);
    $n = array_map('intval', $m[1]);
    if (!$n) return substr(trim($label), 0, 30);
    return count($n) > 1 ? 'Q-' . min($n) . '..Q-' . max($n) : 'Q-' . $n[0];
}

$q = static fn(string $s): string => "'" . str_replace(["\\", "'"], ["\\\\", "''"], $s) . "'";
$num = static fn(float $f): string => rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.') ?: '0';

$schemes = $pdo->prepare('SELECT p.*, c.name AS class_name, s.slug, s.name AS subject_name FROM pairing_schemes p
    JOIN subjects s ON s.id = p.subject_id JOIN classes c ON c.id = p.class_id
    WHERE p.is_active = 1 AND p.session_year = ? ORDER BY c.sort_order, s.sort_order, s.id');
$schemes->execute([$year]);
$rowsSt = $pdo->prepare('SELECT * FROM pairing_scheme_rows WHERE scheme_id = ? ORDER BY sort_order, id');
$chSt = $pdo->prepare('SELECT number FROM chapters WHERE subject_id = ?');

$errors = []; $out = []; $summary = [];
foreach ($schemes->fetchAll() as $sc) {
    $key = $sc['class_name'] . '/' . $sc['slug'];
    if (in_array($sc['slug'], $tipsOnly, true)) continue;
    $rowsSt->execute([(int)$sc['id']]);
    $rows = $rowsSt->fetchAll();
    $chSt->execute([(int)$sc['subject_id']]);
    $known = array_map('intval', $chSt->fetchAll(PDO::FETCH_COLUMN));
    $mcqRows = count(array_filter($rows, fn($r) => pt_kind($r) === 'mcq'));
    $groups = []; $errs = []; $sort = 0;
    foreach ($rows as $r) {
        $kind = pt_kind($r);
        $label = pt_q_label((string)$r['question_label']);
        $where = "$key row {$r['id']} ({$r['question_label']})";
        $man = $manual[$key][$label] ?? null;
        if ($kind === 'mcq' || $kind === 'short') {
            if ($man) {
                $head = $man['head'] ?? null; $map = $man['map'];
            } else {
                $expect = ($kind === 'mcq' && $mcqRows === 1) ? (int)$sc['mcq_count'] : null;
                $p = pairing_rule_parse((string)$r['attempt_rule'], (string)$r['chapters_text'], $expect);
                $head = $p['head']; $map = $p['map'];
                if (!$map) { $errs[] = "$where: parse nahi hua — '{$r['attempt_rule']}'"; continue; }
            }
            $total = array_sum($map);
            if ($kind === 'mcq') {
                $attempt = $total;
                $each = $total > 0 ? (float)$r['marks'] / $total : 1.0;
            } else {
                if (!$head) { $errs[] = "$where: short head (N mein se M) nahi"; continue; }
                if ($head[0] !== $total) { $errs[] = "$where: short jod $total ≠ {$head[0]}"; continue; }
                $attempt = $head[1];
                $each = $attempt > 0 ? (float)$r['marks'] / $attempt : 0.0;
            }
            $items = [];
            foreach ($map as $ch => $n) $items[] = ['ch' => (int)$ch, 'n' => (int)$n];
            $groups[] = ['label' => $label, 'kind' => $kind, 'total' => $total, 'attempt' => $attempt, 'each' => $each, 'items' => $items, 'sort' => ++$sort];
        } elseif ($kind === 'long') {
            $p = $man ?: pt_parse_long((string)$r['attempt_rule'], (string)$r['question_label'], (float)$r['marks']);
            if (is_string($p)) { $errs[] = "$where: long — $p — '{$r['attempt_rule']}'"; continue; }
            [$total, $attempt, $parts, $qs] = $p;
            $each = $attempt > 0 ? (float)$r['marks'] / $attempt : 0.0;
            if (count($qs) !== $total) { $errs[] = "$where: long sawal " . count($qs) . " ≠ $total"; continue; }
            $items = [];
            foreach ($qs as $qq) {
                foreach ($qq['items'] as $it) {
                    $pm = 0.0;
                    if ($it['part'] !== '') {
                        if (!$parts) { $errs[] = "$where: {$qq['q']} parts hain magar (a)+(b) marks nahi"; continue 2; }
                        $pm = (float)$parts[$it['part']];
                    }
                    $items[] = ['q' => $qq['q'], 'part' => $it['part'], 'pm' => $pm, 'needs' => $it['needs']];
                }
            }
            if ($parts && abs($parts['a'] + $parts['b'] - $each) > 0.01) { $errs[] = "$where: (a)+(b) = " . ($parts['a'] + $parts['b']) . " ≠ sawal ke marks $each"; continue; }
            $groups[] = ['label' => $label, 'kind' => 'long', 'total' => $total, 'attempt' => $attempt, 'each' => $each, 'items' => $items, 'sort' => ++$sort];
        }
    }
    // Validation: MCQ jod = mcq_count, long ginti = long_total, chapters maujood
    $mcqSum = 0; $longSum = 0; $shortSum = 0;
    foreach ($groups as $g) {
        if ($g['kind'] === 'mcq') $mcqSum += $g['total'];
        if ($g['kind'] === 'short') $shortSum += $g['total'];
        if ($g['kind'] === 'long') $longSum += $g['total'];
        foreach ($g['items'] as $it) {
            $chs = isset($it['ch']) ? [$it['ch']] : pt_needs_chapters($it['needs']);
            foreach ($chs as $c) if (!in_array($c, $known, true)) $errs[] = "$key {$g['label']}: chapter $c chapters table mein nahi";
        }
    }
    if (!$errs && $mcqSum !== (int)$sc['mcq_count']) $errs[] = "$key: MCQ jod $mcqSum ≠ mcq_count {$sc['mcq_count']}";
    if (!$errs && $shortSum !== (int)$sc['short_total']) $errs[] = "$key: short sawal $shortSum ≠ short_total {$sc['short_total']}";
    if (!$errs && $longSum !== (int)$sc['long_total']) $errs[] = "$key: long sawal $longSum ≠ long_total {$sc['long_total']}";
    if ($errs) { array_push($errors, ...$errs); continue; }
    $out[$key] = ['class' => (string)$sc['class_name'], 'slug' => (string)$sc['slug'], 'name' => $sc['subject_name'], 'groups' => $groups];
    $summary[] = "$key: " . count($groups) . ' groups, ' . array_sum(array_map(fn($g) => count($g['items']), $groups)) . ' items';
}

if ($errors) {
    fwrite(STDERR, "Validation fail — SQL nahi likhi:\n  " . implode("\n  ", $errors) . "\n");
    exit(1);
}

$sql = [
    '-- Passing Tips seed (generated by database/tools/build-passing-tips.php — haath se edit na karo, tool dobara chalao).',
    '-- Source: pairing_scheme_rows (PECTAA pairing ' . $year . '). Pehle database/update-passing-tips.sql import karo.',
    '-- MariaDB, idempotent: groups ON DUPLICATE KEY UPDATE, items pehle DELETE phir INSERT. Subject classes.name + subjects.slug se.',
    '',
    'SET NAMES utf8mb4;',
    '',
];
foreach ($out as $key => $s) {
    $sub = 'SELECT s.id FROM subjects s JOIN classes c ON c.id = s.class_id WHERE c.name = ' . $q($s['class']) . ' AND s.slug = ' . $q($s['slug']);
    $grp = 'FROM passing_groups g JOIN subjects s ON s.id = g.subject_id JOIN classes c ON c.id = s.class_id WHERE c.name = '
        . $q($s['class']) . ' AND s.slug = ' . $q($s['slug']) . ' AND g.session_year = ' . $year;
    $sql[] = '-- ' . $key . ' (' . $s['name'] . ')';
    $labels = implode(', ', array_map(fn($g) => $q($g['label']), $s['groups']));
    $sql[] = 'DELETE g ' . $grp . ' AND g.q_label NOT IN (' . $labels . ');';
    foreach ($s['groups'] as $g) {
        $sql[] = 'INSERT INTO passing_groups (subject_id, session_year, q_label, kind, total_q, attempt_q, marks_each, sort_order) SELECT s.id, '
            . $year . ', ' . $q($g['label']) . ', ' . $q($g['kind']) . ', ' . $g['total'] . ', ' . $g['attempt'] . ', ' . $num($g['each']) . ', ' . $g['sort']
            . ' FROM subjects s JOIN classes c ON c.id = s.class_id WHERE c.name = ' . $q($s['class']) . ' AND s.slug = ' . $q($s['slug'])
            . ' ON DUPLICATE KEY UPDATE kind = VALUES(kind), total_q = VALUES(total_q), attempt_q = VALUES(attempt_q), marks_each = VALUES(marks_each), sort_order = VALUES(sort_order);';
    }
    $sql[] = 'DELETE i FROM passing_items i JOIN passing_groups g ON g.id = i.group_id JOIN subjects s ON s.id = g.subject_id JOIN classes c ON c.id = s.class_id WHERE c.name = '
        . $q($s['class']) . ' AND s.slug = ' . $q($s['slug']) . ' AND g.session_year = ' . $year . ';';
    foreach ($s['groups'] as $g) {
        $vals = [];
        foreach ($g['items'] as $i => $it) {
            $vals[] = $g['kind'] === 'long'
                ? 'SELECT NULL AS ch, 0 AS n, ' . $q($it['q']) . ' AS lq, ' . $q($it['part']) . ' AS pt, ' . $num($it['pm']) . ' AS pm, ' . $q($it['needs']) . ' AS nd, ' . ($i + 1) . ' AS so'
                : 'SELECT ' . $it['ch'] . ' AS ch, ' . $it['n'] . ' AS n, NULL AS lq, \'\' AS pt, 0 AS pm, NULL AS nd, ' . ($i + 1) . ' AS so';
        }
        $sql[] = 'INSERT INTO passing_items (group_id, chapter_number, q_count, long_q, part, part_marks, needs, sort_order) SELECT g.id, v.ch, v.n, v.lq, v.pt, v.pm, v.nd, v.so'
            . ' FROM passing_groups g JOIN subjects s ON s.id = g.subject_id JOIN classes c ON c.id = s.class_id JOIN (' . implode(' UNION ALL ', $vals) . ') v'
            . ' WHERE c.name = ' . $q($s['class']) . ' AND s.slug = ' . $q($s['slug']) . ' AND g.session_year = ' . $year . ' AND g.q_label = ' . $q($g['label']) . ';';
    }
    $sql[] = '';
}
echo implode("\n", $sql);
fwrite(STDERR, count($out) . " subjects seeded:\n  " . implode("\n  ", $summary) . "\n");
