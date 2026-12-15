<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Teacher Referral helpers (Monetization Phase 2).
 * Tables: referrals / referral_payouts + users.referral_code / referred_by
 * (database/update-referral.sql).
 *
 * RULES:
 * - Har user ka ek referral_code; link register.php?ref=CODE.
 * - Ek user zindagi mein sirf ek dafa referred ho sakta hai (UNIQUE referred_user_id).
 * - Khud ko refer nahi kar sakte.
 * - Reward sirf referred user ki PEHLI approved payment par (koi bhi plan,
 *   institute samet). Doosri payment / dobara approve par doosra reward nahi.
 * - Available balance = rewarded commission - (requested + paid payouts).
 *   Payout request balance reserve karti hai, admin reject = release.
 * - Refund par reward cancel hota hai agar woh abhi payout mein reserve/paid
 *   nahi hua; warna reward rehta hai aur admin ko warning milti hai.
 * Har function missing-table par gracefully behave karta hai taake SQL
 * import se pehle bhi site (khaas taur par payments) na toote.
 */

function referral_tables_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->query('SELECT referral_code, referred_by FROM users LIMIT 1');
        $pdo->query('SELECT 1 FROM referrals LIMIT 1');
        $pdo->query('SELECT 1 FROM referral_payouts LIMIT 1');
        return $ready = true;
    } catch (Throwable $ex) {
        return $ready = false;
    }
}

function referral_setup_notice(): string {
    return '<div class="alert">Referral system abhi setup nahi hua. '
        . 'phpMyAdmin mein apni database select karke <b>database/update-referral.sql</b> import karo, phir ye page refresh karo.</div>';
}

function referral_normalize_code(string $code): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($code)) ?? '');
}

function referral_commission_percent(): float {
    $p = (float)setting('referral_commission_percent', '20');
    return max(0.0, min(100.0, $p));
}

function referral_min_withdraw(): float {
    return max(0.0, (float)setting('referral_min_withdraw', '500'));
}

/** 8 characters ka random code (confusing characters 0/O/1/I nahi). */
function referral_generate_code(PDO $pdo): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 20; $try++) {
        $code = '';
        for ($i = 0; $i < 8; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE referral_code = ?');
        $st->execute([$code]);
        if ((int)$st->fetchColumn() === 0) return $code;
    }
    return strtoupper(bin2hex(random_bytes(4)));
}

/**
 * User ka referral code lao, na ho to bana kar save karo (lazy generation).
 * Existing users ko SQL backfill se code mil chuka hota hai; ye un ke liye
 * hai jin ka code kisi wajah se NULL reh gaya. Tables na hon to null.
 */
function referral_ensure_code(?PDO $pdo, array $user): ?string {
    if (!$pdo || empty($user['id'])) return null;
    if (!empty($user['referral_code'])) return (string)$user['referral_code'];
    if (!referral_tables_ready($pdo)) return null;
    try {
        $st = $pdo->prepare('SELECT referral_code FROM users WHERE id = ?');
        $st->execute([(int)$user['id']]);
        $code = $st->fetchColumn();
        if ($code) return (string)$code;
        for ($try = 0; $try < 5; $try++) {
            $code = referral_generate_code($pdo);
            try {
                $st = $pdo->prepare('UPDATE users SET referral_code = ? WHERE id = ? AND referral_code IS NULL');
                $st->execute([$code, (int)$user['id']]);
                if ($st->rowCount() > 0) return $code;
                // Kisi aur request ne pehle bana diya — wahi lao.
                $st = $pdo->prepare('SELECT referral_code FROM users WHERE id = ?');
                $st->execute([(int)$user['id']]);
                $existing = $st->fetchColumn();
                if ($existing) return (string)$existing;
            } catch (PDOException $ex) {
                // Unique collision — naya code try karo.
            }
        }
    } catch (Throwable $ex) {
        return null;
    }
    return null;
}

