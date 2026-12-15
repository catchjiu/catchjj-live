<?php
/**
 * One-time VAPID key generator for Web Push setup.
 * Visit while logged in as admin/coach, then copy keys into includes/push_config.local.php
 */

header('Content-Type: application/json');

try {
    if (!extension_loaded('openssl')) {
        throw new RuntimeException('PHP openssl extension is not enabled on this server.');
    }

    require_once __DIR__ . '/../db_config.php';
    require_once __DIR__ . '/../session_manager.php';
    require_once __DIR__ . '/../includes/web_push_sender.php';

    ensureSessionStarted();

    $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
    $isStaff = !empty($_SESSION['admin_loggedin'])
        && $_SESSION['admin_loggedin'] === true
        && in_array($role, ['admin', 'coach'], true);

    if (!$isStaff) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized — log in to Member Update first, then open this URL again.']);
        exit;
    }

    $keys = web_push_generate_vapid_keys();
    if (!$keys) {
        throw new RuntimeException('openssl_pkey_new failed — EC key generation is not available.');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Copy these into includes/push_config.local.php (do not commit that file).',
        'config'  => [
            'vapid_public_key'  => $keys['publicKey'],
            'vapid_private_key' => $keys['privateKey'],
            'vapid_subject'     => 'mailto:info@catchjj.com',
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}