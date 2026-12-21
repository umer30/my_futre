<?php
require_once __DIR__ . '/includes/institute.php';
require_once __DIR__ . '/includes/referral.php';
require_once __DIR__ . '/includes/google.php';
require_once __DIR__ . '/includes/boards.php';
$base = ''; $pageTitle = 'Sign up';
$pdo = db(); $error = null; $codeErr = null;
$nextUrl = safe_go_pro_next($_POST['next'] ?? ($_GET['next'] ?? ''));
if (!empty($_SESSION['google_error'])) { $error = (string)$_SESSION['google_error']; unset($_SESSION['google_error']); }
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];

// Referral code: link se (?ref=CODE), form se, ya session se (validation
// error ke baad bhi code zinda rahe). Ghalat code signup nahi rokta.
$refCode = referral_normalize_code(is_string($_POST['ref'] ?? null) ? $_POST['ref']
    : (is_string($_GET['ref'] ?? null) ? $_GET['ref'] : (string)($_SESSION['referral_ref'] ?? '')));
if ($refCode !== '') $_SESSION['referral_ref'] = $refCode;
$refReferrer = ($pdo && $refCode !== '') ? referral_user_by_code($pdo, $refCode) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $guard = bot_guard_check('register');
    $ipKeys = rate_limit_keys(null);
    $joinCodeGiven = trim(is_string($_POST['institute_code'] ?? null) ? $_POST['institute_code'] : '') !== '';
    if (!$pdo) { $error = 'Database connect nahi ho raha.'; }
    elseif ($guard['silent']) { $error = 'Account nahi ban saka. Dobara try karo.'; } // honeypot
    elseif (!$guard['ok']) { $error = $guard['error']; }
    elseif (rate_limit_exceeded('register_post', $ipKeys)) { $error = rate_limit_message('register_post'); }
    elseif (rate_limit_exceeded('register_ok', $ipKeys)) { $error = 'Is network se abhi bohat saare accounts ban chuke hain. 1 ghantay baad try karo.'; }
    elseif ($joinCodeGiven && rate_limit_exceeded('join_code_fail', $ipKeys)) { $error = rate_limit_message('join_code_fail'); }
    else {
        rate_limit_hit('register_post', $ipKeys);
        $role = $_POST['role'] ?? 'student';
        if (!in_array($role, ['institute','teacher','student'], true)) $role = 'student';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['password'] ?? '';
        $pass2 = $_POST['password_confirm'] ?? '';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Naam aur sahi email zaroori hai.';
        elseif (strlen($pass) < 8) $error = 'Password kam se kam 8 characters ho.';
        elseif ($pass !== $pass2) $error = 'Password match nahi kar raha.';
        elseif (!empty($_POST['class_id']) && !in_array((int)$_POST['class_id'], array_map(fn($c) => (int)$c['id'], $classes), true)) $error = 'Class sahi select karo.';
        elseif ($joinCodeGiven && !institute_code_precheck($pdo, $_POST['institute_code'], $codeErr)) {
            $error = $codeErr;
            rate_limit_hit('join_code_fail', $ipKeys); // ghalat code guessing bhi limit mein
        }
        else {
            try {
                $boardId = user_board_column_ready($pdo) ? board_valid_id($_POST['board_id'] ?? 0, $pdo) : null;
                $st = $pdo->prepare('INSERT INTO users (role,name,institute_name,contact_person,subject_taught,class_id,city,email,mobile,password_hash,address,phone'
                    . ($boardId !== null || user_board_column_ready($pdo) ? ',board_id' : '')
                    . ') VALUES (?,?,?,?,?,?,?,?,?,?,?,?' . (user_board_column_ready($pdo) ? ',?' : '') . ')');
                $st->execute(array_merge([
                    $role, $name,
                    trim($_POST['institute_name'] ?? '') ?: null,
                    trim($_POST['contact_person'] ?? '') ?: null,
                    trim($_POST['subject_taught'] ?? '') ?: null,
                    !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null,
                    trim($_POST['city'] ?? '') ?: null,
                    $email,
                    trim($_POST['mobile'] ?? '') ?: null,
                    password_hash($pass, PASSWORD_DEFAULT),
                    trim($_POST['address'] ?? '') ?: null,
                    trim($_POST['mobile'] ?? '') ?: null,
                ], user_board_column_ready($pdo) ? [$boardId] : []));
                $newUserId = (int)$pdo->lastInsertId();
                rate_limit_hit('register_ok', $ipKeys);
                referral_ensure_code($pdo, ['id' => $newUserId]);
                $refNote = null;
                if ($refCode !== '') referral_attach($pdo, $newUserId, $refCode, $refNote);
                unset($_SESSION['referral_ref']);
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['user_id'] = $newUserId;
                $joinMsg = '';
                $joinCode = trim(is_string($_POST['institute_code'] ?? null) ? $_POST['institute_code'] : '');
                if ($joinCode !== '') {
                    $joinErr = null;
                    $inst = institute_join_by_code($pdo, ['id' => $newUserId], $joinCode, $joinErr);
                    $joinMsg = $inst
                        ? ' Aap ' . $inst['name'] . ' ke member ban gaye hain — saari classes Pro khul gayin.'
                        : ' Lekin institute join nahi hua: ' . $joinErr;
                }
                flash('Account ban gaya. Welcome!' . $joinMsg . ($refNote ? ' ' . $refNote : ''));
                redirect($nextUrl !== '' ? $nextUrl : 'dashboard.php');
            } catch (PDOException $ex) {
                $error = 'Ye email pehle se registered hai, ya data save nahi hua.';
            }
        }
    }
}
include __DIR__ . '/includes/header.php';
if (!$pdo) echo db_setup_notice();
if ($error) echo '<div class="alert err">' . e($error) . '</div>';
?>
<div class="panel" style="max-width:520px;margin:26px auto">
<h1>Sign up</h1>
<?php if ($refCode !== '' && $refReferrer): ?><div class="alert ok">Referral code <b><?= e($refCode) ?></b> lag gaya hai — jab aap Pro lein ge to dost ko commission milega.</div>
<?php elseif ($refCode !== '' && referral_tables_ready($pdo)): ?><div class="alert">Referral code <b><?= e($refCode) ?></b> sahi nahi hai, woh apply nahi hoga. Account phir bhi ban jayega.</div><?php endif; ?>
<form method="post">
<?= csrf_field() ?>
<input type="hidden" name="ref" value="<?= e($refCode) ?>">
<input type="hidden" name="next" value="<?= e($nextUrl) ?>">
<?= bot_guard_fields('register') ?>
<label for="role">Account type</label>
<select name="role" id="role">
  <option value="institute">Institute</option>
  <option value="teacher">Teacher</option>
  <option value="student" selected>Student / Parent</option>
