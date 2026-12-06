<?php
/**
 * Module  : Buildings, rooms and beds
 * Role    : Administrator
 * Purpose : Create buildings and rooms (beds are generated), assign proctors, delete empty rooms
 * Input   : building and room data
 * Output  : buildings, rooms, beds records
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        if ($act === 'building') {
            $name = trim($_POST['name'] ?? ''); $g = $_POST['gender_type'] ?? ''; $fl = (int)($_POST['total_floors'] ?? 0);
            if ($name === '' || !in_array($g, ['Male','Female'], true) || $fl < 1 || $fl > 20) flash('error', 'Check the building details.');
            else { $pdo->prepare("INSERT INTO buildings (name, gender_type, total_floors) VALUES (?,?,?)")->execute([$name, $g, $fl]); flash('success', 'Building added.'); }
        } elseif ($act === 'room') {
            $bid = (int)($_POST['building_id'] ?? 0); $no = trim($_POST['room_number'] ?? ''); $fl = (int)($_POST['floor'] ?? 1); $cap = (int)($_POST['capacity'] ?? 0);
            if ($bid < 1 || $no === '' || $cap < 1 || $cap > 12) flash('error', 'Check the room details (capacity 1-12).');
            else {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO rooms (building_id, room_number, floor, capacity) VALUES (?,?,?,?)")->execute([$bid, $no, $fl, $cap]);
                $rid = (int)$pdo->lastInsertId();
                $ins = $pdo->prepare("INSERT INTO beds (room_id, bed_number) VALUES (?,?)");
                for ($i = 1; $i <= $cap; $i++) $ins->execute([$rid, $i]);
                $pdo->commit(); flash('success', "Room $no added with $cap beds.");
            }
        } elseif ($act === 'proctor') {
            $bid = (int)($_POST['building_id'] ?? 0); $pid = (int)($_POST['proctor_id'] ?? 0);
            $pdo->prepare("UPDATE buildings SET proctor_id=? WHERE building_id=?")->execute([$pid ?: null, $bid]); flash('success', 'Proctor assigned.');
        } elseif ($act === 'delroom') {
            $rid = (int)($_POST['room_id'] ?? 0);
            $c = $pdo->prepare("SELECT COUNT(*) FROM beds WHERE room_id=? AND is_occupied=1"); $c->execute([$rid]);
            if ($c->fetchColumn()) flash('error', 'Cannot delete a room that has occupied beds.');
            else { $pdo->prepare("DELETE FROM rooms WHERE room_id=?")->execute([$rid]); flash('success', 'Room deleted.'); }
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e->getCode() == 23000 ? 'That name/number already exists or the item is in use.' : 'Database error.');
    }
    redirect('admin/buildings.php');
}
$blds = $pdo->query("SELECT bl.*, u.full_name AS proctor_name,
  (SELECT COUNT(*) FROM rooms r WHERE r.building_id=bl.building_id) rooms,
  (SELECT COUNT(*) FROM beds b JOIN rooms r ON r.room_id=b.room_id WHERE r.building_id=bl.building_id) beds,
  (SELECT COUNT(*) FROM beds b JOIN rooms r ON r.room_id=b.room_id WHERE r.building_id=bl.building_id AND b.is_occupied=1) occupied
  FROM buildings bl LEFT JOIN users u ON u.user_id=bl.proctor_id ORDER BY bl.name")->fetchAll();
$proctors = $pdo->query("SELECT user_id, full_name FROM users WHERE role='proctor' AND is_active=1 ORDER BY full_name")->fetchAll();
$rooms = $pdo->query("SELECT r.*, bl.name AS building_name, (SELECT COUNT(*) FROM beds b WHERE b.room_id=r.room_id AND b.is_occupied=1) occ
  FROM rooms r JOIN buildings bl ON bl.building_id=r.building_id ORDER BY bl.name, r.room_number")->fetchAll();
$page_title = 'Buildings & Rooms';
include __DIR__ . '/../includes/header.php';
?>
<h1>Buildings and rooms</h1>
<div class="grid grid-2">
  <div class="card"><h3>Add building</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="building">
    <label>Name<input name="name" required placeholder="Block C"></label>
    <label>Gender type<select name="gender_type"><option>Male</option><option>Female</option></select></label>
    <label>Floors<input type="number" name="total_floors" min="1" max="20" value="3" required></label>
    <button class="btn">Add building</button></form></div>
  <div class="card"><h3>Add room (beds are created automatically)</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="room">
    <label>Building<select name="building_id"><?php foreach ($blds as $b) echo '<option value="' . (int)$b['building_id'] . '">' . h($b['name']) . '</option>'; ?></select></label>
    <div class="grid grid-3"><label>Room no.<input name="room_number" required placeholder="A-105"></label><label>Floor<input type="number" name="floor" min="1" value="1"></label><label>Beds<input type="number" name="capacity" min="1" max="12" value="4"></label></div>
    <button class="btn">Add room</button></form></div>
</div>
<h2>Buildings</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Type</th><th>Floors</th><th>Rooms</th><th>Occupancy</th><th>Proctor</th></tr></thead><tbody>
<?php foreach ($blds as $b): ?>
<tr><td><?= h($b['name']) ?></td><td><?= h($b['gender_type']) ?></td><td><?= (int)$b['total_floors'] ?></td><td><?= (int)$b['rooms'] ?></td><td><?= (int)$b['occupied'] ?> / <?= (int)$b['beds'] ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="proctor"><input type="hidden" name="building_id" value="<?= (int)$b['building_id'] ?>">
<select name="proctor_id"><option value="0">- none -</option><?php foreach ($proctors as $p) echo '<option value="' . (int)$p['user_id'] . '"' . ($p['user_id'] == $b['proctor_id'] ? ' selected' : '') . '>' . h($p['full_name']) . '</option>'; ?></select><button class="btn btn-sm">Save</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<h2>Rooms</h2>
<input class="search" data-table="roomTable" placeholder="Search rooms...">
<div class="table-wrap"><table class="table" id="roomTable"><thead><tr><th>Building</th><th>Room</th><th>Floor</th><th>Capacity</th><th>Occupied</th><th></th></tr></thead><tbody>
<?php foreach ($rooms as $r): ?>
<tr><td><?= h($r['building_name']) ?></td><td><?= h($r['room_number']) ?></td><td><?= (int)$r['floor'] ?></td><td><?= (int)$r['capacity'] ?></td><td><?= (int)$r['occ'] ?></td>
<td><form method="post" data-confirm="Delete this room and its beds?"><?= csrf_field() ?><input type="hidden" name="action" value="delroom"><input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
