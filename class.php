<?php
require_once __DIR__ . '/includes/auth.php';
$base = '';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$class = null; $subjects = [];
if ($pdo && $id) {
    $st = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
    $st->execute([$id]); $class = $st->fetch() ?: null;
    if ($class) {
        $st = $pdo->prepare('SELECT s.*, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id = s.id) AS chapter_count, (SELECT COUNT(*) FROM ready_tests rt WHERE rt.subject_id = s.id) AS ready_count, (SELECT COUNT(*) FROM questions q JOIN chapters ch2 ON ch2.id=q.chapter_id WHERE ch2.subject_id = s.id AND q.is_active=1) AS question_count FROM subjects s WHERE s.class_id = ? ORDER BY s.sort_order, s.name');
        $st->execute([$id]); $subjects = $st->fetchAll();
    }
}
$pageTitle = $class ? $class['label'] : 'Class';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$class) { echo '<div class="alert err">Class nahi mili.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
?>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here"><?= e($class['label']) ?></span></nav>
<h1><?= e($class['label']) ?> — Subjects</h1>
<p>Subject chuno — har subject ke pehle 2 chapters free hain, baaki Pro mein khulte hain.</p>
<div class="action-row">
  <a class="btn ghost small" href="schedule.php?class_id=<?= (int)$class['id'] ?>">Test Schedule</a>
  <a class="btn ghost small" href="e-sheet.php">E-Sheet</a>
  <a class="btn ghost small" href="plans.php">Go Pro</a>
</div>
<?php if (!$subjects): ?><div class="alert">Abhi subjects seed nahi hue. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo — sab classes ke subjects aur chapters aa jayenge.</div><?php endif; ?>
<div class="grid">
<?php foreach ($subjects as $s): ?>
  <div class="card class-card">
    <h3><?= e($s['name']) ?> <span class="badge free">2 chapters free</span></h3>
    <p><?= (int)$s['chapter_count'] ?> chapters · <?= (int)$s['ready_count'] ?> ready tests<?php if ((int)$s['question_count'] === 0): ?> · <span class="badge lock">sawal pending</span><?php else: ?> · <?= (int)$s['question_count'] ?> sawal<?php endif; ?><br>Chapter-wise, quarter, half aur full-book tests + MCQ bank.</p>
    <a class="btn" href="subject.php?id=<?= (int)$s['id'] ?>">Tests dekho</a>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
