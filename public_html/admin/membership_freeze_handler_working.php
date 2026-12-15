<?php
// Working Membership Freeze Handler
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session first
session_start();

// Check if admin is logged in
if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Admin not authenticated']);
    exit;
}

// Include database config
if (!file_exists("../db_config.php")) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database config not found']);
    exit;
}

require_once "../db_config.php";

// Check database connection
if (!isset($link) || !$link) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

header('Content-Type: application/json');

// Test endpoint
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'success' => true, 
        'message' => 'Freeze handler is working',
        'admin_id' => $_SESSION['id'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $admin_id = $_SESSION['id'];
    
    try {
        switch ($action) {
            case 'bulk_freeze':
                handleBulkFreeze($link, $admin_id);
                break;
            case 'individual_freeze':
                handleIndividualFreeze($link, $admin_id);
                break;
            case 'unfreeze':
                handleUnfreeze($link, $admin_id);
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
                break;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Default response
echo json_encode(['success' => false, 'message' => 'Invalid request method']);

function handleBulkFreeze($link, $admin_id) {
    $freeze_type = $_POST['freeze_type'] ?? '';
    $freeze_days = intval($_POST['freeze_days'] ?? 0);
    $freeze_reason = $_POST['freeze_reason'] ?? 'Bulk freeze operation';
    
    if (!in_array($freeze_type, ['bulk_kids', 'bulk_adults', 'bulk_all']) || $freeze_days <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    // Simple bulk freeze - just update user account status
    $where_clause = "WHERE role IN ('member', 'coach')";
    if ($freeze_type === 'bulk_kids') {
        $where_clause .= " AND member_type = 'child'";
    } elseif ($freeze_type === 'bulk_adults') {
        $where_clause .= " AND member_type = 'adult'";
    }
    
    $sql = "UPDATE users SET 
            account_status = 'frozen',
            freeze_start_date = CURDATE(),
            freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
            freeze_reason = ?
            $where_clause";
    
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "is", $freeze_days, $freeze_reason);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to execute bulk freeze: " . mysqli_stmt_error($stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'success' => true, 
        'message' => "Successfully froze $affected_rows users for $freeze_days days",
        'affected_count' => $affected_rows
    ]);
}

function handleIndividualFreeze($link, $admin_id) {
    $user_id = intval($_POST['user_id'] ?? 0);
    $freeze_days = intval($_POST['freeze_days'] ?? 0);
    $freeze_reason = $_POST['freeze_reason'] ?? 'Individual freeze';
    
    if ($user_id <= 0 || $freeze_days <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    $sql = "UPDATE users SET 
            account_status = 'frozen',
            freeze_start_date = CURDATE(),
            freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
            freeze_reason = ?
            WHERE id = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "isi", $freeze_days, $freeze_reason, $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to execute individual freeze: " . mysqli_stmt_error($stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    if ($affected_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found or already frozen']);
        return;
    }
    
    echo json_encode([
        'success' => true, 
        'message' => "Successfully froze user for $freeze_days days"
    ]);
}

function handleUnfreeze($link, $admin_id) {
    $user_id = intval($_POST['user_id'] ?? 0);
    
    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    $sql = "UPDATE users SET 
            account_status = 'active',
            freeze_start_date = NULL,
            freeze_end_date = NULL,
            freeze_reason = NULL
            WHERE id = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    if (!$stmt) {
        throw new Exception("Failed to prepare statement: " . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to execute unfreeze: " . mysqli_stmt_error($stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    if ($affected_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found or not frozen']);
        return;
    }
    
    echo json_encode([
        'success' => true, 
        'message' => "Successfully unfroze user"
    ]);
}

mysqli_close($link);
?>
