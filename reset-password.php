<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Reset password';
$pdo = db(); $error = null; $success = false;
$token = is_string($_POST['token'] ?? $_GET['token'] ?? null) ? (string)($_POST['token'] ?? $_GET['token']) : '';
$validFormat = (bool)preg_match('/\A[a-f0-9]{64}\z/', $token);
$reset = null;
if ($pdo && $validFormat) {
    try {
        $st = $pdo->prepare("SELECT id,user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
        $st->execute([hash('sha256', $token)]);
        $reset = $st->fetch() ?: null;
    } catch (Throwable $ex) { error_log('Password reset token lookup failed: ' . $ex->getMessage()); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    if (!$pdo) $error = 'Service temporary available nahi hai.';
    elseif (!$reset) $error = 'Reset link invalid ya expire ho chuka hai. Naya link mangwao.';
    elseif (strlen($pass) < 12) $error = 'Naya password kam az kam 12 characters ka rakho.';
    elseif ($pass !== $confirm) $error = 'Passwords match nahi karte.';
    else {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT id,user_id FROM password_reset_tokens WHERE id = ? AND token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE");
            $st->execute([(int)$reset['id'], hash('sha256', $token)]);
            $lockedReset = $st->fetch();
            if (!$lockedReset) { $pdo->rollBack(); $error = 'Reset link invalid ya expire ho chuka hai.'; }
            else {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$lockedReset['user_id']]);
                $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([(int)$lockedReset['user_id']]);
                $pdo->prepare('DELETE FROM login_attempts WHERE email = (SELECT email FROM users WHERE id = ?)')->execute([(int)$lockedReset['user_id']]);
                $pdo->commit(); $success = true;
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Password reset completion failed: ' . $ex->getMessage());
            $error = 'Password update nahi ho saka. Dobara try karo.';
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="panel" style="max-width:520px;margin:26px auto">
<h1>Reset password</h1>
<?php if ($success): ?>
<div class="alert ok">Password update ho gaya. Ab naye password se log in karo.</div><p><a class="btn" href="login.php">Log in</a></p>
<?php elseif (!$reset): ?>
<div class="alert err"><?= e($error ?? 'Reset link invalid ya expire ho chuka hai. Naya link mangwao.') ?></div><p><a href="forgot-password.php">Naya reset link mangwao</a></p>
<?php else: ?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
<label for="f-password">Naya password (kam az kam 12 characters)</label><input id="f-password" type="password" name="password" required minlength="12" autocomplete="new-password">
<label for="f-password-confirm">Password dobara likho</label><input id="f-password-confirm" type="password" name="password_confirm" required minlength="12" autocomplete="new-password">
<p><button class="btn" type="submit">Update password</button></p></form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
