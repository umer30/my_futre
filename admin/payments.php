<?php
require_once __DIR__ . '/../includes/institute.php';
require_once __DIR__ . '/../includes/referral.php';
require_once __DIR__ . '/../includes/coupon.php';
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
        // Duplicate transaction guard: same txn must not already be verified elsewhere.
        $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE method=? AND transaction_id=? AND status='verified' AND id<>?");
        $st->execute([$pay['method'], $pay['transaction_id'], $pid]);
        if ((int)$st->fetchColumn() > 0) {
            flash('Approve nahi hua: ye Transaction ID pehle hi kisi payment mein verified hai.');
            redirect('payments.php');
        }
        // Expiry from Admin > Settings (pro_valid_until), else +1 year.
        $validUntil = strtotime(setting('pro_valid_until', '31 July 2027') . ' 23:59:59');
        $expiry = ($validUntil && $validUntil > time()) ? date('Y-m-d H:i:s', $validUntil) : date('Y-m-d H:i:s', strtotime('+1 year'));
        $classIds = json_decode($pay['classes_json'], true) ?: [];
        $planType = $pay['plan_type'] ?? 'classes';
        $pdo->beginTransaction();
        try {
            if (in_array($planType, ['institute', 'institute_plus'], true)) {
                if (!institute_tables_ready($pdo)) throw new RuntimeException('institute tables missing');
                $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
                $st->execute([(int)$pay['user_id']]); $owner = $st->fetch();
                $instName = trim((string)($owner['institute_name'] ?? '')) ?: ($owner['name'] ?? 'Institute');
                $instId = institute_create_or_activate($pdo, (int)$pay['user_id'], $instName, $planType,
                    $owner['city'] ?? null, $owner['mobile'] ?? null, $expiry);
                $st = $pdo->prepare('SELECT join_code FROM institutes WHERE id = ?');
                $st->execute([$instId]); $joinCode = $st->fetchColumn();
            } else {
                foreach ($classIds as $cid) {
                    $st = $pdo->prepare("INSERT INTO subscriptions (user_id,class_id,expires_at,status,payment_id) VALUES (?,?,?,'active',?)");
                    $st->execute([(int)$pay['user_id'], (int)$cid, $expiry, $pid]);
                }
            }
            $st = $pdo->prepare("UPDATE payments SET status='verified', verified_at=NOW() WHERE id=? AND status='pending'");
            $st->execute([$pid]);
            if (!$st->rowCount()) throw new RuntimeException('already processed');
            // Referral reward: referred user ki pehli approved payment par
            // commission (tables na hon to chup chaap skip — payment nahi rukta).
            $refReward = referral_reward_for_payment($pdo, $pay);
            // Coupon used_count sirf approval par barhta hai (max_uses guard ke saath).
            $couponUsed = coupon_mark_used($pdo, $pay);
            $pdo->commit();
            $refMsg = $refReward ? ' Referral commission Rs ' . number_format($refReward['amount'], 2) . ' referrer ke balance mein add ho gaya.' : '';
            if ($couponUsed === 'exhausted') $refMsg .= ' WARNING: coupon ' . ($pay['coupon_code'] ?? '') . ' ki max uses limit pehle hi poori thi, used_count nahi barha — Admin > Coupons mein dekho.';
            elseif ($couponUsed === 'counted') $refMsg .= ' Coupon ' . ($pay['coupon_code'] ?? '') . ' ka used count barh gaya.';
            if (in_array($planType, ['institute', 'institute_plus'], true)) {
                flash('Payment approve ho gayi, institute activate ho gaya expiry ' . $expiry . ' tak. Join code: ' . $joinCode . $refMsg);
            } else {
                flash('Payment approve ho gayi, classes activate ho gayin expiry ' . $expiry . ' tak.' . $refMsg);
            }
        } catch (Throwable $ex) { $pdo->rollBack(); flash('Approve fail ho gaya. Agar institute payment hai to pehle database/update-institute-plan.sql import karo.'); }
    } elseif ($pay && $pay['status'] === 'pending' && $action === 'reject') {
        $st = $pdo->prepare("UPDATE payments SET status='rejected', admin_note=? WHERE id=? AND status='pending'");
        $st->execute([trim(is_string($_POST['admin_note'] ?? null) ? $_POST['admin_note'] : '') ?: null, $pid]);
        flash('Payment reject ho gayi.');
    } elseif ($pay && $pay['status'] === 'verified' && $action === 'refund') {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE subscriptions SET status='cancelled' WHERE payment_id=?")->execute([$pid]);
            if (in_array($pay['plan_type'] ?? 'classes', ['institute', 'institute_plus'], true) && institute_tables_ready($pdo)) {
                $pdo->prepare("UPDATE institutes SET status='expired' WHERE owner_user_id=? AND plan=?")
                    ->execute([(int)$pay['user_id'], $pay['plan_type']]);
            }
            $pdo->prepare("UPDATE payments SET status='refunded', admin_note=? WHERE id=? AND status='verified'")
                ->execute([trim(is_string($_POST['admin_note'] ?? null) ? $_POST['admin_note'] : '') ?: 'Refunded', $pid]);
            // Referral commission wapas lo agar abhi payout nahi hua.
            $refCancel = referral_cancel_for_payment($pdo, $pid);
            coupon_mark_unused($pdo, $pay);
            $pdo->commit();
            flash('Payment refund mark ho gayi aur subscriptions/institute access cancel ho gaya.'
                . ($refCancel === 'cancelled' ? ' Referral commission bhi cancel ho gaya.' : '')
                . ($refCancel === 'kept' ? ' WARNING: referral commission pehle hi payout mein ja chuka hai, woh wapas nahi liya ja saka — Admin > Referrals mein dekho.' : ''));
        } catch (Throwable $ex) { $pdo->rollBack(); flash('Refund fail ho gaya.'); }
    }
    redirect('payments.php');
}

