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
    $chapterIds = array_map('intval', $_POST['chapter_ids'] ?? []);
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
        $pick = function (string $type, int $count) use ($pdo, $allowed, &$warnings): array {
            if ($count === 0) return [];
            $in = implode(',', array_fill(0, count($allowed), '?'));
            // Balanced-ish: random order across selected chapters.
            $st = $pdo->prepare("SELECT * FROM questions WHERE chapter_id IN ($in) AND type=? AND is_active=1 ORDER BY RAND() LIMIT " . (int)$count);
            $st->execute(array_merge($allowed, [$type]));
            $rows = $st->fetchAll();
            if (count($rows) < $count) {
                $warnings[] = ucfirst($type) . ': sirf ' . count($rows) . ' sawal mile, ' . $count . ' mange thay. Question bank mein aur sawal add karo (Admin > Questions).';
            }
            return $rows;
        };
        $mcqs = $pick('mcq', $mcqCount);
        $shorts = $pick('short', $shortCount);
        $longs = $pick('long', $longCount);
        $all = array_merge($mcqs, $shorts, $longs);
        if (!$all) {
            $error = 'In chapters mein abhi koi sawal nahi hai. Seed sample import karo ya admin se sawal add karo.';
        } else {
            $totalMarks = 0;
            foreach ($all as $q) $totalMarks += (float)$q['marks'];
            $paperCode = (string)random_int(1000, 9999);
            $watermarked = !has_active_subscription($user, (int)$subject['class_id']);
            try {
                $st = $pdo->prepare('INSERT INTO generated_papers (user_id,subject_id,chapter_ids_json,pattern_json,question_ids_json,medium,layout,answer_key,paper_code,is_watermarked) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $st->execute([
                    $user ? (int)$user['id'] : null, (int)$subject['id'],
                    json_encode($allowed),
                    json_encode(['mcq'=>$mcqCount,'short'=>$shortCount,'long'=>$longCount,'time_minutes'=>$timeMinutes]),
                    json_encode(array_map(fn($q) => (int)$q['id'], $all)),
                    $medium, 'normal', $answerKey ? 1 : 0, $paperCode, $watermarked ? 1 : 0,
                ]);
            } catch (Throwable $ex) { /* preview still works even if save fails */ }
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
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
foreach ($warnings as $w) echo '<div class="alert">' . e($w) . '</div>';
?>
<h1>Create your own test</h1>
<form method="post" class="no-print">
<?= csrf_field() ?>
<label>Subject</label>
<select name="subject_id" onchange="this.form.submit()">
<?php foreach ($subjects as $s): ?>
  <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id']===$selectedSubjectId?'selected':'' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
<?php endforeach; ?>
</select>
<?php if ($subject): ?>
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

<?php if ($paper && $subject):
  $showEn = $paper['medium'] !== 'urdu';
  $showUr = $paper['medium'] !== 'english';
  $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
?>
<div class="no-print"><button class="btn" onclick="window.print()">Print / Save as PDF</button> <?= word_download_form($user, (int)$subject['class_id'], (string)$paper['code'], (string)$paper['medium'], (bool)$paper['answer_key']) ?></div>
<div class="paper">
  <?php if ($paper['watermarked']): ?><div class="watermark">FREE SAMPLE</div><?php endif; ?>
  <?php if ($user && !empty($user['logo_path'])): ?><p style="text-align:center"><img src="<?= e($user['logo_path']) ?>" alt="logo" style="max-height:70px"></p><?php endif; ?>
  <h2><?= e($instName) ?></h2>
  <?php if ($user && (!empty($user['address']) || !empty($user['phone']))): ?><h3><?= e($user['address'] ?? '') ?> <?= e($user['phone'] ?? '') ?></h3><?php endif; ?>
  <h3><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?> Test</h3>
  <div class="meta">
    <span>Name: ____________</span><span>Roll No: ______</span><span>Section: ______</span><span>Date: __________</span>
  </div>
  <div class="meta">
    <span>Total Marks: <?= e(rtrim(rtrim(number_format($paper['total_marks'],2),'0'),'.')) ?></span>
    <span>Time: <?= (int)$paper['time'] ?> minutes</span>
    <span>Obtained: ______</span><span>Paper Code: <?= e($paper['code']) ?></span>
  </div>

  <?php if ($paper['mcqs']): ?>
  <h3>Section A — MCQs</h3>
  <?php foreach ($paper['mcqs'] as $i => $q): $opts = json_decode($q['options_json'] ?? '{}', true) ?: []; ?>
    <p><b>Q<?= $i+1 ?>.</b>
      <?php if ($showEn): ?><?= e($q['text_en']) ?><?php endif; ?>
      <?php if ($showUr && !empty($q['text_ur'])): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?>
      (<?= e($q['marks']) ?>)</p>
    <div class="opts">
    <?php foreach (['A','B','C','D'] as $letter): if (!isset($opts[$letter])) continue; ?>
      <div><?= $letter ?>)
        <?php if ($showEn): ?><?= e($opts[$letter]['en'] ?? '') ?><?php endif; ?>
        <?php if ($showUr && !empty($opts[$letter]['ur'])): ?><span class="urdu"><?= e($opts[$letter]['ur']) ?></span><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($paper['shorts']): ?>
  <h3>Section B — Short Questions</h3>
  <?php foreach ($paper['shorts'] as $i => $q): ?>
    <p><b>Q<?= $i+1 ?>.</b>
      <?php if ($showEn): ?><?= e($q['text_en']) ?><?php endif; ?>
      <?php if ($showUr && !empty($q['text_ur'])): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?>
      (<?= e($q['marks']) ?>)</p>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($paper['longs']): ?>
  <h3>Section C — Long Questions</h3>
  <?php foreach ($paper['longs'] as $i => $q): ?>
    <p><b>Q<?= $i+1 ?>.</b>
      <?php if ($showEn): ?><?= e($q['text_en']) ?><?php endif; ?>
      <?php if ($showUr && !empty($q['text_ur'])): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?>
      (<?= e($q['marks']) ?>)</p>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($paper['answer_key'] && $paper['mcqs']): ?>
  <h3>MCQ Answer Key</h3>
  <table><tr><th>Q</th><th>Answer</th></tr>
  <?php foreach ($paper['mcqs'] as $i => $q): ?><tr><td><?= $i+1 ?></td><td><?= e($q['correct_option'] ?? '-') ?></td></tr><?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
