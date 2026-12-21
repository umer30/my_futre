<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'MCQ Bank';
$pdo = db(); $user = current_user();
$error = null; $warnings = []; $paper = null;

$subjects = [];
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
}
$selectedSubjectId = (int)($_POST['subject_id'] ?? $_GET['subject_id'] ?? 0);
if (!$selectedSubjectId && $subjects) {
    foreach ($subjects as $s) if ($s['slug'] === 'physics' && (int)$s['class_id'] === 1) { $selectedSubjectId = (int)$s['id']; break; }
    if (!$selectedSubjectId) $selectedSubjectId = (int)$subjects[0]['id'];
}
$subject = null; $chapters = [];
if ($pdo && $selectedSubjectId) {
    $subject = fetch_subject($pdo, $selectedSubjectId);
    if ($subject) $chapters = fetch_chapters($pdo, $selectedSubjectId);
}
$smart = $subject ? smart_syllabus($pdo, (int)$subject['id']) : null;
$smartOn = false;
// Smart mode default on (20 Dec): multi mode ki list khulte hi smart wale chapters; teacher band kare to band rahe.
$smartUi = $smart !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate']) && $pdo && $subject) {
    csrf_check();
    $mode = ($_POST['mode'] ?? 'single') === 'multi' ? 'multi' : 'single';
    $medium = paper_medium_from_request();
    $answerKey = !empty($_POST['answer_key']);
    $chapterById = [];
    foreach ($chapters as $ch) $chapterById[(int)$ch['id']] = $ch;

    if ($mode === 'single') {
        $requested = [(int)($_POST['chapter_id'] ?? 0)];
        $count = 15;
    } else {
        $requested = array_map('intval', is_array($_POST['chapter_ids'] ?? null) ? $_POST['chapter_ids'] : []);
        $count = max(1, min(30, (int)($_POST['mcq_count'] ?? 30)));
        // Smart Syllabus (sirf multi mode): poore nikale gaye chapters server-side bhi hatao.
        $smartOn = $smart !== null && !empty($_POST['smart']);
        $smartUi = $smartOn;
        if ($smartOn) {
            $kept = smart_filter_chapter_ids($smart, $requested);
            $dropped = array_values(array_diff($requested, $kept));
            if ($dropped) {
                $nums = [];
                foreach ($chapters as $ch) if (in_array((int)$ch['id'], $dropped, true)) $nums[] = (int)$ch['number'];
                $warnings[] = smart_label($smart) . ': chapter ' . implode(', ', $nums) . ' exam mein nahi, is liye MCQ paper mein shamil nahi kiya.';
            }
            $requested = $kept;
        }
    }

    // Server-side entitlement: free chapters open to all, Pro chapters need subscription.
    $allowed = [];
    foreach ($requested as $cid) {
        if (!isset($chapterById[$cid])) continue;
        if (can_access_chapter($user, $chapterById[$cid], (int)$subject['class_id'])) {
            $allowed[] = $cid;
        } else {
            $warnings[] = 'Chapter ' . (int)$chapterById[$cid]['number'] . ' Pro hai — MCQ paper mein shamil nahi kiya. Go Pro ke liye Plans dekho.';
        }
    }
    $allowed = array_values(array_unique($allowed));

    if (!$allowed) {
        $error = 'Kam se kam ek open (Free ya Pro-unlocked) chapter select karo.';
    } else {
        $mcqs = pick_questions($pdo, $allowed, 'mcq', $count, $warnings, false);
        if (!$mcqs) {
            $error = 'In chapters mein abhi MCQ sawal nahi hain. Seed import karo ya admin se MCQ add/import karo.';
        } else {
            $totalMarks = 0;
            foreach ($mcqs as $q) $totalMarks += (float)$q['marks'];
            $watermarked = !has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']);
            $time = $mode === 'single' ? 20 : 40;
            $code = save_generated_paper($pdo, $user, $subject, $allowed,
                ['mcq_bank' => true, 'mode' => $mode, 'mcq_count' => $count, 'time_minutes' => $time]
                    + ($smartOn ? ['smart' => (int)$smart['year']] : []),
                $mcqs, $medium, $answerKey, $watermarked);
            $paper = [
                'mcqs' => $mcqs, 'total_marks' => $totalMarks, 'time' => $time,
                'medium' => $medium, 'answer_key' => $answerKey, 'code' => $code,
                'watermarked' => $watermarked,
                'syllabus_line' => $smartOn ? smart_label($smart) : '',
                'title' => 'MCQ Bank — ' . ($mode === 'single' ? 'Single Chapter (15 MCQs)' : 'Multi Chapter (' . $count . ' MCQs)'),
            ];
        }
    }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if ($error) echo '<div class="alert err no-print">' . e($error) . '</div>';
