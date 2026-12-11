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
<h1>Assign Questions — <?= e($test['title']) ?></h1>
<p><a href="ready-tests.php">Ready Tests</a> · <?= e($subject['class_label']) ?> — <?= e($subject['name']) ?> ·
<?= e(category_label($test['category'])) ?> · <?= !empty($test['is_free']) ? 'Free' : 'Pro' ?> ·
<a href="../ready-test.php?id=<?= (int)$test['id'] ?>">Paper dekho</a></p>
<p>Assigned sawal hon to paper bilkul isi order mein unhi sawalon se banta hai. Koi sawal assign na ho to paper pattern + chapters se auto-generate hota hai.</p>

<h2>Assigned questions (<?= count($assigned) ?>)</h2>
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
  <td><button class="btn small ghost" type="submit" form="remove-<?= (int)$r['id'] ?>">Remove</button></td>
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

<h2>Add questions (<?= e($subject['name']) ?> ke sawal)</h2>
<form method="get">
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
<p><button class="btn ghost" type="submit">Filter karo</button></p>
</form>

<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="add">
<input type="hidden" name="ready_test_id" value="<?= (int)$test['id'] ?>">
<table><tr><th>Tick</th><th>Type</th><th>Ch</th><th>Question</th><th>Marks</th><th>Status</th></tr>
<?php foreach ($available as $r): $isAssigned = in_array((int)$r['id'], $assignedIds, true); ?>
<tr>
  <td><input type="checkbox" name="question_ids[]" value="<?= (int)$r['id'] ?>" <?= $isAssigned ? 'disabled' : '' ?>></td>
  <td><?= e($r['type']) ?></td><td><?= (int)$r['chapter_number'] ?></td>
  <td><?= e(mb_strimwidth((string)($r['text_en'] ?: $r['text_ur']), 0, 160, '…')) ?></td>
  <td><?= e($r['marks']) ?></td>
  <td><?= $isAssigned ? '<span class="badge free">Assigned</span>' : '' ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php if (!$available): ?><p>Is filter mein koi sawal nahi mila. Admin &gt; Questions / Import se sawal add karo.</p><?php endif; ?>
<p><button class="btn" type="submit">Tick kiye hue sawal assign karo</button></p>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
