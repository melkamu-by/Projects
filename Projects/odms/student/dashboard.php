<?php
/**
 * Module  : Student dashboard
 * Role    : Student
 * Purpose : Show application status, room, open maintenance requests, amount due and notices
 * Input   : none
 * Output  : HTML summary
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('student');
$pdo = db();
$alloc = active_allocation($u['id']);
$st = $pdo->prepare("SELECT * FROM applications WHERE student_id=? ORDER BY application_id DESC LIMIT 1"); $st->execute([$u['id']]);
$last = $st->fetch();
$st = $pdo->prepare("SELECT COUNT(*) FROM maintenance_requests WHERE student_id=? AND status<>'Resolved'"); $st->execute([$u['id']]);
$openM = (int)$st->fetchColumn();
$due = outstanding_total($u['id']);
$page_title = 'Student Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1>Welcome, <?= h(explode(' ', $u['name'])[0]) ?></h1>
<div class="grid grid-3">
  <div class="card"><h3>Application</h3>
    <?php if ($last): ?><p><?= badge($last['status']) ?></p><small>Submitted <?= h(date('d M Y', strtotime($last['submitted_at']))) ?></small>
    <?php else: ?><p class="muted">You have not applied yet.</p><a class="btn btn-sm" href="apply.php">Apply now</a><?php endif; ?></div>
  <div class="card"><h3>My room</h3>
    <?php if ($alloc): ?><p><strong><?= h($alloc['building_name']) ?> &middot; Room <?= h($alloc['room_number']) ?></strong><br>Bed <?= (int)$alloc['bed_number'] ?> <?= badge($alloc['status']) ?></p>
    <?php else: ?><p class="muted">No room allocated.</p><?php endif; ?></div>
  <div class="card"><h3>Maintenance</h3><p class="big"><?= $openM ?></p><small>open request(s)</small></div>
</div>
<?php if ($due > 0): ?><div class="alert alert-error">You have unpaid damage charges of <strong><?= h(money($due)) ?></strong>. <a href="damages.php">Pay and upload the receipt</a>.</div><?php endif; ?>
<h2>Latest notices</h2>
<?php foreach (latest_notices(3) as $n): ?>
  <article class="card notice"><h3><?= h($n['title']) ?></h3><p><?= nl2br(h($n['body'])) ?></p><small><?= h(date('d M Y', strtotime($n['posted_at']))) ?></small></article>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
