<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$canEdit = can_edit_medical();
$action = $_GET['action'] ?? 'list';

if (!$canEdit && in_array($action, ['add','edit','delete','status'], true)) {
    flash('error', 'Only the Veterinarian can manage schedules.');
    redirect(BASE_URL . 'schedules.php');
}

if ($canEdit) {
    // ADD
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $petId = (int)$_POST['pet_id'];
        $o = $pdo->prepare("SELECT owner_id, name FROM pets WHERE id=?");
        $o->execute([$petId]);
        $p = $o->fetch();
        $stmt = $pdo->prepare("INSERT INTO schedules (pet_id,owner_id,schedule_date,purpose,description,status,created_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $petId,
            $p['owner_id'],
            $_POST['schedule_date'],
            trim($_POST['purpose']),
            trim($_POST['description'] ?? ''),
            'Upcoming',
            $me['id'],
        ]);
        notify($pdo, $p['owner_id'], 'New Schedule Created',
            "Schedule for {$p['name']}: {$_POST['purpose']} on " . date('M d, Y g:i A', strtotime($_POST['schedule_date'])),
            BASE_URL.'schedules.php');
        log_activity($pdo, $me['id'], $me['role'], 'Created a schedule for '.$p['name'], $petId);
        flash('success', 'Schedule created.');
        redirect(BASE_URL.'schedules.php');
    }

    // EDIT
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE schedules SET schedule_date=?, purpose=?, description=?, status=? WHERE id=?");
        $stmt->execute([
            $_POST['schedule_date'],
            trim($_POST['purpose']),
            trim($_POST['description'] ?? ''),
            $_POST['status'],
            $id,
        ]);
        $s = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id WHERE s.id=?");
        $s->execute([$id]);
        $sch = $s->fetch();
        if ($sch) {
            notify($pdo, $sch['owner_id'], 'Schedule Updated',
                "The schedule for {$sch['pet_name']} has been updated to " . date('M d, Y g:i A', strtotime($_POST['schedule_date'])),
                BASE_URL.'schedules.php');
        }
        log_activity($pdo, $me['id'], $me['role'], 'Updated schedule #'.$id);
        flash('success', 'Schedule updated.');
        redirect(BASE_URL.'schedules.php');
    }

    // DELETE
    if ($action === 'delete' && isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $row = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id WHERE s.id=?");
        $row->execute([$id]);
        $rec = $row->fetch();
        if ($rec) {
            notify($pdo, $rec['owner_id'], 'Schedule Cancelled',
                "The schedule for {$rec['pet_name']} on " . date('M d, Y g:i A', strtotime($rec['schedule_date'])) . " has been cancelled.",
                BASE_URL.'schedules.php');
        }
        $pdo->prepare("DELETE FROM schedules WHERE id=?")->execute([$id]);
        if ($rec) {
            log_activity($pdo, $me['id'], $me['role'], 'Deleted schedule for '.$rec['pet_name'], $rec['pet_id']);
        }
        flash('success', 'Schedule deleted.');
        redirect(BASE_URL.'schedules.php');
    }

    // CHANGE STATUS (Complete/Cancel)
    if ($action === 'status' && isset($_GET['id'], $_GET['s'])) {
        $id = (int)$_GET['id'];
        $newStatus = $_GET['s'];
        if (in_array($newStatus, ['Upcoming','Completed','Cancelled'], true)) {
            $pdo->prepare("UPDATE schedules SET status=? WHERE id=?")->execute([$newStatus, $id]);
            $row = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id WHERE s.id=?");
            $row->execute([$id]);
            $rec = $row->fetch();
            if ($rec) {
                notify($pdo, $rec['owner_id'], 'Schedule '.$newStatus,
                    "Schedule for {$rec['pet_name']} ({$rec['purpose']}) is now {$newStatus}.",
                    BASE_URL.'schedules.php');
                log_activity($pdo, $me['id'], $me['role'], "Marked schedule as $newStatus for ".$rec['pet_name'], $rec['pet_id']);
            }
            flash('success', "Schedule marked as $newStatus.");
        }
        redirect(BASE_URL.'schedules.php');
    }
}

// FETCH
if ($me['role'] === 'user') {
    $stmt = $pdo->prepare("SELECT s.*, p.name AS pet_name FROM schedules s JOIN pets p ON s.pet_id=p.id WHERE s.owner_id=? ORDER BY s.schedule_date DESC");
    $stmt->execute([$me['id']]);
} else {
    $stmt = $pdo->query("SELECT s.*, p.name AS pet_name, u.full_name AS owner FROM schedules s JOIN pets p ON s.pet_id=p.id JOIN users u ON s.owner_id=u.id ORDER BY s.schedule_date DESC");
}
$rows = $stmt->fetchAll();

