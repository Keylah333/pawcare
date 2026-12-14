<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, u.full_name AS owner, u.email AS owner_email FROM pets p JOIN users u ON p.owner_id=u.id WHERE p.id=?");
$stmt->execute([$id]);
$pet = $stmt->fetch();
if (!$pet) { flash('error','Pet not found.'); redirect(BASE_URL.'pets.php'); }
if ($me['role']==='user' && $pet['owner_id'] != $me['id']) { flash('error','Access denied.'); redirect(BASE_URL.'pets.php'); }

$vax  = $pdo->prepare("SELECT * FROM vaccinations WHERE pet_id=? ORDER BY date_administered DESC"); $vax->execute([$id]); $vax = $vax->fetchAll();
$meds = $pdo->prepare("SELECT * FROM medications   WHERE pet_id=? ORDER BY start_date DESC");       $meds->execute([$id]); $meds = $meds->fetchAll();
$vis  = $pdo->prepare("SELECT * FROM visits        WHERE pet_id=? ORDER BY visit_date DESC");       $vis->execute([$id]); $vis = $vis->fetchAll();
$sch  = $pdo->prepare("SELECT * FROM schedules     WHERE pet_id=? ORDER BY schedule_date DESC");     $sch->execute([$id]); $sch = $sch->fetchAll();

$activeTab = $_GET['tab'] ?? 'vax';
$isVet = ($me['role'] === 'veterinarian');

include 'includes/header.php';
?>
<div class="page-head">
  <div class="title"><i class="bi bi-paw-fill"></i><h3><?= e($pet['name']) ?></h3></div>
  <a href="pets.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<div class="card mb-3"><div class="card-body">
  <div class="row g-3 align-items-center">
    <div class="col-md-3 text-center">
      <img src="<?= pet_photo_url($pet['photo']) ?>" class="rounded-4 shadow-sm" style="width:140px;height:140px;object-fit:cover">
    </div>
    <div class="col-md-9">
      <div class="d-flex flex-wrap gap-2 mb-2">
        <span class="pet-species-badge"><?= e($pet['species']) ?></span>
        <?php if ($pet['breed']): ?><span class="pet-species-badge" style="background:var(--butter-soft);color:#8B6914"><?= e($pet['breed']) ?></span><?php endif; ?>
        <?php if ($pet['gender']): ?><span class="pet-species-badge" style="background:var(--terra-soft);color:var(--terra-dark)"><?= e($pet['gender']) ?></span><?php endif; ?>
      </div>
      <div class="row g-2 small">
        <div class="col-sm-6"><strong>Owner:</strong> <?= e($pet['owner']) ?></div>
        <div class="col-sm-6"><strong>Email:</strong> <?= e($pet['owner_email']) ?></div>
        <?php if ($pet['birthdate']): ?><div class="col-sm-6"><strong>Birthdate:</strong> <?= e($pet['birthdate']) ?></div><?php endif; ?>
        <?php if ($pet['weight']): ?><div class="col-sm-6"><strong>Weight:</strong> <?= e($pet['weight']) ?> kg</div><?php endif; ?>
        <?php if ($pet['color']): ?><div class="col-sm-6"><strong>Color:</strong> <?= e($pet['color']) ?></div><?php endif; ?>
      </div>
      <?php if ($pet['notes']): ?><div class="mt-2 small"><strong>Notes:</strong> <?= e($pet['notes']) ?></div><?php endif; ?>
    </div>
  </div>
</div></div>

<?php if (!empty($pet['request_vaccination']) || !empty($pet['request_medication'])): ?>
<div class="alert alert-warning small">
  <strong><i class="bi bi-clipboard2-heart"></i> Owner Healthcare Requests:</strong>
  <?php if ($pet['request_vaccination']): ?><div>💉 Vaccination: <?= e($pet['request_vaccine_name'] ?: '(unspecified)') ?> <?= $pet['request_vaccine_remarks'] ? '– '.e($pet['request_vaccine_remarks']) : '' ?></div><?php endif; ?>
  <?php if ($pet['request_medication']): ?><div>💊 Medication: <?= e($pet['request_medication_name'] ?: '(unspecified)') ?> <?= $pet['request_medication_reason'] ? '– '.e($pet['request_medication_reason']) : '' ?></div><?php endif; ?>
</div>
<?php endif; ?>

