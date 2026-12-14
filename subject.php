<?php
require_once __DIR__ . '/includes/auth.php';
$base = '';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$subject = null; $chapters = []; $catCounts = [];
$user = current_user();
if ($pdo && $id) {
    $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
    $st->execute([$id]); $subject = $st->fetch() ?: null;
    if ($subject) {
        $st = $pdo->prepare('SELECT ch.*, (SELECT COUNT(*) FROM questions q WHERE q.chapter_id=ch.id AND q.is_active=1) AS question_count FROM chapters ch WHERE ch.subject_id = ? ORDER BY ch.sort_order, ch.number');
        $st->execute([$id]); $chapters = $st->fetchAll();
        try {
            $st = $pdo->prepare('SELECT category, COUNT(*) AS n FROM ready_tests WHERE subject_id = ? GROUP BY category');
            $st->execute([$id]);
            foreach ($st->fetchAll() as $r) $catCounts[$r['category']] = (int)$r['n'];
        } catch (Throwable $ex) { $catCounts = []; }
    }
}
$pageTitle = $subject ? $subject['name'] : 'Subject';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$subject) { echo '<div class="alert err">Subject nahi mila.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
$hasPro = has_active_subscription($user, (int)$subject['class_id']);
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><span class="here"><?= e($subject['name']) ?></span></nav>
<h1><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></h1>
<p><?= count($chapters) ?> chapters · pehle 2 free<?php if (!$hasPro): ?> · <a href="plans.php"><b>Go Pro</b></a> saray chapters kholne ke liye<?php else: ?> · <span class="badge pro">Pro active</span><?php endif; ?></p>
<div class="tabs">
  <a class="active" href="subject.php?id=<?= (int)$subject['id'] ?>">Tests</a>
  <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
  <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
  <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own</a>
  <a href="schedule.php?class_id=<?= (int)$subject['class_id'] ?>">Schedule</a>
</div>

<div class="grid">
<?php foreach (['chapter'=>'Chapter-wise','two_chapter'=>'Two-chapter','quarter'=>'Quarter book','half'=>'Half book','full'=>'Full book'] as $cat=>$label): ?>
  <div class="card class-card"><h3><?= e($label) ?></h3>
  <p><?= (int)($catCounts[$cat] ?? 0) ?> ready tests<?php if (in_array($cat, ['quarter','half','full'], true) && !$hasPro): ?> · <span class="badge lock">Pro</span><?php endif; ?></p>
  <a class="btn ghost small" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($cat) ?>"><?= e($label) ?> dekho</a></div>
<?php endforeach; ?>
  <div class="card class-card"><h3>MCQ Bank</h3><p>Single chapter 15 · multi-chapter 30 MCQs, bubble sheet</p>
  <a class="btn ghost small" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank kholo</a></div>
</div>

<div class="section-title"><h2>Chapters</h2><p>Free chapters sab ke liye open hain</p></div>
<?php if (!$chapters): ?><div class="alert">Is subject ke chapters abhi seed nahi hue. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo, phir sab subjects ke chapters aa jayenge.</div><?php endif; ?>
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
<div class="list-card">
  <div style="display:flex;gap:14px;align-items:flex-start;min-width:0">
    <span class="ch-num"><?= (int)$ch['number'] ?></span>
    <div class="lc-main">
      <div class="lc-title"><?= e($ch['title_en']) ?></div>
      <?php if (!empty($ch['title_ur'])): ?><div class="urdu"><?= e($ch['title_ur']) ?></div><?php endif; ?>
      <div class="lc-meta"><?= (int)($ch['question_count'] ?? 0) ?> sawal</div>
    </div>
  </div>
  <div class="lc-side">
    <?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
    <?php elseif ($open): ?><span class="badge pro">Pro — unlocked</span>
    <?php else: ?><span class="badge lock">Pro — locked</span><?php endif; ?>
    <?php if ($open): ?>
      <a class="btn small" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=chapter&chapter_id=<?= (int)$ch['id'] ?>">Chapter test</a>
      <a class="btn ghost small" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">MCQ</a>
      <a class="btn ghost small" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">Test banao</a>
    <?php else: ?><a class="btn small amber" href="plans.php">Go Pro</a><?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
