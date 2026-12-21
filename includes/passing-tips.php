<?php
declare(strict_types=1);
require_once __DIR__ . '/smart-syllabus.php';

/**
 * Passing Tips 2027 (PASSING-TIPS-MODULE.md §3): PECTAA pairing scheme se "kam se kam kaun se chapters
 * parh kar kitne marks" ka hisaab. Data: passing_groups + passing_items (database/update-passing-tips-seed.sql),
 * chapters, smart_syllabus (poora bahar chapter plan se nikal jata hai). Jumle / tips PHP mein, DB mein nahi.
 *   passing_data()  -> scheme, groups, chapters, out, topics, mode (plan | tips | none)
 *   passing_marks() -> chapter set ke marks (MCQ / short / long, group-wise, long sawal)
 *   passing_plans() -> weak / average / topper
 */

function passing_tables_ready(?PDO $pdo): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    if (!$pdo) return $ok = false;
    try { $pdo->query('SELECT 1 FROM passing_groups LIMIT 1'); $pdo->query('SELECT 1 FROM passing_items LIMIT 1'); return $ok = true; }
    catch (Throwable $ex) { return $ok = false; }
}

/** Plan keys: label, short line, accent class. */
function passing_plan_labels(): array {
    return [
        'weak' => ['Weak', 'Sirf pass', 'pt-weak'],
        'average' => ['Average', 'Achhe marks', 'pt-avg'],
        'topper' => ['Topper', 'Poore marks', 'pt-top'],
    ];
}

function passing_pass_marks(int $total): int {
    return (int)ceil($total * 0.33);
}

/** "2:30 hours (Objective 20 min + …)" -> "2h 30m", "3 hours" -> "3h". */
function passing_time(string $duration): string {
    $first = trim(pairing_duration_parts($duration)[0]);
    if (preg_match('/^(\d+):(\d{2})\s*h/i', $first, $m)) return (int)$m[1] . 'h ' . (int)$m[2] . 'm';
    if (preg_match('/^(\d+)\s*h(?:ours?|rs?)?\b/i', $first, $m)) return (int)$m[1] . 'h';
    if (preg_match('/^(\d+)\s*min/i', $first, $m)) return (int)$m[1] . 'm';
    return $first;
}

function passing_num(float $f): string {
    return rtrim(rtrim(number_format($f, 1, '.', ''), '0'), '.') ?: '0';
}

/** Long needs string -> ['any' => [ch…]] (| = koi ek) ya ['all' => [ch…]] (, = sab). */
function passing_needs(string $needs): array {
    if (str_contains($needs, '|')) return ['any' => array_map('intval', explode('|', $needs))];
    return ['all' => array_map('intval', array_filter(explode(',', $needs), 'strlen'))];
}

/**
 * Ek subject ka saara data. mode: 'plan' (groups seeded), 'tips' (pairing scheme hai magar chapter plan nahi —
 * language / Islamiyat waghera), 'none' (pairing scheme hi nahi).
 */
function passing_data(PDO $pdo, array $subject): array {
    static $cache = [];
    $sid = (int)$subject['id'];
    if (isset($cache[$sid])) return $cache[$sid];
    $year = pairing_session_year();
    $scheme = null;
    try {
        $st = $pdo->prepare('SELECT * FROM pairing_schemes WHERE subject_id = ? AND session_year = ? AND is_active = 1 LIMIT 1');
        $st->execute([$sid, $year]);
        $scheme = $st->fetch() ?: null;
        if ($scheme) {
            $st = $pdo->prepare('SELECT * FROM pairing_scheme_rows WHERE scheme_id = ? ORDER BY sort_order, id');
            $st->execute([(int)$scheme['id']]);
            $scheme['rows'] = $st->fetchAll();
        }
    } catch (Throwable $ex) { $scheme = null; }

    $groups = [];
    if ($scheme && passing_tables_ready($pdo)) {
        $st = $pdo->prepare('SELECT * FROM passing_groups WHERE subject_id = ? AND session_year = ? ORDER BY sort_order, id');
        $st->execute([$sid, $year]);
        foreach ($st->fetchAll() as $g) { $g['items'] = []; $groups[(int)$g['id']] = $g; }
        if ($groups) {
            $in = implode(',', array_map('intval', array_keys($groups)));
            foreach ($pdo->query("SELECT * FROM passing_items WHERE group_id IN ($in) ORDER BY sort_order, id")->fetchAll() as $it) {
                $groups[(int)$it['group_id']]['items'][] = $it;
            }
        }
    }

    $st = $pdo->prepare('SELECT id, number, title_en FROM chapters WHERE subject_id = ? ORDER BY number, id');
    $st->execute([$sid]);
    $chapters = [];
    foreach ($st->fetchAll() as $ch) $chapters[(int)$ch['number']] = $ch;

    $smart = smart_syllabus($pdo, $sid);
    $out = []; $topics = [];
    foreach ($chapters as $n => $ch) {
        $cid = (int)$ch['id'];
        if ($smart && isset($smart['excluded'][$cid])) $out[$n] = true;
        elseif ($smart && isset($smart['partial'][$cid])) $topics[$n] = count($smart['details'][$cid] ?? []);
    }

    $mode = $groups ? 'plan' : ($scheme ? 'tips' : 'none');
    return $cache[$sid] = ['subject' => $subject, 'scheme' => $scheme, 'groups' => array_values($groups),
        'chapters' => $chapters, 'out' => $out, 'topics' => $topics, 'smart' => $smart, 'mode' => $mode];
}

