<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/** Admin pairing schemes: table check, fetch scheme+rows, paste-rows parse. */

function pairing_schemes_table_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try {
        $pdo->query('SELECT 1 FROM pairing_schemes LIMIT 1');
        $pdo->query('SELECT 1 FROM pairing_scheme_rows LIMIT 1');
        return true;
    } catch (Throwable $ex) {
        return false;
    }
}

/** Current session year settings se (pro_valid_until), warna agla saal. */
function pairing_session_year(): int {
    $validUntil = setting('pro_valid_until', '');
    if (preg_match('/(20\d{2})/', $validUntil, $m)) return (int)$m[1];
    return (int)date('Y') + 1;
}

/**
 * Subject ki active admin scheme + rows, ya null (table na ho / scheme
 * enter na ho / inactive ho to null — public page estimated fallback dikhata hai).
 * Session year match ko tarjeeh, warna sab se latest active scheme.
 */
function pairing_admin_scheme(?PDO $pdo, int $subjectId): ?array {
    if (!$pdo || $subjectId <= 0 || !pairing_schemes_table_ready($pdo)) return null;
    try {
        $st = $pdo->prepare(
            'SELECT * FROM pairing_schemes
             WHERE subject_id = ? AND is_active = 1
             ORDER BY (session_year = ?) DESC, session_year DESC, id DESC
             LIMIT 1'
        );
        $st->execute([$subjectId, pairing_session_year()]);
        $scheme = $st->fetch();
        if (!$scheme) return null;
        $st = $pdo->prepare(
            'SELECT * FROM pairing_scheme_rows WHERE scheme_id = ? ORDER BY sort_order, id'
        );
        $st->execute([(int)$scheme['id']]);
        $scheme['rows'] = $st->fetchAll();
        if (!$scheme['rows']) return null;
        return $scheme;
    } catch (Throwable $ex) {
        return null;
    }
}

/** Marks display: 12.0 -> "12", 2.5 -> "2.5". */
function pairing_marks_label($marks): string {
    $m = (float)$marks;
    return rtrim(rtrim(number_format($m, 1, '.', ''), '0'), '.');
}

/**
 * Paste-rows import parse: ek line = ek row
 *   section|question_label|chapters|attempt_rule|marks
 * Khaali lines aur # se shuru lines skip. Ghalat line par error string.
 * Returns ['rows' => [...], 'error' => ?string]
 */
function pairing_parse_paste_rows(string $text): array {
    $rows = [];
    $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
    foreach ($lines as $i => $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) < 3 || count($parts) > 5) {
            return ['rows' => [], 'error' => 'Paste line ' . ($i + 1) . ' theek nahi: section|label|chapters|attempt|marks likho.'];
        }
        [$section, $label, $chapters] = $parts;
        $attempt = $parts[3] ?? '';
        $marksRaw = $parts[4] ?? '0';
        if ($section === '' || $label === '') {
            return ['rows' => [], 'error' => 'Paste line ' . ($i + 1) . ': section aur question label lazmi hai.'];
        }
        if (!is_numeric($marksRaw) || (float)$marksRaw < 0 || (float)$marksRaw > 1000) {
            return ['rows' => [], 'error' => 'Paste line ' . ($i + 1) . ': marks number likho.'];
        }
        $rows[] = [
            'section' => mb_substr($section, 0, 80),
            'question_label' => mb_substr($label, 0, 80),
            'chapters_text' => mb_substr($chapters, 0, 255),
            'attempt_rule' => mb_substr($attempt, 0, 160),
            'marks' => (float)$marksRaw,
        ];
    }
    if (!$rows) return ['rows' => [], 'error' => 'Paste mein koi row nahi mili.'];
    return ['rows' => $rows, 'error' => null];
}

/** Admin rows ko sections mein group karo (order barkarar). */
function pairing_group_rows(array $rows): array {
    $groups = [];
    foreach ($rows as $row) {
        $section = trim((string)($row['section'] ?? '')) ?: 'Questions';
        $groups[$section][] = $row;
    }
    return $groups;
}

/** Row ki qisam: mcq | short | long | other (label/section ke alfaaz se). */
function pairing_row_kind(array $row): string {
    $label = (string)($row['question_label'] ?? '');
    $section = (string)($row['section'] ?? '');
    if (stripos($label, 'mcq') !== false) return 'mcq';
    if (stripos($label, 'short') !== false || stripos($section, 'short') !== false) return 'short';
    if (preg_match('/detailed|long/i', $label . ' ' . $section)) return 'long';
    return 'other';
}

