<?php
/**
 * Module  : Authentication
 * Role    : Visitor
 * Purpose : Check e-mail and password and start a session
 * Input   : e-mail, password
 * Output  : session + redirect to the role dashboard, or an error message
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect(dashboard_for(current_user()['role']));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $st = db()->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $row = $st->fetch();
    if ($row && $row['is_active'] && password_verify($pass, $row['password_hash'])) {
        login_user($row);
        redirect(dashboard_for($row['role']));
    }
    $error = 'Invalid email or password (or the account is disabled).';
}
$page_title = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="card form-card">
  <h2>Login</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autofocus value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn" type="submit">Login</button>
  </form>
  <p class="muted">No account? <a href="<?= BASE_URL ?>/register.php">Register as a student</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