$rows = [];
if ($pdo) {
    $statusFilter = in_array($_GET['status'] ?? '', ['pending','verified','rejected','refunded'], true) ? $_GET['status'] : '';
    if ($statusFilter) {
        $st = $pdo->prepare("SELECT p.*, u.name, u.email FROM payments p JOIN users u ON u.id=p.user_id WHERE p.status=? ORDER BY p.created_at DESC");
        $st->execute([$statusFilter]); $rows = $st->fetchAll();
    } else {
        $rows = $pdo->query("SELECT p.*, u.name, u.email FROM payments p JOIN users u ON u.id=p.user_id ORDER BY FIELD(p.status,'pending','verified','rejected','refunded'), p.created_at DESC")->fetchAll();
    }
    $classLabels = [];
    foreach ($pdo->query('SELECT id,label FROM classes')->fetchAll() as $c) $classLabels[(int)$c['id']] = $c['label'];
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Payments queue</h1>
<p><a href="index.php">Admin home</a> · <a href="payments.php">Sab</a> · <a href="payments.php?status=pending">Pending</a> · <a href="payments.php?status=verified">Verified</a> · <a href="payments.php?status=rejected">Rejected</a> · <a href="payments.php?status=refunded">Refunded</a></p>
<p><?= count($rows) ?> payments dikh rahi hain.</p>
<div class="admin-table-wrap"><table>
<tr><th>Date</th><th>User</th><th>Plan / Classes</th><th>Amount</th><th>Method / Txn</th><th>Screenshot</th><th>Status</th><th>Action</th></tr>
<?php foreach ($rows as $p):
  $labels = array_map(fn($cid) => $classLabels[(int)$cid] ?? $cid, json_decode($p['classes_json'], true) ?: []); ?>
<tr>
  <td><?= e($p['created_at']) ?></td>
  <td><?= e($p['name']) ?><br><?= e($p['email']) ?></td>
  <td><?= !empty($p['plan_label']) ? e($p['plan_label']) : e(implode(', ', $labels)) ?></td>
  <td>Rs <?= e(number_format((float)$p['amount'])) ?>
  <?php if (!empty($p['coupon_code'])): ?><br><span class="badge pro"><?= e($p['coupon_code']) ?></span>
  <br><small style="color:var(--muted)">asal Rs <?= e(number_format((float)($p['original_amount'] ?? $p['amount']))) ?>, discount −Rs <?= e(number_format((float)($p['discount_amount'] ?? 0))) ?></small><?php endif; ?></td>
  <td><?= e($p['method']) ?><br><?= e($p['transaction_id']) ?></td>
  <td><?php if (!empty($p['screenshot_path'])): ?><a href="payment-file.php?id=<?= (int)$p['id'] ?>" target="_blank">Dekho</a><?php else: ?>—<?php endif; ?></td>
  <td><?= e($p['status']) ?></td>
  <td>
  <?php if ($p['status'] === 'pending'): ?>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn small" name="action" value="approve">Approve</button></form>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><input name="admin_note" placeholder="Reject note" style="width:120px"><button class="btn small ghost" name="action" value="reject">Reject</button></form>
  <?php elseif ($p['status'] === 'verified'): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Refund mark karun? Subscriptions cancel ho jayengi.')"><?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost" name="action" value="refund">Refund</button></form>
  <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
