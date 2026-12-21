<?php
require_once __DIR__ . '/includes/google.php';
$base = ''; $pageTitle = 'Log in';
$pdo = db(); $error = null;
$nextUrl = safe_go_pro_next($_POST['next'] ?? ($_GET['next'] ?? ''));
if (!empty($_SESSION['google_error'])) { $error = (string)$_SESSION['google_error']; unset($_SESSION['google_error']); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $guard = bot_guard_check('login');
    if (!$pdo) $error = 'Database connect nahi ho raha.';
    elseif ($guard['silent']) $error = 'Email/username ya password ghalat hai.'; // honeypot: bot ko kuch na batao
    elseif (!$guard['ok']) $error = $guard['error'];
    else {
        $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
        $ip = client_ip();
        $locked = false;
        try {
            // 1) Account + IP: 5 ghalat koshishen / 15 min.
            $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip=? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)");
            $st->execute([$email, $ip]);
            $locked = (int)$st->fetchColumn() >= 5;
            // 2) Sirf IP: bohat saari emails try karna (credential stuffing / spraying).
            if (!$locked) {
                [$ipMax, $ipWindow] = security_limit('login_ip_fail');
                $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip=? AND attempted_at > (NOW() - INTERVAL ? SECOND)");
                $st->execute([$ip, $ipWindow]);
                $locked = (int)$st->fetchColumn() >= $ipMax;
            }
        } catch (Throwable $ex) { $locked = false; }
        if ($locked) {
            $error = 'Bohat zyada ghalat koshishen. 15 minute baad dobara try karo.';
            $u = null;
        } else {
        // "@" ho to email, warna username (My Teachers: institute ke banaye teacher accounts — waqax #19).
        $u = false;
        if (strpos($email, '@') !== false) {
            $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();
        } elseif ($email !== '') {
            try {
                $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
                $st->execute([strtolower($email)]);
                $u = $st->fetch();
            } catch (Throwable $ex) { $u = false; } // username column abhi import nahi hua
        }
        // Dummy verify for unknown emails so timing does not reveal registered emails.
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforea1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q';
        if ($u && password_verify(is_string($_POST['password'] ?? null) ? $_POST['password'] : '', $hash)) {
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['user_id'] = (int)$u['id'];
            try { $pdo->prepare('DELETE FROM login_attempts WHERE email=? AND ip=?')->execute([$email, $ip]); } catch (Throwable $ex) {}
            redirect(($u['role'] ?? '') === 'admin' ? 'admin/index.php' : ($nextUrl !== '' ? $nextUrl : 'dashboard.php'));
        }
        if (!$locked) {
            try { $pdo->prepare('INSERT INTO login_attempts (email,ip) VALUES (?,?)')->execute([$email, $ip]); } catch (Throwable $ex) {}
            $error = 'Email/username ya password ghalat hai.';
        }
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<div class="panel" style="max-width:520px;margin:26px auto">
<h1>Log in</h1>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="next" value="<?= e($nextUrl) ?>">
<?= bot_guard_fields('login') ?>
<label for="f-email">Email ya username</label><input id="f-email" type="text" name="email" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($_POST['email'] ?? '') ?>">
<label for="f-password">Password</label><input id="f-password" type="password" name="password" required>
<p><button class="btn" type="submit">Log in</button></p>
</form>
<?= google_button_html($pdo, 'login') ?>
<p><a href="forgot-password.php">Forgot password?</a> · Account nahi hai? <a href="register.php<?= $nextUrl !== '' ? '?next=' . e(urlencode($nextUrl)) : '' ?>">Sign up</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
