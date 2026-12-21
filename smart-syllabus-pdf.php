<?php
// Smart Syllabus 2027 — printable A4 sheet (browser "Save as PDF").
//   smart-syllabus-pdf.php?class=9th-class                  -> poori class, saare subjects
//   smart-syllabus-pdf.php?class=9th-class&subject=physics  -> ek subject
// Download / print sirf Pro (us class ki subscription / institute / admin): upar school / institute ka naam, logo
// aur address. Free = sirf online preview (PaperSetter.pk mark), print par "Pro chahiye" page, Download = Go Pro. Data: smart_syllabus table (PECTAA notifications, hamare alfaaz).
require_once __DIR__ . '/includes/smart-syllabus.php';
$base = '';
$pdo = db(); $user = current_user();
$year = pairing_session_year();

$class = null; $subjects = []; $subject = null;
$classSlug = strtolower(trim((string)($_GET['class'] ?? '')));
$subjectSlug = strtolower(trim((string)($_GET['subject'] ?? '')));
if ($pdo) {
    foreach ($pdo->query('SELECT id, name, label FROM classes ORDER BY sort_order, id')->fetchAll() as $c) {
        if (ss_class_slug($c) === $classSlug) $class = $c;
    }
    if ($class) {
        $st = $pdo->prepare('SELECT id, class_id, name, slug FROM subjects WHERE class_id = ? ORDER BY sort_order, id');
        $st->execute([(int)$class['id']]);
        $subjects = $st->fetchAll();
        if ($subjectSlug !== '') {
            foreach ($subjects as $s) if (strtolower((string)$s['slug']) === $subjectSlug) $subject = $s;
        }
    }
}
if (!$class || ($subjectSlug !== '' && !$subject)) {
    http_response_code(404);
    $pageTitle = 'Smart Syllabus PDF — nahi mila';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Page nahi mila</h1><p><a class="btn" href="smart-syllabus.php">Smart Syllabus ' . $year . ' dekho</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$classTitle = ss_class_title($class);
$list = $subject ? [$subject] : $subjects;
if (!$subject) { // class page jaisi tarteeb: Compulsory, Science, Technical, Arts/Other
    $order = array_flip(array_keys(ss_group_labels()));
    usort($list, fn($a, $b) => ($order[ss_subject_group((string)$a["slug"])] ?? 9) <=> ($order[ss_subject_group((string)$b["slug"])] ?? 9));
}
$blocks = [];
foreach ($list as $s) {
    $d = ss_subject_detail($pdo, $s, $year);
    if ($d['smart'] || $subject) $blocks[] = [$s, $d];
}
$isPro = has_active_subscription($user, (int)$class['id'], $subject ? (int)$subject['id'] : 0);
$backUrl = ss_url($class, $subject);
$heading = $subject ? $classTitle . ' ' . $subject['name'] : 'Complete ' . $classTitle;
$pageTitle = $heading . ' Smart Syllabus ' . $year . ' — PDF';
$metaDescription = $heading . ' Smart Syllabus ' . $year . ' (PECTAA ALP) printable PDF, Punjab Boards annual exam ' . $year . '.';
$canonicalUrl = ss_abs_url(ss_url($class, $subject)); // asal page wahi hai, ye uski printable shakal
$instName = $isPro ? (trim((string)($user['institute_name'] ?? '')) !== '' ? $user['institute_name'] : ($user['name'] ?? 'Your Institute Name')) : '';

include __DIR__ . '/includes/header.php';
?>
<div class="pv-top no-print">
  <a class="pv-back" href="<?= e($backUrl) ?>" aria-label="Wapas">&lsaquo;</a>
  <span class="pv-top-text"><b><?= e(strtoupper($classTitle)) ?> · SMART SYLLABUS <?= $year ?></b><small><?= $subject ? e($subject['name']) : 'Saare subjects (' . count($blocks) . ')' ?></small></span>
  <span class="pv-top-tag">PECTAA</span>
</div>
<div class="pv-info no-print">
  <?php if ($isPro): ?>
  <span><b>Pro:</b> PDF par <?= e($instName) ?> ka naam<?= !empty($user['logo_path']) ? ' aur logo' : '' ?>, koi site mark nahi.<?= empty($user['logo_path']) ? ' <a href="dashboard.php#acc-branding" data-acc-tab="branding">Logo lagao</a>' : '' ?></span>
  <?php else: ?>
  <span><b>Preview:</b> PDF download sirf Pro par — upar aapke school / institute ka naam, logo aur address. <a href="<?= e(go_pro_url((int)$class['id'])) ?>"><b>Go Pro</b></a></span>
  <?php endif; ?>
</div>

<?php if (!$isPro): ?>
<div class="ss-print-lock" aria-hidden="true"><b>PaperSetter.pk</b><p>Smart Syllabus PDF sirf Pro par download / print hoti hai — aapke school ke naam aur logo ke saath.</p></div>
<?php endif; ?>
<div class="paper pairing-paper pv-sheet ss-sheet<?= $isPro ? '' : ' ss-sheet-locked' ?>" id="ss-sheet">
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
  <div class="pairing-sheet-title"><?= e(strtoupper($classTitle)) ?> SMART SYLLABUS <?= $year ?></div>
  <?php if ($subject): ?><p class="pairing-sheet-subject"><span>SUBJECT</span><b><?= e(strtoupper($subject['name'])) ?></b></p><?php endif; ?>
  <p class="pv-boards">PECTAA ALP · For all Punjab boards (BISE) · Annual Examination <?= $year ?></p>
  <p class="ss-sheet-legend"><span class="ss-lg ss-lg-out">Poora chapter exam mein nahi</span><span class="ss-lg ss-lg-part">Kuch topics / sawal exam mein nahi</span><span class="ss-lg ss-lg-in">Baqi sab exam mein</span></p>

  <?php if (!$blocks): ?>
  <div class="pairing-note">Is class ki maloomat abhi add nahi hui.</div>
  <?php endif; ?>
  <?php foreach ($blocks as [$s, $d]): $smart = $d['smart']; ?>
  <section class="ss-sheet-sub">
    <?php if (!$subject): ?><h2 class="ss-sheet-sub-h"><?= e($s['name']) ?></h2><?php endif; ?>
    <?php if (!$smart): ?>
    <p class="ss-sheet-empty">Maloomat abhi add nahi hui.</p>
    <?php else: ?>
    <?php foreach ($smart['notes'] as $n): ?><p class="ss-sheet-noteline"><?= e($n) ?></p><?php endforeach; ?>
    <?php if (!$smart['excluded'] && !$smart['partial']): ?>
    <p class="ss-sheet-all">Koi chapter ya topic nahi nikala gaya — poora syllabus exam mein.</p>
    <?php else: ?>
    <table class="ss-sheet-table">
      <thead><tr><th>Ch</th><th>Chapter</th><th>Exam mein nahi</th></tr></thead>
      <tbody>
      <?php foreach ($d['chapters'] as $ch): $cid = (int)$ch['id'];
          $out = isset($smart['excluded'][$cid]); $part = isset($smart['partial'][$cid]);
          if (!$out && !$part) continue; $det = $smart['details'][$cid] ?? []; ?>
      <tr class="<?= $out ? 'is-out' : 'is-part' ?>">
        <td class="ss-sheet-no"><?= (int)$ch['number'] ?></td>
        <td class="ss-sheet-ch"><b><?= e($ch['title_en']) ?></b><small><?= $out ? 'Poora chapter' : 'Kuch topics' ?></small></td>
        <td><?php if ($det): ?><?= implode('<br>', array_map('e', $det)) ?><?php else: ?><?= $out ? 'Poora chapter' : '—' ?><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($d['full']): ?><p class="ss-sheet-full"><b>Poore exam mein:</b> Chapter <?= e(implode(', ', $d['full'])) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
  <p class="pairing-mark"><?= $isPro ? '' : 'PaperSetter.pk · ' ?><?= e($heading) ?> · Smart Syllabus <?= $year ?> · Source: PECTAA notification (official notification hi aakhri hai)</p>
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
    <p class="pairing-dl-note"><?php if ($isPro): ?>PDF par aapke institute ka naam aur logo aayega.<?php else: ?>Free PDF par <b>PaperSetter.pk</b> ka mark aayega. Pro par aapke institute ka naam aur logo lag jayega.<?php endif; ?> Print window mein <b>Save as PDF</b> chuno.</p>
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
  // Smart Syllabus page ke "Download PDF" se aaye (&dl=1): colour / B&W wala popup seedha khule.
  if (/[?&]dl=1(&|$)/.test(location.search)) setTimeout(open, 150);
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
