<?php
// Model Paper 2027 PDF — public, free (login / Pro gate nahi: official PECTAA papers).
// uploads/ ka direct access .htaccess se band hai, is liye PDF yahin se:
//   ?class=9th-class&file=Physics.pdf        inline (browser ka PDF viewer, naya tab)
//   ?class=9th-class&file=Physics.pdf&dl=1   download
// Guard: mp_find_file() — naam scan ki list mein ho, realpath class folder ke andar, sirf .pdf; phir mime check.
// CSP "sandbox" jaan boojh kar nahi: Chrome/Edge sandboxed document mein apna PDF viewer nahi chalate.
require_once __DIR__ . '/includes/model-papers.php';

$slug = strtolower(trim(is_string($_GET['class'] ?? null) ? $_GET['class'] : ''));
$file = is_string($_GET['file'] ?? null) ? $_GET['file'] : '';
$path = mp_find_file($slug, $file);
if (!$path || mime_content_type($path) !== 'application/pdf') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    exit('Model paper nahi mila. Model Papers page se dobara koshish karo.');
}

$mtime = (int)filemtime($path);
header_remove('Pragma'); header_remove('Expires'); // session_start() ke no-cache headers: public PDF cache ho sake
header('Cache-Control: public, max-age=86400');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
if (($ims = strtotime((string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''))) && $ims >= $mtime) {
    http_response_code(304);
    exit;
}
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . mp_download_name($slug, $file) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
