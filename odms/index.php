<?php
/**
 * Module  : Home page
 * Role    : Visitor
 * Purpose : Landing page with statistics and the latest notices; logged-in users are sent to their dashboard
 * Input   : none
 * Output  : HTML page or redirect
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/includes/functions.php';
$u = current_user();
if ($u) redirect(dashboard_for($u['role']));
$page_title = 'Welcome';
include __DIR__ . '/includes/header.php';
$stats = db()->query("SELECT (SELECT COUNT(*) FROM buildings) b, (SELECT COUNT(*) FROM rooms) r, (SELECT COUNT(*) FROM beds WHERE is_occupied=0) f")->fetch();
?>
<section class="hero">
  <h1>Apply for your dormitory online</h1>
  <p>Register, submit your application, and follow your room allocation from any computer or phone on campus.</p>
  <div class="hero-actions"><a class="btn" href="<?= BASE_URL ?>/register.php">Create student account</a><a class="btn btn-light" href="<?= BASE_URL ?>/login.php">Login</a></div>
</section>
<div class="grid grid-3">
  <div class="card stat"><span class="num"><?= (int)$stats['b'] ?></span><span>Dormitory buildings</span></div>
  <div class="card stat"><span class="num"><?= (int)$stats['r'] ?></span><span>Rooms</span></div>
  <div class="card stat"><span class="num"><?= (int)$stats['f'] ?></span><span>Free beds right now</span></div>
</div>
<h2>Latest notices</h2>
<?php foreach (latest_notices(3) as $n): ?>
  <article class="card notice"><h3><?= h($n['title']) ?></h3><p><?= nl2br(h($n['body'])) ?></p><small><?= h(date('d M Y', strtotime($n['posted_at']))) ?></small></article>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
