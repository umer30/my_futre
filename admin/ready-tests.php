<?php
require_once __DIR__ . '/../includes/paper.php';
$base = '../'; $pageTitle = 'Admin — Ready Tests';
$user = require_admin('../');
$pdo = db();
$categories = ['chapter', 'two_chapter', 'quarter', 'half', 'full', 'mcq'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (in_array($_POST['action'] ?? '', ['add','edit'], true)) {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $category = in_array($_POST['category'] ?? '', $categories, true) ? $_POST['category'] : 'chapter';
        $title = trim($_POST['title'] ?? '');
        $patternId = (int)($_POST['pattern_id'] ?? 0) ?: null;
        // Validate chapters belong to the chosen subject — never trust posted ids blindly.
        $requested = array_map('intval', $_POST['chapter_ids'] ?? []);
        $valid = [];
        if ($requested) {
            $in = implode(',', array_fill(0, count($requested), '?'));
            $st = $pdo->prepare("SELECT id FROM chapters WHERE subject_id = ? AND id IN ($in)");
            $st->execute(array_merge([$subjectId], $requested));
            $valid = array_map('intval', array_column($st->fetchAll(), 'id'));
        }
        // Pattern, if given, must belong to the same subject.
        if ($patternId) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM patterns WHERE id = ? AND subject_id = ?');
            $st->execute([$patternId, $subjectId]);
            if ((int)$st->fetchColumn() === 0) $patternId = null;
        }
        if ($subjectId && $title !== '' && $valid) {
            if (($_POST['action'] ?? '') === 'edit') {
                $st = $pdo->prepare('UPDATE ready_tests SET pattern_id=?,category=?,chapter_ids_json=?,title=?,is_free=?,sort_order=? WHERE id=? AND subject_id=?');
                $st->execute([$patternId, $category, json_encode(array_values($valid)), $title, !empty($_POST['is_free']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0), (int)($_POST['id'] ?? 0), $subjectId]);
                flash('Ready test update ho gaya.');
            } else {
                $st = $pdo->prepare('INSERT INTO ready_tests (subject_id,pattern_id,category,chapter_ids_json,title,is_free,sort_order) VALUES (?,?,?,?,?,?,?)');
                $st->execute([$subjectId, $patternId, $category, json_encode(array_values($valid)), $title, !empty($_POST['is_free']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0)]);
                flash('Ready test add ho gaya. Assigned sawal zaroori nahi — pattern + chapters se paper generate ho jayega.');
            }
        } else {
            flash('Ready test nahi bana: subject, title aur kam se kam ek chapter (usi subject ka) lazmi hai.');
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM ready_tests WHERE id = ?');
        $st->execute([(int)$_POST['id']]);
        flash('Ready test delete ho gaya.');
    }
    redirect('ready-tests.php' . (!empty($_POST['subject_id']) ? '?subject_id=' . (int)$_POST['subject_id'] : ''));
}

$filterSubject = (int)($_GET['subject_id'] ?? 0);
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM ready_tests rt WHERE rt.subject_id=s.id) AS test_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$chapters = $patterns = $rows = [];
if ($pdo && $filterSubject) {
    $st = $pdo->prepare('SELECT ch.*, s.name AS subject_name, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id WHERE s.id=? ORDER BY ch.number');
    $st->execute([$filterSubject]); $chapters = $st->fetchAll();
    $st = $pdo->prepare('SELECT p.*, s.name AS subject_name, c.label FROM patterns p JOIN subjects s ON s.id=p.subject_id JOIN classes c ON c.id=s.class_id WHERE s.id=? ORDER BY p.id');
    $st->execute([$filterSubject]); $patterns = $st->fetchAll();
    $st = $pdo->prepare(
        'SELECT rt.*, s.name AS subject_name, c.label, p.name AS pattern_name,
                (SELECT COUNT(*) FROM ready_test_questions rq WHERE rq.ready_test_id = rt.id) AS assigned_count
         FROM ready_tests rt JOIN subjects s ON s.id=rt.subject_id JOIN classes c ON c.id=s.class_id
         LEFT JOIN patterns p ON p.id=rt.pattern_id WHERE s.id=? ORDER BY rt.sort_order, rt.id');
    $st->execute([$filterSubject]); $rows = $st->fetchAll();
}
$edit = null; $editChapters = [];
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM ready_tests WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) { $filterSubject = (int)$edit['subject_id']; $d = json_decode($edit['chapter_ids_json'] ?? '[]', true); $editChapters = is_array($d) ? array_map('intval', $d) : [];
        if (!$chapters) { $st = $pdo->prepare('SELECT ch.*, s.name AS subject_name, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id WHERE s.id=? ORDER BY ch.number'); $st->execute([$filterSubject]); $chapters = $st->fetchAll();
            $st = $pdo->prepare('SELECT p.*, s.name AS subject_name, c.label FROM patterns p JOIN subjects s ON s.id=p.subject_id JOIN classes c ON c.id=s.class_id WHERE s.id=? ORDER BY p.id'); $st->execute([$filterSubject]); $patterns = $st->fetchAll(); } }
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Ready Tests</h1>
<p>Har ready test ke sawal <b>Assign Questions</b> screen se tick karke assign / remove / reorder kar sakte ho. Assigned sawal (ready_test_questions) optional hain. Agar koi sawal assign nahi, to paper pattern + selected chapters se question bank se generate hota hai. Pattern bhi optional hai — pattern na ho to default 10 MCQ / 5 short / 2 long use hota hai.</p>

