<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Punjab ke 9 BISE boards — ek hi jagah se saari site ko milte hain.
 * Asal data `boards` table mein hai (Admin > Boards se add/edit/delete);
 * database/update-boards-2026-12-21.sql import honay se pehle neeche wali
 * default list chalti hai taake site toote na.
 */

function boards_default(): array {
    return [
        ['id' => 0, 'name' => 'Bahawalpur', 'slug' => 'bahawalpur', 'code' => 'BISE BWP', 'sort_order' => 1, 'is_active' => 1],
        ['id' => 0, 'name' => 'D.G. Khan',  'slug' => 'dg-khan',    'code' => 'BISE DGK', 'sort_order' => 2, 'is_active' => 1],
        ['id' => 0, 'name' => 'Faisalabad', 'slug' => 'faisalabad', 'code' => 'BISE FSD', 'sort_order' => 3, 'is_active' => 1],
        ['id' => 0, 'name' => 'Gujranwala', 'slug' => 'gujranwala', 'code' => 'BISE GRW', 'sort_order' => 4, 'is_active' => 1],
        ['id' => 0, 'name' => 'Lahore',     'slug' => 'lahore',     'code' => 'BISE LHR', 'sort_order' => 5, 'is_active' => 1],
        ['id' => 0, 'name' => 'Multan',     'slug' => 'multan',     'code' => 'BISE MUL', 'sort_order' => 6, 'is_active' => 1],
        ['id' => 0, 'name' => 'Rawalpindi', 'slug' => 'rawalpindi', 'code' => 'BISE RWP', 'sort_order' => 7, 'is_active' => 1],
        ['id' => 0, 'name' => 'Sahiwal',    'slug' => 'sahiwal',    'code' => 'BISE SWL', 'sort_order' => 8, 'is_active' => 1],
        ['id' => 0, 'name' => 'Sargodha',   'slug' => 'sargodha',   'code' => 'BISE SGD', 'sort_order' => 9, 'is_active' => 1],
    ];
}

function boards_table_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try { $pdo->query('SELECT 1 FROM boards LIMIT 1'); return true; }
    catch (Throwable $ex) { return false; }
}

/** users.board_id column import ho chuka? Na ho to profile/register purana chalta rahe. */
function user_board_column_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try { $pdo->query('SELECT board_id FROM users LIMIT 1'); return $ready = true; }
    catch (Throwable $ex) { return $ready = false; }
}

/** Saaray boards (active sirf, ya admin ke liye sab). Table na ho/khaali ho to default 9. */
function boards_list(?PDO $pdo = null, bool $activeOnly = true): array {
    static $cache = [];
    $key = $activeOnly ? 'active' : 'all';
    if (isset($cache[$key])) return $cache[$key];
    $pdo = $pdo ?: db();
    if ($pdo) {
        try {
            $sql = 'SELECT id, name, slug, code, sort_order, is_active FROM boards'
                 . ($activeOnly ? ' WHERE is_active = 1' : '')
                 . ' ORDER BY sort_order, name';
            $rows = $pdo->query($sql)->fetchAll();
            if ($rows) return $cache[$key] = $rows;
        } catch (Throwable $ex) { /* table abhi import nahi hui — default list */ }
    }
    return $cache[$key] = boards_default();
}

function board_names(?PDO $pdo = null): array {
    return array_map(static fn($b) => (string)$b['name'], boards_list($pdo));
}

/** Purani / mukhtalif likhai ko asal board naam par lao ('DG Khan', 'BISE Lahore', 'Lahore Board'). */
function board_canonical_name($raw, ?PDO $pdo = null): string {
    if (!is_string($raw)) return '';
    $v = trim(preg_replace('/\s+/', ' ', $raw));
    if ($v === '') return '';
    $v = preg_replace('/^BISE\s+/i', '', $v);
    $v = preg_replace('/\s+Board$/i', '', $v);
    $aliases = ['dg khan' => 'D.G. Khan', 'd.g.khan' => 'D.G. Khan', 'dera ghazi khan' => 'D.G. Khan'];
    $low = strtolower($v);
    if (isset($aliases[$low])) $v = $aliases[$low];
    foreach (boards_list($pdo, false) as $b) {
        if (strtolower((string)$b['name']) === strtolower($v) || (string)$b['slug'] === strtolower($v)) {
            return (string)$b['name'];
        }
    }
    return '';
}

function board_code_for(string $board, ?PDO $pdo = null): string {
    $name = board_canonical_name($board, $pdo);
    foreach (boards_list($pdo, false) as $b) {
        if ((string)$b['name'] === $name) return (string)($b['code'] ?? '') !== '' ? (string)$b['code'] : $name;
    }
    return $board;
}

/** Form se aaya board_id validate karo: active board ho to id, warna null (not set). */
function board_valid_id($raw, ?PDO $pdo = null): ?int {
    $id = (int)$raw;
    if ($id <= 0) return null;
    foreach (boards_list($pdo) as $b) {
        if ((int)$b['id'] === $id) return $id;
    }
    return null;
}

/** User ka board naam (profile/dashboard dikhane ke liye), na set ho to ''. */
function user_board_name(?array $user, ?PDO $pdo = null): string {
    $id = (int)($user['board_id'] ?? 0);
    if ($id <= 0) return '';
    foreach (boards_list($pdo, false) as $b) {
        if ((int)$b['id'] === $id) return (string)$b['name'];
    }
    return '';
}
