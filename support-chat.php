<?php
// Support chat panel (har page par neeche daayein gol button) ka JSON endpoint.
//   GET  ?action=open  -> user ki taaza open baat-cheet + messages (admin ke jawab read mark).
//   POST action=send   -> message / screenshot bhejo; open baat-cheet na ho to nayi banti hai. CSRF lazmi.
// Naye jawab ke liye panel support-poll.php hi chalata hai. Purani baatein support.php par.
require_once __DIR__ . '/includes/support.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
send_security_headers();

function sc_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function sc_rows(PDO $pdo, int $threadId, int $after, array $user): array {
    $out = [];
    foreach (support_messages($pdo, $threadId, $after) as $m) {
        $out[] = ['id' => (int)$m['id'], 'html' => support_bubble_html($m, $user, '')];
    }
    return $out;
}

$user = current_user();
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$csrfOk = $isPost && is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
// Session mein kuch nahi likhna: lock foran chhoro (poll / doosre tabs line mein na lagen).
session_write_close();

if (!$user) sc_out(['guest' => true, 'error' => 'Chat ke liye pehle log in karein.'], 401);
if (($user['role'] ?? '') === 'admin') sc_out(['admin' => true, 'url' => 'admin/support.php']);
$pdo = db();
if (!support_tables_ready($pdo)) sc_out(['error' => 'Support chat abhi setup nahi hua.'], 503);

if ($isPost) {
    if (!$csrfOk) sc_out(['error' => 'Session purana ho gaya. Page refresh karke dobara bhejein.'], 403);
    if (($_POST['action'] ?? '') !== 'send') sc_out(['error' => 'Ghalat request.'], 400);
    $body = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
    $file = isset($_FILES['image']) && is_array($_FILES['image']) && !is_array($_FILES['image']['name'] ?? null) ? $_FILES['image'] : null;
    $askedId = (int)($_POST['thread'] ?? 0);
    $after = max(0, (int)($_POST['after'] ?? 0));

    $thread = $askedId > 0 ? support_get_thread($pdo, $askedId, $user) : null;
    if ($thread && $thread['status'] !== 'open') $thread = null; // band ho chuki: nayi ya doosri open baat
    if (!$thread) $thread = support_latest_open_thread($pdo, $user);
    $err = null;
    if ($thread) {
        $msgId = support_send_message($pdo, $thread, $user, $body, $file, $err);
    } else {
        $made = support_create_thread($pdo, $user, $body, $file, $err);
        $thread = $made ? $made[0] : null;
        $msgId = $made ? $made[1] : null;
    }
    if (!$msgId || !$thread) sc_out(['error' => $err ?: 'Message nahi gaya. Dobara koshish karein.'], 422);

    $reset = (int)$thread['id'] !== $askedId; // doosri baat-cheet: panel poori list dobara banaye
    sc_out([
        'ok' => true,
        'reset' => $reset,
        'thread' => ['id' => (int)$thread['id'], 'status' => 'open'],
        'messages' => sc_rows($pdo, (int)$thread['id'], $reset ? 0 : $after, $user),
    ]);
}

if (($_GET['action'] ?? '') !== 'open') sc_out(['error' => 'Ghalat request.'], 400);
$thread = support_latest_open_thread($pdo, $user);
$messages = [];
if ($thread) {
    support_mark_read($pdo, (int)$thread['id'], false);
    $messages = sc_rows($pdo, (int)$thread['id'], 0, $user);
}
$st = $pdo->prepare('SELECT COUNT(*) FROM support_threads WHERE user_id = ?');
$st->execute([(int)$user['id']]);
sc_out([
    'thread' => $thread ? ['id' => (int)$thread['id'], 'status' => $thread['status']] : null,
    'messages' => $messages,
    'threads' => (int)$st->fetchColumn(),
    'unread' => support_unread_count($user), // baqi (doosri baaton ke) naye jawab
]);
