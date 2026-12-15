<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Coupon Code helpers (discount codes — class bundle + institute plans).
 * Table: coupons + payments.coupon_code/discount_amount/original_amount
 * (database/update-coupons.sql).
 *
 * RULES:
 * - Code UPPERCASE save hota hai, checkout par case-insensitive hai.
 * - used_count sirf admin APPROVAL par barhta hai, refund par kam hota hai.
 *   Pending payment global max_uses nahi khaati, lekin per_user_limit mein
 *   count hoti hai (pending + verified) taake abuse na ho.
 * - Discount price se zyada kabhi nahi: payable kam se kam Rs 1 rehta hai
 *   (100% coupon par bhi Rs 1 ki payment + screenshot lazmi hai).
 * - Referral commission payments.amount (discounted paid amount) par banta
 *   hai — includes/referral.php pehle se amount hi use karta hai.
 * Har function missing-table par gracefully behave karta hai taake SQL
 * import se pehle bhi checkout/payments na tootein.
 */

function coupon_tables_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->query('SELECT 1 FROM coupons LIMIT 1');
        $pdo->query('SELECT coupon_code, discount_amount, original_amount FROM payments LIMIT 1');
        return $ready = true;
    } catch (Throwable $ex) {
        return $ready = false;
    }
}

function coupon_setup_notice(): string {
    return '<div class="alert">Coupon system abhi setup nahi hua. '
        . 'phpMyAdmin mein apni database select karke <b>database/update-coupons.sql</b> import karo, phir ye page refresh karo.</div>';
}

function coupon_normalize_code(string $code): string {
    return strtoupper(trim($code));
}

function coupon_applies_label(string $appliesTo): string {
    return [
        'all' => 'Sab plans',
        'class' => 'Sirf class bundle',
        'institute' => 'Sirf institute plans',
    ][$appliesTo] ?? ucfirst($appliesTo);
}

function coupon_discount_label(array $coupon): string {
    if (($coupon['discount_type'] ?? '') === 'percent') {
        $v = rtrim(rtrim(number_format((float)$coupon['discount_value'], 2), '0'), '.');
        return $v . '% off';
    }
    return 'Rs ' . number_format((float)$coupon['discount_value']) . ' off';
}

/**
 * Coupon validate karo aur discount calculate karo.
 * $planCategory: 'class' ya 'institute'. $price: original price (Rs).
 * Return: ['ok'=>bool, 'error'=>?string, 'coupon'=>?array,
 *          'discount'=>float, 'final'=>float]
 * Error Roman Urdu mein hai, seedha user ko dikha sakte ho.
 */
