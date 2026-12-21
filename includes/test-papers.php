<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

/**
 * Test Papers (waqax §22): PECTAA-style series. Har paper ka matan `test_papers.body` mein
 * saade markup mein hai (database/test-papers/README.md). Ye file parse + HTML/Word render karti hai.
 * Free hai: koi entitlement nahi. Question bank / chapters table se koi taalluq nahi.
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

/**
 * Body markup -> blocks.
 *  == text               section banner (Objective / Subjective)
 *  . text                plain line (paper ke shuru mein note, ya sawal ke andar)
 *  ## label | text | m   sawal ki heading
 *  ? stem | A | B | C | D   MCQ (poore paper mein lagataar number)
 *  - text                (i), (ii) ... wala item
 *  n- text               1. 2. ... wala item
 *  u- text               Urdu (RTL) item (1) (2) ...
 *  > text                paragraph / passage
 *  ~ text                nazm / shair ki line (lagataar lines ek block)
 *  * a | b | c           words list (a • b • c)
 *  OR                    darmiyan mein OR
 *  __word__              underline (MCQ ya kisi bhi line mein)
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
        $map = ['- ' => 'roman', 'n- ' => 'num', 'u- ' => 'urdu', '> ' => 'para', '~ ' => 'verse', '* ' => 'words', '. ' => 'plain'];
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

/** Escape + __underline__. */
function tp_inline(string $s): string {
    return preg_replace('/__([^_][^_]*?)__/u', '<u>$1</u>', e($s)) ?? e($s);
}

