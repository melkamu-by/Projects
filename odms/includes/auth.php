<?php
/**
 * Module  : Session, roles and CSRF
 * Role    : System
 * Purpose : Session start, login/logout, role check, CSRF token, flash messages, output escaping
 * Input   : session data, form token
 * Output  : current user, allowed or denied (403)
 * Uses    : includes/db.php
 */
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/* ---------- small helpers ---------- */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): void { header('Location: ' . BASE_URL . '/' . ltrim($path, '/')); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- CSRF protection ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Invalid or expired form token. Go back, refresh the page and try again.'); }
}

/* ---------- authentication / authorisation ---------- */
function current_user(): ?array { return $_SESSION['user'] ?? null; }

function login_user(array $row): void {
    session_regenerate_id(true);          // prevents session fixation
    $_SESSION['user'] = ['id' => (int)$row['user_id'], 'name' => $row['full_name'], 'email' => $row['email'], 'role' => $row['role']];
}
function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function dashboard_for(string $role): string {
    return ['student' => 'student/dashboard.php', 'proctor' => 'proctor/dashboard.php', 'admin' => 'admin/dashboard.php'][$role] ?? 'index.php';
}
/** Call at the top of every protected page. $role = 'student' | 'proctor' | 'admin' | null (any logged-in user). */
function require_login(?string $role = null): array {
    $u = current_user();
    if (!$u) { flash('error', 'Please log in first.'); redirect('login.php'); }
    if ($role !== null && $u['role'] !== $role) { http_response_code(403); exit('403 - You are not allowed to open this page.'); }
    return $u;
}
