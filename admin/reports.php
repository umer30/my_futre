<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/support.php';
require_once __DIR__ . '/../includes/institute.php';
require_once __DIR__ . '/../includes/referral.php';
$base = '../'; $pageTitle = 'Admin — Reports';
$user = require_admin('../');
$pdo = db();

/* ---------------- Date range ----------------
   Presets: today / 7d / 30d / month / all / custom (from+to dates).
   Range [from, to) hai: to exclusive hai taake aakhri din poora shamil ho. */
$range = (string)($_GET['range'] ?? '30d');
if (!in_array($range, ['today', '7d', '30d', 'month', 'all', 'custom'], true)) $range = '30d';
$today = new DateTimeImmutable('today');
$fromDt = null; $toDt = null; $rangeLabel = 'Last 30 days';
switch ($range) {
    case 'today':
        $fromDt = $today; $toDt = $today->modify('+1 day'); $rangeLabel = 'Today'; break;
    case '7d':
        $fromDt = $today->modify('-6 days'); $toDt = $today->modify('+1 day'); $rangeLabel = 'Last 7 days'; break;
    case '30d':
        $fromDt = $today->modify('-29 days'); $toDt = $today->modify('+1 day'); $rangeLabel = 'Last 30 days'; break;
    case 'month':
        $fromDt = $today->modify('first day of this month'); $toDt = $fromDt->modify('+1 month'); $rangeLabel = 'This month'; break;
    case 'all':
        $fromDt = null; $toDt = null; $rangeLabel = 'All time'; break;
    case 'custom':
        $f = DateTimeImmutable::createFromFormat('Y-m-d', (string)($_GET['from'] ?? ''));
        $t = DateTimeImmutable::createFromFormat('Y-m-d', (string)($_GET['to'] ?? ''));
        if ($f && $t && $t >= $f) {
            $fromDt = $f->setTime(0, 0); $toDt = $t->setTime(0, 0)->modify('+1 day');
            $rangeLabel = $f->format('d M Y') . ' – ' . $t->format('d M Y');
        } else {
            $range = '30d';
            $fromDt = $today->modify('-29 days'); $toDt = $today->modify('+1 day');
            $rangeLabel = 'Last 30 days';
        }
        break;
}
$fromStr = $fromDt ? $fromDt->format('Y-m-d H:i:s') : null;
$toStr = $toDt ? $toDt->format('Y-m-d H:i:s') : null;

/** Range condition fragment + params kisi datetime column/expression ke liye. */
function range_cond(string $col, ?string $fromStr, ?string $toStr): array {
    if ($fromStr === null || $toStr === null) return ['1=1', []];
    return ["$col >= ? AND $col < ?", [$fromStr, $toStr]];
}
function q1(?PDO $pdo, string $sql, array $params = []) {
    if (!$pdo) return null;
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    } catch (Throwable $ex) { return null; }
}
function qrow(?PDO $pdo, string $sql, array $params = []): array {
    if (!$pdo) return [];
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetch() ?: [];
    } catch (Throwable $ex) { return []; }
}
function qall(?PDO $pdo, string $sql, array $params = []): array {
    if (!$pdo) return [];
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll() ?: [];
    } catch (Throwable $ex) { return []; }
}
function rs($v): string { return 'Rs ' . number_format((float)($v ?? 0)); }
function num($v): string { return number_format((int)($v ?? 0)); }

/* payments.plan_type column institute SQL se aata hai; na ho to purana
   behaviour ('classes') fallback — page SQL import se pehle bhi chale. */
$hasPlanType = false;
if ($pdo) {
    try {
        $hasPlanType = (bool)$pdo->query("SHOW COLUMNS FROM payments LIKE 'plan_type'")->fetch();
    } catch (Throwable $ex) { $hasPlanType = false; }
}
$planTypeExpr = $hasPlanType ? "COALESCE(NULLIF(p.plan_type,''),'classes')" : "'classes'";
$planLabelExpr = $hasPlanType ? 'p.plan_label' : 'NULL';
$payDateExpr = 'COALESCE(p.verified_at, p.created_at)';

