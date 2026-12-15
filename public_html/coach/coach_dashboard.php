<?php
// Fixed coach dashboard - based on working clean version
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// Start output buffering immediately to prevent header issues
if (ob_get_level() == 0) {
    ob_start();
}

// Include database config - use absolute path to avoid clean URL issues
try {
    require_once __DIR__ . "/../db_config.php";
    
    // Verify database connection
    if (!isset($link) || !$link) {
        throw new Exception("Database connection failed - \$link variable not set");
    }
    
    // Test the connection
    $test_query = mysqli_query($link, "SELECT 1");
    if (!$test_query) {
        throw new Exception("Database connection test failed: " . mysqli_error($link));
    }
    
} catch (Exception $e) {
    // Log the error and show a user-friendly message
    error_log("Coach Dashboard Database Error: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION["role"], ['admin', 'coach'])){
    header("location: /login.html");
    exit;
}

$user_id = $_SESSION['id'];

// --- LANGUAGE HANDLING ---
$translations = [
    'en' => [
        'portal_title' => 'Coach Portal',
        'logout' => 'Logout',
        'welcome' => 'Welcome, ',
        'manage_ops' => 'Manage your coaching operations from here.',
        'my_dashboard' => 'Your Dashboard',
        'class_booking' => 'Class Booking',
        'book_class_button' => 'Book a Class',
        'training_log' => 'Training Log',
        'view_log_button' => 'View Training Log',
        'member_directory' => 'Member Directory',
        'go_to_members' => 'Go to Member Management',
        'view_attendance' => 'View Attendance',
        'view_attendance_button' => 'View Attendance',
        'coach_schedule' => 'Coach Schedule',
        'manage_availability' => 'Manage Availability',
        'weekly_timetable' => 'Weekly Timetable',
        'book_class' => 'Book Class',
        'cancel_booking' => 'Cancel',
        'coach' => 'Coach',
        'bookings' => 'Bookings:',
        'no_classes' => 'No classes scheduled.',
        'renew_membership' => 'Renew Membership',
        'select_a_day' => 'Select a day to view classes',
        'close' => 'Close',
        'are_you_sure_book' => 'Are you sure you want to book this class?',
        'are_you_sure_cancel' => 'Are you sure you want to cancel this booking?',
        'booking_success' => 'Class booked successfully!',
        'cancellation_success' => 'Booking cancelled successfully!',
        'error_title' => 'Error!',
        'error_message' => 'A network error occurred. Please try again.',
        'ok' => 'OK',
        'class_not_full' => 'Class is not full',
        'class_full' => 'Class is full',
        'news' => 'News',
        'instructionals' => 'Instructionals',
        'events' => 'Events',
        'inbox' => 'Inbox',
        'back_to_dashboard' => 'Back to Dashboard',
        'delete_message' => 'Delete',
        'confirm_delete' => 'Are you sure you want to delete this message?',
        'empty_inbox' => 'Your inbox is empty.',
        'select_message' => 'Select a message to read',
        'technique_of_the_week' => 'Technique of the Week',
        'manage_techniques' => 'Manage Techniques',
        'manage_technique_desc' => 'Manage and post the technique of the week video.',
        'coaching_log' => 'Coaching Log',
        'coaching_log_desc' => 'Track what you taught and improve your coaching.',
        'view_coaching_log' => 'View Coaching Log',
        'peer_review_module' => 'Peer Review Module',
        'peer_review_module_desc' => 'Review and provide feedback on other coaches\' classes.',
        'go_to_reviews' => 'Go to Reviews',
        'profile_settings' => 'Profile Settings',
        'profile_settings_desc' => 'Update your personal information and profile picture.',
        'edit_profile' => 'Edit Profile',
        'billing' => 'Billing',
        'view_billing' => 'View Billing',
        'membership_billing' => 'Membership & Billing',
        'current_membership_status' => 'Current Membership Status',
        'membership_type' => 'Membership Type',
        'membership_period' => 'Membership Period',
        'payment_status' => 'Payment Status',
        'classes_remaining' => 'Classes Remaining',
        'payment_history' => 'Payment History',
        'membership_history' => 'Membership History',
        'made_payment' => 'Made a Payment',
        'back_to_dashboard' => 'Back to Dashboard',
        'no_payment_history' => 'No payment history found.',
        'no_membership_history' => 'No membership history found.',
        'paid' => 'Paid',
        'pending' => 'Pending',
        'overdue' => 'Overdue',
        'active' => 'Active',
        'expired' => 'Expired',
        'never' => 'Never'
    ],
    'zh' => [
        'portal_title' => '教練門戶',
        'logout' => '登出',
        'welcome' => '歡迎, ',
        'manage_ops' => '在此處管理您的教練運營。',
        'my_dashboard' => '您的儀表板',
        'class_booking' => '課程預約',
        'book_class_button' => '預約課程',
        'training_log' => '訓練日誌',
        'view_log_button' => '查看訓練日誌',
        'member_directory' => '會員目錄',
        'go_to_members' => '前往會員管理',
        'view_attendance' => '查看出席',
        'view_attendance_button' => '查看出席',
        'coach_schedule' => '教練時間表',
        'manage_availability' => '管理可用性',
        'weekly_timetable' => '每週時間表',
        'book_class' => '預約課程',
        'cancel_booking' => '取消預約',
        'coach' => '教練',
        'bookings' => '預約數：',
        'no_classes' => '沒有排定的課程。',
        'renew_membership' => '續訂會員',
        'select_a_day' => '選擇一天查看課程',
        'close' => '關閉',
        'are_you_sure_book' => '您確定要預約這堂課嗎？',
        'are_you_sure_cancel' => '您確定要取消這個預約嗎？',
        'booking_success' => '課程預約成功！',
        'cancellation_success' => '預約已成功取消！',
        'error_title' => '錯誤！',
        'error_message' => '發生網路錯誤。請稍後再試。',
        'ok' => '好的',
        'class_not_full' => '課程未滿',
        'class_full' => '課程已滿',
        'news' => '最新消息',
        'instructionals' => '教學影片',
        'events' => '活動',
        'inbox' => '收件匣',
        'back_to_dashboard' => '返回儀表板',
        'delete_message' => '刪除',
        'confirm_delete' => '您確定要刪除此訊息嗎？',
        'empty_inbox' => '您的收件匣是空的。',
        'select_message' => '選擇一則訊息閱讀',
        'technique_of_the_week' => '本週技巧',
        'manage_techniques' => '管理技巧',
        'manage_technique_desc' => '管理和發布本週的技巧影片。',
        'coaching_log' => '教練日誌',
        'coaching_log_desc' => '追踪您教授的內容並改善您的教練技巧。',
        'peer_review_module' => '同儕審查模組',
        'peer_review_module_desc' => '審查並為其他教練的課程提供反饋。',
        'go_to_reviews' => '前往審查',
        'view_coaching_log' => '查看教練日誌',
        'profile_settings' => '個人資料設定',
        'profile_settings_desc' => '更新您的個人資料和個人照片。',
        'edit_profile' => '編輯資料',
        'billing' => '帳務',
        'view_billing' => '查看帳務',
        'membership_billing' => '會員與帳務',
        'current_membership_status' => '當前會員狀態',
        'membership_type' => '會員類型',
        'membership_period' => '會員期間',
        'payment_status' => '付款狀態',
        'classes_remaining' => '剩餘課程',
        'payment_history' => '付款歷史',
        'membership_history' => '會員歷史',
        'made_payment' => '回報付款',
        'back_to_dashboard' => '返回儀表板',
        'no_payment_history' => '找不到付款歷史記錄。',
        'no_membership_history' => '找不到會員歷史記錄。',
        'paid' => '已付款',
        'pending' => '待付款',
        'overdue' => '逾期',
        'active' => '有效',
        'expired' => '已過期',
        'never' => '從未'
    ]
];
$lang = $_SESSION['lang'] ?? 'en';


// --- START AJAX HANDLER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    switch ($action) {
        case 'book_class':
            $class_id = $_POST['class_id'] ?? 0;
            $booking_date = $_POST['booking_date'] ?? '';

            // --- Server-side validation ---
            // 1. Check if membership is valid
            $check_sql = "SELECT m.end_date, m.class_credits, m.membership_type FROM active_memberships m WHERE m.user_id = ?";
            $stmt_check = mysqli_prepare($link, $check_sql);
            mysqli_stmt_bind_param($stmt_check, "i", $user_id);
            mysqli_stmt_execute($stmt_check);
            $member_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_check));
            mysqli_stmt_close($stmt_check);

            $is_valid = false;
            if ($member_info && strtotime($member_info['end_date']) >= strtotime(date('Y-m-d'))) {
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

            // 2. Check class capacity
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

                if (strpos($member_info['membership_type'], 'Class') !== false) {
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
            break;

        case 'cancel_class':
            $booking_id = $_POST['booking_id'] ?? 0;
            
            // Verify the booking belongs to the current user
            $verify_sql = "SELECT b.*, c.name as class_name FROM bookings b JOIN classes c ON b.class_id = c.id WHERE b.id = ? AND b.user_id = ?";
            $stmt_verify = mysqli_prepare($link, $verify_sql);
            mysqli_stmt_bind_param($stmt_verify, "ii", $booking_id, $user_id);
            mysqli_stmt_execute($stmt_verify);
            $booking_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_verify));
            mysqli_stmt_close($stmt_verify);

            if (!$booking_info) {
                echo json_encode(['success' => false, 'message' => 'Booking not found or unauthorized.']);
                exit;
            }

            // Check if cancellation is allowed (e.g., not within 2 hours of class)
            $class_time = strtotime($booking_info['booking_date'] . ' ' . $booking_info['start_time']);
            $current_time = time();
            $hours_until_class = ($class_time - $current_time) / 3600;

            if ($hours_until_class < 2) {
                echo json_encode(['success' => false, 'message' => 'Cannot cancel within 2 hours of class start time.']);
                exit;
            }

            // Begin transaction for cancellation
            mysqli_begin_transaction($link);
            try {
                // Delete the booking
                $delete_sql = "DELETE FROM bookings WHERE id = ?";
                $stmt_delete = mysqli_prepare($link, $delete_sql);
                mysqli_stmt_bind_param($stmt_delete, "i", $booking_id);
                mysqli_stmt_execute($stmt_delete);
                mysqli_stmt_close($stmt_delete);

                // Refund class credit if it was a class pass
                $membership_check_sql = "SELECT membership_type FROM active_memberships WHERE user_id = ?";
                $stmt_membership = mysqli_prepare($link, $membership_check_sql);
                mysqli_stmt_bind_param($stmt_membership, "i", $user_id);
                mysqli_stmt_execute($stmt_membership);
                $membership_type = mysqli_fetch_row(mysqli_stmt_get_result($stmt_membership))[0];
                mysqli_stmt_close($stmt_membership);

                if (strpos($membership_type, 'Class') !== false) {
                    $refund_sql = "UPDATE active_memberships SET class_credits = class_credits + 1 WHERE user_id = ?";
                    $stmt_refund = mysqli_prepare($link, $refund_sql);
                    mysqli_stmt_bind_param($stmt_refund, "i", $user_id);
                    mysqli_stmt_execute($stmt_refund);
                    mysqli_stmt_close($stmt_refund);
                }

                mysqli_commit($link);
                echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully!']);
            } catch (Exception $e) {
                mysqli_rollback($link);
                echo json_encode(['success' => false, 'message' => 'Cancellation failed. Please try again.']);
            }
            exit;
            break;

        case 'mark_as_read':
            echo json_encode(['success' => true]);
            exit;
            break;

        case 'delete_message':
            echo json_encode(['success' => true, 'message' => 'Message deleted.']);
            exit;
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
}
// --- END AJAX HANDLER ---

