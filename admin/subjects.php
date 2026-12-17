<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Subjects';
$user = require_admin('../');
$pdo = db();

// Filters (GET) — edit/delete ke baad admin wohi filtered list par wapas aaye.
$filterClass = (int)($_GET['class_id'] ?? 0);
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if (function_exists('mb_substr')) $search = mb_substr($search, 0, 100); else $search = substr($search, 0, 100);

$returnQuery = '';
if (!empty($_POST['return_query']) && is_string($_POST['return_query'])) {
    parse_str($_POST['return_query'], $rq);
    $keep = [];
    if (!empty($rq['class_id'])) $keep['class_id'] = (int)$rq['class_id'];
    if (!empty($rq['q']) && is_string($rq['q'])) $keep['q'] = substr(trim($rq['q']), 0, 100);
    $returnQuery = http_build_query($keep);
}
$backUrl = 'subjects.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

$formErrors = [];
$formValues = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    $ajaxMessage = '';
    csrf_check();
    if (in_array($_POST['action'] ?? '', ['add','edit'], true)) {
        $isEditPost = ($_POST['action'] ?? '') === 'edit';
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $classId = (int)($_POST['class_id'] ?? 0);
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id=?');
        $st->execute([$classId]);
        if (!(int)$st->fetchColumn()) $formErrors['class_id'] = 'Class select karo (woh class maujood nahi).';
        if ($name === '') $formErrors['name'] = 'Subject ka naam likho.';
        if ($sortOrder < 0 || $sortOrder > 999) $formErrors['sort_order'] = 'Sort order 0 se 999 ke darmiyan rakho.';
        if (!$formErrors && !$isEditPost) {
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
            if ($slug === '') $slug = 'subject-' . substr(md5($name), 0, 8);
            $st = $pdo->prepare('INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) VALUES (?,?,?,?)');
            $st->execute([$classId, $name, $slug, $sortOrder]);
            if (!$st->rowCount()) $formErrors['name'] = 'Subject add nahi hua — is class mein ye slug pehle se hai.';
            else $ajaxMessage = 'Subject add ho gaya.';
        } elseif (!$formErrors && $isEditPost) {
            try {
                $st = $pdo->prepare('UPDATE subjects SET class_id=?, name=?, sort_order=? WHERE id=?');
                $st->execute([$classId, $name, $sortOrder, (int)($_POST['id'] ?? 0)]);
                $ajaxMessage = 'Subject update ho gaya (slug wohi raha, links nahi toote).';
            } catch (Throwable $ex) { $formErrors['name'] = 'Update nahi hua.'; }
        }
        if ($formErrors) {
            // Input preserve karo: drawer khula rahe, ghalti field ke neeche dikhe.
            $formValues = $_POST;
            $ajaxMessage = reset($formErrors);
            if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>$ajaxMessage]); exit; }
        } else {
            flash($ajaxMessage);
            if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>true,'message'=>$ajaxMessage]); exit; }
            redirect($backUrl);
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE subject_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            $ajaxMessage = 'Subject delete nahi hua — pehle is ke chapters delete karo, warna saaray sawal ur jayenge.';
        } else {
            $st = $pdo->prepare('DELETE FROM subjects WHERE id=?');
            $st->execute([$id]);
            $ajaxMessage = 'Subject delete ho gaya.';
        }
        flash($ajaxMessage);
        if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>true,'message'=>$ajaxMessage]); exit; }
        redirect($backUrl);
    }
}
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order, id')->fetchAll() : [];
$rows = []; $totalSubjects = 0;
if ($pdo) {
    $totalSubjects = (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    $where = []; $args = [];
    if ($filterClass) { $where[] = 's.class_id=?'; $args[] = $filterClass; }
    if ($search !== '') {
        $where[] = '(s.name LIKE ? OR s.slug LIKE ?)';
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $args[] = $like; $args[] = $like;
    }
    $sql = 'SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count, (SELECT COUNT(*) FROM questions q JOIN chapters ch2 ON ch2.id=q.chapter_id WHERE ch2.subject_id=s.id) AS question_count FROM subjects s JOIN classes c ON c.id=s.class_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY c.sort_order, s.sort_order, s.name';
    $st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
}
$edit = null;
if ($pdo && $formValues === null && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM subjects WHERE id=?'); $st->execute([(int)$_GET['edit']]);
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
    'q' => $search !== '' ? $search : null,
]);
$filterQuery = http_build_query($filterParams);
include __DIR__ . '/../includes/header.php';
?>
<div class="admin-page-head">
  <h1>Subjects</h1>
  <div class="admin-page-actions">
    <button type="button" class="btn" id="subject-add-button" aria-haspopup="dialog" aria-controls="subject-drawer">+ Add Subject</button>
  </div>
</div>

<form class="admin-filter-bar admin-filter-bar-subjects" method="get" role="search" aria-label="Subjects filter">
  <div class="admin-filter-field">
    <label for="filter-class">Class</label>
    <select id="filter-class" name="class_id">
      <option value="0">Sab classes</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filterClass ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="admin-filter-field admin-filter-search">
    <label for="filter-q">Search</label>
    <input id="filter-q" type="search" name="q" value="<?= e($search) ?>" placeholder="Subject ka naam ya slug likho" autocomplete="off">
  </div>
  <div class="admin-filter-actions">
    <button class="btn" type="submit">Filter karo</button>
    <a class="btn ghost" href="subjects.php">Reset</a>
  </div>
</form>

<p class="admin-result-count" role="status"><?= count($rows) === 0 ? 'Koi subject nahi mila' : e(count($rows) . ' of ' . $totalSubjects . ' subjects') ?></p>

