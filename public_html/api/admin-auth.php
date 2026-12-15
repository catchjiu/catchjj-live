<?php
/**
 * API: Check admin/coach authentication (for staff apps)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

ensureSessionStarted();

$role = $_SESSION['role'] ?? '';
$isAdmin = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

if (!$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => true, 'authenticated' => false]);
    exit;
}

echo json_encode([
    'success'       => true,
    'authenticated' => true,
    'user'          => [
        'id'    => (int)($_SESSION['id'] ?? 0),
        'name'  => $_SESSION['full_name'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role'  => $role,
    ],
]);
