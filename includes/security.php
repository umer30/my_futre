<?php
declare(strict_types=1);
/**
 * Security helpers: DB-backed rate limits + anti-bot (honeypot, min fill time,
 * optional Cloudflare Turnstile). helpers.php isay khud load karta hai.
 *
 * - rate_limits table (database/update-security-hardening.sql) na ho to
 *   session-based fallback chalta hai: site nahi tootti, sirf cookie-less bots
 *   par limit kamzor hoti hai.
 * - Turnstile sirf tab jab Admin > Settings mein dono keys hon; khaali = skip
 *   (offline XAMPP par sab waisa hi chalta hai).
 */

/** Limits ek jagah: [max hits, window seconds]. Zaroorat ho to yahin badlo. */
function security_limit(string $action): array {
    $limits = [
        'login_ip_fail'   => [20, 900],   // credential stuffing: ek IP se 15 min mein 20 ghalat login
        'register_ok'     => [5, 3600],   // ek IP se 1 ghantay mein 5 naye accounts
        'register_post'   => [30, 3600],  // signup form submit (errors samet)
        'coupon_check'    => [15, 600],   // coupon guessing
        'join_code_fail'  => [10, 900],   // 8-char institute join code brute force
        'checkout_submit' => [6, 600],    // payment submit throttle (per user)
        'payout_request'  => [3, 600],    // referral payout request throttle (per user)
        'forgot_post'     => [10, 3600],  // forgot password form submit (per IP)
        'lead_post'       => [10, 3600],  // institute lead form (per IP)
        'guest_paper'     => [60, 3600],  // guest ready-test papers saved per IP
    ];
    return $limits[$action] ?? [30, 600];
}

function rate_limit_table_ready(?PDO $pdo): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    if (!$pdo) return $ready = false;
    try { $pdo->query('SELECT 1 FROM rate_limits LIMIT 0'); return $ready = true; }
    catch (Throwable $ex) { return $ready = false; }
}

/** Subject keys: ['ip:1.2.3.4', 'user:5']. Email jaisi cheez hash karke do. */
function rate_limit_keys(?array $user = null, bool $withIp = true): array {
    $keys = [];
    if ($withIp) $keys[] = 'ip:' . client_ip();
    if ($user && !empty($user['id'])) $keys[] = 'user:' . (int)$user['id'];
    return $keys;
}

/** Kya in keys mein se koi bhi limit par pohanch chuki hai? */
function rate_limit_exceeded(string $action, array $keys, ?array $limit = null): bool {
    [$max, $window] = $limit ?? security_limit($action);
    $pdo = db();
    if (rate_limit_table_ready($pdo)) {
        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE action = ? AND subject_key = ? AND created_at > (NOW() - INTERVAL ? SECOND)');
            foreach ($keys as $key) {
                $st->execute([$action, substr((string)$key, 0, 120), $window]);
                if ((int)$st->fetchColumn() >= $max) return true;
            }
            return false;
        } catch (Throwable $ex) { /* neeche session fallback */ }
    }
    $now = time();
    $hits = array_filter($_SESSION['rl'][$action] ?? [], fn($t) => $t > $now - $window);
    $_SESSION['rl'][$action] = array_values($hits);
    return count($hits) >= $max;
}

/** Ek hit record karo (har key ke liye). */
function rate_limit_hit(string $action, array $keys): void {
    $pdo = db();
    if (rate_limit_table_ready($pdo)) {
        try {
            $st = $pdo->prepare('INSERT INTO rate_limits (action, subject_key) VALUES (?, ?)');
            foreach ($keys as $key) $st->execute([$action, substr((string)$key, 0, 120)]);
            // Kabhi kabhar purani rows saaf (koi cron nahi chahiye).
            if (random_int(1, 200) === 1) {
                $pdo->exec('DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 2 DAY) LIMIT 5000');
            }
            return;
        } catch (Throwable $ex) { /* session fallback */ }
    }
    $_SESSION['rl'][$action][] = time();
}

