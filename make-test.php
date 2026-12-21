<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Create your own test';
$pdo = db(); $user = current_user();
$error = null; $paper = null; $warnings = [];

$subjects = [];
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id ORDER BY c.sort_order, s.sort_order')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
}
$selectedSubjectId = (int)($_POST['subject_id'] ?? $_GET['subject_id'] ?? 0);
if (!$selectedSubjectId && $subjects) {
    // Default to Class 9 Physics if present (it has sample questions).
    foreach ($subjects as $s) if ($s['slug'] === 'physics' && (int)$s['class_id'] === 1) { $selectedSubjectId = (int)$s['id']; break; }
    if (!$selectedSubjectId) $selectedSubjectId = (int)$subjects[0]['id'];
}
$subject = null; $chapters = []; $qStats = ['mcq' => 0, 'short' => 0, 'long' => 0, 'total' => 0];
if ($pdo && $selectedSubjectId) {
    $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id WHERE s.id=?');
    $st->execute([$selectedSubjectId]); $subject = $st->fetch() ?: null;
    if ($subject) {
        $st = $pdo->prepare('SELECT * FROM chapters WHERE subject_id=? ORDER BY sort_order, number');
        $st->execute([$selectedSubjectId]); $chapters = $st->fetchAll();
        // Subject ke kul (active) sawal, type-wise — Step 1 mein dikhte hain.
        $st = $pdo->prepare('SELECT q.type, COUNT(*) AS n FROM questions q JOIN chapters ch ON ch.id = q.chapter_id WHERE ch.subject_id = ? AND q.is_active = 1 GROUP BY q.type');
        $st->execute([$selectedSubjectId]);
        foreach ($st->fetchAll() as $r) { $qStats[$r['type']] = (int)$r['n']; $qStats['total'] += (int)$r['n']; }
    }
}
$smart = $subject ? smart_syllabus($pdo, (int)$subject['id']) : null;
$smartOn = false;
// Smart mode default on (20 Dec): page khulte hi board ka smart syllabus; teacher band kare to POST ke baad band rahe.
$smartUi = $smart !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate']) && $pdo && $subject) {
    csrf_check();
    $chapterIds = array_map('intval', is_array($_POST['chapter_ids'] ?? null) ? $_POST['chapter_ids'] : []);
    $mcqCount = max(0, min(50, (int)($_POST['mcq_count'] ?? 10)));
    $shortCount = max(0, min(50, (int)($_POST['short_count'] ?? 5)));
    $longCount = max(0, min(20, (int)($_POST['long_count'] ?? 2)));
    $medium = in_array($_POST['medium'] ?? 'dual', ['dual','english','urdu'], true) ? $_POST['medium'] : 'dual';
    $answerKey = !empty($_POST['answer_key']);
    $timeMinutes = max(10, min(300, (int)($_POST['time_minutes'] ?? 40)));
    // Smart Syllabus: poore nikale gaye chapters server-side bhi hatao.
    $smartOn = $smart !== null && !empty($_POST['smart']);
    $smartUi = $smartOn;
    if ($smartOn) {
        $kept = smart_filter_chapter_ids($smart, $chapterIds);
        $dropped = array_values(array_diff($chapterIds, $kept));
        if ($dropped) {
            $nums = [];
            foreach ($chapters as $ch) if (in_array((int)$ch['id'], $dropped, true)) $nums[] = (int)$ch['number'];
            $warnings[] = smart_label($smart) . ': chapter ' . implode(', ', $nums) . ' exam mein nahi, is liye paper mein shamil nahi kiya.';
        }
        $chapterIds = $kept;
    }

    // Entitlement: drop locked chapters server-side.
    $chapterById = [];
    foreach ($chapters as $ch) $chapterById[(int)$ch['id']] = $ch;
    $allowed = [];
    foreach ($chapterIds as $cid) {
        if (!isset($chapterById[$cid])) continue;
        if (can_access_chapter($user, $chapterById[$cid], (int)$subject['class_id'])) $allowed[] = $cid;
        else $warnings[] = 'Chapter ' . (int)$chapterById[$cid]['number'] . ' Pro hai — paper mein shamil nahi kiya. Go Pro ke liye Plans dekho.';
    }
    if (!$allowed) {
        $error = 'Kam se kam ek open (Free ya Pro-unlocked) chapter select karo.';
    } else {
        $mcqs = pick_questions($pdo, $allowed, 'mcq', $mcqCount, $warnings);
        $shorts = pick_questions($pdo, $allowed, 'short', $shortCount, $warnings);
        $longs = pick_questions($pdo, $allowed, 'long', $longCount, $warnings);
        $all = array_merge($mcqs, $shorts, $longs);
        if (!$all) {
            $error = 'In chapters mein abhi koi sawal nahi hai. Admin se sawal add/import karwao, phir test banega.';
        } else {
            $totalMarks = 0;
            foreach ($all as $q) $totalMarks += (float)$q['marks'];
            $watermarked = !has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']);
            $paperCode = save_generated_paper($pdo, $user, $subject, $allowed,
                ['mcq' => $mcqCount, 'short' => $shortCount, 'long' => $longCount, 'time_minutes' => $timeMinutes]
                    + ($smartOn ? ['smart' => (int)$smart['year']] : []),
                $all, $medium, $answerKey, $watermarked);
            $paper = [
                'mcqs'=>$mcqs,'shorts'=>$shorts,'longs'=>$longs,'total_marks'=>$totalMarks,
                'time'=>$timeMinutes,'medium'=>$medium,'answer_key'=>$answerKey,
                'code'=>$paperCode,'watermarked'=>$watermarked,
                'syllabus_line'=>$smartOn ? smart_label($smart) : '',
            ];
        }
    }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if ($error) echo '<div class="alert err no-print">' . e($error) . '</div>';
