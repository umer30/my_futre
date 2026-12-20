<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Support chat shared helpers (user page, admin inbox, poll + image endpoints).
 * Tables: support_threads / support_messages (database/update-support-chat.sql).
 * Har function missing-table par gracefully behave karta hai taake SQL import
 * se pehle bhi site/header na toote.
 */

function support_tables_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $pdo->query('SELECT 1 FROM support_threads LIMIT 1');
        $pdo->query('SELECT 1 FROM support_messages LIMIT 1');
        return $ready = true;
    } catch (Throwable $ex) {
        return $ready = false;
    }
}

function support_setup_notice(): string {
    return '<div class="alert">Support chat abhi setup nahi hua. '
        . 'phpMyAdmin mein apni database select karke <b>database/update-support-chat.sql</b> import karo, phir ye page refresh karo.</div>';
}

/** Nav badge ke liye unread count. Admin ko user messages, user ko admin messages. */
function support_unread_count(?array $user): int {
    if (!$user) return 0;
    $pdo = db();
    if (!support_tables_ready($pdo)) return 0;
    try {
        if (($user['role'] ?? '') === 'admin') {
            $st = $pdo->prepare('SELECT COUNT(*) FROM support_messages WHERE is_admin = 0 AND is_read = 0');
            $st->execute();
        } else {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM support_messages m
                 JOIN support_threads t ON t.id = m.thread_id
                 WHERE t.user_id = ? AND m.is_admin = 1 AND m.is_read = 0'
            );
            $st->execute([(int)$user['id']]);
        }
        return (int)$st->fetchColumn();
    } catch (Throwable $ex) {
        return 0;
    }
}

/** Thread lao, ownership check ke saath. Admin har thread dekh sakta hai. */
function support_get_thread(PDO $pdo, int $threadId, array $user): ?array {
    $st = $pdo->prepare(
        'SELECT t.*, u.name AS user_name, u.email AS user_email
         FROM support_threads t JOIN users u ON u.id = t.user_id
         WHERE t.id = ?'
    );
    $st->execute([$threadId]);
    $thread = $st->fetch();
    if (!$thread) return null;
    if (($user['role'] ?? '') !== 'admin' && (int)$thread['user_id'] !== (int)$user['id']) return null;
    return $thread;
}

function support_messages(PDO $pdo, int $threadId, int $afterId = 0): array {
    $st = $pdo->prepare(
        'SELECT m.*, u.name AS sender_name
         FROM support_messages m JOIN users u ON u.id = m.sender_id
         WHERE m.thread_id = ? AND m.id > ?
         ORDER BY m.id ASC LIMIT 500'
    );
    $st->execute([$threadId, $afterId]);
    return $st->fetchAll();
}

/** Doosri side ke messages read mark karo (user admin ke, admin user ke). */
function support_mark_read(PDO $pdo, int $threadId, bool $viewerIsAdmin): void {
    $st = $pdo->prepare(
        'UPDATE support_messages SET is_read = 1
         WHERE thread_id = ? AND is_admin = ? AND is_read = 0'
    );
    $st->execute([$threadId, $viewerIsAdmin ? 0 : 1]);
}

/**
 * Support image upload: jpg/png/webp/gif, max 2 MB, mime check, random naam.
 * Files uploads/support/ mein jaati hain jo .htaccess se direct access band hai;
 * image sirf support-image.php se (login + ownership check ke baad) milti hai.
 * Returns relative path ya null + $error.
 */
function support_store_image(array $file, ?string &$error): ?string {
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { $error = 'Image upload nahi hui.'; return null; }
    if (($file['size'] ?? 0) > 2097152) { $error = 'Image bohat bari hai (max 2 MB).'; return null; }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) { $error = 'Image upload nahi hui.'; return null; }
    $mime = mime_content_type($file['tmp_name']);
    $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($exts[$mime])) { $error = 'Sirf JPG, PNG, WebP ya GIF image allowed hai.'; return null; }
    $dir = __DIR__ . '/../uploads/support';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    // Direct web access band + script execution band (payment screenshots jaisa).
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess',
            "# Support chat images are PRIVATE. Served only via support-image.php after login.\n"
            . "Require all denied\nDeny from all\nOptions -Indexes -ExecCGI\n"
            . "RemoveHandler .php .phtml .php3 .php4 .php5 .phps .cgi .pl .asp .aspx .shtml\n");
    }
    if (!is_file($dir . '/index.html')) file_put_contents($dir . '/index.html', '');
    $name = bin2hex(random_bytes(16)) . '.' . $exts[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $error = 'Image save nahi hui.'; return null; }
    return 'uploads/support/' . $name;
}

/**
 * Message bhejo. $body ya image, kam az kam ek lazmi. Length limit 4000 chars.
 * Rate sanity: ek user 1 minute mein max 15 messages.
 * Returns naya message id ya null + $error.
 */
