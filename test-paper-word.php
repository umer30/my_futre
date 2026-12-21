<?php
// Test paper ki Word (.docx) file. Free — koi login ya quota nahi (sirf paper ka data chahiye).
require_once __DIR__ . '/includes/test-papers.php';
$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);
$paper = ($pdo && $id && test_papers_ready($pdo)) ? test_paper_row($pdo, $id) : null;

$fail = static function (int $code, string $msg): void {
    http_response_code($code);
    $base = ''; $pageTitle = 'Word Download';
    include __DIR__ . '/includes/header.php';
    echo '<h1>Word Download</h1><div class="alert err">' . e($msg) . '</div><p><a class="btn" href="test-papers.php">Test Papers</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
};
if (!$paper) $fail(404, 'Paper nahi mila.');
if (!class_exists('ZipArchive')) {
    $fail(500, 'Server par PHP ZipArchive extension on nahi hai, is liye Word file nahi ban sakti. php.ini mein extension=zip enable karke Apache restart karo.');
}
$medium = test_paper_medium($paper, $_GET['medium'] ?? null);
$bin = test_paper_docx($paper, $user, $medium);
if ($bin === null) $fail(500, 'Word file nahi ban saki. Dobara koshish karo.');

$name = preg_replace('/[^A-Za-z0-9]+/', '-', $paper['subject_name'] . ' ' . $paper['class_name'] . ' ' . test_paper_short_title($paper) . ($medium !== 'english' ? ' ' . $medium : ''));
$name = trim((string)$name, '-') ?: 'test-paper';
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $name . '.docx"');
header('Content-Length: ' . strlen($bin));
header('X-Content-Type-Options: nosniff');
echo $bin;
