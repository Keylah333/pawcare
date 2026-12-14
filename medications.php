<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$canEdit = can_edit_medical();
$action = $_GET['action'] ?? 'list';

if (!$canEdit && in_array($action, ['add','edit','delete'], true)) {
    flash('error', 'Only the Veterinarian can modify medical records.');
    redirect(BASE_URL . 'medications.php');
}

// ADD
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $petId = (int)$_POST['pet_id'];
    $stmt = $pdo->prepare("INSERT INTO medications (pet_id,medication_name,medication_type,dosage,frequency,start_date,end_date,status,instructions,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $petId,
        trim($_POST['medication_name']),
        trim($_POST['medication_type'] ?? ''),
        trim($_POST['dosage'] ?? ''),
        trim($_POST['frequency'] ?? ''),
        $_POST['start_date'],
        $_POST['end_date'] ?: null,
        $_POST['status'],
        trim($_POST['instructions'] ?? ''),
        $me['id'],
    ]);
    $o = $pdo->prepare("SELECT owner_id, name FROM pets WHERE id=?");
    $o->execute([$petId]);
    $p = $o->fetch();
    notify($pdo, $p['owner_id'], 'New Medication Recorded', "A medication was added for {$p['name']}.", BASE_URL.'medications.php');
    log_activity($pdo, $me['id'], $me['role'], 'Added medication for '.$p['name'], $petId);
    flash('success', 'Medication added.');
    redirect(BASE_URL.'medications.php');
}

// EDIT
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("UPDATE medications SET medication_name=?, medication_type=?, dosage=?, frequency=?, start_date=?, end_date=?, status=?, instructions=? WHERE id=?");
    $stmt->execute([
        trim($_POST['medication_name']),
        trim($_POST['medication_type'] ?? ''),
        trim($_POST['dosage'] ?? ''),
        trim($_POST['frequency'] ?? ''),
        $_POST['start_date'],
        $_POST['end_date'] ?: null,
        $_POST['status'],
        trim($_POST['instructions'] ?? ''),
        $id,
    ]);
    log_activity($pdo, $me['id'], $me['role'], 'Updated medication #'.$id);
    flash('success', 'Medication updated.');
    redirect(BASE_URL.'medications.php');
}

// DELETE
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = $pdo->prepare("SELECT m.*, p.name AS pet_name FROM medications m JOIN pets p ON m.pet_id=p.id WHERE m.id=?");
    $row->execute([$id]);
    $rec = $row->fetch();
    $pdo->prepare("DELETE FROM medications WHERE id=?")->execute([$id]);
    if ($rec) {
        log_activity($pdo, $me['id'], $me['role'], 'Deleted medication for '.$rec['pet_name'], $rec['pet_id']);
    }
    flash('success', 'Medication deleted.');
    redirect(BASE_URL.'medications.php');
}

// FETCH
$pets = $pdo->query("SELECT p.id, p.name, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id ORDER BY p.name")->fetchAll();

if ($me['role'] === 'user') {
    $stmt = $pdo->prepare("SELECT m.*, p.name AS pet_name FROM medications m JOIN pets p ON m.pet_id=p.id WHERE p.owner_id=? ORDER BY m.start_date DESC");
    $stmt->execute([$me['id']]);
} else {
    $stmt = $pdo->query("SELECT m.*, p.name AS pet_name, u.full_name AS owner FROM medications m JOIN pets p ON m.pet_id=p.id JOIN users u ON p.owner_id=u.id ORDER BY m.start_date DESC");
}
$rows = $stmt->fetchAll();

$edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM medications WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $edit = $stmt->fetch();
}

$ongoing = $completed = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Ongoing')   $ongoing++;
    if ($r['status'] === 'Completed') $completed++;
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-capsule-pill"></i>
    <h3>Medications</h3>
  </div>
  <?php if ($canEdit): ?>
    <a href="?action=add" class="btn btn-paw"><i class="bi bi-plus-lg"></i> Add Medication</a>
  <?php endif; ?>
</div>

