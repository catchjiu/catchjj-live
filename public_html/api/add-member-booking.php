<?php
/**
 * Add an existing member (users.role = member) to a class on a date.
 * POST JSON: user_id, class_id, date (Y-m-d)
 */
require_once '../db_config.php';
require_once '../includes/booking_notification_helpers.php';
require_once '../includes/kids_billing_helpers.php';
require_once '../admin/class_type_lib.php';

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
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    $col_chk = mysqli_query($link,
        "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = 'bookings'
           AND COLUMN_NAME  = 'added_by_staff'
         LIMIT 1"
    );
    if (!$col_chk || mysqli_num_rows($col_chk) === 0) {
        @mysqli_query($link,
            'ALTER TABLE bookings ADD COLUMN added_by_staff TINYINT(1) NOT NULL DEFAULT 0'
        );
    }

    $body      = json_decode(file_get_contents('php://input'), true) ?? [];
    $user_id   = isset($body['user_id']) ? (int)$body['user_id'] : 0;
    $class_id  = isset($body['class_id']) ? (int)$body['class_id'] : 0;
    $date      = isset($body['date']) ? trim((string)$body['date']) : '';

    if ($user_id <= 0 || $class_id <= 0 || $date === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'user_id, class_id, and date are required']);
        exit;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid date format']);
        exit;
    }

    $chk = mysqli_prepare($link, "SELECT id, first_name, last_name FROM users WHERE id = ? AND role IN ('member', 'tainan', 'student') LIMIT 1");
    mysqli_stmt_bind_param($chk, 'i', $user_id);
    mysqli_stmt_execute($chk);
    $member_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
    mysqli_stmt_close($chk);

    if (!$member_row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }

    $class_sql = 'SELECT id, name, capacity FROM classes WHERE id = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $class_sql);
    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $class_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$class_info) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Class not found']);
        exit;
    }

    if (class_is_comp($link, $class_id)) {
        $mem_stmt = mysqli_prepare($link, 'SELECT membership_type FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1');
        $membership_type = '';
        if ($mem_stmt) {
            mysqli_stmt_bind_param($mem_stmt, 'i', $user_id);
            mysqli_stmt_execute($mem_stmt);
            $mem_row = mysqli_fetch_assoc(mysqli_stmt_get_result($mem_stmt));
            mysqli_stmt_close($mem_stmt);
            $membership_type = (string) ($mem_row['membership_type'] ?? '');
        }
        if (!kidsBillingMemberHasCompAccess($link, $user_id, $membership_type)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Comp class. This member needs the competition team add-on.']);
            exit;
        }
    }

    $dup_sql = 'SELECT id FROM bookings WHERE user_id = ? AND class_id = ? AND booking_date = ? LIMIT 1';
    $stmt = mysqli_prepare($link, $dup_sql);
    mysqli_stmt_bind_param($stmt, 'iis', $user_id, $class_id, $date);
    mysqli_stmt_execute($stmt);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        mysqli_stmt_close($stmt);
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'This member is already on the list for this class']);
        exit;
    }
    mysqli_stmt_close($stmt);

    $capacity_sql = "SELECT 
        (SELECT COUNT(*) FROM bookings WHERE class_id = ? AND booking_date = ?) +
        (SELECT COUNT(*) FROM trial_bookings WHERE class_id = ? AND booking_date = ? AND status IN ('scheduled','no_show'))
        AS total_bookings";
    $stmt = mysqli_prepare($link, $capacity_sql);
    mysqli_stmt_bind_param($stmt, 'isis', $class_id, $date, $class_id, $date);
    mysqli_stmt_execute($stmt);
    $cap_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $cap = (int)($class_info['capacity'] ?? 0);
    if ($cap > 0 && (int)$cap_row['total_bookings'] >= $cap) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'This class is full for that date']);
        exit;
    }

    $ins = 'INSERT INTO bookings (user_id, class_id, booking_date, status, attended, added_by_staff) VALUES (?, ?, ?, ?, ?, ?)';
    $stmt = mysqli_prepare($link, $ins);
    $status   = 'booked';
    $attended = 1;
    $by_staff = 1;
    mysqli_stmt_bind_param($stmt, 'iissii', $user_id, $class_id, $date, $status, $attended, $by_staff);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception(mysqli_error($link));
    }
    $booking_id = mysqli_insert_id($link);
    mysqli_stmt_close($stmt);

    createBookingNotification($link, $user_id, $booking_id, 'coach_added', $date);

    echo json_encode([
        'success'    => true,
        'booking_id' => $booking_id,
        'message'    => 'Member added to class',
    ]);
} catch (Exception $e) {
    error_log('add-member-booking.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
