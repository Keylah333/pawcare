<?php
$role = $_SESSION['role'];
function nav_active($file) { return basename($_SERVER['SCRIPT_NAME']) === $file ? 'active' : ''; }
?>
<aside class="sidebar">
  <div class="brand"><i class="bi bi-heart-pulse-fill"></i> PawCare</div>
  <nav>
    <a href="dashboard.php" class="<?= nav_active('dashboard.php') ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    
    <?php if ($role === 'admin'): ?>
      <a href="users.php" class="<?= nav_active('users.php') ?>"><i class="bi bi-people-fill"></i> Manage Users</a>
    <?php endif; ?>

    <a href="pets.php" class="<?= nav_active('pets.php') ?>"><i class="bi bi-github"></i> Pet Directory</a>
    
    <a href="activity.php" class="<?= nav_active('activity.php') ?>"><i class="bi bi-clock-history"></i> Recent Activity</a>
    <a href="notifications.php" class="<?= nav_active('notifications.php') ?>"><i class="bi bi-bell-fill"></i> Notifications</a>
  </nav>
</aside>