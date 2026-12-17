<?php
// Trial Members Handler - Backend API for CRUD operations
require_once "../db_config.php";
require_once "../includes/trial_member_helpers.php";
require_once "../includes/trial_booking.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin", "coach"]);

ensureTrialMemberAdminViewedColumn($link);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            handleCreateTrialMember($link);
            break;
        case 'update':
            handleUpdateTrialMember($link);
            break;
        case 'delete':
            handleDeleteTrialMember($link);
            break;
        case 'assign_class':
            handleAssignToClass($link);
            break;
        case 'get':
            handleGetTrialMember($link);
            break;
        case 'mark_viewed':
            handleMarkTrialMemberViewed($link);
            break;
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($link)) {
        mysqli_close($link);
    }
}

function handleCreateTrialMember($link) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $line_id = $_POST['line_id'] ?? '';
    $member_type = $_POST['member_type'] ?? 'adult';
    $status = $_POST['status'] ?? 'pending';
    $notes = $_POST['notes'] ?? '';
    $source = 'admin'; // Since this is created from admin panel
    
    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone_number)) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address');
    }
    
    $existing = trial_fetch_member_by_email($link, $email);
    if ($existing) {
        $existing_id = (int) $existing['id'];
        $sql = "UPDATE trial_members
                SET first_name = ?, last_name = ?, phone_number = ?, age = ?, line_id = ?,
                    member_type = ?, status = ?, notes = ?, updated_at = NOW()
                WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param(
            $stmt,
            "sssissssi",
            $first_name,
            $last_name,
            $phone_number,
            $age,
            $line_id,
            $member_type,
            $status,
            $notes,
            $existing_id
        );
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            throw new Exception('Failed to update existing trial member: ' . mysqli_error($link));
        }
        mysqli_stmt_close($stmt);
        echo json_encode([
            'success' => true,
            'message' => 'Existing trial member reused',
            'id' => $existing_id,
            'reused' => true,
        ]);
        return;
    }
    
    // Insert new trial member
    $sql = "INSERT INTO trial_members (first_name, last_name, email, phone_number, age, line_id, member_type, status, notes, source, admin_viewed_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssssss", 
        $first_name, $last_name, $email, $phone_number, $age, $line_id, $member_type, $status, $notes, $source
    );
    
    if (mysqli_stmt_execute($stmt)) {
        $trial_member_id = mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'message' => 'Trial member created successfully', 'id' => $trial_member_id]);
    } else {
        mysqli_stmt_close($stmt);
        throw new Exception('Failed to create trial member: ' . mysqli_error($link));
    }
}

function handleUpdateTrialMember($link) {
    $trial_member_id = $_POST['trial_member_id'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $line_id = $_POST['line_id'] ?? '';
    $member_type = $_POST['member_type'] ?? 'adult';
    $status = $_POST['status'] ?? 'pending';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($trial_member_id)) {
        throw new Exception('Trial member ID is required');
    }
    
    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone_number)) {
        throw new Exception('Please fill in all required fields');
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Please enter a valid email address');
    }
    
    // Check if email already exists for different member
    $check_sql = "SELECT id FROM trial_members WHERE email = ? AND id != ?";
    $stmt_check = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "si", $email, $trial_member_id);
    mysqli_stmt_execute($stmt_check);
    $result = mysqli_stmt_get_result($stmt_check);
    
    if (mysqli_num_rows($result) > 0) {
        mysqli_stmt_close($stmt_check);
        throw new Exception('Another trial member with this email already exists');
    }
    mysqli_stmt_close($stmt_check);
    
    // Update trial member
    $sql = "UPDATE trial_members 
            SET first_name = ?, last_name = ?, email = ?, phone_number = ?, age = ?, 
                line_id = ?, member_type = ?, status = ?, notes = ?, updated_at = NOW()
            WHERE id = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "sssssssssi", 
        $first_name, $last_name, $email, $phone_number, $age, $line_id, $member_type, $status, $notes, $trial_member_id
    );
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'message' => 'Trial member updated successfully']);
    } else {
        mysqli_stmt_close($stmt);
        throw new Exception('Failed to update trial member: ' . mysqli_error($link));
    }
}

