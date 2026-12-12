<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Subjects';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($slug === '') $slug = 'subject-' . substr(md5($name), 0, 8);
        if ($name === '') {
            flash('Subject ka naam likho.');
        } else {
            $st = $pdo->prepare('INSERT IGNORE INTO subjects (class_id,name,slug,sort_order) VALUES (?,?,?,?)');
            $st->execute([(int)$_POST['class_id'], $name, $slug, (int)($_POST['sort_order'] ?? 0)]);
            flash($st->rowCount() ? 'Subject add ho gaya.' : 'Subject add nahi hua — is class mein ye slug pehle se hai.');
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM subjects WHERE id=?');
        $st->execute([(int)$_POST['id']]);
        flash('Subject delete ho gaya (uske chapters/questions bhi).');
    }
    redirect('subjects.php');
}
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];
$rows = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count, (SELECT COUNT(*) FROM questions q JOIN chapters ch2 ON ch2.id=q.chapter_id WHERE ch2.subject_id=s.id) AS question_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order, s.name')->fetchAll() : [];
include __DIR__ . '/../includes/header.php';
?>
<h1>Subjects</h1><p><a href="index.php">Admin home</a></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<label>Class</label><select name="class_id"><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['label']) ?></option><?php endforeach; ?></select>
<label>Subject name</label><input name="name" required>
<label>Sort order</label><input type="number" name="sort_order" value="0">
<p><button class="btn" type="submit">Add subject</button></p></form>
<table><tr><th>Class</th><th>Subject</th><th>Slug</th><th>Chapters</th><th>Sawal</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['label']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['slug']) ?></td><td><?= (int)$r['chapter_count'] ?></td><td><?= (int)$r['question_count'] ?></td>
<td><form method="post" onsubmit="return confirm('Delete? Chapters/questions bhi delete honge.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
