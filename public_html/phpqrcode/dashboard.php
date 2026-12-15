<?php
// Error reporting - set to 0 for production, 1 for debugging
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config FIRST. This is important if it contains session settings.
require_once "db_config.php";

// Require user to be logged in
requireLogin();

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();
$user_role = getCurrentUserRole();

// Initialize language from session or default to English
$lang = $_SESSION['lang'] ?? 'en';

// --- START AJAX HANDLER ---
// This block handles asynchronous requests from the JavaScript on the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    // Validate session for AJAX requests
    validateSessionForAjax();

    $action = $_POST['action'];

    switch ($action) {
        case 'book_class':
            $class_id = $_POST['class_id'] ?? 0;
            $booking_date = $_POST['booking_date'] ?? '';

            // --- Server-side validation ---
            // 1. Check if user is an affiliate (affiliates can always book)
            $affiliate_check_sql = "SELECT u.affiliate FROM users u WHERE u.id = ?";
            $stmt_affiliate = mysqli_prepare($link, $affiliate_check_sql);
            mysqli_stmt_bind_param($stmt_affiliate, "i", $user_id);
            mysqli_stmt_execute($stmt_affiliate);
            $affiliate_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_affiliate));
            mysqli_stmt_close($stmt_affiliate);
            $is_affiliate = (int)($affiliate_result['affiliate'] ?? 0) > 0;

            // 2. Check if membership is valid (skip for affiliates)
            $is_valid = false;
            if ($is_affiliate) {
                // Affiliates can always book
                $is_valid = true;
            } else {
                $check_sql = "SELECT m.end_date, m.class_credits, m.membership_type FROM active_memberships m WHERE m.user_id = ?";
                $stmt_check = mysqli_prepare($link, $check_sql);
                mysqli_stmt_bind_param($stmt_check, "i", $user_id);
                mysqli_stmt_execute($stmt_check);
                $member_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
                mysqli_stmt_close($stmt_check);

                // Check if membership end_date is on or after the booking date (not today)
                if ($member_info && strtotime($member_info['end_date']) >= strtotime($booking_date)) {
                    if (strpos($member_info['membership_type'], 'Class') !== false) { // It's a class pass
                        if ($member_info['class_credits'] > 0) $is_valid = true;
                    } else { // It's an unlimited membership
                        $is_valid = true;
                    }
                }
            }

            if (!$is_valid) {
                echo json_encode(['success' => false, 'message' => 'Your membership is expired or you have no class credits.']);
                exit;
            }

            // 1.5. Check membership type restrictions (Weekday/Weekends for kids)
            $class_day_sql = "SELECT c.start_time, c.day_of_week FROM classes c WHERE c.id = ?";
            $stmt_class_day = mysqli_prepare($link, $class_day_sql);
            mysqli_stmt_bind_param($stmt_class_day, "i", $class_id);
            mysqli_stmt_execute($stmt_class_day);
            $class_time_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_class_day));
            mysqli_stmt_close($stmt_class_day);

            if ($class_time_info) {
                $membership_type = $member_info['membership_type'] ?? '';
                $day_of_week = $class_time_info['day_of_week'];
                
                // Define weekday and weekend days
                $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                $weekends = ['Saturday', 'Sunday'];
                $is_weekday = in_array($day_of_week, $weekdays);
                $is_weekend = in_array($day_of_week, $weekends);
                
                // Check membership restrictions
                if (stripos($membership_type, 'Weekday') !== false && !$is_weekday) {
                    echo json_encode(['success' => false, 'message' => 'Your Weekday membership only allows booking weekday classes (Monday-Friday).']);
                    exit;
                }
                
                if (stripos($membership_type, 'Weekends') !== false && !$is_weekend) {
                    echo json_encode(['success' => false, 'message' => 'Your Weekends membership only allows booking weekend classes (Saturday-Sunday).']);
                    exit;
                }
                
                // "10 Class Pass" and "All-Inclusive" can book any class - no restrictions
            }

            // 2. Check if the class is in the past
            if (!$class_time_info) {
                echo json_encode(['success' => false, 'message' => 'Class not found.']);
                exit;
            }

            if ($class_time_info) {
                $class_datetime = strtotime($booking_date . ' ' . $class_time_info['start_time']);
                $current_datetime = time();
                
                if ($class_datetime <= $current_datetime) {
                    echo json_encode(['success' => false, 'message' => 'Cannot book classes in the past.']);
                    exit;
                }
            }

            // 3. Check class capacity
            $capacity_sql = "SELECT c.capacity, COUNT(b.id) as current_bookings FROM classes c LEFT JOIN bookings b ON c.id = b.class_id AND b.booking_date = ? WHERE c.id = ? GROUP BY c.id";
            $stmt_cap = mysqli_prepare($link, $capacity_sql);
            mysqli_stmt_bind_param($stmt_cap, "si", $booking_date, $class_id);
            mysqli_stmt_execute($stmt_cap);
            $class_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cap));
            mysqli_stmt_close($stmt_cap);

            // Check if the class is full
            if ($class_info && $class_info['current_bookings'] >= $class_info['capacity']) {
                $waitlist_check_sql = "SELECT COUNT(*) FROM waitlist WHERE user_id = ? AND class_id = ? AND booking_date = ?";
                $stmt_waitlist_check = mysqli_prepare($link, $waitlist_check_sql);
                mysqli_stmt_bind_param($stmt_waitlist_check, "iis", $user_id, $class_id, $booking_date);
                mysqli_stmt_execute($stmt_waitlist_check);
                $waitlist_count = mysqli_fetch_row(mysqli_stmt_get_result($stmt_waitlist_check))[0];
                mysqli_stmt_close($stmt_waitlist_check);

                if ($waitlist_count > 0) {
                    echo json_encode(['success' => false, 'message' => 'You are already on the waitlist for this class.']);
                } else {
                    $waitlist_sql = "INSERT INTO waitlist (user_id, class_id, booking_date) VALUES (?, ?, ?)";
                    $stmt_waitlist = mysqli_prepare($link, $waitlist_sql);
                    mysqli_stmt_bind_param($stmt_waitlist, "iis", $user_id, $class_id, $booking_date);
                    mysqli_stmt_execute($stmt_waitlist);
                    mysqli_stmt_close($stmt_waitlist);
                    echo json_encode(['success' => true, 'message' => 'Class is full, you have been added to the waitlist.']);
                }
                exit;
            }

            // --- Perform booking (only if space is available) ---
            mysqli_begin_transaction($link);
            try {
                $insert_sql = "INSERT INTO bookings (user_id, class_id, booking_date, status, attended) VALUES (?, ?, ?, 'booked', 1)";
                $stmt_insert = mysqli_prepare($link, $insert_sql);
                mysqli_stmt_bind_param($stmt_insert, "iis", $user_id, $class_id, $booking_date);
                mysqli_stmt_execute($stmt_insert);
                mysqli_stmt_close($stmt_insert);

                // Deduct class credit only for non-affiliates with class pass memberships
                if (!$is_affiliate && isset($member_info['membership_type']) && 
                    (stripos($member_info['membership_type'], 'Class Pass') !== false || 
                     stripos($member_info['membership_type'], 'Class') !== false)) {
                    $update_sql = "UPDATE active_memberships SET class_credits = class_credits - 1 WHERE user_id = ?";
                    $stmt_update = mysqli_prepare($link, $update_sql);
                    mysqli_stmt_bind_param($stmt_update, "i", $user_id);
                    mysqli_stmt_execute($stmt_update);
                    mysqli_stmt_close($stmt_update);
                }

                mysqli_commit($link);
                echo json_encode(['success' => true, 'message' => 'Class booked successfully!']);
            } catch (Exception $e) {
                mysqli_rollback($link);
                echo json_encode(['success' => false, 'message' => 'Booking failed. Please try again.']);
            }
            exit;

        case 'cancel_booking':
            $booking_id = $_POST['booking_id'] ?? 0;
            
            mysqli_begin_transaction($link);
            try {
                // Verify the booking belongs to the current user and get booking info with class start time
                $verify_sql = "SELECT b.*, c.name as class_name, c.start_time, c.day_of_week FROM bookings b JOIN classes c ON b.class_id = c.id WHERE b.id = ? AND b.user_id = ?";
                $stmt_verify = mysqli_prepare($link, $verify_sql);
                mysqli_stmt_bind_param($stmt_verify, "ii", $booking_id, $user_id);
                mysqli_stmt_execute($stmt_verify);
                $booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_verify));
                mysqli_stmt_close($stmt_verify);

                if (!$booking_info) {
                    mysqli_rollback($link);
                    echo json_encode(['success' => false, 'message' => 'Booking not found or unauthorized.']);
                    exit;
                }

                // Check if class has already started
                $booking_date = $booking_info['booking_date'];
                $class_start_time = $booking_info['start_time'];
                $class_datetime = strtotime($booking_date . ' ' . $class_start_time);
                $current_datetime = time();
                $class_has_started = $class_datetime <= $current_datetime;
                
                // Check if cancellation is within 30 minutes before class starts
                $time_until_class = $class_datetime - $current_datetime;
                $thirty_minutes = 30 * 60; // 30 minutes in seconds
                
                if ($time_until_class > 0 && $time_until_class <= $thirty_minutes) {
                    mysqli_rollback($link);
                    echo json_encode(['success' => false, 'message' => 'Cancellation is not allowed within 30 minutes before the class starts.']);
                    exit;
                }

                // Check if the user is on a class pass to refund the credit (only if class hasn't started)
                $should_refund = false;
                if (!$class_has_started) {
                    $check_sql = "SELECT m.end_date, m.membership_type, m.id as membership_id FROM active_memberships m WHERE m.user_id = ? AND m.end_date = (SELECT MAX(end_date) FROM active_memberships WHERE user_id = ?)";
                    $stmt_check = mysqli_prepare($link, $check_sql);
                    mysqli_stmt_bind_param($stmt_check, "ii", $user_id, $user_id);
                    mysqli_stmt_execute($stmt_check);
                    $member_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
                    mysqli_stmt_close($stmt_check);

                    // Check if it's a class pass membership (4 Class, 10 Class, etc.)
                    if ($member_info && strpos($member_info['membership_type'], 'Class') !== false) {
                        $should_refund = true;
                    }
                }

                // Delete the booking
                $delete_sql = "DELETE FROM bookings WHERE id = ? AND user_id = ?";
                $stmt_delete = mysqli_prepare($link, $delete_sql);
                mysqli_stmt_bind_param($stmt_delete, "ii", $booking_id, $user_id);
                mysqli_stmt_execute($stmt_delete);
                $affected_rows = mysqli_stmt_affected_rows($stmt_delete);
                mysqli_stmt_close($stmt_delete);

                // Refund credit if it's a class pass membership and class hasn't started
                if ($affected_rows > 0 && $should_refund && isset($member_info)) {
                    $update_sql = "UPDATE active_memberships SET class_credits = class_credits + 1 WHERE id = ?";
                    $stmt_update = mysqli_prepare($link, $update_sql);
                    mysqli_stmt_bind_param($stmt_update, "i", $member_info['membership_id']);
                    mysqli_stmt_execute($stmt_update);
                    mysqli_stmt_close($stmt_update);
                }

                mysqli_commit($link);
                echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully.' . ($should_refund ? ' Class credit has been refunded.' : '')]);
            } catch (mysqli_sql_exception $exception) {
                mysqli_rollback($link);
                error_log("Cancellation failed: " . $exception->getMessage());
                echo json_encode(['success' => false, 'message' => 'Failed to cancel booking.']);
            }
            exit;

        case 'delete_message':
            $recipient_id = $_POST['recipient_id'] ?? 0;
            if ($recipient_id > 0) {
                // Verify the message belongs to the current user and get thread info
                $sql_verify = "SELECT COALESCE(m.thread_id, m.id) as thread_id FROM message_recipients mr JOIN messages m ON mr.message_id = m.id WHERE mr.id = ? AND mr.recipient_id = ?";
                $stmt_verify = mysqli_prepare($link, $sql_verify);
                mysqli_stmt_bind_param($stmt_verify, "ii", $recipient_id, $user_id);
                mysqli_stmt_execute($stmt_verify);
                $thread_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_verify));
                mysqli_stmt_close($stmt_verify);

                if (!$thread_info) {
                    echo json_encode(['success' => false, 'message' => 'Message not found or permission denied.']);
                    exit;
                }

                $thread_id = $thread_info['thread_id'];

                // Delete all message_recipients for this user in this thread
                $sql_delete = "DELETE mr FROM message_recipients mr 
                              JOIN messages m ON mr.message_id = m.id 
                              WHERE mr.recipient_id = ? AND (m.id = ? OR m.thread_id = ?)";
                $stmt_delete = mysqli_prepare($link, $sql_delete);
                mysqli_stmt_bind_param($stmt_delete, "iii", $user_id, $thread_id, $thread_id);
                
                if (mysqli_stmt_execute($stmt_delete)) {
                    $affected_rows = mysqli_stmt_affected_rows($stmt_delete);
                    if ($affected_rows > 0) {
                        echo json_encode(['success' => true, 'message' => 'Message thread deleted successfully.']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Could not delete message or permission denied.']);
                    }
                } else {
                    echo json_encode(['success' => false, 'message' => 'Database error.']);
                }
                mysqli_stmt_close($stmt_delete);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid message ID.']);
            }
            exit;

        case 'reply_message':
            $original_recipient_id = $_POST['original_recipient_id'] ?? 0;
            $reply_body = $_POST['reply_body'] ?? '';

            if (empty($reply_body) || $original_recipient_id == 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid data provided.']);
                exit;
            }

            mysqli_begin_transaction($link);
            try {
                // 1. Get info about the original message from the recipient record
                $sql_original = "SELECT m.id as message_id, m.sender_id, m.subject, m.thread_id
                                 FROM message_recipients mr
                                 JOIN messages m ON mr.message_id = m.id
                                 WHERE mr.id = ? AND mr.recipient_id = ?";
                $stmt_original = mysqli_prepare($link, $sql_original);
                mysqli_stmt_bind_param($stmt_original, "ii", $original_recipient_id, $user_id);
                mysqli_stmt_execute($stmt_original);
                $original_message = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_original));
                mysqli_stmt_close($stmt_original);

                if (!$original_message) {
                    throw new Exception("Original message not found or permission denied.");
                }

                $recipient_user_id = $original_message['sender_id'];
                $original_message_id = $original_message['message_id'];
                $original_subject = $original_message['subject'];
                // Use existing thread_id or create a new one from the original message id
                $thread_id = $original_message['thread_id'] ?? $original_message_id; 

                // 2. Create the new reply message
                $new_subject = (strpos($original_subject, 'Re: ') === 0) ? $original_subject : 'Re: ' . $original_subject;

                $sql_insert_msg = "INSERT INTO messages (sender_id, subject, body, thread_id) VALUES (?, ?, ?, ?)";
                $stmt_insert_msg = mysqli_prepare($link, $sql_insert_msg);
                mysqli_stmt_bind_param($stmt_insert_msg, "issi", $user_id, $new_subject, $reply_body, $thread_id);
                mysqli_stmt_execute($stmt_insert_msg);
                $new_message_id = mysqli_insert_id($link);
                mysqli_stmt_close($stmt_insert_msg);

                // 3. Create the recipient record for the new message
                $sql_insert_recipient = "INSERT INTO message_recipients (message_id, recipient_id) VALUES (?, ?)";
                $stmt_insert_recipient = mysqli_prepare($link, $sql_insert_recipient);
                mysqli_stmt_bind_param($stmt_insert_recipient, "ii", $new_message_id, $recipient_user_id);
                mysqli_stmt_execute($stmt_insert_recipient);
                mysqli_stmt_close($stmt_insert_recipient);

                mysqli_commit($link);

                // Fetch the newly created message to send back to the client
                $sql_new_msg = "SELECT
                                    m.id, m.subject, m.body, m.created_at, m.sender_id,
                                    CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                                    u.profile_picture_url
                                FROM messages m
                                JOIN users u ON m.sender_id = u.id
                                WHERE m.id = ?";
                $stmt_new_msg = mysqli_prepare($link, $sql_new_msg);
                mysqli_stmt_bind_param($stmt_new_msg, "i", $new_message_id);
                mysqli_stmt_execute($stmt_new_msg);
                $new_message_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_new_msg));
                mysqli_stmt_close($stmt_new_msg);

                echo json_encode(['success' => true, 'message' => 'Reply sent successfully!', 'newMessage' => $new_message_data]);

            } catch (Exception $e) {
                mysqli_rollback($link);
                echo json_encode(['success' => false, 'message' => 'An error occurred while sending the reply.']);
            }
            exit;

        case 'get_message_thread':
            $recipient_id = $_POST['recipient_id'] ?? 0;

            // First, find the thread_id from the clicked message_recipient record
            $sql_thread_id = "SELECT COALESCE(m.thread_id, m.id) as thread_id FROM message_recipients mr JOIN messages m ON mr.message_id = m.id WHERE mr.id = ? AND mr.recipient_id = ?";
            $stmt_thread_id = mysqli_prepare($link, $sql_thread_id);
            mysqli_stmt_bind_param($stmt_thread_id, "ii", $recipient_id, $user_id);
            mysqli_stmt_execute($stmt_thread_id);
            $result_thread_id = mysqli_stmt_get_result($stmt_thread_id);
            $thread_info = mysqli_fetch_assoc($result_thread_id);
            mysqli_stmt_close($stmt_thread_id);

            if (!$thread_info) {
                echo json_encode(['success' => false, 'message' => 'Message thread not found.']);
                exit;
            }

            $thread_id = $thread_info['thread_id'];

            // Now fetch all messages in that thread that the user is involved in
            $sql_thread = "SELECT
                                m.id, m.subject, m.body, m.created_at, m.sender_id,
                                CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                                u.profile_picture_url
                           FROM messages m
                           JOIN users u ON m.sender_id = u.id
                           WHERE (m.id = ? OR m.thread_id = ?)
                           AND (m.sender_id = ? OR EXISTS (SELECT 1 FROM message_recipients mr WHERE mr.message_id = m.id AND mr.recipient_id = ?))
                           ORDER BY m.created_at ASC";

            $stmt_thread = mysqli_prepare($link, $sql_thread);
            mysqli_stmt_bind_param($stmt_thread, "iiii", $thread_id, $thread_id, $user_id, $user_id);
            mysqli_stmt_execute($stmt_thread);
            $result_thread = mysqli_stmt_get_result($stmt_thread);
            $thread_messages = mysqli_fetch_all($result_thread, MYSQLI_ASSOC);
            mysqli_stmt_close($stmt_thread);

            echo json_encode(['success' => true, 'thread' => $thread_messages]);
            exit;

        case 'mark_as_read':
            // This action will now mark a whole thread as read
            $recipient_id = $_POST['recipient_id'] ?? 0; // The recipient_id of the message that was clicked to open the thread.
            if ($recipient_id > 0) {
                // Find the thread this message belongs to
                $sql_thread_info = "SELECT COALESCE(m.thread_id, m.id) as thread_id
                                    FROM message_recipients mr
                                    JOIN messages m ON mr.message_id = m.id
                                    WHERE mr.id = ? AND mr.recipient_id = ?";
                $stmt_info = mysqli_prepare($link, $sql_thread_info);
                mysqli_stmt_bind_param($stmt_info, "ii", $recipient_id, $user_id);
                mysqli_stmt_execute($stmt_info);
                $thread_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_info));
                mysqli_stmt_close($stmt_info);

                if ($thread_info) {
                    $thread_id = $thread_info['thread_id'];
                    // Mark all messages in this thread for this user as read
                    $sql_update = "UPDATE message_recipients mr
                                   JOIN messages m ON mr.message_id = m.id
                                   SET mr.is_read = 1, mr.read_at = NOW()
                                   WHERE mr.recipient_id = ? AND (m.id = ? OR m.thread_id = ?) AND mr.is_read = 0";
                    if ($stmt_update = mysqli_prepare($link, $sql_update)) {
                        mysqli_stmt_bind_param($stmt_update, "iii", $user_id, $thread_id, $thread_id);
                        mysqli_stmt_execute($stmt_update);
                        $affected_rows = mysqli_stmt_affected_rows($stmt_update);
                        mysqli_stmt_close($stmt_update);
                        echo json_encode(['success' => true, 'marked_read_count' => $affected_rows]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Database update error.']);
                    }
                } else {
                     echo json_encode(['success' => false, 'message' => 'Thread not found.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid message ID.']);
            }
            exit;

        case 'submit_payment':
            // Ensure clean output buffer for JSON response
            if (ob_get_length()) ob_clean();
            
            $payment_method = $_POST['payment_method'] ?? '';
            $amount = $_POST['amount'] ?? 0;
            $last_five = $_POST['last_five'] ?? '';

            // Log payment attempt for debugging
            error_log("Payment submission attempt - User ID: $user_id, Method: $payment_method, Amount: $amount");

            if (empty($payment_method) || empty($amount)) {
                echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
                exit;
            }

            // Validate amount
            if (!is_numeric($amount) || $amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Please enter a valid amount.']);
                exit;
            }

            // Validate last 5 digits for bank transfer
            if ($payment_method === 'Bank Transfer' && (empty($last_five) || strlen($last_five) !== 5 || !is_numeric($last_five))) {
                echo json_encode(['success' => false, 'message' => 'Please enter the last 5 digits of your transaction.']);
                exit;
            }

            mysqli_begin_transaction($link);
            try {
                // Insert into payment_history table
                $sql_insert = "INSERT INTO payment_history (user_id, payment_method, payment_amount, payment_date, payment_status, notes) VALUES (?, ?, ?, NOW(), 'pending', ?)";
                $stmt_insert = mysqli_prepare($link, $sql_insert);
                
                if (!$stmt_insert) {
                    throw new Exception("Failed to prepare payment insert statement: " . mysqli_error($link));
                }
                
                $notes = $payment_method === 'Bank Transfer' ? "Last 5 digits: " . $last_five : "";
                if (!mysqli_stmt_bind_param($stmt_insert, "isds", $user_id, $payment_method, $amount, $notes)) {
                    throw new Exception("Failed to bind payment parameters: " . mysqli_stmt_error($stmt_insert));
                }
                
                if (!mysqli_stmt_execute($stmt_insert)) {
                    throw new Exception("Failed to record payment: " . mysqli_stmt_error($stmt_insert));
                }
                
                $payment_id = mysqli_insert_id($link);
                mysqli_stmt_close($stmt_insert);

                // Update the user's membership payment status if they have an active membership
                // First get the latest membership end_date
                $sql_get_latest = "SELECT end_date as latest_end_date FROM active_memberships WHERE user_id = ?";
                $stmt_get_latest = mysqli_prepare($link, $sql_get_latest);
                
                if (!$stmt_get_latest) {
                    throw new Exception("Failed to prepare membership select statement: " . mysqli_error($link));
                }
                
                if (!mysqli_stmt_bind_param($stmt_get_latest, "i", $user_id)) {
                    throw new Exception("Failed to bind membership select parameters: " . mysqli_stmt_error($stmt_get_latest));
                }
                
                if (!mysqli_stmt_execute($stmt_get_latest)) {
                    throw new Exception("Failed to execute membership select: " . mysqli_stmt_error($stmt_get_latest));
                }
                
                $latest_result = mysqli_stmt_get_result($stmt_get_latest);
                $latest_membership = mysqli_fetch_assoc($latest_result);
                mysqli_stmt_close($stmt_get_latest);
                
                if ($latest_membership && $latest_membership['latest_end_date']) {
                    // Now update using the specific end_date
                    $sql_update = "UPDATE active_memberships SET payment_status = 'paid', last_payment_date = NOW() WHERE user_id = ?";
                    $stmt_update = mysqli_prepare($link, $sql_update);
                    
                    if (!$stmt_update) {
                        throw new Exception("Failed to prepare membership update statement: " . mysqli_error($link));
                    }
                    
                    if (!mysqli_stmt_bind_param($stmt_update, "i", $user_id)) {
                        throw new Exception("Failed to bind membership update parameters: " . mysqli_stmt_error($stmt_update));
                    }
                    
                    if (!mysqli_stmt_execute($stmt_update)) {
                        throw new Exception("Failed to update membership: " . mysqli_stmt_error($stmt_update));
                    }
                    mysqli_stmt_close($stmt_update);
                }

                mysqli_commit($link);
                
                // Log successful payment
                error_log("Payment submitted successfully - User ID: $user_id, Payment ID: $payment_id");
                
                // --- Send Admin Payment Notification Email ---
                try {
                    // Get member details for the notification email
                    $member_sql = "SELECT first_name, last_name, email, old_card FROM users WHERE id = ?";
                    $member_stmt = mysqli_prepare($link, $member_sql);
                    mysqli_stmt_bind_param($member_stmt, "i", $user_id);
                    mysqli_stmt_execute($member_stmt);
                    $member_result = mysqli_stmt_get_result($member_stmt);
                    $member_details = mysqli_fetch_assoc($member_result);
                    mysqli_stmt_close($member_stmt);
                    
                    $member_name = $member_details ? ($member_details['first_name'] . ' ' . $member_details['last_name']) : 'Unknown Member';
                    $member_email = $member_details ? $member_details['email'] : 'No email';
                    $member_card = $member_details ? $member_details['old_card'] : 'No card';
                    
                    // Log payment attempt
                    error_log("Attempting to send admin payment notification email for member: $member_name");
                    
                    // Use simple mail() function like the old system
                    $to = 'catchjiujitsu@gmail.com';
                    $subject = 'New Payment Submitted - ' . $member_name;
                    
                    $message_body = "
New Payment Submitted

A member has submitted a payment that requires review.

Member Details:
- Name: $member_name
- Member ID: $user_id
- Email: $member_email
- Card Number: $member_card

Payment Details:
- Payment Method: $payment_method
- Amount: $" . number_format($amount, 2) . "
- Payment Date: " . date('Y-m-d H:i:s') . "
- Status: Pending Review
- Notes: $notes

Action Required:
Please review this payment and update the member's status accordingly.

Note: This payment has been recorded in the system but requires manual verification.
Payment ID: $payment_id
                    ";
                    
                    $headers = "From: info@catchjj.com\r\n";
                    $headers .= "Reply-To: info@catchjj.com\r\n";
                    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
                    
                    if (mail($to, $subject, $message_body, $headers)) {
                        error_log("Admin payment notification email sent successfully to catchjiujitsu@gmail.com for member: $member_name");
                    } else {
                        error_log("Failed to send admin payment notification email for member: $member_name");
                    }
                    
                } catch (Exception $e) {
                    // Log error if email fails, but don't stop the process for the user
                    error_log("Payment notification email failed: " . $e->getMessage());
                }
                
                echo json_encode(['success' => true, 'message' => 'Payment submitted successfully! Your payment has been recorded and will be reviewed by our staff.']);
                
            } catch (Exception $e) {
                mysqli_rollback($link);
                
                // Log payment error
                error_log("Payment submission failed - User ID: $user_id, Error: " . $e->getMessage());
                
                echo json_encode(['success' => false, 'message' => 'Error submitting payment: ' . $e->getMessage()]);
            }
            exit;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            exit;
    }
}
// --- END AJAX HANDLER ---

