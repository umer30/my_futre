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
        'board' => in_array($_POST['board'] ?? '', past_paper_boards(), true) ? $_POST['board'] : '',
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
    $willHaveFile = $hasFile || !empty($existing['file_path']);
    if (!$willHaveFile && $in['external_url'] === '') return 'PDF upload karo ya external link do — dono khali nahi ho sakte.';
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

<h2>Added papers (<?= count($papers) ?>)</h2>
<?php if (!$papers): ?>
<p>Abhi koi past paper add nahi hua. Upar form se pehla paper add karo — tab tak user page par "jald aa rahe hain" dikhega.</p>
<?php else: ?>
<table>
<tr><th>Paper</th><th>Class</th><th>Subject</th><th>Board</th><th>Saal</th><th>Group</th><th>Source</th><th>Access</th><th></th></tr>
<?php foreach ($papers as $p): ?>
<tr>
  <td><b><?= e($p['title']) ?></b></td>
  <td><?= e($p['class_label']) ?></td>
  <td><?= e($p['subject_name']) ?></td>
  <td><?= e($p['board'] !== '' ? $p['board'] : '—') ?></td>
  <td><?= (int)$p['year'] ?></td>
  <td><?= e($p['group_name'] !== '' ? $p['group_name'] : '—') ?></td>
  <td><?= !empty($p['file_path']) ? 'PDF upload' : 'External link' ?></td>
  <td><?= empty($p['is_pro']) ? '<span class="badge free">Free</span>' : '<span class="badge lock">Pro</span>' ?></td>
  <td style="white-space:nowrap">
    <form method="post" action="../past-paper-download.php" style="display:inline;margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost" type="submit">Dekho</button></form>
    <a class="btn small ghost" href="past-papers.php?edit=<?= (int)$p['id'] ?>">Edit</a>
    <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Ye past paper delete kar dein?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="paper_id" value="<?= (int)$p['id'] ?>"><button class="btn small ghost" type="submit">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
