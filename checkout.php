<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/coupon.php';
$base = ''; $pageTitle = 'Go Pro — Payment';
$user = require_login('');
$pdo = db(); $error = null;
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];
// Institute mode: checkout.php?plan=institute | institute_plus
$planKey = in_array($_REQUEST['plan'] ?? '', ['institute', 'institute_plus'], true) ? $_REQUEST['plan'] : '';
$planInfo = $planKey ? institute_plan_info($planKey) : null;
if ($planKey) $pageTitle = $planInfo['label'] . ' — Payment';
// Coupon state: code input mein rehta hai, submit par dobara validate hota hai.
$couponReady = coupon_tables_ready($pdo);
$couponCode = coupon_normalize_code(is_string($_REQUEST['coupon_code'] ?? null) ? $_REQUEST['coupon_code'] : '');
$couponResult = null;   // apply par summary dikhane ke liye
$selectedClassIds = []; // apply/remove ke baad selection wapas dikhane ke liye
$formMethod = 'jazzcash'; $formTxn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $validIds = array_map(fn($c) => (int)$c['id'], $classes);
    $classIds = $planKey ? [] : array_values(array_intersect(array_unique(array_map('intval', is_array($_POST['class_ids'] ?? null) ? $_POST['class_ids'] : [])), $validIds));
    $method = in_array($_POST['method'] ?? '', ['jazzcash','easypaisa','sadapay','nayapay','upaisa','raast'], true) ? $_POST['method'] : '';
    $txn = trim(is_string($_POST['transaction_id'] ?? null) ? $_POST['transaction_id'] : '');
    $formMethod = $method ?: 'jazzcash'; $formTxn = $txn; $selectedClassIds = $classIds;
    $originalAmount = $planKey ? institute_plan_price($planKey) : ($classIds ? bundle_price(count($classIds)) : 0);
    $amount = $originalAmount; $discountAmount = 0.0;
    $formAction = $_POST['form_action'] ?? 'submit_payment';
    // Throttle: coupon guessing (user + IP) aur payment submit (per user) — double/automated submit rokta hai.
    if ($formAction === 'apply_coupon') {
        $couponKeys = rate_limit_keys($user);
        if (rate_limit_exceeded('coupon_check', $couponKeys)) { $error = rate_limit_message('coupon_check'); $formAction = 'throttled'; }
        else rate_limit_hit('coupon_check', $couponKeys);
    } elseif ($formAction !== 'remove_coupon') {
        $submitKeys = rate_limit_keys($user, false);
        if (rate_limit_exceeded('checkout_submit', $submitKeys)) { $error = rate_limit_message('checkout_submit'); $formAction = 'throttled'; }
        else rate_limit_hit('checkout_submit', $submitKeys);
    }
    if ($formAction === 'throttled') {
        /* limit par: na coupon check, na payment */
    } elseif ($formAction === 'remove_coupon') {
        $couponCode = '';
    } elseif ($formAction === 'apply_coupon') {
        if (!$couponReady) $error = 'Coupon system abhi setup nahi hua. Admin ko database/update-coupons.sql import karna hai.';
        elseif ($originalAmount <= 0) $error = 'Pehle class select karo, phir coupon lagao.';
        else {
            $couponResult = coupon_validate($pdo, $couponCode, (int)$user['id'], $planKey ? 'institute' : 'class', (float)$originalAmount);
            if (!$couponResult['ok']) { $error = $couponResult['error']; $couponResult = null; }
        }
    } else {
        // Asal submit: coupon dobara server-side validate karo (apply par bharosa nahi).
        if ($couponCode !== '') {
            if (!$couponReady) $error = 'Coupon system abhi setup nahi hua, coupon hata kar payment karo ya admin se rabta karo.';
            elseif ($originalAmount <= 0) $error = 'Kam se kam 1 class select karo.';
            else {
                $couponResult = coupon_validate($pdo, $couponCode, (int)$user['id'], $planKey ? 'institute' : 'class', (float)$originalAmount);
                if (!$couponResult['ok']) { $error = $couponResult['error']; $couponResult = null; }
                else { $discountAmount = $couponResult['discount']; $amount = $couponResult['final']; }
            }
        }
    }
    $isCouponOnlyAction = in_array($formAction, ['apply_coupon', 'remove_coupon'], true);
    if ($isCouponOnlyAction) { /* sirf coupon apply/remove — payment validation nahi */ }
    elseif (!$pdo) $error = 'Database connect nahi ho raha.';
    elseif ($error) { /* coupon error pehle se hai */ }
    elseif ($planKey && !institute_tables_ready($pdo)) $error = 'Institute Plan abhi setup nahi hua. Admin ko database/update-institute-plan.sql import karna hai.';
    elseif (!$planKey && (!$classIds || count($classIds) > 4)) $error = 'Kam se kam 1 class select karo.';
    elseif (!$method) $error = 'Payment method select karo.';
    elseif ($txn === '' || strlen($txn) > 120) $error = 'Transaction ID likho (max 120 characters).';
    elseif ($originalAmount <= 0 || $amount <= 0) $error = 'Price setting theek nahi hai, admin se rabta karo.';
    else {
        // Same transaction ID must never be reused (any user, any status except rejected).
        $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE method=? AND transaction_id=? AND status<>'rejected'");
        $st->execute([$method, $txn]);
        if ((int)$st->fetchColumn() > 0) {
            $error = 'Ye Transaction ID pehle se submit ho chuki hai. Agar payment aapki hai to admin se rabta karo.';
        }
        if (!$error && $planKey) {
            // Pehle se active institute owner dobara wohi plan na khareede (upgrade allowed hai).
            $membership = institute_membership($user);
            if ($membership && ($membership['member_role'] ?? '') === 'owner'
                && ($membership['plan'] ?? '') === $planKey && institute_is_active($membership)) {
                $error = 'Aapka ' . $planInfo['label'] . ' pehle se active hai.';
            }
            if (!$error) {
                try {
                    $st = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id=? AND status='pending' AND plan_type IN ('institute','institute_plus')");
                    $st->execute([(int)$user['id']]);
                    if ((int)$st->fetchColumn() > 0) $error = 'Institute Plan ki ek payment pehle se pending hai. Admin verify kare to dobara submit karna.';
                } catch (Throwable $ex) { /* plan_type column nahi = SQL import pending, upar wala check pehle hi rok chuka hoga */ }
            }
        }
        // Classes already owned or already pending verification.
        if (!$error && !$planKey) {
            foreach ($classIds as $cid) {
                if (has_active_subscription($user, $cid)) { $error = 'Ek selected class ki Pro subscription pehle se active hai, woh class dobara mat khareedo.'; break; }
            }
        }
        if (!$error && !$planKey) {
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
    if (!$isCouponOnlyAction && !$error && $pdo && ($planKey || $classIds) && $method && $txn !== '') {
        $err = null;
        $path = store_image_upload($_FILES['screenshot'] ?? [], 'payments', $err);
        if (!$path) $error = 'Screenshot: ' . $err;
        else {
            $couponNote = $couponCode !== '' ? ' Coupon ' . $couponCode . ' se Rs ' . number_format($discountAmount) . ' discount laga (asal price Rs ' . number_format($originalAmount) . ').' : '';
            if ($planKey) {
                if ($couponReady) {
                    $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status,plan_type,plan_label,coupon_code,discount_amount,original_amount) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                    $st->execute([(int)$user['id'], $amount, '[]', $method, $txn, $path, 'pending', $planKey, $planInfo['label'] . ' (' . $planInfo['teacher_limit'] . ' teachers)', $couponCode !== '' ? $couponCode : null, $discountAmount, $originalAmount]);
                } else {
                    $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status,plan_type,plan_label) VALUES (?,?,?,?,?,?,?,?,?)');
                    $st->execute([(int)$user['id'], $amount, '[]', $method, $txn, $path, 'pending', $planKey, $planInfo['label'] . ' (' . $planInfo['teacher_limit'] . ' teachers)']);
                }
                flash('Payment submit ho gayi (Rs ' . number_format($amount) . ').' . $couponNote . ' Admin verify karke institute activate karega, phir dashboard par join code milega.');
            } else {
                // plan_type/coupon columns hon ya na hon, class payment dono surat mein chale.
                try {
                    if ($couponReady) {
                        $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status,plan_type,coupon_code,discount_amount,original_amount) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                        $st->execute([(int)$user['id'], $amount, json_encode($classIds), $method, $txn, $path, 'pending', 'classes', $couponCode !== '' ? $couponCode : null, $discountAmount, $originalAmount]);
                    } else {
                        $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status,plan_type) VALUES (?,?,?,?,?,?,?,?)');
                        $st->execute([(int)$user['id'], $amount, json_encode($classIds), $method, $txn, $path, 'pending', 'classes']);
                    }
                } catch (PDOException $ex) {
                    $st = $pdo->prepare('INSERT INTO payments (user_id,amount,classes_json,method,transaction_id,screenshot_path,status) VALUES (?,?,?,?,?,?,?)');
                    $st->execute([(int)$user['id'], $amount, json_encode($classIds), $method, $txn, $path, 'pending']);
                }
                flash('Payment submit ho gayi (Rs ' . number_format($amount) . ').' . $couponNote . ' Admin verify karke class activate karega.');
            }
            redirect('dashboard.php');
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($planKey && $pdo && !institute_tables_ready($pdo)) echo institute_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<?php if ($planKey): ?>
<h1><?= e($planInfo['label']) ?> — manual payment</h1>
<p>Academy ke <b><?= (int)$planInfo['teacher_limit'] ?> teachers</b> tak, saari 4 classes Pro. Pehle is number par <b>Rs <?= e(number_format(institute_plan_price($planKey))) ?></b> bhejo, phir screenshot upload karo:</p>
<?php else: ?>
<h1>Go Pro — manual payment</h1>
<p>Pehle is number par payment bhejo, phir screenshot upload karo:</p>
<?php endif; ?>
<div class="card">
  <p><b>JazzCash / Easypaisa:</b> <?= e(setting('wallet_number', '03XX-XXXXXXX (admin settings mein apna number lagao)')) ?></p>
  <?php if ($planKey): ?>
  <p><?= e($planInfo['label']) ?>: <b>Rs <?= e(number_format(institute_plan_price($planKey))) ?></b><?php if ($planInfo['price'] > institute_plan_price($planKey)): ?> <s>Rs <?= e(number_format($planInfo['price'])) ?></s> early bird<?php endif; ?> · validity <?= e(setting('pro_valid_until', '31 July 2027')) ?> tak</p>
  <?php else: ?>
  <p>1 class Rs <?= e(number_format(bundle_price(1))) ?> · 2 classes Rs <?= e(number_format(bundle_price(2))) ?> · 3 classes Rs <?= e(number_format(bundle_price(3))) ?> · 4 classes Rs <?= e(number_format(bundle_price(4))) ?></p>
  <p>Academy hai? <a href="institute.php">Institute Plan</a> mein saaray teachers ek package mein aa jate hain.</p>
  <?php endif; ?>
