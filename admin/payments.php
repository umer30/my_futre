<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Payments';
$user = require_admin('../');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $pid = (int)($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $st = $pdo->prepare('SELECT * FROM payments WHERE id=?');
    $st->execute([$pid]); $pay = $st->fetch();
    if ($pay && $pay['status'] === 'pending' && $action === 'approve') {
        // Expiry: 31 July 2027, or +1 year if that date has passed. Documented in README.
        $expiry = strtotime('2027-07-31 23:59:59') > time() ? '2027-07-31 23:59:59' : date('Y-m-d H:i:s', strtotime('+1 year'));
        $classIds = json_decode($pay['classes_json'], true) ?: [];
        $pdo->beginTransaction();
        try {
            foreach ($classIds as $cid) {
                $st = $pdo->prepare("INSERT INTO subscriptions (user_id,class_id,expires_at,status,payment_id) VALUES (?,?,?,'active',?)");
                $st->execute([(int)$pay['user_id'], (int)$cid, $expiry, $pid]);
            }
            $st = $pdo->prepare("UPDATE payments SET status='verified', verified_at=NOW() WHERE id=?");
            $st->execute([$pid]);
            $pdo->commit();
            flash('Payment approve ho gayi, classes activate ho gayin expiry ' . $expiry . ' tak.');
        } catch (Throwable $ex) { $pdo->rollBack(); flash('Approve fail ho gaya.'); }
    } elseif ($pay && $pay['status'] === 'pending' && $action === 'reject') {
        $st = $pdo->prepare("UPDATE payments SET status='rejected', admin_note=? WHERE id=?");
        $st->execute([trim($_POST['admin_note'] ?? '') ?: null, $pid]);
        flash('Payment reject ho gayi.');
    }
    redirect('payments.php');
}

$rows = [];
if ($pdo) {
    $rows = $pdo->query("SELECT p.*, u.name, u.email FROM payments p JOIN users u ON u.id=p.user_id ORDER BY FIELD(p.status,'pending','verified','rejected','refunded'), p.created_at DESC LIMIT 50")->fetchAll();
    $classLabels = [];
    foreach ($pdo->query('SELECT id,label FROM classes')->fetchAll() as $c) $classLabels[(int)$c['id']] = $c['label'];
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Payments queue</h1>
<p><a href="index.php">Admin home</a></p>
<table>
<tr><th>Date</th><th>User</th><th>Classes</th><th>Amount</th><th>Method / Txn</th><th>Screenshot</th><th>Status</th><th>Action</th></tr>
<?php foreach ($rows as $p):
  $labels = array_map(fn($cid) => $classLabels[(int)$cid] ?? $cid, json_decode($p['classes_json'], true) ?: []); ?>
<tr>
  <td><?= e($p['created_at']) ?></td>
  <td><?= e($p['name']) ?><br><?= e($p['email']) ?></td>
  <td><?= e(implode(', ', $labels)) ?></td>
  <td>Rs <?= e(number_format((float)$p['amount'])) ?></td>
  <td><?= e($p['method']) ?><br><?= e($p['transaction_id']) ?></td>
  <td><?php if (!empty($p['screenshot_path'])): ?><a href="payment-file.php?id=<?= (int)$p['id'] ?>" target="_blank">Dekho</a><?php else: ?>—<?php endif; ?></td>
  <td><?= e($p['status']) ?></td>
  <td>
  <?php if ($p['status'] === 'pending'): ?>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn small" name="action" value="approve">Approve</button></form>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><input name="admin_note" placeholder="Reject note" style="width:120px"><button class="btn small ghost" name="action" value="reject">Reject</button></form>
  <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
