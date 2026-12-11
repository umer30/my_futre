<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $user = false;
    if ($user !== false) return $user;
    $pdo = db();
    if (!$pdo) return $user = null;
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([(int)$_SESSION['user_id']]);
    $row = $st->fetch();
    return $user = ($row ?: null);
}

function require_login(string $base = ''): array {
    $u = current_user();
    if (!$u) redirect($base . 'login.php');
    return $u;
}

function require_admin(string $base = '../'): array {
    $u = require_login($base);
    if (($u['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Sirf admin ke liye hai.');
    }
    return $u;
}

function has_active_subscription(?array $user, int $classId): bool {
    if (!$user) return false;
    if (($user['role'] ?? '') === 'admin') return true;
    $pdo = db();
    if (!$pdo) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND class_id = ? AND status = 'active' AND expires_at > NOW()");
    $st->execute([(int)$user['id'], $classId]);
    return (int)$st->fetchColumn() > 0;
}

/** Server-side entitlement: free chapter = open to all; Pro chapter needs active subscription for that class. */
function can_access_chapter(?array $user, array $chapter, int $classId): bool {
    if (!empty($chapter['is_free'])) return true;
    return has_active_subscription($user, $classId);
}

function is_pro_user(?array $user): bool {
    if (!$user) return false;
    if (($user['role'] ?? '') === 'admin') return true;
    $pdo = db();
    if (!$pdo) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at > NOW()");
    $st->execute([(int)$user['id']]);
    return (int)$st->fetchColumn() > 0;
}
