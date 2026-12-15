<?php
/**
 * API: Send a test Web Push to the current staff user's device(s)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/web_push_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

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
    echo json_encode(['success' => false, 'message' => 'Push is not configured on the server (missing push_config.local.php).']);
    exit;
}

$userId = (int)($_SESSION['id'] ?? 0);
$result = sendTestPushToUser($link, $userId);

$cfg = getPushConfig();
$keysValid = function_exists('web_push_vapid_keys_match')
    && web_push_vapid_keys_match($cfg['vapid_public_key'], $cfg['vapid_private_key']);

echo json_encode([
    'success'     => $result['sent'] > 0,
    'sent'        => $result['sent'],
    'failed'      => $result['failed'],
    'message'     => $result['message'],
    'results'     => isset($result['results']) ? $result['results'] : [],
    'keys_valid'  => $keysValid,
    'subscriptions' => count(getPushSubscriptionsForUser($link, $userId)),
]);