/** Woh chapters jin ka kisi group mein item hai, poora-bahar aur na-maujood chapters ke baghair (sorted). */
function passing_candidates(array $data): array {
    $set = [];
    foreach ($data['groups'] as $g) {
        foreach ($g['items'] as $it) {
            if ($g['kind'] === 'long') {
                $nd = passing_needs((string)$it['needs']);
                foreach ($nd['any'] ?? $nd['all'] as $c) $set[$c] = true;
            } elseif ((int)$it['q_count'] > 0) {
                $set[(int)$it['chapter_number']] = true;
            }
        }
    }
    $c = array_keys($set);
    $c = array_values(array_filter($c, fn($n) => isset($data['chapters'][$n]) && !isset($data['out'][$n])));
    sort($c);
    return $c;
}

/**
 * Chapter set S ke marks (§3): MCQ = Σ q_count × marks_each; short group = min(Σ, attempt) × marks_each;
 * long group = har sawal ke un parts ke marks jin ki needs S se poori ho, phir top attempt_q sawal.
 */
function passing_marks(array $data, array $set): array {
    $in = array_fill_keys(array_map('intval', $set), true);
    $res = ['total' => 0.0, 'mcq' => 0.0, 'short' => 0.0, 'long' => 0.0, 'by_group' => [], 'long_qs' => []];
    foreach ($data['groups'] as $g) {
        $each = (float)$g['marks_each'];
        $row = ['label' => $g['q_label'], 'kind' => $g['kind'], 'total_q' => (int)$g['total_q'], 'attempt_q' => (int)$g['attempt_q'], 'got' => 0, 'marks' => 0.0, 'qs' => []];
        if ($g['kind'] === 'long') {
            $qs = [];
            foreach ($g['items'] as $it) {
                $q = (string)$it['long_q'];
                $qs[$q] ??= ['q' => $q, 'marks' => 0.0, 'parts' => [], 'whole' => false, 'has_parts' => false];
                if ($it['part'] !== '') $qs[$q]['has_parts'] = true;
                $nd = passing_needs((string)$it['needs']);
                $ok = isset($nd['any'])
                    ? (bool)array_filter($nd['any'], fn($c) => isset($in[$c]))
                    : ($nd['all'] && !array_filter($nd['all'], fn($c) => !isset($in[$c])));
                if (!$ok) continue;
                if ($it['part'] === '') { $qs[$q]['marks'] += $each; $qs[$q]['whole'] = true; }
                else { $qs[$q]['marks'] += (float)$it['part_marks']; $qs[$q]['parts'][] = $it['part']; }
            }
            $scored = array_values(array_filter($qs, fn($x) => $x['marks'] > 0));
            usort($scored, fn($a, $b) => $b['marks'] <=> $a['marks'] ?: strnatcmp($b['q'], $a['q'])); // barabar marks: bara sawal number pehle
            $take = array_slice($scored, 0, (int)$g['attempt_q']);
            foreach ($take as $x) {
                $row['marks'] += $x['marks'];
                $full = $x['whole'] || count($x['parts']) === 2;
                $res['long_qs'][] = ['q' => $x['q'], 'marks' => $x['marks'], 'full' => $full, 'parts' => $full ? [] : $x['parts'], 'group' => $g['q_label']];
            }
            $row['got'] = count($take);
            $row['qs'] = array_column($take, 'q');
            $res['long'] += $row['marks'];
        } else {
            foreach ($g['items'] as $it) if (isset($in[(int)$it['chapter_number']])) $row['got'] += (int)$it['q_count'];
            $use = $g['kind'] === 'short' ? min($row['got'], (int)$g['attempt_q']) : $row['got'];
            $row['marks'] = $use * $each;
            $res[$g['kind']] += $row['marks'];
        }
        $res['by_group'][] = $row;
    }
    $res['total'] = $res['mcq'] + $res['short'] + $res['long'];
    return $res;
}

