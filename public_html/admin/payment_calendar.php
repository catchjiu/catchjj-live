<?php
// Payment Calendar - Google Calendar-like interface for payment due dates
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin", "coach"]);

// Get current month and year from URL parameters, default to current date
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validate month and year
if ($current_month < 1 || $current_month > 12) {
    $current_month = date('n');
}
if ($current_year < 2020 || $current_year > 2030) {
    $current_year = date('Y');
}

// Calculate previous and next month/year
$prev_month = $current_month - 1;
$prev_year = $current_year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $current_month + 1;
$next_year = $current_year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Get first and last day of current month
$first_day = date('Y-m-01', mktime(0, 0, 0, $current_month, 1, $current_year));
$last_day = date('Y-m-t', mktime(0, 0, 0, $current_month, 1, $current_year));

// Get the first day of the week for the month (to know where to start the calendar)
$first_day_of_week = date('w', strtotime($first_day)); // 0 = Sunday, 1 = Monday, etc.

// Get number of days in the month
$days_in_month = date('t', mktime(0, 0, 0, $current_month, 1, $current_year));

// Fetch payment data for the current month
// Use DISTINCT to avoid duplicates and get the most recent membership per user
$payments_sql = "SELECT DISTINCT
    u.id AS user_id,
    u.first_name,
    u.last_name,
    u.email,
    u.phone_number,
    u.member_type,
    COALESCE(
        m.payment_due_date,
        DATE_ADD(
            COALESCE(m.last_payment_date, m.start_date, DATE_SUB(m.end_date, INTERVAL COALESCE(mp.duration_days, 30) DAY)),
            INTERVAL COALESCE(mp.duration_days, 30) DAY
        )
    ) AS due_date,
    COALESCE(m.payment_status, 'pending') AS payment_status,
    COALESCE(m.payment_amount, mp.price) AS payment_amount,
    m.membership_type,
    m.last_payment_date,
    m.end_date,
    mp.category AS plan_category
FROM users u 
JOIN (
    SELECT user_id, MAX(id) as latest_membership_id
    FROM active_memberships 
    WHERE end_date >= CURDATE()
    GROUP BY user_id
) latest ON u.id = latest.user_id
JOIN active_memberships m ON latest.latest_membership_id = m.id
LEFT JOIN membership_plans mp ON m.membership_type = mp.plan_name
WHERE u.role = 'member'
    AND COALESCE(
        m.payment_due_date,
        DATE_ADD(
            COALESCE(m.last_payment_date, m.start_date, DATE_SUB(m.end_date, INTERVAL COALESCE(mp.duration_days, 30) DAY)),
            INTERVAL COALESCE(mp.duration_days, 30) DAY
        )
    ) BETWEEN ? AND ?
ORDER BY due_date, u.last_name, u.first_name";

