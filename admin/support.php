<?php
require_once __DIR__ . '/../includes/support.php';
$base = '../'; $pageTitle = 'Admin — Support';
$user = require_admin('../');
$pdo = db();
$ready = support_tables_ready($pdo);
$error = null;
$threadId = (int)($_GET['id'] ?? 0);
$filter = $_GET['filter'] ?? 'open';
if (!in_array($filter, ['open', 'closed', 'all'], true)) $filter = 'open';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready && $threadId > 0) {
    csrf_check();
    $thread = support_get_thread($pdo, $threadId, $user);
    if (!$thread) { http_response_code(404); exit('Thread nahi mila.'); }
    $action = $_POST['action'] ?? '';
    if ($action === 'send') {
        $err = null;
        $msgId = support_send_message(
            $pdo, $thread, $user,
            is_string($_POST['body'] ?? null) ? $_POST['body'] : '',
            $_FILES['image'] ?? null, $err
        );
        if ($msgId) redirect('support.php?id=' . $threadId . '#chat-end');
        $error = $err;
    } elseif ($action === 'close' || $action === 'reopen') {
        $st = $pdo->prepare('UPDATE support_threads SET status = ? WHERE id = ?');
        $st->execute([$action === 'close' ? 'closed' : 'open', $threadId]);
        flash($action === 'close' ? 'Thread band kar diya.' : 'Thread dobara khol diya.');
        redirect('support.php?id=' . $threadId);
    }
}

include __DIR__ . '/../includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/../includes/footer.php'; exit; }
if (!$ready) { echo support_setup_notice(); include __DIR__ . '/../includes/footer.php'; exit; }
if ($error) echo '<div class="alert err">' . e($error) . '</div>';

if ($threadId > 0) {
    $thread = support_get_thread($pdo, $threadId, $user);
    if (!$thread) { echo '<div class="alert err">Thread nahi mila.</div>'; include __DIR__ . '/../includes/footer.php'; exit; }
    support_mark_read($pdo, $threadId, true);
    $messages = support_messages($pdo, $threadId);
    $lastId = $messages ? (int)end($messages)['id'] : 0;
    ?>
    <p><a href="support.php">&larr; Support inbox</a> · <a href="index.php">Admin home</a></p>
    <h1><?= e($thread['subject']) ?>
      <span class="badge <?= $thread['status'] === 'open' ? 'free' : 'lock' ?>"><?= e(ucfirst($thread['status'])) ?></span>
    </h1>
    <p><?= e($thread['user_name']) ?> · <?= e($thread['user_email']) ?></p>
    <div class="chat-box" id="chat-box">
      <?php foreach ($messages as $m) echo support_bubble_html($m, $user, '../'); ?>
      <div id="chat-end"></div>
    </div>
    <form class="chat-composer" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send">
      <textarea name="body" rows="3" maxlength="4000" placeholder="User ko jawab likho..."></textarea>
      <div class="chat-composer-row">
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
        <button class="btn" type="submit">Reply</button>
      </div>
      <p class="chat-hint">Image optional hai (JPG/PNG/WebP/GIF, max 2 MB).</p>
    </form>
    <form method="post" onsubmit="return confirm('<?= $thread['status'] === 'open' ? 'Thread band karun?' : 'Thread dobara kholun?' ?>')">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $thread['status'] === 'open' ? 'close' : 'reopen' ?>">
      <button class="btn small ghost" type="submit"><?= $thread['status'] === 'open' ? 'Thread band karo' : 'Thread dobara kholo' ?></button>
    </form>
    <script>
    (function () {
      var box = document.getElementById('chat-box');
      var lastId = <?= $lastId ?>;
      function scrollDown() { box.scrollTop = box.scrollHeight; }
      scrollDown();
      function poll() {
        fetch('../support-poll.php?thread=<?= $threadId ?>&after=' + lastId + '&from=admin', { credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (data) {
            if (!data || !data.messages) return;
            data.messages.forEach(function (m) {
              if (m.id <= lastId) return;
              lastId = m.id;
              var end = document.getElementById('chat-end');
              var tmp = document.createElement('div');
              tmp.innerHTML = m.html;
              box.insertBefore(tmp.firstChild, end);
            });
            if (data.messages.length) scrollDown();
          })
          .catch(function () {});
      }
      setInterval(poll, 5000);
    })();
    </script>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// Inbox list
$where = $filter === 'all' ? '' : 'WHERE t.status = ?';
$st = $pdo->prepare(
    "SELECT t.*, u.name AS user_name, u.email AS user_email,
            (SELECT COUNT(*) FROM support_messages m
              WHERE m.thread_id = t.id AND m.is_admin = 0 AND m.is_read = 0) AS unread,
            (SELECT m.body FROM support_messages m
              WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
            (SELECT m.image_path FROM support_messages m
              WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_image
     FROM support_threads t JOIN users u ON u.id = t.user_id
     $where
     ORDER BY COALESCE(t.last_message_at, t.created_at) DESC
     LIMIT 200"
);
$st->execute($filter === 'all' ? [] : [$filter]);
$threads = $st->fetchAll();
?>
<h1>Support inbox</h1>
<p><a href="index.php">Admin home</a></p>
<p>
  <a class="btn small<?= $filter === 'open' ? '' : ' ghost' ?>" href="support.php?filter=open">Open</a>
  <a class="btn small<?= $filter === 'closed' ? '' : ' ghost' ?>" href="support.php?filter=closed">Closed</a>
  <a class="btn small<?= $filter === 'all' ? '' : ' ghost' ?>" href="support.php?filter=all">All</a>
</p>
<?php if ($threads): ?>
<div class="thread-list">
  <?php foreach ($threads as $t): ?>
  <a class="thread-item" href="support.php?id=<?= (int)$t['id'] ?>">
    <span class="thread-main">
      <span class="thread-subject"><?= e($t['subject']) ?></span>
      <span class="thread-preview"><?= e($t['user_name']) ?> · <?= e($t['user_email']) ?> — <?php
        $preview = trim((string)($t['last_body'] ?? ''));
        echo e($preview !== '' ? mb_substr($preview, 0, 80) : (!empty($t['last_image']) ? '[Image]' : ''));
      ?></span>
    </span>
    <span class="thread-side">
      <?php if ((int)$t['unread'] > 0): ?><span class="badge unread"><?= (int)$t['unread'] ?> new</span><?php endif; ?>
      <span class="badge <?= $t['status'] === 'open' ? 'free' : 'lock' ?>"><?= e(ucfirst($t['status'])) ?></span>
      <span class="thread-time"><?= e($t['last_message_at'] ?? $t['created_at']) ?></span>
    </span>
  </a>
  <?php endforeach; ?>
</div>
<?php else: ?>
<p>Is filter mein koi thread nahi hai.</p>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
