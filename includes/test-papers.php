<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/math.php';

/**
 * Test Papers (waqax §22): PECTAA-style series. Har paper ka matan `test_papers.body` mein
 * saade markup mein hai (database/test-papers/README.md). Ye file parse + HTML/Word render karti hai.
 * Free hai: koi entitlement nahi. Question bank / chapters table se koi taalluq nahi.
 * Medium: english | urdu | dual (sirf un papers par jin mein Urdu tarjuma `=u` / `=o` lines hain).
 */

function test_papers_ready(?PDO $pdo): bool {
    if (!$pdo) return false;
    try {
        $pdo->query('SELECT 1 FROM test_papers LIMIT 1');
        return true;
    } catch (Throwable $ex) {
        return false;
    }
}

/** Series key => [heading, short description]. Isi tarteeb mein list page par sections aate hain. */
function test_paper_series(): array {
    return [
        'chapter'  => ['Chapter-wise Tests', 'Har chapter / unit ka alag test'],
        'combined' => ['Combined Tests', 'Do ya zyada chapters ek saath'],
        'half'     => ['Half Book Tests', 'Smart syllabus ka pehla aur doosra hissa'],
        'full'     => ['Full Book Tests', 'Poori smart syllabus, board pattern'],
        'term'     => ['Term Tests', 'Term assessment papers'],
    ];
}