<?php if ($isVet): ?>
<div class="mb-3 d-flex gap-2 flex-wrap">
  <a href="vaccinations.php?action=add&pet_id=<?= $id ?>" class="btn btn-paw btn-sm"><i class="bi bi-shield-fill-plus"></i> Add Vaccination</a>
  <a href="medications.php?action=add&pet_id=<?= $id ?>" class="btn btn-paw btn-sm"><i class="bi bi-capsule-pill"></i> Add Medication</a>
  <a href="visits.php?action=add&pet_id=<?= $id ?>" class="btn btn-paw btn-sm"><i class="bi bi-clipboard2-pulse-fill"></i> Record Visit</a>
  <a href="schedules.php?action=add&pet_id=<?= $id ?>" class="btn btn-paw btn-sm"><i class="bi bi-calendar2-heart-fill"></i> Create Schedule</a>
</div>
<?php endif; ?>

<!-- ALL tabs visible for everyone (users + vet + admin) -->
<div class="paw-tabs">
  <a href="?id=<?= $id ?>&tab=vax" class="<?= $activeTab==='vax'?'active':'' ?>">
    <i class="bi bi-shield-fill-plus"></i> Vaccinations <span class="badge bg-light text-dark"><?= count($vax) ?></span>
  </a>
  <a href="?id=<?= $id ?>&tab=meds" class="<?= $activeTab==='meds'?'active':'' ?>">
    <i class="bi bi-capsule-pill"></i> Medications <span class="badge bg-light text-dark"><?= count($meds) ?></span>
  </a>
  <a href="?id=<?= $id ?>&tab=vis" class="<?= $activeTab==='vis'?'active':'' ?>">
    <i class="bi bi-clipboard2-pulse-fill"></i> Visits <span class="badge bg-light text-dark"><?= count($vis) ?></span>
  </a>
  <a href="?id=<?= $id ?>&tab=sch" class="<?= $activeTab==='sch'?'active':'' ?>">
    <i class="bi bi-calendar2-heart-fill"></i> Schedules <span class="badge bg-light text-dark"><?= count($sch) ?></span>
  </a>
</div>

<?php if ($activeTab === 'vax'): ?>
  <?php if (!$vax): ?>
    <div class="empty-state"><i class="bi bi-shield-slash"></i><p>No vaccination records yet.</p></div>
  <?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Vaccine</th><th>Date Administered</th><th>Next Due</th><th>Status</th><th>Notes</th></tr></thead>
      <tbody>
        <?php foreach ($vax as $v): ?>
          <tr>
            <td class="fw-semibold"><?= e($v['vaccine_name']) ?></td>
            <td><?= e($v['date_administered']) ?></td>
            <td><?= e($v['next_due_date'] ?: '–') ?></td>
            <td><?= status_badge($v['status']) ?></td>
            <td class="small text-muted"><?= e($v['notes']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div></div>
  <?php endif; ?>

<?php elseif ($activeTab === 'meds'): ?>
  <?php if (!$meds): ?>
    <div class="empty-state"><i class="bi bi-capsule"></i><p>No medication records yet.</p></div>
  <?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Medication</th><th>Dosage</th><th>Frequency</th><th>Period</th><th>Status</th><th>Instructions</th></tr></thead>
      <tbody>
        <?php foreach ($meds as $m): ?>
          <tr>
            <td class="fw-semibold"><?= e($m['medication_name']) ?></td>
            <td><?= e($m['dosage']) ?></td>
            <td><?= e($m['frequency']) ?></td>
            <td class="small"><?= e($m['start_date']) ?> → <?= e($m['end_date'] ?: '–') ?></td>
            <td><?= status_badge($m['status']) ?></td>
            <td class="small text-muted"><?= e($m['instructions']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div></div>
  <?php endif; ?>

<?php elseif ($activeTab === 'vis'): ?>
  <?php if (!$vis): ?>
    <div class="empty-state"><i class="bi bi-clipboard2-x"></i><p>No visit records yet.</p></div>
  <?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Date</th><th>Reason</th><th>Diagnosis</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($vis as $v): ?>
          <tr>
            <td class="small"><?= e(date('M d, Y g:i A', strtotime($v['visit_date']))) ?></td>
            <td class="fw-semibold"><?= e($v['reason']) ?></td>
            <td class="small"><?= e($v['diagnosis'] ?: '–') ?></td>
            <td><?= status_badge($v['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div></div>
  <?php endif; ?>

<?php elseif ($activeTab === 'sch'): ?>
  <?php if (!$sch): ?>
    <div class="empty-state"><i class="bi bi-calendar-x"></i><p>No schedules yet.</p></div>
  <?php else: ?>
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Date &amp; Time</th><th>Purpose</th><th>Status</th><th>Description</th></tr></thead>
      <tbody>
        <?php foreach ($sch as $s): ?>
          <tr>
            <td class="small"><?= e(date('M d, Y g:i A', strtotime($s['schedule_date']))) ?></td>
            <td class="fw-semibold"><?= e($s['purpose']) ?></td>
            <td><?= status_badge($s['status']) ?></td>
            <td class="small text-muted"><?= e($s['description']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div></div>
  <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>