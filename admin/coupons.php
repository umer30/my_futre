<?php
require_once __DIR__ . '/../includes/coupon.php';
$base = '../'; $pageTitle = 'Admin — Coupons';
$user = require_admin('../');
$pdo = db();
$ready = coupon_tables_ready($pdo);
$error = null;
$editId = (int)($_GET['edit'] ?? 0);

function coupon_parse_input(): array {
    $code = coupon_normalize_code(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
    $type = in_array($_POST['discount_type'] ?? '', ['percent', 'fixed'], true) ? $_POST['discount_type'] : 'percent';
    $value = (float)($_POST['discount_value'] ?? 0);
    $applies = in_array($_POST['applies_to'] ?? '', ['all', 'class', 'institute'], true) ? $_POST['applies_to'] : 'all';
    $maxUsesRaw = trim(is_string($_POST['max_uses'] ?? null) ? $_POST['max_uses'] : '');
    $maxUses = $maxUsesRaw === '' ? null : (int)$maxUsesRaw;
    $perUser = (int)($_POST['per_user_limit'] ?? 1);
    $startsRaw = trim(is_string($_POST['starts_at'] ?? null) ? $_POST['starts_at'] : '');
    $expiresRaw = trim(is_string($_POST['expires_at'] ?? null) ? $_POST['expires_at'] : '');
    $starts = $startsRaw === '' ? null : date('Y-m-d H:i:s', strtotime($startsRaw) ?: 0);
    $expires = $expiresRaw === '' ? null : date('Y-m-d 23:59:59', strtotime($expiresRaw) ?: 0);
    $active = !empty($_POST['is_active']) ? 1 : 0;
    return compact('code', 'type', 'value', 'applies', 'maxUses', 'perUser', 'starts', 'expires', 'active');
}

function coupon_validate_input(array $in): ?string {
    if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{1,39}$/', $in['code'])) {
        return 'Code 2-40 characters ka ho, sirf A-Z, 0-9, - aur _ (maslan DEMO20).';
    }
    if ($in['type'] === 'percent' && ($in['value'] < 1 || $in['value'] > 100)) {
        return 'Percent discount 1 se 100 ke darmiyan rakho.';
    }
    if ($in['type'] === 'fixed' && $in['value'] < 1) {
        return 'Fixed discount kam se kam Rs 1 rakho.';
    }
    if ($in['maxUses'] !== null && $in['maxUses'] < 1) return 'Max uses kam se kam 1 rakho, ya khali chhodo (unlimited).';
    if ($in['perUser'] < 1 || $in['perUser'] > 100) return 'Per-user limit 1 se 100 ke darmiyan rakho.';
    if ($in['starts'] && $in['expires'] && $in['expires'] < $in['starts']) return 'Expiry date start date se pehle nahi ho sakti.';
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['coupon_id'] ?? 0);
    if ($action === 'create' || $action === 'update') {
        $in = coupon_parse_input();
        $error = coupon_validate_input($in);
        if (!$error) {
            try {
                if ($action === 'create') {
                    $st = $pdo->prepare(
                        'INSERT INTO coupons (code, discount_type, discount_value, applies_to, max_uses, per_user_limit, starts_at, expires_at, is_active)
                         VALUES (?,?,?,?,?,?,?,?,?)'
                    );
                    $st->execute([$in['code'], $in['type'], $in['value'], $in['applies'], $in['maxUses'], $in['perUser'], $in['starts'], $in['expires'], $in['active']]);
                    flash('Coupon ' . $in['code'] . ' ban gaya (' . coupon_discount_label(['discount_type' => $in['type'], 'discount_value' => $in['value']]) . ').');
                } else {
                    $st = $pdo->prepare(
                        'UPDATE coupons SET code=?, discount_type=?, discount_value=?, applies_to=?, max_uses=?, per_user_limit=?, starts_at=?, expires_at=?, is_active=? WHERE id=?'
                    );
                    $st->execute([$in['code'], $in['type'], $in['value'], $in['applies'], $in['maxUses'], $in['perUser'], $in['starts'], $in['expires'], $in['active'], $id]);
                    flash('Coupon ' . $in['code'] . ' update ho gaya.');
                }
                redirect('coupons.php');
            } catch (PDOException $ex) {
                $error = 'Ye code pehle se maujood hai, doosra code rakho.';
            }
        }
        $editId = $action === 'update' ? $id : 0;
    } elseif ($action === 'toggle' && $id > 0) {
        $pdo->prepare('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('Coupon ki active halat badal gayi.');
        redirect('coupons.php');
    } elseif ($action === 'delete' && $id > 0) {
        $st = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
        $st->execute([$id]); $coupon = $st->fetch();
        if (!$coupon) {
            flash('Coupon nahi mila.');
        } elseif ((int)$coupon['used_count'] > 0) {
            flash('Ye coupon istemal ho chuka hai, delete nahi hoga. Deactivate kar do.');
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE coupon_code = ?');
            $st->execute([$coupon['code']]);
            if ((int)$st->fetchColumn() > 0) {
                flash('Is coupon par payments maujood hain, delete nahi hoga. Deactivate kar do.');
            } else {
                $pdo->prepare('DELETE FROM coupons WHERE id = ? AND used_count = 0')->execute([$id]);
                flash('Coupon ' . $coupon['code'] . ' delete ho gaya.');
            }
        }
        redirect('coupons.php');
    }
}

