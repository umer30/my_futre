<?php
// Smart Syllabus official PDF (PECTAA) — public, free. Direct uploads/ access band hai.
// ?id=  inline (viewer)   ·   ?id=&dl=1  download
require_once __DIR__ . '/includes/smart-syllabus.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
if (!$pdo || !$id || !smart_syllabus_files_ready($pdo)) { http_response_code(404); exit('File nahi mili.'); }
$st = $pdo->prepare('SELECT * FROM smart_syllabus_files WHERE id = ? AND is_active = 1');
$st->execute([$id]);
$file = $st->fetch();
$path = $file ? smart_file_path($file) : null;
if (!$path || mime_content_type($path) !== 'application/pdf') { http_response_code(404); exit('File nahi mili.'); }

$name = trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$file['title']), '-') ?: 'smart-syllabus-2027';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (!empty($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . $name . '.pdf"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: public, max-age=86400');
readfile($path);