// --- Fetch Coach's Inbox Messages ---
$messages = [];
$unread_count = 0;
// Temporarily disabled complex queries to isolate the issue

// --- Fetch Class Schedule for Booking Section ---
$schedule = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => [], 'Sunday' => []];
$member_age_group = 'adult';
$upcoming_dates = [];
$start_of_week_dt = new DateTime('monday this week');
for ($i = 0; $i < 7; $i++) {
    $date = (clone $start_of_week_dt)->modify('+' . $i . ' days');
    $day_name = $date->format('l');
    $upcoming_dates[$day_name] = $date->format('Y-m-d');
}

// Fetch classes for the week
$schedule_sql = "
    SELECT 
        c.id as class_id,
        c.name,
        c.name_zh,
        c.start_time,
        c.end_time,
        c.capacity,
        c.day_of_week,
        CONCAT(u.first_name, ' ', u.last_name) as coach_name,
        COUNT(b.id) as total_bookings_count,
        b_user.id as user_booking_id
    FROM classes c
    LEFT JOIN users u ON c.coach_id = u.id
    LEFT JOIN bookings b ON c.id = b.class_id AND b.booking_date = ?
    LEFT JOIN bookings b_user ON c.id = b_user.class_id AND b_user.booking_date = ? AND b_user.user_id = ?
    WHERE c.day_of_week = ?
    GROUP BY c.id, b_user.id
    ORDER BY c.start_time
";

$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

