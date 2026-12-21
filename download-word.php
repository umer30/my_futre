<?php
require_once __DIR__ . '/includes/paper.php';
require_once __DIR__ . '/includes/docx.php';
$base = ''; $pageTitle = 'Word Download (Pro)';
$pdo = db(); $user = current_user();

function word_blocked(string $msg, int $classId = 0): void {
    global $base, $pageTitle;
    include __DIR__ . '/includes/header.php';
    echo '<h1>Word Download — Pro</h1><div class="alert err">' . e($msg) . '</div>'
        . '<p><a class="btn" href="' . e(go_pro_url($classId)) . '">Plans dekho / Go Pro</a> '
        . '<a class="btn ghost" href="login.php">Log in</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    word_blocked('Word file paper preview se download hoti hai. Pehle test generate karo, phir wahan "Download Word (Pro)" button use karo.');
}
csrf_check();
if (!$pdo) word_blocked('Database connect nahi ho raha. README ke steps se schema import karo.');
if (!$user) word_blocked('Word download sirf Pro users ke liye hai. Pehle log in karo, phir us class ki Pro subscription honi chahiye.');

// Find the generated paper by id (dashboard) or paper code (preview pages).
$paper = null;
$paperId = (int)($_POST['paper_id'] ?? 0);
$code = trim((string)($_POST['paper_code'] ?? ''));
if ($paperId) {
    $st = $pdo->prepare('SELECT * FROM generated_papers WHERE id = ?');
    $st->execute([$paperId]);
    $paper = $st->fetch() ?: null;
} elseif ($code !== '') {
    $st = $pdo->prepare('SELECT * FROM generated_papers WHERE paper_code = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$code]);
    $paper = $st->fetch() ?: null;
}
if (!$paper) word_blocked('Paper nahi mila. Paper dobara generate karke phir Word download karo.');

// Ownership: only the user who generated it (or admin). Guest papers must be regenerated after login.
if (($user['role'] ?? '') !== 'admin' && (int)($paper['user_id'] ?? 0) !== (int)$user['id']) {
    word_blocked('Ye paper aapke account ka nahi hai. Log in karke paper dobara generate karo, phir Word download karo.');
}

$subject = fetch_subject($pdo, (int)$paper['subject_id']);
if (!$subject) word_blocked('Subject nahi mila.');

// Server-side Pro entitlement for this paper's class — never trust the form.
if (!has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id'])) {
    word_blocked('Word download sirf Pro ke liye hai aur aapke account par ' . $subject['class_label']
        . ' ki active subscription nahi hai. Plans se Go Pro karo, payment approve hone ke baad Word khul jayega.', (int)$subject['class_id']);
}

if (!class_exists('ZipArchive')) {
    word_blocked('Server par PHP ZipArchive extension on nahi hai, is liye Word file nahi ban sakti. XAMPP mein php.ini mein extension=zip enable karke Apache restart karo.');
}

// Daily quota (admin bypass so testing does not lock the owner out).
$limit = max(1, (int)setting('word_daily_limit', '5'));
if (($user['role'] ?? '') !== 'admin') {
    $st = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND format = 'docx' AND DATE(created_at) = CURDATE()");
    $st->execute([(int)$user['id']]);
    if ((int)$st->fetchColumn() >= $limit) {
        word_blocked('Aaj ki Word download limit (' . $limit . ' per day) poori ho gayi hai. Kal dobara try karo, PDF/print abhi bhi use kar sakte ho.');
    }
}

$questionIds = json_decode($paper['question_ids_json'] ?? '[]', true);
$questions = questions_by_ids($pdo, is_array($questionIds) ? $questionIds : []);
if (!$questions) word_blocked('Is paper ke sawal ab question bank mein nahi hain. Paper dobara generate karo.');
$pattern = json_decode($paper['pattern_json'] ?? '{}', true) ?: [];
$questions = apply_text_edits($questions, paper_text_edits($pattern)); // paper edit mode ka text
$parts = split_questions_by_type($questions);
$medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : ($paper['medium'] ?? 'dual');
$answerKey = isset($_POST['answer_key']) ? !empty($_POST['answer_key']) : !empty($paper['answer_key']);
$time = (int)($pattern['time_minutes'] ?? 40);
$title = 'Test';
if (!empty($pattern['ready_test_id'])) {
    $st = $pdo->prepare('SELECT title FROM ready_tests WHERE id = ?');
    $st->execute([(int)$pattern['ready_test_id']]);
    $title = (string)($st->fetchColumn() ?: 'Ready Test');
} elseif (!empty($pattern['mcq_bank'])) {
    $title = 'MCQ Bank';
}
$totalMarks = 0;
foreach ($questions as $q) $totalMarks += (float)$q['marks'];

$bin = build_paper_docx([
    'subject' => $subject, 'user' => $user, 'title' => $title,
    'mcqs' => $parts['mcqs'], 'shorts' => $parts['shorts'],
    'longs' => $parts['longs'], 'others' => $parts['others'],
    'total_marks' => $totalMarks, 'time' => $time, 'medium' => $medium,
    'answer_key' => $answerKey, 'code' => paper_code_from_request((string)$paper['paper_code']),
]);
if ($bin === null) {
    word_blocked('Word file ban nahi saki. PHP ZipArchive extension check karo (php.ini mein extension=zip), Apache restart karo, phir try karo.');
}

// Log before streaming so quota counts every successful build.
try {
    $st = $pdo->prepare("INSERT INTO downloads (user_id, paper_id, format) VALUES (?, ?, 'docx')");
    $st->execute([(int)$user['id'], (int)$paper['id']]);
} catch (Throwable $ex) {
    // Fail closed: if the quota log cannot be written, do not stream the file.
    word_blocked('Download log save nahi hua, is liye Word file nahi bheji gayi. Thori dair baad try karo.');
}

$safeSubject = preg_replace('/[^A-Za-z0-9]+/', '-', (string)$subject['name']);
$filename = trim($safeSubject, '-') . '-paper-' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$paper['paper_code']) . '.docx';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($bin));
header('X-Content-Type-Options: nosniff');
echo $bin;
