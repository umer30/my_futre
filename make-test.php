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
$subject = null; $chapters = [];
if ($pdo && $selectedSubjectId) {
    $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id=s.class_id WHERE s.id=?');
    $st->execute([$selectedSubjectId]); $subject = $st->fetch() ?: null;
    if ($subject) {
        $st = $pdo->prepare('SELECT * FROM chapters WHERE subject_id=? ORDER BY sort_order, number');
        $st->execute([$selectedSubjectId]); $chapters = $st->fetchAll();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate']) && $pdo && $subject) {
    csrf_check();
    $chapterIds = array_map('intval', is_array($_POST['chapter_ids'] ?? null) ? $_POST['chapter_ids'] : []);
    $mcqCount = max(0, min(50, (int)($_POST['mcq_count'] ?? 10)));
    $shortCount = max(0, min(50, (int)($_POST['short_count'] ?? 5)));
    $longCount = max(0, min(20, (int)($_POST['long_count'] ?? 2)));
    $medium = in_array($_POST['medium'] ?? 'dual', ['dual','english','urdu'], true) ? $_POST['medium'] : 'dual';
    $answerKey = !empty($_POST['answer_key']);
    $timeMinutes = max(10, min(300, (int)($_POST['time_minutes'] ?? 40)));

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
            $watermarked = !has_active_subscription($user, (int)$subject['class_id']);
            $paperCode = save_generated_paper($pdo, $user, $subject, $allowed,
                ['mcq' => $mcqCount, 'short' => $shortCount, 'long' => $longCount, 'time_minutes' => $timeMinutes],
                $all, $medium, $answerKey, $watermarked);
            $paper = [
                'mcqs'=>$mcqs,'shorts'=>$shorts,'longs'=>$longs,'total_marks'=>$totalMarks,
                'time'=>$timeMinutes,'medium'=>$medium,'answer_key'=>$answerKey,
                'code'=>$paperCode,'watermarked'=>$watermarked,
            ];
        }
    }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if ($error) echo '<div class="alert err no-print">' . e($error) . '</div>';
foreach ($warnings as $w) echo '<div class="alert no-print">' . e($w) . '</div>';
?>
<h1 class="no-print">Create your own test</h1>
<form method="get" class="no-print">
<label>Subject</label>
<select name="subject_id" onchange="this.form.submit()">
<?php foreach ($subjects as $s): ?>
  <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id']===$selectedSubjectId?'selected':'' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
<?php endforeach; ?>
</select>
</form>
<?php if ($subject): ?>
<form method="post" class="no-print">
<?= csrf_field() ?>
<input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
<label>Chapters select karo</label>
<?php if (!$chapters): ?><p>Is subject ke chapters abhi nahi hain.</p><?php endif; ?>
<?php foreach ($chapters as $ch): $open = can_access_chapter($user, $ch, (int)$subject['class_id']); ?>
  <div><label style="font-weight:normal">
    <input type="checkbox" name="chapter_ids[]" value="<?= (int)$ch['id'] ?>"
      <?= (!$open) ? 'disabled' : '' ?>
      <?= ((int)($_GET['chapter_id'] ?? 0) === (int)$ch['id'] || in_array((int)$ch['id'], array_map('intval', $_POST['chapter_ids'] ?? []), true)) ? 'checked' : '' ?>>
    Chapter <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?>
    <?php if (!empty($ch['is_free'])): ?><span class="badge free">Free</span>
    <?php elseif ($open): ?><span class="badge pro">Pro unlocked</span>
    <?php else: ?><span class="badge lock">Pro locked</span><?php endif; ?>
  </label></div>
<?php endforeach; ?>
<div class="grid">
  <div><label>MCQ count</label><input type="number" name="mcq_count" min="0" max="50" value="<?= e($_POST['mcq_count'] ?? 10) ?>"></div>
  <div><label>Short questions</label><input type="number" name="short_count" min="0" max="50" value="<?= e($_POST['short_count'] ?? 5) ?>"></div>
  <div><label>Long questions</label><input type="number" name="long_count" min="0" max="20" value="<?= e($_POST['long_count'] ?? 2) ?>"></div>
  <div><label>Time (minutes)</label><input type="number" name="time_minutes" min="10" max="300" step="5" value="<?= e($_POST['time_minutes'] ?? 40) ?>"></div>
</div>
<label>Medium</label>
<select name="medium">
  <option value="dual">Dual (English + Urdu)</option>
  <option value="english" <?= (($_POST['medium'] ?? '')==='english')?'selected':'' ?>>English only</option>
  <option value="urdu" <?= (($_POST['medium'] ?? '')==='urdu')?'selected':'' ?>>Urdu only</option>
</select>
<label style="font-weight:normal"><input type="checkbox" name="answer_key" value="1" <?= !empty($_POST['answer_key'])?'checked':'' ?>> Answer key bhi dikhao (MCQ)</label>
<p><button class="btn" type="submit" name="generate" value="1">Generate paper</button></p>
<?php endif; ?>
</form>

<?php if ($paper && $subject): ?>
<div class="no-print"><button class="btn" onclick="window.print()">Print / Save as PDF</button> <?= word_download_form($user, (int)$subject['class_id'], (string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key']) ?></div>
<?php render_paper([
    'subject' => $subject, 'user' => $user, 'title' => 'Create Your Own Test',
    'mcqs' => $paper['mcqs'], 'shorts' => $paper['shorts'], 'longs' => $paper['longs'], 'others' => [],
    'total_marks' => $paper['total_marks'], 'time' => $paper['time'], 'medium' => $paper['medium'],
    'answer_key' => $paper['answer_key'], 'code' => $paper['code'], 'watermarked' => $paper['watermarked'],
    'bubble_sheet' => true,
]); ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
