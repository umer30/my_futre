<?php
require_once __DIR__ . '/includes/institute.php';
$base = ''; $pageTitle = 'Institute Plan';
$user = current_user();
$pdo = db(); $error = null; $leadDone = false;
$validUntil = setting('pro_valid_until', '31 July 2027');
$wallet = setting('wallet_number', '');
$plans = [institute_plan_info('institute'), institute_plan_info('institute_plus')];
$membership = $user ? institute_membership($user) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $action = $_POST['action'] ?? 'lead';
    if ($action === 'join') {
        if (!$user) redirect('login.php');
        $err = null;
        $joinKeys = rate_limit_keys($user);
        if (rate_limit_exceeded('join_code_fail', $joinKeys)) {
            $error = rate_limit_message('join_code_fail');
        } else {
            $inst = institute_join_by_code($pdo, $user, is_string($_POST['join_code'] ?? null) ? $_POST['join_code'] : '', $err);
            if ($inst) {
                flash('Mubarak! Aap ' . $inst['name'] . ' ke member ban gaye hain — saari classes Pro khul gayin.');
                redirect('dashboard.php');
            }
            rate_limit_hit('join_code_fail', $joinKeys);
            $error = $err;
        }
    } else {
        // Lead form — login zaroori nahi.
        $guard = bot_guard_check('lead');
        $leadKeys = rate_limit_keys(null);
        if ($guard['silent']) { $leadDone = true; } // honeypot: bot ko chup chaap success
        elseif (!$guard['ok']) { $error = $guard['error']; }
        elseif (rate_limit_exceeded('lead_post', $leadKeys)) { $error = rate_limit_message('lead_post'); }
        elseif (!institute_tables_ready($pdo)) {
            $error = 'Institute Plan abhi setup nahi hua. Admin ko database/update-institute-plan.sql import karna hai.';
        } else {
            $academy = trim(is_string($_POST['academy_name'] ?? null) ? $_POST['academy_name'] : '');
            $owner = trim(is_string($_POST['owner_name'] ?? null) ? $_POST['owner_name'] : '');
            $phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
            $city = trim(is_string($_POST['city'] ?? null) ? $_POST['city'] : '');
            $teacherCount = (int)($_POST['teacher_count'] ?? 0);
            $classesWanted = trim(is_string($_POST['classes_wanted'] ?? null) ? $_POST['classes_wanted'] : '');
            $message = trim(is_string($_POST['message'] ?? null) ? $_POST['message'] : '');
            // Spam sanity: ek session se 1 ghantay mein max 3 leads.
            $now = time();
            $_SESSION['lead_times'] = array_values(array_filter($_SESSION['lead_times'] ?? [], fn($t) => $t > $now - 3600));
            if ($academy === '' || strlen($academy) > 200) $error = 'Academy ka naam likho.';
            elseif ($owner === '' || strlen($owner) > 160) $error = 'Owner / contact person ka naam likho.';
            elseif (!preg_match('/^[0-9+\-\s]{10,20}$/', $phone)) $error = 'Sahi mobile / WhatsApp number likho (maslan 03XX-XXXXXXX).';
            elseif (strlen($city) > 100 || strlen($classesWanted) > 120 || strlen($message) > 1000) $error = 'Koi field bohat lambi hai, chhota karke likho.';
            elseif ($teacherCount < 0 || $teacherCount > 500) $error = 'Teachers ki tadaad sahi likho.';
            elseif (count($_SESSION['lead_times']) >= 3) $error = 'Bohat zyada requests bhej di hain, kuch dair baad try karo ya support chat par message karo.';
            else {
                // Wohi number dobara lead bheje to duplicate na bane (1 din ke andar).
                $st = $pdo->prepare("SELECT COUNT(*) FROM institute_leads WHERE phone = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
                $st->execute([$phone]);
                if ((int)$st->fetchColumn() > 0) {
                    $leadDone = true;
                } else {
                    $st = $pdo->prepare(
                        'INSERT INTO institute_leads (academy_name, owner_name, phone, city, teacher_count, classes_wanted, message)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $st->execute([$academy, $owner, $phone, $city ?: null, $teacherCount ?: null,
                                  $classesWanted ?: null, $message ?: null]);
                    $_SESSION['lead_times'][] = $now;
                    rate_limit_hit('lead_post', $leadKeys);
                    $leadDone = true;
                }
            }
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
elseif (!institute_tables_ready($pdo)) echo institute_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here">Institute Plan</span></nav>
<span class="eyebrow">Academies ke liye</span>
<h1 style="font-size:32px;margin-top:4px">Poori academy, ek hi package mein</h1>
<p style="color:var(--muted);max-width:680px">Har teacher alag alag Pro na khareede. Institute Plan mein academy ke saaray teachers ko saari 4 classes (9, 10, 1st Year, 2nd Year) ke saray chapters, ready tests aur MCQ bank mil jata hai — paper par academy ka naam/logo, Word download, test schedule aur E-sheet ke saath. Validity: <b><?= e($validUntil) ?></b> tak.</p>

<div class="pricing-cols">
<?php foreach ($plans as $i => $p): ?>
  <div class="plan-box<?= $i === 1 ? ' pro-box' : '' ?>">
    <span class="badge <?= $i === 1 ? 'lock' : 'free' ?>"><?= e($p['label']) ?></span>
    <?php if ($i === 1): ?><span class="badge pro">Zyada teachers ke liye</span><?php endif; ?>
    <div class="price">Rs <?= e(number_format($p['price_early'] > 0 ? $p['price_early'] : $p['price'])) ?></div>
    <?php if ($p['price_early'] > 0 && $p['price'] > $p['price_early']): ?>
    <p style="color:var(--muted)"><s>Rs <?= e(number_format($p['price'])) ?></s> early bird offer · poora session</p>
    <?php else: ?><p style="color:var(--muted)">Poora session, ek dafa payment</p><?php endif; ?>
    <div class="feat-row"><span class="feat-tile" style="background:#1266E3">&#128101;</span><span><b><?= (int)$p['teacher_limit'] ?> teachers tak</b><small>Owner alag, limit sirf teachers ki hai</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#7C3AED">&#9733;</span><span><b>Saari 4 classes Pro</b><small>476 chapters, saray ready tests + MCQ bank</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#E11D63">&#128196;</span><span><b>Naam/logo wala paper + Word</b><small>Baghair watermark, edit karne ke liye Word bhi</small></span><span class="tick">&#10003;</span></div>
    <div class="feat-row"><span class="feat-tile" style="background:#0F766E">&#128197;</span><span><b>Test Schedule + E-Sheet</b><small>Poori academy ki schedule ek saath</small></span><span class="tick">&#10003;</span></div>
    <p style="margin-top:18px">
    <?php if ($user): ?><a class="btn" style="width:100%;justify-content:center" href="checkout.php?plan=<?= e($p['key']) ?>"><?= e($p['label']) ?> lein — payment karo</a>
    <?php else: ?><a class="btn" style="width:100%;justify-content:center" href="register.php">Account banao aur plan lein</a><?php endif; ?>
    </p>
  </div>
<?php endforeach; ?>
</div>

<p style="color:var(--muted)">Coupon code hai? Checkout par lagao — discount wahi price mein kam ho jayega, payment discounted amount ki hi karni hai.</p>
<div class="section-title"><h2>Kaise kaam karta hai</h2></div>
<div class="how">
  <div class="how-step"><div class="n">1</div><h3>Plan lo ya form bharo</h3><p>Login karke direct payment karo, ya neeche wala form bharo — hum WhatsApp par rabta karein ge.</p></div>
  <div class="how-step"><div class="n">2</div><h3>Join code milega</h3><p>Payment verify honay par dashboard par academy ka join code aa jayega.</p></div>
  <div class="how-step"><div class="n">3</div><h3>Teachers join karein</h3><p>Har teacher signup par ya dashboard se woh code lagaye — foran saari classes Pro.</p></div>
</div>

<?php if ($membership): ?>
<div class="panel" style="margin-top:26px">
  <h2 style="margin-top:0">Aapka institute</h2>
  <p><b><?= e($membership['name']) ?></b> · <?= e(institute_plan_info($membership['plan'])['label']) ?> ·
  <?= institute_is_active($membership) ? '<span class="badge free">Active</span>' : '<span class="badge lock">' . e(ucfirst($membership['status'])) . '</span>' ?>
  <?php if (!empty($membership['expires_at'])): ?>· expiry <?= e(date('d M Y', strtotime($membership['expires_at']))) ?><?php endif; ?></p>
  <?php if (($membership['member_role'] ?? '') === 'owner'): ?>
  <p>Teachers ko ye join code dein: <b class="join-code"><?= e($membership['join_code']) ?></b></p>
  <?php endif; ?>
  <p><a class="btn small ghost" href="dashboard.php">Dashboard par tafseel dekho</a></p>
</div>
<?php elseif ($user): ?>
<div class="panel" style="margin-top:26px;max-width:520px">
  <h2 style="margin-top:0">Teacher ho? Institute code se join karo</h2>
  <p style="color:var(--muted)">Academy owner se join code lo aur yahan lagao — saari classes Pro khul jayengi.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join">
  <label for="f-join-code">Institute join code</label><input id="f-join-code" name="join_code" required maxlength="16" placeholder="Maslan AB3K9XYZ" style="text-transform:uppercase">
  <p><button class="btn" type="submit">Join karo</button></p>
  </form>
</div>
<?php endif; ?>

<div class="section-title"><h2>Academy ke liye rabta karo</h2><p>Form bharo, hum WhatsApp par tafseel bhej dein ge. Login zaroori nahi.</p></div>
<?php if ($leadDone): ?>
<div class="alert ok"><b>Shukriya!</b> Aapki request mil gayi hai. Hum WhatsApp par rabta karein ge.
<?php if ($wallet !== ''): ?><br>Agar direct payment karna chahen to JazzCash / Easypaisa number: <b><?= e($wallet) ?></b> — payment ke baad account bana kar checkout par screenshot upload kar dein, ya support chat par bhej dein.<?php endif; ?></div>
<?php else: ?>
<form method="post" class="panel" style="max-width:640px">
<?= csrf_field() ?><input type="hidden" name="action" value="lead">
<?= bot_guard_fields('lead') ?>
<label for="f-academy-name">Academy ka naam *</label><input id="f-academy-name" name="academy_name" required maxlength="200" value="<?= e($_POST['academy_name'] ?? '') ?>">
<label for="f-owner-name">Owner / contact person ka naam *</label><input id="f-owner-name" name="owner_name" required maxlength="160" value="<?= e($_POST['owner_name'] ?? ($user['name'] ?? '')) ?>">
<label for="f-phone">Mobile / WhatsApp number *</label><input id="f-phone" name="phone" required maxlength="20" placeholder="03XX-XXXXXXX" value="<?= e($_POST['phone'] ?? ($user['mobile'] ?? '')) ?>">
<label for="f-city">Shehar</label><input id="f-city" name="city" maxlength="100" value="<?= e($_POST['city'] ?? ($user['city'] ?? '')) ?>">
<label for="f-teacher-count">Teachers ki tadaad</label><input id="f-teacher-count" type="number" name="teacher_count" min="0" max="500" value="<?= e($_POST['teacher_count'] ?? '') ?>">
<label for="f-classes-wanted">Kon si classes chahiye?</label><input id="f-classes-wanted" name="classes_wanted" maxlength="120" placeholder="Maslan: 9, 10 aur 1st Year" value="<?= e($_POST['classes_wanted'] ?? '') ?>">
<label for="f-message">Message (optional)</label><textarea id="f-message" name="message" rows="3" maxlength="1000"><?= e($_POST['message'] ?? '') ?></textarea>
<p><button class="btn" type="submit">Request bhejo</button></p>
<?php if ($wallet !== ''): ?><p style="color:var(--muted)">Direct payment ke liye JazzCash / Easypaisa: <b><?= e($wallet) ?></b></p><?php endif; ?>
</form>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
