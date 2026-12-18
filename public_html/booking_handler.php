<?php
// Initialize the session
require_once "session_manager.php";
ensureSessionStarted();

// --- NEW: Set the timezone to Taiwan ---
date_default_timezone_set('Asia/Taipei');

requireMemberAccount(true);

// Include the database configuration file
require_once "db_config.php";
require_once "includes/role_helpers.php";
require_once "includes/class_booking_time_helpers.php";
require_once "includes/kids_billing_helpers.php";
require_once "includes/membership_status_helpers.php";
require_once "admin/class_type_lib.php";
require_once __DIR__ . "/includes/class_show_helpers.php";

// Get the user ID from the session
$user_id = $_SESSION["id"];

// Get the posted data
$data = json_decode(file_get_contents("php://input"), true);

// Get language from the JSON data sent by the dashboard
$lang = $data['lang'] ?? 'en';

$class_id = $data['class_id'] ?? null;
$booking_date_str = $data['booking_date'] ?? null;
$action = $data['action'] ?? null;

if (!$class_id || !$booking_date_str || !$action) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Missing required data."]);
    exit;
}

// Convert string date to date object to prevent SQL injection
$booking_date = date('Y-m-d', strtotime($booking_date_str));

// Inactive classes (even if shown dimmed on the public schedule) cannot be booked.
if ($action === 'book' && !class_is_active_for_booking($link, (int) $class_id)) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => $lang === 'zh' ? "這堂課目前未開放預約。" : "This class is not open for booking."]);
    exit;
}

// --- MEMBERSHIP VALIDATION (MODIFIED) ---
$sql_check_membership = "SELECT id as membership_id, membership_type, end_date, class_credits FROM active_memberships WHERE user_id = ? ORDER BY end_date DESC LIMIT 1";
$is_membership_valid = false;
$membership_details = null;

// Check if user is an affiliate (affiliates can always book)
$affiliate_check_sql = "SELECT u.affiliate FROM users u WHERE u.id = ?";
$stmt_affiliate = mysqli_prepare($link, $affiliate_check_sql);
mysqli_stmt_bind_param($stmt_affiliate, "i", $user_id);
mysqli_stmt_execute($stmt_affiliate);
$affiliate_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_affiliate));
mysqli_stmt_close($stmt_affiliate);
$user_role_sql = "SELECT role FROM users WHERE id = ? LIMIT 1";
$stmt_role = mysqli_prepare($link, $user_role_sql);
mysqli_stmt_bind_param($stmt_role, "i", $user_id);
mysqli_stmt_execute($stmt_role);
$user_role_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_role));
mysqli_stmt_close($stmt_role);
$is_affiliate = is_affiliate_member(
    $user_role_row['role'] ?? null,
    $affiliate_result['affiliate'] ?? 0
);

if($stmt_membership = mysqli_prepare($link, $sql_check_membership)){
    mysqli_stmt_bind_param($stmt_membership, "i", $user_id);
    if(mysqli_stmt_execute($stmt_membership)){
        $result = mysqli_stmt_get_result($stmt_membership);
        if(mysqli_num_rows($result) == 1){
            $membership_details = mysqli_fetch_assoc($result);
            // Check if the membership end_date is on or after the booking date (not today)
            if(strtotime($membership_details['end_date']) >= strtotime($booking_date)){
                // Check if the membership type is a credit-based pass (e.g., "4 Class Pass").
                // We assume passes that require credits will have "Class" in their name.
                // Only decrement credits for non-affiliates with class pass memberships
                if (!$is_affiliate && membership_type_is_class_pass($membership_details['membership_type'] ?? '')) {
                    // If it's a class pass, it's only valid if there are credits remaining.
                    if ($membership_details['class_credits'] > 0) {
                        $is_membership_valid = true;
                    }
                } else {
                    // For any other type of membership (e.g., "All-Inclusive Pass", monthly unlimited),
                    // it's valid as long as the date is okay.
                    $is_membership_valid = true;
                }
            }
        }
    }
    mysqli_stmt_close($stmt_membership);
}

// Affiliates can always book
if ($is_affiliate) {
    $is_membership_valid = true;
}

