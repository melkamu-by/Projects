<?php
/**
 * Module  : Administrator dashboard
 * Role    : Administrator
 * Purpose : Counts of users, rooms, pending applications and bed occupancy
 * Input   : none
 * Output  : HTML summary
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('admin');
$s = db()->query("SELECT
  (SELECT COUNT(*) FROM users WHERE role='student') students,
  (SELECT COUNT(*) FROM users WHERE role='proctor') proctors,
  (SELECT COUNT(*) FROM buildings) buildings,
  (SELECT COUNT(*) FROM rooms) rooms,
  (SELECT COUNT(*) FROM beds) beds,
  (SELECT COUNT(*) FROM beds WHERE is_occupied=1) occupied,
  (SELECT COUNT(*) FROM applications WHERE status='Pending') pending")->fetch();
$pct = $s['beds'] ? round($s['occupied'] * 100 / $s['beds']) : 0;
$page_title = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h1>Administrator dashboard</h1>
<div class="grid grid-4">
  <div class="card stat"><span class="num"><?= (int)$s['students'] ?></span><span>Registered students</span></div>
  <div class="card stat"><span class="num"><?= (int)$s['proctors'] ?></span><span>Proctors</span></div>
  <div class="card stat"><span class="num"><?= (int)$s['rooms'] ?></span><span>Rooms in <?= (int)$s['buildings'] ?> buildings</span></div>
  <div class="card stat"><span class="num"><?= (int)$s['pending'] ?></span><span>Pending applications</span></div>
</div>
<div class="card"><h3>Bed occupancy: <?= (int)$s['occupied'] ?> of <?= (int)$s['beds'] ?> (<?= $pct ?>%)</h3>
  <div class="bar"><div class="bar-fill" style="width: <?= $pct ?>%"></div></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
