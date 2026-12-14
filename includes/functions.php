<?php
require_once __DIR__ . '/../config/db.php';

function e($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header("Location: " . $url); exit; }

function flash($key, $msg = null) {
    if ($msg !== null) { $_SESSION['flash'][$key] = $msg; }
    else { $val = $_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $val; }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf() {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) die('Invalid CSRF token');
}

function log_activity($pdo, $userId, $role, $action, $petId = null) {
    $stmt = $pdo->prepare("INSERT INTO activities (user_id, role, action, pet_id) VALUES (?,?,?,?)");
    $stmt->execute([$userId, $role, $action, $petId]);
}

function notify($pdo, $userId, $title, $message, $link = null) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)");
    $stmt->execute([$userId, $title, $message, $link]);
}

function notify_vets($pdo, $title, $message, $link = null) {
    $vets = $pdo->query("SELECT id FROM users WHERE role='veterinarian'")->fetchAll();
    foreach ($vets as $v) notify($pdo, $v['id'], $title, $message, $link);
}

function check_reminders($pdo) {
    if (empty($_SESSION['user_id'])) return;
    $userId = $_SESSION['user_id'];

    // Schedule reminders
    $stmt = $pdo->prepare("
        SELECT s.*, p.name AS pet_name
        FROM schedules s JOIN pets p ON s.pet_id=p.id
        WHERE s.owner_id=? AND s.status='Upcoming'
          AND DATE(s.schedule_date) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    ");
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $s) {
        $days = (int)floor((strtotime($s['schedule_date']) - time()) / 86400);
        $when = $days <= 0 ? 'today' : ($days === 1 ? 'tomorrow' : "in $days days");
        $title = "Reminder: {$s['purpose']} for {$s['pet_name']}";
        $msg   = "Your pet {$s['pet_name']} has a schedule $when — " . date('M d, Y g:i A', strtotime($s['schedule_date']));
        $exists = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id=? AND title=? AND DATE(created_at)=CURDATE()");
        $exists->execute([$userId, $title]);
        if (!$exists->fetchColumn()) notify($pdo, $userId, $title, $msg, BASE_URL.'schedules.php');
    }

    // Vaccination due reminders
    $stmt = $pdo->prepare("
        SELECT v.*, p.name AS pet_name, p.owner_id
        FROM vaccinations v JOIN pets p ON v.pet_id=p.id
        WHERE v.next_due_date IS NOT NULL
          AND v.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
          AND p.owner_id = ?
    ");
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll() as $v) {
        $title = "Vaccination due for {$v['pet_name']}";
        $msg   = "{$v['vaccine_name']} is due on " . date('M d, Y', strtotime($v['next_due_date']));
        $exists = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id=? AND title=? AND DATE(created_at)=CURDATE()");
        $exists->execute([$userId, $title]);
        if (!$exists->fetchColumn()) notify($pdo, $userId, $title, $msg, BASE_URL.'vaccinations.php');
    }
}

function upload_image($file, $prefix = 'img') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/jpg' => 'jpg'];
    $info = getimagesize($file['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
    $ext = $allowed[$info['mime']];
    $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) return $name;
    return null;
}

function pet_photo_url($photo) {
    if (!empty($photo) && file_exists(UPLOAD_DIR . $photo)) return UPLOAD_URL . $photo;
    return BASE_URL . 'assets/img/default_pet.png';
}

function status_badge($status) {
    $map = [
        'Upcoming' => 'warning', 'Ongoing' => 'info', 'Completed' => 'success',
        'Overdue' => 'danger', 'Cancelled' => 'secondary', 'Scheduled' => 'warning',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . e($status) . '</span>';
}
