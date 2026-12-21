<?php
require_once __DIR__ . '/../includes/boards.php';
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
    } elseif (($_POST['action'] ?? '') === 'reset_brand' && profile_columns_ready($pdo)) {
        // Institute profile: Pro user ki naam/logo badalne ki ginti 0 (Support par asal wajah dekh kar)
        $st = $pdo->prepare('UPDATE users SET brand_changes = 0 WHERE id = ?');
        $st->execute([(int)($_POST['user_id'] ?? 0)]);
        flash($st->rowCount() ? 'Naam/logo badalne ki ginti 0 ho gayi.' : 'Ginti pehle hi 0 thi ya user nahi mila.');
    }
    redirect('users.php');
}

$rows = [];
$brandCol = profile_columns_ready($pdo);
$boardCol = user_board_column_ready($pdo) && boards_table_ready($pdo);
$brandLimitSetting = max(0, (int)setting('brand_change_limit', '3'));
if ($pdo) {
    $rows = $pdo->query(
        "SELECT u.id,u.role,u.name,u.email,u.mobile,u.created_at," . ($brandCol ? 'u.brand_changes,' : '')
        . ($boardCol ? 'bd.name AS board_name,' : "'' AS board_name,") . "
                (SELECT COUNT(*) FROM subscriptions s WHERE s.user_id=u.id AND s.status='active' AND s.expires_at>NOW()) AS active_subs
         FROM users u" . ($boardCol ? ' LEFT JOIN boards bd ON bd.id = u.board_id' : '') . " ORDER BY u.id DESC"
    )->fetchAll();
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Users (<?= count($rows) ?>)</h1><p><a href="index.php">Admin home</a></p>
<p>Password bhool jane par yahan se reset karo (email reset abhi nahi hai).</p>
<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Board</th><th>Mobile</th><th>Pro classes</th><?php if ($brandCol): ?><th>Naam/logo badla</th><?php endif; ?><th>Password reset</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= (int)$r['id'] ?></td><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td>
  <td><?= e($r['role']) ?></td><td><?= e(($r['board_name'] ?? '') !== '' ? $r['board_name'] . ' Board' : '—') ?></td><td><?= e($r['mobile'] ?? '') ?></td><td><?= (int)$r['active_subs'] ?></td>
  <?php if ($brandCol): ?><td><?= (int)$r['brand_changes'] ?><?= $brandLimitSetting > 0 ? ' / ' . $brandLimitSetting : '' ?><?php if ((int)$r['brand_changes'] > 0): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Is user ki naam/logo badalne ki ginti 0 karun?')"><?= csrf_field() ?><input type="hidden" name="action" value="reset_brand"><input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Reset</button></form><?php endif; ?></td><?php endif; ?>
  <td><form method="post" style="display:inline" onsubmit="return confirm('Is user ka password reset karun?')"><?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int)$r['id'] ?>">
    <input type="password" name="password" placeholder="Naya password (min 8)" required style="width:170px">
    <button class="btn small ghost">Reset</button></form></td>
</tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
