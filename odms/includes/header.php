<?php
/**
 * Module  : Page header
 * Role    : System
 * Purpose : Common layout and role-based navigation
 * Input   : page title
 * Output  : HTML
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/functions.php';
$u = current_user();
$title = $page_title ?? 'Home';
$nav = [];
if ($u) {
    $r = $u['role'];
    if ($r === 'student') $nav = ['student/dashboard.php'=>'Dashboard','student/apply.php'=>'Apply','student/allocation.php'=>'My Room','student/maintenance.php'=>'Maintenance','student/damages.php'=>'Damage charges'];
    if ($r === 'proctor') $nav = ['proctor/dashboard.php'=>'Dashboard','proctor/applications.php'=>'Applications','proctor/allocations.php'=>'Allocations','proctor/damages.php'=>'Damages','proctor/maintenance.php'=>'Maintenance'];
    if ($r === 'admin')   $nav = ['admin/dashboard.php'=>'Dashboard','admin/users.php'=>'Users','admin/buildings.php'=>'Buildings','admin/notices.php'=>'Post Notice','admin/reports.php'=>'Reports'];
    $nav['notices.php'] = 'Notices';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | ODMS</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="icon" href="<?= BASE_URL ?>/assets/img/logo.png">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= BASE_URL ?>/index.php"><img class="logo-img" src="<?= BASE_URL ?>/assets/img/logo.png" alt="ODMS"><span><strong>ODMS</strong><small><?= h(APP_SUB) ?></small></span></a></strong><small><?= h(APP_SUB) ?></small></span></a>
  <button class="nav-toggle" id="navToggle" aria-label="Menu">&#9776;</button>
  <nav id="mainNav">
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= BASE_URL . '/' . $href ?>"><?= h($label) ?></a>
    <?php endforeach; ?>
    <?php if ($u): ?>
      <a href="<?= BASE_URL ?>/profile.php">Profile</a>
      <a class="btn-out" href="<?= BASE_URL ?>/logout.php">Logout (<?= h(explode(' ', $u['name'])[0]) ?>)</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login.php">Login</a>
      <a class="btn-out" href="<?= BASE_URL ?>/register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php foreach (get_flashes() as $f): ?>
  <div class="alert alert-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
<?php endforeach; ?>