$instituteReady = institute_tables_ready($pdo);
$referralReady = referral_tables_ready($pdo);
$supportReady = support_tables_ready($pdo);

/* ---------------- CSV export (admin only, range ke andar) ---------------- */
$export = (string)($_GET['export'] ?? '');
if ($export !== '' && $pdo) {
    $csvCell = static function ($v): string {
        $s = (string)($v ?? '');
        // Formula injection guard: = + - @ se shuru honay walay cell ko text banao.
        if ($s !== '' && str_contains('=+-@', $s[0])) $s = "'" . $s;
        return $s;
    };
    if ($export === 'payments') {
        [$cond, $params] = range_cond('p.created_at', $fromStr, $toStr);
        $rows = qall($pdo,
            "SELECT p.id, u.name AS user_name, u.email, p.amount, p.method, p.transaction_id,
                    p.status, $planTypeExpr AS plan_type, $planLabelExpr AS plan_label,
                    p.created_at, p.verified_at
             FROM payments p JOIN users u ON u.id = p.user_id
             WHERE $cond ORDER BY p.created_at DESC", $params);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payments-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // Excel Urdu/UTF-8 ke liye BOM
        fputcsv($out, ['id', 'user_name', 'email', 'amount_rs', 'method', 'transaction_id', 'status', 'plan_type', 'plan_label', 'created_at', 'verified_at']);
        foreach ($rows as $r) {
            fputcsv($out, array_map($csvCell, [$r['id'], $r['user_name'], $r['email'], $r['amount'], $r['method'],
                $r['transaction_id'], $r['status'], $r['plan_type'], $r['plan_label'], $r['created_at'], $r['verified_at']]));
        }
        fclose($out);
        exit;
    }
    if ($export === 'users') {
        [$cond, $params] = range_cond('created_at', $fromStr, $toStr);
        // password_hash kabhi export nahi hota.
        $refCol = $referralReady ? ', referral_code' : '';
        $rows = qall($pdo,
            "SELECT id, name, email, role, institute_name, city, mobile, created_at $refCol
             FROM users WHERE $cond ORDER BY created_at DESC", $params);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="users-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $head = ['id', 'name', 'email', 'role', 'institute_name', 'city', 'mobile', 'created_at'];
        if ($referralReady) $head[] = 'referral_code';
        fputcsv($out, $head);
        foreach ($rows as $r) {
            $line = [$r['id'], $r['name'], $r['email'], $r['role'], $r['institute_name'], $r['city'], $r['mobile'], $r['created_at']];
            if ($referralReady) $line[] = $r['referral_code'] ?? '';
            fputcsv($out, array_map($csvCell, $line));
        }
        fclose($out);
        exit;
    }
}

/* ---------------- KPI metrics ---------------- */
[$uCond, $uParams] = range_cond('created_at', $fromStr, $toStr);
$totalUsers = (int)q1($pdo, 'SELECT COUNT(*) FROM users');
$newUsers = (int)q1($pdo, "SELECT COUNT(*) FROM users WHERE $uCond", $uParams);
$roleRows = qall($pdo, 'SELECT role, COUNT(*) AS c FROM users GROUP BY role');
$roles = ['institute' => 0, 'teacher' => 0, 'student' => 0, 'admin' => 0];
foreach ($roleRows as $r) $roles[$r['role']] = (int)$r['c'];

/* Pro active users: active subscription (koi class) YA active institute member.
   Admin shamil nahi. Institute tables na hon to sirf subscriptions. */
$proUsers = 0;
if ($pdo) {
    $proSql = "SELECT COUNT(DISTINCT u.id) FROM users u WHERE u.role <> 'admin' AND (
        EXISTS (SELECT 1 FROM subscriptions s WHERE s.user_id = u.id
                AND s.status = 'active' AND s.expires_at > NOW())";
    if ($instituteReady) {
        $proSql .= " OR EXISTS (SELECT 1 FROM institute_members m
                JOIN institutes i ON i.id = m.institute_id
                WHERE m.user_id = u.id AND i.status = 'active'
                  AND (i.starts_at IS NULL OR i.starts_at <= NOW())
                  AND (i.expires_at IS NULL OR i.expires_at > NOW()))";
    }
    $proSql .= ')';
    $proUsers = (int)q1($pdo, $proSql);
}

[$pCond, $pParams] = range_cond($payDateExpr, $fromStr, $toStr);
$payRow = qrow($pdo,
    "SELECT COUNT(*) AS c, COALESCE(SUM(p.amount),0) AS rev
     FROM payments p WHERE p.status = 'verified' AND $pCond", $pParams);
$approvedCount = (int)($payRow['c'] ?? 0);
$revenue = (float)($payRow['rev'] ?? 0);
$pendingPayments = (int)q1($pdo, "SELECT COUNT(*) FROM payments WHERE status = 'pending'");
$pendingAmount = (float)q1($pdo, "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending'");
$revenueByPlan = qall($pdo,
    "SELECT $planTypeExpr AS plan_type, COUNT(*) AS c, COALESCE(SUM(p.amount),0) AS rev
     FROM payments p WHERE p.status = 'verified' AND $pCond
     GROUP BY plan_type ORDER BY rev DESC", $pParams);
$planLabels = ['classes' => 'Class bundle', 'institute' => 'Institute', 'institute_plus' => 'Institute Plus'];

/* Institute metrics */
$instTotal = $instActive = $leadsRange = $leadsConverted = $leadsNewQueue = 0;
if ($instituteReady) {
    $instTotal = (int)q1($pdo, 'SELECT COUNT(*) FROM institutes');
    $instActive = (int)q1($pdo, "SELECT COUNT(*) FROM institutes WHERE status = 'active'
        AND (starts_at IS NULL OR starts_at <= NOW()) AND (expires_at IS NULL OR expires_at > NOW())");
    [$lCond, $lParams] = range_cond('created_at', $fromStr, $toStr);
    $leadRow = qrow($pdo,
        "SELECT COUNT(*) AS c, SUM(status = 'converted') AS conv FROM institute_leads WHERE $lCond", $lParams);
    $leadsRange = (int)($leadRow['c'] ?? 0);
    $leadsConverted = (int)($leadRow['conv'] ?? 0);
    $leadsNewQueue = (int)q1($pdo, "SELECT COUNT(*) FROM institute_leads WHERE status = 'new'");
}
$leadConvPct = $leadsRange > 0 ? round($leadsConverted * 100 / $leadsRange) : 0;

/* Referral metrics */
$refSignups = $refPaid = 0; $commission = 0.0; $pendingPayouts = 0; $pendingPayoutAmount = 0.0;
if ($referralReady) {
    [$rCond, $rParams] = range_cond('created_at', $fromStr, $toStr);
    $refSignups = (int)q1($pdo, "SELECT COUNT(*) FROM referrals WHERE $rCond", $rParams);
    [$rwCond, $rwParams] = range_cond('rewarded_at', $fromStr, $toStr);
    $refRow = qrow($pdo,
        "SELECT COUNT(*) AS c, COALESCE(SUM(reward_amount),0) AS comm
         FROM referrals WHERE status = 'rewarded' AND $rwCond", $rwParams);
    $refPaid = (int)($refRow['c'] ?? 0);
    $commission = (float)($refRow['comm'] ?? 0);
    $poRow = qrow($pdo,
        "SELECT COUNT(*) AS c, COALESCE(SUM(amount),0) AS amt
         FROM referral_payouts WHERE status = 'requested'");
    $pendingPayouts = (int)($poRow['c'] ?? 0);
    $pendingPayoutAmount = (float)($poRow['amt'] ?? 0);
}

/* Support metrics (current queue, range se bahir) */
$supportOpen = $supportUnread = 0;
if ($supportReady) {
    $supportOpen = (int)q1($pdo, "SELECT COUNT(*) FROM support_threads WHERE status = 'open'");
    $supportUnread = (int)q1($pdo, 'SELECT COUNT(*) FROM support_messages WHERE is_admin = 0 AND is_read = 0');
}

/* ---------------- Charts: last 14 days (range se alag, label wazeh) ---------------- */
$days = [];
for ($i = 13; $i >= 0; $i--) $days[$today->modify("-$i days")->format('Y-m-d')] = ['signups' => 0, 'revenue' => 0.0];
$chartFrom = $today->modify('-13 days')->format('Y-m-d 00:00:00');
foreach (qall($pdo,
    'SELECT DATE(created_at) AS d, COUNT(*) AS c FROM users WHERE created_at >= ? GROUP BY DATE(created_at)',
    [$chartFrom]) as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['signups'] = (int)$r['c'];
}
foreach (qall($pdo,
    "SELECT DATE($payDateExpr) AS d, COALESCE(SUM(p.amount),0) AS rev FROM payments p
     WHERE p.status = 'verified' AND $payDateExpr >= ? GROUP BY DATE($payDateExpr)",
    [$chartFrom]) as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['revenue'] = (float)$r['rev'];
}
$maxSignups = max(1, ...array_column($days, 'signups'));
$maxRevenue = max(1.0, ...array_column($days, 'revenue'));
$maxPlanRev = 1.0;
foreach ($revenueByPlan as $r) $maxPlanRev = max($maxPlanRev, (float)$r['rev']);

/* ---------------- Tables ---------------- */
$recentPayments = qall($pdo,
    "SELECT p.id, p.amount, p.method, p.status, $planTypeExpr AS plan_type,
            $planLabelExpr AS plan_label, p.created_at, u.name, u.email
     FROM payments p JOIN users u ON u.id = p.user_id
     WHERE $pCond OR p.status = 'pending'
     ORDER BY p.created_at DESC LIMIT 10", $pParams);
$recentUsers = qall($pdo,
    "SELECT id, name, email, role, city, created_at FROM users
     WHERE $uCond ORDER BY created_at DESC LIMIT 10", $uParams);
$recentLeads = [];
if ($instituteReady) {
    [$lCond2, $lParams2] = range_cond('created_at', $fromStr, $toStr);
    $recentLeads = qall($pdo,
        "SELECT academy_name, owner_name, phone, city, teacher_count, status, created_at
         FROM institute_leads WHERE $lCond2 ORDER BY created_at DESC LIMIT 10", $lParams2);
}
$topReferrers = [];
if ($referralReady) {
    [$rwCond2, $rwParams2] = range_cond('r.rewarded_at', $fromStr, $toStr);
    $topReferrers = qall($pdo,
        "SELECT u.name, u.email, COUNT(*) AS rewarded, COALESCE(SUM(r.reward_amount),0) AS comm
         FROM referrals r JOIN users u ON u.id = r.referrer_id
         WHERE r.status = 'rewarded' AND $rwCond2
         GROUP BY u.id, u.name, u.email ORDER BY comm DESC LIMIT 10", $rwParams2);
}
$classPro = qall($pdo,
    "SELECT c.label, COUNT(DISTINCT s.user_id) AS pro_users, COUNT(*) AS subs
     FROM classes c LEFT JOIN subscriptions s
       ON s.class_id = c.id AND s.status = 'active' AND s.expires_at > NOW()
     GROUP BY c.id, c.label, c.sort_order ORDER BY c.sort_order");
$contentStats = qall($pdo,
    "SELECT c.label,
            COUNT(DISTINCT ch.id) AS chapters,
            COUNT(DISTINCT q.id) AS questions,
            COUNT(DISTINCT rt.id) AS ready_tests
     FROM classes c
     LEFT JOIN subjects su ON su.class_id = c.id
     LEFT JOIN chapters ch ON ch.subject_id = su.id
     LEFT JOIN questions q ON q.chapter_id = ch.id AND q.is_active = 1
     LEFT JOIN ready_tests rt ON rt.subject_id = su.id
     GROUP BY c.id, c.label, c.sort_order ORDER BY c.sort_order");

$presets = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days',
            'month' => 'This month', 'all' => 'All time'];
$exportQs = 'range=' . urlencode($range)
    . ($range === 'custom' && $fromDt && $toDt
        ? '&from=' . $fromDt->format('Y-m-d') . '&to=' . $toDt->modify('-1 day')->format('Y-m-d') : '');

include __DIR__ . '/../includes/header.php';
?>
<h1>Reports</h1>
<p class="hint">Range: <b><?= e($rangeLabel) ?></b> — range wali values isi period ki hain,
“all-time / current” labelled values poori history ya abhi ki queue hain.</p>
<?php if (!$pdo): ?><?= db_setup_notice() ?><?php endif; ?>

<form method="get" class="card no-print report-filter">
  <div class="action-row" style="margin:0">
    <?php foreach ($presets as $key => $label): ?>
      <a class="btn small <?= $range === $key ? '' : 'ghost' ?>" href="reports.php?range=<?= e($key) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="action-row" style="margin-bottom:0">
    <input type="hidden" name="range" value="custom">
    <label>From <input type="date" name="from" value="<?= e($fromDt ? $fromDt->format('Y-m-d') : '') ?>"></label>
    <label>To <input type="date" name="to" value="<?= e($toDt ? $toDt->modify('-1 day')->format('Y-m-d') : '') ?>"></label>
    <button class="btn small" type="submit">Custom range</button>
    <a class="btn small ghost" href="reports.php?export=payments&amp;<?= e($exportQs) ?>">Payments CSV</a>
    <a class="btn small ghost" href="reports.php?export=users&amp;<?= e($exportQs) ?>">Users CSV</a>
    <button class="btn small ghost" type="button" onclick="window.print()">Print summary</button>
  </div>
</form>

<h2>Users &amp; Pro</h2>
<div class="grid report-kpis">
  <div class="card"><h3>Total users</h3><p class="report-num"><?= num($totalUsers) ?></p><p class="hint">all-time</p></div>
  <div class="card"><h3>New signups</h3><p class="report-num"><?= num($newUsers) ?></p><p class="hint"><?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Pro users active</h3><p class="report-num"><?= num($proUsers) ?></p><p class="hint">current — subscription ya institute member</p></div>
  <div class="card"><h3>Users by role</h3>
    <p class="hint" style="margin:0">Institute <?= num($roles['institute']) ?> · Teacher <?= num($roles['teacher']) ?><br>
    Student <?= num($roles['student']) ?> · Admin <?= num($roles['admin']) ?> (all-time)</p></div>
</div>

<h2>Payments &amp; revenue</h2>
<div class="grid report-kpis">
  <div class="card"><h3>Revenue (approved)</h3><p class="report-num"><?= e(rs($revenue)) ?></p><p class="hint"><?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Approved payments</h3><p class="report-num"><?= num($approvedCount) ?></p><p class="hint"><?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Pending payments</h3><p class="report-num"><?= num($pendingPayments) ?></p><p class="hint">current queue · <?= e(rs($pendingAmount)) ?></p></div>
</div>
<div class="card">
  <h3>Revenue by plan (<?= e($rangeLabel) ?>)</h3>
  <?php if (!$revenueByPlan): ?><p class="hint">Is range mein approved payment nahi hai.</p><?php endif; ?>
  <?php foreach ($revenueByPlan as $r): ?>
    <div class="report-bar-row">
      <span class="report-bar-label"><?= e($planLabels[$r['plan_type']] ?? $r['plan_type']) ?></span>
      <span class="report-bar-track"><span class="report-bar" style="width:<?= max(2, round((float)$r['rev'] * 100 / $maxPlanRev)) ?>%"></span></span>
      <span class="report-bar-val"><?= e(rs($r['rev'])) ?> (<?= num($r['c']) ?>)</span>
    </div>
  <?php endforeach; ?>
</div>

<h2>Last 14 days</h2>
<div class="grid">
  <div class="card">
    <h3>Signups per day</h3>
    <?php foreach ($days as $d => $v): ?>
      <div class="report-bar-row">
        <span class="report-bar-label"><?= e(date('d M', strtotime($d))) ?></span>
        <span class="report-bar-track"><span class="report-bar" style="width:<?= max(2, round($v['signups'] * 100 / $maxSignups)) ?>%"></span></span>
        <span class="report-bar-val"><?= num($v['signups']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3>Revenue per day (approved)</h3>
    <?php foreach ($days as $d => $v): ?>
      <div class="report-bar-row">
        <span class="report-bar-label"><?= e(date('d M', strtotime($d))) ?></span>
        <span class="report-bar-track"><span class="report-bar report-bar-green" style="width:<?= max(2, round($v['revenue'] * 100 / $maxRevenue)) ?>%"></span></span>
        <span class="report-bar-val"><?= e(rs($v['revenue'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<h2>Institute Plan</h2>
<?php if (!$instituteReady): ?>
  <?= institute_setup_notice() ?>
<?php else: ?>
<div class="grid report-kpis">
  <div class="card"><h3>Institutes</h3><p class="report-num"><?= num($instTotal) ?></p><p class="hint">all-time · active <?= num($instActive) ?></p></div>
  <div class="card"><h3>New leads</h3><p class="report-num"><?= num($leadsRange) ?></p><p class="hint"><?= e($rangeLabel) ?> · queue mein new <?= num($leadsNewQueue) ?></p></div>
  <div class="card"><h3>Lead conversion</h3><p class="report-num"><?= (int)$leadConvPct ?>%</p><p class="hint"><?= num($leadsConverted) ?> converted / <?= num($leadsRange) ?> leads (<?= e($rangeLabel) ?>)</p></div>
</div>
<?php endif; ?>

<h2>Referral</h2>
<?php if (!$referralReady): ?>
  <?= referral_setup_notice() ?>
<?php else: ?>
<div class="grid report-kpis">
  <div class="card"><h3>Referral signups</h3><p class="report-num"><?= num($refSignups) ?></p><p class="hint"><?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Paid referrals</h3><p class="report-num"><?= num($refPaid) ?></p><p class="hint">rewarded, <?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Commission earned</h3><p class="report-num"><?= e(rs($commission)) ?></p><p class="hint"><?= e($rangeLabel) ?></p></div>
  <div class="card"><h3>Pending payouts</h3><p class="report-num"><?= e(rs($pendingPayoutAmount)) ?></p><p class="hint">current · <?= num($pendingPayouts) ?> requests</p></div>
</div>
<?php endif; ?>

<h2>Support</h2>
<?php if (!$supportReady): ?>
  <?= support_setup_notice() ?>
<?php else: ?>
<div class="grid report-kpis">
  <div class="card"><h3>Open threads</h3><p class="report-num"><?= num($supportOpen) ?></p><p class="hint">current</p></div>
  <div class="card"><h3>Unread messages</h3><p class="report-num"><?= num($supportUnread) ?></p><p class="hint">user messages jo admin ne nahi parhe</p></div>
</div>
<?php endif; ?>

<h2>Class-wise Pro subscriptions (current)</h2>
<table>
  <tr><th>Class</th><th>Pro users (subscription)</th><th>Active subscriptions</th></tr>
  <?php foreach ($classPro as $r): ?>
    <tr><td><?= e($r['label']) ?></td><td><?= num($r['pro_users']) ?></td><td><?= num($r['subs']) ?></td></tr>
  <?php endforeach; ?>
</table>
<p class="hint">Institute members saari classes ke Pro hain; woh is class-wise table mein nahi,
upar “Pro users active” mein shamil hain.</p>

<h2>Content (current)</h2>
<table>
  <tr><th>Class</th><th>Chapters</th><th>Questions (active)</th><th>Ready tests</th></tr>
  <?php foreach ($contentStats as $r): ?>
    <tr><td><?= e($r['label']) ?></td><td><?= num($r['chapters']) ?></td>
        <td><?= num($r['questions']) ?></td><td><?= num($r['ready_tests']) ?></td></tr>
  <?php endforeach; ?>
</table>

<h2>Recent payments</h2>
<?php if (!$recentPayments): ?><p class="hint">Is range mein payment nahi hai.</p><?php else: ?>
<table>
  <tr><th>Date</th><th>User</th><th>Plan</th><th>Amount</th><th>Method</th><th>Status</th></tr>
  <?php foreach ($recentPayments as $r): ?>
    <tr>
      <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
      <td><?= e($r['name']) ?><br><span class="hint"><?= e($r['email']) ?></span></td>
      <td><?= e($r['plan_label'] ?: ($planLabels[$r['plan_type']] ?? $r['plan_type'])) ?></td>
      <td><?= e(rs($r['amount'])) ?></td>
      <td><?= e(ucfirst($r['method'])) ?></td>
      <td><span class="badge <?= $r['status'] === 'verified' ? 'free' : ($r['status'] === 'pending' ? 'lock' : 'pro') ?>"><?= e($r['status']) ?></span></td>
    </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<h2>Recent signups (<?= e($rangeLabel) ?>)</h2>
<?php if (!$recentUsers): ?><p class="hint">Is range mein signup nahi hai.</p><?php else: ?>
<table>
  <tr><th>Date</th><th>Name</th><th>Email</th><th>Role</th><th>City</th></tr>
  <?php foreach ($recentUsers as $r): ?>
    <tr><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= e($r['name']) ?></td>
        <td><?= e($r['email']) ?></td><td><?= e($r['role']) ?></td><td><?= e($r['city'] ?? '—') ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<?php if ($instituteReady): ?>
<h2>Recent institute leads (<?= e($rangeLabel) ?>)</h2>
<?php if (!$recentLeads): ?><p class="hint">Is range mein lead nahi hai.</p><?php else: ?>
<table>
  <tr><th>Date</th><th>Academy</th><th>Owner</th><th>Phone</th><th>City</th><th>Teachers</th><th>Status</th></tr>
  <?php foreach ($recentLeads as $r): ?>
    <tr><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= e($r['academy_name']) ?></td>
        <td><?= e($r['owner_name']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['city'] ?? '—') ?></td>
        <td><?= $r['teacher_count'] === null ? '—' : num($r['teacher_count']) ?></td><td><?= e($r['status']) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>

<?php if ($referralReady): ?>
<h2>Top referrers (<?= e($rangeLabel) ?>)</h2>
<?php if (!$topReferrers): ?><p class="hint">Is range mein rewarded referral nahi hai.</p><?php else: ?>
<table>
  <tr><th>Referrer</th><th>Paid referrals</th><th>Commission</th></tr>
  <?php foreach ($topReferrers as $r): ?>
    <tr><td><?= e($r['name']) ?><br><span class="hint"><?= e($r['email']) ?></span></td>
        <td><?= num($r['rewarded']) ?></td><td><?= e(rs($r['comm'])) ?></td></tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>

<p class="hint">Revenue sirf <b>verified</b> payments par hai, approval date
(verified_at) ke hisaab se. CSV export range ke andar hai; users CSV mein
password kabhi nahi jata.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
