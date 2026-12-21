<?php
// Passing Tips 2027 — printable A4 sheet (browser "Save as PDF"), ek subject ka ek plan.
//   passing-tips-pdf.php?class=2nd-year&subject=computer-science&plan=weak|average|topper[&dl=1]
// Download / print sirf Pro (us class/subject ki subscription, institute ya admin): upar institute ka naam, logo, address.
// Free / guest: online preview (PaperSetter.pk mark), print par "Pro par milti hai", Download = Go Pro (Smart Syllabus PDF jaisa).
require_once __DIR__ . '/includes/passing-tips.php';
$base = '';
$pdo = db(); $user = current_user();
$year = pairing_session_year();

$class = null; $subject = null;
$classSlug = strtolower(trim(is_string($_GET['class'] ?? null) ? $_GET['class'] : ''));
$subjectSlug = strtolower(trim(is_string($_GET['subject'] ?? null) ? $_GET['subject'] : ''));
$planKey = strtolower(trim(is_string($_GET['plan'] ?? null) ? $_GET['plan'] : 'weak'));
if ($pdo) {
    foreach ($pdo->query('SELECT id, name, label FROM classes ORDER BY sort_order, id')->fetchAll() as $c) {
        if (ss_class_slug($c) === $classSlug) $class = $c;
    }
    if ($class && $subjectSlug !== '') {
        $st = $pdo->prepare('SELECT id, class_id, name, slug FROM subjects WHERE class_id = ? AND LOWER(slug) = ? LIMIT 1');
        $st->execute([(int)$class['id'], $subjectSlug]);
        $subject = $st->fetch() ?: null;
    }
}
$d = ($class && $subject) ? passing_data($pdo, $subject) : null;
if (!$d || $d['mode'] !== 'plan' || !isset(passing_plan_labels()[$planKey])) {
    http_response_code(404);
    $pageTitle = 'Passing Tips PDF — nahi mila';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Page nahi mila</h1><p>Is subject ka passing plan PDF maujood nahi.</p><p><a class="btn" href="'
        . e($class && $subject ? passing_url($class, $subject) : 'passing-tips.php') . '">Passing Tips ' . $year . ' dekho</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$classTitle = ss_class_title($class);
[$planLabel, $planSub] = passing_plan_labels()[$planKey];
$plan = passing_plans($d)[$planKey];
$info = passing_chapter_info($d);
$total = (int)$d['scheme']['total_marks'];
$pass = passing_pass_marks($total);
$m = $plan['marks'];
$isPro = has_active_subscription($user, (int)$class['id'], (int)$subject['id']);
$backUrl = passing_url($class, $subject) . '#' . $planKey;
$pageTitle = $classTitle . ' ' . $subject['name'] . ' Passing Plan (' . $planLabel . ') ' . $year . ' — PDF';
$metaDescription = $classTitle . ' ' . $subject['name'] . ' passing plan ' . $year . ' printable PDF.';
$canonicalUrl = ss_abs_url(passing_url($class, $subject));
$instName = $isPro ? (trim((string)($user['institute_name'] ?? '')) !== '' ? $user['institute_name'] : ($user['name'] ?? 'Your Institute Name')) : '';

include __DIR__ . '/includes/header.php';
?>
<div class="pv-top no-print">
  <a class="pv-back" href="<?= e($backUrl) ?>" aria-label="Wapas">&lsaquo;</a>
  <span class="pv-top-text"><b><?= e(strtoupper($classTitle)) ?> · PASSING TIPS <?= $year ?></b><small><?= e($subject['name']) ?> · <?= e($planLabel) ?> plan</small></span>
  <span class="pv-top-tag"><?= e($planLabel) ?></span>
</div>
<div class="pv-info no-print">
  <?php if ($isPro): ?>
  <span><b>Pro:</b> PDF par <?= e($instName) ?> ka naam<?= !empty($user['logo_path']) ? ' aur logo' : '' ?>, koi site mark nahi.<?= empty($user['logo_path']) ? ' <a href="dashboard.php#acc-branding" data-acc-tab="branding">Logo lagao</a>' : '' ?></span>
  <?php else: ?>
  <span><b>Preview:</b> PDF download sirf Pro par — upar aapke school / institute ka naam, logo aur address. <a href="<?= e(go_pro_url((int)$class['id'])) ?>"><b>Go Pro</b></a></span>
  <?php endif; ?>
</div>
<nav class="pt-sheet-plans no-print" aria-label="Plan">
  <?php foreach (passing_plan_labels() as $k => [$lab, , $cls]): ?>
  <a class="tp-chip<?= $k === $planKey ? ' active' : '' ?>" href="<?= e(passing_pdf_url($class, $subject, $k)) ?>"<?= $k === $planKey ? ' aria-current="page"' : '' ?>><?= e($lab) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$isPro): ?>
