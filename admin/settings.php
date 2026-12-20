<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Settings';
$user = require_admin('../');
$pdo = db();

// Editable settings with labels. Prices/wallet/expiry were phpMyAdmin-only before.
$fields = [
    'wallet_number' => 'JazzCash / Easypaisa number (purana combined — neeche alag number na hon to yehi istemal hota hai)',
    'jazzcash_number' => 'JazzCash number (khaali = popup mein nahi dikhega)',
    'easypaisa_number' => 'Easypaisa number (khaali = popup mein nahi dikhega)',
    'sadapay_number' => 'SadaPay number (khaali = popup mein nahi dikhega)',
    'nayapay_number' => 'NayaPay number (khaali = popup mein nahi dikhega)',
    'upaisa_number' => 'UPaisa number (khaali = popup mein nahi dikhega)',
    'raast_id' => 'Raast ID (khaali = popup mein nahi dikhega)',
    'payment_account_title' => 'Payment account title — sab methods ke liye (popup mein dikhta hai, maslan apna naam)',
    'easypaisa_title' => 'Easypaisa account title (khaali = upar wala general title)',
    'jazzcash_title' => 'JazzCash account title (khaali = general title)',
    'sadapay_title' => 'SadaPay account title (khaali = general title)',
    'nayapay_title' => 'NayaPay account title (khaali = general title)',
    'upaisa_title' => 'UPaisa account title (khaali = general title)',
    'raast_title' => 'Raast account title (khaali = general title)',
    'price_1_class' => 'Price — 1 class (Rs)',
    'price_2_class' => 'Price — 2 classes (Rs)',
    'price_3_class' => 'Price — 3 classes (Rs)',
    'price_4_class' => 'Price — 4 classes (Rs)',
    'price_1_class_regular' => 'Regular price — 1 class (Rs, 0 = plans par strikethrough nahi dikhega)',
    'price_2_class_regular' => 'Regular price — 2 classes (Rs, 0 = nahi dikhega)',
    'price_3_class_regular' => 'Regular price — 3 classes (Rs, 0 = nahi dikhega)',
    'price_4_class_regular' => 'Regular price — 4 classes (Rs, 0 = nahi dikhega)',
    'early_bird_ends_at' => 'Early bird khatam honay ki date/time, Pakistan time (maslan: 2027-01-31 23:59, khaali = countdown nahi dikhega). Plans page aur Go Pro popup par countdown + "Offer ka aakhri din" isi se chalta hai',
    'pro_valid_until' => 'Pro valid until (maslan: 31 July 2027)',
    'word_daily_limit' => 'Word download daily limit (Pro)',
    'past_paper_free_limit' => 'Past Papers — free account lifetime limit (default 5, Pro unlimited)',
    'paper_edit_free_limit' => 'Paper edit — free account har paper ke kitne sawal badal sakta hai (default 2, Pro unlimited, 0 = free par edit band)',
    'brand_change_limit' => 'Institute profile — Pro account institute naam / logo kul kitni dafa badal sakta hai (default 3, free par koi had nahi, 0 = Pro par bhi koi had nahi; Users page se reset)',
    'support_email' => 'Support email',
    'institute_price_early' => 'Institute Plan early-bird price (Rs)',
    'institute_price' => 'Institute Plan regular price (Rs)',
    'institute_plus_price_early' => 'Institute Plus early-bird price (Rs)',
    'institute_plus_price' => 'Institute Plus regular price (Rs)',
    'institute_teacher_limit' => 'Institute Plan teacher limit (owner alag)',
    'institute_plus_teacher_limit' => 'Institute Plus teacher limit (owner alag)',
    'referral_commission_percent' => 'Referral commission percent (maslan 20)',
    'referral_min_withdraw' => 'Referral minimum withdrawal (Rs)',
    'google_client_id' => 'Google Sign-In Client ID (khaali = Google button band; secret yahan kabhi nahi lagana)',
    'turnstile_site_key' => 'Cloudflare Turnstile site key (optional bot check login/signup/forgot/institute form par; khaali = band, offline XAMPP ke liye khaali rakho)',
    'turnstile_secret_key' => 'Cloudflare Turnstile secret key (dono keys hon tab hi on hota hai; internet zaroori)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $st = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($fields as $key => $label) {
        $val = trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
        if (str_starts_with($key, 'price_') || str_contains($key, 'price') || str_contains($key, 'teacher_limit') || $key === 'word_daily_limit' || $key === 'past_paper_free_limit' || $key === 'paper_edit_free_limit' || $key === 'brand_change_limit' || $key === 'referral_min_withdraw') {
            $val = (string)max(0, (int)$val);
        } elseif ($key === 'referral_commission_percent') {
            $val = (string)max(0, min(100, (float)$val));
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
<input name="<?= e($key) ?>"<?= $key === 'turnstile_secret_key' ? ' type="password" autocomplete="new-password"' : '' ?> value="<?= e(setting($key, ['institute_price_early'=>'7500','institute_price'=>'12000','institute_plus_price_early'=>'15000','institute_plus_price'=>'25000','institute_teacher_limit'=>'5','institute_plus_teacher_limit'=>'15','referral_commission_percent'=>'20','referral_min_withdraw'=>'500','paper_edit_free_limit'=>'2','brand_change_limit'=>'3'][$key] ?? '')) ?>">
<?php endforeach; ?>
<p><button class="btn" type="submit">Save settings</button></p>
</form>
<div class="alert">Google Sign-In setup: pehle phpMyAdmin mein <b>database/update-google-signin.sql</b> import karo, phir Google Cloud Console mein Web OAuth Client bana kar us ki <b>Client ID</b> upar wale khane mein lagao. Authorized JavaScript origin localhost ke liye <b>http://localhost</b> aur live site ke liye apna <b>https://</b> domain rakho. Client secret ki zaroorat nahi hai — woh yahan kabhi mat lagana. Mukammal steps README ke "Google Sign-In" section mein hain.</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
