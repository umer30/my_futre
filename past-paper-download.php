<?php
// Past paper PDF sirf entitlement check ke baad milta hai.
// Uploaded files uploads/past-papers/ mein hain, direct access .htaccess se band hai.
require_once __DIR__ . '/includes/past-papers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Download ke liye Past Papers page se button dabao.');
}
csrf_check();

$pdo = db(); $user = current_user();
$id = (int)($_POST['id'] ?? 0);
if (!$pdo || !$id || !past_papers_table_ready($pdo)) { http_response_code(404); exit('Paper nahi mila.'); }

$st = $pdo->prepare('SELECT * FROM past_papers WHERE id = ?');
$st->execute([$id]);
$paper = $st->fetch();
if (!$paper) { http_response_code(404); exit('Paper nahi mila.'); }

$state = past_paper_download_state($pdo, $user, $paper);
if ($state !== 'open') {
    http_response_code(403);
    exit(match ($state) {
        'login' => 'Past paper download ke liye pehle log in karo. Free account par ' . past_paper_free_limit() . ' papers milte hain.',
        'limit' => 'Free account ki ' . past_paper_free_limit() . ' past papers wali limit poori ho gayi hai. Go Pro par unlimited papers milenge. Plans page dekho.',
        default => 'Ye Pro paper hai. Is class ki subscription lo, phir download hoga. Plans page dekho.',
    });
}

// External link wala paper: sirf http/https URL par bhejo.
if (empty($paper['file_path']) && !empty($paper['external_url'])) {
    $url = trim((string)$paper['external_url']);
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || !parse_url($url, PHP_URL_HOST)) {
        http_response_code(404); exit('Paper ka link theek nahi hai. Support ko batao.');
    }
    log_past_paper_download($pdo, $user, (int)$paper['id']);
    header('Location: ' . $url);
    exit;
}

$path = !empty($paper['file_path']) ? realpath(__DIR__ . '/' . $paper['file_path']) : false;
$baseDir = realpath(__DIR__ . '/uploads/past-papers');
if (!$path || !$baseDir || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
    http_response_code(404); exit('Paper ki file nahi mili. Support ko batao.');
}
if (mime_content_type($path) !== 'application/pdf') {
    http_response_code(404); exit('Paper ki file theek nahi hai. Support ko batao.');
}

log_past_paper_download($pdo, $user, (int)$paper['id']);
$filename = trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$paper['title']), '-') ?: 'past-paper';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, max-age=3600');
readfile($path);