foreach ($warnings as $w) echo '<div class="alert no-print">' . e($w) . '</div>';
?>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><?php if ($subject): ?><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><?php endif; ?><span class="sep">/</span><span class="here">Create your own test</span></nav>
<h1 class="no-print">Create your own test</h1>
<div class="steps no-print">
  <span class="step on"><b>1</b> Subject</span>
  <span class="step on"><b>2</b> Chapters</span>
  <span class="step on"><b>3</b> Pattern</span>
  <span class="step"><b>4</b> Paper</span>
</div>

<div class="wizard no-print">
<h2>Step 1 — Class aur subject</h2>
<form data-ajax-form method="get">
<label for="f-subject-id">Subject</label>
<select id="f-subject-id" name="subject_id" onchange="this.form.requestSubmit()">
<?php foreach ($subjects as $s): ?>
  <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id']===$selectedSubjectId?'selected':'' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
<?php endforeach; ?>
</select>
</form>
<?php if ($subject): ?><p class="hint subject-qcount"><b><?= count($chapters) ?> chapters · <?= number_format($qStats['total']) ?> sawal</b>
  (<?= number_format($qStats['mcq']) ?> MCQ · <?= number_format($qStats['short']) ?> short · <?= number_format($qStats['long']) ?> long)</p><?php endif; ?>
</div>
<?php if ($subject): ?>
<form method="post" class="no-print" id="make-form">
<?= csrf_field() ?>
<input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
<input type="hidden" name="smart" id="f-smart" value="<?= $smartUi ? '1' : '0' ?>">

<div class="wizard">
<h2>Step 2 — Chapters chuno</h2>
<p class="hint">Single chapter, multiple chapters, ya full book — locked (Pro) chapters Go Pro ke baghair select nahi hote.</p>
<div class="mode-row">
  <button type="button" class="mode-btn" data-mode="single">Single chapter<small>sirf ek chapter tick hoga</small></button>
  <button type="button" class="mode-btn on" data-mode="multi">Multiple chapters<small>jitne chaho tick karo</small></button>
  <button type="button" class="mode-btn" data-mode="full">Full book<small>saray open chapters</small></button>
  <?php if ($smart): ?><button type="button" class="mode-btn smart-mode" data-mode="smart"><?= e(smart_label($smart)) ?><small>board ka smart syllabus</small></button><?php endif; ?>
  <button type="button" class="mode-btn" id="ch-clear">Clear<small>sab untick</small></button>
</div>
<?php if ($smart): ?><p class="hint smart-hint"><b><?= e(smart_label($smart)) ?>:</b>
  <?= $smart['excluded'] ? count($smart['excluded']) . ' chapter poore exam mein nahi, button dabane par woh untick ho jate hain.' : 'Koi poora chapter nahi nikla.' ?>
  <?= $smart['partial'] ? 'Kuch chapters ke topics aur exercise sawal bhi nahi.' : '' ?>
  <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>#smart">Tafseel dekho</a></p><?php endif; ?>
