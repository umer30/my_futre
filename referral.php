<?php
require_once __DIR__ . '/includes/referral.php';
$base = ''; $pageTitle = 'Referral — dost ko lao, commission kamao';
$user = require_login('');
$pdo = db(); $error = null;
$ready = referral_tables_ready($pdo);
$percent = referral_commission_percent();
$minWithdraw = referral_min_withdraw();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready && ($_POST['action'] ?? '') === 'payout') {
    csrf_check();
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $method = $_POST['method'] ?? '';
    $account = trim(is_string($_POST['account_number'] ?? null) ? $_POST['account_number'] : '');
    $title = trim(is_string($_POST['account_title'] ?? null) ? $_POST['account_title'] : '');
    if (!in_array($method, ['jazzcash', 'easypaisa'], true)) $error = 'Method JazzCash ya Easypaisa select karo.';
    elseif (!preg_match('/^[0-9+\-\s]{10,20}$/', $account)) $error = 'Sahi account number likho (maslan 03XX-XXXXXXX).';
    elseif ($amount < $minWithdraw) $error = 'Minimum withdrawal Rs ' . number_format($minWithdraw) . ' hai.';
    elseif (rate_limit_exceeded('payout_request', rate_limit_keys($user, false))) $error = rate_limit_message('payout_request');
    else {
        rate_limit_hit('payout_request', rate_limit_keys($user, false));
        // Balance check + insert ek transaction mein, user row lock ke saath,
        // taake do requests ek hi balance do dafa reserve na kar lein.
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $st->execute([(int)$user['id']]);
            $stats = referral_stats($pdo, (int)$user['id']);
            if ($amount > $stats['available'] + 0.001) {
                $pdo->rollBack();
                $error = 'Itna balance nahi hai. Available balance Rs ' . number_format($stats['available'], 2) . ' hai.';
            } else {
                $st = $pdo->prepare(
                    "INSERT INTO referral_payouts (user_id, amount, method, account_number, account_title, status)
                     VALUES (?, ?, ?, ?, ?, 'requested')"
                );
                $st->execute([(int)$user['id'], $amount, $method, $account, $title ?: null]);
                $pdo->commit();
                flash('Payout request bhej di hai. Admin verify karke ' . ucfirst($method) . ' par bhej dega.');
                redirect('referral.php');
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Request save nahi hui. Dobara try karo.';
        }
    }
}

