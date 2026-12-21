<?php
require_once __DIR__ . '/../includes/past-papers.php';
$base = '../'; $pageTitle = 'Admin — Past Papers';
$user = require_admin('../');
$pdo = db();
$ready = past_papers_table_ready($pdo);
$error = null;
$editId = (int)($_GET['edit'] ?? 0);

$classes = $subjects = $papers = [];
if ($pdo) {
    try { $classes = $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll(); } catch (Throwable $ex) { $classes = []; }
    try { $subjects = $pdo->query('SELECT s.*, c.label AS class_label FROM subjects s JOIN classes c ON c.id = s.class_id ORDER BY c.sort_order, s.sort_order, s.name')->fetchAll(); } catch (Throwable $ex) { $subjects = []; }
}

function pp_parse_input(PDO $pdo): array {
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $classId = 0;
    if ($subjectId > 0) {
        $st = $pdo->prepare('SELECT class_id FROM subjects WHERE id = ?');
        $st->execute([$subjectId]);
        $classId = (int)($st->fetchColumn() ?: 0);
    }
    return [
        'class_id' => $classId,
        'subject_id' => $subjectId,
        'board' => board_canonical_name($_POST['board'] ?? '', $pdo),
        'year' => (int)($_POST['year'] ?? 0),
        'group_name' => in_array($_POST['group_name'] ?? '', past_paper_groups(), true) ? $_POST['group_name'] : '',
        'title' => trim(is_string($_POST['title'] ?? null) ? $_POST['title'] : ''),
        'external_url' => trim(is_string($_POST['external_url'] ?? null) ? $_POST['external_url'] : ''),
        'is_pro' => !empty($_POST['is_pro']) ? 1 : 0,
    ];
}

