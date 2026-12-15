<?php
// Include the database configuration file
require_once "../db_config.php";
require_once "../includes/role_helpers.php";
require_once "../includes/user_account_helpers.php";

ensureUserAccountColumns($link);
$payingPaymentFilter = financialStatsPayingPaymentExists('ph');
$payingUserFilter = financialStatsPayingUserFilter('u');

// Start the session
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

$user_id = $_SESSION['id'];

// Get the selected month (default to current month)
$selected_month = $_GET['month'] ?? date('Y-m');
$current_month = date('Y-m');

// Parse the selected month
$year = substr($selected_month, 0, 4);
$month = substr($selected_month, 5, 2);
$start_of_month = date('Y-m-01', strtotime($year . '-' . $month . '-01'));
$end_of_month = date('Y-m-t', strtotime($year . '-' . $month . '-01'));

// Fetch comprehensive financial data for the selected month
$monthly_data = [];

// Monthly revenue from payments
$revenue_sql = "SELECT COALESCE(SUM(ph.payment_amount), 0) AS total_revenue, COUNT(*) as payment_count 
                FROM payment_history ph
                WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ? AND ph.payment_status = 'completed'
                  AND {$payingPaymentFilter}";
$stmt_revenue = mysqli_prepare($link, $revenue_sql);
mysqli_stmt_bind_param($stmt_revenue, "s", $selected_month);
mysqli_stmt_execute($stmt_revenue);
$revenue_result = mysqli_stmt_get_result($stmt_revenue);
$revenue_data = mysqli_fetch_assoc($revenue_result);
mysqli_stmt_close($stmt_revenue);

$monthly_data['revenue'] = $revenue_data['total_revenue'] ?? 0;
$monthly_data['payment_count'] = $revenue_data['payment_count'] ?? 0;

// Monthly class attendance
$attendance_sql = "SELECT COUNT(*) AS total_attendance, COUNT(DISTINCT user_id) as unique_attendees
                   FROM bookings 
                   WHERE DATE_FORMAT(booking_date, '%Y-%m') = ? AND status = 'attended'";
$stmt_attendance = mysqli_prepare($link, $attendance_sql);
mysqli_stmt_bind_param($stmt_attendance, "s", $selected_month);
mysqli_stmt_execute($stmt_attendance);
$attendance_result = mysqli_stmt_get_result($stmt_attendance);
$attendance_data = mysqli_fetch_assoc($attendance_result);
mysqli_stmt_close($stmt_attendance);

$monthly_data['attendance'] = $attendance_data['total_attendance'] ?? 0;
$monthly_data['unique_attendees'] = $attendance_data['unique_attendees'] ?? 0;

// New members this month
$new_members_sql = "SELECT COUNT(*) AS new_members FROM users WHERE role = 'member' AND DATE_FORMAT(created_at, '%Y-%m') = ?";
$stmt_new_members = mysqli_prepare($link, $new_members_sql);
mysqli_stmt_bind_param($stmt_new_members, "s", $selected_month);
mysqli_stmt_execute($stmt_new_members);
$new_members_result = mysqli_stmt_get_result($stmt_new_members);
$monthly_data['new_members'] = mysqli_fetch_assoc($new_members_result)['new_members'] ?? 0;
mysqli_stmt_close($stmt_new_members);

// Membership renewals
$renewals_sql = "SELECT COUNT(*) AS renewals FROM active_memberships WHERE DATE_FORMAT(start_date, '%Y-%m') = ?";
$stmt_renewals = mysqli_prepare($link, $renewals_sql);
mysqli_stmt_bind_param($stmt_renewals, "s", $selected_month);
mysqli_stmt_execute($stmt_renewals);
$renewals_result = mysqli_stmt_get_result($stmt_renewals);
$monthly_data['renewals'] = mysqli_fetch_assoc($renewals_result)['renewals'] ?? 0;
mysqli_stmt_close($stmt_renewals);

