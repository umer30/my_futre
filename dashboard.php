<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/boards.php';
require_once __DIR__ . '/includes/referral.php';
$base = ''; $pageTitle = 'Dashboard';
$user = require_login('');
$pdo = db(); $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && ($_POST['action'] ?? '') === 'join_institute') {
    csrf_check();
    $joinErr = null;
    $joinKeys = rate_limit_keys($user);
    if (rate_limit_exceeded('join_code_fail', $joinKeys)) {
        $_SESSION['flash_err'] = 'Join nahi hua: ' . rate_limit_message('join_code_fail');
        redirect('dashboard.php');
    }
    $inst = institute_join_by_code($pdo, $user, is_string($_POST['join_code'] ?? null) ? $_POST['join_code'] : '', $joinErr);
    if ($inst) flash('Mubarak! Aap ' . $inst['name'] . ' ke member ban gaye hain — saari classes Pro khul gayin.');
    else { rate_limit_hit('join_code_fail', $joinKeys); $_SESSION['flash_err'] = 'Join nahi hua: ' . $joinErr; }
    redirect('dashboard.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    // Institute profile (waqax #17): Pro par naam / logo BADALNE ki had (server par); pehli dafa bharna free.
    $profileExtra = profile_columns_ready($pdo);
    $brandLimit = brand_change_limit($user);
    $brandUsed = (int)($user['brand_changes'] ?? 0);
    $oldInst = trim((string)($user['institute_name'] ?? ''));
    $newInst = trim(is_string($_POST['institute_name'] ?? null) ? $_POST['institute_name'] : '');
    $wantsLogo = !empty($_FILES['logo']['name']);
    $brandChange = ($oldInst !== '' && $newInst !== $oldInst) || ($wantsLogo && !empty($user['logo_path']));
    if ($brandLimit !== null && $brandChange && $brandUsed >= $brandLimit) {
        $error = 'Pro account par institute ka naam aur logo kul ' . $brandLimit . ' dafa badal sakte hain; aap ki had poori ho chuki hai. '
            . 'Badalna zaroori ho to Support par likhein. Address, phone aur footer line abhi bhi badal sakte hain (naam/logo pehle jaisa rakh kar save karein).';
    }
    $logoPath = $user['logo_path'] ?? null;
    if (!$error && $wantsLogo) {
        $err = null;
        $p = store_image_upload($_FILES['logo'], 'logos', $err);
        if ($p) $logoPath = $p; else $error = 'Logo: ' . $err;
    }
    if (!$error) {
        $sets = 'name=?, institute_name=?, city=?, mobile=?, address=?, phone=?, logo_path=?';
        $vals = [
            trim($_POST['name'] ?? $user['name']),
            $newInst !== '' ? $newInst : null,
            trim($_POST['city'] ?? '') ?: null,
            trim($_POST['mobile'] ?? '') ?: null,
            trim($_POST['address'] ?? '') ?: null,
            trim($_POST['phone'] ?? '') ?: null,
            $logoPath,
        ];
        $counted = false;
        if (user_board_column_ready($pdo)) {
            $sets .= ', board_id=?';
            $vals[] = board_valid_id($_POST['board_id'] ?? 0, $pdo);
        }
        if ($profileExtra) {
            $footer = trim((string)preg_replace('/\s+/u', ' ', is_string($_POST['paper_footer'] ?? null) ? $_POST['paper_footer'] : ''));
            $sets .= ', paper_footer=?';
            $vals[] = $footer !== '' ? mb_substr($footer, 0, 150) : null;
            if ($brandLimit !== null && $brandChange) { $sets .= ', brand_changes=brand_changes+1'; $counted = true; }
        }
        $vals[] = (int)$user['id'];
        $st = $pdo->prepare('UPDATE users SET ' . $sets . ' WHERE id=?');
        $st->execute($vals);
        flash('Profile save ho gaya.' . ($counted ? ' Naam/logo badalne: ' . ($brandUsed + 1) . ' / ' . $brandLimit . ' istemal.' : ''));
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
$dlStats = ['total'=>0,'pdf'=>0,'docx'=>0,'today'=>0,'pdf_today'=>0,'docx_today'=>0];
if ($pdo) { try {
    $st = $pdo->prepare("SELECT COUNT(*) total, SUM(format='pdf') pdf, SUM(format='docx') docx, SUM(DATE(created_at)=CURDATE()) today, SUM(format='pdf' AND DATE(created_at)=CURDATE()) pdf_today, SUM(format='docx' AND DATE(created_at)=CURDATE()) docx_today FROM downloads WHERE user_id=?");
    $st->execute([(int)$user['id']]); $r = $st->fetch();
    if ($r) foreach ($dlStats as $k=>$v) $dlStats[$k] = (int)($r[$k] ?? 0);
} catch (Throwable $ex) { /* downloads table na ho to zeros */ } }
$classMeta = ['9'=>['9th','Matric Part I'],'10'=>['10th','Matric Part II'],'1st'=>['1st','Intermediate Part I'],'2nd'=>['2nd','Intermediate Part II']];
// Branding paper ke header par print hoti hai: jo adhoora hai woh upar setup card mein dikhao
$brandMissing = [];
if (trim($user['institute_name'] ?? '') === '') $brandMissing[] = 'institute ka naam';
if (empty($user['logo_path'])) $brandMissing[] = 'logo';
$accTab = ($error || $brandMissing) ? 'branding' : 'papers';
$mediumLabel = ['english' => 'English', 'urdu' => 'Urdu', 'dual' => 'Dual'];
$showReferral = referral_tables_ready($pdo);
$profileExtra = profile_columns_ready($pdo);
$brandLimit = brand_change_limit($user);
$brandUsed = (int)($user['brand_changes'] ?? 0);
$brandLocked = $brandLimit !== null && $brandUsed >= $brandLimit;
$brandSetting = max(0, (int)setting('brand_change_limit', '3'));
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
        <?php $myBoard = user_board_name($user, $pdo); ?>
        <?php if (!empty($user['city']) || $myBoard !== ''): ?><p class="dash-city">&#128205; <?= e(trim(($user['city'] ?? '') . ($myBoard !== '' ? ' · ' . $myBoard . ' Board' : ''), ' ·')) ?></p><?php endif; ?>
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
    <div class="dash-stat"><span class="dash-stat-ic ic-red">&#128196;</span><span><b><?= (int)$dlStats['pdf'] ?></b> PDF files<small><?= $dlStats['pdf_today'] > 0 ? (int)$dlStats['pdf_today'] . ' aaj' : 'None today' ?></small></span></div>
    <div class="dash-stat"><span class="dash-stat-ic ic-blue">&#128196;</span><span><b><?= (int)$dlStats['docx'] ?></b> Word files<small><?= $dlStats['docx_today'] > 0 ? (int)$dlStats['docx_today'] . ' aaj' : 'None today' ?></small></span></div>
  </div>
</section>

<?php if ($brandMissing): ?>
<section class="dash-setup no-print">
  <span class="dash-setup-ic" aria-hidden="true">&#127979;</span>
  <div class="dash-setup-body">
    <h2>Paper par aap ka naam abhi nahi aata</h2>
    <p>Har paper ke upar aap ke institute ka naam aur logo print hota hai. Abhi <b><?= e(implode(' aur ', $brandMissing)) ?></b> baqi hai.</p>
  </div>
  <a class="btn" href="#acc-branding" data-acc-tab="branding">Branding set karo</a>
</section>
<?php endif; ?>

<section class="dash-start no-print">
  <a class="dash-primary" href="make-test.php">
    <span class="dash-primary-ic" aria-hidden="true">&#9998;</span>
    <span class="dash-primary-body">
      <h2>Apna test banao <span class="dash-tag">Wizard</span></h2>
      <p>Class, subject aur chapters chuno — board-pattern paper institute ke naam ke saath tayyar.</p>
      <span class="dash-primary-meta">Class 9 · Class 10 · 1st Year · 2nd Year · MCQ + Short + Long</span>
    </span>
    <span class="dash-primary-cta">Make my test &rsaquo;</span>
  </a>
  <div class="dash-recent">
    <div class="dash-recent-head"><h2>Recent papers</h2><?php if ($papers): ?><a href="#acc-papers" data-acc-tab="papers">Sab dekho</a><?php endif; ?></div>
    <?php if (!$papers): ?>
    <div class="empty-state"><h3>Abhi koi paper nahi banaya</h3><p>Pehla test banao, woh yahan nazar aayega aur Word mein dobara download ho sakega.</p>
    <a class="btn small" href="make-test.php">Pehla test banao</a></div>
    <?php else: ?>
    <ul class="dash-recent-list">
    <?php foreach (array_slice($papers, 0, 4) as $g): ?>
      <li><span class="dash-recent-main"><b><?= e($g['subject_name']) ?></b><small><?= e($mediumLabel[$g['medium']] ?? ucfirst((string)$g['medium'])) ?> · <?= e(date('d M, g:i a', strtotime($g['created_at']))) ?> · <span class="dash-code"><?= e($g['paper_code']) ?></span></small></span>
      <span class="dash-recent-acts"><a class="btn small ghost" href="paper-edit.php?code=<?= e(urlencode((string)$g['paper_code'])) ?>">Kholo / edit</a><form method="post" action="download-word.php"><?= csrf_field() ?><input type="hidden" name="paper_id" value="<?= (int)$g['id'] ?>"><button class="btn small ghost" type="submit">Word</button></form></span></li>
    <?php endforeach; ?>
    </ul>
    <?php endif; ?>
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

<section class="no-print">
<div class="section-title"><h2>Tools</h2><p>Ready tests, files, past papers aur schedule — sab ek jagah.</p></div>
<div class="dash-tools">
  <a class="dash-tool" href="ready-tests.php"><span class="dash-tool-ic t-blue" aria-hidden="true">&#128214;</span><span><h3>Ready Tests</h3><p>Chapter, quarter, half aur full-book tests — Dual / English / Urdu.</p></span></a>
  <a class="dash-tool" href="mcq-bank.php"><span class="dash-tool-ic t-indigo" aria-hidden="true">&#128221;</span><span><h3>MCQ Bank</h3><p>Chapter-wise MCQs, answer key ke saath print.</p></span></a>
  <a class="dash-tool" href="bundles.php"><span class="dash-tool-ic t-green" aria-hidden="true">&#128218;</span><span><h3>Complete Files <span class="dash-tag">New</span></h3><p>Poori subject ya class ki ek file — saray chapters, answer key ke saath.</p></span></a>
  <a class="dash-tool" href="past-papers.php"><span class="dash-tool-ic t-emerald" aria-hidden="true">&#128196;</span><span><h3>Past Papers <span class="dash-tag">New</span></h3><p>Punjab Boards ke puranay papers — board, saal aur group ke hisaab se.</p></span></a>
  <a class="dash-tool" href="pairing-scheme.php"><span class="dash-tool-ic t-violet" aria-hidden="true">&#128202;</span><span><h3>Pairing Scheme <span class="dash-tag">New</span></h3><p>Har subject ki estimated chapter weightage, institute ke naam ke saath.</p></span></a>
  <a class="dash-tool" href="smart-syllabus.php"><span class="dash-tool-ic t-blue" aria-hidden="true">&#9986;&#65039;</span><span><h3>Smart Syllabus 2027 <span class="dash-tag">New</span></h3><p>Har subject ke exam se nikale gaye chapters aur topics — PECTAA notification ke mutabiq.</p></span></a>
  <a class="dash-tool" href="model-papers.php"><span class="dash-tool-ic t-indigo" aria-hidden="true">&#128209;</span><span><h3>Model Papers 2027 <span class="dash-tag">New</span></h3><p>PECTAA ke official model papers — har class, har subject ki PDF, free.</p></span></a>
  <a class="dash-tool" href="passing-tips.php"><span class="dash-tool-ic t-emerald" aria-hidden="true">&#127919;</span><span><h3>Passing Tips 2027 <span class="dash-tag">New</span></h3><p>Kam se kam kaun se chapters se pass — Weak, Average, Topper plan, pairing scheme ke mutabiq.</p></span></a>
  <a class="dash-tool" href="schedule.php"><span class="dash-tool-ic t-teal" aria-hidden="true">&#128197;</span><span><h3>Test Schedule</h3><p>Poori dated test schedule ek saath banao aur print karo.</p></span></a>
  <a class="dash-tool" href="my-schedule.php"><span class="dash-tool-ic t-violet" aria-hidden="true">&#128467;</span><span><h3>My Ready Schedule <span class="badge pro">Pro</span></h3><p>Apni dates wali schedules class-wise, har schedule ke saare tests ek PDF mein.</p></span></a>
  <a class="dash-tool" href="e-sheet.php"><span class="dash-tool-ic t-pink" aria-hidden="true">&#128203;</span><span><h3>E-Sheet <span class="badge free">Free</span></h3><p>Maths / Science answer book — title page, 9 rang, PDF.</p></span></a>
  <a class="dash-tool" href="support.php"><span class="dash-tool-ic t-amber" aria-hidden="true">&#128172;</span><span><h3>Support chat</h3><p>Koi masla ho to seedha humein likhein.</p></span></a>
</div>
<?php if (($user['role'] ?? '') === 'admin'): ?>
<p class="dash-admin-links">Admin: <a class="btn small ghost" href="admin/index.php">Admin panel</a> <a class="btn small ghost" href="admin/payments.php">Payments</a> <a class="btn small ghost" href="admin/settings.php">Settings</a></p>
<?php endif; ?>
</section>

<section class="dash-account" id="account" data-default-tab="<?= e($accTab) ?>">
<div class="section-title"><h2>Mera account</h2><p>Branding, papers, plan aur payments ek jagah.</p></div>
<div class="dash-tabs no-print" role="tablist" aria-label="Mera account" hidden>
  <button type="button" role="tab" id="acc-tab-branding" aria-controls="acc-branding">Branding</button>
  <button type="button" role="tab" id="acc-tab-papers" aria-controls="acc-papers">Papers</button>
  <button type="button" role="tab" id="acc-tab-plan" aria-controls="acc-plan">Plan &amp; payments</button>
  <button type="button" role="tab" id="acc-tab-institute" aria-controls="acc-institute">Institute</button>
  <?php if ($showReferral): ?><button type="button" role="tab" id="acc-tab-referral" aria-controls="acc-referral">Referral</button><?php endif; ?>
</div>

<div class="dash-tabpanel panel" id="acc-branding" role="tabpanel" aria-labelledby="acc-tab-branding">
  <h3 class="dash-tabpanel-title">Profile / branding (paper par print hota hai)</h3>
  <div class="dash-brand">
    <form method="post" enctype="multipart/form-data" class="dash-brand-form">
    <?= csrf_field() ?>
    <div><label for="pf-name">Name</label><input id="pf-name" name="name" value="<?= e($user['name']) ?>" required></div>
    <?php if ($brandLimit !== null): ?>
    <p class="dash-brand-full dash-brand-note<?= $brandLocked ? ' is-locked' : '' ?>">Pro account par institute ka naam aur logo kul <b><?= (int)$brandLimit ?> dafa</b> badal sakte hain (account sharing rokne ke liye) &middot; istemal <b><?= min($brandUsed, $brandLimit) ?> / <?= (int)$brandLimit ?></b>.<?= $brandLocked ? ' Had poori ho gayi &mdash; badalna ho to <a href="support.php">Support</a> par likhein.' : '' ?> Address, phone aur footer line kabhi bhi badlein.</p>
    <?php elseif ($profileExtra && $brandSetting > 0 && ($user['role'] ?? '') !== 'admin'): ?>
    <p class="dash-brand-full dash-brand-note">Free account par naam aur logo jitni dafa chahein badlein. Pro lene ke baad kul <?= $brandSetting ?> dafa badal sakenge, is liye sahi naam aur logo pehle laga lein.</p>
    <?php endif; ?>
    <div><label for="pf-inst">Institute name</label><input id="pf-inst" name="institute_name" value="<?= e($user['institute_name'] ?? '') ?>" data-preview="inst"<?= $brandLocked ? ' readonly aria-describedby="pf-lock"' : '' ?>><?php if ($brandLocked): ?><small class="dash-brand-lock" id="pf-lock">Had poori &mdash; naam ab nahi badlega</small><?php endif; ?></div>
    <div><label for="pf-city">City</label><input id="pf-city" name="city" value="<?= e($user['city'] ?? '') ?>" data-preview="city"></div>
    <div><label for="pf-board">Board</label>
      <select id="pf-board" name="board_id">
        <option value="0">— Board select nahi kiya —</option>
        <?php foreach (boards_list($pdo) as $b): ?>
        <option value="<?= (int)$b['id'] ?>" <?= (int)($user['board_id'] ?? 0) === (int)$b['id'] && (int)$b['id'] > 0 ? 'selected' : '' ?>><?= e($b['name']) ?> Board</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label for="pf-mobile">Mobile / WhatsApp</label><input id="pf-mobile" name="mobile" value="<?= e($user['mobile'] ?? '') ?>"></div>
    <div><label for="pf-address">Address</label><input id="pf-address" name="address" value="<?= e($user['address'] ?? '') ?>" data-preview="address"></div>
    <div><label for="pf-phone">Phone (paper par)</label><input id="pf-phone" name="phone" value="<?= e($user['phone'] ?? '') ?>" data-preview="phone"></div>
    <?php if ($profileExtra): ?>
    <div class="dash-brand-full"><label for="pf-footer">Paper ke neeche apni line <span class="dash-brand-opt">(optional, max 150)</span></label><input id="pf-footer" name="paper_footer" maxlength="150" value="<?= e($user['paper_footer'] ?? '') ?>" data-preview="footer" placeholder="Maslan: Admission open &mdash; Class 9 se 2nd Year"></div>
    <?php endif; ?>
    <div class="dash-brand-full"><label for="pf-logo">Logo (JPG/PNG/WebP, max 2 MB)</label><input id="pf-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" data-preview="logo"<?= $brandLocked ? ' disabled' : '' ?>></div>
    <p class="dash-brand-full"><button class="btn" type="submit">Save profile</button></p>
    </form>
    <div class="dash-brand-preview" aria-hidden="true">
      <span class="dash-brand-preview-label">Paper ke upar aise dikhega</span>
      <div class="dash-brand-head">
        <span class="dash-brand-logo"><?php if (!empty($user['logo_path'])): ?><img src="<?= e($user['logo_path']) ?>" alt=""><?php else: ?>Logo<?php endif; ?></span>
        <div><b data-preview-out="inst" data-empty="Aap ke institute ka naam"><?= e(trim($user['institute_name'] ?? '') ?: 'Aap ke institute ka naam') ?></b>
        <small><span data-preview-out="address"><?= e($user['address'] ?? '') ?></span> <span data-preview-out="city"><?= e($user['city'] ?? '') ?></span> <span data-preview-out="phone"><?= e($user['phone'] ?? '') ?></span></small></div>
      </div>
      <?php if ($profileExtra): ?><span class="dash-brand-preview-label dash-brand-preview-label2">Paper ke aakhir mein</span>
      <div class="dash-brand-foot"><span class="bp-end-stars" aria-hidden="true">&#9734; &#9734; &#9734;</span><span data-preview-out="footer" data-empty="(apni line yahan aayegi)"><?= e(trim((string)($user['paper_footer'] ?? '')) ?: '(apni line yahan aayegi)') ?></span></div><?php endif; ?>
    </div>
  </div>
</div>

<div class="dash-tabpanel panel" id="acc-papers" role="tabpanel" aria-labelledby="acc-tab-papers">
  <h3 class="dash-tabpanel-title">Recent generated papers</h3>
  <?php if (!$papers): ?><div class="empty-state"><h3>Abhi koi paper nahi banaya</h3><p>Jo test banao ge woh yahan aayega.</p><a class="btn small" href="make-test.php">Test banao</a></div>
  <?php else: ?><table><tr><th>Date</th><th>Subject</th><th>Code</th><th>Medium</th><th>Kholo</th><th>Word (Pro)</th></tr>
  <?php foreach ($papers as $g): ?><tr><td><?= e($g['created_at']) ?></td><td><?= e($g['subject_name']) ?></td><td><?= e($g['paper_code']) ?></td><td><?= e($g['medium']) ?></td><td><a class="btn small ghost" href="paper-edit.php?code=<?= e(urlencode((string)$g['paper_code'])) ?>">Kholo / edit</a></td><td><form method="post" action="download-word.php"><?= csrf_field() ?><input type="hidden" name="paper_id" value="<?= (int)$g['id'] ?>"><button class="btn small ghost" type="submit">Word</button></form></td></tr><?php endforeach; ?>
  </table><?php endif; ?>
</div>

<div class="dash-tabpanel panel" id="acc-plan" role="tabpanel" aria-labelledby="acc-tab-plan">
  <h3 class="dash-tabpanel-title">Plan &amp; payments</h3>
  <h4>My subscriptions</h4>
  <?php if (!$subs): ?><div class="empty-state"><h3>Abhi koi Pro class nahi</h3><p>Pro lene par saray chapters aur Word download khul jate hain.</p><a class="btn small" href="plans.php">Plans dekho</a></div>
  <?php else: ?><table><tr><th>Class</th><th>Status</th><th>Expiry</th></tr>
  <?php foreach ($subs as $s): $expired = strtotime($s['expires_at']) <= time(); ?><tr><td><?= e($s['label']) ?></td><td><?= $s['status'] === 'active' && $expired ? 'Expired' : e(ucfirst($s['status'])) ?></td><td><?= e($s['expires_at']) ?></td></tr><?php endforeach; ?>
  </table><?php endif; ?>
  <h4>My payments</h4>
  <?php if (!$payments): ?><div class="empty-state"><h3>Koi payment nahi</h3><p>Payment bhejoge to us ka status yahan dikhega.</p></div>
  <?php else: ?><table><tr><th>Date</th><th>Amount</th><th>Plan</th><th>Method</th><th>Transaction</th><th>Status</th><th>Admin note</th></tr>
  <?php foreach ($payments as $p): ?><tr><td><?= e($p['created_at']) ?></td><td>Rs <?= e(number_format((float)$p['amount'])) ?></td><td><?= e($p['plan_label'] ?? 'Class Pro') ?></td><td><?= e($p['method']) ?></td><td><?= e($p['transaction_id']) ?></td><td><?= e($p['status']) ?></td><td><?= e($p['admin_note'] ?? '') ?></td></tr><?php endforeach; ?>
  </table><?php endif; ?>
</div>

<div class="dash-tabpanel panel" id="acc-institute" role="tabpanel" aria-labelledby="acc-tab-institute">
  <h3 class="dash-tabpanel-title">Institute Plan</h3>
<?php if ($instMembership): $instActive = institute_is_active($instMembership); ?>
  <p style="margin-top:0"><b><?= e($instMembership['name']) ?></b> · <?= e(institute_plan_info($instMembership['plan'])['label']) ?> ·
  <span class="badge <?= $instActive ? 'free' : 'lock' ?>"><?= $instActive ? 'Active — saari classes Pro' : e(ucfirst($instMembership['status'])) ?></span>
  <?php if (!empty($instMembership['expires_at'])): ?>· expiry <?= e(date('d M Y', strtotime($instMembership['expires_at']))) ?><?php endif; ?></p>
  <?php if (($instMembership['member_role'] ?? '') === 'owner'): ?>
  <p>Teachers ko ye join code dein: <b class="join-code"><?= e($instMembership['join_code']) ?></b><br>
  Teachers joined: <b><?= $pdo ? institute_teacher_count($pdo, (int)$instMembership['id']) : 0 ?> / <?= (int)$instMembership['teacher_limit'] ?></b> (owner is limit mein count nahi hota)<br>
  <a class="btn small" href="my-teachers.php">My Teachers — account banao, classes chuno</a></p>
  <?php else: ?>
  <p>Aap is institute ke teacher member hain. Jab tak plan active hai, institute ki di hui classes/subjects ke chapters aur Word download khulay hain. <a href="my-teachers.php">Meri access dekho</a></p>
  <?php endif; ?>
<?php else: ?>
  <p style="margin-top:0">Academy ka <b>join code</b> hai to yahan lagao, saari classes Pro khul jayengi. Academy owner ho to <a href="institute.php">Institute Plan</a> mein saaray teachers ek package mein aa jate hain.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join_institute">
  <label for="join-code">Institute join code</label><input id="join-code" name="join_code" required maxlength="16" placeholder="Maslan AB3K9XYZ" style="text-transform:uppercase;max-width:260px">
  <p><button class="btn small" type="submit">Join karo</button> <a class="btn small ghost" href="institute.php">Institute Plan dekho</a></p>
  </form>
<?php endif; ?>
</div>

<?php if ($showReferral):
  $refCode = referral_ensure_code($pdo, $user);
  $refStats = referral_stats($pdo, (int)$user['id']); ?>
<div class="dash-tabpanel panel" id="acc-referral" role="tabpanel" aria-labelledby="acc-tab-referral">
  <h3 class="dash-tabpanel-title">Referral — commission kamao</h3>
  <p style="margin-top:0">Dost ko apna link bhejo, woh Pro le to aap ko <b><?= e(rtrim(rtrim(number_format(referral_commission_percent(), 2), '0'), '.')) ?>% commission</b> milega.
  Available balance: <b>Rs <?= e(number_format($refStats['available'], 2)) ?></b> · total kamaya Rs <?= e(number_format($refStats['earned'], 2)) ?> · <?= (int)$refStats['signups'] ?> signups</p>
  <?php if ($refCode): ?><p><input readonly value="<?= e(referral_link_url($refCode)) ?>" style="max-width:560px" onclick="this.select()" aria-label="Aap ka referral link">
  <a class="btn small" href="referral.php">Referral page kholo</a></p><?php endif; ?>
</div>
<?php endif; ?>
</section>
<script src="assets/js/dashboard.js" defer></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