/** Referral code se user lao (sirf id/name/email — privacy ke liye zyada nahi). */
function referral_user_by_code(?PDO $pdo, string $code): ?array {
    if (!$pdo || !referral_tables_ready($pdo)) return null;
    $code = referral_normalize_code($code);
    if ($code === '') return null;
    try {
        $st = $pdo->prepare('SELECT id, name, email FROM users WHERE referral_code = ?');
        $st->execute([$code]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $ex) {
        return null;
    }
}

/** Poora referral link (subfolder /my_futre/ samet sahi banta hai). */
function referral_link_url(string $code): string {
    $path = 'register.php?ref=' . urlencode($code);
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '') return $path;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    // Admin pages se call ho to ek level upar jao.
    if (str_ends_with($dir, '/admin')) $dir = substr($dir, 0, -6);
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/' . $path;
}

/**
 * Signup ke baad referral attach karo. Ghalat code par signup nahi rukta —
 * sirf $note mein wajah aati hai. Ek user sirf ek dafa referred ho sakta hai.
 */
function referral_attach(?PDO $pdo, int $newUserId, string $code, ?string &$note = null): bool {
    $note = null;
    if (!$pdo) return false;
    $code = referral_normalize_code($code);
    if ($code === '') return false;
    if (!referral_tables_ready($pdo)) {
        $note = 'Referral system abhi setup nahi, is liye referral code apply nahi hua.';
        return false;
    }
    try {
        $referrer = referral_user_by_code($pdo, $code);
        if (!$referrer) {
            $note = 'Referral code ghalat tha, is liye apply nahi hua. Account ban gaya hai.';
            return false;
        }
        if ((int)$referrer['id'] === $newUserId) {
            $note = 'Khud ko refer nahi kar sakte.';
            return false;
        }
        $st = $pdo->prepare('SELECT referred_by FROM users WHERE id = ?');
        $st->execute([$newUserId]);
        if ($st->fetchColumn()) {
            $note = 'Aap pehle hi kisi ke referral se registered hain.';
            return false;
        }
        $st = $pdo->prepare("INSERT INTO referrals (referrer_id, referred_user_id, status) VALUES (?, ?, 'pending')");
        $st->execute([(int)$referrer['id'], $newUserId]);
        $st = $pdo->prepare('UPDATE users SET referred_by = ? WHERE id = ? AND referred_by IS NULL');
        $st->execute([(int)$referrer['id'], $newUserId]);
        return true;
    } catch (Throwable $ex) {
        $note = 'Referral code apply nahi ho saka. Account ban gaya hai.';
        return false;
    }
}

/**
 * User ke referral stats. Balance hamesha >= 0.
 * earned = rewarded commission; reserved = requested + paid payouts.
 */
function referral_stats(?PDO $pdo, int $userId): array {
    $stats = ['signups' => 0, 'pending' => 0, 'paid_count' => 0,
              'earned' => 0.0, 'reserved' => 0.0, 'available' => 0.0];
    if (!$pdo || !referral_tables_ready($pdo)) return $stats;
    try {
        $st = $pdo->prepare(
            "SELECT COUNT(*) AS signups,
                    SUM(status = 'pending') AS pending,
                    SUM(status = 'rewarded') AS paid_count,
                    COALESCE(SUM(CASE WHEN status = 'rewarded' THEN reward_amount ELSE 0 END), 0) AS earned
             FROM referrals WHERE referrer_id = ?"
        );
        $st->execute([$userId]);
        $row = $st->fetch() ?: [];
        $stats['signups'] = (int)($row['signups'] ?? 0);
        $stats['pending'] = (int)($row['pending'] ?? 0);
        $stats['paid_count'] = (int)($row['paid_count'] ?? 0);
        $stats['earned'] = round((float)($row['earned'] ?? 0), 2);

        $st = $pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) FROM referral_payouts
             WHERE user_id = ? AND status IN ('requested','paid')"
        );
        $st->execute([$userId]);
        $stats['reserved'] = round((float)$st->fetchColumn(), 2);
        $stats['available'] = max(0.0, round($stats['earned'] - $stats['reserved'], 2));
    } catch (Throwable $ex) {
        // Stats fail hon to zero — page nahi tootna chahiye.
    }
    return $stats;
}

