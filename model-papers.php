<?php
// Model Papers 2027 (official PECTAA) — public, free, login / Pro gate nahi.
//   model-papers.php                  -> 4 class cards (asal PDF count folder scan se)
//   model-papers.php?class=9th-class  -> us class ke subjects: View PDF (naya tab) + Download
// Folder-driven: uploads/Model-Paper-2027/<Class>/*.pdf — koi DB table / SQL nahi.
// Nayi PDF folder mein daalo to khud list mein aa jati hai. PDF model-paper-file.php se milti hai.
require_once __DIR__ . '/includes/model-papers.php';
$base = '';
$user = current_user();
$classes = mp_classes();
$slug = strtolower(trim(is_string($_GET['class'] ?? null) ? $_GET['class'] : ''));
$notFound = $slug !== '' && !isset($classes[$slug]);
$class = (!$notFound && $slug !== '') ? $classes[$slug] : null;
$files = $class ? mp_files($slug) : [];

if ($notFound) {
    http_response_code(404); // ghalat class: asal 404, soft 200 nahi
    $pageTitle = 'Model Papers 2027 — page nahi mila';
} elseif ($class) {
    $pageTitle = $class['title'] . ' Model Papers 2027 — All Subjects';
    $metaDescription = $class['title'] . ' Model Papers 2027: Punjab Boards annual exam 2027 ke liye PECTAA ke official model papers — '
        . count($files) . ' subjects, PDF free dekho aur download karo.';
} else {
    $pageTitle = 'Model Papers 2027 — 9th, 10th, 1st Year, 2nd Year';
    $metaDescription = 'Model Papers 2027 (PECTAA) Punjab Boards: 9th, 10th, 1st Year aur 2nd Year ke har subject ka official model paper, PDF free.';
}

include __DIR__ . '/includes/header.php';
$chev = '<svg class="ico-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

<?php if ($notFound): ?>
<h1>Page nahi mila</h1>
<p>Ye class Model Papers mein maujood nahi.</p>
<p><a class="btn" href="<?= e($base . mp_url()) ?>">Model Papers 2027 dekho</a></p>

<?php elseif (!$class): // ===================== 1. Class chuno ===================== ?>
<div class="ss-hero">
  <p class="eyebrow">Punjab Boards · Annual Examination 2027</p>
  <h1>Model Papers 2027</h1>
  <p>Ye PECTAA ke official model papers hain — Punjab Boards ke annual exam 2027 ka pattern. Class chuno, phir har subject ka paper online dekho ya download karo. Free, sign up ki zaroorat nahi.</p>
</div>
<div class="cp-grid ss-classes">
  <?php foreach ($classes as $s => $c): [$cc, $num, $sup] = $c['style']; $n = count(mp_files($s)); ?>
  <a class="cp-item <?= e($cc) ?>" href="<?= e($base . mp_url($s)) ?>">
    <span class="class-tile"><?= e($num) ?><sup><?= e($sup) ?></sup></span>
    <span class="cp-text"><b><?= e($c['title']) ?></b><small><?= e($c['sub']) ?></small><small><?= $n ? $n . ' model papers' : 'Jald aa rahe hain' ?></small></span>
    <?= $chev ?>
  </a>
  <?php endforeach; ?>
</div>
<p class="mp-source">Papers PECTAA (Punjab Education, Curriculum, Training and Assessment Authority) ne jaari kiye hain — jaise jaari hue, waise hi. Exam se nikale gaye topics ke liye <a href="<?= e($base) ?>smart-syllabus.php">Smart Syllabus 2027</a> dekho.</p>

<?php else: // ===================== 2. Class ke subjects ===================== ?>
<?php [$cc] = $class['style'];
    $groups = [];
    foreach ($files as $f) $groups[$f['group']][] = $f; ?>
