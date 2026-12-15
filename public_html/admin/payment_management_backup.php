<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database config
require_once "../db_config.php";

// Start the session
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin']);

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'update_payment_status':
            $user_id = $_POST['user_id'] ?? 0;
            $membership_id = $_POST['membership_id'] ?? 0;
            $payment_status = $_POST['payment_status'] ?? '';
            $payment_amount = $_POST['payment_amount'] ?? 0;
            $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
            $membership_start_date = $_POST['membership_start_date'] ?? '';
            $membership_end_date = $_POST['membership_end_date'] ?? '';
            
            if ($user_id && $membership_id && $payment_status) {
                mysqli_begin_transaction($link);
                try {
                    // Update membership payment status and dates
                    $sql_update = "UPDATE active_memberships SET payment_status = ?, last_payment_date = ?, payment_amount = ?, start_date = ?, end_date = ? WHERE id = ?";
                    $stmt_update = mysqli_prepare($link, $sql_update);
                    if (!$stmt_update) {
                        throw new Exception("Failed to prepare membership update: " . mysqli_error($link));
                    }
                    mysqli_stmt_bind_param($stmt_update, "ssdssi", $payment_status, $payment_date, $payment_amount, $membership_start_date, $membership_end_date, $membership_id);
                    if (!mysqli_stmt_execute($stmt_update)) {
                        throw new Exception("Failed to update membership: " . mysqli_stmt_error($stmt_update));
                    }
                    mysqli_stmt_close($stmt_update);
                    
                    // Update user payment status
                    $user_status = ($payment_status === 'paid') ? 'active' : 'overdue';
                    $sql_user = "UPDATE users SET payment_status = ?, last_payment_date = ? WHERE id = ?";
                    $stmt_user = mysqli_prepare($link, $sql_user);
                    if (!$stmt_user) {
                        throw new Exception("Failed to prepare user update: " . mysqli_error($link));
                    }
                    mysqli_stmt_bind_param($stmt_user, "ssi", $user_status, $payment_date, $user_id);
                    if (!mysqli_stmt_execute($stmt_user)) {
                        throw new Exception("Failed to update user: " . mysqli_stmt_error($stmt_user));
                    }
                    mysqli_stmt_close($stmt_user);
                    
                    // Record payment history
                    if ($payment_status === 'paid' && $payment_amount > 0) {
                        $sql_history = "INSERT INTO payment_history (user_id, membership_id, payment_amount, payment_date, payment_status) VALUES (?, ?, ?, ?, 'completed')";
                        $stmt_history = mysqli_prepare($link, $sql_history);
                        if (!$stmt_history) {
                            throw new Exception("Failed to prepare payment history insert: " . mysqli_error($link));
                        }
                        mysqli_stmt_bind_param($stmt_history, "iids", $user_id, $membership_id, $payment_amount, $payment_date);
                        if (!mysqli_stmt_execute($stmt_history)) {
                            throw new Exception("Failed to insert payment history: " . mysqli_stmt_error($stmt_history));
                        }
                        mysqli_stmt_close($stmt_history);
                    }
                    
                    mysqli_commit($link);
                    echo json_encode(['success' => true, 'message' => 'Payment status updated successfully']);
                } catch (Exception $e) {
                    mysqli_rollback($link);
                    echo json_encode(['success' => false, 'message' => 'Error updating payment status: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Missing required data']);
            }
            exit;
            
        case 'get_payment_details':
            $user_id = $_POST['user_id'] ?? 0;
            if ($user_id) {
                $sql = "SELECT m.*, u.first_name, u.last_name, u.email FROM active_memberships m JOIN users u ON m.user_id = u.id WHERE m.user_id = ? ORDER BY m.end_date DESC";
                $stmt = mysqli_prepare($link, $sql);
                mysqli_stmt_bind_param($stmt, "i", $user_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $memberships = mysqli_fetch_all($result, MYSQLI_ASSOC);
                mysqli_stmt_close($stmt);
                
                echo json_encode(['success' => true, 'memberships' => $memberships]);
            } else {
                echo json_encode(['success' => false, 'message' => 'User ID required']);
            }
            exit;
            
        case 'get_payment_history':
            $user_id = $_POST['user_id'] ?? 0;
            if ($user_id) {
                // Get payment history from payment_history table
                $sql_history = "SELECT ph.*, m.membership_type, m.start_date, m.end_date 
                               FROM payment_history ph 
                               LEFT JOIN active_memberships m ON ph.membership_id = m.id 
                               WHERE ph.user_id = ? 
                               ORDER BY ph.payment_date DESC";
                $stmt_history = mysqli_prepare($link, $sql_history);
                mysqli_stmt_bind_param($stmt_history, "i", $user_id);
                mysqli_stmt_execute($stmt_history);
                $result_history = mysqli_stmt_get_result($stmt_history);
                $payment_history = mysqli_fetch_all($result_history, MYSQLI_ASSOC);
                mysqli_stmt_close($stmt_history);
                
                // Get current membership details
                $sql_membership = "SELECT m.*, u.first_name, u.last_name, u.email, u.member_type 
                                  FROM active_memberships m 
                                  JOIN users u ON m.user_id = u.id 
                                  WHERE m.user_id = ? 
                                  ORDER BY m.end_date DESC 
                                  LIMIT 1";
                $stmt_membership = mysqli_prepare($link, $sql_membership);
                mysqli_stmt_bind_param($stmt_membership, "i", $user_id);
                mysqli_stmt_execute($stmt_membership);
                $result_membership = mysqli_stmt_get_result($stmt_membership);
                $current_membership = mysqli_fetch_assoc($result_membership);
                mysqli_stmt_close($stmt_membership);
                
                echo json_encode([
                    'success' => true, 
                    'payment_history' => $payment_history,
                    'current_membership' => $current_membership
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'User ID required']);
            }
            exit;
            
        case 'confirm_payment':
            $payment_id = $_POST['payment_id'] ?? 0;
            if ($payment_id) {
                mysqli_begin_transaction($link);
                try {
                    // First, get the payment details to update the membership
                    $sql_get_payment = "SELECT ph.*, u.first_name, u.last_name FROM payment_history ph 
                                       JOIN users u ON ph.user_id = u.id 
                                       WHERE ph.id = ?";
                    $stmt_get_payment = mysqli_prepare($link, $sql_get_payment);
                    mysqli_stmt_bind_param($stmt_get_payment, "i", $payment_id);
                    mysqli_stmt_execute($stmt_get_payment);
                    $result_payment = mysqli_stmt_get_result($stmt_get_payment);
                    $payment = mysqli_fetch_assoc($result_payment);
                    mysqli_stmt_close($stmt_get_payment);
                    
                    if (!$payment) {
                        throw new Exception("Payment not found");
                    }
                    
                    // Update payment status to completed
                    $sql_update_payment = "UPDATE payment_history SET payment_status = 'completed' WHERE id = ?";
                    $stmt_update_payment = mysqli_prepare($link, $sql_update_payment);
                    mysqli_stmt_bind_param($stmt_update_payment, "i", $payment_id);
                    if (!mysqli_stmt_execute($stmt_update_payment)) {
                        throw new Exception("Failed to update payment status: " . mysqli_stmt_error($stmt_update_payment));
                    }
                    mysqli_stmt_close($stmt_update_payment);
                    
                    // Update or create membership with the payment details
                    // Calculate membership period based on payment amount and typical plans
                    $membership_type = 'Membership Renewal'; // Default type
                    $start_date = date('Y-m-d'); // Start from today
                    $end_date = date('Y-m-d', strtotime('+1 month')); // Default 1 month
                    
                    // Try to determine membership type and duration based on payment amount
                    if ($payment['payment_amount'] >= 100) {
                        $membership_type = 'Annual Membership';
                        $end_date = date('Y-m-d', strtotime('+1 year'));
                    } elseif ($payment['payment_amount'] >= 50) {
                        $membership_type = 'Monthly Membership';
                        $end_date = date('Y-m-d', strtotime('+1 month'));
                    } elseif ($payment['payment_amount'] >= 25) {
                        $membership_type = 'Class Pass';
                        $end_date = date('Y-m-d', strtotime('+2 weeks'));
                    }
                    
                    // Update or insert membership
                    $sql_membership = "INSERT INTO memberships (user_id, membership_type, start_date, end_date, payment_amount, payment_status, last_payment_date, class_credits) 
                                      VALUES (?, ?, ?, ?, ?, 'paid', NOW(), 0) 
                                      ON DUPLICATE KEY UPDATE 
                                      membership_type = VALUES(membership_type), 
                                      start_date = VALUES(start_date), 
                                      end_date = VALUES(end_date), 
                                      payment_amount = VALUES(payment_amount),
                                      payment_status = 'paid',
                                      last_payment_date = NOW()";
                    
                    $stmt_membership = mysqli_prepare($link, $sql_membership);
                    mysqli_stmt_bind_param($stmt_membership, "isssd", $payment['user_id'], $membership_type, $start_date, $end_date, $payment['payment_amount']);
                    
                    if (!mysqli_stmt_execute($stmt_membership)) {
                        throw new Exception("Failed to update membership: " . mysqli_stmt_error($stmt_membership));
                    }
                    mysqli_stmt_close($stmt_membership);
                    
                    // Update user payment status
                    $sql_user = "UPDATE users SET payment_status = 'active', last_payment_date = NOW() WHERE id = ?";
                    $stmt_user = mysqli_prepare($link, $sql_user);
                    mysqli_stmt_bind_param($stmt_user, "i", $payment['user_id']);
                    mysqli_stmt_execute($stmt_user);
                    mysqli_stmt_close($stmt_user);
                    
                    mysqli_commit($link);
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Payment confirmed and membership updated successfully',
                        'membership_type' => $membership_type,
                        'start_date' => $start_date,
                        'end_date' => $end_date
                    ]);
                } catch (Exception $e) {
                    mysqli_rollback($link);
                    echo json_encode(['success' => false, 'message' => 'Error confirming payment: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Payment ID required']);
            }
            exit;
            
        case 'update_membership':
            $user_id = $_POST['user_id'] ?? 0;
            $plan_id = $_POST['plan_id'] ?? 0;
            $start_date = $_POST['start_date'] ?? date('Y-m-d');
            $end_date = $_POST['end_date'] ?? '';
            $payment_amount = $_POST['payment_amount'] ?? 0;
            
            if ($user_id && $plan_id && $end_date) {
                mysqli_begin_transaction($link);
                try {
                    // Get plan details
                    $sql_plan = "SELECT plan_name, price FROM membership_plans WHERE id = ?";
                    $stmt_plan = mysqli_prepare($link, $sql_plan);
                    mysqli_stmt_bind_param($stmt_plan, "i", $plan_id);
                    mysqli_stmt_execute($stmt_plan);
                    $result_plan = mysqli_stmt_get_result($stmt_plan);
                    $plan = mysqli_fetch_assoc($result_plan);
                    mysqli_stmt_close($stmt_plan);
                    
                    if (!$plan) {
                        throw new Exception("Invalid plan selected");
                    }
                    
                    // Update or insert membership
                    $sql_membership = "INSERT INTO memberships (user_id, membership_type, start_date, end_date, payment_amount, payment_status, last_payment_date, class_credits) 
                                      VALUES (?, ?, ?, ?, ?, 'paid', NOW(), 0) 
                                      ON DUPLICATE KEY UPDATE 
                                      membership_type = VALUES(membership_type), 
                                      start_date = VALUES(start_date), 
                                      end_date = VALUES(end_date), 
                                      payment_amount = VALUES(payment_amount),
                                      payment_status = 'paid',
                                      last_payment_date = NOW()";
                    
                    $stmt_membership = mysqli_prepare($link, $sql_membership);
                    mysqli_stmt_bind_param($stmt_membership, "isssd", $user_id, $plan['plan_name'], $start_date, $end_date, $payment_amount);
                    
                    if (!mysqli_stmt_execute($stmt_membership)) {
                        throw new Exception("Failed to update membership: " . mysqli_stmt_error($stmt_membership));
                    }
                    mysqli_stmt_close($stmt_membership);
                    
                    // Update user payment status
                    $sql_user = "UPDATE users SET payment_status = 'active', last_payment_date = NOW() WHERE id = ?";
                    $stmt_user = mysqli_prepare($link, $sql_user);
                    mysqli_stmt_bind_param($stmt_user, "i", $user_id);
                    mysqli_stmt_execute($stmt_user);
                    mysqli_stmt_close($stmt_user);
                    
                    // Record payment history
                    $sql_history = "INSERT INTO payment_history (user_id, payment_amount, payment_date, payment_status, notes) 
                                   VALUES (?, ?, NOW(), 'completed', ?)";
                    $stmt_history = mysqli_prepare($link, $sql_history);
                    $notes = "Membership updated to: " . $plan['plan_name'];
                    mysqli_stmt_bind_param($stmt_history, "ids", $user_id, $payment_amount, $notes);
                    mysqli_stmt_execute($stmt_history);
                    mysqli_stmt_close($stmt_history);
                    
                    mysqli_commit($link);
                    echo json_encode(['success' => true, 'message' => 'Membership updated successfully']);
                } catch (Exception $e) {
                    mysqli_rollback($link);
                    echo json_encode(['success' => false, 'message' => 'Error updating membership: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Missing required data']);
            }
            exit;
            
        case 'get_new_payments':
            // Get all payments with 'pending' status (made by members from dashboard)
            $sql = "SELECT ph.*, u.first_name, u.last_name, u.email, u.phone_number, u.member_type, u.old_card 
                    FROM payment_history ph 
                    JOIN users u ON ph.user_id = u.id 
                    WHERE ph.payment_status = 'pending' 
                    ORDER BY ph.payment_date DESC, ph.created_at DESC";
            
            $result = mysqli_query($link, $sql);
            $new_payments = [];
            
            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $new_payments[] = $row;
                }
                mysqli_free_result($result);
            }
            
            echo json_encode(['success' => true, 'payments' => $new_payments]);
            exit;
    }
}