$payments_data = [];
if ($stmt = mysqli_prepare($link, $payments_sql)) {
    mysqli_stmt_bind_param($stmt, "ss", $first_day, $last_day);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $day = date('j', strtotime($row['due_date'])); // Day of month (1-31)
        if (!isset($payments_data[$day])) {
            $payments_data[$day] = [];
        }
        $payments_data[$day][] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Get payment statistics for the current month (using the same logic to avoid duplicates)
$stats_sql = "SELECT 
    COUNT(DISTINCT u.id) AS total_payments,
    SUM(CASE WHEN COALESCE(m.payment_status, 'pending') = 'paid' THEN 1 ELSE 0 END) AS paid_payments,
    SUM(CASE WHEN COALESCE(m.payment_status, 'pending') = 'pending' THEN 1 ELSE 0 END) AS pending_payments,
    SUM(CASE WHEN COALESCE(m.payment_status, 'pending') = 'overdue' THEN 1 ELSE 0 END) AS overdue_payments,
    SUM(CASE WHEN COALESCE(m.payment_status, 'pending') = 'paid' THEN COALESCE(m.payment_amount, mp.price) ELSE 0 END) AS total_revenue
FROM users u 
JOIN (
    SELECT user_id, MAX(id) as latest_membership_id
    FROM active_memberships 
    WHERE end_date >= CURDATE()
    GROUP BY user_id
) latest ON u.id = latest.user_id
JOIN active_memberships m ON latest.latest_membership_id = m.id
LEFT JOIN membership_plans mp ON m.membership_type = mp.plan_name
WHERE u.role = 'member'
    AND COALESCE(
        m.payment_due_date,
        DATE_ADD(
            COALESCE(m.last_payment_date, m.start_date, DATE_SUB(m.end_date, INTERVAL COALESCE(mp.duration_days, 30) DAY)),
            INTERVAL COALESCE(mp.duration_days, 30) DAY
        )
    ) BETWEEN ? AND ?";

$stats = ['total_payments' => 0, 'paid_payments' => 0, 'pending_payments' => 0, 'overdue_payments' => 0, 'total_revenue' => 0];
if ($stmt = mysqli_prepare($link, $stats_sql)) {
    mysqli_stmt_bind_param($stmt, "ss", $first_day, $last_day);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $stats = mysqli_fetch_assoc($result) ?: $stats;
    mysqli_stmt_close($stmt);
}

mysqli_close($link);

// Month names for display
$month_names = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

$current_month_name = $month_names[$current_month];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Calendar - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .calendar-day {
            min-height: 120px;
            transition: all 0.2s ease-in-out;
        }
        .calendar-day:hover {
            background-color: #f8fafc;
        }
        .payment-item {
            font-size: 0.75rem;
            line-height: 1.2;
        }
        /* Use plain CSS colors; no Tailwind build step needed */
        .payment-status-paid { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .payment-status-pending { background-color: #fef9c3; color: #854d0e; border: 1px solid #fde68a; }
        .payment-status-overdue { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-md border-b">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-800">
                    <i class="fas fa-arrow-left mr-2"></i><span data-en="Back to Dashboard" data-zh="返回仪表盘">Back to Dashboard</span>
                </a>
                <span class="text-gray-300">|</span>
                <span class="font-bold text-xl text-gray-800" data-en="Payment Calendar" data-zh="付款日历">Payment Calendar</span>
            </div>
            <div class="flex items-center space-x-4">
                <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition font-medium text-sm">中文</button>
                <span class="text-sm text-gray-600"><span data-en="Welcome" data-zh="欢迎">Welcome</span>, <?php echo htmlspecialchars($_SESSION["full_name"]); ?></span>
                <a href="../logout.php" class="bg-purple-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-purple-700 transition" data-en="Logout" data-zh="退出登录">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-8">
        <!-- Header with Statistics -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800 mb-4 lg:mb-0">
                    <i class="fas fa-calendar-alt mr-3 text-indigo-600"></i>
                    <span data-en="Payment Calendar" data-zh="付款日历">Payment Calendar</span>
                </h1>
                
                <!-- Month Navigation -->
                <div class="flex items-center space-x-4">
                    <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" 
                       class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition">
                        <i class="fas fa-chevron-left mr-2"></i>Previous
                    </a>
                    <h2 class="text-xl font-semibold text-gray-800 min-w-[200px] text-center">
                        <?php echo $current_month_name . ' ' . $current_year; ?>
                    </h2>
                    <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" 
                       class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition">
                        Next<i class="fas fa-chevron-right ml-2"></i>
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <h3 class="text-sm font-medium text-blue-600">Total Payments</h3>
                    <p class="text-2xl font-bold text-blue-800"><?php echo $stats['total_payments']; ?></p>
                </div>
                <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                    <h3 class="text-sm font-medium text-green-600">Paid</h3>
                    <p class="text-2xl font-bold text-green-800"><?php echo $stats['paid_payments']; ?></p>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                    <h3 class="text-sm font-medium text-yellow-600">Pending</h3>
                    <p class="text-2xl font-bold text-yellow-800"><?php echo $stats['pending_payments']; ?></p>
                </div>
                <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                    <h3 class="text-sm font-medium text-red-600">Overdue</h3>
                    <p class="text-2xl font-bold text-red-800"><?php echo $stats['overdue_payments']; ?></p>
                </div>
                <div class="bg-emerald-50 p-4 rounded-lg border border-emerald-200">
                    <h3 class="text-sm font-medium text-emerald-600">Revenue</h3>
                    <p class="text-2xl font-bold text-emerald-800">$<?php echo number_format($stats['total_revenue'], 0); ?></p>
                </div>
            </div>
        </div>

        <!-- Calendar -->
        <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
            <!-- Calendar Header -->
            <div class="bg-gray-50 border-b grid grid-cols-7 text-center">
                <div class="p-4 font-semibold text-gray-700 border-r">Sunday</div>
                <div class="p-4 font-semibold text-gray-700 border-r">Monday</div>
                <div class="p-4 font-semibold text-gray-700 border-r">Tuesday</div>
                <div class="p-4 font-semibold text-gray-700 border-r">Wednesday</div>
                <div class="p-4 font-semibold text-gray-700 border-r">Thursday</div>
                <div class="p-4 font-semibold text-gray-700 border-r">Friday</div>
                <div class="p-4 font-semibold text-gray-700">Saturday</div>
            </div>

            <!-- Calendar Body -->
            <div class="grid grid-cols-7">
                <?php
                // Add empty cells for days before the first day of the month
                for ($i = 0; $i < $first_day_of_week; $i++) {
                    echo '<div class="calendar-day p-3 border-r border-b bg-gray-50"></div>';
                }

                // Add cells for each day of the month
                for ($day = 1; $day <= $days_in_month; $day++) {
                    $is_today = ($day == date('j') && $current_month == date('n') && $current_year == date('Y'));
                    $day_class = $is_today ? 'bg-blue-50 border-blue-200' : '';
                    
                    echo '<div class="calendar-day p-3 border-r border-b relative ' . $day_class . '">';
                    echo '<div class="font-semibold text-gray-800 mb-2">' . $day . '</div>';
                    
                    // Display payments for this day
                    if (isset($payments_data[$day])) {
                        $payment_count = count($payments_data[$day]);
                        
                        // Show first few payments directly
                        $display_limit = 3;
                        for ($i = 0; $i < min($display_limit, $payment_count); $i++) {
                            $payment = $payments_data[$day][$i];
                            $status_class = 'payment-status-' . $payment['payment_status'];
                            
                            echo '<div class="payment-item mb-1 p-1 rounded border cursor-pointer ' . $status_class . '" 
                                    onclick="showPaymentModal(' . htmlspecialchars(json_encode($payment)) . ')">';
                            echo '<div class="font-medium">' . htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']) . '</div>';
                            echo '<div class="text-xs">$' . number_format($payment['payment_amount'], 0) . '</div>';
                            echo '</div>';
                        }
                        
                        // Show "X more" if there are additional payments
                        if ($payment_count > $display_limit) {
                            $remaining = $payment_count - $display_limit;
                            echo '<div class="text-xs text-gray-600 mt-1 cursor-pointer hover:text-blue-600" 
                                    onclick="showDayModal(' . $day . ', ' . htmlspecialchars(json_encode($payments_data[$day])) . ')">';
                            echo '+ ' . $remaining . ' more';
                            echo '</div>';
                        }
                    }
                    
                    echo '</div>';
                }

                // Fill remaining cells to complete the grid
                $total_cells = ceil(($days_in_month + $first_day_of_week) / 7) * 7;
                $remaining_cells = $total_cells - ($days_in_month + $first_day_of_week);
                for ($i = 0; $i < $remaining_cells; $i++) {
                    echo '<div class="calendar-day p-3 border-r border-b bg-gray-50"></div>';
                }
                ?>
            </div>
        </div>

        <!-- Legend -->
        <div class="mt-6 bg-white rounded-lg shadow p-4">
            <h3 class="font-semibold text-gray-800 mb-3">Payment Status Legend</h3>
            <div class="flex flex-wrap gap-4">
                <div class="flex items-center">
                    <div class="w-4 h-4 rounded payment-status-paid mr-2"></div>
                    <span class="text-sm text-gray-700">Paid</span>
                </div>
                <div class="flex items-center">
                    <div class="w-4 h-4 rounded payment-status-pending mr-2"></div>
                    <span class="text-sm text-gray-700">Pending</span>
                </div>
                <div class="flex items-center">
                    <div class="w-4 h-4 rounded payment-status-overdue mr-2"></div>
                    <span class="text-sm text-gray-700">Overdue</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Detail Modal -->
    <div id="paymentModal" class="modal">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Payment Details</h3>
                    <button onclick="closeModal('paymentModal')" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="paymentModalContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Day Detail Modal -->
    <div id="dayModal" class="modal">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800" id="dayModalTitle">Payments for Day</h3>
                    <button onclick="closeModal('dayModal')" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="dayModalContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <script>
        function showPaymentModal(payment) {
            const modal = document.getElementById('paymentModal');
            const content = document.getElementById('paymentModalContent');
            
            const statusColors = {
                'paid': 'text-green-800 bg-green-100',
                'pending': 'text-yellow-800 bg-yellow-100',
                'overdue': 'text-red-800 bg-red-100'
            };
            
            content.innerHTML = `
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-semibold text-gray-800">${payment.first_name} ${payment.last_name}</h4>
                        <span class="px-3 py-1 rounded-full text-sm font-medium ${statusColors[payment.payment_status] || 'text-gray-800 bg-gray-100'}">
                            ${payment.payment_status.charAt(0).toUpperCase() + payment.payment_status.slice(1)}
                        </span>
                    </div>
                    <div class="text-sm text-gray-600">
                        <p><strong>Email:</strong> ${payment.email}</p>
                        <p><strong>Phone:</strong> ${payment.phone_number || 'N/A'}</p>
                        <p><strong>Member Type:</strong> ${payment.member_type}</p>
                        <p><strong>Membership:</strong> ${payment.membership_type}</p>
                        <p><strong>Plan Category:</strong> ${payment.plan_category || 'N/A'}</p>
                    </div>
                    <div class="border-t pt-3">
                        <p class="text-sm"><strong>Payment Amount:</strong> $${parseFloat(payment.payment_amount).toFixed(2)}</p>
                        <p class="text-sm"><strong>Due Date:</strong> ${new Date(payment.payment_due_date).toLocaleDateString()}</p>
                        <p class="text-sm"><strong>Last Payment:</strong> ${payment.last_payment_date ? new Date(payment.last_payment_date).toLocaleDateString() : 'Never'}</p>
                        <p class="text-sm"><strong>Membership Ends:</strong> ${new Date(payment.end_date).toLocaleDateString()}</p>
                    </div>
                    <div class="flex space-x-2 pt-3">
                        <a href="payment_management.php?search=${payment.email}" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition">
                            Manage Payment
                        </a>
                        <a href="edit_member.php?id=${payment.user_id}" 
                           class="bg-gray-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-700 transition">
                            Edit Member
                        </a>
                    </div>
                </div>
            `;
            
            modal.classList.add('show');
        }
        
        function showDayModal(day, payments) {
            const modal = document.getElementById('dayModal');
            const title = document.getElementById('dayModalTitle');
            const content = document.getElementById('dayModalContent');
            
            title.textContent = `Payments for ${<?php echo json_encode($current_month_name); ?>} ${day}, ${<?php echo $current_year; ?>}`;
            
            const statusColors = {
                'paid': 'text-green-800 bg-green-100',
                'pending': 'text-yellow-800 bg-yellow-100',
                'overdue': 'text-red-800 bg-red-100'
            };
            
            let html = '<div class="space-y-3">';
            payments.forEach(payment => {
                html += `
                    <div class="border rounded-lg p-4 hover:bg-gray-50 cursor-pointer" 
                         onclick="closeModal('dayModal'); showPaymentModal(${JSON.stringify(payment).replace(/"/g, '&quot;')})">
                        <div class="flex items-center justify-between mb-2">
                            <h5 class="font-semibold text-gray-800">${payment.first_name} ${payment.last_name}</h5>
                            <span class="px-2 py-1 rounded-full text-xs font-medium ${statusColors[payment.payment_status] || 'text-gray-800 bg-gray-100'}">
                                ${payment.payment_status.charAt(0).toUpperCase() + payment.payment_status.slice(1)}
                            </span>
                        </div>
                        <div class="text-sm text-gray-600">
                            <p><strong>Amount:</strong> $${parseFloat(payment.payment_amount).toFixed(2)}</p>
                            <p><strong>Membership:</strong> ${payment.membership_type}</p>
                            <p><strong>Email:</strong> ${payment.email}</p>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            
            content.innerHTML = html;
            modal.classList.add('show');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const paymentModal = document.getElementById('paymentModal');
            const dayModal = document.getElementById('dayModal');
            
            if (event.target === paymentModal) {
                paymentModal.classList.remove('show');
            }
            if (event.target === dayModal) {
                dayModal.classList.remove('show');
            }
        }
        
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal('paymentModal');
                closeModal('dayModal');
            }
        });
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
