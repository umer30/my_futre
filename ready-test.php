<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Ready Test Paper';
$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);
$medium = paper_medium_from_request();
$answerKey = !empty($_GET['answer_key']);
$test = null; $subject = null; $warnings = []; $paper = null;

if ($pdo && $id) {
    $test = ready_test_row($pdo, $id);
    if ($test) $subject = fetch_subject($pdo, (int)$test['subject_id']);
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$test || !$subject) {
    echo '<div class="alert err">Ready test nahi mila.</div>';
    include __DIR__ . '/includes/footer.php'; exit;
}

// Server-side entitlement — is_free flag + subscription, never a hidden field.
if (!can_access_ready_test($user, $test, (int)$subject['class_id'])) {
    ?>
<p><a href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>">Ready Tests</a> / <?= e($test['title']) ?></p>
<h1><?= e($test['title']) ?></h1>
<div class="alert err">Ye <b>Pro</b> test hai aur aapke account par <?= e($subject['class_label']) ?> ki active subscription nahi hai.
<a href="<?= e(go_pro_url((int)$subject['class_id'])) ?>">Go Pro — <?= e($subject['class_label']) ?> unlock karo</a> — payment approve hone ke baad ye test khul jayega.</div>
    <?php
    include __DIR__ . '/includes/footer.php'; exit;
}

$rb = ready_test_build($pdo, $test, $subject, (string)($_GET['smart'] ?? '1') !== '0');
$warnings = array_merge($warnings, $rb['warnings']);
$chapterIds = $rb['chapter_ids']; $questions = $rb['questions']; $parts = $rb['parts'];
$totalMarks = $rb['total_marks']; $time = $rb['time']; $attemptNote = $rb['attempt_note'];
$smart = $rb['smart']; $smartHit = $rb['smart_hit']; $smartAll = $rb['smart_all']; $smartDrop = $rb['smart_drop'];
$smartOn = $rb['smart_on']; $smartQs = $rb['smart_qs'];
$watermarked = !has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']);

// Save a generated_papers record once per session per test+options, so dashboard/recent works
// without a new row on every refresh/medium toggle.
$code = 'RT-' . (int)$test['id'];
$sessionKey = 'ready_paper_' . (int)$test['id'] . '_' . (int)($user['id'] ?? 0) . '_' . $medium . '_' . ($answerKey ? '1' : '0') . '_' . md5(implode(',', array_map(fn($q) => (int)$q['id'], $questions)));
// Stateless hits (bot / crawler / load test — request ke saath session cookie nahi) par DB write nahi:
// woh 'RT-<id>' code ke saath paper dekhte hain. Guest inserts per IP bhi limit mein.
$canPersist = $user || isset($_COOKIE[session_name()]);
if ($questions && $canPersist) {
    if (!empty($_SESSION[$sessionKey])) {
        $code = (string)$_SESSION[$sessionKey];
    } else {
        $guestKeys = $user ? [] : rate_limit_keys(null);
        if ($user || !rate_limit_exceeded('guest_paper', $guestKeys)) {
            $code = save_generated_paper($pdo, $user, $subject, $chapterIds,
                ['ready_test_id' => (int)$test['id'], 'category' => $test['category'], 'time_minutes' => $time]
                    + ($smartOn ? ['smart' => (int)$smart['year']] : []),
                $questions, $medium, $answerKey, $watermarked);
            if (!$user) rate_limit_hit('guest_paper', $guestKeys);
            $_SESSION[$sessionKey] = $code;
        }
    }
}
// Save (waqax #18): ready test ke sawal fixed hain, is liye isi page ka link dobara wahi paper deta hai.
$rtSelf = 'ready-test.php?id=' . (int)$test['id'] . '&medium=' . rawurlencode((string)$medium) . ($answerKey ? '&answer_key=1' : '') . $smartQs;
$rtKey = 'rt' . (int)$test['id'] . '-' . $medium . ($answerKey ? '-k' : '') . $smartQs;
?>
<a class="back-pill no-print" href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>"><small>&larr; Back</small><b><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?> tests</b></a>
<nav class="breadcrumb no-print"><a href="index.php">Home</a><span class="sep">/</span><a href="class.php?id=<?= (int)$subject['class_id'] ?>"><?= e($subject['class_label']) ?></a><span class="sep">/</span><a href="subject.php?id=<?= (int)$subject['id'] ?>"><?= e($subject['name']) ?></a><span class="sep">/</span><a href="ready-tests.php?subject_id=<?= (int)$subject['id'] ?>&category=<?= e($test['category']) ?>">Ready Tests</a><span class="sep">/</span><span class="here"><?= e($test['title']) ?></span></nav>
<h1 class="no-print" style="font-size:28px"><?= e($test['title']) ?>
  <?php if (!empty($test['is_free'])): ?><span class="badge free">Free</span><?php else: ?><span class="badge pro">Pro</span><?php endif; ?>
</h1>
<?php foreach ($warnings as $w) echo '<div class="alert no-print">' . e($w) . '</div>'; ?>
<?php if ($smartAll): ?><div class="alert no-print smart-alert"><b><?= e(smart_label($smart)) ?>:</b> is test ke chapters board exam mein nahi aayenge. <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>#smart">Tafseel dekho</a></div><?php endif; ?>

