<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/referral.php';
$base = ''; $pageTitle = 'Dashboard';
$user = require_login('');
$pdo = db(); $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && ($_POST['action'] ?? '') === 'join_institute') {
    csrf_check();
    $joinErr = null;
    $inst = institute_join_by_code($pdo, $user, is_string($_POST['join_code'] ?? null) ? $_POST['join_code'] : '', $joinErr);
    if ($inst) flash('Mubarak! Aap ' . $inst['name'] . ' ke member ban gaye hain — saari classes Pro khul gayin.');
    else $_SESSION['flash_err'] = 'Join nahi hua: ' . $joinErr;
    redirect('dashboard.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $logoPath = $user['logo_path'] ?? null;
    if (!empty($_FILES['logo']['name'])) {
        $err = null;
        $p = store_image_upload($_FILES['logo'], 'logos', $err);
        if ($p) $logoPath = $p; else $error = 'Logo: ' . $err;
    }
    if (!$error) {
        $st = $pdo->prepare('UPDATE users SET name=?, institute_name=?, city=?, mobile=?, address=?, phone=?, logo_path=? WHERE id=?');
        $st->execute([
            trim($_POST['name'] ?? $user['name']),
            trim($_POST['institute_name'] ?? '') ?: null,
            trim($_POST['city'] ?? '') ?: null,
            trim($_POST['mobile'] ?? '') ?: null,
            trim($_POST['address'] ?? '') ?: null,
            trim($_POST['phone'] ?? '') ?: null,
            $logoPath, (int)$user['id'],
        ]);
        flash('Profile save ho gaya.');
        redirect('dashboard.php');
    }
}

$subs = $payments = $papers = []; $dashClasses = [];
if ($pdo) { try { $dashClasses = $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll(); } catch (Throwable $ex) { $dashClasses = []; } }
if ($pdo) {
    $st = $pdo->prepare('SELECT s.*, c.label FROM subscriptions s JOIN classes c ON c.id=s.class_id WHERE s.user_id=? ORDER BY s.expires_at DESC');
    $st->execute([(int)$user['id']]); $subs = $st->fetchAll();
    $st = $pdo->prepare('SELECT * FROM payments WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
    $st->execute([(int)$user['id']]); $payments = $st->fetchAll();
    $st = $pdo->prepare('SELECT g.*, s.name AS subject_name FROM generated_papers g JOIN subjects s ON s.id=g.subject_id WHERE g.user_id=? ORDER BY g.created_at DESC LIMIT 10');
    $st->execute([(int)$user['id']]); $papers = $st->fetchAll();
}
// Dashboard hero data (reference-style layout, own branding/copy)
$tzHour = (int)(new DateTime('now', new DateTimeZone('Asia/Karachi')))->format('G');
$greeting = $tzHour < 12 ? 'Good morning' : ($tzHour < 17 ? 'Good afternoon' : 'Good evening');
$instMembership = institute_membership($user);
$proClasses = 0;
foreach ($dashClasses as $c) { if (has_active_subscription($user, (int)$c['id'])) $proClasses++; }
$isPro = $proClasses > 0;
$planLabel = ($user['role'] ?? '') === 'admin' ? 'Admin' : ($instMembership && institute_is_active($instMembership) ? 'Institute Pro' : ($isPro ? 'Pro (' . $proClasses . ' class' . ($proClasses > 1 ? 'es' : '') . ')' : 'Free demo'));
$goProPrice = bundle_price(1);
$dlStats = ['total'=>0,'pdf'=>0,'docx'=>0,'today'=>0];
if ($pdo) { try {
    $st = $pdo->prepare("SELECT COUNT(*) total, SUM(format='pdf') pdf, SUM(format='docx') docx, SUM(DATE(created_at)=CURDATE()) today FROM downloads WHERE user_id=?");
    $st->execute([(int)$user['id']]); $r = $st->fetch();
    if ($r) foreach ($dlStats as $k=>$v) $dlStats[$k] = (int)($r[$k] ?? 0);
} catch (Throwable $ex) { /* downloads table na ho to zeros */ } }
$classMeta = ['9'=>['9th','Matric Part I'],'10'=>['10th','Matric Part II'],'1st'=>['1st','Intermediate Part I'],'2nd'=>['2nd','Intermediate Part II']];
include __DIR__ . '/includes/header.php';
if (!empty($_SESSION['flash_err'])) { echo '<div class="alert err">' . e($_SESSION['flash_err']) . '</div>'; unset($_SESSION['flash_err']); }
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<section class="dash-hero no-print">
  <div class="dash-hero-top">
    <div class="dash-hero-id">
      <?php if (!empty($user['logo_path'])): ?><img class="dash-logo" src="<?= e($user['logo_path']) ?>" alt="logo"><?php else: ?><span class="dash-logo dash-logo-fallback"><?= e(mb_strtoupper(mb_substr(trim($user['institute_name'] ?? '') ?: $user['name'], 0, 1))) ?></span><?php endif; ?>
      <div>
        <p class="dash-greet"><?= e($greeting) ?>, <b><?= e($user['name']) ?></b></p>
        <h1 class="dash-inst"><?= e(trim($user['institute_name'] ?? '') ?: $user['name']) ?></h1>
        <?php if (!empty($user['city'])): ?><p class="dash-city">&#128205; <?= e($user['city']) ?></p><?php endif; ?>
      </div>
    </div>
    <div class="dash-plan">
      <span class="dash-plan-label">YOUR PLAN</span>
      <span class="dash-plan-name"><?= e($planLabel) ?></span>
      <?php if (!$isPro): ?><a class="dash-gopro" href="plans.php">&#9733; Go Pro &middot; Rs <?= e(number_format($goProPrice)) ?></a>
      <?php elseif (($user['role'] ?? '') === 'admin'): ?><a class="dash-gopro" href="admin/index.php">Admin panel</a>
      <?php else: ?><a class="dash-gopro" href="plans.php">Plan dekho</a><?php endif; ?>
    </div>
  </div>
  <div class="dash-stats">
    <div class="dash-stat"><span class="dash-stat-ic ic-amber">&#11015;</span><span><b><?= (int)$dlStats['total'] ?></b> Total downloads<small><?= $dlStats['today'] > 0 ? (int)$dlStats['today'] . ' aaj' : 'None today' ?></small></span></div>
    <div class="dash-stat"><span class="dash-stat-ic ic-red">&#128196;</span><span><b><?= (int)$dlStats['pdf'] ?></b> PDF files<small>Print / PDF</small></span></div>
    <div class="dash-stat"><span class="dash-stat-ic ic-blue">&#128196;</span><span><b><?= (int)$dlStats['docx'] ?></b> Word files<small>Pro download</small></span></div>
  </div>
</section>

<?php if ($dashClasses): ?>
<div class="section-title"><h2>Choose a class</h2><p>Ready test series and schedule.</p></div>
<div class="dash-class-grid">
<?php foreach ($dashClasses as $c): $owned = has_active_subscription($user, (int)$c['id']);
  $key = stripos($c['label'],'1st')!==false ? '1st' : (stripos($c['label'],'2nd')!==false ? '2nd' : (preg_replace('/\D+/','',(string)$c['label']) ?: '9'));
  $meta = $classMeta[$key] ?? [$c['label'],'']; ?>
  <a class="dash-class-card" href="class.php?id=<?= (int)$c['id'] ?>">
    <span class="dash-class-big"><?= e($meta[0]) ?></span>
    <h3><?= e($c['label']) ?></h3>
    <p><?= e($meta[1]) ?><?= $owned ? ' &middot; Pro active' : '' ?></p>
    <span class="dash-class-link">Test series &amp; schedule</span>
  </a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="dash-banners no-print">
  <a class="dash-banner banner-navy" href="make-test.php">
    <span class="dash-banner-ic">&#9998;</span>
    <span class="dash-banner-body"><h3>Apna test banao <span class="dash-tag">Wizard</span></h3>
    <p>Class, subject aur chapters chuno — board-pattern paper institute ke naam ke saath tayyar.</p>
    <span class="dash-chips"><i>Class 9</i><i>Class 10</i><i>1st Year</i><i>2nd Year</i><i>MCQ + Short + Long</i></span></span>
    <span class="dash-banner-cta">Make my test &rsaquo;</span>
  </a>
  <a class="dash-banner banner-green" href="bundles.php">
    <span class="dash-banner-ic">&#128218;</span>
    <span class="dash-banner-body"><h3>Complete Files <span class="dash-tag">New</span></h3>
    <p>Poori subject ya poori class ki ek file — saray chapters, answer key ke saath.</p>
    <span class="dash-chips"><i>9 subjects</i><i>Print / PDF</i><i>Word</i><i>Answer key</i></span></span>
    <span class="dash-banner-cta">Open Complete Files &rarr;</span>
  </a>
  <a class="dash-banner banner-emerald" href="past-papers.php">
    <span class="dash-banner-ic">&#128196;</span>
    <span class="dash-banner-body"><h3>Past Papers <span class="dash-tag">New</span></h3>
    <p>Punjab Boards ke puranay papers — board, saal aur group ke hisaab se.</p>
    <span class="dash-chips"><i>9th</i><i>10th</i><i>1st Year</i><i>2nd Year</i><i>9 boards</i><i>Group I &amp; II</i></span></span>
    <span class="dash-banner-cta">Open Past Papers &rarr;</span>
  </a>
  <a class="dash-banner banner-indigo" href="pairing-scheme.php">
    <span class="dash-banner-ic">&#128202;</span>
    <span class="dash-banner-body"><h3>Pairing Scheme <span class="dash-tag">New</span></h3>
    <p>Har class aur subject ki estimated chapter weightage — institute ke naam ke saath print.</p>
    <span class="dash-chips"><i>9th</i><i>10th</i><i>1st Year</i><i>2nd Year</i><i>36 subjects</i><i>PDF print</i></span></span>
    <span class="dash-banner-cta">Open Pairing Scheme &rarr;</span>
  </a>
  <a class="dash-banner banner-teal" href="schedule.php">
    <span class="dash-banner-ic">&#128197;</span>
    <span class="dash-banner-body"><h3>Test Schedule</h3>
    <p>Poori dated test schedule ek saath banao aur print karo.</p>
    <span class="dash-chips"><i>9th</i><i>10th</i><i>1st Year</i><i>2nd Year</i><i>Free tool</i></span></span>
    <span class="dash-banner-cta">Open Schedule &rarr;</span>
  </a>
  <a class="dash-banner banner-pink" href="e-sheet.php">
    <span class="dash-banner-ic">&#128203;</span>
    <span class="dash-banner-body"><h3>E-Sheet <span class="dash-tag">Free</span></h3>
    <p>Mock test answer sheet — free demo print.</p>
    <span class="dash-chips"><i>Maths</i><i>Physics</i><i>Chemistry</i><i>Biology</i><i>Computer</i></span></span>
    <span class="dash-banner-cta">Open E-Sheet &rarr;</span>
  </a>
  <a class="dash-banner banner-light" href="ready-tests.php">
    <span class="dash-banner-ic">&#128214;</span>
    <span class="dash-banner-body"><h3>Ready Tests &amp; MCQ Bank</h3>
    <p>Chapter, quarter, half aur full-book tests — Dual / English / Urdu medium.</p>
    <span class="dash-chips"><i>468 chapters</i><i>36 subjects</i><i>Answer key</i></span></span>
    <span class="dash-banner-cta">Open Ready Tests &rarr;</span>
  </a>
</div>
<p class="no-print" style="margin-top:14px"><a class="btn small ghost" href="mcq-bank.php">MCQ Bank</a>
<a class="btn small ghost" href="support.php">Support chat</a>
<a class="btn small ghost" href="institute.php">Institute Plan</a>
<?php if (($user['role'] ?? '') === 'admin'): ?><a class="btn small ghost" href="admin/index.php">Admin panel</a>
<a class="btn small ghost" href="admin/payments.php">Admin: Payments</a>
<a class="btn small ghost" href="admin/settings.php">Admin: Settings</a><?php endif; ?></p>

<h2>Institute Plan</h2>
<?php if ($instMembership): $instActive = institute_is_active($instMembership); ?>
<div class="panel">
  <p style="margin-top:0"><b><?= e($instMembership['name']) ?></b> · <?= e(institute_plan_info($instMembership['plan'])['label']) ?> ·
  <span class="badge <?= $instActive ? 'free' : 'lock' ?>"><?= $instActive ? 'Active — saari classes Pro' : e(ucfirst($instMembership['status'])) ?></span>
  <?php if (!empty($instMembership['expires_at'])): ?>· expiry <?= e(date('d M Y', strtotime($instMembership['expires_at']))) ?><?php endif; ?></p>
  <?php if (($instMembership['member_role'] ?? '') === 'owner'): ?>
  <p>Teachers ko ye join code dein: <b class="join-code"><?= e($instMembership['join_code']) ?></b><br>
  Teachers joined: <b><?= $pdo ? institute_teacher_count($pdo, (int)$instMembership['id']) : 0 ?> / <?= (int)$instMembership['teacher_limit'] ?></b> (owner is limit mein count nahi hota)</p>
  <?php else: ?>
  <p>Aap is institute ke teacher member hain. Jab tak plan active hai, saray chapters aur Word download khulay hain.</p>
  <?php endif; ?>
</div>
<?php else: ?>
<div class="panel">
  <p style="margin-top:0">Academy ka <b>join code</b> hai to yahan lagao, saari classes Pro khul jayengi. Academy owner ho to <a href="institute.php">Institute Plan</a> mein saaray teachers ek package mein aa jate hain.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join_institute">
  <label>Institute join code</label><input name="join_code" required maxlength="16" placeholder="Maslan AB3K9XYZ" style="text-transform:uppercase;max-width:260px">
  <p><button class="btn small" type="submit">Join karo</button> <a class="btn small ghost" href="institute.php">Institute Plan dekho</a></p>
  </form>
</div>
<?php endif; ?>

<?php if (referral_tables_ready($pdo)):
  $refCode = referral_ensure_code($pdo, $user);
  $refStats = referral_stats($pdo, (int)$user['id']); ?>
<h2>Referral — commission kamao</h2>
<div class="panel">
  <p style="margin-top:0">Dost ko apna link bhejo, woh Pro le to aap ko <b><?= e(rtrim(rtrim(number_format(referral_commission_percent(), 2), '0'), '.')) ?>% commission</b> milega.
  Available balance: <b>Rs <?= e(number_format($refStats['available'], 2)) ?></b> · total kamaya Rs <?= e(number_format($refStats['earned'], 2)) ?> · <?= (int)$refStats['signups'] ?> signups</p>
  <?php if ($refCode): ?><p><input readonly value="<?= e(referral_link_url($refCode)) ?>" style="max-width:560px" onclick="this.select()">
  <a class="btn small" href="referral.php">Referral page kholo</a></p><?php endif; ?>
</div>
<?php endif; ?>

<h2>My subscriptions</h2>
<?php if (!$subs): ?><p>Abhi koi Pro class nahi hai. <a href="plans.php">Go Pro</a></p>
<?php else: ?><table><tr><th>Class</th><th>Status</th><th>Expiry</th></tr>
<?php foreach ($subs as $s): $expired = strtotime($s['expires_at']) <= time(); ?><tr><td><?= e($s['label']) ?></td><td><?= $s['status'] === 'active' && $expired ? 'Expired' : e(ucfirst($s['status'])) ?></td><td><?= e($s['expires_at']) ?></td></tr><?php endforeach; ?>
</table><?php endif; ?>

<h2>My payments</h2>
<?php if (!$payments): ?><p>Koi payment nahi.</p>
<?php else: ?><table><tr><th>Date</th><th>Amount</th><th>Plan</th><th>Method</th><th>Transaction</th><th>Status</th><th>Admin note</th></tr>
<?php foreach ($payments as $p): ?><tr><td><?= e($p['created_at']) ?></td><td>Rs <?= e(number_format((float)$p['amount'])) ?></td><td><?= e($p['plan_label'] ?? 'Class Pro') ?></td><td><?= e($p['method']) ?></td><td><?= e($p['transaction_id']) ?></td><td><?= e($p['status']) ?></td><td><?= e($p['admin_note'] ?? '') ?></td></tr><?php endforeach; ?>
</table><?php endif; ?>

<h2>Recent generated papers</h2>
<?php if (!$papers): ?><p>Abhi koi paper nahi banaya. <a href="make-test.php">Test banao</a></p>
<?php else: ?><table><tr><th>Date</th><th>Subject</th><th>Code</th><th>Medium</th><th>Word (Pro)</th></tr>
<?php foreach ($papers as $g): ?><tr><td><?= e($g['created_at']) ?></td><td><?= e($g['subject_name']) ?></td><td><?= e($g['paper_code']) ?></td><td><?= e($g['medium']) ?></td><td><form method="post" action="download-word.php"><?= csrf_field() ?><input type="hidden" name="paper_id" value="<?= (int)$g['id'] ?>"><button class="btn small ghost" type="submit">Word</button></form></td></tr><?php endforeach; ?>
</table><?php endif; ?>

<h2>Profile / branding (paper par print hota hai)</h2>
<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<label>Name</label><input name="name" value="<?= e($user['name']) ?>" required>
<label>Institute name</label><input name="institute_name" value="<?= e($user['institute_name'] ?? '') ?>">
<label>City</label><input name="city" value="<?= e($user['city'] ?? '') ?>">
<label>Mobile / WhatsApp</label><input name="mobile" value="<?= e($user['mobile'] ?? '') ?>">
<label>Address</label><input name="address" value="<?= e($user['address'] ?? '') ?>">
<label>Phone (paper par)</label><input name="phone" value="<?= e($user['phone'] ?? '') ?>">
<label>Logo (JPG/PNG/WebP, max 2 MB)</label><input type="file" name="logo" accept="image/jpeg,image/png,image/webp">
<?php if (!empty($user['logo_path'])): ?><p><img src="<?= e($user['logo_path']) ?>" alt="logo" style="max-height:60px"></p><?php endif; ?>
<p><button class="btn" type="submit">Save profile</button></p>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
