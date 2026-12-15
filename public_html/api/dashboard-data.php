<?php
/**
 * API Endpoint: Get Dashboard Data
 * 
 * Returns all data needed for the member dashboard including:
 * - Member details (name, membership type, expiry, belt, credits)
 * - Member stats (classes this week/month/year)
 * - Today's check-ins
 * - Upcoming bookings
 * - Weekly schedule
 * - Payment history
 * - Billing details
 */

// Start session first
session_start();

// Set headers for JSON response and CORS BEFORE any other operations
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include database configuration
require_once __DIR__ . '/../db_config.php';

// Include session manager for authentication check
require_once __DIR__ . '/../session_manager.php';
require_once __DIR__ . '/../includes/booking_notification_helpers.php';

// Check authentication (for API, return JSON error instead of redirecting)
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'authenticated' => false,
        'message' => 'Not authenticated'
    ]);
    exit;
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get user ID from session
    $user_id = $_SESSION['id'] ?? null;
    if (!$user_id) {
        throw new Exception('User ID not found in session');
    }
    $today = date('Y-m-d');
    
    // Get member details from users table
    $userQuery = "
        SELECT 
            u.id,
            CONCAT(u.first_name, ' ', u.last_name) as name,
            u.belt_color,
            u.member_type,
            u.affiliate,
            u.profile_picture_url
        FROM users u
        WHERE u.id = ?
    ";
    
    $stmt = mysqli_prepare($link, $userQuery);
    if (!$stmt) {
        throw new Exception('Failed to prepare user query: ' . mysqli_error($link));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $userResult = mysqli_stmt_get_result($stmt);
    $userRow = mysqli_fetch_assoc($userResult);
    mysqli_stmt_close($stmt);
    
    if (!$userRow) {
        throw new Exception('Member not found');
    }
    
    // Get latest membership
    $membershipQuery = "
        SELECT 
            membership_type,
            end_date,
            class_credits
        FROM active_memberships
        WHERE user_id = ?
        ORDER BY end_date DESC
        LIMIT 1
    ";
    
    $stmt = mysqli_prepare($link, $membershipQuery);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $membershipResult = mysqli_stmt_get_result($stmt);
    $membershipRow = mysqli_fetch_assoc($membershipResult);
    mysqli_stmt_close($stmt);
    
    // Store membership row separately (already stored in $membershipRow)
    
    $is_affiliate = (int)($userRow['affiliate'] ?? 0) > 0;
    $is_class_pass_member = false;
    $show_member_stats = false;
    
    if (!$is_affiliate && $membershipRow && isset($membershipRow['membership_type'])) {
        if (strpos($membershipRow['membership_type'], 'Class') !== false || 
            strpos($membershipRow['membership_type'], '10 Class') !== false ||
            strpos($membershipRow['membership_type'], '4 Class') !== false) {
            $is_class_pass_member = true;
        } else {
            $show_member_stats = true;
        }
    }
    
    // Get member stats if needed
    $memberStats = null;
    if ($show_member_stats) {
        $start_of_week = date('Y-m-d', strtotime('monday this week'));
        $end_of_week = date('Y-m-d', strtotime('sunday this week'));
        $start_of_rolling_month = date('Y-m-d', strtotime('-30 days'));
        $start_of_year = date('Y-01-01');
        
        // Classes this week
        $sql_week = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date BETWEEN ? AND ? AND b.attended = 1";
        $stmt_week = mysqli_prepare($link, $sql_week);
        mysqli_stmt_bind_param($stmt_week, "iss", $user_id, $start_of_week, $end_of_week);
        mysqli_stmt_execute($stmt_week);
        $classes_this_week = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_week))['count'] ?? 0;
        mysqli_stmt_close($stmt_week);
        
        // Classes last 30 days
        $sql_month = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date BETWEEN ? AND ? AND b.attended = 1";
        $stmt_month = mysqli_prepare($link, $sql_month);
        mysqli_stmt_bind_param($stmt_month, "iss", $user_id, $start_of_rolling_month, $today);
        mysqli_stmt_execute($stmt_month);
        $classes_last_30_days = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_month))['count'] ?? 0;
        mysqli_stmt_close($stmt_month);
        
        // Classes this year
        $sql_year = "SELECT COUNT(b.id) as count FROM bookings b WHERE b.user_id = ? AND b.booking_date >= ? AND b.attended = 1";
        $stmt_year = mysqli_prepare($link, $sql_year);
        mysqli_stmt_bind_param($stmt_year, "is", $user_id, $start_of_year);
        mysqli_stmt_execute($stmt_year);
        $classes_this_year = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_year))['count'] ?? 0;
        mysqli_stmt_close($stmt_year);
        
        $memberStats = [
            'classesThisWeek' => (int)$classes_this_week,
            'classesLast30Days' => (int)$classes_last_30_days,
            'classesThisYear' => (int)$classes_this_year,
        ];
    }
    
    // Get today's check-ins
    $checkInsQuery = "
        SELECT 
            b.id AS booking_id,
            b.booking_date,
            c.id AS class_id,
            c.name,
            c.name_zh,
            c.start_time,
            c.end_time,
            CONCAT(u.first_name, ' ', u.last_name) AS coach_name
        FROM bookings b
        JOIN classes c ON b.class_id = c.id
        LEFT JOIN users u ON c.coach_id = u.id
        WHERE b.user_id = ? AND b.booking_date = ? AND b.attended = 1
        ORDER BY c.start_time ASC
    ";
    
    $stmt = mysqli_prepare($link, $checkInsQuery);
    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);
    $checkInsResult = mysqli_stmt_get_result($stmt);
    $todayCheckIns = [];
    while ($row = mysqli_fetch_assoc($checkInsResult)) {
        $todayCheckIns[] = [
            'bookingId' => (int)$row['booking_id'],
            'bookingDate' => $row['booking_date'],
            'classId' => (int)$row['class_id'],
            'className' => $row['name'],
            'classNameZh' => $row['name_zh'],
            'startTime' => $row['start_time'],
            'endTime' => $row['end_time'],
            'coachName' => $row['coach_name'],
        ];
    }
    mysqli_stmt_close($stmt);
    
    // Get upcoming bookings
    $bookingsQuery = "
        SELECT 
            b.id AS booking_id,
            b.booking_date,
            c.id AS class_id,
            c.name,
            c.name_zh,
            c.start_time,
            c.end_time,
            CONCAT(u.first_name, ' ', u.last_name) AS coach_name
        FROM bookings b
        JOIN classes c ON b.class_id = c.id
        LEFT JOIN users u ON c.coach_id = u.id
        WHERE b.user_id = ? AND b.booking_date >= ? AND b.attended = 0
        ORDER BY b.booking_date ASC, c.start_time ASC
    ";
    
    $stmt = mysqli_prepare($link, $bookingsQuery);
    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);
    $bookingsResult = mysqli_stmt_get_result($stmt);
    $upcomingBookings = [];
    while ($row = mysqli_fetch_assoc($bookingsResult)) {
        $upcomingBookings[] = [
            'bookingId' => (int)$row['booking_id'],
            'bookingDate' => $row['booking_date'],
            'classId' => (int)$row['class_id'],
            'className' => $row['name'],
            'classNameZh' => $row['name_zh'],
            'startTime' => $row['start_time'],
            'endTime' => $row['end_time'],
            'coachName' => $row['coach_name'],
        ];
    }
    mysqli_stmt_close($stmt);
    
    // Get member type from user row (prefer user.member_type over session)
    $member_type = strtolower($userRow['member_type'] ?? $_SESSION['member_type'] ?? 'adult');
    // 'both' sees all classes; otherwise normalize to adult/child/girls
    if ($member_type !== 'both') {
        if (empty($member_type) || $member_type === 'adult' || $member_type === 'student') {
            $member_type = 'adult';
        } elseif ($member_type !== 'girls') {
            $member_type = 'child';
        }
    }
    $upcoming_dates = [];
    $start_of_week_dt = new DateTime('monday this week');
    for ($i = 0; $i < 7; $i++) {
        $date = (clone $start_of_week_dt)->modify('+' . $i . ' days');
        $day_name = $date->format('l');
        $upcoming_dates[$day_name] = $date->format('Y-m-d');
    }
    
    $schedule = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => [], 'Sunday' => []];
    
    $schedule_sql_base_api = "SELECT 
                        c.id AS class_id, 
                        c.name, 
                        c.name_zh, 
                        c.day_of_week, 
                        c.start_time, 
                        c.end_time, 
                        c.capacity, 
                        CONCAT(u.first_name, ' ', u.last_name) AS coach_name,
                        b_user.id AS user_booking_id, 
                        w_user.id AS user_waitlist_id, 
                        (SELECT COUNT(*) FROM bookings WHERE class_id = c.id AND booking_date = ?) AS total_bookings_count
                    FROM classes c 
                    LEFT JOIN users u ON c.coach_id = u.id 
                    LEFT JOIN bookings b_user ON c.id = b_user.class_id AND b_user.user_id = ? AND b_user.booking_date = ? 
                    LEFT JOIN waitlist w_user ON c.id = w_user.class_id AND w_user.user_id = ? AND w_user.booking_date = ? 
                    WHERE c.is_active = 1";

    if ($member_type === 'both') {
        $schedule_sql = $schedule_sql_base_api . " AND c.day_of_week = ? ORDER BY c.start_time";
    } else {
        $schedule_sql = $schedule_sql_base_api . " AND (c.member_types IS NULL OR JSON_CONTAINS(c.member_types, JSON_QUOTE(?))) AND c.day_of_week = ? ORDER BY c.start_time";
    }
    
    foreach ($schedule as $day => &$classes_for_day) {
        $booking_date_for_day = $upcoming_dates[$day];
        if ($stmt_schedule = mysqli_prepare($link, $schedule_sql)) {
            if ($member_type === 'both') {
                mysqli_stmt_bind_param($stmt_schedule, "sisiss",
                    $booking_date_for_day,
                    $user_id, $booking_date_for_day,
                    $user_id, $booking_date_for_day,
                    $day
                );
            } else {
                mysqli_stmt_bind_param($stmt_schedule, "sississ", 
                    $booking_date_for_day,
                    $user_id, $booking_date_for_day,
                    $user_id, $booking_date_for_day,
                    $member_type,
                    $day
                );
            }
            if (mysqli_stmt_execute($stmt_schedule)) {
                $result = mysqli_stmt_get_result($stmt_schedule);
                while ($row = mysqli_fetch_assoc($result)) {
                    $classes_for_day[] = [
                        'classId' => (int)$row['class_id'],
                        'name' => $row['name'],
                        'nameZh' => $row['name_zh'],
                        'dayOfWeek' => $row['day_of_week'],
                        'startTime' => $row['start_time'],
                        'endTime' => $row['end_time'],
                        'capacity' => (int)$row['capacity'],
                        'coachName' => $row['coach_name'],
                        'userBookingId' => $row['user_booking_id'] ? (int)$row['user_booking_id'] : null,
                        'userWaitlistId' => $row['user_waitlist_id'] ? (int)$row['user_waitlist_id'] : null,
                        'totalBookingsCount' => (int)$row['total_bookings_count'],
                    ];
                }
            }
            mysqli_stmt_close($stmt_schedule);
        }
    }
    unset($classes_for_day);
    
    // Get payment history
    $paymentQuery = "
        SELECT 
            ph.payment_amount,
            ph.payment_date,
            ph.payment_method,
            ph.payment_status,
            ph.notes,
            m.membership_type
        FROM payment_history ph
        LEFT JOIN active_memberships m ON ph.membership_id = m.id
        WHERE ph.user_id = ?
        ORDER BY ph.payment_date DESC
        LIMIT 10
    ";
    
    $stmt = mysqli_prepare($link, $paymentQuery);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $paymentResult = mysqli_stmt_get_result($stmt);
    $paymentHistory = [];
    while ($row = mysqli_fetch_assoc($paymentResult)) {
        $paymentHistory[] = [
            'paymentAmount' => (float)$row['payment_amount'],
            'paymentDate' => $row['payment_date'],
            'paymentMethod' => $row['payment_method'],
            'paymentStatus' => $row['payment_status'],
            'notes' => $row['notes'],
            'membershipType' => $row['membership_type'],
        ];
    }
    mysqli_stmt_close($stmt);
    
    // Get billing details (current membership)
    $billingQuery = "
        SELECT 
            membership_type,
            start_date,
            end_date,
            class_credits,
            payment_status,
            payment_due_date,
            last_payment_date,
            payment_amount
        FROM active_memberships
        WHERE user_id = ?
        ORDER BY end_date DESC
        LIMIT 1
    ";
    
    $stmt = mysqli_prepare($link, $billingQuery);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $billingResult = mysqli_stmt_get_result($stmt);
    $billingDetails = null;
    if ($row = mysqli_fetch_assoc($billingResult)) {
        $billingDetails = [
            'membershipType' => $row['membership_type'],
            'startDate' => $row['start_date'],
            'endDate' => $row['end_date'],
            'classCredits' => $row['class_credits'] ? (int)$row['class_credits'] : null,
            'paymentStatus' => $row['payment_status'],
            'paymentDueDate' => $row['payment_due_date'],
            'lastPaymentDate' => $row['last_payment_date'],
            'paymentAmount' => $row['payment_amount'] ? (float)$row['payment_amount'] : null,
        ];
    }
    mysqli_stmt_close($stmt);
    
    // Build response
    $booking_notification = null;
    if (($_SESSION['role'] ?? '') === 'member') {
        $hide_for_session = !empty($_SESSION['booking_notification_deferred']);
        $active_notification = getActiveBookingNotificationForMember($link, $user_id, $hide_for_session);
        if ($active_notification) {
            $booking_notification = [
                'id' => (int)$active_notification['id'],
                'notificationType' => $active_notification['notification_type'],
                'bookingDate' => $active_notification['booking_date'],
                'titleEn' => $active_notification['title_en'],
                'titleZh' => $active_notification['title_zh'],
                'contentEn' => $active_notification['content_en'],
                'contentZh' => $active_notification['content_zh'],
                'btnUnderstoodEn' => $active_notification['btn_understood_en'],
                'btnUnderstoodZh' => $active_notification['btn_understood_zh'],
                'btnRemindEn' => $active_notification['btn_remind_en'],
                'btnRemindZh' => $active_notification['btn_remind_zh'],
            ];
        }
    }

    $response = [
        'success' => true,
        'data' => [
            'memberDetails' => [
                'id' => (int)$userRow['id'],
                'name' => $userRow['name'],
                'membershipType' => $is_affiliate ? 'Tainan Member' : ($membershipRow['membership_type'] ?? 'N/A'),
                'expiryDate' => $is_affiliate ? null : ($membershipRow['end_date'] ?? null),
                'beltColor' => $userRow['belt_color'] ?? 'N/A',
                'classCredits' => $membershipRow && $membershipRow['class_credits'] ? (int)$membershipRow['class_credits'] : null,
                'isAffiliate' => $is_affiliate,
                'memberType' => $userRow['member_type'] ?? 'adult',
                'profilePictureUrl' => $userRow['profile_picture_url'] ?? null,
            ],
            'memberStats' => $memberStats,
            'todayCheckIns' => $todayCheckIns,
            'upcomingBookings' => $upcomingBookings,
            'schedule' => $schedule,
            'dates' => $upcoming_dates,
            'paymentHistory' => $paymentHistory,
            'billingDetails' => $billingDetails,
            'bookingNotification' => $booking_notification,
        ],
    ];
    
    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error in api/dashboard-data.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching dashboard data',
        'error' => $e->getMessage()
    ]);
}
?>
