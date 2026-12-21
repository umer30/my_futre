<?php
require_once __DIR__ . '/includes/past-papers.php';
require_once __DIR__ . '/includes/paper.php';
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
$isProClass = $user && has_active_subscription($user, (int)$paper['class_id'], (int)($paper['subject_id'] ?? 0));
$downloadState = past_paper_download_state($pdo, $user, $paper);
$previewState = past_paper_preview_state($user, $paper);
$already = past_paper_already_downloaded($pdo, $user, (int)$paper['id']);
$isExternal = empty($paper['file_path']) && !empty($paper['external_url']);
$hasPdf = !empty($paper['file_path']) || $isExternal;
$backUrl = 'past-papers.php?class_id=' . (int)$paper['class_id'] . '&subject_id=' . (int)$paper['subject_id'];
$instituteName = $user ? trim((string)($user['institute_name'] ?? '')) : '';

// Structured data ho to paper yahin banta hai (medium/answer key/bubble/layout,
// institute header, Print/PDF + Word). Na ho to sirf uploaded PDF chalta hai.
$questions = past_paper_questions($pdo, (int)$paper['id']);
$hasData = !empty($questions);
$counts = past_paper_question_counts($questions);
$parts = split_questions_by_type($questions);
$medium = in_array($_GET['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_GET['medium'] : 'dual';
$answerKey = !isset($_GET['answer_key']) || !empty($_GET['answer_key']);
$bubble = !isset($_GET['bubble']) || !empty($_GET['bubble']);
$layout = in_array($_GET['layout'] ?? '', ['normal', 'fit'], true) ? $_GET['layout'] : 'normal';
$autoPrint = !empty($_GET['print']) && $hasData && $previewState === 'open';

// Isi class + subject ke baaqi papers (board / group / saal badalne wala dropdown)
$siblings = [];
try {
    $st = $pdo->prepare('SELECT id, board, year, group_name FROM past_papers WHERE class_id = ? AND subject_id = ?
        ORDER BY year DESC, board, group_name, id DESC LIMIT 200');
    $st->execute([(int)$paper['class_id'], (int)$paper['subject_id']]);
    $siblings = $st->fetchAll();
} catch (Throwable $ex) { $siblings = []; }

// Save (History): sirf jab paper dikh raha ho
$saveBtn = static function (string $class, bool $pb) use ($paper, $previewState, $medium, $answerKey, $boardLabel, $groupLabel, $hasData, $counts): string {
    if ($previewState !== 'open') return '';
    $url = 'past-paper-view.php?' . http_build_query(['id' => (int)$paper['id'], 'medium' => $medium, 'answer_key' => $answerKey ? 1 : 0]);
    $title = trim($boardLabel . ' ' . (int)$paper['year'] . ($groupLabel !== '' ? ' · ' . $groupLabel : '')) . ' · Past paper';
    $subject = ['name' => $paper['subject_name'], 'class_id' => (int)$paper['class_id'], 'class_label' => $paper['class_label']];
    return paper_save_button($subject, $title, $url, $hasData ? (float)$counts['marks'] : 0.0,
        $hasData ? $medium : '', 'pp' . (int)$paper['id'] . '-' . $medium . ($answerKey ? '-k' : ''), $class, $pb);
};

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

<h1 class="ppv-title no-print"><?= e($heading) ?></h1>
<div class="ppv-pills no-print">
  <span class="ppv-pill">Past paper · <?= e($boardLabel) ?> <?= (int)$paper['year'] ?><?= $groupLabel !== '' ? ' · ' . e($groupLabel) : '' ?><?= $hasData ? ' · ' . e(rtrim(rtrim(number_format($counts['marks'], 2), '0'), '.')) . ' marks' : '' ?></span>
  <?php if ($hasData): ?><span class="ppv-pill ppv-pill-green">Paper data ke saath — PDF aur Word dono</span>
  <?php else: ?><span class="ppv-pill ppv-pill-green">Board paper · jaisa admin ne upload kiya</span><?php endif; ?>
  <?php if (!empty($paper['is_pro'])): ?><span class="badge lock">Pro paper</span><?php else: ?><span class="badge free">Free paper</span><?php endif; ?>
</div>
<?php if (count($siblings) > 1): ?>
<form method="get" action="past-paper-view.php" class="ppv-switch no-print" id="ppv-switch">
  <label for="ppv-switch-id">Board / group badlo</label>
  <select id="ppv-switch-id" name="id">
    <?php foreach ($siblings as $sp): ?>
    <option value="<?= (int)$sp['id'] ?>" <?= (int)$sp['id'] === (int)$paper['id'] ? 'selected' : '' ?>><?= e(trim((string)$sp['group_name']) !== '' ? $sp['group_name'] . ' · ' : '') ?><?= e(trim((string)$sp['board']) !== '' ? $sp['board'] . ' Board' : 'Board') ?> <?= (int)$sp['year'] ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn small ghost ppv-switch-go" type="submit">Kholo</button>
</form>
<?php endif; ?>

<div class="ppv-layout">
  <?= paper_opts_start() ?><aside class="ppv-side no-print"><?= paper_opts_head() ?>
    <?php if ($hasData): ?>
    <form method="get" class="ppv-card" id="ppv-controls">
      <input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
      <h2 class="ppv-card-head">Medium</h2>
      <div class="ppv-seg" role="group" aria-label="Medium">
        <?php foreach (['dual' => 'Dual', 'english' => 'English', 'urdu' => 'اردو'] as $v => $label): ?>
        <label class="<?= $medium === $v ? 'active' : '' ?>">
          <input type="radio" name="medium" value="<?= $v ?>" <?= $medium === $v ? 'checked' : '' ?>><?= e($label) ?>
        </label>
        <?php endforeach; ?>
      </div>

      <h2 class="ppv-card-head" style="margin-top:20px">MCQ extras</h2>
      <label class="ppv-toggle">
        <span><b>Answer key</b><small>Sahi jawab aakhri hisay mein</small></span>
        <input type="checkbox" name="answer_key" value="1" <?= $answerKey ? 'checked' : '' ?>>
        <i></i>
      </label>
      <label class="ppv-toggle">
        <span><b>Bubble sheet</b><small>Har MCQ ke saath gol dairay</small></span>
        <input type="checkbox" name="bubble" value="1" <?= $bubble ? 'checked' : '' ?>>
        <i></i>
      </label>
      <?= paper_code_switch('ppv') ?>
      <input type="hidden" name="answer_key" value="0" disabled>
      <input type="hidden" name="bubble" value="0" disabled>

      <h2 class="ppv-card-head" style="margin-top:20px">Layout</h2>
      <div class="ppv-seg" role="group" aria-label="Layout">
        <?php foreach (['normal' => 'Normal size', 'fit' => 'Fit to page'] as $v => $label): ?>
        <label class="<?= $layout === $v ? 'active' : '' ?>">
          <input type="radio" name="layout" value="<?= $v ?>" <?= $layout === $v ? 'checked' : '' ?>><?= e($label) ?>
        </label>
        <?php endforeach; ?>
      </div>
      <p class="ppv-note">Fit to page mein font chhota ho jata hai taake paper kam pages par aaye.</p>
    </form>
    <?php else: ?>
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
      <p class="ppv-note">Is paper ka structured data abhi add nahi hua, is liye medium,
      answer key aur bubble sheet wale option nahi hain — paper asal PDF ki shakl mein milega.
      Admin data add karega to ye sab option aur Word bhi aa jayega.</p>
    </section>
    <?php endif; ?>

    <section class="ppv-card">
      <h2 class="ppv-card-head">Download</h2>
      <?php if ($hasData): ?>
        <?php if ($downloadState === 'open'): ?>
        <form method="post" action="past-paper-print.php" class="ppv-print-form" style="margin:0 0 12px">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <input type="hidden" name="medium" value="<?= e($medium) ?>">
          <input type="hidden" name="answer_key" value="<?= $answerKey ? 1 : 0 ?>">
          <input type="hidden" name="bubble" value="<?= $bubble ? 1 : 0 ?>">
          <input type="hidden" name="layout" value="<?= e($layout) ?>">
          <button class="btn red ppv-download" type="submit">
            <span class="ppv-pdf-badge">PDF</span>
            <span><b>Download PDF</b><small>Print window se Save as PDF karo</small></span>
          </button>
        </form>
        <?php elseif ($downloadState === 'login'): ?>
        <a class="btn red ppv-download" href="login.php" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Log in karke download karo</b><small>Free account par <?= $freeLimit ?> past papers milte hain</small></span>
        </a>
        <?php elseif ($downloadState === 'limit'): ?>
        <a class="btn amber ppv-download" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Free limit poori — Go Pro</b><small>Pro par unlimited past papers</small></span>
        </a>
        <?php else: ?>
        <a class="btn amber ppv-download" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Ye Pro paper hai — Go Pro</b><small>Is class ki subscription par khulega</small></span>
        </a>
        <?php endif; ?>

        <?php if ($isProClass): ?>
        <form method="post" action="past-paper-word.php" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <input type="hidden" name="medium" value="<?= e($medium) ?>">
          <input type="hidden" name="answer_key" value="<?= $answerKey ? 1 : 0 ?>">
          <?= paper_code_field() ?>
          <button class="btn ghost ppv-download" type="submit">
            <span class="ppv-pdf-badge ppv-word-badge">DOC</span>
            <span><b>Download Word</b><small>Editable .docx — rozana <?= max(1, (int)setting('word_daily_limit', '5')) ?> files</small></span>
          </button>
        </form>
        <?php else: ?>
        <a class="btn ghost ppv-download" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>">
          <span class="ppv-pdf-badge ppv-word-badge">DOC</span>
          <span><b>Download Word</b><small>Word sirf Pro par milta hai</small></span>
        </a>
        <?php endif; ?>

        <?php if ($hasPdf && $downloadState === 'open'): ?>
        <form method="post" action="past-paper-download.php" target="_blank" style="margin:12px 0 0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <button class="btn ghost ppv-download" type="submit">
            <span class="ppv-pdf-badge ppv-word-badge">PDF</span>
            <span><b>Asal board PDF</b><small>Jo PDF admin ne upload ki thi</small></span>
          </button>
        </form>
        <?php endif; ?>
      <?php else: ?>
        <?php if ($downloadState === 'open' && $hasPdf): ?>
        <form method="post" action="past-paper-download.php" target="_blank" style="margin:0 0 12px">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <button class="btn red ppv-download" type="submit">
            <span class="ppv-pdf-badge">PDF</span>
            <span><b>Download PDF</b><small>Save karo, print karo ya WhatsApp par bhejo</small></span>
          </button>
        </form>
        <?php elseif (!$hasPdf): ?>
        <div class="ppv-limit" style="margin-top:0">Is paper ki PDF bhi abhi add nahi hui aur data bhi nahi —
        admin add karega to yahan download aa jayega.</div>
        <?php elseif ($downloadState === 'login'): ?>
        <a class="btn red ppv-download" href="login.php" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Log in karke download karo</b><small>Free account par <?= $freeLimit ?> past papers milte hain</small></span>
        </a>
        <?php elseif ($downloadState === 'limit'): ?>
        <a class="btn amber ppv-download" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Free limit poori — Go Pro</b><small>Pro par unlimited past papers</small></span>
        </a>
        <?php else: ?>
        <a class="btn amber ppv-download" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" style="margin-bottom:12px">
          <span class="ppv-pdf-badge">PDF</span>
          <span><b>Ye Pro paper hai — Go Pro</b><small>Is class ki subscription par khulega</small></span>
        </a>
        <?php endif; ?>
        <div class="ppv-download ppv-word-off" aria-disabled="true">
          <span class="ppv-pdf-badge ppv-word-badge">DOC</span>
          <span><b>Download Word</b><small>Paper ka data add hone par Word milega</small></span>
        </div>
      <?php endif; ?>

      <?php if ($sv = $saveBtn('btn ghost ppv-save', true)): ?><div class="ppv-save-row"><?= $sv ?></div><?php endif; ?>

      <div class="ppv-limit">
        <?php if (!$user): ?>
          <b>Free account:</b> <?= $freeLimit ?> past papers PDF mein.
          <a href="<?= e(go_pro_url((int)$paper['class_id'])) ?>"><b>Go Pro</b></a> par unlimited past papers aur Word.
        <?php elseif ($isProClass): ?>
          <b>Pro active hai</b> is class ke liye — past papers <b>unlimited</b>,
          Word rozana <?= max(1, (int)setting('word_daily_limit', '5')) ?> files.
        <?php elseif ($already): ?>
          Ye paper pehle download ho chuka hai — dobara download free limit nahi khaata.
          Free limit: <b><?= $freeUsed ?>/<?= $freeLimit ?></b> istemal, <b><?= $freeLeft ?></b> baqi.
        <?php else: ?>
          <b>Free account:</b> <?= $freeLimit ?> past papers mein se <b><?= $freeUsed ?></b> istemal ho gaye,
          <b><?= $freeLeft ?></b> baqi hain. Paper <b>dekhna</b> (preview) limit nahi khaata,
          sirf PDF/Word download gina jata hai. <a href="<?= e(go_pro_url((int)$paper['class_id'])) ?>"><b>Go Pro</b></a> par unlimited + Word.
        <?php endif; ?>
      </div>
    </section>

    <section class="ppv-card">
      <h2 class="ppv-card-head">Institute ka naam</h2>
      <?php if ($hasData): ?>
      <p class="ppv-note" style="margin-top:0">
        <?php if ($isProClass): ?>
          Pro par paper ke upar <b><?= e($instituteName !== '' ? $instituteName : 'aapke institute') ?></b>
          ka naam<?= $user && !empty($user['logo_path']) ? ' aur logo' : '' ?> aata hai, koi site mark nahi.
        <?php else: ?>
          Free account par paper par site ka mark (FREE SAMPLE) aata hai.
          <a href="<?= e(go_pro_url((int)$paper['class_id'])) ?>"><b>Go Pro</b></a> par institute ka naam aur logo lagega, mark hat jayega.
        <?php endif; ?>
      </p>
      <?php else: ?>
      <p class="ppv-note" style="margin-top:0">Uploaded board PDF par institute ka naam/logo
      <b>nahi</b> lagta — ye board ki asal PDF hai. Data wala paper bane to naam lag jata hai.</p>
      <?php endif; ?>
    </section>
  </aside></div>
  <?= paper_action_bar() ?>

  <section class="ppv-preview">
    <div class="ppv-toolbar no-print">
      <span class="ppv-pages"><span class="ppv-dot"></span>
        <?= $hasData ? $counts['total'] . ' sawal · MCQ ' . $counts['mcq'] . ' · Short ' . $counts['short'] . ' · Long ' . $counts['long'] : 'PDF preview' ?></span>
      <span class="ppv-tools">
        <button type="button" class="ppv-zoom-btn" id="ppv-zoom-out" aria-label="Zoom kam karo">&minus;</button>
        <span id="ppv-zoom-label">100%</span>
        <button type="button" class="ppv-zoom-btn" id="ppv-zoom-in" aria-label="Zoom zyada karo">+</button>
        <?php if ($hasData && $downloadState === 'open'): ?>
        <form method="post" action="past-paper-print.php" class="ppv-print-form" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <input type="hidden" name="medium" value="<?= e($medium) ?>">
          <input type="hidden" name="answer_key" value="<?= $answerKey ? 1 : 0 ?>">
          <input type="hidden" name="bubble" value="<?= $bubble ? 1 : 0 ?>">
          <input type="hidden" name="layout" value="<?= e($layout) ?>">
          <button class="btn red small" type="submit" data-pb-pdf>Download PDF</button>
        </form>
        <?php elseif (!$hasData && $downloadState === 'open' && $hasPdf): ?>
        <form method="post" action="past-paper-download.php" target="_blank" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <button class="btn red small" type="submit" data-pb-pdf>Download PDF</button>
        </form>
        <?php elseif ($downloadState === 'login'): ?>
        <a class="btn red small" href="login.php" data-pb-pdf>Download PDF</a>
        <?php else: ?>
        <a class="btn amber small" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" data-pb-pdf>Download PDF — Go Pro</a>
        <?php endif; ?>
        <?php if ($hasData && $isProClass): ?>
        <form method="post" action="past-paper-word.php" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$paper['id'] ?>">
          <input type="hidden" name="medium" value="<?= e($medium) ?>">
          <input type="hidden" name="answer_key" value="<?= $answerKey ? 1 : 0 ?>">
          <?= paper_code_field() ?>
          <button class="btn ghost small" type="submit" data-pb-word>Download Word</button>
        </form>
        <?php elseif ($hasData): ?>
        <a class="btn ghost small" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>" data-pb-word>Download Word — Pro</a>
        <?php endif; ?>
        <?= $saveBtn('btn small ghost ppv-tool-save', false) ?>
      </span>
    </div>

    <div class="ppv-stage" id="ppv-stage">
      <?php if ($previewState !== 'open'): ?>
      <div class="ppv-locked">
        <div class="ppv-fake-paper" aria-hidden="true">
          <i class="ppv-fake-head"></i><i></i><i></i><i class="short"></i><i></i><i></i><i class="short"></i>
        </div>
        <div class="ppv-locked-box">
          <?php if ($previewState === 'login'): ?>
          <b>Paper dekhne ke liye log in karo</b>
          <span>Free account par <?= $freeLimit ?> past papers download milte hain, preview limit nahi khaata.</span>
          <a class="btn" href="login.php">Log in karo</a>
          <?php else: ?>
          <b>Ye Pro paper hai</b>
          <span>Is class ki subscription lo, phir paper preview aur download dono khul jayenge.</span>
          <a class="btn amber" href="<?= e(go_pro_url((int)$paper['class_id'])) ?>">Go Pro</a>
          <?php endif; ?>
        </div>
      </div>
      <?php elseif ($hasData): ?>
      <div class="ppv-frame-wrap ppv-structured<?= $layout === 'fit' ? ' ppv-fit' : '' ?>" id="ppv-frame-wrap">
        <div class="ppv-blur" id="ppv-blur">
          <?php render_paper([
              'subject' => ['class_label' => $paper['class_label'], 'name' => $paper['subject_name']],
              'user' => $user,
              'title' => trim($boardLabel . ' ' . (int)$paper['year'] . ' ' . $groupLabel) . ' Past Paper',
              'mcqs' => $parts['mcqs'], 'shorts' => $parts['shorts'],
              'longs' => $parts['longs'], 'others' => $parts['others'],
              'total_marks' => 0, 'time' => 0, 'medium' => $medium,
              'answer_key' => $answerKey, 'bubble_sheet' => $bubble,
              'board_label' => $boardLabel,
              'syllabus_line' => 'Past Paper ' . (int)$paper['year'] . ($groupLabel !== '' ? ' · ' . $groupLabel : ''),
              'long_parts' => true,
              'code' => 'PP-' . (int)$paper['id'],
              'watermarked' => !$isProClass,
          ]); ?>
        </div>
        <button type="button" class="ppv-tap ppv-tap-float" id="ppv-tap">Paper chhupa hai · Dekhne ke liye tap karo</button>
      </div>
      <?php elseif ($hasPdf): ?>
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
      <?php else: ?>
      <div class="ppv-locked">
        <div class="ppv-locked-box">
          <b>Paper abhi tayyar nahi hai</b>
          <span>Is paper ki PDF bhi add nahi hui aur structured data bhi nahi.
          Admin add karega to preview, PDF aur Word yahin milenge.</span>
          <a class="btn ghost" href="past-papers.php">Baaki past papers dekho</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php if ($hasData && $downloadState === 'open'): ?>
<!-- Download PDF: Colour / Black & white popup -->
<div class="pairing-dl-backdrop no-print" id="ppv-dl-modal" hidden>
  <div class="pairing-dl-modal" role="dialog" aria-modal="true" aria-labelledby="ppv-dl-title">
    <button class="pairing-dl-close" type="button" id="ppv-dl-close" aria-label="Band karo">&times;</button>
    <div class="pairing-dl-eyebrow">DOWNLOAD PDF</div>
    <h2 id="ppv-dl-title">Colour ya black &amp; white?</h2>
    <p class="pairing-dl-note"><?php if ($isProClass): ?>Pro paper par aapke institute ka naam aur logo aayega.<?php else: ?>Free PDF par site ka mark (FREE SAMPLE) aayega. Pro par institute ka naam aur logo lag jayega.<?php endif; ?></p>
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

  // Board / group dropdown: badalte hi wahi form submit (nav.js soft navigation), button sirf bina JS
  var sw = document.getElementById('ppv-switch');
  if (sw) {
    var go = sw.querySelector('.ppv-switch-go'); if (go) go.hidden = true;
    sw.querySelector('select').addEventListener('change', function () {
      if (sw.requestSubmit) sw.requestSubmit(); else sw.submit();
    });
  }

  // Sidebar controls badalte hi page reload (medium/answer key/bubble/layout).
  var controls = document.getElementById('ppv-controls');
  if (controls) {
    controls.addEventListener('change', function (e) {
      // Checkbox off ho to 0 bhejna hai, warna purani value reh jati hai.
      if (e.target.type === 'checkbox' && !e.target.checked) {
        var hidden = controls.querySelector('input[type=hidden][name="' + e.target.name + '"]');
        if (hidden) hidden.disabled = false;
      }
      controls.submit();
    });
  }

  // Download PDF: pehle Colour/Black & white popup, phir Making the PDF,
  // Cancel par kuch submit nahi hota (limit bhi nahi khaati).
  var dlModal = document.getElementById('ppv-dl-modal');
  var pendingForm = null;
  function closeDl() { if (dlModal) dlModal.hidden = true; }
  document.querySelectorAll('.ppv-print-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!dlModal || form.dataset.modeChosen) return;
      e.preventDefault();
      pendingForm = form;
      if (window.TSPrint) TSPrint.markOptions(dlModal);
      dlModal.hidden = false;
      document.getElementById('ppv-dl-close').focus();
    });
  });
  if (dlModal) {
    document.getElementById('ppv-dl-close').addEventListener('click', closeDl);
    dlModal.addEventListener('click', function (e) { if (e.target === dlModal) closeDl(); });
    document.addEventListener('keydown', function (e) {
      if (!dlModal.hidden && e.key === 'Escape') closeDl();
    });
    dlModal.querySelectorAll('[data-print-mode]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var mode = btn.getAttribute('data-print-mode');
        if (window.TSPrint) TSPrint.remember(mode);
        closeDl();
        var submit = function () {
          if (!pendingForm) return;
          var input = pendingForm.querySelector('input[name="mode"]');
          if (!input) {
            input = document.createElement('input');
            input.type = 'hidden'; input.name = 'mode';
            pendingForm.appendChild(input);
          }
          input.value = mode;
          pendingForm.dataset.modeChosen = '1';
          pendingForm.submit();
        };
        if (window.TSPrint) TSPrint.making(submit); else submit();
      });
    });
  }

  var tap = document.getElementById('ppv-tap');
  function reveal() {
    var frame = document.getElementById('ppv-frame');
    if (frame) {
      // PDF sirf tap ke baad load hota hai — preview free limit nahi khaata.
      if (!frame.src) frame.src = 'past-paper-preview.php?id=<?= (int)$paper['id'] ?>';
      frame.hidden = false;
      var hidden = document.getElementById('ppv-hidden');
      if (hidden) hidden.hidden = true;
    }
    var blur = document.getElementById('ppv-blur');
    if (blur) blur.classList.add('ppv-unblurred');
    if (tap) tap.hidden = true;
  }
  if (tap) tap.addEventListener('click', reveal);
  <?php if ($autoPrint): ?>
  // Download PDF ke baad wapas aaye hain: paper kholo aur print window lao.
  reveal();
  <?php if (($_GET['mode'] ?? '') === 'bw'): ?>document.body.classList.add('print-bw');<?php endif; ?>
  setTimeout(function () { window.print(); }, 350);
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-bw'); });
  <?php endif; ?>
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
