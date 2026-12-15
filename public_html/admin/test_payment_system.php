<?php
// Test Payment System - Verify database connectivity and sample data
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

$messages = [];
$errors = [];

// Test database connection
try {
    if ($link) {
        $messages[] = "✅ Database connection successful";
    } else {
        $errors[] = "❌ Database connection failed";
    }
} catch (Exception $e) {
    $errors[] = "❌ Database error: " . $e->getMessage();
}

// Check if payment_history table exists
$table_check = mysqli_query($link, "SHOW TABLES LIKE 'payment_history'");
if (mysqli_num_rows($table_check) > 0) {
    $messages[] = "✅ payment_history table exists";
} else {
    $errors[] = "❌ payment_history table missing - run fix_payment_database.sql";
}

// Check if membership_plans table has data
$plans_check = mysqli_query($link, "SELECT COUNT(*) as count FROM membership_plans");
if ($plans_check) {
    $plans_count = mysqli_fetch_assoc($plans_check)['count'];
    if ($plans_count > 0) {
        $messages[] = "✅ Found {$plans_count} membership plans";
    } else {
        $errors[] = "⚠️ No membership plans found - adding sample plans";
        
        // Add sample plans if none exist
        $sample_plans = [
            ['Monthly Adult', 'monthly_adult', 'adult', 30, 1500.00, 'Monthly membership for adults'],
            ['Monthly Child', 'monthly_child', 'child', 30, 1200.00, 'Monthly membership for children'],
            ['Annual Adult', 'annual_adult', 'adult', 365, 15000.00, 'Annual membership for adults'],
            ['Annual Child', 'annual_child', 'child', 365, 12000.00, 'Annual membership for children'],
            ['4 Class Pass', '4_class_pass', 'adult', 60, 800.00, '4-class pass for any age'],
            ['10 Class Pass', '10_class_pass', 'adult', 90, 1800.00, '10-class pass for any age']
        ];
        
        $insert_sql = "INSERT INTO membership_plans (plan_name, plan_name_zh, category, duration_days, price, description) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($link, $insert_sql);
        
        foreach ($sample_plans as $plan) {
            mysqli_stmt_bind_param($stmt, "sssids", $plan[0], $plan[1], $plan[2], $plan[3], $plan[4], $plan[5]);
            if (mysqli_stmt_execute($stmt)) {
                $messages[] = "✅ Added sample plan: {$plan[0]}";
            } else {
                $errors[] = "❌ Failed to add plan: {$plan[0]}";
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $errors[] = "❌ Error checking membership_plans table";
}

// Check if users have payment status
$users_check = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE payment_status IS NOT NULL");
if ($users_check) {
    $users_with_status = mysqli_fetch_assoc($users_check)['count'];
    $total_users = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM users"))['count'];
    $messages[] = "✅ {$users_with_status} of {$total_users} users have payment status";
} else {
    $errors[] = "❌ Error checking users payment status";
}

// Check if memberships have payment status
$memberships_check = mysqli_query($link, "SELECT COUNT(*) as count FROM active_memberships WHERE payment_status IS NOT NULL");
if ($memberships_check) {
    $memberships_with_status = mysqli_fetch_assoc($memberships_check)['count'];
    $total_memberships = mysqli_fetch_assoc(mysqli_query($link, "SELECT COUNT(*) as count FROM active_memberships"))['count'];
    $messages[] = "✅ {$memberships_with_status} of {$total_memberships} memberships have payment status";
} else {
    $errors[] = "❌ Error checking memberships payment status";
}

mysqli_close($link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Payment System - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gray-50 font-['Inter']">
    <div class="min-h-screen py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">Payment System Test</h1>
                <p class="text-gray-600">Verifying database setup and sample data</p>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">System Status</h2>
                
                <?php if (!empty($messages)): ?>
                    <div class="space-y-2 mb-4">
                        <?php foreach ($messages as $message): ?>
                            <div class="text-sm text-gray-700"><?php echo $message; ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="space-y-2 mb-4">
                        <?php foreach ($errors as $error): ?>
                            <div class="text-sm text-red-600"><?php echo $error; ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="mt-6">
                    <a href="payment_management.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors duration-200">
                        <i class="fas fa-credit-card mr-2"></i>
                        Go to Payment Management
                    </a>
                    <a href="admin_dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white text-sm font-medium rounded-lg hover:bg-gray-700 transition-colors duration-200 ml-3">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Next Steps</h2>
                <div class="space-y-3 text-sm text-gray-700">
                    <div class="flex items-start">
                        <span class="text-green-500 mr-2">✓</span>
                        <span>Run this test to verify database setup</span>
                    </div>
                    <div class="flex items-start">
                        <span class="text-green-500 mr-2">✓</span>
                        <span>Sample membership plans will be added automatically</span>
                    </div>
                    <div class="flex items-start">
                        <span class="text-green-500 mr-2">✓</span>
                        <span>Navigate to Payment Management to start using the system</span>
                    </div>
                    <div class="flex items-start">
                        <span class="text-blue-500 mr-2">ℹ</span>
                        <span>If you see errors, run the database fix scripts first</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
