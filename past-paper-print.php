<?php
// Structured past paper ka Print/PDF: pehle entitlement + free-limit check aur
// download log, phir view page par wapas bhej kar browser print khulta hai
// (wahan se Save as PDF). Sirf download gina jata hai, preview nahi.
require_once __DIR__ . '/includes/past-papers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Print ke liye paper page se Download PDF button dabao.');
}
csrf_check();

$pdo = db(); $user = current_user();
$id = (int)($_POST['id'] ?? 0);
if (!$pdo || !$id || !past_papers_table_ready($pdo)) { http_response_code(404); exit('Paper nahi mila.'); }

$st = $pdo->prepare('SELECT * FROM past_papers WHERE id = ?');
$st->execute([$id]);
$paper = $st->fetch();
if (!$paper) { http_response_code(404); exit('Paper nahi mila.'); }

if (!past_paper_questions($pdo, $id)) {
    http_response_code(404);
    exit('Is paper ka structured data abhi add nahi hua — PDF download paper page se karo.');
}

$state = past_paper_download_state($pdo, $user, $paper);
if ($state !== 'open') {
    http_response_code(403);
    exit(match ($state) {
        'login' => 'Paper download ke liye pehle log in karo. Free account par ' . past_paper_free_limit() . ' papers milte hain.',
        'limit' => 'Free account ki ' . past_paper_free_limit() . ' past papers wali limit poori ho gayi hai. Go Pro par unlimited papers milenge.',
        default => 'Ye Pro paper hai. Is class ki subscription lo, phir download hoga.',
    });
}

log_past_paper_download($pdo, $user, $id);

$medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : 'dual';
$layout = in_array($_POST['layout'] ?? '', ['normal', 'fit'], true) ? $_POST['layout'] : 'normal';
$qs = http_build_query([
    'id' => $id,
    'medium' => $medium,
    'answer_key' => !empty($_POST['answer_key']) ? 1 : 0,
    'bubble' => !empty($_POST['bubble']) ? 1 : 0,
    'layout' => $layout,
    'print' => 1,
    'mode' => in_array($_POST['mode'] ?? '', ['colour', 'bw'], true) ? $_POST['mode'] : 'colour',
]);
redirect('past-paper-view.php?' . $qs);