$coupons = []; $edit = null; $stats = ['active' => 0, 'total_used' => 0, 'total_discount' => 0.0];
if ($pdo && $ready) {
    $coupons = $pdo->query(
        "SELECT c.*,
                (SELECT COUNT(*) FROM payments p WHERE p.coupon_code = c.code AND p.status = 'pending') AS pending_uses,
                (SELECT COALESCE(SUM(p.discount_amount),0) FROM payments p WHERE p.coupon_code = c.code AND p.status = 'verified') AS verified_discount
         FROM coupons c ORDER BY c.is_active DESC, c.created_at DESC"
    )->fetchAll();
    foreach ($coupons as $c) {
        if (!empty($c['is_active'])) $stats['active']++;
        $stats['total_used'] += (int)$c['used_count'];
        $stats['total_discount'] += (float)$c['verified_discount'];
        if ($editId > 0 && (int)$c['id'] === $editId) $edit = $c;
    }
}
$form = $edit ?: ['id' => 0, 'code' => '', 'discount_type' => 'percent', 'discount_value' => 20,
    'applies_to' => 'all', 'max_uses' => '', 'per_user_limit' => 1,
    'starts_at' => '', 'expires_at' => '', 'is_active' => 1];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error) {
    $in = coupon_parse_input();
    $form = ['id' => $editId, 'code' => $in['code'], 'discount_type' => $in['type'],
        'discount_value' => $in['value'], 'applies_to' => $in['applies'],
        'max_uses' => $in['maxUses'] ?? '', 'per_user_limit' => $in['perUser'],
        'starts_at' => $in['starts'] ?? '', 'expires_at' => $in['expires'] ?? '', 'is_active' => $in['active']];
}

include __DIR__ . '/../includes/header.php';
if ($pdo && !$ready) echo coupon_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<h1>Coupons</h1>
<p><a href="index.php">Admin home</a> · <a href="payments.php">Payments</a></p>
<p style="color:var(--muted)">Discount code checkout par lagta hai (class bundle + institute plans).
Used count sirf payment <b>approve</b> honay par barhta hai; refund par kam ho jata hai.
Payable kam se kam Rs 1 rehta hai, is liye 100% coupon par bhi screenshot lazmi hai.
Example coupon <b>DEMO20</b> pehle se bana hai — chaho to deactivate/delete kar do.</p>

<?php if ($ready): ?>
<div class="grid">
  <div class="card"><h3>Active coupons</h3><p style="font-size:28px;margin:0"><?= (int)$stats['active'] ?></p></div>
  <div class="card"><h3>Total istemal (approved)</h3><p style="font-size:28px;margin:0"><?= (int)$stats['total_used'] ?></p></div>
  <div class="card"><h3>Total discount diya</h3><p style="font-size:28px;margin:0">Rs <?= e(number_format($stats['total_discount'])) ?></p></div>
</div>

