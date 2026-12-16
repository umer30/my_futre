<?php
declare(strict_types=1);
/**
 * Google Sign-In callback (same-origin POST from login/register page).
 * Browser GIS popup se ID token laata hai; yahan woh Google se server-side
 * verify hota hai, phir account milta / link hota / banta hai.
 * Token kahin store ya log nahi hota. Client secret is flow mein hai hi nahi.
 */
require_once __DIR__ . '/includes/google.php';
require_once __DIR__ . '/includes/referral.php';
require_once __DIR__ . '/includes/institute.php';

$context = (($_POST['context'] ?? '') === 'register') ? 'register' : 'login';
$backTo = $context . '.php';

function google_auth_fail(string $backTo, string $message): void {
    $_SESSION['google_error'] = $message;
    redirect($backTo);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('login.php');
csrf_check();

$pdo = db();
if (!$pdo) google_auth_fail($backTo, 'Database connect nahi ho raha.');
if (!google_enabled($pdo)) {
    google_auth_fail($backTo, 'Google login abhi setup nahi hua. Email/password se login karo.');
}
if (current_user()) redirect('dashboard.php');

// Rate sanity: ek IP se 15 minute mein 20 se zyada koshishen band.
// login_attempts table reuse hota hai (email ki jagah marker), table na ho
// to check skip — asal hifazat token verification hi hai.
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email = 'google-signin' AND ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 20) {
        google_auth_fail($backTo, 'Bohat zyada Google login koshishen. 15 minute baad dobara try karo.');
    }
    $pdo->prepare("INSERT INTO login_attempts (email, ip) VALUES ('google-signin', ?)")->execute([$ip]);
} catch (Throwable $ex) {
    // Throttling table na ho to login nahi rukna chahiye.
}

$verifyError = null;
$claims = google_verify_id_token(
    is_string($_POST['credential'] ?? null) ? $_POST['credential'] : '',
    google_client_id(),
    $verifyError
);
if (!$claims) google_auth_fail($backTo, $verifyError ?? 'Google login verify nahi hua. Dobara try karo.');

$googleId = trim((string)$claims['sub']);
$email = trim((string)$claims['email']);
$name = trim((string)($claims['name'] ?? ''));
if ($name === '') $name = strstr($email, '@', true) ?: 'Student';
$name = mb_substr($name, 0, 160);
$avatar = google_safe_avatar_url($claims['picture'] ?? null);

$user = null;
$isNew = false;
try {
    // 1) Pehle google_id se dhoondo — yehi asal pehchan hai.
    $st = $pdo->prepare('SELECT * FROM users WHERE google_id = ?');
    $st->execute([$googleId]);
    $user = $st->fetch() ?: null;

    if (!$user) {
        // 2) Email se account hai to Google link kar do (email Google se
        //    verified hai, is liye ye safe hai).
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $existing = $st->fetch() ?: null;
        if ($existing) {
            if (!empty($existing['google_id']) && !hash_equals((string)$existing['google_id'], $googleId)) {
                google_auth_fail($backTo, 'Ye email kisi aur Google account se pehle hi linked hai. Email/password se login karo ya support se rabta karo.');
            }
            $pdo->prepare(
                'UPDATE users SET google_id = ?, avatar_url = COALESCE(?, avatar_url),
                 email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?'
            )->execute([$googleId, $avatar, (int)$existing['id']]);
            $user = $existing;
        }
    }

    if (!$user) {
        // 3) Naya account: role student, password random (istemal ke qabil
        //    nahi — Google se hi login hoga, chaaho to forgot-password se
        //    baad mein password set kar sakte ho agar woh flow chale).
        $st = $pdo->prepare(
            "INSERT INTO users (role, name, email, password_hash, google_id, avatar_url, email_verified_at)
             VALUES ('student', ?, ?, ?, ?, ?, NOW())"
        );
        $st->execute([
            $name, $email,
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            $googleId, $avatar,
        ]);
        $newId = (int)$pdo->lastInsertId();
        $isNew = true;
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$newId]);
        $user = $st->fetch() ?: ['id' => $newId, 'name' => $name, 'role' => 'student'];
    } elseif ($avatar !== null && ($user['avatar_url'] ?? null) !== $avatar) {
        // Wapas aane walay user ka avatar taza rakho (best effort).
        try {
            $pdo->prepare('UPDATE users SET avatar_url = ? WHERE id = ?')->execute([$avatar, (int)$user['id']]);
        } catch (Throwable $ex) {}
    }
} catch (PDOException $ex) {
    google_auth_fail($backTo, 'Google login save nahi hua. Dobara try karo ya email/password se login karo.');
}

// Naye account par referral / institute code (agar register flow se aaya ho).
$extraMsg = '';
if ($isNew) {
    referral_ensure_code($pdo, ['id' => (int)$user['id']]);
    $refCode = (string)($_SESSION['referral_ref'] ?? '');
    if ($refCode !== '') {
        $refNote = null;
        referral_attach($pdo, (int)$user['id'], $refCode, $refNote);
        if ($refNote) $extraMsg .= ' ' . $refNote;
    }
    $joinCode = trim(is_string($_POST['institute_code'] ?? null) ? $_POST['institute_code'] : '');
    if ($joinCode !== '') {
        $joinErr = null;
        $inst = institute_join_by_code($pdo, ['id' => (int)$user['id']], $joinCode, $joinErr);
        $extraMsg .= $inst
            ? ' Aap ' . $inst['name'] . ' ke member ban gaye hain — saari classes Pro khul gayin.'
            : ' Lekin institute join nahi hua: ' . $joinErr;
    }
}

session_regenerate_id(true);
unset($_SESSION['csrf'], $_SESSION['google_nonce'], $_SESSION['referral_ref'], $_SESSION['google_error']);
$_SESSION['user_id'] = (int)$user['id'];
flash(($isNew ? 'Account ban gaya. Welcome, ' : 'Welcome back, ') . ($user['name'] ?? $name) . '!' . $extraMsg);
redirect(($user['role'] ?? '') === 'admin' ? 'admin/index.php' : 'dashboard.php');