$pets = $pdo->query("SELECT p.id, p.name, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id ORDER BY p.name")->fetchAll();

$edit = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM schedules WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $edit = $stmt->fetch();
}

$upcoming = $completed = $cancelled = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Upcoming')  $upcoming++;
    if ($r['status'] === 'Completed') $completed++;
    if ($r['status'] === 'Cancelled') $cancelled++;
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-calendar2-heart-fill"></i>
    <h3>Schedules</h3>
  </div>
  <?php if ($canEdit): ?>
    <a href="?action=add" class="btn btn-paw"><i class="bi bi-plus-lg"></i> Create Schedule</a>
  <?php endif; ?>
</div>

<?php if ($canEdit && ($action === 'add' || $edit)): ?>
<div class="card mb-3">
  <div class="card-header">
    <i class="bi bi-<?= $edit ? 'pencil-fill' : 'plus-circle-fill' ?>"></i>
    <?= $edit ? 'Edit Schedule' : 'Create New Schedule' ?>
  </div>
  <div class="card-body">
    <form method="post" action="schedules.php?action=<?= $edit ? 'edit' : 'add' ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
      <div class="row g-2">
        <?php if (!$edit): ?>
        <div class="col-md-6">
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
        <div class="col-md-<?= $edit ? '4' : '6' ?>">
          <label class="form-label">Date &amp; Time *</label>
          <input type="datetime-local" name="schedule_date" class="form-control" required
            value="<?= e($edit ? date('Y-m-d\TH:i', strtotime($edit['schedule_date'])) : date('Y-m-d\TH:i')) ?>">
        </div>
        <?php if ($edit): ?>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Upcoming','Completed','Cancelled'] as $s): ?>
              <option <?= ($edit['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="col-12">
          <label class="form-label">Purpose *</label>
          <input name="purpose" class="form-control" required value="<?= e($edit['purpose'] ?? '') ?>" placeholder="Vaccination follow-up, grooming, checkup...">
        </div>
        <div class="col-12">
          <label class="form-label">Description / Instructions</label>
          <textarea name="description" class="form-control" rows="2" placeholder="Bring previous records, fasting required..."><?= e($edit['description'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> <?= $edit ? 'Update' : 'Create Schedule' ?></button>
        <a href="schedules.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($rows): ?>
<div class="d-flex gap-2 mb-3 flex-wrap">
  <span class="badge bg-warning"><i class="bi bi-calendar2-check"></i> Upcoming: <?= $upcoming ?></span>
  <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Completed: <?= $completed ?></span>
  <span class="badge bg-secondary"><i class="bi bi-x-circle"></i> Cancelled: <?= $cancelled ?></span>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Date &amp; Time</th>
          <th>Pet</th>
          <?php if ($me['role'] !== 'user'): ?><th>Owner</th><?php endif; ?>
          <th>Purpose</th>
          <th>Status</th>
          <?php if ($canEdit): ?><th class="text-end"></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="6">
              <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <p>No schedules yet.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="small"><?= e(date('M d, Y g:i A', strtotime($r['schedule_date']))) ?></td>
            <td class="fw-semibold"><?= e($r['pet_name']) ?></td>
            <?php if ($me['role'] !== 'user'): ?><td><?= e($r['owner']) ?></td><?php endif; ?>
            <td><?= e($r['purpose']) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <?php if ($canEdit): ?>
              <td class="text-end">
                <div class="btn-group-icons">
                  <?php if ($r['status'] === 'Upcoming'): ?>
                    <a href="?action=status&id=<?= $r['id'] ?>&s=Completed" class="icon-btn success" title="Mark as Completed"><i class="bi bi-check-lg"></i></a>
                    <a href="?action=status&id=<?= $r['id'] ?>&s=Cancelled" class="icon-btn warn" title="Cancel Schedule"><i class="bi bi-x-lg"></i></a>
                  <?php endif; ?>
                  <a href="?action=edit&id=<?= $r['id'] ?>" class="icon-btn edit" title="Edit"><i class="bi bi-pencil-fill"></i></a>
                  <a href="#" class="icon-btn delete" title="Delete" data-delete-url="?action=delete&id=<?= $r['id'] ?>" data-delete-msg="Are you sure you want to delete this schedule? The owner will be notified."><i class="bi bi-trash-fill"></i></a>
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