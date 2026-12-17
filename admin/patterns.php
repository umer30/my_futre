<?php
require_once __DIR__ . '/../includes/paper.php';
$base = '../'; $pageTitle = 'Admin — Paper Patterns';
$user = require_admin('../');
$pdo = db();
$categories = ['chapter', 'two_chapter', 'quarter', 'half', 'full', 'mcq'];
$filterSubject = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $category = in_array($_POST['category'] ?? '', $categories, true) ? $_POST['category'] : 'chapter';
        $vals = [];
        foreach (['mcq_count','short_total','short_attempt','long_total','long_attempt','total_marks','time_minutes'] as $f) {
            $vals[$f] = max(0, (int)($_POST[$f] ?? 0));
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id=?');
        $st->execute([$subjectId]);
        if (!(int)$st->fetchColumn() || $name === '') {
            flash('Subject aur pattern ka naam lazmi hai.');
        } elseif ($vals['short_attempt'] > $vals['short_total'] || $vals['long_attempt'] > $vals['long_total']) {
            flash('Attempt sawal total se zyada nahi ho sakte.');
        } elseif ($action === 'add') {
            $st = $pdo->prepare('INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes) VALUES (?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$subjectId, $name, $category, $vals['mcq_count'], $vals['short_total'], $vals['short_attempt'], $vals['long_total'], $vals['long_attempt'], $vals['total_marks'], $vals['time_minutes']]);
            flash('Pattern add ho gaya.');
        } else {
            $st = $pdo->prepare('UPDATE patterns SET subject_id=?, name=?, category=?, mcq_count=?, short_total=?, short_attempt=?, long_total=?, long_attempt=?, total_marks=?, time_minutes=? WHERE id=?');
            $st->execute([$subjectId, $name, $category, $vals['mcq_count'], $vals['short_total'], $vals['short_attempt'], $vals['long_total'], $vals['long_attempt'], $vals['total_marks'], $vals['time_minutes'], (int)($_POST['id'] ?? 0)]);
            flash('Pattern update ho gaya.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM ready_tests WHERE pattern_id=?');
        $st->execute([$id]);
        $used = (int)$st->fetchColumn();
        $st = $pdo->prepare('DELETE FROM patterns WHERE id=?');
        $st->execute([$id]);
        flash('Pattern delete ho gaya.' . ($used ? " ($used ready tests ab default pattern use karenge.)" : ''));
    } elseif ($action === 'copy') {
        // Ek subject ka pattern doosre subject mein copy — 36 subjects mein jaldi set karne ke liye.
        $from = (int)($_POST['from_subject_id'] ?? 0);
        $to = (int)($_POST['to_subject_id'] ?? 0);
        if ($from && $to && $from !== $to) {
            $st = $pdo->prepare('SELECT * FROM patterns WHERE subject_id=?');
            $st->execute([$from]);
            $n = 0;
            foreach ($st->fetchAll() as $p) {
                $chk = $pdo->prepare('SELECT COUNT(*) FROM patterns WHERE subject_id=? AND name=? AND category=?');
                $chk->execute([$to, $p['name'], $p['category']]);
                if ((int)$chk->fetchColumn()) continue;
                $ins = $pdo->prepare('INSERT INTO patterns (subject_id,name,category,mcq_count,short_total,short_attempt,long_total,long_attempt,total_marks,time_minutes,sections_json) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                $ins->execute([$to, $p['name'], $p['category'], $p['mcq_count'], $p['short_total'], $p['short_attempt'], $p['long_total'], $p['long_attempt'], $p['total_marks'], $p['time_minutes'], $p['sections_json']]);
                $n++;
            }
            flash($n . ' patterns copy ho gaye (jo pehle se thay woh chhor diye).');
        } else {
            flash('Copy ke liye do alag subjects chuno.');
        }
    }
    redirect('patterns.php' . ($filterSubject ? '?subject_id=' . $filterSubject : ''));
}

$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM patterns p WHERE p.subject_id=s.id) AS pattern_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = [];
if ($pdo && $filterSubject) {
    $st = $pdo->prepare('SELECT p.*, s.name AS subject_name, c.label, (SELECT COUNT(*) FROM ready_tests rt WHERE rt.pattern_id=p.id) AS test_count FROM patterns p JOIN subjects s ON s.id=p.subject_id JOIN classes c ON c.id=s.class_id WHERE p.subject_id=? ORDER BY p.category, p.id');
    $st->execute([$filterSubject]);
    $rows = $st->fetchAll();
}
$edit = null;
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM patterns WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) $filterSubject = (int)$edit['subject_id'];
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Paper Patterns</h1>
<p>Pattern batata hai paper mein kitne MCQ, short aur long sawal aayenge, kitne attempt karne hain, total marks aur time. Ready Tests yehi pattern use karte hain.</p>
<form method="get"><label>Subject filter</label>
<select name="subject_id" onchange="this.form.submit()"><option value="0">— Subject chuno —</option>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['pattern_count'] ?> patterns)</option><?php endforeach; ?>
</select></form>

