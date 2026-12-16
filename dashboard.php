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
include __DIR__ . '/includes/header.php';
if (!empty($_SESSION['flash_err'])) { echo '<div class="alert err">' . e($_SESSION['flash_err']) . '</div>'; unset($_SESSION['flash_err']); }
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<h1>Dashboard — <?= e($user['name']) ?> (<?= e($user['role']) ?>)</h1>
<p><a class="btn small" href="ready-tests.php">Ready Tests</a>
<a class="btn small" href="mcq-bank.php">MCQ Bank</a>
<a class="btn ghost small" href="make-test.php">Create your own test</a>
<a class="btn ghost small" href="schedule.php">Test Schedule</a>
<a class="btn ghost small" href="e-sheet.php">E-Sheet</a>
<a class="btn ghost small" href="bundles.php">Complete Files</a>
<?php if (($user['role'] ?? '') === 'admin'): ?><a class="btn ghost small" href="admin/index.php">Admin panel</a>
<a class="btn ghost small" href="admin/payments.php">Admin: Payments</a>
<a class="btn ghost small" href="admin/settings.php">Admin: Settings</a><?php endif; ?></p>

<?php if ($dashClasses): ?>
<div class="section-title"><h2>Choose your class</h2><p>Subject chuno, test print karo</p></div>
<div class="class-grid">
<?php $ccStyles = ['cc-blue','cc-purple','cc-teal','cc-orange']; $ccIdx = 0;
foreach ($dashClasses as $c): $owned = has_active_subscription($user, (int)$c['id']); ?>
  <a class="class-card <?= $ccStyles[$ccIdx++ % 4] ?>" href="class.php?id=<?= (int)$c['id'] ?>">
    <span class="class-tile"><?= e((stripos($c['label'], '1st') !== false ? '11' : (stripos($c['label'], '2nd') !== false ? '12' : (preg_replace('/\D+/', '', (string)$c['label']) ?: 'TS')))) ?></span>
    <h3><?= e($c['label']) ?></h3>
    <p><?= $owned ? 'Pro active hai — saray chapters open' : 'Free chapters open hain' ?></p>
    <span class="pill"><?= $owned ? 'Pro active' : '2 chapters free' ?></span>
    <span class="chev">&rsaquo;</span>
  </a>
<?php endforeach; ?>
</div>
<div class="resource-grid">
  <a class="resource-card" href="schedule.php"><span class="res-tile green">&#128197;</span><span><h3>Test Schedule</h3><p>Poori dated schedule ek saath banao aur print karo.</p><span class="pill">Free tool</span></span><span class="chev">&rsaquo;</span></a>
  <a class="resource-card" href="e-sheet.php"><span class="res-tile pink">&#9998;</span><span><h3>E-Sheet</h3><p>Practice answer sheet, free print.</p><span class="pill">Free tool</span></span><span class="chev">&rsaquo;</span></a>
  <a class="resource-card" href="support.php"><span class="res-tile blue">&#128172;</span><span><h3>Support chat</h3><p>Sawal ya masla hai? Screenshot ke saath message bhejo.</p><span class="pill">Support</span></span><span class="chev">&rsaquo;</span></a>
  <a class="resource-card" href="plans.php"><span class="res-tile" style="background:linear-gradient(140deg,#EA580C,#F97316)">&#9733;</span><span><h3>Go Pro</h3><p>Saray chapters, full-book tests aur Word download unlock karo.</p><span class="pill">Pricing dekho</span></span><span class="chev">&rsaquo;</span></a>
</div>
<?php endif; ?>

<?php $instMembership = institute_membership($user); ?>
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
