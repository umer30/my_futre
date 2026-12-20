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
        // Har subject card par us ke test types (sirf jo ready tests maujood hain).
        $subjectCats = [];
        try {
            $st = $pdo->prepare('SELECT rt.subject_id, rt.category FROM ready_tests rt JOIN subjects s ON s.id = rt.subject_id WHERE s.class_id = ? GROUP BY rt.subject_id, rt.category');
            $st->execute([$id]);
            foreach ($st->fetchAll() as $r) $subjectCats[(int)$r['subject_id']][$r['category']] = true;
        } catch (Throwable $ex) { $subjectCats = []; }
    }
}
$pageTitle = $class ? $class['label'] : 'Class';
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$class) { echo '<div class="alert err">Class nahi mili.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
?>
<?php
$subjStyle = [
    'physics' => ['Ph', '#1266E3'], 'chemistry' => ['Ch', '#7C3AED'], 'biology' => ['Bi', '#15803D'],
    'mathematics' => ['Ma', '#C2410C'], 'computer' => ['CS', '#0F766E'], 'english' => ['En', '#E11D63'],
    'urdu' => ['Ur', '#9F1239'], 'islamiyat' => ['Is', '#0F766E'], 'tarjuma' => ['TQ', '#7C3AED'],
    'general-science' => ['GS', '#B45309'],
    'ethics' => ['Et', '#0E7490'],
];
$classNum = stripos($class['label'], '1st') !== false ? '11' : (stripos($class['label'], '2nd') !== false ? '12' : (preg_replace('/\D+/', '', (string)$class['label']) ?: 'TS'));
$totalReady = 0; $totalQ = 0;
foreach ($subjects as $s) { $totalReady += (int)$s['ready_count']; $totalQ += (int)$s['question_count']; }
?>
<a class="back-pill" href="index.php"><small>&larr; Back</small><b>Choose your class</b></a>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><span class="here"><?= e($class['label']) ?></span></nav>
<section class="banner">
  <span class="banner-tile"><?= e($classNum) ?></span>
  <div>
    <span class="eyebrow">Punjab Board</span>
    <h1><?= e($class['label']) ?></h1>
    <p>Har subject ke pehle 2 chapters free — baaki Pro mein khulte hain.</p>
  </div>
  <div class="banner-stats">
    <span class="glass-stat"><b><?= count($subjects) ?></b><span>Subjects</span></span>
    <span class="glass-stat"><b><?= e(number_format($totalReady)) ?></b><span>Ready tests</span></span>
    <span class="glass-stat"><b><?= e(number_format($totalQ)) ?></b><span>Sawal</span></span>
  </div>
</section>
<div class="action-row">
  <a class="btn ghost small" href="schedule.php?class_id=<?= (int)$class['id'] ?>">Test Schedule</a>
  <a class="btn ghost small" href="e-sheet.php">E-Sheet</a>
  <a class="btn small amber" href="<?= e(go_pro_url((int)$class['id'])) ?>">Go Pro</a>
</div>
<?php if (!$subjects): ?><div class="alert">Abhi subjects seed nahi hue. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo — sab classes ke subjects aur chapters aa jayenge.</div><?php endif; ?>
<div class="step-label"><span class="dot"><b>1</b></span><span>Choose a subject</span></div>
<div class="subject-grid">
<?php foreach ($subjects as $s):
    $key = strtolower((string)($s['slug'] ?? $s['name']));
    $abbr = strtoupper(substr((string)$s['name'], 0, 2)); $color = '#1266E3';
    foreach ($subjStyle as $k => $v) { if (strpos($key, $k) !== false) { $abbr = $v[0]; $color = $v[1]; break; } }
?>
  <a class="subject-card" href="subject.php?id=<?= (int)$s['id'] ?>">
    <span class="subj-tile" style="background:<?= e($color) ?>"><?= e($abbr) ?></span>
    <span>
      <h2 class="h3"><?= e($s['name']) ?></h2>
      <p><?= (int)$s['chapter_count'] ?> chapters · <?= (int)$s['ready_count'] ?> ready tests<?php if ((int)$s['question_count'] === 0): ?> · sawal pending<?php else: ?> · <?= (int)$s['question_count'] ?> sawal<?php endif; ?></p>
      <?php
      $types = [];
      foreach (['chapter' => 'Chapter', 'two_chapter' => '2 chapters', 'quarter' => 'Quarter', 'half' => 'Half', 'full' => 'Full book'] as $ck => $cl) {
          if (!empty($subjectCats[(int)$s['id']][$ck])) $types[] = $cl;
      }
      if ((int)$s['question_count'] > 0) $types[] = 'MCQ bank';
      ?>
      <?php if ($types): ?><p class="subject-types"><?= e(implode(' · ', $types)) ?></p><?php endif; ?>
      <span class="badge free">2 chapters free</span>
    </span>
    <span class="chev">&rsaquo;</span>
  </a>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
