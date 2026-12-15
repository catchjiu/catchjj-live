<?php
require_once "../session_middleware.php";
require_once "../db_config.php";

header('Content-Type: application/json');

requireLogin();
$user_id = getCurrentUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$competition_id = (int)($_POST['competition_id'] ?? 0);
$status         = $_POST['status'] ?? '';

$allowed_statuses = ['interested', 'signed_up', 'not_interested'];
if (!$competition_id || !in_array($status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

// Verify the competition exists and is active
$check_sql = "SELECT id FROM upcoming_competitions WHERE id = ? AND is_active = 1";
$stmt_check = mysqli_prepare($link, $check_sql);
mysqli_stmt_bind_param($stmt_check, "i", $competition_id);
mysqli_stmt_execute($stmt_check);
$check_result = mysqli_stmt_get_result($stmt_check);
if (!mysqli_fetch_assoc($check_result)) {
    echo json_encode(['success' => false, 'message' => 'Competition not found.']);
    exit;
}
mysqli_stmt_close($stmt_check);

// Upsert: insert or update the member's interest status
$upsert_sql = "INSERT INTO competition_interests (competition_id, user_id, status)
               VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()";
$stmt = mysqli_prepare($link, $upsert_sql);
mysqli_stmt_bind_param($stmt, "iis", $competition_id, $user_id, $status);
if (mysqli_stmt_execute($stmt)) {
    echo json_encode(['success' => true, 'status' => $status]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($link)]);
}
mysqli_stmt_close($stmt);
mysqli_close($link);
