<?php
// My Teachers (waqax #19, sirf Institute Plan): owner apne teachers ke account khud banata hai (naam + username +
// password), har teacher ki classes/subjects chunta hai, password reset aur remove karta hai. Join code wala
// purana tareeqa bhi chalta hai; un teachers ki access bhi yahin se badli ja sakti hai.
// Entitlement server-side: includes/auth.php institute_scope() class_ids_json / subject_ids_json parhta hai.
require_once __DIR__ . '/includes/institute.php';
$base = ''; $pageTitle = 'My Teachers';
$pdo = db(); $user = current_user();

/** update-my-teachers.sql import hui? (users.username + institute_members ke naye columns) */
function mt_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try {
        $pdo->query('SELECT username FROM users LIMIT 0');
        $pdo->query('SELECT class_ids_json, subject_ids_json, created_by_owner FROM institute_members LIMIT 0');
        return true;
    } catch (Throwable $ex) { return false; }
}

/**
 * Form (cls[], sub[classId][]) se scope: [class_ids_json|null, subject_ids_json|null, error|null].
 * Saari classes = NULL (koi hadd nahi); class ke saare subjects = us class par subject hadd nahi.
 */
function mt_scope_from_post(array $classes, array $subjectsByClass): array {
    $allIds = array_map(fn($c) => (int)$c['id'], $classes);
    $picked = array_values(array_intersect($allIds, array_map('intval', (array)($_POST['cls'] ?? []))));
    $subPost = is_array($_POST['sub'] ?? null) ? $_POST['sub'] : [];
    $subMap = [];
    foreach ($picked as $k => $cid) {
        $all = array_map(fn($s) => (int)$s['id'], $subjectsByClass[$cid] ?? []);
        $chosen = array_values(array_intersect($all, array_map('intval', (array)($subPost[$cid] ?? []))));
        if (!$chosen) { unset($picked[$k]); continue; }       // class chuni par koi subject nahi = class nahi
        if (count($chosen) < count($all)) $subMap[(string)$cid] = $chosen;
    }
    $picked = array_values($picked);
    if (!$picked) return [null, null, 'Kam az kam ek class (aur us ka ek subject) chuno.'];
    $classJson = count($picked) === count($allIds) ? null : json_encode($picked);
    return [$classJson, $subMap ? json_encode($subMap) : null, null];
}

/** Member ki access ka chhota bayan: "Class 9 (Physics, Chemistry) · Class 10" ya "Saari classes". */
function mt_scope_text(array $m, array $classes, array $subjectsByClass): string {
    $cls = json_decode((string)($m['class_ids_json'] ?? ''), true);
    $sub = json_decode((string)($m['subject_ids_json'] ?? ''), true);
    if (!is_array($sub)) $sub = [];
    $parts = [];
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        if (is_array($cls) && !in_array($cid, array_map('intval', $cls), true)) continue;
        $t = $c['label'];
        if (isset($sub[(string)$cid]) && is_array($sub[(string)$cid])) {
            $names = [];
            foreach ($subjectsByClass[$cid] ?? [] as $s) if (in_array((int)$s['id'], array_map('intval', $sub[(string)$cid]), true)) $names[] = $s['name'];
            $t .= ' (' . implode(', ', $names) . ')';
        }
        $parts[] = $t;
    }
    if (!is_array($cls) && !$sub) return 'Saari classes, saare subjects';
    return $parts ? implode(' · ', $parts) : 'Koi class nahi';
}

$ready = mt_ready($pdo);
$membership = ($user && $pdo) ? institute_membership($user) : null;
$isOwner = $membership && ($membership['member_role'] ?? '') === 'owner';
$instActive = $membership && institute_is_active($membership);

$classes = []; $subjectsByClass = [];
if ($pdo) {
    try {
        $classes = $pdo->query('SELECT id, label FROM classes ORDER BY sort_order')->fetchAll();
        foreach ($pdo->query('SELECT id, class_id, name FROM subjects ORDER BY sort_order, name')->fetchAll() as $s) $subjectsByClass[(int)$s['class_id']][] = $s;
    } catch (Throwable $ex) { $classes = []; }
}

