<?php
/**
 * Add a trial member to a class (walk-in or scheduled trial).
 * Creates trial_member + trial_booking — same path as trials elsewhere.
 */
require_once '../db_config.php';
require_once '../admin/class_type_lib.php';
require_once '../includes/trial_booking.php';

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

    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    $class_id = isset($body['class_id']) ? (int)$body['class_id'] : 0;
    $date     = isset($body['date']) ? trim((string)$body['date']) : '';

    $first_name = trim((string)($body['first_name'] ?? ''));
    $last_name  = trim((string)($body['last_name'] ?? ''));
    $name       = trim((string)($body['name'] ?? ''));

    if ($first_name === '' && $name !== '') {
        $name_parts = preg_split('/\s+/', $name, 2, PREG_SPLIT_NO_EMPTY);
        $first_name = $name_parts[0] ?? '';
        $last_name  = $name_parts[1] ?? '';
    }

    $phone      = trim((string)($body['phone'] ?? $body['phone_number'] ?? ''));
    $email      = trim((string)($body['email'] ?? ''));
    $line_id    = trim((string)($body['line_id'] ?? ''));
    $notes      = trim((string)($body['notes'] ?? ''));
    $override   = trial_request_override_flag($body['override'] ?? false);
    $member_type = strtolower(trim((string)($body['member_type'] ?? '')));
    $age_raw    = $body['age'] ?? null;
    $age        = ($age_raw !== null && $age_raw !== '') ? (int)$age_raw : null;
    $age_bind   = $age ?? 0;
    $age_is_null = $age === null;

    if ($class_id <= 0 || $date === '' || $first_name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'class_id, date, and name are required']);
        exit;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid date format']);
        exit;
    }

    $allowed_types = ['adult', 'child', 'girls'];
    if ($member_type === '' || !in_array($member_type, $allowed_types, true)) {
        $member_type = ($age !== null && $age > 0 && $age < 16) ? 'child' : 'adult';
    }

    $dup = null;
    if ($email === '') {
        $uniq  = bin2hex(random_bytes(6));
        $email = "trial.{$uniq}@internal.catchjj.local";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    } else {
        $dup = trial_fetch_member_by_email($link, $email);
    }

    $phone_ins = $phone !== '' ? $phone : '—';
    if ($notes === '') {
        $notes = 'Trial member added from class schedule';
    }
    $source    = 'admin';
    $language  = 'en';
    $status_tm = 'scheduled';

    $class_sql = 'SELECT id, name, capacity, member_types FROM classes WHERE id = ? AND is_active = 1 LIMIT 1';
    $stmt = mysqli_prepare($link, $class_sql);
    mysqli_stmt_bind_param($stmt, 'i', $class_id);
    mysqli_stmt_execute($stmt);
    $class_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$class_info) {
        throw new Exception('Class not found or inactive');
    }

    if (class_is_comp($link, $class_id)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Comp classes are only for members with the competition team add-on.']);
        exit;
    }

    $class_member_types = json_decode($class_info['member_types'] ?? '[]', true);
    if (!empty($class_member_types) && $member_type !== 'both' && !in_array($member_type, $class_member_types, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'This member type is not allowed for this class']);
        exit;
    }

    $capacity_sql = "SELECT 
        (SELECT COUNT(*) FROM bookings WHERE class_id = ? AND booking_date = ?) +
        (SELECT COUNT(*) FROM trial_bookings WHERE class_id = ? AND booking_date = ? AND status = 'scheduled')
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

    $capBlock = trial_admin_trial_cap_block($link, $class_id, $date, $override);
    if ($capBlock) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'needs_override' => true,
            'message' => $capBlock['message'],
            'trial_count' => $capBlock['trial_count'] ?? 0,
        ]);
        exit;
    }

    mysqli_begin_transaction($link);

    if (!empty($dup['id'])) {
        $trial_member_id = (int) $dup['id'];
        if (!trial_reuse_fill_empty_fields($link, $dup, [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'phone_number' => $phone,
            'age' => $age,
            'line_id' => $line_id,
            'member_type' => $member_type,
            'notes' => $notes,
        ])) {
            throw new Exception('Could not update trial member');
        }
    } elseif ($age_is_null) {
        $ins_tm = "INSERT INTO trial_members 
            (first_name, last_name, email, phone_number, line_id, member_type, language, status, source, notes, admin_viewed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($link, $ins_tm);
        mysqli_stmt_bind_param(
            $stmt,
            'ssssssssss',
            $first_name,
            $last_name,
            $email,
            $phone_ins,
            $line_id,
            $member_type,
            $language,
            $status_tm,
            $source,
            $notes
        );
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_error($link);
            mysqli_stmt_close($stmt);
            throw new Exception('Could not create trial member: ' . $err);
        }
        $trial_member_id = mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
    } else {
        $ins_tm = "INSERT INTO trial_members 
            (first_name, last_name, email, phone_number, age, line_id, member_type, language, status, source, notes, admin_viewed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = mysqli_prepare($link, $ins_tm);
        mysqli_stmt_bind_param(
            $stmt,
            'ssssissssss',
            $first_name,
            $last_name,
            $email,
            $phone_ins,
            $age_bind,
            $line_id,
            $member_type,
            $language,
            $status_tm,
            $source,
            $notes
        );
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_error($link);
            mysqli_stmt_close($stmt);
            throw new Exception('Could not create trial member: ' . $err);
        }
        $trial_member_id = mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
    }

    $token = bin2hex(random_bytes(32));
    $saved = trial_insert_or_revive_scheduled($link, $trial_member_id, $class_id, $date, $token, $notes);
    if (empty($saved['ok'])) {
        mysqli_rollback($link);
        if (!empty($saved['duplicate'])) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This trial is already booked into that class on that date']);
            exit;
        }
        throw new Exception('Could not create booking');
    }
    $booking_id = (int) $saved['booking_id'];
    $stStatus = mysqli_prepare($link, "UPDATE trial_members SET status = 'scheduled' WHERE id = ? AND status = 'pending'");
    if ($stStatus) {
        mysqli_stmt_bind_param($stStatus, 'i', $trial_member_id);
        mysqli_stmt_execute($stStatus);
        mysqli_stmt_close($stStatus);
    }

    mysqli_commit($link);

    $member_name = trim($first_name . ' ' . $last_name);

    echo json_encode([
        'success'         => true,
        'trial_member_id' => $trial_member_id,
        'booking_id'      => $booking_id,
        'member_name'     => $member_name,
        'message'         => 'Trial member added',
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    if (isset($link)) {
        @mysqli_rollback($link);
    }
    error_log('add-walkin-booking.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
