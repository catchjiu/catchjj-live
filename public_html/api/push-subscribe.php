<?php
/**
 * API: Save or remove Web Push subscription (staff only)
 *
 * POST   – save subscription JSON from PushManager.subscribe()
 * DELETE – remove subscription (endpoint in JSON body)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/web_push_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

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

if (!isPushConfigured()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Push notifications are not configured on the server.']);
    exit;
}

$userId = (int)($_SESSION['id'] ?? 0);
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid session']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = [];
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'DELETE' || ($method === 'POST' && ($data['action'] ?? '') === 'unsubscribe')) {
    $endpoint = trim($data['endpoint'] ?? '');
    if ($endpoint === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing endpoint']);
        exit;
    }
    deletePushSubscription($link, $userId, $endpoint);
    echo json_encode(['success' => true]);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$subscription = $data['subscription'] ?? $data;
if (empty($subscription['endpoint'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid subscription payload']);
    exit;
}

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ok = savePushSubscription($link, $userId, $subscription, $ua);

if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save subscription']);
    exit;
}

echo json_encode(['success' => true]);
