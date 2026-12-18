<?php
require_once __DIR__ . '/../includes/paper.php';
$base = '../'; $pageTitle = 'Admin — Assign Questions';
$user = require_admin('../');
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['ready_test_id'] ?? 0);
$test = null; $subject = null;
if ($pdo && $id) {
    $st = $pdo->prepare('SELECT rt.*, s.class_id FROM ready_tests rt JOIN subjects s ON s.id = rt.subject_id WHERE rt.id = ?');
    $st->execute([$id]); $test = $st->fetch() ?: null;
    if ($test) $subject = fetch_subject($pdo, (int)$test['subject_id']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $test) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $requested = array_map('intval', $_POST['question_ids'] ?? []);
        $added = 0;
        if ($requested) {
            // Validate: questions must belong to this ready test's subject.
            $in = implode(',', array_fill(0, count($requested), '?'));
            $st = $pdo->prepare(
                "SELECT q.id FROM questions q JOIN chapters ch ON ch.id = q.chapter_id
                 WHERE ch.subject_id = ? AND q.id IN ($in)"
            );
            $st->execute(array_merge([(int)$test['subject_id']], $requested));
            $valid = array_map('intval', array_column($st->fetchAll(), 'id'));
            $st = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM ready_test_questions WHERE ready_test_id = ?');
            $st->execute([(int)$test['id']]);
            $next = (int)$st->fetchColumn();
            $ins = $pdo->prepare('INSERT IGNORE INTO ready_test_questions (ready_test_id, question_id, sort_order) VALUES (?, ?, ?)');
            foreach ($requested as $qid) {
                if (!in_array($qid, $valid, true)) continue;
                $next += 10;
                $ins->execute([(int)$test['id'], $qid, $next]);
                $added += $ins->rowCount();
            }
        }
        flash($added . ' sawal assign ho gaye. (Jo pehle se assigned thay ya doosre subject ke thay, woh skip ho gaye.)');
    } elseif ($action === 'remove') {
        $st = $pdo->prepare('DELETE FROM ready_test_questions WHERE ready_test_id = ? AND question_id = ?');
        $st->execute([(int)$test['id'], (int)($_POST['question_id'] ?? 0)]);
        flash('Sawal ready test se hata diya.');
    } elseif ($action === 'move') {
        $qid = (int)($_POST['question_id'] ?? 0);
        $dir = ($_POST['direction'] ?? '') === 'up' ? 'up' : 'down';
        $st = $pdo->prepare('SELECT question_id, sort_order FROM ready_test_questions WHERE ready_test_id = ? ORDER BY sort_order, question_id');
        $st->execute([(int)$test['id']]);
        $rows = $st->fetchAll();
        // Normalise order first so swaps always work even with duplicate sort_order.
        $upd = $pdo->prepare('UPDATE ready_test_questions SET sort_order = ? WHERE ready_test_id = ? AND question_id = ?');
        foreach ($rows as $i => $r) {
            $rows[$i]['sort_order'] = ($i + 1) * 10;
            $upd->execute([$rows[$i]['sort_order'], (int)$test['id'], (int)$r['question_id']]);
        }
        foreach ($rows as $i => $r) {
            if ((int)$r['question_id'] !== $qid) continue;
            $j = $dir === 'up' ? $i - 1 : $i + 1;
            if (isset($rows[$j])) {
                $upd->execute([$rows[$j]['sort_order'], (int)$test['id'], $qid]);
                $upd->execute([$rows[$i]['sort_order'], (int)$test['id'], (int)$rows[$j]['question_id']]);
            }
            break;
        }
        flash('Order update ho gaya.');
    } elseif ($action === 'save_order') {
        $upd = $pdo->prepare('UPDATE ready_test_questions SET sort_order = ? WHERE ready_test_id = ? AND question_id = ?');
        foreach ((array)($_POST['order'] ?? []) as $qid => $ord) {
            $upd->execute([(int)$ord, (int)$test['id'], (int)$qid]);
        }
        flash('Order save ho gaya.');
    }
    redirect('ready-test-questions.php?id=' . (int)$test['id']);
}

