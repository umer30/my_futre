<?php
// Past paper PDF preview (inline) — sirf entitlement check ke baad.
// Preview free limit NAHI khaata; limit sirf past-paper-download.php par hai.
// Uploaded files uploads/past-papers/ mein hain, direct access .htaccess se band hai.
require_once __DIR__ . '/includes/past-papers.php';

$pdo = db(); $user = current_user();
$id = (int)($_GET['id'] ?? 0);
if (!$pdo || !$id || !past_papers_table_ready($pdo)) { http_response_code(404); exit('Paper nahi mila.'); }

$st = $pdo->prepare('SELECT * FROM past_papers WHERE id = ?');
$st->execute([$id]);
$paper = $st->fetch();
if (!$paper) { http_response_code(404); exit('Paper nahi mila.'); }

$state = past_paper_preview_state($user, $paper);
if ($state !== 'open') {
    http_response_code(403);
    exit($state === 'login'
        ? 'Paper dekhne ke liye pehle log in karo.'
        : 'Ye Pro paper hai. Is class ki subscription lo, phir paper khulega.');
}

// External link wala paper: preview yahan embed nahi hota, asal link par bhejo.
if (empty($paper['file_path']) && !empty($paper['external_url'])) {
    $url = trim((string)$paper['external_url']);
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || !parse_url($url, PHP_URL_HOST)) {
        http_response_code(404); exit('Paper ka link theek nahi hai. Support ko batao.');
    }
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

// NOTE: yahan download log NAHI likhte — preview limit nahi khaata.
$filename = trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$paper['title']), '-') ?: 'past-paper';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, max-age=3600');
readfile($path);
