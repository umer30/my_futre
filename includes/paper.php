<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/smart-syllabus.php';

/** Shared paper helpers for ready tests, MCQ bank and (future) paper pages. */

function category_label(string $cat): string {
    $labels = [
        'chapter' => 'Chapter-wise',
        'two_chapter' => 'Two-chapter',
        'quarter' => 'Quarter book',
        'half' => 'Half book',
        'full' => 'Full book',
        'mcq' => 'MCQ bank',
    ];
    return $labels[$cat] ?? ucfirst(str_replace('_', ' ', $cat));
}

function fetch_subject(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare('SELECT s.*, c.label AS class_label, c.name AS class_name FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function fetch_chapters(PDO $pdo, int $subjectId): array {
    $st = $pdo->prepare('SELECT * FROM chapters WHERE subject_id = ? ORDER BY sort_order, number');
    $st->execute([$subjectId]);
    return $st->fetchAll();
}

/** Server-side entitlement for a ready test: free test open to all, Pro test needs active subscription for that class. */
function can_access_ready_test(?array $user, array $test, int $classId): bool {
    if (!empty($test['is_free'])) return true;
    return has_active_subscription($user, $classId, (int)($test['subject_id'] ?? 0));
}

/**
 * Ready test ka paper: sawal, marks, waqt, attempt note, Smart Syllabus. Koi DB write nahi.
 * ready-test.php aur schedule-pdf.php (waqax #24) dono yahi use karte hain, is liye paper dono jagah ek jaisa.
 * $smartRequested = false sirf jab teacher ne ?smart=0 se switch band kiya ho.
 */
function ready_test_build(PDO $pdo, array $test, array $subject, bool $smartRequested = true): array {
    $warnings = [];
    $chapterIds = json_decode($test['chapter_ids_json'] ?? '[]', true);
    $chapterIds = is_array($chapterIds) ? array_map('intval', $chapterIds) : [];
    // Only chapters of THIS subject may feed the paper (guards bad admin data).
    if ($chapterIds) {
        $in = implode(',', array_fill(0, count($chapterIds), '?'));
        $st = $pdo->prepare("SELECT id FROM chapters WHERE subject_id = ? AND id IN ($in)");
        $st->execute(array_merge([(int)$subject['id']], $chapterIds));
        $valid = array_map('intval', array_column($st->fetchAll(), 'id'));
        if (count($valid) < count($chapterIds)) $warnings[] = 'Kuch chapters is subject ke nahi thay, woh paper mein shamil nahi hue.';
        $chapterIds = array_values(array_intersect($chapterIds, $valid));
    }

    // Smart Syllabus: test ke chapters mein koi poora nikala gaya chapter ho to switch dikhta hai.
    $smart = smart_syllabus($pdo, (int)$subject['id']);
    $smartKept = smart_filter_chapter_ids($smart, $chapterIds);
    $smartHit = $smart !== null && $chapterIds && count($smartKept) < count($chapterIds);
    $smartAll = $smartHit && !$smartKept;
    $smartDrop = count($chapterIds) - count($smartKept);
    // Smart default on (20 Dec): sirf ?smart=0 par band (switch se).
    $smartOn = $smartHit && !$smartAll && $smartRequested;
    if ($smartOn) $chapterIds = $smartKept;
    $smartQs = ($smartHit && !$smartAll && !$smartOn) ? '&smart=0' : '';

    // Chapters of this test must also pass chapter entitlement unless the test itself is free.
    // (A free two-chapter/quarter test covering free chapters is fine; a free test pointing at
    //  Pro chapters is an admin choice, so the test-level flag above is the gate. Pro tests
    //  already required a subscription. Locked chapters are therefore not silently dropped here.)

    // 1) Assigned questions, in order, if any.
    $st = $pdo->prepare('SELECT question_id FROM ready_test_questions WHERE ready_test_id = ? ORDER BY sort_order, question_id');
    $st->execute([(int)$test['id']]);
    $assignedIds = array_map('intval', array_column($st->fetchAll(), 'question_id'));

    if ($assignedIds) {
        $questions = questions_by_ids($pdo, $assignedIds);
        // Assigned questions must belong to this subject too.
        if ($questions) {
            $qChapterIds = array_values(array_unique(array_map(fn($q) => (int)$q['chapter_id'], $questions)));
            $in = implode(',', array_fill(0, count($qChapterIds), '?'));
            $st = $pdo->prepare("SELECT id FROM chapters WHERE subject_id = ? AND id IN ($in)");
            $st->execute(array_merge([(int)$subject['id']], $qChapterIds));
            $validChapters = array_map('intval', array_column($st->fetchAll(), 'id'));
            $before = count($questions);
            $questions = array_values(array_filter($questions, fn($q) => in_array((int)$q['chapter_id'], $validChapters, true)));
            if (count($questions) < $before) $warnings[] = 'Kuch assigned sawal is subject ke nahi thay, woh shamil nahi hue.';
            if ($smartOn) {
                $questions = array_values(array_filter($questions, fn($q) => !smart_is_excluded($smart, (int)$q['chapter_id'])));
            }
        }
        if (count($questions) < count($assignedIds) && !$smartOn) {
            $warnings[] = 'Kuch assigned sawal ab active nahi hain, woh paper mein shamil nahi hue.';
        }
    } else {
        // 2) Fallback: generate deterministically from pattern + chapter_ids.
        $mcqCount   = (int)($test['mcq_count'] ?? 10);
        $shortCount = (int)($test['short_total'] ?? 0) ?: (int)($test['short_attempt'] ?? 5);
        $longCount  = (int)($test['long_total'] ?? 0) ?: (int)($test['long_attempt'] ?? 2);
        if (!$test['pattern_id']) { $mcqCount = 10; $shortCount = 5; $longCount = 2; }
        $questions = array_merge(
            pick_questions($pdo, $chapterIds, 'mcq', $mcqCount, $warnings, true),
            pick_questions($pdo, $chapterIds, 'short', $shortCount, $warnings, true),
            pick_questions($pdo, $chapterIds, 'long', $longCount, $warnings, true)
        );
    }

    $parts = split_questions_by_type($questions);
    // Effective marks: with choice (attempt < total) only the attempted share counts,
    // so the header matches what a student can actually score.
    $sectionMarks = function (array $list, int $attempt, int $total): float {
        $sum = 0; foreach ($list as $q) $sum += (float)$q['marks'];
        if ($total > 0 && $attempt > 0 && $attempt < $total && count($list) > $attempt) {
            return round($sum * $attempt / max(1, count($list)));
        }
        return $sum;
    };
    $sumMarks = $sectionMarks($parts['mcqs'], 0, 0)
        + $sectionMarks($parts['shorts'], (int)($test['short_attempt'] ?? 0), (int)($test['short_total'] ?? 0))
        + $sectionMarks($parts['longs'], (int)($test['long_attempt'] ?? 0), (int)($test['long_total'] ?? 0))
        + $sectionMarks($parts['others'], 0, 0);
    $totalMarks = $sumMarks > 0 ? $sumMarks : (float)($test['pattern_marks'] ?? 0);
    $time = !empty($test['pattern_time']) ? (int)$test['pattern_time'] : 40;

    $attemptNote = '';
    if (!empty($test['short_attempt']) && !empty($test['short_total']) && (int)$test['short_attempt'] < (int)$test['short_total']) {
        $attemptNote .= 'Short questions: attempt any ' . (int)$test['short_attempt'] . ' of ' . (int)$test['short_total'] . '. ';
    }
    if (!empty($test['long_attempt']) && !empty($test['long_total']) && (int)$test['long_attempt'] < (int)$test['long_total']) {
        $attemptNote .= 'Long questions: attempt any ' . (int)$test['long_attempt'] . ' of ' . (int)$test['long_total'] . '.';
    }
    return ['questions' => $questions, 'parts' => $parts, 'total_marks' => $totalMarks, 'time' => $time,
        'attempt_note' => $attemptNote, 'chapter_ids' => $chapterIds, 'warnings' => $warnings,
        'smart' => $smart, 'smart_hit' => $smartHit, 'smart_all' => $smartAll, 'smart_drop' => $smartDrop,
        'smart_on' => $smartOn, 'smart_qs' => $smartQs];
}

/** Ready test row + pattern (ready-test.php, schedule-pdf.php). */
function ready_test_row(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare(
        'SELECT rt.*, s.class_id, p.name AS pattern_name, p.mcq_count, p.short_total, p.short_attempt,
                p.long_total, p.long_attempt, p.total_marks AS pattern_marks, p.time_minutes AS pattern_time
         FROM ready_tests rt
         JOIN subjects s ON s.id = rt.subject_id
         LEFT JOIN patterns p ON p.id = rt.pattern_id
         WHERE rt.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * Pick questions of one type from chapters.
 * $deterministic = true gives a stable ready-test paper (exercise first, then id);
 * false gives a fresh random paper (MCQ bank / create-your-own style).
 */
function pick_questions(PDO $pdo, array $chapterIds, string $type, int $count, array &$warnings, bool $deterministic = false): array {
    if ($count <= 0 || !$chapterIds) return [];
    $chapterIds = array_values(array_unique(array_map('intval', $chapterIds)));
    $in = implode(',', array_fill(0, count($chapterIds), '?'));
    // Phase 1: sirf id + chapter_id (idx_questions_chapter_type se, poori TEXT rows nahi) —
    // ORDER BY RAND() ka full sort/scan nahi; random order PHP shuffle se.
    $sql = $deterministic
        ? "SELECT id, chapter_id FROM questions WHERE chapter_id IN ($in) AND type = ? AND is_active = 1 ORDER BY is_exercise DESC, id ASC"
        : "SELECT id, chapter_id FROM questions WHERE chapter_id IN ($in) AND type = ? AND is_active = 1";
    $st = $pdo->prepare($sql);
    $st->execute(array_merge($chapterIds, [$type]));
    $byChapter = [];
    foreach ($st->fetchAll() as $row) $byChapter[(int)$row['chapter_id']][] = (int)$row['id'];
    if (!$deterministic) {
        foreach ($byChapter as $cid => $list) { shuffle($list); $byChapter[$cid] = $list; }
    }
    // Round-robin across chapters so later chapters are not starved by early ones.
    $ids = [];
    while (count($ids) < $count) {
        $progress = false;
        foreach ($chapterIds as $cid) {
            if (!empty($byChapter[$cid])) {
                $ids[] = array_shift($byChapter[$cid]);
                $progress = true;
                if (count($ids) >= $count) break;
            }
        }
        if (!$progress) break;
    }
    // Phase 2: sirf chuni hui rows poori fetch, wahi order.
    $rows = questions_by_ids($pdo, $ids);
    if (count($rows) < $count) {
        $warnings[] = ucfirst($type) . ': sirf ' . count($rows) . ' sawal mile, ' . $count . ' chahiye thay. Question bank mein aur sawal add karo (Admin > Questions / Import).';
    }
    return $rows;
}

/** Fetch questions by id, preserving the given order (ready_test_questions sort_order). */
function questions_by_ids(PDO $pdo, array $ids): array {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM questions WHERE id IN ($in) AND is_active = 1");
    $st->execute($ids);
    $byId = [];
    foreach ($st->fetchAll() as $row) $byId[(int)$row['id']] = $row;
    $out = [];
    foreach ($ids as $id) if (isset($byId[$id])) $out[] = $byId[$id];
    return $out;
}

function split_questions_by_type(array $questions): array {
    $out = ['mcqs' => [], 'shorts' => [], 'longs' => [], 'others' => []];
    foreach ($questions as $q) {
        if ($q['type'] === 'mcq') $out['mcqs'][] = $q;
        elseif ($q['type'] === 'short') $out['shorts'][] = $q;
        elseif ($q['type'] === 'long') $out['longs'][] = $q;
        else $out['others'][] = $q;
    }
    return $out;
}

function save_generated_paper(PDO $pdo, ?array $user, array $subject, array $chapterIds, array $patternInfo, array $questions, string $medium, bool $answerKey, bool $watermarked): string {
    // Long random code: paper_code is UNIQUE and Word download looks papers up by it,
    // so a 4-digit code collides quickly and can fetch another user's paper.
    $code = date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    try {
        $st = $pdo->prepare('INSERT INTO generated_papers (user_id,subject_id,chapter_ids_json,pattern_json,question_ids_json,medium,layout,answer_key,paper_code,is_watermarked) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $user ? (int)$user['id'] : null,
            (int)$subject['id'],
            json_encode(array_values(array_map('intval', $chapterIds))),
            json_encode($patternInfo),
            json_encode(array_map(fn($q) => (int)$q['id'], $questions)),
            $medium, 'normal', $answerKey ? 1 : 0, $code, $watermarked ? 1 : 0,
        ]);
        // Guest ka paper: sirf isi session mein edit ho sake (paper-edit.php, IP-WAQAX 4.7).
        if (!$user) {
            $own = is_array($_SESSION['own_papers'] ?? null) ? $_SESSION['own_papers'] : [];
            $own[] = $code;
            $_SESSION['own_papers'] = array_slice($own, -30);
        }
    } catch (Throwable $ex) { /* preview still works even if save fails */ }
    return $code;
}

/** Saved paper by code (paper-edit.php). */
function fetch_paper_by_code(PDO $pdo, string $code): ?array {
    if ($code === '' || strlen($code) > 40) return null;
    $st = $pdo->prepare('SELECT * FROM generated_papers WHERE paper_code = ? LIMIT 1');
    $st->execute([$code]);
    return $st->fetch() ?: null;
}

/** Paper edit sirf banane wala kare: account ka paper us user ka; guest paper usi session mein. Admin sab. */
function can_edit_paper(?array $user, array $paper): bool {
    if ($user && ($user['role'] ?? '') === 'admin') return true;
    $owner = (int)($paper['user_id'] ?? 0);
    if ($owner > 0) return $user !== null && $owner === (int)$user['id'];
    $own = is_array($_SESSION['own_papers'] ?? null) ? $_SESSION['own_papers'] : [];
    return in_array((string)$paper['paper_code'], $own, true);
}

/** Paper ke apne text edits (pattern_json.text_edits: {qid: {en, ur}}) — question bank nahi badalta. */
function paper_text_edits(array $pattern): array {
    $ed = $pattern['text_edits'] ?? [];
    return is_array($ed) ? $ed : [];
}
function apply_text_edits(array $questions, array $edits): array {
    if (!$edits) return $questions;
    foreach ($questions as $i => $q) {
        $k = (string)(int)$q['id'];
        if (isset($edits[$k]) && is_array($edits[$k])) {
            if (array_key_exists('en', $edits[$k])) $questions[$i]['text_en'] = (string)$edits[$k]['en'];
            if (array_key_exists('ur', $edits[$k])) $questions[$i]['text_ur'] = (string)$edits[$k]['ur'];
            $questions[$i]['_edited'] = true;
        }
    }
    return $questions;
}

/** Paper edit ki had: us class ka Pro (ya admin / institute) = null (koi had nahi); free account aur guest =
 *  Admin > Settings `paper_edit_free_limit` (default 2) sawal har paper mein; 0 = free par edit band. */
function paper_edit_limit(?array $user, int $classId): ?int {
    if (has_active_subscription($user, $classId)) return null;
    return max(0, (int)setting('paper_edit_free_limit', '2'));
}

/** Paper mein asal se kitne sawal badle hue hain: badle ya hataye gaye asal sawal + jin asal sawalon ka
 *  text badla. Badle hue sawal ko dobara badalna ya us ka text likhna ginti nahi barhata. */
function paper_edit_count(array $ids, array $pattern): int {
    $ids = array_map('intval', $ids);
    $orig = (isset($pattern['original_ids']) && is_array($pattern['original_ids'])) ? array_map('intval', $pattern['original_ids']) : $ids;
    $n = count(array_diff($orig, $ids));
    $kept = array_intersect($ids, $orig);
    foreach (array_keys(paper_text_edits($pattern)) as $k) if (in_array((int)$k, $kept, true)) $n++;
    return $n;
}

/** "Paper edit karo" patti paper ke upar (make-test, ready-test, MCQ bank). Stateless RT-<id> code par nahi.
 *  Free account ko had batati hai; had 0 ho to Go Pro. */
function paper_edit_cta(string $code, string $medium, bool $answerKey, ?array $user = null, int $classId = 0): string {
    if ($code === '' || str_starts_with($code, 'RT-')) return '';
    $limit = paper_edit_limit($user, $classId);
    if ($limit === 0) {
        return '<div class="pe-cta no-print"><span><b>Paper edit Pro feature hai.</b> Sawal badlo, text likho ya hatao — Go Pro se khulega.</span>'
            . '<a class="btn small" href="' . e(go_pro_url($classId)) . '">Go Pro</a></div>';
    }
    $q = http_build_query(['code' => $code, 'medium' => $medium] + ($answerKey ? ['answer_key' => 1] : []));
    $line = $limit === null
        ? 'Doosre chapter se chuno, text likho ya hatao.'
        : 'Free mein har paper ke ' . $limit . ' sawal badal sakte ho; Pro par jitne chaho.';
    return '<div class="pe-cta no-print"><span><b>Koi sawal badalna hai?</b> ' . e($line) . '</span>'
        . '<a class="btn small" href="paper-edit.php?' . e($q) . '" data-pe-link>&#9998; Paper edit karo</a></div>';
}

function paper_medium_from_request(): string {
    $m = $_POST['medium'] ?? $_GET['medium'] ?? 'dual';
    return in_array($m, ['dual', 'english', 'urdu'], true) ? $m : 'dual';
}


/** Word (Pro) download button for a generated paper preview. Free/guest see Go Pro. */
function word_download_form(?array $user, int $classId, string $code, string $medium, bool $answerKey): string {
    if (!$user || !has_active_subscription($user, $classId)) {
        return '<a class="btn ghost" data-pb-word href="' . e(go_pro_url($classId)) . '">Download Word (Pro)</a>';
    }
    return '<form method="post" action="download-word.php" style="display:inline">'
        . csrf_field()
        . '<input type="hidden" name="paper_code" value="' . e($code) . '">'
        . '<input type="hidden" name="medium" value="' . e($medium) . '">'
        . '<input type="hidden" name="answer_key" value="' . ($answerKey ? '1' : '0') . '">'
        . paper_code_field()
        . '<button class="btn ghost" type="submit" data-pb-word>Download Word (Pro)</button></form>';
}

/** Paper Save (waqax #18): paper isi browser mein yaad (localStorage, aakhri 5) — JS: assets/js/history.js.
 *  $url = paper dobara kholne ka link: ready test ka apna URL (sawal fixed), baqi paper-edit.php?code=.
 *  $key = ek hi paper do dafa save na ho. $pb = phone paper bar ka "Save" isi button ko dabata hai. */
function paper_save_button(array $subject, string $title, string $url, float $marks, string $medium, string $key, string $class = 'btn ghost', bool $pb = true): string {
    $data = [
        'k' => $key, 'u' => $url, 't' => $title,
        's' => (string)($subject['name'] ?? ''), 'c' => (int)($subject['class_id'] ?? 0),
        'cl' => (string)($subject['class_label'] ?? ''),
        'm' => rtrim(rtrim(number_format($marks, 2, '.', ''), '0'), '.'), 'md' => $medium,
    ];
    return '<button type="button" class="' . e($class) . ' save-paper-btn" data-save-paper="' . e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"'
        . ($pb ? ' data-pb-save' : '') . ' aria-pressed="false"><span class="sp-ico" aria-hidden="true">&#9734;</span> <span class="sp-txt">Save</span></button>';
}
/** Saved paper ka link (make-test / MCQ bank / paper edit): khali ya RT- code par null (Save nahi dikhta). */
function paper_saved_url(string $code, string $medium, bool $answerKey): ?string {
    if ($code === '' || str_starts_with($code, 'RT-')) return null;
    return 'paper-edit.php?' . http_build_query(['code' => $code, 'medium' => $medium] + ($answerKey ? ['answer_key' => 1] : []));
}

/** Phone par neeche paper bar (IP-6.7): PDF · Word · Save · Options. Bar ke button page ke asal buttons
 *  ([data-pb-pdf], [data-pb-word]) dabate hain — Pro check, CSRF, limits wahi rehte hain.
 *  Options = #paper-opts (sidebar/toolbar) phone par bottom sheet. JS: assets/js/sheet.js. */
function paper_action_bar(): string {
    $i = static function (string $d): string {
        return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    };
    return '<nav class="paperbar no-print" id="paperbar" aria-label="Paper actions">'
        . '<button type="button" data-pb="pdf">' . $i('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 11v6"/><path d="m9 14 3 3 3-3"/>') . '<span>PDF</span></button>'
        . '<button type="button" data-pb="word">' . $i('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="m8.5 12 1.2 5 2.3-4 2.3 4 1.2-5"/>') . '<span>Word</span></button>'
        . '<button type="button" data-pb="save" hidden>' . $i('<path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4-7 4V4a1 1 0 0 1 1-1z"/>') . '<span>Save</span></button>'
        . '<button type="button" data-pb="options" aria-controls="paper-opts" aria-expanded="false">' . $i('<path d="M4 7h10"/><path d="M18 7h2"/><circle cx="16" cy="7" r="2"/><path d="M4 17h4"/><path d="M12 17h8"/><circle cx="10" cy="17" r="2"/>') . '<span>Options</span></button>'
        . '</nav>';
}

/** Options sheet ka wrapper (desktop par display:contents — sidebar waisa hi). */
function paper_opts_start(): string {
    return '<div class="paper-opts no-print" id="paper-opts" hidden>';
}
function paper_opts_head(): string {
    return '<div class="paper-opts-head"><b>Paper options</b><button type="button" class="paper-opts-done" data-pb-close>Done</button></div>';
}

/** Paper code on/off switch (screen + print + Word). JS: paper-fit.js, pasand browser mein yaad rehti hai.
 *  $style: 'switch' (sidebar/toolbar) ya 'ppv' (past paper view ka toggle). Naam nahi — form submit nahi hota. */
function paper_code_switch(string $style = 'switch'): string {
    if ($style === 'ppv') {
        return '<label class="ppv-toggle"><span><b>Paper code</b><small>Header mein paper ka code</small></span>'
            . '<input type="checkbox" data-paper-code-toggle checked><i></i></label>';
    }
    return '<div class="switch-row paper-code-row"><span>Paper code</span>'
        . '<label class="switch"><input type="checkbox" data-paper-code-toggle checked aria-label="Paper code dikhao"><i></i></label></div>';
}

/** Word form ke liye: paper code dikhana hai ya nahi (JS switch ke saath value badalti hai). */
function paper_code_field(): string {
    return '<input type="hidden" name="show_code" value="1" data-paper-code-field>';
}

/** Word download request mein paper code band to khaali code (docx mein Paper Code chhup jata hai). */
function paper_code_from_request(string $code): string {
    return (($_POST['show_code'] ?? '1') === '0') ? '' : $code;
}

/**
 * Render a printable board-style paper (shared: ready tests, MCQ bank,
 * make-test, structured past papers). Layout pages:
 *  1) Objective — institute header + obtained-marks box, navy/gold title bar,
 *     Name/Roll/Paper Code/Marks/Time line, Urdu note, bubble ANSWER SHEET,
 *     MCQ table (dual/Urdu: D C B A | Questions | No — RTL order).
 *  2) Subjective — same header, Part-I short groups (attempt any FIVE of
 *     eight when grouped), Part-II long questions, English left / Urdu right,
 *     faint institute-logo watermark.
 *  3) Answer key — header + ANSWER KEY title bar + numbered answers table.
 * $opts keys: subject, user, title, mcqs, shorts, longs, others, total_marks,
 * time, medium, answer_key, code, watermarked, attempt_note, bubble_sheet,
 * board_label (title-bar right), syllabus_line, short_attempt, short_total,
 * long_attempt, long_total, long_parts (pair longs as (a)/(b) of one question),
 * objective_time, subjective_time (minutes; derived when missing).
 */
function render_paper(array $opts): void {
    $subject = $opts['subject'];
    $user = $opts['user'] ?? null;
    $medium = $opts['medium'] ?? 'dual';
    $showEn = $medium !== 'urdu';
    $showUr = $medium !== 'english';
    $mcqs = array_values($opts['mcqs'] ?? []);
    $shorts = array_values($opts['shorts'] ?? []);
    $longs = array_values($opts['longs'] ?? []);
    $others = array_values($opts['others'] ?? []);
    $instName = trim((string)($user['institute_name'] ?? '')) ?: trim((string)($user['name'] ?? '')) ?: 'Your Institute Name';
    $city = trim((string)($user['city'] ?? ''));
    $addrLine = trim(trim((string)($user['address'] ?? '')) . ' ' . trim((string)($user['phone'] ?? '')));
    $logo = $user['logo_path'] ?? null;
    // Institute profile: paper ke aakhir mein user ki apni line (update-institute-profile.sql); khali = kuch nahi.
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    $footHtml = $footerLine !== '' ? '<div class="bp-footer-line">' . e($footerLine) . '</div>' : '';
    $watermarked = !empty($opts['watermarked']);
    $code = (string)($opts['code'] ?? '-');
    $title = trim((string)($opts['title'] ?? '')) ?: 'Test Paper';
    $rightLabel = trim((string)($opts['board_label'] ?? '')) ?: 'PaperSetter.pk';
    $syllabus = trim((string)($opts['syllabus_line'] ?? ''));
    // Edit mode (paper-edit.php): har sawal par data-qid — baqi pages ka HTML bilkul wahi.
    $editable = !empty($opts['editable']);
    $qa = fn(array $q) => $editable ? ' data-qid="' . (int)$q['id'] . '"' . (!empty($q['_edited']) ? ' data-edited="1"' : '') : '';
    $fmt = fn($n) => rtrim(rtrim(number_format((float)$n, 2), '0'), '.');
    $sum = fn(array $list) => array_sum(array_map(fn($q) => (float)($q['marks'] ?? 0), $list));

    // Short groups: board papers ask Q2/Q3/Q4, eight each, attempt any five.
    $shortAttemptTotal = (int)($opts['short_attempt'] ?? 0);
    $shortGroups = [];
    if (count($shorts) >= 16) {
        foreach (array_chunk($shorts, 8) as $chunk) $shortGroups[] = $chunk;
    } elseif ($shorts) {
        $shortGroups[] = $shorts;
    }
    $groupCount = max(1, count($shortGroups));
    $attemptPerGroup = [];
    foreach ($shortGroups as $gi => $chunk) {
        if ($shortAttemptTotal > 0 && $shortAttemptTotal < count($shorts)) {
            $attemptPerGroup[$gi] = max(1, (int)round($shortAttemptTotal / $groupCount));
        } elseif (count($chunk) === 8 && count($shorts) >= 16) {
            $attemptPerGroup[$gi] = 5; // board default jab pattern data na ho
        } else {
            $attemptPerGroup[$gi] = count($chunk);
        }
        $attemptPerGroup[$gi] = min($attemptPerGroup[$gi], count($chunk));
    }

    // Long questions: past papers mein (a)/(b) parts pairs mein aate hain.
    $longParts = !empty($opts['long_parts']) && count($longs) >= 2;
    $longGroups = $longParts ? array_chunk($longs, 2) : array_map(fn($q) => [$q], $longs);
    $longAttempt = (int)($opts['long_attempt'] ?? 0);
    if ($longAttempt <= 0 || $longAttempt > count($longGroups)) {
        $longAttempt = ($longParts && count($longGroups) >= 3) ? count($longGroups) - 1 : count($longGroups);
    }

    // Effective section marks (choice ho to sirf attempted share).
    $objMarks = $sum($mcqs);
    $shortMarks = 0.0;
    foreach ($shortGroups as $gi => $chunk) {
        $per = count($chunk) ? $sum($chunk) / count($chunk) : 0;
        $shortMarks += $per * $attemptPerGroup[$gi];
    }
    $longMarks = 0.0;
    if ($longGroups) {
        $groupMarks = array_map(fn($g) => $sum($g), $longGroups);
        $longMarks = (array_sum($groupMarks) / count($groupMarks)) * $longAttempt;
    }
    $otherMarks = $sum($others);
    $subjMarks = $shortMarks + $longMarks + $otherMarks;
    $totalMarks = (float)($opts['total_marks'] ?? 0);
    if ($totalMarks <= 0) $totalMarks = $objMarks + $subjMarks;

    // Time: caller de to wohi, warna marks se andaza (12 MCQ = 15 min,
    // 48 subjective marks = 1:45 — board ratio).
    $time = (int)($opts['time'] ?? 0);
    $objTime = (int)($opts['objective_time'] ?? 0);
    $subjTime = (int)($opts['subjective_time'] ?? 0);
    if ($objTime <= 0 && $mcqs) $objTime = max(5, (int)(ceil(count($mcqs) * 1.25 / 5) * 5));
    if ($subjTime <= 0 && $subjMarks > 0) $subjTime = max(15, (int)(round($subjMarks * 2.2 / 5) * 5));
    if ($time > 0 && $mcqs && $subjMarks > 0 && empty($opts['objective_time']) && empty($opts['subjective_time'])) {
        // Caller ka total time pattern se hai — marks ke hisaab se baant do.
        $share = $totalMarks > 0 ? $objMarks / $totalMarks : 0.2;
        $objTime = max(5, (int)(round($time * $share / 5) * 5));
        $subjTime = max(5, $time - $objTime);
    }
    $fmtTime = function (int $min): string {
        if ($min < 60) return $min . ' min';
        $h = intdiv($min, 60); $m = $min % 60;
        return $h . ':' . str_pad((string)$m, 2, '0', STR_PAD_LEFT) . ' Hours';
    };
    $words = [1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE', 6 => 'SIX', 7 => 'SEVEN', 8 => 'EIGHT', 9 => 'NINE', 10 => 'TEN'];
    $roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii'];
    $classLabel = (string)($subject['class_label'] ?? '');
    $subjectName = (string)($subject['name'] ?? '');

    $header = function (?float $obtainedOf) use ($instName, $city, $addrLine, $logo, $subjectName, $classLabel, $title, $rightLabel, $fmt, $watermarked) {
        ?>
  <div class="bp-head">
    <div class="bp-logo"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="logo"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($instName, 0, 1))) ?></span><?php endif; ?></div>
    <div class="bp-inst">
      <div class="bp-inst-name"><?= e(mb_strtoupper($instName)) ?></div>
      <?php if ($city !== ''): ?><div class="bp-city">&#128205; <?= e($city) ?></div>
      <?php elseif ($addrLine !== ''): ?><div class="bp-city"><?= e($addrLine) ?></div><?php endif; ?>
    </div>
    <?php if ($obtainedOf !== null): ?>
    <div class="bp-obtained"><div class="bp-obtained-head">OBTAINED MARKS</div><div class="bp-obtained-box"></div><div class="bp-obtained-foot">out of <?= e($fmt($obtainedOf)) ?></div></div>
    <?php else: ?><div class="bp-obtained-spacer"></div><?php endif; ?>
  </div>
  <div class="bp-titlebar">
    <span class="bp-tb-left"><?= e(mb_strtoupper($subjectName . ($classLabel !== '' ? ' · ' . $classLabel : ''))) ?></span>
    <span class="bp-tb-mid"><?= e(mb_strtoupper($title)) ?></span>
    <span class="bp-tb-right"><?= e($rightLabel) ?></span>
  </div>
        <?php
    };
    $metaLine = function (float $marks, int $minutes) use ($code, $fmt, $fmtTime, $syllabus) {
        ?>
  <div class="bp-meta">
    <span>Name: <i class="bp-line bp-line-wide"></i></span>
    <span>Roll No: <i class="bp-line"></i></span>
    <span class="bp-code">Paper Code: <b><?= e($code) ?></b></span>
    <span>Marks: <b><?= e($fmt($marks)) ?></b></span>
    <?php if ($minutes > 0): ?><span>Time: <b><?= e($fmtTime($minutes)) ?></b></span><?php endif; ?>
  </div>
  <?php if ($syllabus !== ''): ?><div class="bp-syllabus"><?= e($syllabus) ?></div><?php endif; ?>
        <?php
    };
    $qText = function (array $q) use ($showEn, $showUr) {
        $en = trim((string)($q['text_en'] ?? ''));
        $ur = trim((string)($q['text_ur'] ?? ''));
        if ($showUr && $ur !== '') echo '<span class="urdu bp-ur">' . e($ur) . '</span>';
        if ($showEn && $en !== '') echo '<span class="bp-en">' . e($en) . '</span>';
        if (!$showEn && $ur === '' && $en !== '') echo '<span class="bp-en">' . e($en) . '</span>';
        if (!$showUr && $en === '' && $ur !== '') echo '<span class="urdu bp-ur">' . e($ur) . '</span>';
    };
    ?>
<div class="paper board-paper">
  <?php if ($watermarked): ?><div class="watermark">FREE SAMPLE</div><?php endif; ?>

  <?php if ($mcqs): ?>
  <section class="bp-page bp-objective">
    <?php $header($objMarks); $metaLine($objMarks, $objTime); ?>
    <div class="bp-note urdu">نوٹ: ہر سوال کے چار ممکنہ جوابات A، B، C اور D دیے گئے ہیں۔ جوابی کاپی پر ہر سوال کے سامنے دیے گئے دائروں میں سے درست جواب والے دائرے کو مارکر یا پین سے بھر دیں۔ ایک سے زیادہ دائرے بھرنے یا کاٹنے کی صورت میں وہ جواب غلط تصور ہوگا۔</div>
    <?php if (!empty($opts['bubble_sheet'])): ?>
    <div class="bp-answer-sheet">
      <div class="bp-as-head"><b>ANSWER SHEET</b><span>Fill one circle for each question with a pen</span><span class="urdu">ہر سوال کا ایک دائرہ بھریں</span></div>
      <div class="bp-bubbles">
        <?php foreach ($mcqs as $i => $q): ?>
        <span class="bp-bubble-row"><b><?= $i + 1 ?></b><?php foreach (['A', 'B', 'C', 'D'] as $l): ?><i><?= $l ?></i><?php endforeach; ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <table class="bp-mcq-table">
      <thead><tr>
        <?php if ($showUr): ?><th>D</th><th>C</th><th>B</th><th>A</th><th class="bp-q-head">Questions <span class="urdu">سوالات</span></th><th class="bp-no-head">.No</th>
        <?php else: ?><th class="bp-no-head">No.</th><th class="bp-q-head">Questions</th><th>A</th><th>B</th><th>C</th><th>D</th><?php endif; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($mcqs as $i => $q): $qopts = json_decode($q['options_json'] ?? '{}', true) ?: []; ?>
        <tr<?= $qa($q) ?>>
          <?php if ($showUr): ?>
            <?php foreach (['D', 'C', 'B', 'A'] as $letter): ?>
            <td class="bp-opt"><?php if (isset($qopts[$letter])): ?><?php if (!empty($qopts[$letter]['ur'])): ?><span class="urdu bp-ur"><?= e($qopts[$letter]['ur']) ?></span><?php endif; ?><?php if ($showEn && !empty($qopts[$letter]['en'])): ?><span class="bp-en"><?= e($qopts[$letter]['en']) ?></span><?php endif; ?><?php if (!$showEn && empty($qopts[$letter]['ur']) && !empty($qopts[$letter]['en'])): ?><span class="bp-en"><?= e($qopts[$letter]['en']) ?></span><?php endif; ?><?php endif; ?></td>
            <?php endforeach; ?>
            <td class="bp-q"><?php $qText($q); ?></td>
            <td class="bp-no"><b><?= $i + 1 ?></b></td>
          <?php else: ?>
            <td class="bp-no"><b><?= $i + 1 ?></b></td>
            <td class="bp-q"><?php $qText($q); ?></td>
            <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
            <td class="bp-opt"><?php if (isset($qopts[$letter])): ?><span class="bp-en"><?= e($qopts[$letter]['en'] ?? ($qopts[$letter]['ur'] ?? '')) ?></span><?php endif; ?></td>
            <?php endforeach; ?>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="bp-end">— — — &#9734; &#9734; &#9734; &#9734; &#9734; — — —</div>
    <?php if (!($shorts || $longs || $others)) echo $footHtml; ?>
  </section>
  <?php endif; ?>

  <?php if ($shorts || $longs || $others): ?>
  <section class="bp-page bp-subjective">
    <?php if ($logo): ?><img class="bp-watermark-logo" src="<?= e($logo) ?>" alt=""><?php endif; ?>
    <?php $header($subjMarks); $metaLine($subjMarks, $subjTime); ?>
    <?php if ($shorts && $longs): ?>
    <div class="bp-note-line"><span>Note: Part - I is compulsory. Attempt any <?= e($words[$longAttempt] ?? (string)$longAttempt) ?> (<?= $longAttempt ?>) questions from Part - II.</span><span class="urdu">نوٹ: حصہ اول لازمی ہے۔ حصہ دوم میں سے کوئی سے <?= $longAttempt ?> سوالات کے جوابات لکھیں۔</span></div>
    <?php elseif (!empty($opts['attempt_note'])): ?>
    <div class="bp-note-line"><span><?= e($opts['attempt_note']) ?></span></div>
    <?php endif; ?>

    <?php if ($shorts): ?>
    <h2 class="bp-part">(Part - I : <span class="urdu">حصہ اول</span>)</h2>
    <?php $qNo = $mcqs ? 2 : 1; foreach ($shortGroups as $gi => $chunk): $attempt = $attemptPerGroup[$gi]; $groupMarks = $sum($chunk) / max(1, count($chunk)) * $attempt; ?>
    <div class="bp-qgroup">
      <div class="bp-qgroup-head">
        <span class="bp-marks-box"><?= e($fmt($groupMarks)) ?></span>
        <b><?= $qNo ?>. Write short answers to any <?= e($words[$attempt] ?? (string)$attempt) ?> (<?= $attempt ?>) questions.</b>
        <span class="urdu bp-qgroup-ur"><?= $qNo ?>۔ کوئی سے <?= $attempt ?> سوالات کے مختصر جوابات تحریر کریں۔</span>
      </div>
      <?php foreach ($chunk as $i => $q): ?>
      <div class="bp-subj-row"<?= $qa($q) ?>>
        <div class="bp-subj-en"><?php if ($showEn): ?><?= e(trim((string)($q['text_en'] ?? '')) ?: trim((string)($q['text_ur'] ?? ''))) ?><?php endif; ?></div>
        <div class="bp-subj-ur"><?php if ($showUr && trim((string)($q['text_ur'] ?? '')) !== ''): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?><span class="bp-roman">(<?= e($roman[$i] ?? (string)($i + 1)) ?>)</span></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php $qNo++; endforeach; ?>
    <?php endif; ?>

    <?php if ($others): ?>
    <div class="bp-qgroup">
      <?php foreach ($others as $i => $q): ?>
      <div class="bp-subj-row"<?= $qa($q) ?>>
        <div class="bp-subj-en"><b>Q<?= $i + 1 ?>.</b> <?php if ($showEn): ?><?= e(trim((string)($q['text_en'] ?? '')) ?: trim((string)($q['text_ur'] ?? ''))) ?><?php endif; ?> <span class="bp-q-marks">(<?= e($fmt($q['marks'] ?? 0)) ?>)</span></div>
        <div class="bp-subj-ur"><?php if ($showUr && trim((string)($q['text_ur'] ?? '')) !== ''): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($longs): ?>
    <h2 class="bp-part">Part - II : <span class="urdu">حصہ دوم</span></h2>
    <div class="bp-note-line"><span><b>Note: Attempt any <?= e($words[$longAttempt] ?? (string)$longAttempt) ?> (<?= $longAttempt ?>) questions.</b></span><span class="urdu">نوٹ: کوئی سے <?= $longAttempt ?> سوالات کے جوابات تحریر کریں۔</span></div>
    <?php $longStart = ($mcqs ? 2 : 1) + count($shortGroups); foreach ($longGroups as $gi => $group): ?>
    <div class="bp-long-group">
      <?php foreach ($group as $pi => $q): ?>
      <div class="bp-subj-row bp-long-row"<?= $qa($q) ?>>
        <div class="bp-subj-en"><span class="bp-q-marks">(<?= e($fmt($q['marks'] ?? 0)) ?>)</span> <?php if ($showEn): ?><?= e(trim((string)($q['text_en'] ?? '')) ?: trim((string)($q['text_ur'] ?? ''))) ?><?php endif; ?></div>
        <div class="bp-subj-ur"><?php if ($showUr && trim((string)($q['text_ur'] ?? '')) !== ''): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php endif; ?>
          <span class="bp-roman"><?php if ($longParts): ?>(<?= $pi === 0 ? 'a' : 'b' ?>)<?php endif; ?><?= $pi === 0 ? ' <b>' . ($longStart + $gi) . '</b>' : '' ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <div class="bp-end">— — — &#9734; &#9734; &#9734; &#9734; &#9734; — — —</div>
    <?= $footHtml ?>
  </section>
  <?php endif; ?>

  <?php if (!empty($opts['answer_key']) && $mcqs): ?>
  <section class="bp-page bp-answer-key">
    <?php if ($logo): ?><img class="bp-watermark-logo" src="<?= e($logo) ?>" alt=""><?php endif; ?>
    <?php
      // Answer key page: obtained box nahi, title bar mein ANSWER KEY.
      $savedTitle = $title; $savedRight = $rightLabel;
      $title = 'ANSWER KEY · MCQS'; $rightLabel = 'For teachers';
      // Closures purani values pakray hue hain, is liye header dobara banao:
      ?>
  <div class="bp-head">
    <div class="bp-logo"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="logo"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($instName, 0, 1))) ?></span><?php endif; ?></div>
    <div class="bp-inst">
      <div class="bp-inst-name"><?= e(mb_strtoupper($instName)) ?></div>
      <?php if ($city !== ''): ?><div class="bp-city">&#128205; <?= e($city) ?></div>
      <?php elseif ($addrLine !== ''): ?><div class="bp-city"><?= e($addrLine) ?></div><?php endif; ?>
    </div>
    <div class="bp-obtained-spacer"></div>
  </div>
  <div class="bp-titlebar">
    <span class="bp-tb-left"><?= e(mb_strtoupper($subjectName . ($classLabel !== '' ? ' · ' . $classLabel : ''))) ?></span>
    <span class="bp-tb-mid">ANSWER KEY · MCQS</span>
    <span class="bp-tb-right">For teachers</span>
  </div>
    <?php foreach (array_chunk($mcqs, 15) as $ci => $chunk): ?>
    <table class="bp-key-table">
      <thead><tr><th class="bp-key-test">Test</th><?php foreach ($chunk as $j => $q): ?><th><?= $ci * 15 + $j + 1 ?></th><?php endforeach; ?></tr></thead>
      <tbody><tr>
        <td class="bp-key-name"><?= $ci === 0 ? e($savedTitle) : e($savedTitle . ' (cont.)') ?></td>
        <?php foreach ($chunk as $q): ?><td><b><?= e($q['correct_option'] ?? '-') ?></b></td><?php endforeach; ?>
      </tr></tbody>
    </table>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($watermarked): ?><div class="bp-free-foot">Free sample — PaperSetter.pk · Go Pro par institute ka naam aur logo baghair mark ke aayega</div><?php endif; ?>