<div class="panel" style="max-width:640px;margin-top:22px">
<h2 style="margin-top:0"><?= $edit ? 'Coupon edit karo' : 'Naya coupon banao' ?></h2>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="coupon_id" value="<?= (int)$form['id'] ?>">
<label>Code (uppercase ho jayega)</label>
<input name="code" required maxlength="40" placeholder="Maslan DEMO20" value="<?= e($form['code']) ?>" style="text-transform:uppercase">
<label>Discount type</label>
<select name="discount_type">
  <option value="percent" <?= $form['discount_type'] === 'percent' ? 'selected' : '' ?>>Percent (%)</option>
  <option value="fixed" <?= $form['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed (Rs)</option>
</select>
<label>Discount value (percent 1-100, ya Rs)</label>
<input type="number" name="discount_value" required min="1" step="any" value="<?= e($form['discount_value']) ?>">
<label>Kis plan par lagega?</label>
<select name="applies_to">
  <option value="all" <?= $form['applies_to'] === 'all' ? 'selected' : '' ?>>Sab plans</option>
  <option value="class" <?= $form['applies_to'] === 'class' ? 'selected' : '' ?>>Sirf class bundle</option>
  <option value="institute" <?= $form['applies_to'] === 'institute' ? 'selected' : '' ?>>Sirf institute plans</option>
</select>
<label>Max uses, kul (khali = unlimited)</label>
<input type="number" name="max_uses" min="1" value="<?= e($form['max_uses'] ?? '') ?>">
<label>Per-user limit</label>
<input type="number" name="per_user_limit" required min="1" max="100" value="<?= e($form['per_user_limit']) ?>">
<label>Start date (optional)</label>
<input type="date" name="starts_at" value="<?= e(!empty($form['starts_at']) ? date('Y-m-d', strtotime($form['starts_at'])) : '') ?>">
<label>Expiry date (optional, us din ke aakhir tak)</label>
<input type="date" name="expires_at" value="<?= e(!empty($form['expires_at']) ? date('Y-m-d', strtotime($form['expires_at'])) : '') ?>">
<div><label style="font-weight:normal"><input type="checkbox" name="is_active" value="1" <?= !empty($form['is_active']) ? 'checked' : '' ?>> Active hai</label></div>
<p><button class="btn" type="submit" name="action" value="<?= $edit ? 'update' : 'create' ?>"><?= $edit ? 'Update karo' : 'Coupon banao' ?></button>
<?php if ($edit): ?> <a class="btn ghost" href="coupons.php">Cancel</a><?php endif; ?></p>
</form>
</div>

<h2>Saaray coupons</h2>
<?php if (!$coupons): ?><p>Abhi koi coupon nahi bana.</p>
<?php else: ?><table>
<tr><th>Code</th><th>Discount</th><th>Plans</th><th>Istemaal</th><th>Discount diya</th><th>Expiry</th><th>Status</th><th>Action</th></tr>
<?php foreach ($coupons as $c): ?>
<tr>
  <td><b><?= e($c['code']) ?></b></td>
  <td><?= e(coupon_discount_label($c)) ?></td>
  <td><?= e(coupon_applies_label($c['applies_to'])) ?></td>
  <td><?= (int)$c['used_count'] ?><?= $c['max_uses'] !== null ? ' / ' . (int)$c['max_uses'] : ' / unlimited' ?>
      <?php if ((int)$c['pending_uses'] > 0): ?><br><small style="color:var(--muted)"><?= (int)$c['pending_uses'] ?> pending</small><?php endif; ?>
      <br><small style="color:var(--muted)">per user <?= (int)$c['per_user_limit'] ?></small></td>
  <td>Rs <?= e(number_format((float)$c['verified_discount'])) ?></td>
  <td><?= !empty($c['expires_at']) ? e(date('d M Y', strtotime($c['expires_at']))) : '—' ?></td>
  <td><span class="badge <?= !empty($c['is_active']) ? 'free' : 'lock' ?>"><?= !empty($c['is_active']) ? 'Active' : 'Band' ?></span></td>
  <td>
    <a class="btn small ghost" href="coupons.php?edit=<?= (int)$c['id'] ?>">Edit</a>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>"><button class="btn small ghost" name="action" value="toggle"><?= !empty($c['is_active']) ? 'Deactivate' : 'Activate' ?></button></form>
    <?php if ((int)$c['used_count'] === 0): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Coupon delete karun?')"><?= csrf_field() ?><input type="hidden" name="coupon_id" value="<?= (int)$c['id'] ?>"><button class="btn small ghost btn-delete" name="action" value="delete">Delete</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</table><?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
