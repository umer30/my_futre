<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Chapters';
$user = require_admin('../');
$pdo = db();
$filterSubject = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $number = (int)($_POST['number'] ?? 0);
        $titleEn = trim($_POST['title_en'] ?? '');
        $titleUr = trim($_POST['title_ur'] ?? '') ?: null;
        $group = in_array($_POST['syllabus_group'] ?? '', ['quarter', 'half', 'full'], true) ? $_POST['syllabus_group'] : null;
        $isFree = !empty($_POST['is_free']) ? 1 : 0;
        if ($subjectId <= 0 || $number <= 0 || $titleEn === '') {
            flash('Subject, chapter number aur English title lazmi hain.');
        } elseif ($action === 'edit') {
            $st = $pdo->prepare('UPDATE chapters SET number=?, title_en=?, title_ur=?, is_free=?, syllabus_group=?, sort_order=? WHERE id=? AND subject_id=?');
            $st->execute([$number, $titleEn, $titleUr, $isFree, $group, $number, (int)($_POST['id'] ?? 0), $subjectId]);
            flash('Chapter update ho gaya.');
        } else {
            // Add, or update in place if that subject+number already exists (no silent ignore).
            $st = $pdo->prepare(
                'INSERT INTO chapters (subject_id,number,title_en,title_ur,is_free,syllabus_group,sort_order)
                 VALUES (?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE title_en=VALUES(title_en), title_ur=VALUES(title_ur),
                   is_free=VALUES(is_free), syllabus_group=VALUES(syllabus_group), sort_order=VALUES(sort_order)'
            );
            $st->execute([$subjectId, $number, $titleEn, $titleUr, $isFree, $group, $number]);
            flash('Chapter save ho gaya (agar pehle se tha to update ho gaya).');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE chapter_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            flash('Chapter delete nahi hua — pehle is ke sawal delete/move karo, warna sawal ur jayenge.');
        } else {
            $st = $pdo->prepare('DELETE FROM chapters WHERE id=?');
            $st->execute([$id]); flash('Chapter delete ho gaya.');
        }
    } elseif ($action === 'move') {
        // Upar/neeche: parosi chapter se number swap (unique key ki wajah se temp number).
        $id = (int)($_POST['id'] ?? 0); $dir = (($_POST['dir'] ?? '') === 'up') ? '<' : '>';
        $ord = $dir === '<' ? 'DESC' : 'ASC';
        $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?'); $st->execute([$id]); $cur = $st->fetch();
        if ($cur) {
            $st = $pdo->prepare("SELECT * FROM chapters WHERE subject_id=? AND number $dir ? ORDER BY number $ord LIMIT 1");
            $st->execute([(int)$cur['subject_id'], (int)$cur['number']]); $other = $st->fetch();
            if ($other) {
                $pdo->beginTransaction();
                $tmp = 900000 + $id;
                $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([$tmp, $tmp, $id]);
                $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([(int)$cur['number'], (int)$cur['number'], (int)$other['id']]);
                $pdo->prepare('UPDATE chapters SET number=?, sort_order=? WHERE id=?')->execute([(int)$other['number'], (int)$other['number'], $id]);
                $pdo->commit();
                flash('Chapter order badal gaya.');
            }
        }
    }
    redirect('chapters.php' . ($filterSubject ? '?subject_id=' . $filterSubject : ''));
}

$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = [];
if ($pdo) {
    // Filtered by subject so the list never silently truncates once all subjects are seeded.
    $sql = 'SELECT ch.*, s.name AS subject_name, c.label,
                   (SELECT COUNT(*) FROM questions q WHERE q.chapter_id=ch.id AND q.is_active=1) AS question_count
            FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id';
    if ($filterSubject) {
        $st = $pdo->prepare($sql . ' WHERE ch.subject_id=? ORDER BY ch.number');
        $st->execute([$filterSubject]);
        $rows = $st->fetchAll();
    } else {
        $rows = $pdo->query($sql . ' ORDER BY c.sort_order, s.sort_order, ch.number')->fetchAll();
    }
}
$edit = null;
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) $filterSubject = (int)$edit['subject_id'];
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Chapters</h1><p><a href="index.php">Admin home</a></p>

<form method="get">
<label>Subject filter (ek subject ke chapters dekho/edit karo)</label>
<select name="subject_id" onchange="this.form.submit()">
  <option value="0">— Sab subjects —</option>
  <?php foreach ($subjects as $s): ?>
  <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['chapter_count'] ?> chapters)</option>
  <?php endforeach; ?>
</select>
</form>
<p><?= count($rows) ?> chapters dikh rahe hain.</p>

<h2><?= $edit ? 'Chapter edit karo' : 'Chapter add / update karo' ?></h2>
<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Subject</label><select name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)($edit['subject_id'] ?? $filterSubject) ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Chapter number</label><input type="number" name="number" min="1" required value="<?= e($edit['number'] ?? '') ?>">
<label>Title (English)</label><input name="title_en" required value="<?= e($edit['title_en'] ?? '') ?>">
<label>Title (Urdu)</label><input name="title_ur" value="<?= e($edit['title_ur'] ?? '') ?>">
<label>Syllabus group</label><select name="syllabus_group"><option value="">—</option><?php foreach (['quarter', 'half', 'full'] as $g): ?><option value="<?= $g ?>" <?= ($edit['syllabus_group'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select>
<label style="font-weight:normal"><input type="checkbox" name="is_free" value="1" <?= !empty($edit['is_free']) ? 'checked' : '' ?>> Free chapter (pehle 2 free rakho)</label>
<p><button class="btn" type="submit"><?= $edit ? 'Update chapter' : 'Save chapter' ?></button>
<?php if ($edit): ?> <a class="btn ghost" href="chapters.php?subject_id=<?= (int)$edit['subject_id'] ?>">Cancel</a><?php endif; ?></p></form>

<?php if (!$rows): ?><div class="alert">Is filter mein koi chapter nahi hai. Upar se add karo, ya database/update-2026-12-12.sql import karo (sab subjects ke chapters seed ho jayenge).</div><?php endif; ?>
<table><tr><th>Class / Subject</th><th>#</th><th>Title</th><th>Group</th><th>Free?</th><th>Sawal</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['label']) ?> / <?= e($r['subject_name']) ?></td><td><?= (int)$r['number'] ?></td><td><?= e($r['title_en']) ?><?php if (preg_match('/^(Chapter|Unit) \d+$/', trim($r['title_en']))): ?> <span class="badge lock">title pending</span><?php endif; ?></td><td><?= e($r['syllabus_group'] ?? '—') ?></td><td><?= $r['is_free'] ? 'Free' : 'Pro' ?></td><td><?= (int)$r['question_count'] ?></td>
<td><a href="chapters.php?subject_id=<?= (int)$r['subject_id'] ?>&edit=<?= (int)$r['id'] ?>">Edit</a>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="up"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" title="Upar">↑</button></form>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="down"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" title="Neeche">↓</button></form>
<form method="post" style="display:inline" onsubmit="return confirm('Delete chapter?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
