<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$q = trim($_GET['q'] ?? '');

if ($q === '') { include 'includes/header.php'; ?>
  <div class="empty-state"><i class="bi bi-search"></i><p>Type a search term above to find pets or records.</p></div>
<?php include 'includes/footer.php'; exit; }

$like = '%' . $q . '%';
$results = ['pets'=>[], 'owners'=>[], 'vaccinations'=>[], 'medications'=>[], 'visits'=>[], 'schedules'=>[], 'users'=>[]];

// Pets search (user sees own only)
if ($me['role'] === 'user') {
    $stmt = $pdo->prepare("SELECT p.*, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id
        WHERE p.owner_id=? AND (p.name LIKE ? OR p.species LIKE ? OR p.breed LIKE ?) ORDER BY p.name LIMIT 20");
    $stmt->execute([$me['id'], $like, $like, $like]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id
        WHERE p.name LIKE ? OR p.species LIKE ? OR p.breed LIKE ? OR u.full_name LIKE ? ORDER BY p.name LIMIT 20");
    $stmt->execute([$like, $like, $like, $like]);
}
$results['pets'] = $stmt->fetchAll();

// Vets/admin: owners + users + records search
if ($me['role'] !== 'user') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY full_name LIMIT 20");
    $stmt->execute([$like, $like, $like]);
    $results['users'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM vaccinations v JOIN pets p ON v.pet_id=p.id
        WHERE v.vaccine_name LIKE ? OR p.name LIKE ? ORDER BY v.date_administered DESC LIMIT 20");
    $stmt->execute([$like, $like]);
    $results['vaccinations'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT m.*, p.name AS pet_name FROM medications m JOIN pets p ON m.pet_id=p.id
        WHERE m.medication_name LIKE ? OR p.name LIKE ? ORDER BY m.start_date DESC LIMIT 20");
    $stmt->execute([$like, $like]);
    $results['medications'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM visits v JOIN pets p ON v.pet_id=p.id
        WHERE v.reason LIKE ? OR v.diagnosis LIKE ? OR p.name LIKE ? ORDER BY v.visit_date DESC LIMIT 20");
    $stmt->execute([$like, $like, $like]);
    $results['visits'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id
        WHERE s.purpose LIKE ? OR p.name LIKE ? ORDER BY s.schedule_date DESC LIMIT 20");
    $stmt->execute([$like, $like]);
    $results['schedules'] = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM vaccinations v JOIN pets p ON v.pet_id=p.id
        WHERE p.owner_id=? AND (v.vaccine_name LIKE ? OR p.name LIKE ?) ORDER BY v.date_administered DESC LIMIT 20");
    $stmt->execute([$me['id'], $like, $like]);
    $results['vaccinations'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT m.*, p.name AS pet_name FROM medications m JOIN pets p ON m.pet_id=p.id
        WHERE p.owner_id=? AND (m.medication_name LIKE ? OR p.name LIKE ?) ORDER BY m.start_date DESC LIMIT 20");
    $stmt->execute([$me['id'], $like, $like]);
    $results['medications'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM visits v JOIN pets p ON v.pet_id=p.id
        WHERE p.owner_id=? AND (v.reason LIKE ? OR p.name LIKE ?) ORDER BY v.visit_date DESC LIMIT 20");
    $stmt->execute([$me['id'], $like, $like]);
    $results['visits'] = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id
        WHERE s.owner_id=? AND (s.purpose LIKE ? OR p.name LIKE ?) ORDER BY s.schedule_date DESC LIMIT 20");
    $stmt->execute([$me['id'], $like, $like]);
    $results['schedules'] = $stmt->fetchAll();
}

$total = 0;
foreach ($results as $arr) $total += count($arr);

include 'includes/header.php';
?>
<div class="page-head">
  <div class="title"><i class="bi bi-search"></i><h3>Search: "<?= e($q) ?>"</h3></div>
  <a href="dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if ($total === 0): ?>
  <div class="empty-state"><i class="bi bi-search"></i><p>No results found for "<?= e($q) ?>"</p></div>
<?php endif; ?>

<?php if ($results['pets']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-paw-fill"></i> Pets (<?= count($results['pets']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Name</th><th>Species</th><th>Breed</th><?php if ($me['role']!=='user'): ?><th>Owner</th><?php endif; ?><th></th></tr></thead>
    <tbody>
      <?php foreach ($results['pets'] as $p): ?>
        <tr>
          <td class="fw-semibold"><?= e($p['name']) ?></td>
          <td><?= e($p['species']) ?></td>
          <td><?= e($p['breed'] ?: '–') ?></td>
          <?php if ($me['role']!=='user'): ?><td><?= e($p['owner']) ?></td><?php endif; ?>
          <td class="text-end"><a href="pet_view.php?id=<?= $p['id'] ?>" class="icon-btn view" title="View"><i class="bi bi-eye-fill"></i></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php if ($results['users']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-people-fill"></i> Users (<?= count($results['users']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead>
    <tbody>
      <?php foreach ($results['users'] as $u): ?>
        <tr>
          <td class="fw-semibold"><?= e($u['full_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge bg-info"><?= e($u['role']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php if ($results['vaccinations']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-shield-fill-plus"></i> Vaccinations (<?= count($results['vaccinations']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Pet</th><th>Vaccine</th><th>Date</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($results['vaccinations'] as $v): ?>
        <tr>
          <td class="fw-semibold"><?= e($v['pet_name']) ?></td>
          <td><?= e($v['vaccine_name']) ?></td>
          <td><?= e($v['date_administered']) ?></td>
          <td><?= status_badge($v['status']) ?></td>
          <td class="text-end"><a href="vaccinations.php" class="icon-btn view"><i class="bi bi-eye-fill"></i></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php if ($results['medications']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-capsule-pill"></i> Medications (<?= count($results['medications']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Pet</th><th>Medication</th><th>Dosage</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($results['medications'] as $m): ?>
        <tr>
          <td class="fw-semibold"><?= e($m['pet_name']) ?></td>
          <td><?= e($m['medication_name']) ?></td>
          <td><?= e($m['dosage']) ?></td>
          <td><?= status_badge($m['status']) ?></td>
          <td class="text-end"><a href="medications.php" class="icon-btn view"><i class="bi bi-eye-fill"></i></a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php if ($results['visits']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-clipboard2-pulse-fill"></i> Visits (<?= count($results['visits']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Date</th><th>Pet</th><th>Reason</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($results['visits'] as $v): ?>
        <tr>
          <td class="small"><?= e(date('M d, Y', strtotime($v['visit_date']))) ?></td>
          <td class="fw-semibold"><?= e($v['pet_name']) ?></td>
          <td><?= e($v['reason']) ?></td>
          <td><?= status_badge($v['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php if ($results['schedules']): ?>
<div class="card mb-3">
  <div class="card-header"><i class="bi bi-calendar2-heart-fill"></i> Schedules (<?= count($results['schedules']) ?>)</div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Date</th><th>Pet</th><th>Purpose</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($results['schedules'] as $s): ?>
        <tr>
          <td class="small"><?= e(date('M d, Y g:i A', strtotime($s['schedule_date']))) ?></td>
          <td class="fw-semibold"><?= e($s['pet_name']) ?></td>
          <td><?= e($s['purpose']) ?></td>
          <td><?= status_badge($s['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>