<?php
require_once __DIR__ . '/../includes/pairing-schemes.php';
$base = '../'; $pageTitle = 'Admin — Pairing Schemes';
$user = require_admin('../');
$pdo = db();
$ready = pairing_schemes_table_ready($pdo);
$error = null;
$sessionYear = pairing_session_year();
$editSubjectId = (int)($_GET['subject_id'] ?? 0);
$editYear = (int)($_GET['year'] ?? $sessionYear);
if ($editYear < 2000 || $editYear > 2100) $editYear = $sessionYear;

$subjects = [];
if ($pdo) {
    try {
        $subjects = $pdo->query(
            'SELECT s.*, c.label AS class_label FROM subjects s
             JOIN classes c ON c.id = s.class_id
             ORDER BY c.sort_order, s.sort_order, s.name'
        )->fetchAll();
    } catch (Throwable $ex) { $subjects = []; }
}
$subjectById = [];
foreach ($subjects as $s) $subjectById[(int)$s['id']] = $s;

// Existing schemes map: subject_id => [year => scheme]
$schemesBySubject = [];
if ($ready) {
    try {
        foreach ($pdo->query('SELECT * FROM pairing_schemes ORDER BY session_year DESC')->fetchAll() as $sc) {
            $schemesBySubject[(int)$sc['subject_id']][(int)$sc['session_year']] = $sc;
        }
    } catch (Throwable $ex) { $schemesBySubject = []; }
}
$enteredCount = 0;
foreach ($subjects as $s) {
    if (!empty($schemesBySubject[(int)$s['id']][$sessionYear])) $enteredCount++;
}

function ps_clean_rows_from_post(): array {
    $sections = is_array($_POST['row_section'] ?? null) ? $_POST['row_section'] : [];
    $rows = [];
    foreach ($sections as $i => $section) {
        $section = trim((string)$section);
        $label = trim((string)($_POST['row_label'][$i] ?? ''));
        $chapters = trim((string)($_POST['row_chapters'][$i] ?? ''));
        $attempt = trim((string)($_POST['row_attempt'][$i] ?? ''));
        $marksRaw = trim((string)($_POST['row_marks'][$i] ?? ''));
        if ($section === '' && $label === '' && $chapters === '' && $attempt === '' && $marksRaw === '') continue;
        if ($section === '' || $label === '') return ['rows' => [], 'error' => 'Har row mein section aur question label lazmi hai.'];
        if ($marksRaw !== '' && (!is_numeric($marksRaw) || (float)$marksRaw < 0 || (float)$marksRaw > 1000)) {
            return ['rows' => [], 'error' => 'Row marks number likho (maslan 12 ya 2.5).'];
        }
        $rows[] = [
            'section' => mb_substr($section, 0, 80),
            'question_label' => mb_substr($label, 0, 80),
            'chapters_text' => mb_substr($chapters, 0, 255),
            'attempt_rule' => mb_substr($attempt, 0, 160),
            'marks' => $marksRaw === '' ? 0.0 : (float)$marksRaw,
        ];
    }
    return ['rows' => $rows, 'error' => null];
}

