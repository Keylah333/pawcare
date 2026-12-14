<?php
require_once 'includes/auth.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user) {
        $token = bin2hex(random_bytes(24));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $pdo->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE id=?")->execute([$token, $expires, $user['id']]);
        $resetLink = (isset($_SERVER['HTTPS'])?'https':'http') . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'reset_password.php?token=' . $token;
        $msg = 'Reset link generated. Dev link:<br><a href="' . e($resetLink) . '">' . e($resetLink) . '</a>';
    } else $msg = 'If that email exists, a reset link has been generated.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password – PawCare</title>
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
      <h1>Forgot your <span class="accent">password?</span></h1>
      <p class="lead">Don't worry — we'll help you get back to caring for your pets. Enter your email and we'll send a reset link.</p>
      <div class="auth-features">
        <div class="auth-feature"><span class="dot"><i class="bi bi-shield-lock-fill"></i></span> Secure password reset</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-clock-history"></i></span> Link expires in 1 hour</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-envelope-fill"></i></span> Sent to your registered email</div>
      </div>
    </div>
    <div class="auth-form-card">
      <span class="welcome-tag">Account recovery</span>
      <h2>Reset your password</h2>
      <p class="sub">We'll send you a link to reset your password</p>
      <?php if ($msg): ?><div class="alert alert-info py-2 small"><?= $msg ?></div><?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <button class="btn btn-paw w-100"><i class="bi bi-envelope-fill"></i> Send Reset Link</button>
      </form>
      <div class="foot-link"><a href="index.php">← Back to sign in</a></div>
    </div>
  </div>
</div>
</body>
</html>