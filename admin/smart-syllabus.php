<?php
// Admin > Smart Syllabus: excluded chapters/topics (smart_syllabus) + official PECTAA PDFs
// (smart_syllabus_files). Public page: smart-syllabus.php.
require_once __DIR__ . '/../includes/smart-syllabus.php';
$base = '../'; $pageTitle = 'Admin — Smart Syllabus';
$user = require_admin('../');
$pdo = db();
$year = pairing_session_year();
$rowsReady = smart_syllabus_table_ready($pdo);
$filesReady = smart_syllabus_files_ready($pdo);

$classId = (int)($_GET['class_id'] ?? $_POST['class_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? $_POST['subject_id'] ?? 0);
$back = static function (int $c, int $s): string {
    return 'smart-syllabus.php?class_id=' . $c . ($s ? '&subject_id=' . $s : '');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $str = static fn(string $k): string => trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : '');
    $intOrNull = static function (string $k): ?int { $v = (int)($_POST[$k] ?? 0); return $v > 0 ? $v : null; };

    if (in_array($action, ['row_add', 'row_edit'], true) && $rowsReady) {
        $detail = $str('detail');
        $chapterId = $intOrNull('chapter_id');
        $whole = !empty($_POST['whole_chapter']) && $chapterId ? 1 : 0;
        $sort = (int)($_POST['sort_order'] ?? 0);
        $okSubject = false;
        if ($subjectId) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id = ? AND class_id = ?');
            $st->execute([$subjectId, $classId]);
            $okSubject = (int)$st->fetchColumn() > 0;
        }
        if ($chapterId) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM chapters WHERE id = ? AND subject_id = ?');
            $st->execute([$chapterId, $subjectId]);
            if (!(int)$st->fetchColumn()) $chapterId = null;
        }
        if (!$okSubject || $detail === '') {
            flash('Subject aur detail dono lazmi hain.');
        } elseif ($action === 'row_add') {
            $st = $pdo->prepare('INSERT INTO smart_syllabus (subject_id, session_year, chapter_id, whole_chapter, detail, sort_order) VALUES (?,?,?,?,?,?)');
            $st->execute([$subjectId, $year, $chapterId, $whole, $detail, $sort]);
            flash('Row add ho gayi.');
        } else {
            $st = $pdo->prepare('UPDATE smart_syllabus SET chapter_id = ?, whole_chapter = ?, detail = ?, sort_order = ? WHERE id = ? AND subject_id = ?');
            $st->execute([$chapterId, $whole, $detail, $sort, (int)($_POST['id'] ?? 0), $subjectId]);
            flash('Row update ho gayi.');
        }
        redirect($back($classId, $subjectId));
    }
    if ($action === 'row_delete' && $rowsReady) {
        $st = $pdo->prepare('DELETE FROM smart_syllabus WHERE id = ? AND subject_id = ?');
        $st->execute([(int)($_POST['id'] ?? 0), $subjectId]);
        flash('Row delete ho gayi.');
        redirect($back($classId, $subjectId));
    }
    if ($action === 'file_add' && $filesReady) {
        $title = $str('title');
        $fileSubject = $intOrNull('file_subject_id');
        if ($fileSubject) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE id = ? AND class_id = ?');
            $st->execute([$fileSubject, $classId]);
            if (!(int)$st->fetchColumn()) $fileSubject = null;
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM classes WHERE id = ?');
        $st->execute([$classId]);
        if (!(int)$st->fetchColumn() || $title === '' || empty($_FILES['pdf']['name'])) {
            flash('Class, title aur PDF teeno lazmi hain.');
        } else {
            $err = null;
            $path = store_smart_pdf($_FILES['pdf'], $err);
            if (!$path) {
                flash($err ?: 'PDF upload nahi hui.');
            } else {
                $from = $intOrNull('page_from'); $to = $intOrNull('page_to');
                if ($from && $to && $to < $from) $to = null;
                $st = $pdo->prepare('INSERT INTO smart_syllabus_files (class_id, subject_id, session_year, title, file_path, page_from, page_to, page_count, source_note, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,1)');
                $st->execute([$classId, $fileSubject, $year, mb_substr($title, 0, 200), $path, $from, $to, $intOrNull('page_count'), mb_substr($str('source_note'), 0, 255), (int)($_POST['sort_order'] ?? 0)]);
                flash('PDF upload ho gayi.');
            }
        }
        redirect($back($classId, $subjectId));
    }
    if (in_array($action, ['file_toggle', 'file_delete'], true) && $filesReady) {
        $st = $pdo->prepare('SELECT * FROM smart_syllabus_files WHERE id = ? AND class_id = ?');
        $st->execute([(int)($_POST['id'] ?? 0), $classId]);
        if ($f = $st->fetch()) {
            if ($action === 'file_toggle') {
                $pdo->prepare('UPDATE smart_syllabus_files SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$f['id']]);
                flash((int)$f['is_active'] ? 'File chhupa di gayi.' : 'File dobara active.');
            } else {
                $pdo->prepare('DELETE FROM smart_syllabus_files WHERE id = ?')->execute([(int)$f['id']]);
                delete_smart_pdf((string)$f['file_path']);
                flash('File delete ho gayi.');
            }
        }
        redirect($back($classId, $subjectId));
    }
    redirect($back($classId, $subjectId));
}

