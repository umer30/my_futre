<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Chapters';
$user = require_admin('../');
$pdo = db();
$filterSubject = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    $message = ''; $ok = true;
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
            $message = 'Subject, chapter number aur English title lazmi hain.'; $ok = false;
        } elseif ($action === 'edit') {
            try {
                $st = $pdo->prepare('UPDATE chapters SET subject_id=?, number=?, title_en=?, title_ur=?, is_free=?, syllabus_group=?, sort_order=? WHERE id=?');
                $st->execute([$subjectId, $number, $titleEn, $titleUr, $isFree, $group, $number, (int)($_POST['id'] ?? 0)]);
                $filterSubject = $subjectId;
                $message = 'Chapter update ho gaya.';
            } catch (Throwable $ex) { $message = 'Update nahi hua — chapter number shayad pehle se maujood hai.'; $ok = false; }
        } else {
            try {
                $st = $pdo->prepare(
                    'INSERT INTO chapters (subject_id,number,title_en,title_ur,is_free,syllabus_group,sort_order)
                     VALUES (?,?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE title_en=VALUES(title_en), title_ur=VALUES(title_ur),
                       is_free=VALUES(is_free), syllabus_group=VALUES(syllabus_group), sort_order=VALUES(sort_order)'
                );
                $st->execute([$subjectId, $number, $titleEn, $titleUr, $isFree, $group, $number]);
                $filterSubject = $subjectId;
                $message = 'Chapter save ho gaya (agar pehle se tha to update ho gaya).';
            } catch (Throwable $ex) { $message = 'Chapter save nahi hua. Details check karein.'; $ok = false; }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE chapter_id=?');
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) {
            $message = 'Chapter delete nahi hua — pehle is ke sawal delete/move karo.'; $ok = false;
        } else {
            $st = $pdo->prepare('DELETE FROM chapters WHERE id=?');
            $st->execute([$id]); $message = 'Chapter delete ho gaya.';
        }
    } elseif ($action === 'move') {
        $id = (int)($_POST['id'] ?? 0); $dir = (($_POST['dir'] ?? '') === 'up') ? '<' : '>';
        $ord = $dir === '<' ? 'DESC' : 'ASC';
        $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?'); $st->execute([$id]); $cur = $st->fetch();
        if ($cur) {
            $filterSubject = (int)$cur['subject_id'];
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
    }
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>$ok,'message'=>$message,'subject_id'=>$filterSubject]); exit;
    }
    flash($message);
    redirect('chapters.php' . ($filterSubject ? '?subject_id=' . $filterSubject : ''));
}

$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id=s.id) AS chapter_count FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, c.id, s.sort_order, s.name')->fetchAll() : [];
$rows = [];
if ($pdo) {
    $sql = 'SELECT ch.*, s.name AS subject_name, s.class_id, c.label,
                   (SELECT COUNT(*) FROM questions q WHERE q.chapter_id=ch.id AND q.is_active=1) AS question_count
            FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id';
    if ($filterSubject) {
        $st = $pdo->prepare($sql . ' WHERE ch.subject_id=? ORDER BY ch.number'); $st->execute([$filterSubject]); $rows = $st->fetchAll();
    } else { $rows = $pdo->query($sql . ' ORDER BY c.sort_order, s.sort_order, ch.number')->fetchAll(); }
}
$edit = null;
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM chapters WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null;
    if ($edit) $filterSubject = (int)$edit['subject_id'];
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Chapters</h1>
<p class="hint">Subject select karein, phir us ke chapters add, edit aur arrange karein.</p>
<section class="chapter-subject-grid" aria-label="Choose subject">
  <button type="button" class="chapter-subject-card <?= !$filterSubject ? 'is-selected' : '' ?>" data-subject-filter="0">
    <span class="chapter-card-kicker">OVERVIEW</span><strong>All Subjects</strong><span class="chapter-card-count"><?= array_sum(array_column($subjects, 'chapter_count')) ?> chapters</span>
  </button>
  <?php foreach ($subjects as $s): ?>
  <button type="button" class="chapter-subject-card <?= $filterSubject === (int)$s['id'] ? 'is-selected' : '' ?>" data-subject-filter="<?= (int)$s['id'] ?>">
    <span class="chapter-card-kicker"><?= e($s['label']) ?></span><strong><?= e($s['name']) ?></strong><span class="chapter-card-count"><?= (int)$s['chapter_count'] ?> chapters</span>
  </button>
  <?php endforeach; ?>