function ps_save_scheme(PDO $pdo, array $subject, int $year, array $fields, array $rows): void {
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id FROM pairing_schemes WHERE class_id = ? AND subject_id = ? AND session_year = ?');
        $st->execute([(int)$subject['class_id'], (int)$subject['id'], $year]);
        $schemeId = (int)($st->fetchColumn() ?: 0);
        if ($schemeId > 0) {
            $st = $pdo->prepare(
                'UPDATE pairing_schemes SET total_marks = ?, duration = ?, objective_marks = ?,
                 subjective_marks = ?, mcq_count = ?, mcq_marks = ?, short_total = ?, short_attempt = ?,
                 short_marks_each = ?, long_total = ?, long_attempt = ?, long_marks_each = ?,
                 note = ?, is_active = ? WHERE id = ?'
            );
            $st->execute([$fields['total_marks'], $fields['duration'], $fields['objective_marks'],
                          $fields['subjective_marks'], $fields['mcq_count'], $fields['mcq_marks'],
                          $fields['short_total'], $fields['short_attempt'], $fields['short_marks_each'],
                          $fields['long_total'], $fields['long_attempt'], $fields['long_marks_each'],
                          $fields['note'], $fields['is_active'], $schemeId]);
        } else {
            $st = $pdo->prepare(
                'INSERT INTO pairing_schemes
                 (class_id, subject_id, session_year, total_marks, duration, objective_marks, subjective_marks,
                  mcq_count, mcq_marks, short_total, short_attempt, short_marks_each,
                  long_total, long_attempt, long_marks_each, note, is_active)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            $st->execute([(int)$subject['class_id'], (int)$subject['id'], $year, $fields['total_marks'],
                          $fields['duration'], $fields['objective_marks'], $fields['subjective_marks'],
                          $fields['mcq_count'], $fields['mcq_marks'], $fields['short_total'], $fields['short_attempt'],
                          $fields['short_marks_each'], $fields['long_total'], $fields['long_attempt'],
                          $fields['long_marks_each'], $fields['note'], $fields['is_active']]);
            $schemeId = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM pairing_scheme_rows WHERE scheme_id = ?')->execute([$schemeId]);
        $ins = $pdo->prepare(
            'INSERT INTO pairing_scheme_rows (scheme_id, section, question_label, chapters_text, attempt_rule, marks, sort_order)
             VALUES (?,?,?,?,?,?,?)'
        );
        foreach ($rows as $i => $row) {
            $ins->execute([$schemeId, $row['section'], $row['question_label'], $row['chapters_text'],
                           $row['attempt_rule'], $row['marks'], $i]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $year = (int)($_POST['session_year'] ?? $sessionYear);
    $subject = $subjectById[$subjectId] ?? null;
    if (!$subject) {
        $error = 'Subject nahi mila.';
    } elseif ($year < 2000 || $year > 2100) {
        $error = 'Session year theek likho (maslan 2027).';
    } elseif ($action === 'save') {
        $intField = static fn(string $k): int => max(0, min(1000, (int)($_POST[$k] ?? 0)));
        $decField = static fn(string $k): float => max(0.0, min(100.0, (float)($_POST[$k] ?? 0)));
        $fields = [
            'total_marks' => $intField('total_marks'),
            'duration' => mb_substr(trim((string)($_POST['duration'] ?? '')), 0, 60),
            'mcq_count' => $intField('mcq_count'),
            'mcq_marks' => $intField('mcq_marks'),
            'short_total' => $intField('short_total'),
            'short_attempt' => $intField('short_attempt'),
            'short_marks_each' => $decField('short_marks_each'),
            'long_total' => $intField('long_total'),
            'long_attempt' => $intField('long_attempt'),
            'long_marks_each' => $decField('long_marks_each'),
            'note' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 500),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
        ];
        // Objective/subjective structured fields se derive (purani fields sync rahen).
        $fields['objective_marks'] = $fields['mcq_marks'];
        $fields['subjective_marks'] = (int)round(
            $fields['short_attempt'] * $fields['short_marks_each']
            + $fields['long_attempt'] * $fields['long_marks_each']
        );
        $calcTotal = pairing_calculated_total($fields);
        $totalWarning = '';
        if ($fields['total_marks'] > 0 && $calcTotal > 0 && abs($calcTotal - $fields['total_marks']) > 0.01) {
            $totalWarning = ' WARNING: MCQ + short + long ka calculated total ' . pairing_marks_label($calcTotal) .
                ' hai lekin total marks ' . $fields['total_marks'] . ' likha hai — check kar lo.';
        }
        if ($fields['short_attempt'] > $fields['short_total'] && $fields['short_total'] > 0) {
            $totalWarning .= ' WARNING: Short attempt total se zyada hai.';
        }
        if ($fields['long_attempt'] > $fields['long_total'] && $fields['long_total'] > 0) {
            $totalWarning .= ' WARNING: Long attempt total se zyada hai.';
        }
        $paste = trim((string)($_POST['paste_rows'] ?? ''));
        $parsed = $paste !== '' ? pairing_parse_paste_rows($paste) : ps_clean_rows_from_post();
        if ($parsed['error']) {
            $error = $parsed['error'];
        } elseif (!$parsed['rows']) {
            $error = 'Kam az kam ek row likho (ya paste-rows box use karo).';
        } else {
            try {
                ps_save_scheme($pdo, $subject, $year, $fields, $parsed['rows']);
                flash($subject['class_label'] . ' — ' . $subject['name'] . ' ki pairing scheme save ho gayi (' . count($parsed['rows']) . ' rows).' . $totalWarning);
                redirect('pairing-schemes.php?subject_id=' . $subjectId . '&year=' . $year);
            } catch (Throwable $ex) {
                $error = 'Scheme save nahi hui. Dobara try karo.';
            }
        }
        $editSubjectId = $subjectId; $editYear = $year;
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('DELETE FROM pairing_schemes WHERE subject_id = ? AND session_year = ?');
        $st->execute([$subjectId, $year]);
        flash($subject['class_label'] . ' — ' . $subject['name'] . ' ki scheme delete ho gayi. Public page par estimated scheme dikhegi.');
        redirect('pairing-schemes.php');
    } elseif ($action === 'copy') {
        $sourceId = (int)($_POST['source_subject_id'] ?? 0);
        $source = $subjectById[$sourceId] ?? null;
        if (!$source || $sourceId === $subjectId) {
            $error = 'Copy ke liye koi doosra subject chuno jis ki scheme pehle se enter ho.';
            $editSubjectId = $subjectId; $editYear = $year;
        } else {
            $st = $pdo->prepare('SELECT * FROM pairing_schemes WHERE subject_id = ? AND session_year = ?');
            $st->execute([$sourceId, $year]);
            $src = $st->fetch();
            if (!$src) {
                $error = $source['class_label'] . ' — ' . $source['name'] . ' ki ' . $year . ' scheme enter nahi hai, copy nahi ho sakti.';
                $editSubjectId = $subjectId; $editYear = $year;
            } else {
                $st = $pdo->prepare('SELECT * FROM pairing_scheme_rows WHERE scheme_id = ? ORDER BY sort_order, id');
                $st->execute([(int)$src['id']]);
                $rows = $st->fetchAll();
                $fields = [
                    'total_marks' => (int)$src['total_marks'], 'duration' => (string)$src['duration'],
                    'objective_marks' => (int)$src['objective_marks'], 'subjective_marks' => (int)$src['subjective_marks'],
                    'mcq_count' => (int)($src['mcq_count'] ?? 0), 'mcq_marks' => (int)($src['mcq_marks'] ?? 0),
                    'short_total' => (int)($src['short_total'] ?? 0), 'short_attempt' => (int)($src['short_attempt'] ?? 0),
                    'short_marks_each' => (float)($src['short_marks_each'] ?? 0),
                    'long_total' => (int)($src['long_total'] ?? 0), 'long_attempt' => (int)($src['long_attempt'] ?? 0),
                    'long_marks_each' => (float)($src['long_marks_each'] ?? 0),
                    'note' => (string)$src['note'], 'is_active' => (int)$src['is_active'],
                ];
                try {
                    ps_save_scheme($pdo, $subject, $year, $fields, $rows);
                    flash('Scheme copy ho gayi: ' . $source['class_label'] . ' ' . $source['name'] . ' se ' .
                          $subject['class_label'] . ' ' . $subject['name'] . ' par. Ab rows check karke zaroorat ho to badal lo.');
                    redirect('pairing-schemes.php?subject_id=' . $subjectId . '&year=' . $year);
                } catch (Throwable $ex) {
                    $error = 'Copy nahi hui. Dobara try karo.';
                    $editSubjectId = $subjectId; $editYear = $year;
                }
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<h1>Admin — Pairing Schemes</h1>
<p><a class="btn ghost" href="index.php">&larr; Admin dashboard</a></p>

<?php if (!$pdo): ?>
<?= db_setup_notice() ?>
<?php elseif (!$ready): ?>
<div class="alert err"><b>Setup pending:</b> phpMyAdmin mein <code>database/update-pairing-schemes.sql</code>
import karo, phir ye page chalega. Tab tak public page par estimated scheme dikhti rahegi.</div>
<?php else: ?>

<p>Session <b><?= (int)$sessionYear ?></b> ki schemes enter: <b><?= (int)$enteredCount ?> / <?= count($subjects) ?></b>.
Jis subject ki scheme yahan enter hogi, public Pairing Scheme page par wohi dikhegi;
baqi subjects par estimated/tajweez scheme chalti rahegi.</p>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>

<?php $editSubject = $subjectById[$editSubjectId] ?? null; ?>
<?php if ($editSubject): 
    $scheme = $schemesBySubject[$editSubjectId][$editYear] ?? null;
    $editRows = [];
    if ($scheme) {
        try {
            $st = $pdo->prepare('SELECT * FROM pairing_scheme_rows WHERE scheme_id = ? ORDER BY sort_order, id');
            $st->execute([(int)$scheme['id']]);
            $editRows = $st->fetchAll();
        } catch (Throwable $ex) { $editRows = []; }
    }
    if (!$editRows) {
        $editRows = [
            ['section' => 'Q1 — Multiple Choice Questions', 'question_label' => 'Q1', 'chapters_text' => '', 'attempt_rule' => '', 'marks' => ''],
            ['section' => 'Q2 — Short Questions', 'question_label' => 'Q2', 'chapters_text' => '', 'attempt_rule' => '', 'marks' => ''],
            ['section' => 'Q3 — Long Questions', 'question_label' => 'Q3', 'chapters_text' => '', 'attempt_rule' => '', 'marks' => ''],
        ];
    }
?>
<h2><?= e($editSubject['class_label']) ?> — <?= e($editSubject['name']) ?> (<?= (int)$editYear ?>)</h2>
<p><a href="pairing-schemes.php">&larr; Saari schemes ki list</a> ·
<a href="../pairing-scheme.php?class_id=<?= (int)$editSubject['class_id'] ?>&amp;subject_id=<?= (int)$editSubject['id'] ?>" target="_blank" rel="noopener">Public page dekho</a></p>

<form method="post" class="card">
<?= csrf_field() ?>
<input type="hidden" name="action" value="save">
<input type="hidden" name="subject_id" value="<?= (int)$editSubject['id'] ?>">
<input type="hidden" name="session_year" value="<?= (int)$editYear ?>">
<div class="grid">
  <label>Total marks<br><input type="number" id="ps-total-marks" name="total_marks" min="0" max="1000" value="<?= e($scheme['total_marks'] ?? '') ?>" placeholder="60"></label>
  <label>Duration<br><input type="text" name="duration" maxlength="60" value="<?= e($scheme['duration'] ?? '') ?>" placeholder="2 hours"></label>
</div>
<h3>Paper structure</h3>
<div class="grid">
  <label>Kitne MCQ hain?<br><input type="number" id="ps-mcq-count" name="mcq_count" min="0" max="1000" value="<?= e($scheme['mcq_count'] ?? '') ?>" placeholder="12"></label>
  <label>MCQ ke total marks<br><input type="number" id="ps-mcq-marks" name="mcq_marks" min="0" max="1000" value="<?= e($scheme['mcq_marks'] ?? '') ?>" placeholder="12"></label>
  <label>Per MCQ marks (auto)<br><input type="text" id="ps-mcq-each" readonly placeholder="—"></label>
</div>
<div class="grid">
  <label>Short questions total kitne?<br><input type="number" id="ps-short-total" name="short_total" min="0" max="1000" value="<?= e($scheme['short_total'] ?? '') ?>" placeholder="24"></label>
  <label>Short kitne attempt karne hain?<br><input type="number" id="ps-short-attempt" name="short_attempt" min="0" max="1000" value="<?= e($scheme['short_attempt'] ?? '') ?>" placeholder="15"></label>
  <label>Short marks each<br><input type="number" id="ps-short-each" name="short_marks_each" min="0" max="100" step="0.5" value="<?= e(isset($scheme['short_marks_each']) ? pairing_marks_label($scheme['short_marks_each']) : '') ?>" placeholder="2"></label>
  <label>Short total marks (auto)<br><input type="text" id="ps-short-marks" readonly placeholder="—"></label>
</div>
<div class="grid">
  <label>Long questions total kitne?<br><input type="number" id="ps-long-total" name="long_total" min="0" max="1000" value="<?= e($scheme['long_total'] ?? '') ?>" placeholder="6"></label>
  <label>Long kitne attempt karne hain?<br><input type="number" id="ps-long-attempt" name="long_attempt" min="0" max="1000" value="<?= e($scheme['long_attempt'] ?? '') ?>" placeholder="3"></label>
  <label>Long marks each<br><input type="number" id="ps-long-each" name="long_marks_each" min="0" max="100" step="0.5" value="<?= e(isset($scheme['long_marks_each']) ? pairing_marks_label($scheme['long_marks_each']) : '') ?>" placeholder="6"></label>
  <label>Long total marks (auto)<br><input type="text" id="ps-long-marks" readonly placeholder="—"></label>
</div>
<div class="alert" id="ps-calc-box">Calculated total: <b id="ps-calc-total">—</b>
<span id="ps-calc-warning" style="color:#B91C1C;font-weight:700"></span></div>
<label>Note (public sheet par dikhega)<br>
<input type="text" name="note" maxlength="500" style="width:100%" value="<?= e($scheme['note'] ?? '') ?>" placeholder="Maslan: Har long question ke 2 parts honge."></label>
<label><input type="checkbox" name="is_active" value="1" <?= (!$scheme || !empty($scheme['is_active'])) ? 'checked' : '' ?>> Active — public page par dikhao</label>

<h3>Rows</h3>
<p>Har sawal/section ki ek row: section, question label, chapters, attempt rule, marks.</p>
<div id="ps-rows">
<?php foreach ($editRows as $row): ?>
  <div class="ps-row">
    <input type="text" name="row_section[]" maxlength="80" placeholder="Section (Q1 — MCQ)" value="<?= e($row['section']) ?>">
    <input type="text" name="row_label[]" maxlength="80" placeholder="Label (Q1)" value="<?= e($row['question_label']) ?>">
    <input type="text" name="row_chapters[]" maxlength="255" placeholder="Chapters (1, 2 and 3)" value="<?= e($row['chapters_text']) ?>">
    <input type="text" name="row_attempt[]" maxlength="160" placeholder="Attempt (5 out of 8)" value="<?= e($row['attempt_rule']) ?>">
    <input type="number" name="row_marks[]" min="0" max="1000" step="0.5" placeholder="Marks" value="<?= e($row['marks'] === '' ? '' : pairing_marks_label($row['marks'])) ?>">
    <button class="btn ghost small btn-delete" type="button" data-ps-remove>Hatao</button>
  </div>
<?php endforeach; ?>
</div>
<p><button class="btn ghost" type="button" id="ps-add-row">+ Row add karo</button></p>

<details>
<summary><b>Paste-rows import</b> (tez data entry)</summary>
<p>Ek line mein ek row, is format mein:<br>
<code>section|label|chapters|attempt|marks</code><br>
Maslan:<br>
<code>Q1 — MCQ|Q1|1 to 9|Attempt all|12</code><br>
<code>Q2 — Short|Q2 (i)|1, 2 and 3|Attempt 5 out of 8|10</code><br>
Ye box bhara ho to Save par upar wali rows ki jagah paste wali rows save hongi.</p>
<textarea name="paste_rows" rows="6" style="width:100%" placeholder="section|label|chapters|attempt|marks"></textarea>
</details>

<p><button class="btn" type="submit">Scheme save karo</button></p>
</form>

<div class="card">
<h3>Kisi doosri scheme se copy karo</h3>
<form method="post" onsubmit="return confirm('Copy karne se is subject ki maujooda scheme overwrite ho jayegi. Theek hai?');">
<?= csrf_field() ?>
<input type="hidden" name="action" value="copy">
<input type="hidden" name="subject_id" value="<?= (int)$editSubject['id'] ?>">
<input type="hidden" name="session_year" value="<?= (int)$editYear ?>">
<select name="source_subject_id" required>
  <option value="">— Source subject chuno (jis ki scheme enter hai) —</option>
  <?php foreach ($subjects as $s): if ((int)$s['id'] === $editSubjectId) continue;
        if (empty($schemesBySubject[(int)$s['id']][$editYear])) continue; ?>
  <option value="<?= (int)$s['id'] ?>"><?= e($s['class_label']) ?> — <?= e($s['name']) ?></option>
  <?php endforeach; ?>
</select>
<button class="btn ghost" type="submit">Copy karo</button>
</form>
<?php if ($scheme): ?>
<form method="post" onsubmit="return confirm('Ye scheme delete ho jayegi aur public page par estimated scheme dikhegi. Theek hai?');" style="margin-top:14px">
<?= csrf_field() ?>
<input type="hidden" name="action" value="delete">
<input type="hidden" name="subject_id" value="<?= (int)$editSubject['id'] ?>">
<input type="hidden" name="session_year" value="<?= (int)$editYear ?>">
<button class="btn ghost" type="submit">Ye scheme delete karo</button>
</form>
<?php endif; ?>
</div>

<script>
(function () {
  var wrap = document.getElementById('ps-rows');
  var addBtn = document.getElementById('ps-add-row');
  if (!wrap || !addBtn) return;
  function bindRemove(row) {
    var btn = row.querySelector('[data-ps-remove]');
    if (btn) btn.addEventListener('click', function () { row.remove(); });
  }
  wrap.querySelectorAll('.ps-row').forEach(bindRemove);
  addBtn.addEventListener('click', function () {
    var rows = wrap.querySelectorAll('.ps-row');
    var clone;
    if (rows.length) {
      clone = rows[rows.length - 1].cloneNode(true);
      clone.querySelectorAll('input').forEach(function (input, i) {
        if (i > 0) input.value = '';
      });
    } else {
      clone = document.createElement('div');
      clone.className = 'ps-row';
      clone.innerHTML = '<input type="text" name="row_section[]" maxlength="80" placeholder="Section">'
        + '<input type="text" name="row_label[]" maxlength="80" placeholder="Label">'
        + '<input type="text" name="row_chapters[]" maxlength="255" placeholder="Chapters">'
        + '<input type="text" name="row_attempt[]" maxlength="160" placeholder="Attempt">'
        + '<input type="number" name="row_marks[]" min="0" max="1000" step="0.5" placeholder="Marks">'
        + '<button class="btn ghost small btn-delete" type="button" data-ps-remove>Hatao</button>';
    }
    wrap.appendChild(clone);
    bindRemove(clone);
    var first = clone.querySelector('input');
    if (first) first.focus();
  });
})();
// Live total calculation: MCQ marks + short attempt*each + long attempt*each
(function () {
  function num(id) { var el = document.getElementById(id); return el ? (parseFloat(el.value) || 0) : 0; }
  function fmt(n) { return (Math.round(n * 10) / 10).toString().replace(/\.0$/, ''); }
  function calc() {
    var mcqCount = num('ps-mcq-count'), mcqMarks = num('ps-mcq-marks');
    var shortAttempt = num('ps-short-attempt'), shortEach = num('ps-short-each');
    var longAttempt = num('ps-long-attempt'), longEach = num('ps-long-each');
    var total = num('ps-total-marks');
    var shortMarks = shortAttempt * shortEach, longMarks = longAttempt * longEach;
    var calculated = mcqMarks + shortMarks + longMarks;
    var each = document.getElementById('ps-mcq-each');
    if (each) each.value = mcqCount > 0 ? fmt(mcqMarks / mcqCount) : '—';
    var sm = document.getElementById('ps-short-marks'); if (sm) sm.value = fmt(shortMarks);
    var lm = document.getElementById('ps-long-marks'); if (lm) lm.value = fmt(longMarks);
    var ct = document.getElementById('ps-calc-total'); if (ct) ct.textContent = fmt(calculated) + ' marks';
    var warn = document.getElementById('ps-calc-warning');
    if (warn) {
      var msgs = [];
      if (total > 0 && calculated > 0 && Math.abs(calculated - total) > 0.01) {
        msgs.push('⚠ Calculated total (' + fmt(calculated) + ') total marks (' + fmt(total) + ') se match nahi karta.');
      }
      if (num('ps-short-total') > 0 && shortAttempt > num('ps-short-total')) msgs.push('⚠ Short attempt total se zyada hai.');
      if (num('ps-long-total') > 0 && longAttempt > num('ps-long-total')) msgs.push('⚠ Long attempt total se zyada hai.');
      warn.textContent = msgs.join(' ');
    }
  }
  ['ps-total-marks','ps-mcq-count','ps-mcq-marks','ps-short-total','ps-short-attempt','ps-short-each',
   'ps-long-total','ps-long-attempt','ps-long-each'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('input', calc);
  });
  calc();
})();
</script>

<?php else: ?>
<table>
<tr><th>Class</th><th>Subject</th><th>Scheme <?= (int)$sessionYear ?></th><th></th></tr>
<?php foreach ($subjects as $s): $sc = $schemesBySubject[(int)$s['id']][$sessionYear] ?? null; ?>
<tr>
  <td><?= e($s['class_label']) ?></td>
  <td><?= e($s['name']) ?></td>
  <td><?php if ($sc): ?>✅ Enter hai<?= !empty($sc['is_active']) ? '' : ' (inactive)' ?><?php else: ?>— Nahi, estimated chal rahi hai<?php endif; ?></td>
  <td><a class="btn small" href="pairing-schemes.php?subject_id=<?= (int)$s['id'] ?>&amp;year=<?= (int)$sessionYear ?>"><?= $sc ? 'Edit' : 'Scheme likho' ?></a></td>
</tr>
<?php endforeach; ?>
<?php if (!$subjects): ?><tr><td colspan="4">Subjects abhi add nahi hue.</td></tr><?php endif; ?>
</table>
<?php endif; ?>

<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
