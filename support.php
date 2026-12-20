<?php
require_once __DIR__ . '/includes/support.php';
$base = ''; $pageTitle = 'Support';
$user = require_login('');
$pdo = db();
$ready = support_tables_ready($pdo);
$error = null;
$threadId = (int)($_GET['id'] ?? 0);

// Admin apni inbox use kare; user page sirf apne threads ke liye hai.
if (($user['role'] ?? '') === 'admin') {
    redirect('admin/support.php' . ($threadId > 0 ? '?id=' . $threadId : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'new_thread') {
        $subject = trim(is_string($_POST['subject'] ?? null) ? $_POST['subject'] : '');
        $body = is_string($_POST['body'] ?? null) ? $_POST['body'] : '';
        if ($subject === '' || mb_strlen($subject) > 190) {
            $error = 'Subject likho (max 190 characters).';
        } else {
            // Spam sanity: ek user ke max 5 open threads.
            $st = $pdo->prepare("SELECT COUNT(*) FROM support_threads WHERE user_id = ? AND status = 'open'");
            $st->execute([(int)$user['id']]);
            if ((int)$st->fetchColumn() >= 5) {
                $error = 'Pehle se 5 open threads hain. Unhi mein message karo ya admin ke band karne ka wait karo.';
            } else {
                $pdo->beginTransaction();
                try {
                    $st = $pdo->prepare('INSERT INTO support_threads (user_id, subject, last_message_at) VALUES (?, ?, NOW())');
                    $st->execute([(int)$user['id'], $subject]);
                    $newId = (int)$pdo->lastInsertId();
                    $thread = support_get_thread($pdo, $newId, $user);
                    $err = null;
                    $msgId = support_send_message($pdo, $thread, $user, $body, $_FILES['image'] ?? null, $err);
                    if (!$msgId) throw new RuntimeException($err ?: 'Message nahi gaya.');
                    $pdo->commit();
                    flash('Support thread ban gaya. Admin jald jawab dega.');
                    redirect('support.php?id=' . $newId);
                } catch (Throwable $ex) {
                    $pdo->rollBack();
                    $error = $ex->getMessage();
                }
            }
        }
    } elseif ($action === 'send' && $threadId > 0) {
        $thread = support_get_thread($pdo, $threadId, $user);
        if (!$thread) { http_response_code(404); exit('Thread nahi mila.'); }
        $err = null;
        $msgId = support_send_message(
            $pdo, $thread, $user,
            is_string($_POST['body'] ?? null) ? $_POST['body'] : '',
            $_FILES['image'] ?? null, $err
        );
        if ($msgId) redirect('support.php?id=' . $threadId . '#chat-end');
        $error = $err;
    }
}

include __DIR__ . '/includes/header.php';
if (!$pdo) { echo db_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if (!$ready) { echo support_setup_notice(); include __DIR__ . '/includes/footer.php'; exit; }
if ($error) echo '<div class="alert err">' . e($error) . '</div>';

if ($threadId > 0) {
    $thread = support_get_thread($pdo, $threadId, $user);
    if (!$thread) { echo '<div class="alert err">Thread nahi mila.</div>'; include __DIR__ . '/includes/footer.php'; exit; }
    support_mark_read($pdo, $threadId, false);
    $messages = support_messages($pdo, $threadId);
    $lastId = $messages ? (int)end($messages)['id'] : 0;
    ?>
    <p><a href="support.php">&larr; Mere support threads</a></p>
    <h1><?= e($thread['subject']) ?>
      <span class="badge <?= $thread['status'] === 'open' ? 'free' : 'lock' ?>"><?= e(ucfirst($thread['status'])) ?></span>
    </h1>
    <div class="chat-box" id="chat-box">
      <?php foreach ($messages as $m) echo support_bubble_html($m, $user, ''); ?>
      <div id="chat-end"></div>
    </div>
    <?php if ($thread['status'] === 'open'): ?>
    <form class="chat-composer" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send">
      <textarea name="body" rows="3" maxlength="4000" placeholder="Apna message likho..."></textarea>
      <div class="chat-composer-row">
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
        <button class="btn" type="submit">Send</button>
      </div>
      <p class="chat-hint">Image optional hai (JPG/PNG/WebP/GIF, max 2 MB). Screenshot lagana ho to yahin attach karo.</p>
    </form>
    <?php else: ?>
    <div class="alert">Ye thread admin ne band kar diya hai. Naya masla ho to <a href="support.php">naya thread banao</a>.</div>
    <?php endif; ?>
    <script>
    (function () {
      var box = document.getElementById('chat-box');
      var lastId = <?= $lastId ?>;
      function scrollDown() { box.scrollTop = box.scrollHeight; }
      scrollDown();
      function poll() {
        fetch('support-poll.php?thread=<?= $threadId ?>&after=' + lastId, { credentials: 'same-origin' })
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
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Thread list + naya thread form
$st = $pdo->prepare(
    "SELECT t.*,
            (SELECT COUNT(*) FROM support_messages m
              WHERE m.thread_id = t.id AND m.is_admin = 1 AND m.is_read = 0) AS unread,
            (SELECT m.body FROM support_messages m
              WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
            (SELECT m.image_path FROM support_messages m
              WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_image
     FROM support_threads t
     WHERE t.user_id = ?
     ORDER BY COALESCE(t.last_message_at, t.created_at) DESC"
);
$st->execute([(int)$user['id']]);
$threads = $st->fetchAll();
?>
<h1>Support</h1>
<p>Koi masla ho — payment, Pro activation, paper ya account — yahan message karo. Admin yahin jawab dega.</p>

<?php if ($threads): ?>
<div class="thread-list">
  <?php foreach ($threads as $t): ?>
  <a class="thread-item" href="support.php?id=<?= (int)$t['id'] ?>">
    <span class="thread-main">
      <span class="thread-subject"><?= e($t['subject']) ?></span>
      <span class="thread-preview"><?php
        $preview = trim((string)($t['last_body'] ?? ''));
        echo e($preview !== '' ? mb_substr($preview, 0, 90) : (!empty($t['last_image']) ? '[Image]' : ''));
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
<p>Abhi koi support thread nahi hai.</p>
<?php endif; ?>

<h2>Naya thread banao</h2>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="new_thread">
  <label for="f-subject">Subject</label>
  <input id="f-subject" name="subject" maxlength="190" required placeholder="Maslan: Payment kar di, Pro activate nahi hua">
  <label for="f-body">Message</label>
  <textarea id="f-body" name="body" rows="4" maxlength="4000" placeholder="Apna masla tafseel se likho..."></textarea>
  <label for="f-image">Screenshot / image (optional, max 2 MB)</label>
  <input id="f-image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
  <p><button class="btn" type="submit">Thread banao</button></p>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