include __DIR__ . '/../includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/../includes/footer.php'; exit; }
if (!$test || !$subject) {
    echo '<div class="alert err">Ready test nahi mila. <a href="ready-tests.php">Ready Tests list</a></div>';
    include __DIR__ . '/../includes/footer.php'; exit;
}

$st = $pdo->prepare(
    'SELECT rq.sort_order, q.*, ch.number AS chapter_number
     FROM ready_test_questions rq
     JOIN questions q ON q.id = rq.question_id
     JOIN chapters ch ON ch.id = q.chapter_id
     WHERE rq.ready_test_id = ? ORDER BY rq.sort_order, rq.question_id'
);
$st->execute([(int)$test['id']]);
$assigned = $st->fetchAll();
$assignedIds = array_map(fn($r) => (int)$r['id'], $assigned);
$chapters = fetch_chapters($pdo, (int)$test['subject_id']);

// Available questions with filter/search.
$fChapter = (int)($_GET['chapter_id'] ?? 0);
$fType = in_array($_GET['type'] ?? '', ['mcq','short','long','composition','grammar','translation'], true) ? $_GET['type'] : '';
$fQ = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT q.*, ch.number AS chapter_number FROM questions q JOIN chapters ch ON ch.id = q.chapter_id WHERE ch.subject_id = ? AND q.is_active = 1';
$params = [(int)$test['subject_id']];
if ($fChapter) { $sql .= ' AND q.chapter_id = ?'; $params[] = $fChapter; }
if ($fType !== '') { $sql .= ' AND q.type = ?'; $params[] = $fType; }
if ($fQ !== '') { $sql .= ' AND (q.text_en LIKE ? OR q.text_ur LIKE ?)'; $params[] = '%' . $fQ . '%'; $params[] = '%' . $fQ . '%'; }
$sql .= ' ORDER BY ch.number, q.type, q.id LIMIT 300';
$st = $pdo->prepare($sql);
$st->execute($params);
$available = $st->fetchAll();
?>
<div class="ready-assign-hero">
  <div><p class="admin-eyebrow">PAPER BUILDER</p><h1>Build your test paper</h1>
  <p class="ready-assign-subtitle"><?= e($test['title']) ?> <span>·</span> <?= e($subject['class_label']) ?> — <?= e($subject['name']) ?></p></div>
  <a class="btn ghost" href="ready-tests.php?subject_id=<?= (int)$test['subject_id'] ?>">← Back to ready tests</a>
</div>
<div class="ready-assign-meta">
  <span class="badge"><?= e(category_label($test['category'])) ?></span>
  <span class="badge <?= !empty($test['is_free']) ? 'free' : 'lock' ?>"><?= !empty($test['is_free']) ? 'Free test' : 'Pro test' ?></span>
  <a class="btn small ghost" target="_blank" rel="noopener" href="../ready-test.php?id=<?= (int)$test['id'] ?>">Preview paper ↗</a>
</div>
<div class="ready-assign-stats">
  <div><span>Assigned</span><strong id="assigned-total"><?= count($assigned) ?></strong><small>Questions in paper</small></div>
  <div><span>Available</span><strong><?= count($available) ?></strong><small>Matching this filter</small></div>
  <div><span>Max results</span><strong>300</strong><small>Per search</small></div>
</div>
<p class="ready-assign-help"><strong>How this works:</strong> Tick available questions and assign them. The assigned list controls the paper and its order. If no questions are assigned, the paper is generated automatically from the pattern and selected chapters.</p>

