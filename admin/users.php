<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Users';
$user = require_admin('../');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'reset_password') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($uid <= 0 || strlen($pass) < 8) {
            flash('Password kam se kam 8 characters rakho.');
        } else {
            $st = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $st->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
            flash($st->rowCount() ? 'Password reset ho gaya. User ko naya password bata do.' : 'User nahi mila.');
        }
    }
    redirect('users.php');
}

$rows = [];
if ($pdo) {
    $rows = $pdo->query(
        "SELECT u.id,u.role,u.name,u.email,u.mobile,u.created_at,
                (SELECT COUNT(*) FROM subscriptions s WHERE s.user_id=u.id AND s.status='active' AND s.expires_at>NOW()) AS active_subs
         FROM users u ORDER BY u.id DESC"
    )->fetchAll();
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Users (<?= count($rows) ?>)</h1><p><a href="index.php">Admin home</a></p>
<p>Password bhool jane par yahan se reset karo (email reset abhi nahi hai).</p>
<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Mobile</th><th>Pro classes</th><th>Password reset</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= (int)$r['id'] ?></td><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td>
  <td><?= e($r['role']) ?></td><td><?= e($r['mobile'] ?? '') ?></td><td><?= (int)$r['active_subs'] ?></td>
  <td><form method="post" style="display:inline" onsubmit="return confirm('Is user ka password reset karun?')"><?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>">
    <input type="password" name="password" placeholder="Naya password (min 8)" required style="width:170px">
    <button class="btn small ghost">Reset</button></form></td>
</tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