/** Paper ka HTML (board-paper header ke saath). $user = current_user() ya null (guest). */
function test_paper_html(array $paper, ?array $user): string {
    $blocks = test_paper_parse((string)$paper['body']);
    $rtl = ($paper['direction'] ?? 'ltr') === 'rtl';
    $instName = trim((string)($user['institute_name'] ?? '')) ?: trim((string)($user['name'] ?? '')) ?: 'Your Institute Name';
    $city = trim((string)($user['city'] ?? ''));
    $logo = $user['logo_path'] ?? null;
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    $classShort = ['9' => '9th', '10' => '10th', '11' => '1st Year', '12' => '2nd Year'][(string)($paper['class_name'] ?? '')] ?? (string)($paper['class_label'] ?? '');
    $roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii'];

    ob_start(); ?>
<div class="paper board-paper tp-paper<?= $rtl ? ' tp-rtl' : '' ?>">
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
    <p class="tp-note"><?= tp_inline((string)($b['text'] ?? '')) ?></p>
<?php else:
    $ri = 0; $ui = 0; $ni = 0; $verseOpen = false; ?>
    <section class="tp-q">
      <div class="tp-q-head"><b class="tp-q-label"><?= e($b['label']) ?></b> <span class="tp-q-text"><?= tp_inline($b['text']) ?></span><?php if ($b['marks'] !== ''): ?> <span class="tp-q-marks">(<?= e($b['marks']) ?>)</span><?php endif; ?></div>
<?php foreach ($b['items'] as $it):
        if ($verseOpen && $it['kind'] !== 'verse') { echo "      </div>\n"; $verseOpen = false; }
        switch ($it['kind']) {
            case 'mcq': ?>
      <div class="tp-mcq">
        <div class="tp-mcq-stem"><span class="tp-n"><?= (int)$it['no'] ?>.</span> <?= tp_inline($it['stem']) ?></div>
        <div class="tp-opts"><?php foreach ($it['opts'] as $oi => $o): ?><span class="tp-opt"><b>(<?= chr(65 + $oi) ?>)</b> <?= tp_inline($o) ?></span><?php endforeach; ?></div>
      </div>
<?php           break;
            case 'roman': ?>
      <div class="tp-item"><span class="tp-n">(<?= e($roman[$ri++] ?? (string)$ri) ?>)</span> <span><?= tp_inline($it['text']) ?></span></div>
<?php           break;
            case 'num': ?>
      <div class="tp-item"><span class="tp-n"><?= ++$ni ?>.</span> <span><?= tp_inline($it['text']) ?></span></div>
<?php           break;
            case 'urdu': ?>
      <div class="tp-item tp-urdu urdu" dir="rtl" lang="ur"><span class="tp-n">(<?= ++$ui ?>)</span> <span><?= e($it['text']) ?></span></div>
<?php           break;
            case 'para': ?>
      <p class="tp-para"><?= tp_inline($it['text']) ?></p>
<?php           break;
            case 'verse':
                if (!$verseOpen) { echo "      <div class=\"tp-verse\">\n"; $verseOpen = true; } ?>
        <div><?= tp_inline($it['text']) ?></div>
<?php           break;
            case 'words': ?>
      <p class="tp-words"><?= implode(' <span aria-hidden="true">&bull;</span> ', array_map('tp_inline', $it['list'])) ?></p>
<?php           break;
            case 'or': ?>
      <div class="tp-or">OR</div>
<?php           break;
            default: ?>
      <p class="tp-plain"><?= tp_inline((string)($it['text'] ?? '')) ?></p>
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

/** "Test 1 — Unit 1: ..." -> "Test 1"; baqi titles waise hi (chhote). */
function test_paper_short_title(array $paper): string {
    $t = (string)$paper['title'];
    if (preg_match('/^(Test\s*#?\s*\d+)/u', $t, $m)) return $m[1];
    return mb_strlen($t) > 34 ? mb_substr($t, 0, 32) . '…' : $t;
}

/** Word (.docx) body XML. */
function test_paper_docx(array $paper, ?array $user): ?string {
    require_once __DIR__ . '/docx.php';
    $blocks = test_paper_parse((string)$paper['body']);
    $plain = static fn(string $s): string => preg_replace('/__([^_][^_]*?)__/u', '$1', $s) ?? $s;
    $roman = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x', 'xi', 'xii'];
    $instName = trim((string)($user['institute_name'] ?? '')) ?: trim((string)($user['name'] ?? '')) ?: 'Your Institute Name';
    $x = docx_para(mb_strtoupper($instName), ['bold' => true, 'align' => 'center', 'size' => 30, 'after' => 60]);
    $x .= docx_para($paper['subject_name'] . ' · ' . $paper['class_label'] . ' — ' . $paper['title'], ['bold' => true, 'align' => 'center', 'size' => 24]);
    $meta = 'Total Marks: ' . (int)$paper['total_marks'] . ($paper['marks_note'] !== '' ? ' (' . $paper['marks_note'] . ')' : '')
        . ($paper['time_text'] !== '' ? '    Time: ' . $paper['time_text'] : '');
    $x .= docx_para($meta, ['align' => 'center', 'size' => 20]);
    if (trim((string)$paper['syllabus']) !== '') $x .= docx_para('Syllabus: ' . $paper['syllabus'], ['align' => 'center', 'size' => 18]);
    $x .= docx_para('Name: ____________________    Roll No: __________', ['size' => 20, 'after' => 200]);
    foreach ($blocks as $b) {
        if ($b['type'] === 'banner') { $x .= docx_para(mb_strtoupper($b['text']), ['bold' => true, 'align' => 'center', 'size' => 22]); continue; }
        if ($b['type'] === 'note') { $x .= docx_para($plain((string)($b['text'] ?? '')), ['size' => 19]); continue; }
        $x .= docx_para($b['label'] . ' ' . $plain($b['text']) . ($b['marks'] !== '' ? '  (' . $b['marks'] . ')' : ''), ['bold' => true, 'size' => 22, 'after' => 80]);
        $ri = 0; $ui = 0; $ni = 0;
        foreach ($b['items'] as $it) {
            switch ($it['kind']) {
                case 'mcq':
                    $opts = [];
                    foreach ($it['opts'] as $oi => $o) $opts[] = '(' . chr(65 + $oi) . ') ' . $plain($o);
                    $x .= docx_para($it['no'] . '. ' . $plain($it['stem']), ['size' => 21, 'after' => 20]);
                    $x .= docx_para(implode('      ', $opts), ['size' => 20, 'after' => 100]);
                    break;
                case 'roman': $x .= docx_para('(' . ($roman[$ri++] ?? $ri) . ') ' . $plain($it['text']), ['size' => 21, 'after' => 60]); break;
                case 'num': $x .= docx_para((++$ni) . '. ' . $plain($it['text']), ['size' => 21, 'after' => 60]); break;
                case 'urdu': $x .= docx_para('(' . (++$ui) . ') ' . $it['text'], ['rtl' => true, 'align' => 'right', 'size' => 24, 'after' => 60]); break;
                case 'verse': $x .= docx_para($plain($it['text']), ['size' => 21, 'after' => 0]); break;
                case 'words': $x .= docx_para(implode('  •  ', array_map($plain, $it['list'])), ['size' => 21]); break;
                case 'or': $x .= docx_para('OR', ['bold' => true, 'align' => 'center', 'size' => 21]); break;
                default: $x .= docx_para($plain((string)($it['text'] ?? '')), ['size' => 21]);
            }
        }
    }
    $footerLine = trim((string)($user['paper_footer'] ?? ''));
    if ($footerLine !== '') $x .= docx_para($footerLine, ['align' => 'center', 'size' => 18]);
    return docx_package($x);
}
