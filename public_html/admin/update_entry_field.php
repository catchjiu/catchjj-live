<?php
// Update Entry Field Handler
// This file handles AJAX requests to update individual fields in competition entries

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "../session_middleware.php";

// Include the database config
require_once "../db_config.php";

// Require admin access
requireAdminAccess();

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$entry_id = $input['entry_id'] ?? null;
$field = $input['field'] ?? null;
$value = $input['value'] ?? null;

if (!$entry_id || !$field || $value === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

// Validate entry_id
if (!is_numeric($entry_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid entry ID']);
    exit;
}

// Define allowed fields and their validation rules
$allowed_fields = [
    'first_name' => ['table' => 'users', 'column' => 'first_name', 'type' => 'string'],
    'last_name' => ['table' => 'users', 'column' => 'last_name', 'type' => 'string'],
    'email' => ['table' => 'users', 'column' => 'email', 'type' => 'email'],
    'academy_name' => ['table' => 'competition_entries', 'column' => 'academy_name', 'type' => 'string'],
    'gender' => ['table' => 'competition_entries', 'column' => 'gender', 'type' => 'enum', 'values' => ['male', 'female', 'other']],
    'age_division' => ['table' => 'competition_entries', 'column' => 'age_division', 'type' => 'string'],
    'weight_class' => ['table' => 'competition_entries', 'column' => 'weight_class', 'type' => 'string'],
    'belt_level' => ['table' => 'competition_entries', 'column' => 'belt_level', 'type' => 'string'],
    'registration_status' => ['table' => 'competition_entries', 'column' => 'registration_status', 'type' => 'enum', 'values' => ['pending', 'confirmed', 'cancelled']],
    'payment_status' => ['table' => 'competition_entries', 'column' => 'payment_status', 'type' => 'enum', 'values' => ['pending', 'paid']]
];

if (!isset($allowed_fields[$field])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid field']);
    exit;
}

$field_config = $allowed_fields[$field];

// Validate value based on field type
switch ($field_config['type']) {
    case 'string':
        if (strlen($value) > 255) {
            echo json_encode(['success' => false, 'error' => 'Value too long']);
            exit;
        }
        break;
    case 'email':
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'error' => 'Invalid email format']);
            exit;
        }
        break;
    case 'enum':
        if (!in_array($value, $field_config['values'])) {
            echo json_encode(['success' => false, 'error' => 'Invalid value for field']);
            exit;
        }
        break;
}

// Start transaction
mysqli_begin_transaction($link);

try {
    // Check if entry exists
    $check_sql = "SELECT id FROM competition_entries WHERE id = ?";
    $check_stmt = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "i", $entry_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        throw new Exception('Entry not found');
    }
    mysqli_stmt_close($check_stmt);
    
    // Update the field
    if ($field_config['table'] === 'users') {
        // Update users table
        $user_sql = "SELECT user_id FROM competition_entries WHERE id = ?";
        $user_stmt = mysqli_prepare($link, $user_sql);
        mysqli_stmt_bind_param($user_stmt, "i", $entry_id);
        mysqli_stmt_execute($user_stmt);
        $user_result = mysqli_stmt_get_result($user_stmt);
        $user_row = mysqli_fetch_assoc($user_result);
        mysqli_stmt_close($user_stmt);
        
        if (!$user_row) {
            throw new Exception('User not found');
        }
        
        $update_sql = "UPDATE users SET {$field_config['column']} = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $value, $user_row['user_id']);
        
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception('Failed to update user field: ' . mysqli_error($link));
        }
        mysqli_stmt_close($update_stmt);
        
        // Also update competition_entries if it's a field that should be synced
        if (in_array($field, ['gender'])) {
            $sync_sql = "UPDATE competition_entries SET {$field_config['column']} = ? WHERE id = ?";
            $sync_stmt = mysqli_prepare($link, $sync_sql);
            mysqli_stmt_bind_param($sync_stmt, "si", $value, $entry_id);
            
            if (!mysqli_stmt_execute($sync_stmt)) {
                throw new Exception('Failed to sync field: ' . mysqli_error($link));
            }
            mysqli_stmt_close($sync_stmt);
        }
    } else {
        // Update competition_entries table
        $update_sql = "UPDATE competition_entries SET {$field_config['column']} = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $value, $entry_id);
        
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception('Failed to update entry field: ' . mysqli_error($link));
        }
        mysqli_stmt_close($update_stmt);
        
        // Also update users table if it's a field that should be synced
        if (in_array($field, ['gender'])) {
            $user_sql = "SELECT user_id FROM competition_entries WHERE id = ?";
            $user_stmt = mysqli_prepare($link, $user_sql);
            mysqli_stmt_bind_param($user_stmt, "i", $entry_id);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            $user_row = mysqli_fetch_assoc($user_result);
            mysqli_stmt_close($user_stmt);
            
            if ($user_row) {
                $sync_sql = "UPDATE users SET {$field_config['column']} = ? WHERE id = ?";
                $sync_stmt = mysqli_prepare($link, $sync_sql);
                mysqli_stmt_bind_param($sync_stmt, "si", $value, $user_row['user_id']);
                
                if (!mysqli_stmt_execute($sync_stmt)) {
                    throw new Exception('Failed to sync field: ' . mysqli_error($link));
                }
                mysqli_stmt_close($sync_stmt);
            }
        }
    }
    
    // Commit transaction
    mysqli_commit($link);
    
    echo json_encode(['success' => true, 'message' => 'Field updated successfully']);
    
} catch (Exception $e) {
    // Rollback transaction
    mysqli_rollback($link);
    
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

mysqli_close($link);
?>

