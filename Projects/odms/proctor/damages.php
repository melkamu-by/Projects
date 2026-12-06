<?php
/**
 * Module  : Damage charges
 * Role    : Proctor
 * Purpose : Record damage charges and verify bank receipts
 * Input   : resident, item, amount, decision, note
 * Output  : damage record (Unpaid / Paid / returned to Unpaid)
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('proctor');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'record') {
        $aid = (int)($_POST['allocation_id'] ?? 0); $item = trim($_POST['item'] ?? ''); $amt = (float)($_POST['amount'] ?? 0);
        $q = $pdo->prepare("SELECT student_id FROM allocations WHERE allocation_id=? AND status IN ('Allocated','Checked-in')"); $q->execute([$aid]);
        $sid = $q->fetchColumn();
        if (!$sid) flash('error', 'Choose a resident with an active allocation.');
        elseif ($item === '' || mb_strlen($item) > 250) flash('error', 'Describe the damaged item (max 250 characters).');
        elseif ($amt <= 0 || $amt > 100000) flash('error', 'Enter an amount between 1 and 100,000 ETB.');
        else {
            $pdo->prepare("INSERT INTO damage_reports (allocation_id, student_id, item_description, amount, reported_by) VALUES (?,?,?,?,?)")->execute([$aid, $sid, $item, round($amt, 2), $u['id']]);
            flash('success', 'Damage charge recorded. The student can now pay it at the bank and upload the receipt.');
        }
    } elseif ($act === 'verify') {
        $id = (int)($_POST['id'] ?? 0); $dec = $_POST['decision'] ?? ''; $note = trim($_POST['note'] ?? '');
        if ($dec === 'paid') {
            $q = $pdo->prepare("UPDATE damage_reports SET status='Paid', verified_by=?, verified_at=NOW(), reject_note=NULL WHERE damage_id=? AND status='Receipt Submitted'");
            $q->execute([$u['id'], $id]); flash($q->rowCount() ? 'success' : 'error', $q->rowCount() ? 'Payment verified.' : 'Nothing to verify.');
        } elseif ($dec === 'reject') {
            if ($note === '') flash('error', 'Write why the receipt is rejected.');
            else { $q = $pdo->prepare("UPDATE damage_reports SET status='Unpaid', reject_note=? WHERE damage_id=? AND status='Receipt Submitted'");
                   $q->execute([mb_substr($note, 0, 250), $id]); flash($q->rowCount() ? 'success' : 'error', $q->rowCount() ? 'Receipt rejected; student must upload again.' : 'Nothing to reject.'); }
        }
    }
    redirect('proctor/damages.php');
}
$res = $pdo->query("SELECT al.allocation_id, u.full_name, s.student_code, r.room_number, bl.name AS building_name
  FROM allocations al JOIN students s ON s.user_id=al.student_id JOIN users u ON u.user_id=s.user_id JOIN beds b ON b.bed_id=al.bed_id
  JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id WHERE al.status IN ('Allocated','Checked-in') ORDER BY bl.name, r.room_number, u.full_name")->fetchAll();
$rows = $pdo->query("SELECT d.*, u.full_name, s.student_code FROM damage_reports d JOIN students s ON s.user_id=d.student_id JOIN users u ON u.user_id=s.user_id
  ORDER BY FIELD(d.status,'Receipt Submitted','Unpaid','Paid'), d.damage_id DESC")->fetchAll();
$page_title = 'Damage Charges';
include __DIR__ . '/../includes/header.php';
?>
<h1>Damage charges</h1>
<div class="card form-card wide"><h3>Record damage</h3>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="record">
  <div class="grid grid-3">
    <label>Resident<select name="allocation_id" required><option value="">- choose -</option>
      <?php foreach ($res as $r) echo '<option value="' . (int)$r['allocation_id'] . '">' . h($r['full_name'] . ' (' . $r['student_code'] . ') - ' . $r['building_name'] . ' ' . $r['room_number']) . '</option>'; ?></select></label>
    <label>Damaged item<input name="item" required maxlength="250" placeholder="Broken window glass"></label>
    <label>Amount (ETB)<input type="number" name="amount" step="0.01" min="1" max="100000" required></label>
  </div><button class="btn">Record damage</button></form></div>
<h2>All damage charges</h2>
<input class="search" data-table="dmgTable" placeholder="Search...">
<div class="table-wrap"><table class="table" id="dmgTable"><thead><tr><th>#</th><th>Student</th><th>Item</th><th>Amount</th><th>Status</th><th>Receipt</th><th>Action</th></tr></thead><tbody>
<?php foreach ($rows as $d): ?>
<tr><td><?= (int)$d['damage_id'] ?></td><td><?= h($d['full_name']) ?><br><small><?= h($d['student_code']) ?></small></td><td><?= h($d['item_description']) ?></td><td><?= h(money($d['amount'])) ?></td><td><?= badge($d['status']) ?></td>
<td><?php if ($d['receipt_path']): ?><a target="_blank" href="<?= BASE_URL ?>/proctor/receipt.php?id=<?= (int)$d['damage_id'] ?>">View</a><br><small>Ref: <?= h($d['bank_reference']) ?></small><?php else: ?>-<?php endif; ?></td>
<td><?php if ($d['status'] === 'Receipt Submitted'): ?>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="id" value="<?= (int)$d['damage_id'] ?>"><input type="hidden" name="decision" value="paid"><button class="btn btn-sm btn-ok">Verify paid</button></form>
  <form method="post" class="inline" style="margin-top:6px"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="id" value="<?= (int)$d['damage_id'] ?>"><input type="hidden" name="decision" value="reject"><input name="note" placeholder="Reason" required maxlength="250"><button class="btn btn-sm btn-danger">Reject</button></form>
<?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">No damage charges.</td></tr><?php endif; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