// --- ROLE-BASED REDIRECTION & ACCESS CONTROL ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.html");
    exit;
}
$user_role = $_SESSION["role"];
if ($user_role === 'coach') {
    header("location: coach/coach_dashboard.php");
    exit;
}
if ($user_role === 'parent') {
    header("location: parents_dashboard.php");
    exit;
}
if (!in_array($user_role, ['admin', 'member'])) {
    header("location: login.html");
    exit;
}

$user_id = $_SESSION["id"];

// --- Fetch User's Inbox Messages (Conversations) ---
$messages = [];
$thread_ids = [];
// 1. Get all unique thread IDs the user is a part of.
$sql_threads = "SELECT DISTINCT COALESCE(thread_id, id) as thread_id FROM messages m
                WHERE sender_id = ? OR EXISTS (SELECT 1 FROM message_recipients mr WHERE mr.message_id = m.id AND mr.recipient_id = ?)";
if($stmt_threads = mysqli_prepare($link, $sql_threads)){
    mysqli_stmt_bind_param($stmt_threads, "ii", $user_id, $user_id);
    mysqli_stmt_execute($stmt_threads);
    $result_threads = mysqli_stmt_get_result($stmt_threads);
    while($row = mysqli_fetch_assoc($result_threads)){
        $thread_ids[] = $row['thread_id'];
    }
    mysqli_stmt_close($stmt_threads);
}