// Handle search and filter parameters
$search = $_GET['search'] ?? '';
$member_type_filter = $_GET['member_type'] ?? '';
$role_filter = $_GET['role_filter'] ?? '';
$payment_status_filter = $_GET['payment_status'] ?? '';

// Fetch membership plans for dropdown
$membership_plans = [];
$sql_plans = "SELECT id, plan_name, category, duration_days, price, class_pass FROM membership_plans ORDER BY plan_name ASC, duration_days ASC";
if ($result_plans = mysqli_query($link, $sql_plans)) {
    while ($row_plan = mysqli_fetch_assoc($result_plans)) {
        $membership_plans[] = $row_plan;
    }
    mysqli_free_result($result_plans);
}

// Build the SQL query with filters
$sql = "
    SELECT 
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.phone_number,
        u.member_type,
        u.role,
        u.belt_color,
        u.old_card,
        u.payment_status as user_payment_status,
        u.last_payment_date as user_last_payment,
        m.id as membership_id,
        m.membership_type,
        m.end_date,
        m.payment_due_date,
        m.payment_status as membership_payment_status,
        m.last_payment_date as membership_last_payment,
        m.payment_amount,
        m.class_credits,
        m.start_date
    FROM users u
    LEFT JOIN active_memberships m ON u.id = m.user_id AND m.end_date = (
SELECT MAX(end_date) FROM active_memberships WHERE user_id = u.id
    )
    WHERE u.role IN ('member', 'coach')
