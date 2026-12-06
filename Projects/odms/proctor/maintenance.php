<?php
/**
 * Module  : Handle maintenance
 * Role    : Proctor
 * Purpose : Change the status of maintenance requests
 * Input   : request id, new status
 * Output  : updated request
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('proctor');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $status = $_POST['status'] ?? '';
    if (in_array($status, ['Open','In Progress','Resolved'], true)) {
        $pdo->prepare("UPDATE maintenance_requests SET status=?, handled_by=?, updated_at=NOW() WHERE request_id=?")->execute([$status, $u['id'], $id]);
        flash('success', 'Request updated.');
    }
    redirect('proctor/maintenance.php');
}
$rows = $pdo->query("SELECT m.*, u.full_name, r.room_number, bl.name AS building_name FROM maintenance_requests m
  JOIN users u ON u.user_id=m.student_id JOIN rooms r ON r.room_id=m.room_id JOIN buildings bl ON bl.building_id=r.building_id
  ORDER BY FIELD(m.status,'Open','In Progress','Resolved'), m.created_at DESC")->fetchAll();
$page_title = 'Maintenance Requests';
include __DIR__ . '/../includes/header.php';
?>
<h1>Maintenance requests</h1>
<div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Date</th><th>Student</th><th>Location</th><th>Category</th><th>Problem</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= (int)$r['request_id'] ?></td><td><?= h(date('d M', strtotime($r['created_at']))) ?></td><td><?= h($r['full_name']) ?></td><td><?= h($r['building_name'] . ' / ' . $r['room_number']) ?></td><td><?= h($r['category']) ?></td><td><?= h($r['description']) ?></td><td><?= badge($r['status']) ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['request_id'] ?>">
<select name="status"><?php foreach (['Open','In Progress','Resolved'] as $s) echo '<option' . ($s === $r['status'] ? ' selected' : '') . '>' . $s . '</option>'; ?></select><button class="btn btn-sm">Save</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted">No maintenance requests.</td></tr><?php endif; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