/**
 * Payment approve honay par reward do — sirf referred user ki PEHLI
 * approved payment par. Admin payments transaction ke andar call hota hai.
 * Return: ['amount' => commission, 'referrer_id' => id] ya null.
 */
function referral_reward_for_payment(PDO $pdo, array $pay): ?array {
    if (!referral_tables_ready($pdo)) return null;
    try {
        $st = $pdo->prepare("SELECT * FROM referrals WHERE referred_user_id = ? AND status = 'pending'");
        $st->execute([(int)$pay['user_id']]);
        $ref = $st->fetch();
        if (!$ref) return null;
        if ((int)$ref['referrer_id'] === (int)$pay['user_id']) return null;

        // Pehle se koi verified payment hai to ye pehli nahi — reward nahi,
        // referral band kar do taake baad wali payment par bhi na mile.
        $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = 'verified' AND id <> ?");
        $st->execute([(int)$pay['user_id'], (int)$pay['id']]);
        if ((int)$st->fetchColumn() > 0) {
            $pdo->prepare("UPDATE referrals SET status = 'cancelled' WHERE id = ? AND status = 'pending'")
                ->execute([(int)$ref['id']]);
            return null;
        }

        $amount = round((float)$pay['amount'] * referral_commission_percent() / 100, 2);
        $st = $pdo->prepare(
            "UPDATE referrals SET status = 'rewarded', payment_id = ?, reward_amount = ?, rewarded_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        $st->execute([(int)$pay['id'], $amount, (int)$ref['id']]);
        if (!$st->rowCount()) return null; // dobara approve / race — doosra reward nahi
        return ['amount' => $amount, 'referrer_id' => (int)$ref['referrer_id']];
    } catch (Throwable $ex) {
        return null;
    }
}

/**
 * Payment refund honay par reward cancel karo — lekin sirf tab jab woh
 * amount abhi available balance mein hai (payout reserve/paid nahi hua).
 * Return: 'cancelled' | 'kept' (paisa nikal chuka, admin ko warning) | null.
 */
function referral_cancel_for_payment(PDO $pdo, int $paymentId): ?string {
    if (!referral_tables_ready($pdo)) return null;
    try {
        $st = $pdo->prepare("SELECT * FROM referrals WHERE payment_id = ? AND status = 'rewarded'");
        $st->execute([$paymentId]);
        $ref = $st->fetch();
        if (!$ref) return null;
        $stats = referral_stats($pdo, (int)$ref['referrer_id']);
        if ($stats['available'] + 0.001 >= (float)$ref['reward_amount']) {
            $pdo->prepare("UPDATE referrals SET status = 'cancelled' WHERE id = ? AND status = 'rewarded'")
                ->execute([(int)$ref['id']]);
            return 'cancelled';
        }
        return 'kept';
    } catch (Throwable $ex) {
        return null;
    }
}

/** Naam mask karo referral list ke liye: "Ahmed Raza" -> "Ah*** R***". */
function referral_mask_name(string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $masked = [];
    foreach ($parts as $p) {
        if ($p === '') continue;
        $masked[] = mb_substr($p, 0, 2) . '***';
    }
    return $masked ? implode(' ', $masked) : '***';
}

function referral_status_label(string $status): string {
    return [
        'pending' => 'Signup — payment baqi',
        'paid' => 'Paid',
        'rewarded' => 'Commission mil gaya',
        'cancelled' => 'Cancel',
        'requested' => 'Request bheji hai',
        'rejected' => 'Reject',
    ][$status] ?? ucfirst($status);
}
