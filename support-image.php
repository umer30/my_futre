<?php
// Support chat image sirf thread owner ya admin ko milti hai.
// Files uploads/support/ mein hain, direct access .htaccess se band hai.
require_once __DIR__ . '/includes/support.php';

$user = current_user();
if (!$user) { http_response_code(404); exit('Not found'); }
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
if (!support_tables_ready($pdo) || !$id) { http_response_code(404); exit('Not found'); }

$st = $pdo->prepare(
    'SELECT m.image_path, t.user_id
     FROM support_messages m JOIN support_threads t ON t.id = m.thread_id
     WHERE m.id = ?'
);
$st->execute([$id]);
$row = $st->fetch();
if (!$row || empty($row['image_path'])) { http_response_code(404); exit('Not found'); }
if (($user['role'] ?? '') !== 'admin' && (int)$row['user_id'] !== (int)$user['id']) {
    http_response_code(404); exit('Not found');
}

$path = realpath(__DIR__ . '/' . $row['image_path']);
$baseDir = realpath(__DIR__ . '/uploads/support');
if (!$path || !$baseDir || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('Not found');
}
$mime = mime_content_type($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    http_response_code(404); exit('Not found');
}
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="support-image"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, max-age=3600');
readfile($path);
