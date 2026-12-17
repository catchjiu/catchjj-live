<?php
// Error reporting - set to 0 for production
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config FIRST. This is important if it contains session settings.
require_once "db_config.php";
require_once "includes/popup_announcement_helpers.php";
require_once "includes/booking_notification_helpers.php";
require_once "includes/payment_notification_helpers.php";
require_once "includes/membership_status_helpers.php";
require_once "includes/class_booking_time_helpers.php";
require_once "includes/member_classes_helpers.php";
require_once "includes/user_account_helpers.php";
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once "includes/member_lang_helpers.php";
} else {
    function normalize_member_lang($lang) {
        return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en';
    }
    function member_lang_html_attr($lang) {
        if ($lang === 'zh') return 'zh-Hant';
        if ($lang === 'ja') return 'ja';
        return 'en';
    }
    function member_class_display_name(array $row, $lang) {
        if ($lang === 'zh' && !empty($row['name_zh'])) return (string) $row['name_zh'];
        return (string) ($row['name'] ?? '');
    }
    function member_lang_script_tags() { return ''; }
}

// Require user to be logged in
requireLogin();

// ── View As override ──────────────────────────────────────────────────────────
// Admin can view any member's dashboard without touching their own session.
// The override is stored as view_as_user_id and resolved here once.
$is_view_as_mode   = isset($_SESSION['view_as_user_id']) && $_SESSION['role'] === 'admin';
$view_as_user_id   = $is_view_as_mode ? (int)$_SESSION['view_as_user_id']   : null;
$view_as_user_name = $is_view_as_mode ? ($_SESSION['view_as_user_name']  ?? '') : '';
// ─────────────────────────────────────────────────────────────────────────────

// Get current user information
$user_id   = $is_view_as_mode ? $view_as_user_id : getCurrentUserId();
$user_name = $is_view_as_mode ? $view_as_user_name : getCurrentUserName();
$user_role = getCurrentUserRole();

// Initialize language from session (set via Profile Settings)
$lang = normalize_member_lang($_SESSION['lang'] ?? 'en');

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

            $time_check = validateClassBookingAction($link, (int)$class_id, $booking_date, 'book', $lang);
            if (!$time_check['ok']) {
                echo json_encode(['success' => false, 'message' => $time_check['message']]);
                exit;
            }

            // --- Server-side validation ---
            // 1. Check if membership is valid
            $check_sql = "SELECT m.end_date, m.class_credits, m.membership_type FROM active_memberships m WHERE m.user_id = ?";
            $stmt_check = mysqli_prepare($link, $check_sql);
            mysqli_stmt_bind_param($stmt_check, "i", $user_id);
            mysqli_stmt_execute($stmt_check);
            $member_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
            mysqli_stmt_close($stmt_check);

            $is_valid = false;
            $affiliate_check_sql = "SELECT affiliate, role FROM users WHERE id = ? LIMIT 1";
            $stmt_affiliate = mysqli_prepare($link, $affiliate_check_sql);
            mysqli_stmt_bind_param($stmt_affiliate, "i", $user_id);
            mysqli_stmt_execute($stmt_affiliate);
            $affiliate_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_affiliate));
            mysqli_stmt_close($stmt_affiliate);
            $is_affiliate = is_affiliate_member(
                $affiliate_row['role'] ?? null,
                $affiliate_row['affiliate'] ?? 0
            );

            if ($is_affiliate) {
                $is_valid = true;
            } elseif ($member_info && strtotime($member_info['end_date']) >= strtotime(date('Y-m-d'))) {
                if (strpos($member_info['membership_type'], 'Class') !== false) { // It's a class pass
                    if ($member_info['class_credits'] > 0) $is_valid = true;
                } else { // It's an unlimited membership
                    $is_valid = true;
                }
            }

            if (!$is_valid) {
                echo json_encode(['success' => false, 'message' => 'Your membership is expired or you have no class credits.']);
                exit;
            }

            // 2. Check class capacity (including trial members)
            $capacity_sql = "SELECT c.capacity,
                                   (COALESCE(b.regular_bookings, 0) + COALESCE(tb.trial_bookings, 0)) as current_bookings
                            FROM classes c
                            LEFT JOIN (SELECT class_id, COUNT(*) as regular_bookings
                                      FROM bookings
                                      WHERE booking_date = ?
                                      GROUP BY class_id) b ON c.id = b.class_id
                            LEFT JOIN (SELECT class_id, COUNT(*) as trial_bookings
                                      FROM trial_bookings
                                      WHERE booking_date = ? AND status = 'scheduled'
                                      GROUP BY class_id) tb ON c.id = tb.class_id
                            WHERE c.id = ?";
            $stmt_cap = mysqli_prepare($link, $capacity_sql);
            mysqli_stmt_bind_param($stmt_cap, "ssi", $booking_date, $booking_date, $class_id);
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

                if (strpos($member_info['membership_type'], 'Class') !== false) {
                    $update_sql = "UPDATE active_memberships SET class_credits = class_credits - 1 WHERE user_id = ?";
                    $stmt_update = mysqli_prepare($link, $update_sql);
                    mysqli_stmt_bind_param($stmt_update, "i", $user_id);
                    mysqli_stmt_execute($stmt_update);
                    mysqli_stmt_close($stmt_update);
                }

                mysqli_commit($link);
                echo json_encode(['success' => true, 'message' => 'Class booked successfully!', 'booking_id' => mysqli_insert_id($link)]);
            } catch (Exception $e) {
                mysqli_rollback($link);
                echo json_encode(['success' => false, 'message' => 'Booking failed. Please try again.']);
            }
            exit;

        case 'cancel_booking':
            $booking_id = $_POST['booking_id'] ?? 0;

            // Verify the booking belongs to the current user and get membership info
            $verify_sql = "SELECT b.*, c.name as class_name, c.start_time, c.end_time, m.membership_type
                          FROM bookings b
                          JOIN classes c ON b.class_id = c.id
                          LEFT JOIN active_memberships m ON b.user_id = m.user_id AND m.end_date >= CURDATE()
                          WHERE b.id = ? AND b.user_id = ?";
            $stmt_verify = mysqli_prepare($link, $verify_sql);
            mysqli_stmt_bind_param($stmt_verify, "ii", $booking_id, $user_id);
            mysqli_stmt_execute($stmt_verify);
            $booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_verify));
            mysqli_stmt_close($stmt_verify);

            if (!$booking_info) {
                echo json_encode(['success' => false, 'message' => 'Booking not found or unauthorized.']);
                exit;
            }

            $time_check = validateClassBookingAction(
                $link,
                (int)$booking_info['class_id'],
                $booking_info['booking_date'],
                'cancel',
                $lang
            );
            if (!$time_check['ok']) {
                echo json_encode(['success' => false, 'message' => $time_check['message']]);
                exit;
            }

            // Use transaction to ensure both deletion and credit restoration happen together
            mysqli_begin_transaction($link);
            try {
                // Delete the booking
                $delete_sql = "DELETE FROM bookings WHERE id = ? AND user_id = ?";
                $stmt_delete = mysqli_prepare($link, $delete_sql);
                mysqli_stmt_bind_param($stmt_delete, "ii", $booking_id, $user_id);

                if (!mysqli_stmt_execute($stmt_delete)) {
                    throw new Exception('Failed to delete booking');
                }
                mysqli_stmt_close($stmt_delete);

                // Restore class credit if it's a class pass membership
                if ($booking_info['membership_type'] && strpos($booking_info['membership_type'], 'Class') !== false) {
                    $update_sql = "UPDATE active_memberships SET class_credits = class_credits + 1 WHERE user_id = ? AND end_date >= CURDATE()";
                    $stmt_update = mysqli_prepare($link, $update_sql);
                    mysqli_stmt_bind_param($stmt_update, "i", $user_id);
                    if (!mysqli_stmt_execute($stmt_update)) {
                        throw new Exception('Failed to restore class credit');
                    }
                    mysqli_stmt_close($stmt_update);
                }

                mysqli_commit($link);
                echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully.']);
            } catch (Exception $e) {
                mysqli_rollback($link);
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

            ensurePaymentAdminViewedColumn($link);

            $payment_method = $_POST['payment_method'] ?? '';
            $amount = $_POST['amount'] ?? 0;
            $last_five = $_POST['last_five'] ?? '';
            $plan_id = (int)($_POST['plan_id'] ?? 0);
            $membership_type = trim($_POST['membership_type'] ?? '');
            $start_date = trim($_POST['start_date'] ?? '');
            $end_date = trim($_POST['end_date'] ?? '');

            // Log payment attempt for debugging
            error_log("Payment submission attempt - User ID: $user_id, Method: $payment_method, Amount: $amount, Plan: $plan_id");

            if (empty($payment_method) || empty($amount) || $plan_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Please select a membership plan and fill in all required fields.']);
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

            if ($start_date === '' || $end_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
                echo json_encode(['success' => false, 'message' => 'Invalid membership dates. Please re-select your plan.']);
                exit;
            }

            $plan_check_sql = "SELECT plan_name, category, duration_days, price FROM membership_plans WHERE id = ? LIMIT 1";
            $stmt_plan_check = mysqli_prepare($link, $plan_check_sql);
            if (!$stmt_plan_check) {
                echo json_encode(['success' => false, 'message' => 'Could not validate membership plan.']);
                exit;
            }
            mysqli_stmt_bind_param($stmt_plan_check, 'i', $plan_id);
            mysqli_stmt_execute($stmt_plan_check);
            $plan_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_plan_check));
            mysqli_stmt_close($stmt_plan_check);
            if (!$plan_row) {
                echo json_encode(['success' => false, 'message' => 'Selected membership plan is not available.']);
                exit;
            }
            if ($membership_type === '') {
                $membership_type = $plan_row['plan_name'];
            }

            $note_parts = [];
            if ($payment_method === 'Bank Transfer') {
                $note_parts[] = 'Last 5 digits: ' . $last_five;
            }
            $note_parts[] = 'Payment from: ' . $start_date;
            $note_parts[] = 'Valid until: ' . $end_date;
            $note_parts[] = 'Plan ID: ' . $plan_id;
            $notes = implode(' | ', $note_parts);

            $duplicate_id = findDuplicateMemberPaymentSubmission(
                $link,
                $user_id,
                $payment_method,
                $amount,
                $membership_type,
                $end_date,
                $plan_id,
                15
            );
            if ($duplicate_id) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Your payment was already submitted and is awaiting review.',
                    'duplicate' => true,
                    'payment_id' => $duplicate_id,
                ]);
                exit;
            }

            $pending = getPendingMemberPaymentSubmission($link, $user_id);
            if ($pending) {
                echo json_encode([
                    'success' => false,
                    'message' => 'You already have a payment submission awaiting review. Please wait for staff to confirm it before submitting again.',
                ]);
                exit;
            }

            mysqli_begin_transaction($link);
            try {
                $has_confirmed_plan = paymentHistoryColumnExists($link, 'confirmed_membership_type');
                $has_confirmed_end = paymentHistoryColumnExists($link, 'confirmed_end_date');

                if ($has_confirmed_plan && $has_confirmed_end) {
                    $sql_insert = "INSERT INTO payment_history (user_id, payment_method, payment_amount, payment_date, payment_status, notes, confirmed_membership_type, confirmed_end_date) VALUES (?, ?, ?, NOW(), 'pending', ?, ?, ?)";
                    $stmt_insert = mysqli_prepare($link, $sql_insert);
                    if (!$stmt_insert) {
                        throw new Exception("Failed to prepare payment insert statement: " . mysqli_error($link));
                    }
                    if (!mysqli_stmt_bind_param($stmt_insert, "isdsss", $user_id, $payment_method, $amount, $notes, $membership_type, $end_date)) {
                        throw new Exception("Failed to bind payment parameters: " . mysqli_stmt_error($stmt_insert));
                    }
                } else {
                    $sql_insert = "INSERT INTO payment_history (user_id, payment_method, payment_amount, payment_date, payment_status, notes) VALUES (?, ?, ?, NOW(), 'pending', ?)";
                    $stmt_insert = mysqli_prepare($link, $sql_insert);
                    if (!$stmt_insert) {
                        throw new Exception("Failed to prepare payment insert statement: " . mysqli_error($link));
                    }
                    if (!mysqli_stmt_bind_param($stmt_insert, "isds", $user_id, $payment_method, $amount, $notes)) {
                        throw new Exception("Failed to bind payment parameters: " . mysqli_stmt_error($stmt_insert));
                    }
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

                notifyAdminsOfPaymentSubmission($link, $user_id, $payment_id, $payment_method, $amount, $notes);

                echo json_encode(['success' => true, 'message' => 'Payment submitted successfully! Your payment has been recorded and will be reviewed by our staff.']);

            } catch (Exception $e) {
                mysqli_rollback($link);

                // Log payment error
                error_log("Payment submission failed - User ID: $user_id, Error: " . $e->getMessage());

                echo json_encode(['success' => false, 'message' => 'Error submitting payment: ' . $e->getMessage()]);
            }
            exit;

        case 'dismiss_payment_confirmation':
            $payment_id = (int)($_POST['payment_id'] ?? 0);
            if ($payment_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
                exit;
            }
            if (!dismissPaymentConfirmationForMember($link, $user_id, $payment_id)) {
                echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
                exit;
            }
            echo json_encode(['success' => true]);
            exit;

        case 'dismiss_booking_notification':
            $notification_id = (int)($_POST['notification_id'] ?? 0);
            $understood = ($_POST['understood'] ?? '0') === '1';
            if ($notification_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
                exit;
            }
            if ($understood && !dismissBookingNotification($link, $user_id, $notification_id, true)) {
                echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
                exit;
            }
            if (!$understood) {
                $_SESSION['booking_notification_deferred'] = true;
            }
            echo json_encode(['success' => true]);
            exit;

        case 'dismiss_popup_announcement':
            $popup_id = (int)($_POST['popup_id'] ?? 0);
            $permanent = ($_POST['permanent'] ?? '0') === '1';
            $show_frequency = $_POST['show_frequency'] ?? 'once_per_login';
            if ($popup_id <= 0 || !dismissPopupAnnouncement($link, $user_id, $popup_id, $permanent)) {
                echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
                exit;
            }
            unset($_SESSION['show_member_popups']);
            echo json_encode(['success' => true]);
            exit;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            exit;
    }
}
// --- END AJAX HANDLER ---

// --- ROLE-BASED REDIRECTION & ACCESS CONTROL ---
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: " . app_path('/login.php'));
    exit;
}
$user_role = $_SESSION["role"];
if ($user_role === 'parent') {
    header("location: parents_dashboard.php");
    exit;
}
if (!in_array($user_role, ['admin', 'member', 'tainan', 'coach'])) {
    header("Location: " . app_path('/login.php'));
    exit;
}

$user_id = $is_view_as_mode ? $view_as_user_id : $_SESSION["id"];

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
ensureUserAccountColumns($link);
$belt_stripes_select = userAccountColumnExists($link, 'belt_stripes')
    ? 'COALESCE(u.belt_stripes, 0) AS belt_stripes'
    : '0 AS belt_stripes';
$training_start_select = userAccountColumnExists($link, 'training_start_date')
    ? 'u.training_start_date'
    : 'NULL AS training_start_date';
$member_details_sql = "SELECT u.belt_color, {$belt_stripes_select}, u.profile_picture_url, u.member_type, u.old_card, u.default_language, COALESCE(u.is_non_paying, 0) AS is_non_paying, u.created_at, {$training_start_select}, m.membership_type, m.start_date, m.end_date, m.class_credits FROM users u LEFT JOIN active_memberships m ON u.id = m.user_id WHERE u.id = ?";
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

if (!is_array($member_details)) {
    $member_details = [];
}

$is_non_paying_member = !empty($member_details['is_non_paying']);
$training_duration = memberTrainingDuration(memberTrainingStartYmd($member_details));

$member_default_lang = normalize_member_lang($member_details['default_language'] ?? 'en');
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = $member_default_lang;
}
$lang = normalize_member_lang($_SESSION['lang']);

$show_member_popups_on_login = !empty($_SESSION['show_member_popups']);
$hide_booking_notification = !empty($_SESSION['booking_notification_deferred']);

$active_booking_notification = null;
if (is_member_like_role($user_role) && !$is_view_as_mode) {
    $active_booking_notification = getActiveBookingNotificationForMember(
        $link,
        $user_id,
        $hide_booking_notification
    );
}

$active_payment_confirmation = null;
if (is_member_like_role($user_role) && !$is_view_as_mode) {
    $active_payment_confirmation = getActivePaymentConfirmationForMember($link, $user_id);
}

$active_member_popup = null;
if (!$active_booking_notification) {
    $active_member_popup = getActivePopupForMember(
        $link,
        $user_id,
        $user_role,
        $is_view_as_mode,
        $member_details,
        $show_member_popups_on_login
    );
}

if ($active_member_popup && $show_member_popups_on_login) {
    $_SESSION['show_member_popups'] = false;
}

// Determine the member's age group for class filtering using users.member_type
$member_age_group = 'adult'; // Default to 'adult'
if ($member_details && isset($member_details['member_type'])) {
    $mt = strtolower($member_details['member_type']);
    if ($mt === 'both') {
        $member_age_group = 'both';
    } elseif (stripos($mt, 'child') !== false) {
        $member_age_group = 'child';
    } elseif (stripos($mt, 'girls') !== false) {
        $member_age_group = 'girls';
    }
}

// LOGIC FOR MEMBER STATS
$is_class_pass_member = false;
$show_member_stats = false;
$classes_this_week = 0;
$classes_this_month = 0;
$classes_this_year = 0;

if ($member_details && isset($member_details['membership_type'])) {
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

// Unix timestamp of membership end date — used per-day to block booking after expiry
$membership_end_ts = isset($member_details['end_date']) ? strtotime($member_details['end_date']) : 0;

// Initialize upcoming dates for a fixed calendar week (Mon-Sun)
$upcoming_dates = [];
$start_of_week_dt = new DateTime('monday this week');
for ($i = 0; $i < 7; $i++) {
    $date = (clone $start_of_week_dt)->modify('+' . $i . ' days');
    $day_name = $date->format('l');
    $upcoming_dates[$day_name] = $date->format('Y-m-d');
}

// --- Fetch Class Schedule for Booking Section ---
$schedule_sql_base = "SELECT c.id AS class_id, c.name, c.name_zh, c.day_of_week, c.start_time, c.end_time, c.capacity, u.first_name AS coach_first_name, u.last_name AS coach_last_name, b_user.id AS user_booking_id, w_user.id AS user_waitlist_id,
                         (COALESCE(b.regular_bookings, 0) + COALESCE(tb.trial_bookings, 0)) AS total_bookings_count
                  FROM classes c
                  LEFT JOIN users u ON c.coach_id = u.id
                  LEFT JOIN bookings b_user ON c.id = b_user.class_id AND b_user.user_id = ? AND b_user.booking_date = ?
                  LEFT JOIN waitlist w_user ON c.id = w_user.class_id AND w_user.user_id = ? AND w_user.booking_date = ?
                  LEFT JOIN (SELECT class_id, COUNT(*) as regular_bookings
                            FROM bookings
                            WHERE booking_date = ?
                            GROUP BY class_id) b ON c.id = b.class_id
                  LEFT JOIN (SELECT class_id, COUNT(*) as trial_bookings
                            FROM trial_bookings
                            WHERE booking_date = ? AND status = 'scheduled'
                            GROUP BY class_id) tb ON c.id = tb.class_id
                  WHERE c.is_active = 1";

// 'both' members see all classes; others are filtered by their member type
if ($member_age_group === 'both') {
    $schedule_sql = $schedule_sql_base . " AND c.day_of_week = ? ORDER BY c.start_time";
} else {
    $schedule_sql = $schedule_sql_base . " AND (c.member_types IS NULL OR JSON_CONTAINS(c.member_types, JSON_QUOTE(?))) AND c.day_of_week = ? ORDER BY c.start_time";
}

$schedule = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => [], 'Sunday' => []];

$member_type_bind = strtolower($member_age_group);
foreach ($schedule as $day => &$classes_for_day) {
    $booking_date_for_day = $upcoming_dates[$day];
    if ($stmt_schedule = mysqli_prepare($link, $schedule_sql)) {
        if ($member_age_group === 'both') {
            mysqli_stmt_bind_param($stmt_schedule, "isissss", $user_id, $booking_date_for_day, $user_id, $booking_date_for_day, $booking_date_for_day, $booking_date_for_day, $day);
        } else {
            mysqli_stmt_bind_param($stmt_schedule, "isisssss", $user_id, $booking_date_for_day, $user_id, $booking_date_for_day, $booking_date_for_day, $booking_date_for_day, $member_type_bind, $day);
        }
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
    usort($billing_history, function ($a, $b) {
        return strcmp($b['end_date'] ?? '', $a['end_date'] ?? '');
    });
    $current_membership = $billing_history[0];
}

// --- Membership plans for payment modal (filtered by member type) ---
$payment_plan_category = in_array($member_age_group, ['child', 'both'], true) ? 'Child' : 'Adult';
$payment_membership_plans = [];
$plans_sql = "SELECT id, plan_name, plan_name_zh, category, duration_days, price, class_pass
              FROM membership_plans
              WHERE category = ?";
if ($payment_plan_category === 'Adult' && $member_age_group !== 'girls') {
    $plans_sql .= " AND plan_name NOT LIKE '%Girls%'";
}
$plans_sql .= " ORDER BY class_pass ASC, plan_name ASC, duration_days ASC";
if ($stmt_plans = mysqli_prepare($link, $plans_sql)) {
    mysqli_stmt_bind_param($stmt_plans, 's', $payment_plan_category);
    if (mysqli_stmt_execute($stmt_plans)) {
        $payment_membership_plans = mysqli_fetch_all(mysqli_stmt_get_result($stmt_plans), MYSQLI_ASSOC);
    }
    mysqli_stmt_close($stmt_plans);
}

// Payment period start: last membership end date, unless lapsed more than 3 weeks
$payment_from_date = date('Y-m-d');
$latest_membership_end = null;
$end_sql = "SELECT MAX(end_date) AS latest_end FROM active_memberships WHERE user_id = ?";
if ($stmt_end = mysqli_prepare($link, $end_sql)) {
    mysqli_stmt_bind_param($stmt_end, 'i', $user_id);
    if (mysqli_stmt_execute($stmt_end)) {
        $end_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_end));
        $latest_membership_end = $end_row['latest_end'] ?? null;
    }
    mysqli_stmt_close($stmt_end);
}
if (!empty($latest_membership_end)) {
    $today_ts = strtotime(date('Y-m-d'));
    $end_ts = strtotime($latest_membership_end);
    $days_since_end = (int) floor(($today_ts - $end_ts) / 86400);
    if ($days_since_end > 21) {
        $payment_from_date = date('Y-m-d');
    } else {
        $payment_from_date = $latest_membership_end;
    }
}

$payment_current_plan_id = null;
if ($current_membership && !empty($current_membership['membership_type'])) {
    $cur_duration = null;
    if (!empty($current_membership['start_date']) && !empty($current_membership['end_date'])) {
        $cur_duration = (int) round((strtotime($current_membership['end_date']) - strtotime($current_membership['start_date'])) / 86400);
    }
    foreach ($payment_membership_plans as $plan_row) {
        if ($plan_row['plan_name'] !== $current_membership['membership_type']) {
            continue;
        }
        if ($cur_duration === null || (int)$plan_row['duration_days'] === $cur_duration) {
            $payment_current_plan_id = (int)$plan_row['id'];
            if ($cur_duration !== null) {
                break;
            }
        }
    }
}

// --- Fetch All Upcoming Bookings ---
$upcoming_bookings = [];
$bookings_sql = "SELECT b.id AS booking_id, b.booking_date, c.id AS class_id, c.name, c.name_zh, c.start_time, c.end_time,
                        u.first_name AS coach_first_name, u.last_name AS coach_last_name,
                        DAYNAME(b.booking_date) AS day_name
                 FROM bookings b
                 JOIN classes c ON b.class_id = c.id
                 LEFT JOIN users u ON c.coach_id = u.id
                 WHERE b.user_id = ? AND b.booking_date >= CURDATE()
                 ORDER BY b.booking_date ASC, c.start_time ASC";
