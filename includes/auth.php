<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/functions.php';

function require_login() {
    if (empty($_SESSION['user_id'])) {
        flash('error', 'Please log in to continue.');
        redirect(BASE_URL . 'index.php');
    }
    global $pdo;
    if (isset($pdo)) { try { check_reminders($pdo); } catch (Exception $e) {} }
}

function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        flash('error', 'You do not have permission to access that page.');
        redirect(BASE_URL . 'dashboard.php');
    }
}
function require_any_role($roles = []) {
    require_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        flash('error', 'You do not have permission to access that page.');
        redirect(BASE_URL . 'dashboard.php');
    }
}
function current_user($pdo) {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}
function is_logged_in() { return !empty($_SESSION['user_id']); }
function is_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }
function is_vet() { return ($_SESSION['role'] ?? '') === 'veterinarian'; }
function can_edit_medical() { return is_vet(); }