<form method="get">
<label>Subject select karo (usi ke chapters, patterns aur ready tests dikhenge)</label>
<select name="subject_id" onchange="this.form.submit()"><option value="0">— Subject chuno —</option>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['test_count'] ?> tests)</option><?php endforeach; ?>
</select></form>

<?php if (!$filterSubject): ?><div class="alert">Upar se subject select karo. Har subject ke ready tests database/update-2026-12-12.sql import karne se khud ban jate hain; yahan sirf extra/custom test add karna hota hai.</div><?php else: ?>
<h2><?= $edit ? 'Ready test edit karo' : 'Ready test add karo' ?></h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<input type="hidden" name="subject_id" value="<?= $filterSubject ?>">
<label>Title</label><input name="title" required value="<?= e($edit['title'] ?? '') ?>" placeholder="e.g. Physics Chapter 1 Test">
<label>Category</label>
<select name="category"><?php foreach ($categories as $cat): ?><option value="<?= e($cat) ?>" <?= ($edit['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e(category_label($cat)) ?></option><?php endforeach; ?></select>
<label>Pattern (optional, usi subject ka)</label>
<select name="pattern_id"><option value="0">— No pattern (default counts) —</option>
<?php foreach ($patterns as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === (int)($edit['pattern_id'] ?? 0) ? 'selected' : '' ?>><?= e($p['label']) ?> <?= e($p['subject_name']) ?> — <?= e($p['name']) ?> (<?= (int)$p['total_marks'] ?> marks / <?= (int)$p['time_minutes'] ?> min)</option><?php endforeach; ?>
</select>
<label>Chapters (usi subject ke tick karo)</label>
<?php foreach ($chapters as $ch): ?>
<div><label style="font-weight:normal"><input type="checkbox" name="chapter_ids[]" value="<?= (int)$ch['id'] ?>" <?= in_array((int)$ch['id'], $editChapters, true) ? 'checked' : '' ?>>
<?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> — Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?> <?= !empty($ch['is_free']) ? '(Free)' : '(Pro)' ?></label></div>
<?php endforeach; ?>
<label>Sort order</label><input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? 0) ?>">
<label style="font-weight:normal"><input type="checkbox" name="is_free" value="1" <?= !empty($edit['is_free']) ? 'checked' : '' ?>> Free test (sab ke liye open). Tick na karo to Pro test hoga.</label>
<p><button class="btn" type="submit"><?= $edit ? 'Update ready test' : 'Add ready test' ?></button><?php if ($edit): ?> <a class="btn ghost" href="ready-tests.php?subject_id=<?= (int)$edit['subject_id'] ?>">Cancel</a><?php endif; ?></p>
</form>

<h2>Ready tests list (<?= count($rows) ?>)</h2>
<table><tr><th>Class/Subject</th><th>Title</th><th>Category</th><th>Chapters</th><th>Pattern</th><th>Access</th><th>Assigned</th><th></th></tr>
<?php foreach ($rows as $r):
    $ids = json_decode($r['chapter_ids_json'] ?? '[]', true);
    $ids = is_array($ids) ? $ids : [];
?>
<tr>
  <td><?= e($r['label']) ?> / <?= e($r['subject_name']) ?></td>
  <td><a href="../ready-test.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?></a></td>
  <td><?= e(category_label($r['category'])) ?></td>
  <td><?= count($ids) ?> chapter(s)</td>
  <td><?= e($r['pattern_name'] ?? '— default —') ?></td>
  <td><?= !empty($r['is_free']) ? '<span class="badge free">Free</span>' : '<span class="badge lock">Pro</span>' ?></td>
  <td><?= (int)$r['assigned_count'] ?> · <a href="ready-test-questions.php?id=<?= (int)$r['id'] ?>">Assign Questions</a></td>
  <td><a href="ready-tests.php?subject_id=<?= (int)$r['subject_id'] ?>&edit=<?= (int)$r['id'] ?>">Edit</a> <form method="post" style="display:inline" onsubmit="return confirm('Delete ready test?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost btn-delete">Delete</button></form></td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
