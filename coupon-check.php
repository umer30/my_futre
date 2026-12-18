<?php
// Plans popup ke liye coupon AJAX check — asal validation checkout.php
// submit par dobara hoti hai, ye sirf user ko payable amount dikhata hai.
require_once __DIR__ . '/includes/coupon.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
send_security_headers();

function coupon_check_reply(bool $ok, string $message, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    coupon_check_reply(false, 'Sirf POST allowed hai.');
}
$user = current_user();
if (!$user) {
    http_response_code(401);
    coupon_check_reply(false, 'Pehle log in karo, phir coupon lagao.');
}
if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
    http_response_code(403);
    coupon_check_reply(false, 'CSRF check failed. Page refresh karke dobara try karo.');
}
// Coupon guessing rokna: user + IP dono par limit (har check ginta hai).
$limitKeys = rate_limit_keys($user);
if (rate_limit_exceeded('coupon_check', $limitKeys)) {
    http_response_code(429);
    coupon_check_reply(false, rate_limit_message('coupon_check'));
}
rate_limit_hit('coupon_check', $limitKeys);
$count = (int)($_POST['class_count'] ?? 0);
if ($count < 1 || $count > 4) {
    coupon_check_reply(false, 'Pehle kam se kam 1 class select karo, phir coupon lagao.');
}
$price = (float)bundle_price($count);
if ($price <= 0) coupon_check_reply(false, 'Price setting theek nahi hai, admin se rabta karo.');

$code = coupon_normalize_code(is_string($_POST['coupon_code'] ?? null) ? $_POST['coupon_code'] : '');
$result = coupon_validate(db(), $code, (int)$user['id'], 'class', $price);
if (!$result['ok']) coupon_check_reply(false, (string)$result['error']);

coupon_check_reply(true, 'Coupon lag gaya (' . coupon_discount_label($result['coupon']) . ').', [
    'code' => $code,
    'original' => $price,
    'discount' => $result['discount'],
    'final' => $result['final'],
]);
