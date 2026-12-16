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
<div class="grid">
<?php foreach ($counts as $k => $v): ?><div class="card"><h3><?= e(ucwords(str_replace('_',' ',$k))) ?></h3><p style="font-size:28px;margin:0"><?= (int)$v ?></p></div><?php endforeach; ?>
</div>
<p>
<a class="btn" href="reports.php">Reports</a>
<a class="btn" href="support.php">Support inbox<?php if (!empty($counts['support_unread'])): ?> (<?= (int)$counts['support_unread'] ?> new)<?php endif; ?></a>
<a class="btn" href="payments.php">Payments queue</a>
<a class="btn" href="institutes.php">Institutes<?php if (!empty($counts['new_institute_leads'])): ?> (<?= (int)$counts['new_institute_leads'] ?> new leads)<?php endif; ?></a>
<a class="btn" href="referrals.php">Referrals<?php if (!empty($counts['pending_referral_payouts'])): ?> (<?= (int)$counts['pending_referral_payouts'] ?> payouts)<?php endif; ?></a>
<a class="btn" href="coupons.php">Coupons<?php if (!empty($counts['active_coupons'])): ?> (<?= (int)$counts['active_coupons'] ?> active)<?php endif; ?></a>
<a class="btn" href="past-papers.php">Past Papers<?php if (!empty($counts['past_papers'])): ?> (<?= (int)$counts['past_papers'] ?>)<?php endif; ?></a>
<a class="btn" href="pairing-schemes.php">Pairing Schemes<?php if (isset($counts['pairing_schemes'])): ?> (<?= (int)$counts['pairing_schemes'] ?>/<?= (int)($counts['subjects'] ?? 36) ?>)<?php endif; ?></a>
<a class="btn" href="subjects.php">Subjects</a>
<a class="btn" href="chapters.php">Chapters</a>
<a class="btn" href="questions.php">Questions</a>
<a class="btn" href="ready-tests.php">Ready Tests</a>
<a class="btn" href="import-questions.php">Import Questions (CSV)</a>
<a class="btn" href="users.php">Users</a>
<a class="btn" href="settings.php">Settings</a>
<a class="btn" href="../schedule.php">Test Schedule</a>
<a class="btn" href="../e-sheet.php">E-Sheet</a>
</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
