<?php
require_once __DIR__ . '/../includes/referral.php';
$base = '../'; $pageTitle = 'Admin — Referrals';
$user = require_admin('../');
$pdo = db();
$ready = referral_tables_ready($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $payoutId = (int)($_POST['payout_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($payoutId > 0 && in_array($action, ['payout_paid', 'payout_reject'], true)) {
        // Row lock ke saath status badlo taake double-click par do dafa na ho.
        // Reject par balance khud release ho jata hai, kyunke available
        // balance sirf requested + paid payouts ko minus karta hai.
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM referral_payouts WHERE id = ? FOR UPDATE');
            $st->execute([$payoutId]);
            $payout = $st->fetch();
            if (!$payout || $payout['status'] !== 'requested') {
                $pdo->rollBack();
                flash('Ye payout request pehle hi process ho chuki hai.');
            } elseif ($action === 'payout_paid') {
                $pdo->prepare("UPDATE referral_payouts SET status = 'paid', paid_at = NOW() WHERE id = ? AND status = 'requested'")
                    ->execute([$payoutId]);
                $pdo->commit();
                flash('Payout paid mark ho gaya: Rs ' . number_format((float)$payout['amount'], 2) . ' (' . ucfirst($payout['method']) . ' ' . $payout['account_number'] . ').');
            } else {
                $pdo->prepare("UPDATE referral_payouts SET status = 'rejected' WHERE id = ? AND status = 'requested'")
                    ->execute([$payoutId]);
                $pdo->commit();
                flash('Payout reject ho gaya, amount user ke available balance mein wapas aa gaya.');
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('Payout update fail ho gaya. Dobara try karo.');
        }
    }
    redirect('referrals.php');
}

$totals = ['referrals' => 0, 'rewarded' => 0, 'commission' => 0.0, 'pending_payouts' => 0, 'pending_amount' => 0.0, 'paid_amount' => 0.0];
$referrals = []; $payouts = [];
if ($pdo && $ready) {
    $row = $pdo->query(
        "SELECT COUNT(*) AS referrals, SUM(status = 'rewarded') AS rewarded,
                COALESCE(SUM(CASE WHEN status = 'rewarded' THEN reward_amount ELSE 0 END), 0) AS commission
         FROM referrals"
    )->fetch() ?: [];
    $totals['referrals'] = (int)($row['referrals'] ?? 0);
    $totals['rewarded'] = (int)($row['rewarded'] ?? 0);
    $totals['commission'] = (float)($row['commission'] ?? 0);
    $row = $pdo->query(
        "SELECT SUM(status = 'requested') AS pending_payouts,
                COALESCE(SUM(CASE WHEN status = 'requested' THEN amount ELSE 0 END), 0) AS pending_amount,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) AS paid_amount
         FROM referral_payouts"
    )->fetch() ?: [];
    $totals['pending_payouts'] = (int)($row['pending_payouts'] ?? 0);
    $totals['pending_amount'] = (float)($row['pending_amount'] ?? 0);
    $totals['paid_amount'] = (float)($row['paid_amount'] ?? 0);

    $payouts = $pdo->query(
        "SELECT p.*, u.name, u.email FROM referral_payouts p
         JOIN users u ON u.id = p.user_id
         ORDER BY FIELD(p.status, 'requested', 'paid', 'rejected'), p.created_at DESC LIMIT 100"
    )->fetchAll();
    $referrals = $pdo->query(
        "SELECT r.*, a.name AS referrer_name, a.email AS referrer_email,
                b.name AS referred_name, b.email AS referred_email
         FROM referrals r
         JOIN users a ON a.id = r.referrer_id
         JOIN users b ON b.id = r.referred_user_id
         ORDER BY r.created_at DESC LIMIT 100"
    )->fetchAll();
}