// Active memberships at the end of the month
$active_memberships_sql = "SELECT COUNT(DISTINCT m.user_id) AS active_memberships FROM active_memberships m JOIN users u ON u.id = m.user_id WHERE m.end_date >= ? AND " . sql_exclude_tainan_role('u');
$stmt_active = mysqli_prepare($link, $active_memberships_sql);
mysqli_stmt_bind_param($stmt_active, "s", $end_of_month);
mysqli_stmt_execute($stmt_active);
$active_result = mysqli_stmt_get_result($stmt_active);
$monthly_data['active_memberships'] = mysqli_fetch_assoc($active_result)['active_memberships'] ?? 0;
mysqli_stmt_close($stmt_active);

// Total members
$total_members_sql = "SELECT COUNT(*) AS total_members FROM users WHERE role = 'member'";
$total_members_result = mysqli_query($link, $total_members_sql);
$monthly_data['total_members'] = mysqli_fetch_assoc($total_members_result)['total_members'] ?? 0;

// Average revenue per member
$monthly_data['avg_revenue_per_member'] = $monthly_data['active_memberships'] > 0 ? 
    round($monthly_data['revenue'] / $monthly_data['active_memberships'], 2) : 0;

// Revenue by member type
$revenue_by_type_sql = "SELECT u.member_type, COALESCE(SUM(ph.payment_amount), 0) as type_revenue
                        FROM users u
                        LEFT JOIN payment_history ph ON u.id = ph.user_id 
                        AND DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
                        AND ph.payment_status = 'completed'
                        AND {$payingUserFilter}
                        WHERE u.role = 'member'
                        GROUP BY u.member_type";
$stmt_type_revenue = mysqli_prepare($link, $revenue_by_type_sql);
mysqli_stmt_bind_param($stmt_type_revenue, "s", $selected_month);
mysqli_stmt_execute($stmt_type_revenue);
$type_revenue_result = mysqli_stmt_get_result($stmt_type_revenue);
$revenue_by_type = [];
while ($row = mysqli_fetch_assoc($type_revenue_result)) {
    $revenue_by_type[$row['member_type']] = $row['type_revenue'];
}
mysqli_stmt_close($stmt_type_revenue);

// Get available months for navigation
$available_months_sql = "SELECT DISTINCT DATE_FORMAT(payment_date, '%Y-%m') as month 
                         FROM payment_history 
                         ORDER BY month DESC 
                         LIMIT 12";
$available_months_result = mysqli_query($link, $available_months_sql);
$available_months = [];
while ($row = mysqli_fetch_assoc($available_months_result)) {
    $available_months[] = $row['month'];
}

// Get detailed payment information for the selected month
$detailed_payments_sql = "SELECT 
    ph.payment_amount,
    ph.payment_date,
    ph.payment_status,
    u.first_name,
    u.last_name,
    u.role,
    m.membership_type
FROM payment_history ph
JOIN users u ON ph.user_id = u.id
LEFT JOIN active_memberships m ON ph.membership_id = m.id
WHERE DATE_FORMAT(ph.payment_date, '%Y-%m') = ?
AND ph.payment_status = 'completed'
AND {$payingUserFilter}
ORDER BY ph.payment_date DESC";

