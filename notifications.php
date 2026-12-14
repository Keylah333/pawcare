<?php
require_once 'includes/auth.php';
require_login();
$me = current_user($pdo);

// Mark one read
if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([(int)$_GET['read'],$me['id']]);
    redirect(BASE_URL.'notifications.php');
}

// Mark all read
if (isset($_GET['read_all'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$me['id']]);
    flash('success','All notifications marked as read.');
    redirect(BASE_URL.'notifications.php');
}

// DELETE single
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM notifications WHERE id=? AND user_id=?")->execute([(int)$_GET['delete'],$me['id']]);
    flash('success','Notification deleted.');
    redirect(BASE_URL.'notifications.php');
}

// DELETE all
if (isset($_GET['delete_all'])) {
    $pdo->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$me['id']]);
    flash('success','All notifications cleared.');
    redirect(BASE_URL.'notifications.php');
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$me['id']]);
$rows = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="page-head">
  <div class="title"><i class="bi bi-bell-fill"></i><h3>Notifications</h3></div>
  <div class="d-flex gap-2">
    <a href="?read_all=1" class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2-all"></i> Mark all read</a>
    <?php if ($rows): ?>
      <a href="#" class="btn btn-outline-danger btn-sm" data-delete-url="?delete_all=1" data-delete-msg="Delete ALL notifications? This cannot be undone."><i class="bi bi-trash-fill"></i> Delete all</a>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <ul class="list-group list-group-flush">
    <?php if (!$rows): ?>
      <li class="list-group-item"><div class="empty-state"><i class="bi bi-bell-slash"></i><p>No notifications yet.</p></div></li>
    <?php endif; ?>
    <?php foreach ($rows as $n): ?>
      <li class="list-group-item <?= $n['is_read']?'':'bg-light' ?>">
        <div class="d-flex justify-content-between gap-3">
          <div class="flex-grow-1">
            <div class="fw-semibold"><?= e($n['title']) ?></div>
            <div><?= e($n['message']) ?></div>
            <div class="small text-muted mt-1"><i class="bi bi-clock"></i> <?= e(date('M d, Y g:i A', strtotime($n['created_at']))) ?></div>
          </div>
          <div class="d-flex gap-1 align-self-start">
            <?php if (!$n['is_read']): ?>
              <a href="?read=<?= $n['id'] ?>" class="icon-btn edit" title="Mark read"><i class="bi bi-check-lg"></i></a>
            <?php endif; ?>
            <a href="#" class="icon-btn delete" title="Delete" data-delete-url="?delete=<?= $n['id'] ?>"><i class="bi bi-trash-fill"></i></a>
          </div>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
<?php include 'includes/footer.php'; ?>