";

$params = [];
$types = '';

// Add search filter
if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

// Add member type filter
if (!empty($member_type_filter)) {
    $sql .= " AND u.member_type = ?";
    $params[] = $member_type_filter;
    $types .= 's';
}

// Add role filter
if (!empty($role_filter)) {
    $sql .= " AND u.role = ?";
    $params[] = $role_filter;
    $types .= 's';
}

// Add payment status filter
if (!empty($payment_status_filter)) {
    $sql .= " AND m.payment_status = ?";
    $params[] = $payment_status_filter;
    $types .= 's';
}

$sql .= " ORDER BY u.last_name, u.first_name";

// Execute the query with parameters
$stmt = mysqli_prepare($link, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - Members & Coaches | Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .payment-overdue { background-color: #fef2f2; border-left: 4px solid #ef4444; }
        .payment-pending { background-color: #fffbeb; border-left: 4px solid #f59e0b; }
        .payment-paid { background-color: #f0fdf4; border-left: 4px solid #22c55e; }
        
        /* Clickable row styles */
        .clickable-row:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .clickable-row:active {
            transform: translateY(0);
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Payment Management</h1>
            <a href="admin_dashboard.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300 ease-in-out">
                Back to Dashboard
            </a>
        </div>
    </nav>

            <div class="container mx-auto px-6 py-8">
            <div class="bg-white rounded-2xl shadow-lg p-8">
                            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Member & Coach Payment Status</h2>
                <button onclick="openNewPaymentsModal()" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300 ease-in-out">
                    New Payments
                </button>
            </div>
            
            <!-- Search and Filter Form -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Name or email..." 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">User Type</label>
                        <select name="member_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Types</option>
                            <option value="adult" <?php echo $member_type_filter === 'adult' ? 'selected' : ''; ?>>Adult</option>
                            <option value="child" <?php echo $member_type_filter === 'child' ? 'selected' : ''; ?>>Child</option>
                            <option value="student" <?php echo $member_type_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                        <select name="role_filter" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Roles</option>
                            <option value="member" <?php echo ($_GET['role_filter'] ?? '') === 'member' ? 'selected' : ''; ?>>Member</option>
                            <option value="coach" <?php echo ($_GET['role_filter'] ?? '') === 'coach' ? 'selected' : ''; ?>>Coach</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                        <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Statuses</option>
                            <option value="paid" <?php echo $payment_status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="pending" <?php echo $payment_status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="overdue" <?php echo $payment_status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-md hover:bg-blue-700 transition">
                            Filter
                        </button>
                    </div>
                </form>
                <?php if (!empty($search) || !empty($member_type_filter) || !empty($role_filter) || !empty($payment_status_filter)): ?>
                    <div class="mt-3 flex items-center justify-between">
                        <span class="text-sm text-gray-600">
                            Showing <?php echo count($users); ?> users
                            <?php if (!empty($search)): ?> for "<?php echo htmlspecialchars($search); ?>"<?php endif; ?>
                        </span>
                        <a href="payment_management.php" class="text-sm text-blue-600 hover:text-blue-800">Clear Filters</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="mb-4 p-3 bg-blue-50 rounded-lg">
                <p class="text-sm text-blue-700">
                    💡 <strong>Tip:</strong> Click on any user row to view their payment history and confirm payments.
                </p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Membership</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Membership Period</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($users as $user): ?>
                            <?php 
                            $payment_class = '';
                            if ($user['membership_payment_status'] === 'overdue') {
                                $payment_class = 'payment-overdue';
                            } elseif ($user['membership_payment_status'] === 'pending') {
                                $payment_class = 'payment-pending';
                            } elseif ($user['membership_payment_status'] === 'paid') {
                                $payment_class = 'payment-paid';
                            }
                            ?>
                            <tr class="<?php echo $payment_class; ?> hover:bg-gray-50 cursor-pointer transition-colors duration-200 clickable-row" onclick="openPaymentHistoryModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" title="Click to view payment history">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        <?php if (isset($user['role'])): ?>
                                            <span class="ml-2 px-2 py-1 text-xs font-semibold rounded-full 
                                                <?php echo $user['role'] === 'coach' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </div>
                                    <?php if ($user['old_card']): ?>
                                        <div class="text-xs text-blue-600 font-mono">
                                            Card: <?php echo htmlspecialchars($user['old_card']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?php echo htmlspecialchars($user['phone_number'] ?? 'N/A'); ?>
                                    </div>
                                    <?php if ($user['belt_color']): ?>
                                        <div class="text-xs text-gray-500">
                                            Belt: <?php echo htmlspecialchars($user['belt_color']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                        if ($user['member_type'] === 'adult') echo 'bg-blue-100 text-blue-800';
                                        elseif ($user['member_type'] === 'child') echo 'bg-green-100 text-green-800';
                                        else echo 'bg-gray-100 text-gray-800';
                                        ?>">
                                        <?php echo ucfirst($user['member_type'] ?? 'student'); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($user['membership_type'] ?? 'No membership'); ?>
                                    <?php if (isset($user['class_credits'])): ?>
                                        <br><span class="text-xs text-gray-500">Credits: <?php echo $user['class_credits']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php if ($user['start_date'] && $user['end_date']): ?>
                                        <?php echo date('M j, Y', strtotime($user['start_date'])); ?> - <?php echo date('M j, Y', strtotime($user['end_date'])); ?>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $user['payment_due_date'] ? date('M j, Y', strtotime($user['payment_due_date'])) : 'N/A'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                        if ($user['membership_payment_status'] === 'paid') echo 'bg-green-100 text-green-800';
                                        elseif ($user['membership_payment_status'] === 'pending') echo 'bg-yellow-100 text-yellow-800';
                                        else echo 'bg-red-100 text-red-800';
                                        ?>">
                                        <?php echo ucfirst($user['membership_payment_status'] ?? 'unknown'); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $user['membership_last_payment'] ? date('M j, Y', strtotime($user['membership_last_payment'])) : 'Never'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex flex-col space-y-2">
                                        <button onclick="openPaymentModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" 
                                                class="text-blue-600 hover:text-blue-900 text-xs">
                                            Update Payment
                                        </button>
                                        <button onclick="openMembershipModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')" 
                                                class="text-green-600 hover:text-green-900 text-xs">
                                            Manage Membership
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Update Payment Status</h3>
                <form id="paymentForm">
                    <input type="hidden" id="userId" name="user_id">
                    <input type="hidden" id="membershipId" name="membership_id">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Status</label>
                        <select id="paymentStatus" name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Membership Start Date</label>
                        <input type="date" id="membershipStartDate" name="membership_start_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Membership End Date</label>
                        <input type="date" id="membershipEndDate" name="membership_end_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                        <input type="number" id="paymentAmount" name="payment_amount" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Date</label>
                        <input type="date" id="paymentDate" name="payment_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closePaymentModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Payment History Modal -->
    <div id="paymentHistoryModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-10 mx-auto p-5 border w-4/5 max-w-4xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-medium text-gray-900" id="historyModalTitle">Payment History</h3>
                    <button onclick="closePaymentHistoryModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- Current Membership Status -->
                <div id="currentMembershipSection" class="mb-6 p-4 bg-blue-50 rounded-lg hidden">
                    <h4 class="text-lg font-semibold text-blue-900 mb-3">Current Membership Status</h4>
                    <div id="currentMembershipDetails" class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <!-- Will be populated by JavaScript -->
                    </div>
                    <div class="mt-4 flex space-x-2">
                        <button onclick="openMembershipModalFromHistory()" class="px-3 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700">
                            Update Membership
                        </button>
                        <button onclick="openPaymentModalFromHistory()" class="px-3 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                            Record Payment
                        </button>
                    </div>
                </div>
                
                <!-- Payment History Table -->
                <div class="mb-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-3">Payment History</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Membership</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="paymentHistoryTable" class="bg-white divide-y divide-gray-200">
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="flex justify-end space-x-3">
                    <button onclick="openPaymentModalFromHistory()" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Update Payment Status
                    </button>
                    <button onclick="closePaymentHistoryModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Membership Management Modal -->
    <div id="membershipModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium text-gray-900 mb-4" id="membershipModalTitle">Manage Membership</h3>
                <form id="membershipForm">
                    <input type="hidden" id="membershipUserId" name="user_id">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Membership Plan</label>
                        <select id="membershipPlan" name="plan_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            <option value="">Select a plan...</option>
                            <?php foreach ($membership_plans as $plan): ?>
                                <option value="<?php echo $plan['id']; ?>" data-price="<?php echo $plan['price']; ?>" data-duration="<?php echo $plan['duration_days']; ?>">
                                    <?php echo htmlspecialchars($plan['plan_name']); ?> - $<?php echo $plan['price']; ?> (<?php echo $plan['duration_days']; ?> days)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date</label>
                        <input type="date" id="membershipStartDate" name="start_date" value="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" id="membershipEndDate" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Amount</label>
                        <input type="number" id="membershipPaymentAmount" name="payment_amount" step="0.01" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeMembershipModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                            Update Membership
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- New Payments Modal -->
    <div id="newPaymentsModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
        <div class="relative top-10 mx-auto p-5 border w-4/5 max-w-6xl shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-xl font-medium text-gray-900">New Payments - Member Self-Reported</h3>
                    <button onclick="closeNewPaymentsModal()" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- New Payments Table -->
                <div class="mb-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Member</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Details</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="newPaymentsTable" class="bg-white divide-y divide-gray-200">
                                <!-- Will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Summary -->
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-blue-700">
                            Total Pending Payments: <span id="pendingCount" class="font-semibold">0</span>
                        </span>
                        <button onclick="refreshNewPayments()" class="px-3 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700">
                            Refresh
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openPaymentModal(userId, userName) {
            document.getElementById('modalTitle').textContent = `Update Payment - ${userName}`;
            document.getElementById('userId').value = userId;
            document.getElementById('membershipId').value = ''; // Will be set when we get membership details
            document.getElementById('paymentModal').classList.remove('hidden');
            
            // Get membership details
            fetch('payment_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_payment_details&user_id=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.memberships.length > 0) {
                    const membership = data.memberships[0];
                    document.getElementById('membershipId').value = membership.id;
                    document.getElementById('paymentStatus').value = membership.payment_status || 'pending';
                    document.getElementById('paymentAmount').value = membership.payment_amount || '';
                    if (membership.last_payment_date) {
                        document.getElementById('paymentDate').value = membership.last_payment_date;
                    }
                    if (membership.start_date) {
                        document.getElementById('membershipStartDate').value = membership.start_date;
                    }
                    if (membership.end_date) {
                        document.getElementById('membershipEndDate').value = membership.end_date;
                    }
                }
            });
        }
        
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
        }
        
        let currentHistoryUserId = null;
        
        function openPaymentHistoryModal(userId, userName) {
            currentHistoryUserId = userId; // Store user ID globally
            document.getElementById('historyModalTitle').textContent = `Payment History - ${userName}`;
            document.getElementById('paymentHistoryModal').classList.remove('hidden');
            
            // Get payment history and current membership
            fetch('payment_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=get_payment_history&user_id=${userId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayCurrentMembership(data.current_membership);
                    displayPaymentHistory(data.payment_history, userId);
                } else {
                    alert('Error loading payment history: ' + data.message);
                }
            });
        }
        
        function closePaymentHistoryModal() {
            document.getElementById('paymentHistoryModal').classList.add('hidden');
        }
        
        function displayCurrentMembership(membership) {
            const section = document.getElementById('currentMembershipSection');
            const details = document.getElementById('currentMembershipDetails');
            
            if (membership) {
                section.classList.remove('hidden');
                details.innerHTML = `
                    <div>
                        <span class="font-medium text-gray-700">Type:</span>
                        <span class="text-gray-900">${membership.membership_type || 'N/A'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Start Date:</span>
                        <span class="text-gray-900">${membership.start_date ? new Date(membership.start_date).toLocaleDateString() : 'N/A'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">End Date:</span>
                        <span class="text-gray-900">${membership.end_date ? new Date(membership.end_date).toLocaleDateString() : 'N/A'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Status:</span>
                        <span class="text-gray-900 ${membership.payment_status === 'paid' ? 'text-green-600' : 'text-red-600'}">${membership.payment_status || 'N/A'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Amount:</span>
                        <span class="text-gray-900">$${membership.payment_amount || '0.00'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Credits:</span>
                        <span class="text-gray-900">${membership.class_credits || '0'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Last Payment:</span>
                        <span class="text-gray-900">${membership.last_payment_date ? new Date(membership.last_payment_date).toLocaleDateString() : 'Never'}</span>
                    </div>
                    <div>
                        <span class="font-medium text-gray-700">Due Date:</span>
                        <span class="text-gray-900">${membership.payment_due_date ? new Date(membership.payment_due_date).toLocaleDateString() : 'N/A'}</span>
                    </div>
                `;
            } else {
                section.classList.add('hidden');
            }
        }
        
        function displayPaymentHistory(paymentHistory, userId) {
            const tableBody = document.getElementById('paymentHistoryTable');
            
            if (paymentHistory && paymentHistory.length > 0) {
                tableBody.innerHTML = paymentHistory.map(payment => `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 text-sm text-gray-900">
                            ${new Date(payment.payment_date).toLocaleDateString()}
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-900">
                            $${parseFloat(payment.payment_amount).toFixed(2)}
                        </td>
                        <td class="px-4 py-2 text-sm">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                ${payment.payment_status === 'completed' ? 'bg-green-100 text-green-800' : 
                                  payment.payment_status === 'pending' ? 'bg-blue-100 text-blue-800' : 
                                  'bg-yellow-100 text-yellow-800'}">
                                ${payment.payment_status || 'pending'}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-900">
                            ${payment.membership_type || 'N/A'}
                        </td>
                        <td class="px-4 py-2 text-sm font-medium">
                            ${payment.payment_status !== 'completed' ? 
                                `<button onclick="confirmPayment(${payment.id})" class="text-green-600 hover:text-green-900">
                                    Confirm
                                </button>` : 
                                '<span class="text-gray-500">Confirmed</span>'
                            }
                        </td>
                    </tr>
                `).join('');
            } else {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            No payment history found for this member.
                        </td>
                    </tr>
                `;
            }
        }
        
        function confirmPayment(paymentId) {
            if (confirm('Are you sure you want to confirm this payment? This will mark it as completed and update the member\'s membership.')) {
                fetch('payment_management.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=confirm_payment&payment_id=${paymentId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Payment confirmed successfully!\n\nMembership Details:\nType: ${data.membership_type}\nStart Date: ${data.start_date}\nEnd Date: ${data.end_date}`);
                        // Refresh the payment history display
                        if (currentHistoryUserId) {
                            fetch('payment_management.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `action=get_payment_history&user_id=${currentHistoryUserId}`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    displayCurrentMembership(data.current_membership);
                                    displayPaymentHistory(data.payment_history, currentHistoryUserId);
                                }
                            });
                        }
                    } else {
                        alert('Error confirming payment: ' + data.message);
                    }
                });
            }
        }
        
        function openPaymentModalFromHistory() {
            closePaymentHistoryModal();
            if (currentHistoryUserId) {
                const title = document.getElementById('historyModalTitle').textContent;
                const userName = title.replace('Payment History - ', '');
                openPaymentModal(currentHistoryUserId, userName);
            }
        }
        
        function openMembershipModalFromHistory() {
            closePaymentHistoryModal();
            if (currentHistoryUserId) {
                const title = document.getElementById('historyModalTitle').textContent;
                const userName = title.replace('Payment History - ', '');
                openMembershipModal(currentHistoryUserId, userName);
            }
        }
        
        function openNewPaymentsModal() {
            document.getElementById('newPaymentsModal').classList.remove('hidden');
            loadNewPayments();
        }
        
        function closeNewPaymentsModal() {
            document.getElementById('newPaymentsModal').classList.add('hidden');
        }
        
        function loadNewPayments() {
            fetch('payment_management.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_new_payments'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayNewPayments(data.payments);
                } else {
                    alert('Error loading new payments: ' + data.message);
                }
            });
        }
        
        function refreshNewPayments() {
            loadNewPayments();
        }
        
        function displayNewPayments(payments) {
            const tableBody = document.getElementById('newPaymentsTable');
            const pendingCount = document.getElementById('pendingCount');
            
            pendingCount.textContent = payments.length;
            
            if (payments && payments.length > 0) {
                tableBody.innerHTML = payments.map(payment => `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="text-sm font-medium text-gray-900">
                                ${payment.first_name} ${payment.last_name}
                            </div>
                            <div class="text-xs text-gray-500">
                                ${payment.member_type || 'N/A'}
                            </div>
                            ${payment.old_card ? `<div class="text-xs text-blue-600 font-mono">Card: ${payment.old_card}</div>` : ''}
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-sm text-gray-900">
                                ${payment.email || 'N/A'}
                            </div>
                            <div class="text-xs text-gray-500">
                                ${payment.phone_number || 'N/A'}
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-sm font-medium text-gray-900">
                                $${parseFloat(payment.payment_amount).toFixed(2)}
                            </div>
                            <div class="text-xs text-gray-500">
                                ${payment.payment_method || 'N/A'}
                            </div>
                            ${payment.notes ? `<div class="text-xs text-gray-600">${payment.notes}</div>` : ''}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            ${new Date(payment.payment_date).toLocaleDateString()}
                        </div>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex flex-col space-y-2">
                                <button onclick="confirmNewPayment(${payment.id})" class="text-green-600 hover:text-green-900 text-xs">
                                    Confirm Payment
                                </button>
                                <button onclick="viewMemberDetails(${payment.user_id})" class="text-blue-600 hover:text-blue-900 text-xs">
                                    View Member
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            } else {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            No pending payments found. All payments have been confirmed.
                        </td>
                    </tr>
                `;
            }
        }
        
        function confirmNewPayment(paymentId) {
            if (confirm('Are you sure you want to confirm this payment? This will mark it as completed and update the member\'s membership.')) {
                fetch('payment_management.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=confirm_payment&payment_id=${paymentId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Payment confirmed successfully!\n\nMembership Details:\nType: ${data.membership_type}\nStart Date: ${data.start_date}\nEnd Date: ${data.end_date}`);
                        loadNewPayments(); // Refresh the list
                    } else {
                        alert('Error confirming payment: ' + data.message);
                    }
                });
            }
        }
        
        function viewMemberDetails(userId) {
            closeNewPaymentsModal();
            // Find the member in the main table and open their payment history
            const rows = document.querySelectorAll('tbody tr');
            for (let row of rows) {
                if (row.onclick && row.onclick.toString().includes(userId)) {
                    row.click(); // Trigger the click to open payment history
                    break;
                }
            }
        }
        
        function openMembershipModal(userId, userName) {
            document.getElementById('membershipModalTitle').textContent = `Manage Membership - ${userName}`;
            document.getElementById('membershipUserId').value = userId;
            document.getElementById('membershipModal').classList.remove('hidden');
        }
        
        function closeMembershipModal() {
            document.getElementById('membershipModal').classList.add('hidden');
        }
        
        // Auto-calculate end date when plan is selected
        document.getElementById('membershipPlan').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const durationDays = selectedOption.dataset.duration;
            const price = selectedOption.dataset.price;
            
            if (durationDays && price) {
                const startDate = new Date(document.getElementById('membershipStartDate').value);
                if (startDate && !isNaN(startDate.getTime())) {
                    const endDate = new Date(startDate);
                    endDate.setDate(startDate.getDate() + parseInt(durationDays));
                    document.getElementById('membershipEndDate').value = endDate.toISOString().split('T')[0];
                }
                document.getElementById('membershipPaymentAmount').value = price;
            }
        });
        
        // Auto-calculate end date when start date changes
        document.getElementById('membershipStartDate').addEventListener('change', function() {
            const selectedOption = document.getElementById('membershipPlan').options[document.getElementById('membershipPlan').selectedIndex];
            const durationDays = selectedOption.dataset.duration;
            
            if (durationDays && this.value) {
                const startDate = new Date(this.value);
                const endDate = new Date(startDate);
                endDate.setDate(startDate.getDate() + parseInt(durationDays));
                document.getElementById('membershipEndDate').value = endDate.toISOString().split('T')[0];
            }
        });
        
        // Handle membership form submission
        document.getElementById('membershipForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_membership');
            
            fetch('payment_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Membership updated successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        });
        
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_payment_status');
            
            fetch('payment_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Payment status updated successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        });
        
        // Add real-time search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.querySelector('input[name="search"]');
            const memberTypeSelect = document.querySelector('select[name="member_type"]');
            const paymentStatusSelect = document.querySelector('select[name="payment_status"]');
            
            // Auto-submit form when filters change
            function autoSubmit() {
                const form = document.querySelector('form');
                form.submit();
            }
            
            // Debounce function for search input
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(autoSubmit, 500);
            });
            
            // Auto-submit on select changes
            memberTypeSelect.addEventListener('change', autoSubmit);
            paymentStatusSelect.addEventListener('change', autoSubmit);
        });
    </script>
</body>
</html>
