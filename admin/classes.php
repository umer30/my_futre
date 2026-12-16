<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Classes';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $label = trim(is_string($_POST['label'] ?? null) ? $_POST['label'] : '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    if ($action === 'add' || $action === 'edit') {
        if ($name === '' || $label === '') {
            flash('Class name (9/10/11/12) aur label (Class 9) dono lazmi hain.');
        } elseif ($action === 'add') {
            $st = $pdo->prepare('INSERT IGNORE INTO classes (name,label,sort_order) VALUES (?,?,?)');
            $st->execute([$name, $label, $sort]);
            flash($st->rowCount() ? 'Class add ho gayi.' : 'Class add nahi hui — ye name pehle se hai.');
        } else {
            try {
                $st = $pdo->prepare('UPDATE classes SET name=?, label=?, sort_order=? WHERE id=?');
                $st->execute([$name, $label, $sort, (int)($_POST['id'] ?? 0)]);
                flash('Class update ho gayi.');
            } catch (Throwable $ex) { flash('Update nahi hua — ye name kisi aur class ka hai.'); }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE class_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            flash('Class delete nahi hui — pehle is ke subjects delete/move karo, warna saara data ur jayega.');
        } else {
            $st = $pdo->prepare('DELETE FROM classes WHERE id=?');
            $st->execute([$id]);
            flash('Class delete ho gayi.');
        }
    }
    redirect('classes.php');
}
$rows = $pdo ? $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM subjects s WHERE s.class_id=c.id) AS subject_count, (SELECT COUNT(*) FROM chapters ch JOIN subjects s2 ON s2.id=ch.subject_id WHERE s2.class_id=c.id) AS chapter_count FROM classes c ORDER BY c.sort_order, c.id')->fetchAll() : [];
$edit = null;
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM classes WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Classes</h1>
<h2><?= $edit ? 'Class edit karo' : 'Class add karo' ?></h2>
<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Class name (9, 10, 11, 12)</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>">
<label>Label (Class 9, 1st Year)</label><input name="label" required value="<?= e($edit['label'] ?? '') ?>">
<label>Sort order</label><input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? 0) ?>">
<p><button class="btn" type="submit"><?= $edit ? 'Update class' : 'Add class' ?></button>
<?php if ($edit): ?> <a class="btn ghost" href="classes.php">Cancel</a><?php endif; ?></p></form>
<table><tr><th>Name</th><th>Label</th><th>Subjects</th><th>Chapters</th><th>Sort</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['label']) ?></td><td><?= (int)$r['subject_count'] ?></td><td><?= (int)$r['chapter_count'] ?></td><td><?= (int)$r['sort_order'] ?></td>
<td><a href="classes.php?edit=<?= (int)$r['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete class?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