include __DIR__ . '/../includes/header.php';
if ($pdo && !$ready) echo referral_setup_notice();
?>
<h1>Referrals</h1>
<p><a href="index.php">Admin home</a> · <a href="settings.php">Commission settings</a>
(commission <?= e(rtrim(rtrim(number_format(referral_commission_percent(), 2), '0'), '.')) ?>%, minimum withdrawal Rs <?= e(number_format(referral_min_withdraw())) ?>)</p>

<?php if ($ready): ?>
<div class="grid">
  <div class="card"><h3>Total referrals</h3><p style="font-size:28px;margin:0"><?= (int)$totals['referrals'] ?></p></div>
  <div class="card"><h3>Rewarded</h3><p style="font-size:28px;margin:0"><?= (int)$totals['rewarded'] ?></p><p>paid referrals</p></div>
  <div class="card"><h3>Total commission</h3><p style="font-size:28px;margin:0">Rs <?= e(number_format($totals['commission'], 2)) ?></p></div>
  <div class="card"><h3>Pending payouts</h3><p style="font-size:28px;margin:0"><?= (int)$totals['pending_payouts'] ?></p><p>Rs <?= e(number_format($totals['pending_amount'], 2)) ?> bhejna hai · ab tak paid Rs <?= e(number_format($totals['paid_amount'], 2)) ?></p></div>
</div>

<h2>Payout requests</h2>
<?php if (!$payouts): ?><p>Abhi koi payout request nahi.</p>
<?php else: ?><table><tr><th>Date</th><th>User</th><th>Amount</th><th>Method / Account</th><th>Status</th><th>Action</th></tr>
<?php foreach ($payouts as $p): ?><tr>
  <td><?= e($p['created_at']) ?></td>
  <td><?= e($p['name']) ?><br><?= e($p['email']) ?></td>
  <td>Rs <?= e(number_format((float)$p['amount'], 2)) ?></td>
  <td><?= e(ucfirst($p['method'])) ?><br><?= e($p['account_number']) ?><?= !empty($p['account_title']) ? '<br>' . e($p['account_title']) : '' ?></td>
  <td><span class="badge <?= $p['status'] === 'paid' ? 'free' : ($p['status'] === 'rejected' ? 'lock' : 'pro') ?>"><?= e(ucfirst($p['status'])) ?></span></td>
  <td>
  <?php if ($p['status'] === 'requested'): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Paisa bhej diya hai? Paid mark karun?')"><?= csrf_field() ?><input type="hidden" name="payout_id" value="<?= (int)$p['id'] ?>"><button class="btn small" name="action" value="payout_paid">Paid mark karo</button></form>
    <form method="post" style="display:inline" onsubmit="return confirm('Payout reject karun? Amount user ke balance mein wapas jayega.')"><?= csrf_field() ?><input type="hidden" name="payout_id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost" name="action" value="payout_reject">Reject</button></form>
  <?php endif; ?>
  </td>
</tr><?php endforeach; ?>
</table><?php endif; ?>

<h2>Saaray referrals</h2>
<?php if (!$referrals): ?><p>Abhi koi referral signup nahi.</p>
<?php else: ?><table><tr><th>Date</th><th>Referrer</th><th>Referred user</th><th>Status</th><th>Commission</th></tr>
<?php foreach ($referrals as $r): ?><tr>
  <td><?= e($r['created_at']) ?></td>
  <td><?= e($r['referrer_name']) ?><br><?= e($r['referrer_email']) ?></td>
  <td><?= e($r['referred_name']) ?><br><?= e($r['referred_email']) ?></td>
  <td><span class="badge <?= $r['status'] === 'rewarded' ? 'free' : ($r['status'] === 'cancelled' ? 'lock' : 'pro') ?>"><?= e(referral_status_label($r['status'])) ?></span></td>
  <td><?= $r['status'] === 'rewarded' ? 'Rs ' . e(number_format((float)$r['reward_amount'], 2)) : '—' ?></td>
</tr><?php endforeach; ?>
</table><?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
