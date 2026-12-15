<?php
/**
 * Dismiss a member booking notification (coach-added / no-show popup).
 * POST JSON: { notification_id, understood: bool }
 */

session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/booking_notification_helpers.php';

if (!isLoggedIn(['member'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $notification_id = isset($body['notification_id']) ? (int)$body['notification_id'] : 0;
    $understood = !empty($body['understood']);

    if ($notification_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'notification_id is required']);
        exit;
    }

    $user_id = (int)$_SESSION['id'];
    if ($understood && !dismissBookingNotification($link, $user_id, $notification_id, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Could not update notification']);
        exit;
    }

    if (!$understood) {
        $_SESSION['booking_notification_deferred'] = true;
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('dismiss-booking-notification.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
