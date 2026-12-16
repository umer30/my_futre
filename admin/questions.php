<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Questions';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (in_array($_POST['action'] ?? '', ['add','edit'], true)) {
        $type = in_array($_POST['type'] ?? '', ['mcq','short','long','composition','grammar','translation'], true) ? $_POST['type'] : 'mcq';
        $chapterId = (int)($_POST['chapter_id'] ?? 0);
        $textEn = trim(is_string($_POST['text_en'] ?? null) ? $_POST['text_en'] : '');
        $textUr = trim(is_string($_POST['text_ur'] ?? null) ? $_POST['text_ur'] : '');
        $marks = (float)($_POST['marks'] ?? 1);
        $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE id=?');
        $st->execute([$chapterId]);
        if (!(int)$st->fetchColumn()) { flash('Chapter select karo (woh chapter maujood nahi).'); redirect('questions.php'); }
        if ($textEn === '' && $textUr === '') { flash('Sawal English ya Urdu mein likho, khaali sawal add nahi hoga.'); redirect('questions.php'); }
        if ($marks <= 0 || $marks > 100) { flash('Marks 0 se zyada aur 100 se kam rakho.'); redirect('questions.php'); }
        $options = null; $correct = null;
        if ($type === 'mcq') {
            $options = [];
            foreach (['A','B','C','D'] as $L) {
                $options[$L] = ['en' => trim($_POST['opt_' . $L . '_en'] ?? ''), 'ur' => trim($_POST['opt_' . $L . '_ur'] ?? '')];
            }
            $correct = in_array($_POST['correct_option'] ?? '', ['A','B','C','D'], true) ? $_POST['correct_option'] : 'A';
            $filled = 0;
            foreach ($options as $opt) if ($opt['en'] !== '' || $opt['ur'] !== '') $filled++;
            if ($filled < 4) { flash('MCQ ke chaaron options (A-D) bharo.'); redirect('questions.php'); }
            $options = json_encode($options, JSON_UNESCAPED_UNICODE);
        }
        if (($_POST['action'] ?? '') === 'edit') {
            $st = $pdo->prepare('UPDATE questions SET chapter_id=?,type=?,marks=?,text_en=?,text_ur=?,options_json=?,correct_option=?,is_exercise=? WHERE id=?');
            $st->execute([$chapterId, $type, $marks, $textEn ?: null, $textUr ?: null, $options, $correct, !empty($_POST['is_exercise']) ? 1 : 0, (int)($_POST['id'] ?? 0)]);
            flash('Question update ho gaya.');
        } else {
            $st = $pdo->prepare('INSERT INTO questions (chapter_id,type,marks,text_en,text_ur,options_json,correct_option,is_exercise) VALUES (?,?,?,?,?,?,?,?)');
            $st->execute([$chapterId, $type, $marks, $textEn ?: null, $textUr ?: null, $options, $correct, !empty($_POST['is_exercise']) ? 1 : 0]);
            flash('Question add ho gaya.');
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM questions WHERE id=?');
        $st->execute([(int)$_POST['id']]); flash('Question delete ho gaya.');
    }
    redirect('questions.php');
}
$chapters = $pdo ? $pdo->query('SELECT ch.*, s.name AS subject_name, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.name, ch.number')->fetchAll() : [];
$filterSubject = (int)($_GET['subject_id'] ?? 0);
$filterClass = (int)($_GET['class_id'] ?? 0);
$filterChapter = (int)($_GET['chapter_id'] ?? 0);
$filterType = in_array($_GET['type'] ?? '', ['mcq','short','long','composition','grammar','translation'], true) ? $_GET['type'] : '';
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM questions q JOIN chapters ch ON ch.id=q.chapter_id WHERE ch.subject_id=s.id) AS qcount FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = [];
if ($pdo) {
    $where = []; $args = [];
    if ($filterClass) { $where[] = 'c.id=?'; $args[] = $filterClass; }
    if ($filterSubject) { $where[] = 's.id=?'; $args[] = $filterSubject; }
    if ($filterChapter) { $where[] = 'ch.id=?'; $args[] = $filterChapter; }
    if ($filterType) { $where[] = 'q.type=?'; $args[] = $filterType; }
    $sql = 'SELECT q.*, ch.id AS chapter_id, ch.number, s.id AS subject_id, s.name AS subject_name, c.id AS class_id, c.label FROM questions q JOIN chapters ch ON ch.id=q.chapter_id JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY c.sort_order, s.sort_order, ch.number, q.id LIMIT 500';
    $st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
}
$edit = null; $editOpts = [];
if ($pdo && !empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM questions WHERE id=?'); $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
    if ($edit) { $d = json_decode($edit['options_json'] ?? '', true); $editOpts = is_array($d) ? $d : []; }
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Questions</h1><p class="hint">Class aur subject choose karein, phir sawal add ya manage karein. <a href="import-questions.php">Bulk import (CSV)</a></p>
<section class="question-class-grid" aria-label="Filter by class">
<button type="button" class="question-class-card is-selected" data-question-class="0"><span class="question-card-kicker">OVERVIEW</span><strong>All Classes</strong><span class="question-card-count"><?= count($rows) ?> questions</span></button>
<?php foreach ($classes as $c): ?><button type="button" class="question-class-card" data-question-class="<?= (int)$c['id'] ?>"><span class="question-card-kicker">SELECT CLASS</span><strong><?= e($c['label']) ?></strong><span class="question-card-count">View questions</span></button><?php endforeach; ?>
</section>
<section class="question-subject-grid" aria-label="Filter by subject">
<button type="button" class="question-subject-chip is-selected" data-question-subject="0">All subjects</button>
<?php foreach ($subjects as $s): ?><button type="button" class="question-subject-chip" data-question-subject="<?= (int)$s['id'] ?>" data-subject-class="<?= (int)$s['class_id'] ?>"><?= e($s['label']) ?> · <?= e($s['name']) ?> <span><?= (int)$s['qcount'] ?></span></button><?php endforeach; ?>
</section>
<div class="question-toolbar"><div><h2 id="question-list-title">All Questions</h2><p class="hint" id="question-list-count"><?= count($rows) ?> questions shown (maximum 500)</p></div><button type="button" class="btn" id="question-add-button">+ Add Question</button></div>
<h2 class="question-form-heading"><?= $edit ? 'Question edit karo' : 'Question add karo' ?></h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Chapter</label><select name="chapter_id"><?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>" <?= (int)$ch['id'] === (int)($edit['chapter_id'] ?? 0) ? 'selected' : '' ?>><?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> — Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?></option><?php endforeach; ?></select>
<label>Type</label><select name="type"><?php foreach (['mcq','short','long','composition','grammar','translation'] as $t): ?><option value="<?= $t ?>" <?= ($edit['type'] ?? 'mcq') === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select>
<label>Marks</label><input type="number" step="0.5" name="marks" value="<?= e($edit['marks'] ?? 1) ?>">
<label>Question (English)</label><textarea name="text_en" rows="2"><?= e($edit['text_en'] ?? '') ?></textarea>
<label>Question (Urdu)</label><textarea name="text_ur" rows="2"><?= e($edit['text_ur'] ?? '') ?></textarea>
<h3>MCQ options (sirf MCQ ke liye)</h3>
<?php foreach (['A','B','C','D'] as $L): ?>
<label>Option <?= $L ?> English</label><input name="opt_<?= $L ?>_en" value="<?= e($editOpts[$L]['en'] ?? '') ?>">
<label>Option <?= $L ?> Urdu</label><input name="opt_<?= $L ?>_ur" value="<?= e($editOpts[$L]['ur'] ?? '') ?>">
<?php endforeach; ?>
<label>Correct option</label><select name="correct_option"><?php foreach (['A','B','C','D'] as $L): ?><option <?= ($edit['correct_option'] ?? 'A') === $L ? 'selected' : '' ?>><?= $L ?></option><?php endforeach; ?></select>
<label style="font-weight:normal"><input type="checkbox" name="is_exercise" value="1" <?= !empty($edit['is_exercise']) ? 'checked' : '' ?>> Exercise question hai</label>
<p><button class="btn" type="submit"><?= $edit ? 'Update question' : 'Add question' ?></button><?php if ($edit): ?> <a class="btn ghost" href="questions.php">Cancel</a><?php endif; ?></p></form>

<h2>Questions (<?= count($rows) ?> dikh rahe hain)</h2>
<form method="get"><label>Class filter</label>
<select name="class_id"><option value="0">— Sab classes —</option><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $filterClass ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select>
<label>Subject filter</label>
<select name="subject_id"><option value="0">— Sab subjects —</option>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['qcount'] ?> sawal)</option><?php endforeach; ?>
</select>
<label>Chapter filter</label><select name="chapter_id"><option value="0">— Sab chapters —</option><?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>" <?= (int)$ch['id'] === $filterChapter ? 'selected' : '' ?>><?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> Ch <?= (int)$ch['number'] ?></option><?php endforeach; ?></select>
<label>Type filter</label><select name="type"><option value="">— Sab types —</option><?php foreach (['mcq','short','long','composition','grammar','translation'] as $t): ?><option value="<?= $t ?>" <?= $filterType === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select>
<p><button class="btn" type="submit">Filter karo</button> <a class="btn ghost" href="questions.php">Reset</a></p></form>
<table><tr><th>ID</th><th>Class/Subject/Ch</th><th>Type</th><th>Question</th><th>Ans</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr data-question-class-id="<?= (int)$r['class_id'] ?>" data-question-subject-id="<?= (int)$r['subject_id'] ?>" data-question-chapter-id="<?= (int)$r['chapter_id'] ?>" data-question-type="<?= e($r['type']) ?>"><td><?= (int)$r['id'] ?></td><td><?= e($r['label']) ?> <?= e($r['subject_name']) ?> Ch<?= (int)$r['number'] ?></td><td><?= e($r['type']) ?></td><td><?= e($r['text_en'] ?? '') ?><div class="urdu"><?= e($r['text_ur'] ?? '') ?></div></td><td><?= e($r['correct_option'] ?? '-') ?></td>
<td><a href="questions.php?edit=<?= (int)$r['id'] ?>">Edit</a> <form method="post" style="display:inline" onsubmit="return confirm('Delete question?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
