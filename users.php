<?php
require_once 'includes/auth.php';
require_role('admin');
$me = current_user($pdo);

// EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target) {
        flash('error', 'User not found.');
    } elseif ($target['role'] === 'veterinarian' && (int)$id !== (int)$me['id']) {
        flash('error', 'The Pawcare veterinarian account cannot be edited from here.');
    } else {
        $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=? WHERE id=?")
            ->execute([$name, $email, $phone, $address, $id]);
        log_activity($pdo, $me['id'], 'admin', 'Updated user #'.$id);
        flash('success', 'User updated.');
    }
    redirect(BASE_URL.'users.php');
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$me['id']) {
        flash('error', 'You cannot delete your own account.');
    } else {
        $u = $pdo->prepare("SELECT * FROM users WHERE id=?");
        $u->execute([$id]);
        $u = $u->fetch();
        if ($u && $u['role'] === 'veterinarian') {
            flash('error', 'Cannot delete the Pawcare veterinarian account.');
        } elseif ($u) {
            $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
            log_activity($pdo, $me['id'], 'admin', 'Deleted user: '.$u['full_name']);
            flash('success', 'User deleted.');
        }
    }
    redirect(BASE_URL.'users.php');
}

// FETCH
$rows = $pdo->query("
    SELECT u.*,
      (SELECT COUNT(*) FROM pets WHERE owner_id=u.id) AS pet_count,
      (SELECT COUNT(*) FROM vaccinations v JOIN pets p ON v.pet_id=p.id WHERE p.owner_id=u.id) AS vax_count
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

// Stats
$totalUsers = count($rows);
$adminCount = $vetCount = $userCount = 0;
foreach ($rows as $r) {
    if ($r['role'] === 'admin')        $adminCount++;
    if ($r['role'] === 'veterinarian') $vetCount++;
    if ($r['role'] === 'user')         $userCount++;
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-people-fill"></i>
    <h3>User Management</h3>
  </div>
</div>

<div class="d-flex gap-2 mb-3 flex-wrap">
  <span class="badge bg-info"><i class="bi bi-people-fill"></i> Total: <?= $totalUsers ?></span>
  <span class="badge bg-warning"><i class="bi bi-shield-fill"></i> Admins: <?= $adminCount ?></span>
  <span class="badge bg-success"><i class="bi bi-heart-pulse-fill"></i> Vets: <?= $vetCount ?></span>
  <span class="badge bg-secondary"><i class="bi bi-person-fill"></i> Pet Owners: <?= $userCount ?></span>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Role</th>
          <th>Pets</th>
          <th>Joined</th>
          <th class="text-end"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-people"></i>
                <p>No users found.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        <?php foreach ($rows as $u): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="avatar-circle"><?= strtoupper(substr($u['full_name'], 0, 1)) ?></span>
                <div>
                  <div class="fw-semibold"><?= e($u['full_name']) ?></div>
                  <?php if ($u['id'] == $me['id']): ?>
                    <span class="small text-muted">(You)</span>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['phone'] ?: '–') ?></td>
            <td>
              <?php
              $roleClass = 'bg-info';
              if ($u['role'] === 'admin') $roleClass = 'bg-warning';
              elseif ($u['role'] === 'veterinarian') $roleClass = 'bg-success';
              ?>
              <span class="badge <?= $roleClass ?>"><?= e($u['role']) ?></span>
            </td>
            <td><?= (int)$u['pet_count'] ?></td>
            <td class="small"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
            <td class="text-end">
              <div class="btn-group-icons">
                <?php if ($u['role'] !== 'veterinarian'): ?>
                  <button class="icon-btn edit edit-user-btn" title="Edit"
                    data-id="<?= $u['id'] ?>"
                    data-name="<?= e($u['full_name']) ?>"
                    data-email="<?= e($u['email']) ?>"
                    data-phone="<?= e($u['phone']) ?>"
                    data-address="<?= e($u['address']) ?>">
                    <i class="bi bi-pencil-fill"></i>
                  </button>
                <?php endif; ?>
                <?php if ($u['role'] !== 'veterinarian' && $u['id'] != $me['id']): ?>
                  <a href="#" class="icon-btn delete" title="Delete"
                    data-delete-url="?delete=<?= $u['id'] ?>"
                    data-delete-msg="Are you sure you want to delete this user? All their pets and records will also be deleted.">
                    <i class="bi bi-trash-fill"></i>
                  </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-pencil-fill"></i> Edit User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="edit_user" value="1">
          <input type="hidden" name="id" id="editId">
          <div class="mb-2">
            <label class="form-label">Full Name</label>
            <input name="full_name" id="editName" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Email</label>
            <input type="email" name="email" id="editEmail" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Phone</label>
            <input name="phone" id="editPhone" class="form-control">
          </div>
          <div class="mb-2">
            <label class="form-label">Address</label>
            <input name="address" id="editAddress" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-paw"><i class="bi bi-check-lg"></i> Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.edit-user-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('editId').value = btn.dataset.id;
    document.getElementById('editName').value = btn.dataset.name;
    document.getElementById('editEmail').value = btn.dataset.email;
    document.getElementById('editPhone').value = btn.dataset.phone;
    document.getElementById('editAddress').value = btn.dataset.address;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
  });
});
</script>

<?php include 'includes/footer.php'; ?>