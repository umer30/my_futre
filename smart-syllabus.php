<?php
// Smart Syllabus 2027 (PECTAA ALP) — public module, free, login nahi.
//   smart-syllabus.php                          -> class chuno
//   smart-syllabus.php?class=9th-class          -> class ke subjects (+ poori class ki official PDF)
//   smart-syllabus.php?class=9th-class&subject=physics -> excluded chapters/topics + PDF + related links
// Excluded topics: smart_syllabus table (PECTAA notifications se, hamare apne alfaaz).
// Official PDFs: smart_syllabus_files (Admin > Smart Syllabus se upload).
require_once __DIR__ . '/includes/smart-syllabus.php';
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
$classSlug = strtolower(trim((string)($_GET['class'] ?? '')));
$subjectSlug = strtolower(trim((string)($_GET['subject'] ?? '')));
$class = null;
foreach ($classes as $c) if (ss_class_slug($c) === $classSlug) $class = $c;

$subjects = []; $subject = null; $counts = [];
if ($class) {
    $st = $pdo->prepare('SELECT id, class_id, name, slug, sort_order FROM subjects WHERE class_id = ? ORDER BY sort_order, id');
    $st->execute([(int)$class['id']]);
    $subjects = $st->fetchAll();
    foreach ($subjects as $s) if (strtolower((string)$s['slug']) === $subjectSlug) $subject = $s;
    $counts = ss_subject_counts($pdo, (int)$class['id']);
    // PECTAA ne Tarjuma-tul-Quran aur Ethics ka Smart Syllabus jaari hi nahi kiya (koi topic nahi kata):
    // un ka row na bhi ho to "poora syllabus" dikhao, "jald aa raha hai" nahi.
    foreach ($subjects as $s) {
        if (!isset($counts[(int)$s['id']]) && in_array((string)$s['slug'], ss_no_alp_slugs(), true)) {
            $counts[(int)$s['id']] = ['excluded' => 0, 'partial' => 0, 'notes' => 1];
        }
    }
}

// Ghalat slug: asal 404 (soft 200 nahi), taake Google ghalat URL index na kare.
$notFound = ($classSlug !== '' && !$class) || ($class && $subjectSlug !== '' && !$subject);

$smartBadge = static function (array $cnt): string {
    if ($cnt['excluded'] === 0 && $cnt['partial'] === 0) return $cnt['notes'] > 0 ? 'Poora syllabus exam mein' : '';
    $bits = [];
    if ($cnt['excluded']) $bits[] = $cnt['excluded'] . ' chapter bahar';
    if ($cnt['partial']) $bits[] = $cnt['partial'] . ' chapters mein kuch topics bahar';
    return implode(' · ', $bits);
};

if ($notFound) {
    http_response_code(404);
    $pageTitle = 'Smart Syllabus — page nahi mila';
} elseif ($subject) {
    $classTitle = ss_class_title($class);
    $pageTitle = $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year;
    $cnt = $counts[(int)$subject['id']] ?? ['excluded' => 0, 'partial' => 0, 'notes' => 0];
    $metaDescription = $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year . ' (PECTAA ALP): '
        . ($smartBadge($cnt) ?: 'excluded chapters aur topics') . '. Punjab Boards annual exam ' . $year . '. Official PDF dekho aur download karo.';
    $canonicalUrl = ss_abs_url(ss_url($class, $subject));
} elseif ($class) {
    $classTitle = ss_class_title($class);
    $pageTitle = $classTitle . ' Smart Syllabus ' . $year . ' — All Subjects';
    $metaDescription = $classTitle . ' Smart Syllabus ' . $year . ' (PECTAA ALP) har subject ke excluded chapters aur topics, Punjab Boards annual exam ' . $year . '. Official PDF free.';
    $canonicalUrl = ss_abs_url(ss_url($class));
} else {
    $pageTitle = 'Smart Syllabus ' . $year . ' — 9th, 10th, 1st Year, 2nd Year';
    $metaDescription = 'Smart Syllabus ' . $year . ' (PECTAA ALP) Punjab Boards: 9th, 10th, 1st Year aur 2nd Year ke har subject ke excluded chapters aur topics, official PDF ke saath. Free.';
    $canonicalUrl = ss_abs_url(ss_url());
}