<section class="ready-assign-panel">
<div class="ready-assign-section-head"><div><h2>1. Questions in this paper</h2><p>Use ↑ ↓ to change order. Remove a question to take it out of this paper.</p></div><span class="ready-assign-count"><?= count($assigned) ?> assigned</span></div>
<?php if (!$assigned): ?><p>Abhi koi sawal assign nahi hai — paper auto-generate ho raha hai. Neeche se sawal tick karke assign karo.</p>
<?php else: ?>
<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="save_order">
<input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<table><tr><th>Order</th><th>Type</th><th>Ch</th><th>Question</th><th>Marks</th><th>Move</th><th></th></tr>
<?php foreach ($assigned as $r): ?>
<tr>
  <td><input type="number" name="order[<?= (int)$r['id'] ?>]" value="<?= (int)$r['sort_order'] ?>" style="width:80px"></td>
  <td><?= e($r['type']) ?></td><td><?= (int)$r['chapter_number'] ?></td>
  <td><?= e(mb_strimwidth((string)($r['text_en'] ?: $r['text_ur']), 0, 140, '…')) ?></td>
  <td><?= e($r['marks']) ?></td>
  <td>
    <button class="btn small ghost" type="submit" form="move-<?= (int)$r['id'] ?>-up">↑</button>
    <button class="btn small ghost" type="submit" form="move-<?= (int)$r['id'] ?>-down">↓</button>
  </td>
  <td><button class="btn small ghost btn-delete" type="submit" form="remove-<?= (int)$r['id'] ?>">Remove</button></td>
</tr>
<?php endforeach; ?>
</table>
<p><button class="btn" type="submit">Order save karo</button></p>
</form>
<?php foreach ($assigned as $r): ?>
<form id="move-<?= (int)$r['id'] ?>-up" method="post" style="display:none"><?= csrf_field() ?>
<input type="hidden" name="action" value="move"><input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<input type="hidden" name="question_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="direction" value="up"></form>
<form id="move-<?= (int)$r['id'] ?>-down" method="post" style="display:none"><?= csrf_field() ?>
<input type="hidden" name="action" value="move"><input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<input type="hidden" name="question_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="direction" value="down"></form>
<form id="remove-<?= (int)$r['id'] ?>" method="post" style="display:none"><?= csrf_field() ?>
<input type="hidden" name="action" value="remove"><input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<input type="hidden" name="question_id" value="<?= (int)$r['id'] ?>"></form>
<?php endforeach; ?>
<?php endif; ?>
</section>

<section class="ready-assign-panel ready-available-panel">
<div class="ready-assign-section-head"><div><h2>2. Add questions</h2><p>Only active questions from <?= e($subject['name']) ?> are listed. Already-assigned questions cannot be selected again.</p></div><span class="ready-assign-count"><?= count($available) ?> found</span></div>
<form method="get" class="ready-question-filters">
<input type="hidden" name="id" value="<?= (int)$test['id'] ?>">
<div class="grid">
  <div><label>Chapter</label><select name="chapter_id"><option value="0">— Sab chapters —</option>
    <?php foreach ($chapters as $ch): ?>
    <option value="<?= (int)$ch['id'] ?>" <?= $fChapter === (int)$ch['id'] ? 'selected' : '' ?>>Ch <?= (int)$ch['number'] ?>: <?= e($ch['title_en']) ?></option>
    <?php endforeach; ?></select></div>
  <div><label>Type</label><select name="type"><option value="">— Sab types —</option>
    <?php foreach (['mcq','short','long','composition','grammar','translation'] as $t): ?>
    <option value="<?= e($t) ?>" <?= $fType === $t ? 'selected' : '' ?>><?= e($t) ?></option>
    <?php endforeach; ?></select></div>
  <div><label>Search text</label><input name="q" value="<?= e($fQ) ?>" placeholder="sawal ka koi lafz"></div>
</div>
<p class="ready-filter-actions"><button class="btn ghost" type="submit">Apply filters</button> <a class="btn ghost" href="ready-test-questions.php?id=<?= (int)$test['id'] ?>">Clear filters</a></p>
</form>

