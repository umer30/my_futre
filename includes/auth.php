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

/**
 * Institute Plan: active (non-expired) institute ka member = Pro, saari classes.
 * Tables na hon (SQL import pending) to chup chaap false — site nahi tootti.
 */
function has_institute_pro(?array $user): bool {
    if (!$user) return false;
    $pdo = db();
    if (!$pdo) return false;
    try {
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM institute_members m
             JOIN institutes i ON i.id = m.institute_id
             WHERE m.user_id = ? AND i.status = 'active'
               AND (i.starts_at IS NULL OR i.starts_at <= NOW())
               AND (i.expires_at IS NULL OR i.expires_at > NOW())"
        );
        $st->execute([(int)$user['id']]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $ex) {
        return false;
    }
}

function has_active_subscription(?array $user, int $classId): bool {
    if (!$user) return false;
    if (($user['role'] ?? '') === 'admin') return true;
    if (has_institute_pro($user)) return true;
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
    if (has_institute_pro($user)) return true;
    $pdo = db();
    if (!$pdo) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at > NOW()");
    $st->execute([(int)$user['id']]);
    return (int)$st->fetchColumn() > 0;
}