$classes = $pdo ? $pdo->query('SELECT id, name, label FROM classes ORDER BY sort_order, id')->fetchAll() : [];
if (!$classId && $classes) $classId = (int)$classes[0]['id'];
$subjects = []; $counts = []; $files = []; $rows = []; $chapters = []; $subject = null; $edit = null;
if ($pdo && $classId) {
    $st = $pdo->prepare('SELECT id, name, slug FROM subjects WHERE class_id = ? ORDER BY sort_order, id');
    $st->execute([$classId]);
    $subjects = $st->fetchAll();
    $counts = ss_subject_counts($pdo, $classId);
    foreach ($subjects as $s) if ((int)$s['id'] === $subjectId) $subject = $s;
    if ($filesReady) {
        $st = $pdo->prepare('SELECT f.*, s.name AS subject_name FROM smart_syllabus_files f LEFT JOIN subjects s ON s.id = f.subject_id WHERE f.class_id = ? ORDER BY f.subject_id IS NOT NULL, s.sort_order, f.sort_order, f.id');
        $st->execute([$classId]);
        $files = $st->fetchAll();
    }
}
if ($subject && $rowsReady) {
    $st = $pdo->prepare('SELECT x.*, ch.number, ch.title_en FROM smart_syllabus x LEFT JOIN chapters ch ON ch.id = x.chapter_id WHERE x.subject_id = ? AND x.session_year = ? ORDER BY x.sort_order, x.id');
    $st->execute([(int)$subject['id'], $year]);
    $rows = $st->fetchAll();
    $st = $pdo->prepare('SELECT id, number, title_en FROM chapters WHERE subject_id = ? ORDER BY number, id');
    $st->execute([(int)$subject['id']]);
    $chapters = $st->fetchAll();
    if (!empty($_GET['edit'])) foreach ($rows as $r) if ((int)$r['id'] === (int)$_GET['edit']) $edit = $r;
}
$publicClass = null;
foreach ($classes as $c) if ((int)$c['id'] === $classId) $publicClass = $c;

include __DIR__ . '/../includes/header.php';
?>
<h1>Smart Syllabus <?= $year ?></h1>
<p class="hint">Excluded chapters/topics aur official PECTAA PDFs. Public page:
  <a href="../<?= e(ss_url($publicClass, $subject)) ?>" target="_blank" rel="noopener"><?= e(ss_url($publicClass, $subject)) ?></a>.
  Text apne alfaaz mein likho — kisi website ka text copy nahi; source hamesha PECTAA notification.</p>
