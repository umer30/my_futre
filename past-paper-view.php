<?php
require_once __DIR__ . '/includes/past-papers.php';
$base = '';
$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);

$paper = null;
if ($pdo && $id && past_papers_table_ready($pdo)) {
    try {
        $st = $pdo->prepare('SELECT p.*, c.label AS class_label, c.name AS class_name, s.name AS subject_name
            FROM past_papers p
            JOIN classes c ON c.id = p.class_id
            JOIN subjects s ON s.id = p.subject_id
            WHERE p.id = ?');
        $st->execute([$id]);
        $paper = $st->fetch() ?: null;
    } catch (Throwable $ex) { $paper = null; }
}

if (!$paper) {
    $pageTitle = 'Past Paper';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Paper nahi mila</h1><p>Ye past paper maujood nahi hai ya abhi add nahi hua.</p>'
       . '<p><a class="btn" href="past-papers.php">Past Papers dekho</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$classShort = ['9' => '9th', '10' => '10th', '11' => '1st Year', '12' => '2nd Year'][(string)$paper['class_name']] ?? (string)$paper['class_label'];
$boardLabel = trim((string)$paper['board']) !== '' ? $paper['board'] . ' Board' : 'Board';
$groupLabel = trim((string)$paper['group_name']) !== '' ? (string)$paper['group_name'] : '';
$heading = $paper['subject_name'] . ' ' . $classShort . ' · ' . $boardLabel . ' ' . (int)$paper['year']
         . ($groupLabel !== '' ? ' · ' . $groupLabel : '');
$pageTitle = $heading;

$freeLimit = past_paper_free_limit();
$freeUsed = past_paper_free_used($pdo, $user);
$freeLeft = max(0, $freeLimit - $freeUsed);
$isProClass = $user && has_active_subscription($user, (int)$paper['class_id']);
$downloadState = past_paper_download_state($pdo, $user, $paper);
$previewState = past_paper_preview_state($user, $paper);
$already = past_paper_already_downloaded($pdo, $user, (int)$paper['id']);
$isExternal = empty($paper['file_path']) && !empty($paper['external_url']);
$backUrl = 'past-papers.php?class_id=' . (int)$paper['class_id'] . '&subject_id=' . (int)$paper['subject_id'];
$instituteName = $user ? trim((string)($user['institute_name'] ?? '')) : '';

include __DIR__ . '/includes/header.php';
?>
<nav class="ppv-crumbs no-print" aria-label="Breadcrumb">
  <a class="ppv-back" href="<?= e($backUrl) ?>">&lsaquo;<span><small>Back to</small><b>Boards</b></span></a>
  <span class="ppv-crumb-links">
    <a href="index.php">Home</a> <span>/</span>
    <a href="past-papers.php">Past Papers <?= (int)$paper['year'] ?></a> <span>/</span>
    <b><?= e($paper['subject_name'] . ' ' . $classShort . ' · ' . $paper['board'] . ($groupLabel !== '' ? ' · ' . $groupLabel : '')) ?></b>
  </span>
</nav>

<h1 class="ppv-title"><?= e($heading) ?></h1>
<div class="ppv-pills">
  <span class="ppv-pill">Past paper · <?= e($boardLabel) ?> <?= (int)$paper['year'] ?><?= $groupLabel !== '' ? ' · ' . e($groupLabel) : '' ?></span>
  <span class="ppv-pill ppv-pill-green">Board paper · jaisa admin ne upload kiya</span>
  <?php if (!empty($paper['is_pro'])): ?><span class="badge lock">Pro paper</span><?php else: ?><span class="badge free">Free paper</span><?php endif; ?>
</div>

<div class="ppv-layout">
  <aside class="ppv-side">
    <section class="ppv-card">
      <h2 class="ppv-card-head">Paper ki maloomat</h2>
      <dl class="ppv-info">
        <div><dt>Class</dt><dd><?= e($paper['class_label']) ?></dd></div>
        <div><dt>Subject</dt><dd><?= e($paper['subject_name']) ?></dd></div>
        <div><dt>Board</dt><dd><?= e($boardLabel) ?> <small>(<?= e(past_paper_board_code((string)$paper['board'])) ?>)</small></dd></div>
        <div><dt>Saal</dt><dd><?= (int)$paper['year'] ?></dd></div>
        <?php if ($groupLabel !== ''): ?><div><dt>Group</dt><dd><?= e($groupLabel) ?></dd></div><?php endif; ?>
        <div><dt>Access</dt><dd><?= !empty($paper['is_pro']) ? 'Pro' : 'Free' ?></dd></div>
      </dl>
      <p class="ppv-note">Ye asal board paper ki PDF hai jo admin ne upload ki hai — is par
      medium, answer key ya bubble sheet wale option nahi lagte, paper jaisa hai waisa hi milega.</p>
    </section>

    <section class="ppv-card">
      <h2 class="ppv-card-head">Download</h2>
      <?php if ($downloadState === 'open'): ?>
      <form method="post" action="past-paper-download.php" target="_blank" style="margin:0">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
        <button class="btn red ppv-download" type="submit">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Download PDF</b><small>Save karo, print karo ya WhatsApp par bhejo</small></span>
        </button>
      </form>
      <?php elseif ($downloadState === 'login'): ?>
      <a class="btn red ppv-download" href="login.php">
        <span class="ppv-pdf-badge">PDF</span>
        <span><b>Log in karke download karo</b><small>Free account par <?= $freeLimit ?> past papers milte hain</small></span>
      </a>
      <?php elseif ($downloadState === 'limit'): ?>
      <a class="btn amber ppv-download" href="plans.php">
        <span class="ppv-pdf-badge">PDF</span>
        <span><b>Free limit poori — Go Pro</b><small>Pro par unlimited past papers</small></span>
      </a>
      <?php else: ?>
      <a class="btn amber ppv-download" href="plans.php">
        <span class="ppv-pdf-badge">PDF</span>
        <span><b>Ye Pro paper hai — Go Pro</b><small>Is class ki subscription par khulega</small></span>
      </a>
      <?php endif; ?>

      <div class="ppv-limit">
        <?php if (!$user): ?>
          <b>Free account:</b> <?= $freeLimit ?> past papers PDF mein.
          <a href="plans.php"><b>Go Pro</b></a> par unlimited past papers.
        <?php elseif ($isProClass): ?>
          <b>Pro active hai</b> is class ke liye — past papers <b>unlimited</b> download karo.
        <?php elseif ($already): ?>
          Ye paper pehle download ho chuka hai — dobara download free limit nahi khaata.
          Free limit: <b><?= $freeUsed ?>/<?= $freeLimit ?></b> istemal, <b><?= $freeLeft ?></b> baqi.
        <?php else: ?>
          <b>Free account:</b> <?= $freeLimit ?> past papers mein se <b><?= $freeUsed ?></b> istemal ho gaye,
          <b><?= $freeLeft ?></b> baqi hain. Paper <b>dekhna</b> (preview) limit nahi khaata, sirf download gina jata hai.
          <a href="plans.php"><b>Go Pro</b></a> par unlimited.
        <?php endif; ?>
      </div>
    </section>

    <section class="ppv-card">
      <h2 class="ppv-card-head">Institute ka naam</h2>
      <p class="ppv-note" style="margin-top:0">Past paper ki PDF par institute ka naam/logo
      <b>nahi</b> lagta — ye board ki asal PDF hai.
      <?php if ($instituteName !== ''): ?>Apne naam walay papers ke liye
      <a href="ready-tests.php">Ready Tests</a> aur <a href="make-test.php">Make Test</a> mein
      <b><?= e($instituteName) ?></b> ka naam khud aa jata hai.
      <?php else: ?>Apne naam walay papers ke liye <a href="ready-tests.php">Ready Tests</a>
      aur <a href="make-test.php">Make Test</a> dekho, wahan institute ka naam lag jata hai.<?php endif; ?></p>
    </section>
  </aside>

  <section class="ppv-preview">
    <div class="ppv-toolbar">
      <span class="ppv-pages"><span class="ppv-dot"></span> PDF preview</span>
      <span class="ppv-tools">
        <button type="button" class="ppv-zoom-btn" id="ppv-zoom-out" aria-label="Zoom kam karo">&minus;</button>
        <span id="ppv-zoom-label">100%</span>
        <button type="button" class="ppv-zoom-btn" id="ppv-zoom-in" aria-label="Zoom zyada karo">+</button>
        <?php if ($downloadState === 'open'): ?>
        <form method="post" action="past-paper-download.php" target="_blank" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <button class="btn red small" type="submit">Download PDF</button>
        </form>
        <?php elseif ($downloadState === 'login'): ?>
        <a class="btn red small" href="login.php">Download PDF</a>
        <?php else: ?>
        <a class="btn amber small" href="plans.php">Download PDF — Go Pro</a>
        <?php endif; ?>
      </span>
    </div>

    <div class="ppv-stage" id="ppv-stage">
      <?php if ($previewState === 'open'): ?>
      <div class="ppv-frame-wrap" id="ppv-frame-wrap">
        <iframe id="ppv-frame" title="<?= e($heading) ?> — PDF preview" hidden></iframe>
        <div class="ppv-hidden" id="ppv-hidden">
          <div class="ppv-fake-paper" aria-hidden="true">
            <i class="ppv-fake-head"></i><i></i><i></i><i class="short"></i>
            <i></i><i></i><i class="short"></i><i></i><i></i><i class="short"></i>
          </div>
          <button type="button" class="ppv-tap" id="ppv-tap">Paper chhupa hai · Dekhne ke liye tap karo</button>
        </div>
      </div>
      <?php if ($isExternal): ?>
      <p class="ppv-note">Ye paper external link par hai — preview na khule to
      <b>Download PDF</b> button se asal paper khul jayega.</p>
      <?php endif; ?>
      <?php elseif ($previewState === 'login'): ?>
      <div class="ppv-locked">
        <div class="ppv-fake-paper" aria-hidden="true">
          <i class="ppv-fake-head"></i><i></i><i></i><i class="short"></i><i></i><i></i><i class="short"></i>
        </div>
        <div class="ppv-locked-box">
          <b>Paper dekhne ke liye log in karo</b>
          <span>Free account par <?= $freeLimit ?> past papers download milte hain, preview limit nahi khaata.</span>
          <a class="btn" href="login.php">Log in karo</a>
        </div>
      </div>
      <?php else: ?>
      <div class="ppv-locked">
        <div class="ppv-fake-paper" aria-hidden="true">
          <i class="ppv-fake-head"></i><i></i><i></i><i class="short"></i><i></i><i></i><i class="short"></i>
        </div>
        <div class="ppv-locked-box">
          <b>Ye Pro paper hai</b>
          <span>Is class ki subscription lo, phir paper preview aur download dono khul jayenge.</span>
          <a class="btn amber" href="plans.php">Go Pro</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
(function () {
  var zoom = 100;
  var label = document.getElementById('ppv-zoom-label');
  var wrap = document.getElementById('ppv-frame-wrap');
  function applyZoom() {
    label.textContent = zoom + '%';
    if (wrap) wrap.style.width = zoom + '%';
  }
  document.getElementById('ppv-zoom-in').addEventListener('click', function () {
    zoom = Math.min(200, zoom + 25); applyZoom();
  });
  document.getElementById('ppv-zoom-out').addEventListener('click', function () {
    zoom = Math.max(50, zoom - 25); applyZoom();
  });
  var tap = document.getElementById('ppv-tap');
  if (tap) {
    tap.addEventListener('click', function () {
      var frame = document.getElementById('ppv-frame');
      // PDF sirf tap ke baad load hota hai — preview free limit nahi khaata.
      frame.src = 'past-paper-preview.php?id=<?= (int)$paper['id'] ?>';
      frame.hidden = false;
      document.getElementById('ppv-hidden').hidden = true;
    });
  }
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
