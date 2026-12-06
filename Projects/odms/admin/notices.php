<?php
/**
 * Module  : Post notices
 * Role    : Administrator
 * Purpose : Publish and delete notices
 * Input   : title, message
 * Output  : notices records
 * Uses    : includes/functions.php
 */
require_once __DIR__ . '/../includes/functions.php';
$u = require_login('admin');
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM notices WHERE notice_id=?")->execute([(int)($_POST['id'] ?? 0)]); flash('success', 'Notice deleted.');
    } else {
        $t = trim($_POST['title'] ?? ''); $b = trim($_POST['body'] ?? '');
        if ($t === '' || mb_strlen($b) < 5) flash('error', 'Title and message are required.');
        else { $pdo->prepare("INSERT INTO notices (title, body, posted_by) VALUES (?,?,?)")->execute([mb_substr($t, 0, 150), $b, $u['id']]); flash('success', 'Notice published.'); }
    }
    redirect('admin/notices.php');
}
$page_title = 'Post Notice';
include __DIR__ . '/../includes/header.php';
?>
<h1>Post a notice</h1>
<div class="card form-card wide"><form method="post"><?= csrf_field() ?>
  <label>Title<input name="title" required maxlength="150"></label>
  <label>Message<textarea name="body" rows="4" required></textarea></label>
  <button class="btn">Publish notice</button></form></div>
<h2>Published notices</h2>
<?php foreach (latest_notices(50) as $n): ?>
<article class="card notice"><div class="row-between"><h3><?= h($n['title']) ?></h3>
<form method="post" data-confirm="Delete this notice?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['notice_id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form></div>
<p><?= nl2br(h($n['body'])) ?></p><small><?= h(date('d M Y, H:i', strtotime($n['posted_at']))) ?></small></article>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
