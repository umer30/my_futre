<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Chapters';
$user = require_admin('../');
$pdo = db();

// Filters (GET) — edit/delete/move ke baad admin wohi filtered list par wapas aaye.
$filterClass = (int)($_GET['class_id'] ?? 0);
$filterSubject = (int)($_GET['subject_id'] ?? 0);
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if (function_exists('mb_substr')) $search = mb_substr($search, 0, 100); else $search = substr($search, 0, 100);

$returnQuery = '';
if (!empty($_POST['return_query']) && is_string($_POST['return_query'])) {
    parse_str($_POST['return_query'], $rq);
    $keep = [];
    if (!empty($rq['class_id'])) $keep['class_id'] = (int)$rq['class_id'];
    if (!empty($rq['subject_id'])) $keep['subject_id'] = (int)$rq['subject_id'];
    if (!empty($rq['q']) && is_string($rq['q'])) $keep['q'] = substr(trim($rq['q']), 0, 100);
    $returnQuery = http_build_query($keep);
}
$backUrl = 'chapters.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

$formErrors = [];
$formValues = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    $message = ''; $ok = true;
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $number = (int)($_POST['number'] ?? 0);
        $titleEn = trim(is_string($_POST['title_en'] ?? null) ? $_POST['title_en'] : '');
        $titleUr = trim(is_string($_POST['title_ur'] ?? null) ? $_POST['title_ur'] : '') ?: null;
        $group = in_array($_POST['syllabus_group'] ?? '', ['quarter', 'half', 'full'], true) ? $_POST['syllabus_group'] : null;
        $isFree = !empty($_POST['is_free']) ? 1 : 0;
        $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id=?');
        $st->execute([$subjectId]);
        if (!(int)$st->fetchColumn()) $formErrors['subject_id'] = 'Subject select karo (woh subject maujood nahi).';
        if ($number <= 0 || $number > 999) $formErrors['number'] = 'Chapter number 1 se 999 ke darmiyan rakho.';
        if ($titleEn === '') $formErrors['title_en'] = 'Chapter ka English title likho.';
        if (!$formErrors && $action === 'edit') {
            try {
                $st = $pdo->prepare('UPDATE chapters SET subject_id=?, number=?, title_en=?, title_ur=?, is_free=?, syllabus_group=?, sort_order=? WHERE id=?');
                $st->execute([$subjectId, $number, $titleEn, $titleUr, $isFree, $group, $number, (int)($_POST['id'] ?? 0)]);
                $message = 'Chapter update ho gaya.';
            } catch (Throwable $ex) { $formErrors['number'] = 'Update nahi hua — ye chapter number is subject mein pehle se maujood hai.'; }
        } elseif (!$formErrors) {
            // Duplicate number par error (pehle chup-chaap purana chapter overwrite ho jata tha).
            $st = $pdo->prepare('SELECT title_en FROM chapters WHERE subject_id=? AND number=?');
            $st->execute([$subjectId, $number]);
            $existing = $st->fetchColumn();
            if ($existing !== false) {
                $formErrors['number'] = 'Chapter ' . $number . ' is subject mein pehle se maujood hai ("' . $existing . '"). Koi aur number do, ya us chapter ko Edit karo.';
            } else {
                try {
                    $st = $pdo->prepare('INSERT INTO chapters (subject_id,number,title_en,title_ur,is_free,syllabus_group,sort_order) VALUES (?,?,?,?,?,?,?)');
                    $st->execute([$subjectId, $number, $titleEn, $titleUr, $isFree, $group, $number]);
                    $message = 'Chapter add ho gaya.';
                } catch (Throwable $ex) { $formErrors['number'] = 'Chapter save nahi hua — ye chapter number is subject mein pehle se maujood ho sakta hai.'; }
            }
        }
        if ($formErrors) {
            // Input preserve karo: drawer khula rahe, ghalti field ke neeche dikhe.
            $formValues = $_POST;
            $message = reset($formErrors); $ok = false;
            if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>$message,'subject_id'=>$subjectId]); exit; }
            // Native submit: page neeche drawer khula render karega, redirect nahi.
        } else {
            flash($message);
            if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>true,'message'=>$message,'subject_id'=>$subjectId]); exit; }
            redirect($backUrl);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE chapter_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            $message = 'Chapter delete nahi hua — pehle is ke sawal delete/move karo, warna sawal ur jayenge.'; $ok = false;
        } else {
            $st = $pdo->prepare('DELETE FROM chapters WHERE id=?');
            $st->execute([$id]); $message = 'Chapter delete ho gaya.';
        }
        flash($message);
        if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>$ok,'message'=>$message,'subject_id'=>(int)($_POST['subject_id'] ?? 0)]); exit; }
        redirect($backUrl);
    } elseif ($action === 'move') {
        // Upar/neeche: parosi chapter se number swap (unique key ki wajah se temp number).
        $id = (int)($_POST['id'] ?? 0); $dir = (($_POST['dir'] ?? '') === 'up') ? '<' : '>';
        $ord = $dir === '<' ? 'DESC' : 'ASC';
        $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?'); $st->execute([$id]); $cur = $st->fetch();
        if ($cur) {
            $st = $pdo->prepare("SELECT * FROM chapters WHERE subject_id=? AND number $dir ? ORDER BY number $ord LIMIT 1");
            $st->execute([(int)$cur['subject_id'], (int)$cur['number']]); $other = $st->fetch();
            if ($other) {
                try {
                    $pdo->beginTransaction(); $tmp = 900000 + $id;
                    $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([$tmp, $tmp, $id]);
                    $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([(int)$cur['number'], (int)$cur['number'], (int)$other['id']]);
                    $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([(int)$other['number'], (int)$other['number'], $id]);
                    $pdo->commit(); $message = 'Chapter order badal gaya.';
                } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $message = 'Chapter order change nahi hua.'; $ok = false; }
            } else { $message = 'Is taraf koi aur chapter nahi hai.'; $ok = false; }
        } else { $message = 'Chapter nahi mila.'; $ok = false; }
        flash($message);
        if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>$ok,'message'=>$message,'subject_id'=>(int)($_POST['subject_id'] ?? 0)]); exit; }
        redirect($backUrl);
    }
}

