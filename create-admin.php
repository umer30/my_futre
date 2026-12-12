<?php
// One-time setup: creates the FIRST admin only. Refuses to run if an admin already exists.
// After creating your admin, delete this file from a live server.
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Create admin';
$pdo = db(); $error = null; $adminExists = false;
if ($pdo) {
    try { $adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0; }
    catch (Throwable $ex) { $adminExists = false; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && !$adminExists) {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($pass !== ($_POST['password_confirm'] ?? '')) {
        $error = 'Password match nahi kar raha, dobara likho.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        $error = 'Naam, sahi email aur min 8 character password zaroori hai.';
    } else {
        try {
            $st = $pdo->prepare("INSERT INTO users (role,name,email,password_hash) VALUES ('admin',?,?,?)");
            $st->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Admin ban gaya. Ab log in karo, aur live server par create-admin.php delete kar do.');
            redirect('login.php');
        } catch (PDOException $ex) { $error = 'Ye email pehle se registered hai.'; }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
elseif ($adminExists) echo '<div class="alert">Admin pehle se maujood hai, ye setup page band hai. <a href="login.php">Log in karo</a>.</div>';
else {
    if ($error) echo '<div class="alert err">' . e($error) . '</div>';
    ?>
    <h1>Pehla admin banao</h1>
    <form method="post"><?= csrf_field() ?>
      <label>Name</label><input name="name" required>
      <label>Email</label><input type="email" name="email" required>
      <label>Password (min 8)</label><input type="password" name="password" required>
      <label>Confirm password</label><input type="password" name="password_confirm" required>
      <p><button class="btn" type="submit">Admin banao</button></p>
    </form>
    <?php
}
include __DIR__ . '/includes/footer.php';
