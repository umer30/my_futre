<?php
declare(strict_types=1);
require_once __DIR__ . '/pairing-schemes.php';

/**
 * Smart Syllabus (PECTAA ALP): har subject + session_year ke excluded chapters
 * aur topics (table smart_syllabus, database/update-smart-syllabus-2027.sql).
 *  - whole_chapter = 1  -> poora chapter exam mein nahi (Smart paper se nikal jata hai)
 *  - whole_chapter = 0  -> sirf kuch topics/exercise sawal nahi (sirf dikhaya jata hai;
 *    question bank ke sawal topic se tagged nahi, is liye filter nahi hota)
 *  - chapter_id NULL    -> subject ka general note (source line waghera)
 * Session year pairing scheme wala hi: settings ka pro_valid_until (31 July 2027 -> 2027).
 */

/** Subject ka smart syllabus, ya null (table na ho / is saal ka data na ho). */
function smart_syllabus(?PDO $pdo, int $subjectId): ?array {
    static $cache = [];
    if (!$pdo || $subjectId <= 0) return null;
    if (array_key_exists($subjectId, $cache)) return $cache[$subjectId];
    $year = pairing_session_year();
    try {
        $st = $pdo->prepare(
            'SELECT x.chapter_id, x.whole_chapter, x.detail, ch.number
             FROM smart_syllabus x LEFT JOIN chapters ch ON ch.id = x.chapter_id
             WHERE x.subject_id = ? AND x.session_year = ?
             ORDER BY x.sort_order, x.id'
        );
        $st->execute([$subjectId, $year]);
        $rows = $st->fetchAll();
    } catch (Throwable $ex) {
        $rows = [];
    }
    if (!$rows) return $cache[$subjectId] = null;
    $smart = ['year' => $year, 'notes' => [], 'excluded' => [], 'partial' => [], 'details' => []];
    foreach ($rows as $r) {
        $cid = $r['chapter_id'] !== null ? (int)$r['chapter_id'] : 0;
        if (!$cid) { $smart['notes'][] = (string)$r['detail']; continue; }
        $smart['details'][$cid][] = (string)$r['detail'];
        if ((int)$r['whole_chapter'] === 1) $smart['excluded'][$cid] = true;
        else $smart['partial'][$cid] = true;
    }
    foreach (array_keys($smart['excluded']) as $cid) unset($smart['partial'][$cid]);
    return $cache[$subjectId] = $smart;
}

/** Label jo paper aur buttons par dikhta hai: "Smart Syllabus 2027". */
function smart_label(?array $smart): string {
    return 'Smart Syllabus ' . (int)($smart['year'] ?? pairing_session_year());
}

function smart_is_excluded(?array $smart, int $chapterId): bool {
    return $smart !== null && isset($smart['excluded'][$chapterId]);
}

/** Chapter ids mein se poore nikale gaye chapters hata do (order barkarar). */
function smart_filter_chapter_ids(?array $smart, array $chapterIds): array {
    if (!$smart || !$smart['excluded']) return array_values($chapterIds);
    return array_values(array_filter($chapterIds, fn($id) => !isset($smart['excluded'][(int)$id])));
}

/** Chapter list ke liye chhota badge (excluded / kuch topics). */
function smart_chapter_badge(?array $smart, int $chapterId): string {
    if (!$smart) return '';
    if (isset($smart['excluded'][$chapterId])) {
        return '<span class="badge smart-out" title="' . e(smart_label($smart)) . ': poora chapter exam mein nahi">Smart ' . (int)$smart['year'] . ' mein nahi</span>';
    }
    if (isset($smart['partial'][$chapterId])) {
        return '<span class="badge smart-part" title="' . e(smart_label($smart)) . ': kuch topics aur exercise sawal exam mein nahi">Kuch topics nahi</span>';
    }
    return '';
}

