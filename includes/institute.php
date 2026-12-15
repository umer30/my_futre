<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Institute Plan helpers (Monetization Phase 1).
 * Tables: institutes / institute_members / institute_leads
 * (database/update-institute-plan.sql).
 *
 * RULE: teacher_limit sirf teachers ke liye hai — owner count nahi hota.
 * Har function missing-table par gracefully behave karta hai taake SQL
 * import se pehle bhi site na toote.
 */

function institute_tables_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->query('SELECT 1 FROM institutes LIMIT 1');
        $pdo->query('SELECT 1 FROM institute_members LIMIT 1');
        $pdo->query('SELECT 1 FROM institute_leads LIMIT 1');
        return $ready = true;
    } catch (Throwable $ex) {
        return $ready = false;
    }
}

function institute_setup_notice(): string {
    return '<div class="alert">Institute Plan abhi setup nahi hua. '
        . 'phpMyAdmin mein apni database select karke <b>database/update-institute-plan.sql</b> import karo, phir ye page refresh karo.</div>';
}

/** Plan ki maloomat settings se. $plan = 'institute' | 'institute_plus'. */
function institute_plan_info(string $plan): array {
    if ($plan === 'institute_plus') {
        return [
            'key' => 'institute_plus',
            'label' => 'Institute Plus',
            'price_early' => (int)setting('institute_plus_price_early', '15000'),
            'price' => (int)setting('institute_plus_price', '25000'),
            'teacher_limit' => max(1, (int)setting('institute_plus_teacher_limit', '15')),
        ];
    }
    return [
        'key' => 'institute',
        'label' => 'Institute Plan',
        'price_early' => (int)setting('institute_price_early', '7500'),
        'price' => (int)setting('institute_price', '12000'),
        'teacher_limit' => max(1, (int)setting('institute_teacher_limit', '5')),
    ];
}

/** Checkout par lagne wali price: early-bird price agar set hai, warna regular. */
function institute_plan_price(string $plan): int {
    $info = institute_plan_info($plan);
    return $info['price_early'] > 0 ? $info['price_early'] : $info['price'];
}

/** 8 characters ka random join code (confusing characters 0/O/1/I nahi). */
function institute_generate_join_code(PDO $pdo): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 20; $try++) {
        $code = '';
        for ($i = 0; $i < 8; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $st = $pdo->prepare('SELECT COUNT(*) FROM institutes WHERE join_code = ?');
        $st->execute([$code]);
        if ((int)$st->fetchColumn() === 0) return $code;
    }
    return strtoupper(bin2hex(random_bytes(4)));
}

function institute_normalize_code(string $code): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($code)) ?? '');
}

/** Institute join_code se lao (koi bhi status). */
function institute_by_code(PDO $pdo, string $code): ?array {
    $st = $pdo->prepare('SELECT * FROM institutes WHERE join_code = ?');
    $st->execute([institute_normalize_code($code)]);
    $row = $st->fetch();
    return $row ?: null;
}

function institute_is_active(array $inst): bool {
    if (($inst['status'] ?? '') !== 'active') return false;
    if (!empty($inst['expires_at']) && strtotime($inst['expires_at']) <= time()) return false;
    if (!empty($inst['starts_at']) && strtotime($inst['starts_at']) > time()) return false;
    return true;
}

/** Teachers ki tadaad (owner count nahi hota). */
function institute_teacher_count(PDO $pdo, int $instituteId): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM institute_members WHERE institute_id = ? AND role = 'teacher'");
    $st->execute([$instituteId]);
    return (int)$st->fetchColumn();
}

