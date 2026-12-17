<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Questions';
$user = require_admin('../');
$pdo = db();
$questionTypes = ['mcq','short','long','composition','grammar','translation'];

// Filters (GET) — pagination/search ke saath, taake edit/delete ke baad
// admin wohi filtered page par wapas aaye.
$filterClass = (int)($_GET['class_id'] ?? 0);
$filterSubject = (int)($_GET['subject_id'] ?? 0);
$filterChapter = (int)($_GET['chapter_id'] ?? 0);
$filterType = in_array($_GET['type'] ?? '', $questionTypes, true) ? $_GET['type'] : '';
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if (function_exists('mb_substr')) $search = mb_substr($search, 0, 100); else $search = substr($search, 0, 100);
$page = max(1, (int)($_GET['page'] ?? 1));

// POST ke baad wapas jaane ke liye sirf whitelisted filter params rakho.
$returnQuery = '';
if (!empty($_POST['return_query']) && is_string($_POST['return_query'])) {
    parse_str($_POST['return_query'], $rq);
    $keep = [];
    foreach (['class_id','subject_id','chapter_id','page'] as $k) if (!empty($rq[$k])) $keep[$k] = (int)$rq[$k];
    if (!empty($rq['type']) && in_array($rq['type'], $questionTypes, true)) $keep['type'] = $rq['type'];
    if (!empty($rq['q']) && is_string($rq['q'])) $keep['q'] = substr(trim($rq['q']), 0, 100);
    $returnQuery = http_build_query($keep);
}
$backUrl = 'questions.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

