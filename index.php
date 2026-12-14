<?php
require_once 'includes/auth.php';
if (is_logged_in()) redirect(BASE_URL . 'dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') $error = 'Please enter your email and password.';
    else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['full_name'];
            log_activity($pdo, $user['id'], $user['role'], 'Logged in');
            redirect(BASE_URL . 'dashboard.php');
        } else $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login – PawCare</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-page">
  <div class="auth-split">
    <!-- LEFT: Brand panel -->
    <div class="auth-brand-panel">
      <div class="auth-brand-logo">
        <span class="mark"><i class="bi bi-heart-pulse-fill"></i></span>
        PawCare
      </div>
      <h1>Keep your pets <span class="accent">healthy &amp; happy</span></h1>
      <p class="lead">Track vaccinations, veterinary visits, medications, and upcoming reminders — all in one friendly place for you and your furry family.</p>

      <div class="auth-pet-cards">
        <div class="auth-pet-card active"><span class="emoji">🐶</span><span class="label">Dogs</span></div>
        <div class="auth-pet-card"><span class="emoji">🐱</span><span class="label">Cats</span></div>
        <div class="auth-pet-card"><span class="emoji">🐰</span><span class="label">Small Pets</span></div>
      </div>

      <div class="auth-features">
        <div class="auth-feature"><span class="dot"><i class="bi bi-shield-fill-check"></i></span> Vaccination tracking &amp; reminders</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-clipboard2-pulse-fill"></i></span> Veterinary visit history</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-capsule-pill"></i></span> Medication schedules</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-calendar2-heart-fill"></i></span> Upcoming reminder alerts</div>
      </div>
    </div>

    <!-- RIGHT: Login card -->
    <div class="auth-form-card">
      <span class="welcome-tag">Welcome back</span>
      <h2>Sign in to PawCare</h2>
      <p class="sub">Manage your pets' health records and schedules</p>

      <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>
      <?php if ($f = flash('success')): ?><div class="alert alert-success py-2 small"><?= e($f) ?></div><?php endif; ?>

      <form method="post" autocomplete="on">
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="loginPassword" class="form-control" required>
            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="loginPassword"><i class="bi bi-eye"></i></button>
          </div>
        </div>
        <div class="link-row">
          <a href="forgot_password.php">Forgot password?</a>
          <a href="register.php">Create account</a>
        </div>
        <button class="btn btn-paw w-100"><i class="bi bi-box-arrow-in-right"></i> Sign In</button>
      </form>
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