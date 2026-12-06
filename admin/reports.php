<?php
/**
 * Module  : Reports
 * Role    : Administrator
 * Purpose : Occupancy, application, maintenance and damage reports; CSV export
 * Input   : none
 * Output  : report tables, CSV file
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('admin');
$pdo = db();
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query("SELECT u.full_name, s.student_code, s.department, bl.name AS building, r.room_number, b.bed_number, al.status, al.check_in_date, al.check_out_date
      FROM allocations al JOIN students s ON s.user_id=al.student_id JOIN users u ON u.user_id=s.user_id JOIN beds b ON b.bed_id=al.bed_id
      JOIN rooms r ON r.room_id=b.room_id JOIN buildings bl ON bl.building_id=r.building_id ORDER BY bl.name, r.room_number")->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="allocations_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Student','Student ID','Department','Building','Room','Bed','Status','Check-in','Check-out']);
    foreach ($rows as $r) fputcsv($out, array_values($r));
    exit;
}
$occ = $pdo->query("SELECT bl.name, bl.gender_type, COUNT(b.bed_id) beds, COALESCE(SUM(b.is_occupied),0) occupied
  FROM buildings bl LEFT JOIN rooms r ON r.building_id=bl.building_id LEFT JOIN beds b ON b.room_id=r.room_id GROUP BY bl.building_id ORDER BY bl.name")->fetchAll();
$apps  = $pdo->query("SELECT status, COUNT(*) c FROM applications GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$maint = $pdo->query("SELECT status, COUNT(*) c FROM maintenance_requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$dmg = $pdo->query("SELECT status, COUNT(*) c, COALESCE(SUM(amount),0) total FROM damage_reports GROUP BY status")->fetchAll(PDO::FETCH_UNIQUE);
$page_title = 'Reports';
include __DIR__ . '/../includes/header.php';
?>
<div class="row-between"><h1>Reports</h1><div class="no-print"><a class="btn btn-light" href="?export=csv">Export allocations (CSV)</a> <button class="btn" onclick="window.print()">Print</button></div></div>
<h2>Occupancy by building</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>Building</th><th>Type</th><th>Beds</th><th>Occupied</th><th>Free</th><th>Rate</th></tr></thead><tbody>
<?php foreach ($occ as $o): $rate = $o['beds'] ? round($o['occupied'] * 100 / $o['beds']) : 0; ?>
<tr><td><?= h($o['name']) ?></td><td><?= h($o['gender_type']) ?></td><td><?= (int)$o['beds'] ?></td><td><?= (int)$o['occupied'] ?></td><td><?= (int)$o['beds'] - (int)$o['occupied'] ?></td>
<td><div class="bar small"><div class="bar-fill" style="width: <?= $rate ?>%"></div></div> <?= $rate ?>%</td></tr>
<?php endforeach; ?></tbody></table></div>
<div class="grid grid-2">
  <div><h2>Applications by status</h2><div class="table-wrap"><table class="table"><tbody>
    <?php foreach (['Pending','Approved','Rejected','Cancelled'] as $s) echo '<tr><td>' . badge($s) . '</td><td>' . (int)($apps[$s] ?? 0) . '</td></tr>'; ?></tbody></table></div></div>
  <div><h2>Maintenance by status</h2><div class="table-wrap"><table class="table"><tbody>
    <?php foreach (['Open','In Progress','Resolved'] as $s) echo '<tr><td>' . badge($s) . '</td><td>' . (int)($maint[$s] ?? 0) . '</td></tr>'; ?></tbody></table></div></div>
</div>
<div>
  <div><h2>Damage charges</h2><div class="table-wrap"><table class="table"><thead><tr><th>Status</th><th>Count</th><th>Amount</th></tr></thead><tbody>
    <?php foreach (['Unpaid','Receipt Submitted','Paid'] as $s) echo '<tr><td>' . badge($s) . '</td><td>' . (int)($dmg[$s]['c'] ?? 0) . '</td><td>' . h(money($dmg[$s]['total'] ?? 0)) . '</td></tr>'; ?></tbody></table></div></div>
</div>
<p class="muted">Generated on <?= date('d M Y, H:i') ?></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
