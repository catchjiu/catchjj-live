<?php
// Get Membership History - API endpoint for payment management
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_GET['user_id'] ?? '';

if (empty($user_id) || !is_numeric($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

try {
    // Get all memberships for this user (both active and historical)
    $memberships_sql = "SELECT 
        am.id as membership_id,
        am.membership_type,
        am.start_date,
        am.end_date,
        am.payment_status,
        am.payment_amount,
        am.last_payment_date,
        am.payment_due_date,
        am.class_credits,
        am.created_at,
        mp.duration_days,
        mp.category as plan_category,
        mp.class_pass,
        CASE 
            WHEN am.end_date >= CURDATE() THEN 1 
            ELSE 0 
        END as is_active
    FROM active_memberships am
    LEFT JOIN membership_plans mp ON am.membership_type = mp.plan_name
    WHERE am.user_id = ?
    
    UNION ALL
    
    SELECT 
        mh.id as membership_id,
        mh.membership_type,
        mh.start_date,
        mh.end_date,
        mh.payment_status,
        mh.payment_amount,
        mh.last_payment_date,
        mh.payment_due_date,
        mh.class_credits,
        mh.start_date as created_at,
        mp.duration_days,
        mp.category as plan_category,
        mp.class_pass,
        CASE 
            WHEN mh.end_date >= CURDATE() THEN 1 
            ELSE 0 
        END as is_active
    FROM membership_history mh
    LEFT JOIN membership_plans mp ON mh.membership_type = mp.plan_name
    WHERE mh.user_id = ?
    
    ORDER BY start_date DESC, created_at DESC";
    
    $stmt = mysqli_prepare($link, $memberships_sql);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $memberships = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    // Get payment history for this user
    $payments_sql = "SELECT 
        ph.id,
        ph.payment_amount,
        ph.payment_date,
        ph.payment_method,
        ph.payment_status,
        ph.notes,
        ph.created_at,
        COALESCE(am.membership_type, mh.membership_type) as membership_type
    FROM payment_history ph
    LEFT JOIN active_memberships am ON ph.membership_id = am.id
    LEFT JOIN membership_history mh ON ph.membership_id = mh.id
    WHERE ph.user_id = ?
    ORDER BY ph.payment_date DESC, ph.created_at DESC";
    
    $stmt = mysqli_prepare($link, $payments_sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $payments = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    
    // If no payment history found, try to get payments from membership records
    if (empty($payments)) {
        $membership_payments_sql = "SELECT 
            am.id as payment_id,
            am.payment_amount,
            COALESCE(am.last_payment_date, am.start_date) as payment_date,
            'N/A' as payment_method,
            am.payment_status,
            CONCAT('Payment for ', am.membership_type) as notes,
            am.created_at,
            am.membership_type
        FROM active_memberships am
        WHERE am.user_id = ? AND am.payment_amount > 0
        
        UNION ALL
        
        SELECT 
            mh.id as payment_id,
            mh.payment_amount,
            COALESCE(mh.last_payment_date, mh.start_date) as payment_date,
            'N/A' as payment_method,
            mh.payment_status,
            CONCAT('Payment for ', mh.membership_type) as notes,
            mh.start_date as created_at,
            mh.membership_type
        FROM membership_history mh
        WHERE mh.user_id = ? AND mh.payment_amount > 0
        
        ORDER BY payment_date DESC";
        
        $stmt = mysqli_prepare($link, $membership_payments_sql);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $payments = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    }
    
    // Get user info for context
    $user_sql = "SELECT first_name, last_name, email FROM users WHERE id = ?";
    $stmt = mysqli_prepare($link, $user_sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user_info = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    // Process data for better display
    foreach ($memberships as &$membership) {
        // Calculate days remaining or expired
        if ($membership['is_active']) {
            $days_remaining = max(0, (strtotime($membership['end_date']) - time()) / (24 * 60 * 60));
            $membership['days_remaining'] = round($days_remaining);
        }
        
        // Format dates
        $membership['start_date_formatted'] = date('M j, Y', strtotime($membership['start_date']));
        $membership['end_date_formatted'] = date('M j, Y', strtotime($membership['end_date']));
        
        // Ensure payment_amount is numeric
        $membership['payment_amount'] = floatval($membership['payment_amount'] ?? 0);
    }
    
    foreach ($payments as &$payment) {
        // Format dates
        $payment['payment_date_formatted'] = date('M j, Y', strtotime($payment['payment_date']));
        
        // Ensure payment_amount is numeric
        $payment['payment_amount'] = floatval($payment['payment_amount'] ?? 0);
    }
    
    $response_data = [
        'memberships' => $memberships,
        'payments' => $payments,
        'user_info' => $user_info,
        'summary' => [
            'total_memberships' => count($memberships),
            'active_memberships' => count(array_filter($memberships, function($m) { return $m['is_active']; })),
            'total_payments' => count($payments),
            'total_paid' => array_sum(array_column($payments, 'payment_amount'))
        ]
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $response_data,
        'message' => 'Membership history retrieved successfully'
    ]);

} catch (Exception $e) {
    error_log("Error fetching membership history: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve membership history: ' . $e->getMessage()
    ]);
} finally {
    if (isset($link)) {
        mysqli_close($link);
    }
}
?>
