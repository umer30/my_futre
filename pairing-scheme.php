<?php
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'Pairing Scheme';
$pdo = db(); $user = current_user();

function pairing_data(PDO $pdo, int $subjectId): ?array {
    $subject = fetch_subject($pdo, $subjectId);
    if (!$subject) return null;
    $st = $pdo->prepare(
        "SELECT ch.*,
            SUM(q.type = 'mcq') AS mcq_count,
            SUM(q.type = 'short') AS short_count,
            SUM(q.type = 'long') AS long_count,
            COALESCE(SUM(q.marks), 0) AS bank_marks
         FROM chapters ch
         LEFT JOIN questions q ON q.chapter_id = ch.id AND q.is_active = 1
         WHERE ch.subject_id = ?
         GROUP BY ch.id
         ORDER BY ch.sort_order, ch.number"
    );
    $st->execute([$subjectId]);
    $chapters = $st->fetchAll();
    $pattern = null;
    try {
        $st = $pdo->prepare("SELECT * FROM patterns WHERE subject_id = ? AND category = 'full' ORDER BY total_marks DESC LIMIT 1");
        $st->execute([$subjectId]);
        $pattern = $st->fetch() ?: null;
    } catch (Throwable $ex) { $pattern = null; }
    $totalBankMarks = 0.0;
    foreach ($chapters as $ch) $totalBankMarks += (float)$ch['bank_marks'];
    return ['subject' => $subject, 'chapters' => $chapters, 'pattern' => $pattern, 'total_bank_marks' => $totalBankMarks];
}

function pairing_chapter_title(array $ch, string $medium): string {
    if ($medium === 'urdu' && !empty($ch['title_ur'])) return (string)$ch['title_ur'];
    if ($medium === 'dual' && !empty($ch['title_ur'])) return $ch['title_en'] . ' — ' . $ch['title_ur'];
    return (string)$ch['title_en'];
}

function pairing_render_table(array $data, string $medium): void {
    $pattern = $data['pattern'];
    $totalMarks = $pattern ? (int)$pattern['total_marks'] : 0;
    echo '<table><tr><th>Ch</th><th>Chapter</th><th>MCQ bank</th><th>Short bank</th><th>Long bank</th>'
       . '<th>Estimated weightage</th>' . ($totalMarks > 0 ? '<th>Estimated marks (of ' . $totalMarks . ')</th>' : '') . '</tr>';
    foreach ($data['chapters'] as $ch) {
        $share = $data['total_bank_marks'] > 0 ? (float)$ch['bank_marks'] / $data['total_bank_marks'] : 0;
        echo '<tr><td>' . (int)$ch['number'] . '</td>'
           . '<td>' . e(pairing_chapter_title($ch, $medium)) . '</td>'
           . '<td>' . (int)($ch['mcq_count'] ?? 0) . '</td>'
           . '<td>' . (int)($ch['short_count'] ?? 0) . '</td>'
           . '<td>' . (int)($ch['long_count'] ?? 0) . '</td>'
           . '<td>' . e(number_format($share * 100, 1)) . '%</td>'
           . ($totalMarks > 0 ? '<td>' . e(number_format($share * $totalMarks, 1)) . '</td>' : '')
           . '</tr>';
    }
    echo '</table>';
}

function pairing_pattern_line(?array $pattern): string {
    if (!$pattern) return 'Board pattern is subject ke liye abhi set nahi hai.';
    $bits = [];
    if ((int)$pattern['mcq_count'] > 0) $bits[] = 'MCQ ' . (int)$pattern['mcq_count'];
    if ((int)$pattern['short_attempt'] > 0) $bits[] = 'Short ' . (int)$pattern['short_attempt'] . ' of ' . (int)$pattern['short_total'];
    if ((int)$pattern['long_attempt'] > 0) $bits[] = 'Long ' . (int)$pattern['long_attempt'] . ' of ' . (int)$pattern['long_total'];
    if ((int)$pattern['total_marks'] > 0) $bits[] = 'Total ' . (int)$pattern['total_marks'] . ' marks';
    if ((int)$pattern['time_minutes'] > 0) $bits[] = (int)$pattern['time_minutes'] . ' minutes';
    return 'Full-book pattern: ' . implode(' · ', $bits) . '.';
}

