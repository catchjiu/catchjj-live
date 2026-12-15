<?php
// Buffer any stray output so nothing corrupts the JSON response
ob_start();

require_once "../db_config.php";
require_once "admin_auth.php";

// Always respond with JSON — never redirect for an AJAX endpoint
header('Content-Type: application/json; charset=utf-8');

// Auth check: return JSON 403 instead of HTML redirect
if (!hasAdminAccess(['admin'])) {
    ob_end_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 1) {
    ob_end_clean();
    echo json_encode([]);
    exit;
}

$like = '%' . $q . '%';
$sql = "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.member_type, u.belt_color, u.profile_picture_url
        FROM users u
        WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
        ORDER BY u.last_name, u.first_name
        LIMIT 12";

$users = [];
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($link);
ob_end_clean();
echo json_encode($users);