$stmt_detailed = mysqli_prepare($link, $detailed_payments_sql);
mysqli_stmt_bind_param($stmt_detailed, "s", $current_month);
mysqli_stmt_execute($stmt_detailed);
$detailed_payments_result = mysqli_stmt_get_result($stmt_detailed);
$detailed_payments = mysqli_fetch_all($detailed_payments_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_detailed);

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Finances - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .metric-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .metric-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
        .chart-container { position: relative; height: 300px; }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-800">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                </a>
                <span class="font-bold text-xl text-gray-800" data-en="Gym Finances" data-zh="馆务财务">Gym Finances</span>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
                <span class="text-gray-600"><?php echo date('F Y', strtotime($year . '-' . $month . '-01')); ?></span>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition" data-en="Logout" data-zh="退出登录">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <div class="container mx-auto px-6 py-12 max-w-7xl">
        <!-- Month Navigation -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-black text-gray-800" data-en="Financial Overview" data-zh="财务概览">Financial Overview</h1>
            <div class="flex items-center space-x-4">
                <select id="month-selector" class="bg-white border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php foreach ($available_months as $month_option): ?>
                        <option value="<?php echo $month_option; ?>" <?php echo $month_option === $selected_month ? 'selected' : ''; ?>>
                            <?php echo date('F Y', strtotime($month_option . '-01')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Key Metrics Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Monthly Revenue -->
            <div class="metric-card bg-gradient-to-br from-green-400 to-green-600 p-6 rounded-2xl shadow-lg text-white cursor-pointer hover:scale-105 transition-transform duration-200" 
                 onclick="toggleRevenueDetails()" 
                 title="Click to view detailed payments">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium" data-en="Monthly Revenue" data-zh="月收入">Monthly Revenue</p>
                        <p class="text-3xl font-bold">$<?php echo number_format($monthly_data['revenue'], 0); ?></p>
                        <p class="text-green-100 text-sm mt-1"><?php echo $monthly_data['payment_count']; ?> payments</p>
                        <p class="text-green-100 text-xs mt-2 opacity-75">Click to view details →</p>
                    </div>
                    <div class="bg-green-500 bg-opacity-30 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Class Attendance -->
            <div class="metric-card bg-gradient-to-br from-blue-400 to-blue-600 p-6 rounded-2xl shadow-lg text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">Class Attendance</p>
                        <p class="text-3xl font-bold"><?php echo number_format($monthly_data['attendance']); ?></p>
                        <p class="text-blue-100 text-sm mt-1"><?php echo $monthly_data['unique_attendees']; ?> unique members</p>
                    </div>
                    <div class="bg-blue-500 bg-opacity-30 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- New Members -->
            <div class="metric-card bg-gradient-to-br from-purple-400 to-purple-600 p-6 rounded-2xl shadow-lg text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">New Members</p>
                        <p class="text-3xl font-bold"><?php echo $monthly_data['new_members']; ?></p>
                        <p class="text-purple-100 text-sm mt-1">This month</p>
                    </div>
                    <div class="bg-purple-500 bg-opacity-30 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Revenue Per Member -->
            <div class="metric-card bg-gradient-to-br from-orange-400 to-orange-600 p-6 rounded-2xl shadow-lg text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">Revenue/Member</p>
                        <p class="text-3xl font-bold">$<?php echo number_format($monthly_data['avg_revenue_per_member'], 0); ?></p>
                        <p class="text-orange-100 text-sm mt-1">Monthly average</p>
                    </div>
                    <div class="bg-orange-500 bg-opacity-30 p-3 rounded-full">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2m0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Details Section (Expandable) -->
        <div id="revenueDetails" class="hidden mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-bold text-gray-800">Monthly Payment Details - <?php echo date('F Y', strtotime($current_month . '-01')); ?></h3>
                    <button onclick="toggleRevenueDetails()" class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <?php if (!empty($detailed_payments)): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member/Coach</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Membership Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($detailed_payments as $payment): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?php echo $payment['role'] === 'coach' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                <?php echo ucfirst($payment['role']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo htmlspecialchars($payment['membership_type'] ?? 'N/A'); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo date('M j, Y', strtotime($payment['payment_date'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-green-600">
                                            $<?php echo number_format($payment['payment_amount'], 2); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-sm font-medium text-gray-900 text-right">Total Revenue:</td>
                                    <td class="px-6 py-4 text-sm font-bold text-green-600">$<?php echo number_format($monthly_data['revenue'], 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <p class="text-gray-500 text-lg">No payments found for this month.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Charts and Detailed Analysis -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Revenue by Member Type Chart -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Revenue by Member Type</h3>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Membership Activity -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Membership Activity</h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Membership Renewals</span>
                        <span class="text-2xl font-bold text-green-600"><?php echo $monthly_data['renewals']; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Active Memberships</span>
                        <span class="text-2xl font-bold text-blue-600"><?php echo $monthly_data['active_memberships']; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Total Members</span>
                        <span class="text-2xl font-bold text-purple-600"><?php echo $monthly_data['total_members']; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">New Members</span>
                        <span class="text-2xl font-bold text-orange-600"><?php echo $monthly_data['new_members']; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions and Insights -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Quick Actions -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="submitted_payments.php?month=<?php echo htmlspecialchars($selected_month); ?>" class="block w-full bg-teal-600 text-white text-center py-3 px-4 rounded-lg hover:bg-teal-700 transition">
                        Submitted Payments
                    </a>
                    <a href="payment_management.php" class="block w-full bg-green-600 text-white text-center py-3 px-4 rounded-lg hover:bg-green-700 transition">
                        View Payment Details
                    </a>
                    <a href="manage_members.php" class="block w-full bg-blue-600 text-white text-center py-3 px-4 rounded-lg hover:bg-blue-700 transition">
                        Manage Members
                    </a>
                    <a href="manage_plans.php" class="block w-full bg-purple-600 text-white text-center py-3 px-4 rounded-lg hover:bg-purple-700 transition">
                        Manage Plans
                    </a>
                </div>
            </div>

            <!-- Financial Insights -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Financial Insights</h3>
                <div class="space-y-3 text-sm">
                    <div class="p-3 bg-blue-50 rounded-lg">
                        <p class="font-semibold text-blue-800">Revenue Efficiency</p>
                        <p class="text-blue-600">$<?php echo number_format($monthly_data['revenue'], 0); ?> from <?php echo $monthly_data['payment_count']; ?> payments</p>
                    </div>
                    <div class="p-3 bg-green-50 rounded-lg">
                        <p class="font-semibold text-green-800">Member Engagement</p>
                        <p class="text-green-600"><?php echo $monthly_data['unique_attendees']; ?> members attended classes</p>
                    </div>
                    <div class="p-3 bg-purple-50 rounded-lg">
                        <p class="font-semibold text-purple-800">Growth Rate</p>
                        <p class="text-purple-600"><?php echo $monthly_data['new_members']; ?> new members this month</p>
                    </div>
                </div>
            </div>

            <!-- Month Comparison -->
            <div class="bg-white p-6 rounded-2xl shadow-lg">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Month Overview</h3>
                <div class="space-y-3 text-sm">
                    <div class="p-3 bg-gray-50 rounded-lg">
                        <p class="font-semibold text-gray-800">Period</p>
                        <p class="text-gray-600"><?php echo date('F 1', strtotime($start_of_month)); ?> - <?php echo date('F j', strtotime($end_of_month)); ?>, <?php echo $year; ?></p>
                    </div>
                    <div class="p-3 bg-gray-50 rounded-lg">
                        <p class="font-semibold text-gray-800">Total Days</p>
                        <p class="text-gray-600"><?php echo date('j', strtotime($end_of_month)); ?> days</p>
                    </div>
                    <div class="p-3 bg-gray-50 rounded-lg">
                        <p class="font-semibold text-gray-800">Average Daily Revenue</p>
                        <p class="text-gray-600">$<?php echo number_format($monthly_data['revenue'] / date('j', strtotime($end_of_month)), 0); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Function to toggle revenue details visibility
        function toggleRevenueDetails() {
            const revenueDetails = document.getElementById('revenueDetails');
            if (revenueDetails.classList.contains('hidden')) {
                revenueDetails.classList.remove('hidden');
                // Smooth scroll to the details section
                revenueDetails.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                revenueDetails.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Month selector functionality
            const monthSelector = document.getElementById('month-selector');
            monthSelector.addEventListener('change', function() {
                window.location.href = '?month=' + this.value;
            });

            // Revenue by Member Type Chart
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            const revenueData = <?php echo json_encode($revenue_by_type); ?>;
            
            new Chart(revenueCtx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(revenueData).map(type => type || 'Unknown'),
                    datasets: [{
                        data: Object.values(revenueData),
                        backgroundColor: [
                            '#3B82F6', // blue
                            '#10B981', // green
                            '#F59E0B', // yellow
                            '#EF4444', // red
                            '#8B5CF6'  // purple
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return `${label}: $${value.toLocaleString()} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