$code = $ready ? referral_ensure_code($pdo, $user) : null;
$link = $code ? referral_link_url($code) : '';
$stats = $ready ? referral_stats($pdo, (int)$user['id']) : referral_stats(null, 0);
$referrals = []; $payouts = [];
if ($pdo && $ready) {
    $st = $pdo->prepare(
        'SELECT r.*, u.name AS referred_name FROM referrals r
         JOIN users u ON u.id = r.referred_user_id
         WHERE r.referrer_id = ? ORDER BY r.created_at DESC LIMIT 50'
    );
    $st->execute([(int)$user['id']]); $referrals = $st->fetchAll();
    $st = $pdo->prepare('SELECT * FROM referral_payouts WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
    $st->execute([(int)$user['id']]); $payouts = $st->fetchAll();
}
$waText = $link ? 'Assalam-o-Alaikum! Main Punjab Board ke ready tests aur paper banane ke liye ye site use karta hoon — Class 9, 10, 1st Year, 2nd Year, har chapter ke tests English/Urdu mein. Aap bhi try karein: ' . $link : '';

include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($pdo && !$ready) echo referral_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<h1>Referral — dost ko lao, <?= e(rtrim(rtrim(number_format($percent, 2), '0'), '.')) ?>% commission kamao</h1>
<p>Apna link teachers aur academies ko bhejo. Jo dost is link se signup karke pehli dafa Pro ya Institute Plan le, us ki payment ka <b><?= e(rtrim(rtrim(number_format($percent, 2), '0'), '.')) ?>%</b> aap ko commission milega. Balance Rs <?= e(number_format($minWithdraw)) ?> ya zyada ho to JazzCash/Easypaisa par withdrawal maang sakte ho.</p>

<?php if ($ready && $code): ?>
<div class="panel">
  <h3 style="margin-top:0">Mera referral link</h3>
  <p>Code: <b class="join-code"><?= e($code) ?></b></p>
  <p><input id="ref-link" readonly value="<?= e($link) ?>" style="max-width:560px" onclick="this.select()">
  <button class="btn small" type="button" id="ref-copy">Link copy karo</button>
  <a class="btn small ghost" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(urlencode($waText)) ?>">WhatsApp par bhejo</a></p>
  <p id="ref-copied" class="badge free" hidden>Copy ho gaya!</p>
</div>

<div class="grid">
  <div class="card"><h3>Signups</h3><p style="font-size:28px;margin:0"><?= (int)$stats['signups'] ?></p><p><?= (int)$stats['pending'] ?> ki payment baqi hai</p></div>
  <div class="card"><h3>Paid referrals</h3><p style="font-size:28px;margin:0"><?= (int)$stats['paid_count'] ?></p><p>jin se commission mila</p></div>
  <div class="card"><h3>Total commission</h3><p style="font-size:28px;margin:0">Rs <?= e(number_format($stats['earned'], 2)) ?></p><p>ab tak kamaya</p></div>
  <div class="card"><h3>Available balance</h3><p style="font-size:28px;margin:0">Rs <?= e(number_format($stats['available'], 2)) ?></p><p>withdrawal ke liye tayyar</p></div>
</div>

<h2>Mere referrals</h2>
<?php if (!$referrals): ?><div class="empty-state"><h3>Abhi koi referral nahi</h3><p>Upar wala link doston ko bhejo. Koi signup kare to yahan dikhega.</p></div>
<?php else: ?><table><tr><th>Dost</th><th>Signup date</th><th>Status</th><th>Commission</th></tr>
<?php foreach ($referrals as $r): ?><tr>
  <td><?= e(referral_mask_name((string)$r['referred_name'])) ?></td>
  <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
  <td><span class="badge <?= $r['status'] === 'rewarded' ? 'free' : ($r['status'] === 'cancelled' ? 'lock' : 'pro') ?>"><?= e(referral_status_label($r['status'])) ?></span></td>
  <td><?= $r['status'] === 'rewarded' ? 'Rs ' . e(number_format((float)$r['reward_amount'], 2)) : '—' ?></td>
</tr><?php endforeach; ?>
</table><?php endif; ?>

<h2>Payout maango</h2>
<div class="panel">
<?php if ($stats['available'] < $minWithdraw): ?>
  <p style="margin-top:0">Abhi available balance <b>Rs <?= e(number_format($stats['available'], 2)) ?></b> hai. Withdrawal ke liye kam se kam <b>Rs <?= e(number_format($minWithdraw)) ?></b> chahiye — aur doston ko link bhejo.</p>
<?php else: ?>
  <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="action" value="payout">
  <label for="f-amount">Amount (Rs) — available Rs <?= e(number_format($stats['available'], 2)) ?> tak</label>
  <input id="f-amount" name="amount" type="number" step="0.01" min="<?= e($minWithdraw) ?>" max="<?= e($stats['available']) ?>" value="<?= e($stats['available']) ?>" required style="max-width:260px">
  <label for="f-method">Method</label>
  <select id="f-method" name="method" style="max-width:260px"><option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option></select>
  <label for="f-account-number">Account number *</label><input id="f-account-number" name="account_number" required placeholder="03XX-XXXXXXX" maxlength="30" style="max-width:260px" value="<?= e($_POST['account_number'] ?? ($user['mobile'] ?? '')) ?>">
  <label for="f-account-title">Account title (naam)</label><input id="f-account-title" name="account_title" maxlength="160" style="max-width:320px" value="<?= e($_POST['account_title'] ?? $user['name']) ?>">
  <p><button class="btn" type="submit">Payout request bhejo</button></p>
  </form>
<?php endif; ?>
</div>

<h2>Payout history</h2>
<?php if (!$payouts): ?><div class="empty-state"><h3>Abhi koi payout request nahi</h3><p>Balance jama ho jaye to upar se payout request bhejo.</p></div>
<?php else: ?><table><tr><th>Date</th><th>Amount</th><th>Method</th><th>Account</th><th>Status</th></tr>
<?php foreach ($payouts as $p): ?><tr>
  <td><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
  <td>Rs <?= e(number_format((float)$p['amount'], 2)) ?></td>
  <td><?= e(ucfirst($p['method'])) ?></td>
  <td><?= e($p['account_number']) ?><?= !empty($p['account_title']) ? '<br>' . e($p['account_title']) : '' ?></td>
  <td><span class="badge <?= $p['status'] === 'paid' ? 'free' : ($p['status'] === 'rejected' ? 'lock' : 'pro') ?>"><?= e($p['status'] === 'paid' ? 'Bhej diya gaya' : referral_status_label($p['status'])) ?></span></td>
</tr><?php endforeach; ?>
</table><?php endif; ?>

<script>
document.getElementById('ref-copy').addEventListener('click', function () {
  var input = document.getElementById('ref-link');
  input.select();
  function done(){ document.getElementById('ref-copied').hidden = false; }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(input.value).then(done, function(){ document.execCommand('copy'); done(); });
  } else { document.execCommand('copy'); done(); }
});
</script>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