// Printable pairing scheme — Pro gated (server-side), summary sab ke liye free.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : 'dual';
    $data = ($pdo && $subjectId > 0) ? pairing_data($pdo, $subjectId) : null;
    if (!$data) {
        include __DIR__ . '/includes/header.php';
        echo '<h1>Pairing Scheme</h1><div class="alert err">Subject nahi mila.</div><p><a class="btn ghost" href="pairing-scheme.php">Wapas</a></p>';
        include __DIR__ . '/includes/footer.php';
        exit;
    }
    $subject = $data['subject'];
    if (!has_active_subscription($user, (int)$subject['class_id'])) {
        include __DIR__ . '/includes/header.php';
        echo '<h1>Pairing Scheme</h1><div class="alert err">Printable pairing scheme sirf Pro ke liye hai'
           . ($user ? ' aur aapke account par ' . e($subject['class_label']) . ' ki active subscription nahi hai.' : '. Pehle log in karo.')
           . ' Summary neeche free dekh sakte ho.</div>'
           . '<p><a class="btn" href="plans.php">Plans dekho / Go Pro</a> '
           . '<a class="btn ghost" href="pairing-scheme.php?subject_id=' . (int)$subject['id'] . '&medium=' . e($medium) . '">Summary par wapas</a></p>';
        include __DIR__ . '/includes/footer.php';
        exit;
    }
    $pageTitle = $subject['class_label'] . ' — ' . $subject['name'] . ' — Pairing Scheme';
    include __DIR__ . '/includes/header.php';
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
    echo '<div class="no-print" style="margin:16px 0"><button class="btn" onclick="window.print()">Print / PDF save karo</button> '
       . '<a class="btn ghost" href="pairing-scheme.php?subject_id=' . (int)$subject['id'] . '&medium=' . e($medium) . '">Pairing Scheme par wapas</a></div>';
    echo '<div class="paper">';
    if ($user && !empty($user['logo_path'])) echo '<p style="text-align:center"><img src="' . e($user['logo_path']) . '" alt="logo" style="max-height:70px"></p>';
    echo '<h2>' . e($instName) . '</h2>';
    if ($user && (!empty($user['address']) || !empty($user['phone']))) echo '<h3>' . e(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? ''))) . '</h3>';
    echo '<h3>' . e($subject['class_label']) . ' — ' . e($subject['name']) . ' — Pairing Scheme (Estimated)</h3>';
    echo '<p>' . e(pairing_pattern_line($data['pattern'])) . '</p>';
    pairing_render_table($data, $medium);
    echo '<p><b>Note:</b> Ye estimated / tajweez weightage hai, hamaray question bank aur pattern se hisaab ki gayi hai. '
       . 'Ye board ki official pairing scheme nahi hai aur board paper mein marks ki guarantee nahi deti.</p>';
    echo '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$subjectId = (int)($_GET['subject_id'] ?? 0);
$medium = in_array($_GET['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_GET['medium'] : 'dual';
$subjects = []; $data = null;
if ($pdo) {
    try {
        $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id ORDER BY c.sort_order, s.sort_order, s.name')->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
    if ($subjectId > 0) $data = pairing_data($pdo, $subjectId);
}
include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
?>
<h1>Pairing Scheme</h1>
<p>Class aur subject chuno — har chapter ki estimated weightage, question bank counts aur full-book pattern milega.
Summary sab ke liye free hai; institute ke naam wali printable sheet Pro ke liye hai.</p>
<form method="get" class="no-print">
  <label>Subject</label>
  <select name="subject_id" onchange="this.form.submit()">
    <option value="0">— Subject chuno —</option>
    <?php foreach ($subjects as $s): ?>
    <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $subjectId ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Medium</label>
  <select name="medium" onchange="this.form.submit()">
    <?php foreach (['dual' => 'Dual (English + Urdu)', 'english' => 'English', 'urdu' => 'Urdu'] as $v => $label): ?>
    <option value="<?= e($v) ?>" <?= $medium === $v ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$data): ?>
<p>Upar se subject select karo — saari 4 classes ke 36 subjects ki pairing scheme hamaray chapters aur question bank se banti hai.</p>
<?php else: $subject = $data['subject']; $canPrint = has_active_subscription($user, (int)$subject['class_id']); ?>
<h2><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></h2>
<p><?= e(pairing_pattern_line($data['pattern'])) ?></p>
<?php if (!$data['chapters']): ?>
<div class="alert">Is subject ke chapters abhi add nahi hue.</div>
<?php else: pairing_render_table($data, $medium); endif; ?>
<div class="alert"><b>Note:</b> Ye <b>estimated / tajweez</b> weightage hai — hamaray question bank ke marks share aur
full-book pattern se hisaab ki gayi hai. Ye board ki official pairing scheme nahi hai aur board paper mein
marks ki guarantee nahi deti.</div>
<form method="post" class="no-print">
<?= csrf_field() ?>
<input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
<input type="hidden" name="medium" value="<?= e($medium) ?>">
<?php if ($canPrint): ?>
<p><button class="btn" type="submit">Printable sheet kholo (institute naam ke saath)</button></p>
<?php elseif (!$user): ?>
<p><a class="btn" href="login.php">Log in karo</a> <span>Printable sheet Pro ke liye hai.</span></p>
<?php else: ?>
<p><button class="btn amber" type="submit">Printable sheet — Pro</button> <a class="btn ghost" href="plans.php">Plans dekho</a></p>
<?php endif; ?>
</form>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
