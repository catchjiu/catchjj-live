<?php
/**
 * API Endpoint: Get Trial Member Details for a Trial Booking
 *
 * Given a trial booking id, returns the trial member's profile
 * (name, age, contact info, notes, etc.) plus booking context.
 * Used by /app/class-schedule for the trial member popup.
 */

// Include database configuration
require_once '../db_config.php';

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $booking_id = (int)($_GET['booking_id'] ?? 0);
    if ($booking_id <= 0) {
        throw new Exception('booking_id is required');
    }

    $sql = "SELECT tb.id AS booking_id,
                   tb.booking_date,
                   tb.status AS booking_status,
                   c.name AS class_name,
                   c.name_zh,
                   c.start_time,
                   c.end_time,
                   tm.*,
                   (SELECT COUNT(*) FROM trial_bookings tb2
                    WHERE tb2.trial_member_id = tm.id) AS total_trial_bookings
            FROM trial_bookings tb
            JOIN trial_members tm ON tb.trial_member_id = tm.id
            JOIN classes c ON tb.class_id = c.id
            WHERE tb.id = ?
            LIMIT 1";

    $member = null;
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $member = mysqli_fetch_assoc($result);
        }
        mysqli_stmt_close($stmt);
    }

    if (!$member) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trial booking not found']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'member'  => $member
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("Error in api/get-trial-class-member.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching trial member details',
        'error'   => $e->getMessage()
    ]);
}
?>
