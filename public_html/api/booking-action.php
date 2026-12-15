<?php
/**
 * API Endpoint: Booking Action
 * POST { booking_id, booking_type: 'regular'|'trial', action: 'no_show'|'remove' }
 *
 * remove  — hard-deletes the booking row
 * no_show — marks the booking as no_show (regular: status column; trial: status column)
 */

require_once '../db_config.php';
require_once '../includes/booking_notification_helpers.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) throw new Exception('Database connection not available');

    $body         = json_decode(file_get_contents('php://input'), true) ?? [];
    $booking_id   = isset($body['booking_id'])   ? (int)$body['booking_id']        : 0;
    $booking_type = isset($body['booking_type']) ? trim($body['booking_type'])      : '';
    $action       = isset($body['action'])       ? trim($body['action'])            : '';

    if ($booking_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'booking_id is required']);
        exit;
    }
    if (!in_array($booking_type, ['regular', 'trial'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'booking_type must be regular or trial']);
        exit;
    }
    if (!in_array($action, ['no_show', 'remove'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'action must be no_show or remove']);
        exit;
    }

    // ── Ensure status ENUMs support 'no_show' ────────────────────────────────
    if ($action === 'no_show') {
        if ($booking_type === 'regular') {
            // Safe to re-run — MySQL ignores if value already present
            @mysqli_query($link,
                "ALTER TABLE bookings
                 MODIFY COLUMN status
                 ENUM('confirmed','cancelled','waitlist','booked','attended','no_show')
                 DEFAULT 'confirmed'"
            );
        } else {
            @mysqli_query($link,
                "ALTER TABLE trial_bookings
                 MODIFY COLUMN status
                 ENUM('scheduled','completed','cancelled','no_show')
                 DEFAULT 'scheduled'"
            );
        }
    }

    // ── Execute action ────────────────────────────────────────────────────────
    $ok = false;

    if ($booking_type === 'regular') {
        if ($action === 'remove') {
            $sql  = "DELETE FROM bookings WHERE id = ?";
        } else {
            $sql  = "UPDATE bookings SET status = 'no_show', attended = 0 WHERE id = ?";
        }
    } else {
        // trial
        if ($action === 'remove') {
            $sql = "DELETE FROM trial_bookings WHERE id = ?";
        } else {
            $sql = "UPDATE trial_bookings SET status = 'no_show' WHERE id = ?";
        }
    }

    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $booking_id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    if ($ok) {
        if ($action === 'no_show' && $booking_type === 'regular') {
            queueBookingNotificationFromBooking($link, $booking_id, 'no_show');
        }
        echo json_encode(['success' => true, 'action' => $action, 'booking_id' => $booking_id]);
    } else {
        throw new Exception('Database operation failed: ' . mysqli_error($link));
    }

} catch (Exception $e) {
    error_log("Error in api/booking-action.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
