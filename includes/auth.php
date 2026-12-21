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
 * Institute Plan: active (non-expired) institute ki membership ka scope (waqax #19 My Teachers).
 * null = member nahi / institute active nahi. Warna ['classes' => ?int[], 'subjects' => ?array<int,int[]>]:
 * classes null = saari classes; subjects = {class_id: [subject_id...]} (jo class map mein nahi, us ke saare subjects).
 * Owner hamesha bina hadd. update-my-teachers.sql import na ho to purana rawaiya (member = saari classes).
 * Tables na hon (SQL import pending) to chup chaap null — site nahi tootti.
 */
function institute_scope(?array $user): ?array {
    if (!$user) return null;
    static $cache = [];
    $uid = (int)$user['id'];
    if (array_key_exists($uid, $cache)) return $cache[$uid];
    $pdo = db();
    if (!$pdo) return null;
    $where = "m.user_id = ? AND i.status = 'active'
               AND (i.starts_at IS NULL OR i.starts_at <= NOW())
               AND (i.expires_at IS NULL OR i.expires_at > NOW())";
    $row = false;
    try {
        $st = $pdo->prepare("SELECT m.role, m.class_ids_json, m.subject_ids_json FROM institute_members m
             JOIN institutes i ON i.id = m.institute_id WHERE $where ORDER BY (m.role = 'owner') DESC, m.id LIMIT 1");
        $st->execute([$uid]);
        $row = $st->fetch();
    } catch (Throwable $ex) {
        try {
            $st = $pdo->prepare("SELECT m.role FROM institute_members m JOIN institutes i ON i.id = m.institute_id WHERE $where
                 ORDER BY (m.role = 'owner') DESC, m.id LIMIT 1");
            $st->execute([$uid]);
            $row = $st->fetch();
        } catch (Throwable $ex2) { $row = false; }
    }
    if (!$row) return $cache[$uid] = null;
    if (($row['role'] ?? '') === 'owner') return $cache[$uid] = ['classes' => null, 'subjects' => null];
    $classes = null;
    $c = json_decode((string)($row['class_ids_json'] ?? ''), true);
    if (is_array($c)) $classes = array_values(array_map('intval', $c));
    $subjects = null;
    $s = json_decode((string)($row['subject_ids_json'] ?? ''), true);
    if (is_array($s)) {
        $subjects = [];
        foreach ($s as $cid => $list) if (is_array($list)) $subjects[(int)$cid] = array_values(array_map('intval', $list));
    }
    return $cache[$uid] = ['classes' => $classes, 'subjects' => $subjects];
}

/** Scope mein ye class (aur subject, agar diya) aata hai? */
function institute_scope_allows(array $scope, int $classId, int $subjectId = 0): bool {
    if ($scope['classes'] !== null && !in_array($classId, $scope['classes'], true)) return false;
    if ($subjectId > 0 && $scope['subjects'] !== null && isset($scope['subjects'][$classId])
        && !in_array($subjectId, $scope['subjects'][$classId], true)) return false;
    return true;
}

function has_institute_pro(?array $user): bool {
    return institute_scope($user) !== null;
}

/**
 * Class (aur jahan pata ho, subject) ka Pro access. $subjectId sirf institute teacher ki subject hadd ke liye;
 * apni class subscription poori class kholti hai.
 */
function has_active_subscription(?array $user, int $classId, int $subjectId = 0): bool {
    if (!$user) return false;
    if (($user['role'] ?? '') === 'admin') return true;
    $scope = institute_scope($user);
    if ($scope !== null && institute_scope_allows($scope, $classId, $subjectId)) return true;
    $pdo = db();
    if (!$pdo) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND class_id = ? AND status = 'active' AND expires_at > NOW()");
    $st->execute([(int)$user['id'], $classId]);
    return (int)$st->fetchColumn() > 0;
}

/** Server-side entitlement: free chapter = open to all; Pro chapter needs active subscription for that class. */
function can_access_chapter(?array $user, array $chapter, int $classId): bool {
    if (!empty($chapter['is_free'])) return true;
    return has_active_subscription($user, $classId, (int)($chapter['subject_id'] ?? 0));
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

/** Institute profile columns (database/update-institute-profile.sql) import ho chuke? Na hon to purana profile chalta rahe. */
function profile_columns_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    static $ready = null;
    if ($ready !== null) return $ready;
    try { $pdo->query('SELECT paper_footer, brand_changes FROM users LIMIT 1'); return $ready = true; }
    catch (Throwable $ex) { return $ready = false; }
}

/**
 * Pro account institute naam / logo kul kitni dafa BADAL sakta hai (account sharing rokne ke liye, waqax #17).
 * null = koi had nahi: free user (jitni dafa chahe), admin, had 0, ya columns abhi import nahi hue.
 * Pehli dafa bharna (khali se naam / pehla logo) ginti mein nahi aata; address, phone, footer hamesha khule.
 */
function brand_change_limit(?array $user): ?int {
    if (!$user || ($user['role'] ?? '') === 'admin' || !array_key_exists('brand_changes', $user)) return null;
    if (!is_pro_user($user)) return null;
    $limit = max(0, (int)setting('brand_change_limit', '3'));
    return $limit > 0 ? $limit : null;
}
