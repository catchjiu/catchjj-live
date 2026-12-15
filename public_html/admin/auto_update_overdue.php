<?php
/**
 * Automatic Overdue Membership Update
 * This script automatically changes expired "paid" memberships to "overdue"
 * Can be run via cron job daily, or called on page load
 */
require_once "../db_config.php";

// Set execution time limit for large datasets
set_time_limit(300); // 5 minutes

try {
    // Start transaction
    mysqli_begin_transaction($link);
    
    // Update expired paid memberships to overdue
    $update_sql = "UPDATE active_memberships 
                  SET payment_status = 'overdue'
                  WHERE end_date < CURDATE() 
                    AND payment_status = 'paid'";
    
    mysqli_query($link, $update_sql);
    $updated_memberships = mysqli_affected_rows($link);
    
    // Also update user payment_status for consistency
    $update_users_sql = "UPDATE users u
                        INNER JOIN active_memberships am ON u.id = am.user_id
                        SET u.payment_status = 'overdue'
                        WHERE am.end_date < CURDATE() 
                          AND am.payment_status = 'overdue'
                          AND u.payment_status = 'active'";
    
    mysqli_query($link, $update_users_sql);
    $updated_users = mysqli_affected_rows($link);
    
    // Commit transaction
    mysqli_commit($link);
    
    // Log the update (optional - can be written to a log file)
    $log_message = date('Y-m-d H:i:s') . " - Updated $updated_memberships membership(s) and $updated_users user(s) to overdue status\n";
    error_log($log_message);
    
    // Return result (for API calls or cron logging)
    if (php_sapi_name() === 'cli' || isset($_GET['api'])) {
        echo json_encode([
            'success' => true,
            'memberships_updated' => $updated_memberships,
            'users_updated' => $updated_users,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
} catch (Exception $e) {
    mysqli_rollback($link);
    error_log("Error in auto_update_overdue.php: " . $e->getMessage());
    
    if (php_sapi_name() === 'cli' || isset($_GET['api'])) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

mysqli_close($link);
?>