/* ===================== Public Smart Syllabus module (smart-syllabus.php) =====================
 * Class -> subject -> excluded topics (smart_syllabus table) + official PECTAA PDFs
 * (smart_syllabus_files, database/update-smart-syllabus-files.sql). Free, login nahi.
 */

/** classes.name (9/10/11/12) => URL slug. */
function ss_class_slugs(): array {
    return ['9' => '9th-class', '10' => '10th-class', '11' => '1st-year', '12' => '2nd-year'];
}

function ss_class_slug(array $class): string {
    return ss_class_slugs()[(string)$class['name']] ?? ('class-' . (int)$class['id']);
}

/** "9th Class" / "1st Year" (page titles ke liye). */
function ss_class_title(array $class): string {
    return ['9' => '9th Class', '10' => '10th Class', '11' => '1st Year', '12' => '2nd Year'][(string)$class['name']] ?? (string)$class['label'];
}

/** Class ka rang (DESIGN.md: 9 blue, 10 purple, 1st teal, 2nd orange). */
function ss_class_style(array $class): array {
    return ['9' => ['cc-blue', '9', 'th'], '10' => ['cc-purple', '10', 'th'], '11' => ['cc-teal', '1', 'st'], '12' => ['cc-orange', '2', 'nd']][(string)$class['name']] ?? ['cc-blue', (string)$class['name'], ''];
}

/** Subject group (DB mein group column nahi — slug se). */
function ss_subject_group(string $slug): string {
    $slug = strtolower($slug);
    if (in_array($slug, ['english', 'urdu', 'islamiyat', 'islamiat', 'pakistan-studies', 'tarjuma-tul-quran'], true)) return 'compulsory';
    if (in_array($slug, ['physics', 'chemistry', 'biology', 'mathematics', 'computer-science'], true)) return 'science';
    if (str_ends_with($slug, '-tech') || in_array($slug, ['ict', 'agriculture', 'health-sciences', 'fashion-designing', 'communication-skills'], true)) return 'tech';
    return 'other';
}

function ss_group_labels(): array {
    return ['compulsory' => 'Compulsory', 'science' => 'Science', 'tech' => 'Tech', 'other' => 'Arts / Other'];
}

/** Subject tile ke 2 huroof (Ph, Ch, TQ…). */
function ss_subject_abbr(string $name): string {
    $map = ['tarjuma-tul-quran' => 'TQ', 'computer science' => 'CS', 'pakistan studies' => 'PS', 'general science' => 'GS'];
    $k = strtolower(trim($name));
    if (isset($map[$k])) return $map[$k];
    if (stripos($k, 'tarjuma') === 0) return 'TQ';
    return mb_substr(mb_convert_case($k, MB_CASE_TITLE), 0, 2);
}

function smart_syllabus_table_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try { $pdo->query('SELECT 1 FROM smart_syllabus LIMIT 1'); return true; } catch (Throwable $ex) { return false; }
}

function smart_syllabus_files_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try { $pdo->query('SELECT 1 FROM smart_syllabus_files LIMIT 1'); return true; } catch (Throwable $ex) { return false; }
}

/**
 * Har subject ki ginti: [subject_id => ['excluded' => n, 'partial' => n, 'notes' => n]] (is session year ki).
 * Sirf notes = PECTAA ne ALP nahi diya (poora syllabus).
 */
function ss_subject_counts(?PDO $pdo, int $classId): array {
    if (!$pdo || !smart_syllabus_table_ready($pdo)) return [];
    $out = [];
    try {
        $st = $pdo->prepare('SELECT x.subject_id,
                SUM(x.chapter_id IS NOT NULL AND x.whole_chapter = 1) AS excluded_rows,
                COUNT(DISTINCT CASE WHEN x.chapter_id IS NOT NULL AND x.whole_chapter = 1 THEN x.chapter_id END) AS excluded,
                COUNT(DISTINCT CASE WHEN x.chapter_id IS NOT NULL AND x.whole_chapter = 0 THEN x.chapter_id END) AS partial,
                SUM(x.chapter_id IS NULL) AS notes
            FROM smart_syllabus x JOIN subjects s ON s.id = x.subject_id
            WHERE s.class_id = ? AND x.session_year = ? GROUP BY x.subject_id');
        $st->execute([$classId, pairing_session_year()]);
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['subject_id']] = ['excluded' => (int)$r['excluded'], 'partial' => (int)$r['partial'], 'notes' => (int)$r['notes']];
        }
    } catch (Throwable $ex) { return []; }
    return $out;
}