/** "1, 2, 5-7" jaisi numeric list -> [1,2,5,6,7]; koi ghair-number ho to null. */
function pairing_num_list(string $text): ?array {
    $text = trim(preg_replace('/\b(?:Ch|Chapters?|Units?|Baab)\b\.?/i', '', $text));
    $text = preg_replace('/\s+(?:aur|and|&)\s+/i', ',', $text);
    if ($text === '') return null;
    $out = [];
    foreach (preg_split('/\s*,\s*/', $text) as $part) {
        if (preg_match('/^(\d+)\s*-\s*(\d+)$/', $part, $m) && (int)$m[1] <= (int)$m[2] && (int)$m[2] - (int)$m[1] < 60) {
            for ($i = (int)$m[1]; $i <= (int)$m[2]; $i++) $out[] = $i;
        } elseif (preg_match('/^\d+$/', $part)) {
            $out[] = (int)$part;
        } else {
            return null;
        }
    }
    return $out ?: null;
}

/**
 * Attempt rule ka text chapter-wise ginti mein: "8 mein se 5 karo · Ch 1: 3 · 2: 2" ya
 * "Ch 3, 4, 6 se 2-2 · baqi se 1-1". Returns ['head' => [total, attempt]|null,
 * 'map' => [chapter => count]|null, 'unit' => 'Ch'|'Unit'|'Baab']. Koi hissa samajh na aaye ya
 * jor (head ka total / $expect) na mile to map = null — view asal text dikhata hai, andaza nahi.
 */
function pairing_rule_parse(string $rule, string $chaptersText, ?int $expect = null): array {
    $out = ['head' => null, 'map' => null, 'unit' => 'Ch'];
    $clean = trim(preg_replace('/\([^)]*\)/', '', $rule));
    if ($clean === '') return $out;
    $rowCh = pairing_num_list($chaptersText) ?? [];
    $explicit = []; $har = null; $baqi = null; $ok = true; $unit = null;
    $segs = [];
    foreach (preg_split('/\s*·\s*/u', $clean) as $seg) {
        foreach (preg_split('/\s*,\s*(?=(?:baqi|har|ch|units?|baab)\b)/i', $seg) as $s) if (trim($s) !== '') $segs[] = trim($s);
    }
    foreach ($segs as $seg) {
        if (preg_match('/^(\d+)\s+mein\s+se\s+(\d+)(?:\s+karo)?$/i', $seg, $m)) { $out['head'] = [(int)$m[1], (int)$m[2]]; continue; }
        if (preg_match('/^har\s+(chapter|unit|baab)\s+se\s+(\d+)(?:-\d+)?(?:\s+MCQs?)?$/i', $seg, $m)) {
            $har = (int)$m[2];
            if (!$unit && strtolower($m[1]) !== 'chapter') $unit = ucfirst(strtolower($m[1]));
            continue;
        }
        if (preg_match('/^har\s+sawal\s+\d+(?:\s+marks?)?$/i', $seg)) continue; // marks ki baat, ginti nahi
        if (preg_match('/^baqi(?:\s+har\s+(?:chapter|unit|baab))?\s+se\s+(\d+)(?:-\d+)?$/i', $seg, $m)) { $baqi = (int)$m[1]; continue; }
        if (preg_match('/^((?:Ch|Chapters?|Units?|Baab)\b)?\s*(.+?)\s*(?:\bse|:)\s*(\d+)(?:-(\d+))?(?:\s+MCQs?)?$/iu', $seg, $m)) {
            $list = pairing_num_list($m[2]);
            if ($list === null || (isset($m[4]) && $m[4] !== '' && $m[4] !== $m[3])) { $ok = false; break; }
            if (!empty($m[1])) {
                $p = strtolower($m[1]);
                $unit = str_starts_with($p, 'unit') ? 'Unit' : (str_starts_with($p, 'baab') ? 'Baab' : 'Ch');
            }
            foreach ($list as $c) $explicit[$c] = (int)$m[3];
            continue;
        }
        $ok = false; break;
    }
    if ($unit) $out['unit'] = $unit;
    if (!$ok || ($har === null && $baqi === null && !$explicit)) return $out;
    if (($har !== null || $baqi !== null) && !$rowCh) return $out;
    $map = [];
    if ($har !== null) foreach ($rowCh as $c) $map[$c] = $har;
    foreach ($explicit as $c => $n) $map[$c] = $n;
    if ($baqi !== null) foreach ($rowCh as $c) if (!isset($explicit[$c])) $map[$c] = $baqi;
    ksort($map);
    $sum = array_sum($map);
    if ($out['head'] && $sum !== $out['head'][0]) return $out;
    if ($expect !== null && $expect > 0 && $sum !== $expect) return $out;
    $out['map'] = $map;
    return $out;
}

/** "2 hours (Objective 15 min + Subjective 1:45)" -> ['2 hours', '15 min', '1:45']. */
function pairing_duration_parts(string $duration): array {
    $duration = trim($duration);
    if (preg_match('/^(.*?)\s*\(\s*(?:Objective|MCQs?)\s+(.+?)\s*\+\s*Subjective\s+(.+?)\s*\)\s*$/i', $duration, $m)) {
        return [trim($m[1]), trim($m[2]), trim($m[3])];
    }
    return [$duration, '', ''];
}

