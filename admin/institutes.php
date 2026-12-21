<?php
require_once __DIR__ . '/../includes/institute.php';
$base = '../'; $pageTitle = 'Admin — Institutes';
$user = require_admin('../');
$pdo = db();
$tab = ($_GET['tab'] ?? '') === 'leads' ? 'leads' : 'institutes';
$ready = institute_tables_ready($pdo);

function admin_expiry_from_input(string $date): string {
    $ts = $date !== '' ? strtotime($date . ' 23:59:59') : false;
    if ($ts && $ts > time()) return date('Y-m-d H:i:s', $ts);
    $validUntil = strtotime(setting('pro_valid_until', '31 July 2027') . ' 23:59:59');
    return ($validUntil && $validUntil > time()) ? date('Y-m-d H:i:s', $validUntil) : date('Y-m-d H:i:s', strtotime('+1 year'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $email = trim(is_string($_POST['owner_email'] ?? null) ? $_POST['owner_email'] : '');
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $plan = in_array($_POST['plan'] ?? '', ['institute', 'institute_plus'], true) ? $_POST['plan'] : 'institute';
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]); $owner = $st->fetch();
        if (!$owner) flash('Owner nahi mila: ye email registered nahi hai. Pehle owner se account banwao.');
        elseif ($name === '') flash('Institute ka naam likho.');
        else {
            $id = institute_create_or_activate($pdo, (int)$owner['id'], $name, $plan,
                trim(is_string($_POST['city'] ?? null) ? $_POST['city'] : '') ?: null,
                trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '') ?: null,
                admin_expiry_from_input(is_string($_POST['expires_at'] ?? null) ? $_POST['expires_at'] : ''));
            $st = $pdo->prepare('SELECT join_code FROM institutes WHERE id = ?');
            $st->execute([$id]);
            flash('Institute active ho gaya. Join code: ' . $st->fetchColumn() . ' — owner ko dashboard par bhi dikhega.');
        }
        redirect('institutes.php');
    }
    if ($action === 'update') {
        $id = (int)($_POST['institute_id'] ?? 0);
        $plan = in_array($_POST['plan'] ?? '', ['institute', 'institute_plus'], true) ? $_POST['plan'] : 'institute';
        $status = in_array($_POST['status'] ?? '', ['pending', 'active', 'expired'], true) ? $_POST['status'] : 'pending';
        $limit = max(1, min(500, (int)($_POST['teacher_limit'] ?? 5)));
        $expiryInput = is_string($_POST['expires_at'] ?? null) ? $_POST['expires_at'] : '';
        $st = $pdo->prepare('SELECT * FROM institutes WHERE id = ?');
        $st->execute([$id]); $inst = $st->fetch();
        if ($inst) {
            $expiry = $expiryInput !== '' ? admin_expiry_from_input($expiryInput) : $inst['expires_at'];
            $st = $pdo->prepare('UPDATE institutes SET plan = ?, teacher_limit = ?, status = ?, expires_at = ?, starts_at = COALESCE(starts_at, NOW()) WHERE id = ?');
            $st->execute([$plan, $limit, $status, $expiry, $id]);
            flash('Institute update ho gaya.');
        }
        redirect('institutes.php');
    }
    if ($action === 'regen_code') {
        $id = (int)($_POST['institute_id'] ?? 0);
        $code = institute_generate_join_code($pdo);
        $pdo->prepare('UPDATE institutes SET join_code = ? WHERE id = ?')->execute([$code, $id]);
        flash('Naya join code: ' . $code . ' — purana code ab kaam nahi karega.');
        redirect('institutes.php');
    }
    if ($action === 'remove_member') {
        $memberId = (int)($_POST['member_id'] ?? 0);
        // Owner remove nahi hota, sirf teacher.
        $pdo->prepare("DELETE FROM institute_members WHERE id = ? AND role = 'teacher'")->execute([$memberId]);
        flash('Teacher member remove ho gaya, uska institute Pro band ho gaya.');
        redirect('institutes.php');
    }
    if ($action === 'lead_status') {
        $id = (int)($_POST['lead_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['new', 'contacted', 'converted', 'rejected'], true) ? $_POST['status'] : 'new';
        $pdo->prepare('UPDATE institute_leads SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash('Lead status update ho gaya: ' . $status);
        redirect('institutes.php?tab=leads');
    }
    if ($action === 'lead_convert') {
        $id = (int)($_POST['lead_id'] ?? 0);
        $email = trim(is_string($_POST['owner_email'] ?? null) ? $_POST['owner_email'] : '');
        $plan = in_array($_POST['plan'] ?? '', ['institute', 'institute_plus'], true) ? $_POST['plan'] : 'institute';
        $st = $pdo->prepare('SELECT * FROM institute_leads WHERE id = ?');
        $st->execute([$id]); $lead = $st->fetch();
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]); $owner = $st->fetch();
        if (!$lead) flash('Lead nahi mili.');
        elseif (!$owner) flash('Convert nahi hua: ye email registered nahi hai. Pehle owner se account banwao, phir convert karo.');
        else {
            $instId = institute_create_or_activate($pdo, (int)$owner['id'], $lead['academy_name'], $plan,
                $lead['city'], $lead['phone'], admin_expiry_from_input(''));
            $pdo->prepare("UPDATE institute_leads SET status = 'converted' WHERE id = ?")->execute([$id]);
            $st = $pdo->prepare('SELECT join_code FROM institutes WHERE id = ?');
            $st->execute([$instId]);
            flash('Lead convert ho gayi, institute active hai. Join code: ' . $st->fetchColumn());
        }
        redirect('institutes.php?tab=leads');
    }
}