<?php if ($canEdit && ($action === 'add' || $edit)): ?>
<div class="card mb-3">
  <div class="card-header">
    <i class="bi bi-<?= $edit ? 'pencil-fill' : 'plus-circle-fill' ?>"></i>
    <?= $edit ? 'Edit Medication' : 'New Medication Record' ?>
  </div>
  <div class="card-body">
    <form method="post" action="medications.php?action=<?= $edit ? 'edit' : 'add' ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
      <div class="row g-2">
        <div class="col-md-4">
          <label class="form-label">Pet *</label>
          <select name="pet_id" class="form-select" required <?= $edit ? 'disabled' : '' ?>>
            <?php foreach ($pets as $p): ?>
              <option value="<?= $p['id'] ?>" <?= (($_GET['pet_id'] ?? 0) == $p['id'] || ($edit && $edit['pet_id'] == $p['id'])) ? 'selected' : '' ?>>
                <?= e($p['name']) ?> (<?= e($p['owner']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($edit): ?><input type="hidden" name="pet_id" value="<?= $edit['pet_id'] ?>"><?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Medication Name *</label>
          <input name="medication_name" class="form-control" required value="<?= e($edit['medication_name'] ?? '') ?>" placeholder="Amoxicillin, Praziquantel...">
        </div>
        <div class="col-md-4">
          <label class="form-label">Type</label>
          <input name="medication_type" class="form-control" value="<?= e($edit['medication_type'] ?? '') ?>" placeholder="Antibiotic, Dewormer...">
        </div>
        <div class="col-md-3">
          <label class="form-label">Dosage</label>
          <input name="dosage" class="form-control" value="<?= e($edit['dosage'] ?? '') ?>" placeholder="250 mg">
        </div>
        <div class="col-md-3">
          <label class="form-label">Frequency</label>
          <input name="frequency" class="form-control" value="<?= e($edit['frequency'] ?? '') ?>" placeholder="Twice daily">
        </div>
        <div class="col-md-3">
          <label class="form-label">Start Date *</label>
          <input type="date" name="start_date" class="form-control" required value="<?= e($edit['start_date'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">End Date</label>
          <input type="date" name="end_date" class="form-control" value="<?= e($edit['end_date'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Ongoing','Completed'] as $s): ?>
              <option <?= ($edit['status'] ?? 'Ongoing') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-8">
          <label class="form-label">Instructions</label>
          <input name="instructions" class="form-control" value="<?= e($edit['instructions'] ?? '') ?>" placeholder="Give with food, complete full course...">
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> <?= $edit ? 'Update' : 'Add Record' ?></button>
        <a href="medications.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($rows): ?>
<div class="d-flex gap-2 mb-3 flex-wrap">
  <span class="badge bg-info"><i class="bi bi-capsule"></i> Ongoing: <?= $ongoing ?></span>
  <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Completed: <?= $completed ?></span>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Pet</th>
          <?php if ($me['role'] !== 'user'): ?><th>Owner</th><?php endif; ?>
          <th>Medication</th>
          <th>Dosage</th>
          <th>Frequency</th>
          <th>Period</th>
          <th>Status</th>
          <?php if ($canEdit): ?><th class="text-end"></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="9">
              <div class="empty-state">
                <i class="bi bi-capsule"></i>
                <p>No medication records yet.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['pet_name']) ?></td>
            <?php if ($me['role'] !== 'user'): ?><td><?= e($r['owner']) ?></td><?php endif; ?>
            <td><?= e($r['medication_name']) ?></td>
            <td><?= e($r['dosage'] ?: '–') ?></td>
            <td><?= e($r['frequency'] ?: '–') ?></td>
            <td class="small">
              <?= e(date('M d, Y', strtotime($r['start_date']))) ?>
              →
              <?= $r['end_date'] ? e(date('M d, Y', strtotime($r['end_date']))) : '–' ?>
            </td>
            <td><?= status_badge($r['status']) ?></td>
            <?php if ($canEdit): ?>
              <td class="text-end">
                <div class="btn-group-icons">
                  <a href="?action=edit&id=<?= $r['id'] ?>" class="icon-btn edit" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                  <a href="#" class="icon-btn delete" title="Delete" data-delete-url="?action=delete&id=<?= $r['id'] ?>" data-delete-msg="Are you sure you want to delete this medication record?"><i class="bi bi-trash-fill"></i></a>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'includes/footer.php'; ?>