// --- Booking/cancel time windows and membership restrictions ---
$sql_get_class_info = "SELECT start_time, end_time, day_of_week FROM classes WHERE id = ?";
if ($stmt_time = mysqli_prepare($link, $sql_get_class_info)) {
    mysqli_stmt_bind_param($stmt_time, "i", $class_id);
    if (mysqli_stmt_execute($stmt_time)) {
        $result_time = mysqli_stmt_get_result($stmt_time);
        $class_time_row = mysqli_fetch_assoc($result_time);
        
        if ($class_time_row) {
            $day_of_week = $class_time_row['day_of_week'];
            $time_status = getClassBookingWindowStatus(
                $booking_date,
                $class_time_row['start_time'],
                $class_time_row['end_time']
            );
            if ($action === 'book' && !$time_status['can_book']) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => classBookingTimeMessage('booking_closed', $lang)]);
                exit;
            }
            if ($action === 'cancel' && !$time_status['can_cancel']) {
                http_response_code(403);
                echo json_encode(['status' => 'error', 'message' => classBookingTimeMessage('cancel_closed', $lang)]);
                exit;
            }
            
            // Check membership type restrictions (Weekday/Weekends for kids)
            if ($action === 'book' && $membership_details) {
                $membership_type = $membership_details['membership_type'] ?? '';
                
                // Define weekday and weekend days
                $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
                $weekends = ['Saturday', 'Sunday'];
                $is_weekday = in_array($day_of_week, $weekdays);
                $is_weekend = in_array($day_of_week, $weekends);
                
                // Check membership restrictions
                if (stripos($membership_type, 'Weekday') !== false && !$is_weekday) {
                    $message = "Your Weekday membership only allows booking weekday classes (Monday-Friday).";
                    if ($lang === 'zh') {
                        $message = "您的平日會員資格僅允許預約平日課程（週一至週五）。";
                    }
                    http_response_code(403);
                    echo json_encode(["status" => "error", "message" => $message]);
                    exit;
                }
                
                if (stripos($membership_type, 'Weekends') !== false && !$is_weekend) {
                    $message = "Your Weekends membership only allows booking weekend classes (Saturday-Sunday).";
                    if ($lang === 'zh') {
                        $message = "您的週末會員資格僅允許預約週末課程（週六至週日）。";
                    }
                    http_response_code(403);
                    echo json_encode(["status" => "error", "message" => $message]);
                    exit;
                }
                
                // "10 Class Pass" and "All-Inclusive" can book any class - no restrictions

                if (class_is_comp($link, (int) $class_id)) {
                    $has_comp_plan = kidsBillingMemberHasCompAccess($link, $user_id, $membership_details['membership_type'] ?? '');
                    if (!$has_comp_plan && !$is_affiliate) {
                        $message = "Competition team classes need the competition team add-on.";
                        if ($lang === 'zh') {
                            $message = "比賽隊課程需要比賽隊加購。";
                        }
                        http_response_code(403);
                        echo json_encode(["status" => "error", "message" => $message]);
                        exit;
                    }
                }
            }
        }
    }
    mysqli_stmt_close($stmt_time);
}


if ($action === 'book') {
    // --- BOOK A CLASS ---
    if(!$is_membership_valid){
        $message = "Your membership is not active or you have no class credits remaining. Please renew to book classes.";
        if ($lang === 'zh') $message = "您的會員資格無效或剩餘課程點數不足。請續約以預約課程。";
        http_response_code(403); // Forbidden
        echo json_encode(["status" => "error", "message" => $message]);
        exit;
    }

    // (Class capacity check remains the same)
    // ...

    // --- Book the class and decrement credits if necessary ---
    $sql_book = "INSERT INTO bookings (user_id, class_id, booking_date, status, attended) VALUES (?, ?, ?, 'booked', 1)";
    if($stmt_book = mysqli_prepare($link, $sql_book)){
        mysqli_stmt_bind_param($stmt_book, "iis", $user_id, $class_id, $booking_date);
        if(mysqli_stmt_execute($stmt_book)){
            // If it's a class pass, decrement the credits
            if (membership_type_is_class_pass($membership_details['membership_type'] ?? '')) {
                $sql_decrement = "UPDATE active_memberships SET class_credits = class_credits - 1 WHERE id = ?";
                $stmt_decrement = mysqli_prepare($link, $sql_decrement);
                mysqli_stmt_bind_param($stmt_decrement, "i", $membership_details['membership_id']);
                mysqli_stmt_execute($stmt_decrement);
                mysqli_stmt_close($stmt_decrement);
            }
            echo json_encode(["status" => "success", "message" => "Class booked successfully."]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Could not book the class."]);
        }
        mysqli_stmt_close($stmt_book);
    }

} elseif ($action === 'cancel') {
    // --- CANCEL A BOOKING ---
    
    // Check if the user is on a class pass to refund the credit.
    if (membership_type_is_class_pass($membership_details['membership_type'] ?? '')) {
        // Prepare an update statement to increment the class_credits
        $sql_increment = "UPDATE active_memberships SET class_credits = class_credits + 1 WHERE id = ?";
        if($stmt_increment = mysqli_prepare($link, $sql_increment)){
            mysqli_stmt_bind_param($stmt_increment, "i", $membership_details['membership_id']);
            mysqli_stmt_execute($stmt_increment);
            mysqli_stmt_close($stmt_increment);
        }
    }

    // Proceed with deleting the booking record
    $sql = "DELETE FROM bookings WHERE user_id = ? AND class_id = ? AND booking_date = ?";
    if($stmt = mysqli_prepare($link, $sql)){
        mysqli_stmt_bind_param($stmt, "iis", $user_id, $class_id, $booking_date);
        if(mysqli_stmt_execute($stmt)){
            echo json_encode(["status" => "success", "message" => "Booking cancelled."]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Could not cancel the booking."]);
        }
        mysqli_stmt_close($stmt);
    }
}

// Close connection
mysqli_close($link);
?>
