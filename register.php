<?php
require_once __DIR__ . '/includes/institute.php';
$base = ''; $pageTitle = 'Sign up';
$pdo = db(); $error = null; $codeErr = null;
$classes = $pdo ? $pdo->query('SELECT * FROM classes ORDER BY sort_order')->fetchAll() : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$pdo) { $error = 'Database connect nahi ho raha.'; }
    else {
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
        elseif (trim(is_string($_POST['institute_code'] ?? null) ? $_POST['institute_code'] : '') !== ''
            && !institute_code_precheck($pdo, $_POST['institute_code'], $codeErr)) $error = $codeErr;
        else {
            try {
                $st = $pdo->prepare('INSERT INTO users (role,name,institute_name,contact_person,subject_taught,class_id,city,email,mobile,password_hash,address,phone) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $st->execute([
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
                ]);
                $newUserId = (int)$pdo->lastInsertId();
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
                flash('Account ban gaya. Welcome!' . $joinMsg);
                redirect('dashboard.php');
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
<form method="post">
<?= csrf_field() ?>
<label>Account type</label>
<select name="role" id="role">
  <option value="institute">Institute</option>
  <option value="teacher">Teacher</option>
  <option value="student" selected>Student / Parent</option>
</select>
<label>Your name *</label><input name="name" required value="<?= e($_POST['name'] ?? '') ?>">
<div data-role="institute">
  <label>Institute name</label><input name="institute_name" value="<?= e($_POST['institute_name'] ?? '') ?>">
  <label>Contact person</label><input name="contact_person" value="<?= e($_POST['contact_person'] ?? '') ?>">
  <label>Address (paper par print hoga)</label><input name="address" value="<?= e($_POST['address'] ?? '') ?>">
</div>
<div data-role="teacher">
  <label>Subject taught</label><input name="subject_taught" value="<?= e($_POST['subject_taught'] ?? '') ?>">
</div>
<div data-role="student">
  <label>Class</label>
  <select name="class_id"><option value="">— select —</option>
  <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['label']) ?></option><?php endforeach; ?>
  </select>
</div>
<label>Institute join code (agar academy ne diya hai, warna khaali chhodo)</label><input name="institute_code" maxlength="16" placeholder="Maslan AB3K9XYZ" style="text-transform:uppercase" value="<?= e($_POST['institute_code'] ?? ($_GET['code'] ?? '')) ?>">
<label>City</label><input name="city" value="<?= e($_POST['city'] ?? '') ?>">
<label>Email *</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
<label>Mobile / WhatsApp</label><input name="mobile" value="<?= e($_POST['mobile'] ?? '') ?>">
<label>Password * (min 8)</label><input type="password" name="password" required>
<label>Confirm password *</label><input type="password" name="password_confirm" required>
<p><button class="btn" type="submit">Account banao</button></p>
</form>
<p>Pehle se account hai? <a href="login.php">Log in</a></p>
<script>
function syncRole(){var r=document.getElementById('role').value;document.querySelectorAll('[data-role]').forEach(function(d){d.style.display=d.getAttribute('data-role')===r?'block':'none';});}
document.getElementById('role').addEventListener('change',syncRole);syncRole();
</script>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