</div>
    <?php
}

/**
 * Saved paper (generated_papers) ko dobara render ke liye tayyar karo — paper-edit.php.
 * Title/marks/choice wahi jo asal page (make-test / ready-test / MCQ bank) deta tha.
 * Returns null agar subject na mile.
 */
function saved_paper_view(PDO $pdo, array $paper, ?array $user, string $medium, bool $answerKey): ?array {
    $subject = fetch_subject($pdo, (int)$paper['subject_id']);
    if (!$subject) return null;
    $pattern = json_decode((string)($paper['pattern_json'] ?? '{}'), true);
    $pattern = is_array($pattern) ? $pattern : [];
    $ids = json_decode((string)($paper['question_ids_json'] ?? '[]'), true);
    $ids = is_array($ids) ? array_values(array_map('intval', $ids)) : [];
    $questions = apply_text_edits(questions_by_ids($pdo, $ids), paper_text_edits($pattern));
    $parts = split_questions_by_type($questions);
    $sum = function (array $list): float { $t = 0.0; foreach ($list as $q) $t += (float)$q['marks']; return $t; };
    $time = max(5, (int)($pattern['time_minutes'] ?? 40));
    $opts = [
        'subject' => $subject, 'user' => $user,
        'mcqs' => $parts['mcqs'], 'shorts' => $parts['shorts'], 'longs' => $parts['longs'], 'others' => $parts['others'],
        'time' => $time, 'medium' => $medium, 'answer_key' => $answerKey,
        'code' => (string)$paper['paper_code'],
        'watermarked' => !has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']),
        'bubble_sheet' => true, 'editable' => true,
    ];
    $kind = 'make';
    $back = 'make-test.php?subject_id=' . (int)$subject['id'];
    $title = 'Create Your Own Test';
    if (!empty($pattern['ready_test_id'])) {
        $st = $pdo->prepare('SELECT rt.*, p.short_total, p.short_attempt, p.long_total, p.long_attempt, p.total_marks AS pattern_marks
            FROM ready_tests rt LEFT JOIN patterns p ON p.id = rt.pattern_id WHERE rt.id = ?');
        $st->execute([(int)$pattern['ready_test_id']]);
        $test = $st->fetch() ?: null;
        $kind = 'ready';
        $title = $test ? (string)$test['title'] : 'Ready Test';
        $back = 'ready-test.php?id=' . (int)$pattern['ready_test_id'];
        if ($test) {
            // ready-test.php jaisa: choice ho to sirf attempted share marks mein.
            $sec = function (array $list, int $attempt, int $total) use ($sum): float {
                $s = $sum($list);
                if ($total > 0 && $attempt > 0 && $attempt < $total && count($list) > $attempt) return round($s * $attempt / max(1, count($list)));
                return $s;
            };
            $tm = $sum($parts['mcqs'])
                + $sec($parts['shorts'], (int)($test['short_attempt'] ?? 0), (int)($test['short_total'] ?? 0))
                + $sec($parts['longs'], (int)($test['long_attempt'] ?? 0), (int)($test['long_total'] ?? 0))
                + $sum($parts['others']);
            $opts['total_marks'] = $tm > 0 ? $tm : (float)($test['pattern_marks'] ?? 0);
            $opts['syllabus_line'] = category_label((string)($test['category'] ?? '')) . ' test';
            foreach (['short_attempt', 'short_total', 'long_attempt', 'long_total'] as $k) $opts[$k] = (int)($test[$k] ?? 0);
            $note = '';
            if ($opts['short_attempt'] && $opts['short_total'] && $opts['short_attempt'] < $opts['short_total']) $note .= 'Short questions: attempt any ' . $opts['short_attempt'] . ' of ' . $opts['short_total'] . '. ';
            if ($opts['long_attempt'] && $opts['long_total'] && $opts['long_attempt'] < $opts['long_total']) $note .= 'Long questions: attempt any ' . $opts['long_attempt'] . ' of ' . $opts['long_total'] . '.';
            $opts['attempt_note'] = trim($note);
        }
    } elseif (!empty($pattern['mcq_bank'])) {
        $kind = 'mcq';
        $back = 'mcq-bank.php?subject_id=' . (int)$subject['id'];
        $title = 'MCQ Bank — ' . (($pattern['mode'] ?? '') === 'single' ? 'Single Chapter' : 'Multi Chapter') . ' (' . count($parts['mcqs']) . ' MCQs)';
    }
    if (!empty($pattern['smart'])) {
        // Smart Syllabus se bana paper: line paper par bhi wapas aaye.
        $smartLine = 'Smart Syllabus ' . (int)$pattern['smart'];
        $opts['syllabus_line'] = !empty($opts['syllabus_line']) ? $opts['syllabus_line'] . ' · ' . $smartLine : $smartLine;
    }
    if (!isset($opts['total_marks'])) $opts['total_marks'] = $sum($questions);
    $opts['title'] = $title;
    return [
        'subject' => $subject, 'opts' => $opts, 'questions' => $questions, 'ids' => $ids,
        'pattern' => $pattern, 'kind' => $kind, 'back' => $back, 'title' => $title,
        'missing' => max(0, count($ids) - count($questions)),
    ];
}
