<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Logout ke liye form submit karo.');
}
csrf_check();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?? '',
        'secure' => (bool)($params['secure'] ?? false),
        'httponly' => true,
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}
session_destroy();
// IP-6.10: phone mein rakhe offline pages bhi saaf (pwa.js ye cookie dekh kar cache mitata hai;
// sw.js bhi logout POST dekh kar mitata hai — dono mein se ek kaafi).
setcookie('ts_clear_pages', '1', ['expires' => time() + 300, 'path' => '/', 'samesite' => 'Lax']);
redirect('index.php');
