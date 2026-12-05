<?php
/**
 * Module  : Dormitory application
 * Role    : Student
 * Purpose : Submit or cancel a dormitory application
 * Input   : reason, optional document
 * Output  : application record (Pending) or error message
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('student');
$pdo = db();
$alloc = active_allocation($u['id']);
$st = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=? AND status='Pending'"); $st->execute([$u['id']]);
$hasPending = $st->fetchColumn() > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'apply';
    if ($action === 'cancel') {
        $id = (int)($_POST['id'] ?? 0);
        $q = $pdo->prepare("UPDATE applications SET status='Cancelled' WHERE application_id=? AND student_id=? AND status='Pending'");
        $q->execute([$id, $u['id']]);
        flash($q->rowCount() ? 'success' : 'error', $q->rowCount() ? 'Application cancelled.' : 'Application could not be cancelled.');
        redirect('student/apply.php');
    }
    $reason = trim($_POST['reason'] ?? '');
    if (outstanding_damages($u['id'])) flash('error', 'You have unpaid damage charges. Pay them first (see Damage charges page).');
    elseif ($alloc) flash('error', 'You already have a dormitory allocation.');
    elseif ($hasPending) flash('error', 'You already have a pending application.');
    elseif (mb_strlen($reason) < 15) flash('error', 'Please explain your reason in at least 15 characters.');
    else {
        [$ok, $file, $err] = handle_upload('document');
        if (!$ok) flash('error', $err);
        else {
            $pdo->prepare("INSERT INTO applications (student_id, reason, document_path) VALUES (?,?,?)")->execute([$u['id'], $reason, $file]);
            flash('success', 'Application submitted. The proctor will review it soon.');
        }
    }
    redirect('student/apply.php');
}
$st = $pdo->prepare("SELECT * FROM applications WHERE student_id=? ORDER BY application_id DESC"); $st->execute([$u['id']]);
$apps = $st->fetchAll();
$page_title = 'Apply for Dormitory';
include __DIR__ . '/../includes/header.php';
?>
<h1>Apply for a dormitory</h1>
<?php if ($alloc): ?>
  <div class="alert alert-info">You already have a bed in <?= h($alloc['building_name']) ?>, room <?= h($alloc['room_number']) ?>.</div>
<?php elseif ($hasPending): ?>
  <div class="alert alert-info">Your application is pending review. You can cancel it below if needed.</div>
<?php else: ?>
<div class="card form-card wide">
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <label>Why do you need a dormitory?
      <textarea name="reason" rows="4" required minlength="15" placeholder="Example: My family lives far from the campus and I cannot commute daily."></textarea></label>
    <label>Supporting document (optional, PDF / JPG / PNG, max 2 MB)<input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"></label>
    <button class="btn" type="submit">Submit application</button>
  </form>
</div>
<?php endif; ?>
<h2>My applications</h2>
<div class="table-wrap"><table class="table">
<thead><tr><th>#</th><th>Submitted</th><th>Reason</th><th>Status</th><th>Note</th><th></th></tr></thead><tbody>
<?php foreach ($apps as $a): ?>
<tr><td><?= (int)$a['application_id'] ?></td><td><?= h(date('d M Y', strtotime($a['submitted_at']))) ?></td><td><?= h(mb_strimwidth($a['reason'], 0, 70, '...')) ?></td>
<td><?= badge($a['status']) ?></td><td><?= h($a['reject_reason'] ?? '') ?></td>
<td><?php if ($a['status'] === 'Pending'): ?><form method="post" data-confirm="Cancel this application?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$a['application_id'] ?>"><button class="btn btn-sm btn-danger">Cancel</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$apps): ?><tr><td colspan="6" class="muted">No applications yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
