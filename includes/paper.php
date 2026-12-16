<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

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
    return has_active_subscription($user, $classId);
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
    $order = $deterministic ? 'is_exercise DESC, id ASC' : 'RAND()';
    $st = $pdo->prepare("SELECT * FROM questions WHERE chapter_id IN ($in) AND type = ? AND is_active = 1 ORDER BY $order");
    $st->execute(array_merge($chapterIds, [$type]));
    // Round-robin across chapters so later chapters are not starved by early ones.
    $byChapter = [];
    foreach ($st->fetchAll() as $row) $byChapter[(int)$row['chapter_id']][] = $row;
    $rows = [];
    while (count($rows) < $count) {
        $progress = false;
        foreach ($chapterIds as $cid) {
            if (!empty($byChapter[$cid])) {
                $rows[] = array_shift($byChapter[$cid]);
                $progress = true;
                if (count($rows) >= $count) break;
            }
        }
        if (!$progress) break;
    }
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
    } catch (Throwable $ex) { /* preview still works even if save fails */ }
    return $code;
}

function paper_medium_from_request(): string {
    $m = $_POST['medium'] ?? $_GET['medium'] ?? 'dual';
    return in_array($m, ['dual', 'english', 'urdu'], true) ? $m : 'dual';
}


/** Word (Pro) download button for a generated paper preview. Free/guest see Go Pro. */
function word_download_form(?array $user, int $classId, string $code, string $medium, bool $answerKey): string {
    if (!$user || !has_active_subscription($user, $classId)) {
        return '<a class="btn ghost" href="plans.php">Download Word (Pro)</a>';
    }
    return '<form method="post" action="download-word.php" style="display:inline">'
        . csrf_field()
        . '<input type="hidden" name="paper_code" value="' . e($code) . '">'
        . '<input type="hidden" name="medium" value="' . e($medium) . '">'
        . '<input type="hidden" name="answer_key" value="' . ($answerKey ? '1' : '0') . '">'
        . '<button class="btn ghost" type="submit">Download Word (Pro)</button></form>';
}

/**
 * Render a printable paper. $opts keys:
 * subject, user, title, mcqs, shorts, longs, others, total_marks, time, medium,
 * answer_key, code, watermarked, attempt_note, bubble_sheet (bool)
 */