<form method="post" id="assign-questions-form"><?= csrf_field() ?>
<input type="hidden" name="action" value="add">
<input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<div class="ready-select-toolbar"><label><input type="checkbox" id="select-visible-questions"> Select all available questions</label><span><strong id="selected-question-count">0</strong> selected</span></div>
<div class="ready-question-table-wrap"><table id="available-questions-table"><thead><tr><th>Tick</th><th>Type</th><th>Ch</th><th>Question</th><th>Marks</th><th>Status</th></tr></thead><tbody>
<?php foreach ($available as $r): $isAssigned = in_array((int)$r['id'], $assignedIds, true); ?>
<tr data-question-row data-question-type="<?= e($r['type']) ?>" data-question-text="<?= e(mb_strtolower((string)($r['text_en'] ?: $r['text_ur']))) ?>">
  <td><input type="checkbox" name="question_ids[]" value="<?= (int)$r['id'] ?>" <?= $isAssigned ? 'disabled' : '' ?>></td>
  <td><?= e($r['type']) ?></td><td><?= (int)$r['chapter_number'] ?></td>
  <td><?= e(mb_strimwidth((string)($r['text_en'] ?: $r['text_ur']), 0, 160, '…')) ?></td>
  <td><?= e($r['marks']) ?></td>
  <td><?= $isAssigned ? '<span class="badge free">Assigned</span>' : '' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$available): ?><div class="ready-empty-state"><strong>No questions found</strong><p>Try clearing filters, or add/import questions from Admin → Questions.</p></div><?php endif; ?>
