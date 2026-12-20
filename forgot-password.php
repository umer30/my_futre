<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Forgot password';
$pdo = db(); $message = null; $formError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $ip = client_ip();
    $message = 'Agar is email par account hai, reset link bhej diya jayega.';
    $guard = bot_guard_check('forgot');
    $ipKeys = rate_limit_keys(null);
    if (!$guard['ok'] && !$guard['silent']) { $message = null; $formError = $guard['error']; }
    elseif (!$guard['silent'] && rate_limit_exceeded('forgot_post', $ipKeys)) { $message = null; $formError = rate_limit_message('forgot_post'); }
    if (!$guard['silent'] && $message !== null) rate_limit_hit('forgot_post', $ipKeys);
    // Honeypot (silent) par wahi generic message, lekin koi token/email nahi.
    if ($guard['ok'] && $message !== null && $pdo && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $st = $pdo->prepare("SELECT COUNT(*) FROM password_reset_tokens WHERE (email = ? OR request_ip = ?) AND created_at > (NOW() - INTERVAL 1 HOUR)");
            $st->execute([$email, $ip]);
            if ((int)$st->fetchColumn() < 3) {
                $st = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $st->execute([$email]);
                $userId = $st->fetchColumn();
                if ($userId !== false) {
                    $rawToken = bin2hex(random_bytes(32));
                    $pdo->prepare('INSERT INTO password_reset_tokens (user_id,email,token_hash,request_ip,expires_at) VALUES (?,?,?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                        ->execute([(int)$userId, $email, hash('sha256', $rawToken), $ip]);
                    $cfg = app_config();
                    $baseUrl = rtrim((string)($cfg['base_url'] ?? ''), '/');
                    $from = (string)($cfg['mail_from'] ?? '');
                    if ($baseUrl !== '' && filter_var($baseUrl, FILTER_VALIDATE_URL) && str_starts_with($baseUrl, 'https://') && filter_var($from, FILTER_VALIDATE_EMAIL)) {
                        $link = $baseUrl . '/reset-password.php?token=' . rawurlencode($rawToken);
                        $subject = 'Password reset — ' . (string)($cfg['app_name'] ?? 'PaperSetter.pk');
                        $body = "Password reset request mili hai. Link 1 hour mein expire ho jayega:\n\n" . $link . "\n\nAgar aap ne request nahi ki, is email ko ignore kar dein.";
                        $headers = "From: " . $from . "\r\nContent-Type: text/plain; charset=UTF-8";
                        if (!mail($email, $subject, $body, $headers)) error_log('Password reset email could not be sent; configure a production mail transport.');
                    } else error_log('Password reset requested but HTTPS base_url / mail_from settings are missing.');
                }
            }
        } catch (Throwable $ex) { error_log('Password reset request failed: ' . $ex->getMessage()); }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="panel" style="max-width:520px;margin:26px auto">
<h1>Forgot password</h1>
<p>Apna account email enter karo. Agar account hai aur email service configured hai, reset link bhej diya jayega.</p>
<?php if ($message): ?><div class="alert"><?= e($message) ?></div><?php endif; ?>
<?php if ($formError): ?><div class="alert err"><?= e($formError) ?></div><?php endif; ?>
<form method="post">
<?= csrf_field() ?>
<?= bot_guard_fields('forgot') ?>
<label for="f-email">Email</label><input id="f-email" type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
<p><button class="btn" type="submit">Send reset link</button></p>
</form>
<p><a href="login.php">Wapas log in</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
