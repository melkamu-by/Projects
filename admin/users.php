<?php
/**
 * Module  : Manage users
 * Role    : Administrator
 * Purpose : Create proctor/admin accounts, enable/disable, reset passwords
 * Input   : name, e-mail, role, password
 * Output  : users records
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $name = trim($_POST['full_name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['proctor','admin'], true) || strlen($pw) < 8) flash('error', 'Fill all fields correctly (password at least 8 characters).');
        else {
            $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email=?"); $c->execute([$email]);
            if ($c->fetchColumn()) flash('error', 'Email already exists.');
            else { $pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)")->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]); flash('success', 'Account created.'); }
        }
    } elseif ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $u['id']) flash('error', 'You cannot disable your own account.');
        else { $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE user_id=?")->execute([$id]); flash('success', 'Account status changed.'); }
    } elseif ($act === 'reset') {
        $id = (int)($_POST['id'] ?? 0); $pw = $_POST['password'] ?? '';
        if (strlen($pw) < 8) flash('error', 'New password must be at least 8 characters.');
        else { $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]); flash('success', 'Password reset.'); }
    }
    redirect('admin/users.php');
}
$rows = $pdo->query("SELECT u.*, s.student_code FROM users u LEFT JOIN students s ON s.user_id=u.user_id ORDER BY FIELD(u.role,'admin','proctor','student'), u.full_name")->fetchAll();
$page_title = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>
<h1>Manage users</h1>
<div class="card form-card wide"><h3>Add proctor or administrator</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="grid grid-2">
    <label>Full name<input name="full_name" required></label><label>Email<input type="email" name="email" required></label>
    <label>Role<select name="role"><option value="proctor">Dormitory proctor</option><option value="admin">Administrator</option></select></label>
    <label>Temporary password<input type="password" name="password" required minlength="8"></label>
  </div><button class="btn" type="submit">Create account</button></form></div>
<input class="search" data-table="userTable" placeholder="Search users...">
<div class="table-wrap"><table class="table" id="userTable"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Student ID</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= h($r['full_name']) ?></td><td><?= h($r['email']) ?></td><td><?= h(ucfirst($r['role'])) ?></td><td><?= h($r['student_code'] ?? '-') ?></td>
<td><?= $r['is_active'] ? '<span class="badge badge-ok">Active</span>' : '<span class="badge badge-bad">Disabled</span>' ?></td>
<td class="actions">
  <form method="post" data-confirm="Change the status of this account?"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>"><button class="btn btn-sm <?= $r['is_active'] ? 'btn-danger' : 'btn-ok' ?>"><?= $r['is_active'] ? 'Disable' : 'Enable' ?></button></form>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$r['user_id'] ?>"><input type="password" name="password" placeholder="New password" minlength="8" required><button class="btn btn-sm btn-light">Reset</button></form>
</td></tr>
<?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