</section>
<div class="chapter-toolbar">
  <div><h2 id="chapter-list-title"><?= $filterSubject ? 'Selected Subject Chapters' : 'All Chapters' ?></h2><p class="hint" id="chapter-list-hint"><?= count($rows) ?> chapters listed</p></div>
  <button type="button" class="btn" id="chapter-add-button">+ Add Chapter</button>
</div>
<form method="post" class="chapter-edit-source"><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Subject</label><select name="subject_id" required><?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)($edit['subject_id'] ?? $filterSubject) ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Chapter number</label><input type="number" name="number" min="1" required value="<?= e($edit['number'] ?? '') ?>">
<label>Title (English)</label><input name="title_en" required value="<?= e($edit['title_en'] ?? '') ?>">
<label>Title (Urdu)</label><input name="title_ur" value="<?= e($edit['title_ur'] ?? '') ?>">
<label>Syllabus group</label><select name="syllabus_group"><option value="">— Select group —</option><?php foreach (['quarter', 'half', 'full'] as $g): ?><option value="<?= $g ?>" <?= ($edit['syllabus_group'] ?? '') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option><?php endforeach; ?></select>
<label class="chapter-free-option"><input type="checkbox" name="is_free" value="1" <?= !empty($edit['is_free']) ? 'checked' : '' ?>> Free chapter</label>
<p><button class="btn" type="submit"><?= $edit ? 'Update chapter' : 'Save chapter' ?></button><?php if ($edit): ?> <a class="btn ghost" href="chapters.php?subject_id=<?= (int)$edit['subject_id'] ?>">Cancel</a><?php endif; ?></p></form>
<div class="chapter-table-wrap"><table><thead><tr><th>Chapter</th><th>Title</th><th>Group</th><th>Access</th><th>Questions</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr data-chapter-subject="<?= (int)$r['subject_id'] ?>"><td><span class="chapter-number"><?= (int)$r['number'] ?></span><small><?= e($r['label']) ?> · <?= e($r['subject_name']) ?></small></td><td><?= e($r['title_en']) ?><?php if (!empty($r['title_ur'])): ?><small class="chapter-urdu"><?= e($r['title_ur']) ?></small><?php endif; ?><?php if (preg_match('/^(Chapter|Unit) \d+$/', trim($r['title_en']))): ?> <span class="badge lock">Title pending</span><?php endif; ?></td><td><?= e(ucfirst($r['syllabus_group'] ?? '—')) ?></td><td><span class="chapter-access <?= $r['is_free'] ? 'is-free' : 'is-pro' ?>"><?= $r['is_free'] ? 'Free' : 'Pro' ?></span></td><td><?= (int)$r['question_count'] ?></td>
<td class="chapter-actions"><a href="chapters.php?subject_id=<?= (int)$r['subject_id'] ?>&edit=<?= (int)$r['id'] ?>" data-chapter-edit="<?= (int)$r['id'] ?>">Edit</a>
<form method="post" class="chapter-inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="up"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" title="Move up" aria-label="Move chapter up">↑</button></form>
<form method="post" class="chapter-inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="down"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" title="Move down" aria-label="Move chapter down">↓</button></form>
<form method="post" class="chapter-inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="subject_id" value="<?= (int)$r['subject_id'] ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" title="Delete chapter">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table><?php if (!$rows): ?><p class="hint chapter-empty">Is subject mein abhi chapters nahi hain. “Add Chapter” par click karke pehla chapter add karein.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
