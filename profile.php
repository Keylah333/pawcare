<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $photo = $me['profile_photo'];
    if (!empty($_FILES['photo']['name'])) { $p = upload_image($_FILES['photo'], 'user'); if ($p) $photo = $p; }
    $pdo->prepare("UPDATE users SET full_name=?, phone=?, address=?, profile_photo=? WHERE id=?")
        ->execute([$_POST['full_name'],$_POST['phone'],$_POST['address'],$photo,$me['id']]);
    flash('success','Profile updated.'); redirect(BASE_URL.'profile.php');
}
$me = current_user($pdo);
include 'includes/header.php';
?>
<h3 class="fw-bold mb-3"><i class="bi bi-person text-pink"></i> My Profile</h3>
<div class="card border-0 shadow-sm"><div class="card-body">
  <div class="d-flex align-items-center gap-3 mb-4">
    <?php if ($me['profile_photo']): ?><img src="<?= UPLOAD_URL.e($me['profile_photo']) ?>" class="rounded-circle" style="width:80px;height:80px;object-fit:cover">
    <?php else: ?><span class="avatar-circle-lg"><?= strtoupper(substr($me['full_name'],0,1)) ?></span><?php endif; ?>
    <div>
      <div class="fw-bold fs-5"><?= e($me['full_name']) ?></div>
      <div class="text-muted"><?= e($me['email']) ?> • <span class="badge bg-soft-teal text-dark"><?= e($me['role']) ?></span></div>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data">
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Full Name</label><input name="full_name" class="form-control" value="<?= e($me['full_name']) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control" value="<?= e($me['phone']) ?>"></div>
      <div class="col-12"><label class="form-label">Address</label><input name="address" class="form-control" value="<?= e($me['address']) ?>"></div>
      <div class="col-md-6"><label class="form-label">Profile Photo</label><input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control"></div>
    </div>
    <button class="btn btn-paw mt-3">Save Changes</button>
  </form>
</div></div>
<?php include 'includes/footer.php'; ?>