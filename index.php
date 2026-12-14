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
$totalChapters = 0;
foreach ($classes as $c) { $totalChapters += (int)($c['chapter_count'] ?? 0); }
if ($totalChapters <= 0) { $totalChapters = 468; }
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
?>
<section class="hero">
  <span class="eyebrow">Punjab Board · Class 9 to 2nd Year</span>
  <h1>Ready test series, printed with your institute's name</h1>
  <p>Chapter-wise, two-chapter, quarter, half aur full-book tests — board pattern par, answer key ke saath. Free demo ke liye sign-up zaroori nahi: har subject ke pehle 2 chapters bilkul free hain.</p>
  <div class="hero-cta">
    <a class="btn" href="ready-tests.php">Ready Tests dekho</a>
    <a class="btn ghost" href="make-test.php">Apna test banao</a>
    <a class="btn ghost" href="mcq-bank.php">MCQ Bank</a>
    <a class="btn ghost" href="plans.php">Plans</a>
  </div>
</section>

<div class="stats">
  <div class="stat"><b>4</b><span>Classes</span></div>
  <div class="stat"><b>36</b><span>Subjects</span></div>
  <div class="stat"><b><?= e(number_format($totalChapters)) ?></b><span>Chapters</span></div>
  <div class="stat"><b>4,680+</b><span>MCQs with answers</span></div>
  <div class="stat"><b>800+</b><span>Ready tests</span></div>
</div>

<div class="section-title"><h2>Choose your class</h2><p>Subject chuno, chapter chuno, paper print karo</p></div>
<div class="grid">
<?php foreach ($classes as $c): ?>
  <div class="card class-card">
    <div class="class-num"><?= e($c['label']) ?></div>
    <p><?= (int)($c['subject_count'] ?? 9) ?> subjects · <?= (int)($c['chapter_count'] ?? 0) ?> chapters<br>Har chapter mein 10 MCQs, ready tests ke saath.</p>
    <a class="btn" href="class.php?id=<?= (int)$c['id'] ?>">Subjects dekho</a>
  </div>
<?php endforeach; ?>
</div>

<div class="section-title"><h2>Site par kya milta hai</h2></div>
<div class="features">
  <div class="feature"><h3>Ready Tests</h3><p>Chapter, two-chapter, quarter, half aur full-book tests har subject ke — ek click mein print-ready paper.</p></div>
  <div class="feature"><h3>MCQ Bank</h3><p>4,680+ MCQs English aur Urdu dono mein, bubble sheet aur answer key ke saath.</p></div>
  <div class="feature"><h3>Apna test banao</h3><p>Chapters khud select karo, medium chuno (English / Urdu / Dual), institute ke naam/logo ke saath PDF print karo.</p></div>
  <div class="feature"><h3>Schedule aur E-Sheet</h3><p>Poori test schedule ek saath banao, aur practice ke liye printable E-Sheet bhi free hai.</p></div>
</div>

<div class="section-title"><h2>Plans</h2><p>Free shuru karo, jab zaroorat ho Pro lo</p></div>
<div class="grid">
  <div class="card plan-card">
    <h3>Free</h3>
    <p class="price">Rs 0</p>
    <p>Har subject ke pehle 2 chapters, MCQ bank (2 chapters), PDF apne naam/logo ke saath. Full-book aur Word download nahi.</p>
    <a class="btn ghost" href="plans.php">Detail dekho</a>
  </div>
  <div class="card plan-card pro-card">
    <h3>Pro <span class="badge pro">Popular</span></h3>
    <p class="price">Rs <?= e(number_format(bundle_price(1))) ?> <small>/ class</small></p>
    <p>Saray chapters, quarter/half/full-book tests, unlimited PDF, Word download (5/day), koi watermark nahi. Bundle: 2 classes Rs <?= e(number_format(bundle_price(2))) ?>, 4 classes Rs <?= e(number_format(bundle_price(4))) ?>.</p>
    <a class="btn" href="plans.php">Go Pro</a>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
