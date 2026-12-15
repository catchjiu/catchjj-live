<?php
/**
 * Generate fresh VAPID keys and write includes/push_config.local.php on the server.
 * Visit once while logged in as admin/coach (laptop or phone browser is fine).
 *
 * GET  — preview only (does not write)
 * POST — write config + clear old push subscriptions (devices must re-enable alerts)
 */

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/web_push_sender.php';
require_once __DIR__ . '/../includes/web_push_helpers.php';

ensureSessionStarted();

$role = $_SESSION['role'] ?? '';
$isStaff = !empty($_SESSION['admin_loggedin'])
    && $_SESSION['admin_loggedin'] === true
    && in_array($role, ['admin', 'coach'], true);

header('Content-Type: application/json');

if (!$isStaff) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized — log in to Member Update first.']);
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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success'    => true,
        'message'    => 'POST to this URL to install new keys on the server (clears old device registrations).',
        'keys_valid' => $keysValid,
        'preview'    => [
            'vapid_public_key'  => $keys['publicKey'],
            'vapid_private_key' => $keys['privateKey'],
            'vapid_subject'     => $subject,
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Use GET to preview or POST to install.']);
    exit;
}

$configPath = __DIR__ . '/../includes/push_config.local.php';
$content = "<?php\nreturn [\n"
    . "    'vapid_public_key'  => '" . $keys['publicKey'] . "',\n"
    . "    'vapid_private_key' => '" . $keys['privateKey'] . "',\n"
    . "    'vapid_subject'     => '" . $subject . "',\n"
    . "];\n";

if (file_put_contents($configPath, $content) === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not write includes/push_config.local.php — check folder permissions.']);
    exit;
}

ensurePushSubscriptionsTable($link);
mysqli_query($link, 'DELETE FROM push_subscriptions');

echo json_encode([
    'success'    => true,
    'message'    => 'New VAPID keys installed. On each phone: open Catch Admin → tap Enable payment alerts → test with bell.',
    'keys_valid' => $keysValid,
    'public_key' => $keys['publicKey'],
]);