if ($stmt_bookings = mysqli_prepare($link, $bookings_sql)) {
    mysqli_stmt_bind_param($stmt_bookings, "i", $user_id);
    if (mysqli_stmt_execute($stmt_bookings)) {
        $result_bookings = mysqli_stmt_get_result($stmt_bookings);
        while ($row = mysqli_fetch_assoc($result_bookings)) {
            $row['coach_name'] = trim($row['coach_first_name'] . ' ' . $row['coach_last_name']);
            $upcoming_bookings[] = $row;
        }
    } else {
        error_log("SQL Error fetching upcoming bookings: " . mysqli_error($link));
    }
    mysqli_stmt_close($stmt_bookings);
} else {
    error_log("SQL Prepare Error fetching upcoming bookings: " . mysqli_error($link));
}

$days_zh = ['Monday' => '星期一', 'Tuesday' => '星期二', 'Wednesday' => '星期三', 'Thursday' => '星期四', 'Friday' => '星期五', 'Saturday' => '星期六', 'Sunday' => '星期日'];
$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

$this_week_classes = getThisWeekMemberClasses($link, $user_id);
$my_classes_data   = getMyClassesYearData(
    $link,
    $user_id,
    $member_details['member_type'] ?? 'adult'
);
$my_classes_stats  = $my_classes_data['stats'];
$my_classes_months = $my_classes_data['by_month'];

// Fetch last 28 days of per-day attendance for consistency heatmap
$heatmap_data = [];
if ($show_member_stats || $is_class_pass_member) {
    $heatmap_sql = "SELECT DATE(booking_date) as att_date FROM bookings WHERE user_id = ? AND booking_date >= DATE_SUB(CURDATE(), INTERVAL 27 DAY) AND attended = 1";
    if ($stmt_hm = mysqli_prepare($link, $heatmap_sql)) {
        mysqli_stmt_bind_param($stmt_hm, "i", $user_id);
        mysqli_stmt_execute($stmt_hm);
        $result_hm = mysqli_stmt_get_result($stmt_hm);
        while ($row_hm = mysqli_fetch_assoc($result_hm)) {
            $heatmap_data[$row_hm['att_date']] = true;
        }
        mysqli_stmt_close($stmt_hm);
    }
}

mysqli_close($link);

// ── Presentation helpers (new design) ────────────────────────────────────────
$beltRaw     = strtolower($member_details['belt_color'] ?? 'white');
$beltClass   = "belt-{$beltRaw}";
$beltStripes = max(0, min(4, (int)($member_details['belt_stripes'] ?? 0)));

function render_belt_stripe_dots($count, $beltClass, $size = 'md') {
    $count = max(0, min(4, (int)$count));
    $lineClass = $size === 'sm' ? 'w-0.5 h-3' : 'w-1 h-4';
    $label = $count === 1 ? '1 stripe' : $count . ' stripes';
    $html = '<span class="inline-flex items-end gap-1" aria-label="' . htmlspecialchars($label) . '">';
    for ($s = 1; $s <= 4; $s++) {
        if ($s <= $count) {
            $html .= '<span class="' . $lineClass . ' rounded-sm bg-white flex-shrink-0"></span>';
        } else {
            $html .= '<span class="' . $lineClass . ' rounded-sm bg-transparent border border-slate-600 flex-shrink-0"></span>';
        }
    }
    $html .= '</span>';
    return $html;
}

$hour_now = (int) date('G');
if ($hour_now < 12)      { $greet_en = 'Good morning,';   $greet_zh = '早安，'; }
elseif ($hour_now < 18)  { $greet_en = 'Good afternoon,'; $greet_zh = '午安，'; }
else                     { $greet_en = 'Good evening,';   $greet_zh = '晚安，'; }

$first_name_display = htmlspecialchars(explode(' ', trim($is_view_as_mode ? $view_as_user_name : ($_SESSION['full_name'] ?? '')))[0]);