<?php if (!$rowsReady): ?><div class="alert">phpMyAdmin mein <code>database/update-smart-syllabus-2027.sql</code> import karo (smart_syllabus table).</div><?php endif; ?>
<?php if (!$filesReady): ?><div class="alert">PDF upload ke liye <code>database/update-smart-syllabus-files.sql</code> import karo.</div><?php endif; ?>

<form method="get" class="admin-filter-bar">
  <label for="ss-class">Class</label>
  <select id="ss-class" name="class_id" onchange="this.form.submit()">
    <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$c['id'] === $classId ? ' selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?>
  </select>
  <noscript><button class="btn small" type="submit">Dekho</button></noscript>
</form>

<h2>Subjects</h2>
<div class="admin-table-wrap"><table>
<tr><th>Subject</th><th>Poore chapters bahar</th><th>Kuch topics bahar</th><th>Notes</th><th></th></tr>
<?php foreach ($subjects as $s): $c = $counts[(int)$s['id']] ?? null; ?>
<tr<?= $subject && (int)$s['id'] === (int)$subject['id'] ? ' class="is-current"' : '' ?>>
  <td><b><?= e($s['name']) ?></b></td>
  <td><?= $c ? (int)$c['excluded'] : '—' ?></td>
  <td><?= $c ? (int)$c['partial'] : '—' ?></td>
  <td><?= $c ? (int)$c['notes'] : (in_array((string)$s['slug'], ss_no_alp_slugs(), true) ? 'ALP nahi (poora syllabus)' : '<span class="badge lock">Data nahi</span>') ?></td>
  <td><a href="<?= e($back($classId, (int)$s['id'])) ?>#rows">Rows</a></td>
</tr>
<?php endforeach; ?>
</table></div>

<?php if ($subject && $rowsReady): ?>
<h2 id="rows"><?= e($subject['name']) ?> — excluded rows (<?= $year ?>)</h2>
<div class="admin-table-wrap"><table>
<tr><th>#</th><th>Chapter</th><th>Poora?</th><th>Detail</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= (int)$r['sort_order'] ?></td>
  <td><?= $r['chapter_id'] ? 'Ch ' . (int)$r['number'] . ' · ' . e($r['title_en']) : '<i>General note</i>' ?></td>
  <td><?= (int)$r['whole_chapter'] ? '<span class="badge smart-out">Poora bahar</span>' : '' ?></td>
  <td><?= e($r['detail']) ?></td>
  <td style="white-space:nowrap"><a href="<?= e($back($classId, (int)$subject['id'])) ?>&amp;edit=<?= (int)$r['id'] ?>#row-form">Edit</a>
    <form method="post" style="display:inline" onsubmit="return confirm('Ye row delete karni hai?')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="row_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
      <button class="btn small btn-delete" type="submit">Delete</button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">Is subject ki koi row nahi.</td></tr><?php endif; ?>
</table></div>

<h3 id="row-form"><?= $edit ? 'Row edit karo' : 'Nayi row' ?></h3>
<form method="post"><?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= $edit ? 'row_edit' : 'row_add' ?>">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
  <input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="subject_id" value="<?= (int)$subject['id'] ?>">
  <label for="ss-ch">Chapter</label>
  <select id="ss-ch" name="chapter_id">
    <option value="0">— General note (source line waghera) —</option>
    <?php foreach ($chapters as $ch): ?><option value="<?= (int)$ch['id'] ?>"<?= $edit && (int)$edit['chapter_id'] === (int)$ch['id'] ? ' selected' : '' ?>>Ch <?= (int)$ch['number'] ?> · <?= e($ch['title_en']) ?></option><?php endforeach; ?>
  </select>
  <label><input type="checkbox" name="whole_chapter" value="1"<?= $edit && (int)$edit['whole_chapter'] ? ' checked' : '' ?>> Poora chapter exam mein nahi</label>
  <label for="ss-detail">Detail (topics, pages, exercise sawal)</label>
  <textarea id="ss-detail" name="detail" rows="3" required><?= e($edit['detail'] ?? '') ?></textarea>
  <label for="ss-sort">Sort order</label>
  <input id="ss-sort" type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? (count($rows) + 1) * 10) ?>">
  <p><button class="btn" type="submit"><?= $edit ? 'Update row' : 'Add row' ?></button>
  <?php if ($edit): ?><a class="btn ghost" href="<?= e($back($classId, (int)$subject['id'])) ?>#rows">Cancel</a><?php endif; ?></p>
