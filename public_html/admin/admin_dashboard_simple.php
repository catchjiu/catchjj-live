<?php
// Simplified admin dashboard that only uses basic tables
error_reporting(E_ALL);
ini_set('display_errors', 1);

// THE FIX: Include the database config FIRST.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

$user_id = $_SESSION['id'];
 
// --- Fetch Basic Stats for the Dashboard (only using tables that definitely exist) ---
$total_members = 0;
$total_admins = 0;
$total_coaches = 0;

// Check if users table exists and get basic counts
$users_check = mysqli_query($link, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($users_check) > 0) {
    $total_members_sql = "SELECT COUNT(id) AS total_members FROM users WHERE role = 'member'";
    $total_members_result = mysqli_query($link, $total_members_sql);
    if ($total_members_result) {
        $total_members = mysqli_fetch_assoc($total_members_result)['total_members'];
    }
    
    $total_admins_sql = "SELECT COUNT(id) AS total_admins FROM users WHERE role = 'admin'";
    $total_admins_result = mysqli_query($link, $total_admins_sql);
    if ($total_admins_result) {
        $total_admins = mysqli_fetch_assoc($total_admins_result)['total_admins'];
    }
    
    $total_coaches_sql = "SELECT COUNT(id) AS total_coaches FROM users WHERE role = 'coach'";
    $total_coaches_result = mysqli_query($link, $total_coaches_sql);
    if ($total_coaches_result) {
        $total_coaches = mysqli_fetch_assoc($total_coaches_result)['total_coaches'];
    }
}

// Check if other tables exist and get counts safely
$active_memberships = 0;
$today_bookings = 0;
$week_bookings = 0;

$memberships_check = mysqli_query($link, "SHOW TABLES LIKE 'memberships'");
if (mysqli_num_rows($memberships_check) > 0) {
    $active_memberships_sql = "SELECT COUNT(DISTINCT user_id) AS active_memberships FROM active_memberships WHERE end_date >= CURDATE()";
    $active_memberships_result = mysqli_query($link, $active_memberships_sql);
    if ($active_memberships_result) {
        $active_memberships = mysqli_fetch_assoc($active_memberships_result)['active_memberships'];
    }
}

$bookings_check = mysqli_query($link, "SHOW TABLES LIKE 'bookings'");
if (mysqli_num_rows($bookings_check) > 0) {
    $today_bookings_sql = "SELECT COUNT(id) AS today_bookings FROM bookings WHERE booking_date = CURDATE()";
    $today_bookings_result = mysqli_query($link, $today_bookings_sql);
    if ($today_bookings_result) {
        $today_bookings = mysqli_fetch_assoc($today_bookings_result)['today_bookings'];
    }
    
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    $week_bookings_sql = "SELECT COUNT(id) AS week_bookings FROM bookings WHERE booking_date BETWEEN '$start_of_week' AND '$end_of_week'";
    $week_bookings_result = mysqli_query($link, $week_bookings_sql);
    if ($week_bookings_result) {
        $week_bookings = mysqli_fetch_assoc($week_bookings_result)['week_bookings'];
    }
}

// Check for unread messages safely
$unread_count = 0;
$messages_check = mysqli_query($link, "SHOW TABLES LIKE 'message_recipients'");
if (mysqli_num_rows($messages_check) > 0) {
    $sql_unread = "SELECT COUNT(*) as count FROM message_recipients WHERE recipient_id = $user_id AND is_read = 0";
    $unread_result = mysqli_query($link, $sql_unread);
    if ($unread_result) {
        $unread_count = mysqli_fetch_assoc($unread_result)['count'] ?? 0;
    }
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Catch Jiu Jitsu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <span class="font-bold text-xl text-gray-800">Admin Portal</span>
            <div class="flex items-center space-x-6">
                <a href="manage_members.php" class="text-gray-700 hover:text-blue-600 font-medium">Manage Members</a>
                <a href="manage_classes.php" class="text-gray-700 hover:text-blue-600 font-medium">Manage Classes</a>
                <a href="manage_plans.php" class="text-gray-700 hover:text-blue-600 font-medium">Manage Plans</a>
                <a href="manage_events.php" class="text-gray-700 hover:text-blue-600 font-medium">Manage Events</a>
                <a href="manage_content.php" class="text-gray-700 hover:text-blue-600 font-medium">Manage Content</a>
                <a href="payment_calendar.php" class="text-gray-700 hover:text-blue-600 font-medium">Payment Calendar</a>
                <a href="gym_finances.php" class="text-gray-700 hover:text-blue-600 font-medium">Finances</a>
                <a href="admin_messaging.php" class="text-gray-700 hover:text-blue-600 font-medium relative">
                    Inbox
                    <?php if ($unread_count > 0): ?>
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-12">
        <h1 class="text-4xl font-black text-gray-800 mb-8">Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h1>
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Total Members</h3>
                <p class="text-3xl font-bold text-blue-600"><?php echo $total_members; ?></p>
            </div>
            
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Active Memberships</h3>
                <p class="text-3xl font-bold text-green-600"><?php echo $active_memberships; ?></p>
            </div>
            
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Today's Bookings</h3>
                <p class="text-3xl font-bold text-purple-600"><?php echo $today_bookings; ?></p>
            </div>
            
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">This Week's Bookings</h3>
                <p class="text-3xl font-bold text-orange-600"><?php echo $week_bookings; ?></p>
            </div>
        </div>
        
        <!-- Additional Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Staff Count</h3>
                <div class="space-y-2">
                    <p class="text-lg"><span class="font-semibold text-blue-600"><?php echo $total_admins; ?></span> Administrators</p>
                    <p class="text-lg"><span class="font-semibold text-green-600"><?php echo $total_coaches; ?></span> Coaches</p>
                </div>
            </div>
            
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-lg font-semibold text-gray-600 mb-2">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="manage_members.php" class="block bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition text-center">Add New Member</a>
                    <a href="manage_classes.php" class="block bg-green-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-700 transition text-center">Create New Class</a>
                    <a href="admin_messaging.php" class="block bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition text-center">Send Message</a>
                </div>
            </div>
        </div>
        
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-yellow-800 mb-2">Note</h3>
            <p class="text-yellow-700">This is a simplified version of the admin dashboard. Some features may be limited if certain database tables are missing. Use the debug version to check which tables exist.</p>
            <p class="mt-2"><a href="admin_dashboard_debug.php" class="text-blue-600 hover:underline">Run Database Check</a></p>
        </div>
    </div>
</body>
</html>