function pp_validate_input(array $in, bool $hasFile, ?array $existing): ?string {
    if ($in['subject_id'] <= 0 || $in['class_id'] <= 0) return 'Subject chuno.';
    if ($in['title'] === '' || mb_strlen($in['title']) > 255) return 'Title likho (max 255 characters).';
    if ($in['year'] < 2000 || $in['year'] > (int)date('Y') + 1) return 'Saal theek likho (maslan 2025).';
    if ($in['external_url'] !== '') {
        $scheme = strtolower((string)parse_url($in['external_url'], PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || !parse_url($in['external_url'], PHP_URL_HOST)) {
            return 'External link http:// ya https:// se shuru ho.';
        }
    }
    // PDF/link lazmi nahi: sirf structured sawal wala paper bhi ban sakta hai
    // (data Edit page se add hota hai, phir PDF/Word dono bante hain).
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['paper_id'] ?? 0);
    if ($action === 'create' || $action === 'update') {
        $existing = null;
        if ($action === 'update' && $id > 0) {
            $st = $pdo->prepare('SELECT * FROM past_papers WHERE id = ?');
            $st->execute([$id]);
            $existing = $st->fetch() ?: null;
            if (!$existing) $error = 'Paper nahi mila.';
        }
        $hasFile = !empty($_FILES['pdf']['name']);
        $in = pp_parse_input($pdo);
        if (!$error) $error = pp_validate_input($in, $hasFile, $existing);
        $newPath = null;
        if (!$error && $hasFile) {
            $err = null;
            $newPath = store_past_paper_pdf($_FILES['pdf'], $err);
            if (!$newPath) $error = $err;
        }
        if (!$error) {
            $filePath = $newPath ?: ($existing['file_path'] ?? null);
            // External link diya aur nayi file nahi: purani file hata do taake link chale.
            if (!$newPath && $in['external_url'] !== '' && !empty($existing['file_path']) && !empty($_POST['use_external'])) {
                delete_past_paper_file($existing['file_path']);
                $filePath = null;
            }
            if ($action === 'create') {
                $st = $pdo->prepare('INSERT INTO past_papers (class_id, subject_id, board, year, group_name, title, file_path, external_url, is_pro) VALUES (?,?,?,?,?,?,?,?,?)');
                $st->execute([$in['class_id'], $in['subject_id'], $in['board'], $in['year'], $in['group_name'], $in['title'], $filePath, $in['external_url'] ?: null, $in['is_pro']]);
                flash('Past paper add ho gaya: ' . $in['title']);
            } else {
                $st = $pdo->prepare('UPDATE past_papers SET class_id=?, subject_id=?, board=?, year=?, group_name=?, title=?, file_path=?, external_url=?, is_pro=? WHERE id=?');
                $st->execute([$in['class_id'], $in['subject_id'], $in['board'], $in['year'], $in['group_name'], $in['title'], $filePath, $in['external_url'] ?: null, $in['is_pro'], $id]);
                if ($newPath && !empty($existing['file_path'])) delete_past_paper_file($existing['file_path']);
                flash('Past paper update ho gaya: ' . $in['title']);
            }
            redirect('past-papers.php');
        } elseif ($newPath) {
            delete_past_paper_file($newPath);
        }
        $editId = $action === 'update' ? $id : 0;
    } elseif ($action === 'delete' && $id > 0) {
        $st = $pdo->prepare('SELECT * FROM past_papers WHERE id = ?');
        $st->execute([$id]);
        $paper = $st->fetch();
        if ($paper) {
            $pdo->prepare('DELETE FROM past_papers WHERE id = ?')->execute([$id]);
            delete_past_paper_file($paper['file_path'] ?? null);
            flash('Past paper delete ho gaya: ' . $paper['title']);
        } else {
            flash('Paper nahi mila.');
        }
        redirect('past-papers.php');
    } elseif (in_array($action, ['q_save', 'q_delete', 'q_move', 'q_bulk'], true) && $id > 0) {
        if (!past_paper_questions_ready($pdo)) {
            flash('Structured data ke liye pehle database/update-past-paper-questions.sql import karo.');
            redirect('past-papers.php?edit=' . $id);
        }
        $st = $pdo->prepare('SELECT id FROM past_papers WHERE id = ?');
        $st->execute([$id]);
        if (!$st->fetch()) { flash('Paper nahi mila.'); redirect('past-papers.php'); }

        if ($action === 'q_save') {
            $qid = (int)($_POST['question_id'] ?? 0);
            $type = in_array($_POST['q_type'] ?? '', ['mcq', 'short', 'long'], true) ? $_POST['q_type'] : 'mcq';
            $en = trim(is_string($_POST['question_en'] ?? null) ? $_POST['question_en'] : '');
            $ur = trim(is_string($_POST['question_ur'] ?? null) ? $_POST['question_ur'] : '');
            $marks = (float)($_POST['marks'] ?? 0);
            if ($marks <= 0) $marks = $type === 'mcq' ? 1 : ($type === 'short' ? 2 : 5);
            $optionsJson = null; $correct = null;
            if ($type === 'mcq') {
                $options = [];
                foreach (['A', 'B', 'C', 'D'] as $letter) {
                    $options[$letter] = [
                        'en' => trim(is_string($_POST['opt_' . $letter . '_en'] ?? null) ? $_POST['opt_' . $letter . '_en'] : ''),
                        'ur' => trim(is_string($_POST['opt_' . $letter . '_ur'] ?? null) ? $_POST['opt_' . $letter . '_ur'] : ''),
                    ];
                }
                $optionsJson = json_encode($options, JSON_UNESCAPED_UNICODE);
                $correct = in_array($_POST['correct_option'] ?? '', ['A', 'B', 'C', 'D'], true) ? $_POST['correct_option'] : 'A';
            }
            if ($en === '' && $ur === '') {
                flash('Sawal ka text (English ya Urdu) lazmi hai.');
            } elseif ($qid > 0) {
                $pdo->prepare('UPDATE past_paper_questions SET type=?, question_en=?, question_ur=?, options_json=?, correct_option=?, marks=? WHERE id=? AND past_paper_id=?')
                    ->execute([$type, $en ?: null, $ur ?: null, $optionsJson, $correct, $marks, $qid, $id]);
                flash('Sawal update ho gaya.');
            } else {
                $st = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM past_paper_questions WHERE past_paper_id = ?');
                $st->execute([$id]);
                $pdo->prepare('INSERT INTO past_paper_questions (past_paper_id, type, question_en, question_ur, options_json, correct_option, marks, sort_order) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$id, $type, $en ?: null, $ur ?: null, $optionsJson, $correct, $marks, (int)$st->fetchColumn()]);
                flash('Sawal add ho gaya.');
            }
        } elseif ($action === 'q_delete') {
            $pdo->prepare('DELETE FROM past_paper_questions WHERE id=? AND past_paper_id=?')
                ->execute([(int)($_POST['question_id'] ?? 0), $id]);
            flash('Sawal delete ho gaya.');
        } elseif ($action === 'q_move') {
            $qid = (int)($_POST['question_id'] ?? 0);
            $dir = ($_POST['dir'] ?? '') === 'up' ? 'up' : 'down';
            $st = $pdo->prepare('SELECT id, sort_order FROM past_paper_questions WHERE past_paper_id=? ORDER BY sort_order, id');
            $st->execute([$id]);
            $rows = $st->fetchAll();
            foreach ($rows as $i => $row) {
                if ((int)$row['id'] !== $qid) continue;
                $j = $dir === 'up' ? $i - 1 : $i + 1;
                if (isset($rows[$j])) {
                    $pdo->prepare('UPDATE past_paper_questions SET sort_order=? WHERE id=?')->execute([(int)$rows[$j]['sort_order'], $qid]);
                    $pdo->prepare('UPDATE past_paper_questions SET sort_order=? WHERE id=?')->execute([(int)$row['sort_order'], (int)$rows[$j]['id']]);
                    // Sort barabar hon to bhi order badle: dobara number de do.
                    if ((int)$rows[$j]['sort_order'] === (int)$row['sort_order']) {
                        $tmp = $rows[$i]; $rows[$i] = $rows[$j]; $rows[$j] = $tmp;
                        foreach ($rows as $k => $r) $pdo->prepare('UPDATE past_paper_questions SET sort_order=? WHERE id=?')->execute([$k + 1, (int)$r['id']]);
                    }
                }
                break;
            }
            flash('Order badal gaya.');
        } elseif ($action === 'q_bulk') {
            $text = is_string($_POST['bulk'] ?? null) ? $_POST['bulk'] : '';
            $rows = []; $errors = [];
            foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') continue;
                $err = null;
                $row = past_paper_parse_bulk_line($line, $err);
                if ($row) $rows[] = $row; else $errors[] = $err;
            }
            if (!$rows) {
                flash('Bulk import: koi sahi line nahi mili. ' . implode(' ', array_slice($errors, 0, 3)));
            } else {
                $pdo->beginTransaction();
                try {
                    if (!empty($_POST['replace'])) {
                        $pdo->prepare('DELETE FROM past_paper_questions WHERE past_paper_id=?')->execute([$id]);
                    }
                    $st = $pdo->prepare('SELECT COALESCE(MAX(sort_order),0) FROM past_paper_questions WHERE past_paper_id=?');
                    $st->execute([$id]);
                    $sort = (int)$st->fetchColumn();
                    $ins = $pdo->prepare('INSERT INTO past_paper_questions (past_paper_id, type, question_en, question_ur, options_json, correct_option, marks, sort_order) VALUES (?,?,?,?,?,?,?,?)');
                    foreach ($rows as $row) {
                        $ins->execute([$id, $row['type'], $row['question_en'] ?: null, $row['question_ur'] ?: null,
                            $row['options_json'], $row['correct_option'], $row['marks'], ++$sort]);
                    }
                    $pdo->commit();
                    flash('Bulk import: ' . count($rows) . ' sawal add ho gaye.'
                        . ($errors ? ' ' . count($errors) . ' linein chhoot gayin: ' . implode(' ', array_slice($errors, 0, 3)) : ''));
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    flash('Bulk import fail ho gaya, koi sawal add nahi hua.');
                }
            }
        }
        redirect('past-papers.php?edit=' . $id . '#questions');
    }
}

