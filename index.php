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
$readyCount = 800; $subjectCount = 36;
if ($pdo) {
    try { $readyCount = (int)$pdo->query('SELECT COUNT(*) FROM ready_tests')->fetchColumn() ?: 800; } catch (Throwable $ex) {}
    try { $subjectCount = (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn() ?: 36; } catch (Throwable $ex) {}
}
$totalChapters = 0;
foreach ($classes as $c) { $totalChapters += (int)($c['chapter_count'] ?? 0); }
if ($totalChapters <= 0) { $totalChapters = 468; }
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
$classStyles = [
    ['cc-blue', '9', 'Matric Part-I · tamam subjects'],
    ['cc-purple', '10', 'Matric Part-II · tamam subjects'],
    ['cc-teal', '11', 'Intermediate Part-I · tamam subjects'],
    ['cc-orange', '12', 'Intermediate Part-II · tamam subjects'],
];
?>
<section class="hero">
  <div class="hero-grid">
    <div>
      <span class="hero-plaque"><span class="brand-mark">TS</span>Test&nbsp;Series</span><span class="hero-status"><i></i>Free demo open hai</span>
      <h1>Board pattern tests,<br><span class="hl">print-ready</span> ek click mein</h1>
      <p>Chapter-wise, quarter, half aur full-book ready tests — apne institute ke naam aur logo ke saath. Har subject ke pehle 2 chapters bilkul free, sign-up ke baghair try karo.</p>
      <div class="hero-cta">
        <a class="btn-hero" href="#choose-class">Try free demo <span class="arr">&rarr;</span></a>
        <a class="btn-glass" href="schedule.php">See test schedule</a>
      </div>
      <div class="hero-reassure"><b>&#10003;</b> Pehle 2 chapters free &nbsp;·&nbsp; <b>&#10003;</b> English / Urdu / Dual medium</div>
    </div>
    <div class="hero-papers" aria-hidden="true">
      <div class="sample-paper back">
        <div class="sp-head"><b>Your Institute Name</b><span>Class 10 — Chemistry · Half Book</span></div>
        <div class="sp-meta"><span>Name: __________</span><span>Marks: 60</span></div>
        <div class="sp-line"></div><div class="sp-line mid"></div><div class="sp-line short"></div>
        <div class="sp-bubbles"><i>A</i><i class="on">B</i><i>C</i><i>D</i></div>
        <div class="sp-line"></div><div class="sp-line mid"></div>
      </div>
      <div class="sample-paper front">
        <div class="sp-head"><b>Your Institute Name</b><span>Class 9 — Physics · Chapter Test</span></div>
        <div class="sp-meta"><span>Name: __________</span><span class="sp-roll">Roll No <i></i><i></i><i></i><i></i><i></i><i></i></span><span class="sp-marks">Obtained<br><b>/ 30</b></span></div>
        <div>Q1. Circle the correct option. <span class="urdu">درست جواب منتخب کریں</span></div>
        <div class="sp-bubbles"><i class="on">A</i><i>B</i><i>C</i><i>D</i></div>
        <div class="sp-line"></div><div class="sp-line mid"></div><div class="sp-line short"></div>
        <div class="sp-line"></div><div class="sp-line mid"></div>
      </div>
      <span class="float-badge green">Full A4 paper</span>
      <span class="float-badge purple">Dual medium</span>
    </div>
  </div>
  <div class="hero-stats">
    <div class="stat"><b><?= e(number_format($readyCount)) ?>+</b><span>Ready tests</span></div>
    <div class="stat"><b><?= (int)$subjectCount ?></b><span>Subjects</span></div>
    <div class="stat"><b>4</b><span>Classes</span></div>
    <div class="stat"><b>3</b><span>Mediums — Dual / English / Urdu</span></div>
  </div>
</section>

<div class="section-title" id="choose-class"><h2>Choose your class</h2><p>Subject chuno, chapter chuno, paper print karo — pehle 2 chapters har subject ke free hain.</p></div>
<div class="class-grid">
<?php foreach ($classes as $i => $c): $st = $classStyles[$i % 4]; ?>
  <a class="class-card <?= e($st[0]) ?>" href="class.php?id=<?= (int)$c['id'] ?>">
    <span class="class-tile"><?= e($st[1]) ?></span>
    <h3><?= e($c['label']) ?></h3>
    <p><?= e($st[2]) ?><br><?= (int)($c['chapter_count'] ?? 0) ?> chapters · har chapter mein 10 MCQs</p>
    <span class="pill"><?= (int)($c['subject_count'] ?? 9) ?> subjects · 2 chapters free</span>
    <span class="chev">&rsaquo;</span>
  </a>
<?php endforeach; ?>
</div>

<div class="resource-grid">
  <a class="resource-card" href="schedule.php">
    <span class="res-tile green">SCH</span>
    <span><h3>Test Schedule</h3><p>Subjects aur start date chuno, poori dated test schedule ek saath print karo.</p><span class="pill">Free tool</span></span>
    <span class="chev">&rsaquo;</span>
  </a>
  <a class="resource-card" href="institute.php">
    <span class="res-tile blue">INS</span>
    <span><h3>Institute Plan</h3><p>Academy ke saaray teachers ek package mein, join code se sab ko Pro.</p><span class="pill">Academies ke liye</span></span>
    <span class="chev">&rsaquo;</span>
  </a>
  <a class="resource-card" href="e-sheet.php">
    <span class="res-tile pink">E</span>
    <span><h3>E-Sheet</h3><p>Practice ke liye printable answer sheet — bubble grid aur lined sections ke saath.</p><span class="pill">Free tool</span></span>
    <span class="chev">&rsaquo;</span>
  </a>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
