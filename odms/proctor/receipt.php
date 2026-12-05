<?php
/**
 * Module  : Receipt viewer
 * Role    : Proctor/Admin/Owner
 * Purpose : Stream a bank receipt after a role or ownership check
 * Input   : damage id
 * Output  : file or 403/404
 * Uses    : includes/functions.php
 */
// Streams a bank receipt to proctors/admins or to the student who owns the charge.
require_once __DIR__ . '/../includes/functions.php';
$u = require_login();
$st = db()->prepare("SELECT receipt_path, student_id FROM damage_reports WHERE damage_id=?");
$st->execute([(int)($_GET['id'] ?? 0)]);
$d = $st->fetch();
$allowed = $d && (in_array($u['role'], ['proctor', 'admin'], true) || ($u['role'] === 'student' && (int)$d['student_id'] === $u['id']));
if (!$allowed) { http_response_code(403); exit('Forbidden'); }
$path = $d['receipt_path'] ? UPLOAD_DIR . basename($d['receipt_path']) : '';
if (!$path || !is_file($path)) { http_response_code(404); exit('Receipt not found.'); }
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
