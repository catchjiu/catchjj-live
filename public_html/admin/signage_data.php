<?php
/**
 * Signage Data API — returns announcements + settings for july.php
 * No authentication required (read-only public display data).
 */

require_once '../db_config.php';
require_once '../includes/signage_helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB unavailable']);
    exit;
}

signage_ensure_tables($link);
signage_seed_defaults($link);

$settings = signage_get_settings($link);

if (($settings['signage_enabled'] ?? '1') !== '1') {
    echo json_encode(['success' => false, 'message' => 'Signage disabled', 'enabled' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$announcements = [];
foreach (signage_fetch_announcements($link, true) as $row) {
    $announcements[] = [
        'icon'       => $row['icon'],
        'message'    => $row['message'],
        'message_zh' => $row['message_zh'] ?? '',
    ];
}

if (empty($announcements)) {
    $announcements = signage_fallback_announcements();
}

echo json_encode([
    'success'       => true,
    'enabled'       => true,
    'announcements' => $announcements,
    'settings'      => $settings,
], JSON_UNESCAPED_UNICODE);
