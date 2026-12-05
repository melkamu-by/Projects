<?php
/**
 * Module  : My room
 * Role    : Student
 * Purpose : Show building, room, bed and dates of the current allocation
 * Input   : none
 * Output  : HTML page, printable slip
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('student');
$a = active_allocation($u['id']);
$page_title = 'My Room';
include __DIR__ . '/../includes/header.php';
?>
<h1>My room allocation</h1>
<?php if (!$a): ?>
  <div class="alert alert-info">You do not have a room yet. <a href="apply.php">Submit an application</a>.</div>
<?php else: ?>
  <div class="card form-card wide">
    <dl class="details">
      <dt>Building</dt><dd><?= h($a['building_name']) ?></dd>
      <dt>Room</dt><dd><?= h($a['room_number']) ?> (floor <?= (int)$a['floor'] ?>)</dd>
      <dt>Bed number</dt><dd><?= (int)$a['bed_number'] ?></dd>
      <dt>Status</dt><dd><?= badge($a['status']) ?></dd>
      <dt>Allocated on</dt><dd><?= h(date('d M Y', strtotime($a['allocated_at']))) ?></dd>
      <dt>Check-in date</dt><dd><?= $a['check_in_date'] ? h(date('d M Y', strtotime($a['check_in_date']))) : 'Not yet checked in' ?></dd>
    </dl>
    <p class="muted">Report to the dormitory proctor with your student ID to complete check-in.</p>
    <button class="btn btn-light" onclick="window.print()">Print allocation slip</button>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
