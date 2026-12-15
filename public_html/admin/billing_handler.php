<?php
/**
 * Billing Handler - Processes billing-related actions
 * Handles moving memberships from active_memberships to membership_history
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'move_to_history') {
    $user_id = $_POST['user_id'] ?? '';
    $membership_id = $_POST['membership_id'] ?? '';
    
    if (empty($user_id) || empty($membership_id)) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
        exit;
    }
    
    try {
        // Start transaction
        mysqli_begin_transaction($link);
        
        // Get the membership data from active_memberships
        $select_sql = "SELECT 
            user_id,
            membership_type,
            start_date,
            end_date,
            payment_status,
            payment_amount,
            last_payment_date,
            payment_due_date,
            class_credits,
            COALESCE(is_frozen, 0) as is_frozen,
            freeze_start_date,
            freeze_end_date,
            freeze_reason,
            created_at
        FROM active_memberships 
        WHERE id = ? AND user_id = ?";
        
        $stmt = mysqli_prepare($link, $select_sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare select statement: " . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, "ii", $membership_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $membership = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if (!$membership) {
            throw new Exception("Membership not found");
        }
        
        // Check if membership_history has freeze columns by attempting to describe the table
        $check_columns = "SHOW COLUMNS FROM membership_history LIKE 'is_frozen'";
        $column_check = mysqli_query($link, $check_columns);
        $has_freeze_fields = mysqli_num_rows($column_check) > 0;
        
        // Insert into membership_history - use different queries based on available columns
        if ($has_freeze_fields) {
            $insert_sql = "INSERT INTO membership_history (
                user_id,
                membership_type,
                start_date,
                end_date,
                payment_status,
                payment_amount,
                last_payment_date,
                payment_due_date,
                class_credits,
                is_frozen,
                freeze_start_date,
                freeze_end_date,
                freeze_reason
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($link, $insert_sql);
            if (!$stmt) {
                throw new Exception("Failed to prepare insert statement: " . mysqli_error($link));
            }
            
            mysqli_stmt_bind_param($stmt, "issssdsssiss", 
                $membership['user_id'],
                $membership['membership_type'],
                $membership['start_date'],
                $membership['end_date'],
                $membership['payment_status'],
                $membership['payment_amount'],
                $membership['last_payment_date'],
                $membership['payment_due_date'],
                $membership['class_credits'],
                $membership['is_frozen'],
                $membership['freeze_start_date'],
                $membership['freeze_end_date'],
                $membership['freeze_reason']
            );
        } else {
            // Fallback for tables without freeze fields
            $insert_sql = "INSERT INTO membership_history (
                user_id,
                membership_type,
                start_date,
                end_date,
                payment_status,
                payment_amount,
                last_payment_date,
                payment_due_date,
                class_credits
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = mysqli_prepare($link, $insert_sql);
            if (!$stmt) {
                throw new Exception("Failed to prepare insert statement: " . mysqli_error($link));
            }
            
            mysqli_stmt_bind_param($stmt, "issssdsss", 
                $membership['user_id'],
                $membership['membership_type'],
                $membership['start_date'],
                $membership['end_date'],
                $membership['payment_status'],
                $membership['payment_amount'],
                $membership['last_payment_date'],
                $membership['payment_due_date'],
                $membership['class_credits']
            );
        }
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to insert into membership_history: " . mysqli_stmt_error($stmt));
        }
        
        $history_id = mysqli_insert_id($link);
        mysqli_stmt_close($stmt);
        
        // Update payment_history records to reference the new history ID
        $update_payment_sql = "UPDATE payment_history 
                              SET membership_id = ? 
                              WHERE membership_id = ? AND user_id = ?";
        $stmt = mysqli_prepare($link, $update_payment_sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare payment update statement: " . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, "iii", $history_id, $membership_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        // Delete from active_memberships
        $delete_sql = "DELETE FROM active_memberships WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($link, $delete_sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare delete statement: " . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, "ii", $membership_id, $user_id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to delete from active_memberships: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        echo json_encode([
            'success' => true,
            'message' => 'Membership moved to history successfully'
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($link);
        error_log("Error moving membership to history: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Failed to move membership: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

mysqli_close($link);
?>