function test_paper_row(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare('SELECT t.*, c.name AS class_name, c.label AS class_label, s.name AS subject_name
        FROM test_papers t JOIN classes c ON c.id = t.class_id JOIN subjects s ON s.id = t.subject_id
        WHERE t.id = ? AND t.is_active = 1');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Paper mein Urdu tarjuma hai? (medium switch sirf tab) */
function test_paper_has_urdu(array $paper): bool {
    return (bool)preg_match('/^=(u|o) /mu', (string)$paper['body']);
}

/** ?medium= se; Urdu na ho to hamesha english. */
function test_paper_medium(array $paper, ?string $want): string {
    if (!test_paper_has_urdu($paper)) return 'english';
    return in_array($want, ['english', 'urdu', 'dual'], true) ? $want : 'dual';
}

/**
 * Body markup -> blocks.
 *  == text               section banner (Objective / Subjective)
 *  . text                plain line (paper ke shuru mein note, ya sawal ke andar)
 *  ## label | text | m   sawal ki heading
 *  ? stem | A | B | C | D   MCQ (poore paper mein lagataar number)
 *  - text                (i), (ii) ... wala item
 *  n- text               1. 2. ... wala item
 *  a- text               (a), (b) ... wala hissa (lambe sawal ke parts; Urdu medium mein (الف), (ب))
 *  u- text               Urdu (RTL) item (1) (2) ... (English paper mein translation wale jumle)
 *  > text                paragraph / passage
 *  ~ text                nazm / shair ki line (lagataar lines ek block)
 *  * a | b | c           words list (a • b • c)
 *  OR                    darmiyan mein OR
 *  =u text               pichli line (heading / MCQ stem / item / paragraph) ka Urdu tarjuma
 *  =o a | b | c | d      pichle MCQ ke options ka Urdu tarjuma
 *  __word__              underline (MCQ ya kisi bhi line mein)
 *  [[19:31 w7|text]]     Quran ki ayat / lafz (tasdeeq shuda text, hawala sirf source ke liye; [[|lafz]] = bina hawala)
 *  $\frac{a}{b}$          formula (TeX subset, includes/math.php; MathML / Word equation)
 */
function test_paper_parse(string $body): array {
    $blocks = [];
    $q = null;
    $mcqNo = 0;
    $push = static function (array $item) use (&$q, &$blocks): void {
        if ($q !== null) $q['items'][] = $item; else $blocks[] = ['type' => 'note'] + $item;
    };
    foreach (preg_split('/\R/u', $body) ?: [] as $line) {
        $line = rtrim($line);
        if (trim($line) === '') continue;
        // [[ref|text]] ke andar wala | split na kare (MCQ / heading / words list)
        if (str_contains($line, '[[')) $line = preg_replace_callback('/\[\[[^\]]*\]\]/u', static fn($m) => str_replace('|', "\x1F", $m[0]), $line) ?? $line;
        // $...$ formula ke andar wala | (|z|, determinant) bhi split na kare
        if (str_contains($line, '$')) $line = preg_replace_callback('/(?<!\\\\)\$[^$]*(?<!\\\\)\$/u', static fn($m) => str_replace('|', "\x1E", $m[0]), $line) ?? $line;
        if (str_starts_with($line, '=u ') || str_starts_with($line, '=o ')) {
            $val = trim(substr($line, 3));
            $isOpts = $line[1] === 'o';
            if ($q !== null && $q['items']) {
                $k = array_key_last($q['items']);
                if ($isOpts) $q['items'][$k]['opts_ur'] = array_map('trim', explode('|', $val));
                else $q['items'][$k]['ur'] = $val;
            } elseif ($q !== null && !$isOpts) {
                $q['ur'] = $val;
            } elseif ($blocks && !$isOpts) {
                $blocks[array_key_last($blocks)]['ur'] = $val;
            }
            continue;
        }
        if (str_starts_with($line, '== ')) {
            if ($q !== null) { $blocks[] = $q; $q = null; }
            $blocks[] = ['type' => 'banner', 'text' => trim(substr($line, 3))];
            continue;
        }
        if (str_starts_with($line, '## ')) {
            if ($q !== null) $blocks[] = $q;
            $p = array_map('trim', explode('|', substr($line, 3)));
            $q = ['type' => 'q', 'label' => $p[0] ?? '', 'text' => $p[1] ?? '', 'marks' => $p[2] ?? '', 'items' => []];
            continue;
        }
        if (str_starts_with($line, '? ')) {
            $p = array_map('trim', explode('|', substr($line, 2)));
            $push(['kind' => 'mcq', 'no' => ++$mcqNo, 'stem' => array_shift($p) ?? '', 'opts' => array_slice($p, 0, 4)]);
            continue;
        }
        if ($line === 'OR') { $push(['kind' => 'or']); continue; }
        $map = ['- ' => 'roman', 'n- ' => 'num', 'a- ' => 'alpha', 'u- ' => 'urdu', '> ' => 'para', '~ ' => 'verse', '* ' => 'words', '. ' => 'plain'];
        $done = false;
        foreach ($map as $prefix => $kind) {
            if (str_starts_with($line, $prefix)) {
                $text = trim(substr($line, strlen($prefix)));
                if ($kind === 'words') $push(['kind' => 'words', 'list' => array_map('trim', explode('|', $text))]);
                else $push(['kind' => $kind, 'text' => $text]);
                $done = true;
                break;
            }
        }
        if (!$done) $push(['kind' => 'plain', 'text' => trim($line)]);
    }
    if ($q !== null) $blocks[] = $q;
    return $blocks;
}

/** Escape + __underline__ + [[ayat]] + $formula$. */
function tp_inline(string $s): string {
    return math_html($s, 'tp_inline_text');
}

function tp_inline_text(string $s): string {
    $h = preg_replace('/__([^_][^_]*?)__/u', '<u>$1</u>', e($s)) ?? e($s);
    // [[19:31 w7|ayat]] = Quran ka tasdeeq shuda text (hawala sirf source file ke liye, dikhta nahi)
    return preg_replace('/\[\[[^|\x1F\]]*[|\x1F]([^\]]+)\]\]/u', '<span class="tp-ar" lang="ar" dir="rtl">$1</span>', $h) ?? $h;
}

/** Medium ke hisaab se English / Urdu / dono (HTML). $block = true par Urdu alag line mein. */
function tp_bi(string $en, string $ur, string $medium, bool $block = true): string {
    $urHtml = $ur !== '' ? '<span class="tp-ur urdu" dir="rtl" lang="ur">' . tp_inline($ur) . '</span>' : '';
    if ($medium === 'urdu') return $ur !== '' ? $urHtml : '<span class="tp-en" dir="ltr">' . tp_inline($en) . '</span>';
    if ($medium === 'english' || $ur === '') return tp_inline($en);
    return '<span class="tp-en">' . tp_inline($en) . '</span>' . ($block ? $urHtml : ' ' . $urHtml);
}

/** Paper ka HTML (board-paper header ke saath). $user = current_user() ya null (guest). */
function test_paper_html(array $paper, ?array $user, string $medium = 'english'): string {
    $blocks = test_paper_parse((string)$paper['body']);
    $rtl = ($paper['direction'] ?? 'ltr') === 'rtl' || $medium === 'urdu';
    $instName = trim((string)($user['institute_name'] ?? '')) ?: trim((string)($user['name'] ?? '')) ?: 'Your Institute Name';
    $city = trim((string)($user['city'] ?? ''));
    $logo = $user['logo_path'] ?? null;
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    $classShort = ['9' => '9th', '10' => '10th', '11' => '1st Year', '12' => '2nd Year'][(string)($paper['class_name'] ?? '')] ?? (string)($paper['class_label'] ?? '');
    $roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii'];

    ob_start(); ?>
<div class="paper board-paper tp-paper tp-med-<?= e($medium) ?><?= $rtl ? ' tp-rtl' : '' ?>">
  <div class="bp-head">
    <div class="bp-logo"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="logo"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($instName, 0, 1))) ?></span><?php endif; ?></div>
    <div class="bp-inst">
      <div class="bp-inst-name"><?= e(mb_strtoupper($instName)) ?></div>
      <?php if ($city !== ''): ?><div class="bp-city">&#128205; <?= e($city) ?></div><?php endif; ?>
    </div>
    <div class="bp-obtained"><div class="bp-obtained-head">OBTAINED MARKS</div><div class="bp-obtained-box"></div><div class="bp-obtained-foot">out of <?= (int)$paper['total_marks'] ?></div></div>
  </div>
  <div class="bp-titlebar">
    <span class="bp-tb-left"><?= e(mb_strtoupper($paper['subject_name'] . ' · ' . $classShort)) ?></span>
    <span class="bp-tb-mid"><?= e(mb_strtoupper(test_paper_short_title($paper))) ?></span>
    <span class="bp-tb-right">Test Series</span>
  </div>
  <div class="bp-meta">
    <span>Name: <i class="bp-line bp-line-wide"></i></span>
    <span>Roll No: <i class="bp-line"></i></span>
    <span>Marks: <b><?= (int)$paper['total_marks'] ?></b><?= $paper['marks_note'] !== '' ? ' <small>(' . e($paper['marks_note']) . ')</small>' : '' ?></span>
    <?php if ($paper['time_text'] !== ''): ?><span>Time: <b><?= e($paper['time_text']) ?></b></span><?php endif; ?>
  </div>
  <h2 class="tp-title"><?= e($paper['title']) ?></h2>
  <?php if (trim((string)$paper['syllabus']) !== ''): ?><div class="bp-syllabus"><b>Syllabus:</b> <?= e($paper['syllabus']) ?></div><?php endif; ?>
  <div class="tp-body">
<?php foreach ($blocks as $b):
    if ($b['type'] === 'banner'): ?>
    <div class="tp-banner"><?= e($b['text']) ?></div>
<?php elseif ($b['type'] === 'note'): ?>
    <p class="tp-note"><?= tp_bi((string)($b['text'] ?? ''), (string)($b['ur'] ?? ''), $medium) ?></p>
<?php else:
    $ri = 0; $ui = 0; $ni = 0; $ai = 0; $verseOpen = false;
    $qUr = (string)($b['ur'] ?? ''); ?>
    <section class="tp-q">
      <div class="tp-q-head<?= ($medium === 'dual' && $qUr !== '') ? ' tp-q-head-bi' : '' ?>">
        <span><b class="tp-q-label"><?= e($b['label']) ?></b> <span class="tp-q-text"><?= $medium === 'urdu' && $qUr !== '' ? '<span class="tp-ur urdu" dir="rtl" lang="ur">' . tp_inline($qUr) . '</span>' : ($medium === 'urdu' ? '<span dir="ltr">' . tp_inline($b['text']) . '</span>' : tp_inline($b['text'])) ?></span><?php if ($b['marks'] !== ''): ?> <span class="tp-q-marks">(<?= e($b['marks']) ?>)</span><?php endif; ?></span>
        <?php if ($medium === 'dual' && $qUr !== ''): ?><span class="tp-ur urdu" dir="rtl" lang="ur"><?= tp_inline($qUr) ?></span><?php endif; ?>
      </div>
<?php foreach ($b['items'] as $it):
        $ur = (string)($it['ur'] ?? '');
        if ($verseOpen && $it['kind'] !== 'verse') { echo "      </div>\n"; $verseOpen = false; }
        switch ($it['kind']) {
            case 'mcq':
                $ou = $it['opts_ur'] ?? []; ?>
      <div class="tp-mcq">
        <div class="tp-mcq-stem"><span class="tp-n"><?= (int)$it['no'] ?><?= $rtl ? '۔' : '.' ?></span> <span class="tp-bi"><?= tp_bi($it['stem'], $ur, $medium) ?></span></div>
        <div class="tp-opts"><?php foreach ($it['opts'] as $oi => $o): ?><span class="tp-opt"><b>(<?= e(tp_opt_label($oi, $rtl)) ?>)</b> <span class="tp-bi"><?= tp_bi($o, (string)($ou[$oi] ?? ''), $medium) ?></span></span><?php endforeach; ?></div>
      </div>
<?php           break;
            case 'roman': ?>
      <div class="tp-item"><span class="tp-n">(<?= e($roman[$ri++] ?? (string)$ri) ?>)</span> <span class="tp-bi"><?= tp_bi($it['text'], $ur, $medium) ?></span></div>
<?php           break;
            case 'num': ?>
      <div class="tp-item"><span class="tp-n"><?= ++$ni ?><?= $rtl ? '۔' : '.' ?></span> <span class="tp-bi"><?= tp_bi($it['text'], $ur, $medium) ?></span></div>
<?php           break;
            case 'alpha': ?>
      <div class="tp-item"><span class="tp-n">(<?= e(tp_alpha_label($ai++, $rtl || ($medium === 'urdu' && $ur !== ''))) ?>)</span> <span class="tp-bi"><?= tp_bi($it['text'], $ur, $medium) ?></span></div>
<?php           break;
            case 'urdu': ?>
      <div class="tp-item tp-urdu urdu" dir="rtl" lang="ur"><span class="tp-n">(<?= ++$ui ?>)</span> <span><?= e($it['text']) ?></span></div>
<?php           break;
            case 'para': ?>
      <p class="tp-para"><?= tp_bi($it['text'], $ur, $medium) ?></p>
<?php           break;
            case 'verse':
                if (!$verseOpen) { echo "      <div class=\"tp-verse\">\n"; $verseOpen = true; } ?>
        <div><?= tp_inline($it['text']) ?></div>
<?php           break;
            case 'words': ?>
      <p class="tp-words"><?= implode(' <span aria-hidden="true">&bull;</span> ', array_map('tp_inline', $it['list'])) ?></p>
<?php           break;
            case 'or': ?>
      <div class="tp-or"><?= $rtl ? 'یا' : 'OR' ?></div>
<?php           break;
            default: ?>
      <p class="tp-plain"><?= tp_bi((string)($it['text'] ?? ''), $ur, $medium) ?></p>
<?php   }
    endforeach;
    if ($verseOpen) echo "      </div>\n"; ?>
    </section>
<?php endif; endforeach; ?>
  </div>
  <?php if ($footerLine !== ''): ?><div class="bp-footer-line"><?= e($footerLine) ?></div><?php endif; ?>
</div>
<?php
    return (string)ob_get_clean();
}

