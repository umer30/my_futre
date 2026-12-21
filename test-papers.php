<?php
// Test Papers (waqax §22): class -> subject -> series (chapter / combined / half / full / term).
// Free: login ke baghair bhi dekh, print aur Word. Login + Institute profile ho to paper par apna naam/logo.
require_once __DIR__ . '/includes/test-papers.php';
$base = ''; $pageTitle = 'Test Papers 2027';
$pdo = db(); $user = current_user();

$classId = (int)($_GET['class_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);
$classes = []; $subjects = []; $papers = [];
if ($pdo && test_papers_ready($pdo)) {
    try {
        $classes = $pdo->query('SELECT c.id, c.name, c.label, COUNT(t.id) AS paper_count
            FROM classes c JOIN test_papers t ON t.class_id = c.id AND t.is_active = 1
            GROUP BY c.id ORDER BY c.sort_order, c.id')->fetchAll();
    } catch (Throwable $ex) { $classes = []; }
}
$classIds = array_map(fn($c) => (int)$c['id'], $classes);
if (!in_array($classId, $classIds, true)) $classId = $classIds[0] ?? 0;
if ($classId) {
    $st = $pdo->prepare('SELECT s.id, s.name, COUNT(t.id) AS paper_count FROM subjects s
        JOIN test_papers t ON t.subject_id = s.id AND t.is_active = 1
        WHERE s.class_id = ? GROUP BY s.id ORDER BY s.sort_order, s.id');
    $st->execute([$classId]);
    $subjects = $st->fetchAll();
}
$subjectIds = array_map(fn($s) => (int)$s['id'], $subjects);
if (!in_array($subjectId, $subjectIds, true)) $subjectId = $subjectIds[0] ?? 0;
$subjectName = '';
foreach ($subjects as $s) if ((int)$s['id'] === $subjectId) $subjectName = (string)$s['name'];
if ($subjectId) {
    $st = $pdo->prepare('SELECT id, slug, series, title, syllabus, total_marks, marks_note, time_text FROM test_papers
        WHERE subject_id = ? AND is_active = 1 ORDER BY sort_order, id');
    $st->execute([$subjectId]);
    foreach ($st->fetchAll() as $p) $papers[$p['series']][] = $p;
}
$classShort = static fn(array $c): string => ['9' => '9th Class', '10' => '10th Class', '11' => '1st Year', '12' => '2nd Year'][(string)$c['name']] ?? (string)$c['label'];
$hasBrand = $user && (trim((string)($user['institute_name'] ?? '')) !== '' || !empty($user['logo_path']));
if ($subjectName !== '') $pageTitle = $subjectName . ' Test Papers 2027';

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<div class="tp-hero">
  <h1>Test Papers 2027</h1>
  <p>Smart Syllabus 2026–27 ke mutabiq tayyar test series: chapter-wise, half book, full book aur term papers.
    Sab <b>free</b> hain — dekho, print karo ya Word file lo.</p>
  <?php if (!$user): ?>
  <p class="tp-brand-tip">Paper par apne school ka naam aur logo chahiye? <a href="login.php">Log in</a> karke <a href="institute.php">Institute profile</a> mein add karo.</p>
  <?php elseif (!$hasBrand): ?>
  <p class="tp-brand-tip">Paper par apne school ka naam aur logo lagane ke liye <a href="institute.php">Institute profile</a> mein add karo.</p>
  <?php endif; ?>
</div>

<?php if (!$classes): ?>
<div class="alert">Test papers abhi add nahi hue. Admin ke import karne ke baad yahan nazar aayenge.</div>
<?php else: ?>
<nav class="tp-tabs" aria-label="Class">
  <?php foreach ($classes as $c): ?>
  <a class="tp-tab<?= (int)$c['id'] === $classId ? ' active' : '' ?>" href="test-papers.php?class_id=<?= (int)$c['id'] ?>"<?= (int)$c['id'] === $classId ? ' aria-current="page"' : '' ?>><?= e($classShort($c)) ?></a>
  <?php endforeach; ?>
</nav>
<nav class="tp-chips" aria-label="Subject">
  <?php foreach ($subjects as $s): ?>
  <a class="tp-chip<?= (int)$s['id'] === $subjectId ? ' active' : '' ?>" href="test-papers.php?class_id=<?= $classId ?>&amp;subject_id=<?= (int)$s['id'] ?>"<?= (int)$s['id'] === $subjectId ? ' aria-current="page"' : '' ?>><?= e($s['name']) ?> <small><?= (int)$s['paper_count'] ?></small></a>
  <?php endforeach; ?>
</nav>

<?php foreach (test_paper_series() as $key => [$heading, $desc]): if (empty($papers[$key])) continue; ?>
<section class="tp-section">
  <div class="tp-section-head"><h2><?= e($heading) ?></h2><span><?= e($desc) ?> · <?= count($papers[$key]) ?> papers</span></div>
  <div class="tp-list">
    <?php foreach ($papers[$key] as $p): ?>
    <article class="tp-card">
      <div class="tp-card-main">
        <h3><a href="test-paper.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></h3>
        <?php if (trim((string)$p['syllabus']) !== ''): ?><p class="tp-card-syl"><?= e(mb_strimwidth((string)$p['syllabus'], 0, 150, '…')) ?></p><?php endif; ?>
        <p class="tp-card-meta"><span><?= (int)$p['total_marks'] ?> marks</span><?php if ($p['time_text'] !== ''): ?><span><?= e($p['time_text']) ?></span><?php endif; ?></p>
      </div>
      <div class="tp-card-actions">
        <a class="btn" href="test-paper.php?id=<?= (int)$p['id'] ?>">View</a>
        <a class="btn ghost" href="test-paper.php?id=<?= (int)$p['id'] ?>&amp;print=1">PDF</a>
        <a class="btn ghost" href="test-paper-word.php?id=<?= (int)$p['id'] ?>">Word</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php if (!$papers): ?><p>Is subject ke papers abhi nahi hain.</p><?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
