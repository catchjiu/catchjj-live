<?php
// Safe version of admin dashboard that handles missing tables gracefully
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database config FIRST.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

$user_id = $_SESSION['id'];

// Helper function to safely check if table exists
function tableExists($link, $table_name) {
    $result = mysqli_query($link, "SHOW TABLES LIKE '$table_name'");
    return mysqli_num_rows($result) > 0;
}

// Helper function to safely check if column exists
function columnExists($link, $table_name, $column_name) {
    $result = mysqli_query($link, "SHOW COLUMNS FROM `$table_name` LIKE '$column_name'");
    return mysqli_num_rows($result) > 0;
}

// Helper function to safely execute query and return default if fails
function safeQuery($link, $sql, $default_value = 0) {
    try {
        $result = mysqli_query($link, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            return $row[array_keys($row)[0]] ?? $default_value;
        }
    } catch (Exception $e) {
        // Log error silently and return default
        error_log("Query failed: " . $e->getMessage());
    }
    return $default_value;
}

// Helper function to safely execute prepared statement
function safePreparedQuery($link, $sql, $types, $params, $default_value = 0) {
    try {
        $stmt = mysqli_prepare($link, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($result && mysqli_num_rows($result) > 0) {
                $row = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);
                return $row[array_keys($row)[0]] ?? $default_value;
            }
            mysqli_stmt_close($stmt);
        }
    } catch (Exception $e) {
        error_log("Prepared query failed: " . $e->getMessage());
    }
    return $default_value;
}

// --- Fetch Stats for the Dashboard (with safety checks) ---
$total_members = 0;
if (tableExists($link, 'users')) {
    $total_members = safeQuery($link, "SELECT COUNT(id) AS total_members FROM users WHERE role = 'member'");
}

$active_memberships = 0;
if (tableExists($link, 'active_memberships')) {
    $active_memberships = safeQuery($link, "SELECT COUNT(DISTINCT user_id) AS active_memberships FROM active_memberships WHERE end_date >= CURDATE()");
}

$today_bookings = 0;
if (tableExists($link, 'bookings')) {
    $today_bookings = safeQuery($link, "SELECT COUNT(id) AS today_bookings FROM bookings WHERE booking_date = CURDATE()");
}

$active_adults = 0;
if (tableExists($link, 'users') && tableExists($link, 'active_memberships')) {
    $active_adults = safeQuery($link, "SELECT COUNT(DISTINCT u.id) AS active_adults FROM users u JOIN active_memberships m ON u.id = m.user_id WHERE u.member_type = 'Adult' AND m.end_date >= CURDATE()");
}

$active_children = 0;
if (tableExists($link, 'users') && tableExists($link, 'active_memberships')) {
    $active_children = safeQuery($link, "SELECT COUNT(DISTINCT u.id) AS active_children FROM users u JOIN active_memberships m ON u.id = m.user_id WHERE u.member_type = 'Child' AND m.end_date >= CURDATE()");
}

$week_bookings = 0;
if (tableExists($link, 'bookings')) {
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    $week_bookings = safePreparedQuery($link, "SELECT COUNT(id) AS week_bookings FROM bookings WHERE booking_date BETWEEN ? AND ?", "ss", [$start_of_week, $end_of_week]);
}

// --- Fetch Monthly Financial Data (with safety checks) ---
$current_month = date('Y-m');
$start_of_month = date('Y-m-01');
$end_of_month = date('Y-m-t');

// Monthly revenue from payments
$monthly_revenue = 0;
if (tableExists($link, 'payment_history')) {
    $monthly_revenue = safePreparedQuery($link, "SELECT COALESCE(SUM(payment_amount), 0) AS monthly_revenue FROM payment_history WHERE DATE_FORMAT(payment_date, '%Y-%m') = ? AND payment_status = 'completed'", "s", [$current_month]);
}

// Monthly class attendance
$monthly_attendance = 0;
if (tableExists($link, 'bookings')) {
    $monthly_attendance = safePreparedQuery($link, "SELECT COUNT(*) AS monthly_attendance FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = ? AND status = 'attended'", "s", [$current_month]);
}

// New members this month
$new_members = 0;
if (tableExists($link, 'users') && columnExists($link, 'users', 'created_at')) {
    $new_members = safePreparedQuery($link, "SELECT COUNT(*) AS new_members FROM users WHERE role = 'member' AND DATE_FORMAT(created_at, '%Y-%m') = ?", "s", [$current_month]);
}

// Monthly membership renewals
$monthly_renewals = 0;
if (tableExists($link, 'active_memberships')) {
    $monthly_renewals = safePreparedQuery($link, "SELECT COUNT(*) AS monthly_renewals FROM active_memberships WHERE DATE_FORMAT(start_date, '%Y-%m') = ?", "s", [$current_month]);
}

// Average monthly revenue per member
$avg_revenue_per_member = $active_memberships > 0 ? round($monthly_revenue / $active_memberships, 2) : 0;

// --- Fetch Unread Message Count for the Badge ---
$unread_count = 0;
if (tableExists($link, 'message_recipients')) {
    $unread_count = safePreparedQuery($link, "SELECT COUNT(*) as count FROM message_recipients WHERE recipient_id = ? AND is_read = 0", "i", [$user_id]);
}

// Now include the HTML template
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .dashboard-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation Header -->
    <nav class="dashboard-bg text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <img src="../logo.png" alt="Logo" class="h-10 w-10 rounded-full" onerror="this.onerror=null;this.src='https://placehold.co/40x40/e0e0e0/333333?text=Logo';">
                    <h1 class="text-2xl font-bold">Admin Dashboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?></span>
                    <a href="../logout.php" class="bg-red-600 hover:bg-red-700 px-4 py-2 rounded-lg text-sm font-medium transition">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Members</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $total_members; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active Memberships</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $active_memberships; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Today's Bookings</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $today_bookings; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Monthly Revenue</p>
                        <p class="text-2xl font-semibold text-gray-900">$<?php echo number_format($monthly_revenue, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Quick Actions</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="manage_members.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg text-center font-medium transition">
                    Manage Members
                </a>
                <a href="manage_classes.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-3 rounded-lg text-center font-medium transition">
                    Manage Classes
                </a>
                <a href="payment_management.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-3 rounded-lg text-center font-medium transition">
                    Payment Management
                </a>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Member Breakdown</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Active Adults:</span>
                        <span class="font-semibold"><?php echo $active_adults; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Active Children:</span>
                        <span class="font-semibold"><?php echo $active_children; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">New This Month:</span>
                        <span class="font-semibold"><?php echo $new_members; ?></span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Monthly Overview</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Class Attendance:</span>
                        <span class="font-semibold"><?php echo $monthly_attendance; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Renewals:</span>
                        <span class="font-semibold"><?php echo $monthly_renewals; ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Avg Revenue/Member:</span>
                        <span class="font-semibold">$<?php echo number_format($avg_revenue_per_member, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