</div>
<form method="post" enctype="multipart/form-data" data-once>
<?= csrf_field() ?>
<?php if ($planKey): ?><input type="hidden" name="plan" value="<?= e($planKey) ?>"><?php endif; ?>
<?php if (!$planKey): ?>
<label>Class(es) select karo</label>
<?php foreach ($classes as $c): ?>
  <?php $owned = has_active_subscription($user, (int)$c['id']); ?>
  <div><label style="font-weight:normal"><input type="checkbox" name="class_ids[]" value="<?= (int)$c['id'] ?>" <?= $owned ? 'disabled' : '' ?> <?= in_array((int)$c['id'], $selectedClassIds, true) ? 'checked' : '' ?>> <?= e($c['label']) ?><?= $owned ? ' — Pro active hai' : '' ?></label></div>
<?php endforeach; ?>
<?php endif; ?>
<?php if ($couponReady): ?>
<label>Coupon code hai? (optional)</label>
<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
<input name="coupon_code" maxlength="40" placeholder="Maslan DEMO20" value="<?= e($couponCode) ?>" style="text-transform:uppercase;max-width:220px">
<button class="btn small ghost" type="submit" name="form_action" value="apply_coupon">Coupon lagao</button>
<?php if ($couponCode !== ''): ?><button class="btn small ghost" type="submit" name="form_action" value="remove_coupon">Coupon hatao</button><?php endif; ?>
</div>
<?php if ($couponResult && $couponResult['ok']): ?>
<div class="alert ok" style="margin-top:10px">
Coupon <b><?= e($couponCode) ?></b> lag gaya (<?= e(coupon_discount_label($couponResult['coupon'])) ?>).<br>
Asal price: Rs <?= e(number_format($couponResult['final'] + $couponResult['discount'])) ?><br>
Discount: − Rs <?= e(number_format($couponResult['discount'])) ?><br>
<b>Ab sirf Rs <?= e(number_format($couponResult['final'])) ?> bhejo</b> JazzCash / Easypaisa par, phir neeche screenshot upload karo.
</div>
<?php else: ?>
<p style="color:var(--muted)">Coupon lagane se pehle <?= $planKey ? 'plan ki price upar hai' : 'class(es) select karo' ?>, phir "Coupon lagao" dabao — discounted amount yahin dikh jayega. Payment usi discounted amount ki karni hai.</p>
<?php endif; ?>
<?php endif; ?>
<label for="f-method">Method</label>
<select id="f-method" name="method"><?php foreach (['jazzcash'=>'JazzCash','easypaisa'=>'Easypaisa','sadapay'=>'SadaPay','nayapay'=>'NayaPay','upaisa'=>'UPaisa','raast'=>'Raast ID'] as $mk=>$ml): ?><option value="<?= $mk ?>" <?= $formMethod === $mk ? 'selected' : '' ?>><?= $ml ?></option><?php endforeach; ?></select>
<label for="f-transaction-id">Transaction ID</label><input id="f-transaction-id" name="transaction_id" value="<?= e($formTxn) ?>">
<label for="f-screenshot">Payment screenshot (JPG/PNG/WebP, max 2 MB)</label><input id="f-screenshot" type="file" name="screenshot" accept="image/jpeg,image/png,image/webp">
<p><button class="btn" type="submit" name="form_action" value="submit_payment">Payment submit karo</button></p>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
