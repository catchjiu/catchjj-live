<?php
/**
 * Staff editor for the TV "technique of the week" slide.
 * GET returns both audiences. POST multipart updates one audience.
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/signage_technique.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

ensureSessionStarted();

$role = $_SESSION['role'] ?? '';
$isStaff = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

if (!$isStaff) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (empty($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database unavailable']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!signage_technique_ensure($link)) {
        echo json_encode(['success' => false, 'message' => 'Run migrations/add_signage_round3.sql']);
        exit;
    }
    echo json_encode(['success' => true, 'technique' => signage_technique_fetch($link)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Use GET or POST']);
    exit;
}

$result = signage_technique_save($link, $_POST, $_FILES['image'] ?? null);
if (!$result['ok']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $result['message'] ?? 'Could not save']);
    exit;
}

echo json_encode([
    'success' => true,
    'technique' => $result['all'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