<div class="ss-print-lock" aria-hidden="true"><b>PaperSetter.pk</b><p>Passing plan PDF sirf Pro par download / print hoti hai — aapke school ke naam aur logo ke saath.</p></div>
<?php endif; ?>
<div class="paper pairing-paper pv-sheet ss-sheet pt-sheet<?= $isPro ? '' : ' ss-sheet-locked' ?>" id="pt-sheet">
  <?php if (!$isPro): ?><div class="pairing-watermark" aria-hidden="true">PaperSetter.pk</div><?php endif; ?>
  <div class="pairing-sheet-head">
    <?php if ($isPro && !empty($user['logo_path'])): ?>
    <span class="pairing-sheet-logo"><img src="<?= e($user['logo_path']) ?>" alt="logo"></span>
    <?php else: ?>
    <span class="pairing-sheet-logo pairing-sheet-logo-text"><?= $isPro ? 'Logo' : 'PS' ?></span>
    <?php endif; ?>
    <span class="pairing-sheet-inst">
      <?php if ($isPro): ?>
      <span class="pairing-sheet-name"><?= e($instName) ?></span>
      <?php if (!empty($user['address']) || !empty($user['phone'])): ?><small><?= e(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? ''))) ?></small><?php endif; ?>
      <?php else: ?>
      <span class="pairing-sheet-name">PaperSetter.pk</span><small>Punjab Board Test Series</small>
      <?php endif; ?>
    </span>
  </div>
  <div class="pairing-sheet-title"><?= e(strtoupper($classTitle)) ?> PASSING PLAN <?= $year ?></div>
  <p class="pairing-sheet-subject"><span>SUBJECT</span><b><?= e(strtoupper($subject['name'])) ?></b></p>
  <p class="pv-boards"><?= e($planLabel) ?> plan (<?= e($planSub) ?>) · Total <?= $total ?> · Pass <?= $pass ?> · Time <?= e(passing_time((string)$d['scheme']['duration'])) ?> · PECTAA pairing scheme <?= $year ?></p>

  <p class="pt-sheet-score"><b><?= passing_num($m['total']) ?> / <?= $total ?> marks</b> — MCQs <?= passing_num($m['mcq']) ?> · Short <?= passing_num($m['short']) ?> · Long <?= passing_num($m['long']) ?></p>
  <table class="ss-sheet-table">
    <thead><tr><th>Ch</th><th>Chapter (tayyar karo)</th><th>Is chapter se</th></tr></thead>
    <tbody>
    <?php foreach ($plan['chapters'] as $n): $ci = $info[$n]; $bits = passing_chapter_line($ci); if ($ci['topics']) $bits[] = $ci['topics'] . ((int)$ci['topics'] === 1 ? ' topic' : ' topics') . ' Smart Syllabus se bahar'; ?>
    <tr><td class="ss-sheet-no"><?= (int)$n ?></td><td class="ss-sheet-ch"><b><?= e($ci['title']) ?></b></td><td><?= e(implode(' · ', $bits)) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <h2 class="ss-sheet-sub-h">Exam mein kya karo</h2>
  <ul class="pt-sheet-lines"><?php foreach (passing_exam_lines($d, $plan) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  <h2 class="ss-sheet-sub-h">Exam ke din</h2>
  <ul class="pt-sheet-lines"><?php foreach (passing_exam_day_tips() as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  <p class="pairing-mark"><?= $isPro ? '' : 'PaperSetter.pk · ' ?><?= e($classTitle . ' ' . $subject['name']) ?> · Passing Tips <?= $year ?> · Source: PECTAA pairing scheme + Smart Syllabus (official notification hi aakhri hai)</p>
</div>

<div class="pv-bottom no-print">
  <a class="btn ghost" href="<?= e($backUrl) ?>">&lsaquo; Back</a>
  <?php if ($isPro): ?>
  <button class="btn red" type="button" id="pairing-download-open">Download PDF</button>
  <?php else: ?>
  <a class="btn red" href="<?= e(go_pro_url((int)$class['id'])) ?>">&#128274; Download PDF — Go Pro</a>
  <?php endif; ?>
</div>
<?php if ($isPro): ?>
<div class="pairing-dl-backdrop no-print" id="pairing-dl-modal" hidden>
  <div class="pairing-dl-modal" role="dialog" aria-modal="true" aria-labelledby="pairing-dl-title">
    <button class="pairing-dl-close" type="button" id="pairing-dl-close" aria-label="Band karo">&times;</button>
    <div class="pairing-dl-eyebrow">DOWNLOAD PDF</div>
    <h2 id="pairing-dl-title">Colour ya black &amp; white?</h2>
    <p class="pairing-dl-note">PDF par aapke institute ka naam aur logo aayega. Print window mein <b>Save as PDF</b> chuno.</p>
    <div class="pairing-dl-options">
      <button class="pairing-dl-option" type="button" data-print-mode="colour">
        <span class="pairing-dl-preview colour" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b>Colour</b><small>Jaisa screen par dikh raha hai</small>
      </button>
      <button class="pairing-dl-option" type="button" data-print-mode="bw">
        <span class="pairing-dl-preview bw" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
        <b>Black &amp; white</b><small>Har printer ke liye, kam ink lagegi</small>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>
<script src="assets/js/print-flow.js"></script>
<script>
(function () {
  var modal = document.getElementById('pairing-dl-modal');
  var openBtn = document.getElementById('pairing-download-open');
  if (!modal || !openBtn) return;
  var lastFocus = null;
  function open() {
    lastFocus = document.activeElement;
    if (window.TSPrint) TSPrint.markOptions(modal);
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    document.getElementById('pairing-dl-close').focus();
  }
  function close() {
    modal.hidden = true;
    document.body.style.overflow = '';
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  openBtn.addEventListener('click', open);
  document.getElementById('pairing-dl-close').addEventListener('click', close);
  modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
  document.addEventListener('keydown', function (e) { if (!modal.hidden && e.key === 'Escape') close(); });
  modal.querySelectorAll('[data-print-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-print-mode');
      if (window.TSPrint) TSPrint.remember(mode);
      close();
      var go = function () {
        document.body.classList.toggle('print-bw', mode === 'bw');
        setTimeout(function () { window.print(); }, 60);
      };
      if (window.TSPrint) TSPrint.making(go); else go();
    });
  });
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-bw'); });
  if (/[?&]dl=1(&|$)/.test(location.search)) setTimeout(open, 150);
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
