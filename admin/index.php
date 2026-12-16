<?php
require_once __DIR__ . '/../includes/support.php';
require_once __DIR__ . '/../includes/institute.php';
require_once __DIR__ . '/../includes/referral.php';
require_once __DIR__ . '/../includes/coupon.php';
require_once __DIR__ . '/../includes/pairing-schemes.php';
$base = '../'; $pageTitle = 'Admin';
$user = require_admin('../');
$pdo = db();
$counts = [];
if ($pdo) {
    foreach (['users','subjects','chapters','questions','ready_tests','generated_papers','schedules'] as $t) {
        try { $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn(); }
        catch (Throwable $ex) { $counts[$t] = 0; }
    }
    $counts['pending_payments'] = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending'")->fetchColumn();
    $counts['active_subscriptions'] = (int)$pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status='active' AND expires_at > NOW()")->fetchColumn();
    if (institute_tables_ready($pdo)) {
        $counts['institutes'] = (int)$pdo->query('SELECT COUNT(*) FROM institutes')->fetchColumn();
        $counts['active_institutes'] = (int)$pdo->query("SELECT COUNT(*) FROM institutes WHERE status='active' AND (expires_at IS NULL OR expires_at > NOW())")->fetchColumn();
        $counts['new_institute_leads'] = (int)$pdo->query("SELECT COUNT(*) FROM institute_leads WHERE status='new'")->fetchColumn();
    }
    if (referral_tables_ready($pdo)) {
        $counts['referrals'] = (int)$pdo->query('SELECT COUNT(*) FROM referrals')->fetchColumn();
        $counts['pending_referral_payouts'] = (int)$pdo->query("SELECT COUNT(*) FROM referral_payouts WHERE status='requested'")->fetchColumn();
    }
    if (coupon_tables_ready($pdo)) {
        $counts['active_coupons'] = (int)$pdo->query('SELECT COUNT(*) FROM coupons WHERE is_active=1')->fetchColumn();
    }
    try { $counts['past_papers'] = (int)$pdo->query('SELECT COUNT(*) FROM past_papers')->fetchColumn(); }
    catch (Throwable $ex) { $counts['past_papers'] = 0; }
    if (pairing_schemes_table_ready($pdo)) {
        $st = $pdo->prepare('SELECT COUNT(DISTINCT subject_id) FROM pairing_schemes WHERE session_year = ?');
        $st->execute([pairing_session_year()]);
        $counts['pairing_schemes'] = (int)$st->fetchColumn();
    }
    if (support_tables_ready($pdo)) {
        $counts['support_open_threads'] = (int)$pdo->query("SELECT COUNT(*) FROM support_threads WHERE status='open'")->fetchColumn();
        $counts['support_unread'] = support_unread_count($user);
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="admin-hero">
  <div>
    <p style="font-size:11px;font-weight:900;letter-spacing:.16em;text-transform:uppercase;margin:0 0 8px;color:#B9D8FF">ADMIN WORKSPACE</p>
    <h1>Welcome to your dashboard</h1>
    <p>Manage your content, papers, users and payments from one place. Choose a section below to get started.</p>
  </div>
  <div class="admin-hero-mark" aria-hidden="true">TS</div>
</section>
<?php
$alerts = [];
if (!empty($counts['pending_payments'])) $alerts[] = [(int)$counts['pending_payments'] . ' payments need approval', 'payments.php'];
if (!empty($counts['support_unread'])) $alerts[] = [(int)$counts['support_unread'] . ' unread support messages', 'support.php'];
if (!empty($counts['new_institute_leads'])) $alerts[] = [(int)$counts['new_institute_leads'] . ' new institute leads', 'institutes.php'];
if (!empty($counts['pending_referral_payouts'])) $alerts[] = [(int)$counts['pending_referral_payouts'] . ' referral payouts are pending', 'referrals.php'];
?>
<?php if ($alerts): ?><div class="admin-alerts" aria-label="Items needing attention"><?php foreach ($alerts as $a): ?><div class="alert"><a href="<?= e($a[1]) ?>"><?= e($a[0]) ?> <span aria-hidden="true">→</span></a></div><?php endforeach; ?></div><?php endif; ?>
<section aria-labelledby="overview-heading">
  <h2 id="overview-heading">Overview</h2>
  <div class="grid">
  <?php
  $countLabels = [
    'users'=>['Registered users','Accounts in the system'],
    'subjects'=>['Subjects','Available subjects'],
    'chapters'=>['Chapters','Learning chapters'],
    'questions'=>['Questions','Question bank'],
    'ready_tests'=>['Ready tests','Published test sets'],
    'generated_papers'=>['Generated papers','Papers created'],
    'schedules'=>['Schedules','Scheduled tests'],
    'pending_payments'=>['Pending payments','Waiting for review'],
    'active_subscriptions'=>['Active subscriptions','Currently active'],
    'institutes'=>['Institutes','Institute accounts'],
    'active_institutes'=>['Active institutes','Currently active'],
    'new_institute_leads'=>['New institute leads','Need follow-up'],
    'referrals'=>['Referrals','Referral records'],
    'pending_referral_payouts'=>['Pending payouts','Waiting for review'],
    'active_coupons'=>['Active coupons','Available coupons'],
    'past_papers'=>['Past papers','Uploaded papers'],
    'pairing_schemes'=>['Pairing schemes','Subjects with schemes'],
    'support_open_threads'=>['Open support threads','Awaiting response'],
    'support_unread'=>['Unread support','New messages']
  ];
  foreach ($counts as $k => $v):
    $label = $countLabels[$k][0] ?? ucwords(str_replace('_',' ',$k));
    $hint = $countLabels[$k][1] ?? 'Current total';
  ?>
    <article class="card">
      <p class="admin-stat-label"><?= e($label) ?></p>
      <p class="admin-stat-value"><?= (int)$v ?></p>
      <p class="admin-stat-foot"><?= e($hint) ?></p>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<section aria-labelledby="management-heading">
  <h2 id="management-heading">Quick access</h2>
  <p>Open a section directly. You can always return here using Dashboard in the side menu.</p>
  <div class="admin-shortcuts">
    <a class="admin-shortcut" href="classes.php"><span class="admin-shortcut-icon">▦</span><span><strong>Classes & subjects</strong><small>Manage classes and subject lists</small></span></a>
    <a class="admin-shortcut" href="chapters.php"><span class="admin-shortcut-icon">≡</span><span><strong>Chapters & questions</strong><small>Maintain learning content and MCQs</small></span></a>
    <a class="admin-shortcut" href="ready-tests.php"><span class="admin-shortcut-icon">✓</span><span><strong>Ready tests</strong><small>Manage prepared tests</small></span></a>
    <a class="admin-shortcut" href="patterns.php"><span class="admin-shortcut-icon">▤</span><span><strong>Paper patterns</strong><small>Configure paper structure</small></span></a>
    <a class="admin-shortcut" href="past-papers.php"><span class="admin-shortcut-icon">▧</span><span><strong>Past papers</strong><small>Organise previous board papers</small></span></a>
    <a class="admin-shortcut" href="pairing-schemes.php"><span class="admin-shortcut-icon">⌘</span><span><strong>Pairing schemes</strong><small>Manage subject pairing schemes</small></span></a>
    <a class="admin-shortcut" href="payments.php"><span class="admin-shortcut-icon">₨</span><span><strong>Payments</strong><small>Review approvals and transactions</small></span></a>
    <a class="admin-shortcut" href="institutes.php"><span class="admin-shortcut-icon">⌂</span><span><strong>Institutes</strong><small>Manage institute accounts and leads</small></span></a>
    <a class="admin-shortcut" href="coupons.php"><span class="admin-shortcut-icon">%</span><span><strong>Coupons</strong><small>Create and manage discounts</small></span></a>
    <a class="admin-shortcut" href="users.php"><span class="admin-shortcut-icon">♙</span><span><strong>Users</strong><small>Accounts and access management</small></span></a>
    <a class="admin-shortcut" href="support.php"><span class="admin-shortcut-icon">?</span><span><strong>Support</strong><small>Respond to user requests</small></span></a>
    <a class="admin-shortcut" href="reports.php"><span class="admin-shortcut-icon">↗</span><span><strong>Reports</strong><small>Review system activity</small></span></a>
    <a class="admin-shortcut" href="referrals.php"><span class="admin-shortcut-icon">↗</span><span><strong>Referrals</strong><small>Manage referrals and payouts</small></span></a>
    <a class="admin-shortcut" href="settings.php"><span class="admin-shortcut-icon">⚙</span><span><strong>Settings</strong><small>Configure application settings</small></span></a>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
