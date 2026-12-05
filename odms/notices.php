<?php
/**
 * Module  : Notice board
 * Role    : Any logged-in user
 * Purpose : List the notices
 * Input   : none
 * Output  : list of notices
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/includes/functions.php';
require_login();
$page_title = 'Notices';
include __DIR__ . '/includes/header.php';
?>
<h1>Notice board</h1>
<?php $rows = latest_notices(50); if (!$rows) echo '<p class="muted">No notices yet.</p>'; ?>
<?php foreach ($rows as $n): ?>
  <article class="card notice"><h3><?= h($n['title']) ?></h3><p><?= nl2br(h($n['body'])) ?></p>
  <small>Posted <?= h(date('d M Y, H:i', strtotime($n['posted_at']))) ?><?= $n['full_name'] ? ' by ' . h($n['full_name']) : '' ?></small></article>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