/** Structured fields se calculated total: MCQ marks + short attempt*each + long attempt*each. */
function pairing_calculated_total(array $scheme): float {
    return (float)($scheme['mcq_marks'] ?? 0)
        + (int)($scheme['short_attempt'] ?? 0) * (float)($scheme['short_marks_each'] ?? 0)
        + (int)($scheme['long_attempt'] ?? 0) * (float)($scheme['long_marks_each'] ?? 0);
}

/** Viewer (waqax #21) ki MCQ / short / long rows: chapter-wise table jab rule saaf parse ho, warna asal text. */
function pairing_render_viewer_rows(array $scheme): void {
    $mcqRows = 0;
    foreach ($scheme['rows'] as $row) if (pairing_row_kind($row) === 'mcq') $mcqRows++;
    foreach (pairing_group_rows($scheme['rows']) as $section => $rows) {
        $sectionMarks = 0.0;
        foreach ($rows as $row) $sectionMarks += (float)$row['marks'];
        echo '<section class="pairing-section">';
        echo '<div class="pairing-section-head"><h3>' . e($section) . '</h3>'
           . ($sectionMarks > 0 ? '<span class="pairing-marks-badge">' . e(pairing_marks_label($sectionMarks)) . ' marks</span>' : '')
           . '</div><div class="pairing-q-grid">';
        foreach ($rows as $row) {
            $kind = pairing_row_kind($row);
            $marks = (float)$row['marks'];
            $expect = ($kind === 'mcq' && $mcqRows === 1) ? (int)($scheme['mcq_count'] ?? 0) : null;
            $parsed = in_array($kind, ['mcq', 'short'], true)
                ? pairing_rule_parse((string)$row['attempt_rule'], (string)$row['chapters_text'], $expect)
                : ['head' => null, 'map' => null, 'unit' => 'Ch'];
            $map = $parsed['map']; $unit = $parsed['unit'];
            echo '<article class="pairing-q-card pv-' . $kind . ($kind === 'mcq' && $map ? ' pv-wide' : '') . '">';
            echo '<div class="pairing-q-top"><span class="pairing-q-label">' . e($row['question_label']) . '</span>'
               . ($marks > 0 ? '<span class="pairing-marks-badge">' . e(pairing_marks_label($marks)) . ' marks</span>' : '')
               . '</div>';
            if ($map && $kind === 'mcq') {
                // 3 column pairs (Ch | MCQs), upar se neeche
                $pairs = []; foreach ($map as $c => $n) $pairs[] = [$c, $n];
                $perCol = (int)ceil(count($pairs) / 3);
                echo '<table class="pv-mcq-table"><thead><tr>';
                for ($k = 0; $k < 3; $k++) echo '<th>' . e($unit) . '</th><th>MCQs</th>';
                echo '</tr></thead><tbody>';
                for ($r = 0; $r < $perCol; $r++) {
                    echo '<tr>';
                    for ($k = 0; $k < 3; $k++) {
                        $p = $pairs[$k * $perCol + $r] ?? null;
                        echo $p ? '<td>' . (int)$p[0] . '</td><td><b>' . (int)$p[1] . '</b></td>' : '<td></td><td></td>';
                    }
                    echo '</tr>';
                }
                echo '</tbody></table>';
                echo '<p class="pv-foot"><span>Total MCQs from ' . count($map) . ' ' . ($unit === 'Ch' ? 'chapter' : strtolower($unit)) . (count($map) === 1 ? '' : 's')
                   . ' = <b>' . array_sum($map) . '</b></span></p>';
            } elseif ($map && $kind === 'short') {
                echo '<table class="pv-sq-table"><thead><tr><th>' . e($unit) . '</th><th>S.Q</th></tr></thead><tbody>';
                foreach ($map as $c => $n) echo '<tr><td>' . (int)$c . '</td><td><b>' . (int)$n . '</b></td></tr>';
                echo '</tbody></table>';
            } else {
                $chapters = trim((string)$row['chapters_text']);
                if ($chapters !== '') {
                    $chips = preg_split('/\s*,\s*|\s+and\s+/i', $chapters, -1, PREG_SPLIT_NO_EMPTY) ?: [$chapters];
                    echo '<div class="pairing-chips"><small>Chapters</small>';
                    foreach ($chips as $chip) echo '<span class="pairing-chip">' . e(trim($chip)) . '</span>';
                    echo '</div>';
                }
                if (trim((string)$row['attempt_rule']) !== '') echo '<p class="pairing-attempt">' . e($row['attempt_rule']) . '</p>';
            }
            if ($kind === 'short' && $parsed['head']) {
                [$tot, $att] = $parsed['head'];
                echo '<p class="pv-foot"><span>Attempt any <b>' . $att . '</b> out of <b>' . $tot . '</b></span>';
                if ($att > 0 && $marks > 0) echo '<span class="pv-calc">' . $att . ' &times; ' . e(pairing_marks_label($marks / $att)) . ' = ' . e(pairing_marks_label($marks)) . '</span>';
                echo '</p>';
            }
            echo '</article>';
        }
        echo '</div></section>';
    }
}
