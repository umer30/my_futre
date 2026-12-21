<?php
// Ek test paper: dekho / Print (PDF) / Word. Free — koi login ya Pro shart nahi.
require_once __DIR__ . '/includes/test-papers.php';
$base = '';
$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);
$paper = ($pdo && $id && test_papers_ready($pdo)) ? test_paper_row($pdo, $id) : null;

if (!$paper) {
    http_response_code(404);
    $pageTitle = 'Test Paper';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Paper nahi mila</h1><p>Ye test paper maujood nahi hai ya hata diya gaya hai.</p>'
       . '<p><a class="btn" href="test-papers.php">Test Papers dekho</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $paper['subject_name'] . ' — ' . $paper['title'];
$backUrl = 'test-papers.php?class_id=' . (int)$paper['class_id'] . '&subject_id=' . (int)$paper['subject_id'];
$autoPrint = !empty($_GET['print']);
$hasUrdu = test_paper_has_urdu($paper);
$medium = test_paper_medium($paper, $_GET['medium'] ?? null);
$mq = $hasUrdu ? '&medium=' . $medium : '';

// Isi subject ke pichla / agla paper
$prev = $next = null;
$st = $pdo->prepare('SELECT id, title FROM test_papers WHERE subject_id = ? AND is_active = 1 ORDER BY sort_order, id');
$st->execute([(int)$paper['subject_id']]);
$all = $st->fetchAll();
foreach ($all as $i => $row) {
    if ((int)$row['id'] === (int)$paper['id']) {
        $prev = $all[$i - 1] ?? null;
        $next = $all[$i + 1] ?? null;
        break;
    }
}
$hasBrand = $user && (trim((string)($user['institute_name'] ?? '')) !== '' || !empty($user['logo_path']));

include __DIR__ . '/includes/header.php';
?>
<div class="tp-toolbar no-print">
  <a class="btn ghost" href="<?= e($backUrl) ?>">&lsaquo; <?= e($paper['subject_name']) ?> papers</a>
  <span class="tp-toolbar-actions">
    <button type="button" class="btn" data-tp-print>Print / PDF</button>
    <a class="btn ghost" href="test-paper-word.php?id=<?= (int)$paper['id'] ?><?= e($mq) ?>">Download Word</a>
  </span>
</div>
<?php if ($hasUrdu): ?>
<nav class="tp-medium no-print" aria-label="Medium">
  <span>Medium:</span>
  <?php foreach (['english' => 'English', 'urdu' => 'اردو', 'dual' => 'Dual (English + اردو)'] as $mv => $ml): ?>
  <a class="tp-medium-pill<?= $medium === $mv ? ' active' : '' ?>" href="test-paper.php?id=<?= (int)$paper['id'] ?>&amp;medium=<?= e($mv) ?>"<?= $medium === $mv ? ' aria-current="true"' : '' ?>><?= e($ml) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if (!$hasBrand): ?>
<p class="tp-brand-tip no-print"><?php if (!$user): ?><a href="login.php">Log in</a> karke <?php endif; ?><a href="institute.php">Institute profile</a> mein school ka naam aur logo add karo — paper par khud aa jayega.</p>
<?php endif; ?>

<?= test_paper_html($paper, $user, $medium) ?>

<nav class="tp-pager no-print" aria-label="Papers">
  <?php if ($prev): ?><a class="btn ghost" href="test-paper.php?id=<?= (int)$prev['id'] ?><?= e($mq) ?>">&lsaquo; <?= e(test_paper_short_title($prev)) ?></a><?php else: ?><span></span><?php endif; ?>
  <?php if ($next): ?><a class="btn ghost" href="test-paper.php?id=<?= (int)$next['id'] ?><?= e($mq) ?>"><?= e(test_paper_short_title($next)) ?> &rsaquo;</a><?php endif; ?>
</nav>
<script>
(function () {
  document.querySelectorAll('[data-tp-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });
  <?php if ($autoPrint): ?>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });<?php endif; ?>
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