foreach ($warnings as $w) echo '<div class="alert no-print">' . e($w) . '</div>';
$preChapter = (int)($_GET['chapter_id'] ?? 0);
?>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><?php if ($subject): ?><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><?php endif; ?><span class="sep">/</span><span class="here">MCQ Bank</span></nav>
<h1 class="no-print">MCQ Bank</h1>
<div class="steps no-print"><span class="step on"><b>1</b> Subject</span><span class="step on"><b>2</b> Chapter(s)</span><span class="step"><b>3</b> MCQ paper</span></div>
<p class="no-print">Single chapter = 15 MCQs. Multi chapter = up to 30 MCQs. Free chapters sab ke liye open hain; Pro chapters ke liye us class ki subscription chahiye.</p>

<form data-ajax-form method="get" class="no-print">
  <label for="f-subject-id">Subject</label>
  <select id="f-subject-id" name="subject_id" onchange="this.form.requestSubmit()">
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $selectedSubjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if ($subject): ?>
<p class="no-print"><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></a> ·
<a href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>">Ready Tests</a> ·
<a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>">Syllabus Division</a></p>

<form method="post" class="no-print">
<?= csrf_field() ?>
<input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
<label for="mcq-mode">Mode</label>
<select name="mode" id="mcq-mode">
  <option value="single" <?= (($_POST['mode'] ?? '') === 'single') ? 'selected' : '' ?>>Single chapter — 15 MCQs</option>
  <option value="multi" <?= (($_POST['mode'] ?? '') === 'multi') ? 'selected' : '' ?>>Multi chapter — up to 30 MCQs</option>
</select>

<div id="mcq-single">
<label for="f-chapter-id">Single chapter (single mode ke liye)</label>
<select id="f-chapter-id" name="chapter_id">
  <?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
  <option value="<?= (int)$ch['id'] ?>" <?= $preChapter === (int)$ch['id'] ? 'selected' : '' ?> <?= $open ? '' : 'disabled' ?>>
    Chapter <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?> <?= !empty($ch['is_free']) ? '(Free)' : ($open ? '(Pro unlocked)' : '(Pro locked)') ?><?= smart_is_excluded($smart, (int)$ch['id']) ? ' · ' . e(smart_label($smart)) . ' mein nahi' : '' ?>
  </option>
  <?php endforeach; ?>
</select>
</div>
<div id="mcq-multi">
<label>Multi chapters (multi mode ke liye tick karo)</label>
<input type="hidden" name="smart" id="f-smart" value="<?= $smartUi ? '1' : '0' ?>">
<?php if ($smart): ?><p class="hint smart-hint"><button type="button" class="btn small ghost smart-pick" id="mcq-smart"><?= e(smart_label($smart)) ?> ke chapters tick karo</button>
  <?= $smart['excluded'] ? count($smart['excluded']) . ' chapter poore exam mein nahi.' : 'Koi poora chapter nahi nikla.' ?>
  <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>#smart">Tafseel dekho</a></p><?php endif; ?>
<div id="mcq-chapter-filter" data-chapter-choice-filter>
<?php if (!$chapters): ?><div class="empty-state"><h3>Is subject ke chapters abhi nahi hain</h3><p>Chapters add hote hi yahan MCQs mil jayenge. Tab tak doosra subject chuno.</p></div><?php endif; ?>
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
  <div data-chapter-option><label style="font-weight:normal">
    <input type="checkbox" name="chapter_ids[]" value="<?= (int)$ch['id'] ?>" <?= $open ? '' : 'disabled' ?><?= smart_is_excluded($smart, (int)$ch['id']) ? ' data-smart-out="1"' : '' ?>
      <?= ($preChapter === (int)$ch['id'] || in_array((int)$ch['id'], array_map('intval', $_POST['chapter_ids'] ?? []), true)) ? 'checked' : '' ?>>
    Chapter <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?>
    <?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
    <?php elseif ($open): ?><span class="badge pro">Pro unlocked</span>
    <?php else: ?><span class="badge lock">Pro locked</span><?php endif; ?>
    <?= smart_chapter_badge($smart, (int)$ch['id']) ?>
  </label></div>
