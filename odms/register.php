<?php
/**
 * Module  : Student registration
 * Role    : Visitor
 * Purpose : Create a student account
 * Input   : full name, e-mail, student ID, department, year, gender, phone, password
 * Output  : new users and students records, success or error messages
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect(dashboard_for(current_user()['role']));
$errors = [];
$v = ['full_name'=>'','email'=>'','student_code'=>'','department'=>'','academic_year'=>'1','gender'=>'Male','phone'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $v['email'] = strtolower($v['email']);
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['password2'] ?? '';
    if (mb_strlen($v['full_name']) < 3) $errors[] = 'Enter your full name.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($v['student_code'] === '') $errors[] = 'Student ID is required.';
    if ($v['department'] === '') $errors[] = 'Department is required.';
    if (!in_array($v['gender'], ['Male','Female'], true)) $errors[] = 'Choose a gender.';
    $yr = (int)$v['academic_year']; if ($yr < 1 || $yr > 7) $errors[] = 'Academic year must be between 1 and 7.';
    if ($v['phone'] !== '' && !preg_match('/^[0-9+\- ]{9,15}$/', $v['phone'])) $errors[] = 'Phone number is not valid.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = 'Password must be at least 8 characters and contain letters and digits.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $pdo = db();
        $chk = $pdo->prepare("SELECT (SELECT COUNT(*) FROM users WHERE email=?) e, (SELECT COUNT(*) FROM students WHERE student_code=?) c");
        $chk->execute([$v['email'], $v['student_code']]);
        $c = $chk->fetch();
        if ($c['e'] > 0) $errors[] = 'This email is already registered.';
        if ($c['c'] > 0) $errors[] = 'This student ID is already registered.';
    }
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'student')")
                ->execute([$v['full_name'], $v['email'], password_hash($pass, PASSWORD_DEFAULT)]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO students (user_id,student_code,department,academic_year,gender,phone) VALUES (?,?,?,?,?,?)")
                ->execute([$id, $v['student_code'], $v['department'], $yr, $v['gender'], $v['phone'] ?: null]);
            $pdo->commit();
            flash('success', 'Account created. You can log in now.');
            redirect('login.php');
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $errors[] = 'Could not create the account. Try again.'; }
    }
}
$page_title = 'Register';
include __DIR__ . '/includes/header.php';
?>
<div class="card form-card wide">
  <h2>Student registration</h2>
  <?php foreach ($errors as $e): ?><div class="alert alert-error"><?= h($e) ?></div><?php endforeach; ?>
  <form method="post" id="regForm" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-2">
      <label>Full name<input name="full_name" required value="<?= h($v['full_name']) ?>"></label>
      <label>Email<input type="email" name="email" required value="<?= h($v['email']) ?>"></label>
      <label>Student ID<input name="student_code" required placeholder="DMU/0000/15" value="<?= h($v['student_code']) ?>"></label>
      <label>Department<input name="department" required value="<?= h($v['department']) ?>"></label>
      <label>Academic year<input type="number" name="academic_year" min="1" max="7" required value="<?= h($v['academic_year']) ?>"></label>
      <label>Gender<select name="gender"><option <?= $v['gender']==='Male'?'selected':'' ?>>Male</option><option <?= $v['gender']==='Female'?'selected':'' ?>>Female</option></select></label>
      <label>Phone (optional)<input name="phone" value="<?= h($v['phone']) ?>"></label>
      <span></span>
      <label>Password<input type="password" name="password" id="pw" required minlength="8"></label>
      <label>Confirm password<input type="password" name="password2" id="pw2" required></label>
    </div>
    <p class="hint" id="pwHint">Use at least 8 characters with letters and digits.</p>
    <button class="btn" type="submit">Create account</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
