<?php
// Payment Handler - Handles payment updates and membership changes
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);
require_once "calendar_event_manager.php";

// Set content type to JSON
header('Content-Type: application/json; charset=utf-8');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => 'Invalid action'];

try {
    switch ($action) {
        case 'update_payment':
            $response = handlePaymentUpdate($link);
            break;
            
        case 'update_membership':
            $response = handleMembershipUpdate($link);
            break;
            
        case 'add_payment_history':
            $response = handlePaymentHistory($link);
            break;
            
        case 'update_class_credits':
            $response = handleClassCreditsUpdate($link);
            break;
            
        default:
            $response = ['success' => false, 'message' => 'Invalid action specified'];
    }
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
}

echo json_encode($response);
exit;

// Function to handle payment status updates
function handlePaymentUpdate($link) {
    $user_id = $_POST['user_id'] ?? '';
    $membership_id = $_POST['membership_id'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';
    $payment_amount = $_POST['payment_amount'] ?? '';
    $payment_date = $_POST['payment_date'] ?? '';
    
    if (empty($user_id) || empty($payment_status)) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    // Validate payment status
    $valid_statuses = ['paid', 'pending', 'overdue'];
    if (!in_array($payment_status, $valid_statuses)) {
        return ['success' => false, 'message' => 'Invalid payment status'];
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Update membership payment status
        if (!empty($membership_id)) {
            $sql = "UPDATE active_memberships SET 
                        payment_status = ?, 
                        payment_amount = ?, 
                        last_payment_date = ?
                    WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "sssii", $payment_status, $payment_amount, $payment_date, $membership_id, $user_id);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update membership: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        }
        
        // Update user payment status
        $user_payment_status = ($payment_status === 'paid') ? 'active' : 
                              (($payment_status === 'overdue') ? 'overdue' : 'active');
        
        $sql = "UPDATE users SET 
                    payment_status = ?, 
                    last_payment_date = ?
                WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $user_payment_status, $payment_date, $user_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update user: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Add to payment history if payment is made
        if ($payment_status === 'paid' && !empty($payment_amount) && !empty($payment_date)) {
            $sql = "INSERT INTO payment_history (user_id, membership_id, payment_amount, payment_date, payment_method, payment_status, notes) 
                    VALUES (?, ?, ?, ?, 'admin_update', 'completed', 'Payment updated by admin')";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "iids", $user_id, $membership_id, $payment_amount, $payment_date);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to add payment history: " . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        }
        
        // Commit transaction
        mysqli_commit($link);
        
        return [
            'success' => true, 
            'message' => 'Payment status updated successfully',
            'payment_status' => $payment_status,
            'user_status' => $user_payment_status
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

// Function to handle membership updates
function handleMembershipUpdate($link) {
    $user_id = $_POST['user_id'] ?? '';
    $membership_type = $_POST['membership_type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $payment_amount = $_POST['payment_amount'] ?? '';
    $payment_due_date = $_POST['payment_due_date'] ?? '';
    
    if (empty($user_id) || empty($membership_type) || empty($start_date) || empty($end_date)) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    // Validate dates
    if (strtotime($start_date) >= strtotime($end_date)) {
        return ['success' => false, 'message' => 'End date must be after start date'];
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Get plan details to calculate class credits
        $sql = "SELECT duration_days, class_pass FROM membership_plans WHERE plan_name = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "s", $membership_type);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $plan = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        $class_credits = 0;
        if ($plan && $plan['class_pass']) {
            // Extract number from plan name (e.g., "4 Class Pass" -> 4)
            if (preg_match('/(\d+)\s*Class/', $membership_type, $matches)) {
                $class_credits = (int)$matches[1];
            }
        }
        
        // Check if user already has an active membership - improved logic
        $sql = "SELECT id, end_date FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $existing_membership = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if ($existing_membership) {
            // Update existing membership - extend or modify current one
            $sql = "UPDATE active_memberships SET 
                        membership_type = ?, 
                        start_date = ?, 
                        end_date = ?, 
                        class_credits = ?,
                        payment_status = 'paid',
                        payment_amount = ?,
                        last_payment_date = CURDATE(),
                        payment_due_date = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?";
            $stmt = mysqli_prepare($link, $sql);
            $due = !empty($payment_due_date) ? $payment_due_date : $end_date;
            mysqli_stmt_bind_param($stmt, "sssidsi", $membership_type, $start_date, $end_date, $class_credits, $payment_amount, $due, $existing_membership['id']);
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Failed to update existing membership: " . mysqli_stmt_error($stmt));
            }
            
            $membership_id = $existing_membership['id'];
        } else {
            // Check if there are any expired memberships to update instead of creating new ones
            $sql = "SELECT id FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1";
            $stmt = mysqli_prepare($link, $sql);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $expired_membership = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            
            if ($expired_membership) {
                // Update expired membership instead of creating new one
                $sql = "UPDATE active_memberships SET 
                            membership_type = ?, 
                            start_date = ?, 
                            end_date = ?, 
                            class_credits = ?,
                            payment_status = 'paid',
                            payment_amount = ?,
                            last_payment_date = CURDATE(),
                            payment_due_date = ?,
                            updated_at = CURRENT_TIMESTAMP
                        WHERE id = ?";
                $stmt = mysqli_prepare($link, $sql);
                $due = !empty($payment_due_date) ? $payment_due_date : $end_date;
                mysqli_stmt_bind_param($stmt, "sssidsi", $membership_type, $start_date, $end_date, $class_credits, $payment_amount, $due, $expired_membership['id']);
                
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to update expired membership: " . mysqli_stmt_error($stmt));
                }
                
                $membership_id = $expired_membership['id'];
                
                // Update calendar event if Google Calendar is connected
                if (isset($_SESSION['google_calendar_token']) && !empty($_SESSION['google_calendar_token'])) {
                    try {
                        // Get user info for calendar event
                        $user_sql = "SELECT first_name, last_name, email FROM users WHERE id = ?";
                        $user_stmt = mysqli_prepare($link, $user_sql);
                        mysqli_stmt_bind_param($user_stmt, "i", $user_id);
                        mysqli_stmt_execute($user_stmt);
                        $user_result = mysqli_stmt_get_result($user_stmt);
                        $user = mysqli_fetch_assoc($user_result);
                        mysqli_stmt_close($user_stmt);
                        
                        if ($user) {
                            $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
                            
                            // Get existing event ID and delete old event
                            $existing_event_id = getCalendarEventId($link, $membership_id);
                            if ($existing_event_id) {
                                deleteCalendarEvent($_SESSION['google_calendar_token'], $calendar_id, $existing_event_id);
                            }
                            
                            // Create new event with updated date
                            $membership_data = [
                                'first_name' => $user['first_name'],
                                'last_name' => $user['last_name'],
                                'email' => $user['email'],
                                'membership_type' => $membership_type,
                                'end_date' => $end_date,
                                'membership_id' => $membership_id
                            ];
                            
                            $event_result = createCalendarEventWithId($_SESSION['google_calendar_token'], $membership_data, $calendar_id);
                            if ($event_result['success'] && isset($event_result['event_id'])) {
                                storeCalendarEventId($link, $membership_id, $event_result['event_id']);
                            }
                        }
                    } catch (Exception $e) {
                        // Log error but don't fail the membership update
                        error_log("Calendar event update error: " . $e->getMessage());
                    }
                }
            } else {
                // Create new membership only if no existing ones found
                $sql = "INSERT INTO active_memberships (user_id, membership_type, start_date, end_date, class_credits, payment_status, payment_amount, last_payment_date, payment_due_date) 
                        VALUES (?, ?, ?, ?, ?, 'paid', ?, CURDATE(), ?)";
                $stmt = mysqli_prepare($link, $sql);
                $due = !empty($payment_due_date) ? $payment_due_date : $end_date;
                mysqli_stmt_bind_param($stmt, "isssids", $user_id, $membership_type, $start_date, $end_date, $class_credits, $payment_amount, $due);
                
                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Failed to create new membership: " . mysqli_stmt_error($stmt));
                }
                
                $membership_id = mysqli_insert_id($link);
                
                // Create calendar event if Google Calendar is connected
                if (isset($_SESSION['google_calendar_token']) && !empty($_SESSION['google_calendar_token'])) {
                    try {
                        // Get user info for calendar event
                        $user_sql = "SELECT first_name, last_name, email FROM users WHERE id = ?";
                        $user_stmt = mysqli_prepare($link, $user_sql);
                        mysqli_stmt_bind_param($user_stmt, "i", $user_id);
                        mysqli_stmt_execute($user_stmt);
                        $user_result = mysqli_stmt_get_result($user_stmt);
                        $user = mysqli_fetch_assoc($user_result);
                        mysqli_stmt_close($user_stmt);
                        
                        if ($user) {
                            $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
                            $membership_data = [
                                'first_name' => $user['first_name'],
                                'last_name' => $user['last_name'],
                                'email' => $user['email'],
                                'membership_type' => $membership_type,
                                'end_date' => $end_date,
                                'membership_id' => $membership_id
                            ];
                            
                            // Create new calendar event
                            $event_result = createCalendarEventWithId($_SESSION['google_calendar_token'], $membership_data, $calendar_id);
                            if ($event_result['success'] && isset($event_result['event_id'])) {
                                storeCalendarEventId($link, $membership_id, $event_result['event_id']);
                            }
                        }
                    } catch (Exception $e) {
                        // Log error but don't fail the membership creation
                        error_log("Calendar event creation error: " . $e->getMessage());
                    }
                }
            }
        }
        
        // Note: $stmt may not be defined here, so we don't close it
        
        // Update user payment status
        $sql = "UPDATE users SET payment_status = 'active', last_payment_date = CURDATE() WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update user: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Add to payment history
        $sql = "INSERT INTO payment_history (user_id, membership_id, payment_amount, payment_date, payment_method, payment_status, notes) 
                VALUES (?, ?, ?, CURDATE(), 'admin_update', 'completed', 'Membership updated by admin')";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "iid", $user_id, $membership_id, $payment_amount);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to add payment history: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        // Update calendar event AFTER transaction commits (so it doesn't block the update)
        if (isset($_SESSION['google_calendar_token']) && !empty($_SESSION['google_calendar_token'])) {
            try {
                // Get user info for calendar event
                $user_sql = "SELECT first_name, last_name, email FROM users WHERE id = ?";
                $user_stmt = mysqli_prepare($link, $user_sql);
                mysqli_stmt_bind_param($user_stmt, "i", $user_id);
                mysqli_stmt_execute($user_stmt);
                $user_result = mysqli_stmt_get_result($user_stmt);
                $user = mysqli_fetch_assoc($user_result);
                mysqli_stmt_close($user_stmt);
                
                if ($user) {
                    $calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
                    
                    // Get existing event ID and delete old event
                    $existing_event_id = getCalendarEventId($link, $membership_id);
                    if ($existing_event_id) {
                        $deleted = deleteCalendarEvent($_SESSION['google_calendar_token'], $calendar_id, $existing_event_id);
                        if (!$deleted) {
                            error_log("Failed to delete old calendar event: $existing_event_id for membership: $membership_id");
                        }
                    }
                    
                    // Create new event with updated date
                    $membership_data = [
                        'first_name' => $user['first_name'],
                        'last_name' => $user['last_name'],
                        'email' => $user['email'],
                        'membership_type' => $membership_type,
                        'end_date' => $end_date,
                        'membership_id' => $membership_id
                    ];
                    
                    $event_result = createCalendarEventWithId($_SESSION['google_calendar_token'], $membership_data, $calendar_id);
                    if ($event_result['success'] && isset($event_result['event_id'])) {
                        storeCalendarEventId($link, $membership_id, $event_result['event_id']);
                        error_log("Calendar event updated successfully for membership: $membership_id, event_id: " . $event_result['event_id'] . ", end_date: $end_date, calendar_id: $calendar_id");
                    } else {
                        error_log("Failed to create calendar event for membership: $membership_id. Error: " . ($event_result['error'] ?? 'Unknown error') . ", end_date: $end_date");
                    }
                } else {
                    error_log("Calendar update skipped: User not found for user_id: $user_id");
                }
            } catch (Exception $e) {
                // Log error but don't fail the membership update
                error_log("Calendar event update error for membership $membership_id: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
            }
        } else {
            error_log("Calendar update skipped: No Google Calendar token found in session. Token exists: " . (isset($_SESSION['google_calendar_token']) ? 'Yes' : 'No'));
        }
        
        return [
            'success' => true, 
            'message' => 'Membership updated successfully',
            'membership_id' => $membership_id,
            'class_credits' => $class_credits
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

// Function to handle payment history additions
function handlePaymentHistory($link) {
    $user_id = $_POST['user_id'] ?? '';
    $membership_id = $_POST['membership_id'] ?? '';
    $payment_amount = $_POST['payment_amount'] ?? '';
    $payment_date = $_POST['payment_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'admin_update';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($user_id) || empty($payment_amount) || empty($payment_date)) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    $sql = "INSERT INTO payment_history (user_id, membership_id, payment_amount, payment_date, payment_method, payment_status, notes) 
            VALUES (?, ?, ?, ?, ?, 'completed', ?)";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "iidsss", $user_id, $membership_id, $payment_amount, $payment_date, $payment_method, $notes);
    
    if (!mysqli_stmt_execute($stmt)) {
        return ['success' => false, 'message' => 'Failed to add payment history: ' . mysqli_stmt_error($stmt)];
    }
    
    mysqli_stmt_close($stmt);
    
    return [
        'success' => true, 
        'message' => 'Payment history added successfully'
    ];
}

// Function to handle class credits updates
function handleClassCreditsUpdate($link) {
    $user_id = $_POST['user_id'] ?? '';
    $membership_id = $_POST['membership_id'] ?? '';
    $class_credits = $_POST['class_credits'] ?? '';
    $update_reason = $_POST['update_reason'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    if (empty($user_id) || empty($class_credits) || empty($update_reason)) {
        return ['success' => false, 'message' => 'Missing required fields'];
    }
    
    // Validate class credits is a number
    if (!is_numeric($class_credits) || $class_credits < 0 || $class_credits > 100) {
        return ['success' => false, 'message' => 'Invalid class credits value'];
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Update class credits in active_memberships table
        $sql = "UPDATE active_memberships SET class_credits = ? WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "iii", $class_credits, $membership_id, $user_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to update class credits: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Add to payment history for tracking
        $sql = "INSERT INTO payment_history (user_id, membership_id, payment_amount, payment_date, payment_method, payment_status, notes) 
                VALUES (?, ?, 0, CURDATE(), 'class_credits_update', 'completed', ?)";
        $stmt = mysqli_prepare($link, $sql);
        $history_notes = "Class credits updated to {$class_credits}. Reason: {$update_reason}. " . ($notes ? "Notes: {$notes}" : "");
        mysqli_stmt_bind_param($stmt, "iis", $user_id, $membership_id, $history_notes);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Failed to add payment history: " . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        return [
            'success' => true, 
            'message' => 'Class credits updated successfully',
            'new_credits' => $class_credits
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}
?>