<h2><?= $edit ? 'Pattern edit karo' : 'Pattern add karo' ?></h2>
<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Subject</label><select name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)($edit['subject_id'] ?? $filterSubject) ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Pattern name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Full Book Pattern">
<label>Category</label><select name="category"><?php foreach ($categories as $cat): ?><option value="<?= e($cat) ?>" <?= ($edit['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e(function_exists('category_label') ? category_label($cat) : $cat) ?></option><?php endforeach; ?></select>
<label>MCQ kitne</label><input type="number" min="0" name="mcq_count" value="<?= e($edit['mcq_count'] ?? 10) ?>">
<label>Short questions total (kitne aayenge)</label><input type="number" min="0" name="short_total" value="<?= e($edit['short_total'] ?? 0) ?>">
<label>Short attempt (kitne karne hain)</label><input type="number" min="0" name="short_attempt" value="<?= e($edit['short_attempt'] ?? 0) ?>">
<label>Long questions total</label><input type="number" min="0" name="long_total" value="<?= e($edit['long_total'] ?? 0) ?>">
<label>Long attempt</label><input type="number" min="0" name="long_attempt" value="<?= e($edit['long_attempt'] ?? 0) ?>">
<label>Total marks</label><input type="number" min="0" name="total_marks" value="<?= e($edit['total_marks'] ?? 0) ?>">
<label>Time (minutes)</label><input type="number" min="0" name="time_minutes" value="<?= e($edit['time_minutes'] ?? 0) ?>">
<p><button class="btn" type="submit"><?= $edit ? 'Update pattern' : 'Add pattern' ?></button>
<?php if ($edit): ?> <a class="btn ghost" href="patterns.php?subject_id=<?= (int)$edit['subject_id'] ?>">Cancel</a><?php endif; ?></p></form>

<h2>Patterns copy karo</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="copy">
<label>Kis subject se</label><select name="from_subject_id"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Kis subject mein</label><select name="to_subject_id"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<p><button class="btn" type="submit">Copy patterns</button></p></form>

<?php if ($filterSubject): ?>
<h2>Patterns list (<?= count($rows) ?>)</h2>
<table><tr><th>Naam</th><th>Category</th><th>MCQ</th><th>Short</th><th>Long</th><th>Marks</th><th>Time</th><th>Tests</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr>
<td><?= e($r['name']) ?></td><td><?= e(function_exists('category_label') ? category_label($r['category']) : $r['category']) ?></td>
<td><?= (int)$r['mcq_count'] ?></td><td><?= (int)$r['short_attempt'] ?>/<?= (int)$r['short_total'] ?></td><td><?= (int)$r['long_attempt'] ?>/<?= (int)$r['long_total'] ?></td>
<td><?= (int)$r['total_marks'] ?></td><td><?= (int)$r['time_minutes'] ?> min</td><td><?= (int)$r['test_count'] ?></td>
<td><a href="patterns.php?subject_id=<?= (int)$r['subject_id'] ?>&edit=<?= (int)$r['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete pattern?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost btn-delete">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