/** Share buttons (page ka link share hota hai, PDF ka nahi). */
function ss_share_html(string $url, string $text): string {
    $wa = 'https://wa.me/?text=' . rawurlencode($text . ' ' . $url);
    $fb = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url);
    return '<div class="ss-share" data-ss-share data-url="' . e($url) . '" data-text="' . e($text) . '">'
        . '<span class="ss-share-h">Share karo</span>'
        . '<button type="button" class="btn small ss-share-native" data-ss-native hidden>Share</button>'
        . '<a class="ss-share-btn ss-wa" href="' . e($wa) . '" target="_blank" rel="noopener" aria-label="WhatsApp par share karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3z"/><path d="M8.8 8.2c.2-.4.4-.4.7-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.4.5c-.1.1-.2.3 0 .5.4.7 1 1.3 1.6 1.7.4.3.7.4 1 .5.2.1.4 0 .5-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.2.1.4.2.4.4 0 .5-.2 1.2-.7 1.5-.5.4-1.2.5-1.8.3a8 8 0 0 1-3.4-2 8.4 8.4 0 0 1-2.2-3.2c-.2-.7-.1-1.6.4-2.2z"/></svg></a>'
        . '<a class="ss-share-btn ss-fb" href="' . e($fb) . '" target="_blank" rel="noopener" aria-label="Facebook par share karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h2.5V4.5H14A3.5 3.5 0 0 0 10.5 8v2H8v3.5h2.5V21H14v-7.5h2.5L17 10h-3V8.5c0-.3.2-.5.5-.5z"/></svg></a>'
        . '<button type="button" class="ss-share-btn ss-copy" data-ss-copy aria-label="Link copy karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></button>'
        . '<span class="ss-copied" data-ss-copied hidden role="status">Link copy ho gaya</span>'
        . '</div>';
}

/** Official PDF card: View Online (viewer) + Download + Share. */
function ss_pdf_card(array $file, string $heading, string $shareUrl, string $shareText): string {
    $pages = '';
    if (!empty($file['page_from'])) {
        $pages = 'Pages ' . (int)$file['page_from'] . (!empty($file['page_to']) ? '–' . (int)$file['page_to'] : '') . ' (poori class ki PDF mein)';
    } elseif (!empty($file['page_count'])) {
        $pages = (int)$file['page_count'] . ' pages';
    }
    $meta = array_filter([$pages, 'PDF', ss_file_size($file)]);
    $src = 'smart-syllabus-file.php?id=' . (int)$file['id'] . (!empty($file['page_from']) ? '#page=' . (int)$file['page_from'] : '');
    return '<section class="ss-pdf">'
        . '<div class="ss-pdf-head"><span class="ss-pdf-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3.5h9l3.5 3.5v13.5H6z"/><path d="M15 3.5V7h3.5M9 12h6M9 15.5h6"/></svg></span>'
        . '<div><h2>' . e($heading) . '</h2><p>' . e(implode(' · ', $meta)) . (trim((string)$file['source_note']) !== '' ? '<br><small>' . e($file['source_note']) . '</small>' : '') . '</p></div></div>'
        . '<div class="ss-pdf-actions">'
        . '<button type="button" class="btn" data-ss-view="' . e($src) . '" data-ss-title="' . e($heading) . '" data-ss-dl="smart-syllabus-file.php?id=' . (int)$file['id'] . '&amp;dl=1">View Online</button>'
        . '<a class="btn ghost" href="smart-syllabus-file.php?id=' . (int)$file['id'] . '&amp;dl=1">Download PDF</a>'
        . '</div>'
        . ss_share_html($shareUrl, $shareText)
        . '</section>';
}