/**
 * Weak / Average / Topper (§3). Weak = sab se kam chapters jin ke marks >= pass + max(3, 5%);
 * Average = sab se kam chapters >= 2/3; Topper = saare candidates. Barabar ginti par: zyada marks,
 * phir kam "topics bahar", phir chhote chapter number. Target poore syllabus se bhi na mile -> topper.
 * $only: sirf yeh plans (subject list par sirf 'weak').
 */
function passing_plans(array $data, ?array $only = null): array {
    $total = (int)($data['scheme']['total_marks'] ?? 0);
    $cand = passing_candidates($data);
    $pass = passing_pass_marks($total);
    $targets = ['weak' => $pass + max(3, (int)ceil($total * 0.05)), 'average' => (int)ceil($total * 2 / 3)];
    $topper = ['key' => 'topper', 'chapters' => $cand, 'marks' => passing_marks($data, $cand), 'target' => $total, 'fallback' => false];
    $plans = [];
    foreach (['weak', 'average'] as $k) {
        if ($only !== null && !in_array($k, $only, true)) continue;
        $best = passing_search($data, $cand, $targets[$k]);
        $plans[$k] = $best
            ? ['key' => $k, 'chapters' => $best[0], 'marks' => $best[1], 'target' => $targets[$k], 'fallback' => false]
            : ['key' => $k, 'chapters' => $cand, 'marks' => $topper['marks'], 'target' => $targets[$k], 'fallback' => true];
    }
    if ($only === null || in_array('topper', $only, true)) $plans['topper'] = $topper;
    return $plans;
}

/** Size 1, 2, 3 … ke subsets: pehli size jis mein target pura ho, us ka behtareen set. [chapters, marks] | null. */
function passing_search(array $data, array $cand, int $target): ?array {
    $n = count($cand);
    $fast = passing_compile($data, $cand);
    for ($k = 1; $k <= $n; $k++) {
        $best = null; $bestKey = null;
        $idx = range(0, $k - 1);
        while (true) {
            $mask = 0;
            foreach ($idx as $i) $mask |= 1 << $i;
            $m = passing_fast_total($fast, $mask);
            if ($m >= $target - 1e-9) {
                $topics = 0; $chs = [];
                foreach ($idx as $i) { $chs[] = $cand[$i]; $topics += $data['topics'][$cand[$i]] ?? 0; }
                $key = [-$m, $topics, $chs];
                if ($bestKey === null || $key < $bestKey) { $bestKey = $key; $best = $chs; }
            }
            // agla combination
            $i = $k - 1;
            while ($i >= 0 && $idx[$i] === $n - $k + $i) $i--;
            if ($i < 0) break;
            $idx[$i]++;
            for ($j = $i + 1; $j < $k; $j++) $idx[$j] = $idx[$j - 1] + 1;
        }
        if ($best !== null) return [$best, passing_marks($data, $best)];
    }
    return null;
}

/** Search ke liye groups ko bitmask shakal mein (candidate index = bit). */
function passing_compile(array $data, array $cand): array {
    $bit = array_flip($cand);
    $groups = [];
    foreach ($data['groups'] as $g) {
        $each = (float)$g['marks_each'];
        if ($g['kind'] === 'long') {
            $qs = [];
            foreach ($g['items'] as $it) {
                $nd = passing_needs((string)$it['needs']);
                $any = isset($nd['any']); $mask = 0; $possible = !$any;
                foreach ($nd['any'] ?? $nd['all'] as $c) {
                    if (isset($bit[$c])) { $mask |= 1 << $bit[$c]; if ($any) $possible = true; }
                    elseif (!$any) $possible = false;
                }
                if (!$possible || ($any && !$mask)) continue;
                $qs[(string)$it['long_q']][] = [$any, $mask, $it['part'] === '' ? $each : (float)$it['part_marks']];
            }
            $groups[] = ['long', (int)$g['attempt_q'], array_values($qs)];
        } else {
            $per = [];
            foreach ($g['items'] as $it) if (isset($bit[(int)$it['chapter_number']])) $per[$bit[(int)$it['chapter_number']]] = (int)$it['q_count'];
            $groups[] = [$g['kind'], (int)$g['attempt_q'], $per, $each];
        }
    }
    return $groups;
}

