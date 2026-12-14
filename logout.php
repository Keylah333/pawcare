<?php
require_once 'includes/auth.php';
if (is_logged_in()) log_activity($pdo, $_SESSION['user_id'], $_SESSION['role'] ?? '', 'Logged out');
session_destroy(); session_start();
flash('success', 'You have been logged out.');
redirect(BASE_URL . 'index.php');