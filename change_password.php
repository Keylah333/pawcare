<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cur = $_POST['current'] ?? '';
    $new = $_POST['new'] ?? '';
    $new2 = $_POST['new2'] ?? '';
    if (!password_verify($cur, $me['password'])) $error = 'Current password incorrect.';
    elseif (strlen($new) < 6) $error = 'New password too short.';
    elseif ($new !== $new2) $error = 'New passwords do not match.';
    else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash,$me['id']]);
        flash('success','Password changed.');
        redirect(BASE_URL.'settings.php');
    }
}
include 'includes/header.php';
?>
<h3 class="fw-bold mb-3">Change Password</h3>
<div class="card border-0 shadow-sm"><div class="card-body">
  <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="new2" class="form-control" required></div>
    <button class="btn btn-paw">Update Password</button>
  </form>
</div></div>
<?php include 'includes/footer.php'; ?>