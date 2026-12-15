<?php
/**
 * Password Change Handler for Competition Coaches
 * Handles password change requests from the settings modal
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once 'coach_auth.php';
require_once 'coach_languages.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$lang = getCurrentLanguage();

// Initialize response variables
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Debug logging
    error_log("Password change attempt for coach ID: " . $coach_id);
    
    // Validate input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = getTranslation('all_fields_required', $lang);
        error_log("Password change validation failed: Empty fields");
    } elseif ($new_password !== $confirm_password) {
        $error_message = getTranslation('passwords_dont_match', $lang);
        error_log("Password change validation failed: Passwords don't match");
    } elseif (strlen($new_password) < 8) {
        $error_message = getTranslation('password_too_short', $lang);
        error_log("Password change validation failed: Password too short");
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/', $new_password)) {
        $error_message = getTranslation('password_requirements_not_met', $lang);
        error_log("Password change validation failed: Requirements not met");
    } else {
        try {
            // Check database connection
            if (!isset($link) || !$link) {
                error_log("Password change error: Database connection not available");
                $error_message = getTranslation('database_connection_error', $lang);
            } else {
                error_log("Database connection available, proceeding with password change");
                
                // Get current password hash from password_hash field
                $stmt = $link->prepare("SELECT id, password_hash FROM comp_coaches WHERE id = ?");
                if (!$stmt) {
                    error_log("Password change error: Failed to prepare SELECT statement: " . $link->error);
                    $error_message = getTranslation('error_occurred', $lang);
                } else {
                    $stmt->bind_param("i", $coach_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows === 0) {
                        error_log("Password change error: Coach not found with ID: " . $coach_id);
                        $error_message = getTranslation('coach_not_found', $lang);
                    } else {
                        $coach = $result->fetch_assoc();
                        $current_password_hash = $coach['password_hash'];
                        
                        if (empty($current_password_hash)) {
                            error_log("Password change error: Empty password hash for coach ID: " . $coach_id);
                            $error_message = getTranslation('password_field_not_found', $lang);
                        } elseif (password_verify($current_password, $current_password_hash)) {
                            error_log("Current password verified successfully");
                            
                            // Hash new password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            
                            // Update password in database using password_hash field
                            $update_stmt = $link->prepare("UPDATE comp_coaches SET password_hash = ? WHERE id = ?");
                            if (!$update_stmt) {
                                error_log("Password change error: Failed to prepare UPDATE statement: " . $link->error);
                                $error_message = getTranslation('failed_to_update_password', $lang);
                            } else {
                                $update_stmt->bind_param("si", $hashed_password, $coach_id);
                                
                                if ($update_stmt->execute()) {
                                    error_log("Password updated successfully for coach ID: " . $coach_id);
                                    $success_message = getTranslation('password_updated_successfully', $lang);
                                    
                                    // Try to log the activity (optional)
                                    try {
                                        $log_stmt = $link->prepare("INSERT INTO coach_activity_log (coach_id, action, details, created_at) VALUES (?, 'password_change', 'Password changed successfully', NOW())");
                                        if ($log_stmt) {
                                            $log_stmt->bind_param("is", $coach_id, 'password_change');
                                            $log_stmt->execute();
                                            error_log("Password change logged successfully");
                                        }
                                    } catch (Exception $log_e) {
                                        // Log error but don't fail the password change
                                        error_log("Password change log error (non-critical): " . $log_e->getMessage());
                                    }
                                } else {
                                    error_log("Password change error: Failed to execute UPDATE: " . $update_stmt->error);
                                    $error_message = getTranslation('failed_to_update_password', $lang);
                                }
                            }
                        } else {
                            error_log("Password change error: Current password verification failed");
                            $error_message = getTranslation('current_password_incorrect', $lang);
                        }
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Password change exception: " . $e->getMessage());
            $error_message = getTranslation('error_occurred', $lang);
        }
    }
}

// Log final result
if ($success_message) {
    error_log("Password change completed successfully");
} else {
    error_log("Password change failed with error: " . $error_message);
}

// Redirect back to dashboard with message
$redirect_url = "coach_dashboard.php?lang=" . $lang;

if ($success_message) {
    $redirect_url .= "&success=" . urlencode($success_message);
}

if ($error_message) {
    $redirect_url .= "&error=" . urlencode($error_message);
}

error_log("Redirecting to: " . $redirect_url);
header("Location: " . $redirect_url);
exit();
?>
