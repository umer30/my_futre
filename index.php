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
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
$classStyles = [
    ['cc-blue', '9', 'Matric Part-I'],
    ['cc-purple', '10', 'Matric Part-II'],
    ['cc-teal', '11', 'Intermediate Part-I'],
    ['cc-orange', '12', 'Intermediate Part-II'],
];
$chev = '<svg class="ico-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<section class="home-hero" aria-labelledby="home-title">
  <div class="hh-top">
    <div class="hh-head">
      <span class="hh-status"><i></i>Free demo open hai — sign-up ke baghair</span>
      <h1 id="home-title">Board pattern tests, <span class="hl">print-ready</span> ek click mein</h1>
    </div>
    <div class="hh-lede">
      <p>Chapter-wise, quarter, half aur full-book ready tests — apne institute ke naam aur logo ke saath. Har subject ke pehle 2 chapters bilkul free.</p>
      <p class="hh-facts"><b><?= e(number_format($readyCount)) ?>+</b> ready tests <span>·</span> <b><?= (int)$subjectCount ?></b> subjects <span>·</span> English / Urdu / Dual medium</p>
    </div>
  </div>

  <div class="hh-desk" role="img" aria-label="Pehle: haath se likha test aur photocopy. Ab: board pattern paper, aap ke institute ke naam aur logo ke saath.">
    <div class="hh-side hh-before">
      <p class="hh-label"><span class="hh-tag">Pehle</span><span class="hh-cap">Haath se likho, phir photocopy</span></p>
      <div class="note-sheet">
        <p class="ns-title">Physics Test — Ch 1</p>
        <p class="ns-meta">Class 9 &nbsp;&nbsp; Marks: 20</p>
        <p>Q1. Define <s>physical</s> base quantity.</p>
        <p>Q2. Write any four SI prefixes</p>
        <p>Q3. Convert 5 km into m</p>
        <p>Q4. What is meant by</p>
        <p class="ns-faded">Q5. Differentiate b/w</p>
      </div>
    </div>

    <svg class="hh-arrow" viewBox="0 0 120 70" aria-hidden="true"><path d="M6 46 C 34 10, 70 8, 104 30" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/><path d="M90 20 L106 31 L88 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>

    <div class="hh-side hh-after">
      <p class="hh-label"><span class="hh-tag on">Ab</span><span class="hh-cap">Board pattern, aap ke institute ke naam se</span></p>
      <div class="hh-paper">
        <div class="hp-head">
          <span class="hp-logo">LOGO</span>
          <span class="hp-inst"><b>Your Institute Name</b><small>Lahore</small></span>
          <span class="hp-obt"><i>Obtained</i>___ / 30</span>
        </div>
        <div class="hp-bar"><span>Class 9 · Physics · Chapter 1 Test</span><span>Marks 30</span></div>
        <div class="hp-meta"><span>Name: ____________</span><span>Roll No: ______</span><span>Time: 40 min</span></div>
        <p class="hp-sec">Section A — Objective</p>
        <div class="hp-q"><span>1.</span><span>SI unit of length is:</span><span class="hp-bub"><i class="on">A</i><i>B</i><i>C</i><i>D</i></span></div>
        <div class="hp-q"><span>2.</span><span>1 km is equal to:</span><span class="hp-bub"><i>A</i><i>B</i><i class="on">C</i><i>D</i></span></div>
        <div class="hp-q"><span>3.</span><span>Base quantities are:</span><span class="hp-bub"><i>A</i><i class="on">B</i><i>C</i><i>D</i></span></div>
        <p class="hp-sec">Section B — Short questions</p>
        <div class="hp-line"></div><div class="hp-line w8"></div><div class="hp-line w6"></div>
      </div>
    </div>
  </div>
</section>

<section class="class-picker" id="choose-class" aria-labelledby="pick-title">
  <div class="cp-head">
    <h2 id="pick-title">Apni class chuno — demo free</h2>
    <p>Subject chuno, chapter chuno, paper print karo. Har subject ke pehle 2 chapters free hain.</p>
  </div>
  <div class="cp-grid">
<?php foreach ($classes as $i => $c): $st = $classStyles[$i % 4]; ?>
    <a class="cp-item <?= e($st[0]) ?>" href="class.php?id=<?= (int)$c['id'] ?>">
      <span class="class-tile"><?= e($st[1]) ?></span>
      <span class="cp-text"><b><?= e($c['label']) ?></b><small><?= e($st[2]) ?></small><small><?= (int)($c['subject_count'] ?? 9) ?> subjects<?php if (!empty($c['chapter_count'])): ?> · <?= (int)$c['chapter_count'] ?> ch<?php endif; ?></small></span>
      <?= $chev ?>
    </a>
<?php endforeach; ?>
  </div>
</section>

<section class="home-tools" aria-labelledby="tools-title">
  <h2 id="tools-title">Paper ke saath aur kya milta hai</h2>
  <div class="tool-list">
    <a class="tool-row" href="schedule.php">
      <span class="tool-ico t-green"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4M8 14h2M14 14h2M8 17h2"/></svg></span>
      <span class="tool-text"><b>Test Schedule</b><small>Subjects aur start date chuno, poori dated test schedule ek saath print karo.</small></span>
      <span class="badge free">Free tool</span>
      <?= $chev ?>
    </a>
    <a class="tool-row" href="e-sheet.php">
      <span class="tool-ico t-pink"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h9l3.5 3.5v13.5H6z"/><path d="M15 3.5V7h3.5"/><circle cx="9.5" cy="11.5" r="1.3"/><circle cx="13.5" cy="11.5" r="1.3"/><path d="M9 16h6"/></svg></span>
      <span class="tool-text"><b>E-Sheet</b><small>Practice ke liye printable answer sheet — bubble grid aur lined sections ke saath.</small></span>
      <span class="badge free">Free tool</span>
      <?= $chev ?>
    </a>
    <a class="tool-row" href="smart-syllabus.php">
      <span class="tool-ico t-violet"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17H6z"/><path d="M9 8h6M9 11.5h3.5M10 15l4 4M14 15l-4 4"/></svg></span>
      <span class="tool-text"><b>Smart Syllabus 2027</b><small>Har class aur subject ke exam se nikale gaye chapters aur topics, PECTAA ke mutabiq.</small></span>
      <span class="badge free">Free</span>
      <?= $chev ?>
    </a>
    <a class="tool-row" href="passing-tips.php">
      <span class="tool-ico t-emerald"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><path d="M12 12l6-6M15.5 4.5 18 6l1.5 2.5"/></svg></span>
      <span class="tool-text"><b>Passing Tips 2027</b><small>Har subject: kaun se chapters parh kar pass — Weak, Average aur Topper plan.</small></span>
      <span class="badge free">Free</span>
      <?= $chev ?>
    </a>
    <a class="tool-row" href="institute.php">
      <span class="tool-ico t-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 20.5h18M5 20.5V9.5l7-5 7 5v11"/><path d="M9.5 20.5v-5h5v5M9 11.5h.01M15 11.5h.01"/></svg></span>
      <span class="tool-text"><b>Institute Plan</b><small>Academy ke saaray teachers ek package mein, join code se sab ko Pro.</small></span>
      <span class="badge pro">Academies ke liye</span>
      <?= $chev ?>
    </a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
