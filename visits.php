<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$canEdit = can_edit_medical();
$action = $_GET['action'] ?? 'list';

if (!$canEdit && in_array($action, ['add','edit','delete'], true)) {
    flash('error', 'Only the Veterinarian can manage veterinary visits.');
    redirect(BASE_URL . 'visits.php');
}

// ADD
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $petId = (int)$_POST['pet_id'];
    $stmt = $pdo->prepare("INSERT INTO visits (pet_id,visit_date,reason,symptoms,diagnosis,treatment,notes,status,created_by) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $petId,
        $_POST['visit_date'],
        trim($_POST['reason']),
        trim($_POST['symptoms'] ?? ''),
        trim($_POST['diagnosis'] ?? ''),
        trim($_POST['treatment'] ?? ''),
        trim($_POST['notes'] ?? ''),
        $_POST['status'],
        $me['id'],
    ]);
    $o = $pdo->prepare("SELECT owner_id, name FROM pets WHERE id=?");
    $o->execute([$petId]);
    $p = $o->fetch();
    notify($pdo, $p['owner_id'], 'Veterinary Visit Recorded', "A visit was recorded for {$p['name']}.", BASE_URL.'visits.php');
    log_activity($pdo, $me['id'], $me['role'], 'Recorded a veterinary visit for '.$p['name'], $petId);
    flash('success', 'Visit recorded.');
    redirect(BASE_URL.'visits.php');
}

// EDIT
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("UPDATE visits SET visit_date=?, reason=?, symptoms=?, diagnosis=?, treatment=?, notes=?, status=? WHERE id=?");
    $stmt->execute([
        $_POST['visit_date'],
        trim($_POST['reason']),
        trim($_POST['symptoms'] ?? ''),
        trim($_POST['diagnosis'] ?? ''),
        trim($_POST['treatment'] ?? ''),
        trim($_POST['notes'] ?? ''),
        $_POST['status'],
        $id,
    ]);
    log_activity($pdo, $me['id'], $me['role'], 'Updated visit #'.$id);
    flash('success', 'Visit updated.');
    redirect(BASE_URL.'visits.php');
}

// DELETE
if ($action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM visits v JOIN pets p ON v.pet_id=p.id WHERE v.id=?");
    $row->execute([$id]);
    $rec = $row->fetch();
    $pdo->prepare("DELETE FROM visits WHERE id=?")->execute([$id]);
    if ($rec) {
        log_activity($pdo, $me['id'], $me['role'], 'Deleted visit for '.$rec['pet_name'], $rec['pet_id']);
    }
    flash('success', 'Visit deleted.');
    redirect(BASE_URL.'visits.php');
}

// FETCH
$pets = $pdo->query("SELECT p.id, p.name, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id ORDER BY p.name")->fetchAll();

if ($me['role'] === 'user') {
    $stmt = $pdo->prepare("SELECT v.*, p.name AS pet_name FROM visits v JOIN pets p ON v.pet_id=p.id WHERE p.owner_id=? ORDER BY v.visit_date DESC");
    $stmt->execute([$me['id']]);
} else {
    $stmt = $pdo->query("SELECT v.*, p.name AS pet_name, u.full_name AS owner FROM visits v JOIN pets p ON v.pet_id=p.id JOIN users u ON p.owner_id=u.id ORDER BY v.visit_date DESC");
}
$rows = $stmt->fetchAll();

$edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM visits WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $edit = $stmt->fetch();
}

$scheduled = $completed = $cancelled = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Scheduled') $scheduled++;
    if ($r['status'] === 'Completed') $completed++;
    if ($r['status'] === 'Cancelled') $cancelled++;
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-clipboard2-pulse-fill"></i>
    <h3>Veterinary Visits</h3>
  </div>
  <?php if ($canEdit): ?>
    <a href="?action=add" class="btn btn-paw"><i class="bi bi-plus-lg"></i> Record Visit</a>
  <?php endif; ?>
</div>

<?php if ($canEdit && ($action === 'add' || $edit)): ?>
<div class="card mb-3">
  <div class="card-header">
    <i class="bi bi-<?= $edit ? 'pencil-fill' : 'plus-circle-fill' ?>"></i>
    <?= $edit ? 'Edit Visit' : 'Record New Visit' ?>
  </div>
  <div class="card-body">
    <form method="post" action="visits.php?action=<?= $edit ? 'edit' : 'add' ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
      <div class="row g-2">
        <?php if (!$edit): ?>
        <div class="col-md-4">
          <label class="form-label">Pet *</label>
          <select name="pet_id" class="form-select" required>
            <?php foreach ($pets as $p): ?>
              <option value="<?= $p['id'] ?>" <?= (($_GET['pet_id'] ?? 0) == $p['id']) ? 'selected' : '' ?>>
                <?= e($p['name']) ?> (<?= e($p['owner']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="col-md-4">
          <label class="form-label">Visit Date &amp; Time *</label>
          <input type="datetime-local" name="visit_date" class="form-control" required value="<?= e($edit ? date('Y-m-d\TH:i', strtotime($edit['visit_date'])) : date('Y-m-d\TH:i')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Scheduled','Completed','Cancelled'] as $s): ?>
              <option <?= ($edit['status'] ?? 'Completed') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Reason for Visit *</label>
          <input name="reason" class="form-control" required value="<?= e($edit['reason'] ?? '') ?>" placeholder="Annual checkup, skin problem, deworming...">
        </div>
        <div class="col-md-6">
          <label class="form-label">Symptoms</label>
          <textarea name="symptoms" class="form-control" rows="2" placeholder="What the owner observed..."><?= e($edit['symptoms'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Diagnosis</label>
          <textarea name="diagnosis" class="form-control" rows="2" placeholder="Vet's diagnosis..."><?= e($edit['diagnosis'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Treatment</label>
          <textarea name="treatment" class="form-control" rows="2" placeholder="Treatment applied..."><?= e($edit['treatment'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes..."><?= e($edit['notes'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> <?= $edit ? 'Update' : 'Save Visit' ?></button>
        <a href="visits.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($rows): ?>
<div class="d-flex gap-2 mb-3 flex-wrap">
  <span class="badge bg-warning"><i class="bi bi-calendar2-check"></i> Scheduled: <?= $scheduled ?></span>
  <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Completed: <?= $completed ?></span>
  <span class="badge bg-secondary"><i class="bi bi-x-circle"></i> Cancelled: <?= $cancelled ?></span>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Pet</th>
          <?php if ($me['role'] !== 'user'): ?><th>Owner</th><?php endif; ?>
          <th>Reason</th>
          <th>Diagnosis</th>
          <th>Status</th>
          <?php if ($canEdit): ?><th class="text-end"></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-clipboard2-x"></i>
                <p>No visit records yet.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="small"><?= e(date('M d, Y g:i A', strtotime($r['visit_date']))) ?></td>
            <td class="fw-semibold"><?= e($r['pet_name']) ?></td>
            <?php if ($me['role'] !== 'user'): ?><td><?= e($r['owner']) ?></td><?php endif; ?>
            <td><?= e($r['reason']) ?></td>
            <td class="small text-muted"><?= e($r['diagnosis'] ?: '–') ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <?php if ($canEdit): ?>
              <td class="text-end">
                <div class="btn-group-icons">
                  <a href="?action=edit&id=<?= $r['id'] ?>" class="icon-btn edit" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                  <a href="#" class="icon-btn delete" title="Delete" data-delete-url="?action=delete&id=<?= $r['id'] ?>" data-delete-msg="Are you sure you want to delete this visit record?"><i class="bi bi-trash-fill"></i></a>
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