<?php
/**
 * Premium Billing Management Module
 * Comprehensive billing system with search, sorting, renewals, and payment tracking
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

// Automatically update expired paid memberships to overdue
// This runs silently in the background when the page loads
try {
    $auto_update_sql = "UPDATE active_memberships 
                       SET payment_status = 'overdue'
                       WHERE end_date < CURDATE() 
                         AND payment_status = 'paid'";
    mysqli_query($link, $auto_update_sql);
    
    // Also update user payment_status for consistency
    $update_users_sql = "UPDATE users u
                        INNER JOIN active_memberships am ON u.id = am.user_id
                        SET u.payment_status = 'overdue'
                        WHERE am.end_date < CURDATE() 
                          AND am.payment_status = 'overdue'
                          AND u.payment_status = 'active'";
    mysqli_query($link, $update_users_sql);
} catch (Exception $e) {
    // Silently fail - don't interrupt page load
    error_log("Auto-update overdue error: " . $e->getMessage());
}

// Get search and filter parameters
$search = $_GET["search"] ?? "";
$sort_by = $_GET["sort_by"] ?? "end_date"; // Default sort by expiry date
$sort_order = $_GET["sort_order"] ?? "ASC"; // ASC or DESC
$payment_status_filter = $_GET["payment_status"] ?? "";
$membership_type_filter = $_GET["membership_type"] ?? "";
$expiry_filter = $_GET["expiry_filter"] ?? ""; // upcoming, expired, all
$date_range_start = $_GET["date_start"] ?? "";
$date_range_end = $_GET["date_end"] ?? "";

// Build comprehensive query prioritizing active_memberships
// Only show historical memberships for users who don't have an active membership
$where_conditions = [];
$params = [];
$types = "";

// Base query for active memberships - these take precedence
$sql_active = "SELECT 
    u.id as user_id,
    u.first_name,
    u.last_name,
    u.email,
    u.phone_number,
    u.member_type,
    u.profile_picture_url,
    am.id as membership_id,
    am.membership_type,
    am.start_date,
    am.end_date,
    COALESCE(am.payment_status, 'pending') as payment_status,
    COALESCE(am.payment_amount, 0) as payment_amount,
    am.last_payment_date,
    am.payment_due_date,
    COALESCE(am.class_credits, 0) as class_credits,
    CASE 
        WHEN am.end_date >= CURDATE() THEN 'active'
        ELSE 'expired'
    END as membership_status,
    'active_membership' as membership_source,
    mp.category as plan_category,
    mp.price as plan_price,
    mp.duration_days as plan_duration
FROM users u
INNER JOIN active_memberships am ON u.id = am.user_id
LEFT JOIN membership_plans mp ON am.membership_type = mp.plan_name";

// Base query for historical memberships - only for users WITHOUT active memberships
$sql_history = "SELECT 
    u.id as user_id,
    u.first_name,
    u.last_name,
    u.email,
    u.phone_number,
    u.member_type,
    u.profile_picture_url,
    mh.id as membership_id,
    mh.membership_type,
    mh.start_date,
    mh.end_date,
    COALESCE(mh.payment_status, 'pending') as payment_status,
    COALESCE(mh.payment_amount, 0) as payment_amount,
    mh.last_payment_date,
    mh.payment_due_date,
    COALESCE(mh.class_credits, 0) as class_credits,
    CASE 
        WHEN mh.end_date >= CURDATE() THEN 'active'
        ELSE 'expired'
    END as membership_status,
    'history' as membership_source,
    mp.category as plan_category,
    mp.price as plan_price,
    mp.duration_days as plan_duration
FROM users u
INNER JOIN membership_history mh ON u.id = mh.user_id
LEFT JOIN membership_plans mp ON mh.membership_type = mp.plan_name
WHERE NOT EXISTS (
    SELECT 1 FROM active_memberships am2 
    WHERE am2.user_id = u.id
)";

// Build WHERE conditions for active memberships query
$where_active = "";
$where_history = "";
$params_active = [];
$params_history = [];
$types_active = "";
$types_history = "";

// Search filter
if (!empty($search)) {
    $search_param = "%$search%";
    $where_active .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone_number LIKE ?)";
    $where_history .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone_number LIKE ?)";
    $params_active = array_merge($params_active, [$search_param, $search_param, $search_param, $search_param]);
    $params_history = array_merge($params_history, [$search_param, $search_param, $search_param, $search_param]);
    $types_active .= "ssss";
    $types_history .= "ssss";
}

// Payment status filter
if (!empty($payment_status_filter)) {
    if ($payment_status_filter === 'paid') {
        // For 'paid' filter: only show active (non-expired) paid memberships
        // Expired memberships should be overdue, not paid
        $where_active .= " AND COALESCE(am.payment_status, 'pending') = ? AND am.end_date >= CURDATE()";
        $where_history .= " AND COALESCE(mh.payment_status, 'pending') = ? AND mh.end_date >= CURDATE()";
        $params_active[] = $payment_status_filter;
        $params_history[] = $payment_status_filter;
        $types_active .= "s";
        $types_history .= "s";
    } elseif ($payment_status_filter === 'overdue') {
        // For 'overdue' filter: show ONLY expired memberships (end_date < CURDATE())
        // This includes: records marked as overdue OR expired paid/pending memberships
        $where_active .= " AND (COALESCE(am.payment_status, 'pending') = 'overdue' OR (COALESCE(am.payment_status, 'pending') IN ('paid', 'pending') AND am.end_date < CURDATE())) AND am.end_date < CURDATE()";
        $where_history .= " AND (COALESCE(mh.payment_status, 'pending') = 'overdue' OR (COALESCE(mh.payment_status, 'pending') IN ('paid', 'pending') AND mh.end_date < CURDATE())) AND mh.end_date < CURDATE()";
        // No params needed for overdue filter (uses hardcoded values)
    } else {
        // For other statuses (pending), show all matching records
        $where_active .= " AND COALESCE(am.payment_status, 'pending') = ?";
        $where_history .= " AND COALESCE(mh.payment_status, 'pending') = ?";
        $params_active[] = $payment_status_filter;
        $params_history[] = $payment_status_filter;
        $types_active .= "s";
        $types_history .= "s";
    }
}

// Membership type filter
if (!empty($membership_type_filter)) {
    $where_active .= " AND am.membership_type = ?";
    $where_history .= " AND mh.membership_type = ?";
    $params_active[] = $membership_type_filter;
    $params_history[] = $membership_type_filter;
    $types_active .= "s";
    $types_history .= "s";
}

// Expiry filter
if ($expiry_filter === "upcoming") {
    $where_active .= " AND am.end_date >= CURDATE() AND am.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    $where_history .= " AND mh.end_date >= CURDATE() AND mh.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
} elseif ($expiry_filter === "expired") {
    $where_active .= " AND am.end_date < CURDATE()";
    $where_history .= " AND mh.end_date < CURDATE()";
} elseif ($expiry_filter === "active") {
    $where_active .= " AND am.end_date >= CURDATE()";
    $where_history .= " AND mh.end_date >= CURDATE()";
}

// Date range filter
if (!empty($date_range_start)) {
    $where_active .= " AND am.end_date >= ?";
    $where_history .= " AND mh.end_date >= ?";
    $params_active[] = $date_range_start;
    $params_history[] = $date_range_start;
    $types_active .= "s";
    $types_history .= "s";
}
if (!empty($date_range_end)) {
    $where_active .= " AND am.end_date <= ?";
    $where_history .= " AND mh.end_date <= ?";
    $params_active[] = $date_range_end;
    $params_history[] = $date_range_end;
    $types_active .= "s";
    $types_history .= "s";
}

// Apply WHERE clauses to queries
$sql_active .= $where_active;
$sql_history .= $where_history;

// Combine both queries with UNION ALL
$sql = "($sql_active) UNION ALL ($sql_history)";

// Sorting
$valid_sort_columns = ['end_date', 'start_date', 'last_name', 'first_name', 'payment_status', 'payment_amount', 'last_payment_date'];
$sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'end_date';
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

$sql .= " ORDER BY $sort_by $sort_order, last_name ASC, first_name ASC";

// Execute query - combine params from both queries (active first, then history)
// Since both queries use the same filter values, we duplicate them
$all_params = array_merge($params_active, $params_history);
$all_types = $types_active . $types_history;

$stmt = mysqli_prepare($link, $sql);
if (!empty($all_params)) {
    mysqli_stmt_bind_param($stmt, $all_types, ...$all_params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$members = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// For users with multiple memberships, prioritize active ones and show only the most recent
// Group by user_id and keep only the most relevant membership per user
$user_memberships = [];
foreach ($members as $member) {
    $user_id = $member['user_id'];
    
    // Additional post-processing filters as safety nets
    if ($payment_status_filter === 'paid') {
        // If filtering by 'paid', exclude expired memberships
        $is_expired = strtotime($member['end_date']) < time();
        if ($is_expired) {
            continue; // Skip expired memberships when filtering by 'paid'
        }
    } elseif ($payment_status_filter === 'overdue') {
        // If filtering by 'overdue', ONLY show expired memberships
        $is_expired = strtotime($member['end_date']) < time();
        if (!$is_expired) {
            continue; // Skip active (non-expired) memberships when filtering by 'overdue'
        }
    }
    
    // If we haven't seen this user yet, or if this is an active membership and previous wasn't
    if (!isset($user_memberships[$user_id])) {
        $user_memberships[$user_id] = $member;
    } else {
        $existing = $user_memberships[$user_id];
        
        // Prioritize active_membership source over history
        if ($member['membership_source'] === 'active_membership' && $existing['membership_source'] === 'history') {
            $user_memberships[$user_id] = $member;
        } 
        // If both are same source, keep the one with later end_date
        elseif ($member['membership_source'] === $existing['membership_source']) {
            if (strtotime($member['end_date']) > strtotime($existing['end_date'])) {
                $user_memberships[$user_id] = $member;
            }
        }
    }
}

// Convert back to array
$members = array_values($user_memberships);

// Get available membership types for filter
$plans_sql = "SELECT DISTINCT plan_name, category, price FROM membership_plans ORDER BY category, plan_name";
$plans_result = mysqli_query($link, $plans_sql);
$available_plans = [];
while ($plan = mysqli_fetch_assoc($plans_result)) {
    $available_plans[] = $plan;
}

// Calculate statistics
$total_members = count($members);
$active_count = 0;
$expired_count = 0;
$upcoming_renewals = 0;
$paid_count = 0;
$pending_count = 0;
$overdue_count = 0;
$total_revenue = 0;

foreach ($members as $member) {
    if ($member['membership_status'] === 'active') {
        $active_count++;
    } else {
        $expired_count++;
    }
    
    if ($member['membership_status'] === 'active') {
        $end_date = strtotime($member['end_date']);
        $days_until_expiry = ($end_date - time()) / (24 * 60 * 60);
        if ($days_until_expiry <= 30 && $days_until_expiry > 0) {
            $upcoming_renewals++;
        }
    }
    
    if ($member['payment_status'] === 'paid') {
        $paid_count++;
        $total_revenue += floatval($member['payment_amount'] ?? 0);
    } elseif ($member['payment_status'] === 'pending') {
        $pending_count++;
    } elseif ($member['payment_status'] === 'overdue') {
        $overdue_count++;
    }
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Billing Management - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: "Inter", -apple-system, BlinkMacSystemFont, sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .status-indicator {
            position: relative;
        }
        .status-indicator::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 50%;
            transform: translateY(-50%);
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .status-paid::before { background: #10b981; }
        .status-pending::before { background: #f59e0b; }
        .status-overdue::before { background: #ef4444; }
        .status-active { background: #10b981; color: white; }
        .status-expired { background: #6b7280; color: white; }
        .hover-lift {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .sortable-header {
            cursor: pointer;
            user-select: none;
        }
        .sortable-header:hover {
            background-color: #f3f4f6;
        }
        .table-row {
            transition: background-color 0.2s;
        }
        .table-row:hover {
            background-color: #f9fafb;
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation -->
    <nav class="glass-card shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-6">
                    <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-900 transition-colors duration-200 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span class="font-medium">Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-2xl font-bold text-gray-900">Premium Billing Management</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="payment_management.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200 font-medium">
                        <i class="fas fa-credit-card mr-2"></i>Payment Management
                    </a>
                    <a href="../logout.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors duration-200 font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header Section -->
        <div class="text-center mb-12">
            <h2 class="text-4xl font-bold gradient-text mb-4">Premium Billing System</h2>
            <p class="text-xl text-gray-600">Comprehensive billing management with renewals, history tracking, and advanced filtering</p>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-xl">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Members</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_members; ?></p>
                        <p class="text-xs text-gray-500">With membership history</p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-xl">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active Memberships</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $active_count; ?></p>
                        <p class="text-xs text-gray-500"><?php echo $upcoming_renewals; ?> renewals due soon</p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-xl">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Pending Payments</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $pending_count; ?></p>
                        <p class="text-xs text-gray-500">Require attention</p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-xl">
                        <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Revenue</p>
                        <p class="text-2xl font-bold text-gray-900">$<?php echo number_format($total_revenue, 2); ?></p>
                        <p class="text-xs text-gray-500">From paid memberships</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="glass-card rounded-2xl p-6 mb-8">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-search mr-2"></i>Search Members
                        </label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Name, email, or phone..." 
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-filter mr-2"></i>Payment Status
                        </label>
                        <select name="payment_status" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                            <option value="">All Statuses</option>
                            <option value="paid" <?php echo $payment_status_filter === "paid" ? "selected" : ""; ?>>Paid</option>
                            <option value="pending" <?php echo $payment_status_filter === "pending" ? "selected" : ""; ?>>Pending</option>
                            <option value="overdue" <?php echo $payment_status_filter === "overdue" ? "selected" : ""; ?>>Overdue</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag mr-2"></i>Membership Type
                        </label>
                        <select name="membership_type" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                            <option value="">All Types</option>
                            <?php foreach ($available_plans as $plan): ?>
                                <option value="<?php echo htmlspecialchars($plan['plan_name']); ?>" <?php echo $membership_type_filter === $plan['plan_name'] ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($plan['plan_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-alt mr-2"></i>Expiry Status
                        </label>
                        <select name="expiry_filter" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                            <option value="">All</option>
                            <option value="active" <?php echo $expiry_filter === "active" ? "selected" : ""; ?>>Active</option>
                            <option value="upcoming" <?php echo $expiry_filter === "upcoming" ? "selected" : ""; ?>>Upcoming Renewals (30 days)</option>
                            <option value="expired" <?php echo $expiry_filter === "expired" ? "selected" : ""; ?>>Expired</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date Range Start</label>
                        <input type="date" name="date_start" value="<?php echo htmlspecialchars($date_range_start); ?>" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Date Range End</label>
                        <input type="date" name="date_end" value="<?php echo htmlspecialchars($date_range_end); ?>" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                    </div>
                    <div class="flex items-end space-x-2">
                        <button type="submit" class="flex-1 bg-blue-600 text-white font-semibold py-3 px-6 rounded-xl hover:bg-blue-700 transition-all duration-200 hover-lift">
                            <i class="fas fa-search mr-2"></i>Apply Filters
                        </button>
                        <a href="billing_premium.php" class="px-4 py-3 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition-all duration-200">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Members Table -->
        <div class="glass-card rounded-2xl p-6 overflow-x-auto">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-semibold text-gray-900">Membership Records</h3>
                <div class="text-sm text-gray-600">
                    Showing <?php echo count($members); ?> record(s)
                </div>
            </div>
            
            <?php if (empty($members)): ?>
                <div class="text-center py-16">
                    <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-search text-3xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-400 mb-2">No Members Found</h3>
                    <p class="text-gray-500">Try adjusting your search criteria or filters</p>
                </div>
            <?php else: ?>
                <table class="w-full">
                    <thead>
                        <tr class="border-b-2 border-gray-200">
                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                <div class="flex items-center space-x-2">
                                    <span>Member</span>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700 sortable-header" onclick="sortTable('membership_type')">
                                <div class="flex items-center space-x-2">
                                    <span>Membership Type</span>
                                    <i class="fas fa-sort text-gray-400"></i>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700 sortable-header" onclick="sortTable('start_date')">
                                <div class="flex items-center space-x-2">
                                    <span>Start Date</span>
                                    <i class="fas fa-sort text-gray-400"></i>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700 sortable-header" onclick="sortTable('end_date')">
                                <div class="flex items-center space-x-2">
                                    <span>Expiry Date</span>
                                    <?php if ($sort_by === 'end_date'): ?>
                                        <i class="fas fa-sort-<?php echo $sort_order === 'ASC' ? 'up' : 'down'; ?> text-blue-600"></i>
                                    <?php else: ?>
                                        <i class="fas fa-sort text-gray-400"></i>
                                    <?php endif; ?>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700 sortable-header" onclick="sortTable('payment_status')">
                                <div class="flex items-center space-x-2">
                                    <span>Payment Status</span>
                                    <i class="fas fa-sort text-gray-400"></i>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700 sortable-header" onclick="sortTable('payment_amount')">
                                <div class="flex items-center space-x-2">
                                    <span>Amount</span>
                                    <i class="fas fa-sort text-gray-400"></i>
                                </div>
                            </th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Status</th>
                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <?php
                            $payment_class = "";
                            $payment_text = "Unknown";
                            $status_icon = "";
                            
                            if ($member["payment_status"] === "paid") {
                                $payment_class = "status-paid";
                                $payment_text = "Paid";
                                $status_icon = "fas fa-check-circle";
                            } elseif ($member["payment_status"] === "pending") {
                                $payment_class = "status-pending";
                                $payment_text = "Pending";
                                $status_icon = "fas fa-clock";
                            } elseif ($member["payment_status"] === "overdue") {
                                $payment_class = "status-overdue";
                                $payment_text = "Overdue";
                                $status_icon = "fas fa-exclamation-triangle";
                            }
                            
                            $is_expired = strtotime($member['end_date']) < time();
                            $days_until_expiry = ($is_expired ? 0 : (strtotime($member['end_date']) - time()) / (24 * 60 * 60));
                            ?>
                            <tr class="table-row border-b border-gray-100">
                                <td class="py-4 px-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0">
                                            <img src="<?php echo !empty($member['profile_picture_url']) ? '../' . htmlspecialchars($member['profile_picture_url']) : 'https://ui-avatars.com/api/?name=' . urlencode($member['first_name'] . ' ' . $member['last_name']) . '&background=667eea&color=fff&size=64'; ?>" 
                                                 alt="<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>" 
                                                 class="w-full h-full object-cover"
                                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($member['first_name'] . ' ' . $member['last_name']); ?>&background=667eea&color=fff&size=64'">
                                        </div>
                                        <div>
                                            <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($member['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded">
                                        <?php echo htmlspecialchars($member['membership_type'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-gray-700">
                                    <?php echo date("M j, Y", strtotime($member['start_date'])); ?>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-gray-700"><?php echo date("M j, Y", strtotime($member['end_date'])); ?></span>
                                        <?php if (!$is_expired): ?>
                                            <span class="text-xs text-gray-500">(<?php echo round($days_until_expiry); ?> days)</span>
                                        <?php else: ?>
                                            <span class="text-xs text-red-600 font-semibold">Expired</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="<?php echo $payment_class; ?> status-indicator px-3 py-1 rounded-lg text-xs font-semibold inline-flex items-center">
                                        <i class="<?php echo $status_icon; ?> mr-1"></i>
                                        <?php echo $payment_text; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 font-semibold text-gray-900">
                                    $<?php echo number_format(floatval($member['payment_amount'] ?? 0), 2); ?>
                                </td>
                                <td class="py-4 px-4">
                                    <?php if ($member['membership_status'] === 'active'): ?>
                                        <span class="status-active px-3 py-1 rounded-lg text-xs font-semibold">
                                            <i class="fas fa-check-circle mr-1"></i>Active
                                        </span>
                                    <?php else: ?>
                                        <span class="status-expired px-3 py-1 rounded-lg text-xs font-semibold">
                                            <i class="fas fa-times-circle mr-1"></i>Expired
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="viewHistory(<?php echo $member['user_id']; ?>, '<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>')" 
                                                class="text-purple-600 hover:text-purple-800 text-sm font-medium" title="View History">
                                            <i class="fas fa-history"></i>
                                        </button>
                                        <?php if ($member['membership_status'] === 'active'): ?>
                                            <button onclick="renewMembership(<?php echo $member['user_id']; ?>, '<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>', '<?php echo htmlspecialchars($member['membership_type']); ?>')" 
                                                    class="text-green-600 hover:text-green-800 text-sm font-medium" title="Renew">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button onclick="editPayment(<?php echo $member['user_id']; ?>, <?php echo $member['membership_id']; ?>, '<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>')" 
                                                class="text-blue-600 hover:text-blue-800 text-sm font-medium" title="Edit Payment">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($member['membership_source'] === 'active_membership'): ?>
                                            <button onclick="moveToHistory(<?php echo $member['user_id']; ?>, <?php echo $member['membership_id']; ?>, '<?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>')" 
                                                    class="text-orange-600 hover:text-orange-800 text-sm font-medium" title="Move to History">
                                                <i class="fas fa-archive"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Renewal Modal -->
    <div id="renewalModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-2xl bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Renew Membership</h3>
                    <button onclick="closeRenewalModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <form id="renewalForm">
                    <input type="hidden" id="renewalUserId" name="user_id">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Member</label>
                        <input type="text" id="renewalMemberName" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Plan</label>
                        <input type="text" id="renewalCurrentPlan" class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Start Date</label>
                        <input type="date" id="renewalStartDate" name="start_date" value="<?php echo date("Y-m-d"); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">New End Date</label>
                        <input type="date" id="renewalEndDate" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                        <input type="number" id="renewalPaymentAmount" name="payment_amount" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeRenewalModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            Renew
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function sortTable(column) {
            const urlParams = new URLSearchParams(window.location.search);
            const currentSort = urlParams.get('sort_by');
            const currentOrder = urlParams.get('sort_order') || 'ASC';
            
            // Toggle order if clicking the same column
            if (currentSort === column) {
                urlParams.set('sort_order', currentOrder === 'ASC' ? 'DESC' : 'ASC');
            } else {
                urlParams.set('sort_by', column);
                urlParams.set('sort_order', 'ASC');
            }
            
            window.location.search = urlParams.toString();
        }

        function viewHistory(userId, memberName) {
            window.location.href = `payment_management.php?search=${encodeURIComponent(memberName)}`;
        }

        function renewMembership(userId, memberName, currentPlan) {
            document.getElementById('renewalUserId').value = userId;
            document.getElementById('renewalMemberName').value = memberName;
            document.getElementById('renewalCurrentPlan').value = currentPlan;
            
            // Set default end date to 30 days from now
            const endDate = new Date();
            endDate.setDate(endDate.getDate() + 30);
            document.getElementById('renewalEndDate').value = endDate.toISOString().split('T')[0];
            
            document.getElementById('renewalModal').classList.remove('hidden');
        }

        function closeRenewalModal() {
            document.getElementById('renewalModal').classList.add('hidden');
        }

        function editPayment(userId, membershipId, memberName) {
            window.location.href = `payment_management.php?search=${encodeURIComponent(memberName)}`;
        }

        function moveToHistory(userId, membershipId, memberName) {
            if (confirm(`Are you sure you want to move ${memberName}'s membership to history?\n\nThis will archive their membership and remove it from active memberships.`)) {
                const formData = new FormData();
                formData.append('action', 'move_to_history');
                formData.append('user_id', userId);
                formData.append('membership_id', membershipId);
                
                fetch('billing_handler.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Membership moved to history successfully!');
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to move membership to history'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            }
        }

        // Handle renewal form submission
        document.getElementById('renewalForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'renew');
            
            fetch('payment_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Membership renewed successfully!');
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to renew membership'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });
    </script>
</body>
</html>