/** User ki membership (institute row + member role), agar hai. */
function institute_membership(?array $user): ?array {
    if (!$user) return null;
    $pdo = db();
    if (!institute_tables_ready($pdo)) return null;
    try {
        $st = $pdo->prepare(
            'SELECT i.*, m.role AS member_role, m.joined_at
             FROM institute_members m JOIN institutes i ON i.id = m.institute_id
             WHERE m.user_id = ? ORDER BY m.id ASC LIMIT 1'
        );
        $st->execute([(int)$user['id']]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $ex) {
        return null;
    }
}

/**
 * Join code se institute join karo (logged-in user).
 * Returns institute row ya null + $error (Roman Urdu).
 */
function institute_join_by_code(PDO $pdo, array $user, string $code, ?string &$error): ?array {
    $error = null;
    if (!institute_tables_ready($pdo)) { $error = 'Institute Plan abhi setup nahi hua, admin se rabta karo.'; return null; }
    $code = institute_normalize_code($code);
    if ($code === '') { $error = 'Institute code likho.'; return null; }
    $inst = institute_by_code($pdo, $code);
    if (!$inst) { $error = 'Ye institute code ghalat hai. Academy se sahi code confirm karo.'; return null; }
    if (!institute_is_active($inst)) { $error = 'Ye institute plan abhi active nahi hai ya expire ho gaya hai. Academy admin se rabta karo.'; return null; }
    if ((int)$inst['owner_user_id'] === (int)$user['id']) { $error = 'Aap khud is institute ke owner hain, join karne ki zaroorat nahi.'; return null; }

    $st = $pdo->prepare('SELECT COUNT(*) FROM institute_members WHERE institute_id = ? AND user_id = ?');
    $st->execute([(int)$inst['id'], (int)$user['id']]);
    if ((int)$st->fetchColumn() > 0) { $error = 'Aap pehle se is institute ke member hain.'; return null; }

    // Ek user ek waqt mein ek hi institute ka teacher ho sakta hai (saaf rule).
    $st = $pdo->prepare("SELECT COUNT(*) FROM institute_members WHERE user_id = ? AND role = 'teacher'");
    $st->execute([(int)$user['id']]);
    if ((int)$st->fetchColumn() > 0) { $error = 'Aap pehle se kisi institute ke member hain. Pehle admin se woh membership khatam karwao.'; return null; }

    if (institute_teacher_count($pdo, (int)$inst['id']) >= (int)$inst['teacher_limit']) {
        $error = 'Is institute ki teacher limit poori ho gayi hai (' . (int)$inst['teacher_limit'] . ' teachers). Academy owner se kaho plan upgrade kare.';
        return null;
    }
    try {
        $st = $pdo->prepare("INSERT INTO institute_members (institute_id, user_id, role) VALUES (?, ?, 'teacher')");
        $st->execute([(int)$inst['id'], (int)$user['id']]);
    } catch (PDOException $ex) {
        $error = 'Join nahi ho saka, dobara try karo.';
        return null;
    }
    return $inst;
}

/** Signup se pehle code check karo (account banane se pehle error dene ke liye). */
function institute_code_precheck(PDO $pdo, string $code, ?string &$error): bool {
    $error = null;
    if (!institute_tables_ready($pdo)) { $error = 'Institute code abhi check nahi ho sakta, code khaali chhod kar signup karo aur baad mein dashboard se join kar lena.'; return false; }
    $inst = institute_by_code($pdo, $code);
    if (!$inst) { $error = 'Ye institute code ghalat hai. Sahi code likho ya khaali chhod do.'; return false; }
    if (!institute_is_active($inst)) { $error = 'Ye institute plan abhi active nahi hai ya expire ho gaya hai.'; return false; }
    if (institute_teacher_count($pdo, (int)$inst['id']) >= (int)$inst['teacher_limit']) {
        $error = 'Is institute ki teacher limit poori ho gayi hai. Academy owner se rabta karo.';
        return false;
    }
    return true;
}

/**
 * Institute banao ya existing owner wale ko activate/update karo.
 * Payment approve aur admin create dono yahi use karte hain.
 * Returns institute id.
 */
function institute_create_or_activate(PDO $pdo, int $ownerUserId, string $name, string $plan, ?string $city, ?string $phone, string $expiry, string $status = 'active'): int {
    $info = institute_plan_info($plan);
    $st = $pdo->prepare('SELECT * FROM institutes WHERE owner_user_id = ? ORDER BY id ASC LIMIT 1');
    $st->execute([$ownerUserId]);
    $existing = $st->fetch();
    if ($existing) {
        $st = $pdo->prepare(
            'UPDATE institutes SET name = ?, plan = ?, teacher_limit = ?, status = ?,
             city = COALESCE(?, city), phone = COALESCE(?, phone),
             starts_at = COALESCE(starts_at, NOW()), expires_at = ? WHERE id = ?'
        );
        $st->execute([$name, $info['key'], $info['teacher_limit'], $status, $city, $phone, $expiry, (int)$existing['id']]);
        $instituteId = (int)$existing['id'];
    } else {
        $st = $pdo->prepare(
            'INSERT INTO institutes (name, owner_user_id, city, phone, plan, teacher_limit, join_code, status, starts_at, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)'
        );
        $st->execute([$name, $ownerUserId, $city, $phone, $info['key'], $info['teacher_limit'],
                      institute_generate_join_code($pdo), $status, $expiry]);
        $instituteId = (int)$pdo->lastInsertId();
    }
    $st = $pdo->prepare("INSERT IGNORE INTO institute_members (institute_id, user_id, role) VALUES (?, ?, 'owner')");
    $st->execute([$instituteId, $ownerUserId]);
    return $instituteId;
}
