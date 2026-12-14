<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
include 'includes/header.php';
?>
<h3 class="fw-bold mb-3"><i class="bi bi-gear text-pink"></i> Account Settings</h3>
<div class="card border-0 shadow-sm"><div class="card-body">
  <div class="row g-3">
    <div class="col-md-6"><div class="border rounded p-3"><div class="fw-semibold mb-1">Email</div><div class="text-muted small"><?= e($me['email']) ?></div></div></div>
    <div class="col-md-6"><div class="border rounded p-3"><div class="fw-semibold mb-1">Role</div><div class="text-muted small"><?= ucfirst(e($me['role'])) ?></div></div></div>
    <div class="col-md-6"><div class="border rounded p-3"><div class="fw-semibold mb-1">Password</div><a href="change_password.php" class="small">Change Password</a></div></div>
    <div class="col-md-6"><div class="border rounded p-3"><div class="fw-semibold mb-1">Logout</div><a href="logout.php" class="small text-danger">Sign out of PawCare</a></div></div>
  </div>
</div></div>
<?php include 'includes/footer.php'; ?>