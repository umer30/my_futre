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
<h1>Admin dashboard</h1>
<p>Yahan sirf management hai: content, papers, payments aur settings. Frontend wali cheezein (Go Pro, referral earning, user dashboard) admin mein nahi hain.</p>
<?php
$alerts = [];
if (!empty($counts['pending_payments'])) $alerts[] = [(int)$counts['pending_payments'] . ' payments approval ke liye pending hain', 'payments.php'];
if (!empty($counts['support_unread'])) $alerts[] = [(int)$counts['support_unread'] . ' support messages unread hain', 'support.php'];
if (!empty($counts['new_institute_leads'])) $alerts[] = [(int)$counts['new_institute_leads'] . ' nayi institute leads aayi hain', 'institutes.php'];
if (!empty($counts['pending_referral_payouts'])) $alerts[] = [(int)$counts['pending_referral_payouts'] . ' referral payouts pending hain', 'referrals.php'];
?>
<?php foreach ($alerts as $a): ?><div class="alert"><a href="<?= e($a[1]) ?>"><?= e($a[0]) ?> →</a></div><?php endforeach; ?>
<div class="grid">
<?php foreach ($counts as $k => $v): ?><div class="card"><h3><?= e(ucwords(str_replace('_',' ',$k))) ?></h3><p style="font-size:28px;margin:0"><?= (int)$v ?></p></div><?php endforeach; ?>
</div>
<h2>Management</h2>
<p>
<a class="btn" href="classes.php">Classes</a>
<a class="btn" href="subjects.php">Subjects</a>
<a class="btn" href="chapters.php">Chapters</a>
<a class="btn" href="questions.php">Questions</a>
<a class="btn" href="ready-tests.php">Ready Tests</a>
<a class="btn" href="patterns.php">Paper Patterns</a>
<a class="btn" href="past-papers.php">Past Papers</a>
<a class="btn" href="pairing-schemes.php">Pairing Schemes</a>
<a class="btn" href="payments.php">Payments</a>
<a class="btn" href="institutes.php">Institutes</a>
<a class="btn" href="referrals.php">Referrals</a>
<a class="btn" href="coupons.php">Coupons</a>
<a class="btn" href="users.php">Users</a>
<a class="btn" href="support.php">Support</a>
<a class="btn" href="reports.php">Reports</a>
<a class="btn" href="settings.php">Settings</a>
</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
