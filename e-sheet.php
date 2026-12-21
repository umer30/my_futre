<?php
require_once __DIR__ . '/includes/auth.php';
$base = '';
$user = current_user();
$isPro = is_pro_user($user);

// E-Sheet builder (waqax #23): Maths / Science answer book, 9 colour themes, preview, poori booklet print.
// Log in zaroori nahi. Free = site naam + halka mark; Pro = institute naam, logo, address, phone.
$types = [
    'maths' => [
        'name' => 'Maths', 'title' => 'Maths E-Sheet', 'book' => 'MATHEMATICS', 'pages' => 34, 'graph' => 2,
        'desc' => 'Maths ke liye answer book: title page, har page par lines ke saath daayein taraf "Rough work" ka khana, aakhir mein 2 graph pages.',
        'subjects' => 'Mathematics · General Math',
    ],
    'science' => [
        'name' => 'Science', 'title' => 'Science E-Sheet', 'book' => 'SCIENCE', 'pages' => 26, 'graph' => 0,
        'desc' => 'Physics, Chemistry, Biology aur Computer ke liye answer book: title page, lined answer pages, aakhri page rough work / diagram ke liye.',
        'subjects' => 'Physics · Chemistry · Biology · Computer',
    ],
];
$themes = [
    1 => ['Navy & Red', '#0B2A4A', '#C62828'],
    2 => ['Maroon & Navy', '#7A1F2B', '#0B2A4A'],
    3 => ['Green & Red', '#14532D', '#B91C1C'],
    4 => ['Teal & Orange', '#0F5E63', '#EA580C'],
    5 => ['Royal Blue & Sky', '#1E3A8A', '#0284C7'],
    6 => ['Purple & Pink', '#5B21B6', '#DB2777'],
    7 => ['Charcoal & Red', '#262626', '#DC2626'],
    8 => ['Midnight & Teal', '#0F172A', '#0D9488'],
    9 => ['Black & White', '#000000', '#000000'],
];
$type = array_key_exists($_GET['type'] ?? '', $types) ? $_GET['type'] : '';
$theme = (int)($_GET['theme'] ?? 0);
$themeFromUrl = isset($themes[$theme]);
if (!$themeFromUrl) $theme = 1;

if ($type === '') {
    $pageTitle = 'E-Sheet — Answer Book';
    include __DIR__ . '/includes/header.php';
    ?>
<section class="es-choose">
  <p class="es-eyebrow">E-SHEET · ANSWER BOOK</p>
  <h1>Which E-Sheet do you want?</h1>
  <p class="es-choose-sub">Board jaisi answer book: title page (roll no bubbles, date, hidayat) aur answer pages. Apna rang chuno, PDF banao, print karo.
  Log in zaroori nahi.</p>
  <div class="es-choose-grid">
    <?php foreach ($types as $k => $t): ?>
    <a class="es-choose-card" href="e-sheet.php?type=<?= e($k) ?>">
      <span class="es-choose-ic es-ic-<?= e($k) ?>" aria-hidden="true"><?= $k === 'maths' ? '&sum;' : '&#9883;' ?></span>
      <span class="es-choose-text"><b><?= e($t['name']) ?></b><small><?= e($t['subjects']) ?></small>
        <span class="es-choose-pages"><?= (int)$t['pages'] ?> pages</span></span>
      <span class="es-choose-arrow" aria-hidden="true">&rarr;</span>
    </a>
    <?php endforeach; ?>
  </div>
  <p class="es-choose-note"><?= $isPro ? '<b>Pro:</b> sheet par aapke institute ka naam, logo, address aur phone aayega.' : '<b>Free:</b> sheet par PaperSetter.pk ka naam aur halka mark. <a href="' . e(go_pro_url(0)) . '"><b>Go Pro</b></a> — institute ka naam, logo, address aur phone.' ?></p>
</section>
<?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$T = $types[$type];
$pageTitle = $T['title'];
$instName = $isPro ? trim((string)($user['institute_name'] ?? '')) : '';
if ($isPro && $instName === '') $instName = (string)($user['name'] ?? 'Your Institute Name');
$instLine = $isPro ? trim(trim((string)($user['address'] ?? '')) . ((string)($user['phone'] ?? '') !== '' ? ' · ' . $user['phone'] : '')) : 'Punjab Board Test Series';
$logo = $isPro && !empty($user['logo_path']) ? (string)$user['logo_path'] : '';
$brand = $isPro ? $instName : 'PaperSetter.pk';
$total = (int)$T['pages'];
$sample = $T['graph'] > 0 ? [1, 2, $total] : [1, 2, $total]; // screen preview: title, pehla answer page, aakhri page

/** Har page ke upar wali patti (header). */
function es_header(string $brand, string $line, string $logo, string $book, int $page, int $total): string {
    $h = '<div class="es-head">';
    $words = preg_split('/[^\p{L}\p{N}]+/u', $brand, -1, PREG_SPLIT_NO_EMPTY) ?: ['PS'];
    $init = $brand === 'PaperSetter.pk' ? 'PS' : mb_strtoupper(count($words) > 1 ? mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1) : mb_substr($words[0], 0, 2));
    $h .= $logo !== '' ? '<span class="es-logo"><img src="' . e($logo) . '" alt=""></span>' : '<span class="es-logo es-logo-txt">' . e($init) . '</span>';
    $h .= '<span class="es-head-text"><b>' . e($brand) . '</b><small>' . e($line) . '</small></span>';
    $h .= '<span class="es-head-side"><small>' . e($book) . ' ANSWER BOOK</small><span class="es-roll-mini">Roll No. <i></i></span>'
        . ($page > 0 ? '<em>Page ' . $page . ' / ' . $total . '</em>' : '') . '</span>';
    return $h . '</div>';
}
function es_bubbles(array $labels, string $cls = ''): string {
    $h = '<span class="es-bub-row' . ($cls !== '' ? ' ' . $cls : '') . '">';
    foreach ($labels as $l) $h .= '<span class="es-opt"><i class="es-bub"></i>' . e($l) . '</span>';
    return $h . '</span>';
}
function es_digit_grid(string $title, int $cols): string {
    $h = '<div class="es-grid"><div class="es-grid-title">' . e($title) . '</div><div class="es-grid-cols" style="--cols:' . $cols . '">';
    for ($c = 0; $c < $cols; $c++) {
        $h .= '<div class="es-grid-col"><span class="es-box"></span>';
        for ($d = 0; $d <= 9; $d++) $h .= '<i class="es-bub es-bub-d">' . $d . '</i>';
        $h .= '</div>';
    }
    return $h . '</div></div>';
}