<section class="admin-panel admin-table-panel" aria-label="Subjects list">
<div class="admin-table-wrap">
<table class="admin-table" id="subject-table">
<thead><tr><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Slug</th><th scope="col">Chapters</th><th scope="col">Sawal</th><th scope="col">Sort</th><th scope="col"><span class="admin-sr-only">Actions</span></th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="admin-empty">Is filter mein koi subject nahi hai. Filter badlo ya Reset karo.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr data-subject-class="<?= (int)$r['class_id'] ?>"><td><?= e($r['label']) ?></td><td><strong><?= e($r['name']) ?></strong></td><td><?= e($r['slug']) ?></td><td class="num"><?= (int)$r['chapter_count'] ?></td><td class="num"><?= (int)$r['question_count'] ?></td><td class="num"><?= (int)$r['sort_order'] ?></td>
<td class="admin-row-actions"><a href="subjects.php?edit=<?= (int)$r['id'] ?><?= $filterQuery !== '' ? '&amp;' . e($filterQuery) : '' ?>">Edit</a> <a href="chapters.php?subject_id=<?= (int)$r['id'] ?>">Chapters</a> <form method="post" style="display:inline" onsubmit="return confirm('Delete this subject? Subjects with chapters cannot be deleted.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="return_query" value="<?= e($filterQuery) ?>"><button class="btn small ghost btn-delete" type="submit">Delete</button></form></td></tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>

<div class="admin-drawer-overlay" id="subject-drawer-overlay"<?= $drawerOpen ? '' : ' hidden' ?>></div>
<aside class="admin-drawer" id="subject-drawer" role="dialog" aria-modal="true" aria-labelledby="subject-drawer-title"<?= $drawerOpen ? '' : ' hidden' ?>>
  <header class="admin-drawer-head">
    <h2 id="subject-drawer-title"><?= $isEdit ? 'Edit subject' : 'Add subject' ?></h2>
    <button type="button" class="admin-drawer-close" data-drawer-close aria-label="Drawer band karo">&times;</button>
  </header>
  <form id="subject-form" method="post" novalidate><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $isEdit ? 'edit' : 'add' ?>">
  <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int)$fv('id') ?>"><?php endif; ?>
  <input type="hidden" name="return_query" value="<?= e($filterQuery) ?>">
  <?php if ($formErrors): ?>
  <div class="alert admin-form-summary" role="alert">
    <strong>Ye theek karo:</strong>
    <ul>
      <?php foreach ($formErrors as $field => $msg): ?><li><a href="#s-<?= e(str_replace('_', '-', $field)) ?>"><?= e($msg) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="admin-field">
    <label for="s-class-id">Class</label>
    <select id="s-class-id" name="class_id" required aria-required="true"<?= isset($formErrors['class_id']) ? ' aria-invalid="true" aria-describedby="s-class-id-error"' : '' ?>>
      <option value="0">Class select karo</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)$fv('class_id', $filterClass) ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
    </select>
    <p class="admin-field-error" id="s-class-id-error" role="alert"<?= isset($formErrors['class_id']) ? '' : ' hidden' ?>><?= e($formErrors['class_id'] ?? '') ?></p>
  </div>
  <div class="admin-field">
    <label for="s-name">Subject name</label>
    <input id="s-name" name="name" required aria-required="true" value="<?= e($fv('name')) ?>" autocomplete="off" aria-describedby="s-name-hint<?= isset($formErrors['name']) ? ' s-name-error' : '' ?>"<?= isset($formErrors['name']) ? ' aria-invalid="true"' : '' ?>>
    <p class="admin-field-hint" id="s-name-hint"><?= $isEdit ? 'Naam badalne se slug wohi rahega, links nahi tootenge.' : 'Slug naam se khud ban jayega.' ?></p>
    <p class="admin-field-error" id="s-name-error" role="alert"<?= isset($formErrors['name']) ? '' : ' hidden' ?>><?= e($formErrors['name'] ?? '') ?></p>
  </div>
  <div class="admin-field">
    <label for="s-sort-order">Sort order</label>
    <input id="s-sort-order" type="number" min="0" max="999" step="1" inputmode="numeric" name="sort_order" value="<?= e($fv('sort_order', 0)) ?>" autocomplete="off" aria-describedby="s-sort-hint<?= isset($formErrors['sort_order']) ? ' s-sort-order-error' : '' ?>"<?= isset($formErrors['sort_order']) ? ' aria-invalid="true"' : '' ?>>
    <p class="admin-field-hint" id="s-sort-hint">Chhota number pehle dikhega.</p>
    <p class="admin-field-error" id="s-sort-order-error" role="alert"<?= isset($formErrors['sort_order']) ? '' : ' hidden' ?>><?= e($formErrors['sort_order'] ?? '') ?></p>
  </div>
  <div class="admin-drawer-foot">
    <a class="btn ghost" href="subjects.php<?= $filterQuery !== '' ? '?' . e($filterQuery) : '' ?>" data-drawer-close>Cancel</a>
    <button class="btn" type="submit"><?= $isEdit ? 'Update subject' : 'Save subject' ?></button>
  </div>
  </form>
</aside>
<noscript><style>body.admin-body .admin-drawer[hidden]{display:block!important;position:static!important;transform:none!important;width:auto!important;box-shadow:none!important;margin-top:16px}body.admin-body .admin-drawer-overlay{display:none!important}</style></noscript>
<?php include __DIR__ . '/../includes/footer.php'; ?>