// 2. For each thread, get the latest message and check for unread messages within that thread.
if (!empty($thread_ids)) {
    $sql_latest_msg = "
        SELECT
            m.id as message_id,
            m.subject,
            m.body,
            m.created_at,
            CONCAT(u.first_name, ' ', u.last_name) as sender_name,
            (SELECT mr.id FROM message_recipients mr WHERE mr.message_id = m.id AND mr.recipient_id = ? LIMIT 1) as recipient_id,
            (SELECT COUNT(*) FROM message_recipients mr_u JOIN messages m_u ON mr_u.message_id = m_u.id WHERE mr_u.recipient_id = ? AND mr_u.is_read = 0 AND COALESCE(m_u.thread_id, m_u.id) = ?) as unread_in_thread
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.id = ? OR m.thread_id = ?)
        ORDER BY m.created_at DESC
        LIMIT 1
    ";
    if($stmt_latest = mysqli_prepare($link, $sql_latest_msg)){
        foreach($thread_ids as $tid){
            mysqli_stmt_bind_param($stmt_latest, "iiiii", $user_id, $user_id, $tid, $tid, $tid);
            mysqli_stmt_execute($stmt_latest);
            $result_latest = mysqli_stmt_get_result($stmt_latest);
            if($row = mysqli_fetch_assoc($result_latest)){
                // Ensure the user is actually part of this conversation to prevent viewing others' messages
                $sql_check_involvement = "SELECT 1 FROM messages WHERE (id=? OR thread_id=?) AND (sender_id=? OR EXISTS (SELECT 1 FROM message_recipients WHERE message_id=messages.id AND recipient_id=?)) LIMIT 1";
                $stmt_check = mysqli_prepare($link, $sql_check_involvement);
                mysqli_stmt_bind_param($stmt_check, "iiii", $tid, $tid, $user_id, $user_id);
                mysqli_stmt_execute($stmt_check);
                if(mysqli_fetch_row(mysqli_stmt_get_result($stmt_check))){
                    // If the user was the sender of the latest message, recipient_id will be null. We need to find one.
                    if(is_null($row['recipient_id'])){
                        $sql_find_recipient_id = "SELECT mr.id FROM message_recipients mr JOIN messages m ON mr.message_id = m.id WHERE mr.recipient_id = ? AND (m.id = ? OR m.thread_id = ?) LIMIT 1";
                        $stmt_find_id = mysqli_prepare($link, $sql_find_recipient_id);
                        mysqli_stmt_bind_param($stmt_find_id, "iii", $user_id, $tid, $tid);
                        mysqli_stmt_execute($stmt_find_id);
                        $row['recipient_id'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_find_id))['id'] ?? 0;
                        mysqli_stmt_close($stmt_find_id);
                    }
                    $messages[] = $row;
                }
                mysqli_stmt_close($stmt_check);
            }
        }
        mysqli_stmt_close($stmt_latest);
    }
}
// Sort messages by date descending
usort($messages, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});


// Calculate total unread count for the badge
$unread_count = 0;
$sql_unread_total = "SELECT COUNT(*) as total_unread FROM message_recipients WHERE recipient_id = ? AND is_read = 0";
if($stmt_unread = mysqli_prepare($link, $sql_unread_total)) {
    mysqli_stmt_bind_param($stmt_unread, "i", $user_id);
    mysqli_stmt_execute($stmt_unread);
    $unread_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_unread))['total_unread'] ?? 0;
    mysqli_stmt_close($stmt_unread);
}