</select>
<label for="f-name">Your name *</label><input id="f-name" name="name" required value="<?= e($_POST['name'] ?? '') ?>">
<div data-role="institute">
  <label for="f-institute-name">Institute name</label><input id="f-institute-name" name="institute_name" value="<?= e($_POST['institute_name'] ?? '') ?>">
  <label for="f-contact-person">Contact person</label><input id="f-contact-person" name="contact_person" value="<?= e($_POST['contact_person'] ?? '') ?>">
  <label for="f-address">Address (paper par print hoga)</label><input id="f-address" name="address" value="<?= e($_POST['address'] ?? '') ?>">
</div>
<div data-role="teacher">
  <label for="f-subject-taught">Subject taught</label><input id="f-subject-taught" name="subject_taught" value="<?= e($_POST['subject_taught'] ?? '') ?>">
</div>
<div data-role="student">
  <label for="f-class-id">Class</label>
  <select id="f-class-id" name="class_id"><option value="">— select —</option>
  <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['label']) ?></option><?php endforeach; ?>
  </select>
</div>
<label for="f-institute-code">Institute join code (agar academy ne diya hai, warna khaali chhodo)</label><input id="f-institute-code" name="institute_code" maxlength="16" placeholder="Maslan AB3K9XYZ" style="text-transform:uppercase" value="<?= e($_POST['institute_code'] ?? ($_GET['code'] ?? '')) ?>">
<label for="f-city">City</label><input id="f-city" name="city" value="<?= e($_POST['city'] ?? '') ?>">
<label for="f-board">Board (optional)</label>
<select id="f-board" name="board_id">
  <option value="0">— Board select nahi kiya —</option>
  <?php foreach (boards_list($pdo) as $b): ?>
  <option value="<?= (int)$b['id'] ?>" <?= (int)($_POST['board_id'] ?? 0) === (int)$b['id'] && (int)$b['id'] > 0 ? 'selected' : '' ?>><?= e($b['name']) ?> Board</option>
  <?php endforeach; ?>
</select>
<label for="f-email">Email *</label><input id="f-email" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
<label for="f-mobile">Mobile / WhatsApp</label><input id="f-mobile" name="mobile" value="<?= e($_POST['mobile'] ?? '') ?>">
<label for="f-password">Password * (min 8)</label><input id="f-password" type="password" name="password" required>
<label for="f-password-confirm">Confirm password *</label><input id="f-password-confirm" type="password" name="password_confirm" required>
<p><button class="btn" type="submit">Account banao</button></p>
</form>
<?= google_button_html($pdo, 'register') ?>
<p>Pehle se account hai? <a href="login.php">Log in</a></p>
<script>
function syncRole(){var r=document.getElementById('role').value;document.querySelectorAll('[data-role]').forEach(function(d){d.style.display=d.getAttribute('data-role')===r?'block':'none';});}
document.getElementById('role').addEventListener('change',syncRole);syncRole();
</script>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
