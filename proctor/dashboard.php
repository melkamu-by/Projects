<?php
/**
 * Module  : Proctor dashboard
 * Role    : Proctor
 * Purpose : Counters for applications, check-ins, maintenance, receipts and free beds
 * Input   : none
 * Output  : HTML summary
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('proctor');
$s = db()->query("SELECT
  (SELECT COUNT(*) FROM applications WHERE status='Pending') pending,
  (SELECT COUNT(*) FROM allocations WHERE status='Allocated') waiting,
  (SELECT COUNT(*) FROM allocations WHERE status='Checked-in') inn,
  (SELECT COUNT(*) FROM maintenance_requests WHERE status<>'Resolved') maint,
  (SELECT COUNT(*) FROM beds WHERE is_occupied=0) freebeds,
  (SELECT COUNT(*) FROM damage_reports WHERE status='Receipt Submitted') rcpt")->fetch();
$page_title = 'Proctor Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1>Proctor dashboard</h1>
<div class="grid grid-3">
  <a class="card stat link" href="applications.php"><span class="num"><?= (int)$s['pending'] ?></span><span>Pending applications</span></a>
  <a class="card stat link" href="allocations.php"><span class="num"><?= (int)$s['waiting'] ?></span><span>Waiting for check-in</span></a>
  <a class="card stat link" href="allocations.php"><span class="num"><?= (int)$s['inn'] ?></span><span>Students checked in</span></a>
  <a class="card stat link" href="maintenance.php"><span class="num"><?= (int)$s['maint'] ?></span><span>Open maintenance</span></a>
  <a class="card stat link" href="damages.php"><span class="num"><?= (int)$s['rcpt'] ?></span><span>Receipts to verify</span></a>
</div>
<p class="muted">Free beds in all buildings: <strong><?= (int)$s['freebeds'] ?></strong></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
