<?php
/**
 * Update Gender Handler
 * 
 * This script handles updating gender information for competition entries
 * It updates both the users table and competition_entries table
 */

require_once 'coach_auth.php';
require_once '../db_config.php';

// Require authentication
requireCoachAccess();

// Set content type to JSON
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get POST data
    $user_id = $_POST['user_id'] ?? null;
    $competition_id = $_POST['competition_id'] ?? null;
    $new_gender = $_POST['gender'] ?? null;
    
    // Validate required fields
    if (!$user_id || !$competition_id || !$new_gender) {
        throw new Exception('Missing required fields: user_id, competition_id, or gender');
    }
    
    // Validate gender value
    $valid_genders = ['male', 'female', 'other'];
    if (!in_array($new_gender, $valid_genders)) {
        throw new Exception('Invalid gender value. Must be one of: ' . implode(', ', $valid_genders));
    }
    
    // Start transaction
    $link->begin_transaction();
    
    try {
        // 1. Update users table
        $update_user_sql = "UPDATE users SET gender = ? WHERE id = ?";
        $update_user_stmt = $link->prepare($update_user_sql);
        $update_user_stmt->bind_param("si", $new_gender, $user_id);
        
        if (!$update_user_stmt->execute()) {
            throw new Exception('Failed to update users table: ' . $update_user_stmt->error);
        }
        
        if ($update_user_stmt->affected_rows === 0) {
            throw new Exception('User not found or no changes made');
        }
        
        // 2. Update competition_entries table
        $update_entry_sql = "UPDATE competition_entries SET gender = ?, updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND competition_id = ?";
        $update_entry_stmt = $link->prepare($update_entry_sql);
        $update_entry_stmt->bind_param("sii", $new_gender, $user_id, $competition_id);
        
        if (!$update_entry_stmt->execute()) {
            throw new Exception('Failed to update competition_entries table: ' . $update_entry_stmt->error);
        }
        
        if ($update_entry_stmt->affected_rows === 0) {
            throw new Exception('Competition entry not found or no changes made');
        }
        
        // Commit transaction
        $link->commit();
        
        // Log the change
        error_log("Gender updated for user $user_id in competition $competition_id to: $new_gender by coach " . ($_SESSION['coach_id'] ?? 'unknown'));
        
        // Return success response
        echo json_encode([
            'success' => true,
            'message' => 'Gender updated successfully',
            'data' => [
                'user_id' => $user_id,
                'competition_id' => $competition_id,
                'gender' => $new_gender
            ]
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $link->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    
    // Log the error
    error_log("Gender update error: " . $e->getMessage());
}

// Close statements if they exist
if (isset($update_user_stmt)) {
    $update_user_stmt->close();
}
if (isset($update_entry_stmt)) {
    $update_entry_stmt->close();
}

// Close database connection
if (isset($link)) {
    $link->close();
}
?>
