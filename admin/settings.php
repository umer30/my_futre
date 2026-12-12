<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Settings';
$user = require_admin('../');
$pdo = db();

// Editable settings with labels. Prices/wallet/expiry were phpMyAdmin-only before.
$fields = [
    'wallet_number' => 'JazzCash / Easypaisa number (checkout par dikhta hai)',
    'price_1_class' => 'Price — 1 class (Rs)',
    'price_2_class' => 'Price — 2 classes (Rs)',
    'price_3_class' => 'Price — 3 classes (Rs)',
    'price_4_class' => 'Price — 4 classes (Rs)',
    'pro_valid_until' => 'Pro valid until (maslan: 31 July 2027)',
    'word_daily_limit' => 'Word download daily limit (Pro)',
    'support_email' => 'Support email',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $st = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($fields as $key => $label) {
        $val = trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
        if (str_starts_with($key, 'price_') || $key === 'word_daily_limit') {
            $val = (string)max(0, (int)$val);
        }
        $st->execute([$key, $val]);
    }
    flash('Settings save ho gayin.');
    redirect('settings.php');
}

include __DIR__ . '/../includes/header.php';
?>
<h1>Settings</h1><p><a href="index.php">Admin home</a></p>
<?php if (str_contains(setting('wallet_number', ''), '03XX')): ?>
<div class="alert err">Wallet number abhi placeholder hai — apna asal JazzCash/Easypaisa number yahan lagao, warna users payment nahi bhej sakenge.</div>
<?php endif; ?>
<form method="post"><?= csrf_field() ?>
<?php foreach ($fields as $key => $label): ?>
<label><?= e($label) ?></label>
<input name="<?= e($key) ?>" value="<?= e(setting($key, '')) ?>">
<?php endforeach; ?>
<p><button class="btn" type="submit">Save settings</button></p>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
