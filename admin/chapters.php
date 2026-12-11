<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Chapters';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $st = $pdo->prepare('INSERT IGNORE INTO chapters (subject_id,number,title_en,title_ur,is_free,syllabus_group,sort_order) VALUES (?,?,?,?,?,?,?)');
        $group = in_array($_POST['syllabus_group'] ?? '', ['quarter','half','full'], true) ? $_POST['syllabus_group'] : null;
        $st->execute([(int)$_POST['subject_id'], (int)$_POST['number'], trim($_POST['title_en'] ?? ''), trim($_POST['title_ur'] ?? '') ?: null, !empty($_POST['is_free']) ? 1 : 0, $group, (int)$_POST['number']]);
        flash('Chapter add ho gaya (agar pehle se tha to ignore).');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM chapters WHERE id=?');
        $st->execute([(int)$_POST['id']]); flash('Chapter delete ho gaya.');
    }
    redirect('chapters.php');
}
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = $pdo ? $pdo->query('SELECT ch.*, s.name AS subject_name, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.name, ch.number LIMIT 200')->fetchAll() : [];
include __DIR__ . '/../includes/header.php';
?>
<h1>Chapters</h1><p><a href="index.php">Admin home</a></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<label>Subject</label><select name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Chapter number</label><input type="number" name="number" min="1" required>
<label>Title (English)</label><input name="title_en" required>
<label>Title (Urdu)</label><input name="title_ur">
<label>Syllabus group</label><select name="syllabus_group"><option value="">—</option><option value="quarter">quarter</option><option value="half">half</option><option value="full">full</option></select>
<label style="font-weight:normal"><input type="checkbox" name="is_free" value="1"> Free chapter (pehle 2 free rakho)</label>
<p><button class="btn" type="submit">Add chapter</button></p></form>
<table><tr><th>Class / Subject</th><th>#</th><th>Title</th><th>Free?</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['label']) ?> / <?= e($r['subject_name']) ?></td><td><?= (int)$r['number'] ?></td><td><?= e($r['title_en']) ?></td><td><?= $r['is_free'] ? 'Free' : 'Pro' ?></td>
<td><form method="post" onsubmit="return confirm('Delete chapter?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
