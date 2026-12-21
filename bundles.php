<?php
require_once __DIR__ . '/includes/paper.php';
require_once __DIR__ . '/includes/docx.php';
$base = ''; $pageTitle = 'Complete Files';
$pdo = db(); $user = current_user();

function bundle_blocked(string $msg, int $classId = 0): void {
    global $base, $pageTitle;
    include __DIR__ . '/includes/header.php';
    echo '<h1>Complete Files</h1><div class="alert err">' . e($msg) . '</div>'
        . '<p><a class="btn" href="' . e(go_pro_url($classId)) . '">Plans dekho / Go Pro</a> '
        . '<a class="btn ghost" href="bundles.php">Complete Files par wapas</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
/** Ek query mein kai chapters ke sawal (N+1 nahi): [chapter_id => [rows...]], har chapter ka order wahi. */
function bundle_questions_by_chapter(PDO $pdo, array $chapterIds): array {
    $chapterIds = array_values(array_unique(array_filter(array_map('intval', $chapterIds))));
    if (!$chapterIds) return [];
    $in = implode(',', array_fill(0, count($chapterIds), '?'));
    $st = $pdo->prepare("SELECT * FROM questions WHERE chapter_id IN ($in) AND is_active = 1
        ORDER BY chapter_id, FIELD(type,'mcq','short','long','composition','grammar','translation'), is_exercise DESC, id ASC");
    $st->execute($chapterIds);
    $out = [];
    foreach ($st->fetchAll() as $row) $out[(int)$row['chapter_id']][] = $row;
    return $out;
}
function bundle_qtext(array $q, string $medium): string {
    $showEn = $medium !== 'urdu'; $showUr = $medium !== 'english';
    $html = '';
    if ($showEn && !empty($q['text_en'])) $html .= e($q['text_en']);
    if ($showUr && !empty($q['text_ur'])) $html .= ' <span class="urdu">' . e($q['text_ur']) . '</span>';
    if ($html === '') $html = e($q['text_en'] ?? '');
    return $html . ' (' . e(rtrim(rtrim(number_format((float)$q['marks'], 2), '0'), '.')) . ')';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$pdo) bundle_blocked('Database connect nahi ho raha. README ke steps se schema import karo.');
    $action = (string)($_POST['action'] ?? 'print');
    $medium = in_array($_POST['medium'] ?? '', ['dual', 'english', 'urdu'], true) ? $_POST['medium'] : 'dual';
    $answerKey = !empty($_POST['answer_key']);
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $classId = (int)($_POST['class_id'] ?? 0);

    // Resolve subjects: one subject file, or every subject of a class file.
    $subjects = []; $fileTitle = '';
    if ($subjectId > 0) {
        $s = fetch_subject($pdo, $subjectId);
        if (!$s) bundle_blocked('Subject nahi mila.');
        $subjects = [$s];
        $fileTitle = $s['class_label'] . ' — ' . $s['name'] . ' — Complete File';
    } elseif ($classId > 0) {
        $st = $pdo->prepare('SELECT * FROM classes WHERE id = ?');
        $st->execute([$classId]);
        $cls = $st->fetch();
        if (!$cls) bundle_blocked('Class nahi mili.');
        $st = $pdo->prepare('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id WHERE s.class_id = ? ORDER BY s.sort_order, s.name');
        $st->execute([$classId]);
        $subjects = $st->fetchAll();
        if (!$subjects) bundle_blocked('Is class ke subjects nahi mile.');
        $fileTitle = $cls['label'] . ' — Complete Class File';
    } else {
        bundle_blocked('Pehle subject ya class chuno.');
    }

    if ($action === 'word') {
        // Word = Pro only, subject file only (class file print/PDF se lo — bohat bari hoti hai).
        if ($subjectId <= 0) bundle_blocked('Word file sirf subject complete file ki milti hai. Poori class ke liye Print / PDF use karo.');
        if (!$user) bundle_blocked('Word complete file sirf Pro users ke liye hai. Pehle log in karo.', (int)$subjects[0]['class_id']);
        $subject = $subjects[0];
        if (!has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id'])) {
            bundle_blocked('Word complete file sirf Pro ke liye hai aur aapke account par ' . $subject['class_label'] . ' ki active subscription nahi hai. Plans se Go Pro karo.', (int)$subject['class_id']);
        }
        if (!class_exists('ZipArchive')) bundle_blocked('Server par PHP ZipArchive extension on nahi hai. XAMPP php.ini mein extension=zip enable karke Apache restart karo.');
        $limit = max(1, (int)setting('word_daily_limit', '5'));
        if (($user['role'] ?? '') !== 'admin') {
            $st = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ? AND format = 'docx' AND DATE(created_at) = CURDATE()");
            $st->execute([(int)$user['id']]);
            if ((int)$st->fetchColumn() >= $limit) {
                bundle_blocked('Aaj ki Word download limit (' . $limit . ' per day) poori ho gayi hai. Kal dobara try karo, Print/PDF abhi bhi use kar sakte ho.');
            }
        }
        $chaptersData = [];
        $subjectChapters = fetch_chapters($pdo, $subjectId);
        $qByChapter = bundle_questions_by_chapter($pdo, array_column($subjectChapters, 'id'));
        foreach ($subjectChapters as $ch) {
            $chaptersData[] = ['chapter' => $ch, 'questions' => $qByChapter[(int)$ch['id']] ?? []];
        }
        $bin = build_bundle_docx([
            'subject' => $subject, 'user' => $user, 'title' => 'Complete File',
            'chapters' => $chaptersData, 'medium' => $medium, 'answer_key' => $answerKey,
        ]);
        if ($bin === null) bundle_blocked('Word file ban nahi saki. PHP ZipArchive extension check karo.');
        try {
            $st = $pdo->prepare("INSERT INTO downloads (user_id, paper_id, format) VALUES (?, NULL, 'docx')");
            $st->execute([(int)$user['id']]);
        } catch (Throwable $ex) {
            bundle_blocked('Download log save nahi hua, is liye Word file nahi bheji gayi. Thori dair baad try karo.');
        }
        $filename = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $subject['class_label'] . '-' . $subject['name']), '-') . '-complete-file.docx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bin));
        header('X-Content-Type-Options: nosniff');
        echo $bin;
        exit;
    }

    // Printable complete file — streamed chapter by chapter (class file bhi memory-safe).
    $pageTitle = $fileTitle;
    include __DIR__ . '/includes/header.php';
    $instName = $user['institute_name'] ?? $user['name'] ?? 'Your Institute Name';
    echo '<div class="no-print" style="margin:16px 0"><button class="btn" onclick="window.print()">Print / PDF save karo</button> '
        . '<a class="btn ghost" href="bundles.php">Complete Files par wapas</a></div>';
    echo '<div class="paper bundle-paper">';
    if ($user && !empty($user['logo_path'])) echo '<p style="text-align:center"><img src="' . e($user['logo_path']) . '" alt="logo" style="max-height:70px"></p>';
    echo '<h2>' . e($instName) . '</h2>';
    if ($user && (!empty($user['address']) || !empty($user['phone']))) echo '<h3>' . e(trim(($user['address'] ?? '') . ' ' . ($user['phone'] ?? ''))) . '</h3>';
    echo '<h3>' . e($fileTitle) . '</h3>';
    $answerKeys = []; $lockedChapters = 0; $shownChapters = 0;
    foreach ($subjects as $subject) {
        echo '<h2 class="bundle-subject">' . e($subject['class_label']) . ' — ' . e($subject['name']) . '</h2>';
        // Entitlement ek dafa per subject (can_access_chapter jaisa rule: free chapter ya class ki subscription),
        // aur khule chapters ke sawal ek hi query mein.
        $subjectPro = has_active_subscription($user, (int)$subject['class_id'], (int)$subject['id']);
        $subjectChapters = fetch_chapters($pdo, (int)$subject['id']);
        $openIds = [];
        foreach ($subjectChapters as $ch) if (!empty($ch['is_free']) || $subjectPro) $openIds[] = (int)$ch['id'];
        $qByChapter = bundle_questions_by_chapter($pdo, $openIds);
        foreach ($subjectChapters as $ch) {
            if (empty($ch['is_free']) && !$subjectPro) { $lockedChapters++; continue; }
            $shownChapters++;
            $questions = $qByChapter[(int)$ch['id']] ?? [];
            $parts = split_questions_by_type($questions);
            echo '<div class="bundle-chapter"><h3>Chapter ' . e($ch['number']) . ': ' . e($ch['title_en']);
            if (!empty($ch['title_ur'])) echo ' <span class="urdu">' . e($ch['title_ur']) . '</span>';
            echo '</h3>';
            if ($parts['mcqs']) {
                echo '<h4>Section A — MCQs</h4>';
                foreach ($parts['mcqs'] as $i => $q) {
                    echo '<p><b>Q' . ($i + 1) . '.</b> ' . bundle_qtext($q, $medium) . '</p><div class="opts">';
                    $qopts = json_decode($q['options_json'] ?? '{}', true) ?: [];
                    foreach (['A', 'B', 'C', 'D'] as $letter) {
                        if (!isset($qopts[$letter])) continue;
                        echo '<div>' . $letter . ') ';
                        if ($medium !== 'urdu') echo e($qopts[$letter]['en'] ?? '');
                        if ($medium !== 'english' && !empty($qopts[$letter]['ur'])) echo ' <span class="urdu">' . e($qopts[$letter]['ur']) . '</span>';
                        echo '</div>';
                    }
                    echo '</div>';
                }
                if ($answerKey) {
                    $keys = [];
                    foreach ($parts['mcqs'] as $i => $q) $keys[] = ($i + 1) . ':' . ($q['correct_option'] ?? '-');
                    $answerKeys[] = $subject['name'] . ' — Chapter ' . $ch['number'] . ' — ' . implode('  ', $keys);
                }
            }
            foreach ([['Section B — Short Questions', $parts['shorts']], ['Section C — Long Questions', $parts['longs']], ['Section D — Other Questions', $parts['others']]] as [$heading, $list]) {
                if (!$list) continue;
                echo '<h4>' . e($heading) . '</h4>';
                foreach ($list as $i => $q) echo '<p><b>Q' . ($i + 1) . '.</b> ' . bundle_qtext($q, $medium) . '</p>';
            }
            if (!$questions) echo '<p><i>Is chapter ke sawal abhi nahi hain.</i></p>';
            echo '</div>';
            if (function_exists('flush')) flush();
        }
    }
    if ($lockedChapters > 0) {
        echo '<div class="alert" style="margin-top:20px"><b>Free preview:</b> pehle 2 chapters har subject ke dikhaye gaye hain. '
            . $lockedChapters . ' chapters Pro mein unlock hote hain. '
            . '<a href="' . e(go_pro_url((int)($subjects[0]['class_id'] ?? $classId))) . '"><b>Go Pro</b></a> karke poori complete file lo.</div>';
    }
    if ($answerKey && $answerKeys) {
        echo '<div class="bundle-chapter"><h3>MCQ Answer Key</h3>';
        foreach ($answerKeys as $line) echo '<p>' . e($line) . '</p>';
        echo '</div>';
    }
    echo '</div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// GET: chooser page.
