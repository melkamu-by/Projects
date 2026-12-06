<?php
/**
 * Module  : Check-in and check-out
 * Role    : Proctor
 * Purpose : Check students in and out
 * Input   : allocation id
 * Output  : allocation status and dates, bed released
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('proctor');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'checkin') {
        $q = $pdo->prepare("UPDATE allocations SET status='Checked-in', check_in_date=CURDATE() WHERE allocation_id=? AND status='Allocated'");
        $q->execute([$id]); flash($q->rowCount() ? 'success' : 'error', $q->rowCount() ? 'Student checked in.' : 'Could not check in.');
    } elseif ($act === 'checkout') {
        $own = $pdo->prepare("SELECT student_id FROM allocations WHERE allocation_id=?"); $own->execute([$id]);
        $sid = (int)$own->fetchColumn();
        if ($sid && outstanding_damages($sid)) { flash('error', 'This student still has unpaid damage charges. The fine must be paid and verified before check-out.'); redirect('proctor/allocations.php'); }
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare("UPDATE allocations SET status='Checked-out', check_out_date=CURDATE() WHERE allocation_id=? AND status IN ('Allocated','Checked-in')");
            $q->execute([$id]);
            if ($q->rowCount()) {
                $pdo->prepare("UPDATE beds SET is_occupied=0 WHERE bed_id=(SELECT bed_id FROM allocations WHERE allocation_id=?)")->execute([$id]);
                $pdo->commit(); flash('success', 'Student checked out and bed released.');
            } else { $pdo->rollBack(); flash('error', 'Could not check out.'); }
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', 'Error while checking out.'); }
    }
    redirect('proctor/allocations.php');
}
$rows = $pdo->query("SELECT al.*, u.full_name, s.student_code, b.bed_number, r.room_number, bl.name AS building_name
  FROM allocations al JOIN students s ON s.user_id=al.student_id JOIN users u ON u.user_id=s.user_id
  JOIN beds b ON b.bed_id=al.bed_id JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id
  ORDER BY FIELD(al.status,'Allocated','Checked-in','Checked-out'), al.allocation_id DESC")->fetchAll();
$page_title = 'Allocations';
include __DIR__ . '/../includes/header.php';
?>
<h1>Room allocations</h1>
<input class="search" data-table="allocTable" placeholder="Search by name, ID or room...">
<div class="table-wrap"><table class="table" id="allocTable"><thead><tr><th>Student</th><th>ID</th><th>Building</th><th>Room / Bed</th><th>Status</th><th>Check-in</th><th>Check-out</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= h($r['full_name']) ?></td><td><?= h($r['student_code']) ?></td><td><?= h($r['building_name']) ?></td><td><?= h($r['room_number']) ?> / <?= (int)$r['bed_number'] ?></td><td><?= badge($r['status']) ?></td>
<td><?= $r['check_in_date'] ? h($r['check_in_date']) : '-' ?></td><td><?= $r['check_out_date'] ? h($r['check_out_date']) : '-' ?></td>
<td class="actions">
<?php if ($r['status'] === 'Allocated'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['allocation_id'] ?>"><input type="hidden" name="action" value="checkin"><button class="btn btn-sm btn-ok">Check in</button></form><?php endif; ?>
<?php if ($r['status'] !== 'Checked-out'): ?><form method="post" data-confirm="Check this student out and free the bed?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['allocation_id'] ?>"><input type="hidden" name="action" value="checkout"><button class="btn btn-sm btn-danger">Check out</button></form><?php endif; ?>
</td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted">No allocations yet.</td></tr><?php endif; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