// Max classes in a single month (for the My Classes month bars)
$mc_month_max = 1;
foreach ($my_classes_months as $mb) {
    $c = count($mb['classes']);
    if ($c > $mc_month_max) $mc_month_max = $c;
}
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard — Catch Academy</title>

    <?php
    // Cache-bust the compiled stylesheet on deploy without needing manual edits.
    $__catch_css   = __DIR__ . '/assets/dashboard-catch.css';
    $__catch_cssv  = is_readable($__catch_css) ? filemtime($__catch_css) : time();
    ?>
    <!-- Production Tailwind build (purged + minified) — replaces the runtime CDN compiler.
         Rebuild with:  npm --prefix tools/tailwind run build   (see tools/tailwind/) -->
    <link rel="stylesheet" href="assets/dashboard-catch.css?v=<?php echo $__catch_cssv; ?>">

    <!-- Font pipeline -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style"
          href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@400;500;600;700&family=Inter:wght@300..900&family=Noto+Sans+JP:wght@400;500;700&family=Noto+Sans+TC:wght@400;500;700&display=swap">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@400;500;600;700&family=Inter:wght@300..900&family=Noto+Sans+JP:wght@400;500;700&family=Noto+Sans+TC:wght@400;500;700&display=swap">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css" rel="stylesheet">
    <style>
        /* ════════════════════════════════════════════════════════════
           CATCH JIU-JITSU — “OBSIDIAN &amp; GOLD” DESIGN SYSTEM
           A private-members-club take on the training dashboard.
        ════════════════════════════════════════════════════════════ */
        :root {
            --bg:        #ECEBF3;
            --bg-grad:   linear-gradient(135deg, #F0EFF7 0%, #E4E2F0 100%);
            --surface:   rgba(255,255,255,0.50);
            --surface-hi:rgba(255,255,255,0.62);
            --ink:       #191725;
            --muted:     #6E698A;
            --faint:     #9994AF;
            --accent:    #4536C9;
            --accent2:   #F5A314;
            --gold:      #F5A314;
            --gold-soft: #FBC84E;
            --crimson:   #E8402A;
            --line:      rgba(255,255,255,0.72);
            --line-dark: rgba(25,23,37,0.10);
            --line-gold: rgba(245,163,20,0.35);
            --ease-lux:  cubic-bezier(0.22, 1, 0.36, 1);
            --shadow-sm: 0 8px 26px rgba(35,25,70,.10);
            --shadow-md: 0 12px 36px rgba(35,25,70,.13);
        }
        * { -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility; }
        ::selection { background: rgba(69,54,201,0.20); color: #191725; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Chakra Petch', 'Inter', 'Noto Sans JP', 'Noto Sans TC', 'PingFang TC', 'Microsoft JhengHei', sans-serif;
            background: var(--bg-grad); background-attachment: fixed;
            color: var(--ink);
            min-height: 100vh; overflow-x: hidden;
        }
        .font-display {
            font-family: 'Chakra Petch', 'Inter', ui-sans-serif, system-ui, sans-serif;
            font-weight: 700;
            letter-spacing: .01em;
            text-transform: uppercase;
            font-style: normal;
        }
        .dash-brand-logo {
            height: 2rem;
            width: 2rem;
            object-fit: contain;
            flex-shrink: 0;
        }

        /* ── Ambient backdrop: light Dojo HUD orbs ───────────────── */
        #ambient {
            position: fixed; inset: 0; z-index: -3; pointer-events: none;
            background:
                radial-gradient(560px 560px at 92% -8%,  rgba(69,54,201,0.12), transparent 65%),
                radial-gradient(440px 440px at -6% 30%,  rgba(245,163,20,0.10), transparent 60%),
                radial-gradient(520px 520px at 50% 110%, rgba(91,77,224,0.08), transparent 60%);
        }
        @keyframes orb-drift {
            0%, 100% { transform: translate3d(0,0,0) scale(1); }
            50%      { transform: translate3d(-3%, 2.5%, 0) scale(1.06); }
        }
        .glow-orb { position: fixed; border-radius: 50%; filter: blur(100px); z-index: -2; pointer-events: none; animation: orb-drift 22s var(--ease-lux) infinite; }
        #orb-crimson { top: -160px; right: -120px; width: 500px; height: 500px; background: rgba(69,54,201,0.14); }
        #orb-gold    { bottom: -180px; left: -140px; width: 560px; height: 560px; background: rgba(245,163,20,0.09); animation-delay: -11s; }

        /* ── Scroll reveal ─────────────────────────────────────────── */
        .reveal { opacity: 0; transform: translateY(20px); transition: opacity 0.8s var(--ease-lux), transform 0.8s var(--ease-lux); }
        .reveal.revealed { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
            .glow-orb { animation: none; }
        }

        /* ── Glass card (light Dojo HUD) ──────────────────────────── */
        .dash-card {
            position: relative;
            border-radius: 1rem;
            border: 1px solid var(--line);
            background: var(--surface);
            backdrop-filter: blur(22px) saturate(1.3);
            -webkit-backdrop-filter: blur(22px) saturate(1.3);
            box-shadow: var(--shadow-md), inset 0 1px 0 rgba(255,255,255,.95);
            transition: border-color 0.3s var(--ease-lux), box-shadow 0.3s var(--ease-lux), transform 0.3s var(--ease-lux);
            color: var(--ink);
        }
        .dash-card:hover { border-color: rgba(255,255,255,.9); transform: translateY(-1px); }

        .stat-card {
            position: relative; overflow: hidden;
            border-radius: .875rem; padding: 1.1rem 1.25rem;
            border: 1px solid var(--line);
            background: var(--surface);
            backdrop-filter: blur(20px) saturate(1.3);
            -webkit-backdrop-filter: blur(20px) saturate(1.3);
            box-shadow: var(--shadow-sm), inset 0 1px 0 rgba(255,255,255,.95);
            transition: transform 0.3s var(--ease-lux), border-color 0.3s var(--ease-lux);
            color: var(--ink);
        }
        .stat-card:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.9); }
        .stat-label {
            font-size: 0.6rem; font-weight: 600; letter-spacing: 0.18em; text-transform: uppercase;
            color: var(--muted); margin-bottom: 0.35rem;
        }
        .stat-number { font-variant-numeric: tabular-nums; color: var(--ink); }

        /* ── Section eyebrow (HUD style) ───────────────────────────── */
        .section-eyebrow {
            display: inline-flex; align-items: center; gap: 0.5rem;
            font-size: 0.6rem; font-weight: 600; letter-spacing: 0.24em; text-transform: uppercase;
            color: var(--muted);
        }
        .section-eyebrow::before { content: '//'; margin-right: .1rem; color: var(--accent); font-weight: 700; }

        /* ── Sidebar (frosted glass light) ─────────────────────────── */
        #sidebar {
            width: 240px;
            background: rgba(255,255,255,0.40);
            backdrop-filter: blur(22px) saturate(1.3);
            -webkit-backdrop-filter: blur(22px) saturate(1.3);
            border-right: 1px solid var(--line);
            transition: transform 0.4s var(--ease-lux);
            z-index: 30;
        }
        #sidebar.sidebar-collapsed { transform: translateX(-240px); }
        #main-wrapper { margin-left: 240px; transition: margin 0.4s var(--ease-lux); min-height: 100vh; }
        #main-wrapper.wrapper-expanded { margin-left: 0; }
        @media (max-width: 1023px) {
            #sidebar { transform: translateX(-240px); }
            #sidebar.sidebar-open { transform: translateX(0); }
            #main-wrapper { margin-left: 0 !important; }
        }
        #sidebar-overlay {
            position: fixed; inset: 0; background: rgba(25,23,37,0.40);
            z-index: 25; display: none; backdrop-filter: blur(4px);
        }
        #sidebar-overlay.active { display: block; }

        .nav-section-label {
            padding: 0 0.5rem; margin-bottom: 0.4rem;
            font-size: 0.58rem; font-weight: 600; letter-spacing: 0.22em; text-transform: uppercase;
            color: var(--faint);
        }
        .nav-item {
            position: relative;
            display: flex; align-items: center; gap: 0.75rem;
            padding: 0.6rem 0.75rem; border-radius: 0.65rem;
            color: var(--muted); font-size: 0.82rem; font-weight: 500;
            cursor: pointer; transition: all 0.22s var(--ease-lux);
            text-decoration: none; border: 1px solid transparent;
            width: 100%; text-align: left; background: transparent;
        }
        .nav-item svg { color: var(--faint); transition: color 0.22s; }
        .nav-item:hover { background: rgba(69,54,201,0.07); color: var(--ink); border-color: rgba(69,54,201,0.12); }
        .nav-item:hover svg { color: var(--accent); }
        .nav-item.active {
            background: #191725;
            color: #fff; border-color: transparent;
        }
        .nav-item.active svg { color: var(--gold); }
        .nav-item.active::before {
            content: ''; position: absolute; left: 0.5rem; top: 50%; transform: translateY(-50%);
            width: 6px; height: 6px; border-radius: 2px; background: var(--gold);
        }

        /* ── Belt swatches + spinning avatar ring ──────────────────── */
        .belt-white  { background: #f1f5f9; }
        .belt-blue   { background: #3b82f6; }
        .belt-purple { background: #a855f7; }
        .belt-brown  { background: #92400e; }
        .belt-black  { background: #1e293b; border: 1px solid #475569; }
        .belt-red    { background: #dc2626; }
        .belt-ring-white  { --belt-clr: #e2e8f0; }
        .belt-ring-blue   { --belt-clr: #3b82f6; }
        .belt-ring-purple { --belt-clr: #a855f7; }
        .belt-ring-brown  { --belt-clr: #92400e; }
        .belt-ring-black  { --belt-clr: #94a3b8; }
        .belt-ring-red    { --belt-clr: #dc2626; }
        @property --ring-angle { syntax: '<angle>'; initial-value: 0deg; inherits: false; }
        @keyframes ring-spin { to { --ring-angle: 360deg; } }
        .avatar-ring {
            position: relative; border-radius: 9999px; padding: 3px; flex-shrink: 0;
            background: conic-gradient(from var(--ring-angle),
                var(--belt-clr, #64748b) 0%, rgba(212,175,55,0.85) 22%,
                transparent 42%, var(--belt-clr, #64748b) 58%,
                rgba(212,175,55,0.7) 78%, transparent 92%, var(--belt-clr, #64748b) 100%);
            animation: ring-spin 9s linear infinite;
            box-shadow: 0 0 28px -6px color-mix(in srgb, var(--belt-clr, #64748b) 50%, transparent);
        }
        .avatar-ring > img { display: block; border-radius: 9999px; border: 3px solid rgba(255,255,255,0.8); }
        .belt-avatar {
            border: 3px solid var(--belt-clr, #64748b);
            box-shadow: 0 0 0 1px color-mix(in srgb, var(--belt-clr, #64748b) 30%, transparent),
                        0 4px 16px color-mix(in srgb, var(--belt-clr, #64748b) 20%, transparent);
        }

        /* ── Luxe buttons ──────────────────────────────────────────── */
        .btn-lux { position: relative; overflow: hidden; isolation: isolate; }
        .btn-lux::after {
            content: ''; position: absolute; top: 0; left: -160%; width: 55%; height: 100%; z-index: -1;
            background: linear-gradient(105deg, transparent, rgba(255,255,255,0.22), transparent);
            transform: skewX(-20deg); transition: left 0.7s var(--ease-lux);
        }
        .btn-lux:hover::after { left: 170%; }
        .btn-gold {
            background: var(--accent);
            color: #fff; font-weight: 700;
            box-shadow: 0 8px 24px -8px rgba(69,54,201,0.50);
        }
        .btn-crimson {
            background: var(--accent);
            color: #fff; font-weight: 700;
            box-shadow: 0 8px 24px -8px rgba(69,54,201,0.50);
        }
        .btn-ghost {
            background: rgba(255,255,255,0.50); color: var(--ink);
            border: 1px solid var(--line);
        }
        .btn-ghost:hover { border-color: rgba(255,255,255,.9); background: rgba(255,255,255,.65); }

        /* ── Timetable / schedule viewer ───────────────────────────── */
        .timetable-container::-webkit-scrollbar { width: 6px; height: 6px; }
        .timetable-container::-webkit-scrollbar-track { background: rgba(255,255,255,0.3); border-radius: 4px; }
        .timetable-container::-webkit-scrollbar-thumb { background: rgba(69,54,201,0.3); border-radius: 4px; }
        .schedule-luxe-shell {
            position: relative; border-radius: 1.25rem;
            border: 1px solid var(--line);
            background: var(--surface);
            backdrop-filter: blur(20px) saturate(1.3);
            -webkit-backdrop-filter: blur(20px) saturate(1.3);
            box-shadow: var(--shadow-md), inset 0 1px 0 rgba(255,255,255,.95);
            overflow: hidden;
        }
        .schedule-luxe-inner { position: relative; z-index: 1; padding: 1.35rem 1.35rem 1.6rem; }
        @media (min-width: 768px) { .schedule-luxe-inner { padding: 1.75rem 1.75rem 2rem; } }
        .schedule-col {
            border-radius: .875rem; overflow: hidden;
            border: 1px solid var(--line);
            background: var(--surface-hi);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            box-shadow: var(--shadow-sm);
            transition: border-color 0.25s var(--ease-lux);
        }
        .schedule-col:hover { border-color: rgba(255,255,255,.9); }
        .schedule-col-today {
            border-color: rgba(69,54,201,0.45);
            box-shadow: 0 0 0 1px rgba(69,54,201,0.12) inset, var(--shadow-sm);
        }
        .schedule-col-head {
            text-align: center; padding: 0.8rem 0.6rem;
            border-bottom: 1px solid var(--line-dark);
            background: rgba(255,255,255,.3);
        }
        .schedule-col-today .schedule-col-head {
            border-bottom-color: rgba(69,54,201,0.18);
            background: rgba(69,54,201,0.06);
        }
        .schedule-slot {
            border-radius: 0.75rem;
            border: 1px solid var(--line-dark);
            background: rgba(255,255,255,0.45);
            transition: border-color 0.22s var(--ease-lux), transform 0.22s var(--ease-lux);
        }
        .schedule-slot:hover { border-color: rgba(69,54,201,0.22); transform: translateY(-1px); }
        .schedule-slot-past { opacity: 0.5; }
        .schedule-slot-past:hover { transform: none; }
        .schedule-time-pill {
            display: inline-flex; align-items: center; gap: 0.35rem;
            font-size: 0.65rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase;
            color: var(--accent); padding: 0.18rem 0.5rem; border-radius: 9999px;
            border: 1px solid rgba(69,54,201,0.22); background: rgba(69,54,201,0.06);
        }
        .schedule-mobile-tabs-wrap { border-bottom: 1px solid var(--line-dark); margin-bottom: 1rem; padding-bottom: 0.25rem; }
        .day-tab { transition: all 0.22s var(--ease-lux); border-radius: 9999px; border: 1px solid transparent; color: var(--muted); }
        .day-tab.active-tab {
            color: #fff !important;
            border-color: var(--accent);
            background: #191725;
        }
        .day-tab:not(.active-tab):hover { color: var(--ink); border-color: var(--line-dark); background: rgba(255,255,255,.4); }

        /* ── Inbox ─────────────────────────────────────────────────── */
        .message-item { border-left: 3px solid transparent; transition: background 0.2s, border-color 0.2s; color: var(--ink); }
        .message-item:hover { background: rgba(255,255,255,0.35); }
        .message-item.unread { border-left-color: var(--accent); background: rgba(69,54,201,0.05); }
        #message-list::-webkit-scrollbar { width: 4px; }
        #message-list::-webkit-scrollbar-thumb { background: #2c2c4e; border-radius: 2px; }
        #message-viewer-content { display: flex; flex-direction: column; height: 100%; }

        /* ── Payment ───────────────────────────────────────────────── */
        .payment-btn-selected {
            background: var(--accent) !important;
            color: #fff !important; border-color: rgba(69,54,201,0.5) !important;
            box-shadow: 0 8px 24px -8px rgba(69,54,201,0.55);
        }
        .plan-option {
            position: relative;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-height: 4.25rem; padding: 0.55rem 0.35rem; border-radius: 0.85rem;
            border: 1px solid var(--line-dark); background: rgba(255,255,255,0.45);
            color: var(--muted); font-size: 0.72rem; font-weight: 600; line-height: 1.25;
            transition: border-color 0.18s, background 0.18s, box-shadow 0.18s, color 0.18s;
            cursor: pointer; text-align: center;
        }
        .plan-option:hover { border-color: rgba(69,54,201,0.35); background: rgba(69,54,201,0.06); color: var(--ink); }
        .plan-option.selected {
            border-color: rgba(69,54,201,0.55); background: rgba(69,54,201,0.10); color: var(--ink);
            box-shadow: 0 0 0 1px rgba(69,54,201,0.20), 0 8px 24px -12px rgba(69,54,201,0.35);
        }
        .plan-option .plan-price { margin-top: 0.15rem; font-size: 0.68rem; color: var(--accent); font-weight: 700; }
        .plan-popular-badge {
            position: absolute; top: -0.45rem; left: 50%; transform: translateX(-50%);
            padding: 0.12rem 0.45rem; border-radius: 999px; white-space: nowrap;
            font-size: 0.52rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
            background: var(--accent); color: #fff;
            border: 1px solid rgba(69,54,201,0.4); box-shadow: 0 4px 14px -6px rgba(69,54,201,0.55);
        }
        .plan-group-label {
            font-size: 0.62rem; font-weight: 700; letter-spacing: 0.18em; text-transform: uppercase;
            color: rgba(232,201,126,0.65); margin-bottom: 0.45rem;
        }
        .plan-pass-card {
            border: 1px solid rgba(255,255,255,0.1); border-radius: 0.95rem;
            background: rgba(255,255,255,0.025); padding: 0.85rem;
        }
        .plan-pass-card.selected { border-color: rgba(212,175,55,0.45); background: rgba(212,175,55,0.08); }
        #payment-modal .modal-panel { max-height: min(92vh, 860px); overflow: hidden; display: flex; flex-direction: column; }
        #payment-form { overflow-y: auto; flex: 1; min-height: 0; padding-right: 0.15rem; }

        /* ── Membership “metal card” (billing view) ────────────────── */
        .metal-card {
            position: relative; overflow: hidden; border-radius: 1.4rem;
            border: 1px solid rgba(212,175,55,0.28);
            background:
                radial-gradient(120% 160% at 12% -20%, rgba(212,175,55,0.16), transparent 45%),
                radial-gradient(110% 140% at 105% 120%, rgba(225,29,72,0.13), transparent 50%),
                linear-gradient(150deg, #15152b 0%, #0a0a16 55%, #11101f 100%);
            box-shadow: 0 1px 0 rgba(255,255,255,0.07) inset, 0 34px 80px -30px rgba(0,0,0,0.9);
        }
        .metal-card::before {
            content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0.55;
            background: repeating-linear-gradient(115deg, transparent 0 9px, rgba(255,255,255,0.012) 9px 10px);
        }
        .metal-card::after {
            content: ''; position: absolute; top: -60%; left: -30%; width: 55%; height: 240%; pointer-events: none;
            background: linear-gradient(105deg, transparent, rgba(255,255,255,0.07), transparent);
            transform: skewX(-18deg); animation: card-sheen 7s var(--ease-lux) infinite;
        }
        @keyframes card-sheen { 0%, 60%, 100% { left: -40%; } 25% { left: 120%; } }

        /* ── Tables ────────────────────────────────────────────────── */
        .lux-table th {
            text-align: left; padding: 0.6rem 0.85rem;
            font-size: 0.625rem; font-weight: 700; letter-spacing: 0.2em; text-transform: uppercase;
            color: var(--faint); border-bottom: 1px solid rgba(212,175,55,0.14);
        }
        .lux-table td { padding: 0.85rem; }
        .lux-table tbody tr { border-bottom: 1px solid rgba(255,255,255,0.045); transition: background 0.2s; }
        .lux-table tbody tr:hover { background: rgba(212,175,55,0.035); }
        @media (max-width: 767px) {
            #billing-table thead { display: none; }
            #billing-table tbody, #billing-table tr, #billing-table td { display: block; width: 100%; }
            #billing-table tr { margin-bottom: 1rem; border: 1px solid var(--line); border-radius: 0.9rem; padding: 1rem; background: rgba(255,255,255,0.018); }
            #billing-table td { display: flex; justify-content: space-between; padding: 0.45rem 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
            #billing-table td:last-child { border-bottom: none; }
            #billing-table td::before { content: attr(data-label); font-weight: 700; color: var(--faint); font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.12em; }
        }

        /* ── Modals ────────────────────────────────────────────────── */
        .modal-panel {
            position: relative; border-radius: 1.3rem;
            border: 1px solid rgba(212,175,55,0.18);
            background: linear-gradient(165deg, rgba(20,20,38,0.96) 0%, rgba(8,8,16,0.99) 70%);
            box-shadow: 0 1px 0 rgba(255,255,255,0.06) inset, 0 40px 90px rgba(0,0,0,0.85);
        }
        .modal-panel::before {
            content: ''; position: absolute; top: 0; left: 2rem; right: 2rem; height: 1px;
            background: linear-gradient(90deg, transparent, rgba(212,175,55,0.45), transparent);
        }
        @keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(12px); } to { opacity: 1; transform: scale(1) translateY(0); } }
        .modal-enter { animation: modalIn 0.32s var(--ease-lux) forwards; }

        /* ── Misc ──────────────────────────────────────────────────── */
        .post-content img { max-width: 100%; height: auto; margin: 16px 0; border-radius: 8px; }
        .prose img { max-width: 100%; height: auto; border-radius: 0.5rem; }
        .profile-pic-wrapper { position: relative; flex-shrink: 0; }
        .edit-pic-btn { position: absolute; bottom: 0; right: 0; }
        #qr-fullscreen-image { max-width: 90vw; max-height: 70vh; }
        #mobile-qr-container { transition: transform 0.2s; }
        #mobile-qr-container:hover { transform: scale(1.08); }
        input[type=number]::-webkit-inner-spin-button { -webkit-appearance: none; }
        .hairline-gold { height: 1px; background: linear-gradient(90deg, rgba(212,175,55,0.4), rgba(225,29,72,0.25), transparent); }
        .bank-transfer-details-card {
            border: 1px solid rgba(56,189,248,0.2);
            background: linear-gradient(180deg, rgba(15,23,42,0.6) 0%, rgba(10,15,30,0.92) 100%);
        }
        .month-bar { height: 4px; border-radius: 9999px; background: rgba(25,23,37,0.08); overflow: hidden; }
        .month-bar > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--accent), var(--gold)); }

        /* ════════════════════════════════════════════════════════════
           CATCH — PREMIUM UPGRADE LAYER
        ════════════════════════════════════════════════════════════ */

        /* ── Accessibility: a11y + universal focus ring ─────────────── */
        :focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
            border-radius: 6px;
        }
        .nav-item:focus-visible { outline-offset: -2px; }
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0;
        }

        /* ── #4 Staggered reveal cascade ──────────────────────────── */
        .reveal.stagger > * { opacity: 0; transform: translateY(16px); transition: opacity 0.7s var(--ease-lux), transform 0.7s var(--ease-lux); }
        .reveal.stagger.revealed > * { opacity: 1; transform: none; }
        .reveal.stagger.revealed > *:nth-child(1) { transition-delay: 0.04s; }
        .reveal.stagger.revealed > *:nth-child(2) { transition-delay: 0.10s; }
        .reveal.stagger.revealed > *:nth-child(3) { transition-delay: 0.16s; }
        .reveal.stagger.revealed > *:nth-child(4) { transition-delay: 0.22s; }
        .reveal.stagger.revealed > *:nth-child(5) { transition-delay: 0.28s; }

        .stat-number.counting { color: inherit; }

        /* ── Skeleton shimmer loaders ─────────────────────────────── */
        .skeleton {
            position: relative; overflow: hidden;
            background: rgba(69,54,201,0.06);
            border-radius: 0.6rem;
        }
        .skeleton::after {
            content: ''; position: absolute; inset: 0; transform: translateX(-100%);
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
            animation: skeleton-shimmer 1.35s var(--ease-lux) infinite;
        }
        @keyframes skeleton-shimmer { 100% { transform: translateX(100%); } }
        .skeleton-line { height: 0.7rem; border-radius: 9999px; }
        .skeleton-avatar { width: 2.25rem; height: 2.25rem; border-radius: 9999px; }
        .btn-loading { position: relative; color: transparent !important; pointer-events: none; }
        .btn-loading::after {
            content: ''; position: absolute; top: 50%; left: 50%;
            width: 1rem; height: 1rem; margin: -0.5rem 0 0 -0.5rem;
            border: 2px solid rgba(255,255,255,0.35); border-top-color: #fff;
            border-radius: 50%; animation: btn-spin 0.6s linear infinite;
        }
        @keyframes btn-spin { to { transform: rotate(360deg); } }

        /* ── #7 Toast system ──────────────────────────────────────── */
        #toast-region {
            position: fixed; z-index: 9999; top: 1rem; right: 1rem;
            display: flex; flex-direction: column; gap: 0.6rem;
            max-width: min(92vw, 22rem); pointer-events: none;
        }
        .toast {
            pointer-events: auto; position: relative; overflow: hidden;
            display: flex; align-items: flex-start; gap: 0.7rem;
            padding: 0.85rem 1rem; border-radius: 0.9rem;
            border: 1px solid var(--line);
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.9), 0 24px 60px -24px rgba(25,23,37,0.25);
            color: var(--ink); font-size: 0.85rem; line-height: 1.35;
            transform: translateX(120%); opacity: 0;
            transition: transform 0.45s var(--ease-lux), opacity 0.45s var(--ease-lux);
        }
        .toast.show { transform: translateX(0); opacity: 1; }
        .toast.hide { transform: translateX(120%); opacity: 0; }
        .toast-icon { flex-shrink: 0; width: 1.1rem; height: 1.1rem; margin-top: 0.05rem; }
        .toast-success .toast-icon { color: #4ade80; }
        .toast-error   .toast-icon { color: #fb7185; }
        .toast-info    .toast-icon { color: var(--gold-soft); }
        .toast::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px;
            background: linear-gradient(180deg, var(--gold), var(--crimson));
        }
        .toast-success::before { background: linear-gradient(180deg, #4ade80, #16a34a); }
        .toast-error::before   { background: linear-gradient(180deg, #fb7185, var(--crimson)); }
        .toast-bar {
            position: absolute; left: 0; bottom: 0; height: 2px; width: 100%;
            transform-origin: left; background: rgba(212,175,55,0.5);
            animation: toast-countdown var(--toast-life, 4s) linear forwards;
        }
        @keyframes toast-countdown { from { transform: scaleX(1); } to { transform: scaleX(0); } }

        /* ── Sticky header condense + scroll progress ─────────────── */
        #main-header { transition: padding 0.3s var(--ease-lux), background 0.3s var(--ease-lux), box-shadow 0.3s var(--ease-lux); }
        #main-header.condensed {
            padding-top: 0.5rem; padding-bottom: 0.5rem;
            background: rgba(240,239,247,0.92) !important;
            box-shadow: 0 10px 30px -20px rgba(25,23,37,0.12);
        }
        #scroll-progress {
            position: absolute; left: 0; right: 0; bottom: -1px; height: 2px;
            transform: scaleX(0); transform-origin: left;
            background: linear-gradient(90deg, var(--accent), var(--gold));
            will-change: transform;
        }

        /* ── HUD components ────────────────────────────────────────── */
        /* ── HUD TEXT / LAYOUT HELPERS ──────────────────────────────────── */
        .hud-eyebrow {
            font-family: 'Chakra Petch', sans-serif;
            font-size: .6rem;
            font-weight: 600;
            letter-spacing: .22em;
            text-transform: uppercase;
            color: var(--accent);
        }
        .hud-title {
            font-family: 'Chakra Petch', sans-serif;
            font-size: clamp(1.5rem, 4vw, 2.5rem);
            font-weight: 600;
            line-height: 1.05;
            color: var(--ink);
            letter-spacing: -.01em;
        }
        .hud-heatmap-cell {
            width: 28px;
            height: 28px;
            border-radius: 5px;
            flex-shrink: 0;
            transition: opacity .2s;
        }
        .hud-heatmap-cell:hover { opacity: .8; }

        .hud-card {
            position: relative;
            background: var(--surface);
            backdrop-filter: blur(26px) saturate(1.35);
            -webkit-backdrop-filter: blur(26px) saturate(1.35);
            border: 1px solid var(--line);
            box-shadow: var(--shadow-md), inset 0 1px 0 rgba(255,255,255,.95);
            border-radius: 1rem;
            padding: 1.5rem;
            color: var(--ink);
        }
        .hud-corners::before, .hud-corners::after {
            content: ''; position: absolute;
            width: 16px; height: 16px;
            border-color: var(--gold);
            border-style: solid;
        }
        .hud-corners::before { top: 10px; left: 10px; border-width: 2px 0 0 2px; }
        .hud-corners::after  { bottom: 10px; right: 10px; border-width: 0 2px 2px 0; }
        .hud-tr-corner { position: absolute; top: 10px; right: 10px; width: 16px; height: 16px; border-top: 2px solid var(--gold); border-right: 2px solid var(--gold); }
        .hud-bl-corner { position: absolute; bottom: 10px; left: 10px; width: 16px; height: 16px; border-bottom: 2px solid var(--gold); border-left: 2px solid var(--gold); }
        .hud-membership-card {
            border-radius: 1rem; padding: 1.5rem;
            background: linear-gradient(135deg, #4536C9, #2E2494);
            box-shadow: 0 16px 38px -12px rgba(69,54,201,0.55);
            position: relative; overflow: hidden; color: #fff;
        }
        .hud-membership-card::before {
            content: ''; position: absolute; inset: 10px;
            border: 1px solid rgba(245,163,20,0.35); border-radius: 0.625rem;
            pointer-events: none;
        }
        .belt-rank-bar {
            height: 48px; border-radius: 7px; position: relative;
            box-shadow: inset 0 3px 8px rgba(0,0,0,.18);
            display: flex; justify-content: flex-end; overflow: hidden;
        }
        .belt-rank-bar .rank-end {
            height: 48px; background: #141018;
            display: flex; align-items: center;
            justify-content: center; gap: 10px;
            padding: 0 14px;
        }
        .stripe-slot { width: 10px; height: 48px; }
        .stripe-earned { background: #fff; }
        .stripe-empty  { background: rgba(255,255,255,0.18); }
        @keyframes fill-bar { from { transform: scaleX(0); } to { transform: scaleX(1); } }
        .fill-bar-inner { transform-origin: left center; animation: fill-bar 1.15s var(--ease-lux) forwards; }

        /* ── #3 View Transitions API (cross-fade between views) ────── */
        #main-dashboard-content, #billing-view-section,
        #my-classes-view-section, #inbox-section { view-transition-name: dash-view; }
        @media (prefers-reduced-motion: no-preference) {
            ::view-transition-old(root),
            ::view-transition-new(root) { animation-duration: 0.32s; animation-timing-function: cubic-bezier(0.22,1,0.36,1); }
            ::view-transition-old(dash-view) { animation: vt-fade-out 0.24s var(--ease-lux) both; }
            ::view-transition-new(dash-view) { animation: vt-fade-in 0.32s var(--ease-lux) both; }
        }
        @keyframes vt-fade-out { to { opacity: 0; transform: translateY(-8px); } }
        @keyframes vt-fade-in  { from { opacity: 0; transform: translateY(10px); } }

        @media (prefers-reduced-motion: reduce) {
            .reveal.stagger > * { opacity: 1; transform: none; transition: none; }
            .toast { transition: opacity 0.2s linear; transform: none; }
            .toast.show { transform: none; }
            .skeleton::after, .toast-bar, #main-header { animation: none; transition: none; }
        }
    </style>
</head>
<body>

    <div id="ambient"></div>
    <div class="glow-orb" id="orb-crimson"></div>
    <div class="glow-orb" id="orb-gold"></div>

    <!-- #7 Toast region (non-blocking notifications) -->
    <div id="toast-region" role="region" aria-live="polite" aria-label="Notifications"></div>

    <?php if ($is_view_as_mode): ?>
    <!-- ================================================================
         VIEW AS BANNER
    ================================================================ -->
    <div id="view-as-banner" style="
        position: fixed; top: 0; left: 0; right: 0; z-index: 9999;
        background: linear-gradient(90deg, #4c1d95 0%, #5b21b6 50%, #4c1d95 100%);
        border-bottom: 1px solid rgba(167,139,250,0.35);
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 20px; height: 42px;
        box-shadow: 0 2px 16px rgba(124,58,237,0.35);
        font-family: 'Inter', sans-serif;
    ">
        <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:#ddd6fe;">
            <svg style="width:15px;height:15px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <span style="font-weight:500">Viewing as</span>
            <span style="font-weight:800; color:#fff"><?php echo htmlspecialchars($view_as_user_name); ?></span>
            <span style="color:rgba(196,181,253,0.5)">·</span>
            <span style="color:#c4b5fd; font-size:12px"><?php echo htmlspecialchars($_SESSION['view_as_user_email'] ?? ''); ?></span>
        </div>
        <a href="admin/view_as_handler.php?action=stop" style="
            display: inline-flex; align-items: center; gap: 6px;
            background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.18);
            color: #fff; font-size: 12px; font-weight: 700;
            padding: 5px 14px; border-radius: 8px; text-decoration: none;
            transition: background .15s;
            white-space: nowrap;
        " onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
            <svg style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Exit View As
        </a>
    </div>
    <style>
        body { padding-top: 42px !important; }
        #sidebar { top: 42px !important; height: calc(100% - 42px) !important; }
    </style>
    <?php endif; ?>

    <!-- ================================================================
         SIDEBAR
    ================================================================ -->
    <aside id="sidebar" class="fixed top-0 left-0 h-full flex flex-col">
        <!-- Brand -->
        <div class="flex items-center justify-between px-5 py-5 flex-shrink-0" style="border-bottom:1px solid var(--line);">
            <a href="#" class="flex items-center gap-3 group">
                <img src="small%20logo.png" alt="Catch Academy" class="dash-brand-logo" onerror="this.onerror=null;this.src='logo.png';">
                <div>
                    <div class="font-display text-lg font-semibold leading-none tracking-wide" style="color:var(--ink)">
                        <span class="lang" data-lang-en="Catch" data-lang-zh="Catch">Catch</span> <span style="color:var(--gold)" class="lang" data-lang-en="Academy" data-lang-zh="柔術學院">Academy</span>
                    </div>
                    <div class="text-[10px] uppercase tracking-[0.3em] mt-1.5 lang" style="color:var(--muted)" data-lang-en="Member Portal" data-lang-zh="會員專區">Member Portal</div>
                </div>
            </a>
            <button id="sidebar-toggle-btn" aria-label="Collapse sidebar" class="hidden lg:flex p-1.5 rounded-md transition" style="color:var(--muted)">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
            </button>
        </div>

        <!-- Profile mini-card -->
        <div class="px-4 py-4 flex-shrink-0" style="border-bottom:1px solid var(--line);">
            <div class="flex items-center gap-3">
                <div class="profile-pic-wrapper flex-shrink-0">
                    <div class="avatar-ring belt-ring-<?php echo $beltRaw; ?>">
                        <img id="profile-pic-display"
                             src="<?php echo !empty($member_details['profile_picture_url']) ? htmlspecialchars($member_details['profile_picture_url']) : 'https://placehold.co/44x44/4536C9/ffffff?text='.urlencode(strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1))); ?>"
                             alt="Profile" class="w-11 h-11 object-cover profile-pic-display">
                    </div>
                    <button id="edit-pic-btn" aria-label="Edit profile picture" class="edit-pic-btn w-5 h-5 bg-accent hover:bg-accent-dark rounded-full flex items-center justify-center shadow-lg transition">
                        <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </button>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-semibold truncate" style="color:var(--ink)"><?php echo htmlspecialchars($_SESSION["full_name"] ?? ''); ?></div>
                    <div class="flex items-center gap-1.5 mt-1">
                        <div class="w-3 h-3 rounded-full <?php echo $beltClass; ?> ring-1 ring-white/70 flex-shrink-0"></div>
                        <span class="text-[11px] uppercase tracking-widest" style="color:var(--muted)"><?php echo htmlspecialchars($member_details['belt_color'] ?? 'White'); ?><span style="color:var(--faint)" class="normal-case tracking-normal"> · </span><span class="lang" data-lang-en="Belt" data-lang-zh="帶">Belt</span></span>
                        <?php echo render_belt_stripe_dots($beltStripes, $beltClass, 'sm'); ?>
                    </div>
                </div>
            </div>
            <!-- Membership status pill -->
            <div class="mt-3 flex items-center gap-2">
                <?php
                $msClass = 'border-gray-300 text-gray-500';
                $msDot   = 'bg-gray-400';
                $msLabel = 'No Membership';
                if (!empty($member_details['end_date'])) {
                    $daysLeft = (int) floor((strtotime($member_details['end_date']) - time()) / 86400);
                    if ($daysLeft >= 0) {
                        $msLabel = $daysLeft <= 7 ? "Expires in {$daysLeft}d" : 'Active';
                        $msClass = $daysLeft <= 7 ? 'border-amber-400 text-amber-600' : 'border-green-400 text-green-700';
                        $msDot   = $daysLeft <= 7 ? 'bg-amber-400' : 'bg-green-500';
                    } else {
                        $msLabel = 'Expired'; $msClass = 'border-red-400 text-red-600'; $msDot = 'bg-red-500';
                    }
                }
                ?>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border <?php echo $msClass; ?> text-xs font-medium">
                    <div class="w-1.5 h-1.5 rounded-full <?php echo $msDot; ?> animate-pulse"></div>
                    <?php echo $msLabel; ?>
                </div>
                <?php if (!empty($member_details['old_card'])): ?>
                <button id="qr-sidebar-container" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-xs font-medium transition" style="border-color:var(--line-dark);color:var(--muted)" title="Check-in QR">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    <span class="lang" data-lang-en="QR" data-lang-zh="QR">QR</span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
            <!-- Training -->
            <div>
                <p class="nav-section-label lang" data-lang-en="Training" data-lang-zh="訓練">Training</p>
                <div class="space-y-0.5">
                    <a href="training_log.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        <span class="lang" data-lang-en="Training Log" data-lang-zh="訓練日誌">Training Log</span>
                    </a>
                    <a href="upcoming_competitions.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                        <span class="lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</span>
                    </a>
                </div>
            </div>

            <!-- Account -->
            <div>
                <p class="nav-section-label lang" data-lang-en="Account" data-lang-zh="帳戶">Account</p>
                <div class="space-y-0.5">
                    <button id="view-billing-btn-desktop" data-view="billing" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span class="lang" data-lang-en="Billing" data-lang-zh="帳務">Billing</span>
                    </button>
                    <button id="view-my-classes-btn-desktop" data-view="myclasses" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="lang" data-lang-en="My Classes" data-lang-zh="我的課程">My Classes</span>
                    </button>
                    <button id="inbox-btn" data-view="inbox" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span class="lang" data-lang-en="Inbox" data-lang-zh="收件匣">Inbox</span>
                        <?php if ($unread_count > 0): ?>
                        <span id="unread-badge" class="ml-auto flex h-5 w-5 items-center justify-center rounded-full bg-accent text-white text-xs font-bold leading-none shadow-[0_0_14px_rgba(225,29,72,0.6)]"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </button>
                    <a href="user_settings.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="lang" data-lang-en="Settings" data-lang-zh="設定">Settings</span>
                    </a>
                </div>
            </div>

            <!-- Community -->
            <div>
                <p class="nav-section-label lang" data-lang-en="Community" data-lang-zh="社群">Community</p>
                <div class="space-y-0.5">
                    <a href="training_gear.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <span class="lang" data-lang-en="Catch Gear" data-lang-zh="Catch Gear" data-lang-ja="Catch Gear">Catch Gear</span>
                    </a>
                    <a href="pre-order.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="lang" data-lang-en="Pre-order" data-lang-zh="預購" data-lang-ja="予約">Pre-order</span>
                    </a>
                    <a href="technique_of_the_week.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</span>
                    </a>
                    <a href="blog.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</span>
                    </a>
                    <a href="news.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                        <span class="lang" data-lang-en="News" data-lang-zh="最新消息">News</span>
                    </a>
                    <a href="events.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="lang" data-lang-en="Events" data-lang-zh="活動">Events</span>
                    </a>
                    <a href="competitors.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                        <span class="lang" data-lang-en="Competitors" data-lang-zh="選手">Competitors</span>
                    </a>
                    <a href="refer-a-friend.php" class="nav-item">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span class="lang" data-lang-en="Refer a Friend" data-lang-zh="推薦朋友">Refer a Friend</span>
                    </a>
                </div>
            </div>
        </nav>

        <!-- Bottom: lang switcher + logout -->
        <div class="px-3 py-3 space-y-1 flex-shrink-0" style="border-top:1px solid var(--line);">
            <!-- Language switcher -->
            <div class="flex items-center gap-1 px-2 py-2 text-xs" style="color:var(--muted)">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/></svg>
                <button id="lang-en-desktop" class="font-bold text-accent px-1 transition">EN</button>
                <span style="color:var(--line-dark)">|</span>
                <button id="lang-zh-desktop" class="font-normal px-1 transition" style="color:var(--muted)">中文</button>
            </div>
            <?php if (isset($_SESSION["role"]) && $_SESSION["role"] === 'admin'): ?>
            <a href="admin/admin_dashboard.php" class="nav-item" style="color:var(--gold)">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span class="lang" data-lang-en="Admin Dashboard" data-lang-zh="管理員儀表板">Admin Dashboard</span>
            </a>
            <?php endif; ?>
            <a href="logout.php" class="nav-item" style="color:var(--muted)">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span class="lang" data-lang-en="Logout" data-lang-zh="登出">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Sidebar overlay (mobile) -->
    <div id="sidebar-overlay" onclick="closeSidebar()"></div>

    <!-- ================================================================
         MAIN WRAPPER
    ================================================================ -->
    <div id="main-wrapper">

        <!-- TOP BAR -->
        <header id="main-header" class="sticky top-0 z-20 flex items-center justify-between px-4 sm:px-6 py-3" style="background:rgba(240,239,247,0.82);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border-bottom:1px solid var(--line-dark);">
            <div id="scroll-progress" aria-hidden="true"></div>
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" aria-label="Toggle navigation menu" class="p-2 rounded-lg hover:bg-white/50 transition" style="color:var(--muted)">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1 id="page-title" class="text-sm font-semibold tracking-wide lang" style="color:var(--ink)" data-lang-en="Dashboard" data-lang-zh="儀表板">Dashboard</h1>
                    <p class="text-[11px] tracking-wide" style="color:var(--muted)"><?php echo date('l, F j'); ?></p>
                </div>
            </div>
            <div class="hidden sm:flex items-center gap-2 text-[10px] uppercase tracking-[0.28em]" style="color:var(--faint)">
                <span class="hairline-gold w-8 inline-block"></span>
                <span class="lang" data-lang-en="Catch Academy" data-lang-zh="Catch 柔術學院">Catch Academy</span>
            </div>
        </header>

        <!-- CONTENT AREA -->
        <main class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">

            <!-- Flash message -->
            <?php if (isset($_GET['message']) && $_GET['message'] === 'competition_access_available'): ?>
            <div class="mb-6 dash-card p-4 border-l-4 border-blue-500 flex items-start gap-3">
                <svg class="h-5 w-5 text-blue-400 flex-shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                <div>
                    <p class="text-sm font-semibold lang" style="color:#2563eb" data-lang-en="Competition Access Available" data-lang-zh="比賽功能開放">Competition Access Available</p>
                    <p class="text-xs mt-0.5" style="color:var(--muted)"><span class="lang" data-lang-en="Use the " data-lang-zh="請使用">Use the </span><a href="upcoming_competitions.php" class="underline lang" style="color:#2563eb" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a><span class="lang" data-lang-en=" tab in the navigation." data-lang-zh="頁面。"> tab in the navigation.</span></p>
                </div>
            </div>
            <?php endif; ?>

            <?php require __DIR__ . '/includes/payment_confirmation_banner.php'; ?>

            <!-- ============================================================
                 VIEW: MAIN DASHBOARD
            ============================================================ -->
            <div id="main-dashboard-content">

                <?php if (!$is_membership_valid): ?>
                <div class="mb-5 rounded-xl overflow-hidden" style="background:#E8402A;">
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-start sm:items-center gap-3">
                            <svg class="w-5 h-5 text-white flex-shrink-0 mt-0.5 sm:mt-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                            <p class="text-sm font-semibold text-white lang" data-lang-en="Your membership is inactive. Renew to continue booking classes." data-lang-zh="您的會員資格已失效。請續訂以繼續預約課程。">Your membership is inactive. Renew to continue booking classes.</p>
                        </div>
                        <button type="button" onclick="switchView('billing')" class="flex-shrink-0 px-4 py-2 rounded-lg bg-white font-bold text-xs transition lang" style="color:#E8402A" data-lang-en="Pay Now" data-lang-zh="立即付款">Pay Now</button>
                    </div>
                </div>
                <?php endif; ?>

                <?php require __DIR__ . '/includes/membership_status_bar.php'; ?>

                <!-- ── GREETING HEADER ── -->
                <div class="flex items-start justify-between gap-4 mb-6 reveal">
                    <div>
                        <div class="hud-eyebrow lang" data-lang-en="// Member Dashboard" data-lang-zh="// 會員儀表板">// Member Dashboard</div>
                        <h2 class="hud-title mt-1">
                            <span class="lang" data-lang-en="<?php echo $greet_en; ?>" data-lang-zh="<?php echo $greet_zh; ?>"><?php echo $greet_en; ?></span>
                            <span style="color:var(--accent)"> <?php echo $first_name_display; ?></span>
                        </h2>
                    </div>
                    <!-- Profile + belt badge (desktop) -->
                    <div class="hidden sm:flex items-center gap-3 flex-shrink-0">
                        <?php
                        $beltLabel = ucfirst($member_details['belt_color'] ?? 'White') . ' · ' . $beltStripes . ' stripe' . ($beltStripes !== 1 ? 's' : '');
                        $beltBgMap = ['white'=>'#e2e8f0','blue'=>'#2563eb','purple'=>'#9333ea','brown'=>'#92400e','black'=>'#1e293b','red'=>'#dc2626'];
                        $beltBg = $beltBgMap[$beltRaw] ?? '#e2e8f0';
                        ?>
                        <div class="flex items-center gap-2 px-3 py-2 rounded-full" style="background:var(--surface);border:1px solid var(--line);">
                            <span style="display:inline-block;width:28px;height:14px;border-radius:3px;background:<?php echo $beltBg; ?>;border-right:8px solid #141018;"></span>
                            <span class="text-xs font-semibold" style="color:var(--ink)"><?php echo htmlspecialchars($beltLabel); ?></span>
                        </div>
                        <div class="avatar-ring belt-ring-<?php echo $beltRaw; ?>">
                            <img src="<?php echo !empty($member_details['profile_picture_url']) ? htmlspecialchars($member_details['profile_picture_url']) : 'https://placehold.co/44x44/4536C9/ffffff?text='.urlencode(strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1))); ?>"
                                 alt="Profile" class="w-11 h-11 object-cover">
                        </div>
                    </div>
                </div>

                <!-- ── 2-COLUMN MAIN GRID ── -->
                <div class="grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-5 mb-10">

                    <!-- LEFT COLUMN -->
                    <div class="flex flex-col gap-5">

                        <!-- BELT PROGRESSION CARD -->
                        <div class="hud-card hud-corners reveal">
                            <div class="hud-tr-corner"></div>
                            <div class="hud-bl-corner"></div>
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="hud-eyebrow lang" data-lang-en="// Belt Progression" data-lang-zh="// 腰帶進度">// Belt Progression</div>
                                    <div class="font-display text-2xl mt-1 capitalize"><?php echo htmlspecialchars($member_details['belt_color'] ?? 'White'); ?> Belt</div>
                                </div>
                                <?php if ($beltStripes < 4): ?>
                                <div style="text-align:right">
                                    <div class="font-display text-2xl" style="color:var(--accent)"><?php echo ($beltStripes * 25); ?>%</div>
                                    <div class="text-xs mt-0.5" style="color:var(--muted)">to <?php echo ['1st','2nd','3rd','4th'][$beltStripes] ?? 'next'; ?> stripe</div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Belt bar -->
                            <?php
                            $beltColors = ['white'=>'linear-gradient(#f1f5f9,#cbd5e1)','blue'=>'linear-gradient(#2C79E0,#1B57B8)','purple'=>'linear-gradient(#9333ea,#7e22ce)','brown'=>'linear-gradient(#92400e,#78350f)','black'=>'linear-gradient(#334155,#1e293b)','red'=>'linear-gradient(#dc2626,#b91c1c)'];
                            $beltGradient = $beltColors[$beltRaw] ?? $beltColors['white'];
                            ?>
                            <div class="mt-5 belt-rank-bar" style="background:<?php echo $beltGradient; ?>">
                                <div class="rank-end" style="width:<?php echo (4 * 14 + 4 * 10 + 32); ?>px;">
                                    <?php for ($s = 1; $s <= 4; $s++): ?>
                                    <div class="stripe-slot <?php echo $s <= $beltStripes ? 'stripe-earned' : 'stripe-empty'; ?>"></div>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <!-- Progress bar toward next stripe -->
                            <div class="flex items-center gap-3 mt-4">
                                <div style="flex:1;height:8px;border-radius:99px;background:rgba(25,23,37,.10);overflow:hidden;">
                                    <div class="fill-bar-inner" style="width:<?php echo min(100, $beltStripes * 25); ?>%;height:100%;border-radius:99px;background:linear-gradient(90deg,#4536C9,#F5A314);"></div>
                                </div>
                                <div class="text-xs font-semibold" style="color:var(--muted)">
                                    <?php echo $beltStripes; ?>/4 <span class="lang" data-lang-en="stripes" data-lang-zh="條紋">stripes</span>
                                </div>
                            </div>
                        </div>

                        <!-- STAT CARDS ROW -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 reveal stagger">
                            <div class="stat-card col-span-2">
                                <div class="stat-label lang" data-lang-en="Training duration" data-lang-zh="訓練時間">Training duration</div>
                                <?php if ($training_duration): ?>
                                <div class="font-display text-2xl mt-1 lang" style="color:var(--ink)" data-lang-en="<?php echo htmlspecialchars($training_duration['label_en']); ?>" data-lang-zh="<?php echo htmlspecialchars($training_duration['label_zh']); ?>"><?php echo htmlspecialchars($training_duration['label_en']); ?></div>
                                <div class="text-xs mt-1 lang" style="color:var(--muted)" data-lang-en="<?php echo htmlspecialchars('Member since ' . $training_duration['since_en']); ?>" data-lang-zh="<?php echo htmlspecialchars('加入於 ' . $training_duration['since_zh']); ?>">Member since <?php echo htmlspecialchars($training_duration['since_en']); ?></div>
                                <?php else: ?>
                                <div class="font-display text-2xl mt-1" style="color:var(--faint)">—</div>
                                <?php endif; ?>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label lang" data-lang-en="This Week" data-lang-zh="本週">This Week</div>
                                <div class="stat-number count-up font-display text-3xl mt-1" style="color:var(--ink)" data-count="<?php echo (int)$classes_this_week; ?>"><?php echo (int)$classes_this_week; ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label lang" data-lang-en="Last 30 Days" data-lang-zh="過去30天">Last 30 Days</div>
                                <div class="stat-number count-up font-display text-3xl mt-1" style="color:var(--ink)" data-count="<?php echo (int)$classes_this_month; ?>"><?php echo (int)$classes_this_month; ?></div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-label lang" data-lang-en="This Year" data-lang-zh="今年">This Year</div>
                                <div class="stat-number count-up font-display text-3xl mt-1" style="color:var(--ink)" data-count="<?php echo (int)$classes_this_year; ?>"><?php echo (int)$classes_this_year; ?></div>
                            </div>
                            <?php if ($is_class_pass_member): ?>
                            <div class="stat-card" style="background:#191725;">
                                <div class="stat-label" style="color:rgba(255,255,255,.55)" lang data-lang-en="Credits Left" data-lang-zh="剩餘課程">Credits Left</div>
                                <div class="stat-number count-up font-display text-3xl mt-1" style="color:var(--gold)" data-count="<?php echo (int)($member_details['class_credits'] ?? 0); ?>"><?php echo (int)($member_details['class_credits'] ?? 0); ?></div>
                            </div>
                            <?php else: ?>
                            <div class="stat-card">
                                <div class="stat-label lang" data-lang-en="Belt" data-lang-zh="腰帶">Belt</div>
                                <div class="font-display text-lg mt-1 capitalize" style="color:var(--ink)"><?php echo htmlspecialchars($member_details['belt_color'] ?? 'White'); ?></div>
                                <div class="flex gap-1 mt-2">
                                    <?php for ($s = 1; $s <= 4; $s++): ?>
                                    <div style="width:6px;height:14px;border-radius:2px;background:<?php echo $s <= $beltStripes ? '#191725' : 'rgba(25,23,37,.15)'; ?>"></div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- CONSISTENCY HEATMAP -->
                        <?php if ($show_member_stats || $is_class_pass_member): ?>
                        <?php
                        // Build 4-week grid (Mon-Sun x 4 rows)
                        $today_dt = new DateTime();
                        $today_dt->setTime(0,0,0);
                        $weekday = (int)$today_dt->format('N'); // 1=Mon, 7=Sun
                        $this_monday = (clone $today_dt)->modify('-' . ($weekday-1) . ' days');
                        $grid_start = (clone $this_monday)->modify('-3 weeks');
                        $days_zh = ['M','T','W','T','F','S','S'];
                        $days_en = ['M','T','W','T','F','S','S'];
                        ?>
                        <div class="hud-card reveal">
                            <div class="flex justify-between items-baseline mb-4">
                                <div class="hud-eyebrow lang" data-lang-en="// Consistency" data-lang-zh="// 訓練穩定性">// Consistency</div>
                                <div class="font-display text-lg" style="color:var(--ink)">
                                    <span class="count-up" data-count="<?php echo (int)$classes_this_month; ?>"><?php echo (int)$classes_this_month; ?></span>
                                    <span class="text-xs ml-1" style="color:var(--accent); font-size:.7rem">LAST 30D</span>
                                </div>
                            </div>
                            <!-- 4-week grid -->
                            <div style="display:flex;flex-direction:column;gap:6px;">
                                <?php for ($week = 0; $week < 4; $week++): ?>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <span style="width:28px;font-size:.6rem;font-weight:600;letter-spacing:.06em;color:var(--faint)">W<?php echo $week+1; ?></span>
                                    <?php for ($d = 0; $d < 7; $d++):
                                        $cell_dt = (clone $grid_start)->modify('+' . ($week*7 + $d) . ' days');
                                        $cell_str = $cell_dt->format('Y-m-d');
                                        $is_future = $cell_dt > $today_dt;
                                        $has_class = isset($heatmap_data[$cell_str]);
                                        $is_today_cell = $cell_str === $today_dt->format('Y-m-d');
                                        if ($is_future) {
                                            $bg = 'rgba(25,23,37,.06)';
                                        } elseif ($has_class && $is_today_cell) {
                                            $bg = '#F5A314';
                                        } elseif ($has_class) {
                                            $bg = '#4536C9';
                                        } else {
                                            $bg = 'rgba(69,54,201,.12)';
                                        }
                                    ?>
                                    <div class="hud-heatmap-cell" style="background:<?php echo $bg; ?>;" title="<?php echo $cell_str; ?>"></div>
                                    <?php endfor; ?>
                                </div>
                                <?php endfor; ?>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-top:12px;font-size:.58rem;font-weight:600;letter-spacing:.08em;color:var(--faint)">
                                <span>
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#4536C9;vertical-align:middle;margin-right:4px;"></span> Attended
                                </span>
                                <span>
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#F5A314;vertical-align:middle;margin-right:4px;"></span> Today
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div><!-- /LEFT COLUMN -->

                    <!-- RIGHT COLUMN -->
                    <div class="flex flex-col gap-5">

                        <!-- UP NEXT (upcoming classes this week) -->
                        <div class="hud-card reveal" style="flex:1;">
                            <div class="flex justify-between items-center mb-4">
                                <div class="hud-eyebrow lang" data-lang-en="// Up Next" data-lang-zh="// 即將上課">// Up Next</div>
                                <a href="#booking-section" onclick="document.getElementById('booking-section').scrollIntoView({behavior:'smooth'});return false;" class="text-xs font-semibold" style="color:var(--accent)">View all</a>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:10px;">
                                <?php
                                $upcoming_shown = 0;
                                $today_str = date('Y-m-d');
                                foreach ($upcoming_dates as $day_name => $day_date):
                                    if ($day_date < $today_str) continue;
                                    if (!isset($schedule[$day_name])) continue;
                                    foreach ($schedule[$day_name] as $uc):
                                        if ($upcoming_shown >= 4) break 2;
                                        $uc_time = strtotime($day_date . ' ' . $uc['end_time']);
                                        if ($uc_time < time()) continue;
                                        $is_booked_uc = !empty($uc['user_booking_id']);
                                        $is_full_uc = $uc['total_bookings_count'] >= $uc['capacity'];
                                        $upcoming_shown++;
                                        $card_bg = $is_booked_uc ? '#191725' : 'rgba(255,255,255,.62)';
                                        $text_clr = $is_booked_uc ? '#fff' : 'var(--ink)';
                                        $sub_clr  = $is_booked_uc ? 'rgba(255,255,255,.6)' : 'var(--muted)';
                                ?>
                                <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:11px;background:<?php echo $card_bg; ?>;">
                                    <div style="text-align:center;min-width:32px;flex-shrink:0;">
                                        <div class="font-display text-lg" style="color:<?php echo $text_clr; ?>"><?php echo date('j', strtotime($day_date)); ?></div>
                                        <div style="font-size:.6rem;font-weight:600;letter-spacing:.1em;color:<?php echo $is_booked_uc ? 'var(--gold)' : 'var(--muted)'; ?>"><?php echo strtoupper(substr($day_name,0,3)); ?></div>
                                    </div>
                                    <div style="flex:1;min-width:0;">
                                        <div class="font-display text-sm truncate" style="color:<?php echo $text_clr; ?>"><?php echo htmlspecialchars($uc['name']); ?></div>
                                        <div style="font-size:.7rem;color:<?php echo $sub_clr; ?>;margin-top:2px;"><?php echo date('g:i A', strtotime($uc['start_time'])); ?><?php if (!empty($uc['coach_name'])) echo ' · ' . htmlspecialchars($uc['coach_name']); ?></div>
                                    </div>
                                    <?php if ($is_booked_uc): ?>
                                    <span style="font-size:.6rem;font-weight:600;letter-spacing:.1em;color:var(--gold)">BOOKED</span>
                                    <?php elseif ($is_membership_valid && !$is_full_uc): ?>
                                    <button class="book-btn btn-lux" style="border:none;background:var(--accent);color:#fff;font:700 .65rem/1 'Chakra Petch',sans-serif;padding:8px 12px;border-radius:8px;cursor:pointer;letter-spacing:.06em;text-transform:uppercase;" data-class-id="<?php echo $uc['class_id']; ?>" data-booking-date="<?php echo $day_date; ?>"><span class="lang" data-lang-en="BOOK" data-lang-zh="預約">BOOK</span></button>
                                    <?php elseif ($is_full_uc): ?>
                                    <span style="font-size:.6rem;font-weight:600;letter-spacing:.08em;color:var(--faint)">FULL</span>
                                    <?php else: ?>
                                    <button onclick="switchView('billing')" style="border:none;background:rgba(245,163,20,.15);color:var(--gold);font:700 .65rem/1 'Chakra Petch',sans-serif;padding:8px 12px;border-radius:8px;cursor:pointer;letter-spacing:.06em;text-transform:uppercase;">RENEW</button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; endforeach; ?>
                                <?php if ($upcoming_shown === 0): ?>
                                <div style="text-align:center;padding:2rem;color:var(--muted);font-size:.82rem;">
                                    <div class="font-display text-lg mb-1" style="color:var(--faint)">No upcoming classes</div>
                                    <div class="text-xs">Check the full timetable below</div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- MEMBERSHIP CARD -->
                        <div class="hud-membership-card reveal">
                            <div style="font-size:.58rem;font-weight:600;letter-spacing:.24em;text-transform:uppercase;color:rgba(255,255,255,.7)">// Membership</div>
                            <?php
                            $ms_type = $member_details['membership_type'] ?? 'N/A';
                            $ms_end  = $member_details['end_date'] ?? null;
                            $ms_valid = $is_membership_valid;
                            $ms_days_left = $ms_end ? max(0, (int)floor((strtotime($ms_end) - time()) / 86400)) : 0;
                            $ms_status = $ms_valid ? 'Active' : 'Inactive';
                            ?>
                            <div class="font-display text-xl mt-2" style="color:#fff"><?php echo htmlspecialchars($ms_type); ?> · <?php echo $ms_status; ?></div>
                            <?php if ($ms_end): ?>
                            <div style="font-size:.72rem;color:rgba(255,255,255,.85);margin-top:5px;">
                                <span class="lang" data-lang-en="Renews" data-lang-zh="到期">Renews</span> <?php echo date('M j', strtotime($ms_end)); ?>
                                <?php if ($ms_days_left <= 30 && $ms_valid): ?> · <?php echo $ms_days_left; ?> days left<?php endif; ?>
                            </div>
                            <!-- Progress bar (days remaining in current cycle) -->
                            <?php
                            $ms_start = $member_details['start_date'] ?? null;
                            $ms_pct = 100;
                            if ($ms_start && $ms_end) {
                                $total_days = max(1, (strtotime($ms_end) - strtotime($ms_start)) / 86400);
                                $elapsed    = max(0, (time() - strtotime($ms_start)) / 86400);
                                $ms_pct     = min(100, max(0, round($elapsed / $total_days * 100)));
                            }
                            ?>
                            <div style="margin-top:14px;height:7px;border-radius:99px;background:rgba(255,255,255,.25);overflow:hidden;">
                                <div class="fill-bar-inner" style="width:<?php echo $ms_pct; ?>%;height:100%;background:#F5A314;border-radius:99px;"></div>
                            </div>
                            <div style="font-size:.6rem;font-weight:500;color:rgba(255,255,255,.65);margin-top:7px;"><?php echo $ms_days_left; ?> days remaining</div>
                            <?php endif; ?>
                            <?php if (!$ms_valid): ?>
                            <button type="button" onclick="switchView('billing')" class="btn-lux mt-4" style="width:100%;border:none;background:#F5A314;color:#191725;font:700 .72rem/1 'Chakra Petch',sans-serif;padding:12px;border-radius:9px;cursor:pointer;letter-spacing:.08em;text-transform:uppercase;" class="lang" data-lang-en="RENEW NOW" data-lang-zh="立即續訂">RENEW NOW</button>
                            <?php elseif ($is_class_pass_member): ?>
                            <div style="margin-top:12px;font-size:.72rem;color:rgba(255,255,255,.85)">
                                <span class="font-display text-xl" style="color:#F5A314;"><?php echo (int)($member_details['class_credits'] ?? 0); ?></span>
                                <span class="lang ml-1" data-lang-en="classes remaining" data-lang-zh="堂課剩餘">classes remaining</span>
                            </div>
                            <?php endif; ?>
                        </div>

                    </div><!-- /RIGHT COLUMN -->

                </div><!-- /2-COLUMN GRID -->

                <!-- Hidden billing button kept for JS compat -->
                <button id="view-billing-btn" class="hidden"></button>

                <!-- ── WEEKLY TIMETABLE ── -->
                <div id="booking-section" class="mb-12 reveal">
                    <div class="schedule-luxe-shell">
                        <div class="schedule-luxe-inner">
                            <header class="mb-6 md:mb-7 text-center md:text-left">
                                <p class="section-eyebrow mb-2.5 lang" data-lang-en="Reserve your spot" data-lang-zh="預約您的位置">Reserve your spot</p>
                                <div>
                                    <h2 class="font-display text-3xl sm:text-4xl font-semibold leading-[1.02]" style="color:var(--ink)">
                                        <span class="lang" data-lang-en="Weekly Timetable" data-lang-zh="每週時間表">Weekly Timetable</span>
                                    </h2>
                                </div>
                                <div class="hidden md:block hairline-gold max-w-xs mt-5"></div>
                            </header>

                            <!-- Mobile: tab-based -->
                            <div class="md:hidden">
                                <div class="schedule-mobile-tabs-wrap">
                                    <nav id="mobile-tabs" class="flex overflow-x-auto gap-2 pb-1 -mx-0.5 px-0.5" aria-label="Day tabs" style="-webkit-overflow-scrolling: touch;">
                                        <?php foreach ($schedule as $day => $classes): ?>
                                        <button type="button" class="day-tab flex-shrink-0 py-2.5 px-3.5 text-left" style="color:var(--muted)" data-day="<?php echo $day; ?>">
                                            <span class="block text-[11px] font-semibold tracking-wide lang" data-lang-en="<?php echo substr($day,0,3); ?>" data-lang-zh="<?php echo mb_substr($days_zh[$day],2,1); ?>"><?php echo substr($day,0,3); ?></span>
                                            <span class="block text-[10px] mt-0.5 tabular-nums" style="color:var(--faint)"><?php echo date("m/d", strtotime($upcoming_dates[$day])); ?></span>
                                        </button>
                                        <?php endforeach; ?>
                                    </nav>
                                </div>
                                <div>
                                    <?php foreach ($schedule as $day => $classes): ?>
                                    <div id="day-panel-<?php echo $day; ?>" class="day-panel hidden space-y-3">
                                        <?php if (empty($classes)): ?>
                                        <div class="rounded-xl border border-white/6 bg-white/[0.02] px-6 py-10 text-center">
                                            <p class="font-display text-lg italic lang" style="color:var(--faint)" data-lang-en="No classes this day." data-lang-zh="本日無課程。">No classes this day.</p>
                                            <p class="text-xs mt-2 lang" style="color:var(--faint)" data-lang-en="Enjoy the recovery." data-lang-zh="好好休息。">Enjoy the recovery.</p>
                                        </div>
                                        <?php else: foreach ($classes as $class):
                                            $is_full     = $class['total_bookings_count'] >= $class['capacity'];
                                            $is_on_waitlist = !empty($class['user_waitlist_id']);
                                            $class_time  = getClassBookingWindowStatus($upcoming_dates[$day], $class['start_time'], $class['end_time']);
                                            $isPast      = $class_time['has_ended'];
                                            $can_book    = $class_time['can_book'];
                                            $can_cancel  = $class_time['can_cancel'];
                                            $is_day_bookable = $is_membership_valid && strtotime($upcoming_dates[$day]) <= $membership_end_ts;
                                            $slotAccent = $isPast ? 'schedule-slot-past border-slate-700/45' : ($class['user_booking_id'] ? 'border-emerald-400/35 shadow-[inset_0_0_0_1px_rgba(52,211,153,0.12)]' : ($is_on_waitlist ? 'border-amber-400/35 shadow-[inset_0_0_0_1px_rgba(251,191,36,0.1)]' : ($is_full ? 'border-slate-600/40 opacity-85' : 'border-white/10')));
                                        ?>
                                        <div class="schedule-slot p-4 <?php echo $slotAccent; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="flex-1 min-w-0">
                                                    <div class="schedule-time-pill mb-2.5">
                                                        <svg class="w-3 h-3 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        <span><?php echo date("g:i A", strtotime($class['start_time'])); ?> – <?php echo date("g:i A", strtotime($class['end_time'])); ?></span>
                                                    </div>
                                                    <p class="font-display text-lg font-semibold leading-snug lang" style="color:var(--ink)" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                                    <?php if (!empty($class['coach_name'])): ?><p class="text-xs mt-1.5 flex items-center gap-1.5" style="color:var(--muted)"><span style="color:var(--gold);opacity:.5">—</span><?php echo htmlspecialchars($class['coach_name']); ?></p><?php endif; ?>
                                                </div>
                                                <div class="slot-action flex flex-col items-end gap-2 flex-shrink-0">
                                                    <span class="text-[10px] uppercase tracking-wider font-semibold tabular-nums cap-count" style="color:var(--muted)"><?php echo $class['total_bookings_count']; ?><span style="color:var(--faint)">/</span><?php echo $class['capacity']; ?></span>
                                                    <?php if ($isPast): ?>
                                                    <span class="text-[10px] font-semibold uppercase tracking-wider px-3 py-2 rounded-lg" style="color:var(--faint);border:1px solid var(--line-dark)"><span class="lang" data-lang-en="Past" data-lang-zh="已過">Past</span></span>
                                                    <?php elseif ($class['user_booking_id']): ?>
                                                    <?php if ($can_cancel): ?>
                                                    <button class="cancel-btn text-xs font-semibold px-3.5 py-2 rounded-lg transition" style="background:rgba(239,68,68,.1);color:#dc2626;border:1px solid rgba(239,68,68,.25)" data-booking-id="<?php echo $class['user_booking_id']; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span></button>
                                                    <?php else: ?>
                                                    <span class="text-xs font-semibold px-3.5 py-2 rounded-lg" style="background:rgba(16,185,129,.1);color:#059669;border:1px solid rgba(16,185,129,.25)"><span class="lang" data-lang-en="Booked" data-lang-zh="已預約">Booked</span></span>
                                                    <?php endif; ?>
                                                    <?php elseif ($is_on_waitlist): ?>
                                                    <span class="text-xs font-semibold px-3.5 py-2 rounded-lg" style="background:rgba(245,158,11,.1);color:#d97706;border:1px solid rgba(245,158,11,.25)"><span class="lang" data-lang-en="Waitlist" data-lang-zh="候補">Waitlist</span></span>
                                                    <?php elseif ($is_full && $can_book): ?>
                                                    <button class="waitlist-btn text-xs font-semibold px-3.5 py-2 rounded-lg transition" style="background:rgba(255,255,255,.7);color:var(--muted);border:1px solid var(--line-dark)" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Join Waitlist" data-lang-zh="加入候補">Join Waitlist</span></button>
                                                    <?php elseif ($is_day_bookable && $can_book): ?>
                                                    <button class="book-btn btn-lux btn-crimson text-xs px-4 py-2 rounded-lg transition" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span></button>
                                                    <?php else: ?>
                                                    <button onclick="switchView('billing')" class="text-xs font-semibold px-3.5 py-2 rounded-lg transition" style="background:rgba(245,163,20,.12);color:var(--gold);border:1px solid rgba(245,163,20,.25)"><span class="lang" data-lang-en="Renew" data-lang-zh="續訂">Renew</span></button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Desktop: 7-col grid -->
                            <div class="hidden md:block timetable-container overflow-x-auto pb-1">
                                <div class="grid grid-cols-7 gap-3 min-w-[900px]">
                                    <?php foreach ($schedule as $day => $classes):
                                        $isToday = (date('l') === $day);
                                    ?>
                                    <div class="schedule-col <?php echo $isToday ? 'schedule-col-today' : ''; ?>">
                                        <div class="schedule-col-head">
                                            <?php if ($isToday): ?>
                                            <span class="inline-block text-[9px] font-bold uppercase tracking-[0.2em] text-accent mb-1.5 px-2 py-0.5 rounded-full border border-accent/30 bg-accent/10 lang" data-lang-en="Today" data-lang-zh="今天">Today</span>
                                            <?php endif; ?>
                                            <p class="font-display text-lg font-semibold lang" style="color:<?php echo $isToday ? 'var(--accent)' : 'var(--ink)'; ?>" data-lang-en="<?php echo substr($day,0,3); ?>" data-lang-zh="<?php echo $days_zh[$day]; ?>"><?php echo substr($day,0,3); ?></p>
                                            <p class="text-[11px] mt-1 tabular-nums" style="color:<?php echo $isToday ? 'var(--accent)' : 'var(--muted)'; ?>"><?php echo date("m/d", strtotime($upcoming_dates[$day])); ?></p>
                                        </div>
                                        <div class="p-2.5 space-y-2.5 min-h-[120px]">
                                            <?php if (empty($classes)): ?>
                                            <div class="flex flex-col items-center justify-center py-8 px-2 text-center rounded-lg" style="border:1px dashed var(--line-dark)">
                                                <p class="font-display text-sm italic lang" style="color:var(--faint)" data-lang-en="Rest" data-lang-zh="休息">Rest</p>
                                            </div>
                                            <?php else: foreach ($classes as $class):
                                                $is_full        = $class['total_bookings_count'] >= $class['capacity'];
                                                $is_on_waitlist = !empty($class['user_waitlist_id']);
                                                $class_time     = getClassBookingWindowStatus($upcoming_dates[$day], $class['start_time'], $class['end_time']);
                                                $isPast         = $class_time['has_ended'];
                                                $can_book       = $class_time['can_book'];
                                                $can_cancel     = $class_time['can_cancel'];
                                                $is_day_bookable = $is_membership_valid && strtotime($upcoming_dates[$day]) <= $membership_end_ts;
                                                $slotAccent     = $isPast ? 'schedule-slot-past border-slate-700/45' : ($class['user_booking_id'] ? 'border-emerald-400/35 shadow-[inset_0_0_0_1px_rgba(52,211,153,0.12)]' : ($is_on_waitlist ? 'border-amber-400/35 shadow-[inset_0_0_0_1px_rgba(251,191,36,0.1)]' : ($is_full ? 'border-slate-600/45 opacity-80' : 'border-white/10')));
                                            ?>
                                            <div class="schedule-slot p-3 <?php echo $slotAccent; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                                <p class="text-[11px] font-semibold leading-snug mb-1.5 lang" style="color:var(--ink)" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                                <p class="text-[10px] uppercase tracking-wider text-amber-200/75 mb-1"><?php echo date("g:i", strtotime($class['start_time'])); ?> – <?php echo date("g:i A", strtotime($class['end_time'])); ?></p>
                                                <?php if (!empty($class['coach_name'])): ?>
                                                <p class="text-[10px] truncate" style="color:var(--muted)"><?php echo htmlspecialchars($class['coach_name']); ?></p>
                                                <?php endif; ?>
                                                <p class="text-[10px] font-semibold tabular-nums mt-1.5 cap-count" style="color:var(--muted)"><?php echo $class['total_bookings_count']; ?> / <?php echo $class['capacity']; ?></p>
                                                <div class="slot-action mt-2.5">
                                                    <?php if ($isPast): ?>
                                                    <div class="w-full py-2 text-center text-[10px] uppercase tracking-wider rounded-lg" style="color:var(--faint);border:1px solid var(--line-dark)"><span class="lang" data-lang-en="Past" data-lang-zh="已過">Past</span></div>
                                                    <?php elseif ($class['user_booking_id']): ?>
                                                    <?php if ($can_cancel): ?>
                                                    <button class="cancel-btn w-full py-2 rounded-lg text-[10px] font-bold uppercase tracking-wider transition" style="background:rgba(239,68,68,.1);color:#dc2626;border:1px solid rgba(239,68,68,.25)" data-booking-id="<?php echo $class['user_booking_id']; ?>" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span></button>
                                                    <?php else: ?>
                                                    <div class="w-full py-2 text-center text-[10px] font-bold uppercase tracking-wider rounded-lg" style="background:rgba(16,185,129,.1);color:#059669;border:1px solid rgba(16,185,129,.25)"><span class="lang" data-lang-en="Booked" data-lang-zh="已預約">Booked</span></div>
                                                    <?php endif; ?>
                                                    <?php elseif ($is_on_waitlist): ?>
                                                    <div class="w-full py-2 text-center text-[10px] font-bold uppercase tracking-wider rounded-lg" style="background:rgba(245,158,11,.1);color:#d97706;border:1px solid rgba(245,158,11,.25)"><span class="lang" data-lang-en="Waitlisted" data-lang-zh="候補中">Waitlisted</span></div>
                                                    <?php elseif ($is_full && $can_book): ?>
                                                    <button class="waitlist-btn w-full py-2 rounded-lg text-[10px] font-bold uppercase tracking-wider transition" style="background:rgba(255,255,255,.7);color:var(--muted);border:1px solid var(--line-dark)" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Waitlist" data-lang-zh="候補">Waitlist</span></button>
                                                    <?php elseif ($is_day_bookable && $can_book): ?>
                                                    <button class="book-btn btn-lux btn-crimson w-full py-2 rounded-lg text-[10px] uppercase tracking-wider transition" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>"><span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span></button>
                                                    <?php else: ?>
                                                    <button onclick="switchView('billing')" class="book-btn w-full py-2 rounded-lg text-[10px] font-bold uppercase tracking-wider transition" style="background:rgba(245,163,20,.12);color:var(--gold);border:1px solid rgba(245,163,20,.25)"><span class="lang" data-lang-en="Renew" data-lang-zh="續訂">Renew</span></button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <?php endforeach; endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div><!-- /#booking-section -->

                <!-- ── MY BOOKINGS ── -->
                <div id="my-bookings-section" class="mb-10 reveal">
                    <div class="flex items-end justify-between gap-3 mb-5">
                        <div>
                            <p class="section-eyebrow mb-1.5 lang" data-lang-en="Confirmed" data-lang-zh="已確認">Confirmed</p>
                            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-tight lang" style="color:var(--ink)" data-lang-en="My Upcoming Bookings" data-lang-zh="我的預約">My Upcoming Bookings</h2>
                        </div>
                        <?php if (!empty($upcoming_bookings)): ?>
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold mb-1" style="background:rgba(16,185,129,.12);color:#059669;border:1px solid rgba(16,185,129,.25)"><?php echo count($upcoming_bookings); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($upcoming_bookings)): ?>
                    <div class="dash-card p-10 text-center">
                        <svg class="w-10 h-10 mx-auto mb-3" style="color:var(--faint)" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <p class="lang" style="color:var(--muted)" data-lang-en="No upcoming bookings. Book a class in the timetable above!" data-lang-zh="您沒有即將到來的預約，請在上方的時間表預約課程！">No upcoming bookings. Book a class in the timetable above!</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($upcoming_bookings as $booking):
                            $day_name_zh = $days_zh[$booking['day_name']] ?? $booking['day_name'];
                            $class_name = member_class_display_name($booking, $lang);
                            $booking_date_formatted = date("M d, Y", strtotime($booking['booking_date']));
                            $start_time = date("g:i A", strtotime($booking['start_time']));
                            $end_time   = date("g:i A", strtotime($booking['end_time']));
                            $booking_time = getClassBookingWindowStatus($booking['booking_date'], $booking['start_time'], $booking['end_time']);
                            $can_cancel_booking = $booking_time['can_cancel'];
                        ?>
                        <div class="dash-card p-4 sm:p-5 border-l-4 border-green-500 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                    <h3 class="font-display text-lg font-semibold" style="color:var(--ink)"><?php echo htmlspecialchars($class_name); ?></h3>
                                    <span class="text-xs px-2 py-0.5 rounded-full font-medium lang" style="background:rgba(16,185,129,.12);color:#059669;border:1px solid rgba(16,185,129,.25)" data-lang-en="Booked" data-lang-zh="已預約">Booked</span>
                                </div>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color:var(--muted)">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span class="lang" data-lang-en="<?php echo $booking['day_name']; ?>, <?php echo $booking_date_formatted; ?>" data-lang-zh="<?php echo $day_name_zh; ?>，<?php echo date('Y年m月d日', strtotime($booking['booking_date'])); ?>"><?php echo $booking['day_name']; ?>, <?php echo $booking_date_formatted; ?></span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <?php echo $start_time; ?> – <?php echo $end_time; ?>
                                    </span>
                                    <?php if (!empty($booking['coach_name'])): ?>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <?php echo htmlspecialchars($booking['coach_name']); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($can_cancel_booking): ?>
                            <button class="cancel-btn flex-shrink-0 text-xs font-semibold px-4 py-2 rounded-lg transition"
                                    style="background:rgba(239,68,68,.1);color:#dc2626;border:1px solid rgba(239,68,68,.25)"
                                    data-booking-id="<?php echo $booking['booking_id']; ?>"
                                    data-class-id="<?php echo $booking['class_id'] ?? ''; ?>"
                                    data-booking-date="<?php echo $booking['booking_date']; ?>">
                                <span class="lang" data-lang-en="Cancel Booking" data-lang-zh="取消預約">Cancel Booking</span>
                            </button>
                            <?php else: ?>
                            <span class="flex-shrink-0 text-xs font-semibold px-4 py-2 rounded-lg lang" style="background:rgba(16,185,129,.1);color:#059669;border:1px solid rgba(16,185,129,.25)" data-lang-en="Booked" data-lang-zh="已預約">Booked</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- ── THIS WEEK'S CLASSES ── -->
                <div id="this-week-classes-section" class="mb-10 reveal">
                    <div class="flex items-end justify-between gap-3 mb-5">
                        <div>
                            <p class="section-eyebrow mb-1.5 lang" data-lang-en="Attendance" data-lang-zh="出席">Attendance</p>
                            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-tight lang" style="color:var(--ink)" data-lang-en="This Week's Classes" data-lang-zh="本週課程">This Week's Classes</h2>
                        </div>
                        <?php if (!empty($this_week_classes)): ?>
                        <span class="text-xs px-2.5 py-1 rounded-full font-semibold mb-1" style="background:rgba(139,92,246,.12);color:#7c3aed;border:1px solid rgba(139,92,246,.25)"><?php echo count($this_week_classes); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (empty($this_week_classes)): ?>
                    <div class="dash-card p-10 text-center">
                        <p class="lang" style="color:var(--muted)" data-lang-en="No classes recorded for this week yet." data-lang-zh="本週尚無課程記錄。">No classes recorded for this week yet.</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($this_week_classes as $wc):
                            $wc_display = $wc['display'];
                            $wc_name = member_class_display_name($wc, $lang);
                            $wc_day_zh = $days_zh[$wc['day_name']] ?? $wc['day_name'];
                            $wc_border = memberClassBorderClass($wc_display['border']);
                            $wc_badge  = memberClassBadgeClasses($wc_display);
                        ?>
                        <div class="dash-card p-4 sm:p-5 border-l-4 <?php echo $wc_border; ?> flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                    <h3 class="font-display text-lg font-semibold" style="color:var(--ink)"><?php echo htmlspecialchars($wc_name); ?></h3>
                                    <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full border font-medium <?php echo $wc_badge; ?> lang"
                                          data-lang-en="<?php echo htmlspecialchars($wc_display['label_en']); ?>"
                                          data-lang-zh="<?php echo htmlspecialchars($wc_display['label_zh']); ?>">
                                        <?php if (!empty($wc_display['warning'])): ?>
                                        <svg class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($wc_display['label_en']); ?>
                                    </span>
                                </div>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color:var(--muted)">
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span class="lang" data-lang-en="<?php echo $wc['day_name']; ?>, <?php echo date('M j', strtotime($wc['booking_date'])); ?>" data-lang-zh="<?php echo $wc_day_zh; ?>，<?php echo date('n月j日', strtotime($wc['booking_date'])); ?>"><?php echo $wc['day_name']; ?>, <?php echo date('M j', strtotime($wc['booking_date'])); ?></span>
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <?php echo date('g:i A', strtotime($wc['start_time'])); ?> – <?php echo date('g:i A', strtotime($wc['end_time'])); ?>
                                    </span>
                                    <?php if (!empty($wc['coach_name'])): ?>
                                    <span><?php echo htmlspecialchars($wc['coach_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>


            </div><!-- /#main-dashboard-content -->


            <!-- ============================================================
                 VIEW: BILLING
            ============================================================ -->
            <div id="billing-view-section" class="hidden">
                <div class="flex flex-col gap-4 mb-7 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <p class="section-eyebrow mb-1.5 lang" data-lang-en="Account" data-lang-zh="帳戶">Account</p>
                        <h2 class="font-display text-2xl sm:text-3xl md:text-4xl font-semibold tracking-tight lang" style="color:var(--ink)" data-lang-en="Membership &amp; Billing" data-lang-zh="會員與帳務">Membership &amp; Billing</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" id="made-payment-btn" class="btn-lux btn-crimson flex items-center gap-1.5 text-xs px-3.5 py-2.5 rounded-lg transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span class="lang" data-lang-en="Submit Payment" data-lang-zh="回報付款">Submit Payment</span>
                        </button>
                        <button id="back-to-dashboard-btn" class="btn-ghost flex items-center gap-2 text-sm font-medium px-4 py-2.5 rounded-lg transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            <span class="lang" data-lang-en="Back" data-lang-zh="返回">Back</span>
                        </button>
                    </div>
                </div>

                <!-- Current Membership — metal card -->
                <?php if ($current_membership): ?>
                <div class="metal-card p-6 sm:p-8 mb-5">
                    <div class="relative z-10">
                        <div class="flex items-start justify-between gap-4 mb-7">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.32em] mb-2 lang" style="color:rgba(212,175,55,.7)" data-lang-en="Current Membership" data-lang-zh="當前會員">Current Membership</p>
                                <p class="font-display text-2xl sm:text-3xl font-semibold tracking-tight" style="color:#f1f5f9"><?php echo htmlspecialchars($current_membership['membership_type']); ?></p>
                            </div>
                            <img src="small%20logo.png" alt="" class="dash-brand-logo opacity-80" onerror="this.onerror=null;this.src='logo.png';">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                            <div>
                                <p class="text-[10px] uppercase tracking-[0.24em] mb-1.5 lang" style="color:rgba(148,163,184,.7)" data-lang-en="Member" data-lang-zh="會員">Member</p>
                                <p class="font-semibold text-sm truncate" style="color:#f1f5f9"><?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?></p>
                                <?php if (!empty($member_details['old_card'])): ?>
                                <p class="text-xs font-mono tracking-widest mt-0.5" style="color:rgba(148,163,184,.5)">№ <?php echo htmlspecialchars($member_details['old_card']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase tracking-[0.24em] mb-1.5 lang" style="color:rgba(148,163,184,.7)" data-lang-en="Period" data-lang-zh="期間">Period</p>
                                <?php if ($current_membership['start_date'] && $current_membership['end_date']): ?>
                                <p class="font-semibold text-sm tabular-nums" style="color:#f1f5f9"><?php echo date("M d, Y", strtotime($current_membership['start_date'])); ?></p>
                                <p class="text-xs tabular-nums mt-0.5" style="color:rgba(212,175,55,.7)">→ <?php echo date("M d, Y", strtotime($current_membership['end_date'])); ?></p>
                                <?php else: ?><p class="font-semibold" style="color:rgba(148,163,184,.5)">N/A</p><?php endif; ?>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase tracking-[0.24em] mb-1.5 lang" style="color:rgba(148,163,184,.7)" data-lang-en="Payment" data-lang-zh="付款">Payment</p>
                                <?php
                                $payment_status = $current_membership['payment_status'] ?? 'pending';
                                $membership_expired = !empty($current_membership['end_date'])
                                    && strtotime($current_membership['end_date']) < strtotime(date('Y-m-d'));
                                $pBadge = ['paid'=>'bg-green-500/15 text-green-400 border-green-500/30','pending'=>'bg-amber-500/15 text-amber-400 border-amber-500/30','overdue'=>'bg-red-500/15 text-red-400 border-red-500/30','expired'=>'bg-red-500/15 text-red-400 border-red-500/30'];
                                $pText  = ['paid'=>['en'=>'Paid','zh'=>'已付款','ja'=>'支払済み'],'pending'=>['en'=>'Pending','zh'=>'待付款','ja'=>'保留中'],'overdue'=>['en'=>'Overdue','zh'=>'逾期','ja'=>'期限超過'],'expired'=>['en'=>'Expired','zh'=>'已過期','ja'=>'期限切れ']];
                                $display_key = $membership_expired ? 'expired' : $payment_status;
                                ?>
                                <span class="inline-flex px-2.5 py-1 rounded-lg border text-xs font-semibold <?php echo $pBadge[$display_key] ?? $pBadge['pending']; ?>">
                                    <span class="lang" data-lang-en="<?php echo $pText[$display_key]['en'] ?? 'Pending'; ?>" data-lang-zh="<?php echo $pText[$display_key]['zh'] ?? '待付款'; ?>" data-lang-ja="<?php echo $pText[$display_key]['ja'] ?? '保留中'; ?>"><?php echo $pText[$display_key]['en'] ?? 'Pending'; ?></span>
                                </span>
                            </div>
                        </div>
                        <?php if (isset($current_membership['class_credits']) && $current_membership['class_credits'] > 0): ?>
                        <div class="mt-7 pt-5 flex items-center gap-4" style="border-top:1px solid rgba(212,175,55,0.14);">
                            <div class="font-display text-5xl font-semibold leading-none bg-clip-text text-transparent" style="background-image:linear-gradient(120deg,#f5e3b0,var(--gold));"><?php echo $current_membership['class_credits']; ?></div>
                            <div>
                                <p class="text-sm font-semibold lang" style="color:#f1f5f9" data-lang-en="Classes Remaining" data-lang-zh="剩餘課程">Classes Remaining</p>
                                <p class="text-xs lang" style="color:rgba(148,163,184,.7)" data-lang-en="on your class pass" data-lang-zh="您的課程通行證">on your class pass</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Bank transfer details -->
                <div class="dash-card p-5 sm:p-6 mb-5 bank-transfer-details-card">
                    <div class="flex items-center gap-2 min-w-0 pb-3 mb-1 border-b border-slate-800/80">
                        <svg class="w-5 h-5 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <p class="text-sm font-bold text-sky-300 lang" data-lang-en="Bank Transfer Details" data-lang-zh="銀行轉帳詳情">Bank Transfer Details</p>
                    </div>
                    <div class="text-sm divide-y divide-slate-800/70">
                        <div class="flex justify-between gap-4 py-3">
                            <span class="shrink-0 lang" style="color:var(--muted)" data-lang-en="Bank" data-lang-zh="銀行">Bank</span>
                            <span class="text-right font-medium" style="color:var(--ink)">(822) CTBC Bank (China Trust)</span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="shrink-0 lang" style="color:var(--muted)" data-lang-en="Account Number" data-lang-zh="帳號">Account Number</span>
                            <span class="text-right font-mono font-semibold tracking-wide" style="color:var(--ink)">037-540606649</span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="shrink-0 lang" style="color:var(--muted)" data-lang-en="Account Name" data-lang-zh="戶名">Account Name</span>
                            <span class="text-right font-medium" style="color:var(--ink)">Xie Ming Jie - 謝明潔</span>
                        </div>
                    </div>
                    <div class="pt-4 mt-2" style="border-top:1px solid var(--line-dark)">
                        <p class="text-sm mb-4 leading-relaxed lang" style="color:#0369a1"
                           data-lang-en="After paying by Line Pay, cash, or bank transfer, submit your payment below so we can confirm and apply it to your account."
                           data-lang-zh="使用 Line Pay、現金或銀行轉帳付款後，請點選下方「回報付款」通知我們，以便確認並入帳。">
                            After paying by Line Pay, cash, or bank transfer, submit your payment below so we can confirm and apply it to your account.
                        </p>
                        <button type="button" id="bank-transfer-submit-payment-btn" class="btn-lux w-full sm:w-auto px-5 py-3 rounded-xl bg-green-600 hover:bg-green-500 text-white font-bold text-sm transition lang" data-lang-en="Submit Payment" data-lang-zh="回報付款">Submit Payment</button>
                    </div>
                </div>

                <!-- Payment History -->
                <div class="dash-card p-5 sm:p-6 mb-5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] mb-4 lang" style="color:var(--gold)" data-lang-en="Payment History" data-lang-zh="付款歷史">Payment History</p>
                    <?php if (empty($payment_history)): ?>
                    <p class="text-sm text-center py-4 lang" style="color:var(--muted)" data-lang-en="No payment history found." data-lang-zh="沒有付款記錄。">No payment history found.</p>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="lux-table w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="lang" data-lang-en="Date" data-lang-zh="日期">Date</th>
                                    <th class="lang" data-lang-en="Amount" data-lang-zh="金額">Amount</th>
                                    <th class="lang" data-lang-en="Method" data-lang-zh="方式">Method</th>
                                    <th class="lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                                    <th class="lang" data-lang-en="Notes" data-lang-zh="備註">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_history as $payment):
                                    $ps = $payment['payment_status'];
                                    $psc = $ps === 'completed' ? 'background:rgba(16,185,129,.12);color:#059669;border-color:rgba(16,185,129,.3)' : ($ps === 'pending' ? 'background:rgba(245,158,11,.12);color:#d97706;border-color:rgba(245,158,11,.3)' : 'background:rgba(239,68,68,.12);color:#dc2626;border-color:rgba(239,68,68,.3)');
                                ?>
                                <tr>
                                    <td class="tabular-nums" style="color:var(--ink)"><?php echo date("M d, Y", strtotime($payment['payment_date'])); ?></td>
                                    <td class="font-bold tabular-nums" style="color:var(--ink)">$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                    <td style="color:var(--muted)"><?php echo htmlspecialchars($payment['payment_method'] ?? 'N/A'); ?></td>
                                    <td><span class="text-xs px-2 py-0.5 rounded-full border font-semibold" style="<?php echo $psc; ?>"><?php echo ucfirst($ps); ?></span></td>
                                    <td class="text-xs" style="color:var(--faint)"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Membership History -->
                <div class="dash-card p-5 sm:p-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] mb-4 lang" style="color:var(--gold)" data-lang-en="Membership History" data-lang-zh="會員歷史">Membership History</p>
                    <div class="overflow-x-auto">
                        <table id="billing-table" class="lux-table w-full text-sm">
                            <thead>
                                <tr>
                                    <th class="lang" data-lang-en="Membership" data-lang-zh="會員資格">Membership</th>
                                    <th class="lang" data-lang-en="Period" data-lang-zh="期間">Period</th>
                                    <th class="lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                                    <th class="lang" data-lang-en="Payment" data-lang-zh="付款">Payment</th>
                                    <th class="lang" data-lang-en="Last Paid" data-lang-zh="上次付款">Last Paid</th>
                                    <th class="lang" data-lang-en="Credits" data-lang-zh="課程">Credits</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($billing_history)): ?>
                                <tr><td colspan="6" class="text-center py-6 lang" style="color:var(--muted)" data-lang-en="No membership history found." data-lang-zh="沒有會員歷史。">No membership history found.</td></tr>
                                <?php else: foreach ($billing_history as $item):
                                    $is_cp = stripos($item['membership_type'], '4 Class') !== false || stripos($item['membership_type'], '10 Class') !== false;
                                    $exp_ts = strtotime($item['end_date']);
                                    $tod_ts = strtotime(date('Y-m-d'));
                                    $stat   = ($exp_ts >= $tod_ts) ? 'Active' : 'Expired';
                                    $stat_zh= ($exp_ts >= $tod_ts) ? '有效' : '已過期';
                                    $sc     = ($exp_ts >= $tod_ts) ? 'color:#059669' : 'color:#dc2626';
                                    $pst    = $item['payment_status'] ?? 'pending';
                                    $psc2   = $pst==='paid' ? 'background:rgba(16,185,129,.12);color:#059669;border-color:rgba(16,185,129,.3)' : ($pst==='pending' ? 'background:rgba(245,158,11,.12);color:#d97706;border-color:rgba(245,158,11,.3)' : 'background:rgba(239,68,68,.12);color:#dc2626;border-color:rgba(239,68,68,.3)');
                                ?>
                                <tr>
                                    <td class="font-medium" style="color:var(--ink)" data-label="Membership"><?php echo htmlspecialchars($item['membership_type']); ?></td>
                                    <td class="text-xs tabular-nums" style="color:var(--muted)" data-label="Period">
                                        <?php echo ($item['start_date'] && $item['end_date']) ? date("M d, Y",strtotime($item['start_date'])).' – '.date("M d, Y",strtotime($item['end_date'])) : 'N/A'; ?>
                                    </td>
                                    <td class="font-semibold" style="<?php echo $sc; ?>" data-label="Status"><span class="lang" data-lang-en="<?php echo $stat; ?>" data-lang-zh="<?php echo $stat_zh; ?>"><?php echo $stat; ?></span></td>
                                    <td data-label="Payment"><span class="text-xs px-2 py-0.5 rounded-full border font-semibold" style="<?php echo $psc2; ?>"><?php echo ucfirst($pst); ?></span></td>
                                    <td class="text-xs tabular-nums" style="color:var(--muted)" data-label="Last Paid"><?php echo $item['last_payment_date'] ? date("M d, Y",strtotime($item['last_payment_date'])) : '<span style="color:var(--faint)">Never</span>'; ?></td>
                                    <td data-label="Credits"><?php echo $is_cp ? '<span class="font-bold text-accent">'.htmlspecialchars($item['class_credits']).'</span>' : '<span style="color:var(--faint)">—</span>'; ?></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div><!-- /#billing-view-section -->


            <!-- ============================================================
                 VIEW: MY CLASSES
            ============================================================ -->
            <div id="my-classes-view-section" class="hidden">
                <div class="flex items-center justify-between mb-7">
                    <div>
                        <p class="section-eyebrow mb-1.5 lang" data-lang-en="Your Journey" data-lang-zh="您的旅程">Your Journey</p>
                        <h2 class="font-display text-3xl sm:text-4xl font-semibold tracking-tight lang" style="color:var(--ink)" data-lang-en="My Classes" data-lang-zh="我的課程">My Classes</h2>
                    </div>
                    <button id="back-to-dashboard-btn-myclasses" class="btn-ghost flex items-center gap-2 text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span class="lang" data-lang-en="Back" data-lang-zh="返回">Back</span>
                    </button>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 mb-7">
                    <div class="stat-card">
                        <p class="stat-label lang" data-lang-en="This Year" data-lang-zh="今年">This Year</p>
                        <p class="stat-number text-4xl font-black text-accent leading-none"><?php echo (int)$my_classes_stats['total_attended']; ?></p>
                        <p class="text-xs mt-1.5 lang" style="color:var(--muted)" data-lang-en="attended" data-lang-zh="堂已出席">attended</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label lang" data-lang-en="Avg / Week" data-lang-zh="每週平均">Avg / Week</p>
                        <p class="stat-number text-4xl font-black leading-none" style="color:var(--ink)"><?php echo number_format($my_classes_stats['avg_per_week'], 1); ?></p>
                        <p class="text-xs mt-1.5 lang" style="color:var(--muted)" data-lang-en="classes" data-lang-zh="堂課">classes</p>
                    </div>
                    <div class="stat-card col-span-2">
                        <p class="stat-label">
                            <span class="lang" data-lang-en="vs " data-lang-zh="相對">vs </span>
                            <span class="lang" data-lang-en="<?php echo htmlspecialchars($my_classes_stats['cohort_label_en']); ?>" data-lang-zh="<?php echo htmlspecialchars($my_classes_stats['cohort_label_zh']); ?>"><?php echo htmlspecialchars($my_classes_stats['cohort_label_en']); ?></span>
                        </p>
                        <p class="stat-number text-3xl font-black leading-none <?php echo $my_classes_stats['comparison_ahead'] ? 'text-emerald-600' : 'text-amber-500'; ?>">
                            <?php echo $my_classes_stats['comparison_ahead'] ? '+' : ''; ?><?php echo number_format($my_classes_stats['comparison_diff'], 1); ?>
                            <span class="text-sm font-semibold lang" style="color:var(--muted)" data-lang-en="/ wk" data-lang-zh="/ 週">/ wk</span>
                        </p>
                        <p class="text-xs mt-1.5" style="color:var(--muted)">
                            <span class="lang" data-lang-en="Cohort avg: " data-lang-zh="同組平均：">Cohort avg: </span><?php echo number_format($my_classes_stats['cohort_avg_week'], 1); ?>
                            <span class="lang" data-lang-en="/ wk" data-lang-zh="/ 週">/ wk</span>
                        </p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label lang" data-lang-en="No Shows" data-lang-zh="缺席">No Shows</p>
                        <p class="stat-number text-4xl font-black text-amber-500 leading-none"><?php echo (int)$my_classes_stats['no_shows']; ?></p>
                        <p class="text-xs mt-1.5 lang" style="color:var(--muted)" data-lang-en="this year" data-lang-zh="今年">this year</p>
                    </div>
                    <div class="stat-card">
                        <p class="stat-label lang" data-lang-en="Missed Sign Up" data-lang-zh="忘記報名">Missed Sign Up</p>
                        <p class="stat-number text-4xl font-black text-amber-500 leading-none"><?php echo (int)$my_classes_stats['missed_signups']; ?></p>
                        <p class="text-xs mt-1.5 lang" style="color:var(--muted)" data-lang-en="coach added" data-lang-zh="教練加名">coach added</p>
                    </div>
                </div>

                <div class="dash-card p-5 sm:p-6">
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] mb-5 lang" style="color:var(--gold)" data-lang-en="Classes Attended This Year" data-lang-zh="今年已出席課程">Classes Attended This Year</p>
                    <?php if (empty($my_classes_months)): ?>
                    <div class="py-10 text-center">
                        <p class="lang" style="color:var(--muted)" data-lang-en="No attended classes recorded this year yet." data-lang-zh="今年尚無出席課程記錄。">No attended classes recorded this year yet.</p>
                    </div>
                    <?php else: ?>
                    <div class="space-y-8">
                        <?php foreach ($my_classes_months as $month_block):
                            $mc_count = count($month_block['classes']);
                            $mc_pct   = max(4, (int)round($mc_count / $mc_month_max * 100));
                        ?>
                        <div>
                            <div class="flex items-baseline justify-between gap-3 mb-2">
                                <h3 class="font-display text-xl font-semibold lang" style="color:var(--ink)"
                                    data-lang-en="<?php echo htmlspecialchars($month_block['label']); ?>"
                                    data-lang-zh="<?php echo htmlspecialchars($month_block['label_zh']); ?>">
                                    <?php echo htmlspecialchars($month_block['label']); ?>
                                </h3>
                                <span class="text-xs tabular-nums" style="color:var(--muted)"><?php echo $mc_count; ?> <span class="lang" data-lang-en="classes" data-lang-zh="堂">classes</span></span>
                            </div>
                            <div class="month-bar mb-4"><span style="width:<?php echo $mc_pct; ?>%"></span></div>
                            <div class="space-y-2">
                                <?php foreach ($month_block['classes'] as $mc):
                                    $mc_name = member_class_display_name($mc, $lang);
                                ?>
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 p-3.5 rounded-xl transition" style="border:1px solid var(--line-dark);background:rgba(255,255,255,.5);">
                                    <div>
                                        <p class="font-semibold" style="color:var(--ink)"><?php echo htmlspecialchars($mc_name); ?></p>
                                        <p class="text-xs mt-0.5" style="color:var(--muted)">
                                            <?php echo date('l, M j', strtotime($mc['booking_date'])); ?>
                                            · <?php echo date('g:i A', strtotime($mc['start_time'])); ?> – <?php echo date('g:i A', strtotime($mc['end_time'])); ?>
                                            <?php if (!empty($mc['coach_name'])): ?>
                                            · <?php echo htmlspecialchars($mc['coach_name']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <span class="self-start sm:self-center text-xs px-2 py-0.5 rounded-full border font-medium lang" style="background:rgba(16,185,129,.12);color:#059669;border-color:rgba(16,185,129,.3)" data-lang-en="Attended" data-lang-zh="已出席">Attended</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div><!-- /#my-classes-view-section -->


            <!-- ============================================================
                 VIEW: INBOX
            ============================================================ -->
            <div id="inbox-section" class="mt-8 hidden">
                <div class="flex items-center justify-between mb-7">
                    <div class="flex items-end gap-3">
                        <div>
                            <p class="section-eyebrow mb-1.5 lang" data-lang-en="Messages" data-lang-zh="訊息">Messages</p>
                            <h2 class="font-display text-3xl sm:text-4xl font-semibold tracking-tight lang" style="color:var(--ink)" data-lang-en="Inbox" data-lang-zh="收件匣">Inbox</h2>
                        </div>
                        <?php if ($unread_count > 0): ?>
                        <span class="text-xs px-2.5 py-1 bg-accent/15 text-accent border border-accent/30 rounded-full font-semibold mb-1.5"><?php echo $unread_count; ?> unread</span>
                        <?php endif; ?>
                    </div>
                    <button id="back-to-dashboard-btn-inbox" class="btn-ghost flex items-center gap-2 text-sm font-medium px-4 py-2.5 rounded-lg transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <span class="lang" data-lang-en="Back" data-lang-zh="返回">Back</span>
                    </button>
                </div>

                <div class="dash-card overflow-hidden" style="height:70vh;">
                    <div class="flex h-full">
                        <!-- Message List -->
                        <div id="message-list-container" class="w-full md:w-1/3 flex flex-col" style="border-right:1px solid var(--line);">
                            <div class="px-4 py-3.5 flex-shrink-0" style="border-bottom:1px solid var(--line);">
                                <p class="text-[10px] font-bold uppercase tracking-[0.28em] lang" style="color:var(--gold)" data-lang-en="Conversations" data-lang-zh="對話">Conversations</p>
                            </div>
                            <div id="message-list" class="overflow-y-auto flex-grow">
                                <?php if (empty($messages)): ?>
                                <div class="p-8 text-center">
                                    <svg class="w-10 h-10 mx-auto mb-2" style="color:var(--faint)" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    <p class="text-sm lang" style="color:var(--muted)" data-lang-en="Your inbox is empty." data-lang-zh="收件匣是空的。">Your inbox is empty.</p>
                                </div>
                                <?php else: ?>
                                <?php foreach ($messages as $message): ?>
                                <div class="message-item p-4 cursor-pointer <?php echo $message['unread_in_thread'] > 0 ? 'unread' : ''; ?>"
                                     style="border-bottom:1px solid var(--line-dark);"
                                     data-recipient-id="<?php echo $message['recipient_id']; ?>"
                                     data-has-unread="<?php echo $message['unread_in_thread'] > 0 ? '1' : '0'; ?>">
                                    <div class="flex justify-between items-start gap-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm <?php echo $message['unread_in_thread'] > 0 ? 'font-bold' : 'font-medium'; ?> truncate" style="color:<?php echo $message['unread_in_thread'] > 0 ? 'var(--ink)' : 'var(--muted)'; ?>"><?php echo htmlspecialchars($message['sender_name']); ?></p>
                                            <p class="text-xs truncate mt-0.5" style="color:<?php echo $message['unread_in_thread'] > 0 ? 'var(--ink)' : 'var(--faint)'; ?>;font-weight:<?php echo $message['unread_in_thread'] > 0 ? '600' : '400'; ?>"><?php echo htmlspecialchars($message['subject']); ?></p>
                                        </div>
                                        <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                            <span class="text-xs tabular-nums" style="color:var(--faint)"><?php echo date('M d', strtotime($message['created_at'])); ?></span>
                                            <?php if ($message['unread_in_thread'] > 0): ?>
                                            <span class="w-2 h-2 rounded-full bg-accent block"></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Message Viewer -->
                        <div id="message-viewer" class="w-full md:w-2/3 hidden md:flex flex-col" style="background:rgba(240,239,247,0.5);">
                            <div id="viewer-header" class="p-4 md:hidden flex items-center gap-3 flex-shrink-0" style="border-bottom:1px solid var(--line);">
                                <button id="back-to-list-btn" class="btn-ghost p-2 rounded-lg transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                </button>
                                <h3 class="font-semibold lang" style="color:var(--ink)" data-lang-en="Conversation" data-lang-zh="對話">Conversation</h3>
                            </div>
                            <div id="message-viewer-placeholder" class="flex-grow flex items-center justify-center">
                                <div class="text-center">
                                    <svg class="w-12 h-12 mx-auto mb-3" style="color:var(--faint)" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    <p class="text-sm lang" style="color:var(--muted)" data-lang-en="Select a message to read" data-lang-zh="選擇一則訊息閱讀">Select a message to read</p>
                                </div>
                            </div>
                            <div id="message-viewer-content" class="hidden h-full"></div>
                        </div>
                    </div>
                </div>
            </div><!-- /#inbox-section -->

        </main>

        <footer class="px-6 pb-8 pt-2 max-w-7xl mx-auto">
            <div class="hairline-gold mb-4"></div>
            <p class="text-[10px] uppercase tracking-[0.3em] text-center" style="color:var(--faint)"><span class="lang" data-lang-en="Catch Academy" data-lang-zh="Catch 柔術學院">Catch Academy</span> · <span class="lang" data-lang-en="Leave your ego at the door" data-lang-zh="把自我留在門外">Leave your ego at the door</span></p>
        </footer>
    </div><!-- /#main-wrapper -->


    <!-- ================================================================
         HIDDEN COMPAT ELEMENTS (required by existing JS selectors)
    ================================================================ -->
    <div class="hidden" aria-hidden="true">
        <button id="mobile-menu-button"></button>
        <div id="mobile-menu"></div>
        <div id="mobile-menu-overlay"></div>
        <button id="close-mobile-menu"></button>
        <button id="inbox-btn-mobile"></button>
        <span id="unread-badge-mobile"><?php echo $unread_count > 0 ? $unread_count : ''; ?></span>
        <button id="lang-en-mobile"></button>
        <button id="lang-zh-mobile"></button>
    </div>


    <!-- ================================================================
         QR FULLSCREEN MODAL
    ================================================================ -->
    <div id="qr-fullscreen-modal" role="dialog" aria-modal="true" aria-label="Check-in QR code" class="fixed inset-0 bg-black/96 hidden z-50 flex items-center justify-center p-4">
        <div class="relative flex flex-col items-center justify-center w-full h-full">
            <button id="close-qr-fullscreen" class="absolute top-6 right-6 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 text-white text-2xl transition z-10">&times;</button>
            <div class="text-center">
                <h4 class="font-display text-2xl font-semibold text-white mb-1 lang" data-lang-en="Check-in QR Code" data-lang-zh="簽到QR碼">Check-in QR Code</h4>
                <?php if (!empty($member_details['old_card'])): ?>
                <p class="text-slate-500 text-sm mb-6 font-mono tracking-widest">№ <?php echo htmlspecialchars($member_details['old_card']); ?></p>
                <?php endif; ?>
                <div class="flex justify-center mb-4">
                    <div class="p-5 bg-white rounded-2xl shadow-2xl shadow-black/80 ring-1 ring-gold/30">
                        <img id="qr-fullscreen-image" src="" alt="QR Code" class="w-56 h-56 block">
                    </div>
                </div>
                <p class="text-slate-500 text-sm lang" data-lang-en="Show at the front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show at the front desk for check-in</p>
            </div>
        </div>
    </div>


    <!-- ================================================================
         PAYMENT MODAL
    ================================================================ -->
    <div id="payment-modal" role="dialog" aria-modal="true" aria-label="Submit payment" class="fixed inset-0 bg-black/75 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="modal-panel modal-enter w-full max-w-2xl p-7">
            <div class="flex items-center justify-between pb-4 mb-5 shrink-0" style="border-bottom:1px solid var(--line);">
                <div>
                    <p class="section-eyebrow mb-1 lang" data-lang-en="Billing" data-lang-zh="帳務">Billing</p>
                    <h3 class="font-display text-2xl font-semibold text-slate-50 lang" data-lang-en="Submit Payment" data-lang-zh="提交付款">Submit Payment</h3>
                </div>
                <button type="button" id="close-payment-modal" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/5 text-slate-400 hover:text-slate-200 hover:bg-white/10 text-xl leading-none transition">&times;</button>
            </div>
            <form id="payment-form">
                <div class="mb-5 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-1 lang" data-lang-en="Payment From" data-lang-zh="付款起始日">Payment From</p>
                            <p id="payment-from-display" class="font-semibold text-slate-100 tabular-nums text-sm">—</p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-1 lang" data-lang-en="Valid Until" data-lang-zh="有效至">Valid Until</p>
                            <p id="payment-until-display" class="font-semibold text-gold-soft/90 tabular-nums text-sm">—</p>
                        </div>
                    </div>
                </div>

                <div class="mb-5">
                    <label class="block text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-3 lang" data-lang-en="Select Membership" data-lang-zh="選擇會籍方案">Select Membership</label>
                    <div id="payment-plan-picker" class="space-y-4"></div>
                    <input type="hidden" name="plan_id" id="payment_plan_id">
                    <input type="hidden" name="membership_type" id="payment_membership_type">
                    <input type="hidden" name="start_date" id="payment_start_date">
                    <input type="hidden" name="end_date" id="payment_end_date">
                </div>

                <div class="mb-5">
                    <label class="block text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-3 lang" data-lang-en="Payment Method" data-lang-zh="付款方式">Payment Method</label>
                    <div class="grid grid-cols-3 gap-2" id="payment-method-btns">
                        <button type="button" data-value="Line Pay" class="payment-btn py-3 px-2 text-sm font-semibold rounded-xl bg-white/[0.04] text-slate-300 border border-white/10 hover:border-gold/30 transition">Line Pay</button>
                        <button type="button" data-value="Cash" class="payment-btn py-3 px-2 text-sm font-semibold rounded-xl bg-white/[0.04] text-slate-300 border border-white/10 hover:border-gold/30 transition lang" data-lang-en="Cash" data-lang-zh="現金">Cash</button>
                        <button type="button" data-value="Bank Transfer" class="payment-btn py-3 px-2 text-sm font-semibold rounded-xl bg-white/[0.04] text-slate-300 border border-white/10 hover:border-gold/30 transition lang" data-lang-en="Bank Transfer" data-lang-zh="銀行轉帳">Bank Transfer</button>
                    </div>
                    <input type="hidden" name="payment_method" id="payment_method_input">
                </div>
                <div class="mb-5">
                    <label for="amount" class="block text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-2 lang" data-lang-en="Amount Paid" data-lang-zh="付款金額">Amount Paid</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gold-soft/70 font-bold text-sm">$</span>
                        <input type="number" name="amount" id="amount" placeholder="0" step="1" required
                               class="w-full pl-8 pr-4 py-3 rounded-xl text-slate-100 font-semibold placeholder-slate-700 border border-white/10 focus:border-gold/40 focus:outline-none focus:ring-2 focus:ring-gold/15 transition text-sm"
                               style="background:rgba(8,8,18,0.9);">
                    </div>
                </div>
                <div id="last-five-container" class="mb-5 hidden">
                    <label for="last_five" class="block text-[10px] font-bold uppercase tracking-[0.24em] text-slate-500 mb-2 lang" data-lang-en="Last 5 Digits of Transaction" data-lang-zh="交易末5碼">Last 5 Digits of Transaction</label>
                    <input type="text" name="last_five" id="last_five" maxlength="5" placeholder="12345"
                           class="w-full px-4 py-3 rounded-xl text-slate-100 font-mono text-xl tracking-widest placeholder-slate-700 border border-white/10 focus:border-gold/40 focus:outline-none focus:ring-2 focus:ring-gold/15 transition text-center"
                           style="background:rgba(8,8,18,0.9);">
                </div>
                <button type="submit" class="btn-lux btn-crimson w-full py-3.5 rounded-xl transition lang" data-lang-en="Submit Payment" data-lang-zh="提交">Submit Payment</button>
            </form>
        </div>
    </div>


    <?php require __DIR__ . '/includes/booking_notification_modal.php'; ?>
    <?php require __DIR__ . '/includes/popup_announcement_modal.php'; ?>

    <!-- ================================================================
         STATUS MODAL
    ================================================================ -->
    <div id="status-modal" role="dialog" aria-modal="true" aria-label="Status message" class="fixed inset-0 bg-black/75 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="modal-panel modal-enter w-full max-w-sm p-8 text-center">
            <div id="status-modal-content" class="py-2"></div>
            <button id="close-status-modal" class="btn-ghost mt-5 w-full py-2.5 rounded-xl font-semibold transition lang" data-lang-en="OK" data-lang-zh="好的">OK</button>
        </div>
    </div>


    <!-- ================================================================
         SCRIPTS
    ================================================================ -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
    <?php echo member_lang_script_tags(); ?>
    <script>
    window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;
    </script>
    <script>
    // ================================================================
    // SIDEBAR SYSTEM
    // ================================================================
    let _sidebarOpen = false;
    const _sidebar  = document.getElementById('sidebar');
    const _wrapper  = document.getElementById('main-wrapper');
    const _overlay  = document.getElementById('sidebar-overlay');

    function isMobile() { return window.innerWidth < 1024; }

    function toggleSidebar() {
        if (isMobile()) {
            _sidebarOpen = !_sidebarOpen;
            _sidebar.classList.toggle('sidebar-open', _sidebarOpen);
            _overlay.classList.toggle('active', _sidebarOpen);
        } else {
            const collapsed = _sidebar.classList.toggle('sidebar-collapsed');
            _wrapper.classList.toggle('wrapper-expanded', collapsed);
        }
    }
    function closeSidebar() {
        _sidebarOpen = false;
        _sidebar.classList.remove('sidebar-open');
        _overlay.classList.remove('active');
    }
    document.getElementById('sidebar-toggle-btn')?.addEventListener('click', toggleSidebar);
    window.addEventListener('resize', () => { if (!isMobile()) closeSidebar(); });

    // ================================================================
    // SCROLL REVEAL + STAT COUNT-UP (presentation only)
    // ================================================================
    (function () {
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function countUp(el) {
            const target = parseInt(el.dataset.count || '0', 10);
            if (prefersReduced || !target || target > 9999) { el.textContent = target; return; }
            const dur = 900; const t0 = performance.now();
            function tick(t) {
                const p = Math.min(1, (t - t0) / dur);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.round(target * eased);
                if (p < 1) requestAnimationFrame(tick);
            }
            requestAnimationFrame(tick);
        }

        const io = new IntersectionObserver(entries => {
            entries.forEach(en => {
                if (!en.isIntersecting) return;
                en.target.classList.add('revealed');
                en.target.querySelectorAll('.count-up').forEach(countUp);
                io.unobserve(en.target);
            });
        }, { threshold: 0.12 });

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.reveal').forEach(el => io.observe(el));
        });
    })();

    // ================================================================
    // #7 TOAST SYSTEM  (global: window.CatchToast)
    // ================================================================
    (function () {
        const region = document.getElementById('toast-region');
        const ICONS = {
            success: '<svg class="toast-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            error:   '<svg class="toast-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
            info:    '<svg class="toast-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        };
        function toast(message, type = 'info', life = 4000) {
            if (!region) { return; }
            const el = document.createElement('div');
            el.className = 'toast toast-' + (ICONS[type] ? type : 'info');
            el.setAttribute('role', 'status');
            el.style.setProperty('--toast-life', life + 'ms');
            el.innerHTML = (ICONS[type] || ICONS.info)
                + '<div class="flex-1 pr-1">' + String(message) + '</div>'
                + '<button class="toast-close transition -mr-1 -mt-0.5" style="color:var(--muted)" aria-label="Dismiss">'
                + '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>'
                + '<span class="toast-bar" aria-hidden="true"></span>';
            region.appendChild(el);
            requestAnimationFrame(() => el.classList.add('show'));
            let timer = setTimeout(dismiss, life);
            function dismiss() {
                clearTimeout(timer);
                el.classList.remove('show'); el.classList.add('hide');
                el.addEventListener('transitionend', () => el.remove(), { once: true });
                setTimeout(() => el.remove(), 600);
            }
            el.querySelector('.toast-close')?.addEventListener('click', dismiss);
            el.addEventListener('mouseenter', () => { clearTimeout(timer); const bar = el.querySelector('.toast-bar'); if (bar) bar.style.animationPlayState = 'paused'; });
            el.addEventListener('mouseleave', () => { timer = setTimeout(dismiss, 1500); const bar = el.querySelector('.toast-bar'); if (bar) bar.style.animationPlayState = 'running'; });
            return dismiss;
        }
        window.CatchToast = toast;
    })();

    // ================================================================
    // #7 STICKY HEADER CONDENSE + SCROLL PROGRESS  &  #4 CARD SPOTLIGHT
    // ================================================================
    (function () {
        const header   = document.getElementById('main-header');
        const progress = document.getElementById('scroll-progress');
        let ticking = false;
        function onScroll() {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                const y = window.scrollY || document.documentElement.scrollTop;
                if (header) header.classList.toggle('condensed', y > 12);
                if (progress) {
                    const h = document.documentElement.scrollHeight - window.innerHeight;
                    progress.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, y / h) : 0) + ')';
                }
                ticking = false;
            });
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // #4 Pointer-tracked spotlight on stat cards
        if (!window.matchMedia('(pointer: coarse)').matches) {
            document.addEventListener('pointermove', e => {
                const card = e.target.closest?.('.stat-card');
                if (!card) return;
                const r = card.getBoundingClientRect();
                card.style.setProperty('--mx', ((e.clientX - r.left) / r.width * 100) + '%');
                card.style.setProperty('--my', ((e.clientY - r.top) / r.height * 100) + '%');
            }, { passive: true });
        }
    })();

    // ================================================================
    // #6 MODAL ACCESSIBILITY  — Esc to close + focus trap
    // ================================================================
    (function () {
        const MODALS = ['payment-modal', 'status-modal', 'qr-fullscreen-modal'];
        function visibleModal() {
            for (const id of MODALS) {
                const m = document.getElementById(id);
                if (m && !m.classList.contains('hidden')) return m;
            }
            return null;
        }
        function focusables(m) {
            return Array.prototype.slice.call(
                m.querySelectorAll('a[href],button:not([disabled]),textarea:not([disabled]),input:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])')
            ).filter(el => el.offsetParent !== null);
        }
        document.addEventListener('keydown', e => {
            const m = visibleModal();
            if (!m) return;
            if (e.key === 'Escape') {
                const closeBtn = m.querySelector('[id^="close-"]');
                if (closeBtn) { closeBtn.click(); }
                else { m.classList.add('hidden'); document.body.style.overflow = ''; }
            } else if (e.key === 'Tab') {
                const f = focusables(m);
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                else if (!m.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
            }
        });
    })();

    // ================================================================
    // VIEW / NAV ROUTING  — single source of truth
    // ================================================================
    const _pageTitles  = { dashboard:{en:'Dashboard',zh:'儀表板',ja:'ダッシュボード'}, billing:{en:'Billing',zh:'帳務',ja:'請求'}, myclasses:{en:'My Classes',zh:'我的課程',ja:'マイクラス'}, inbox:{en:'Inbox',zh:'收件匣',ja:'受信トレイ'} };
    const _pageTitleEl = document.getElementById('page-title');
    const _views = {
        dashboard : document.getElementById('main-dashboard-content'),
        billing   : document.getElementById('billing-view-section'),
        myclasses : document.getElementById('my-classes-view-section'),
        inbox     : document.getElementById('inbox-section'),
    };

    function switchView(view) {
        const applyView = () => {
            // show / hide panels
            Object.entries(_views).forEach(([k, el]) => el?.classList.toggle('hidden', k !== view));
            // update active nav pill + a11y state
            document.querySelectorAll('.nav-item[data-view]').forEach(el => {
                const isActive = el.dataset.view === view;
                el.classList.toggle('active', isActive);
                if (isActive) el.setAttribute('aria-current', 'page');
                else el.removeAttribute('aria-current');
            });
            // update page title
            const lang = MemberLang.resolveCurrentLang();
            if (_pageTitleEl && _pageTitles[view]) {
                _pageTitleEl.textContent = _pageTitles[view][lang] || _pageTitles[view].en;
                _pageTitleEl.setAttribute('data-lang-en', _pageTitles[view].en);
                _pageTitleEl.setAttribute('data-lang-zh', _pageTitles[view].zh);
                _pageTitleEl.setAttribute('data-lang-ja', _pageTitles[view].ja || _pageTitles[view].en);
            }
        };

        // #3 Native View Transitions API — buttery cross-fade, graceful fallback
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (typeof document.startViewTransition === 'function' && !reduce) {
            document.startViewTransition(applyView);
        } else {
            applyView();
        }

        if (isMobile()) closeSidebar();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // expose for legacy callers and inline onclick handlers
    window.switchView = switchView;
    function setActiveNav(view) { switchView(view); }

    document.getElementById('nav-dashboard')?.addEventListener('click',          () => switchView('dashboard'));
    document.getElementById('view-billing-btn-desktop')?.addEventListener('click',() => switchView('billing'));
    document.getElementById('view-my-classes-btn-desktop')?.addEventListener('click', () => switchView('myclasses'));
    document.getElementById('inbox-btn')?.addEventListener('click',              () => switchView('inbox'));
    document.getElementById('back-to-dashboard-btn')?.addEventListener('click',  () => switchView('dashboard'));
    document.getElementById('back-to-dashboard-btn-myclasses')?.addEventListener('click', () => switchView('dashboard'));
    document.getElementById('back-to-dashboard-btn-inbox')?.addEventListener('click', () => switchView('dashboard'));

    // Desktop QR click → fullscreen
    document.getElementById('qr-sidebar-container')?.addEventListener('click', () => {
        const img = document.getElementById('qr-fullscreen-image');
        <?php if (!empty($member_details['old_card'])): ?>
        if (img) img.src = 'generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>';
        <?php endif; ?>
        const modal = document.getElementById('qr-fullscreen-modal');
        if (modal) { modal.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
    });

    // ================================================================
    // MAIN DASHBOARD LOGIC
    // ================================================================
    document.addEventListener('DOMContentLoaded', function() {

        const statusModal            = document.getElementById('status-modal');
        const closeStatusModalBtn    = document.getElementById('close-status-modal');
        const billingViewSection     = document.getElementById('billing-view-section');
        const mainDashboardContent   = document.getElementById('main-dashboard-content');
        const backToDashboardBtn     = document.getElementById('back-to-dashboard-btn');
        const madePaymentBtn         = document.getElementById('made-payment-btn');
        const bankTransferSubmitPaymentBtn = document.getElementById('bank-transfer-submit-payment-btn');
        const paymentModal           = document.getElementById('payment-modal');
        const closePaymentModalBtn   = document.getElementById('close-payment-modal');
        const paymentForm            = document.getElementById('payment-form');
        const paymentMethodBtns      = document.getElementById('payment-method-btns');
        const paymentMethodInput     = document.getElementById('payment_method_input');
        const lastFiveContainer      = document.getElementById('last-five-container');
        const lastFiveInput          = document.getElementById('last_five');
        function sanitizeLastFive(v) {
            return String(v == null ? '' : v).replace(/\D/g, '').slice(0, 5);
        }
        const inboxBtn               = document.getElementById('inbox-btn');
        const inboxBtnMobile         = document.getElementById('inbox-btn-mobile');
        const inboxSection           = document.getElementById('inbox-section');
        const backToDashboardBtnInbox= document.getElementById('back-to-dashboard-btn-inbox');
        const messageListContainer   = document.getElementById('message-list-container');
        const messageList            = document.getElementById('message-list');
        const messageViewer          = document.getElementById('message-viewer');
        const messageViewerPlaceholder = document.getElementById('message-viewer-placeholder');
        const messageViewerContent   = document.getElementById('message-viewer-content');
        const backToListBtn          = document.getElementById('back-to-list-btn');
        const unreadBadge            = document.getElementById('unread-badge');
        const unreadBadgeMobile      = document.getElementById('unread-badge-mobile');
        const viewBillingBtn         = document.getElementById('view-billing-btn');
        const myClassesViewSection   = document.getElementById('my-classes-view-section');
        const currentUserId          = <?php echo (int)$_SESSION['id']; ?>;

        function currentDashboardView() {
            if (!mainDashboardContent?.classList.contains('hidden')) return 'dashboard';
            if (!billingViewSection?.classList.contains('hidden')) return 'billing';
            if (!myClassesViewSection?.classList.contains('hidden')) return 'myclasses';
            return 'inbox';
        }

        // ── Language (ja selectable only via Profile Settings) ───────
        let currentLang = MemberLang.resolveCurrentLang();

        function updateLanguage() {
            currentLang = MemberLang.updateLanguage({
                dashboardToggle: true,
                onUpdate: function(lang) {
                    currentLang = lang;
                    const view = currentDashboardView();
                    if (_pageTitleEl && _pageTitles[view]) {
                        _pageTitleEl.textContent = _pageTitles[view][lang] || _pageTitles[view].en;
                    }
                }
            });
        }

        MemberLang.init({
            dashboardToggle: true,
            enSelectors: ['#lang-en-desktop', '#lang-en-mobile'],
            zhSelectors: ['#lang-zh-desktop', '#lang-zh-mobile'],
            onUpdate: function(lang) {
                currentLang = lang;
                const view = currentDashboardView();
                if (_pageTitleEl && _pageTitles[view]) {
                    _pageTitleEl.textContent = _pageTitles[view][lang] || _pageTitles[view].en;
                }
            }
        });
        currentLang = MemberLang.currentLang;

        // ── Booking notifications (coach-added / no-show) ─────────────
        const bookingNotifOverlay = document.getElementById('booking-notification-overlay');
        const bookingNotifClose = document.getElementById('booking-notification-close');
        const bookingNotifUnderstood = document.getElementById('booking-notification-understood');
        const bookingNotifRemind = document.getElementById('booking-notification-remind');

        function closeBookingNotification() {
            if (!bookingNotifOverlay) return;
            bookingNotifOverlay.style.opacity = '0';
            bookingNotifOverlay.style.transition = 'opacity 0.2s ease';
            document.body.style.overflow = '';
            setTimeout(() => bookingNotifOverlay.remove(), 200);
        }

        function saveBookingNotificationChoice(understood) {
            if (!bookingNotifOverlay) return;
            const fd = new FormData();
            fd.append('action', 'dismiss_booking_notification');
            fd.append('notification_id', bookingNotifOverlay.dataset.notificationId || '0');
            fd.append('understood', understood ? '1' : '0');
            fetch(window.location.pathname, { method: 'POST', body: fd }).catch(() => {});
            closeBookingNotification();
        }

        if (bookingNotifOverlay) {
            document.body.style.overflow = 'hidden';

            bookingNotifUnderstood?.addEventListener('click', () => saveBookingNotificationChoice(true));
            bookingNotifRemind?.addEventListener('click', () => saveBookingNotificationChoice(false));
            bookingNotifClose?.addEventListener('click', () => saveBookingNotificationChoice(false));

            bookingNotifOverlay.addEventListener('click', (e) => {
                if (e.target === bookingNotifOverlay) saveBookingNotificationChoice(false);
            });

            document.addEventListener('keydown', function bookingNotifEscHandler(e) {
                if (e.key !== 'Escape' || !document.getElementById('booking-notification-overlay')) return;
                document.removeEventListener('keydown', bookingNotifEscHandler);
                saveBookingNotificationChoice(false);
            });

            updateLanguage();
        }

        // ── Payment confirmation banner ─────────────────────────────────
        const paymentConfBanner = document.getElementById('payment-confirmation-banner');
        const paymentConfDismiss = document.getElementById('payment-confirmation-dismiss');
        const paymentConfGotIt = document.getElementById('payment-confirmation-got-it');

        function dismissPaymentConfirmationBanner(triggerBtn) {
            if (!paymentConfBanner || paymentConfBanner.dataset.dismissing === '1') return;
            paymentConfBanner.dataset.dismissing = '1';

            if (triggerBtn) triggerBtn.disabled = true;

            const paymentId = paymentConfBanner.dataset.paymentId || '0';
            const fd = new FormData();
            fd.append('action', 'dismiss_payment_confirmation');
            fd.append('payment_id', paymentId);

            fetch(window.location.pathname, { method: 'POST', body: fd })
                .catch(() => {})
                .finally(() => {
                    paymentConfBanner.style.opacity = '0';
                    paymentConfBanner.style.transition = 'opacity 0.2s ease';
                    setTimeout(() => paymentConfBanner.remove(), 200);
                });
        }

        paymentConfGotIt?.addEventListener('click', () => dismissPaymentConfirmationBanner(paymentConfGotIt));
        paymentConfDismiss?.addEventListener('click', () => dismissPaymentConfirmationBanner(paymentConfDismiss));

        // ── Member popup announcements ──────────────────────────────────
        const memberPopupOverlay = document.getElementById('member-popup-overlay');
        const memberPopupClose = document.getElementById('member-popup-close');
        const memberPopupNotInterested = document.getElementById('member-popup-not-interested');
        const memberPopupRemindLater = document.getElementById('member-popup-remind-later');

        function closeMemberPopup() {
            if (!memberPopupOverlay) return;
            memberPopupOverlay.style.opacity = '0';
            memberPopupOverlay.style.transition = 'opacity 0.2s ease';
            document.body.style.overflow = '';
            setTimeout(() => memberPopupOverlay.remove(), 200);
        }

        function saveMemberPopupChoice(permanent) {
            if (!memberPopupOverlay) return;
            const fd = new FormData();
            fd.append('action', 'dismiss_popup_announcement');
            fd.append('popup_id', memberPopupOverlay.dataset.popupId || '0');
            fd.append('show_frequency', memberPopupOverlay.dataset.showFrequency || 'once_per_login');
            fd.append('permanent', permanent ? '1' : '0');
            fetch(window.location.pathname, { method: 'POST', body: fd }).catch(() => {});
            closeMemberPopup();
        }

        if (memberPopupOverlay) {
            document.body.style.overflow = 'hidden';

            memberPopupNotInterested?.addEventListener('click', () => saveMemberPopupChoice(true));
            memberPopupRemindLater?.addEventListener('click', () => {
                const url = memberPopupRemindLater.dataset.primaryUrl;
                saveMemberPopupChoice(false);
                if (url) {
                    window.location.href = url;
                }
            });
            memberPopupClose?.addEventListener('click', () => saveMemberPopupChoice(false));

            memberPopupOverlay.addEventListener('click', (e) => {
                if (e.target === memberPopupOverlay) saveMemberPopupChoice(false);
            });

            document.addEventListener('keydown', function memberPopupEscHandler(e) {
                if (e.key !== 'Escape' || !document.getElementById('member-popup-overlay')) return;
                document.removeEventListener('keydown', memberPopupEscHandler);
                saveMemberPopupChoice(false);
            });

            updateLanguage();
        }

        // ── View toggling (routed through switchView above) ────────────
        // Legacy hidden button kept for JS compatibility
        if (viewBillingBtn) viewBillingBtn.addEventListener('click', () => switchView('billing'));

        // ── Payment modal ─────────────────────────────────────────────
        const paymentPlansData = <?php echo json_encode($payment_membership_plans, JSON_UNESCAPED_UNICODE); ?>;
        const paymentFromDate = <?php echo json_encode($payment_from_date); ?>;
        const paymentCurrentPlanId = <?php echo json_encode($payment_current_plan_id); ?>;
        const paymentPlanCategory = <?php echo json_encode($payment_plan_category); ?>;
        const paymentPlanPicker = document.getElementById('payment-plan-picker');
        const paymentPlanIdInput = document.getElementById('payment_plan_id');
        const paymentMembershipTypeInput = document.getElementById('payment_membership_type');
        const paymentStartDateInput = document.getElementById('payment_start_date');
        const paymentEndDateInput = document.getElementById('payment_end_date');
        const paymentFromDisplay = document.getElementById('payment-from-display');
        const paymentUntilDisplay = document.getElementById('payment-until-display');
        const amountInput = document.getElementById('amount');

        const DURATION_ORDER = [30, 90, 180, 365];
        const DURATION_LABELS = {
            en: { 30: '1 Mo', 90: '3 Mo', 180: '6 Mo', 365: '1 Yr' },
            zh: { 30: '1 個月', 90: '3 個月', 180: '6 個月', 365: '1 年' }
        };
        const CHILD_GROUP_LABELS = {
            'Full-Week Training Pass': { en: 'Full Week', zh: '全週' },
            'Weekday Training Pass': { en: 'Weekdays', zh: '平日' },
            'Weekend Training Pass': { en: 'Weekends', zh: '假日' }
        };
        const CHILD_GROUP_ORDER = ['Full-Week Training Pass', 'Weekday Training Pass', 'Weekend Training Pass'];
        const UNLIMITED_PLAN_NAME = 'BJJ/WRESTLING/NO GI／JUDO';

        function computePlanEndDate(startDateStr, durationDays) {
            if (!startDateStr || !durationDays) return '';
            const d = new Date(startDateStr + 'T12:00:00');
            d.setDate(d.getDate() + Number(durationDays));
            return d.toISOString().slice(0, 10);
        }

        function formatPlanDate(dateStr) {
            if (!dateStr) return '—';
            const d = new Date(dateStr + 'T12:00:00');
            const locale = currentLang === 'zh' ? 'zh-TW' : (currentLang === 'ja' ? 'ja-JP' : 'en-US');
            return d.toLocaleDateString(locale, { year: 'numeric', month: 'short', day: 'numeric' });
        }

        function durationLabel(days) {
            const map = DURATION_LABELS[currentLang] || DURATION_LABELS.en;
            return map[days] || (days + 'd');
        }

        function planDisplayName(plan) {
            if (paymentPlanCategory === 'Child') {
                const grp = CHILD_GROUP_LABELS[plan.plan_name];
                return grp ? (grp[currentLang] || grp.en) : plan.plan_name;
            }
            if (parseInt(plan.class_pass, 10) === 1) {
                return currentLang === 'zh' ? (plan.plan_name_zh || plan.plan_name) : plan.plan_name;
            }
            return currentLang === 'zh' ? '不限堂數' : 'Unlimited';
        }

        function updatePaymentPeriodDisplay(endDate) {
            paymentFromDisplay.textContent = formatPlanDate(paymentFromDate);
            paymentStartDateInput.value = paymentFromDate;
            paymentUntilDisplay.textContent = endDate ? formatPlanDate(endDate) : '—';
            paymentEndDateInput.value = endDate || '';
        }

        function selectPaymentPlan(planId) {
            const plan = paymentPlansData.find(p => parseInt(p.id, 10) === parseInt(planId, 10));
            if (!plan) return;

            paymentPlanIdInput.value = plan.id;
            paymentMembershipTypeInput.value = plan.plan_name;
            const endDate = computePlanEndDate(paymentFromDate, plan.duration_days);
            updatePaymentPeriodDisplay(endDate);
            amountInput.value = Math.round(parseFloat(plan.price));

            document.querySelectorAll('.plan-option, .plan-pass-card').forEach(el => {
                el.classList.toggle('selected', el.dataset.planId === String(plan.id));
            });
        }

        function renderPaymentPlanPicker() {
            if (!paymentPlanPicker) return;
            paymentPlanPicker.innerHTML = '';

            const popularBadge = currentLang === 'zh'
                ? '<span class="plan-popular-badge">最受歡迎</span>'
                : '<span class="plan-popular-badge">Most Popular</span>';

            if (paymentPlanCategory === 'Child') {
                CHILD_GROUP_ORDER.forEach(groupName => {
                    const groupPlans = paymentPlansData.filter(p => p.plan_name === groupName);
                    if (!groupPlans.length) return;
                    const label = CHILD_GROUP_LABELS[groupName];
                    const groupTitle = label ? (label[currentLang] || label.en) : groupName;

                    const row = document.createElement('div');
                    row.innerHTML = `<p class="plan-group-label">${groupTitle}</p>`;
                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-4 gap-2';

                    DURATION_ORDER.forEach(days => {
                        const plan = groupPlans.find(p => parseInt(p.duration_days, 10) === days);
                        if (!plan) return;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'plan-option';
                        btn.dataset.planId = plan.id;
                        btn.innerHTML = `${parseInt(days, 10) === 90 ? popularBadge : ''}<span>${durationLabel(days)}</span><span class="plan-price">$${Math.round(parseFloat(plan.price)).toLocaleString()}</span>`;
                        btn.addEventListener('click', () => selectPaymentPlan(plan.id));
                        grid.appendChild(btn);
                    });

                    row.appendChild(grid);
                    paymentPlanPicker.appendChild(row);
                });
            } else {
                const unlimitedPlans = paymentPlansData.filter(p => p.plan_name === UNLIMITED_PLAN_NAME);
                if (unlimitedPlans.length) {
                    const row = document.createElement('div');
                    row.innerHTML = `<p class="plan-group-label">${currentLang === 'zh' ? '不限堂數' : 'Unlimited'}</p>`;
                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-4 gap-2';

                    DURATION_ORDER.forEach(days => {
                        const plan = unlimitedPlans.find(p => parseInt(p.duration_days, 10) === days);
                        if (!plan) return;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'plan-option';
                        btn.dataset.planId = plan.id;
                        btn.innerHTML = `${parseInt(days, 10) === 90 ? popularBadge : ''}<span>${durationLabel(days)}</span><span class="plan-price">$${Math.round(parseFloat(plan.price)).toLocaleString()}</span>`;
                        btn.addEventListener('click', () => selectPaymentPlan(plan.id));
                        grid.appendChild(btn);
                    });

                    row.appendChild(grid);
                    paymentPlanPicker.appendChild(row);
                }

                const passPlans = paymentPlansData.filter(p => parseInt(p.class_pass, 10) === 1);
                passPlans.forEach(plan => {
                    const card = document.createElement('button');
                    card.type = 'button';
                    card.className = 'plan-pass-card w-full text-left transition';
                    card.dataset.planId = plan.id;
                    const passTitle = planDisplayName(plan);
                    const passSub = currentLang === 'zh' ? '90 天有效 · 10 堂' : '90 days · 10 classes';
                    card.innerHTML = `
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold" style="color:#f1f5f9">${passTitle}</p>
                                <p class="text-[11px] mt-0.5" style="color:rgba(148,163,184,.7)">${passSub}</p>
                            </div>
                            <p class="text-sm font-bold text-gold-soft/90">$${Math.round(parseFloat(plan.price)).toLocaleString()}</p>
                        </div>`;
                    card.addEventListener('click', () => selectPaymentPlan(plan.id));
                    paymentPlanPicker.appendChild(card);
                });
            }

            updatePaymentPeriodDisplay('');
            const defaultId = paymentCurrentPlanId
                || paymentPlansData.find(p => parseInt(p.duration_days, 10) === 90 && parseInt(p.class_pass, 10) === 0)?.id
                || paymentPlansData[0]?.id;
            if (defaultId) selectPaymentPlan(defaultId);
        }

        if (lastFiveInput) {
            lastFiveInput.addEventListener('input', () => {
                lastFiveInput.value = sanitizeLastFive(lastFiveInput.value);
            });
        }

        function resetPaymentModal() {
            paymentForm?.reset();
            paymentMethodInput.value = '';
            document.querySelectorAll('.payment-btn').forEach(b => b.classList.remove('payment-btn-selected'));
            lastFiveContainer.classList.add('hidden');
            document.getElementById('last_five').required = false;
            renderPaymentPlanPicker();
        }

        function openPaymentModal() {
            resetPaymentModal();
            paymentModal.classList.remove('hidden');
        }
        if (madePaymentBtn) madePaymentBtn.addEventListener('click', openPaymentModal);
        if (bankTransferSubmitPaymentBtn) bankTransferSubmitPaymentBtn.addEventListener('click', openPaymentModal);
        if (closePaymentModalBtn) closePaymentModalBtn.addEventListener('click', () => paymentModal.classList.add('hidden'));
        paymentModal?.addEventListener('click', e => { if (e.target === paymentModal) paymentModal.classList.add('hidden'); });

        if (paymentMethodBtns) {
            paymentMethodBtns.addEventListener('click', e => {
                const btn = e.target.closest('.payment-btn');
                if (!btn) return;
                paymentMethodInput.value = btn.dataset.value;
                document.querySelectorAll('.payment-btn').forEach(b => b.classList.remove('payment-btn-selected'));
                btn.classList.add('payment-btn-selected');
                const isBT = btn.dataset.value === 'Bank Transfer';
                lastFiveContainer.classList.toggle('hidden', !isBT);
                document.getElementById('last_five').required = isBT;
            });
        }

        if (paymentForm) {
            let paymentSubmitting = false;
            const paymentSubmitBtn = paymentForm.querySelector('button[type="submit"]');
            paymentForm.addEventListener('submit', function(e) {
                e.preventDefault();
                if (paymentSubmitting) return;
                if (!paymentMethodInput.value) { showStatus(MemberLang.msg('please_select_payment_method', currentLang), false); return; }
                if (!paymentPlanIdInput.value) {
                    showStatus(currentLang === 'zh' ? '請選擇會籍方案。' : 'Please select a membership plan.', false);
                    return;
                }
                paymentSubmitting = true;
                if (paymentSubmitBtn) { paymentSubmitBtn.disabled = true; paymentSubmitBtn.classList.add('btn-loading'); }
                const fd = new FormData(this);
                fd.append('action', 'submit_payment');
                fetch(window.location.pathname, { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    paymentModal.classList.add('hidden');
                    showStatus(data.message, data.success);
                    if (data.success) resetPaymentModal();
                }).catch(() => { paymentModal.classList.add('hidden'); showStatus('A network error occurred.', false); })
                .finally(() => {
                    paymentSubmitting = false;
                    if (paymentSubmitBtn) { paymentSubmitBtn.disabled = false; paymentSubmitBtn.classList.remove('btn-loading'); }
                });
            });
        }

        // ── Status feedback → now a non-blocking toast (#7) ───────────
        function showStatus(message, isSuccess) {
            if (window.CatchToast) { window.CatchToast(message, isSuccess ? 'success' : 'error'); return; }
            // Fallback to the legacy modal if the toast layer is unavailable
            const icon = isSuccess
                ? `<svg class="w-14 h-14 text-green-500 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
                : `<svg class="w-14 h-14 text-red-500 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
            document.getElementById('status-modal-content').innerHTML = icon + `<p class="text-base font-medium ${isSuccess ? 'text-green-400' : 'text-red-400'}">${message}</p>`;
            statusModal.classList.remove('hidden');
        }
        closeStatusModalBtn?.addEventListener('click', () => statusModal.classList.add('hidden'));
        statusModal?.addEventListener('click', e => { if (e.target === statusModal) statusModal.classList.add('hidden'); });

        // ── Mobile menu compat (no-op in new design) ──────────────────
        const _mm = document.getElementById('mobile-menu');
        const _mo = document.getElementById('mobile-menu-overlay');
        const _mb = document.getElementById('mobile-menu-button');
        const _mc = document.getElementById('close-mobile-menu');
        function toggleMenu() { _mm?.classList.toggle('open'); _mm?.classList.toggle('hidden'); _mo?.classList.toggle('hidden'); }
        _mb?.addEventListener('click', toggleMenu);
        _mc?.addEventListener('click', toggleMenu);
        _mo?.addEventListener('click', toggleMenu);

        // ── Mobile timetable tabs ─────────────────────────────────────
        const dayTabs   = document.querySelectorAll('.day-tab');
        const dayPanels = document.querySelectorAll('.day-panel');
        const todayName = new Date().toLocaleDateString('en-US', { weekday: 'long' });

        function activateTab(day) {
            dayTabs.forEach(tab => {
                const sel = tab.dataset.day === day;
                tab.classList.toggle('active-tab', sel);
                tab.classList.toggle('border-accent', sel);
                tab.classList.toggle('text-accent', sel);
                tab.classList.toggle('border-transparent', !sel);
                tab.style.color = sel ? '' : 'var(--muted)';
            });
            dayPanels.forEach(p => p.classList.toggle('hidden', p.id !== `day-panel-${day}`));
        }
        dayTabs.forEach(tab => tab.addEventListener('click', () => activateTab(tab.dataset.day)));
        const defaultDay = document.querySelector(`.day-tab[data-day="${todayName}"]`) ? todayName : (dayTabs[0]?.dataset.day || null);
        if (defaultDay) activateTab(defaultDay);

        // ── Inbox ─────────────────────────────────────────────────────
        inboxBtnMobile?.addEventListener('click', () => { toggleMenu(); switchView('inbox'); });

        backToDashboardBtnInbox?.addEventListener('click', () => {
            switchView('dashboard');
            messageViewerContent?.classList.add('hidden');
            messageViewerPlaceholder?.classList.remove('hidden');
        });

        backToListBtn?.addEventListener('click', () => {
            messageViewer?.classList.add('hidden');
            messageViewer?.classList.remove('flex');
            messageListContainer?.classList.remove('hidden');
        });

        function appendMessageToThread(msg) {
            const tc = messageViewerContent?.querySelector('.inbox-thread-scroll');
            if (!tc) return;
            const isMine = msg.sender_id == currentUserId;
            const pic = msg.profile_picture_url || `https://placehold.co/32x32/4536C9/ffffff?text=${encodeURIComponent(msg.sender_name.charAt(0))}`;
            const dt  = new Date(msg.created_at).toLocaleString(MemberLang.localeForLang(currentLang), { month:'short', day:'numeric', hour:'2-digit', minute:'2-digit', hour12:true });
            tc.insertAdjacentHTML('beforeend', `
                <div class="flex items-end gap-2 ${isMine ? 'flex-row-reverse' : ''}">
                    <img src="${pic}" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                    <div class="max-w-xs sm:max-w-sm">
                        <div class="px-4 py-2.5 ${isMine ? 'bg-accent text-white rounded-2xl rounded-br-sm' : 'rounded-2xl rounded-bl-sm'}" style="${isMine ? '' : 'background:rgba(255,255,255,.8);color:var(--ink);border:1px solid var(--line-dark)'}">
                            <div class="prose prose-sm max-w-none text-inherit">${msg.body}</div>
                        </div>
                        <p class="text-xs mt-1 px-1 ${isMine ? 'text-right' : ''}" style="color:var(--faint)">${msg.sender_name}, ${dt}</p>
                    </div>
                </div>`);
            tc.scrollTop = tc.scrollHeight;
        }

        function renderThread(msgs, origRecipientId) {
            let html = '<div class="inbox-thread-scroll flex-grow overflow-y-auto p-4 space-y-4">';
            msgs.forEach(msg => {
                const isMine = msg.sender_id == currentUserId;
                const pic    = msg.profile_picture_url || `https://placehold.co/32x32/4536C9/ffffff?text=${encodeURIComponent(msg.sender_name.charAt(0))}`;
                const dt     = new Date(msg.created_at).toLocaleString(MemberLang.localeForLang(currentLang), { month:'short', day:'numeric', hour:'2-digit', minute:'2-digit', hour12:true });
                html += `<div class="flex items-end gap-2 ${isMine ? 'flex-row-reverse' : ''}">
                    <img src="${pic}" class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                    <div class="max-w-xs sm:max-w-sm">
                        <div class="px-4 py-2.5 ${isMine ? 'bg-accent text-white rounded-2xl rounded-br-sm' : 'rounded-2xl rounded-bl-sm'}" style="${isMine ? '' : 'background:rgba(255,255,255,.8);color:var(--ink);border:1px solid var(--line-dark)'}">
                            <div class="prose prose-sm max-w-none text-inherit">${msg.body}</div>
                        </div>
                        <p class="text-xs mt-1 px-1 ${isMine ? 'text-right' : ''}" style="color:var(--faint)">${msg.sender_name}, ${dt}</p>
                    </div>
                </div>`;
            });
            html += '</div>';

            const header = `<div class="flex-shrink-0 px-5 py-3.5 flex justify-between items-center" style="background:rgba(240,239,247,0.9);border-bottom:1px solid var(--line-dark);">
                <div>
                    <h3 class="font-bold text-sm" style="color:var(--ink)">${msgs[0]?.subject || 'Conversation'}</h3>
                    <p class="text-xs mt-0.5" style="color:var(--muted)">${msgs.length} messages</p>
                </div>
                <button class="delete-message-btn text-xs font-semibold px-3 py-1.5 rounded-lg transition" style="background:rgba(239,68,68,.1);color:#dc2626;border:1px solid rgba(239,68,68,.25)" data-recipient-id="${origRecipientId}">
                    <span class="lang" data-lang-en="Delete Thread" data-lang-zh="刪除對話">Delete Thread</span>
                </button>
            </div>`;

            const reply = `<div class="flex-shrink-0 p-4" style="background:rgba(240,239,247,0.9);border-top:1px solid var(--line-dark);">
                <form id="reply-form">
                    <input type="hidden" name="original_recipient_id" value="${origRecipientId}">
                    <div class="flex gap-2 items-end">
                        <textarea name="reply_body" rows="2" placeholder="${MemberLang.msg('type_your_reply', currentLang)}" required
                                  class="flex-1 px-3 py-2 rounded-xl text-sm resize-none transition"
                                  style="background:rgba(255,255,255,.8);color:var(--ink);border:1px solid var(--line-dark);outline:none;"></textarea>
                        <button type="submit" class="btn-lux btn-crimson flex-shrink-0 px-4 py-2 rounded-xl text-sm transition flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span class="hidden sm:inline lang" data-lang-en="Send" data-lang-zh="發送">Send</span>
                        </button>
                    </div>
                </form>
            </div>`;

            messageViewerContent.innerHTML = header + html + reply;
            messageViewerPlaceholder.classList.add('hidden');
            messageViewerContent.classList.remove('hidden');
            messageViewerContent.style.display = 'flex';
            messageViewerContent.style.flexDirection = 'column';

            const tc = messageViewerContent.querySelector('.inbox-thread-scroll');
            if (tc) tc.scrollTop = tc.scrollHeight;

            document.getElementById('reply-form')?.addEventListener('submit', handleReplySubmit);
            messageViewerContent.querySelector('.delete-message-btn')?.addEventListener('click', handleDeleteThread);
            updateLanguage();
        }

        // #5 Skeleton placeholder shown while a thread loads
        function showThreadSkeleton() {
            if (!messageViewerContent) return;
            messageViewerPlaceholder?.classList.add('hidden');
            messageViewerContent.classList.remove('hidden');
            messageViewerContent.style.display = 'flex';
            messageViewerContent.style.flexDirection = 'column';
            const bubble = (mine) => `
                <div class="flex items-end gap-2 ${mine ? 'flex-row-reverse' : ''}">
                    <div class="skeleton skeleton-avatar flex-shrink-0"></div>
                    <div class="space-y-2 ${mine ? 'items-end' : ''}" style="width:min(60%,16rem)">
                        <div class="skeleton" style="height:2.6rem;border-radius:1rem;"></div>
                        <div class="skeleton skeleton-line" style="width:40%"></div>
                    </div>
                </div>`;
            messageViewerContent.innerHTML = `
                <div class="flex-shrink-0 px-5 py-3.5" style="background:rgba(6,6,13,0.8);border-bottom:1px solid rgba(255,255,255,0.065);">
                    <div class="skeleton skeleton-line" style="width:45%;height:0.9rem;"></div>
                </div>
                <div class="flex-grow overflow-hidden p-4 space-y-4">
                    ${bubble(false)}${bubble(true)}${bubble(false)}
                </div>`;
        }

        function handleReplySubmit(e) {
            e.preventDefault();
            const form = e.target;
            const fd   = new FormData(form);
            fd.append('action', 'reply_message');
            const textarea = form.querySelector('textarea[name="reply_body"]');
            const btn      = form.querySelector('button[type="submit"]');
            btn.disabled = true; btn.classList.add('btn-loading');
            fetch(window.location.pathname, { method:'POST', body:fd })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false; btn.classList.remove('btn-loading'); updateLanguage();
                if (data.success && data.newMessage) { appendMessageToThread(data.newMessage); textarea.value = ''; }
                else showStatus(data.message || 'Error sending reply.', false);
            }).catch(() => { showStatus('Network error.', false); btn.disabled = false; btn.classList.remove('btn-loading'); updateLanguage(); });
        }

        function handleDeleteThread(e) {
            e.preventDefault();
            const btn = e.target.closest('.delete-message-btn');
            if (!btn) return;
            const rid = btn.dataset.recipientId;
            if (!confirm(MemberLang.msg('delete_conversation', currentLang))) return;
            const fd = new FormData();
            fd.append('action', 'delete_message');
            fd.append('recipient_id', rid);
            fetch(window.location.pathname, { method:'POST', body:fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    messageList.querySelector(`.message-item[data-recipient-id="${rid}"]`)?.remove();
                    messageViewerContent.style.display = '';
                    messageViewerContent.classList.add('hidden');
                    messageViewerPlaceholder.classList.remove('hidden');
                    updateLanguage();
                    _updateBadge(unreadBadge, -1);
                    _updateBadge(unreadBadgeMobile, -1);
                } else { alert(data.message || 'Failed to delete.'); }
            }).catch(() => alert('Network error.'));
        }

        function _updateBadge(el, delta) {
            if (!el) return;
            const c = parseInt(el.textContent || 0) + delta;
            if (c <= 0) el.parentElement?.classList.add('hidden');
            else el.textContent = c;
        }

        function markThreadAsRead(rid) {
            const fd = new FormData();
            fd.append('action', 'mark_as_read');
            fd.append('recipient_id', rid);
            fetch(window.location.pathname, { method:'POST', body:fd })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.marked_read_count > 0) {
                    const n = data.marked_read_count;
                    _updateBadge(unreadBadge, -n);
                    _updateBadge(unreadBadgeMobile, -n);
                    const item = messageList.querySelector(`.message-item[data-recipient-id="${rid}"]`);
                    if (item) {
                        item.dataset.hasUnread = '0';
                        item.classList.remove('unread');
                        const p0 = item.querySelector('p:first-child');
                        const p1 = item.querySelector('p:nth-child(2)');
                        if (p0) { p0.classList.replace('font-bold','font-medium'); p0.style.color = 'var(--muted)'; }
                        if (p1) { p1.style.color = 'var(--faint)'; p1.style.fontWeight = '400'; }
                    }
                }
            });
        }

        messageList?.addEventListener('click', e => {
            const item = e.target.closest('.message-item');
            if (!item) return;
            const rid      = item.dataset.recipientId;
            const hasUnread = item.dataset.hasUnread === '1';
            if (window.innerWidth < 768) {
                messageListContainer?.classList.add('hidden');
                messageViewer?.classList.remove('hidden');
                messageViewer?.classList.add('flex');
            }
            showThreadSkeleton();
            const fd = new FormData();
            fd.append('action', 'get_message_thread');
            fd.append('recipient_id', rid);
            fetch(window.location.pathname, { method:'POST', body:fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) { renderThread(data.thread, rid); if (hasUnread) markThreadAsRead(rid); }
                else showStatus(data.message || 'Could not load conversation.', false);
            }).catch(() => showStatus('Network error.', false));
        });

        // ── Initial setup ─────────────────────────────────────────────
        updateLanguage();

        // ── Mobile / Desktop QR → fullscreen ─────────────────────────
        <?php if (isset($member_details['old_card']) && !empty($member_details['old_card'])): ?>
        const mobileQrContainer = document.getElementById('mobile-qr-container');
        const qrFullscreenModal = document.getElementById('qr-fullscreen-modal');
        const qrFullscreenImage = document.getElementById('qr-fullscreen-image');
        const closeQrFullscreen = document.getElementById('close-qr-fullscreen');
        const qrSrc = 'generate_qr.php?card=<?php echo urlencode($member_details['old_card']); ?>';
        if (qrFullscreenImage) qrFullscreenImage.src = qrSrc;
        function openQr() { qrFullscreenModal?.classList.remove('hidden'); document.body.style.overflow='hidden'; }
        function closeQr() { qrFullscreenModal?.classList.add('hidden'); document.body.style.overflow=''; }
        mobileQrContainer?.addEventListener('click', openQr);
        closeQrFullscreen?.addEventListener('click', closeQr);
        qrFullscreenModal?.addEventListener('click', e => { if (e.target===qrFullscreenModal) closeQr(); });
        document.addEventListener('keydown', e => { if (e.key==='Escape' && !qrFullscreenModal?.classList.contains('hidden')) closeQr(); });
        <?php endif; ?>

        // ── Booking / Cancel / Waitlist ───────────────────────────────
        // Swap every timetable card for a given class+date to the "booked" state
        function _swapToCancel(cid, date, bookingId) {
            // Desktop cards inside the 7-col grid
            document.querySelectorAll(`.grid.grid-cols-7 [data-class-id="${cid}"][data-booking-date="${date}"]`).forEach(card => {
                card.classList.remove('border-white/10','border-slate-600/45','opacity-80','border-amber-400/35');
                card.classList.add('border-emerald-400/35');
                const wrap = card.querySelector('.slot-action');
                if (wrap) wrap.innerHTML = `<button class="cancel-btn w-full py-2 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-red-500/[0.08] text-red-300/95 hover:bg-red-500/15 border border-red-400/25 transition" data-booking-id="${bookingId}" data-class-id="${cid}" data-booking-date="${date}"><span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span></button>`;
                const cap = card.querySelector('.cap-count');
                if (cap) { const m = cap.textContent.match(/(\d+)\s*\/\s*(\d+)/); if (m) cap.textContent = `${+m[1]+1} / ${m[2]}`; }
            });
            // Mobile cards inside day panels
            document.querySelectorAll(`.day-panel [data-class-id="${cid}"][data-booking-date="${date}"]`).forEach(card => {
                card.classList.remove('border-white/10','border-slate-600/40','opacity-85','border-amber-400/35');
                card.classList.add('border-emerald-400/35');
                const wrap = card.querySelector('.slot-action');
                if (wrap) {
                    const btn = wrap.querySelector('.book-btn, .waitlist-btn');
                    if (btn) btn.outerHTML = `<button class="cancel-btn text-xs font-semibold px-3.5 py-2 rounded-lg bg-red-500/[0.08] text-red-300/95 border border-red-400/25 hover:bg-red-500/15 transition" data-booking-id="${bookingId}" data-class-id="${cid}" data-booking-date="${date}"><span class="lang" data-lang-en="Cancel" data-lang-zh="取消">Cancel</span></button>`;
                    const cap = wrap.querySelector('.cap-count');
                    if (cap) { const m = cap.textContent.match(/(\d+)\s*\/\s*(\d+)/); if (m) cap.textContent = `${+m[1]+1}/${m[2]}`; }
                }
            });
        }

        // Swap every timetable card for a given class+date back to the "book" state
        function _swapToBook(cid, date) {
            document.querySelectorAll(`.grid.grid-cols-7 [data-class-id="${cid}"][data-booking-date="${date}"]`).forEach(card => {
                card.classList.remove('border-emerald-400/35');
                card.classList.add('border-white/10');
                const wrap = card.querySelector('.slot-action');
                if (wrap) wrap.innerHTML = `<button class="book-btn btn-lux btn-crimson w-full py-2 rounded-lg text-[10px] uppercase tracking-wider transition" data-class-id="${cid}" data-booking-date="${date}"><span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span></button>`;
                const cap = card.querySelector('.cap-count');
                if (cap) { const m = cap.textContent.match(/(\d+)\s*\/\s*(\d+)/); if (m && +m[1]>0) cap.textContent = `${+m[1]-1} / ${m[2]}`; }
            });
            document.querySelectorAll(`.day-panel [data-class-id="${cid}"][data-booking-date="${date}"]`).forEach(card => {
                card.classList.remove('border-emerald-400/35');
                card.classList.add('border-white/10');
                const wrap = card.querySelector('.slot-action');
                if (wrap) {
                    const btn = wrap.querySelector('.cancel-btn');
                    if (btn) btn.outerHTML = `<button class="book-btn btn-lux btn-crimson text-xs px-4 py-2 rounded-lg transition" data-class-id="${cid}" data-booking-date="${date}"><span class="lang" data-lang-en="Book" data-lang-zh="預約">Book</span></button>`;
                    const cap = wrap.querySelector('.cap-count');
                    if (cap) { const m = cap.textContent.match(/(\d+)\s*\/\s*(\d+)/); if (m && +m[1]>0) cap.textContent = `${+m[1]-1}/${m[2]}`; }
                }
            });
        }

        document.addEventListener('click', function(e) {
            const target = e.target.closest('.book-btn, .cancel-btn, .waitlist-btn');
            if (!target) return;
            if (!e.target.closest('#booking-section, #my-bookings-section')) return;
            e.preventDefault();

            const isCancel   = target.classList.contains('cancel-btn');
            const isWaitlist = target.classList.contains('waitlist-btn');
            const action     = isCancel ? 'cancel_booking' : 'book_class';
            const cid  = target.dataset.classId;
            const date = target.dataset.bookingDate;
            const bid  = target.dataset.bookingId;

            const msg = isCancel
                ? MemberLang.msg('confirm_cancel', currentLang)
                : (isWaitlist ? MemberLang.msg('confirm_waitlist', currentLang) : MemberLang.msg('confirm_booking', currentLang));
            if (!window.confirm(msg)) return;

            const fd = new FormData();
            fd.append('action', action);
            if (isCancel) {
                if (!bid) { showStatus('Booking info not found. Please refresh.', false); return; }
                fd.append('booking_id', bid);
            }
            fd.append('class_id', cid || '');
            fd.append('booking_date', date || '');

            target.disabled = true;
            const orig = target.innerHTML;
            target.classList.add('btn-loading');

            fetch(window.location.pathname, { method:'POST', body:fd })
            .then(r => r.json())
            .then(data => {
                showStatus(data.message, data.success);
                if (!data.success) { target.disabled = false; target.classList.remove('btn-loading'); target.innerHTML = orig; return; }

                if (isCancel) {
                    // Remove the booking card from My Upcoming Bookings
                    const bookingCard = target.closest('#my-bookings-section .dash-card');
                    if (bookingCard) bookingCard.remove();
                    // Flip timetable button back to Book
                    if (cid && date) _swapToBook(cid, date);
                    // Empty state check
                    const remaining = document.querySelectorAll('#my-bookings-section .dash-card');
                    if (remaining.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'dash-card p-10 text-center';
                        empty.innerHTML = `<svg class="w-10 h-10 mx-auto mb-3" style="color:var(--faint)" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><p style="color:var(--muted)">${MemberLang.msg('no_upcoming_bookings', currentLang)}</p>`;
                        document.querySelector('#my-bookings-section .space-y-2\\.5')?.replaceWith(empty);
                    }
                } else if (data.booking_id) {
                    // Flip timetable button to Cancel immediately
                    _swapToCancel(cid, date, data.booking_id);
                } else {
                    // Waitlisted — reload to show correct state
                    setTimeout(() => window.location.reload(), 1500);
                }
                updateLanguage();
            }).catch(() => { showStatus('Network error.', false); target.disabled = false; target.classList.remove('btn-loading'); target.innerHTML = orig; });
        });

    }); // end DOMContentLoaded
    </script>
</body>
</html>

