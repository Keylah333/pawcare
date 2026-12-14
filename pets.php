<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
$role = $me['role'];
$myId = $me['id'];
$action = $_GET['action'] ?? 'list';

// Add pet (users only)
if ($role === 'user' && $action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    if ($name === '' || $species === '') {
        flash('error', 'Name and species are required.');
        redirect(BASE_URL.'pets.php?action=add');
    }
    $photo = upload_image($_FILES['photo'] ?? null, 'pet');
    $stmt = $pdo->prepare("INSERT INTO pets (owner_id,name,species,breed,gender,birthdate,color,weight,photo,notes,request_vaccination,request_vaccine_name,request_vaccine_remarks,request_medication,request_medication_name,request_medication_reason) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $myId, $name, $species,
        $_POST['breed'] ?? null, $_POST['gender'] ?? null,
        $_POST['birthdate'] ?: null, $_POST['color'] ?? null,
        $_POST['weight'] ?: null, $photo, $_POST['notes'] ?? null,
        isset($_POST['request_vaccination']) ? 1 : 0,
        $_POST['request_vaccine_name'] ?? null,
        $_POST['request_vaccine_remarks'] ?? null,
        isset($_POST['request_medication']) ? 1 : 0,
        $_POST['request_medication_name'] ?? null,
        $_POST['request_medication_reason'] ?? null,
    ]);
    $petId = $pdo->lastInsertId();
    log_activity($pdo, $myId, $role, 'Registered a new pet: '.$name, $petId);

    // Notify vets
    $msg = "{$me['full_name']} registered a new pet: {$name} ({$species})";
    if (!empty($_POST['request_vaccination'])) $msg .= " — requested vaccination info";
    if (!empty($_POST['request_medication']))  $msg .= " — requested medication info";
    notify_vets($pdo, 'New Pet Registered', $msg, BASE_URL.'pets.php');

    flash('success', 'Pet registered successfully.');
    redirect(BASE_URL.'pets.php');
}

// Edit pet (users only, own pets)
if ($role === 'user' && $action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("SELECT * FROM pets WHERE id=? AND owner_id=?");
    $stmt->execute([$id, $myId]);
    $pet = $stmt->fetch();
    if (!$pet) {
        flash('error', 'Pet not found or access denied.');
        redirect(BASE_URL.'pets.php');
    }
    $photo = $pet['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $p = upload_image($_FILES['photo'], 'pet');
        if ($p) $photo = $p;
    }
    $stmt = $pdo->prepare("UPDATE pets SET name=?,species=?,breed=?,gender=?,birthdate=?,color=?,weight=?,photo=?,notes=? WHERE id=?");
    $stmt->execute([
        trim($_POST['name']), trim($_POST['species']), $_POST['breed'] ?? null,
        $_POST['gender'] ?? null, $_POST['birthdate'] ?: null, $_POST['color'] ?? null,
        $_POST['weight'] ?: null, $photo, $_POST['notes'] ?? null, $id,
    ]);
    log_activity($pdo, $myId, $role, 'Updated pet: '.$_POST['name'], $id);
    flash('success', 'Pet updated.');
    redirect(BASE_URL.'pets.php');
}

// Delete pet (users only, own pets)
if ($role === 'user' && $action === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT name FROM pets WHERE id=? AND owner_id=?");
    $stmt->execute([$id, $myId]);
    $pet = $stmt->fetch();
    if ($pet) {
        $pdo->prepare("DELETE FROM pets WHERE id=? AND owner_id=?")->execute([$id, $myId]);
        log_activity($pdo, $myId, $role, 'Deleted pet: '.$pet['name']);
        flash('success', 'Pet deleted.');
    }
    redirect(BASE_URL.'pets.php');
}

// FETCH
if ($role === 'user') {
    $stmt = $pdo->prepare("SELECT p.*, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id WHERE p.owner_id=? ORDER BY p.created_at DESC");
    $stmt->execute([$myId]);
} else {
    $stmt = $pdo->query("SELECT p.*, u.full_name AS owner FROM pets p JOIN users u ON p.owner_id=u.id ORDER BY p.created_at DESC");
}
$pets = $stmt->fetchAll();

// For edit form
$editPet = null;
if ($role === 'user' && $action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM pets WHERE id=? AND owner_id=?");
    $stmt->execute([(int)$_GET['id'], $myId]);
    $editPet = $stmt->fetch();
}

include 'includes/header.php';
?>

<div class="page-head">
  <div class="title">
    <i class="bi bi-paw-fill"></i>
    <h3>Pets</h3>
  </div>
  <?php if ($role === 'user'): ?>
    <a href="?action=add" class="btn btn-paw"><i class="bi bi-plus-lg"></i> Add Pet</a>
  <?php endif; ?>
