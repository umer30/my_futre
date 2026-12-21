<?php
require_once __DIR__ . '/../includes/boards.php';
$base = '../'; $pageTitle = 'Admin — Boards';
$user = require_admin('../');
$pdo = db();
$ready = boards_table_ready($pdo);
$boardCol = user_board_column_ready($pdo);

function board_slugify(string $name): string {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
    return $s !== '' ? $s : 'board';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo && $ready) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $code = trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $active = !empty($_POST['is_active']) ? 1 : 0;
    if ($action === 'add' || $action === 'edit') {
        if ($name === '' || mb_strlen($name) > 80) {
            flash('Board ka naam lazmi hai (max 80 characters).');
        } elseif ($action === 'add') {
            try {
                $st = $pdo->prepare('INSERT INTO boards (name, slug, code, sort_order, is_active) VALUES (?,?,?,?,?)');
                $st->execute([$name, board_slugify($name), $code, $sort, $active]);
                flash('Board add ho gaya: ' . $name);
            } catch (Throwable $ex) { flash('Board add nahi hua — ye naam pehle se hai.'); }
        } else {
            $st = $pdo->prepare('SELECT name FROM boards WHERE id = ?');
            $st->execute([$id]);
            $oldName = (string)($st->fetchColumn() ?: '');
            if ($oldName === '') {
                flash('Board nahi mila.');
            } else {
                try {
                    $pdo->beginTransaction();
                    $st = $pdo->prepare('UPDATE boards SET name=?, slug=?, code=?, sort_order=?, is_active=? WHERE id=?');
                    $st->execute([$name, board_slugify($name), $code, $sort, $active, $id]);
                    // Naam badla to past papers bhi naye naam par (link na toote)
                    if ($oldName !== $name) {
                        try {
                            $pdo->prepare('UPDATE past_papers SET board=? WHERE board=?')->execute([$name, $oldName]);
                        } catch (Throwable $ex) { /* past_papers table na ho to sirf board badla */ }
                    }
                    $pdo->commit();
                    flash('Board update ho gaya: ' . $name);
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    flash('Update nahi hua — ye naam kisi aur board ka hai.');
                }
            }
        }
    } elseif ($action === 'delete' && $id > 0) {
        $st = $pdo->prepare('SELECT name FROM boards WHERE id = ?');
        $st->execute([$id]);
        $name = (string)($st->fetchColumn() ?: '');
        $papers = 0; $users = 0;
        if ($name !== '') {
            try {
                $st = $pdo->prepare('SELECT COUNT(*) FROM past_papers WHERE board = ?');
                $st->execute([$name]); $papers = (int)$st->fetchColumn();
            } catch (Throwable $ex) { $papers = 0; }
            if ($boardCol) {
                $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE board_id = ?');
                $st->execute([$id]); $users = (int)$st->fetchColumn();
            }
        }
        if ($name === '') {
            flash('Board nahi mila.');
        } elseif ($papers > 0 || $users > 0) {
            flash('Board delete nahi hua — ' . $papers . ' past paper(s) aur ' . $users
                . ' user(s) is board par hain. Pehle unhein dusre board par karo, ya board ko inactive kar do.');
        } else {
            $pdo->prepare('DELETE FROM boards WHERE id = ?')->execute([$id]);
            flash('Board delete ho gaya: ' . $name);
        }
    }
    redirect('boards.php');
}

$rows = [];
if ($ready) {
    $userCount = $boardCol
        ? '(SELECT COUNT(*) FROM users u WHERE u.board_id = b.id)'
        : '0';
    try {
        $rows = $pdo->query(
            "SELECT b.*,
                    (SELECT COUNT(*) FROM past_papers p WHERE p.board = b.name) AS paper_count,
                    $userCount AS user_count
             FROM boards b ORDER BY b.sort_order, b.name"
        )->fetchAll();
    } catch (Throwable $ex) {
        // past_papers table abhi na bani ho to counts 0, list phir bhi chale
        $rows = $pdo->query('SELECT b.*, 0 AS paper_count, 0 AS user_count FROM boards b ORDER BY b.sort_order, b.name')->fetchAll();
    }
}
$edit = null;
if ($ready && !empty($_GET['edit'])) {
    foreach ($rows as $r) if ((int)$r['id'] === (int)$_GET['edit']) { $edit = $r; break; }
}
include __DIR__ . '/../includes/header.php';
?>
<h1>Boards (<?= count($rows) ?>)</h1>
<p>Punjab ke BISE boards — Past Papers, user profile aur register mein yahi list aati hai.
Board inactive karne se woh select lists se chhup jata hai, puranay papers mehfooz rehte hain.</p>
<?php if (!$ready): ?>
<div class="alert">Boards table abhi nahi bani. phpMyAdmin mein <b>database/update-boards-2026-12-21.sql</b>
import karo — us se 9 boards (Bahawalpur, D.G. Khan, Faisalabad, Gujranwala, Lahore, Multan,
Rawalpindi, Sahiwal, Sargodha) add ho jayenge. Import se pehle site default list par chalti hai.</div>
<?php else: ?>
<h2><?= $edit ? 'Board edit karo' : 'Board add karo' ?></h2>
<form method="post"><?= csrf_field() ?>
<input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
<label>Board naam (maslan Lahore)</label>
<input name="name" required maxlength="80" value="<?= e($edit['name'] ?? '') ?>">
<label>Code (maslan BISE LHR)</label>
<input name="code" maxlength="20" value="<?= e($edit['code'] ?? '') ?>">
<label>Sort order</label>
<input type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? 0) ?>">
<label style="font-weight:normal"><input type="checkbox" name="is_active" value="1" style="width:auto"
  <?= (!$edit || !empty($edit['is_active'])) ? 'checked' : '' ?>> Active (select lists mein dikhe)</label>
<p><button class="btn" type="submit"><?= $edit ? 'Update board' : 'Add board' ?></button>
<?php if ($edit): ?><a class="btn ghost" href="boards.php">Cancel</a><?php endif; ?></p>
</form>

<h2>Saaray boards</h2>
<?php if (!$rows): ?>
<p>Abhi koi board nahi hai. Upar form se add karo, ya SQL file import karo jis se 9 boards aa jayenge.</p>
<?php else: ?>
<table>
<tr><th>#</th><th>Board</th><th>Code</th><th>Past papers</th><th>Users</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= (int)$r['sort_order'] ?></td>
  <td><b><?= e($r['name']) ?> Board</b></td>
  <td><?= e($r['code'] !== '' ? $r['code'] : '—') ?></td>
  <td><?= (int)$r['paper_count'] ?></td>
  <td><?= (int)$r['user_count'] ?></td>
  <td><?= !empty($r['is_active']) ? '<span class="badge free">Active</span>' : '<span class="badge lock">Inactive</span>' ?></td>
  <td style="white-space:nowrap">
    <a class="btn small ghost" href="boards.php?edit=<?= (int)$r['id'] ?>">Edit</a>
    <a class="btn small ghost" href="../past-papers.php?board=<?= e(urlencode((string)$r['name'])) ?>">Papers dekho</a>
    <form method="post" style="display:inline;margin:0" onsubmit="return confirm('Ye board delete kar dein?')"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button class="btn small ghost btn-delete" type="submit">Delete</button></form>
  </td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
