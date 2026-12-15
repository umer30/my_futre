<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Log in';
$pdo = db(); $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$pdo) {
        $error = 'Service temporary available nahi hai. Thori dair baad try karo.';
    } else {
        $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $locked = false;
        try {
            // Limits apply across IPs for one account and across accounts for one IP.
            $st = $pdo->prepare("SELECT
                SUM(email = ?) AS email_attempts,
                SUM(ip = ?) AS ip_attempts
                FROM login_attempts
                WHERE attempted_at > (NOW() - INTERVAL 15 MINUTE)
                  AND (email = ? OR ip = ?)");
            $st->execute([$email, $ip, $email, $ip]);
            $limits = $st->fetch() ?: [];
            $locked = (int)($limits['email_attempts'] ?? 0) >= 10 || (int)($limits['ip_attempts'] ?? 0) >= 30;
            $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 2 DAY)");
        } catch (Throwable $ex) {
            error_log('Login throttle check failed: ' . $ex->getMessage());
            $error = 'Login security check fail hua. Admin se rabta karo.';
        }

        if ($error === null && $locked) {
            $error = 'Bohat zyada login koshishen. 15 minute baad dobara try karo.';
        } elseif ($error === null) {
            try {
                $st = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $st->execute([$email]);
                $u = $st->fetch();
                // Run password verification even when the account does not exist.
                $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
                $hash = is_array($u) && isset($u['password_hash']) ? $u['password_hash'] : $dummyHash;
                $valid = password_verify($password, $hash);

                if (is_array($u) && $valid) {
                    session_regenerate_id(true);
                    unset($_SESSION['csrf']);
                    $_SESSION['user_id'] = (int)$u['id'];
                    $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
                    redirect(($u['role'] ?? '') === 'admin' ? 'admin/index.php' : 'dashboard.php');
                }

                $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
                $error = 'Email ya password ghalat hai.';
            } catch (Throwable $ex) {
                error_log('Login processing failed: ' . $ex->getMessage());
                $error = 'Login process nahi ho saka. Thori dair baad try karo.';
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
<label>Email</label><input type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
<label>Password</label><input type="password" name="password" required autocomplete="current-password">
<p><button class="btn" type="submit">Log in</button></p>
</form>
<p><a href="forgot-password.php">Forgot password?</a> · Account nahi hai? <a href="register.php">Sign up</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
