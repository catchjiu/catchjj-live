<?php
// Membership Freeze Handler
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

header('Content-Type: application/json');

// Allow GET requests for testing purposes
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Test endpoint to verify handler is working
    echo json_encode([
        'success' => true, 
        'message' => 'Membership freeze handler is working correctly',
        'status' => 'ready',
        'available_actions' => ['bulk_freeze', 'individual_freeze', 'unfreeze', 'get_freeze_status'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$admin_id = $_SESSION['id'] ?? 0;

if (!$admin_id) {
    echo json_encode(['success' => false, 'message' => 'Admin not authenticated']);
    exit;
}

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
        case 'get_freeze_status':
            getFreezeStatus($link);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

function handleBulkFreeze($link, $admin_id) {
    $freeze_type = $_POST['freeze_type'] ?? '';
    $freeze_days = intval($_POST['freeze_days'] ?? 0);
    $freeze_reason = $_POST['freeze_reason'] ?? 'Bulk freeze operation';
    
    if (!in_array($freeze_type, ['bulk_kids', 'bulk_adults', 'bulk_all']) || $freeze_days <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Build WHERE clause based on freeze type
        $where_clause = "WHERE m.end_date >= CURDATE()";
        if ($freeze_type === 'bulk_kids') {
            $where_clause .= " AND u.member_type = 'child'";
        } elseif ($freeze_type === 'bulk_adults') {
            $where_clause .= " AND u.member_type = 'adult'";
        } elseif ($freeze_type === 'bulk_girls') {
            $where_clause .= " AND u.member_type = 'girls'";
        }
        
        // Get all affected memberships
        $sql = "SELECT m.id, m.user_id, m.end_date, m.is_frozen 
                FROM active_memberships m 
                JOIN users u ON m.user_id = u.id 
                $where_clause";
        
        $result = mysqli_query($link, $sql);
        if (!$result) {
            throw new Exception("Failed to fetch memberships: " . mysqli_error($link));
        }
        
        $affected_count = 0;
        $target_ids = [];
        
        while ($row = mysqli_fetch_assoc($result)) {
            $membership_id = $row['id'];
            $user_id = $row['user_id'];
            $current_end_date = $row['end_date'];
            $is_already_frozen = $row['is_frozen'];
            
            // Calculate new end date
            $new_end_date = date('Y-m-d', strtotime($current_end_date . " + $freeze_days days"));
            
            // Update membership
            $update_sql = "UPDATE active_memberships SET 
                           is_frozen = TRUE,
                           freeze_start_date = CURDATE(),
                           freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
                           freeze_reason = ?,
                           freeze_days_added = ?,
                           end_date = ?
                           WHERE id = ?";
            
            $stmt = mysqli_prepare($link, $update_sql);
            mysqli_stmt_bind_param($stmt, "isis", $freeze_days, $freeze_reason, $freeze_days, $new_end_date, $membership_id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update membership $membership_id: " . mysqli_stmt_error($stmt));
            }
            
            // Update user account status
            $user_update_sql = "UPDATE users SET 
                               account_status = 'frozen',
                               freeze_start_date = CURDATE(),
                               freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
                               freeze_reason = ?
                               WHERE id = ?";
            
            $user_stmt = mysqli_prepare($link, $user_update_sql);
            mysqli_stmt_bind_param($user_stmt, "isi", $freeze_days, $freeze_reason, $user_id);
            
            if (!mysqli_stmt_execute($user_stmt)) {
                throw new Exception("Failed to update user $user_id: " . mysqli_stmt_error($user_stmt));
            }
            
            $target_ids[] = $user_id;
            $affected_count++;
            
            mysqli_stmt_close($stmt);
            mysqli_stmt_close($user_stmt);
        }
        
        // Log the bulk freeze operation
        $log_sql = "INSERT INTO membership_freeze_log 
                    (admin_id, freeze_type, target_ids, freeze_days, freeze_reason) 
                    VALUES (?, ?, ?, ?, ?)";
        
        $log_stmt = mysqli_prepare($link, $log_sql);
        $target_ids_json = json_encode($target_ids);
        mysqli_stmt_bind_param($log_stmt, "issis", $admin_id, $freeze_type, $target_ids_json, $freeze_days, $freeze_reason);
        
        if (!mysqli_stmt_execute($log_stmt)) {
            throw new Exception("Failed to log freeze operation: " . mysqli_stmt_error($log_stmt));
        }
        
        mysqli_stmt_close($log_stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        echo json_encode([
            'success' => true, 
            'message' => "Successfully froze $affected_count memberships for $freeze_days days",
            'affected_count' => $affected_count
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function handleIndividualFreeze($link, $admin_id) {
    $user_id = intval($_POST['user_id'] ?? 0);
    $freeze_days = intval($_POST['freeze_days'] ?? 0);
    $freeze_reason = $_POST['freeze_reason'] ?? 'Individual freeze';
    
    if ($user_id <= 0 || $freeze_days <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Get current membership
        $sql = "SELECT m.id, m.end_date, m.is_frozen 
                FROM active_memberships m 
                WHERE m.user_id = ? AND m.end_date >= CURDATE()
                ORDER BY m.end_date DESC LIMIT 1";
        
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) === 0) {
            throw new Exception("No active membership found for user");
        }
        
        $membership = mysqli_fetch_assoc($result);
        $membership_id = $membership['id'];
        $current_end_date = $membership['end_date'];
        $is_already_frozen = $membership['is_frozen'];
        
        if ($is_already_frozen) {
            throw new Exception("Membership is already frozen");
        }
        
        // Calculate new end date
        $new_end_date = date('Y-m-d', strtotime($current_end_date . " + $freeze_days days"));
        
        // Update membership
        $update_sql = "UPDATE active_memberships SET 
                      is_frozen = TRUE,
                      freeze_start_date = CURDATE(),
                      freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
                      freeze_reason = ?,
                      freeze_days_added = ?,
                      end_date = ?
                      WHERE id = ?";
        
        $update_stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "isisi", $freeze_days, $freeze_reason, $freeze_days, $new_end_date, $membership_id);
        
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception("Failed to update membership: " . mysqli_stmt_error($update_stmt));
        }
        
        // Update user account status
        $user_update_sql = "UPDATE users SET 
                           account_status = 'frozen',
                           freeze_start_date = CURDATE(),
                           freeze_end_date = DATE_ADD(CURDATE(), INTERVAL ? DAY),
                           freeze_reason = ?
                           WHERE id = ?";
        
        $user_stmt = mysqli_prepare($link, $user_update_sql);
        mysqli_stmt_bind_param($user_stmt, "isi", $freeze_days, $freeze_reason, $user_id);
        
        if (!mysqli_stmt_execute($user_stmt)) {
            throw new Exception("Failed to update user: " . mysqli_stmt_error($user_stmt));
        }
        
        // Log the individual freeze operation
        $log_sql = "INSERT INTO membership_freeze_log 
                    (admin_id, freeze_type, target_ids, freeze_days, freeze_reason) 
                    VALUES (?, 'individual', ?, ?, ?)";
        
        $log_stmt = mysqli_prepare($link, $log_sql);
        $target_ids_json = json_encode([$user_id]);
        mysqli_stmt_bind_param($log_stmt, "isis", $admin_id, $target_ids_json, $freeze_days, $freeze_reason);
        
        if (!mysqli_stmt_execute($log_stmt)) {
            throw new Exception("Failed to log freeze operation: " . mysqli_stmt_error($log_stmt));
        }
        
        mysqli_stmt_close($stmt);
        mysqli_stmt_close($update_stmt);
        mysqli_stmt_close($user_stmt);
        mysqli_stmt_close($log_stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        echo json_encode([
            'success' => true, 
            'message' => "Successfully froze membership for $freeze_days days"
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function handleUnfreeze($link, $admin_id) {
    $user_id = intval($_POST['user_id'] ?? 0);
    
    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Update membership
        $update_sql = "UPDATE active_memberships SET 
                       is_frozen = FALSE,
                       freeze_start_date = NULL,
                       freeze_end_date = NULL,
                       freeze_reason = NULL,
                       freeze_days_added = 0
                       WHERE user_id = ? AND is_frozen = TRUE";
        
        $stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to unfreeze membership: " . mysqli_stmt_error($stmt));
        }
        
        // Update user account status
        $user_update_sql = "UPDATE users SET 
                           account_status = 'active',
                           freeze_start_date = NULL,
                           freeze_end_date = NULL,
                           freeze_reason = NULL
                           WHERE id = ?";
        
        $user_stmt = mysqli_prepare($link, $user_update_sql);
        mysqli_stmt_bind_param($user_stmt, "i", $user_id);
        
        if (!mysqli_stmt_execute($user_stmt)) {
            throw new Exception("Failed to update user: " . mysqli_stmt_error($user_stmt));
        }
        
        // Update freeze log
        $log_update_sql = "UPDATE membership_freeze_log 
                          SET unfreeze_date = NOW(), status = 'unfrozen'
                          WHERE target_ids LIKE ? AND status = 'active'";
        
        $log_stmt = mysqli_prepare($link, $log_update_sql);
        $search_pattern = "%$user_id%";
        mysqli_stmt_bind_param($log_stmt, "s", $search_pattern);
        
        if (!mysqli_stmt_execute($log_stmt)) {
            throw new Exception("Failed to update freeze log: " . mysqli_stmt_error($log_stmt));
        }
        
        mysqli_stmt_close($stmt);
        mysqli_stmt_close($user_stmt);
        mysqli_stmt_close($log_stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        echo json_encode([
            'success' => true, 
            'message' => "Successfully unfroze membership"
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function getFreezeStatus($link) {
    $user_id = intval($_POST['user_id'] ?? 0);
    
    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        return;
    }
    
    $sql = "SELECT m.is_frozen, m.freeze_start_date, m.freeze_end_date, m.freeze_reason, m.freeze_days_added,
                   u.account_status, u.freeze_start_date as user_freeze_start, u.freeze_end_date as user_freeze_end
            FROM users u 
            LEFT JOIN active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()
            WHERE u.id = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    $status = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'success' => true,
        'status' => $status
    ]);
}

mysqli_close($link);
?>
