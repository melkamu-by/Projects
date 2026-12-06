<?php
/**
 * Module  : Maintenance request
 * Role    : Student
 * Purpose : Report a problem in the allocated room and follow its status
 * Input   : category, description
 * Output  : maintenance request record (Open)
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('student');
$pdo = db();
$alloc = active_allocation($u['id']);
$cats = ['Electrical','Plumbing','Furniture','Door/Window','Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $cat = $_POST['category'] ?? ''; $desc = trim($_POST['description'] ?? '');
    if (!$alloc) flash('error', 'You need an allocated room before sending a maintenance request.');
    elseif (!in_array($cat, $cats, true)) flash('error', 'Choose a category.');
    elseif (mb_strlen($desc) < 10) flash('error', 'Describe the problem in at least 10 characters.');
    else {
        $pdo->prepare("INSERT INTO maintenance_requests (student_id, room_id, category, description) VALUES (?,?,?,?)")->execute([$u['id'], $alloc['room_id'], $cat, $desc]);
        flash('success', 'Maintenance request sent.');
    }
    redirect('student/maintenance.php');
}
$st = $pdo->prepare("SELECT m.*, r.room_number FROM maintenance_requests m JOIN rooms r ON r.room_id=m.room_id WHERE m.student_id=? ORDER BY m.request_id DESC");
$st->execute([$u['id']]); $rows = $st->fetchAll();
$page_title = 'Maintenance';
include __DIR__ . '/../includes/header.php';
?>
<h1>Maintenance requests</h1>
<?php if ($alloc): ?>
<div class="card form-card wide"><form method="post"><?= csrf_field() ?>
  <div class="grid grid-2">
    <label>Room<input value="<?= h($alloc['building_name'] . ' - ' . $alloc['room_number']) ?>" disabled></label>
    <label>Category<select name="category"><?php foreach ($cats as $c) echo '<option>' . h($c) . '</option>'; ?></select></label>
  </div>
  <label>Describe the problem<textarea name="description" rows="3" required minlength="10"></textarea></label>
  <button class="btn" type="submit">Send request</button>
</form></div>
<?php else: ?><div class="alert alert-info">Maintenance requests are available after a room is allocated to you.</div><?php endif; ?>
<h2>My requests</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Date</th><th>Room</th><th>Category</th><th>Description</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['request_id'] ?></td><td><?= h(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= h($r['room_number']) ?></td><td><?= h($r['category']) ?></td><td><?= h($r['description']) ?></td><td><?= badge($r['status']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No requests yet.</td></tr><?php endif; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
