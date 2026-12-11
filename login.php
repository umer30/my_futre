<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Log in';
$pdo = db(); $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$pdo) $error = 'Database connect nahi ho raha.';
    else {
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([trim($_POST['email'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            redirect(($u['role'] ?? '') === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
        $error = 'Email ya password ghalat hai.';
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<h1>Log in</h1>
<form method="post">
<?= csrf_field() ?>
<label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
<label>Password</label><input type="password" name="password" required>
<p><button class="btn" type="submit">Log in</button></p>
</form>
<p><a href="forgot-password.php">Forgot password?</a> · Account nahi hai? <a href="register.php">Sign up</a></p>
<?php include __DIR__ . '/includes/footer.php'; ?>
