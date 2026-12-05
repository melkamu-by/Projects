<?php
/**
 * Module  : Review applications
 * Role    : Proctor
 * Purpose : Approve (automatic or chosen bed) or reject applications
 * Input   : application id, bed or auto, rejection reason
 * Output  : allocation + bed occupied + application status, or error message
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('proctor');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'approve') {
        $mode = $_POST['bed_id'] ?? 'auto';
        [$ok, $msg] = approve_and_allocate($id, $mode === 'auto' ? null : (int)$mode, $u['id']);
        flash($ok ? 'success' : 'error', $msg);
    } elseif ($act === 'reject') {
        $why = trim($_POST['reason'] ?? '');
        if ($why === '') flash('error', 'Write the reason for rejection.');
        else {
            $q = $pdo->prepare("UPDATE applications SET status='Rejected', reject_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE application_id=? AND status='Pending'");
            $q->execute([mb_substr($why, 0, 250), $u['id'], $id]);
            flash($q->rowCount() ? 'success' : 'error', $q->rowCount() ? 'Application rejected.' : 'Application already processed.');
        }
    }
    redirect('proctor/applications.php');
}
$rows = $pdo->query("SELECT ap.*, u.full_name, s.student_code, s.department, s.academic_year, s.gender
    FROM applications ap JOIN students s ON s.user_id=ap.student_id JOIN users u ON u.user_id=s.user_id
    WHERE ap.status='Pending' ORDER BY ap.submitted_at ASC")->fetchAll();
$page_title = 'Review Applications';
include __DIR__ . '/../includes/header.php';
?>
<h1>Pending applications</h1>
<?php if (!$rows): ?><div class="alert alert-info">No pending applications.</div><?php endif; ?>
<?php foreach ($rows as $a): $beds = free_beds($a['gender']); ?>
<article class="card">
  <div class="row-between"><h3><?= h($a['full_name']) ?> <small class="muted">(<?= h($a['student_code']) ?>)</small></h3><?= badge($a['status']) ?></div>
  <p class="muted"><?= h($a['department']) ?> &middot; Year <?= (int)$a['academic_year'] ?> &middot; <?= h($a['gender']) ?> &middot; submitted <?= h(date('d M Y H:i', strtotime($a['submitted_at']))) ?></p>
  <p><?= nl2br(h($a['reason'])) ?></p>
  <?php if ($a['document_path']): ?><p><a href="<?= BASE_URL ?>/proctor/document.php?id=<?= (int)$a['application_id'] ?>" target="_blank">View supporting document</a></p><?php endif; ?>
  <div class="grid grid-2">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['application_id'] ?>"><input type="hidden" name="action" value="approve">
      <label>Allocate bed
        <select name="bed_id"><option value="auto">Automatic (first free bed)</option>
        <?php foreach ($beds as $b) echo '<option value="' . (int)$b['bed_id'] . '">' . h($b['building_name'] . ' / ' . $b['room_number'] . ' / bed ' . $b['bed_number']) . '</option>'; ?>
        </select></label>
      <button class="btn btn-ok" type="submit">Approve &amp; allocate</button>
      <?php if (!$beds): ?><small class="muted">No free bed for <?= h($a['gender']) ?> students.</small><?php endif; ?>
    </form>
    <form method="post" data-confirm="Reject this application?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['application_id'] ?>"><input type="hidden" name="action" value="reject">
      <label>Reason for rejection<input name="reason" required maxlength="250"></label>
      <button class="btn btn-danger" type="submit">Reject</button>
    </form>
  </div>
</article>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