function handleDeleteTrialMember($link) {
    $trial_member_id = $_POST['trial_member_id'] ?? '';
    
    if (empty($trial_member_id)) {
        throw new Exception('Trial member ID is required');
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Delete associated trial bookings first
        $delete_bookings_sql = "DELETE FROM trial_bookings WHERE trial_member_id = ?";
        $stmt_bookings = mysqli_prepare($link, $delete_bookings_sql);
        mysqli_stmt_bind_param($stmt_bookings, "i", $trial_member_id);
        mysqli_stmt_execute($stmt_bookings);
        mysqli_stmt_close($stmt_bookings);
        
        // Delete trial member
        $delete_member_sql = "DELETE FROM trial_members WHERE id = ?";
        $stmt_member = mysqli_prepare($link, $delete_member_sql);
        mysqli_stmt_bind_param($stmt_member, "i", $trial_member_id);
        
        if (mysqli_stmt_execute($stmt_member)) {
            mysqli_stmt_close($stmt_member);
            mysqli_commit($link);
            echo json_encode(['success' => true, 'message' => 'Trial member deleted successfully']);
        } else {
            mysqli_stmt_close($stmt_member);
            throw new Exception('Failed to delete trial member');
        }
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function handleGetTrialMember($link) {
    $trial_member_id = (int)($_POST['trial_member_id'] ?? 0);
    if ($trial_member_id <= 0) {
        throw new Exception('Trial member ID is required');
    }

    $sql = "SELECT tm.*,
                   (SELECT c2.name
                    FROM trial_bookings tb2
                    JOIN classes c2 ON tb2.class_id = c2.id
                    WHERE tb2.trial_member_id = tm.id AND tb2.status = 'scheduled'
                    ORDER BY tb2.booking_date ASC, tb2.id ASC
                    LIMIT 1) AS next_class_name,
                   (SELECT tb2.booking_date
                    FROM trial_bookings tb2
                    WHERE tb2.trial_member_id = tm.id AND tb2.status = 'scheduled'
                    ORDER BY tb2.booking_date ASC, tb2.id ASC
                    LIMIT 1) AS next_class_date,
                   (SELECT c2.start_time
                    FROM trial_bookings tb2
                    JOIN classes c2 ON tb2.class_id = c2.id
                    WHERE tb2.trial_member_id = tm.id AND tb2.status = 'scheduled'
                    ORDER BY tb2.booking_date ASC, tb2.id ASC
                    LIMIT 1) AS next_class_time
            FROM trial_members tm
            WHERE tm.id = ?";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $trial_member_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $member = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$member) {
        throw new Exception('Trial member not found');
    }

    echo json_encode(['success' => true, 'member' => $member]);
}

function handleMarkTrialMemberViewed($link) {
    $trial_member_id = (int)($_POST['trial_member_id'] ?? 0);
    if ($trial_member_id <= 0) {
        throw new Exception('Trial member ID is required');
    }

    if (!markTrialMemberViewed($link, $trial_member_id)) {
        throw new Exception('Could not mark trial member as viewed');
    }

    echo json_encode(['success' => true, 'message' => 'Marked as viewed']);
}

function handleAssignToClass($link) {
    $trial_member_id = $_POST['trial_member_id'] ?? '';
    $class_id = $_POST['class_id'] ?? '';
    $booking_date = $_POST['booking_date'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $override = trial_request_override_flag($_POST['override'] ?? '');
    
    if (empty($trial_member_id) || empty($class_id) || empty($booking_date)) {
        throw new Exception('Trial member, class, and date are required');
    }
    
    // Validate date is not in the past
    if (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
        throw new Exception('Cannot assign to a class in the past');
    }
    
    // Check if trial member exists and get their info
    $member_sql = "SELECT first_name, last_name, member_type FROM trial_members WHERE id = ?";
    $stmt_member = mysqli_prepare($link, $member_sql);
    mysqli_stmt_bind_param($stmt_member, "i", $trial_member_id);
    mysqli_stmt_execute($stmt_member);
    $member_result = mysqli_stmt_get_result($stmt_member);
    $member_info = mysqli_fetch_assoc($member_result);
    mysqli_stmt_close($stmt_member);
    
    if (!$member_info) {
        throw new Exception('Trial member not found');
    }
    
    // Check if class exists and get its info
    $class_sql = "SELECT name, member_types, capacity FROM classes WHERE id = ? AND is_active = 1";
    $stmt_class = mysqli_prepare($link, $class_sql);
    mysqli_stmt_bind_param($stmt_class, "i", $class_id);
    mysqli_stmt_execute($stmt_class);
    $class_result = mysqli_stmt_get_result($stmt_class);
    $class_info = mysqli_fetch_assoc($class_result);
    mysqli_stmt_close($stmt_class);
    
    if (!$class_info) {
        throw new Exception('Class not found or inactive');
    }
    
    // Check if member type is compatible with class ('both' is allowed in any class)
    $class_member_types = json_decode($class_info['member_types'] ?? '[]', true);
    if (!empty($class_member_types) && strtolower($member_info['member_type']) !== 'both' && !in_array($member_info['member_type'], $class_member_types)) {
        throw new Exception('This member type is not allowed for this class');
    }
    
    $capBlock = trial_admin_trial_cap_block($link, (int) $class_id, $booking_date, $override);
    if ($capBlock) {
        echo json_encode([
            'success' => false,
            'needs_override' => true,
            'message' => $capBlock['message'],
            'trial_count' => $capBlock['trial_count'] ?? 0,
        ]);
        return;
    }

    $capacity_sql = "SELECT 
                        (SELECT COUNT(*) FROM bookings WHERE class_id = ? AND booking_date = ?) +
                        (SELECT COUNT(*) FROM trial_bookings WHERE class_id = ? AND booking_date = ? AND status = 'scheduled') 
                        as total_bookings";
    $stmt_capacity = mysqli_prepare($link, $capacity_sql);
    mysqli_stmt_bind_param($stmt_capacity, "isis", $class_id, $booking_date, $class_id, $booking_date);
    mysqli_stmt_execute($stmt_capacity);
    $capacity_result = mysqli_stmt_get_result($stmt_capacity);
    $capacity_info = mysqli_fetch_assoc($capacity_result);
    mysqli_stmt_close($stmt_capacity);
    
    if ($capacity_info['total_bookings'] >= $class_info['capacity']) {
        throw new Exception('This class is already at full capacity for the selected date');
    }
    
    mysqli_begin_transaction($link);
    
    try {
        $token = bin2hex(random_bytes(32));
        $saved = trial_insert_or_revive_scheduled(
            $link,
            (int) $trial_member_id,
            (int) $class_id,
            $booking_date,
            $token,
            (string) $notes
        );
        if (empty($saved['ok'])) {
            if (!empty($saved['duplicate'])) {
                throw new Exception('Trial member is already assigned to this class on this date');
            }
            throw new Exception('Failed to assign trial member to class');
        }

        $update_status_sql = "UPDATE trial_members SET status = 'scheduled', updated_at = NOW() 
                              WHERE id = ? AND status = 'pending'";
        $stmt_status = mysqli_prepare($link, $update_status_sql);
        mysqli_stmt_bind_param($stmt_status, "i", $trial_member_id);
        mysqli_stmt_execute($stmt_status);
        mysqli_stmt_close($stmt_status);

        mysqli_commit($link);
        echo json_encode([
            'success' => true, 
            'message' => 'Trial member successfully assigned to ' . $class_info['name'] . ' on ' . date('M j, Y', strtotime($booking_date))
        ]);
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}
?>