function passing_fast_total(array $groups, int $mask): float {
    $t = 0.0;
    foreach ($groups as $g) {
        if ($g[0] === 'long') {
            $vals = [];
            foreach ($g[2] as $parts) {
                $v = 0.0;
                foreach ($parts as [$any, $m, $marks]) {
                    if ($any ? ($mask & $m) !== 0 : ($mask & $m) === $m) $v += $marks;
                }
                if ($v > 0) $vals[] = $v;
            }
            rsort($vals);
            $t += array_sum(array_slice($vals, 0, $g[1]));
        } else {
            $c = 0;
            foreach ($g[2] as $i => $n) if ($mask & (1 << $i)) $c += $n;
            $t += ($g[0] === 'short' ? min($c, $g[1]) : $c) * $g[3];
        }
    }
    return $t;
}

/** Har chapter: mcq ginti, short [label => n], long ['Q-5', 'Q-7 (a)'], topics bahar, poora bahar. */
function passing_chapter_info(array $data): array {
    $info = [];
    foreach ($data['chapters'] as $n => $ch) {
        $info[$n] = ['number' => $n, 'title' => (string)$ch['title_en'], 'mcq' => 0, 'short' => [], 'long' => [],
            'topics' => $data['topics'][$n] ?? 0, 'out' => isset($data['out'][$n])];
    }
    foreach ($data['groups'] as $g) {
        foreach ($g['items'] as $it) {
            if ($g['kind'] === 'long') {
                $nd = passing_needs((string)$it['needs']);
                foreach ($nd['any'] ?? $nd['all'] as $c) {
                    if (!isset($info[$c])) continue;
                    $lab = $it['long_q'] . ($it['part'] !== '' ? ' (' . $it['part'] . ')' : '');
                    if (!in_array($lab, $info[$c]['long'], true)) $info[$c]['long'][] = $lab;
                }
            } else {
                $c = (int)$it['chapter_number'];
                if (!isset($info[$c])) continue;
                if ($g['kind'] === 'mcq') $info[$c]['mcq'] += (int)$it['q_count'];
                else $info[$c]['short'][$g['q_label']] = ($info[$c]['short'][$g['q_label']] ?? 0) + (int)$it['q_count'];
            }
        }
    }
    return $info;
}

/** Chapter card ki line: "2 MCQ · 3 short · Long Q-5 · 3 topics bahar" (0 wali cheez nahi). */
function passing_chapter_line(array $ci): array {
    $bits = [];
    if ($ci['mcq']) $bits[] = $ci['mcq'] . ' MCQ';
    $sh = array_sum($ci['short']);
    if ($sh) $bits[] = $sh . ' short';
    if ($ci['long']) $bits[] = 'Long ' . implode(', ', $ci['long']);
    return $bits;
}

/** Long sawal ka label plan mein: "Q-5", "Q-7 (sirf a)". */
function passing_long_label(array $lq): string {
    return $lq['q'] . ($lq['full'] ? '' : ' (sirf ' . implode('+', $lq['parts']) . ' hissa)');
}

/** "Exam mein kya karo" — plan ke numbers se bani lines (apne alfaaz). */
function passing_exam_lines(array $data, array $plan): array {
    $lines = [];
    $marks = $plan['marks'];
    foreach ($marks['by_group'] as $g) {
        if ($g['kind'] === 'mcq') {
            $lines[] = $g['total_q'] . ' mein se ' . $g['got'] . ' MCQ in chapters se aate hain — phir bhi saare ' . $g['total_q'] . ' karo, koi khali na chhoro.';
        } elseif ($g['kind'] === 'short' && $g['got'] > 0) {
            $lines[] = $g['label'] . ': ' . $g['total_q'] . ' mein se ' . $g['attempt_q'] . ' karne hain — '
                . ($g['got'] >= $g['attempt_q']
                    ? 'in chapters ke ' . $g['got'] . ' sawal aate hain, in mein se ' . $g['attempt_q'] . ' karo.'
                    : 'in chapters ke ' . $g['got'] . ' sawal pehle karo, baqi jo aata ho.');
        }
    }
    $longGroups = array_filter($marks['by_group'], fn($g) => $g['kind'] === 'long');
    if ($plan['key'] === 'topper') {
        foreach ($longGroups as $g) $lines[] = 'Long (' . $g['label'] . '): ' . $g['total_q'] . ' mein se ' . $g['attempt_q'] . ' karo, jo sab se achha aata ho.';
    } elseif ($marks['long_qs']) {
        $lq = $marks['long_qs']; usort($lq, fn($a, $b) => strnatcmp($a['q'], $b['q']));
        $lines[] = implode(', ', array_map('passing_long_label', $lq)) . ' in chapters se hain — yahi karo.';
    }
    $lines[] = 'In chapters ki definitions aur exercise ke sawal zaroor yaad karo.';
    return $lines;
}

