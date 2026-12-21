<?php
// Passing Tips 2027 — public, free, login nahi (PASSING-TIPS-MODULE.md). Smart Syllabus jaisa flow, apna text.
//   passing-tips.php                                  -> class chuno
//   passing-tips.php?class=2nd-year                   -> subjects (total marks + "N chapters se pass" / "Exam tips")
//   passing-tips.php?class=2nd-year&subject=physics   -> stats, Weak / Average / Topper plan, marks table, tips
// Data: pairing_schemes + passing_groups / passing_items (seed) + chapters + smart_syllabus. PDF: passing-tips-pdf.php (Pro).
require_once __DIR__ . '/includes/passing-tips.php';
$base = '';
$pdo = db(); $user = current_user();
$year = pairing_session_year();

$classes = [];
if ($pdo) {
    try {
        $classes = $pdo->query('SELECT c.id, c.name, c.label, c.sort_order, (SELECT COUNT(*) FROM subjects s WHERE s.class_id = c.id) AS subject_count
            FROM classes c ORDER BY c.sort_order, c.id')->fetchAll();
    } catch (Throwable $ex) { $classes = []; }
}
$classSlug = strtolower(trim(is_string($_GET['class'] ?? null) ? $_GET['class'] : ''));
$subjectSlug = strtolower(trim(is_string($_GET['subject'] ?? null) ? $_GET['subject'] : ''));
$class = null;
foreach ($classes as $c) if (ss_class_slug($c) === $classSlug) $class = $c;
$subjects = []; $subject = null;
if ($class) {
    $st = $pdo->prepare('SELECT id, class_id, name, slug, sort_order FROM subjects WHERE class_id = ? ORDER BY sort_order, id');
    $st->execute([(int)$class['id']]);
    $subjects = $st->fetchAll();
    foreach ($subjects as $s) if (strtolower((string)$s['slug']) === $subjectSlug) $subject = $s;
}
$notFound = ($classSlug !== '' && !$class) || ($class && $subjectSlug !== '' && !$subject);

if ($notFound) {
    http_response_code(404);
    $pageTitle = 'Passing Tips — page nahi mila';
} elseif ($subject) {
    $classTitle = ss_class_title($class);
    $pageTitle = $classTitle . ' ' . $subject['name'] . ' Passing Tips ' . $year . ' — kam chapters, pass marks';
    $metaDescription = $classTitle . ' ' . $subject['name'] . ' passing tips ' . $year . ': kaun se chapters parh kar pass ho sakte ho — Weak, Average aur Topper plan, PECTAA pairing scheme ' . $year . ' ke mutabiq.';
    $canonicalUrl = ss_abs_url(passing_url($class, $subject));
} elseif ($class) {
    $classTitle = ss_class_title($class);
    $pageTitle = $classTitle . ' Passing Tips ' . $year . ' — All Subjects';
    $metaDescription = $classTitle . ' passing tips ' . $year . ': har subject ke liye kam se kam chapters ka plan, pairing scheme ' . $year . ' ke mutabiq. Free.';
    $canonicalUrl = ss_abs_url(passing_url($class));
} else {
    $pageTitle = 'Passing Tips ' . $year . ' — 9th, 10th, 1st Year, 2nd Year';
    $metaDescription = 'Passing Tips ' . $year . ' Punjab Boards: har subject ke liye kaun se chapters parh kar pass hona hai — Weak, Average aur Topper plan, PECTAA pairing scheme ke mutabiq. Free.';
    $canonicalUrl = ss_abs_url(passing_url());
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
$chev = '<svg class="ico-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

<?php if ($notFound): ?>
<h1>Page nahi mila</h1>
<p>Ye class ya subject Passing Tips mein maujood nahi.</p>
<p><a class="btn" href="passing-tips.php">Passing Tips <?= $year ?> dekho</a></p>

<?php elseif (!$class): // ===================== 1. Class chuno ===================== ?>
<div class="ss-hero">
  <p class="eyebrow">Passing Tips <?= $year ?> · Punjab Boards</p>
  <h1>Kam waqt, pass ka pakka plan</h1>
  <p>Har subject ke liye hisaab: kaun se chapters parh kar kitne marks pakke hain — sirf pass, achhe marks ya poore marks. PECTAA pairing scheme <?= $year ?> aur Smart Syllabus ke mutabiq. Free, sign up ki zaroorat nahi.</p>
</div>
<div class="cp-grid ss-classes">
  <?php foreach ($classes as $c): [$cc, $num, $sup] = ss_class_style($c); ?>
  <a class="cp-item <?= e($cc) ?>" href="<?= e(passing_url($c)) ?>">
    <span class="class-tile"><?= e($num) ?><sup><?= e($sup) ?></sup></span>
    <span class="cp-text"><b><?= e(ss_class_title($c)) ?></b><small><?= (int)$c['subject_count'] ?> subjects</small></span>
    <?= $chev ?>
  </a>
  <?php endforeach; ?>
</div>
<section class="pt-how" aria-labelledby="pt-how-h">
  <h2 id="pt-how-h">Plan kaise banta hai</h2>
  <p>Board ki pairing scheme batati hai ke har sawal kis chapter se aayega. Hum har chapter ke MCQs, short aur long sawal jod kar dekhte hain ke kam se kam kaun se chapters se pass marks (33%) aur thora safety margin pakka ho jata hai. Smart Syllabus se nikale gaye chapters plan mein shamil nahi hote.</p>
  <ol class="pt-steps">
    <li><b>Class aur subject chuno</b><span>Har subject ke total aur pass marks saamne.</span></li>
    <li><b>Apna plan chuno</b><span>Weak (sirf pass), Average (achhe marks) ya Topper (poore marks).</span></li>
    <li><b>Wohi chapters tayyar karo</b><span>Exam mein kaun se sawal karne hain, woh bhi likha hai.</span></li>
  </ol>
</section>

<?php elseif (!$subject): // ===================== 2. Subject chuno ===================== ?>
<?php $groups = [];
    foreach ($subjects as $s) $groups[ss_subject_group((string)$s['slug'])][] = $s;
    $groupOrder = array_values(array_filter(array_keys(ss_group_labels()), fn($g) => !empty($groups[$g])));
    [$cc] = ss_class_style($class); ?>
<nav class="breadcrumb"><a href="passing-tips.php">Passing Tips</a><span class="sep">/</span><span class="here"><?= e($classTitle) ?></span></nav>
<div class="ss-hero <?= e($cc) ?>">
  <p class="eyebrow">Passing Tips <?= $year ?></p>
  <h1><?= e($classTitle) ?></h1>
  <p>Subject chuno — us ka pass hone ka plan khulega: kaun se chapters, kitne marks, exam mein kya karna hai.</p>
</div>
<?php foreach ($groupOrder as $g): ?>
<section class="ss-group" aria-labelledby="pt-grp-<?= e($g) ?>">
  <div class="tp-section-head"><h2 id="pt-grp-<?= e($g) ?>"><?= e(ss_group_labels()[$g]) ?></h2><span><?= count($groups[$g]) ?> subjects</span></div>
  <div class="ss-subjects">
    <?php foreach ($groups[$g] as $s): [$tot, $line] = passing_subject_line($pdo, $s); ?>
    <a class="ss-subject<?= $tot ? '' : ' is-pending' ?>" href="<?= e(passing_url($class, $s)) ?>">
      <span class="ss-abbr"><?= e(ss_subject_abbr((string)$s['name'])) ?></span>
      <span class="ss-subject-text"><b><?= e($s['name']) ?></b><small><?= $tot ? $tot . ' marks · ' : '' ?><?= e($line) ?></small></span>
      <?= $chev ?>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<?php else: // ===================== 3. Subject plan ===================== ?>
<?php
    $d = passing_data($pdo, $subject);
    $scheme = $d['scheme'];
    $total = (int)($scheme['total_marks'] ?? 0);
    $pass = passing_pass_marks($total);
    $plans = $d['mode'] === 'plan' ? passing_plans($d) : [];
    $info = $d['mode'] === 'plan' ? passing_chapter_info($d) : [];
    $topicsOut = array_sum($d['topics']);
    $isPro = has_active_subscription($user, (int)$class['id'], (int)$subject['id']);
    $shareUrl = ss_abs_url(passing_url($class, $subject));
    $ssUrl = ss_url($class, $subject);
    $hasTestPapers = false;
    try {
        $tq = $pdo->prepare('SELECT COUNT(*) FROM test_papers WHERE subject_id = ? AND is_active = 1');
        $tq->execute([(int)$subject['id']]);
        $hasTestPapers = (int)$tq->fetchColumn() > 0;
    } catch (Throwable $ex) { $hasTestPapers = false; }
    [$cc] = ss_class_style($class);
    $shortLabels = [];
    foreach ($d['groups'] as $g) if ($g['kind'] === 'short') $shortLabels[] = $g['q_label'];
?>
<nav class="breadcrumb"><a href="passing-tips.php">Passing Tips</a><span class="sep">/</span><a href="<?= e(passing_url($class)) ?>"><?= e($classTitle) ?></a><span class="sep">/</span><span class="here"><?= e($subject['name']) ?></span></nav>
<div class="ss-hero ss-hero-subject <?= e($cc) ?>">
  <span class="ss-abbr ss-abbr-lg" aria-hidden="true"><?= e(ss_subject_abbr((string)$subject['name'])) ?></span>
  <div>
    <p class="eyebrow">Passing Tips <?= $year ?> · <?= e($classTitle) ?></p>
    <h1><?= e($subject['name']) ?> — Pass hone ka plan</h1>
    <p><?= $d['mode'] === 'plan' ? 'Pairing scheme ' . $year . ' ke hisaab se: kam se kam chapters, pakke marks.' : 'Paper ka naqsha aur exam ki tayyari ke tips.' ?></p>
  </div>
</div>

<?php if ($scheme): ?>
<div class="pt-stats">
  <div class="pt-stat"><small>Total marks</small><b><?= $total ?></b></div>
  <div class="pt-stat"><small>Pass marks</small><b><?= $pass ?></b></div>
  <div class="pt-stat"><small>Time</small><b><?= e(passing_time((string)$scheme['duration'])) ?></b></div>
  <div class="pt-stat"><small>MCQs</small><b><?= (int)$scheme['mcq_count'] ?></b><?php if ($topicsOut > 0): ?><span><a href="<?= e($ssUrl) ?>"><?= $topicsOut ?> <?= $topicsOut === 1 ? 'topic' : 'topics' ?> Smart Syllabus se bahar</a></span><?php endif; ?></div>
</div>
<?php endif; ?>

<?php if ($d['mode'] === 'plan'): ?>
<div class="pt-tabs" role="tablist" aria-label="Plan chuno" data-pt-tabs hidden>
  <?php foreach (passing_plan_labels() as $k => [$lab, $sub, $cls]): ?>
  <button type="button" class="pt-tab <?= e($cls) ?>" role="tab" id="pt-tab-<?= e($k) ?>" aria-controls="<?= e($k) ?>" aria-selected="<?= $k === 'weak' ? 'true' : 'false' ?>" tabindex="<?= $k === 'weak' ? '0' : '-1' ?>" data-pt-tab="<?= e($k) ?>"><b><?= e($lab) ?></b><small><?= e($sub) ?></small></button>
  <?php endforeach; ?>
</div>
<?php foreach ($plans as $k => $p): [$lab, $sub, $cls] = passing_plan_labels()[$k]; $m = $p['marks'];
    $fill = $total > 0 ? min(100, $m['total'] / $total * 100) : 0; $passPct = $total > 0 ? $pass / $total * 100 : 0; ?>
<section class="pt-panel <?= e($cls) ?>" id="<?= e($k) ?>" role="tabpanel" aria-labelledby="pt-tab-<?= e($k) ?>" data-pt-panel="<?= e($k) ?>">
  <h2 class="pt-panel-h"><?= e($lab) ?> plan <small>— <?= e($sub) ?></small></h2>
  <div class="pt-score">
    <p class="pt-big"><b><?= passing_num($m['total']) ?></b> / <?= $total ?> marks <small>Pass <?= $pass ?></small></p>
    <div class="pt-bar" role="img" aria-label="<?= passing_num($m['total']) ?> / <?= $total ?> marks, pass line <?= $pass ?>" style="--pt-fill:<?= round($fill, 2) ?>%;--pt-pass:<?= round($passPct, 2) ?>%"><span class="pt-bar-fill"></span><span class="pt-bar-pass"></span></div>
    <p class="pt-split">MCQs <b><?= passing_num($m['mcq']) ?></b> · Short <b><?= passing_num($m['short']) ?></b> · Long <b><?= passing_num($m['long']) ?></b></p>
  </div>
  <?php if ($p['fallback']): ?><p class="pt-note">Is subject mein <?= $k === 'weak' ? 'pass + safety' : 'achhe marks' ?> ka target kam chapters se pura nahi hota — poora syllabus tayyar karo.</p><?php endif; ?>
  <h3>Ye <?= count($p['chapters']) ?> chapters tayyar karo</h3>
  <ol class="pt-chs">
    <?php foreach ($p['chapters'] as $n): $ci = $info[$n]; $bits = passing_chapter_line($ci); ?>
    <li class="pt-ch"><span class="pt-ch-no"><?= (int)$n ?></span><span class="pt-ch-text"><b><?= e($ci['title']) ?></b><small><?= e(implode(' · ', $bits)) ?><?php if ($ci['topics']): ?><?= $bits ? ' · ' : '' ?><a href="<?= e($ssUrl) ?>"><?= (int)$ci['topics'] ?> <?= (int)$ci['topics'] === 1 ? 'topic' : 'topics' ?> bahar</a><?php endif; ?></small></span></li>
    <?php endforeach; ?>
  </ol>
  <h3>Exam mein kya karo</h3>
  <ul class="pt-lines"><?php foreach (passing_exam_lines($d, $p) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  <?php if ($k === 'weak'): ?><p class="pt-note">Ye kam se kam plan hai — waqt ho to ek do chapter aur kar lo.</p><?php endif; ?>
  <div class="pt-pdf no-print">
    <?php if ($isPro): ?>
    <a class="btn red" href="<?= e(passing_pdf_url($class, $subject, $k) . '&dl=1') ?>">Download PDF</a>
    <?php else: ?>
    <a class="btn red" href="<?= e(go_pro_url((int)$class['id'])) ?>">&#128274; Download PDF — Go Pro</a>
    <?php endif; ?>
    <a class="btn ghost" href="<?= e(passing_pdf_url($class, $subject, $k)) ?>">View sheet</a>
  </div>
</section>
<?php endforeach; ?>

<section class="pt-marks" aria-labelledby="pt-marks-h">
  <h2 id="pt-marks-h">Marks kahan se aate hain</h2>
  <div class="pt-table-wrap" tabindex="0" role="region" aria-label="Chapter-wise marks table">
  <table class="pt-table">
    <thead><tr><th>Ch</th><th>Chapter</th><th>MCQ</th><th>Short<?= $shortLabels ? ' <small>(' . e(implode(' / ', $shortLabels)) . ')</small>' : '' ?></th><th>Long</th><th>Smart Syllabus</th></tr></thead>
    <tbody>
    <?php foreach ($info as $n => $ci): ?>
    <tr<?= $ci['out'] ? ' class="is-out"' : '' ?>>
      <td><?= (int)$n ?></td>
      <td><?= e($ci['title']) ?></td>
      <td><?= $ci['mcq'] ?: '—' ?></td>
      <td><?= $ci['short'] ? e(implode(' · ', array_map(fn($l, $c) => $c . ' (' . $l . ')', array_keys($ci['short']), $ci['short']))) : '—' ?></td>
      <td><?= $ci['long'] ? e(implode(', ', $ci['long'])) : '—' ?></td>
      <td><?= $ci['out'] ? '<span class="badge smart-out">Poora bahar</span>' : ($ci['topics'] ? '<span class="badge smart-part">Kuch topics bahar</span>' : '') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<?php elseif ($d['mode'] === 'tips'): ?>
<section class="pt-paper" aria-labelledby="pt-paper-h">
  <h2 id="pt-paper-h">Paper ka naqsha</h2>
  <p class="hint">Is subject mein chapter-wise plan nahi banta (sawal abwab / hisson se aate hain) — pairing scheme <?= $year ?> ka naqsha:</p>
  <?php pairing_render_viewer_rows($scheme); ?>
</section>
<section class="pt-tips" aria-labelledby="pt-stips-h">
  <h2 id="pt-stips-h">Is subject ki tayyari</h2>
  <ul class="pt-lines"><?php foreach (passing_subject_tips((string)$subject['slug']) as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
</section>

<?php else: ?>
<div class="empty-state"><h3>Is subject ki pairing scheme abhi add nahi hui</h3><p>Jaise hi PECTAA ki pairing scheme aayegi, yahan chapter-wise plan aa jayega. Tab tak neeche ke tips dekho.</p></div>
<?php endif; ?>

<section class="pt-tips" aria-labelledby="pt-tips-h">
  <h2 id="pt-tips-h">Exam ke din</h2>
  <ul class="pt-lines"><?php foreach (passing_exam_day_tips() as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
</section>

<div class="no-print"><?= ss_share_html($shareUrl, $classTitle . ' ' . $subject['name'] . ' passing tips ' . $year . ':') ?></div>

<div class="ss-related no-print">
  <a class="ss-rel" href="<?= e($ssUrl) ?>"><span class="ss-rel-ic t-blue" aria-hidden="true">&#9986;&#65039;</span><span><b><?= e($subject['name']) ?> Smart Syllabus <?= $year ?></b><small>Exam se nikale gaye chapters aur topics</small></span><?= $chev ?></a>
  <a class="ss-rel" href="pairing-scheme.php?class_id=<?= (int)$class['id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-violet" aria-hidden="true">&#128202;</span><span><b><?= e($classTitle . ' ' . $subject['name']) ?> Pairing Scheme</b><small>Poora paper pattern</small></span><?= $chev ?></a>
  <?php if ($hasTestPapers): ?>
  <a class="ss-rel" href="test-papers.php?class_id=<?= (int)$class['id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-emerald" aria-hidden="true">&#128221;</span><span><b><?= e($subject['name']) ?> Test Papers <?= $year ?></b><small>Chapter-wise practice — free</small></span><?= $chev ?></a>
  <?php endif; ?>
  <a class="ss-rel ss-rel-cta" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-blue" aria-hidden="true">&#128214;</span><span><b>Plan ke chapters ke ready tests</b><small>Institute ke naam aur logo ke saath print karo</small></span><?= $chev ?></a>
  <a class="ss-rel" href="<?= e(passing_url($class)) ?>"><span class="ss-rel-ic t-amber" aria-hidden="true">&#128218;</span><span><b><?= e($classTitle) ?> ke baqi subjects</b><small>Har subject ka passing plan</small></span><?= $chev ?></a>
</div>
<p class="mp-source">Source: PECTAA pairing scheme <?= $year ?> + Smart Syllabus. Official notification hi aakhri hai — ye sirf andaza hai, paper ki guarantee nahi.</p>
<?php endif; ?>

<script>
(function () {
  var main = document.querySelector('main') || document;
  // Share: copy link, phone par native share (Smart Syllabus jaisa)
  main.querySelectorAll('[data-ss-share]').forEach(function (box) {
    var url = box.getAttribute('data-url'), text = box.getAttribute('data-text');
    var nat = box.querySelector('[data-ss-native]');
    if (nat && navigator.share) {
      nat.hidden = false;
      nat.addEventListener('click', function () { navigator.share({ title: document.title, text: text, url: url }).catch(function () {}); });
    }
    var copy = box.querySelector('[data-ss-copy]'), done = box.querySelector('[data-ss-copied]');
    if (copy) copy.addEventListener('click', function () {
      var ok = function () { if (done) { done.hidden = false; setTimeout(function () { done.hidden = true; }, 1800); } };
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(ok, function () {});
    });
  });
  // Plan tabs: bina JS teeno upar-neeche; JS ho to tabs, #weak / #average / #topper URL mein
  var bar = main.querySelector('[data-pt-tabs]');
  if (!bar) return;
  var tabs = Array.prototype.slice.call(bar.querySelectorAll('[data-pt-tab]'));
  var panels = Array.prototype.slice.call(main.querySelectorAll('[data-pt-panel]'));
  function show(key, focus, push) {
    tabs.forEach(function (t) {
      var on = t.getAttribute('data-pt-tab') === key;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
    });
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-pt-panel') !== key; });
    if (push && history.replaceState) history.replaceState(history.state, '', '#' + key);
  }
  bar.hidden = false;
  main.classList.add('pt-js');
  var keys = tabs.map(function (t) { return t.getAttribute('data-pt-tab'); });
  var start = location.hash.slice(1);
  show(keys.indexOf(start) !== -1 ? start : 'weak', false, false);
  tabs.forEach(function (t, i) {
    t.addEventListener('click', function () { show(keys[i], false, true); });
    t.addEventListener('keydown', function (e) {
      var j = e.key === 'ArrowRight' ? (i + 1) % tabs.length : e.key === 'ArrowLeft' ? (i - 1 + tabs.length) % tabs.length : e.key === 'Home' ? 0 : e.key === 'End' ? tabs.length - 1 : -1;
      if (j < 0) return;
      e.preventDefault();
      show(keys[j], true, true);
    });
  });
  window.addEventListener('hashchange', function () { var h = location.hash.slice(1); if (keys.indexOf(h) !== -1) show(h, false, false); });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
