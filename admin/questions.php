<?php
require_once __DIR__ . '/../includes/auth.php';
$base = '../'; $pageTitle = 'Admin — Questions';
$user = require_admin('../');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    if (($_POST['action'] ?? '') === 'add') {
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
            $options = json_encode($options, JSON_UNESCAPED_UNICODE);
            $correct = in_array($_POST['correct_option'] ?? '', ['A','B','C','D'], true) ? $_POST['correct_option'] : 'A';
            $filled = 0;
            foreach ($options as $opt) if ($opt['en'] !== '' || $opt['ur'] !== '') $filled++;
            if ($filled < 4) { flash('MCQ ke chaaron options (A-D) bharo.'); redirect('questions.php'); }
        }
        $st = $pdo->prepare('INSERT INTO questions (chapter_id,type,marks,text_en,text_ur,options_json,correct_option,is_exercise) VALUES (?,?,?,?,?,?,?,?)');
        $st->execute([$chapterId, $type, $marks,
            $textEn ?: null, $textUr ?: null,
            $options, $correct, !empty($_POST['is_exercise']) ? 1 : 0]);
        flash('Question add ho gaya.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('DELETE FROM questions WHERE id=?');
        $st->execute([(int)$_POST['id']]); flash('Question delete ho gaya.');
    }
    redirect('questions.php');
}
$chapters = $pdo ? $pdo->query('SELECT ch.*, s.name AS subject_name, c.label FROM chapters ch JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.name, ch.number')->fetchAll() : [];
$filterSubject = (int)($_GET['subject_id'] ?? 0);
$subjects = $pdo ? $pdo->query('SELECT s.*, c.label, (SELECT COUNT(*) FROM questions q JOIN chapters ch ON ch.id=q.chapter_id WHERE ch.subject_id=s.id) AS qcount FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll() : [];
$rows = [];
if ($pdo && $filterSubject) {
    $st = $pdo->prepare('SELECT q.*, ch.number, s.name AS subject_name, c.label FROM questions q JOIN chapters ch ON ch.id=q.chapter_id JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id WHERE s.id=? ORDER BY ch.number, q.id');
    $st->execute([$filterSubject]); $rows = $st->fetchAll();
} elseif ($pdo) {
    $rows = $pdo->query('SELECT q.*, ch.number, s.name AS subject_name, c.label FROM questions q JOIN chapters ch ON ch.id=q.chapter_id JOIN subjects s ON s.id=ch.subject_id JOIN classes c ON c.id=s.class_id ORDER BY q.id DESC LIMIT 100')->fetchAll();
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Questions</h1><p><a href="index.php">Admin home</a> · <a href="import-questions.php">Bulk import (CSV)</a> · <a href="ready-tests.php">Ready Tests</a></p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<label>Chapter</label><select name="chapter_id"><?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>"><?= e($ch['label']) ?> <?= e($ch['subject_name']) ?> — Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?></option><?php endforeach; ?></select>
<label>Type</label><select name="type"><option value="mcq">MCQ</option><option value="short">Short</option><option value="long">Long</option><option value="composition">Composition</option><option value="grammar">Grammar</option><option value="translation">Translation</option></select>
<label>Marks</label><input type="number" step="0.5" name="marks" value="1">
<label>Question (English)</label><textarea name="text_en" rows="2"></textarea>
<label>Question (Urdu)</label><textarea name="text_ur" rows="2"></textarea>
<h3>MCQ options (sirf MCQ ke liye)</h3>
<?php foreach (['A','B','C','D'] as $L): ?>
<label>Option <?= $L ?> English</label><input name="opt_<?= $L ?>_en">
<label>Option <?= $L ?> Urdu</label><input name="opt_<?= $L ?>_ur">
<?php endforeach; ?>
<label>Correct option</label><select name="correct_option"><option>A</option><option>B</option><option>C</option><option>D</option></select>
<label style="font-weight:normal"><input type="checkbox" name="is_exercise" value="1"> Exercise question hai</label>
<p><button class="btn" type="submit">Add question</button></p></form>

<h2>Questions (<?= count($rows) ?> dikh rahe hain)</h2>
<form method="get"><label>Subject filter</label>
<select name="subject_id" onchange="this.form.submit()"><option value="0">— Latest 100 (sab subjects) —</option>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $filterSubject ? 'selected' : '' ?>><?= e($s['label']) ?> — <?= e($s['name']) ?> (<?= (int)$s['qcount'] ?> sawal)</option><?php endforeach; ?>
</select></form>
<table><tr><th>ID</th><th>Class/Subject/Ch</th><th>Type</th><th>Question</th><th>Ans</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><?= e($r['label']) ?> <?= e($r['subject_name']) ?> Ch<?= (int)$r['number'] ?></td><td><?= e($r['type']) ?></td><td><?= e($r['text_en'] ?? '') ?><div class="urdu"><?= e($r['text_ur'] ?? '') ?></div></td><td><?= e($r['correct_option'] ?? '-') ?></td>
<td><form method="post" onsubmit="return confirm('Delete question?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