/** Exam day tips — sab subjects ke liye (apne alfaaz). */
function passing_exam_day_tips(): array {
    return [
        'Paper milte hi 5 minute poora paper parho aur pehle woh sawal chuno jo sab se achhe aate hain.',
        'MCQ ka waqt kam hota hai — har MCQ par ek nishan lagao, koi khali na chhoro, ghalat jawab ka number nahi katta.',
        'Short sawal 4-5 lines mein: seedha jawab, zaroorat ho to ek misaal ya formula.',
        'Long sawal mein heading, diagram ya table lagao — saaf likha hua jawab zyada marks leta hai.',
        'Har hisse ke liye waqt pehle tay kar lo aur aakhri 10 minute dobara check karne ke liye rakho.',
        'Roll number aur sawal ka number har jagah saaf likho; jo sawal chhoro uski jagah khali na chhoro, agla shuru karo.',
    ];
}

/** Tips mode (language / Islamiyat waghera) ke subject-type tips. */
function passing_subject_tips(string $slug): array {
    $slug = strtolower($slug);
    if (in_array($slug, ['english', 'urdu'], true)) {
        return [
            'Grammar, translation aur letter / application / story pehle tayyar karo — har saal pakke marks yahin se.',
            'Nazm / poem ki tashreeh ke liye 8-10 ahem ashaar / stanzas aur un ke shayar yaad karo.',
            'Essay / mazmoon ke 4-5 aam mauzu (taleem, science, waqt ki ahmiyat) ki ek ek outline bana lo.',
            'Textbook ke sabaq ke short sawal: har sabaq ka khulasa 4-5 lines mein yaad karo.',
            'Spelling aur handwriting saaf rakho — galat spelling har jagah number kaatti hai.',
        ];
    }
    if (in_array($slug, ['islamiyat', 'islamiat', 'tarjuma-tul-quran', 'ethics'], true)) {
        return [
            'Ayaat / ahadith ka tarjuma aur un ki tashreeh pehle yaad karo — paper ka bara hissa inhi se.',
            'Har baab ke ahem alfaaz ke maani aur chhote sawal ki list bana kar dohrao.',
            'Long sawal mein Quran / hadees ka hawala aur misaal do, phir apne alfaaz mein khulasa.',
            'Pairing scheme mein jo abwab har sawal ke liye hain, pehle wohi mukammal karo.',
        ];
    }
    return [
        'Pairing scheme ke hisaab se jo chapters zyada sawal dete hain, pehle unhein mukammal karo.',
        'Har chapter ki definitions aur exercise ke sawal yaad karo.',
    ];
}

function passing_url(?array $class = null, ?array $subject = null): string {
    $u = 'passing-tips.php';
    if ($class) $u .= '?class=' . rawurlencode(ss_class_slug($class));
    if ($class && $subject) $u .= '&subject=' . rawurlencode(strtolower((string)$subject['slug']));
    return $u;
}

function passing_pdf_url(array $class, array $subject, string $plan = 'weak'): string {
    return 'passing-tips-pdf.php?class=' . rawurlencode(ss_class_slug($class)) . '&subject=' . rawurlencode(strtolower((string)$subject['slug']))
        . '&plan=' . rawurlencode($plan);
}

/** Subject list ki line: "2 chapters se pass" / "Exam tips" / "Pairing jald". */
function passing_subject_line(PDO $pdo, array $subject): array {
    $d = passing_data($pdo, $subject);
    if ($d['mode'] === 'plan') {
        $w = passing_plans($d, ['weak'])['weak'];
        return [(int)$d['scheme']['total_marks'], count($w['chapters']) . ' chapters se pass'];
    }
    if ($d['mode'] === 'tips') return [(int)$d['scheme']['total_marks'], 'Exam tips'];
    return [0, 'Pairing scheme jald'];
}