<?php if (!$chapters): ?><div class="empty-state"><h3>Is subject ke chapters abhi nahi hain</h3><p>Chapters add hote hi yahan se test ban sakega. Tab tak doosra subject chuno.</p></div><?php endif; ?>
<div class="chapter-picker">
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
  <label class="chapter-pick<?= $open ? '' : ' locked' ?>">
    <input type="checkbox" class="ch-check" name="chapter_ids[]" value="<?= (int)$ch['id'] ?>"<?= smart_is_excluded($smart, (int)$ch['id']) ? ' data-smart-out="1"' : '' ?>
      <?= (!$open) ? 'disabled' : '' ?>
      <?= ((int)($_GET['chapter_id'] ?? 0) === (int)$ch['id'] || in_array((int)$ch['id'], array_map('intval', is_array($_POST['chapter_ids'] ?? null) ? $_POST['chapter_ids'] : []), true)) ? 'checked' : '' ?>>
    <span>Chapter <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?>
    <span class="cp-meta"><?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
    <?php elseif ($open): ?><span class="badge pro">Pro unlocked</span>
    <?php else: ?><span class="badge lock">Pro locked — Go Pro</span><?php endif; ?><?= smart_chapter_badge($smart, (int)$ch['id']) ?></span></span>
  </label>
<?php endforeach; ?>
</div>
</div>

<div class="wizard">
<h2>Step 3 — Pattern chuno</h2>
<p class="hint">Ready pattern select karo, ya neeche counts khud set karke apna pattern banao. Sawal select kiye chapters mein barabar taqseem hote hain.</p>
<div class="preset-row">
  <button type="button" class="mode-btn preset" data-mcq="10" data-short="5" data-long="2" data-time="40">Chapter test<small>30 marks · 40 min</small></button>
  <button type="button" class="mode-btn preset" data-mcq="12" data-short="8" data-long="2" data-time="60">Two-chapter<small>40 marks · 60 min</small></button>
  <button type="button" class="mode-btn preset" data-mcq="15" data-short="10" data-long="3" data-time="120">Board style<small>60 marks · 2 ghantay</small></button>
  <button type="button" class="mode-btn preset" data-mcq="30" data-short="0" data-long="0" data-time="40">Sirf MCQ<small>30 marks · 40 min</small></button>
</div>
<div class="grid">
  <div><label for="f-mcq">MCQ count</label><input type="number" id="f-mcq" name="mcq_count" min="0" max="50" value="<?= e(is_scalar($_POST['mcq_count'] ?? null) ? $_POST['mcq_count'] : 10) ?>"></div>
  <div><label for="f-short">Short questions</label><input type="number" id="f-short" name="short_count" min="0" max="50" value="<?= e(is_scalar($_POST['short_count'] ?? null) ? $_POST['short_count'] : 5) ?>"></div>
  <div><label for="f-long">Long questions</label><input type="number" id="f-long" name="long_count" min="0" max="20" value="<?= e(is_scalar($_POST['long_count'] ?? null) ? $_POST['long_count'] : 2) ?>"></div>
  <div><label for="f-time">Time (minutes)</label><input type="number" id="f-time" name="time_minutes" min="10" max="300" step="5" value="<?= e(is_scalar($_POST['time_minutes'] ?? null) ? $_POST['time_minutes'] : 40) ?>"></div>
</div>
<label for="f-medium">Medium</label>
<select id="f-medium" name="medium">
  <option value="dual">Dual (English + Urdu)</option>
  <option value="english" <?= (($_POST['medium'] ?? '')==='english')?'selected':'' ?>>English only</option>
  <option value="urdu" <?= (($_POST['medium'] ?? '')==='urdu')?'selected':'' ?>>Urdu only</option>
</select>
<label style="font-weight:normal"><input type="checkbox" name="answer_key" value="1" <?= !empty($_POST['answer_key'])?'checked':'' ?>> Answer key bhi dikhao (MCQ)</label>
<div class="summary-bar">
  <span><b id="sum-chapters">0</b> chapters · takreeban <b id="sum-marks">0</b> marks · <b id="sum-time">40</b> min</span>
  <span class="summary-hint" id="sum-hint">Pehle kam az kam ek chapter chuno</span>
  <button class="btn amber" id="gen-btn" type="submit" name="generate" value="1">Generate paper</button>