function support_send_message(PDO $pdo, array $thread, array $sender, string $body, ?array $file, ?string &$error): ?int {
    $error = null;
    $isAdmin = ($sender['role'] ?? '') === 'admin';
    if (($thread['status'] ?? 'open') !== 'open' && !$isAdmin) {
        $error = 'Ye thread band hai. Naya thread banao ya admin ke reopen ka wait karo.';
        return null;
    }
    $body = trim($body);
    if (mb_strlen($body) > 4000) { $error = 'Message bohat lamba hai (max 4000 characters).'; return null; }
    $hasFile = $file && !empty($file['name']);
    if ($body === '' && !$hasFile) { $error = 'Message likho ya image lagao.'; return null; }

    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM support_messages
         WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
    );
    $st->execute([(int)$sender['id']]);
    if ((int)$st->fetchColumn() >= 15) { $error = 'Bohat tez messages bhej rahe ho, ek minute ruko.'; return null; }

    $imagePath = null;
    if ($hasFile) {
        $imagePath = support_store_image($file, $error);
        if (!$imagePath) return null;
    }
    $st = $pdo->prepare(
        'INSERT INTO support_messages (thread_id, sender_id, is_admin, body, image_path)
         VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute([
        (int)$thread['id'], (int)$sender['id'], $isAdmin ? 1 : 0,
        $body === '' ? null : $body, $imagePath,
    ]);
    $msgId = (int)$pdo->lastInsertId();
    // Admin band thread par reply kare to thread khud dobara khul jata hai.
    $st = $pdo->prepare(
        "UPDATE support_threads SET last_message_at = NOW()"
        . ($isAdmin ? ", status = 'open'" : '')
        . ' WHERE id = ?'
    );
    $st->execute([(int)$thread['id']]);
    return $msgId;
}

/** Ek message bubble ka HTML. $base root ke liye '', admin ke liye '../'. */
function support_bubble_html(array $m, array $viewer, string $base): string {
    $mine = (int)$m['sender_id'] === (int)$viewer['id'];
    $who = !empty($m['is_admin']) ? 'Support Team' : e($m['sender_name'] ?? 'User');
    $html = '<div class="chat-row' . ($mine ? ' mine' : '') . '" data-msg-id="' . (int)$m['id'] . '">'
        . '<div class="chat-bubble' . (!empty($m['is_admin']) ? ' from-admin' : '') . '">'
        . '<div class="chat-who">' . $who . '</div>';
    if (!empty($m['body'])) $html .= '<div class="chat-text">' . nl2br(e($m['body'])) . '</div>';
    if (!empty($m['image_path'])) {
        $html .= '<a href="' . e($base . 'support-image.php?id=' . (int)$m['id']) . '" target="_blank" rel="noopener">'
            . '<img class="chat-img" src="' . e($base . 'support-image.php?id=' . (int)$m['id']) . '" alt="attachment" loading="lazy"></a>';
    }
    $html .= '<div class="chat-time">' . e($m['created_at']) . '</div></div></div>';
    return $html;
}

/** Chat panel: user ki sab se taaza OPEN baat-cheet (thread), warna null. */
function support_latest_open_thread(PDO $pdo, array $user): ?array {
    $st = $pdo->prepare(
        "SELECT id FROM support_threads WHERE user_id = ? AND status = 'open'
         ORDER BY COALESCE(last_message_at, created_at) DESC, id DESC LIMIT 1"
    );
    $st->execute([(int)$user['id']]);
    $id = (int)$st->fetchColumn();
    return $id > 0 ? support_get_thread($pdo, $id, $user) : null;
}

/**
 * Chat panel: naya thread + pehla message ek transaction mein (support.php wala tareeqa).
 * Subject pehle message ki pehli line se banta hai. Returns [thread, message id] ya null + $error.
 */
function support_create_thread(PDO $pdo, array $user, string $body, ?array $file, ?string &$error): ?array {
    $error = null;
    $line = trim((string)strtok(trim($body), "\n"));
    $subject = $line !== '' ? mb_substr($line, 0, 80) : 'Chat: screenshot';
    $st = $pdo->prepare("SELECT COUNT(*) FROM support_threads WHERE user_id = ? AND status = 'open'");
    $st->execute([(int)$user['id']]);
    if ((int)$st->fetchColumn() >= 5) { $error = 'Pehle se 5 open baatein hain. Support page par unhi mein likhein.'; return null; }
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO support_threads (user_id, subject, last_message_at) VALUES (?, ?, NOW())');
        $st->execute([(int)$user['id'], $subject]);
        $thread = support_get_thread($pdo, (int)$pdo->lastInsertId(), $user);
        $msgId = $thread ? support_send_message($pdo, $thread, $user, $body, $file, $error) : null;
        if (!$msgId) throw new RuntimeException($error ?: 'Message nahi gaya.');
        $pdo->commit();
        return [$thread, $msgId];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        $error = $ex->getMessage();
        return null;
    }
}