// --- Fetch Member Details ---
$member_details_sql = "SELECT u.belt_color, u.profile_picture_url, u.member_type, u.old_card, u.affiliate, m.membership_type, m.end_date, m.class_credits FROM users u LEFT JOIN active_memberships m ON u.id = m.user_id WHERE u.id = ?";
$member_details = null;
if ($stmt_member = mysqli_prepare($link, $member_details_sql)) {
    mysqli_stmt_bind_param($stmt_member, "i", $user_id);
    if (mysqli_stmt_execute($stmt_member)) {
        $result_member = mysqli_stmt_get_result($stmt_member);
        $member_details = mysqli_fetch_assoc($result_member);
    } else {
        error_log("SQL Execution Error fetching member details: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_member);
} else {
    error_log("SQL Prepare Error fetching member details: " . mysqli_error($link));
}

// Get the member's type for class filtering using users.member_type
$member_type = 'adult'; // Default to 'adult'
if ($member_details && isset($member_details['member_type'])) {
    $member_type = strtolower($member_details['member_type']);
}

// Check if user is an affiliate (needed for display and logic)
$is_affiliate = (int)($member_details['affiliate'] ?? 0) > 0;

// LOGIC FOR MEMBER STATS
$is_class_pass_member = false;
$show_member_stats = false;
$classes_this_week = 0;
$classes_this_month = 0;
$classes_this_year = 0;

// Affiliates don't need membership stats (they're always active)
if (!$is_affiliate && $member_details && isset($member_details['membership_type'])) {
    if (strpos($member_details['membership_type'], '4 Class') !== false || strpos($member_details['membership_type'], '10 Class') !== false) {
        $is_class_pass_member = true;
    } else { // This is the block for unlimited memberships
        $show_member_stats = true;

        $now = new DateTime(); // Get the current date and time
        $start_of_week = date('Y-m-d', strtotime('monday this week'));
        $end_of_week = date('Y-m-d', strtotime('sunday this week'));

        // Query for classes completed this week (Monday to Sunday)
        $sql_week = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date BETWEEN ? AND ? AND b.attended = 1";
        if ($stmt = mysqli_prepare($link, $sql_week)) {
            mysqli_stmt_bind_param($stmt, "iss", $user_id, $start_of_week, $end_of_week);
            mysqli_stmt_execute($stmt);
            $classes_this_week = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0;
            mysqli_stmt_close($stmt);
        }

        $start_of_rolling_month = date('Y-m-d', strtotime('-30 days'));
        $today = date('Y-m-d');
        // Query for classes completed in the last 30 days
        $sql_month = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date BETWEEN ? AND ? AND b.attended = 1";
        if ($stmt = mysqli_prepare($link, $sql_month)) {
            mysqli_stmt_bind_param($stmt, "iss", $user_id, $start_of_rolling_month, $today);
            mysqli_stmt_execute($stmt);
            $classes_this_month = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0;
            mysqli_stmt_close($stmt);
        }

        $start_of_year = date('Y-01-01');
        // Query for classes completed this year
        $sql_year = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date >= ? AND b.attended = 1";
        if ($stmt = mysqli_prepare($link, $sql_year)) {
            mysqli_stmt_bind_param($stmt, "is", $user_id, $start_of_year);
            mysqli_stmt_execute($stmt);
            $classes_this_year = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['count'] ?? 0;
            mysqli_stmt_close($stmt);
        }
    }
}

// Corrected the logic for checking membership validity
$is_membership_valid = false;
if (isset($member_details['end_date']) && strtotime($member_details['end_date']) >= strtotime(date('Y-m-d'))) {
    if (isset($member_details['membership_type']) && strpos($member_details['membership_type'], 'Class') !== false) {
        if (isset($member_details['class_credits']) && $member_details['class_credits'] > 0) {
            $is_membership_valid = true;
        }
    } else {
        $is_membership_valid = true;
    }
}

// Initialize upcoming dates for a fixed calendar week (Mon-Sun)
$upcoming_dates = [];
$start_of_week_dt = new DateTime('monday this week');
for ($i = 0; $i < 7; $i++) {
    $date = (clone $start_of_week_dt)->modify('+' . $i . ' days');
    $day_name = $date->format('l');
    $upcoming_dates[$day_name] = $date->format('Y-m-d');
}

// --- Fetch Upcoming Bookings ---
$upcoming_bookings = [];
$today = date('Y-m-d');
$upcoming_bookings_sql = "SELECT b.id AS booking_id, b.booking_date, c.id AS class_id, c.name, c.name_zh, c.start_time, c.end_time, 
                                 CONCAT(u.first_name, ' ', u.last_name) AS coach_name
                          FROM bookings b
                          JOIN classes c ON b.class_id = c.id
                          LEFT JOIN users u ON c.coach_id = u.id
                          WHERE b.user_id = ? AND b.booking_date >= ?
                          ORDER BY b.booking_date ASC, c.start_time ASC";
if ($stmt_upcoming = mysqli_prepare($link, $upcoming_bookings_sql)) {
    mysqli_stmt_bind_param($stmt_upcoming, "is", $user_id, $today);
    if (mysqli_stmt_execute($stmt_upcoming)) {
        $result_upcoming = mysqli_stmt_get_result($stmt_upcoming);
        while ($row = mysqli_fetch_assoc($result_upcoming)) {
            $upcoming_bookings[] = $row;
        }
    } else {
        error_log("SQL Error fetching upcoming bookings: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_upcoming);
} else {
    error_log("SQL Prepare Error fetching upcoming bookings: " . mysqli_error($link));
}

// --- Fetch Today's Checked-In Classes ---
$today_checked_in = [];
$today_checked_in_sql = "SELECT b.id AS booking_id, b.booking_date, c.id AS class_id, c.name, c.name_zh, c.start_time, c.end_time, 
                                CONCAT(u.first_name, ' ', u.last_name) AS coach_name
                         FROM bookings b
                         JOIN classes c ON b.class_id = c.id
                         LEFT JOIN users u ON c.coach_id = u.id
                         WHERE b.user_id = ? AND b.booking_date = ? AND b.attended = 1
                         ORDER BY c.start_time ASC";
if ($stmt_checked_in = mysqli_prepare($link, $today_checked_in_sql)) {
    mysqli_stmt_bind_param($stmt_checked_in, "is", $user_id, $today);
    if (mysqli_stmt_execute($stmt_checked_in)) {
        $result_checked_in = mysqli_stmt_get_result($stmt_checked_in);
        while ($row = mysqli_fetch_assoc($result_checked_in)) {
            $today_checked_in[] = $row;
        }
    } else {
        error_log("SQL Error fetching today's checked-in classes: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_checked_in);
} else {
    error_log("SQL Prepare Error fetching today's checked-in classes: " . mysqli_error($link));
}

// --- Fetch Class Schedule for Booking Section ---
$schedule_sql = "SELECT c.id AS class_id, c.name, c.name_zh, c.day_of_week, c.start_time, c.end_time, c.capacity, u.first_name AS coach_first_name, u.last_name AS coach_last_name, b_user.id AS user_booking_id, w_user.id AS user_waitlist_id, (SELECT COUNT(*) FROM bookings WHERE class_id = c.id AND booking_date = ?) AS total_bookings_count FROM classes c LEFT JOIN users u ON c.coach_id = u.id LEFT JOIN bookings b_user ON c.id = b_user.class_id AND b_user.user_id = ? AND b_user.booking_date = ? LEFT JOIN waitlist w_user ON c.id = w_user.class_id AND w_user.user_id = ? AND w_user.booking_date = ? WHERE c.is_active = 1 AND (c.member_types IS NULL OR JSON_CONTAINS(c.member_types, JSON_QUOTE(?))) AND c.day_of_week = ? ORDER BY c.start_time";

$schedule = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => [], 'Sunday' => []];

foreach ($schedule as $day => &$classes_for_day) {
    $booking_date_for_day = $upcoming_dates[$day];
    if ($stmt_schedule = mysqli_prepare($link, $schedule_sql)) {
        mysqli_stmt_bind_param($stmt_schedule, "sississ", $booking_date_for_day, $user_id, $booking_date_for_day, $user_id, $booking_date_for_day, $member_type, $day);
        if (mysqli_stmt_execute($stmt_schedule)) {
            $result = mysqli_stmt_get_result($stmt_schedule);
            while ($row = mysqli_fetch_assoc($result)) {
                $row['coach_name'] = trim($row['coach_first_name'] . ' ' . $row['coach_last_name']);
                $classes_for_day[] = $row;
            }
        } else {
            error_log("SQL Execution Error fetching schedule for {$day}: " . mysqli_error($link));
        }
        mysqli_stmt_close($stmt_schedule);
    } else {
        error_log("SQL Prepare Error fetching schedule for {$day}: " . mysqli_error($link));
    }
}
unset($classes_for_day);

// --- Fetch Enhanced Billing History and Payment Data ---
$billing_history = [];
$billing_sql = "SELECT m.membership_type, m.start_date, m.end_date, m.class_credits, m.payment_status, m.payment_due_date, m.last_payment_date, m.payment_amount FROM active_memberships m WHERE m.user_id = ?";
if ($stmt_billing = mysqli_prepare($link, $billing_sql)) {
    mysqli_stmt_bind_param($stmt_billing, "i", $user_id);
    if (mysqli_stmt_execute($stmt_billing)) {
        $result_billing = mysqli_stmt_get_result($stmt_billing);
        $billing_history = mysqli_fetch_all($result_billing, MYSQLI_ASSOC);
    } else {
        error_log("SQL Error fetching billing history: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_billing);
} else {
    error_log("SQL Prepare Error fetching billing history: " . mysqli_error($link));
}

// --- Fetch Payment History ---
$payment_history = [];
$payment_sql = "SELECT ph.payment_amount, ph.payment_date, ph.payment_method, ph.payment_status, ph.notes, m.membership_type FROM payment_history ph LEFT JOIN active_memberships m ON ph.membership_id = m.id WHERE ph.user_id = ? ORDER BY ph.payment_date DESC LIMIT 10";
if ($stmt_payment = mysqli_prepare($link, $payment_sql)) {
    mysqli_stmt_bind_param($stmt_payment, "i", $user_id);
    if (mysqli_stmt_execute($stmt_payment)) {
        $result_payment = mysqli_stmt_get_result($stmt_payment);
        $payment_history = mysqli_fetch_all($result_payment, MYSQLI_ASSOC);
    } else {
        error_log("SQL Error fetching payment history: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_payment);
} else {
    error_log("SQL Prepare Error fetching payment history: " . mysqli_error($link));
}

// --- Get Current Membership Status ---
$current_membership = null;
if (!empty($billing_history)) {
    $current_membership = $billing_history[0]; // Most recent membership
}


$days_zh = ['Monday' => '星期一', 'Tuesday' => '星期二', 'Wednesday' => '星期三', 'Thursday' => '星期四', 'Friday' => '星期五', 'Saturday' => '星期六', 'Sunday' => '星期日'];
$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];


mysqli_close($link);
// Flush ob_start() buffer before HTML so any fatal error in the template is visible
if (ob_get_level() > 0) ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include 'google_analytics.php'; ?>
    <title>Member Dashboard - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        body { background: #08080a; font-family: 'Inter', sans-serif; overscroll-behavior-y: none; }
        html { overscroll-behavior-y: none; }

        /* ── Mobile Menu ── */
        .mobile-menu-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.75); z-index: 40;
        }
        .mobile-menu {
            position: fixed; top: 0; right: 0;
            width: 75%; max-width: 300px; height: 100%;
            background: #0c0c0f;
            border-left: 1px solid rgba(255,255,255,0.06);
            z-index: 50;
            transform: translateX(100%);
            transition: transform 0.25s cubic-bezier(0.4,0,0.2,1);
            padding: 1.5rem 1.25rem;
            display: flex; flex-direction: column; align-items: flex-start;
            overflow-y: auto;
        }
        .mobile-menu.open { transform: translateX(0); }
        .mobile-menu-item {
            width: 100%; padding: 0.65rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            text-align: left; color: #94a3b8; font-size: 14px; font-weight: 500;
            background: none; cursor: pointer; display: block; text-decoration: none;
        }
        .mobile-menu-item:last-child { border-bottom: none; }
        .mobile-menu-item:hover { color: #e2e8f0; }

        /* ── Tab active state ── */
        .tab-active {
            border-color: #8b5cf6 !important;
            color: #8b5cf6 !important;
        }

        /* ── Payment selected ── */
        .payment-btn-selected {
            background: #7c3aed !important;
            color: #fff !important;
            border-color: #7c3aed !important;
        }

        /* ── Cards ── */
        .stat-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 16px 20px;
            transition: border-color 0.2s;
        }
        .stat-card:hover { border-color: rgba(255,255,255,0.1); }

        .dark-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 14px;
        }

        /* ── Buttons ── */
        .btn-primary {
            display: inline-flex; align-items: center; gap: 6px;
            background: #7c3aed; color: #fff;
            font-size: 12px; font-weight: 600;
            padding: 7px 14px; border-radius: 8px;
            text-decoration: none; border: none; cursor: pointer;
            transition: background 0.12s;
            white-space: nowrap;
        }
        .btn-primary:hover { background: #6d28d9; }

        .btn-ghost {
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.06); color: #94a3b8;
            font-size: 12px; font-weight: 500;
            padding: 7px 14px; border-radius: 8px;
            text-decoration: none; border: 1px solid rgba(255,255,255,0.07);
            cursor: pointer; transition: background 0.12s, color 0.12s;
            white-space: nowrap;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.1); color: #e2e8f0; }

        .btn-danger {
            display: inline-flex; align-items: center; gap: 5px;
            background: rgba(239,68,68,0.15); color: #f87171;
            font-size: 12px; font-weight: 600;
            padding: 7px 14px; border-radius: 8px;
            text-decoration: none; border: 1px solid rgba(239,68,68,0.25);
            cursor: pointer; transition: background 0.12s;
            white-space: nowrap;
        }
        .btn-danger:hover { background: rgba(239,68,68,0.25); }

        /* ── Class items ── */
        .class-block {
            background: #111115;
            border: 1px solid rgba(255,255,255,0.06);
            border-left-width: 3px;
            border-radius: 10px;
            padding: 12px 14px;
            transition: border-color 0.15s;
        }

        /* ── Mobile timetable tabs ── */
        .day-tab {
            padding: 8px 14px;
            border-bottom: 2px solid transparent;
            font-size: 12px; font-weight: 600;
            color: #6b7280;
            white-space: nowrap;
            cursor: pointer;
            background: none; border-top: none; border-left: none; border-right: none;
            transition: color 0.15s, border-color 0.15s;
        }
        .day-tab:hover { color: #94a3b8; }

        /* ── Message items ── */
        .message-item {
            padding: 14px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            cursor: pointer;
            transition: background 0.12s;
        }
        .message-item:hover { background: rgba(255,255,255,0.03); }
        .message-item.msg-unread { background: rgba(124,58,237,0.08); }

        /* ── Timetable scrollbar ── */
        .timetable-container::-webkit-scrollbar { width: 4px; height: 4px; }
        .timetable-container::-webkit-scrollbar-track { background: transparent; }
        .timetable-container::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.08); border-radius: 2px; }

        /* ── Profile pic wrapper ── */
        .profile-pic-wrapper { position: relative; flex-shrink: 0; }
        .edit-pic-btn { position: absolute; bottom: 0; right: 0; }

        /* ── Prose (message content) ── */
        .prose img { max-width: 100%; height: auto; border-radius: 6px; }
        .post-content img { max-width: 100%; height: auto; margin: 12px 0; border-radius: 6px; }

        /* ── Message viewer ── */
        #message-viewer-content { display: flex; flex-direction: column; height: 100%; }

        /* ── Fullscreen QR ── */
        #qr-fullscreen-modal { transition: opacity 0.25s ease; }
        #qr-fullscreen-image { max-width: 90vw; max-height: 70vh; }
        #mobile-qr-container:hover { transform: scale(1.05); }

        /* ── Section label ── */
        .section-label {
            font-size: 10px; font-weight: 700;
            letter-spacing: 0.12em; text-transform: uppercase;
            color: #4b5563; margin-bottom: 10px;
        }

        /* ── Ping animation ── */
        @keyframes _ping { 75%,100%{transform:scale(1.8);opacity:0} }
        .ping-anim { animation: _ping 1.2s cubic-bezier(0,0,0.2,1) infinite; }

        /* ── Responsive billing table ── */
        @media (max-width: 767px) {
            #billing-table thead { display: none; }
            #billing-table tbody, #billing-table tr, #billing-table td { display: block; width: 100%; }
            #billing-table tr { margin-bottom: 1rem; border: 1px solid rgba(255,255,255,0.06); border-radius: 10px; padding: 1rem; }
            #billing-table td { display: flex; justify-content: space-between; padding: 0.4rem 0; border-bottom: 1px solid rgba(255,255,255,0.04); color: #94a3b8; }
            #billing-table td:last-child { border-bottom: none; }
            #billing-table td::before { content: attr(data-label); font-weight: 600; color: #6b7280; padding-right: 1rem; }
        }
    </style>
</head>
<body class="text-slate-200 min-h-screen">
    <!-- ════════════════════════════════════════
         TOP NAV
    ════════════════════════════════════════ -->
    <nav class="sticky top-0 z-30 bg-[#08080a]/90 backdrop-blur-sm border-b border-white/[0.05]">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 h-[58px] flex items-center justify-between gap-4">

            <!-- Brand -->
            <a href="dashboard.php" class="flex items-center gap-2.5 flex-shrink-0">
                <div class="w-8 h-8 bg-violet-700 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                </div>
                <span class="font-bold text-sm text-white tracking-wide hidden sm:block lang" data-lang-en="Catch JJ Portal" data-lang-zh="Catch 柔術入口">Catch JJ Portal</span>
            </a>

            <!-- Desktop Nav Links -->
            <div class="hidden md:flex items-center gap-1 flex-1 justify-center">
                <a href="technique_of_the_week.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
                <a href="news.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
                <a href="blog.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
                <a href="events.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
                <a href="upcoming_competitions.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
                <a href="user_settings.php" class="px-3 py-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-200 hover:bg-white/[0.05] rounded-lg transition lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
            </div>

            <!-- Desktop Actions -->
            <div class="hidden md:flex items-center gap-2 flex-shrink-0">
                <?php if (isset($_SESSION["role"]) && ($_SESSION["role"] === 'admin')): ?>
                <a href="admin/admin_dashboard.php" class="btn-ghost lang" data-lang-en="Admin" data-lang-zh="管理">Admin</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-primary lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
                <div id="lang-switcher-desktop" class="flex items-center gap-1.5 pl-3 ml-1 border-l border-white/[0.08] text-[12px]">
                    <button id="lang-en-desktop" class="font-bold text-violet-400">EN</button>
                    <span class="text-slate-700">|</span>
                    <button id="lang-zh-desktop" class="text-slate-600 hover:text-slate-400 font-medium">中文</button>
                </div>
            </div>

            <!-- Mobile hamburger -->
            <button id="mobile-menu-button" class="md:hidden p-2 text-slate-500 hover:text-slate-300 transition-colors">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
            </button>
        </div>
    </nav>

    <!-- Mobile menu overlay + drawer -->
    <div id="mobile-menu-overlay" class="mobile-menu-overlay hidden"></div>
    <div id="mobile-menu" class="mobile-menu hidden">
        <button id="close-mobile-menu" class="self-end text-slate-500 hover:text-slate-300 text-2xl mb-5 leading-none">&times;</button>
        <a href="technique_of_the_week.php" class="mobile-menu-item lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
        <a href="news.php" class="mobile-menu-item lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
        <a href="blog.php" class="mobile-menu-item lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
        <a href="events.php" class="mobile-menu-item lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
        <a href="upcoming_competitions.php" class="mobile-menu-item lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
        <a href="user_settings.php" class="mobile-menu-item lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
        <?php if (isset($_SESSION["role"]) && ($_SESSION["role"] === 'admin')): ?>
        <a href="admin/admin_dashboard.php" class="mobile-menu-item text-violet-400 font-semibold lang" data-lang-en="Admin Dashboard" data-lang-zh="管理員儀表板">Admin Dashboard</a>
        <?php endif; ?>
        <a href="logout.php" class="mobile-menu-item text-red-400 font-semibold lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
        <div id="lang-switcher-mobile" class="mobile-menu-item flex items-center gap-2 text-sm pt-3">
            <button id="lang-en-mobile" class="font-bold text-violet-400">EN</button>
            <span class="text-slate-700">|</span>
            <button id="lang-zh-mobile" class="text-slate-600 font-medium">中文</button>
        </div>
    </div>

    <!-- ════════════════════════════════════════
         PAGE BODY
    ════════════════════════════════════════ -->
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 py-8">
        <?php if (isset($_GET['message']) && $_GET['message'] === 'competition_access_available'): ?>
        <div class="mb-6 dark-card p-4 border-l-4 border-violet-500">
            <p class="text-sm font-semibold text-violet-400 lang" data-lang-en="Competition Access Available" data-lang-zh="比賽功能可用">Competition Access Available</p>
            <p class="text-[12px] text-slate-500 mt-1">You have access to competition features. Use the <a href="comp/competitor_dashboard.php" class="text-violet-400 underline">Competitions</a> tab in the navigation.</p>
        </div>
        <?php endif; ?>

        <div id="main-dashboard-content" class="space-y-8">

            <!-- ── Profile Card ── -->
            <div class="dark-card p-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-5">

                    <!-- Avatar + QR -->
                    <div class="flex items-center gap-4 flex-shrink-0">
                        <div class="profile-pic-wrapper">
                            <img id="profile-pic-display"
                                 src="<?php echo !empty($member_details['profile_picture_url']) ? htmlspecialchars($member_details['profile_picture_url']) : 'https://placehold.co/88x88/111115/6b7280?text=' . strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>"
                                 alt="Profile Picture"
                                 class="w-20 h-20 rounded-full object-cover border-2 border-white/[0.08]">
                            <button id="edit-pic-btn" class="absolute bottom-0 right-0 bg-violet-700 text-white rounded-full p-1.5 hover:bg-violet-600 transition edit-pic-btn">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            </button>
                        </div>
                        <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
                        <div id="mobile-qr-container" class="sm:hidden cursor-pointer transition-transform duration-200">
                            <img src="generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>" alt="QR Code" class="w-20 h-20 rounded-lg bg-white p-1 border border-white/[0.1]">
                            <p class="text-[10px] text-slate-600 text-center mt-1">Tap to enlarge</p>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Member info -->
                    <div class="flex-1 min-w-0">
                        <h1 class="text-xl font-bold text-white"><?php echo htmlspecialchars($_SESSION["full_name"]); ?></h1>
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <!-- Belt badge -->
                            <?php
                            $belt = strtolower($member_details['belt_color'] ?? '');
                            $beltClasses = [
                                'white' => 'bg-white/10 text-slate-200',
                                'blue' => 'bg-blue-500/20 text-blue-300',
                                'purple' => 'bg-violet-500/20 text-violet-300',
                                'brown' => 'bg-amber-900/40 text-amber-400',
                                'black' => 'bg-white/5 text-slate-400 border border-white/10',
                            ];
                            $beltClass = $beltClasses[$belt] ?? 'bg-white/10 text-slate-300';
                            ?>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full <?php echo $beltClass; ?> uppercase tracking-wide">
                                <?php echo htmlspecialchars($member_details['belt_color'] ?? 'N/A'); ?> Belt
                            </span>
                            <!-- Membership badge -->
                            <?php if ($is_affiliate): ?>
                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-sky-500/15 text-sky-300">Tainan Member</span>
                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-400">Active</span>
                            <?php elseif (!empty($member_details['membership_type'])): ?>
                                <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-violet-500/15 text-violet-300"><?php echo htmlspecialchars($member_details['membership_type']); ?></span>
                                <?php if (!empty($member_details['end_date'])): ?>
                                <?php
                                $today_ts   = strtotime(date('Y-m-d'));
                                $expiry_ts  = strtotime($member_details['end_date']);
                                $days_left  = (int) ceil(($expiry_ts - $today_ts) / 86400);
                                $isExpired  = $days_left < 0;
                                $isExpiring = !$isExpired && $days_left <= 30;
                                $date_en    = date("M d, Y", $expiry_ts);
                                $date_zh    = date("Y年m月d日", $expiry_ts);
                                if ($isExpired) {
                                    $statusClass  = 'bg-red-500/20 text-red-400 border border-red-500/30';
                                    $statusEn     = 'Expired';
                                    $statusZh     = '已過期';
                                    $dateClass    = 'bg-red-500/10 text-red-300 border border-red-500/20';
                                    $dateEn       = 'Expired ' . $date_en;
                                    $dateZh       = '已於 ' . $date_zh . ' 過期';
                                } elseif ($isExpiring) {
                                    $statusClass  = 'bg-amber-500/20 text-amber-400 border border-amber-500/30';
                                    $statusEn     = 'Active';
                                    $statusZh     = '有效';
                                    $dateClass    = 'bg-amber-500/10 text-amber-300 border border-amber-500/20';
                                    $dateEn       = 'Expires ' . $date_en . ' (' . $days_left . 'd)';
                                    $dateZh       = $date_zh . ' 到期（剩 ' . $days_left . ' 天）';
                                } else {
                                    $statusClass  = 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/20';
                                    $statusEn     = 'Active';
                                    $statusZh     = '有效';
                                    $dateClass    = 'bg-slate-800 text-slate-300 border border-slate-700';
                                    $dateEn       = 'Expires ' . $date_en;
                                    $dateZh       = $date_zh . ' 到期';
                                }
                                ?>
                                <span class="lang text-[11px] font-semibold px-2.5 py-1 rounded-full <?php echo $statusClass; ?>" data-lang-en="<?php echo $statusEn; ?>" data-lang-zh="<?php echo $statusZh; ?>"><?php echo $statusEn; ?></span>
                                <span class="lang text-[11px] font-semibold px-2.5 py-1 rounded-full <?php echo $dateClass; ?>" data-lang-en="<?php echo $dateEn; ?>" data-lang-zh="<?php echo $dateZh; ?>"><?php echo $dateEn; ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="lang text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-700/50 text-slate-400" data-lang-en="No Active Membership" data-lang-zh="無有效會籍">No Active Membership</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($is_class_pass_member && !$is_affiliate): ?>
                        <p class="text-[12px] text-slate-500 mt-2"><span class="text-white font-bold text-base"><?php echo $member_details['class_credits'] ?? 0; ?></span> classes remaining</p>
                        <?php endif; ?>
                    </div>

                    <!-- Quick action buttons (desktop) -->
                    <div class="hidden sm:flex flex-col gap-2 flex-shrink-0">
                        <a href="member_check_in.php" class="btn-primary justify-center">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="lang" data-lang-en="Check In" data-lang-zh="今日簽到">Check In</span>
                        </a>
                        <button id="view-billing-btn-desktop" class="btn-ghost justify-center">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                            <span class="lang" data-lang-en="Billing" data-lang-zh="帳務">Billing</span>
                        </button>
                    </div>
                </div>

                <!-- Mobile quick actions -->
                <div class="mt-5 sm:hidden grid grid-cols-2 gap-2">
                    <a href="member_check_in.php" class="btn-primary justify-center py-2.5 text-[11px] lang" data-lang-en="Check In" data-lang-zh="簽到">Check In</a>
                    <a href="training_log.php" class="btn-ghost justify-center py-2.5 text-[11px] lang" data-lang-en="Log" data-lang-zh="日誌">Log</a>
                    <a href="upcoming_competitions.php" class="btn-ghost justify-center py-2.5 text-[11px] lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
                    <button id="view-billing-btn" class="btn-ghost justify-center py-2.5 text-[11px] lang" data-lang-en="Billing" data-lang-zh="帳務">Billing</button>
                </div>

                <!-- Desktop secondary actions -->
                <div class="hidden sm:flex gap-2 mt-4 pt-4 border-t border-white/[0.05]">
                    <a href="training_log.php" class="btn-ghost text-[12px] lang" data-lang-en="Training Log" data-lang-zh="訓練日誌">Training Log</a>
                    <a href="upcoming_competitions.php" class="btn-ghost text-[12px] lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
                </div>
            </div>

            <!-- ── Attendance Stats ── -->
            <?php if ($show_member_stats && !$is_affiliate): ?>
            <div>
                <p class="section-label">Training Stats</p>
                <div class="grid grid-cols-3 gap-3">
                    <div class="stat-card text-center">
                        <p class="text-[11px] text-slate-600 font-medium leading-none lang" data-lang-en="This Week" data-lang-zh="本週">This Week</p>
                        <p class="text-3xl font-black text-white mt-2"><?php echo $classes_this_week; ?></p>
                        <p class="text-[10px] text-slate-700 mt-1">classes</p>
                    </div>
                    <div class="stat-card text-center">
                        <p class="text-[11px] text-slate-600 font-medium leading-none lang" data-lang-en="Last 30 Days" data-lang-zh="過去30天">Last 30 Days</p>
                        <p class="text-3xl font-black text-white mt-2"><?php echo $classes_this_month; ?></p>
                        <p class="text-[10px] text-slate-700 mt-1">classes</p>
                    </div>
                    <div class="stat-card text-center">
                        <p class="text-[11px] text-slate-600 font-medium leading-none lang" data-lang-en="This Year" data-lang-zh="今年">This Year</p>
                        <p class="text-3xl font-black text-white mt-2"><?php echo $classes_this_year; ?></p>
                        <p class="text-[10px] text-slate-700 mt-1">classes</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Today's Check-Ins ── -->
            <?php if (!empty($today_checked_in)): ?>
            <div id="today-checked-in-section">
                <p class="section-label">Today's Check-Ins</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($today_checked_in as $booking): ?>
                    <div class="class-block border-teal-500/60">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-semibold text-slate-200 text-sm lang" data-lang-en="<?php echo htmlspecialchars($booking['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($booking['name_zh']); ?>"><?php echo htmlspecialchars($booking['name']); ?></p>
                                <p class="text-[11px] text-slate-600 mt-1"><?php echo date("l, M d", strtotime($booking['booking_date'])); ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5"><?php echo date("g:i A", strtotime($booking['start_time'])) . " – " . date("g:i A", strtotime($booking['end_time'])); ?></p>
                                <?php if (!empty($booking['coach_name'])): ?>
                                <p class="text-[10px] text-slate-600 mt-1"><span class="lang" data-lang-en="Coach" data-lang-zh="教練">Coach</span>: <?php echo htmlspecialchars($booking['coach_name']); ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-1 bg-teal-500/15 text-teal-400 rounded-full flex-shrink-0">
                                <span class="lang" data-lang-en="Checked In" data-lang-zh="已簽到">Checked In</span>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Weekly Timetable ── -->
            <div id="booking-section">
                <p class="section-label lang" data-lang-en="Weekly Timetable" data-lang-zh="每週時間表">Weekly Timetable</p>

                <!-- Mobile Tabs -->
                <div class="md:hidden">
                    <div class="border-b border-white/[0.06] overflow-x-auto">
                        <nav id="mobile-tabs" class="flex" aria-label="Days">
                            <?php foreach ($schedule as $day => $classes): ?>
                            <button class="day-tab" data-day="<?php echo $day; ?>">
                                <span class="lang" data-lang-en="<?php echo substr($day,0,3); ?>" data-lang-zh="<?php echo mb_substr($days_zh[$day],-1); ?>"><?php echo substr($day,0,3); ?></span>
                                <span class="block text-[9px] mt-0.5 opacity-60"><?php echo date("m/d", strtotime($upcoming_dates[$day])); ?></span>
                            </button>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                    <div class="mt-3 space-y-0">
                        <?php foreach ($schedule as $day => $classes): ?>
                        <div id="day-panel-<?php echo $day; ?>" class="day-panel hidden space-y-2">
                            <?php if (empty($classes)): ?>
                            <p class="text-center text-slate-600 text-sm py-6 lang" data-lang-en="No classes scheduled." data-lang-zh="沒有排定的課程。">No classes scheduled.</p>
                            <?php else: ?>
                            <?php foreach ($classes as $class): ?>
                            <?php
                            $is_full = $class['total_bookings_count'] >= $class['capacity'];
                            $is_on_waitlist = !empty($class['user_waitlist_id']);
                            $class_datetime = strtotime($upcoming_dates[$day] . ' ' . $class['start_time']);
                            $is_past = $class_datetime <= time();
                            $is_membership_valid_for_class_mobile = false;
                            $is_class_after_end_date_mobile = false;
                            if ($is_affiliate) {
                                $is_membership_valid_for_class_mobile = true;
                            } elseif (isset($member_details['end_date']) && $member_details['end_date']) {
                                $booking_date = $upcoming_dates[$day];
                                if (strtotime($member_details['end_date']) >= strtotime($booking_date)) {
                                    if (isset($member_details['membership_type']) && strpos($member_details['membership_type'], 'Class') !== false) {
                                        if (isset($member_details['class_credits']) && $member_details['class_credits'] > 0) $is_membership_valid_for_class_mobile = true;
                                    } else { $is_membership_valid_for_class_mobile = true; }
                                } else { $is_class_after_end_date_mobile = true; }
                            }
                            $borderColor = $class['user_booking_id'] ? 'border-emerald-500/60' : ($is_on_waitlist ? 'border-amber-500/60' : 'border-violet-500/40');
                            ?>
                            <div class="class-block <?php echo $borderColor; ?>">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="font-semibold text-slate-200 text-[13px] lang" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                        <p class="text-[11px] text-slate-500 mt-0.5"><?php echo date("g:i A", strtotime($class['start_time'])) . "–" . date("g:i A", strtotime($class['end_time'])); ?></p>
                                        <?php if (!empty($class['coach_name'])): ?><p class="text-[10px] text-slate-600 mt-0.5"><span class="lang" data-lang-en="Coach" data-lang-zh="教練">Coach</span>: <?php echo htmlspecialchars($class['coach_name']); ?></p><?php endif; ?>
                                        <p class="text-[10px] text-slate-700 mt-1"><?php echo $class['total_bookings_count'] . '/' . $class['capacity']; ?> booked</p>
                                    </div>
                                    <div class="flex-shrink-0 ml-3">
                                        <?php if ($class['user_booking_id']): ?>
                                        <button class="btn-danger text-[11px] py-1.5 px-3 cancel-btn" data-booking-id="<?php echo $class['user_booking_id']; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span>
                                        </button>
                                        <?php elseif ($is_on_waitlist): ?>
                                        <span class="text-[10px] font-semibold px-2 py-1 bg-amber-500/15 text-amber-400 rounded-full"><span class="lang" data-lang-en="Waitlisted" data-lang-zh="候補中">Waitlisted</span></span>
                                        <?php elseif ($is_past): ?>
                                        <span class="text-[10px] text-slate-600 px-2 py-1 bg-white/[0.04] rounded-full"><span class="lang" data-lang-en="Past" data-lang-zh="已過">Past</span></span>
                                        <?php elseif ($is_full): ?>
                                        <button class="text-[11px] font-semibold px-2 py-1.5 bg-slate-700/50 text-slate-400 rounded-lg hover:bg-slate-700 transition waitlist-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Waitlist" data-lang-zh="候補">Waitlist</span>
                                        </button>
                                        <?php elseif ($is_membership_valid_for_class_mobile): ?>
                                        <button class="btn-primary text-[11px] py-1.5 px-3 book-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span>
                                        </button>
                                        <?php elseif ($is_class_after_end_date_mobile): ?>
                                        <span class="text-[10px] text-red-500 px-2 py-1"><span class="lang" data-lang-en="Expired" data-lang-zh="已過期">Expired</span></span>
                                        <?php else: ?>
                                        <span class="text-[10px] text-slate-600 px-2 py-1"><span class="lang" data-lang-en="Renew" data-lang-zh="續訂">Renew</span></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Desktop Timetable -->
                <div class="hidden md:block timetable-container overflow-x-auto">
                    <div class="grid grid-cols-7 gap-2" style="min-width:700px">
                        <?php foreach ($schedule as $day => $classes): ?>
                        <div class="bg-[#0e0e12] border border-white/[0.05] rounded-xl overflow-hidden">
                            <div class="px-3 py-2.5 border-b border-white/[0.06] text-center">
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wide lang" data-lang-en="<?php echo $day; ?>" data-lang-zh="<?php echo $days_zh[$day]; ?>"><?php echo $day; ?></p>
                                <p class="text-[10px] text-slate-600 mt-0.5"><?php echo date("m/d", strtotime($upcoming_dates[$day])); ?></p>
                            </div>
                            <div class="p-2 space-y-2">
                                <?php if (empty($classes)): ?>
                                <p class="text-center text-slate-700 text-[11px] py-4 lang" data-lang-en="No classes." data-lang-zh="無課程。">No classes.</p>
                                <?php else: ?>
                                <?php foreach ($classes as $class): ?>
                                <?php
                                $is_full = $class['total_bookings_count'] >= $class['capacity'];
                                $is_on_waitlist = !empty($class['user_waitlist_id']);
                                $class_datetime = strtotime($upcoming_dates[$day] . ' ' . $class['start_time']);
                                $is_past = $class_datetime <= time();
                                $is_membership_valid_for_class = false;
                                $is_class_after_end_date = false;
                                if ($is_affiliate) {
                                    $is_membership_valid_for_class = true;
                                } elseif (isset($member_details['end_date']) && $member_details['end_date']) {
                                    $booking_date = $upcoming_dates[$day];
                                    if (strtotime($member_details['end_date']) >= strtotime($booking_date)) {
                                        if (isset($member_details['membership_type']) && strpos($member_details['membership_type'], 'Class') !== false) {
                                            if (isset($member_details['class_credits']) && $member_details['class_credits'] > 0) $is_membership_valid_for_class = true;
                                        } else { $is_membership_valid_for_class = true; }
                                    } else { $is_class_after_end_date = true; }
                                }
                                $borderColor = $class['user_booking_id'] ? 'border-l-emerald-500' : ($is_on_waitlist ? 'border-l-amber-500' : 'border-l-violet-500/50');
                                ?>
                                <div class="bg-[#111115] border border-white/[0.05] border-l-2 <?php echo $borderColor; ?> rounded-lg p-2.5">
                                    <p class="font-semibold text-slate-200 text-[11px] leading-tight lang" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                    <p class="text-[10px] text-slate-500 mt-1"><?php echo date("g:i", strtotime($class['start_time'])) . "–" . date("g:i A", strtotime($class['end_time'])); ?></p>
                                    <?php if (!empty($class['coach_name'])): ?><p class="text-[10px] text-slate-600 mt-0.5"><?php echo htmlspecialchars($class['coach_name']); ?></p><?php endif; ?>
                                    <p class="text-[9px] text-slate-700 mt-1"><?php echo $class['total_bookings_count'] . '/' . $class['capacity']; ?></p>
                                    <div class="mt-2">
                                        <?php if ($class['user_booking_id']): ?>
                                        <button class="w-full text-[10px] font-bold py-1.5 rounded-md bg-red-500/15 text-red-400 hover:bg-red-500/25 transition border border-red-500/20 cancel-btn" data-booking-id="<?php echo $class['user_booking_id']; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span>
                                        </button>
                                        <?php elseif ($is_on_waitlist): ?>
                                        <span class="block text-center text-[10px] text-amber-400 py-1"><span class="lang" data-lang-en="Waitlisted" data-lang-zh="候補中">Waitlisted</span></span>
                                        <?php elseif ($is_past): ?>
                                        <span class="block text-center text-[10px] text-slate-600 py-1"><span class="lang" data-lang-en="Past" data-lang-zh="已過">Past</span></span>
                                        <?php elseif ($is_full): ?>
                                        <button class="w-full text-[10px] font-bold py-1.5 rounded-md bg-slate-700/50 text-slate-400 hover:bg-slate-700 transition waitlist-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Waitlist" data-lang-zh="候補">Waitlist</span>
                                        </button>
                                        <?php elseif ($is_membership_valid_for_class): ?>
                                        <button class="w-full text-[10px] font-bold py-1.5 rounded-md bg-violet-600/20 text-violet-300 hover:bg-violet-600/30 transition book-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span>
                                        </button>
                                        <?php elseif ($is_class_after_end_date): ?>
                                        <span class="block text-center text-[10px] text-red-500 py-1"><span class="lang" data-lang-en="Expired" data-lang-zh="已過期">Expired</span></span>
                                        <?php else: ?>
                                        <span class="block text-center text-[10px] text-slate-600 py-1"><span class="lang" data-lang-en="Renew" data-lang-zh="續訂">Renew</span></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ── My Bookings ── -->
            <div id="my-bookings-section">
                <p class="section-label lang" data-lang-en="Upcoming Bookings" data-lang-zh="即將到來的預約">Upcoming Bookings</p>
                <?php if (empty($upcoming_bookings)): ?>
                <div class="dark-card p-8 text-center">
                    <svg class="w-10 h-10 text-slate-700 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                    <p class="text-slate-600 text-sm lang" data-lang-en="No upcoming bookings." data-lang-zh="您沒有即將到來的預約。">No upcoming bookings.</p>
                </div>
                <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($upcoming_bookings as $booking): ?>
                    <div class="class-block border-emerald-500/50">
                        <p class="font-semibold text-slate-200 text-sm lang" data-lang-en="<?php echo htmlspecialchars($booking['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($booking['name_zh']); ?>"><?php echo htmlspecialchars($booking['name']); ?></p>
                        <p class="text-[11px] text-slate-500 mt-1"><?php echo date("l, M d", strtotime($booking['booking_date'])); ?></p>
                        <p class="text-[11px] text-slate-500 mt-0.5"><?php echo date("g:i A", strtotime($booking['start_time'])) . " – " . date("g:i A", strtotime($booking['end_time'])); ?></p>
                        <?php if (!empty($booking['coach_name'])): ?>
                        <p class="text-[10px] text-slate-600 mt-1"><span class="lang" data-lang-en="Coach" data-lang-zh="教練">Coach</span>: <?php echo htmlspecialchars($booking['coach_name']); ?></p>
                        <?php endif; ?>
                        <button class="w-full mt-3 btn-danger cancel-btn text-xs py-2 justify-center"
                                data-booking-id="<?php echo $booking['booking_id']; ?>"
                                data-class-id="<?php echo $booking['class_id']; ?>"
                                data-booking-date="<?php echo $booking['booking_date']; ?>">
                            <span class="lang" data-lang-en="Cancel Booking" data-lang-zh="取消預約">Cancel Booking</span>
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </div><!-- end #main-dashboard-content -->

        <!-- ════ BILLING VIEW ════ -->
        <div id="billing-view-section" class="hidden space-y-6 mt-0">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-white lang" data-lang-en="Membership &amp; Billing" data-lang-zh="會員與帳務">Membership &amp; Billing</h2>
                <button id="back-to-dashboard-btn" class="btn-ghost">
                    <span class="lang" data-lang-en="&larr; Back" data-lang-zh="&larr; 返回">&larr; Back</span>
                </button>
            </div>
            
            <!-- Current Membership -->
            <?php if ($current_membership || $is_affiliate): ?>
            <div class="dark-card p-5">
                <p class="section-label">Current Membership</p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="bg-[#0e0e12] border border-white/[0.05] rounded-xl p-4">
                        <p class="text-[11px] text-slate-600 font-medium lang" data-lang-en="Type" data-lang-zh="類型">Type</p>
                        <p class="text-sm font-bold text-violet-300 mt-1"><?php if ($is_affiliate) echo 'Tainan Member'; elseif ($current_membership) echo htmlspecialchars($current_membership['membership_type'] ?? 'N/A'); else echo 'N/A'; ?></p>
                    </div>
                    <div class="bg-[#0e0e12] border border-white/[0.05] rounded-xl p-4">
                        <p class="text-[11px] text-slate-600 font-medium lang" data-lang-en="Period" data-lang-zh="期間">Period</p>
                        <?php if ($is_affiliate): ?><p class="text-sm font-bold text-emerald-400 mt-1">Active</p>
                        <?php elseif ($current_membership && $current_membership['start_date']): ?><p class="text-sm font-bold text-slate-300 mt-1"><?php echo date("M d, Y", strtotime($current_membership['start_date'])); ?> – <?php echo date("M d, Y", strtotime($current_membership['end_date'])); ?></p>
                        <?php else: ?><p class="text-sm text-slate-500 mt-1">N/A</p><?php endif; ?>
                    </div>
                    <div class="bg-[#0e0e12] border border-white/[0.05] rounded-xl p-4">
                        <p class="text-[11px] text-slate-600 font-medium lang" data-lang-en="Payment" data-lang-zh="付款">Payment</p>
                        <?php
                        $payment_status = $current_membership['payment_status'] ?? 'pending';
                        $status_colors = ['paid' => 'text-emerald-400', 'pending' => 'text-amber-400', 'overdue' => 'text-red-400'];
                        $status_text = ['paid' => ['en'=>'Paid','zh'=>'已付款'], 'pending' => ['en'=>'Pending','zh'=>'待付款'], 'overdue' => ['en'=>'Overdue','zh'=>'逾期']];
                        ?>
                        <p class="text-sm font-bold mt-1 <?php echo $status_colors[$payment_status]; ?>">
                            <span class="lang" data-lang-en="<?php echo $status_text[$payment_status]['en']; ?>" data-lang-zh="<?php echo $status_text[$payment_status]['zh']; ?>"><?php echo $status_text[$payment_status]['en']; ?></span>
                        </p>
                    </div>
                </div>
                <?php if (isset($current_membership['class_credits']) && $current_membership['class_credits'] > 0): ?>
                <div class="mt-3 bg-amber-500/10 border border-amber-500/20 rounded-xl p-4">
                    <p class="text-[11px] text-amber-500 font-medium lang" data-lang-en="Classes Remaining" data-lang-zh="剩餘課程">Classes Remaining</p>
                    <p class="text-2xl font-bold text-amber-300 mt-1"><?php echo $current_membership['class_credits']; ?></p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- QR Code -->
            <div class="dark-card p-5">
                <div class="flex items-center justify-between mb-4">
                    <p class="section-label lang" data-lang-en="Member QR Code" data-lang-zh="會員QR碼">Member QR Code</p>
                    <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
                    <button id="qr-toggle-btn" class="btn-ghost"><span class="lang" data-lang-en="Show QR" data-lang-zh="顯示QR碼">Show QR</span></button>
                    <?php endif; ?>
                </div>
                <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
                <div class="text-center mb-3">
                    <p class="text-[11px] text-slate-600 lang" data-lang-en="Card Number" data-lang-zh="卡號">Card Number</p>
                    <p class="text-2xl font-bold text-violet-300 mt-1"><?php echo htmlspecialchars($member_details['old_card']); ?></p>
                </div>
                <div id="qr-container" class="hidden text-center">
                    <img src="generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>" alt="QR Code" class="inline-block bg-white rounded-xl p-3" style="width:180px;height:180px">
                    <p class="text-[11px] text-slate-600 mt-2 lang" data-lang-en="Show at front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show at front desk for check-in</p>
                </div>
                <div id="qr-modal" class="fixed inset-0 bg-black/80 hidden z-50 flex items-center justify-center p-6">
                    <div class="bg-[#111115] border border-white/[0.08] p-8 rounded-2xl max-w-sm w-full relative text-center">
                        <button id="close-qr-modal" class="absolute top-4 right-4 text-slate-500 hover:text-slate-300 text-2xl leading-none">&times;</button>
                        <p class="text-white font-bold text-lg mb-1 lang" data-lang-en="Your QR Code" data-lang-zh="您的QR碼">Your QR Code</p>
                        <p class="text-2xl font-bold text-violet-300 mb-4"><?php echo htmlspecialchars($member_details['old_card']); ?></p>
                        <div id="qr-expanded" class="flex justify-center mb-3">
                            <img src="generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>" alt="QR Code" class="bg-white rounded-xl p-3" style="width:240px;height:240px">
                        </div>
                        <p class="text-[12px] text-slate-500 lang" data-lang-en="Show at front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show at front desk for check-in</p>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center text-slate-600 py-6">
                    <svg class="w-10 h-10 mx-auto mb-2 text-slate-700" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                    <p class="text-sm lang" data-lang-en="No card assigned" data-lang-zh="尚未分配卡號">No card assigned</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Payment History -->
            <div class="dark-card p-5">
                <p class="section-label lang" data-lang-en="Payment History" data-lang-zh="付款歷史">Payment History</p>
                <?php if (empty($payment_history)): ?>
                <p class="text-slate-600 text-sm text-center py-4 lang" data-lang-en="No payment history." data-lang-zh="找不到付款歷史。">No payment history.</p>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-[13px]">
                        <thead><tr class="border-b border-white/[0.06]">
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Date" data-lang-zh="日期">Date</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Amount" data-lang-zh="金額">Amount</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Method" data-lang-zh="方式">Method</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Notes" data-lang-zh="備註">Notes</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($payment_history as $payment): ?>
                            <tr class="border-b border-white/[0.04] hover:bg-white/[0.02]">
                                <td class="py-2.5 px-3 text-slate-400"><?php echo date("M d, Y", strtotime($payment['payment_date'])); ?></td>
                                <td class="py-2.5 px-3 font-semibold text-white">$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                <td class="py-2.5 px-3 text-slate-400"><?php echo htmlspecialchars($payment['payment_method'] ?? 'N/A'); ?></td>
                                <td class="py-2.5 px-3"><?php $ps=$payment['payment_status']; $pc=$ps==='completed'?'bg-emerald-500/15 text-emerald-400':($ps==='pending'?'bg-amber-500/15 text-amber-400':'bg-red-500/15 text-red-400'); ?><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $pc; ?>"><?php echo ucfirst($ps); ?></span></td>
                                <td class="py-2.5 px-3 text-slate-600 text-[12px]"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- Membership History -->
            <div class="dark-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <p class="section-label lang" data-lang-en="Membership History" data-lang-zh="會員歷史">Membership History</p>
                    <button id="made-payment-btn" class="btn-primary">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="lang" data-lang-en="Made a Payment" data-lang-zh="回報付款">Made a Payment</span>
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table id="billing-table" class="min-w-full text-[13px]">
                        <thead><tr class="border-b border-white/[0.06]">
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Membership" data-lang-zh="會員資格">Membership</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Period" data-lang-zh="期間">Period</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Payment" data-lang-zh="付款">Payment</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Last Paid" data-lang-zh="付款日期">Last Paid</th>
                            <th class="text-left py-2.5 px-3 font-semibold text-slate-600 lang" data-lang-en="Credits" data-lang-zh="剩餘">Credits</th>
                        </tr></thead>
                        <tbody>
                            <?php if (empty($billing_history)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-slate-600 lang" data-lang-en="No history." data-lang-zh="無記錄。">No history.</td></tr>
                            <?php else: ?>
                            <?php foreach ($billing_history as $item): ?>
                            <?php
                            $is_class_pass = (stripos($item['membership_type'], '4 Class') !== false || stripos($item['membership_type'], '10 Class') !== false);
                            $expiry_timestamp = strtotime($item['end_date']);
                            $today_timestamp = strtotime(date('Y-m-d'));
                            $status = ($expiry_timestamp >= $today_timestamp) ? 'Active' : 'Expired';
                            $status_zh = ($expiry_timestamp >= $today_timestamp) ? '有效' : '已過期';
                            $status_class = ($expiry_timestamp >= $today_timestamp) ? 'text-emerald-400' : 'text-red-400';
                            $payment_status = $item['payment_status'] ?? 'pending';
                            $psColor2 = $payment_status === 'paid' ? 'bg-emerald-500/15 text-emerald-400' : ($payment_status === 'pending' ? 'bg-amber-500/15 text-amber-400' : 'bg-red-500/15 text-red-400');
                            ?>
                            <tr class="border-b border-white/[0.04] hover:bg-white/[0.02]">
                                <td class="py-2.5 px-3 text-slate-300" data-label="Membership"><?php echo htmlspecialchars($item['membership_type']); ?></td>
                                <td class="py-2.5 px-3 text-slate-500 text-[12px]" data-label="Period"><?php if ($item['start_date'] && $item['end_date']): echo date("M d, Y", strtotime($item['start_date'])) . ' – ' . date("M d, Y", strtotime($item['end_date'])); else: echo 'N/A'; endif; ?></td>
                                <td class="py-2.5 px-3 font-bold <?php echo $status_class; ?>" data-label="Status"><span class="lang" data-lang-en="<?php echo $status; ?>" data-lang-zh="<?php echo $status_zh; ?>"><?php echo $status; ?></span></td>
                                <td class="py-2.5 px-3" data-label="Payment"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $psColor2; ?>"><?php echo ucfirst($payment_status); ?></span></td>
                                <td class="py-2.5 px-3 text-slate-500" data-label="Last Paid"><?php echo $item['last_payment_date'] ? date("M d, Y", strtotime($item['last_payment_date'])) : '—'; ?></td>
                                <td class="py-2.5 px-3" data-label="Credits"><?php if ($is_class_pass): ?><span class="font-semibold text-amber-400"><?php echo htmlspecialchars($item['class_credits']); ?></span><?php else: ?><span class="text-slate-600">—</span><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ════ INBOX ════ -->
        <div id="inbox-section" class="hidden">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-white lang" data-lang-en="Inbox" data-lang-zh="收件匣">Inbox</h2>
                <button id="back-to-dashboard-btn-inbox" class="btn-ghost"><span class="lang" data-lang-en="&larr; Back" data-lang-zh="&larr; 返回">&larr; Back</span></button>
            </div>
            <div class="dark-card overflow-hidden">
                <div class="flex" style="height:70vh">
                    <div id="message-list-container" class="w-full md:w-1/3 border-r border-white/[0.06] flex flex-col">
                        <div id="message-list" class="overflow-y-auto flex-grow">
                            <?php if (empty($messages)): ?>
                            <p class="p-6 text-center text-slate-600 text-sm lang" data-lang-en="Your inbox is empty." data-lang-zh="您的收件匣是空的。">Your inbox is empty.</p>
                            <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                            <div class="message-item <?php echo $message['unread_in_thread'] > 0 ? 'msg-unread' : ''; ?>"
                                 data-recipient-id="<?php echo $message['recipient_id']; ?>"
                                 data-has-unread="<?php echo $message['unread_in_thread'] > 0 ? '1' : '0'; ?>">
                                <div class="flex justify-between items-start gap-2">
                                    <div class="flex-grow overflow-hidden min-w-0">
                                        <p class="text-[13px] <?php echo $message['unread_in_thread'] > 0 ? 'font-bold text-white' : 'font-medium text-slate-500'; ?> truncate"><?php echo htmlspecialchars($message['sender_name']); ?></p>
                                        <p class="text-[12px] truncate mt-0.5 <?php echo $message['unread_in_thread'] > 0 ? 'font-semibold text-slate-300' : 'text-slate-600'; ?>"><?php echo htmlspecialchars($message['subject']); ?></p>
                                    </div>
                                    <span class="text-[10px] text-slate-600 flex-shrink-0"><?php echo date('M d', strtotime($message['created_at'])); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="message-viewer" class="w-full md:w-2/3 hidden md:flex flex-col">
                        <div id="viewer-header" class="px-4 py-3 border-b border-white/[0.06] md:hidden flex items-center gap-3">
                            <button id="back-to-list-btn" class="p-1.5 text-slate-500 hover:text-slate-300 hover:bg-white/[0.05] rounded-lg transition">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            </button>
                            <h3 class="font-semibold text-slate-300 lang" data-lang-en="Conversation" data-lang-zh="對話">Conversation</h3>
                        </div>
                        <div id="message-viewer-placeholder" class="flex-grow flex items-center justify-center">
                            <p class="text-slate-600 text-sm lang" data-lang-en="Select a message to read" data-lang-zh="選擇一則訊息閱讀">Select a message to read</p>
                        </div>
                        <div id="message-viewer-content" class="hidden h-full"></div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- end page wrapper -->

    <!-- ════ QR Fullscreen Modal ════ -->
    <div id="qr-fullscreen-modal" class="fixed inset-0 bg-black/95 hidden z-50 flex items-center justify-center p-6">
        <div class="relative w-full h-full flex flex-col items-center justify-center">
            <button id="close-qr-fullscreen" class="absolute top-6 right-6 text-white/60 hover:text-white text-3xl z-10 leading-none">&times;</button>
            <div class="text-center">
                <p class="text-xl font-bold text-white mb-6 lang" data-lang-en="Your QR Code for Check-in" data-lang-zh="您的簽到QR碼">Your QR Code for Check-in</p>
                <div class="flex justify-center mb-6">
                    <img id="qr-fullscreen-image" src="" alt="QR Code" class="object-contain bg-white rounded-2xl p-4 border-2 border-white/20" style="width:280px;height:280px">
                </div>
                <p class="text-sm text-slate-500 lang" data-lang-en="Show this QR code at the front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show this QR code at the front desk for check-in</p>
            </div>
        </div>
    </div>

    <!-- ════ Payment Modal ════ -->
    <div id="payment-modal" class="fixed inset-0 bg-black/70 overflow-y-auto hidden z-50 flex items-start justify-center pt-20 px-4">
        <div class="w-full max-w-md bg-[#111115] border border-white/[0.08] rounded-2xl shadow-2xl">
            <div class="flex justify-between items-center px-6 py-4 border-b border-white/[0.06]">
                <p class="text-lg font-bold text-white lang" data-lang-en="Submit Payment" data-lang-zh="提交付款">Submit Payment</p>
                <button id="close-payment-modal" class="text-slate-500 hover:text-slate-300 text-2xl leading-none">&times;</button>
            </div>
            <div class="p-6">
                <form id="payment-form">
                    <div>
                        <label class="text-[12px] font-semibold text-slate-500 uppercase tracking-wide lang" data-lang-en="Payment Method" data-lang-zh="付款方式">Payment Method</label>
                        <div class="flex gap-2 mt-2" id="payment-method-btns">
                            <button type="button" data-value="Line Pay" class="payment-btn flex-1 btn-ghost font-bold py-2.5 text-[12px] justify-center">Line Pay</button>
                            <button type="button" data-value="Cash" class="payment-btn flex-1 btn-ghost font-bold py-2.5 text-[12px] justify-center lang" data-lang-en="Cash" data-lang-zh="現金">Cash</button>
                            <button type="button" data-value="Bank Transfer" class="payment-btn flex-1 btn-ghost font-bold py-2.5 text-[12px] justify-center lang" data-lang-en="Transfer" data-lang-zh="轉帳">Transfer</button>
                        </div>
                        <input type="hidden" name="payment_method" id="payment_method_input">
                    </div>
                    <div class="mt-5">
                        <label for="amount" class="text-[12px] font-semibold text-slate-500 uppercase tracking-wide lang" data-lang-en="Amount Paid" data-lang-zh="付款金額">Amount Paid</label>
                        <input type="number" name="amount" id="amount" class="w-full mt-2 px-4 py-2.5 bg-[#0e0e12] border border-white/[0.08] rounded-lg text-white text-sm focus:outline-none focus:border-violet-500 transition" required>
                    </div>
                    <div id="last-five-container" class="mt-4 hidden">
                        <label for="last_five" class="text-[12px] font-semibold text-slate-500 uppercase tracking-wide lang" data-lang-en="Last 5 Digits of Transaction" data-lang-zh="交易末5碼">Last 5 Digits of Transaction</label>
                        <input type="text" name="last_five" id="last_five" class="w-full mt-2 px-4 py-2.5 bg-[#0e0e12] border border-white/[0.08] rounded-lg text-white text-sm focus:outline-none focus:border-violet-500 transition" maxlength="5">
                    </div>
                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="btn-primary px-8 py-2.5 lang" data-lang-en="Submit" data-lang-zh="提交">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ════ Status Modal ════ -->
    <div id="status-modal" class="fixed inset-0 bg-black/70 overflow-y-auto hidden z-50 flex items-start justify-center pt-20 px-4">
        <div class="w-full max-w-sm bg-[#111115] border border-white/[0.08] rounded-2xl shadow-2xl p-6 text-center">
            <div id="status-modal-content" class="py-2"></div>
            <button id="close-status-modal" class="mt-4 btn-primary px-8 py-2 lang" data-lang-en="OK" data-lang-zh="好的">OK</button>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
    <script>
    console.log('Dashboard script loading...');
    // Debug PHP variables
    console.log('PHP Variables loaded:');
    console.log('Member details old_card:', '<?php echo htmlspecialchars($member_details['old_card'] ?? 'NOT_SET'); ?>');
    console.log('Member details:', <?php echo json_encode($member_details ?? []); ?>);

    // Prevent pull-to-refresh on iOS Safari and Chrome Android.
    // Use a 12px threshold so normal taps (with small finger drift) still fire click events.
    let _touchStartY = 0;
    document.addEventListener('touchstart', function(e) {
        _touchStartY = e.touches[0].clientY;
    }, { passive: true });
    document.addEventListener('touchmove', function(e) {
        const dy = e.touches[0].clientY - _touchStartY;
        const atTop = (window.scrollY || document.documentElement.scrollTop) <= 0;
        if (atTop && dy > 12) { e.preventDefault(); }
    }, { passive: false });

    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM Content Loaded - setting up dashboard...');
        // --- Element Selectors ---
        const statusModal = document.getElementById('status-modal');
        const closeStatusModalBtn = document.getElementById('close-status-modal');
        const bookingSection = document.getElementById('booking-section');
        const viewBillingBtn = document.getElementById('view-billing-btn');
        const viewBillingBtnDesktop = document.getElementById('view-billing-btn-desktop');
        const billingViewSection = document.getElementById('billing-view-section');
        const mainDashboardContent = document.getElementById('main-dashboard-content');
        const backToDashboardBtn = document.getElementById('back-to-dashboard-btn');
        const madePaymentBtn = document.getElementById('made-payment-btn');
        const paymentModal = document.getElementById('payment-modal');
        const closePaymentModalBtn = document.getElementById('close-payment-modal');
        const paymentForm = document.getElementById('payment-form');
        const paymentMethodBtns = document.getElementById('payment-method-btns');
        const paymentMethodInput = document.getElementById('payment_method_input');
        const lastFiveContainer = document.getElementById('last-five-container');
        const inboxBtn = document.getElementById('inbox-btn');
        const inboxBtnMobile = document.getElementById('inbox-btn-mobile');
        const inboxSection = document.getElementById('inbox-section');
        const backToDashboardBtnInbox = document.getElementById('back-to-dashboard-btn-inbox');
        const messageListContainer = document.getElementById('message-list-container');
        const messageList = document.getElementById('message-list');
        const messageViewer = document.getElementById('message-viewer');
        const messageViewerPlaceholder = document.getElementById('message-viewer-placeholder');
        const messageViewerContent = document.getElementById('message-viewer-content');
        const backToListBtn = document.getElementById('back-to-list-btn');
        const unreadBadge = document.getElementById('unread-badge');
        const unreadBadgeMobile = document.getElementById('unread-badge-mobile');
        const currentUserId = <?php echo $_SESSION['id']; ?>;

        // --- LANGUAGE SWITCHER LOGIC ---
        let currentLang = localStorage.getItem('preferredLang') || 'en';

        function updateLanguage() {
            const langElements = document.querySelectorAll('.lang');
            langElements.forEach(el => {
                const text = el.getAttribute('data-lang-' + currentLang);
                if (text) {
                    el.textContent = text;
                }
            });

            const allEnBtns = document.querySelectorAll('#lang-en-desktop, #lang-en-mobile');
            const allZhBtns = document.querySelectorAll('#lang-zh-desktop, #lang-zh-mobile');

            allEnBtns.forEach(btn => {
                btn.classList.toggle('font-bold', currentLang === 'en');
                btn.classList.toggle('text-blue-600', currentLang === 'en');
                btn.classList.toggle('text-gray-500', currentLang !== 'en');
                btn.classList.toggle('font-normal', currentLang !== 'en');
            });

            allZhBtns.forEach(btn => {
                btn.classList.toggle('font-bold', currentLang === 'zh');
                btn.classList.toggle('text-blue-600', currentLang === 'zh');
                btn.classList.toggle('text-gray-500', currentLang !== 'zh');
                btn.classList.toggle('font-normal', currentLang !== 'zh');
            });
        }

        function setLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('preferredLang', lang);
            updateLanguage();
        }

        document.querySelectorAll('#lang-en-desktop, #lang-en-mobile').forEach(btn => btn.addEventListener('click', () => setLanguage('en')));
        document.querySelectorAll('#lang-zh-desktop, #lang-zh-mobile').forEach(btn => btn.addEventListener('click', () => setLanguage('zh')));

        // --- UI Toggling for Different Views ---
        console.log('Setting up billing button event listeners');
        console.log('Mobile billing button:', viewBillingBtn);
        console.log('Desktop billing button:', viewBillingBtnDesktop);
        console.log('Billing view section:', billingViewSection);
        console.log('Main dashboard content:', mainDashboardContent);
        
        if (viewBillingBtn) {
            viewBillingBtn.addEventListener('click', () => {
                console.log('Mobile billing button clicked');
                mainDashboardContent.classList.add('hidden');
                billingViewSection.classList.remove('hidden');
                updateLanguage();
            });
        } else {
            console.error('Mobile billing button not found!');
        }
        
        if (viewBillingBtnDesktop) {
             viewBillingBtnDesktop.addEventListener('click', () => {
                console.log('Desktop billing button clicked');
                mainDashboardContent.classList.add('hidden');
                billingViewSection.classList.remove('hidden');
                updateLanguage();
            });
        } else {
            console.error('Desktop billing button not found!');
        }

        if (backToDashboardBtn) {
            backToDashboardBtn.addEventListener('click', () => {
                billingViewSection.classList.add('hidden');
                mainDashboardContent.classList.remove('hidden');
            });
        }

        // --- Payment Modal Logic ---
        if (madePaymentBtn) {
            madePaymentBtn.addEventListener('click', () => {
                paymentModal.classList.remove('hidden');
            });
        }
        if (closePaymentModalBtn) {
            closePaymentModalBtn.addEventListener('click', () => {
                paymentModal.classList.add('hidden');
            });
        }
        if (paymentMethodBtns) {
            paymentMethodBtns.addEventListener('click', (e) => {
                if (e.target.tagName === 'BUTTON') {
                    const value = e.target.dataset.value;
                    paymentMethodInput.value = value;

                    document.querySelectorAll('.payment-btn').forEach(btn => btn.classList.remove('payment-btn-selected'));
                    e.target.classList.add('payment-btn-selected');

                    if (value === 'Bank Transfer') {
                        lastFiveContainer.classList.remove('hidden');
                        document.getElementById('last_five').required = true;
                    } else {
                        lastFiveContainer.classList.add('hidden');
                        document.getElementById('last_five').required = false;
                    }
                }
            });
        }
        if (paymentForm) {
            paymentForm.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!paymentMethodInput.value) {
                    showStatus('Please select a payment method.', false);
                    return;
                }
                const formData = new FormData(this);
                formData.append('action', 'submit_payment');

                fetch(window.location.pathname, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    paymentModal.classList.add('hidden');
                    showStatus(data.message, data.success);
                    if (data.success) {
                        paymentForm.reset();
                        document.querySelectorAll('.payment-btn').forEach(btn => btn.classList.remove('payment-btn-selected'));
                        lastFiveContainer.classList.add('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    paymentModal.classList.add('hidden');
                    showStatus('A network error occurred. Please try again.', false);
                });
            });
        }


        // --- MODAL & NOTIFICATION LOGIC ---
        function showStatus(message, isSuccess) {
            const content = document.getElementById('status-modal-content');
            content.innerHTML = `<p class="text-base font-medium ${isSuccess ? 'text-emerald-400' : 'text-red-400'}">${message}</p>`;
            statusModal.classList.remove('hidden');
        }

        if (closeStatusModalBtn) {
            closeStatusModalBtn.addEventListener('click', () => {
                statusModal.classList.add('hidden');
            });
        }

        // --- BOOKING/CANCELLATION/WAITLIST LOGIC ---
        // (Removed duplicate handler - using the enhanced one below)

        // --- MOBILE MENU ---
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');
        const closeMobileMenuButton = document.getElementById('close-mobile-menu');

        function toggleMenu() {
            mobileMenu.classList.toggle('open');
            mobileMenu.classList.toggle('hidden');
            mobileMenuOverlay.classList.toggle('hidden');
        }

        if (mobileMenuButton) mobileMenuButton.addEventListener('click', toggleMenu);
        if (closeMobileMenuButton) closeMobileMenuButton.addEventListener('click', toggleMenu);
        if (mobileMenuOverlay) mobileMenuOverlay.addEventListener('click', toggleMenu);


        // --- MOBILE TIMETABLE TABS ---
        const dayTabs = document.querySelectorAll('.day-tab');
        const dayPanels = document.querySelectorAll('.day-panel');
        const today = new Date().toLocaleDateString('en-US', { weekday: 'long' });

        function activateTab(day) {
            dayTabs.forEach(tab => {
                const isSelected = tab.dataset.day === day;
                tab.classList.toggle('border-violet-500', isSelected);
                tab.classList.toggle('text-violet-400', isSelected);
                tab.classList.toggle('border-transparent', !isSelected);
                tab.classList.toggle('text-slate-600', !isSelected);
            });
            dayPanels.forEach(panel => {
                panel.classList.toggle('hidden', panel.id !== `day-panel-${day}`);
            });
        }

        dayTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                activateTab(tab.dataset.day);
            });
        });

        let defaultDay = today;
        if (!document.querySelector(`.day-tab[data-day="${today}"]`)) {
            defaultDay = dayTabs.length > 0 ? dayTabs[0].dataset.day : null;
        }
        if (defaultDay) {
            activateTab(defaultDay);
        }

        // --- INBOX LOGIC (inbox UI removed; keep logic guarded) ---
        function showInbox() {
            if (mainDashboardContent) mainDashboardContent.classList.add('hidden');
            if (inboxSection) inboxSection.classList.remove('hidden');
        }
        if (inboxBtn) inboxBtn.addEventListener('click', showInbox);
        if (inboxBtnMobile) inboxBtnMobile.addEventListener('click', () => {
            toggleMenu();
            showInbox();
        });

        if (backToDashboardBtnInbox) backToDashboardBtnInbox.addEventListener('click', () => {
            if (inboxSection) inboxSection.classList.add('hidden');
            if (mainDashboardContent) mainDashboardContent.classList.remove('hidden');
            if (messageViewerContent) messageViewerContent.classList.add('hidden');
            if (messageViewerPlaceholder) messageViewerPlaceholder.classList.remove('hidden');
        });

        if (backToListBtn) backToListBtn.addEventListener('click', () => {
            if (messageViewer) { messageViewer.classList.add('hidden'); messageViewer.classList.remove('flex'); }
            if (messageListContainer) messageListContainer.classList.remove('hidden');
        });

        function appendMessageToThread(msg) {
            const threadContainer = messageViewerContent.querySelector('.overflow-y-auto');
            if (!threadContainer) return;

            const isCurrentUser = msg.sender_id == currentUserId;
            const profilePic = msg.profile_picture_url ? msg.profile_picture_url : `https://placehold.co/40x40/1e1e26/6b7280?text=${msg.sender_name.charAt(0)}`;
            const formattedDate = new Date(msg.created_at).toLocaleString(currentLang === 'zh' ? 'zh-TW' : 'en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });

            const messageHtml = `
                <div class="flex items-start gap-3 ${isCurrentUser ? 'flex-row-reverse' : ''}">
                    <img src="${profilePic}" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                    <div class="max-w-xs md:max-w-sm">
                        <div class="px-3.5 py-2.5 rounded-xl ${isCurrentUser ? 'bg-violet-700 text-white' : 'bg-[#1e1e26] text-slate-200'}">
                            <div class="prose prose-sm max-w-none text-sm ${isCurrentUser ? 'text-white' : 'text-slate-200'}">${msg.body}</div>
                        </div>
                        <div class="text-[10px] text-slate-600 mt-1 px-1 ${isCurrentUser ? 'text-right' : ''}">${msg.sender_name}, ${formattedDate}</div>
                    </div>
                </div>
            `;
            threadContainer.insertAdjacentHTML('beforeend', messageHtml);
            threadContainer.scrollTop = threadContainer.scrollHeight;
        }

        function renderThread(threadMessages, originalRecipientId) {
            let threadHtml = '<div class="flex-grow overflow-y-auto p-4 space-y-4">';
            threadMessages.forEach(msg => {
                const isCurrentUser = msg.sender_id == currentUserId;
                const profilePic = msg.profile_picture_url ? msg.profile_picture_url : `https://placehold.co/40x40/1e1e26/6b7280?text=${msg.sender_name.charAt(0)}`;
                const formattedDate = new Date(msg.created_at).toLocaleString(currentLang === 'zh' ? 'zh-TW' : 'en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });

                threadHtml += `
                    <div class="flex items-start gap-3 ${isCurrentUser ? 'flex-row-reverse' : ''}">
                        <img src="${profilePic}" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                        <div class="max-w-xs md:max-w-sm">
                            <div class="px-3.5 py-2.5 rounded-xl ${isCurrentUser ? 'bg-violet-700 text-white' : 'bg-[#1e1e26] text-slate-200'}">
                                <div class="prose prose-sm max-w-none text-sm ${isCurrentUser ? 'text-white' : 'text-slate-200'}">${msg.body}</div>
                            </div>
                            <div class="text-[10px] text-slate-600 mt-1 px-1 ${isCurrentUser ? 'text-right' : ''}">${msg.sender_name}, ${formattedDate}</div>
                        </div>
                    </div>
                `;
            });
            threadHtml += '</div>';

            // Thread header with delete button
            threadHtml = `
                <div class="flex-shrink-0 px-5 py-4 border-b border-white/[0.06] flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-bold text-white">${threadMessages[0]?.subject || 'Conversation'}</h3>
                        <p class="text-[11px] text-slate-600 mt-0.5">${threadMessages.length} messages</p>
                    </div>
                    <button class="delete-message-btn text-[12px] font-semibold px-3 py-1.5 rounded-lg bg-red-500/15 text-red-400 hover:bg-red-500/25 border border-red-500/20 transition" data-recipient-id="${originalRecipientId}">
                        <span class="lang" data-lang-en="Delete" data-lang-zh="刪除">Delete</span>
                    </button>
                </div>
            ` + threadHtml;

            // Reply form
            threadHtml += `
                <div class="px-4 py-3 border-t border-white/[0.06] bg-[#0c0c0f] flex-shrink-0">
                    <form id="reply-form">
                        <input type="hidden" name="original_recipient_id" value="${originalRecipientId}">
                        <textarea name="reply_body" class="w-full px-3 py-2 bg-[#111115] border border-white/[0.08] rounded-lg text-slate-200 text-sm placeholder-slate-600 focus:outline-none focus:border-violet-500 transition resize-none" rows="3" placeholder="${currentLang === 'zh' ? '輸入您的回覆...' : 'Type your reply...'}" required></textarea>
                        <div class="text-right mt-2">
                            <button type="submit" class="btn-primary px-5 py-2 lang" data-lang-en="Send Reply" data-lang-zh="發送回覆">Send Reply</button>
                        </div>
                    </form>
                </div>
            `;
            messageViewerContent.innerHTML = threadHtml;
            messageViewerPlaceholder.classList.add('hidden');
            messageViewerContent.classList.remove('hidden');
            messageViewerContent.classList.add('flex');
            
            // Scroll to bottom of thread on render
            const threadContainer = messageViewerContent.querySelector('.overflow-y-auto');
            if(threadContainer) {
                threadContainer.scrollTop = threadContainer.scrollHeight;
            }

            // Add event listener for the new form
            document.getElementById('reply-form').addEventListener('submit', handleReplySubmit);
            
            // Add event listener for delete button
            const deleteBtn = messageViewerContent.querySelector('.delete-message-btn');
            if (deleteBtn) {
                deleteBtn.addEventListener('click', handleDeleteThread);
            }
            
            updateLanguage();
        }

        function handleReplySubmit(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            formData.append('action', 'reply_message');
            const replyTextarea = form.querySelector('textarea[name="reply_body"]');

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = currentLang === 'zh' ? '發送中...' : 'Sending...';

            fetch(window.location.pathname, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                submitButton.disabled = false;
                updateLanguage(); // Reset button text
                if (data.success && data.newMessage) {
                    appendMessageToThread(data.newMessage);
                    replyTextarea.value = ''; // Clear textarea
                } else {
                    alert(data.message || 'An error occurred.');
                }
            }).catch(err => {
                 alert('An error occurred.');
                 submitButton.disabled = false;
                 updateLanguage(); // Reset button text
            });
        }

        function handleDeleteThread(e) {
            e.preventDefault();
            const deleteBtn = e.target.closest('.delete-message-btn');
            if (!deleteBtn) return;

            const recipientId = deleteBtn.dataset.recipientId;
            const confirmMsg = currentLang === 'zh' ? '您確定要刪除這個對話嗎？此操作無法撤銷。' : 'Are you sure you want to delete this conversation? This action cannot be undone.';

            if (confirm(confirmMsg)) {
                const formData = new FormData();
                formData.append('action', 'delete_message');
                formData.append('recipient_id', recipientId);

                fetch(window.location.pathname, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Remove from UI
                        const itemToRemove = messageList.querySelector(`.message-item[data-recipient-id="${recipientId}"]`);
                        if (itemToRemove) itemToRemove.remove();
                        
                        // Clear message viewer
                        messageViewerContent.classList.add('hidden');
                        messageViewerPlaceholder.classList.remove('hidden');
                        messageViewerPlaceholder.innerHTML = '<p class="text-gray-400 lang" data-lang-en="Select a message to read" data-lang-zh="選擇一則訊息閱讀">Select a message to read</p>';
                        updateLanguage();
                        
                        // Update unread count if needed
                        if (unreadBadge) {
                            const currentCount = parseInt(unreadBadge.textContent);
                            if (currentCount > 0) {
                                unreadBadge.textContent = Math.max(0, currentCount - 1);
                                if (parseInt(unreadBadge.textContent) <= 0) {
                                    unreadBadge.parentElement.classList.add('hidden');
                                }
                            }
                        }
                        if (unreadBadgeMobile) {
                            const currentCount = parseInt(unreadBadgeMobile.textContent);
                            if (currentCount > 0) {
                                unreadBadgeMobile.textContent = Math.max(0, currentCount - 1);
                                if (parseInt(unreadBadgeMobile.textContent) <= 0) {
                                    unreadBadgeMobile.parentElement.classList.add('hidden');
                                }
                            }
                        }
                        
                        alert(data.message);
                    } else {
                        alert(data.message || 'Failed to delete conversation.');
                    }
                }).catch(err => {
                    alert('An error occurred while deleting the conversation.');
                });
            }
        }
        
        function markThreadAsRead(recipientId) {
            const formData = new FormData();
            formData.append('action', 'mark_as_read');
            formData.append('recipient_id', recipientId);

            fetch(window.location.pathname, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.marked_read_count > 0) {
                    // Update the main unread badge
                    let currentCount = parseInt(unreadBadge.textContent);
                    let newCount = currentCount - data.marked_read_count;
                    if (newCount <= 0) {
                        if(unreadBadge) unreadBadge.parentElement.classList.add('hidden');
                        if(unreadBadgeMobile) unreadBadgeMobile.parentElement.classList.add('hidden');
                    } else {
                        if(unreadBadge) unreadBadge.textContent = newCount;
                        if(unreadBadgeMobile) unreadBadgeMobile.textContent = newCount;
                    }
                    // Update the visual indicator on the message list item
                    const item = messageList.querySelector(`.message-item[data-recipient-id="${recipientId}"]`);
                    if (item) {
                        item.dataset.hasUnread = '0';
                        item.classList.remove('msg-unread');
                        const firstP = item.querySelector('p:first-child');
                        const lastP = item.querySelector('p:last-child');
                        if (firstP) { firstP.classList.remove('font-bold', 'text-white'); firstP.classList.add('font-medium', 'text-slate-500'); }
                        if (lastP) { lastP.classList.remove('font-semibold', 'text-slate-300'); lastP.classList.add('text-slate-600'); }
                    }
                }
            });
        }

        if (messageList) {
            messageList.addEventListener('click', (e) => {
                const item = e.target.closest('.message-item');
                if (!item) return;

                const recipientId = item.dataset.recipientId;
                const hasUnread = item.dataset.hasUnread === '1';

                // On mobile, hide list and show viewer
                if (window.innerWidth < 768) {
                    if (messageListContainer) messageListContainer.classList.add('hidden');
                    if (messageViewer) { messageViewer.classList.remove('hidden'); messageViewer.classList.add('flex'); }
                }

                // Fetch the entire thread
                const formData = new FormData();
                formData.append('action', 'get_message_thread');
                formData.append('recipient_id', recipientId);

                fetch(window.location.pathname, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        renderThread(data.thread, recipientId);
                        if (hasUnread) { markThreadAsRead(recipientId); }
                    } else {
                        alert(data.message);
                    }
                });
            });
        }

        // Initial language setup on page load
        updateLanguage();
        


        // QR Code Generation and Functionality for Billing Section
        <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
        // QR Code Toggle Button Functionality for Billing Section
        const qrToggleBtn = document.getElementById('qr-toggle-btn');
        const qrContainerDiv = document.getElementById('qr-container');
        
        if (qrToggleBtn && qrContainerDiv) {
            qrToggleBtn.addEventListener('click', function() {
                if (qrContainerDiv.classList.contains('hidden')) {
                    // Show QR code
                    qrContainerDiv.classList.remove('hidden');
                    qrToggleBtn.querySelector('span').textContent = '<?php echo $lang === 'zh' ? '隱藏QR碼' : 'Hide QR Code'; ?>';
                } else {
                    // Hide QR code
                    qrContainerDiv.classList.add('hidden');
                    qrToggleBtn.querySelector('span').textContent = '<?php echo $lang === 'zh' ? '顯示QR碼' : 'Show QR Code'; ?>';
                }
            });
        }
        <?php endif; ?>

        // Enhanced Mobile QR Code - Full Screen Modal
        <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
        const mobileQrContainer = document.getElementById('mobile-qr-container');
        const qrFullscreenModal = document.getElementById('qr-fullscreen-modal');
        const qrFullscreenImage = document.getElementById('qr-fullscreen-image');
        const closeQrFullscreen = document.getElementById('close-qr-fullscreen');
        
        console.log('Setting up mobile QR fullscreen:', { mobileQrContainer, qrFullscreenModal, qrFullscreenImage });
        console.log('Member old_card:', '<?php echo htmlspecialchars($member_details['old_card'] ?? 'NOT_SET'); ?>');
        
        if (mobileQrContainer && qrFullscreenModal && qrFullscreenImage) {
            // Set the QR image source
            qrFullscreenImage.src = 'generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>';
            
            // Open fullscreen modal when QR code is clicked
            mobileQrContainer.addEventListener('click', function() {
                console.log('Mobile QR clicked - opening fullscreen modal');
                qrFullscreenModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
            
            // Close fullscreen modal
            closeQrFullscreen.addEventListener('click', function() {
                console.log('Closing QR fullscreen modal');
                qrFullscreenModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            });
            
            // Close on outside click
            qrFullscreenModal.addEventListener('click', function(e) {
                if (e.target === qrFullscreenModal) {
                    console.log('Outside click - closing QR fullscreen modal');
                    qrFullscreenModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
            
            // Close on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !qrFullscreenModal.classList.contains('hidden')) {
                    console.log('Escape key - closing QR fullscreen modal');
                    qrFullscreenModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
            
            console.log('Mobile QR fullscreen setup complete');
        } else {
            console.error('Mobile QR fullscreen elements not found:', { mobileQrContainer, qrFullscreenModal, qrFullscreenImage });
        }
        <?php else: ?>
        console.log('Member old_card not set or empty:', '<?php echo htmlspecialchars($member_details['old_card'] ?? 'NOT_SET'); ?>');
        <?php endif; ?>

        // Enhanced Booking Functionality for Mobile and Desktop
        // Handle clicks in both booking-section (timetable) and my-bookings-section
        const handleBookingClick = function(e) {
            const target = e.target.closest('.book-btn, .cancel-btn, .waitlist-btn');
            if (!target) return;

            console.log('Booking button clicked:', target);
            console.log('Button classes:', target.className);
            console.log('Button data:', target.dataset);

            e.preventDefault();
            const isBooking = target.classList.contains('book-btn');
            const isWaitlist = target.classList.contains('waitlist-btn');
            const action = isBooking ? 'book_class' : (isWaitlist ? 'book_class' : 'cancel_booking');
            
            console.log('Action determined:', action);
            
            const enMsg = isBooking ? 'Confirm booking?' : (isWaitlist ? 'Join waitlist?' : 'Confirm cancellation?');
            const zhMsg = isBooking ? '確認預約?' : (isWaitlist ? '加入候補?' : '確認取消?');
            const confirmationMessage = currentLang === 'zh' ? zhMsg : enMsg;

            if (window.confirm(confirmationMessage)) {
                const formData = new FormData();
                formData.append('action', action);
                
                if (isBooking || isWaitlist) {
                    formData.append('class_id', target.dataset.classId);
                    formData.append('booking_date', target.dataset.bookingDate);
                    console.log('Sending booking data:', { class_id: target.dataset.classId, booking_date: target.dataset.bookingDate });
                } else {
                    // For cancellation, we need to find the booking ID
                    const bookingId = target.dataset.bookingId;
                    if (bookingId) {
                        formData.append('booking_id', bookingId);
                        console.log('Sending cancellation data:', { booking_id: bookingId });
                    } else {
                        console.error('No booking ID found for cancellation');
                        showStatus('Unable to find booking information. Please refresh the page.', false);
                        return;
                    }
                }

                target.disabled = true;
                const originalText = target.innerHTML;
                target.innerHTML = currentLang === 'zh' ? '處理中...' : 'Processing...';

                console.log('Sending request with action:', action);
                fetch(window.location.pathname, { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    console.log('Response received:', data);
                    showStatus(data.message, data.success);
                    if (data.success) {
                        setTimeout(() => window.location.reload(), 2000);
                    } else {
                        target.disabled = false;
                        target.innerHTML = originalText;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showStatus('A network error occurred.', false);
                    target.disabled = false;
                    target.innerHTML = originalText;
                });
            }
        };

        if (bookingSection) {
            console.log('Setting up booking event listener for section:', bookingSection);
            bookingSection.addEventListener('click', handleBookingClick);
        } else {
            console.error('Booking section not found!');
        }

        // Also listen for clicks in the My Bookings section
        const myBookingsSection = document.getElementById('my-bookings-section');
        if (myBookingsSection) {
            console.log('Setting up booking event listener for my-bookings-section:', myBookingsSection);
            myBookingsSection.addEventListener('click', handleBookingClick);
        }
        console.log('Dashboard setup complete!');
    });
    </script>
</body>
</html>