</div>
</div>
</form>
<script>
(function(){
  var checks=[].slice.call(document.querySelectorAll('.ch-check'));
  var smartIn=document.getElementById('f-smart');
  var mode='multi';
  function setMode(m){
    mode=m;
    document.querySelectorAll('[data-mode]').forEach(function(x){x.classList.toggle('on',x.getAttribute('data-mode')===m);});
    if(smartIn)smartIn.value=m==='smart'?'1':'0';
  }
  function openChecks(){return checks.filter(function(c){return !c.disabled;});}
  function sync(){
    var n=checks.filter(function(c){return c.checked;}).length;
    var mcq=+document.getElementById('f-mcq').value||0, sh=+document.getElementById('f-short').value||0, lg=+document.getElementById('f-long').value||0;
    document.getElementById('sum-chapters').textContent=n;
    document.getElementById('sum-marks').textContent=mcq+sh*2+lg*5;
    document.getElementById('sum-time').textContent=document.getElementById('f-time').value||0;
    // 0 chapters par Generate band, wajah saath (server bhi check karta hai)
    document.getElementById('gen-btn').disabled=n===0;
    document.getElementById('sum-hint').hidden=n>0;
  }
  document.querySelectorAll('[data-mode]').forEach(function(b){b.addEventListener('click',function(){
    setMode(b.getAttribute('data-mode'));
    if(mode==='full'){openChecks().forEach(function(c){c.checked=true;});}
    // Smart: saray open chapters, siwaye un ke jo smart syllabus mein nahi
    if(mode==='smart'){openChecks().forEach(function(c){c.checked=!c.hasAttribute('data-smart-out');});}
    if(mode==='single'){var first=true;checks.forEach(function(c){if(c.checked&&first){first=false;}else{c.checked=false;}});}
    sync();
  });});
  document.getElementById('ch-clear').addEventListener('click',function(){checks.forEach(function(c){c.checked=false;});sync();});
  checks.forEach(function(c){c.addEventListener('change',function(){
    if(mode==='single'&&c.checked){checks.forEach(function(x){if(x!==c)x.checked=false;});}
    // Smart mode mein nikala hua chapter khud tick kiya: smart band, teacher ki marzi
    if(mode==='smart'&&c.checked&&c.hasAttribute('data-smart-out')){setMode('multi');}
    sync();
  });});
  document.querySelectorAll('.preset').forEach(function(b){b.addEventListener('click',function(){
    document.querySelectorAll('.preset').forEach(function(x){x.classList.toggle('on',x===b);});
    document.getElementById('f-mcq').value=b.getAttribute('data-mcq');
    document.getElementById('f-short').value=b.getAttribute('data-short');
    document.getElementById('f-long').value=b.getAttribute('data-long');
    document.getElementById('f-time').value=b.getAttribute('data-time');
    sync();
  });});
  ['f-mcq','f-short','f-long','f-time'].forEach(function(id){document.getElementById(id).addEventListener('input',sync);});
  // Smart default: koi chapter pehle se tick nahi (naya page) to smart wale open chapters tick;
  // link se aaya chapter (?chapter_id) agar smart mein nahi to smart band.
  if(smartIn&&smartIn.value==='1'){
    setMode('smart');
    var pre=checks.filter(function(c){return c.checked;});
    if(!pre.length){openChecks().forEach(function(c){c.checked=!c.hasAttribute('data-smart-out');});}
    else if(pre.some(function(c){return c.hasAttribute('data-smart-out');})){setMode('multi');}
  }
  sync();
})();
</script>
<?php endif; ?>

<?php if ($paper && $subject): ?>
<?= paper_opts_start() ?><div class="toolbar no-print"><?= paper_opts_head() ?><b>Paper tayyar hai</b>
  <button class="btn" onclick="window.print()" data-pb-pdf>Print / Save as PDF</button>
  <?php if ($svUrl = paper_saved_url((string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key'])): ?><?= paper_save_button($subject, 'Apna test', $svUrl, (float)$paper['total_marks'], (string)$paper['medium'], 'pe' . $paper['code']) ?><?php endif; ?>
  <?= paper_code_switch() ?>
  <?= word_download_form($user, (int)$subject['class_id'], (string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key']) ?>
  <a class="btn ghost" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(urlencode('Mera test paper tayyar hai — ' . $subject['class_label'] . ' ' . $subject['name'] . ' (' . $paper['code'] . ')')) ?>">WhatsApp share</a>
  <span class="chat-hint">Naya paper chahiye to upar Generate dobara dabao, sawal badal jayenge.</span>
</div></div>
<?= paper_action_bar() ?>
<?= paper_edit_cta((string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key'], $user, (int)$subject['class_id']) ?>
<?php render_paper([
    'subject' => $subject, 'user' => $user, 'title' => 'Create Your Own Test',
    'mcqs' => $paper['mcqs'], 'shorts' => $paper['shorts'], 'longs' => $paper['longs'], 'others' => [],
    'total_marks' => $paper['total_marks'], 'time' => $paper['time'], 'medium' => $paper['medium'],
    'answer_key' => $paper['answer_key'], 'code' => $paper['code'], 'watermarked' => $paper['watermarked'],
    'bubble_sheet' => true, 'syllabus_line' => $paper['syllabus_line'],
]); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
