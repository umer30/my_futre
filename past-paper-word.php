<?php
// Structured past paper ki Word (.docx) file — sirf Pro, rozana Word limit ke saath.
// Free limit bhi lagti hai (PDF/Word dono ek hi ginti mein hain).
require_once __DIR__ . '/includes/past-papers.php';
require_once __DIR__ . '/includes/paper.php';
require_once __DIR__ . '/includes/docx.php';

function pp_word_blocked(string $msg, int $classId = 0): void {
    $base = ''; $pageTitle = 'Word Download (Pro)';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Word Download — Pro</h1><div class="alert err">' . e($msg) . '</div>'
        . '<p><a class="btn" href="' . e(go_pro_url($classId)) . '">Plans dekho / Go Pro</a> '
        . '<a class="btn ghost" href="past-papers.php">Past Papers</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pp_word_blocked('Word file paper page se download hoti hai. Pehle Past Papers se paper kholo, phir wahan "Download Word" button use karo.');
}
csrf_check();

$pdo = db(); $user = current_user();
$id = (int)($_POST['id'] ?? 0);
if (!$pdo || !$id || !past_papers_table_ready($pdo)) pp_word_blocked('Paper nahi mila.');
if (!$user) pp_word_blocked('Word download sirf Pro users ke liye hai. Pehle log in karo.');

$st = $pdo->prepare('SELECT p.*, c.label AS class_label, s.name AS subject_name
    FROM past_papers p JOIN classes c ON c.id = p.class_id JOIN subjects s ON s.id = p.subject_id
    WHERE p.id = ?');
$st->execute([$id]);
$paper = $st->fetch();
if (!$paper) pp_word_blocked('Paper nahi mila.');

$questions = past_paper_questions($pdo, $id);
if (!$questions) {
    pp_word_blocked('Is paper ka structured data abhi add nahi hua, is liye Word file nahi ban sakti. '
        . 'Admin paper ka data add karega to Word milega — tab tak PDF download karo.');
}

// Pro entitlement is class ke liye (server-side, form par bharosa nahi).
if (!has_active_subscription($user, (int)$paper['class_id'], (int)($paper['subject_id'] ?? 0))) {
    pp_word_blocked('Word download sirf Pro ke liye hai aur aapke account par ' . $paper['class_label']
        . ' ki active subscription nahi hai. Plans se Go Pro karo, payment approve hone ke baad Word khul jayega.', (int)$paper['class_id']);
}

// Free-limit wali ginti bhi (Pro unlimited hai, ye check Pro ko nahi rokta).
if (past_paper_download_state($pdo, $user, $paper) !== 'open') {
    pp_word_blocked('Free account ki past papers wali limit poori ho gayi hai. Go Pro par unlimited papers milenge.', (int)$paper['class_id']);
}

if (!class_exists('ZipArchive')) {
    pp_word_blocked('Server par PHP ZipArchive extension on nahi hai, is liye Word file nahi ban sakti. XAMPP mein php.ini mein extension=zip enable karke Apache restart karo.');
}

// Rozana Word quota (admin bypass, taake testing mein owner lock na ho).
$limit = max(1, (int)setting('word_daily_limit', '5'));
if (($user['role'] ?? '') !== 'admin') {
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND format = 'docx' AND DATE(created_at) = CURDATE()");
        $st->execute([(int)$user['id']]);
        if ((int)$st->fetchColumn() >= $limit) {
            pp_word_blocked('Aaj ki Word download limit (' . $limit . ' per day) poori ho gayi hai. Kal dobara try karo, PDF/print abhi bhi use kar sakte ho.');
        }
    } catch (Throwable $ex) { /* downloads table na ho to quota skip */ }
}

$parts = split_questions_by_type($questions);
$counts = past_paper_question_counts($questions);
$medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : 'dual';
$title = trim($paper['board'] . ' Board ' . (int)$paper['year'] . ' ' . $paper['group_name']) . ' — Past Paper';

$bin = build_paper_docx([
    'subject' => ['class_label' => $paper['class_label'], 'name' => $paper['subject_name']],
    'user' => $user, 'title' => $title,
    'mcqs' => $parts['mcqs'], 'shorts' => $parts['shorts'],
    'longs' => $parts['longs'], 'others' => $parts['others'],
    'total_marks' => $counts['marks'], 'time' => 0, 'medium' => $medium,
    'answer_key' => !empty($_POST['answer_key']),
    'code' => paper_code_from_request('PP-' . (int)$paper['id']),
]);
if ($bin === null) {
    pp_word_blocked('Word file ban nahi saki. PHP ZipArchive extension check karo (php.ini mein extension=zip), Apache restart karo, phir try karo.');
}

// Log: free-limit ginti + Word daily quota dono.
log_past_paper_download($pdo, $user, $id, 'docx');

$filename = trim(preg_replace('/[^A-Za-z0-9]+/', '-',
    $paper['subject_name'] . '-' . $paper['board'] . '-' . (int)$paper['year'] . '-' . $paper['group_name']), '-')
    ?: 'past-paper';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '.docx"');
header('Content-Length: ' . strlen($bin));
header('X-Content-Type-Options: nosniff');
echo $bin;