$institutes = []; $leads = []; $membersByInst = [];
if ($pdo && $ready) {
    $institutes = $pdo->query(
        'SELECT i.*, u.name AS owner_name, u.email AS owner_email,
                (SELECT COUNT(*) FROM institute_members m WHERE m.institute_id = i.id AND m.role = \'teacher\') AS teacher_count
         FROM institutes i JOIN users u ON u.id = i.owner_user_id
         ORDER BY FIELD(i.status, \'active\', \'pending\', \'expired\'), i.created_at DESC'
    )->fetchAll();
    foreach ($pdo->query(
        'SELECT m.*, u.name, u.email FROM institute_members m JOIN users u ON u.id = m.user_id ORDER BY m.role ASC, m.joined_at ASC'
    )->fetchAll() as $m) {
        $membersByInst[(int)$m['institute_id']][] = $m;
    }
    $leadFilter = in_array($_GET['status'] ?? '', ['new', 'contacted', 'converted', 'rejected'], true) ? $_GET['status'] : '';
    if ($leadFilter) {
        $st = $pdo->prepare('SELECT * FROM institute_leads WHERE status = ? ORDER BY created_at DESC');
        $st->execute([$leadFilter]); $leads = $st->fetchAll();
    } else {
        $leads = $pdo->query("SELECT * FROM institute_leads ORDER BY FIELD(status,'new','contacted','converted','rejected'), created_at DESC")->fetchAll();
    }
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Institutes</h1>
<p><a href="index.php">Admin home</a> · <a href="institutes.php"<?= $tab === 'institutes' ? ' style="font-weight:bold"' : '' ?>>Institutes (<?= count($institutes) ?>)</a> · <a href="institutes.php?tab=leads"<?= $tab === 'leads' ? ' style="font-weight:bold"' : '' ?>>Leads (<?= count($leads) ?>)</a></p>
<?php if (!$pdo) echo db_setup_notice(); elseif (!$ready) echo institute_setup_notice(); ?>

<?php if ($ready && $tab === 'institutes'): ?>
<div class="panel" style="max-width:640px">
<h2 style="margin-top:0">Naya institute activate karo</h2>
<p style="color:var(--muted)">Owner ka account pehle bana hona chahiye. Payment approve honay par institute khud bhi ban jata hai — ye form manual activation ke liye hai.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<label>Owner email (registered) *</label><input type="email" name="owner_email" required>
<label>Institute / academy naam *</label><input name="name" required maxlength="200">
<label>Plan</label><select name="plan">
<option value="institute">Institute Plan (<?= (int)institute_plan_info('institute')['teacher_limit'] ?> teachers)</option>
<option value="institute_plus">Institute Plus (<?= (int)institute_plan_info('institute_plus')['teacher_limit'] ?> teachers)</option>
</select>
<label>Shehar</label><input name="city" maxlength="100">
<label>Phone / WhatsApp</label><input name="phone" maxlength="30">
<label>Expiry date (khaali = settings wali validity)</label><input type="date" name="expires_at">
<p><button class="btn" type="submit">Institute activate karo</button></p>
</form>
</div>

<?php if (!$institutes): ?><p>Abhi koi institute nahi hai.</p><?php endif; ?>
<?php foreach ($institutes as $inst): $active = institute_is_active($inst); ?>
<div class="panel" style="margin-top:18px">
  <h2 style="margin-top:0"><?= e($inst['name']) ?>
    <span class="badge <?= $active ? 'free' : 'lock' ?>"><?= $active ? 'Active' : e(ucfirst($inst['status'])) ?></span>
    <span class="badge pro"><?= e(institute_plan_info($inst['plan'])['label']) ?></span>
  </h2>
  <p>Owner: <b><?= e($inst['owner_name']) ?></b> (<?= e($inst['owner_email']) ?>)
  <?php if ($inst['city']): ?>· <?= e($inst['city']) ?><?php endif; ?>
  <?php if ($inst['phone']): ?>· <?= e($inst['phone']) ?><?php endif; ?><br>
  Join code: <b class="join-code"><?= e($inst['join_code']) ?></b> ·
  Teachers: <b><?= (int)$inst['teacher_count'] ?> / <?= (int)$inst['teacher_limit'] ?></b> (owner count nahi hota) ·
  Expiry: <?= $inst['expires_at'] ? e(date('d M Y', strtotime($inst['expires_at']))) : '—' ?></p>

  <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
  <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="institute_id" value="<?= (int)$inst['id'] ?>">
  <span><label>Plan</label><select name="plan">
    <option value="institute"<?= $inst['plan'] === 'institute' ? ' selected' : '' ?>>Institute</option>
    <option value="institute_plus"<?= $inst['plan'] === 'institute_plus' ? ' selected' : '' ?>>Institute Plus</option>
  </select></span>
  <span><label>Teacher limit</label><input type="number" name="teacher_limit" min="1" max="500" value="<?= (int)$inst['teacher_limit'] ?>" style="width:90px"></span>
  <span><label>Status</label><select name="status">
    <?php foreach (['pending', 'active', 'expired'] as $s): ?><option value="<?= $s ?>"<?= $inst['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
  </select></span>
  <span><label>Expiry</label><input type="date" name="expires_at" value="<?= $inst['expires_at'] ? e(date('Y-m-d', strtotime($inst['expires_at']))) : '' ?>"></span>
  <button class="btn small" type="submit">Save</button>
  </form>
  <form method="post" style="display:inline" onsubmit="return confirm('Naya join code banaun? Purana code kaam nahi karega.')"><?= csrf_field() ?><input type="hidden" name="action" value="regen_code"><input type="hidden" name="institute_id" value="<?= (int)$inst['id'] ?>"><button class="btn small ghost" type="submit">Join code dobara banao</button></form>

  <h3>Members</h3>
  <?php if (empty($membersByInst[(int)$inst['id']])): ?><p>Koi member nahi.</p>
  <?php else: ?><table><tr><th>Naam</th><th>Email</th><th>Role</th><th>Joined</th><th>Action</th></tr>
  <?php foreach ($membersByInst[(int)$inst['id']] as $m): ?>
  <tr><td><?= e($m['name']) ?></td><td><?= $m['email'] !== null ? e($m['email']) : '<span class="hint">username account (My Teachers)</span>' ?></td><td><?= e(ucfirst($m['role'])) ?></td><td><?= e($m['joined_at']) ?></td>
  <td><?php if ($m['role'] === 'teacher'): ?>
    <form method="post" style="display:inline" onsubmit="return confirm('Teacher remove karun? Uska institute Pro band ho jayega.')"><?= csrf_field() ?><input type="hidden" name="action" value="remove_member"><input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>"><button class="btn small ghost btn-delete" type="submit">Remove</button></form>
  <?php else: ?>—<?php endif; ?></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</div>
<?php endforeach; ?>

<?php elseif ($ready && $tab === 'leads'): ?>
<p><a href="institutes.php?tab=leads">Sab</a> · <a href="institutes.php?tab=leads&status=new">New</a> · <a href="institutes.php?tab=leads&status=contacted">Contacted</a> · <a href="institutes.php?tab=leads&status=converted">Converted</a> · <a href="institutes.php?tab=leads&status=rejected">Rejected</a></p>
<?php if (!$leads): ?><p>Koi lead nahi hai. Academy form bharay gi to yahan aayegi.</p>
<?php else: ?>
<table>
<tr><th>Date</th><th>Academy</th><th>Owner / Phone</th><th>Shehar / Teachers / Classes</th><th>Message</th><th>Status</th><th>Action</th></tr>
<?php foreach ($leads as $lead): ?>
<tr>
  <td><?= e($lead['created_at']) ?></td>
  <td><b><?= e($lead['academy_name']) ?></b></td>
  <td><?= e($lead['owner_name']) ?><br><?= e($lead['phone']) ?></td>
  <td><?= e($lead['city'] ?? '—') ?><br><?= $lead['teacher_count'] ? (int)$lead['teacher_count'] . ' teachers' : '—' ?><br><?= e($lead['classes_wanted'] ?? '—') ?></td>
  <td><?= e($lead['message'] ?? '—') ?></td>
  <td><span class="badge <?= $lead['status'] === 'new' ? 'lock' : ($lead['status'] === 'converted' ? 'free' : 'pro') ?>"><?= e(ucfirst($lead['status'])) ?></span></td>
  <td>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="lead_status"><input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
    <select name="status"><?php foreach (['new', 'contacted', 'converted', 'rejected'] as $s): ?><option value="<?= $s ?>"<?= $lead['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
    <button class="btn small ghost" type="submit">Save</button></form>
    <?php if ($lead['status'] !== 'converted'): ?>
    <form method="post" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="action" value="lead_convert"><input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
    <input type="email" name="owner_email" placeholder="Owner email (registered)" required style="width:190px">
    <select name="plan"><option value="institute">Institute</option><option value="institute_plus">Institute Plus</option></select>
    <button class="btn small" type="submit">Convert + activate</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
