<?php
require_once __DIR__ . '/includes/auth.php';
$base = '';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$subject = null; $chapters = [];
$user = current_user();
if ($pdo && $id) {
    $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
    $st->execute([$id]); $subject = $st->fetch() ?: null;
    if ($subject) {
        $st = $pdo->prepare('SELECT ch.*, (SELECT COUNT(*) FROM questions q WHERE q.chapter_id=ch.id AND q.is_active=1) AS question_count FROM chapters ch WHERE ch.subject_id = ? ORDER BY ch.sort_order, ch.number');
        $st->execute([$id]); $chapters = $st->fetchAll();
    }
}
$pageTitle = $subject ? $subject['name'] : 'Subject';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$subject) { echo '<div class="alert err">Subject nahi mila.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
$hasPro = has_active_subscription($user, (int)$subject['class_id']);
?>
<p><a href="index.php">Home</a> / <a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a> / <?= e($subject['name']) ?></p>
<h1><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></h1>
<p><a class="btn" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>">Ready Tests</a>
<a class="btn" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
<a class="btn ghost" href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
<a class="btn ghost" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own test</a>
<a class="btn ghost" href="schedule.php?class_id=<?= (int)$subject['class_id'] ?>">Test Schedule</a>
<a class="btn ghost" href="e-sheet.php">E-Sheet</a>
<?php if (!$hasPro): ?> <a class="btn ghost" href="plans.php">Go Pro — saray chapters kholo</a><?php endif; ?></p>

<div class="grid">
<?php foreach (['chapter'=>'Chapter-wise','two_chapter'=>'Two-chapter','quarter'=>'Quarter book','half'=>'Half book','full'=>'Full book'] as $cat=>$label): ?>
  <div class="card"><h3><?= e($label) ?></h3><p>Ready tests</p>
  <a class="btn ghost small" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($cat) ?>"><?= e($label) ?> dekho</a></div>
<?php endforeach; ?>
  <div class="card"><h3>MCQ Bank</h3><p>15 / 30 MCQs, bubble sheet</p>
  <a class="btn ghost small" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank kholo</a></div>
</div>

<?php if (!$chapters): ?><div class="alert">Is subject ke chapters abhi seed nahi hue. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo, phir sab subjects ke chapters aa jayenge.</div><?php endif; ?>
<table>
<tr><th>Chapter</th><th>Title</th><th>Sawal</th><th>Access</th><th></th></tr>
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
<tr>
  <td><?= (int)$ch['number'] ?></td>
  <td><?= e($ch['title_en']) ?><?php if (!empty($ch['title_ur'])): ?><div class="urdu"><?= e($ch['title_ur']) ?></div><?php endif; ?></td>
  <td><?= (int)($ch['question_count'] ?? 0) ?></td>
  <td><?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
      <?php elseif ($open): ?><span class="badge pro">Pro — unlocked</span>
      <?php else: ?><span class="badge lock">Pro — locked</span><?php endif; ?></td>
  <td><?php if ($open): ?><a href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=chapter&chapter_id=<?= (int)$ch['id'] ?>">Chapter test</a> ·
      <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">MCQ</a> ·
      <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">Test banao</a>
      <?php else: ?><a href="plans.php">Go Pro</a><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/includes/footer.php'; ?>
