<?php
// My Ready Schedule (waqax #24, Pro): apni dates wale saved schedules class-wise; har schedule ke saare tests ek PDF.
// Free / guest: "No class yet" + Go Pro. Entitlement server-side: sirf woh classes jin ki active subscription ho.
require_once __DIR__ . '/includes/paper.php';
$base = ''; $pageTitle = 'My Ready Schedule';
$pdo = db(); $user = current_user();

// Apna schedule delete (POST + CSRF, sirf apna).
if ($pdo && $user && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    $st = $pdo->prepare('DELETE FROM schedules WHERE id = ? AND user_id = ?');
    $st->execute([(int)$_POST['delete_id'], (int)$user['id']]);
    $_SESSION['flash'] = $st->rowCount() ? 'Schedule delete ho gaya.' : 'Schedule nahi mila.';
    header('Location: my-schedule.php' . (!empty($_POST['class_id']) ? '?class_id=' . (int)$_POST['class_id'] : ''));
    exit;
}

$classes = [];
if ($pdo) {
    try { $classes = $pdo->query('SELECT id, label FROM classes ORDER BY sort_order')->fetchAll(); }
    catch (Throwable $ex) { $classes = []; }
}
$open = [];
if ($user) foreach ($classes as $c) if (has_active_subscription($user, (int)$c['id'])) $open[] = $c;

$byClass = [];
if ($pdo && $user && $open) {
    $st = $pdo->prepare('SELECT id, class_id, title, start_date, schedule_json, created_at FROM schedules WHERE user_id = ? ORDER BY id DESC');
    $st->execute([(int)$user['id']]);
    foreach ($st->fetchAll() as $s) {
        $rows = json_decode((string)($s['schedule_json'] ?? '[]'), true);
        $rows = is_array($rows) ? $rows : [];
        $subjects = array_unique(array_map(fn($r) => (string)($r['subject'] ?? ''), $rows));
        $last = $rows ? (string)($rows[count($rows) - 1]['date'] ?? '') : '';
        $s['n'] = count($rows); $s['subjects'] = count($subjects); $s['end'] = $last;
        $byClass[(int)$s['class_id']][] = $s;
    }
}
$pickClass = (int)($_GET['class_id'] ?? 0);

function ms_date(string $d): string {
    $t = DateTimeImmutable::createFromFormat('Y-m-d', $d);
    return $t ? $t->format('j M Y') : $d;
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
$tones = ['ms-c1', 'ms-c2', 'ms-c3', 'ms-c4'];
?>
<section class="ms-page">
  <p class="ms-eyebrow">PRO · APNI DATES</p>
  <h1>My Ready Schedule</h1>
  <p class="ms-sub">Apni dates se test schedule banao, class-wise save karo, aur us ke saare tests ek PDF mein nikaalo.</p>

<?php if (!$open): ?>
  <div class="ms-empty">
    <span class="ms-empty-ic" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg></span>
    <h2>No class yet</h2>
    <p>Pro for a class opens its schedules here. Jis class ka Pro lo, us ki saari schedules aur un ke tests ki PDF yahan milegi.</p>
    <div class="ms-empty-act">
      <a class="btn red" href="<?= e(go_pro_url(0)) ?>">Go Pro</a>
      <?php if (!$user): ?><a class="btn ghost" href="login.php">Log in</a><?php else: ?><a class="btn ghost" href="schedule.php">Free schedule generator</a><?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="ms-classes">
  <?php foreach ($open as $i => $c): $cid = (int)$c['id']; $list = $byClass[$cid] ?? []; ?>
    <section class="ms-class <?= e($tones[$i % 4]) ?><?= $pickClass === $cid ? ' ms-picked' : '' ?>" id="ms-class-<?= $cid ?>" aria-labelledby="ms-class-h-<?= $cid ?>">
      <header class="ms-class-head">
        <span class="ms-tile" aria-hidden="true"><?= e(preg_replace('/\D+/', '', (string)$c['label']) ?: mb_substr((string)$c['label'], 0, 2)) ?></span>
        <span class="ms-class-text"><b id="ms-class-h-<?= $cid ?>"><?= e($c['label']) ?></b><small><?= count($list) ?> schedule<?= count($list) === 1 ? '' : 's' ?></small></span>
        <a class="btn small" href="schedule.php?class_id=<?= $cid ?>">+ New schedule</a>
      </header>
      <?php if (!$list): ?>
      <p class="ms-none">Abhi koi schedule nahi. <b>New schedule</b> se start date, subjects aur chhuttiyan do — save yahin aayega.</p>
      <?php else: ?>
      <ul class="ms-list">
        <?php foreach ($list as $s): ?>
        <li class="ms-item">
          <span class="ms-item-text"><b><?= e($s['title']) ?></b>
            <small><?= e(ms_date((string)$s['start_date'])) ?><?= $s['end'] && $s['end'] !== $s['start_date'] ? ' – ' . e(ms_date($s['end'])) : '' ?> · <?= (int)$s['n'] ?> tests · <?= (int)$s['subjects'] ?> subject<?= $s['subjects'] == 1 ? '' : 's' ?></small></span>
          <span class="ms-item-act">
            <a class="btn small ghost" href="schedule.php?id=<?= (int)$s['id'] ?>">Schedule</a>
            <a class="btn small red" href="schedule-pdf.php?id=<?= (int)$s['id'] ?>">Saare tests PDF</a>
            <form method="post" class="ms-del" onsubmit="return confirm('Ye schedule delete karein?')"><?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="class_id" value="<?= $cid ?>">
              <button class="ms-del-btn" type="submit" aria-label="Delete: <?= e($s['title']) ?>" title="Delete"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13"/></svg></button>
            </form>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <?php if (count($open) < count($classes)): ?>
  <p class="ms-more">Doosri class ki schedules ke liye us class ka Pro lo — <a href="<?= e(go_pro_url(0)) ?>"><b>Go Pro</b></a>.</p>
  <?php endif; ?>
<?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
