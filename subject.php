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
$hasPro = has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']);
?>
<?php
$subjStyle = [
    'physics' => ['Ph', '#1266E3'], 'chemistry' => ['Ch', '#7C3AED'], 'biology' => ['Bi', '#15803D'],
    'mathematics' => ['Ma', '#C2410C'], 'computer' => ['CS', '#0F766E'], 'english' => ['En', '#E11D63'],
    'urdu' => ['Ur', '#9F1239'], 'islamiyat' => ['Is', '#0F766E'], 'tarjuma' => ['TQ', '#7C3AED'],
    'general-science' => ['GS', '#B45309'],
    'ethics' => ['Et', '#0E7490'],
];
$skey = strtolower((string)($subject['slug'] ?? $subject['name']));
$abbr = strtoupper(substr((string)$subject['name'], 0, 2)); $color = '#1266E3';
foreach ($subjStyle as $k => $v) { if (strpos($skey, $k) !== false) { $abbr = $v[0]; $color = $v[1]; break; } }
$totalTests = array_sum($catCounts);
$testTypes = [
    ['chapter', 'Chapter-wise tests', '#1266E3', '&#128214;'],
    ['two_chapter', 'Two-chapter tests', '#7C3AED', '&#128218;'],
    ['quarter', 'Quarter book tests', '#0F766E', '&#9684;'],
    ['half', 'Half book tests', '#C2410C', '&#9685;'],
    ['full', 'Full book tests', '#E11D63', '&#9733;'],
];
?>
<a class="back-pill" href="class.php?id=<?= (int)$subject['class_id'] ?>"><small>&larr; Back</small><b><?= e($subject['class_label']) ?> subjects</b></a>
<nav class="breadcrumb"><a href="index.php">Home</a><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><span class="here"><?= e($subject['name']) ?></span></nav>
<section class="banner" style="background:linear-gradient(120deg,#0A2A5E,<?= e($color) ?>)">
  <span class="banner-tile" style="color:<?= e($color) ?>"><?= e($abbr) ?></span>
  <div>
    <span class="eyebrow"><?= e($subject['class_label']) ?></span>
    <h1><?= e($subject['name']) ?></h1>
    <p><?= count($chapters) ?> chapters · pehle 2 free<?php if ($hasPro): ?> · Pro active hai<?php endif; ?></p>
    <?php if (!$hasPro): ?><a class="btn-white" href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro — saray chapters kholo</a><?php endif; ?>
  </div>
  <div class="banner-stats">
    <span class="glass-stat"><b><?= count($chapters) ?></b><span>Chapters</span></span>
    <span class="glass-stat"><b><?= (int)$totalTests ?></b><span>Ready tests</span></span>
    <span class="glass-stat"><b>2</b><span>Free chapters</span></span>
  </div>
</section>
<div class="tabs">
  <a class="active" href="subject.php?id=<?= (int)$subject['id'] ?>">Tests</a>
  <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a>
  <a href="pairing-scheme.php?class_id=<?= (int)$subject['class_id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>">Pairing Scheme</a>
  <a href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">MCQ Bank</a>
  <a href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">Create your own</a>
  <a href="schedule.php?class_id=<?= (int)$subject['class_id'] ?>">Schedule</a>
</div>

<div class="subject-cols">
  <div class="panel">
    <h2 class="h3">Test type chuno</h2>
    <?php foreach ($testTypes as $i => $tt): ?>
    <a class="opt-row<?= $i === 0 ? ' first' : '' ?>" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($tt[0]) ?>">
      <span class="opt-tile" style="background:<?= e($tt[2]) ?>"><?= $tt[3] ?></span>
      <span><b><?= e($tt[1]) ?></b><small><?= (int)($catCounts[$tt[0]] ?? 0) ?> ready tests<?php if (in_array($tt[0], ['quarter','half','full'], true) && !$hasPro): ?> · Pro<?php endif; ?></small></span>
      <?php if (in_array($tt[0], ['quarter','half','full'], true) && !$hasPro): ?><span class="badge lock">Pro</span><?php endif; ?>
      <span class="chev">&rsaquo;</span>
    </a>
    <?php endforeach; ?>
    <a class="opt-row" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>">
      <span class="opt-tile" style="background:#15803D">&#10003;</span>
      <span><b>MCQ Bank</b><small>Single chapter 15 · multi-chapter 30 MCQs, bubble sheet</small></span>
      <span class="chev">&rsaquo;</span>
    </a>
    <a class="opt-row" href="make-test.php?subject_id=<?= (int)$subject['id'] ?>">
      <span class="opt-tile" style="background:#9F1239">&#9998;</span>
      <span><b>Apna test banao</b><small>Chapters khud select karo, medium chuno, print karo</small></span>
      <span class="chev">&rsaquo;</span>
    </a>
  </div>
  <div class="panel">
    <h2 class="h3">Is subject mein kya milta hai</h2>
    <div class="check-row"><span class="tick">&#10003;</span><span>Har chapter mein 10 MCQs, English + Urdu</span></div>
    <div class="check-row"><span class="tick">&#10003;</span><span>Board pattern ready tests, answer key ke saath</span></div>
    <div class="check-row"><span class="tick">&#10003;</span><span>Dual / English / Urdu medium</span></div>
    <div class="check-row"><span class="tick">&#10003;</span><span>Institute ke naam/logo ke saath A4 print</span></div>
    <div class="check-row"><span class="tick">&#10003;</span><span>Syllabus division — quarter / half / full</span></div>
    <p style="margin-top:14px"><span class="badge free">2 chapters free</span> <?php if ($hasPro): ?><span class="badge pro">Pro active</span><?php else: ?><span class="badge lock">Baaki Pro</span><?php endif; ?></p>
    <p><a class="btn ghost small" href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus dekho</a>
      <a class="btn ghost small" href="pairing-scheme.php?class_id=<?= (int)$subject['class_id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>">Pairing scheme dekho</a></p>
  </div>
</div>

<div class="section-title"><h2>Chapters</h2><p>Free chapters sab ke liye open hain</p></div>
<?php if (!$chapters): ?><div class="alert">Is subject ke chapters abhi seed nahi hue. phpMyAdmin mein <b>database/update-2026-12-12.sql</b> import karo, phir sab subjects ke chapters aa jayenge.</div><?php endif; ?>
<div class="list-grid">
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
<div class="list-card">
  <div style="display:flex;gap:14px;align-items:center;min-width:0">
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
    <?php else: ?><span class="badge lock">Pro</span><?php endif; ?>
    <?php if ($open): ?>
      <span class="row">
      <a class="btn small" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=chapter&chapter_id=<?= (int)$ch['id'] ?>">View test</a>
      <a class="btn ghost small" href="mcq-bank.php?subject_id=<?= (int)$subject['id'] ?>&chapter_id=<?= (int)$ch['id'] ?>">MCQ</a>
      </span>
    <?php else: ?><a class="btn small amber" href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">&#128274; Go Pro</a><?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