</div>

<?php if ($role === 'user' && $action === 'add'): ?>
<div class="card mb-4">
  <div class="card-header"><i class="bi bi-plus-circle-fill"></i> Register New Pet</div>
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <div class="row g-2">
        <div class="col-md-6"><label class="form-label">Pet Name *</label><input name="name" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Species *</label><input name="species" class="form-control" placeholder="Dog, Cat, Bird..." required></div>
        <div class="col-md-4"><label class="form-label">Breed</label><input name="breed" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Gender</label>
          <select name="gender" class="form-select"><option value="">--</option><option>Male</option><option>Female</option></select>
        </div>
        <div class="col-md-4"><label class="form-label">Birthdate</label><input type="date" name="birthdate" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Color</label><input name="color" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Weight (kg)</label><input type="number" step="0.01" name="weight" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Photo (JPG/PNG)</label><input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control"></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
      </div>
      <hr>
      <h6 class="fw-bold mb-2"><i class="bi bi-clipboard2-heart-fill"></i> Optional Healthcare Requests</h6>
      <div class="row g-2">
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="request_vaccination" id="rqVax">
            <label class="form-check-label fw-semibold" for="rqVax">Request Vaccination Information</label>
          </div>
          <input name="request_vaccine_name" class="form-control mt-2" placeholder="Vaccine name/type (optional)">
          <textarea name="request_vaccine_remarks" class="form-control mt-2" rows="2" placeholder="Additional remarks (optional)"></textarea>
        </div>
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="request_medication" id="rqMed">
            <label class="form-check-label fw-semibold" for="rqMed">Request Medication Information</label>
          </div>
          <input name="request_medication_name" class="form-control mt-2" placeholder="Medication name/type (optional)">
          <textarea name="request_medication_reason" class="form-control mt-2" rows="2" placeholder="Reason / remarks (optional)"></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> Save Pet</button>
        <a href="pets.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($editPet): ?>
<div class="card mb-4">
  <div class="card-header"><i class="bi bi-pencil-fill"></i> Edit Pet: <?= e($editPet['name']) ?></div>
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $editPet['id'] ?>">
      <div class="row g-2">
        <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="<?= e($editPet['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Species</label><input name="species" class="form-control" value="<?= e($editPet['species']) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Breed</label><input name="breed" class="form-control" value="<?= e($editPet['breed']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">--</option>
            <option <?= $editPet['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
            <option <?= $editPet['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Birthdate</label><input type="date" name="birthdate" class="form-control" value="<?= e($editPet['birthdate']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Color</label><input name="color" class="form-control" value="<?= e($editPet['color']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Weight</label><input name="weight" class="form-control" value="<?= e($editPet['weight']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Replace Photo</label><input type="file" name="photo" class="form-control"></div>
        <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"><?= e($editPet['notes']) ?></textarea></div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-paw"><i class="bi bi-check-lg"></i> Update</button>
        <a href="pets.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <?php if (!$pets): ?>
    <div class="col-12">
      <div class="empty-state">
        <i class="bi bi-paw"></i>
        <p>No pets registered yet.</p>
      </div>
    </div>
  <?php endif; ?>
  <?php foreach ($pets as $p): ?>
    <div class="col-md-6 col-lg-4 col-xl-3">
      <div class="card pet-card">
        <img src="<?= pet_photo_url($p['photo']) ?>" class="card-img-top pet-img" alt="<?= e($p['name']) ?>">
        <div class="card-body">
          <h5 class="card-title"><?= e($p['name']) ?></h5>
          <div class="mb-2">
            <span class="pet-species-badge"><?= e($p['species']) ?></span>
            <?php if ($p['breed']): ?><span class="text-muted small ms-1"><?= e($p['breed']) ?></span><?php endif; ?>
          </div>
          <?php if ($role !== 'user'): ?>
            <div class="owner-tag mb-2"><i class="bi bi-person-fill"></i> <?= e($p['owner']) ?></div>
          <?php endif; ?>
          <div class="pet-actions">
            <a href="pet_view.php?id=<?= $p['id'] ?>" class="btn btn-paw btn-sm w-100"><i class="bi bi-eye-fill"></i> View Profile</a>
            <?php if ($role === 'user'): ?>
              <div class="d-flex gap-2 mt-2">
                <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary flex-fill"><i class="bi bi-pencil-fill"></i> Edit</a>
                <a href="#" data-delete-url="?action=delete&id=<?= $p['id'] ?>" data-delete-msg="Are you sure you want to delete this pet? All their medical records will also be deleted." class="btn btn-sm btn-outline-danger flex-fill"><i class="bi bi-trash-fill"></i> Delete</a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>