<nav class="breadcrumb"><a href="<?= e($base . mp_url()) ?>">Model Papers</a><span class="sep">/</span><span class="here"><?= e($class['title']) ?></span></nav>
<div class="ss-hero <?= e($cc) ?>">
  <p class="eyebrow">Model Papers 2027 · PECTAA</p>
  <h1><?= e($class['title']) ?> Model Papers</h1>
  <p>Har subject ka official model paper. <b>View PDF</b> naye tab mein khulta hai, <b>Download</b> se file phone ya computer mein save hoti hai.</p>
</div>
<nav class="tp-tabs" aria-label="Class">
  <?php foreach ($classes as $s => $c): ?>
  <a class="tp-tab<?= $s === $slug ? ' active' : '' ?>" href="<?= e($base . mp_url($s)) ?>"<?= $s === $slug ? ' aria-current="page"' : '' ?>><?= e($c['title']) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$files): ?>
<div class="alert">Is class ke model papers jald aa rahe hain. Baaki classes upar se dekho.</div>
<?php else: ?>
<div class="mp-tools">
  <label class="mp-search-label" for="mp-q">Subject dhoondo</label>
  <input id="mp-q" class="mp-search" type="search" placeholder="Maslan: Physics, Urdu, ICT" autocomplete="off" data-mp-search>
  <span class="mp-count"><?= count($files) ?> subjects · PDF</span>
</div>
<p class="mp-empty" data-mp-empty hidden>Is naam ka koi subject nahi mila.</p>
<?php foreach (mp_group_labels() as $g => $label): if (empty($groups[$g])) continue; ?>
<section class="ss-group mp-group" data-mp-group aria-labelledby="mp-h-<?= e($g) ?>">
  <div class="tp-section-head"><h2 id="mp-h-<?= e($g) ?>"><?= e($label) ?></h2><span><?= count($groups[$g]) ?> subjects</span></div>
  <div class="mp-list">
    <?php foreach ($groups[$g] as $f): ?>
    <article class="tp-card mp-card" data-mp-name="<?= e(strtolower($f['title'] . ' ' . $f['file'])) ?>">
      <div class="mp-card-main">
        <span class="ss-abbr" aria-hidden="true"><?= e(mp_abbr($f['title'])) ?></span>
        <div><h3><?= e($f['title']) ?></h3><p class="tp-card-meta"><span>PDF</span><span><?= e($f['size']) ?></span></p></div>
      </div>
      <div class="tp-card-actions">
        <a class="btn" href="<?= e($base . mp_file_url($slug, $f['file'])) ?>" target="_blank" rel="noopener" aria-label="<?= e($f['title']) ?> model paper naye tab mein dekho">View PDF</a>
        <a class="btn ghost" href="<?= e($base . mp_file_url($slug, $f['file'], true)) ?>" download="<?= e(mp_download_name($slug, $f['file'])) ?>" aria-label="<?= e($f['title']) ?> model paper download karo">Download</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<script>
(function () {
  var q = document.getElementById('mp-q');
  if (!q) return;
  var cards = Array.prototype.slice.call(document.querySelectorAll('[data-mp-name]'));
  var groups = Array.prototype.slice.call(document.querySelectorAll('[data-mp-group]'));
  var empty = document.querySelector('[data-mp-empty]');
  function run() {
    var v = q.value.trim().toLowerCase(), shown = 0;
    cards.forEach(function (c) { var ok = !v || c.getAttribute('data-mp-name').indexOf(v) !== -1; c.hidden = !ok; if (ok) shown++; });
    groups.forEach(function (g) { g.hidden = !g.querySelector('[data-mp-name]:not([hidden])'); });
    if (empty) empty.hidden = shown > 0;
  }
  q.addEventListener('input', run);
  if (q.value) run();
})();
</script>
<?php endif; ?>
<p class="mp-source">Source: PECTAA official model papers (annual exam 2027) — koi tabdeeli nahi ki gayi. Nikale gaye topics: <a href="<?= e($base) ?>smart-syllabus.php?class=<?= e(rawurlencode($slug)) ?>"><?= e($class['title']) ?> Smart Syllabus</a>.</p>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