$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order, id')->fetchAll() : [];
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, c.id, s.sort_order, s.name')->fetchAll() : [];
// Subject filter se class khud maloom ho jaye (Subjects page se Chapters link).
if ($filterSubject && !$filterClass) {
    foreach ($subjects as $s) if ((int)$s['id'] === $filterSubject) { $filterClass = (int)$s['class_id']; break; }
}
$rows = []; $totalChapters = 0;
if ($pdo) {
    $totalChapters = (int)$pdo->query('SELECT COUNT(*) FROM chapters')->fetchColumn();
    $where = []; $args = [];
    if ($filterClass) { $where[] = 's.class_id=?'; $args[] = $filterClass; }
    if ($filterSubject) { $where[] = 'ch.subject_id=?'; $args[] = $filterSubject; }
    if ($search !== '') {
        $where[] = '(ch.title_en LIKE ? OR ch.title_ur LIKE ?)';
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $args[] = $like; $args[] = $like;
    }
    $sql = 'SELECT ch.*, s.name AS subject_name, s.class_id, c.label,
                   (SELECT COUNT(*) FROM questions q WHERE q.chapter_id=ch.id AND q.is_active=1) AS question_count
            FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY c.sort_order, s.sort_order, ch.number';
    $st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
}
$edit = null;
if ($pdo && $formValues === null && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$isEdit = $formValues !== null ? (($formValues['action'] ?? '') === 'edit') : (bool)$edit;
$drawerOpen = $formValues !== null || (bool)$edit;
$fv = function ($key, $fallback = '') use ($formValues, $edit) {
    if ($formValues !== null) return $formValues[$key] ?? $fallback;
    if ($edit && array_key_exists($key, $edit)) return $edit[$key] ?? $fallback;
    return $fallback;
};
$filterParams = array_filter([
    'class_id' => $filterClass ?: null,
    'subject_id' => $filterSubject ?: null,
    'q' => $search !== '' ? $search : null,
]);
$filterQuery = http_build_query($filterParams);
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-page-head">
  <h1>Chapters</h1>
  <div class="admin-page-actions">
    <button type="button" class="btn" id="chapter-add-button" aria-haspopup="dialog" aria-controls="chapter-drawer">+ Add Chapter</button>
  </div>
</div>

<form class="admin-filter-bar admin-filter-bar-chapters" method="get" role="search" aria-label="Chapters filter">
  <div class="admin-filter-field">
    <label for="filter-class">Class</label>
    <select id="filter-class" name="class_id">
      <option value="0">Sab classes</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filterClass ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field">
    <label for="filter-subject">Subject</label>
    <select id="filter-subject" name="subject_id">
      <option value="0">Sab subjects</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" data-class-id="<?= (int)$s['class_id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['chapter_count'] ?>)</option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field admin-filter-search">
    <label for="filter-q">Search</label>
    <input id="filter-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Chapter ka title likho (English ya Urdu)" autocomplete="off">
  </div>
  <div class="admin-filter-actions">
    <button class="btn" type="submit">Filter karo</button>
    <a class="btn ghost" href="chapters.php">Reset</a>
  </div>
</form>

<p class="admin-result-count" role="status"><?= count($rows) === 0 ? 'Koi chapter nahi mila' : e(count($rows) . ' of ' . $totalChapters . ' chapters') ?></p>

<section class="admin-panel admin-table-panel" aria-label="Chapters list">
<div class="admin-table-wrap">
<table class="admin-table" id="chapter-table">
<thead><tr><th scope="col">No.</th><th scope="col">Chapter</th><th scope="col">Class — Subject</th><th scope="col">Group</th><th scope="col">Access</th><th scope="col">Sawal</th><th scope="col"><span class="admin-sr-only">Actions</span></th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="admin-empty">Is filter mein koi chapter nahi hai. Filter badlo, Reset karo, ya Add Chapter se pehla chapter add karo.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr data-chapter-subject="<?= (int)$r['subject_id'] ?>"><td class="num"><strong><?= (int)$r['number'] ?></strong></td>
<td><strong><?= e($r['title_en']) ?></strong><?php if (!empty($r['title_ur'])): ?><br><span class="admin-cell-sub" dir="rtl" lang="ur"><?= e($r['title_ur']) ?></span><?php endif; ?><?php if (preg_match('/^(Chapter|Unit) \d+$/', trim($r['title_en']))): ?> <span class="admin-status admin-status-pending">Title pending</span><?php endif; ?></td>
<td><?= e($r['label']) ?> — <?= e($r['subject_name']) ?></td>
<td><?= $r['syllabus_group'] ? e(ucfirst($r['syllabus_group'])) : '—' ?></td>
<td><span class="admin-status <?= $r['is_free'] ? 'admin-status-verified' : 'admin-status-pending' ?>"><?= $r['is_free'] ? 'Free' : 'Pro' ?></span></td>
<td class="num"><?= (int)$r['question_count'] ?></td>
<td class="admin-row-actions"><a href="chapters.php?edit=<?= (int)$r['id'] ?><?= $filterQuery !== '' ? '&amp;' . e($filterQuery) : '' ?>">Edit</a> <a href="questions.php?chapter_id=<?= (int)$r['id'] ?>">Sawal</a>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="up"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_query" value="<?= e($filterQuery) ?>"><button class="btn small ghost" type="submit" title="Chapter upar karo" aria-label="Chapter <?= (int)$r['number'] ?> upar karo">Up</button></form>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="down"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_query" value="<?= e($filterQuery) ?>"><button class="btn small ghost" type="submit" title="Chapter neeche karo" aria-label="Chapter <?= (int)$r['number'] ?> neeche karo">Down</button></form>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this chapter? Chapters with questions cannot be deleted.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_query" value="<?= e($filterQuery) ?>"><button class="btn small ghost btn-delete" type="submit">Delete</button></form></td></tr>
<?php endforeach; ?></tbody>
</table>
</div>
</section>

<div class="admin-drawer-overlay" id="chapter-drawer-overlay"<?= $drawerOpen ? '' : ' hidden' ?>></div>
<aside class="admin-drawer" id="chapter-drawer" role="dialog" aria-modal="true" aria-labelledby="chapter-drawer-title"<?= $drawerOpen ? '' : ' hidden' ?>>
  <header class="admin-drawer-head">
    <h2 id="chapter-drawer-title"><?= $isEdit ? 'Edit chapter' : 'Add chapter' ?></h2>
    <button type="button" class="admin-drawer-close" data-drawer-close aria-label="Drawer band karo">&times;</button>
  </header>
  <form id="chapter-form" method="post" novalidate><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'edit' : 'add' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$fv('id') ?>"><?php endif; ?>
  <input type="hidden" name="return_query" value="<?= e($filterQuery) ?>">
  <?php if ($formErrors): ?>
  <div class="alert admin-form-summary" role="alert">
    <strong>Ye theek karo:</strong>
    <ul>
      <?php foreach ($formErrors as $field => $msg): ?><li><a href="#ch-<?= e(str_replace('_', '-', $field)) ?>"><?= e($msg) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="admin-field">
    <label for="ch-subject-id">Subject</label>
    <select id="ch-subject-id" name="subject_id" required aria-required="true"<?= isset($formErrors['subject_id']) ? ' aria-invalid="true" aria-describedby="ch-subject-id-error"' : '' ?>>
      <option value="0">Subject select karo</option>
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" data-class-id="<?= (int)$s['class_id'] ?>" <?= (int)$s['id'] === (int)$fv('subject_id', $filterSubject) ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?>
    </select>
    <p class="admin-field-error" id="ch-subject-id-error" role="alert"<?= isset($formErrors['subject_id']) ? '' : ' hidden' ?>><?= e($formErrors['subject_id'] ?? '') ?></p>
  </div>
  <div class="admin-field-row">
    <div class="admin-field">
      <label for="ch-number">Chapter number</label>
      <input id="ch-number" type="number" min="1" max="999" step="1" inputmode="numeric" name="number" required aria-required="true" value="<?= e($fv('number')) ?>" autocomplete="off" aria-describedby="ch-number-hint<?= isset($formErrors['number']) ? ' ch-number-error' : '' ?>"<?= isset($formErrors['number']) ? ' aria-invalid="true"' : '' ?>>
      <p class="admin-field-hint" id="ch-number-hint">Order isi number se hota hai; Up/Down se bhi badal sakte ho.</p>
      <p class="admin-field-error" id="ch-number-error" role="alert"<?= isset($formErrors['number']) ? '' : ' hidden' ?>><?= e($formErrors['number'] ?? '') ?></p>
    </div>
    <div class="admin-field">
      <label for="ch-syllabus-group">Syllabus group</label>
      <select id="ch-syllabus-group" name="syllabus_group">
        <option value="">— Select group —</option>
        <?php foreach (['quarter', 'half', 'full'] as $g): ?><option value="<?= $g ?>" <?= ($fv('syllabus_group') ?? '') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="admin-field">
    <label for="ch-title-en">Title (English)</label>
    <input id="ch-title-en" name="title_en" required aria-required="true" value="<?= e($fv('title_en')) ?>" autocomplete="off"<?= isset($formErrors['title_en']) ? ' aria-invalid="true" aria-describedby="ch-title-en-error"' : '' ?>>
    <p class="admin-field-error" id="ch-title-en-error" role="alert"<?= isset($formErrors['title_en']) ? '' : ' hidden' ?>><?= e($formErrors['title_en'] ?? '') ?></p>
  </div>
  <div class="admin-field">
    <label for="ch-title-ur">Title (Urdu)</label>
    <input id="ch-title-ur" name="title_ur" value="<?= e($fv('title_ur')) ?>" autocomplete="off" dir="auto" aria-describedby="ch-title-ur-hint">
    <p class="admin-field-hint" id="ch-title-ur-hint">Khali chhor sakte ho, baad mein add ho jayega.</p>
  </div>
  <div class="admin-field">
    <label class="admin-check" for="ch-is-free"><input id="ch-is-free" type="checkbox" name="is_free" value="1" <?= !empty($fv('is_free')) ? 'checked' : '' ?>> Free chapter (baghair Pro khulega)</label>
  </div>
  <div class="admin-drawer-foot">
    <a class="btn ghost" href="chapters.php<?= $filterQuery !== '' ? '?' . e($filterQuery) : '' ?>" data-drawer-close>Cancel</a>
    <button class="btn" type="submit"><?= $isEdit ? 'Update chapter' : 'Save chapter' ?></button>
  </div>
  </form>
</aside>
<noscript><style>body.admin-body .admin-drawer[hidden]{display:block!important;position:static!important;transform:none!important;width:auto!important;box-shadow:none!important;margin-top:16px}body.admin-body .admin-drawer-overlay{display:none!important}</style></noscript>
<?php include __DIR__ . '/../includes/footer.php'; ?>