$addError = null; $addOld = ['name' => '', 'username' => ''];
if ($pdo && $user && $isOwner && $ready && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_check();
    $instId = (int)$membership['id'];
    $action = (string)($_POST['action'] ?? '');
    $memberId = (int)($_POST['member_id'] ?? 0);
    // Har action sirf apne institute ke teacher par (owner row kabhi nahi).
    $member = null;
    if ($memberId > 0) {
        $st = $pdo->prepare("SELECT m.*, u.name, u.username FROM institute_members m JOIN users u ON u.id = m.user_id
                             WHERE m.id = ? AND m.institute_id = ? AND m.role = 'teacher'");
        $st->execute([$memberId, $instId]);
        $member = $st->fetch() ?: null;
    }

    if ($action === 'add') {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $uname = strtolower(trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : ''));
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $addOld = ['name' => $name, 'username' => $uname];
        [$classJson, $subJson, $scopeErr] = mt_scope_from_post($classes, $subjectsByClass);
        if (!$instActive) $addError = 'Institute Plan active nahi, naye teacher nahi ban sakte.';
        elseif (mb_strlen($name) < 2 || mb_strlen($name) > 160) $addError = 'Teacher ka naam likho (2 se 160 huroof).';
        elseif (!preg_match('/^[a-z0-9._]{3,30}$/', $uname)) $addError = 'Username 3 se 30 huroof: sirf chhote English huroof, number, nukta (.) ya underscore (_).';
        elseif (strlen($pass) < 8 || strlen($pass) > 72) $addError = 'Password kam az kam 8 huroof ka rakho.';
        elseif ($scopeErr) $addError = $scopeErr;
        else {
            try {
                $pdo->beginTransaction();
                // Institute row lock: do tabs ek saath add karein to limit se upar na jaye.
                $st = $pdo->prepare('SELECT teacher_limit FROM institutes WHERE id = ? FOR UPDATE');
                $st->execute([$instId]);
                $limit = (int)$st->fetchColumn();
                $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
                $st->execute([$uname]);
                if ((int)$st->fetchColumn() > 0) {
                    $addError = 'Ye username pehle se kisi ka hai, koi aur rakho.';
                } elseif (institute_teacher_count($pdo, $instId) >= $limit) {
                    $addError = 'Teacher limit poori hai (' . $limit . '). Kisi ko remove karo ya Institute Plus lo.';
                } else {
                    $owner = $user;
                    $pdo->prepare("INSERT INTO users (role, name, institute_name, logo_path, city, email, username, password_hash)
                                   VALUES ('teacher', ?, ?, ?, ?, NULL, ?, ?)")
                        ->execute([$name, $owner['institute_name'] ?? $membership['name'], $owner['logo_path'] ?? null, $owner['city'] ?? null,
                                   $uname, password_hash($pass, PASSWORD_DEFAULT)]);
                    $newId = (int)$pdo->lastInsertId();
                    $pdo->prepare("INSERT INTO institute_members (institute_id, user_id, role, class_ids_json, subject_ids_json, created_by_owner)
                                   VALUES (?, ?, 'teacher', ?, ?, 1)")
                        ->execute([$instId, $newId, $classJson, $subJson]);
                }
                if ($addError) $pdo->rollBack(); else $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $addError = 'Teacher nahi ban saka, dobara try karo.';
            }
            if (!$addError) {
                $_SESSION['flash'] = 'Teacher ' . $name . ' ka account ban gaya. Username: ' . $uname . ' — password unhein khud batao.';
                header('Location: my-teachers.php'); exit;
            }
        }
    } elseif ($action === 'access' && $member) {
        [$classJson, $subJson, $scopeErr] = mt_scope_from_post($classes, $subjectsByClass);
        if ($scopeErr) $_SESSION['flash_err'] = $member['name'] . ': ' . $scopeErr;
        else {
            $pdo->prepare('UPDATE institute_members SET class_ids_json = ?, subject_ids_json = ? WHERE id = ? AND institute_id = ?')
                ->execute([$classJson, $subJson, $memberId, $instId]);
            $_SESSION['flash'] = $member['name'] . ' ki access update ho gayi.';
        }
        header('Location: my-teachers.php'); exit;
    } elseif ($action === 'reset' && $member) {
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (empty($member['created_by_owner'])) $_SESSION['flash_err'] = 'Is teacher ne apna account khud banaya hai, password woh khud "Forgot password" se badle.';
        elseif (strlen($pass) < 8 || strlen($pass) > 72) $_SESSION['flash_err'] = 'Naya password kam az kam 8 huroof ka rakho.';
        else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$member['user_id']]);
            $_SESSION['flash'] = $member['name'] . ' ka password badal gaya.';
        }
        header('Location: my-teachers.php'); exit;
    } elseif ($action === 'remove' && $member) {
        $pdo->prepare("DELETE FROM institute_members WHERE id = ? AND institute_id = ? AND role = 'teacher'")->execute([$memberId, $instId]);
        $_SESSION['flash'] = $member['name'] . ' institute se hata diye gaye. Un ka account free ho gaya (papers mehfooz).';
        header('Location: my-teachers.php'); exit;
    } else {
        $_SESSION['flash_err'] = 'Teacher nahi mila.';
        header('Location: my-teachers.php'); exit;
    }
}