$formErrors = [];
$formValues = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (in_array($_POST['action'] ?? '', ['add','edit'], true)) {
        $type = in_array($_POST['type'] ?? '', $questionTypes, true) ? $_POST['type'] : 'mcq';
        $chapterId = (int)($_POST['chapter_id'] ?? 0);
        $textEn = trim(is_string($_POST['text_en'] ?? null) ? $_POST['text_en'] : '');
        $textUr = trim(is_string($_POST['text_ur'] ?? null) ? $_POST['text_ur'] : '');
        $marks = (float)($_POST['marks'] ?? 1);
        $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE id=?');
        $st->execute([$chapterId]);
        if (!(int)$st->fetchColumn()) $formErrors['chapter_id'] = 'Chapter select karo (woh chapter maujood nahi).';
        if ($textEn === '' && $textUr === '') $formErrors['text_en'] = 'Sawal English ya Urdu mein likho, khaali sawal add nahi hoga.';
        if ($marks <= 0 || $marks > 100) $formErrors['marks'] = 'Marks 0 se zyada aur 100 se kam rakho.';
        $options = null; $correct = null;
        if ($type === 'mcq') {
            $options = [];
            foreach (['A','B','C','D'] as $L) {
                $options[$L] = ['en' => trim(is_string($_POST['opt_' . $L . '_en'] ?? null) ? $_POST['opt_' . $L . '_en'] : ''), 'ur' => trim(is_string($_POST['opt_' . $L . '_ur'] ?? null) ? $_POST['opt_' . $L . '_ur'] : '')];
            }
            $correct = in_array($_POST['correct_option'] ?? '', ['A','B','C','D'], true) ? $_POST['correct_option'] : 'A';
            $filled = 0;
            foreach ($options as $opt) if ($opt['en'] !== '' || $opt['ur'] !== '') $filled++;
            if ($filled < 4) $formErrors['options'] = 'MCQ ke chaaron options (A-D) bharo.';
            $options = json_encode($options, JSON_UNESCAPED_UNICODE);
        }
        if ($formErrors) {
            // Input preserve karo: drawer khula rahe, ghalti field ke neeche dikhe.
            $formValues = $_POST;
        } elseif (($_POST['action'] ?? '') === 'edit') {
            $st = $pdo->prepare('UPDATE questions SET chapter_id=?,type=?,marks=?,text_en=?,text_ur=?,options_json=?,correct_option=?,is_exercise=? WHERE id=?');
            $st->execute([$chapterId, $type, $marks, $textEn ?: null, $textUr ?: null, $options, $correct, !empty($_POST['is_exercise']) ? 1 : 0, (int)($_POST['id'] ?? 0)]);
            flash('Question update ho gaya.');
            redirect($backUrl);
        } else {
            $st = $pdo->prepare('INSERT INTO questions (chapter_id,type,marks,text_en,text_ur,options_json,correct_option,is_exercise) VALUES (?,?,?,?,?,?,?,?)');
            $st->execute([$chapterId, $type, $marks, $textEn ?: null, $textUr ?: null, $options, $correct, !empty($_POST['is_exercise']) ? 1 : 0]);
            flash('Question add ho gaya.');
            redirect($backUrl);
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM questions WHERE id=?');
        $st->execute([(int)($_POST['id'] ?? 0)]); flash('Question delete ho gaya.');
        redirect($backUrl);
    }
}
$chapters = $pdo ? $pdo->query('SELECT ch.*, s.id AS subject_id, s.name AS subject_name, c.id AS class_id, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.name, ch.number')->fetchAll() : [];
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM questions q JOIN chapters ch ON ch.id=q.chapter_id WHERE ch.subject_id=s.id) AS qcount FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = []; $total = 0; $perPage = 50; $totalPages = 1;
if ($pdo) {
    $where = []; $args = [];
    if ($filterClass) { $where[] = 'c.id=?'; $args[] = $filterClass; }
    if ($filterSubject) { $where[] = 's.id=?'; $args[] = $filterSubject; }
    if ($filterChapter) { $where[] = 'ch.id=?'; $args[] = $filterChapter; }
    if ($filterType) { $where[] = 'q.type=?'; $args[] = $filterType; }
    if ($search !== '') {
        $where[] = '(q.text_en LIKE ? OR q.text_ur LIKE ?)';
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $args[] = $like; $args[] = $like;
    }
    $from = ' FROM questions q JOIN chapters ch ON ch.id=q.chapter_id JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    $st = $pdo->prepare('SELECT COUNT(*)' . $from); $st->execute($args);
    $total = (int)$st->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;
    $sql = 'SELECT q.*, ch.id AS chapter_id, ch.number, s.id AS subject_id, s.name AS subject_name, c.id AS class_id, c.label'
        . $from . ' ORDER BY c.sort_order, s.sort_order, ch.number, q.id LIMIT ' . $perPage . ' OFFSET ' . $offset;
    $st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
}
$edit = null; $editOpts = [];
if ($pdo && $formValues === null && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM questions WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) { $d = json_decode($edit['options_json'] ?? '', true); $editOpts = is_array($d) ? $d : []; }
}
$isEdit = $formValues !== null ? (($formValues['action'] ?? '') === 'edit') : (bool)$edit;
$drawerOpen = $formValues !== null || (bool)$edit;
$fv = function ($key, $fallback = '') use ($formValues, $edit) {
    if ($formValues !== null) return $formValues[$key] ?? $fallback;
    if ($edit && array_key_exists($key, $edit)) return $edit[$key] ?? $fallback;
    return $fallback;
};
$optVal = function ($letter, $lang) use ($formValues, $editOpts) {
    if ($formValues !== null) return $formValues['opt_' . $letter . '_' . $lang] ?? '';
    return $editOpts[$letter][$lang] ?? '';
};
$filterParams = array_filter([
    'class_id' => $filterClass ?: null,
    'subject_id' => $filterSubject ?: null,
    'chapter_id' => $filterChapter ?: null,
    'type' => $filterType ?: null,
    'q' => $search !== '' ? $search : null,
    'page' => $page > 1 ? $page : null,
]);
$filterQuery = http_build_query($filterParams);
$pageUrl = function ($p) use ($filterParams) {
    $params = $filterParams;
    if ($p > 1) $params['page'] = $p; else unset($params['page']);
    return 'questions.php' . ($params ? '?' . http_build_query($params) : '');
};
$fromRow = $total === 0 ? 0 : (($page - 1) * $perPage) + 1;
$toRow = min($total, $page * $perPage);
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-page-head">
  <h1>Questions</h1>
  <div class="admin-page-actions">
    <a class="btn ghost" href="import-questions.php">Bulk import (CSV)</a>
    <button type="button" class="btn" id="question-add-button" aria-haspopup="dialog" aria-controls="question-drawer">+ Add Question</button>
  </div>
</div>

