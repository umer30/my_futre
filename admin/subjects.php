<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Subjects';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    $ajaxMessage = '';
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($slug === '') $slug = 'subject-' . substr(md5($name), 0, 8);
        if ($name === '') {
            $ajaxMessage = 'Subject ka naam likho.'; flash($ajaxMessage);
        } else {
            $st = $pdo->prepare('INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) VALUES (?,?,?,?)');
            $st->execute([(int)$_POST['class_id'], $name, $slug, (int)($_POST['sort_order'] ?? 0)]);
            $ajaxMessage = $st->rowCount() ? 'Subject add ho gaya.' : 'Subject add nahi hua — is class mein ye slug pehle se hai.'; flash($ajaxMessage);
        }
    } elseif (($_POST['action'] ?? '') === 'edit') {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        if ($name === '') { $ajaxMessage = 'Subject ka naam likho.'; flash($ajaxMessage); }
        else {
            try {
                $st = $pdo->prepare('UPDATE subjects SET class_id=?, name=?, sort_order=? WHERE id=?');
                $st->execute([(int)$_POST['class_id'], $name, (int)($_POST['sort_order'] ?? 0), (int)($_POST['id'] ?? 0)]);
                $ajaxMessage = 'Subject update ho gaya.'; flash($ajaxMessage);
            } catch (Throwable $ex) { $ajaxMessage = 'Update nahi hua.'; flash($ajaxMessage); }
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE subject_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            $ajaxMessage = 'Subject delete nahi hua — pehle is ke chapters delete karo.'; flash($ajaxMessage);
        } else {
            $st = $pdo->prepare('DELETE FROM subjects WHERE id=?');
            $st->execute([$id]);
            $ajaxMessage = 'Subject delete ho gaya.'; flash($ajaxMessage);
        }
    }
    if ($isAjax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>true,'message'=>$ajaxMessage]); exit; }
    redirect('subjects.php');
}
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order, id')->fetchAll() : [];
$rows = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count, (SELECT COUNT(*) FROM questions q JOIN chapters ch2 ON ch2.id=q.chapter_id WHERE ch2.subject_id=s.id) AS question_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order, s.name')->fetchAll() : [];
$classCounts = [];
foreach ($classes as $class) $classCounts[(int)$class['id']] = 0;
foreach ($rows as $row) $classCounts[(int)$row['class_id']] = ($classCounts[(int)$row['class_id']] ?? 0) + 1;
$edit = null;
if ($pdo && !empty($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM subjects WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null; }
include __DIR__ . '/../includes/header.php';
?>
<h1>Subjects</h1>
<p class="hint">Pehle class select karein — usi class ke subjects neeche nazar aayenge.</p>
<section class="subject-class-grid" aria-label="Choose class">
  <button type="button" class="subject-class-card is-selected" data-class-filter="all">
    <span class="subject-class-kicker">SHOW ALL</span><strong>All Classes</strong><span class="subject-class-count"><?= count($rows) ?> subjects</span>
  </button>
  <?php foreach ($classes as $c): ?>
  <button type="button" class="subject-class-card" data-class-filter="<?= (int)$c['id'] ?>">
    <span class="subject-class-kicker">SELECT CLASS</span><strong><?= e($c['label']) ?></strong><span class="subject-class-count"><?= (int)($classCounts[(int)$c['id']] ?? 0) ?> subjects</span>
  </button>
  <?php endforeach; ?>
</section>
<div class="subject-list-heading"><h2 id="subject-list-title">All Subjects</h2><span id="subject-visible-count"><?= count($rows) ?> subjects</span></div>
<h2><?= $edit ? 'Subject edit karo' : 'Subject add karo' ?></h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Class</label><select name="class_id"><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)($edit['class_id'] ?? 0) ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select>
<label>Subject name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>">
<label>Sort order</label><input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? 0) ?>">
<p><button class="btn" type="submit"><?= $edit ? 'Update subject' : 'Add subject' ?></button><?php if ($edit): ?> <a class="btn ghost" href="subjects.php">Cancel</a><?php endif; ?></p></form>
<div class="subject-table-wrap"><table><thead><tr><th>Class</th><th>Subject</th><th>Slug</th><th>Chapters</th><th>Sawal</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr data-subject-class="<?= (int)$r['class_id'] ?>"><td><?= e($r['label']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['slug']) ?></td><td><?= (int)$r['chapter_count'] ?></td><td><?= (int)$r['question_count'] ?></td>
<td><a href="subjects.php?edit=<?= (int)$r['id'] ?>">Edit</a> <a href="chapters.php?subject_id=<?= (int)$r['id'] ?>">Chapters</a> <form method="post" style="display:inline" onsubmit="return confirm('Delete subject?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?>
</tbody></table><?php if (!$rows): ?><p class="hint subject-empty">Abhi koi subject add nahi hua.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