/** Active official PDFs: class ki poori file(s) (subject_id NULL) ya ek subject ki. */
function ss_files(?PDO $pdo, int $classId, ?int $subjectId = null): array {
    if (!$pdo || !smart_syllabus_files_ready($pdo)) return [];
    try {
        if ($subjectId === null) {
            $st = $pdo->prepare('SELECT * FROM smart_syllabus_files WHERE class_id = ? AND subject_id IS NULL AND is_active = 1 AND session_year = ? ORDER BY sort_order, id');
            $st->execute([$classId, pairing_session_year()]);
        } else {
            $st = $pdo->prepare('SELECT * FROM smart_syllabus_files WHERE class_id = ? AND subject_id = ? AND is_active = 1 AND session_year = ? ORDER BY sort_order, id');
            $st->execute([$classId, $subjectId, pairing_session_year()]);
        }
        return $st->fetchAll();
    } catch (Throwable $ex) { return []; }
}

/** File ka size "4.4 MB" (file na mile to ''). */
function ss_file_size(array $file): string {
    $path = smart_file_path($file);
    if (!$path) return '';
    $b = filesize($path);
    return $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
}

/** uploads/smart-syllabus ke andar ki asal path, warna null. */
function smart_file_path(array $file): ?string {
    if (empty($file['file_path'])) return null;
    $path = realpath(__DIR__ . '/../' . $file['file_path']);
    $baseDir = realpath(__DIR__ . '/../uploads/smart-syllabus');
    if (!$path || !$baseDir || strpos($path, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) return null;
    return $path;
}

/** Official PDF save (sirf asal PDF, max 20 MB, random naam, direct access band). */
function store_smart_pdf(array $file, ?string &$error, int $maxBytes = 20971520): ?string {
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { $error = 'PDF upload nahi hui.'; return null; }
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) { $error = 'PDF bohat bari hai (max 20 MB).'; return null; }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) { $error = 'PDF upload nahi hui.'; return null; }
    $mime = mime_content_type($file['tmp_name']);
    $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
    if ($mime !== 'application/pdf' || $head !== '%PDF-') { $error = 'Sirf asal PDF file allowed hai.'; return null; }
    $dir = __DIR__ . '/../uploads/smart-syllabus';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!is_file($dir . '/.htaccess')) {
        file_put_contents($dir . '/.htaccess', "# Smart Syllabus PDFs: direct access band, sirf smart-syllabus-file.php se.\nRequire all denied\nDeny from all\nOptions -Indexes\n");
    }
    if (!is_file($dir . '/index.html')) file_put_contents($dir . '/index.html', '');
    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { $error = 'PDF save nahi hui.'; return null; }
    return 'uploads/smart-syllabus/' . $name;
}

function delete_smart_pdf(?string $rel): void {
    if (!$rel) return;
    $path = smart_file_path(['file_path' => $rel]);
    if ($path) @unlink($path);
}

/** Page ka poora (absolute) URL — share links aur canonical ke liye. */
function ss_abs_url(string $relative): string {
    $baseUrl = rtrim((string)(app_config()['base_url'] ?? ''), '/');
    if ($baseUrl === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $baseUrl = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
    }
    return $baseUrl . '/' . ltrim($relative, '/');
}

function ss_url(?array $class = null, ?array $subject = null): string {
    $u = 'smart-syllabus.php';
    if ($class) $u .= '?class=' . rawurlencode(ss_class_slug($class));
    if ($class && $subject) $u .= '&subject=' . rawurlencode((string)$subject['slug']);
    return $u;
}