<div class="paper-layout">
<?= paper_opts_start() ?><aside class="paper-side no-print"><?= paper_opts_head() ?>
  <div class="lbl">Medium</div>
  <span class="segmented" role="group" aria-label="Medium">
    <a class="<?= $medium === 'dual' ? 'active' : '' ?>" href="ready-test.php?id=<?= (int)$test['id'] ?>&medium=dual<?= $answerKey ? '&answer_key=1' : '' ?><?= $smartQs ?>">Dual</a>
    <a class="<?= $medium === 'english' ? 'active' : '' ?>" href="ready-test.php?id=<?= (int)$test['id'] ?>&medium=english<?= $answerKey ? '&answer_key=1' : '' ?><?= $smartQs ?>">English</a>
    <a class="<?= $medium === 'urdu' ? 'active' : '' ?>" href="ready-test.php?id=<?= (int)$test['id'] ?>&medium=urdu<?= $answerKey ? '&answer_key=1' : '' ?><?= $smartQs ?>">Urdu</a>
  </span>
  <div class="lbl">Answer key</div>
  <div class="switch-row"><span>Answer key dikhao</span>
    <label class="switch"><input type="checkbox" <?= $answerKey ? 'checked' : '' ?> onchange="var u='ready-test.php?id=<?= (int)$test['id'] ?>&medium=<?= e($medium) ?><?= $smartQs ?>'+(this.checked?'&answer_key=1':'');if(history.state&&history.state.tsSheet)location.replace(u);else location.href=u"><i></i></label>
  </div>
  <?php if ($smartHit && !$smartAll): ?>
  <div class="lbl"><?= e(smart_label($smart)) ?></div>
  <div class="switch-row"><span>Sirf smart syllabus</span>
    <label class="switch"><input type="checkbox" <?= $smartOn ? 'checked' : '' ?> aria-label="<?= e(smart_label($smart)) ?>: sirf exam wale chapters" onchange="var u='ready-test.php?id=<?= (int)$test['id'] ?>&medium=<?= e($medium) ?><?= $answerKey ? '&answer_key=1' : '' ?>'+(this.checked?'':'&smart=0');if(history.state&&history.state.tsSheet)location.replace(u);else location.href=u"><i></i></label>
  </div>
  <p class="hint"><?= (int)$smartDrop ?> chapter board exam mein nahi; switch on ho to paper sirf exam wale chapters se banta hai (default on). <a href="syllabus.php?subject_id=<?= (int)$subject['id'] ?>#smart">Tafseel</a></p>
  <?php endif; ?>
  <?= paper_code_switch() ?>
  <div class="lbl">Download / Print</div>
  <button class="btn red" type="button" onclick="window.print()" data-pb-pdf>Print / Save as PDF</button>
  <?php if ($questions): ?><?= paper_save_button($subject, (string)$test['title'], $rtSelf, (float)$totalMarks, (string)$medium, $rtKey) ?><?php endif; ?>
  <?php if ($questions): ?><?= word_download_form($user, (int)$subject['class_id'], (string)$code, (string)$medium, (bool)$answerKey) ?><?php endif; ?>
  <a class="btn ghost" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(urlencode($test['title'] . ' — ' . $subject['class_label'] . ' ' . $subject['name'] . ' test paper')) ?>">WhatsApp share</a>
  <p class="hint">Word download Pro feature hai (rozana limit ke saath). PDF ke liye Print mein &ldquo;Save as PDF&rdquo; chuno.</p>
</aside></div>
<div class="paper-panel">
  <div class="paper-toolbar no-print">
    <span class="status-pill">&#10003; Paper tayyar hai</span>
    <span class="meta-pill"><?= e(number_format($totalMarks)) ?> marks</span>
    <span class="meta-pill"><?= (int)$time ?> min</span>
    <?php if ($smartOn): ?><span class="meta-pill smart-pill"><?= e(smart_label($smart)) ?></span><?php endif; ?>
    <span class="spacer"></span>
    <?php if ($questions): ?><?= paper_save_button($subject, (string)$test['title'], $rtSelf, (float)$totalMarks, (string)$medium, $rtKey, 'btn small ghost', false) ?><?php endif; ?>
    <button class="btn small red" type="button" onclick="window.print()">Print</button>
    <button class="btn small" type="button" onclick="window.print()">PDF</button>
  </div>

<?php if (!$questions): ?>
<div class="alert">Is test ke chapters mein abhi sawal nahi hain. Admin se sawal add/import karwao, phir ye paper banega.</div>
<?php else: ?>
<?= paper_edit_cta((string)$code, (string)$medium, (bool)$answerKey, $user, (int)$subject['class_id']) ?>
<?php render_paper([
    'subject' => $subject, 'user' => $user, 'title' => $test['title'],
    'mcqs' => $parts['mcqs'], 'shorts' => $parts['shorts'], 'longs' => $parts['longs'], 'others' => $parts['others'],
    'total_marks' => $totalMarks, 'time' => $time, 'medium' => $medium,
    'answer_key' => $answerKey, 'code' => $code, 'watermarked' => $watermarked,
    'attempt_note' => trim($attemptNote), 'bubble_sheet' => true,
    'syllabus_line' => category_label((string)($test['category'] ?? '')) . ' test' . ($smartOn ? ' · ' . smart_label($smart) : ''),
    'short_attempt' => (int)($test['short_attempt'] ?? 0),
    'short_total' => (int)($test['short_total'] ?? 0),
    'long_attempt' => (int)($test['long_attempt'] ?? 0),
    'long_total' => (int)($test['long_total'] ?? 0),
]); ?>
<?= paper_action_bar() ?>
<?php endif; ?>
</div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
