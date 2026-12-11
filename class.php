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
        $st = $pdo->prepare('SELECT s.*, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id = s.id) AS chapter_count FROM subjects s WHERE s.class_id = ? ORDER BY s.sort_order, s.name');
        $st->execute([$id]); $subjects = $st->fetchAll();
    }
}
$pageTitle = $class ? $class['label'] : 'Class';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$class) { echo '<div class="alert err">Class nahi mili.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
?>
<p><a href="index.php">Home</a> / <?= e($class['label']) ?></p>
<h1><?= e($class['label']) ?> — Subjects</h1>
<?php if (!$subjects): ?><div class="alert">Abhi subjects seed nahi hue. database/seed-sample.sql import karo.</div><?php endif; ?>
<div class="grid">
<?php foreach ($subjects as $s): ?>
  <div class="card">
    <h3><?= e($s['name']) ?></h3>
    <p><?= (int)$s['chapter_count'] ?> chapters</p>
    <a class="btn" href="subject.php?id=<?= (int)$s['id'] ?>">Chapters dekho</a>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