/** Hamari banai hui PDF (A4, browser se Save as PDF): Pro par institute ka naam aur logo. */
function ss_make_card(string $heading, string $meta, string $pdfUrl, bool $isPro, string $shareUrl, string $shareText, int $classId): string {
    $note = $isPro
        ? 'PDF ke upar aapke institute ka naam aur logo aayega.'
        : 'PDF download sirf Pro par — upar aapke school / institute ka naam aur logo ke saath. Online dekhna free hai.';
    return '<section class="ss-pdf ss-make">'
        . '<div class="ss-pdf-head"><span class="ss-pdf-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3.5h9l3.5 3.5v13.5H6z"/><path d="M15 3.5V7h3.5M12 10v6M9.5 13.5 12 16l2.5-2.5"/></svg></span>'
        . '<div><h2>' . e($heading) . '</h2><p>' . e($meta) . '</p></div>'
        . ($isPro ? '<span class="badge pro ss-make-tag">Pro: aapka logo</span>' : '') . '</div>'
        . '<p class="ss-make-note">' . $note . '</p>'
        . '<div class="ss-pdf-actions">'
        . ($isPro
            ? '<a class="btn red" href="' . e($pdfUrl . '&dl=1') . '">Download PDF</a>'
            : '<a class="btn red" href="' . e(go_pro_url($classId)) . '">&#128274; Download PDF — Go Pro</a>')
        . '<a class="btn ghost" href="' . e($pdfUrl) . '">View Online</a>'
        . '</div>'
        . ss_share_html($shareUrl, $shareText)
        . '</section>';
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
$chev = '<svg class="ico-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

<?php if ($notFound): ?>
<h1>Page nahi mila</h1>
<p>Ye class ya subject Smart Syllabus mein maujood nahi.</p>
<p><a class="btn" href="smart-syllabus.php">Smart Syllabus <?= $year ?> dekho</a></p>

<?php elseif (!$class): // ===================== 1. Class chuno ===================== ?>
<div class="ss-hero">
  <p class="eyebrow">Smart Syllabus <?= $year ?> · Punjab Boards</p>
  <h1>Apni class chuno</h1>
  <p>PECTAA ka Smart Syllabus (ALP), session 2026-27: har subject ke wo chapters aur topics jo annual exam <?= $year ?> mein nahi aayenge. Free, sign up ki zaroorat nahi.</p>
</div>
<div class="cp-grid ss-classes">
  <?php foreach ($classes as $c): [$cc, $num, $sup] = ss_class_style($c);
      $withData = count(ss_subject_counts($pdo, (int)$c['id'])); ?>
  <a class="cp-item <?= e($cc) ?>" href="<?= e(ss_url($c)) ?>">
    <span class="class-tile"><?= e($num) ?><sup><?= e($sup) ?></sup></span>
    <span class="cp-text"><b><?= e(ss_class_title($c)) ?></b><small><?= (int)$c['subject_count'] ?> subjects<?= $withData ? ' · ' . $withData . ' ka Smart Syllabus' : '' ?></small></span>
    <?= $chev ?>
  </a>
  <?php endforeach; ?>
</div>
<section class="ss-faq" aria-labelledby="ss-faq-h">
  <h2 id="ss-faq-h">Aksar pooche jane wale sawal</h2>
  <details><summary>Smart Syllabus <?= $year ?> (ALP) kya hai?</summary>
    <p>Punjab Education, Curriculum, Training and Assessment Authority (PECTAA) har saal kuch chapters, topics aur exercise sawal nikal deti hai taake syllabus waqt par mukammal ho. Isay Smart Syllabus ya Accelerated Learning Programme (ALP) kehte hain. Annual exam <?= $year ?> ke paper inhi hidayat ke mutabiq bante hain.</p></details>
  <details><summary>Kya ye saare Punjab boards ke liye ek hai?</summary>
    <p>Haan. Lahore, Gujranwala, Rawalpindi, Sargodha, Faisalabad, Sahiwal, Multan, Dera Ghazi Khan aur Bahawalpur — sab boards isi notification par chalte hain.</p></details>
  <details><summary>Ye maloomat kahan se li gayi hai?</summary>
    <p>PECTAA ki official notifications se. Har subject ke page par notification ka number aur tareekh likhi hai. Agar nayi notification aaye to wohi laagu hogi.</p></details>
  <details><summary>Kya excluded topics se sawal aa sakta hai?</summary>
    <p>Nahi. Notification ke mutabiq excluded topics se paper ke kisi hisse mein sawal nahi aata. Hamare ready tests aur "Smart" paper bhi poore nikale gaye chapters ko khud chhor dete hain.</p></details>
</section>

<?php elseif (!$subject): // ===================== 2. Class ke subjects ===================== ?>
<?php $classFiles = ss_files($pdo, (int)$class['id']);
    $groups = [];
    foreach ($subjects as $s) $groups[ss_subject_group((string)$s['slug'])][] = $s;
    $groupOrder = array_values(array_filter(array_keys(ss_group_labels()), fn($g) => !empty($groups[$g])));
    [$cc] = ss_class_style($class); ?>
<nav class="breadcrumb"><a href="smart-syllabus.php">Smart Syllabus</a><span class="sep">/</span><span class="here"><?= e($classTitle) ?></span></nav>
<div class="ss-hero <?= e($cc) ?>">
  <p class="eyebrow">Smart Syllabus <?= $year ?></p>
  <h1><?= e($classTitle) ?></h1>
  <p>Subject chuno — us ke excluded chapters aur topics khul jayenge — ya poori class ek PDF mein download karo.</p>
</div>
<?php
    $withData = count(array_filter($subjects, fn($s) => isset($counts[(int)$s['id']])));
    $isProClass = has_active_subscription($user, (int)$class['id']);
    echo ss_make_card('Complete ' . $classTitle . ' Smart Syllabus ' . $year,
        'Saare ' . $withData . ' subjects · ek PDF · A4 print-ready',
        ss_pdf_url($class), $isProClass, ss_abs_url(ss_url($class)), $classTitle . ' Smart Syllabus ' . $year . ' — saare subjects:', (int)$class['id']);
    foreach ($classFiles as $f) echo ss_pdf_card($f, 'Official PECTAA notification — ' . $classTitle, ss_abs_url(ss_url($class)), $classTitle . ' Smart Syllabus ' . $year . ' (PECTAA):');
?>
<?php if (count($groupOrder) > 1): ?>
<nav class="ss-chips" aria-label="Subject groups">
  <?php foreach ($groupOrder as $g): ?><a class="tp-chip" href="#grp-<?= e($g) ?>"><?= e(ss_group_labels()[$g]) ?> <small><?= count($groups[$g]) ?></small></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<?php foreach ($groupOrder as $g): ?>
<section class="ss-group" id="grp-<?= e($g) ?>" aria-labelledby="grp-h-<?= e($g) ?>">
  <div class="tp-section-head"><h2 id="grp-h-<?= e($g) ?>"><?= e(ss_group_labels()[$g]) ?></h2><span><?= count($groups[$g]) ?> subjects</span></div>
  <div class="ss-subjects">
    <?php foreach ($groups[$g] as $s): $sc = $counts[(int)$s['id']] ?? null; $line = $sc ? $smartBadge($sc) : ''; ?>
    <a class="ss-subject<?= $sc ? '' : ' is-pending' ?>" href="<?= e(ss_url($class, $s)) ?>">
      <span class="ss-abbr"><?= e(ss_subject_abbr((string)$s['name'])) ?></span>
      <span class="ss-subject-text"><b><?= e($s['name']) ?></b><small><?= $line !== '' ? e($line) : 'Maloomat jald add hogi' ?></small></span>
      <?= $chev ?>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<?php else: // ===================== 3. Subject ===================== ?>
<?php
    ['smart' => $smart, 'chapters' => $chapters, 'full' => $fullChapters] = ss_subject_detail($pdo, $subject, $year);
    $subjectFiles = ss_files($pdo, (int)$class['id'], (int)$subject['id']);
    $classFiles = $subjectFiles ? [] : ss_files($pdo, (int)$class['id']);
    $hasTestPapers = false;
    try {
        $tq = $pdo->prepare('SELECT COUNT(*) FROM test_papers WHERE subject_id = ? AND is_active = 1');
        $tq->execute([(int)$subject['id']]);
        $hasTestPapers = (int)$tq->fetchColumn() > 0;
    } catch (Throwable $ex) { $hasTestPapers = false; }
    $otherClasses = [];
    foreach ($classes as $c) {
        if ((int)$c['id'] === (int)$class['id']) continue;
        $oq = $pdo->prepare('SELECT id, slug, name FROM subjects WHERE class_id = ? AND slug = ? LIMIT 1');
        $oq->execute([(int)$c['id'], (string)$subject['slug']]);
        if ($os = $oq->fetch()) $otherClasses[] = [$c, $os];
    }
    $shareUrl = ss_abs_url(ss_url($class, $subject));
    [$cc] = ss_class_style($class);
?>
<nav class="breadcrumb"><a href="smart-syllabus.php">Smart Syllabus</a><span class="sep">/</span><a href="<?= e(ss_url($class)) ?>"><?= e($classTitle) ?></a><span class="sep">/</span><span class="here"><?= e($subject['name']) ?></span></nav>
<div class="ss-hero ss-hero-subject <?= e($cc) ?>">
  <span class="ss-abbr ss-abbr-lg" aria-hidden="true"><?= e(ss_subject_abbr((string)$subject['name'])) ?></span>
  <div>
    <p class="eyebrow"><?= e($classTitle) ?> · Smart Syllabus <?= $year ?></p>
    <h1><?= e($subject['name']) ?></h1>
    <p>Smart Syllabus <?= $year ?> (ALP): exam se nikale gaye chapters, topics aur exercise sawal.</p>
  </div>
</div>

<?php
if ($smart) echo ss_make_card($classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year,
    count($chapters) . ' chapters · PDF · A4 print-ready', ss_pdf_url($class, $subject),
    has_active_subscription($user, (int)$class['id'], (int)$subject['id']), $shareUrl,
    $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year . ':', (int)$class['id']);
foreach ($subjectFiles as $f) echo ss_pdf_card($f, 'Official PECTAA notification — ' . $classTitle . ' ' . $subject['name'], $shareUrl, $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year . ':');
foreach ($classFiles as $f) echo ss_pdf_card($f, 'Official PECTAA notification — ' . $classTitle . ' (saare subjects)', $shareUrl, $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year . ':');
if (!$smart && !$subjectFiles && !$classFiles) echo '<div class="ss-share-only">' . ss_share_html($shareUrl, $classTitle . ' ' . $subject['name'] . ' Smart Syllabus ' . $year . ':') . '</div>';
?>

<div class="ss-related">
  <a class="ss-rel" href="pairing-scheme.php?class_id=<?= (int)$class['id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-violet" aria-hidden="true">&#128202;</span><span><b><?= e($classTitle . ' ' . $subject['name']) ?> Pairing Scheme <?= $year ?></b><small>Paper pattern aur chapter-wise marks</small></span><?= $chev ?></a>
  <?php if ($hasTestPapers): ?>
  <a class="ss-rel" href="test-papers.php?class_id=<?= (int)$class['id'] ?>&amp;subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-emerald" aria-hidden="true">&#128221;</span><span><b><?= e($subject['name']) ?> Test Papers <?= $year ?></b><small>Chapter-wise, half aur full book tests — free</small></span><?= $chev ?></a>
  <?php endif; ?>
  <a class="ss-rel ss-rel-cta" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>"><span class="ss-rel-ic t-blue" aria-hidden="true">&#128214;</span><span><b>Smart Syllabus ke mutabiq ready tests</b><small>Apne institute ke naam aur logo ke saath print karo — excluded chapters khud bahar</small></span><?= $chev ?></a>
  <a class="ss-rel" href="<?= e(ss_url($class)) ?>"><span class="ss-rel-ic t-amber" aria-hidden="true">&#128218;</span><span><b><?= e($classTitle) ?> ke baqi subjects</b><small>Har subject ka Smart Syllabus <?= $year ?></small></span><?= $chev ?></a>
</div>

<section class="ss-topics" aria-labelledby="ss-topics-h">
  <h2 id="ss-topics-h">Excluded chapters aur topics</h2>
  <?php if (!$smart): ?>
  <div class="empty-state"><h3>Is subject ki maloomat abhi add nahi hui</h3><p>PECTAA ki notification se jald yahan aa jayegi.</p></div>
  <?php else: ?>
  <?php foreach ($smart['notes'] as $note): ?><p class="smart-note"><?= e($note) ?></p><?php endforeach; ?>
  <?php if (!$smart['excluded'] && !$smart['partial']): ?>
  <div class="ss-allin">Is subject ka koi hissa nahi nikala gaya — <b>poora syllabus</b> annual exam <?= $year ?> mein aayega.</div>
  <?php else: ?>
  <div class="ss-summary">
    <?php if ($smart['excluded']): ?><span class="ss-sum ss-sum-out"><b><?= count($smart['excluded']) ?></b> poore chapters bahar</span><?php endif; ?>
    <?php if ($smart['partial']): ?><span class="ss-sum ss-sum-part"><b><?= count($smart['partial']) ?></b> chapters mein kuch topics bahar</span><?php endif; ?>
    <?php if ($fullChapters): ?><span class="ss-sum ss-sum-in"><b><?= count($fullChapters) ?></b> chapters poore exam mein</span><?php endif; ?>
  </div>
  <ol class="ss-chapters">
    <?php foreach ($chapters as $ch): $cid = (int)$ch['id'];
        $out = isset($smart['excluded'][$cid]); $part = isset($smart['partial'][$cid]); $details = $smart['details'][$cid] ?? []; ?>
    <li class="ss-ch<?= $out ? ' is-out' : ($part ? ' is-part' : ' is-in') ?>">
      <div class="ss-ch-head">
        <span class="ss-ch-no"><?= (int)$ch['number'] ?></span>
        <span class="ss-ch-title"><b><?= e($ch['title_en']) ?></b></span>
        <span class="badge <?= $out ? 'smart-out' : ($part ? 'smart-part' : 'free') ?>"><?= $out ? 'Poora chapter exam mein nahi' : ($part ? 'Kuch topics nahi' : 'Poora exam mein') ?></span>
      </div>
      <?php if ($details): ?><ul class="ss-ch-details"><?php foreach ($details as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
  <?php endif; ?>
  <p class="hint">Official notification hi aakhri hai. Koi farq nazar aaye to <a href="support.php">humein batao</a>.</p>
</section>

<?php $others = array_values(array_filter($subjects, fn($s) => (int)$s['id'] !== (int)$subject['id'])); if ($others): ?>
<section class="ss-more" aria-labelledby="ss-more-h">
  <h2 id="ss-more-h"><?= e($classTitle) ?> ke doosre subjects</h2>
  <nav class="ss-chips"><?php foreach ($others as $s): ?><a class="tp-chip" href="<?= e(ss_url($class, $s)) ?>"><?= e($s['name']) ?></a><?php endforeach; ?></nav>
</section>
<?php endif; ?>
<?php if ($otherClasses): ?>
<section class="ss-more" aria-labelledby="ss-other-h">
  <h2 id="ss-other-h">Doosri classes mein <?= e($subject['name']) ?></h2>
  <nav class="ss-chips"><?php foreach ($otherClasses as [$c, $os]): ?><a class="tp-chip" href="<?= e(ss_url($c, $os)) ?>"><?= e(ss_class_title($c)) ?></a><?php endforeach; ?></nav>
</section>
<?php endif; ?>
<?php endif; ?>

<?php if (!$notFound && $class): ?>
<div class="ss-viewer" id="ss-viewer" role="dialog" aria-modal="true" aria-labelledby="ss-viewer-title" hidden>
  <div class="ss-viewer-top">
    <button type="button" class="ss-viewer-back" data-ss-close aria-label="Wapas">&lsaquo;</button>
    <div><small>Smart Syllabus <?= $year ?></small><b id="ss-viewer-title"></b></div>
  </div>
  <iframe class="ss-viewer-frame" title="Smart Syllabus PDF"></iframe>
  <div class="ss-viewer-bar">
    <button type="button" class="btn ghost" data-ss-close>&lsaquo; Back</button>
    <a class="btn ss-viewer-dl" href="#">Download PDF</a>
  </div>
</div>
<?php endif; ?>
<script>
(function () {
  var main = document.querySelector('main') || document;
  // Share: copy link, phone par native share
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
      else { var t = document.createElement('textarea'); t.value = url; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); ok(); } catch (e) {} t.remove(); }
    });
  });
  // Viewer (full screen): View Online
  var v = document.getElementById('ss-viewer');
  if (!v) return;
  var frame = v.querySelector('iframe'), dl = v.querySelector('.ss-viewer-dl'), title = v.querySelector('#ss-viewer-title'), opener = null;
  function close() {
    v.hidden = true; frame.removeAttribute('src'); document.documentElement.classList.remove('ss-viewer-open');
    if (opener) opener.focus();
  }
  main.querySelectorAll('[data-ss-view]').forEach(function (b) {
    b.addEventListener('click', function () {
      opener = b;
      frame.src = b.getAttribute('data-ss-view');
      dl.href = b.getAttribute('data-ss-dl');
      title.textContent = b.getAttribute('data-ss-title');
      v.hidden = false; document.documentElement.classList.add('ss-viewer-open');
      v.querySelector('.ss-viewer-back').focus();
    });
  });
  v.querySelectorAll('[data-ss-close]').forEach(function (b) { b.addEventListener('click', close); });
  v.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
