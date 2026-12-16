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

/** Structured fields se calculated total: MCQ marks + short attempt*each + long attempt*each. */
function pairing_calculated_total(array $scheme): float {
    return (float)($scheme['mcq_marks'] ?? 0)
        + (int)($scheme['short_attempt'] ?? 0) * (float)($scheme['short_marks_each'] ?? 0)
        + (int)($scheme['long_attempt'] ?? 0) * (float)($scheme['long_marks_each'] ?? 0);
}
