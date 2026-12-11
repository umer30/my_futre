<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Forgot password';
include __DIR__ . '/includes/header.php';
?>
<h1>Forgot password</h1>
<div class="alert">
Phase 1 stub: XAMPP par mail server nahi hota, is liye ye page email <b>nahi</b> bhejta (fake email nahi dikhayenge).
Live site par yahan email reset-code flow lagega. Abhi ke liye admin se rabta karo, ya local test mein
phpMyAdmin se apne user ka <code>password_hash</code> reset karo — README mein tareeqa likha hai.
</div>
<p><a href="login.php">Wapas log in</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