<div class="ready-assign-submitbar"><span id="assign-submit-hint">Select one or more questions to continue.</span><button class="btn" id="assign-selected-button" type="submit" disabled>Assign selected questions →</button></div>
</form>
</section>
<style>
.ready-assign-hero{display:flex;align-items:center;justify-content:space-between;gap:20px;margin:8px 0 18px;padding:24px;border-radius:18px;background:linear-gradient(120deg,#152d4d,#245b76);color:#fff}
.ready-assign-hero h1{margin:0;color:#fff}.ready-assign-hero .admin-eyebrow{margin:0 0 7px;font-size:11px;letter-spacing:1.7px;opacity:.75}.ready-assign-subtitle{margin:8px 0 0;color:#e0edf5}.ready-assign-subtitle span{padding:0 6px;opacity:.7}
.ready-assign-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 18px}.ready-assign-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}.ready-assign-stats>div{padding:16px;border:1px solid #e2e8f0;border-radius:13px;background:#fff;display:flex;flex-direction:column;gap:4px}.ready-assign-stats span,.ready-assign-stats small{font-size:12px;color:#64748b}.ready-assign-stats strong{font-size:27px;line-height:1.2;color:#163b5c}.ready-assign-help{padding:14px 16px;border:1px solid #cfe3f1;border-radius:8px;background:#eff7fc;color:#29475e}
.ready-assign-panel{margin:22px 0;padding:20px;border:1px solid var(--line);border-radius:16px;background:var(--card);box-shadow:0 5px 18px rgba(15,23,42,.035)}.ready-assign-section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}.ready-assign-section-head h2{margin:0}.ready-assign-section-head p{margin:5px 0 0;color:#64748b;font-size:13px}.ready-assign-count{white-space:nowrap;border-radius:999px;background:#eaf3fa;padding:7px 11px;color:#245b76;font-weight:700;font-size:12px}
.ready-question-filters .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.ready-filter-actions{display:flex;gap:8px;flex-wrap:wrap}.ready-select-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;margin:10px 0;background:#f5f8fb;border:1px solid #e2e8f0;border-radius:10px}.ready-select-toolbar label{display:flex;align-items:center;gap:8px;font-weight:600}.ready-question-table-wrap{overflow:auto;max-height:560px;border:1px solid #e2e8f0;border-radius:10px}.ready-question-table-wrap table{width:100%;margin:0}.ready-question-table-wrap thead{position:sticky;top:0;z-index:1}.ready-question-table-wrap td:nth-child(4){min-width:260px}.ready-question-table-wrap tr[data-question-row][hidden]{display:none}.ready-assign-submitbar{position:sticky;bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;padding:13px 15px;border:1px solid #dbe5ee;border-radius:12px;background:rgba(255,255,255,.96);box-shadow:0 8px 24px rgba(15,23,42,.1);z-index:2}.ready-assign-submitbar span{font-size:13px;color:#64748b}.ready-assign-submitbar button:disabled{opacity:.45;cursor:not-allowed}.ready-empty-state{padding:22px;text-align:center;background:#f8fafc;border-radius:10px;color:#64748b}.ready-empty-state strong{color:#334155}
@media(max-width:760px){.ready-assign-hero{align-items:flex-start;flex-direction:column;padding:18px}.ready-assign-stats{grid-template-columns:1fr}.ready-assign-panel{padding:13px}.ready-assign-section-head{align-items:flex-start;flex-direction:column}.ready-question-filters .grid{grid-template-columns:1fr}.ready-assign-submitbar{align-items:stretch;flex-direction:column}.ready-assign-submitbar button{width:100%}}

/* Dark mode: is page ke light boxes */
html[data-theme=dark] .ready-assign-stats>div,html[data-theme=dark] .ready-assign-submitbar{background:var(--card);border-color:var(--line)}
html[data-theme=dark] .ready-assign-stats span,html[data-theme=dark] .ready-assign-stats small,html[data-theme=dark] .ready-assign-section-head p,html[data-theme=dark] .ready-assign-submitbar span,html[data-theme=dark] .ready-empty-state{color:var(--muted)}
html[data-theme=dark] .ready-assign-stats strong,html[data-theme=dark] .ready-assign-count{color:#7DB8FF}
html[data-theme=dark] .ready-assign-count{background:var(--pale)}
html[data-theme=dark] .ready-assign-help{background:#10263F;border-color:var(--line);color:#C7D5E8}
html[data-theme=dark] .ready-select-toolbar,html[data-theme=dark] .ready-empty-state{background:#0A1830;border-color:var(--line)}
html[data-theme=dark] .ready-question-table-wrap{border-color:var(--line)}
html[data-theme=dark] .ready-empty-state strong{color:#fff}
</style>
<script>
(function(){
 const form=document.getElementById('assign-questions-form');
 if(!form)return;
 const boxes=[...form.querySelectorAll('input[name="question_ids[]"]:not(:disabled)')];
 const master=document.getElementById('select-visible-questions');
 const count=document.getElementById('selected-question-count');
 const submit=document.getElementById('assign-selected-button');
 const hint=document.getElementById('assign-submit-hint');
 function update(){
   const selected=boxes.filter(b=>b.checked);
   count.textContent=selected.length;
   submit.disabled=selected.length===0;
   hint.textContent=selected.length ? selected.length+' question(s) ready to assign.' : 'Select one or more questions to continue.';
   if(master){const visible=boxes.filter(b=>!b.closest('tr').hidden);master.checked=visible.length>0&&visible.every(b=>b.checked);master.indeterminate=visible.some(b=>b.checked)&&!master.checked;}
 }
 boxes.forEach(b=>b.addEventListener('change',update));
 if(master)master.addEventListener('change',()=>{boxes.forEach(b=>{if(!b.closest('tr').hidden)b.checked=master.checked;});update();});
 const filterForm=document.querySelector('.ready-question-filters');
 if(filterForm){
   const type=filterForm.querySelector('[name="type"]');
   const search=filterForm.querySelector('[name="q"]');
   const rows=[...document.querySelectorAll('[data-question-row]')];
   function localFilter(){
     const q=(search?.value||'').trim().toLocaleLowerCase();
     rows.forEach(row=>{row.hidden=(type?.value&&row.dataset.questionType!==type.value)|| (q&&!row.dataset.questionText.includes(q));});
     update();
   }
   type?.addEventListener('change',localFilter);
   search?.addEventListener('input',localFilter);
 }
 update();
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