function render_paper(array $opts): void {
    $subject = $opts['subject'];
    $user = $opts['user'] ?? null;
    $medium = $opts['medium'] ?? 'dual';
    $showEn = $medium !== 'urdu';
    $showUr = $medium !== 'english';
    $mcqs = $opts['mcqs'] ?? [];
    $shorts = $opts['shorts'] ?? [];
    $longs = $opts['longs'] ?? [];
    $others = $opts['others'] ?? [];
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
    $totalMarks = $opts['total_marks'] ?? 0;
    ?>
<div class="paper">
  <?php if (!empty($opts['watermarked'])): ?><div class="watermark">FREE SAMPLE</div><?php endif; ?>
  <?php if ($user && !empty($user['logo_path'])): ?><p style="text-align:center"><img src="<?= e($user['logo_path']) ?>" alt="logo" style="max-height:70px"></p><?php endif; ?>
  <h2><?= e($instName) ?></h2>
  <?php if ($user && (!empty($user['address']) || !empty($user['phone']))): ?><h3><?= e($user['address'] ?? '') ?> <?= e($user['phone'] ?? '') ?></h3><?php endif; ?>
  <h3><?= e($subject['class_label']) ?> — <?= e($subject['name']) ?><?= !empty($opts['title']) ? ' — ' . e($opts['title']) : '' ?></h3>
  <div class="meta">
    <span>Name: ____________</span><span>Roll No: ______</span><span>Section: ______</span><span>Date: __________</span>
  </div>
  <div class="meta">
    <span>Total Marks: <?= e(rtrim(rtrim(number_format((float)$totalMarks, 2), '0'), '.')) ?></span>
    <?php if (!empty($opts['time'])): ?><span>Time: <?= (int)$opts['time'] ?> minutes</span><?php endif; ?>
    <span>Obtained: ______</span><span>Paper Code: <?= e($opts['code'] ?? '-') ?></span>
  </div>
  <?php if (!empty($opts['attempt_note'])): ?><p><i><?= e($opts['attempt_note']) ?></i></p><?php endif; ?>

  <?php if ($mcqs && !empty($opts['bubble_sheet'])): ?>
  <h3>MCQ Bubble Sheet</h3>
  <table class="bubble-grid">
    <tr><th>Q</th><th>A</th><th>B</th><th>C</th><th>D</th><th>Q</th><th>A</th><th>B</th><th>C</th><th>D</th></tr>
    <?php for ($i = 0; $i < count($mcqs); $i += 2): ?>
    <tr>
      <td><?= $i + 1 ?></td><td>○</td><td>○</td><td>○</td><td>○</td>
      <?php if (isset($mcqs[$i + 1])): ?><td><?= $i + 2 ?></td><td>○</td><td>○</td><td>○</td><td>○</td>
      <?php else: ?><td></td><td></td><td></td><td></td><td></td><?php endif; ?>
    </tr>
    <?php endfor; ?>
  </table>
  <?php endif; ?>

  <?php if ($mcqs): ?>
  <h3>Section A — MCQs</h3>
  <?php foreach ($mcqs as $i => $q): $qopts = json_decode($q['options_json'] ?? '{}', true) ?: []; ?>
    <p><b>Q<?= $i + 1 ?>.</b>
      <?php if ($showEn && !empty($q['text_en'])): ?><?= e($q['text_en']) ?><?php endif; ?>
      <?php if ($showUr && !empty($q['text_ur'])): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php elseif ($showUr && empty($q['text_en'])): ?><?php elseif ($showUr && !$showEn): ?><?= e($q['text_en']) ?><?php endif; ?>
      (<?= e($q['marks']) ?>)</p>
    <div class="opts">
    <?php foreach (['A', 'B', 'C', 'D'] as $letter): if (!isset($qopts[$letter])) continue; ?>
      <div><?= $letter ?>)
        <?php if ($showEn): ?><?= e($qopts[$letter]['en'] ?? '') ?><?php endif; ?>
        <?php if ($showUr && !empty($qopts[$letter]['ur'])): ?><span class="urdu"><?= e($qopts[$letter]['ur']) ?></span><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php foreach ([['Section B — Short Questions', $shorts], ['Section C — Long Questions', $longs], ['Section D — Other Questions', $others]] as [$heading, $list]): ?>
  <?php if ($list): ?>
  <h3><?= e($heading) ?></h3>
  <?php foreach ($list as $i => $q): ?>
    <p><b>Q<?= $i + 1 ?>.</b>
      <?php if ($showEn && !empty($q['text_en'])): ?><?= e($q['text_en']) ?><?php endif; ?>
      <?php if ($showUr && !empty($q['text_ur'])): ?><span class="urdu"><?= e($q['text_ur']) ?></span><?php elseif ($showUr && !$showEn && !empty($q['text_en'])): ?><?= e($q['text_en']) ?><?php endif; ?>
      (<?= e($q['marks']) ?>)</p>
  <?php endforeach; ?>
  <?php endif; ?>
  <?php endforeach; ?>

  <?php if (!empty($opts['answer_key']) && $mcqs): ?>
  <h3>MCQ Answer Key</h3>
  <table class="bubble-grid"><tr><th>Q</th><th>Answer</th><th>Q</th><th>Answer</th><th>Q</th><th>Answer</th><th>Q</th><th>Answer</th><th>Q</th><th>Answer</th></tr>
  <?php for ($i = 0; $i < count($mcqs); $i += 5): ?><tr>
    <?php for ($j = 0; $j < 5; $j++): $idx = $i + $j; ?>
      <?php if (isset($mcqs[$idx])): ?><td><?= $idx + 1 ?></td><td><b><?= e($mcqs[$idx]['correct_option'] ?? '-') ?></b></td>
      <?php else: ?><td></td><td></td><?php endif; ?>
    <?php endfor; ?>
  </tr><?php endfor; ?>
  </table>
  <?php endif; ?>
</div>
    <?php
}