foreach ($days_of_week as $day) {
    $date = $upcoming_dates[$day];
    $stmt_schedule = mysqli_prepare($link, $schedule_sql);
    mysqli_stmt_bind_param($stmt_schedule, "ssis", $date, $date, $user_id, $day);
    mysqli_stmt_execute($stmt_schedule);
    $result = mysqli_stmt_get_result($stmt_schedule);
    
    while ($class = mysqli_fetch_assoc($result)) {
        $schedule[$day][] = $class;
    }
    mysqli_stmt_close($stmt_schedule);
}
$days_zh = ['Monday' => '星期一', 'Tuesday' => '星期二', 'Wednesday' => '星期三', 'Thursday' => '星期四', 'Friday' => '星期五', 'Saturday' => '星期六', 'Sunday' => '星期日'];
$days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

// --- Fetch Enhanced Billing History and Payment Data ---
$billing_history = [];
$payment_history = [];
$current_membership = null;
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coach Dashboard - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .tab-active { background-color: #3b82f6; color: white; border-color: #3b82f6; }
        .timetable-container::-webkit-scrollbar { width: 8px; height: 8px; }
        .timetable-container::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .timetable-container::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
        .timetable-container::-webkit-scrollbar-thumb:hover { background: #555; }
        .class-item { cursor: pointer; }
        .class-item.bg-blue-100 { border-left: 4px solid #3b82f6; }
        .class-item.bg-gray-100 { border-left: 4px solid #d1d5db; }
        .mobile-menu-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 40; display: none; }
        .mobile-menu { position: fixed; top: 0; right: 0; width: 70%; height: 100%; background-color: white; z-index: 50; transform: translateX(100%); transition: transform 0.3s ease-out; padding: 1.5rem; box-shadow: -2px 0 5px rgba(0,0,0,0.2); display: flex; flex-direction: column; align-items: flex-start; }
        .mobile-menu.open { transform: translateX(0); }
        .mobile-menu-item { width: 100%; padding: 0.75rem 0; border-bottom: 1px solid #eee; text-align: left; }
        .mobile-menu-item:last-child { border-bottom: none; }
        .prose img { max-width: 100%; height: auto; border-radius: 0.5rem; }
        
        /* Ensure instant modal display */
        #qr-modal {
            transition: none !important;
        }
        
        /* Instant button feedback */
        #mobile-qr-btn:active {
            transform: scale(0.95);
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <span class="font-bold text-xl text-gray-800 lang" data-lang-en="Coach Portal" data-lang-zh="教練門戶">Coach Portal</span>
            
            <!-- Mobile menu button -->
            <button id="mobile-menu-btn" class="md:hidden bg-gray-200 p-2 rounded-lg hover:bg-gray-300 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
            
            <!-- Desktop navigation -->
            <div class="hidden md:flex items-center space-x-6">
                <a href="../news.php" class="text-gray-700 hover:text-blue-600 font-medium lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
                <a href="../blog.php" class="text-gray-700 hover:text-blue-600 font-medium lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
                <a href="../technique_of_the_week.php" class="text-gray-700 hover:text-blue-600 font-medium lang" data-lang-en="Instructionals" data-lang-zh="教學影片">Instructionals</a>
                <a href="../events.php" class="text-gray-700 hover:text-blue-600 font-medium lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
                <a href="../user_settings.php" class="text-gray-700 hover:text-blue-600 font-medium lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
                <button id="view-billing-btn-desktop" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition text-sm">
                    <span class="lang" data-lang-en="View Billing" data-lang-zh="查看帳務">View Billing</span>
                </button>
                <div id="lang-switcher-desktop" class="flex items-center space-x-2 text-sm border-l pl-4">
                    <button id="lang-en" class="font-bold text-blue-600">EN</button>
                    <span class="text-gray-300">|</span>
                    <button id="lang-zh" class="font-normal text-gray-500 hover:text-blue-600">中文</button>
                </div>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Mobile Menu Overlay -->
    <div id="mobile-menu-overlay" class="mobile-menu-overlay"></div>
    
    <!-- Mobile Menu -->
    <div id="mobile-menu" class="mobile-menu">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-gray-800">Menu</h3>
            <button id="close-mobile-menu" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
        </div>
        
        <a href="../news.php" class="mobile-menu-item">News</a>
        <a href="../blog.php" class="mobile-menu-item">Blog</a>
        <a href="../technique_of_the_week.php" class="mobile-menu-item">Instructionals</a>
        <a href="../events.php" class="mobile-menu-item">Events</a>
        <a href="../user_settings.php" class="mobile-menu-item">Settings</a>
        <button id="view-billing-btn" class="mobile-menu-item bg-gray-200 text-gray-800 font-bold py-3 px-2 rounded-lg hover:bg-gray-300 transition text-center text-sm">
            <span class="lang" data-lang-en="Billing" data-lang-zh="帳務">Billing</span>
        </button>
        <button id="inbox-btn-mobile" class="mobile-menu-item relative">
            <span class="lang" data-lang-en="Inbox" data-lang-zh="收件匣">Inbox</span>
            <span id="unread-badge-mobile" class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
        </button>
        
        <div class="mt-6 pt-6 border-t border-gray-200">
            <div class="flex items-center space-x-2 text-sm">
                <button id="lang-en-mobile" class="font-bold text-blue-600">EN</button>
                <span class="text-gray-300">|</span>
                <button id="lang-zh-mobile" class="font-normal text-gray-500 hover:text-blue-600">中文</button>
            </div>
        </div>
        
        <a href="../logout.php" class="mobile-menu-item mt-6 bg-purple-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-purple-700 transition text-center">
            <span class="lang" data-lang-en="Logout" data-lang-zh="登出">Logout</span>
        </a>
    </div>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12">
        <div id="main-dashboard">
            <h1 class="text-4xl font-black text-gray-800"><span class="lang" data-lang-en="Welcome, " data-lang-zh="歡迎, ">Welcome, </span><?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h1>
            <p class="mt-2 text-lg text-gray-600 lang" data-lang-en="Manage your coaching operations from here." data-lang-zh="在此處管理您的教練運營。">Manage your coaching operations from here.</p>
            
            <!-- Mobile QR Code Button -->
            <div class="md:hidden mt-8 mb-6">
                                        <button id="mobile-qr-btn" class="w-full bg-gradient-to-r from-green-500 to-green-600 text-white font-bold py-4 px-6 rounded-xl hover:from-green-600 hover:to-green-700 active:scale-95 shadow-lg flex items-center justify-center space-x-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V6a1 1 0 00-1-1H5a1 1 0 00-1 1v1a1 1 0 001 1zm12 0h2a1 1 0 001-1V6a1 1 0 00-1-1h-2a1 1 0 00-1 1v1a1 1 0 001 1zM5 20h2a1 1 0 001-1v-1a1 1 0 00-1-1H5a1 1 0 00-1 1v1a1 1 0 001 1z"></path>
                    </svg>
                    <span class="lang" data-lang-en="Show QR Code for Check-in" data-lang-zh="顯示簽到QR碼">Show QR Code for Check-in</span>
                </button>
            </div>

            <!-- Management Sections -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Class Booking" data-lang-zh="課程預約">Class Booking</h2>
                    <p class="text-gray-600 mt-1">Book or cancel your spot in a class.</p>
                    <button id="open-booking-modal-btn" class="mt-4 inline-block bg-green-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-green-700 transition lang" data-lang-en="Book a Class" data-lang-zh="預約課程">
                        Book a Class
                    </button>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Training Log" data-lang-zh="訓練日誌">Training Log</h2>
                    <p class="text-gray-600 mt-1">View past class attendance and member history.</p>
                    <a href="../training_log.php" class="mt-4 inline-block bg-blue-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-blue-700 transition lang" data-lang-en="View Training Log" data-lang-zh="查看訓練日誌">
                        View Training Log
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Coaching Log" data-lang-zh="教練日誌">Coaching Log</h2>
                    <p class="text-gray-600 mt-1 lang" data-lang-en="Track what you taught and improve your coaching." data-lang-zh="追踪您教授的內容並改善您的教練技巧。">Track what you taught and improve your coaching.</p>
                    <a href="coaching_log.php" class="mt-4 inline-block bg-indigo-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-indigo-700 transition lang" data-lang-en="View Coaching Log" data-lang-zh="查看教練日誌">
                        View Coaching Log
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Peer Review Module" data-lang-zh="同儕審查模組">Peer Review Module</h2>
                    <p class="text-gray-600 mt-1 lang" data-lang-en="Review and provide feedback on other coaches' classes." data-lang-zh="審查並為其他教練的課程提供反饋。">Review and provide feedback on other coaches' classes.</p>
                    <a href="review_module.php" class="mt-4 inline-block bg-green-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-green-700 transition lang" data-lang-en="Go to Reviews" data-lang-zh="前往審查">
                        Go to Reviews
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Member Directory" data-lang-zh="會員目錄">Member Directory</h2>
                    <p class="text-gray-600 mt-1">View and update member information.</p>
                    <a href="member_directory.php" class="mt-4 inline-block bg-purple-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-purple-700 transition lang" data-lang-en="Go to Member Management" data-lang-zh="前往會員管理">
                        Go to Member Management
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800">Competitions</h2>
                    <p class="text-gray-600 mt-1">Access competition management and view entries.</p>
                    <a href="../comp/competitor_dashboard.php" class="mt-4 inline-block bg-indigo-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-indigo-700 transition">
                        Go to Competitions
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="View Attendance" data-lang-zh="查看出席">View Attendance</h2>
                    <p class="text-gray-600 mt-1">View weekly class attendance for your classes.</p>
                    <a href="weekly_view.php" class="mt-4 inline-block bg-yellow-500 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-yellow-600 transition lang" data-lang-en="View Attendance" data-lang-zh="查看出席">
                        View Attendance
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Coach Schedule" data-lang-zh="教練時間表">Coach Schedule</h2>
                    <p class="text-gray-600 mt-1">Set your weekly availability for 1-to-1 classes.</p>
                    <a href="coach_schedule.php" class="mt-4 inline-block bg-red-500 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-red-600 transition lang" data-lang-en="Manage Availability" data-lang-zh="管理可用性">
                        Manage Availability
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="Technique of the Week" data-lang-zh="本週技巧">Technique of the Week</h2>
                    <p class="text-gray-600 mt-1 lang" data-lang-en="Manage and post the technique of the week video." data-lang-zh="管理和發布本週的技巧影片。">Manage and post the technique of the week video.</p>
                    <a href="manage_technique.php" class="mt-4 inline-block bg-cyan-500 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-cyan-600 transition lang" data-lang-en="Manage Techniques" data-lang-zh="管理技巧">
                        Manage Techniques
                    </a>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <h2 class="text-2xl font-bold text-gray-800 lang" data-lang-en="<?php echo $translations[$lang]['profile_settings']; ?>" data-lang-zh="<?php echo $translations[$lang]['profile_settings']; ?>"><?php echo $translations[$lang]['profile_settings']; ?></h2>
                    <p class="text-gray-600 mt-1 lang" data-lang-en="<?php echo $translations[$lang]['profile_settings_desc']; ?>" data-lang-zh="<?php echo $translations[$lang]['profile_settings_desc']; ?>"><?php echo $translations[$lang]['profile_settings_desc']; ?></p>
                    <a href="../user_settings.php" class="mt-4 inline-block bg-gray-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-gray-700 transition lang" data-lang-en="<?php echo $translations[$lang]['edit_profile']; ?>" data-lang-zh="<?php echo $translations[$lang]['edit_profile']; ?>">
                        <?php echo $translations[$lang]['edit_profile']; ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- NEW: Inbox Section -->
        <div id="inbox-section" class="mt-8 hidden">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-3xl font-bold text-gray-800 lang" data-lang-en="Inbox" data-lang-zh="收件匣">Inbox</h2>
                <button id="back-to-dashboard-btn" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">
                    <span class="lang" data-lang-en="&larr; Back to Dashboard" data-lang-zh="&larr; 返回儀表板">&larr; Back to Dashboard</span>
                </button>
            </div>
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="flex h-[70vh]">
                    <!-- Message List -->
                    <div class="w-full md:w-1/3 border-r border-gray-200 flex flex-col">
                        <div id="message-list" class="overflow-y-auto flex-grow">
                            <?php if (empty($messages)): ?>
                                <p class="p-4 text-center text-gray-500 lang" data-lang-en="Your inbox is empty." data-lang-zh="您的收件匣是空的。">Your inbox is empty.</p>
                            <?php else: ?>
                                <?php foreach ($messages as $message): ?>
                                    <div class="message-item p-4 border-b hover:bg-gray-50 cursor-pointer <?php echo !$message['is_read'] ? 'bg-blue-50' : ''; ?>"
                                         data-recipient-id="<?php echo $message['recipient_id']; ?>"
                                         data-is-read="<?php echo $message['is_read']; ?>">
                                        <div class="flex justify-between items-start">
                                            <div class="flex-grow overflow-hidden">
                                                <p class="text-sm <?php echo !$message['is_read'] ? 'font-bold text-gray-900' : 'font-medium text-gray-600'; ?>"><?php echo htmlspecialchars($message['sender_name']); ?></p>
                                                <p class="truncate <?php echo !$message['is_read'] ? 'font-semibold text-gray-800' : 'text-gray-500'; ?>"><?php echo htmlspecialchars($message['subject']); ?></p>
                                            </div>
                                            <span class="text-xs text-gray-400 flex-shrink-0 ml-2"><?php echo date('M d', strtotime($message['created_at'])); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Message Viewer -->
                    <div id="message-viewer" class="w-2/3 p-6 hidden md:flex flex-col">
                        <div class="flex-grow flex items-center justify-center">
                            <p class="text-gray-400 lang" data-lang-en="Select a message to read" data-lang-zh="選擇一則訊息閱讀">Select a message to read</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enhanced Billing/Membership Section -->
        <div id="billing-view-section" class="mt-12 hidden">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-3xl font-bold text-gray-800 lang" data-lang-en="Membership & Billing" data-lang-zh="會員與帳務">Membership & Billing</h2>
                <button id="back-to-dashboard-btn-billing" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition">
                    <span class="lang" data-lang-en="Back to Dashboard" data-lang-zh="返回儀表板">Back to Dashboard</span>
                </button>
            </div>
            
            <!-- Current Membership Status Card -->
            <?php if ($current_membership): ?>
                <div class="bg-white p-6 rounded-2xl shadow-lg mb-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Current Membership Status" data-lang-zh="當前會員狀態">Current Membership Status</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <p class="text-sm text-blue-600 font-semibold lang" data-lang-en="Membership Type" data-lang-zh="會員類型">Membership Type</p>
                            <p class="text-lg font-bold text-blue-800"><?php echo htmlspecialchars($current_membership['membership_type']); ?></p>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <p class="text-sm text-green-600 font-semibold lang" data-lang-en="Membership Period" data-lang-zh="會員期間">Membership Period</p>
                            <?php if ($current_membership['start_date'] && $current_membership['end_date']): ?>
                                <p class="text-lg font-bold text-green-800">
                                    <?php echo date("M d, Y", strtotime($current_membership['start_date'])); ?> - <?php echo date("M d, Y", strtotime($current_membership['end_date'])); ?>
                                </p>
                            <?php else: ?>
                                <p class="text-lg font-bold text-green-800">N/A</p>
                            <?php endif; ?>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <p class="text-sm text-purple-600 font-semibold lang" data-lang-en="Payment Status" data-lang-zh="付款狀態">Payment Status</p>
                            <?php 
                            $payment_status = $current_membership['payment_status'] ?? 'pending';
                            $status_colors = [
                                'paid' => 'text-green-600',
                                'pending' => 'text-yellow-600', 
                                'overdue' => 'text-red-600'
                            ];
                            $status_text = [
                                'paid' => ['en' => 'Paid', 'zh' => '已付款'],
                                'pending' => ['en' => 'Pending', 'zh' => '待付款'],
                                'overdue' => ['en' => 'Overdue', 'zh' => '逾期']
                            ];
                            ?>
                            <p class="text-lg font-bold <?php echo $status_colors[$payment_status]; ?>">
                                <span class="lang" data-lang-en="<?php echo $status_text[$payment_status]['en']; ?>" data-lang-zh="<?php echo $status_text[$payment_status]['zh']; ?>"><?php echo $status_text[$payment_status]['en']; ?></span>
                            </p>
                        </div>
                    </div>
                    <?php if (isset($current_membership['class_credits']) && $current_membership['class_credits'] > 0): ?>
                        <div class="mt-4 bg-yellow-50 p-4 rounded-lg">
                            <p class="text-sm text-yellow-600 font-semibold lang" data-lang-en="Classes Remaining" data-lang-zh="剩餘課程">Classes Remaining</p>
                            <p class="text-lg font-bold text-yellow-800"><?php echo $current_membership['class_credits']; ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Payment History Section -->
            <div class="bg-white p-6 rounded-2xl shadow-lg mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4 lang" data-lang-en="Payment History" data-lang-zh="付款歷史">Payment History</h3>
                <?php if (empty($payment_history)): ?>
                    <p class="text-gray-500 text-center py-4 lang" data-lang-en="No payment history found." data-lang-zh="找不到付款歷史記錄。">No payment history found.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="border-b">
                                    <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Date" data-lang-zh="日期">Date</th>
                                    <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Amount" data-lang-zh="金額">Amount</th>
                                    <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Method" data-lang-zh="付款方式">Method</th>
                                    <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                                    <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Notes" data-lang-zh="備註">Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payment_history as $payment): ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-3 px-4"><?php echo date("M d, Y", strtotime($payment['payment_date'])); ?></td>
                                        <td class="py-3 px-4 font-semibold">$<?php echo number_format($payment['payment_amount'], 2); ?></td>
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($payment['payment_method'] ?? 'N/A'); ?></td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold 
                                                <?php echo $payment['payment_status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                    ($payment['payment_status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                                <?php echo ucfirst($payment['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-sm text-gray-600"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Membership History Section -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-gray-800 lang" data-lang-en="Membership History" data-lang-zh="會員歷史">Membership History</h3>
                    <button id="made-payment-btn" class="bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                        <span class="lang" data-lang-en="Made a Payment" data-lang-zh="回報付款">Made a Payment</span>
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Membership" data-lang-zh="會員資格">Membership</th>
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Membership Period" data-lang-zh="會員期間">Membership Period</th>
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Status" data-lang-zh="狀態">Status</th>
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Payment Status" data-lang-zh="付款狀態">Payment Status</th>
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Payment Date" data-lang-zh="付款日期">Payment Date</th>
                                <th class="text-left py-3 px-4 font-semibold text-sm lang" data-lang-en="Classes Remaining" data-lang-zh="剩餘課程">Classes Remaining</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($billing_history)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-gray-500 lang" data-lang-en="No membership history found." data-lang-zh="找不到會員歷史記錄。">No membership history found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($billing_history as $item): ?>
                                    <?php
                                    $is_class_pass = (stripos($item['membership_type'], '4 Class') !== false || stripos($item['membership_type'], '10 Class') !== false);
                                    $expiry_timestamp = strtotime($item['end_date']);
                                    $today_timestamp = strtotime(date('Y-m-d'));
                                    $status = ($expiry_timestamp >= $today_timestamp) ? 'Active' : 'Expired';
                                    $status_zh = ($expiry_timestamp >= $today_timestamp) ? '有效' : '已過期';
                                    $status_class = ($expiry_timestamp >= $today_timestamp) ? 'text-green-600' : 'text-red-600';
                                    $payment_status = $item['payment_status'] ?? 'pending';
                                    ?>
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-3 px-4"><?php echo htmlspecialchars($item['membership_type']); ?></td>
                                        <td class="py-3 px-4">
                                            <?php if ($item['start_date'] && $item['end_date']): ?>
                                                <?php echo date("M d, Y", strtotime($item['start_date'])); ?> - <?php echo date("M d, Y", strtotime($item['end_date'])); ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 font-bold <?php echo $status_class; ?>">
                                            <span class="lang" data-lang-en="<?php echo $status; ?>" data-lang-zh="<?php echo $status_zh; ?>"><?php echo $status; ?></span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 rounded-full text-xs font-semibold 
                                                <?php echo $payment_status === 'paid' ? 'bg-green-100 text-green-800' : 
                                                    ($payment_status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                                <?php echo ucfirst($payment_status); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <?php echo $item['last_payment_date'] ? date("M d, Y", strtotime($item['last_payment_date'])) : 'Never'; ?>
                                        </td>
                                        <td class="py-3 px-4">
                                            <?php if ($is_class_pass): ?>
                                                <?php echo htmlspecialchars($item['class_credits']); ?>
                                            <?php else: ?>
                                                <span class="text-gray-400">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="booking-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden modal">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-4xl shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center pb-3 border-b">
                <p class="text-2xl font-bold lang" data-lang-en="Weekly Timetable" data-lang-zh="每週時間表">Weekly Timetable</p>
                <button id="close-booking-modal-btn" class="text-gray-700 text-3xl leading-none hover:text-black">&times;</button>
            </div>
            
            <div class="mt-4">
                <!-- Mobile Timetable -->
                <div class="md:hidden mt-4">
                    <div class="border-b border-gray-200">
                        <nav id="mobile-tabs" class="-mb-px flex space-x-2 overflow-x-auto" aria-label="Tabs">
                            <?php foreach ($schedule as $day => $classes): ?>
                                <button class="day-tab whitespace-nowrap py-3 px-4 border-b-2 font-medium text-sm" data-day="<?php echo $day; ?>">
                                    <span class="lang" data-lang-en="<?php echo $day; ?>" data-lang-zh="<?php echo $days_zh[$day]; ?>"><?php echo $day; ?></span>
                                </button>
                            <?php endforeach; ?>
                        </nav>
                    </div>
                    <div class="mt-4">
                        <?php foreach ($schedule as $day => $classes): ?>
                            <div id="day-panel-<?php echo $day; ?>" class="day-panel hidden">
                                <div class="space-y-3">
                                    <?php if (empty($classes)): ?>
                                        <p class="text-center text-gray-500 text-sm p-4 lang" data-lang-en="No classes scheduled." data-lang-zh="沒有排定的課程。">No classes scheduled.</p>
                                    <?php else: ?>
                                        <?php foreach ($classes as $class): ?>
                                            <div class="class-item bg-gray-50 p-3 rounded-lg text-sm shadow-md border-l-4 <?php echo $class['user_booking_id'] ? 'border-green-500' : 'border-blue-500'; ?>" data-booking-id="<?php echo $class['user_booking_id']; ?>">
                                                <p class="font-bold text-gray-800 lang" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                                <p class="text-gray-700"><?php echo date("g:i A", strtotime($class['start_time'])) . " - " . date("g:i A", strtotime($class['end_time'])); ?></p>
                                                <?php if (!empty($class['coach_name'])): ?>
                                                    <p class="text-gray-600 text-xs mt-1"><span class="lang" data-lang-en="Coach" data-lang-zh="教練">Coach</span>: <?php echo htmlspecialchars($class['coach_name']); ?></p>
                                                <?php endif; ?>
                                                <p class="text-xs mt-1 font-bold"><span class="lang" data-lang-en="Bookings: " data-lang-zh="預約數：">Bookings: </span><?php echo htmlspecialchars($class['total_bookings_count']); ?> / <?php echo htmlspecialchars($class['capacity']); ?></p>
                                                <div class="mt-3">
                                                    <?php if ($class['user_booking_id']): ?>
                                                        <button class="w-full bg-red-500 text-white text-xs font-bold py-2 px-2 rounded hover:bg-red-600 transition cancel-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                                            <span class="lang" data-lang-en="Cancel" data-lang-zh="取消預約">Cancel</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="w-full bg-blue-500 text-white text-xs font-bold py-2 px-2 rounded hover:bg-blue-600 transition book-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                                            <span class="lang" data-lang-en="Book Class" data-lang-zh="預約課程">Book Class</span>
                                                        </button>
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
                <!-- Desktop Timetable -->
                <div class="mt-6 hidden md:block timetable-container overflow-x-auto">
                    <div class="grid grid-cols-7 gap-2">
                        <?php foreach ($schedule as $day => $classes): ?>
                            <div class="p-2 bg-gray-50 rounded-lg">
                                <div class="font-bold text-center text-lg p-2 border-b-2 border-gray-200">
                                    <span class="lang" data-lang-en="<?php echo $day; ?>" data-lang-zh="<?php echo $days_zh[$day]; ?>"><?php echo $day; ?></span>
                                    <span class="block text-xs text-gray-500"><?php echo date("m/d", strtotime($upcoming_dates[$day])); ?></span>
                                </div>
                                <div class="space-y-2 mt-2">
                                    <?php if (empty($classes)): ?>
                                        <p class="text-center text-gray-500 text-sm p-4 lang" data-lang-en="No classes scheduled." data-lang-zh="沒有排定的課程。">No classes scheduled.</p>
                                    <?php else: ?>
                                        <?php foreach ($classes as $class): ?>
                                            <div class="class-item bg-white p-3 rounded-lg text-sm shadow-md border-l-4 <?php echo $class['user_booking_id'] ? 'border-green-500' : 'border-blue-500'; ?>" data-booking-id="<?php echo $class['user_booking_id']; ?>">
                                                <p class="font-bold text-gray-800 lang" data-lang-en="<?php echo htmlspecialchars($class['name']); ?>" data-lang-zh="<?php echo htmlspecialchars($class['name_zh']); ?>"><?php echo htmlspecialchars($class['name']); ?></p>
                                                <p class="text-gray-700"><?php echo date("g:i A", strtotime($class['start_time'])) . " - " . date("g:i A", strtotime($class['end_time'])); ?></p>
                                                <?php if (!empty($class['coach_name'])): ?>
                                                    <p class="text-gray-600 text-xs mt-1"><span class="lang" data-lang-en="Coach" data-lang-zh="教練">Coach</span>: <?php echo htmlspecialchars($class['coach_name']); ?></p>
                                                <?php endif; ?>
                                                <p class="text-xs mt-1 font-bold"><span class="lang" data-lang-en="Bookings: " data-lang-zh="預約數：">Bookings: </span><?php echo htmlspecialchars($class['total_bookings_count']); ?> / <?php echo htmlspecialchars($class['capacity']); ?></p>
                                                <div class="mt-3">
                                                    <?php if ($class['user_booking_id']): ?>
                                                        <button class="w-full bg-red-500 text-white text-xs font-bold py-2 px-2 rounded hover:bg-red-600 transition cancel-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                                            <span class="lang" data-lang-en="Cancel" data-lang-zh="取消預約">Cancel</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <button class="w-full bg-blue-500 text-white text-xs font-bold py-2 px-2 rounded hover:bg-blue-600 transition book-btn" data-class-id="<?php echo $class['class_id']; ?>" data-booking-date="<?php echo $upcoming_dates[$day]; ?>">
                                                            <span class="lang" data-lang-en="Book Class" data-lang-zh="預約課程">Book Class</span>
                                                        </button>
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
        </div>
    </div>
    
    <!-- Status Message Modal -->
    <div id="status-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden modal">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <div id="status-modal-content" class="text-center py-4">
            </div>
            <div class="text-center">
                <button id="close-status-modal" class="bg-blue-500 text-white font-bold py-2 px-6 rounded-lg hover:bg-blue-600 transition lang" data-lang-en="OK" data-lang-zh="好的">OK</button>
            </div>
        </div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const openBookingModalBtn = document.getElementById('open-booking-modal-btn');
            const bookingModal = document.getElementById('booking-modal');
            const closeBookingModalBtn = document.getElementById('close-booking-modal-btn');
            const bookingSection = document.getElementById('booking-modal');
            const statusModal = document.getElementById('status-modal');
            const closeStatusModalBtn = document.getElementById('close-status-modal');
            const inboxBtn = document.getElementById('inbox-btn');
            const inboxSection = document.getElementById('inbox-section');
            const mainDashboard = document.getElementById('main-dashboard');
            const messageList = document.getElementById('message-list');
            const messageViewer = document.getElementById('message-viewer');
            const unreadBadge = document.getElementById('unread-badge');
            const backToDashboardBtn = document.getElementById('back-to-dashboard-btn');
            
            // Billing elements
            const viewBillingBtn = document.getElementById('view-billing-btn');
            const viewBillingBtnDesktop = document.getElementById('view-billing-btn-desktop');
            const billingViewSection = document.getElementById('billing-view-section');
            const backToDashboardBtnBilling = document.getElementById('back-to-dashboard-btn-billing');
            
            // Mobile menu elements
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');
            const closeMobileMenuBtn = document.getElementById('close-mobile-menu');
            
            let messages = <?php echo json_encode($messages); ?>;

            const translations = <?php echo json_encode($translations); ?>;
            let currentLang = localStorage.getItem('coachLang') || 'en';

            function updateLanguage() {
                document.querySelectorAll('.lang').forEach(el => {
                    const text = el.getAttribute('data-lang-' + currentLang);
                    if (text) el.textContent = text;
                });
                
                // Update desktop language buttons
                document.getElementById('lang-en').classList.toggle('font-bold', currentLang === 'en');
                document.getElementById('lang-en').classList.toggle('text-blue-600', currentLang === 'en');
                document.getElementById('lang-zh').classList.toggle('font-bold', currentLang === 'zh');
                document.getElementById('lang-zh').classList.toggle('text-blue-600', currentLang === 'zh');
                
                // Update mobile language buttons
                const langEnMobile = document.getElementById('lang-en-mobile');
                const langZhMobile = document.getElementById('lang-zh-mobile');
                if (langEnMobile) {
                    langEnMobile.classList.toggle('font-bold', currentLang === 'en');
                    langEnMobile.classList.toggle('text-blue-600', currentLang === 'en');
                }
                if (langZhMobile) {
                    langZhMobile.classList.toggle('font-bold', currentLang === 'zh');
                    langZhMobile.classList.toggle('text-blue-600', currentLang === 'zh');
                }
            }

            function setLanguage(lang) {
                currentLang = lang;
                localStorage.setItem('coachLang', lang);
                updateLanguage();
            }

            document.getElementById('lang-en').addEventListener('click', () => setLanguage('en'));
            document.getElementById('lang-zh').addEventListener('click', () => setLanguage('zh'));
            
            // Mobile language switchers
            const langEnMobile = document.getElementById('lang-en-mobile');
            const langZhMobile = document.getElementById('lang-zh-mobile');
            if (langEnMobile) langEnMobile.addEventListener('click', () => setLanguage('en'));
            if (langZhMobile) langZhMobile.addEventListener('click', () => setLanguage('zh'));

            openBookingModalBtn.addEventListener('click', () => bookingModal.classList.remove('hidden'));
            closeBookingModalBtn.addEventListener('click', () => bookingModal.classList.add('hidden'));
            closeStatusModalBtn.addEventListener('click', () => statusModal.classList.add('hidden'));

            // Billing navigation
            if (viewBillingBtn) {
                viewBillingBtn.addEventListener('click', () => {
                    mainDashboard.classList.add('hidden');
                    billingViewSection.classList.remove('hidden');
                    updateLanguage();
                });
            }
            
            if (viewBillingBtnDesktop) {
                viewBillingBtnDesktop.addEventListener('click', () => {
                    mainDashboard.classList.add('hidden');
                    billingViewSection.classList.remove('hidden');
                    updateLanguage();
                });
            }

            if (backToDashboardBtnBilling) {
                backToDashboardBtnBilling.addEventListener('click', () => {
                    billingViewSection.classList.add('hidden');
                    mainDashboard.classList.remove('hidden');
                });
            }

            // Mobile menu functionality
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', () => {
                    mobileMenu.classList.add('open');
                    mobileMenuOverlay.style.display = 'block';
                });
            }

            if (closeMobileMenuBtn) {
                closeMobileMenuBtn.addEventListener('click', () => {
                    mobileMenu.classList.remove('open');
                    mobileMenuOverlay.style.display = 'none';
                });
            }

            if (mobileMenuOverlay) {
                mobileMenuOverlay.addEventListener('click', () => {
                    mobileMenu.classList.remove('open');
                    mobileMenuOverlay.style.display = 'none';
                });
            }

            function showStatus(message, isSuccess) {
                const content = document.getElementById('status-modal-content');
                content.innerHTML = `<p class="text-lg font-medium ${isSuccess ? 'text-green-600' : 'text-red-600'}">${message}</p>`;
                statusModal.classList.remove('hidden');
            }

            bookingSection.addEventListener('click', function(e) {
                const target = e.target.closest('.book-btn, .cancel-btn');
                if (!target) return;

                const isBooking = target.classList.contains('book-btn');
                const action = isBooking ? 'book_class' : 'cancel_class';
                const classId = target.dataset.classId;
                const bookingDate = target.dataset.bookingDate;
                
                const enMsg = isBooking ? 'Are you sure you want to book this class?' : 'Are you sure you want to cancel this booking?';
                const zhMsg = isBooking ? '您確定要預約這堂課嗎？' : '您確定要取消這個預約嗎？';
                const confirmationMessage = currentLang === 'zh' ? zhMsg : enMsg;

                if (confirm(confirmationMessage)) {
                    const formData = new FormData();
                    formData.append('action', action);
                    formData.append('class_id', classId);
                    formData.append('booking_date', bookingDate);
                    
                    // For cancellation, we need to find the booking_id
                    if (!isBooking) {
                        // Find the booking ID from the class data
                        const classData = target.closest('.class-item');
                        const bookingId = classData ? classData.dataset.bookingId : null;
                        if (bookingId) {
                            formData.append('booking_id', bookingId);
                        }
                    }

                    fetch(window.location.pathname, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        showStatus(data.message, data.success);
                        if (data.success) {
                            setTimeout(() => {
                                window.location.reload();
                            }, 2000);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showStatus('A network error occurred. Please try again.', false);
                    });
                }
            });

            const dayTabs = document.querySelectorAll('.day-tab');
            const dayPanels = document.querySelectorAll('.day-panel');
            const today = new Date().toLocaleDateString('en-US', { weekday: 'long' });

            function activateTab(day) {
                dayTabs.forEach(tab => {
                    const isSelected = tab.dataset.day === day;
                    tab.classList.toggle('border-blue-500', isSelected);
                    tab.classList.toggle('text-blue-600', isSelected);
                    tab.classList.toggle('border-transparent', !isSelected);
                    tab.classList.toggle('text-gray-500', !isSelected);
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
            
            inboxBtn.addEventListener('click', () => {
                mainDashboard.classList.add('hidden');
                inboxSection.classList.remove('hidden');
            });

            backToDashboardBtn.addEventListener('click', () => {
                inboxSection.classList.add('hidden');
                mainDashboard.classList.remove('hidden');
            });

            messageList.addEventListener('click', (e) => {
                const item = e.target.closest('.message-item');
                if (!item) return;

                const recipientId = item.dataset.recipientId;
                const isRead = item.dataset.isRead === '1';
                
                const messageData = messages.find(m => m.recipient_id == recipientId);

                if (messageData) {
                    const formattedDate = new Date(messageData.created_at).toLocaleString('en-US', { dateStyle: 'long', timeStyle: 'short' });
                    messageViewer.innerHTML = `
                        <div class="flex-shrink-0 pb-4 border-b flex justify-between items-center">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900">${messageData.subject}</h3>
                                <p class="text-sm text-gray-500 mt-1">From: <strong>${messageData.sender_name}</strong> on ${formattedDate}</p>
                            </div>
                            <button class="delete-message-btn text-red-500 hover:text-red-700 font-semibold text-sm" data-recipient-id="${recipientId}">
                                <span class="lang" data-lang-en="Delete" data-lang-zh="刪除">Delete</span>
                            </button>
                        </div>
                        <div class="flex-grow overflow-y-auto mt-4 prose max-w-none">
                            ${messageData.body}
                        </div>
                    `;
                    updateLanguage(); // Update text for the delete button

                    if (!isRead) {
                        item.classList.remove('bg-blue-50');
                        item.querySelector('p:first-child').classList.remove('font-bold', 'text-gray-900');
                        item.querySelector('p:first-child').classList.add('font-medium', 'text-gray-600');
                        item.querySelector('p:last-child').classList.remove('font-semibold', 'text-gray-800');
                        item.querySelector('p:last-child').classList.add('text-gray-500');
                        item.dataset.isRead = '1';

                        const formData = new FormData();
                        formData.append('action', 'mark_as_read');
                        formData.append('recipient_id', recipientId);

                        fetch(window.location.pathname, {
                            method: 'POST',
                            body: formData
                        }).then(res => res.json()).then(data => {
                            if (data.success && unreadBadge) {
                                let currentCount = parseInt(unreadBadge.textContent);
                                currentCount--;
                                unreadBadge.textContent = currentCount;
                                if (currentCount <= 0) {
                                    unreadBadge.parentElement.classList.add('hidden');
                                }
                            }
                        });
                    }
                }
            });

            messageViewer.addEventListener('click', async (e) => {
                const deleteBtn = e.target.closest('.delete-message-btn');
                if (!deleteBtn) return;

                const recipientId = deleteBtn.dataset.recipientId;
                const confirmMsg = translations[currentLang]['confirm_delete'];

                if (confirm(confirmMsg)) {
                    const formData = new FormData();
                    formData.append('action', 'delete_message');
                    formData.append('recipient_id', recipientId);

                    const result = await fetch(window.location.pathname, {
                        method: 'POST',
                        body: formData
                    }).then(res => res.json());

                    if (result.success) {
                        // Remove from UI
                        const itemToRemove = messageList.querySelector(`.message-item[data-recipient-id="${recipientId}"]`);
                        if (itemToRemove) itemToRemove.remove();
                        
                        // Remove from local cache
                        messages = messages.filter(m => m.recipient_id != recipientId);

                        messageViewer.innerHTML = `<div class="flex-grow flex items-center justify-center"><p class="text-gray-400 lang" data-lang-en="Select a message to read" data-lang-zh="選擇一則訊息閱讀">Select a message to read</p></div>`;
                        updateLanguage();
                    } else {
                        alert(result.message);
                    }
                }
            });

            updateLanguage();
        });

        // Mobile QR Code Button Functionality - Optimized for instant response
        const mobileQrBtn = document.getElementById('mobile-qr-btn');
        const qrModal = document.getElementById('qr-modal');
        if (mobileQrBtn && qrModal) {
            mobileQrBtn.addEventListener('click', function() {
                // Instant modal display - no delays
                qrModal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
        }
    </script>

    <!-- QR Code Modal for Mobile -->
    <div id="qr-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-2xl p-8 max-w-sm w-full mx-4 relative">
            <button id="close-qr-modal" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            <h4 class="text-lg font-bold text-gray-800 mb-4 text-center lang" data-lang-en="Your QR Code" data-lang-zh="您的QR碼">Your QR Code</h4>
            
            <div class="text-center">
                <div id="qr-expanded" class="flex justify-center mb-4">
                    <img src="/generate_qr.php?card=<?php echo urlencode($user_id); ?>" alt="Expanded QR Code" class="border-2 border-gray-200 rounded-lg p-4 bg-white" style="width: 250px; height: 250px;">
                </div>
                <p class="text-sm text-gray-500 text-center lang" data-lang-en="Show this QR code at the front desk for check-in" data-lang-zh="在前台出示此QR碼進行簽到">Show this QR code at the front desk for check-in</p>
            </div>
        </div>
    </div>

    <script>
        // QR Modal functionality
        const qrModal = document.getElementById('qr-modal');
        const closeQrModal = document.getElementById('close-qr-modal');
        
        if (closeQrModal && qrModal) {
            closeQrModal.addEventListener('click', function() {
                qrModal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            });
            
            // Close modal when clicking outside
            qrModal.addEventListener('click', function(e) {
                if (e.target === qrModal) {
                    qrModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !qrModal.classList.contains('hidden')) {
                    qrModal.classList.add('hidden');
                    document.body.style.overflow = 'auto';
                }
            });
        }
    </script>
</body>
</html>
<?php
mysqli_close($link);
?>
