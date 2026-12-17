<?php
require_once __DIR__ . '/../includes/support.php';
require_once __DIR__ . '/../includes/institute.php';
require_once __DIR__ . '/../includes/referral.php';
require_once __DIR__ . '/../includes/coupon.php';
require_once __DIR__ . '/../includes/pairing-schemes.php';
$base = '../'; $pageTitle = 'Dashboard';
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

$revenue30 = 0.0; $recentPayments = []; $recentSignups = [];
if ($pdo) {
    try { $revenue30 = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn(); } catch (Throwable $ex) {}
    try { $recentPayments = $pdo->query("SELECT p.amount, p.method, p.status, p.created_at, u.name FROM payments p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC, p.id DESC LIMIT 5")->fetchAll(); } catch (Throwable $ex) {}
    try { $recentSignups = $pdo->query("SELECT name, email, role, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5")->fetchAll(); } catch (Throwable $ex) {}
}
include __DIR__ . '/../includes/header.php';
$alerts = [];
if (!empty($counts['pending_payments'])) $alerts[] = [(int)$counts['pending_payments'] . ' payments approval ke liye pending hain', 'payments.php', 'Payments dekho'];
if (!empty($counts['support_unread'])) $alerts[] = [(int)$counts['support_unread'] . ' support messages unread hain', 'support.php', 'Support dekho'];
if (!empty($counts['new_institute_leads'])) $alerts[] = [(int)$counts['new_institute_leads'] . ' nayi institute leads aayi hain', 'institutes.php', 'Leads dekho'];
if (!empty($counts['pending_referral_payouts'])) $alerts[] = [(int)$counts['pending_referral_payouts'] . ' referral payouts pending hain', 'referrals.php', 'Payouts dekho'];
?>
<section class="admin-panel" aria-labelledby="attention-heading">
  <h2 id="attention-heading">Tawajju chahiye</h2>
  <?php if ($alerts): ?>
  <ul class="admin-attention">
    <?php foreach ($alerts as $a): ?><li><span><?= e($a[0]) ?></span><a class="btn small" href="<?= e($a[1]) ?>"><?= e($a[2]) ?></a></li><?php endforeach; ?>
  </ul>
  <?php else: ?><p class="admin-empty">Sab theek hai — koi pending kaam nahi.</p><?php endif; ?>
</section>

<section class="admin-stats" aria-label="Ahem numbers">
  <article class="admin-stat"><p>Revenue (30 din)</p><strong>Rs <?= e(number_format($revenue30)) ?></strong></article>
  <article class="admin-stat"><p>Pro subscriptions</p><strong><?= (int)($counts['active_subscriptions'] ?? 0) ?></strong></article>
  <article class="admin-stat"><p>Users</p><strong><?= (int)($counts['users'] ?? 0) ?></strong></article>
  <article class="admin-stat"><p>Pending payments</p><strong><?= (int)($counts['pending_payments'] ?? 0) ?></strong></article>
</section>

<div class="admin-two-col">
<section class="admin-panel" aria-labelledby="recent-payments-heading">
  <h2 id="recent-payments-heading">Recent payments</h2>
  <?php if ($recentPayments): ?>
  <table class="admin-table"><thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead><tbody>
  <?php foreach ($recentPayments as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num">Rs <?= e(number_format((float)$r['amount'])) ?></td><td><?= e(ucfirst((string)$r['method'])) ?></td><td><span class="admin-status admin-status-<?= e($r['status']) ?>"><?= e(ucfirst((string)$r['status'])) ?></span></td><td class="num"><?= e(date('d M Y', strtotime((string)$r['created_at']))) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php else: ?><p class="admin-empty">Abhi koi payment nahi aayi.</p><?php endif; ?>
</section>

<section class="admin-panel" aria-labelledby="recent-signups-heading">
  <h2 id="recent-signups-heading">Recent signups</h2>
  <?php if ($recentSignups): ?>
  <table class="admin-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Date</th></tr></thead><tbody>
  <?php foreach ($recentSignups as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e(ucfirst((string)$r['role'])) ?></td><td class="num"><?= e(date('d M Y', strtotime((string)$r['created_at']))) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php else: ?><p class="admin-empty">Abhi koi signup nahi.</p><?php endif; ?>
</section>
</div>

<p class="admin-content-row">
  <span>Subjects <strong><?= (int)($counts['subjects'] ?? 0) ?></strong></span>
  <span>Chapters <strong><?= (int)($counts['chapters'] ?? 0) ?></strong></span>
  <span>Questions <strong><?= (int)($counts['questions'] ?? 0) ?></strong></span>
  <span>Ready tests <strong><?= (int)($counts['ready_tests'] ?? 0) ?></strong></span>
</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