$teachers = [];
if ($pdo && $isOwner && $ready) {
    $st = $pdo->prepare("SELECT m.id, m.user_id, m.joined_at, m.class_ids_json, m.subject_ids_json, m.created_by_owner, u.name, u.email, u.username
                         FROM institute_members m JOIN users u ON u.id = m.user_id
                         WHERE m.institute_id = ? AND m.role = 'teacher' ORDER BY m.id");
    $st->execute([(int)$membership['id']]);
    $teachers = $st->fetchAll();
}
$limit = $isOwner ? (int)$membership['teacher_limit'] : 0;
$full = $isOwner && count($teachers) >= $limit;

/** Class + subject chips (add aur edit dono). $m = member row (edit) ya null (add: sab chuna hua). */
function mt_scope_fields(array $classes, array $subjectsByClass, ?array $m, string $idp): string {
    $cls = $m ? json_decode((string)($m['class_ids_json'] ?? ''), true) : null;
    $sub = $m ? json_decode((string)($m['subject_ids_json'] ?? ''), true) : null;
    if (!is_array($sub)) $sub = [];
    $h = '<fieldset class="mt-scope"><legend>Classes aur subjects</legend>';
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        $on = !is_array($cls) || in_array($cid, array_map('intval', $cls), true);
        $limited = isset($sub[(string)$cid]) && is_array($sub[(string)$cid]);
        $h .= '<div class="mt-class' . ($on ? '' : ' is-off') . '" data-mt-class>'
            . '<label class="mt-class-chk"><input type="checkbox" name="cls[]" value="' . $cid . '"' . ($on ? ' checked' : '') . ' data-mt-cls> <b>' . e($c['label']) . '</b></label>'
            . '<details class="mt-subs"' . ($limited ? ' open' : '') . '><summary>Subjects' . ($limited ? ' (kuch)' : ' (saare)') . '</summary><div class="mt-sub-grid">';
        foreach ($subjectsByClass[$cid] ?? [] as $s) {
            $sOn = !$limited || in_array((int)$s['id'], array_map('intval', $sub[(string)$cid]), true);
            $h .= '<label class="mt-chip"><input type="checkbox" name="sub[' . $cid . '][]" value="' . (int)$s['id'] . '"' . ($sOn ? ' checked' : '') . '> ' . e($s['name']) . '</label>';
        }
        $h .= '</div></details></div>';
    }
    return $h . '</fieldset>';
}

include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
$ownerErr = $_SESSION['flash_err'] ?? null; unset($_SESSION['flash_err']);
?>
<section class="ms-page mt-page">
  <p class="ms-eyebrow">INSTITUTE PLAN</p>
  <h1>My Teachers</h1>
<?php if (!$user): ?>
  <div class="ms-empty">
    <span class="ms-empty-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9" r="2.4"/><path d="M15.5 14.2A4.5 4.5 0 0 1 21 18.5"/></svg></span>
    <h2>Pehle log in karo</h2>
    <p>Institute owner yahan apne teachers ke account banata hai aur har teacher ki classes chunta hai.</p>
    <div class="ms-empty-act"><a class="btn" href="login.php">Log in</a> <a class="btn ghost" href="institute.php">Institute Plan dekho</a></div>
  </div>
<?php elseif ($membership && !$isOwner): ?>
  <p class="ms-sub">Aap <b><?= e($membership['name']) ?></b> ke teacher hain<?= $instActive ? '' : ' (plan abhi active nahi)' ?>. Aap ke account par ye khula hai:</p>
  <div class="mt-card">
    <?php
    $myScope = ['class_ids_json' => null, 'subject_ids_json' => null];
    if ($ready) {
        $st = $pdo->prepare('SELECT class_ids_json, subject_ids_json FROM institute_members WHERE institute_id = ? AND user_id = ?');
        $st->execute([(int)$membership['id'], (int)$user['id']]);
        $myScope = $st->fetch() ?: $myScope;
    }
    ?>
    <p class="mt-scope-text"><?= e(mt_scope_text($myScope, $classes, $subjectsByClass)) ?></p>
    <p class="hint">Koi aur class ya subject chahiye to apne institute owner se kaho.</p>
  </div>
<?php elseif (!$isOwner): ?>
  <div class="ms-empty">
    <span class="ms-empty-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9" r="2.4"/><path d="M15.5 14.2A4.5 4.5 0 0 1 21 18.5"/></svg></span>
    <h2>My Teachers — Institute Plan ke liye</h2>
    <p>Academy ka plan lo: apne teachers ke account khud banao, har teacher ko sirf uski classes aur subjects do, password aap ke haath mein.</p>
    <div class="ms-empty-act"><a class="btn red" href="institute.php">Institute Plan dekho</a></div>
  </div>
<?php elseif (!$ready): ?>
  <div class="alert err">My Teachers ke liye database update baqi hai: phpMyAdmin mein <code>database/update-my-teachers.sql</code> import karo.</div>