include __DIR__ . '/includes/header.php';
$classes = [];
if ($pdo) {
    $classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order, id')->fetchAll();
}
?>
<h1>Complete Files</h1>
<p>Ek click mein poori subject ya poori class ki file — saray chapters ke MCQ, short aur long sawal,
aapke institute ke naam ke saath, print ke liye tayyar. Free users ko har subject ke pehle 2 chapters
preview milte hain; <b>Pro / Institute members ko poori file</b> aur subject ki <b>Word file</b> bhi milti hai
(Word par rozana ki maujooda limit lagti hai).</p>
<?php if (!$pdo): ?>
<div class="alert err">Database connect nahi ho raha. README ke steps se schema import karo.</div>
<?php endif; ?>
<?php foreach ($classes as $cls):
    $st = $pdo->prepare('SELECT s.*, (SELECT COUNT(*) FROM chapters ch WHERE ch.subject_id = s.id) AS chapter_count,
        (SELECT COUNT(*) FROM questions q JOIN chapters ch2 ON ch2.id = q.chapter_id WHERE ch2.subject_id = s.id AND q.is_active = 1) AS question_count
        FROM subjects s WHERE s.class_id = ? ORDER BY s.sort_order, s.name');
    $st->execute([(int)$cls['id']]);
    $subjects = $st->fetchAll();
    $pro = $user && has_active_subscription($user, (int)$cls['id']);
?>
<div class="section-title"><h2><?= e($cls['label']) ?></h2><p><?= $pro ? 'Pro active — poori files open hain' : 'Free preview: har subject ke pehle 2 chapters' ?></p></div>
<form method="post" class="panel" style="margin-bottom:18px">
  <?= csrf_field() ?>
  <input type="hidden" name="class_id" value="<?= (int)$cls['id'] ?>">
  <label>Medium
    <select name="medium"><option value="dual">Dual (English + Urdu)</option><option value="english">English</option><option value="urdu">Urdu</option></select>
  </label>
  <label style="margin-left:14px"><input type="checkbox" name="answer_key" value="1" checked> Answer key aakhir mein</label>
  <p><button class="btn" type="submit" name="action" value="print"><?= e($cls['label']) ?> ki Complete Class File — Print / PDF</button></p>
  <p class="fine">Poori class ki file bari hoti hai, khulne mein kuch seconds lag sakte hain. Word file subject-wise milti hai.</p>
</form>
<div class="resource-grid">
<?php foreach ($subjects as $s): ?>
  <form method="post" class="resource-card" style="display:block">
    <?= csrf_field() ?>
    <input type="hidden" name="subject_id" value="<?= (int)$s['id'] ?>">
    <h3><?= e($s['name']) ?></h3>
    <p><?= (int)$s['chapter_count'] ?> chapters · <?= (int)$s['question_count'] ?> sawal</p>
    <label>Medium
      <select name="medium"><option value="dual">Dual</option><option value="english">English</option><option value="urdu">Urdu</option></select>
    </label>
    <label style="display:block;margin:8px 0"><input type="checkbox" name="answer_key" value="1" checked> Answer key</label>
    <button class="btn small" type="submit" name="action" value="print">Print / PDF</button>
    <?php if ($pro): ?>
    <button class="btn small ghost" type="submit" name="action" value="word">Word (Pro)</button>
    <?php else: ?>
    <a class="btn small ghost" href="<?= e(go_pro_url((int)$cls['id'])) ?>">Word (Pro)</a>
    <?php endif; ?>
  </form>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
