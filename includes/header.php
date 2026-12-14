<?php
if (!isset($pdo)) require_once __DIR__ . '/../config/db.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$me = is_logged_in() ? current_user($pdo) : null;
$unreadCount = 0; $notifs = [];
if ($me) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$me['id']]);
    $unreadCount = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
    $stmt->execute([$me['id']]);
    $notifs = $stmt->fetchAll();
}
$pageTitleMap = [
    'dashboard.php' => 'Dashboard',
    'pets.php' => 'Pets',
    'pet_view.php' => 'Pet Profile',
    'vaccinations.php' => 'Vaccinations',
    'medications.php' => 'Medications',
    'visits.php' => 'Veterinary Visits',
    'schedules.php' => 'Schedules',
    'users.php' => 'Users',
    'reports.php' => 'Reports',
    'notifications.php' => 'Notifications',
    'search.php' => 'Search Results',
    'profile.php' => 'My Profile',
    'settings.php' => 'Account Settings',
    'change_password.php' => 'Change Password',
];
$pageTitle = $pageTitleMap[$currentPage] ?? 'PawCare';
$searchQ = $_GET['q'] ?? '';
$showSearch = ($currentPage !== 'reports.php' && is_logged_in());
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> – PawCare</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php if (is_logged_in()): ?>
<header class="paw-topnav">
  <a href="<?= BASE_URL ?>dashboard.php" class="paw-brand">
    <span class="logo-mark"><i class="bi bi-heart-pulse-fill"></i></span>
    PawCare
  </a>

  <nav class="paw-nav-links">
    <a class="<?= $currentPage==='dashboard.php'?'active':'' ?>" href="<?= BASE_URL ?>dashboard.php"><i class="bi bi-house-heart-fill"></i> Dashboard</a>
    <a class="<?= in_array($currentPage,['pets.php','pet_view.php'])?'active':'' ?>" href="<?= BASE_URL ?>pets.php"><i class="bi bi-paw-fill"></i> Pets</a>
    <a class="<?= $currentPage==='vaccinations.php'?'active':'' ?>" href="<?= BASE_URL ?>vaccinations.php"><i class="bi bi-shield-fill-plus"></i> Vaccinations</a>
    <a class="<?= $currentPage==='medications.php'?'active':'' ?>" href="<?= BASE_URL ?>medications.php"><i class="bi bi-capsule-pill"></i> Medications</a>
    <a class="<?= $currentPage==='visits.php'?'active':'' ?>" href="<?= BASE_URL ?>visits.php"><i class="bi bi-clipboard2-pulse-fill"></i> Visits</a>
    <a class="<?= $currentPage==='schedules.php'?'active':'' ?>" href="<?= BASE_URL ?>schedules.php"><i class="bi bi-calendar2-heart-fill"></i> Schedules</a>
    <?php if (is_vet()): ?>
      <a class="<?= $currentPage==='reports.php'?'active':'' ?>" href="<?= BASE_URL ?>reports.php"><i class="bi bi-bar-chart-fill"></i> Reports</a>
    <?php endif; ?>
    <?php if (is_admin()): ?>
      <a class="<?= $currentPage==='users.php'?'active':'' ?>" href="<?= BASE_URL ?>users.php"><i class="bi bi-people-fill"></i> Users</a>
    <?php endif; ?>
  </nav>

  <button class="mobile-toggle" id="mobileToggle"><i class="bi bi-list"></i></button>

  <?php if ($showSearch): ?>
  <div class="paw-search-wrap">
    <i class="bi bi-search"></i>
    <form method="get" action="<?= BASE_URL ?>search.php" style="margin:0">
      <input type="text" name="q" value="<?= e($searchQ) ?>" placeholder="Search pets, owners, records...">
    </form>
  </div>
  <?php endif; ?>

  <div class="paw-top-actions">
    <div class="dropdown">
      <button class="paw-bell" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside">
        <i class="bi bi-bell-fill"></i>
        <?php if ($unreadCount > 0): ?><span class="count"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span><?php endif; ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end notif-dropdown">
        <li class="dropdown-header">
          <span>Notifications</span>
          <?php if ($unreadCount > 0): ?><a href="<?= BASE_URL ?>notifications.php?read_all=1">Mark all read</a><?php endif; ?>
        </li>
        <?php if (empty($notifs)): ?>
          <li class="notif-empty"><i class="bi bi-bell-slash"></i>No notifications yet</li>
        <?php else: foreach ($notifs as $n): ?>
          <li><a class="notif-item <?= $n['is_read']?'':'unread' ?>" href="<?= BASE_URL ?>notifications.php?read=<?= $n['id'] ?>">
            <div class="notif-title"><?= e($n['title']) ?></div>
            <div class="notif-msg"><?= e($n['message']) ?></div>
            <div class="notif-time"><i class="bi bi-clock"></i> <?= e(date('M d, g:i A', strtotime($n['created_at']))) ?></div>
          </a></li>
        <?php endforeach; endif; ?>
        <li><a class="notif-item text-center fw-semibold" href="<?= BASE_URL ?>notifications.php" style="color:var(--lav-dark)">View all notifications</a></li>
      </ul>
    </div>

    <div class="dropdown">
      <a class="paw-user-chip" href="#" data-bs-toggle="dropdown">
        <span class="avatar-circle"><?= strtoupper(substr($me['full_name'],0,1)) ?></span>
        <div>
          <div class="name"><?= e($me['full_name']) ?></div>
          <div class="role"><?= e($me['role']) ?></div>
        </div>
      </a>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php"><i class="bi bi-person-fill"></i> My Profile</a></li>
        <li><a class="dropdown-item" href="<?= BASE_URL ?>settings.php"><i class="bi bi-gear-fill"></i> Settings</a></li>
        <li><a class="dropdown-item" href="<?= BASE_URL ?>change_password.php"><i class="bi bi-key-fill"></i> Change Password</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
      </ul>
    </div>
  </div>
