<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Go Pro — Payment';
$user = require_login('');
$pdo = db(); $error = null;
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $validIds = array_map(fn($c) => (int)$c['id'], $classes);
    $classIds = array_values(array_intersect(array_unique(array_map('intval', is_array($_POST['class_ids'] ?? null) ? $_POST['class_ids'] : [])), $validIds));
    $method = in_array($_POST['method'] ?? '', ['jazzcash','easypaisa'], true) ? $_POST['method'] : '';
    $txn = trim(is_string($_POST['transaction_id'] ?? null) ? $_POST['transaction_id'] : '');
    if (!$pdo) $error = 'Database connect nahi ho raha.';
    elseif (!$classIds || count($classIds) > 4) $error = 'Kam se kam 1 class select karo.';
    elseif (!$method) $error = 'Payment method select karo.';
    elseif ($txn === '' || strlen($txn) > 120) $error = 'Transaction ID likho (max 120 characters).';
    elseif (bundle_price(count($classIds)) <= 0) $error = 'Price setting theek nahi hai, admin se rabta karo.';
    else {
        // Same transaction ID must never be reused (any user, any status except rejected).
        $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE method=? AND transaction_id=? AND status<>'rejected'");
        $st->execute([$method, $txn]);
        if ((int)$st->fetchColumn() > 0) {
            $error = 'Ye Transaction ID pehle se submit ho chuki hai. Agar payment aapki hai to admin se rabta karo.';
        }
        // Classes already owned or already pending verification.
        if (!$error) {
            foreach ($classIds as $cid) {
                if (has_active_subscription($user, $cid)) { $error = 'Ek selected class ki Pro subscription pehle se active hai, woh class dobara mat khareedo.'; break; }
            }
        }
        if (!$error) {
            $st = $pdo->prepare("SELECT classes_json FROM payments WHERE user_id=? AND status='pending'");
            $st->execute([(int)$user['id']]);
            foreach ($st->fetchAll() as $row) {
                $pending = json_decode($row['classes_json'], true) ?: [];
                if (array_intersect($classIds, array_map('intval', $pending))) {
                    $error = 'In classes ki ek payment pehle se pending hai. Admin verify kare to dobara submit karna.';
                    break;
                }
            }
        }
    }
    if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $classIds && $method && $txn !== '') {
        $err = null;
        $path = store_image_upload($_FILES['screenshot'] ?? [], 'payments', $err);
        if (!$path) $error = 'Screenshot: ' . $err;
        else {
            $amount = bundle_price(count($classIds));
            $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status) VALUES (?,?,?,?,?,?,?)');
            $st->execute([(int)$user['id'], $amount, json_encode($classIds), $method, $txn, $path, 'pending']);
            flash('Payment submit ho gayi (Rs ' . number_format($amount) . '). Admin verify karke class activate karega.');
            redirect('dashboard.php');
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<h1>Go Pro — manual payment</h1>
<p>Pehle is number par payment bhejo, phir screenshot upload karo:</p>
<div class="card">
  <p><b>JazzCash / Easypaisa:</b> <?= e(setting('wallet_number', '03XX-XXXXXXX (admin settings mein apna number lagao)')) ?></p>
  <p>1 class Rs <?= e(number_format(bundle_price(1))) ?> · 2 classes Rs <?= e(number_format(bundle_price(2))) ?> · 3 classes Rs <?= e(number_format(bundle_price(3))) ?> · 4 classes Rs <?= e(number_format(bundle_price(4))) ?></p>
</div>
<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<label>Class(es) select karo</label>
<?php foreach ($classes as $c): ?>
  <?php $owned = has_active_subscription($user, (int)$c['id']); ?>
  <div><label style="font-weight:normal"><input type="checkbox" name="class_ids[]" value="<?= (int)$c['id'] ?>" <?= $owned ? 'disabled' : '' ?>> <?= e($c['label']) ?><?= $owned ? ' — Pro active hai' : '' ?></label></div>
<?php endforeach; ?>
<label>Method</label>
<select name="method"><option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option></select>
<label>Transaction ID</label><input name="transaction_id" required>
<label>Payment screenshot (JPG/PNG/WebP, max 2 MB)</label><input type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" required>
<p><button class="btn" type="submit">Payment submit karo</button></p>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