<?php endforeach; ?>
</div>

<label for="f-mcq-count">MCQ count (multi mode, max 30)</label>
<input id="f-mcq-count" type="number" name="mcq_count" min="1" max="30" value="<?= e(is_scalar($_POST['mcq_count'] ?? null) ? $_POST['mcq_count'] : 30) ?>">
</div>
<script>
function syncMcqMode(){var m=document.getElementById('mcq-mode').value;
document.getElementById('mcq-single').style.display=m==='single'?'block':'none';
document.getElementById('mcq-multi').style.display=m==='multi'?'block':'none';}
document.getElementById('mcq-mode').addEventListener('change',syncMcqMode);syncMcqMode();
(function(){
  var btn=document.getElementById('mcq-smart'), smartIn=document.getElementById('f-smart');
  if(!btn||!smartIn)return;
  var boxes=[].slice.call(document.querySelectorAll('#mcq-chapter-filter input[type=checkbox]'));
  function mark(on){smartIn.value=on?'1':'0';btn.classList.toggle('on',on);}
  btn.addEventListener('click',function(){
    // Smart: saray open chapters, siwaye un ke jo smart syllabus mein nahi
    boxes.forEach(function(c){if(!c.disabled)c.checked=!c.hasAttribute('data-smart-out');});
    mark(true);
  });
  boxes.forEach(function(c){c.addEventListener('change',function(){
    if(c.checked&&c.hasAttribute('data-smart-out'))mark(false);
  });});
  // Smart default: multi list mein koi chapter tick nahi to smart wale open chapters tick;
  // pehle se tick chapter smart mein nahi to smart band.
  if(smartIn.value==='1'){
    var pre=boxes.filter(function(c){return c.checked;});
    if(!pre.length){boxes.forEach(function(c){if(!c.disabled)c.checked=!c.hasAttribute('data-smart-out');});mark(true);}
    else mark(!pre.some(function(c){return c.hasAttribute('data-smart-out');}));
  } else mark(false);
})();
</script>
<label for="f-medium">Medium</label>
<select id="f-medium" name="medium">
  <option value="dual">Dual (English + Urdu)</option>
  <option value="english" <?= (($_POST['medium'] ?? '') === 'english') ? 'selected' : '' ?>>English only</option>
  <option value="urdu" <?= (($_POST['medium'] ?? '') === 'urdu') ? 'selected' : '' ?>>Urdu only</option>
</select>
<label style="font-weight:normal"><input type="checkbox" name="answer_key" value="1" <?= !empty($_POST['answer_key']) ? 'checked' : '' ?>> Answer key bhi dikhao</label>
<p><button class="btn" type="submit" name="generate" value="1">Generate MCQ paper</button></p>
</form>
<?php endif; ?>

<?php if ($paper && $subject): ?>
<?= paper_opts_start() ?><div class="toolbar no-print"><?= paper_opts_head() ?><b>MCQ paper tayyar hai</b>
  <button class="btn" onclick="window.print()" data-pb-pdf>Print / Save as PDF</button>
  <?php if ($svUrl = paper_saved_url((string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key'])): ?><?= paper_save_button($subject, (string)$paper['title'], $svUrl, (float)$paper['total_marks'], (string)$paper['medium'], 'pe' . $paper['code']) ?><?php endif; ?>
  <?= paper_code_switch() ?>
  <?= word_download_form($user, (int)$subject['class_id'], (string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key']) ?>
  <a class="btn ghost" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(urlencode('MCQ practice paper — ' . $subject['class_label'] . ' ' . $subject['name'])) ?>">WhatsApp share</a>
</div></div>
<?= paper_action_bar() ?>
<?= paper_edit_cta((string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key'], $user, (int)$subject['class_id']) ?>
<?php render_paper([
    'subject' => $subject, 'user' => $user, 'title' => $paper['title'],
    'mcqs' => $paper['mcqs'], 'shorts' => [], 'longs' => [], 'others' => [],
    'total_marks' => $paper['total_marks'], 'time' => $paper['time'], 'medium' => $paper['medium'],
    'answer_key' => $paper['answer_key'], 'code' => $paper['code'], 'watermarked' => $paper['watermarked'],
    'bubble_sheet' => true, 'syllabus_line' => $paper['syllabus_line'],
]); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
