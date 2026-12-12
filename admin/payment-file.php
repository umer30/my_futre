<?php
// Serves a payment screenshot to a logged-in admin only.
// Screenshots live in uploads/payments/ which is blocked by .htaccess.
require_once __DIR__ . '/../includes/auth.php';
$user = require_admin('../');
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
if (!$pdo || !$id) { http_response_code(404); exit('Not found'); }
$st = $pdo->prepare('SELECT screenshot_path FROM payments WHERE id=?');
$st->execute([$id]);
$rel = $st->fetchColumn();
if (!$rel) { http_response_code(404); exit('Not found'); }
$path = realpath(__DIR__ . '/../' . $rel);
$baseDir = realpath(__DIR__ . '/../uploads/payments');
if (!$path || !$baseDir || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('Not found');
}
header('Content-Type: ' . mime_content_type($path));
header('Content-Disposition: inline; filename="payment-screenshot"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($path);
