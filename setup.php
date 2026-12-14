<?php
require_once 'config/db.php';

$adminPass = password_hash('admin123', PASSWORD_DEFAULT);
$vetPass   = password_hash('pawcare123', PASSWORD_DEFAULT);
$userPass  = password_hash('user123', PASSWORD_DEFAULT);

// Remove existing seed accounts (safe to re-run)
$pdo->exec("DELETE FROM users WHERE email IN ('admin@pawcare.com','pawcare@pawcare.com','user@pawcare.com')");

$stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, phone, address) VALUES (?,?,?,?,?,?)");
$stmt->execute(['System Administrator', 'admin@pawcare.com', $adminPass, 'admin', '09170000001', 'PawCare HQ']);
$stmt->execute(['Pawcare', 'pawcare@pawcare.com', $vetPass, 'veterinarian', '09170000002', 'PawCare Clinic']);
$stmt->execute(['Default Pet Owner', 'user@pawcare.com', $userPass, 'user', '09170000003', 'Manila, Philippines']);

echo "<h2>Setup Complete</h2>";
echo "<p><strong>Admin:</strong> admin@pawcare.com / admin123</p>";
echo "<p><strong>Veterinarian:</strong> pawcare@pawcare.com / pawcare123</p>";
echo "<p><strong>User:</strong> user@pawcare.com / user123</p>";
echo "<p style='color:red'><strong>Delete this file now!</strong></p>";