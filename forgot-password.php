<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Forgot password';
include __DIR__ . '/includes/header.php';
?>
<h1>Forgot password</h1>
<div class="alert">
Phase 1 stub: XAMPP par mail server nahi hota, is liye ye page email <b>nahi</b> bhejta (fake email nahi dikhayenge).
Live site par yahan email reset-code flow lagega. Abhi ke liye admin se rabta karo
(<?= e(setting('support_email', 'support email admin settings mein hai')) ?>) — admin <b>Admin &gt; Users</b> se aapka password reset kar dega.
</div>
<p><a href="login.php">Wapas log in</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