include __DIR__ . '/includes/header.php';
?>
<div class="es-root" data-es-theme="<?= $theme ?>" data-theme-fixed="<?= $themeFromUrl ? '1' : '0' ?>" data-type="<?= e($type) ?>">
<div class="es-top no-print">
  <a class="es-top-btn" href="e-sheet.php" aria-label="Wapas: E-Sheet chuno">&lsaquo;</a>
  <span class="es-top-text"><small>E-SHEET BUILDER</small><b><?= e($T['title']) ?></b></span>
  <a class="es-top-btn" href="<?= $user ? 'dashboard.php' : 'index.php' ?>" aria-label="Band karo">&times;</a>
</div>

<div class="es-layout">
  <aside class="es-side no-print">
    <div class="es-types" role="group" aria-label="E-Sheet ki qisam">
      <?php foreach ($types as $k => $t): ?>
      <a class="es-type<?= $k === $type ? ' active' : '' ?>" href="e-sheet.php?type=<?= e($k) ?>&amp;theme=<?= $theme ?>" data-es-type-link<?= $k === $type ? ' aria-current="page"' : '' ?>>
        <b><?= e($t['name']) ?></b><small><?= (int)$t['pages'] ?> pages</small>
      </a>
      <?php endforeach; ?>
    </div>

    <section class="es-card">
      <h2 class="es-card-head">Header preview <small>har page ke upar</small></h2>
      <div class="es-headprev"><div class="es-zoom" data-es-zoom="190"><?= es_header($brand, $instLine, $logo, $T['book'], 2, $total) ?></div></div>
      <p class="es-desc"><?= e($T['desc']) ?></p>
      <p class="es-plan<?= $isPro ? ' es-plan-pro' : '' ?>"><?php if ($isPro): ?><b>Pro:</b> aapke institute ka naam, logo, address aur phone — koi site mark nahi.
        <?php if (!$logo || $instLine === ''): ?><a href="dashboard.php#profile">Profile mein logo / address daalo</a><?php endif; ?>
      <?php else: ?><b>Free:</b> PaperSetter.pk ka naam aur halka mark. <a href="<?= e(go_pro_url(0)) ?>"><b>Go Pro</b></a> — institute ka naam, logo, address aur phone.<?php endif; ?></p>
    </section>

    <section class="es-card">
      <h2 class="es-card-head">Colours <small id="es-theme-name"><?= e($themes[$theme][0]) ?></small></h2>
      <div class="es-swatches" role="radiogroup" aria-label="Rang">
        <?php foreach ($themes as $n => [$label, $a, $b]): ?>
        <button type="button" class="es-swatch" role="radio" aria-checked="<?= $n === $theme ? 'true' : 'false' ?>" data-es-theme-pick="<?= $n ?>" data-label="<?= e($label) ?>" title="<?= e($label) ?>" style="--sa:<?= e($a) ?>;--sb:<?= e($b === $a ? '#FFFFFF' : $b) ?>">
          <small><?= e($label) ?></small>
        </button>
        <?php endforeach; ?>
      </div>
    </section>
  </aside>

  <section class="es-preview" aria-label="Page preview">
    <div class="es-preview-head no-print"><b>Page preview</b><span><?= $total ?> pages · A4 · neeche 3 namoonay, PDF mein poori booklet</span></div>
    <div class="es-booklet">
      <?php for ($p = 1; $p <= $total; $p++):
        $isGraph = $T['graph'] > 0 && $p > $total - $T['graph'];
        $isRough = $T['graph'] === 0 && $p === $total;
        $more = in_array($p, $sample, true) ? '' : ' es-more';
      ?>
      <div class="es-page-wrap<?= $more ?>"><?php if (!$more): ?><div class="es-page-label no-print"><?= $p === 1 ? 'Page 1 · Title page' : ($isGraph ? 'Page ' . $p . ' · Graph page' : ($isRough ? 'Page ' . $p . ' · Rough work' : 'Page ' . $p . ' · Answer page')) ?></div><?php endif; ?>
      <div class="es-zoom" data-es-zoom="190"><article class="es-page<?= $p === 1 ? ' es-title-page' : '' ?>">
        <?php if (!$isPro): ?><span class="es-wm" aria-hidden="true">PaperSetter.pk</span><?php endif; ?>
        <?= es_header($brand, $instLine, $logo, $T['book'], $p === 1 ? 0 : $p, $total) ?>
        <?php if ($p === 1): ?>
        <div class="es-ribbon"><?= e($T['book']) ?> · ANSWER BOOK<small><?= e($T['subjects']) ?></small></div>
        <div class="es-row">
          <div class="es-block es-date"><div class="es-block-title">Date</div>
            <div class="es-date-boxes"><span class="es-box"></span><span class="es-box"></span><em>/</em><span class="es-box"></span><span class="es-box"></span><em>/</em><span class="es-box"></span><span class="es-box"></span><span class="es-box"></span><span class="es-box"></span></div>
            <div class="es-date-cap"><span>D D</span><span>M M</span><span>Y Y Y Y</span></div>
          </div>
          <div class="es-block es-exam"><div class="es-block-title">Exam</div>
            <div class="es-exam-line"><b>Class</b><?= es_bubbles(['9th', '10th', '1st Year', '2nd Year']) ?></div>
            <div class="es-exam-line"><b>Part</b><?= es_bubbles(['I', 'II']) ?><b class="es-gap">Group</b><?= es_bubbles(['I', 'II']) ?></div>
            <div class="es-exam-line"><b>Exam</b><?= es_bubbles(['Annual', 'Supplementary', 'Test / Mock']) ?></div>
            <div class="es-exam-line"><b>Session</b><?= es_bubbles(['Morning', 'Evening']) ?></div>
          </div>
        </div>
        <div class="es-row es-grids">
          <?= es_digit_grid('Roll No.', 6) ?>
          <?= es_digit_grid('Paper Code', 4) ?>
          <div class="es-block es-fill-how"><div class="es-block-title">Bubble kaise bharein</div>
            <p><span class="es-bub es-bub-on"></span> Sahi</p>
            <p><span class="es-bub es-bub-x">&#10007;</span> <span class="es-bub es-bub-half"></span> <span class="es-bub es-bub-tick">&#10003;</span> Ghalat</p>
            <p class="es-fill-note">Sirf neeli / kaali pen. Pehle khane mein number likho, phir neeche wahi dairah poora bharo.</p>
          </div>
        </div>
        <div class="es-row es-instr">
          <div class="es-block"><div class="es-block-title">Instructions</div>
            <ol>
              <li>Write your roll number in figures in the boxes and fill the matching bubbles.</li>
              <li>Use blue or black ink only. Do not use correction fluid.</li>
              <li>Write the question number clearly before each answer.</li>
              <li>Do rough work only in the space given for it.</li>
              <li>Do not write anything on this book that identifies you, other than in the spaces given.</li>
            </ol>
          </div>
          <div class="es-block es-urdu" lang="ur" dir="rtl"><div class="es-block-title">ہدایات</div>
            <ol>
              <li>رول نمبر ہندسوں میں خانوں میں لکھیں اور اسی کے مطابق دائرے پُر کریں۔</li>
              <li>صرف نیلی یا کالی سیاہی استعمال کریں۔ فلوئڈ کا استعمال منع ہے۔</li>
              <li>ہر جواب سے پہلے سوال نمبر واضح لکھیں۔</li>
              <li>رف کام صرف مقررہ جگہ پر کریں۔</li>
              <li>مقررہ جگہ کے علاوہ کاپی پر اپنی پہچان کی کوئی چیز نہ لکھیں۔</li>
            </ol>
          </div>
        </div>
        <div class="es-fields">
          <div class="es-field"><span>Name</span><i></i></div>
          <div class="es-field"><span>Father's name</span><i></i></div>
          <div class="es-field"><span>Roll No. (in words)</span><i></i></div>
          <div class="es-field-row">
            <div class="es-field"><span>Signature of candidate</span><i></i></div>
            <div class="es-field"><span>Signature of invigilator</span><i></i></div>
          </div>
        </div>
        <?php elseif ($isGraph): ?>
        <div class="es-graph-title">Graph</div>
        <div class="es-graph"></div>
        <?php elseif ($isRough): ?>
        <div class="es-rough-full"><span>Rough work / Diagram</span></div>
        <?php else: ?>
        <div class="es-ans<?= $type === 'maths' ? ' es-ans-maths' : '' ?>">
          <div class="es-lines"><?php for ($l = 0; $l < 27; $l++): ?><i></i><?php endfor; ?></div>
          <?php if ($type === 'maths'): ?><div class="es-rough"><span>Rough work</span></div><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="es-foot"><?= $isPro ? e($brand) : 'PaperSetter.pk · Free E-Sheet' ?><span><?= $p ?></span></div>
      </article></div></div>
      <?php endfor; ?>
    </div>
  </section>
