<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/** Past Papers helpers: boards list, entitlement, private PDF upload/serve. */

function past_paper_boards(): array {
    return ['Lahore', 'Gujranwala', 'Rawalpindi', 'Faisalabad', 'Multan',
            'Bahawalpur', 'Sargodha', 'Sahiwal', 'DG Khan'];
}

function past_paper_groups(): array {
    return ['Group I', 'Group II'];
}

function past_papers_table_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try {
        $pdo->query('SELECT 1 FROM past_papers LIMIT 1');
        return true;
    } catch (Throwable $ex) {
        return false;
    }
}

/** Server-side entitlement: Pro paper us class ki subscription par. */
function can_access_past_paper(?array $user, array $paper): bool {
    if (empty($paper['is_pro'])) return true;
    return has_active_subscription($user, (int)$paper['class_id']);
}

/** Free account ki lifetime past-paper limit (Admin > Settings, default 5). */
function past_paper_free_limit(): int {
    $v = (int)setting('past_paper_free_limit', '5');
    return $v > 0 ? $v : 5;
}

/** User ne kitne alag free past papers download kiye (table na ho to 0). */
function past_paper_free_used(?PDO $pdo, ?array $user): int {
    if (!$pdo || !$user) return 0;
    try {
        $st = $pdo->prepare('SELECT COUNT(DISTINCT past_paper_id) FROM past_paper_downloads WHERE user_id = ?');
        $st->execute([(int)$user['id']]);
        return (int)$st->fetchColumn();
    } catch (Throwable $ex) { return 0; }
}

function past_paper_already_downloaded(?PDO $pdo, ?array $user, int $paperId): bool {
    if (!$pdo || !$user) return false;
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM past_paper_downloads WHERE user_id = ? AND past_paper_id = ?');
        $st->execute([(int)$user['id'], $paperId]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $ex) { return false; }
}

/**
 * Download state: open | login | pro | limit.
 * Login lazmi hai taake free limit gin sakain. Pro (us class ki subscription/
 * institute/admin) unlimited; free account default 5 alag papers lifetime.
 */
function past_paper_download_state(?PDO $pdo, ?array $user, array $paper): string {
    if (!$user) return 'login';
    if (has_active_subscription($user, (int)$paper['class_id'])) return 'open';
    if (!empty($paper['is_pro'])) return 'pro';
    if (past_paper_already_downloaded($pdo, $user, (int)$paper['id'])) return 'open';
    return past_paper_free_used($pdo, $user) < past_paper_free_limit() ? 'open' : 'limit';
}

/**
 * Preview state: open | login | pro.
 * Preview dekhna free limit nahi khaata — limit sirf Download PDF par lagti hai.
 * Lekin login lazmi hai aur Pro paper preview bhi sirf Pro ko milta hai.
 */
function past_paper_preview_state(?array $user, array $paper): string {
    if (!$user) return 'login';
    if (!empty($paper['is_pro']) && !has_active_subscription($user, (int)$paper['class_id'])) return 'pro';
    return 'open';
}

function past_paper_board_code(string $board): string {
    $map = ['Lahore'=>'BISE LHR','Gujranwala'=>'BISE GRW','Rawalpindi'=>'BISE RWP','Faisalabad'=>'BISE FSD',
            'Multan'=>'BISE MUL','Bahawalpur'=>'BISE BWP','Sargodha'=>'BISE SGD','Sahiwal'=>'BISE SWL','DG Khan'=>'BISE DGK'];
    return $map[$board] ?? $board;
}

/**
 * Validate + store an uploaded past-paper PDF (private).
 * Returns relative path like uploads/past-papers/xxx.pdf or null + sets $error.
 */
function store_past_paper_pdf(array $file, ?string &$error, int $maxBytes = 20971520): ?string {
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { $error = 'PDF upload nahi hui.'; return null; }
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) { $error = 'PDF bohat bari hai (max 20 MB).'; return null; }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) { $error = 'PDF upload nahi hui.'; return null; }
    $mime = mime_content_type($file['tmp_name']);
    $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
    if ($mime !== 'application/pdf' || $head !== '%PDF-') { $error = 'Sirf asal PDF file allowed hai.'; return null; }
    $dir = __DIR__ . '/../uploads/past-papers';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    // Direct web access band rakho — download sirf past-paper-download.php se.
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "# Past paper PDFs are PRIVATE. Download sirf past-paper-download.php se (entitlement check ke baad).\nRequire all denied\nDeny from all\nOptions -Indexes\n");
    }
    if (!is_file($dir . '/index.html')) file_put_contents($dir . '/index.html', '');
    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $error = 'PDF save nahi hui.'; return null; }
    return 'uploads/past-papers/' . $name;
}

/** Delete a stored past-paper file (sirf uploads/past-papers ke andar wali). */
function delete_past_paper_file(?string $rel): void {
    if (!$rel) return;
    $path = realpath(__DIR__ . '/../' . $rel);
    $baseDir = realpath(__DIR__ . '/../uploads/past-papers');
    if ($path && $baseDir && strpos($path, $baseDir . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
        unlink($path);
    }
}

/** Download log (downloads table ho to; na ho to chup chaap skip). */
function log_past_paper_download(?PDO $pdo, ?array $user, int $paperId = 0): void {
    if (!$pdo || !$user) return;
    if ($paperId > 0) {
        try {
            $st = $pdo->prepare('INSERT INTO past_paper_downloads (user_id, past_paper_id) VALUES (?, ?)');
            $st->execute([(int)$user['id'], $paperId]);
        } catch (Throwable $ex) { /* SQL import pending ho to download nahi rukta */ }
    }
    try {
        $st = $pdo->prepare("INSERT INTO downloads (user_id, paper_id, format) VALUES (?, NULL, 'pdf')");
        $st->execute([(int)$user['id']]);
    } catch (Throwable $ex) { /* log na ho to download nahi rukta */ }
}
