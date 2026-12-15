<?php
// Security: Only allow access from localhost or specific IPs
$allowed_ips = ['127.0.0.1', '::1', 'localhost'];
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '';

// For development, you can comment out this check
if (!in_array($client_ip, $allowed_ips) && !in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Include database configuration
require_once 'db_config.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Debug logging
    error_log("Received input: " . print_r($input, true));
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $required_fields = ['user_id', 'first_name', 'last_name'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || trim($input[$field]) === '') {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $user_id = intval($input['user_id']);
    $first_name = trim($input['first_name']);
    $last_name = trim($input['last_name']);
    
    // Use the existing mysqli connection from db_config.php
    if (!$link) {
        throw new Exception('Database connection not available');
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Update users table
        $update_users_query = "
            UPDATE users 
            SET 
                first_name = ?,
                last_name = ?,
                old_card = ?,
                member_type = ?,
                belt_color = ?,
                phone_number = ?,
                email = ?
            WHERE id = ?
        ";
        
        // Prepare variables for the update
        $old_card = (string)($input['old_card'] ?? '');
        $member_type = (string)($input['member_type'] ?? '');
        $belt_color = (string)($input['belt_color'] ?? '');
        $phone_number = (string)($input['phone_number'] ?? '');
        $email = (string)($input['email'] ?? '');
        
        // Debug logging
        error_log("Variables prepared - old_card: '$old_card', member_type: '$member_type', belt_color: '$belt_color', phone_number: '$phone_number', email: '$email'");
        
        error_log("About to execute users update query");
        
        $stmt = mysqli_prepare($link, $update_users_query);
        if (!$stmt) {
            throw new Exception('Failed to prepare users update statement: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, 'sssssssi', 
            $first_name,
            $last_name,
            $old_card,
            $member_type,
            $belt_color,
            $phone_number,
            $email,
            $user_id
        );
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Failed to update user: ' . mysqli_error($link));
        }
        
        // Check if user has a membership
        $check_membership_query = "SELECT id FROM active_memberships WHERE user_id = ? LIMIT 1";
        $stmt = mysqli_prepare($link, $check_membership_query);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            // Update existing membership
            $update_membership_query = "
                UPDATE active_memberships 
                SET 
                    status = ?,
                    payment_status = ?,
                    membership_type = ?,
                    start_date = ?,
                    end_date = ?
                WHERE user_id = ?
            ";
            
            $stmt = mysqli_prepare($link, $update_membership_query);
            
            // Map status values to match database enum
            $status = (string)($input['status'] ?? '');
            if ($status === 'No Membership') {
                $status = 'expired'; // Use 'expired' instead of 'inactive'
            } elseif ($status === 'inactive') {
                $status = 'expired'; // Map 'inactive' to 'expired'
            }
            
            // Map payment_status values to match database enum
            $payment_status = (string)($input['payment_status'] ?? 'pending');
            if ($status === 'expired' || $status === 'No Membership') {
                $payment_status = 'pending'; // Default for expired memberships
            } elseif ($payment_status === 'N/A') {
                $payment_status = 'pending'; // Map 'N/A' to 'pending'
            }
            
            $membership_type = (string)($input['membership_type'] ?? '');
            $start_date = (string)($input['starts_at'] ?? '');
            $end_date = (string)($input['expires_at'] ?? '');
            
            mysqli_stmt_bind_param($stmt, 'sssssi', 
                $status,
                $payment_status,
                $membership_type,
                $start_date,
                $end_date,
                $user_id
            );
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to update membership: ' . mysqli_error($link));
            }
        } else if ($input['status'] !== 'No Membership') {
            // Create new membership if user doesn't have one and status is not "No Membership"
            $create_membership_query = "
                INSERT INTO active_memberships (
                    user_id, 
                    status, 
                    payment_status, 
                    membership_type, 
                    start_date, 
                    end_date,
                    updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ";
            
            $stmt = mysqli_prepare($link, $create_membership_query);
            $status = (string)($input['status'] ?? '');
            $payment_status = (string)($input['payment_status'] ?? 'pending');
            $membership_type = (string)($input['membership_type'] ?? '');
            $start_date = (string)($input['starts_at'] ?? '');
            $end_date = (string)($input['expires_at'] ?? '');
            
            mysqli_stmt_bind_param($stmt, 'isssss', 
                $user_id,
                $status,
                $payment_status,
                $membership_type,
                $start_date,
                $end_date
            );
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Failed to create membership: ' . mysqli_error($link));
            }
        }
        
        // Commit transaction
        mysqli_commit($link);
        
        // Return success response
        echo json_encode([
            'success' => true,
            'message' => 'Member updated successfully'
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($link);
        throw $e;
    }
    
} catch (Exception $e) {
    // Log general errors
    error_log("Error in update_member.php: " . $e->getMessage());
    
    // Ensure we return a valid JSON response even on errors
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred',
        'error' => $e->getMessage()
    ]);
} catch (Error $e) {
    // Log fatal errors
    error_log("Fatal error in update_member.php: " . $e->getMessage());
    
    // Ensure we return a valid JSON response even on fatal errors
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => 'A fatal error occurred',
        'error' => $e->getMessage()
    ]);
}
?>
