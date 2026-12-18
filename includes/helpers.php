<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
}

/**
 * Global security headers. header.php har HTML page par chalata hai; JSON/download
 * endpoints bhi isay call kar sakte hain. Strict CSP jaan boojh kar nahi (inline
 * scripts, nav.js aur Google Sign-In tootte) — sirf safe headers.
 */
function send_security_headers(): void {
    if (headers_sent()) return;
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * Client IP. Default REMOTE_ADDR. Live par Cloudflare/proxy ke peeche ho to
 * config.php mein 'trusted_ip_header' => 'HTTP_CF_CONNECTING_IP' lagao
 * (sirf tab jab server sach mein proxy ke peeche ho, warna header jaali ho sakta hai).
 */
function client_ip(): string {
    static $ip = null;
    if ($ip !== null) return $ip;
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $hdr = (string)(app_config()['trusted_ip_header'] ?? '');
    if ($hdr !== '' && preg_match('/^HTTP_[A-Z0-9_]+$/', $hdr) && !empty($_SERVER[$hdr])) {
        $cand = trim(explode(',', (string)$_SERVER[$hdr])[0]);
        if (filter_var($cand, FILTER_VALIDATE_IP)) $ip = $cand;
    }
    return $ip = substr($ip, 0, 45);
}

function e($v): string {
    if (is_array($v) || is_object($v)) return '';
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(403);
        exit('CSRF check failed. Page refresh karke dobara try karo.');
    }
}

function flash(string $msg): void { $_SESSION['flash'] = $msg; }

/** Go Pro deep link: plans popup seedha khule, class pehle se select ho. */
function go_pro_url(int $classId = 0): string {
    return 'plans.php?go=pro' . ($classId > 0 ? '&class_id=' . $classId : '');
}

/** Sirf apni plans Go Pro wali return URL allow hai (open redirect nahi). */
function safe_go_pro_next($raw): string {
    if (!is_string($raw)) return '';
    // class_id=1 (ek class) ya classes=1,2,3 (guest popup se chuni hui classes, max 4)
    return preg_match('/^plans\.php\?go=pro(?:&class_id=\d+|&classes=\d+(?:,\d+){1,3})?$/', $raw) ? $raw : '';
}
function take_flash(): ?string {
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function setting(string $key, string $default = ''): string {
    // Per-request cache: settings table chhoti hai, pehli call par ek hi query mein sab load
    // (pehle har call alag query thi — plans/header par darjanon). Settings sirf
    // admin/settings.php likhta hai aur save ke baad redirect karta hai, is liye stale nahi.
    static $all = null;
    if ($all === null) {
        $pdo = db();
        if (!$pdo) return $default;
        try {
            $all = [];
            foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $row) {
                $all[(string)$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $ex) { $all = null; return $default; }
    }
    $v = $all[$key] ?? null;
    return $v === null ? $default : (string)$v;
}

/** Bundle price by number of classes (settings override, else requirements defaults). */
function bundle_price(int $count): int {
    $defaults = [1 => 1000, 2 => 1500, 3 => 2000, 4 => 2500];
    if (!isset($defaults[$count])) return 0;
    return (int) setting('price_' . $count . '_class', (string)$defaults[$count]);
}

/** Regular (strikethrough) bundle price — 0 = admin ne set nahi ki, plans par nahi dikhta. */
function bundle_regular_price(int $count): int {
    if ($count < 1 || $count > 4) return 0;
    return max(0, (int) setting('price_' . $count . '_class_regular', '0'));
}

/** Validate + store an uploaded image. Returns relative path like uploads/payments/xxx.jpg or null + sets $error. */
function store_image_upload(array $file, string $subdir, ?string &$error, int $maxBytes = 2097152): ?string {
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { $error = 'File upload nahi hui.'; return null; }
    if (($file['size'] ?? 0) > $maxBytes) { $error = 'File bohat bari hai (max 2 MB).'; return null; }
    $mime = mime_content_type($file['tmp_name']);
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($exts[$mime])) { $error = 'Sirf JPG, PNG ya WebP image allowed hai.'; return null; }
    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(16)) . '.' . $exts[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $error = 'File save nahi hui.'; return null; }
    return 'uploads/' . $subdir . '/' . $name;
}

require_once __DIR__ . '/security.php';
