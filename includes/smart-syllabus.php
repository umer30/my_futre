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
