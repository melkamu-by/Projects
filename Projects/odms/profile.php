<?php
/**
 * Module  : Profile
 * Role    : Any logged-in user
 * Purpose : Show the profile and change the password
 * Input   : current password, new password twice
 * Output  : updated password hash, message
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/includes/functions.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = $_POST['old'] ?? ''; $new = $_POST['new'] ?? ''; $new2 = $_POST['new2'] ?? '';
    $st = db()->prepare("SELECT password_hash FROM users WHERE user_id=?"); $st->execute([$u['id']]);
    $hash = $st->fetchColumn();
    if (!password_verify($old, $hash)) flash('error', 'Current password is wrong.');
    elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) flash('error', 'New password must be at least 8 characters with letters and digits.');
    elseif ($new !== $new2) flash('error', 'New passwords do not match.');
    else {
        db()->prepare("UPDATE users SET password_hash=? WHERE user_id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        flash('success', 'Password changed.');
    }
    redirect('profile.php');
}
$page_title = 'Profile';
include __DIR__ . '/includes/header.php';
?>
<div class="card form-card">
  <h2>My profile</h2>
  <p><strong><?= h($u['name']) ?></strong><br><span class="muted"><?= h($u['email']) ?> &middot; <?= h(ucfirst($u['role'])) ?></span></p>
  <h3>Change password</h3>
  <form method="post"><?= csrf_field() ?>
    <label>Current password<input type="password" name="old" required></label>
    <label>New password<input type="password" name="new" required minlength="8"></label>
    <label>Confirm new password<input type="password" name="new2" required></label>
    <button class="btn" type="submit">Update password</button>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
