<?php
/**
 * Admin-only: turn a class on or off.
 * POST JSON { class_id, is_active: 0|1, show_on_schedule?: 0|1 }
 * Turning a class off keeps it shown (dimmed, unbookable) unless show_on_schedule = 0 is sent.
 */

require_once '../db_config.php';
require_once '../session_manager.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

ensureSessionStarted();
$role = $_SESSION['role'] ?? '';
$isAdmin = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && $role === 'admin';

if (!$isAdmin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin only']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}

$classId = (int) ($body['class_id'] ?? 0);
$isActive = !empty($body['is_active']) ? 1 : 0;

if ($classId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'class_id is required']);
    exit;
}

$stmt = mysqli_prepare($link, 'UPDATE classes SET is_active = ? WHERE id = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update class']);
    exit;
}
mysqli_stmt_bind_param($stmt, 'ii', $isActive, $classId);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update class']);
    exit;
}

// Show on schedule:
// - turning ON  -> always Show = 1
// - turning OFF -> Show = 1 (stays on the public schedule, dimmed and unbookable),
//   unless the caller explicitly passes show_on_schedule = 0 to hide it.
require_once __DIR__ . '/../includes/class_show_helpers.php';
if ($isActive === 1) {
    $showOnSchedule = 1;
} elseif (array_key_exists('show_on_schedule', $body) && (string) $body['show_on_schedule'] === '0') {
    $showOnSchedule = 0;
} else {
    $showOnSchedule = 1;
}
class_save_show_on_schedule($link, $classId, $showOnSchedule);

echo json_encode([
    'success' => true,
    'class_id' => $classId,
    'is_active' => $isActive,
    'show_on_schedule' => $showOnSchedule,
]);
