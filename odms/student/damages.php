<?php
/**
 * Module  : Damage charges and bank receipts
 * Role    : Student
 * Purpose : See damage charges recorded by the proctor and upload the bank receipt of the payment
 * Input   : bank reference, receipt file
 * Output  : receipt saved (status Receipt Submitted) or an error message
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('student');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['damage_id'] ?? 0); $ref = trim($_POST['bank_reference'] ?? '');
    $q = $pdo->prepare("SELECT * FROM damage_reports WHERE damage_id=? AND student_id=? AND status='Unpaid'"); $q->execute([$id, $u['id']]);
    if (!$q->fetch()) flash('error', 'This charge cannot accept a receipt.');
    elseif ($ref === '' || mb_strlen($ref) > 60) flash('error', 'Enter the bank transaction / receipt number.');
    elseif (empty($_FILES['receipt']['name'])) flash('error', 'Attach a photo or PDF of the bank receipt.');
    else {
        [$ok, $file, $err] = handle_upload('receipt');
        if (!$ok) flash('error', $err);
        else {
            $pdo->prepare("UPDATE damage_reports SET status='Receipt Submitted', bank_reference=?, receipt_path=?, receipt_submitted_at=NOW(), reject_note=NULL WHERE damage_id=?")->execute([$ref, $file, $id]);
            flash('success', 'Receipt sent. The proctor will verify the payment.');
        }
    }
    redirect('student/damages.php');
}
$st = $pdo->prepare("SELECT * FROM damage_reports WHERE student_id=? ORDER BY damage_id DESC"); $st->execute([$u['id']]);
$damages = $st->fetchAll();
$due = outstanding_total($u['id']);
$page_title = 'Damage Charges';
include __DIR__ . '/../includes/header.php';
?>
<h1>Damage charges</h1>
<div class="card"><h3>Outstanding damage charges</h3><p class="big"><?= h(money($due)) ?></p>
  <small><?= $due > 0 ? 'Pay at the bank, then upload the receipt below. You cannot be checked out or submit a new application until all charges are paid.' : 'You have no unpaid charges.' ?></small></div>
<h2>My charges</h2>
<?php if (!$damages): ?><div class="alert alert-info">No damage has been recorded for you.</div><?php endif; ?>
<?php foreach ($damages as $d): ?>
<article class="card">
  <div class="row-between"><h3><?= h($d['item_description']) ?></h3><?= badge($d['status']) ?></div>
  <p><strong><?= h(money($d['amount'])) ?></strong> <small class="muted">&middot; recorded <?= h(date('d M Y', strtotime($d['reported_at']))) ?></small></p>
  <?php if ($d['reject_note']): ?><div class="alert alert-error">Receipt rejected: <?= h($d['reject_note']) ?> Please upload a correct receipt.</div><?php endif; ?>
  <?php if ($d['status'] === 'Unpaid'): ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="damage_id" value="<?= (int)$d['damage_id'] ?>">
    <div class="grid grid-2"><label>Bank transaction / receipt number<input name="bank_reference" required maxlength="60"></label>
    <label>Receipt (PDF / JPG / PNG, max 2 MB)<input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png" required></label></div>
    <button class="btn btn-sm">Send receipt</button></form>
  <?php elseif ($d['status'] === 'Receipt Submitted'): ?><p class="muted">Receipt no. <?= h($d['bank_reference']) ?> is waiting for the proctor.</p>
  <?php else: ?><p class="muted">Paid and verified on <?= h(date('d M Y', strtotime($d['verified_at']))) ?>.</p><?php endif; ?>
</article>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