<form class="admin-filter-bar admin-filter-bar-questions" method="get" role="search" aria-label="Questions filter">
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
      <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" data-class-id="<?= (int)$s['class_id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['qcount'] ?>)</option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field">
    <label for="filter-chapter">Chapter</label>
    <select id="filter-chapter" name="chapter_id">
      <option value="0">Sab chapters</option>
      <?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>" data-class-id="<?= (int)$ch['class_id'] ?>" data-subject-id="<?= (int)$ch['subject_id'] ?>" <?= (int)$ch['id'] === $filterChapter ? 'selected' : '' ?>><?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field">
    <label for="filter-type">Type</label>
    <select id="filter-type" name="type">
      <option value="">Sab types</option>
      <?php foreach ($questionTypes as $t): ?><option value="<?= $t ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field admin-filter-search">
    <label for="filter-q">Search</label>
    <input id="filter-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Sawal ka text likho" autocomplete="off">
  </div>
  <div class="admin-filter-actions">
    <button class="btn" type="submit">Filter karo</button>
    <a class="btn ghost" href="questions.php">Reset</a>
  </div>
</form>

<p class="admin-result-count" id="question-list-count" role="status"><?= $total === 0 ? 'Koi question nahi mila' : e($fromRow . '–' . $toRow . ' of ' . $total . ' questions') ?><?= $totalPages > 1 ? e(' · Page ' . $page . ' of ' . $totalPages) : '' ?></p>

<section class="admin-panel admin-table-panel" aria-label="Questions list">
<div class="admin-table-wrap">
<table class="admin-table" id="question-table">
<thead><tr><th scope="col">ID</th><th scope="col">Class / Subject / Ch</th><th scope="col">Type</th><th scope="col">Marks</th><th scope="col">Question</th><th scope="col">Ans</th><th scope="col"><span class="admin-sr-only">Actions</span></th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="admin-empty">Is filter mein koi question nahi hai. Filter badlo ya Reset karo.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr data-question-class-id="<?= (int)$r['class_id'] ?>" data-question-subject-id="<?= (int)$r['subject_id'] ?>" data-question-chapter-id="<?= (int)$r['chapter_id'] ?>" data-question-type="<?= e($r['type']) ?>"><td class="num"><?= (int)$r['id'] ?></td><td><?= e($r['label']) ?> <?= e($r['subject_name']) ?> Ch<?= (int)$r['number'] ?></td><td><span class="admin-status"><?= e($r['type']) ?></span></td><td class="num"><?= e(rtrim(rtrim(number_format((float)$r['marks'], 2, '.', ''), '0'), '.')) ?></td><td><?= e($r['text_en'] ?? '') ?><?php if (!empty($r['text_ur'])): ?><div class="urdu"><?= e($r['text_ur']) ?></div><?php endif; ?></td><td><?= e($r['correct_option'] ?? '-') ?></td>
<td class="admin-row-actions"><a href="questions.php?edit=<?= (int)$r['id'] ?><?= $filterQuery !== '' ? '&amp;' . e($filterQuery) : '' ?>">Edit</a> <form method="post" style="display:inline" onsubmit="return confirm('Delete this question?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_query" value="<?= e($filterQuery) ?>"><button class="btn small ghost btn-delete" type="submit">Delete</button></form></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php if ($totalPages > 1): ?>
<nav class="admin-pagination" aria-label="Questions pages">
  <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Previous</a><?php else: ?><span aria-disabled="true">Previous</span><?php endif; ?>
  <?php
    $start = max(1, $page - 2); $end = min($totalPages, $page + 2);
    if ($start > 1) { echo '<a href="' . e($pageUrl(1)) . '">1</a>'; if ($start > 2) echo '<span aria-hidden="true">…</span>'; }
    for ($p = $start; $p <= $end; $p++):
  ?><a href="<?= e($pageUrl($p)) ?>"<?= $p === $page ? ' aria-current="page" class="is-current"' : '' ?>><?= $p ?></a><?php endfor; ?>
  <?php if ($end < $totalPages) { if ($end < $totalPages - 1) echo '<span aria-hidden="true">…</span>'; echo '<a href="' . e($pageUrl($totalPages)) . '">' . $totalPages . '</a>'; } ?>
  <?php if ($page < $totalPages): ?><a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Next</a><?php else: ?><span aria-disabled="true">Next</span><?php endif; ?>
</nav>
<?php endif; ?>
</section>

<div class="admin-drawer-overlay" id="question-drawer-overlay"<?= $drawerOpen ? '' : ' hidden' ?>></div>
<aside class="admin-drawer" id="question-drawer" role="dialog" aria-modal="true" aria-labelledby="question-drawer-title"<?= $drawerOpen ? '' : ' hidden' ?>>
  <header class="admin-drawer-head">
    <h2 id="question-drawer-title"><?= $isEdit ? 'Edit question' : 'Add question' ?></h2>
    <button type="button" class="admin-drawer-close" data-drawer-close aria-label="Drawer band karo">&times;</button>
  </header>
  <form id="question-form" method="post" novalidate><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'edit' : 'add' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$fv('id') ?>"><?php endif; ?>
  <input type="hidden" name="return_query" value="<?= e($filterQuery) ?>">
  <?php if ($formErrors): ?>
  <div class="alert admin-form-summary" role="alert">
    <strong>Ye theek karo:</strong>
    <ul>
      <?php foreach ($formErrors as $field => $msg): ?><li><a href="#q-<?= e($field === 'options' ? 'opt-A-en' : str_replace('_', '-', $field)) ?>"><?= e($msg) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="admin-field">
    <label for="q-chapter-id">Chapter</label>
    <select id="q-chapter-id" name="chapter_id" required aria-required="true"<?= isset($formErrors['chapter_id']) ? ' aria-invalid="true" aria-describedby="q-chapter-id-error"' : '' ?>>
      <option value="0">Chapter select karo</option>
      <?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>" <?= (int)$ch['id'] === (int)$fv('chapter_id', $filterChapter) ? 'selected' : '' ?>><?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> — Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?></option><?php endforeach; ?>
    </select>
    <p class="admin-field-error" id="q-chapter-id-error" role="alert"<?= isset($formErrors['chapter_id']) ? '' : ' hidden' ?>><?= e($formErrors['chapter_id'] ?? '') ?></p>
  </div>
  <div class="admin-field-row">
    <div class="admin-field">
      <label for="q-type">Type</label>
      <select id="q-type" name="type">
        <?php foreach ($questionTypes as $t): ?><option value="<?= $t ?>" <?= $fv('type', 'mcq') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="admin-field">
      <label for="q-marks">Marks</label>
      <input id="q-marks" type="number" step="0.5" min="0.5" max="100" inputmode="decimal" name="marks" value="<?= e($fv('marks', 1)) ?>" autocomplete="off"<?= isset($formErrors['marks']) ? ' aria-invalid="true" aria-describedby="q-marks-error"' : '' ?>>
      <p class="admin-field-error" id="q-marks-error" role="alert"<?= isset($formErrors['marks']) ? '' : ' hidden' ?>><?= e($formErrors['marks'] ?? '') ?></p>
    </div>
  </div>
  <div class="admin-field">
    <label for="q-text-en">Question (English)</label>
    <textarea id="q-text-en" name="text_en" rows="3" autocomplete="off" aria-describedby="q-text-hint<?= isset($formErrors['text_en']) ? ' q-text-en-error' : '' ?>"<?= isset($formErrors['text_en']) ? ' aria-invalid="true"' : '' ?>><?= e($fv('text_en')) ?></textarea>
    <p class="admin-field-hint" id="q-text-hint">English ya Urdu, dono mein se ek lazmi hai.</p>
    <p class="admin-field-error" id="q-text-en-error" role="alert"<?= isset($formErrors['text_en']) ? '' : ' hidden' ?>><?= e($formErrors['text_en'] ?? '') ?></p>
  </div>
  <div class="admin-field">
    <label for="q-text-ur">Question (Urdu)</label>
    <textarea id="q-text-ur" name="text_ur" rows="3" autocomplete="off"><?= e($fv('text_ur')) ?></textarea>
  </div>
  <fieldset class="admin-fieldset" id="mcq-options">
    <legend>MCQ options (sirf MCQ ke liye)</legend>
    <p class="admin-field-error" id="q-options-error" role="alert"<?= isset($formErrors['options']) ? '' : ' hidden' ?>><?= e($formErrors['options'] ?? '') ?></p>
    <?php foreach (['A','B','C','D'] as $L): ?>
    <div class="admin-field-row">
      <div class="admin-field">
        <label for="q-opt-<?= $L ?>-en">Option <?= $L ?> English</label>
        <input id="q-opt-<?= $L ?>-en" name="opt_<?= $L ?>_en" value="<?= e($optVal($L, 'en')) ?>" autocomplete="off"<?= isset($formErrors['options']) ? ' aria-describedby="q-options-error"' : '' ?>>
      </div>
      <div class="admin-field">
        <label for="q-opt-<?= $L ?>-ur">Option <?= $L ?> Urdu</label>
        <input id="q-opt-<?= $L ?>-ur" name="opt_<?= $L ?>_ur" value="<?= e($optVal($L, 'ur')) ?>" autocomplete="off">
      </div>
    </div>
    <?php endforeach; ?>
    <div class="admin-field">
      <label for="q-correct-option">Correct option</label>
      <select id="q-correct-option" name="correct_option"><?php foreach (['A','B','C','D'] as $L): ?><option value="<?= $L ?>" <?= $fv('correct_option', 'A') === $L ? 'selected' : '' ?>><?= $L ?></option><?php endforeach; ?></select>
    </div>
  </fieldset>
  <label class="admin-check"><input type="checkbox" name="is_exercise" value="1" <?= !empty($fv('is_exercise')) ? 'checked' : '' ?>> Exercise question hai</label>
  <div class="admin-drawer-foot">
    <a class="btn ghost" href="questions.php<?= $filterQuery !== '' ? '?' . e($filterQuery) : '' ?>" data-drawer-close>Cancel</a>
    <button class="btn" type="submit"><?= $isEdit ? 'Update question' : 'Save question' ?></button>
  </div>
  </form>
</aside>
<noscript><style>body.admin-body .admin-drawer[hidden]{display:block!important;position:static!important;transform:none!important;width:auto!important;box-shadow:none!important;margin-top:16px}body.admin-body .admin-drawer-overlay{display:none!important}</style></noscript>
<?php include __DIR__ . '/../includes/footer.php'; ?>