</div>

<div class="es-bottom no-print">
  <span class="es-bottom-info"><b><?= e($T['title']) ?></b><small><?= $total ?> pages · <span data-es-theme-label><?= e($themes[$theme][0]) ?></span></small></span>
  <button class="btn red" type="button" id="es-download">Download PDF</button>
</div>
</div>
<script src="assets/js/print-flow.js"></script>
<script>
(function () {
  var root = document.querySelector('.es-root');
  if (!root) return;
  var KEY = 'ps_esheet_theme';
  var names = {};
  root.querySelectorAll('[data-es-theme-pick]').forEach(function (b) { names[b.getAttribute('data-es-theme-pick')] = b.getAttribute('data-label'); });
  function setTheme(n, save) {
    if (!names[n]) return;
    root.setAttribute('data-es-theme', n);
    root.querySelectorAll('[data-es-theme-pick]').forEach(function (b) {
      b.setAttribute('aria-checked', b.getAttribute('data-es-theme-pick') === String(n) ? 'true' : 'false');
    });
    var nm = document.getElementById('es-theme-name'); if (nm) nm.textContent = names[n];
    root.querySelectorAll('[data-es-theme-label]').forEach(function (x) { x.textContent = names[n]; });
    root.querySelectorAll('[data-es-type-link]').forEach(function (a) {
      a.href = a.getAttribute('href').replace(/([?&]theme=)\d+/, '$1' + n);
    });
    if (save) {
      try { localStorage.setItem(KEY, String(n)); } catch (e) {}
      var u = new URL(location.href); u.searchParams.set('theme', n);
      history.replaceState(history.state, '', u.pathname + u.search + u.hash);
    }
  }
  // URL mein rang na ho to pichli dafa wala (isi browser mein yaad)
  if (root.getAttribute('data-theme-fixed') !== '1') {
    var saved = null; try { saved = localStorage.getItem(KEY); } catch (e) {}
    if (saved && names[saved]) setTheme(saved, false);
  }
  root.querySelectorAll('[data-es-theme-pick]').forEach(function (b) {
    b.addEventListener('click', function () { setTheme(b.getAttribute('data-es-theme-pick'), true); });
  });
  // Arrow keys radiogroup mein
  var group = root.querySelector('.es-swatches');
  if (group) group.addEventListener('keydown', function (e) {
    var list = Array.prototype.slice.call(group.querySelectorAll('[data-es-theme-pick]'));
    var i = list.indexOf(document.activeElement);
    if (i < 0) return;
    var d = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? 1 : (e.key === 'ArrowLeft' || e.key === 'ArrowUp') ? -1 : 0;
    if (!d) return;
    e.preventDefault();
    var n = list[(i + d + list.length) % list.length];
    n.focus(); n.click();
  });

  // A4 (190mm chaura) page ko khane ki chaurai mein chhota dikhao; print par zoom 1 (CSS)
  function fit() {
    root.querySelectorAll('.es-zoom').forEach(function (z) {
      var box = z.parentElement;
      if (!box || box.offsetParent === null) return;
      z.style.zoom = '';
      var w = z.firstElementChild ? z.firstElementChild.offsetWidth : 0;
      var cs = getComputedStyle(box);
      var avail = box.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
      if (w > 0 && avail > 0) z.style.zoom = String(Math.min(1, avail / w));
    });
  }
  fit();
  window.addEventListener('resize', function () { if (root.isConnected) fit(); });

  document.getElementById('es-download').addEventListener('click', function () {
    var go = function () { setTimeout(function () { window.print(); }, 60); };
    if (window.TSPrint) TSPrint.making(go); else go();
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
