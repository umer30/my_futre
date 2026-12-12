<?php
require_once __DIR__ . '/includes/auth.php';
$base = ''; $pageTitle = 'Home';
$pdo = db();
$classes = [];
if ($pdo) {
    try { $classes = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM subjects s WHERE s.class_id=c.id) AS subject_count, (SELECT COUNT(*) FROM chapters ch JOIN subjects s2 ON s2.id=ch.subject_id WHERE s2.class_id=c.id) AS chapter_count FROM classes c ORDER BY c.sort_order')->fetchAll(); } catch (Throwable $ex) { $classes = []; }
}
if (!$classes) {
    $classes = [
        ['id'=>1,'label'=>'Class 9'],['id'=>2,'label'=>'Class 10'],
        ['id'=>3,'label'=>'1st Year'],['id'=>4,'label'=>'2nd Year'],
    ];
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
?>
<section class="hero">
  <h1>Ready test series, printed with your institute's name</h1>
  <p>Chapter-wise, quarter, half aur full-book tests — Punjab Board pattern, Class 9 to 2nd Year. Free demo ke liye sign-up zaroori nahi: pehle 2 chapters har subject mein free hain.</p>
  <p><a class="btn" href="ready-tests.php">Ready Tests</a> <a class="btn" href="mcq-bank.php">MCQ Bank</a> <a class="btn ghost" href="make-test.php">Create your own test</a> <a class="btn ghost" href="plans.php">Plans dekho</a> <a class="btn ghost" href="schedule.php">Test Schedule</a> <a class="btn ghost" href="e-sheet.php">E-Sheet</a></p>
  <p>4 classes · 36 subjects · PDF print A4 · English / Urdu / Dual medium</p>
</section>

<h2>Choose your class</h2>
<div class="grid">
<?php foreach ($classes as $c): ?>
  <div class="card">
    <h3><?= e($c['label']) ?></h3>
    <p><?= (int)($c['subject_count'] ?? 9) ?> subjects · <?= (int)($c['chapter_count'] ?? 0) ?> chapters</p>
    <a class="btn" href="class.php?id=<?= (int)$c['id'] ?>">Subjects dekho</a>
  </div>
<?php endforeach; ?>
</div>

<h2>Plans summary</h2>
<div class="grid">
  <div class="card"><h3>Free — Rs 0</h3><p>Har subject ke pehle 2 chapters, MCQ bank (2 chapters), PDF apne naam/logo ke saath. Full-book aur Word nahi.</p><a href="plans.php">Detail</a></div>
  <div class="card"><h3>Pro — Rs <?= e(number_format(bundle_price(1))) ?>/class</h3><p>Saray chapters, quarter/half/full-book, complete files, unlimited PDF, Word download (5/day), no watermark. Bundle: 2 classes Rs <?= e(number_format(bundle_price(2))) ?>, 4 classes Rs <?= e(number_format(bundle_price(4))) ?>.</p><a href="plans.php">Go Pro</a></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
