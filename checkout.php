<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Go Pro — Payment';
$user = require_login('');
$pdo = db(); $error = null;
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $validIds = array_map(fn($c) => (int)$c['id'], $classes);
    $classIds = array_values(array_intersect(array_unique(array_map('intval', $_POST['class_ids'] ?? [])), $validIds));
    $method = in_array($_POST['method'] ?? '', ['jazzcash','easypaisa'], true) ? $_POST['method'] : '';
    $txn = trim($_POST['transaction_id'] ?? '');
    if (!$pdo) $error = 'Database connect nahi ho raha.';
    elseif (!$classIds || count($classIds) > 4) $error = 'Kam se kam 1 class select karo.';
    elseif (!$method) $error = 'Payment method select karo.';
    elseif ($txn === '') $error = 'Transaction ID likho.';
    else {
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
  <div><label style="font-weight:normal"><input type="checkbox" name="class_ids[]" value="<?= (int)$c['id'] ?>"> <?= e($c['label']) ?></label></div>
<?php endforeach; ?>
<label>Method</label>
<select name="method"><option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option></select>
<label>Transaction ID</label><input name="transaction_id" required>
<label>Payment screenshot (JPG/PNG/WebP, max 2 MB)</label><input type="file" name="screenshot" accept="image/jpeg,image/png,image/webp" required>
<p><button class="btn" type="submit">Payment submit karo</button></p>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
