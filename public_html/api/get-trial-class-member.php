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
require_once '../includes/trial_siblings.php';
require_once '../includes/staff_api_auth.php';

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

// Contains trial member contact details: staff (admin/coach) only.
staff_api_require_staff();

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $booking_id = (int)($_GET['booking_id'] ?? 0);
    if ($booking_id <= 0) {
        throw new Exception('booking_id is required');
    }

    // Only the fields the coach schedule trial popup displays.
    // Deliberately excludes dob, address, password_hash and other private columns.
    $sql = "SELECT tb.id AS booking_id,
                   tb.booking_date,
                   tb.status AS booking_status,
                   c.name AS class_name,
                   c.name_zh,
                   c.start_time,
                   c.end_time,
                   tm.id,
                   tm.first_name,
                   tm.last_name,
                   tm.email,
                   tm.phone_number,
                   tm.line_id,
                   tm.age,
                   tm.member_type,
                   tm.status,
                   tm.source,
                   tm.notes,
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


    $member['attendee_name'] = trim((string) ($member['first_name'] ?? '') . ' ' . (string) ($member['last_name'] ?? ''));
    $member['is_sibling'] = false;
    if (trial_column_exists($link, 'trial_bookings', 'trial_sibling_id')) {
        $sibStmt = mysqli_prepare($link, 'SELECT trial_sibling_id FROM trial_bookings WHERE id = ? LIMIT 1');
        if ($sibStmt) {
            mysqli_stmt_bind_param($sibStmt, 'i', $booking_id);
            mysqli_stmt_execute($sibStmt);
            $sibRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sibStmt));
            mysqli_stmt_close($sibStmt);
            $sid = (int) ($sibRow['trial_sibling_id'] ?? 0);
            if ($sid > 0) {
                $sib = trial_fetch_sibling($link, $sid, (int) ($member['id'] ?? 0));
                if ($sib) {
                    $member['is_sibling'] = true;
                    $member['sibling_name'] = $sib['name'];
                    $member['sibling_age'] = (int) $sib['age'];
                    $member['attendee_name'] = (string) $sib['name'];
                    $member['age'] = (int) $sib['age'];
                }
            }
        }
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
