<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$canEdit = can_edit_medical();
$action = $_GET['action'] ?? 'list';

// Block write actions for non-vets
if (!$canEdit && in_array($action, ['add','edit','delete'], true)) {
    flash('error', 'Only the Veterinarian can modify medical records.');
    redirect(BASE_URL . 'vaccinations.php');
}

// ADD
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $petId = (int)$_POST['pet_id'];
    $stmt = $pdo->prepare("INSERT INTO vaccinations (pet_id,vaccine_name,date_administered,next_due_date,status,notes,created_by) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([
        $petId,
        trim($_POST['vaccine_name']),
        $_POST['date_administered'],
        $_POST['next_due_date'] ?: null,
        $_POST['status'],
        trim($_POST['notes'] ?? ''),
        $me['id'],
    ]);
    $o = $pdo->prepare("SELECT owner_id, name FROM pets WHERE id=?");
    $o->execute([$petId]);
    $p = $o->fetch();
    notify($pdo, $p['owner_id'], 'New Vaccination Recorded', "A vaccination was added for {$p['name']}.", BASE_URL.'vaccinations.php');
    log_activity($pdo, $me['id'], $me['role'], 'Added vaccination for '.$p['name'], $petId);
    flash('success', 'Vaccination added.');
    redirect(BASE_URL.'vaccinations.php');
}

// EDIT
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("UPDATE vaccinations SET vaccine_name=?, date_administered=?, next_due_date=?, status=?, notes=? WHERE id=?");
    $stmt->execute([
        trim($_POST['vaccine_name']),
        $_POST['date_administered'],
        $_POST['next_due_date'] ?: null,
        $_POST['status'],
        trim($_POST['notes'] ?? ''),
        $id,
    ]);
    log_activity($pdo, $me['id'], $me['role'], 'Updated vaccination #'.$id);
    flash('success', 'Vaccination updated.');
    redirect(BASE_URL.'vaccinations.php');
}

// DELETE
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM vaccinations v JOIN pets p ON v.pet_id=p.id WHERE v.id=?");
    $row->execute([$id]);
    $rec = $row->fetch();
    $pdo->prepare("DELETE FROM vaccinations WHERE id=?")->execute([$id]);
    if ($rec) {
        log_activity($pdo, $me['id'], $me['role'], 'Deleted vaccination for '.$rec['pet_name'], $rec['pet_id']);
    }
    flash('success', 'Vaccination deleted.');
    redirect(BASE_URL.'vaccinations.php');
}

// FETCH
$pets = $pdo->query("SELECT p.id, p.name, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id ORDER BY p.name")->fetchAll();

if ($me['role'] === 'user') {
    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM vaccinations v JOIN pets p ON v.pet_id=p.id WHERE p.owner_id=? ORDER BY v.date_administered DESC");
    $stmt->execute([$me['id']]);
} else {
    $stmt = $pdo->query("SELECT v.*, p.name AS pet_name, u.full_name AS owner FROM vaccinations v JOIN pets p ON v.pet_id=p.id JOIN users u ON p.owner_id=u.id ORDER BY v.date_administered DESC");
}
$rows = $stmt->fetchAll();

// Load edit record
$edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM vaccinations WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $edit = $stmt->fetch();
}

// Stats for header badges
$upcoming = $overdue = $completed = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Upcoming')  $upcoming++;
    if ($r['status'] === 'Overdue')   $overdue++;
    if ($r['status'] === 'Completed') $completed++;
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-shield-fill-plus"></i>
    <h3>Vaccinations</h3>
  </div>
  <?php if ($canEdit): ?>
    <a href="?action=add" class="btn btn-paw"><i class="bi bi-plus-lg"></i> Add Vaccination</a>
  <?php endif; ?>
</div>

<?php if ($canEdit && ($action === 'add' || $edit)): ?>
<div class="card mb-3">
  <div class="card-header">
    <i class="bi bi-<?= $edit ? 'pencil-fill' : 'plus-circle-fill' ?>"></i>
    <?= $edit ? 'Edit Vaccination' : 'New Vaccination Record' ?>
  </div>
  <div class="card-body">
    <form method="post" action="vaccinations.php?action=<?= $edit ? 'edit' : 'add' ?>">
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
          <label class="form-label">Vaccine Name *</label>
          <input name="vaccine_name" class="form-control" required value="<?= e($edit['vaccine_name'] ?? '') ?>" placeholder="Rabies, Distemper, FVRCP...">
        </div>
        <div class="col-md-4">
          <label class="form-label">Date Administered *</label>
          <input type="date" name="date_administered" class="form-control" required value="<?= e($edit['date_administered'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Next Due Date</label>
          <input type="date" name="next_due_date" class="form-control" value="<?= e($edit['next_due_date'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Upcoming','Completed','Overdue'] as $s): ?>
              <option <?= ($edit['status'] ?? 'Completed') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Notes</label>
          <input name="notes" class="form-control" value="<?= e($edit['notes'] ?? '') ?>" placeholder="Optional notes">
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> <?= $edit ? 'Update' : 'Add Record' ?></button>
        <a href="vaccinations.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($rows): ?>
<div class="d-flex gap-2 mb-3 flex-wrap">
  <span class="badge bg-warning"><i class="bi bi-clock-history"></i> Upcoming: <?= $upcoming ?></span>
  <span class="badge bg-info"><i class="bi bi-check-circle-fill"></i> Completed: <?= $completed ?></span>
  <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill"></i> Overdue: <?= $overdue ?></span>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Pet</th>
          <?php if ($me['role'] !== 'user'): ?><th>Owner</th><?php endif; ?>
          <th>Vaccine</th>
          <th>Date</th>
          <th>Next Due</th>
          <th>Status</th>
          <?php if ($canEdit): ?><th class="text-end"></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="8">
              <div class="empty-state">
                <i class="bi bi-shield-slash"></i>
                <p>No vaccination records yet.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['pet_name']) ?></td>
            <?php if ($me['role'] !== 'user'): ?><td><?= e($r['owner']) ?></td><?php endif; ?>
            <td><?= e($r['vaccine_name']) ?></td>
            <td class="small"><?= e(date('M d, Y', strtotime($r['date_administered']))) ?></td>
            <td class="small"><?= $r['next_due_date'] ? e(date('M d, Y', strtotime($r['next_due_date']))) : '–' ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <?php if ($canEdit): ?>
              <td class="text-end">
                <div class="btn-group-icons">
                  <a href="?action=edit&id=<?= $r['id'] ?>" class="icon-btn edit" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                  <a href="#" class="icon-btn delete" title="Delete" data-delete-url="?action=delete&id=<?= $r['id'] ?>" data-delete-msg="Are you sure you want to delete this vaccination record?"><i class="bi bi-trash-fill"></i></a>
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