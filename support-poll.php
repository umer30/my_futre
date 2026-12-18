<?php
// Support chat polling endpoint (JSON, read-only).
// Send normal form POST se hota hai (support.php / admin/support.php) —
// poll sirf naye messages laata hai. Robust aur simple rakha hai.
require_once __DIR__ . '/includes/support.php';

header('Content-Type: application/json; charset=utf-8');
send_security_headers();

$user = current_user();
// Poll har ~5 sec chalta hai aur session mein kuch likhta nahi: session file ka lock
// foran chhoro, warna user ke doosre tabs/requests is poll ke peeche line mein lagte hain.
session_write_close();
if (!$user) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
$pdo = db();
if (!support_tables_ready($pdo)) { echo json_encode(['messages' => []]); exit; }

$threadId = (int)($_GET['thread'] ?? 0);
$afterId = max(0, (int)($_GET['after'] ?? 0));
$thread = $threadId > 0 ? support_get_thread($pdo, $threadId, $user) : null;
if (!$thread) { http_response_code(404); echo json_encode(['error' => 'thread']); exit; }

$isAdmin = ($user['role'] ?? '') === 'admin';
$base = $isAdmin && (($_GET['from'] ?? '') === 'admin') ? '../' : '';
$rows = support_messages($pdo, $threadId, $afterId);
if ($rows) support_mark_read($pdo, $threadId, $isAdmin);

$out = [];
foreach ($rows as $m) {
    $out[] = ['id' => (int)$m['id'], 'html' => support_bubble_html($m, $user, $base)];
}
echo json_encode(['messages' => $out, 'status' => $thread['status']]);
