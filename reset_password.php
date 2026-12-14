<?php
require_once 'includes/auth.php';
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$user = null; $error = '';
if ($token) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE reset_token=? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if (!$user) $error = 'Invalid or expired reset token.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    if (strlen($pass) < 6) $error = 'Password too short.';
    elseif ($pass !== $pass2) $error = 'Passwords do not match.';
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?")->execute([$hash, $user['id']]);
        flash('success', 'Password updated. Please sign in.');
        redirect(BASE_URL . 'index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password – PawCare</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-page">
  <div class="auth-split">
    <div class="auth-brand-panel">
      <div class="auth-brand-logo">
        <span class="mark"><i class="bi bi-heart-pulse-fill"></i></span>
        PawCare
      </div>
      <h1>Set a <span class="accent">new password</span></h1>
      <p class="lead">Choose a strong password to keep your pet's records safe and secure.</p>
      <div class="auth-features">
        <div class="auth-feature"><span class="dot"><i class="bi bi-shield-lock-fill"></i></span> Minimum 6 characters</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-key-fill"></i></span> Hashed securely</div>
      </div>
    </div>
    <div class="auth-form-card">
      <span class="welcome-tag">Password reset</span>
      <h2>Create new password</h2>
      <p class="sub">Enter your new password below</p>
      <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <?php if ($user): ?>
      <form method="post">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <div class="input-group">
            <input type="password" name="password" id="rp1" class="form-control" required>
            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="rp1"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm Password</label>
          <div class="input-group">
            <input type="password" name="password2" id="rp2" class="form-control" required>
            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="rp2"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <button class="btn btn-paw w-100"><i class="bi bi-check-lg"></i> Update Password</button>
      </form>
      <?php endif; ?>
      <div class="foot-link"><a href="index.php">← Back to sign in</a></div>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('.toggle-password').forEach(btn => {
  btn.addEventListener('click', () => {
    const t = document.getElementById(btn.dataset.target);
    const icon = btn.querySelector('i');
    if (t.type === 'password') { t.type = 'text'; icon.className = 'bi bi-eye-slash'; }
    else { t.type = 'password'; icon.className = 'bi bi-eye'; }
  });
});
</script>
</body>
</html>