if ($ready) {
    try {
        $papers = $pdo->query(
            'SELECT p.*, c.label AS class_label, s.name AS subject_name
             FROM past_papers p
             JOIN classes c ON c.id = p.class_id
             JOIN subjects s ON s.id = p.subject_id
             ORDER BY p.year DESC, c.sort_order, s.sort_order, p.id DESC LIMIT 300'
        )->fetchAll();
    } catch (Throwable $ex) { $papers = []; }
}
$edit = null;
if ($editId > 0) foreach ($papers as $p) if ((int)$p['id'] === $editId) { $edit = $p; break; }
$qReady = past_paper_questions_ready($pdo);
$editQuestions = $edit ? past_paper_questions($pdo, (int)$edit['id']) : [];
$editCounts = past_paper_question_counts($editQuestions);
$editQ = null;
$editQid = (int)($_GET['q'] ?? 0);
if ($editQid > 0) foreach ($editQuestions as $qq) if ((int)$qq['id'] === $editQid) { $editQ = $qq; break; }
$paperQCounts = [];
if ($qReady && $papers) {
    try {
        foreach ($pdo->query('SELECT past_paper_id, COUNT(*) AS n FROM past_paper_questions GROUP BY past_paper_id')->fetchAll() as $r) {
            $paperQCounts[(int)$r['past_paper_id']] = (int)$r['n'];
        }
    } catch (Throwable $ex) { $paperQCounts = []; }
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Admin — Past Papers</h1>
<p><a class="btn small ghost" href="index.php">Admin dashboard</a>
<a class="btn small ghost" href="../past-papers.php">User page dekho</a></p>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if (!$ready): ?>
<div class="alert">Past Papers table abhi nahi bani. phpMyAdmin mein <b>database/update-past-papers.sql</b> import karo, phir yahan se papers add honge.</div>
<?php else: ?>

<h2><?= $edit ? 'Paper edit karo' : 'Naya past paper add karo' ?></h2>
<form method="post" enctype="multipart/form-data">
<?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
<?php if ($edit): ?><input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Subject (class khud aa jayegi)</label>
<select name="subject_id" required>
  <option value="0">— Subject chuno —</option>
  <?php foreach ($subjects as $s): ?>
  <option value="<?= (int)$s['id'] ?>" <?= $edit && (int)$edit['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
  <?php endforeach; ?>
</select>
<label>Title</label>
<input name="title" required maxlength="255" value="<?= e($edit['title'] ?? '') ?>" placeholder="Maslan Class 10 Physics — Lahore Board 2025 Group I">
<label>Board</label>
<select name="board">
  <option value="">— Board nahi / tamam —</option>
  <?php foreach (past_paper_boards() as $b): ?>
  <option value="<?= e($b) ?>" <?= $edit && $edit['board'] === $b ? 'selected' : '' ?>><?= e($b) ?> Board</option>
  <?php endforeach; ?>
</select>
<label>Saal</label>
<input name="year" type="number" min="2000" max="<?= (int)date('Y') + 1 ?>" required value="<?= e($edit['year'] ?? date('Y')) ?>">
<label>Group</label>
<select name="group_name">
  <option value="">— Group nahi —</option>
  <?php foreach (past_paper_groups() as $g): ?>
  <option value="<?= e($g) ?>" <?= $edit && $edit['group_name'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
  <?php endforeach; ?>
</select>
<label>PDF upload (max 20 MB)<?= $edit && !empty($edit['file_path']) ? ' — nayi file doge to purani badal jayegi' : '' ?></label>
<input type="file" name="pdf" accept="application/pdf">
<label>Ya external link (PDF kahin aur hosted hai to)</label>
<input name="external_url" value="<?= e($edit['external_url'] ?? '') ?>" placeholder="https://...">
<?php if ($edit && !empty($edit['file_path'])): ?>
<label style="font-weight:normal"><input type="checkbox" name="use_external" value="1" style="width:auto"> Uploaded PDF hata kar external link use karo</label>
<?php endif; ?>
<label style="font-weight:normal"><input type="checkbox" name="is_pro" value="1" style="width:auto" <?= !$edit || !empty($edit['is_pro']) ? 'checked' : '' ?>> Pro paper hai (uncheck = sab ke liye Free)</label>
<p><button class="btn" type="submit"><?= $edit ? 'Save karo' : 'Paper add karo' ?></button>
<?php if ($edit): ?><a class="btn ghost" href="past-papers.php">Cancel</a><?php endif; ?></p>
</form>


<?php if ($edit): ?>
<h2 id="questions">Paper ka data (structured sawal) — <?= e($edit['title']) ?></h2>
<?php if (!$qReady): ?>
<div class="alert">Structured data ke liye phpMyAdmin mein <b>database/update-past-paper-questions.sql</b> import karo.
Us ke baad yahan sawal add honge aur user ko medium / answer key / bubble sheet ke saath
<b>PDF aur Word dono</b> milenge. Tab tak sirf uploaded PDF chalta hai.</div>
<?php else: ?>
<p><b><?= $editCounts['total'] ?></b> sawal data mein hain —
MCQ <?= $editCounts['mcq'] ?>, Short <?= $editCounts['short'] ?>, Long <?= $editCounts['long'] ?>,
kul marks <?= e(rtrim(rtrim(number_format($editCounts['marks'], 2), '0'), '.')) ?>.
Data ho to user page par paper dobara banta hai (medium, answer key, bubble sheet, institute naam,
Print/PDF + Word). Data na ho to sirf uploaded PDF milta hai.</p>

<h3><?= $editQ ? 'Sawal edit karo' : 'Naya sawal add karo' ?></h3>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="action" value="q_save">
<input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>">
<?php if ($editQ): ?><input type="hidden" name="question_id" value="<?= (int)$editQ['id'] ?>"><?php endif; ?>
<label>Type</label>
<select name="q_type" id="q-type">
  <?php foreach (['mcq' => 'MCQ', 'short' => 'Short question', 'long' => 'Long question'] as $v => $label): ?>
  <option value="<?= $v ?>" <?= ($editQ['type'] ?? 'mcq') === $v ? 'selected' : '' ?>><?= $label ?></option>
  <?php endforeach; ?>
</select>
<label>Sawal (English)</label>
<textarea name="question_en" rows="2"><?= e($editQ['text_en'] ?? '') ?></textarea>
<label>Sawal (Urdu)</label>
<textarea name="question_ur" rows="2" dir="rtl"><?= e($editQ['text_ur'] ?? '') ?></textarea>
<div id="q-mcq-fields">
<?php $editOpts = $editQ ? (json_decode($editQ['options_json'] ?? '{}', true) ?: []) : []; ?>
<?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
<label>Option <?= $letter ?> (English)</label>
<input name="opt_<?= $letter ?>_en" value="<?= e($editOpts[$letter]['en'] ?? '') ?>">
<label>Option <?= $letter ?> (Urdu)</label>
<input name="opt_<?= $letter ?>_ur" dir="rtl" value="<?= e($editOpts[$letter]['ur'] ?? '') ?>">
<?php endforeach; ?>
<label>Sahi jawab (correct option)</label>
<select name="correct_option">
  <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
  <option value="<?= $letter ?>" <?= ($editQ['correct_option'] ?? 'A') === $letter ? 'selected' : '' ?>><?= $letter ?></option>
  <?php endforeach; ?>
</select>
</div>
<label>Marks</label>
<input name="marks" type="number" step="0.5" min="0" value="<?= e($editQ['marks'] ?? 1) ?>">
<p><button class="btn" type="submit"><?= $editQ ? 'Sawal save karo' : 'Sawal add karo' ?></button>
<?php if ($editQ): ?><a class="btn ghost" href="past-papers.php?edit=<?= (int)$edit['id'] ?>#questions">Cancel</a><?php endif; ?></p>
</form>
<script>
(function () {
  var type = document.getElementById('q-type'), box = document.getElementById('q-mcq-fields');
  function sync() { box.style.display = type.value === 'mcq' ? '' : 'none'; }
  type.addEventListener('change', sync); sync();
})();
</script>

<h3>Bulk paste import (ek saath saaray sawal)</h3>
<p>Har line ek sawal, hisay <b>|</b> se alag. Urdu wala khana khali chhor sakte ho, lekin <b>|</b> lazmi lagao.</p>
<pre style="white-space:pre-wrap;background:var(--track);padding:12px;border-radius:12px">mcq|Question EN|سوال اردو|A EN|A اردو|B EN|B اردو|C EN|C اردو|D EN|D اردو|A|1
short|Question EN|سوال اردو|2
long|Question EN|سوال اردو|5</pre>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="action" value="q_bulk">
<input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>">
<label>Sawal paste karo (har line ek sawal)</label>
<textarea name="bulk" rows="10" placeholder="mcq|What is SI unit of force?|قوت کی SI اکائی کیا ہے?|Newton|نیوٹن|Joule|جول|Watt|واٹ|Pascal|پاسکل|A|1"></textarea>
<label style="font-weight:normal"><input type="checkbox" name="replace" value="1" style="width:auto">
Purana data hata kar naya lagao (replace — na lagao to sawal aakhir mein jud jayenge)</label>
<p><button class="btn" type="submit">Bulk import karo</button></p>
</form>

<h3>Added sawal (<?= $editCounts['total'] ?>)</h3>
<?php if (!$editQuestions): ?>
<p>Abhi is paper ka structured data nahi hai. Upar form ya bulk paste se sawal add karo —
data aate hi user ko PDF ke saath Word bhi milega.</p>
<?php else: ?>
<table>
<tr><th>#</th><th>Type</th><th>Sawal</th><th>Marks</th><th>Sahi</th><th></th></tr>
<?php foreach ($editQuestions as $i => $qq): ?>
<tr>
  <td><?= $i + 1 ?></td>
  <td><?= e(strtoupper($qq['type'])) ?></td>
  <td><?= e(mb_substr($qq['text_en'] !== '' ? $qq['text_en'] : $qq['text_ur'], 0, 110)) ?></td>
  <td><?= e($qq['marks']) ?></td>
  <td><?= e($qq['correct_option'] ?? '—') ?></td>
  <td style="white-space:nowrap">
    <form method="post" style="display:inline;margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="q_move"><input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="question_id" value="<?= (int)$qq['id'] ?>"><input type="hidden" name="dir" value="up"><button class="btn small ghost" type="submit" title="Upar">&uarr;</button></form>
    <form method="post" style="display:inline;margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="q_move"><input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="question_id" value="<?= (int)$qq['id'] ?>"><input type="hidden" name="dir" value="down"><button class="btn small ghost" type="submit" title="Neeche">&darr;</button></form>
    <a class="btn small ghost" href="past-papers.php?edit=<?= (int)$edit['id'] ?>&amp;q=<?= (int)$qq['id'] ?>#questions">Edit</a>
    <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Ye sawal delete kar dein?')"><?= csrf_field() ?><input type="hidden" name="action" value="q_delete"><input type="hidden" name="paper_id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="question_id" value="<?= (int)$qq['id'] ?>"><button class="btn small ghost btn-delete" type="submit">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<?php $boardFilter = board_canonical_name($_GET['board'] ?? '', $pdo);
$listPapers = $boardFilter === '' ? $papers
    : array_values(array_filter($papers, static fn($p) => (string)$p['board'] === $boardFilter)); ?>
<h2>Added papers (<?= count($listPapers) ?><?= $boardFilter !== '' ? ' — ' . e($boardFilter) . ' Board' : '' ?>)</h2>
<form method="get" class="no-print">
  <label for="f-board-filter">Board filter</label>
  <select id="f-board-filter" name="board">
    <option value="">— Saaray boards —</option>
    <?php foreach (past_paper_boards() as $b): ?>
    <option value="<?= e($b) ?>" <?= $b === $boardFilter ? 'selected' : '' ?>><?= e($b) ?> Board</option>
    <?php endforeach; ?>
  </select>
  <button class="btn small" type="submit">Filter</button>
  <?php if ($boardFilter !== ''): ?><a class="btn small ghost" href="past-papers.php">Filter saaf karo</a><?php endif; ?>
</form>
<?php if (!$listPapers): ?>
<p><?= $boardFilter !== '' ? 'Is board ka abhi koi past paper add nahi hua.' : 'Abhi koi past paper add nahi hua.' ?> Upar form se pehla paper add karo — tab tak user page par "jald aa rahe hain" dikhega.</p>
<?php else: ?>
<table>
<tr><th>Paper</th><th>Class</th><th>Subject</th><th>Board</th><th>Saal</th><th>Group</th><th>Source</th><th>Access</th><th></th></tr>
<?php foreach ($listPapers as $p): ?>
<tr>
  <td><b><?= e($p['title']) ?></b></td>
  <td><?= e($p['class_label']) ?></td>
  <td><?= e($p['subject_name']) ?></td>
  <td><?= e($p['board'] !== '' ? $p['board'] : '—') ?></td>
  <td><?= (int)$p['year'] ?></td>
  <td><?= e($p['group_name'] !== '' ? $p['group_name'] : '—') ?></td>
  <td><?= !empty($p['file_path']) ? 'PDF upload' : (!empty($p['external_url']) ? 'External link' : 'Sirf data') ?><?= ($paperQCounts[(int)$p['id']] ?? 0) > 0 ? '<br><span class="badge free">' . (int)$paperQCounts[(int)$p['id']] . ' sawal data</span>' : '' ?></td>
  <td><?= empty($p['is_pro']) ? '<span class="badge free">Free</span>' : '<span class="badge lock">Pro</span>' ?></td>
  <td style="white-space:nowrap">
    <form method="post" action="../past-paper-download.php" style="display:inline;margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost" type="submit">Dekho</button></form>
    <a class="btn small ghost" href="past-papers.php?edit=<?= (int)$p['id'] ?>">Edit</a>
    <a class="btn small ghost" href="past-papers.php?edit=<?= (int)$p['id'] ?>#questions">Data (<?= (int)($paperQCounts[(int)$p['id']] ?? 0) ?>)</a>
    <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Ye past paper delete kar dein?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="paper_id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost btn-delete" type="submit">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