/** Jin subjects ka PECTAA ne ALP jaari hi nahi kiya (poora syllabus exam mein). */
function ss_no_alp_slugs(): array {
    return ['tarjuma-tul-quran', 'ethics'];
}

/**
 * Ek subject ka poora Smart Syllabus haal (public page aur PDF dono yahi use karte hain).
 * Returns ['smart' => smart_syllabus()|null, 'chapters' => [...], 'full' => [chapter numbers poore exam mein]].
 */
function ss_subject_detail(PDO $pdo, array $subject, int $year): array {
    $smart = smart_syllabus($pdo, (int)$subject['id']);
    if (!$smart && in_array((string)$subject['slug'], ss_no_alp_slugs(), true)) {
        $smart = ['year' => $year, 'notes' => ['PECTAA ne is subject ka Smart Syllabus / ALP jaari nahi kiya — koi chapter ya topic nahi nikala gaya.'], 'excluded' => [], 'partial' => [], 'details' => []];
    }
    $st = $pdo->prepare('SELECT id, number, title_en, title_ur FROM chapters WHERE subject_id = ? ORDER BY number, id');
    $st->execute([(int)$subject['id']]);
    $chapters = $st->fetchAll();
    $full = [];
    foreach ($chapters as $ch) {
        $cid = (int)$ch['id'];
        if ($smart && !isset($smart['excluded'][$cid]) && !isset($smart['partial'][$cid])) $full[] = (int)$ch['number'];
    }
    return ['smart' => $smart, 'chapters' => $chapters, 'full' => $full];
}

/** Printable PDF page ka link (class ya ek subject). */
function ss_pdf_url(array $class, ?array $subject = null): string {
    return 'smart-syllabus-pdf.php?class=' . rawurlencode(ss_class_slug($class))
        . ($subject ? '&subject=' . rawurlencode(strtolower((string)$subject['slug'])) : '');
}

/** Share buttons (page ka link share hota hai, PDF ka nahi). */
function ss_share_html(string $url, string $text): string {
    $wa = 'https://wa.me/?text=' . rawurlencode($text . ' ' . $url);
    $fb = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url);
    return '<div class="ss-share" data-ss-share data-url="' . e($url) . '" data-text="' . e($text) . '">'
        . '<span class="ss-share-h">Share karo</span>'
        . '<button type="button" class="btn small ss-share-native" data-ss-native hidden>Share</button>'
        . '<a class="ss-share-btn ss-wa" href="' . e($wa) . '" target="_blank" rel="noopener" aria-label="WhatsApp par share karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3z"/><path d="M8.8 8.2c.2-.4.4-.4.7-.4h.5c.2 0 .4 0 .5.4l.7 1.6c.1.2 0 .4-.1.6l-.4.5c-.1.1-.2.3 0 .5.4.7 1 1.3 1.6 1.7.4.3.7.4 1 .5.2.1.4 0 .5-.1l.6-.7c.2-.2.4-.2.6-.1l1.5.7c.2.1.4.2.4.4 0 .5-.2 1.2-.7 1.5-.5.4-1.2.5-1.8.3a8 8 0 0 1-3.4-2 8.4 8.4 0 0 1-2.2-3.2c-.2-.7-.1-1.6.4-2.2z"/></svg></a>'
        . '<a class="ss-share-btn ss-fb" href="' . e($fb) . '" target="_blank" rel="noopener" aria-label="Facebook par share karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h2.5V4.5H14A3.5 3.5 0 0 0 10.5 8v2H8v3.5h2.5V21H14v-7.5h2.5L17 10h-3V8.5c0-.3.2-.5.5-.5z"/></svg></a>'
        . '<button type="button" class="ss-share-btn ss-copy" data-ss-copy aria-label="Link copy karo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></button>'
        . '<span class="ss-copied" data-ss-copied hidden role="status">Link copy ho gaya</span>'
        . '</div>';
}
