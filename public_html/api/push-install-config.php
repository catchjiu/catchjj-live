<?php
/**
 * API: Generate and install VAPID keys on the server (staff only)
 *
 * POST — write push_config.local.php + clear stale subscriptions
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
    echo json_encode(['success' => false, 'message' => 'POST only']);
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

$keys = web_push_generate_vapid_keys();
if (!$keys) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not generate keys (openssl required).']);
    exit;
}

$subject = 'mailto:info@catchjj.com';
$keysValid = web_push_vapid_keys_match($keys['publicKey'], $keys['privateKey']);

$configPath = __DIR__ . '/../includes/push_config.local.php';
$content = "<?php\nreturn [\n"
    . "    'vapid_public_key'  => '" . $keys['publicKey'] . "',\n"
    . "    'vapid_private_key' => '" . $keys['privateKey'] . "',\n"
    . "    'vapid_subject'     => '" . $subject . "',\n"
    . "];\n";

if (file_put_contents($configPath, $content) === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not write push_config.local.php — check includes/ folder permissions.']);
    exit;
}

ensurePushSubscriptionsTable($link);
mysqli_query($link, 'DELETE FROM push_subscriptions');

echo json_encode([
    'success'    => true,
    'message'    => 'Push keys repaired on server. On your phone: tap Enable payment alerts, then test with the bell.',
    'keys_valid' => $keysValid,
]);