<?php else: ?>
  <p class="ms-sub"><b><?= e($membership['name']) ?></b> · Teachers <b data-mt-count><?= count($teachers) ?> / <?= $limit ?></b><?= $instActive ? '' : ' · <span class="badge lock">Plan active nahi</span>' ?>
    · Join code <b class="join-code"><?= e($membership['join_code']) ?></b></p>
  <?php if ($ownerErr): ?><div class="alert err"><?= e($ownerErr) ?></div><?php endif; ?>

  <div class="mt-card" id="mt-add">
    <h2>Naya teacher</h2>
    <?php if ($full): ?>
    <p class="mt-full">Teacher limit poori hai (<?= $limit ?>). Kisi ko remove karo ya <a href="institute.php">Institute Plus</a> lo.</p>
    <?php elseif (!$instActive): ?>
    <p class="mt-full">Plan active honay par naye teacher ban sakte hain.</p>
    <?php else: ?>
    <?php if ($addError): ?><div class="alert err" role="alert"><?= e($addError) ?></div><?php endif; ?>
    <form method="post" class="mt-form" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="mt-row">
        <label>Naam<input name="name" required maxlength="160" value="<?= e($addOld['name']) ?>" placeholder="Maslan Sir Ahmed"></label>
        <label>Username<input name="username" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9._]{3,30}" autocapitalize="none" spellcheck="false" value="<?= e($addOld['username']) ?>" placeholder="ahmed.physics"></label>
        <label>Password<input name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
      </div>
      <?= mt_scope_fields($classes, $subjectsByClass, null, 'add') ?>
      <p class="hint">Teacher login page par yahi username aur password lagaye ga. Email zaroori nahi.</p>
      <button class="btn" type="submit">Teacher banao</button>
    </form>
    <?php endif; ?>
  </div>

  <h2 class="mt-list-title">Teachers</h2>
  <?php if (!$teachers): ?>
  <p class="hint">Abhi koi teacher nahi. Upar form se banao, ya join code teachers ko do.</p>
  <?php endif; ?>
  <div class="mt-list">
  <?php foreach ($teachers as $t): ?>
    <article class="mt-teacher" data-mt-teacher="<?= (int)$t['id'] ?>">
      <div class="mt-teacher-head">
        <span class="acct-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$t['name'], 0, 1))) ?></span>
        <div class="mt-who"><b><?= e($t['name']) ?></b>
          <small><?= $t['username'] ? '@' . e($t['username']) : e($t['email']) ?> · <?= !empty($t['created_by_owner']) ? 'Aap ne banaya' : 'Join code se' ?> · <?= e(date('d M Y', strtotime((string)$t['joined_at']))) ?></small></div>
      </div>
      <p class="mt-scope-text"><?= e(mt_scope_text($t, $classes, $subjectsByClass)) ?></p>
      <details class="mt-edit">
        <summary>Access badlo</summary>
        <form method="post" class="mt-form">
          <?= csrf_field() ?><input type="hidden" name="action" value="access"><input type="hidden" name="member_id" value="<?= (int)$t['id'] ?>">
          <?= mt_scope_fields($classes, $subjectsByClass, $t, 'm' . (int)$t['id']) ?>
          <button class="btn small" type="submit">Access save karo</button>
        </form>
      </details>
      <div class="mt-actions">
        <?php if (!empty($t['created_by_owner'])): ?>
        <form method="post" class="mt-reset">
          <?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="member_id" value="<?= (int)$t['id'] ?>">
          <label class="sr-only" for="mt-pw-<?= (int)$t['id'] ?>">Naya password: <?= e($t['name']) ?></label>
          <input id="mt-pw-<?= (int)$t['id'] ?>" name="password" type="password" required minlength="8" maxlength="72" placeholder="Naya password" autocomplete="new-password">
          <button class="btn small ghost" type="submit">Password badlo</button>
        </form>
        <?php endif; ?>
        <form method="post" onsubmit="return confirm('<?= e($t['name']) ?> ko institute se hatana hai? Un ka account free ho jayega.');">
          <?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="member_id" value="<?= (int)$t['id'] ?>">
          <button class="btn small ghost mt-remove" type="submit">Remove</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
</section>
<script>
(function () {
  // Class off = us ke subjects band (server bhi yahi rule lagata hai: class nahi chuni to subjects ignore).
  document.querySelectorAll('[data-mt-class]').forEach(function (box) {
    var c = box.querySelector('[data-mt-cls]');
    function sync() { box.classList.toggle('is-off', !c.checked); box.querySelectorAll('.mt-chip input').forEach(function (i) { i.disabled = !c.checked; }); }
    c.addEventListener('change', sync); sync();
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