</form>
<?php endif; ?>

<?php if ($filesReady): ?>
<h2 id="files">Official PDFs — <?= e($publicClass['label'] ?? '') ?></h2>
<div class="admin-table-wrap"><table>
<tr><th>Title</th><th>Subject</th><th>Pages</th><th>Source</th><th>Status</th><th></th></tr>
<?php foreach ($files as $f): ?>
<tr>
  <td><a href="../smart-syllabus-file.php?id=<?= (int)$f['id'] ?>" target="_blank" rel="noopener"><?= e($f['title']) ?></a> <small><?= e(ss_file_size($f)) ?></small></td>
  <td><?= $f['subject_name'] ? e($f['subject_name']) : '<i>Poori class</i>' ?></td>
  <td><?= $f['page_from'] ? (int)$f['page_from'] . ($f['page_to'] ? '–' . (int)$f['page_to'] : '') : ($f['page_count'] ? (int)$f['page_count'] . ' pages' : '—') ?></td>
  <td><?= e($f['source_note']) ?></td>
  <td><?= (int)$f['session_year'] !== $year ? '<span class="badge lock">' . (int)$f['session_year'] . '</span> ' : '' ?><?= (int)$f['is_active'] ? '<span class="badge free">Active</span>' : '<span class="badge lock">Chhupi</span>' ?></td>
  <td style="white-space:nowrap">
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="file_toggle"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="subject_id" value="<?= $subjectId ?>"><button class="btn small ghost" type="submit"><?= (int)$f['is_active'] ? 'Chhupao' : 'Active karo' ?></button></form>
    <form method="post" style="display:inline" onsubmit="return confirm('PDF delete karni hai?')"><?= csrf_field() ?><input type="hidden" name="action" value="file_delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="subject_id" value="<?= $subjectId ?>"><button class="btn small btn-delete" type="submit">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$files): ?><tr><td colspan="6">Is class ki koi PDF nahi. PECTAA ki website se official PDF download karke yahan upload karo.</td></tr><?php endif; ?>
</table></div>

<h3>PDF upload</h3>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <input type="hidden" name="action" value="file_add"><input type="hidden" name="class_id" value="<?= $classId ?>"><input type="hidden" name="subject_id" value="<?= $subjectId ?>">
  <label for="ssf-subject">Kis ki file?</label>
  <select id="ssf-subject" name="file_subject_id">
    <option value="0">Poori class (saare subjects)</option>
    <?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"<?= $subject && (int)$s['id'] === (int)$subject['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
  </select>
  <label for="ssf-title">Title</label>
  <input id="ssf-title" name="title" required maxlength="200" placeholder="Smart Syllabus 2027 — <?= e($publicClass['label'] ?? '') ?>">
  <label for="ssf-source">Source (notification)</label>
  <input id="ssf-source" name="source_note" maxlength="255" placeholder="PECTAA No. 1238, 06.11.2026 (Annex-A)">
  <label for="ssf-from">Subject ke pages (poori class ki PDF ho to) — se / tak</label>
  <span style="display:flex;gap:8px"><input id="ssf-from" type="number" min="1" name="page_from" placeholder="se"><input type="number" min="1" name="page_to" placeholder="tak" aria-label="Page tak"></span>
  <label for="ssf-count">Kul pages (optional)</label><input id="ssf-count" type="number" min="1" name="page_count">
  <label for="ssf-sort">Sort order</label><input id="ssf-sort" type="number" name="sort_order" value="0">
  <label for="ssf-pdf">PDF (max 20 MB)</label><input id="ssf-pdf" type="file" name="pdf" accept="application/pdf" required>
  <p><button class="btn" type="submit" data-once>Upload</button></p>
</form>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