/** MCQ option ka label: A–D, Urdu (RTL) paper / medium mein الف، ب، ج، د. */
function tp_opt_label(int $i, bool $urdu): string {
    $ur = ['الف', 'ب', 'ج', 'د'];
    return $urdu ? ($ur[$i] ?? (string)($i + 1)) : chr(65 + min($i, 25));
}

/** Lambe sawal ke hisse: a, b, c ... (Urdu: الف، ب، ج ...). */
function tp_alpha_label(int $i, bool $urdu): string {
    $ur = ['الف', 'ب', 'ج', 'د', 'ہ'];
    return $urdu ? ($ur[$i] ?? (string)($i + 1)) : chr(97 + min($i, 25));
}

/** "Test 1 — Unit 1: ..." -> "Test 1"; baqi titles waise hi (chhote). */
function test_paper_short_title(array $paper): string {
    $t = (string)$paper['title'];
    if (preg_match('/^(Test\s*#?\s*\d+)/u', $t, $m)) return $m[1];
    return mb_strlen($t) > 34 ? mb_substr($t, 0, 32) . '…' : $t;
}

/** Word (.docx) body XML. */
function test_paper_docx(array $paper, ?array $user, string $medium = 'english'): ?string {
    require_once __DIR__ . '/docx.php';
    $blocks = test_paper_parse((string)$paper['body']);
    $plain = static fn(string $s): string => preg_replace(['/__([^_][^_]*?)__/u', '/\[\[[^|\x1F\]]*[|\x1F]([^\]]+)\]\]/u'], '$1', $s) ?? $s;
    $roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii'];
    $showEn = $medium !== 'urdu';
    $showUr = $medium !== 'english';
    // Poora Urdu paper (@dir rtl): har paragraph RTL, dayen taraf (center wale waise hi)
    $rtlDoc = ($paper['direction'] ?? 'ltr') === 'rtl';
    $para = static fn(string $t, array $o = []): string => docx_para($t, ($rtlDoc ? (['rtl' => true] + $o + ['align' => 'right']) : $o) + ['math' => true]);
    // Ek line: English (agar medium mein) + Urdu (agar ho aur medium mein); Urdu-only medium mein Urdu na ho to English.
    $bi = static function (string $prefix, string $en, string $ur, array $o = []) use ($plain, $showEn, $showUr, $para): string {
        $x = '';
        $useEn = $showEn || $ur === '';
        if ($useEn) $x .= $para($prefix . $plain($en), $o);
        if ($showUr && $ur !== '') {
            $x .= docx_para(($useEn ? '' : $prefix) . $plain($ur), ['rtl' => true, 'align' => 'right', 'size' => (int)($o['size'] ?? 21) + 3, 'after' => (int)($o['after'] ?? 60), 'math' => true]);
        }
        return $x;
    };
    $instName = trim((string)($user['institute_name'] ?? '')) ?: trim((string)($user['name'] ?? '')) ?: 'Your Institute Name';
    $x = docx_para(mb_strtoupper($instName), ['bold' => true, 'align' => 'center', 'size' => 30, 'after' => 60]);
    $x .= docx_para($paper['subject_name'] . ' · ' . $paper['class_label'] . ' — ' . $paper['title'], ['bold' => true, 'align' => 'center', 'size' => 24]);
    $meta = 'Total Marks: ' . (int)$paper['total_marks'] . ($paper['marks_note'] !== '' ? ' (' . $paper['marks_note'] . ')' : '')
        . ($paper['time_text'] !== '' ? '    Time: ' . $paper['time_text'] : '');
    $x .= docx_para($meta, ['align' => 'center', 'size' => 20]);
    if (trim((string)$paper['syllabus']) !== '') $x .= docx_para('Syllabus: ' . $paper['syllabus'], ['align' => 'center', 'size' => 18]);
    $x .= docx_para('Name: ____________________    Roll No: __________', ['size' => 20, 'after' => 200]);
    foreach ($blocks as $b) {
        if ($b['type'] === 'banner') { $x .= $para(mb_strtoupper($b['text']), ['bold' => true, 'align' => 'center', 'size' => 22]); continue; }
        if ($b['type'] === 'note') { $x .= $bi('', (string)($b['text'] ?? ''), (string)($b['ur'] ?? ''), ['size' => 19]); continue; }
        $marks = $b['marks'] !== '' ? '  (' . $b['marks'] . ')' : '';
        $x .= $bi($b['label'] . ' ', $b['text'] . $marks, (string)($b['ur'] ?? ''), ['bold' => true, 'size' => 22, 'after' => 80]);
        $ri = 0; $ui = 0; $ni = 0; $ai = 0;
        foreach ($b['items'] as $it) {
            $ur = (string)($it['ur'] ?? '');
            switch ($it['kind']) {
                case 'mcq':
                    $x .= $bi($it['no'] . ($rtlDoc ? '۔ ' : '. '), $it['stem'], $ur, ['size' => 21, 'after' => 20]);
                    $en = []; $uo = [];
                    foreach ($it['opts'] as $oi => $o) {
                        $en[] = '(' . tp_opt_label($oi, $rtlDoc) . ') ' . $plain($o);
                        $u = (string)($it['opts_ur'][$oi] ?? '');
                        $uo[] = '(' . tp_opt_label($oi, true) . ') ' . ($u !== '' ? $u : $plain($o));
                    }
                    $hasUo = !empty($it['opts_ur']);
                    if ($showEn || !$hasUo) $x .= $para(implode('      ', $en), ['size' => 20, 'after' => ($showUr && $hasUo) ? 20 : 100]);
                    if ($showUr && $hasUo) $x .= $para(implode('      ', $uo), ['rtl' => true, 'align' => 'right', 'size' => 22, 'after' => 100]);
                    break;
                case 'roman': $x .= $bi('(' . ($roman[$ri++] ?? $ri) . ') ', $it['text'], $ur, ['size' => 21, 'after' => 60]); break;
                case 'num': $x .= $bi((++$ni) . ($rtlDoc ? '۔ ' : '. '), $it['text'], $ur, ['size' => 21, 'after' => 60]); break;
                case 'alpha':
                    $lab = tp_alpha_label($ai, $rtlDoc || (!$showEn && $ur !== '')); $ai++;
                    $x .= $bi('(' . $lab . ') ', $it['text'], $ur, ['size' => 21, 'after' => 60]); break;
                case 'urdu': $x .= $para('(' . (++$ui) . ') ' . $it['text'], ['rtl' => true, 'align' => 'right', 'size' => 24, 'after' => 60]); break;
                case 'verse': $x .= $para($plain($it['text']), ['size' => 21, 'after' => 0]); break;
                case 'words': $x .= $para(implode('  •  ', array_map($plain, $it['list'])), ['size' => 21]); break;
                case 'or': $x .= $para($rtlDoc ? 'یا' : 'OR', ['bold' => true, 'align' => 'center', 'size' => 21]); break;
                default: $x .= $bi('', (string)($it['text'] ?? ''), $ur, ['size' => 21]);
            }
        }
    }
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    if ($footerLine !== '') $x .= docx_para($footerLine, ['align' => 'center', 'size' => 18]);
    return docx_package($x);
}