function rate_limit_message(string $action): string {
    [, $window] = security_limit($action);
    $mins = max(1, (int)ceil($window / 60));
    $when = $mins >= 60 ? ((int)round($mins / 60)) . ' ghantay' : $mins . ' minute';
    return 'Bohat zyada koshishen ho gayi hain. ' . $when . ' baad dobara try karo.';
}

/* ---------------- Anti-bot: honeypot + min fill time + Turnstile ---------------- */

function turnstile_site_key(): string { return trim(setting('turnstile_site_key', '')); }
function turnstile_enabled(): bool {
    return turnstile_site_key() !== '' && trim(setting('turnstile_secret_key', '')) !== '';
}

/** Form ke andar lagao: honeypot + signed render time + (optional) Turnstile widget. */
function bot_guard_fields(string $form): string {
    $ts = (string)time();
    $sig = hash_hmac('sha256', $form . '|' . $ts, csrf_token());
    $html = '<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">'
        . '<label>Website<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></div>'
        . '<input type="hidden" name="form_ts" value="' . e($ts . '.' . $sig) . '">';
    if (turnstile_enabled()) {
        static $scriptDone = false;
        $html .= '<div class="cf-turnstile" data-sitekey="' . e(turnstile_site_key()) . '" style="margin:12px 0"></div>';
        if (!$scriptDone) {
            $html .= '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
            $scriptDone = true;
        }
    }
    return $html;
}

/**
 * POST par check karo. Returns ['ok' => bool, 'silent' => bool, 'error' => string].
 * silent = honeypot bhara hua (bot): page ko normal jaisa jawab do, kaam mat karo.
 * Jaldi submit / purana page: user ko saaf message, form dobara bhej sakta hai.
 */
function bot_guard_check(string $form, float $minSeconds = 1.5): array {
    $hp = $_POST['website'] ?? '';
    if (!is_string($hp) || trim($hp) !== '') return ['ok' => false, 'silent' => true, 'error' => ''];

    $raw = is_string($_POST['form_ts'] ?? null) ? $_POST['form_ts'] : '';
    $parts = explode('.', $raw, 2);
    $ts = (int)($parts[0] ?? 0);
    $sig = (string)($parts[1] ?? '');
    $expect = hash_hmac('sha256', $form . '|' . $ts, csrf_token());
    if ($ts <= 0 || $sig === '' || !hash_equals($expect, $sig)) {
        return ['ok' => false, 'silent' => false, 'error' => 'Form purana ho gaya tha. Dobara submit karo.'];
    }
    $age = time() - $ts;
    if ($age < $minSeconds) {
        return ['ok' => false, 'silent' => false, 'error' => 'Form bohat jaldi submit hua. Ek second ruk kar dobara submit karo.'];
    }
    if ($age > 86400) {
        return ['ok' => false, 'silent' => false, 'error' => 'Page bohat dair se khula tha. Dobara submit karo.'];
    }
    if (turnstile_enabled() && !turnstile_verify(is_string($_POST['cf-turnstile-response'] ?? null) ? $_POST['cf-turnstile-response'] : '')) {
        return ['ok' => false, 'silent' => false, 'error' => 'Bot check poora nahi hua. "Verify" box complete karke dobara submit karo.'];
    }
    return ['ok' => true, 'silent' => false, 'error' => ''];
}

/** Cloudflare Turnstile server-side verify. Network fail = reject (keys set hon tab hi chalta hai). */
function turnstile_verify(string $token): bool {
    $secret = trim(setting('turnstile_secret_key', ''));
    if ($secret === '' || $token === '' || strlen($token) > 2048) return false;
    $body = http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => client_ip()]);
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $resp = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4]);
        $resp = curl_exec($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 6,
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $body]]);
        $resp = @file_get_contents($url, false, $ctx);
    }
    if (!is_string($resp) || $resp === '') { error_log('Turnstile verify request failed.'); return false; }
    $data = json_decode($resp, true);
    return is_array($data) && !empty($data['success']);
}