</header>

<nav class="mobile-nav" id="mobileNav">
  <a class="<?= $currentPage==='dashboard.php'?'active':'' ?>" href="<?= BASE_URL ?>dashboard.php"><i class="bi bi-house-heart-fill"></i> Dashboard</a>
  <a class="<?= in_array($currentPage,['pets.php','pet_view.php'])?'active':'' ?>" href="<?= BASE_URL ?>pets.php"><i class="bi bi-paw-fill"></i> Pets</a>
  <a class="<?= $currentPage==='vaccinations.php'?'active':'' ?>" href="<?= BASE_URL ?>vaccinations.php"><i class="bi bi-shield-fill-plus"></i> Vaccinations</a>
  <a class="<?= $currentPage==='medications.php'?'active':'' ?>" href="<?= BASE_URL ?>medications.php"><i class="bi bi-capsule-pill"></i> Medications</a>
  <a class="<?= $currentPage==='visits.php'?'active':'' ?>" href="<?= BASE_URL ?>visits.php"><i class="bi bi-clipboard2-pulse-fill"></i> Visits</a>
  <a class="<?= $currentPage==='schedules.php'?'active':'' ?>" href="<?= BASE_URL ?>schedules.php"><i class="bi bi-calendar2-heart-fill"></i> Schedules</a>
  <?php if (is_vet()): ?><a class="<?= $currentPage==='reports.php'?'active':'' ?>" href="<?= BASE_URL ?>reports.php"><i class="bi bi-bar-chart-fill"></i> Reports</a><?php endif; ?>
  <?php if (is_admin()): ?><a class="<?= $currentPage==='users.php'?'active':'' ?>" href="<?= BASE_URL ?>users.php"><i class="bi bi-people-fill"></i> Users</a><?php endif; ?>
  <hr>
  <a href="<?= BASE_URL ?>profile.php"><i class="bi bi-person-fill"></i> My Profile</a>
  <a href="<?= BASE_URL ?>settings.php"><i class="bi bi-gear-fill"></i> Settings</a>
  <a href="<?= BASE_URL ?>logout.php" style="color:var(--terra)"><i class="bi bi-box-arrow-right"></i> Logout</a>
</nav>
<?php endif; ?>

<main class="paw-content">
<?php if ($f = flash('success')): ?><div class="alert alert-success alert-dismissible fade show"><?= e($f) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if ($f = flash('error')): ?><div class="alert alert-danger alert-dismissible fade show"><?= e($f) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>