function coupon_validate(?PDO $pdo, string $code, int $userId, string $planCategory, float $price): array {
    $fail = fn(string $msg) => ['ok' => false, 'error' => $msg, 'coupon' => null,
                                'discount' => 0.0, 'final' => round($price, 2)];
    $code = coupon_normalize_code($code);
    if ($code === '') return $fail('Coupon code likho.');
    if (strlen($code) > 40) return $fail('Coupon code ghalat hai.');
    if (!$pdo || !coupon_tables_ready($pdo)) {
        return $fail('Coupon system abhi setup nahi hua. Admin ko database/update-coupons.sql import karna hai.');
    }
    if ($price <= 0) return $fail('Price theek nahi hai, pehle plan/class select karo.');
    try {
        $st = $pdo->prepare('SELECT * FROM coupons WHERE code = ?');
        $st->execute([$code]);
        $coupon = $st->fetch();
        if (!$coupon) return $fail('Ye coupon code ghalat hai.');
        if (empty($coupon['is_active'])) return $fail('Ye coupon code ab active nahi hai.');
        $now = time();
        if (!empty($coupon['starts_at']) && strtotime($coupon['starts_at']) > $now) {
            return $fail('Ye coupon code abhi shuru nahi hua. ' . date('d M Y', strtotime($coupon['starts_at'])) . ' se chalega.');
        }
        if (!empty($coupon['expires_at']) && strtotime($coupon['expires_at']) < $now) {
            return $fail('Ye coupon code expire ho chuka hai.');
        }
        $applies = $coupon['applies_to'] ?? 'all';
        if ($applies !== 'all' && $applies !== $planCategory) {
            return $fail($applies === 'institute'
                ? 'Ye coupon sirf Institute Plan par lagta hai, class bundle par nahi.'
                : 'Ye coupon sirf class bundle par lagta hai, Institute Plan par nahi.');
        }
        if ($coupon['max_uses'] !== null && (int)$coupon['used_count'] >= (int)$coupon['max_uses']) {
            return $fail('Ye coupon code apni limit poori kar chuka hai, ab nahi chalega.');
        }
        $perUser = max(1, (int)($coupon['per_user_limit'] ?? 1));
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM payments
             WHERE user_id = ? AND coupon_code = ? AND status IN ('pending','verified')"
        );
        $st->execute([$userId, $code]);
        if ((int)$st->fetchColumn() >= $perUser) {
            return $fail('Aap ye coupon pehle hi istemal kar chuke hain, dobara nahi lagega.');
        }
        $value = (float)$coupon['discount_value'];
        $discount = ($coupon['discount_type'] === 'percent')
            ? round($price * max(0.0, min(100.0, $value)) / 100, 2)
            : round(max(0.0, $value), 2);
        // Payable kam se kam Rs 1 — 100% coupon par bhi screenshot lazmi hai.
        $discount = min($discount, max(0.0, round($price - 1, 2)));
        if ($discount <= 0) return $fail('Is coupon se is price par discount nahi banta.');
        return ['ok' => true, 'error' => null, 'coupon' => $coupon,
                'discount' => $discount, 'final' => round($price - $discount, 2)];
    } catch (Throwable $ex) {
        return $fail('Coupon check nahi ho saka. Dobara try karo ya baghair coupon payment karo.');
    }
}

/**
 * Admin approval par used_count barhao (race-safe: max_uses se upar nahi).
 * Return: 'counted' | 'exhausted' (limit poori thi, admin ko warning) | null
 * (coupon nahi tha / tables nahi hain). Payment approval is se nahi rukta —
 * faisla admin ka rehta hai.
 */
function coupon_mark_used(PDO $pdo, array $pay): ?string {
    $code = coupon_normalize_code((string)($pay['coupon_code'] ?? ''));
    if ($code === '' || !coupon_tables_ready($pdo)) return null;
    try {
        $st = $pdo->prepare(
            'UPDATE coupons SET used_count = used_count + 1
             WHERE code = ? AND (max_uses IS NULL OR used_count < max_uses)'
        );
        $st->execute([$code]);
        return $st->rowCount() > 0 ? 'counted' : 'exhausted';
    } catch (Throwable $ex) {
        return null;
    }
}

/** Refund par used_count kam karo (0 se neeche kabhi nahi). */
function coupon_mark_unused(PDO $pdo, array $pay): void {
    $code = coupon_normalize_code((string)($pay['coupon_code'] ?? ''));
    if ($code === '' || !coupon_tables_ready($pdo)) return;
    try {
        // Sirf tab kam karo jab used_count asal verified payments se zyada ho
        // (approval par limit poori thi to count barha hi nahi tha, refund par
        // kisi aur ka count kam nahi hona chahiye). Payment is waqt refunded
        // mark ho chuki hoti hai, is liye verified count mein shamil nahi.
        $st = $pdo->prepare(
            "UPDATE coupons SET used_count = used_count - 1
             WHERE code = ? AND used_count > (
                 SELECT COUNT(*) FROM payments WHERE coupon_code = ? AND status = 'verified'
             )"
        );
        $st->execute([$code, $code]);
    } catch (Throwable $ex) {
        // Refund is wajah se nahi rukna chahiye.
    }
}
