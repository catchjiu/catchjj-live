<?php
/**
 * API: Push setup diagnostics (staff only)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/web_push_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

$userId = (int)($_SESSION['id'] ?? 0);
$cfg = getPushConfig();
$subs = getPushSubscriptionsForUser($link, $userId);

$keysValid = false;
if (isPushConfigured() && function_exists('web_push_vapid_keys_match')) {
    $keysValid = web_push_vapid_keys_match($cfg['vapid_public_key'], $cfg['vapid_private_key']);
}

echo json_encode([
    'success'              => true,
    'configured'           => isPushConfigured(),
    'config_file_exists'   => is_file(__DIR__ . '/../includes/push_config.local.php'),
    'keys_valid'           => $keysValid,
    'server_subscriptions' => count($subs),
    'total_subscriptions'  => count(getAllPushSubscriptions($link)),
    'extensions'           => [
        'openssl' => extension_loaded('openssl'),
        'curl'    => extension_loaded('curl'),
        'pkey_derive' => function_exists('openssl_pkey_derive'),
    ],
    'hint' => !isPushConfigured()
        ? 'Upload includes/push_config.local.php to the server with VAPID keys.'
        : (!$keysValid
            ? 'VAPID keys invalid — visit /scripts/install-push-config.php while logged in to regenerate.'
            : (count($subs) === 0
                ? 'On your phone (Home Screen app): tap Enable payment alerts.'
                : 'Tap the bell icon to send a test push.')),
]);
