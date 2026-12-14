<?php
require_once 'includes/auth.php';
if (is_logged_in()) redirect(BASE_URL . 'dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    if ($name === '' || $email === '' || $pass === '') $error = 'Please fill in all required fields.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Invalid email address.';
    elseif (strlen($pass) < 6) $error = 'Password must be at least 6 characters.';
    elseif ($pass !== $pass2) $error = 'Passwords do not match.';
    else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $error = 'Email already registered.';
        else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name,email,password,role,phone) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $email, $hash, 'user', $phone]);
            flash('success', 'Account created! Please sign in.');
            redirect(BASE_URL . 'index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register – PawCare</title>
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
      <h1>Join PawCare and <span class="accent">care for your pets</span></h1>
      <p class="lead">Create your account to manage vaccination records, track medical history, and never miss an important reminder.</p>

      <div class="auth-pet-cards">
        <div class="auth-pet-card"><span class="emoji">🐶</span><span class="label">Dogs</span></div>
        <div class="auth-pet-card active"><span class="emoji">🐱</span><span class="label">Cats</span></div>
        <div class="auth-pet-card"><span class="emoji">🐰</span><span class="label">Small Pets</span></div>
      </div>

      <div class="auth-features">
        <div class="auth-feature"><span class="dot"><i class="bi bi-shield-fill-check"></i></span> Vaccination tracking &amp; reminders</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-clipboard2-pulse-fill"></i></span> Veterinary visit history</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-capsule-pill"></i></span> Medication schedules</div>
        <div class="auth-feature"><span class="dot"><i class="bi bi-calendar2-heart-fill"></i></span> Upcoming reminder alerts</div>
      </div>
    </div>

    <div class="auth-form-card wide">
      <span class="welcome-tag">Get started</span>
      <h2>Create your account</h2>
      <p class="sub">It only takes a minute to start caring for your pet</p>

      <?php if ($error): ?><div class="alert alert-danger py-2 small"><?= e($error) ?></div><?php endif; ?>

      <form method="post">
        <div class="row g-2">
          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Password</label>
            <div class="input-group">
              <input type="password" name="password" id="regPass" class="form-control" required>
              <button type="button" class="btn btn-outline-secondary toggle-password" data-target="regPass"><i class="bi bi-eye"></i></button>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
              <input type="password" name="password2" id="regPass2" class="form-control" required>
              <button type="button" class="btn btn-outline-secondary toggle-password" data-target="regPass2"><i class="bi bi-eye"></i></button>
            </div>
          </div>
        </div>
        <button class="btn btn-paw w-100 mt-3"><i class="bi bi-check-lg"></i> Create Account</button>
      </form>
      <div class="foot-link">Already have an account? <a href="index.php">Sign in</a></div>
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