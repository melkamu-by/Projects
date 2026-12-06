<?php
/**
 * Module  : Application document viewer
 * Role    : Proctor/Admin
 * Purpose : Stream the supporting document after a role check
 * Input   : application id
 * Output  : file or 403/404
 * Uses    : includes/functions.php
 */
// Streams a supporting document only to proctors/admins (uploads are not web-accessible).
require_once __DIR__ . '/../includes/functions.php';
$u = require_login();
if (!in_array($u['role'], ['proctor', 'admin'], true)) { http_response_code(403); exit('Forbidden'); }
$st = db()->prepare("SELECT document_path FROM applications WHERE application_id=?");
$st->execute([(int)($_GET['id'] ?? 0)]);
$file = $st->fetchColumn();
$path = $file ? UPLOAD_DIR . basename($file) : '';
if (!$file || !is_file($path)) { http_response_code(404); exit('Document not found.'); }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
