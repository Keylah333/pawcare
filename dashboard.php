<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$role = $me['role'];
$myId = $me['id'];
$stats = []; $recent = []; $userRecent = [];

// Medical-action keyword filter for vet's "recent medical activities"
function is_medical_action($action) {
    $medicalKeywords = ['vaccination','medication','visit','schedule','pet','recorded','added','updated','created','prescribed'];
    $lower = strtolower($action);
    foreach ($medicalKeywords as $k) if (strpos($lower, $k) !== false) return true;
    return false;
}

if ($role === 'admin') {
    $stats['users'] = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['pets'] = (int)$pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn();
    $stats['vaccinations'] = (int)$pdo->query("SELECT COUNT(*) FROM vaccinations")->fetchColumn();
    $stats['visits'] = (int)$pdo->query("SELECT COUNT(*) FROM visits")->fetchColumn();
    $stats['medications'] = (int)$pdo->query("SELECT COUNT(*) FROM medications")->fetchColumn();
    $stats['upcoming_schedules'] = (int)$pdo->query("SELECT COUNT(*) FROM schedules WHERE status='Upcoming'")->fetchColumn();
    $recent = $pdo->query("SELECT a.*, u.full_name FROM activities a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 12")->fetchAll();
} elseif ($role === 'veterinarian') {
    $stats['pets'] = (int)$pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn();
    $stats['today_visits'] = (int)$pdo->query("SELECT COUNT(*) FROM visits WHERE DATE(visit_date)=CURDATE()")->fetchColumn();
    $stats['upcoming_schedules'] = (int)$pdo->query("SELECT COUNT(*) FROM schedules WHERE status='Upcoming'")->fetchColumn();
    $stats['upcoming_vax'] = (int)$pdo->query("SELECT COUNT(*) FROM vaccinations WHERE status='Upcoming'")->fetchColumn();
    $stats['overdue_vax'] = (int)$pdo->query("SELECT COUNT(*) FROM vaccinations WHERE status='Overdue'")->fetchColumn();
    $stats['ongoing_meds'] = (int)$pdo->query("SELECT COUNT(*) FROM medications WHERE status='Ongoing'")->fetchColumn();

    // Vet recent medical activity: only medical actions, exclude login/logout
    $all = $pdo->query("SELECT a.*, u.full_name FROM activities a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 50")->fetchAll();
    foreach ($all as $r) {
        if (is_medical_action($r['action']) && stripos($r['action'], 'logged') === false) {
            $recent[] = $r;
            if (count($recent) >= 12) break;
        }
    }
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pets WHERE owner_id=?"); $stmt->execute([$myId]); $stats['my_pets'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vaccinations v JOIN pets p ON v.pet_id=p.id WHERE p.owner_id=?"); $stmt->execute([$myId]); $stats['my_vax'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM visits v JOIN pets p ON v.pet_id=p.id WHERE p.owner_id=?"); $stmt->execute([$myId]); $stats['my_visits'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM medications m JOIN pets p ON m.pet_id=p.id WHERE p.owner_id=? AND m.status='Ongoing'"); $stmt->execute([$myId]); $stats['my_meds'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM schedules WHERE owner_id=? AND status='Upcoming'"); $stmt->execute([$myId]); $stats['my_schedules'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id WHERE s.owner_id=? AND s.status='Upcoming' ORDER BY s.schedule_date ASC LIMIT 5");
    $stmt->execute([$myId]); $upcoming_sched = $stmt->fetchAll();

    // User recent activity — filter out login/logout, keep what they actually did
    $stmt = $pdo->prepare("SELECT a.*, p.name AS pet_name FROM activities a LEFT JOIN pets p ON a.pet_id=p.id WHERE a.user_id=? ORDER BY a.created_at DESC LIMIT 15");
    $stmt->execute([$myId]);
    $raw = $stmt->fetchAll();
    foreach ($raw as $r) {
        if (stripos($r['action'], 'logged') === false) {
            $userRecent[] = $r;
            if (count($userRecent) >= 8) break;
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="dash-welcome">
  <span class="role-chip"><?= ucfirst($role) ?></span>
  <h3>Welcome back, <?= e($me['full_name']) ?> 👋</h3>
  <p><?= date('l, F j, Y') ?> · PawCare Veterinary Management</p>
</div>

<?php if ($role === 'admin'): ?>
<div class="row g-2 mb-3">
  <?php $cards = [
    ['users','Registered Users','bi-people-fill','mint'],
    ['pets','Registered Pets','bi-paw-fill','terra'],
    ['vaccinations','Vaccinations','bi-shield-fill-plus','butter'],
    ['visits','Veterinary Visits','bi-clipboard2-pulse-fill','forest'],
    ['medications','Medications','bi-capsule-pill','mint'],
    ['upcoming_schedules','Upcoming Schedules','bi-calendar2-heart-fill','terra'],
  ];
  foreach ($cards as $c): ?>
    <div class="col-6 col-md-4 col-xl-2"><div class="card stat-card stat-<?= $c[3] ?>"><div class="card-body">
      <div class="stat-icon bg-soft-<?= $c[3] ?>"><i class="bi <?= $c[2] ?>"></i></div>
      <div class="stat-value"><?= $stats[$c[0]] ?></div><div class="stat-label"><?= $c[1] ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header"><i class="bi bi-activity text-mint"></i> Recent System Activities</div>
  <ul class="list-group list-group-flush">
    <?php if (!$recent): ?><li class="list-group-item text-muted">No activity yet.</li><?php endif; ?>
    <?php foreach ($recent as $r): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <div><i class="bi bi-dot"></i> <?= e($r['action']) ?> <?= $r['full_name'] ? '<span class="text-muted small">by '.e($r['full_name']).'</span>' : '' ?></div>
        <div class="small text-muted"><?= e(date('M d, Y g:i A', strtotime($r['created_at']))) ?></div>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<?php elseif ($role === 'veterinarian'): ?>
<div class="row g-2 mb-3">
  <?php $cards = [
    ['pets','Total Pets','bi-paw-fill','mint'],
    ['today_visits',"Today's Visits",'bi-clipboard2-pulse-fill','terra'],
    ['upcoming_schedules','Upcoming Schedules','bi-calendar2-heart-fill','butter'],
    ['upcoming_vax','Upcoming Vaccinations','bi-shield-fill-plus','forest'],
    ['overdue_vax','Overdue Vaccinations','bi-exclamation-triangle-fill','terra'],
    ['ongoing_meds','Ongoing Meds','bi-capsule-pill','mint'],
  ];
  foreach ($cards as $c): ?>
    <div class="col-6 col-md-4 col-xl-2"><div class="card stat-card stat-<?= $c[3] ?>"><div class="card-body">
      <div class="stat-icon bg-soft-<?= $c[3] ?>"><i class="bi <?= $c[2] ?>"></i></div>
      <div class="stat-value"><?= $stats[$c[0]] ?></div><div class="stat-label"><?= $c[1] ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header"><i class="bi bi-activity text-mint"></i> Recent Medical Activities</div>
  <ul class="list-group list-group-flush">
    <?php if (!$recent): ?><li class="list-group-item text-muted">No medical activity yet.</li><?php endif; ?>
    <?php foreach ($recent as $r): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <div><?= e($r['action']) ?></div>
        <div class="small text-muted"><?= e(date('M d, Y g:i A', strtotime($r['created_at']))) ?></div>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<?php else: ?>
<div class="row g-2 mb-3">
  <?php $cards = [
    ['my_pets','My Pets','bi-paw-fill','mint'],
    ['my_vax','Vaccinations','bi-shield-fill-plus','terra'],
    ['my_visits','Visits','bi-clipboard2-pulse-fill','butter'],
    ['my_meds','Current Meds','bi-capsule-pill','forest'],
    ['my_schedules','Upcoming Schedules','bi-calendar2-heart-fill','mint'],
  ];
  foreach ($cards as $c): ?>
    <div class="col-6 col-md-4 col-xl-2"><div class="card stat-card stat-<?= $c[3] ?>"><div class="card-body">
      <div class="stat-icon bg-soft-<?= $c[3] ?>"><i class="bi <?= $c[2] ?>"></i></div>
      <div class="stat-value"><?= $stats[$c[0]] ?></div><div class="stat-label"><?= $c[1] ?></div>
    </div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-2">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-calendar2-heart-fill text-mint"></i> Upcoming Schedules</div>
      <ul class="list-group list-group-flush">
        <?php if (empty($upcoming_sched)): ?><li class="list-group-item text-muted">No upcoming schedules.</li><?php endif; ?>
        <?php foreach ($upcoming_sched as $s): ?>
          <li class="list-group-item d-flex justify-content-between">
            <div><strong><?= e($s['pet_name']) ?></strong> – <?= e($s['purpose']) ?></div>
            <div class="small text-muted"><?= e(date('M d, g:i A', strtotime($s['schedule_date']))) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header"><i class="bi bi-activity text-terra"></i> Recent Activity</div>
      <ul class="list-group list-group-flush">
        <?php if (empty($userRecent)): ?><li class="list-group-item text-muted">No recent activity.</li><?php endif; ?>
        <?php foreach ($userRecent as $r): ?>
          <li class="list-group-item d-flex justify-content-between">
            <div>
              <i class="bi bi-dot"></i> <?= e($r['action']) ?>
              <?= $r['pet_name'] ? ' – <span class="text-muted small">'.e($r['pet_name']).'</span>' : '' ?>
            </div>
            <div class="small text-muted"><?= e(date('M d, g:i A', strtotime($r['created_at']))) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>