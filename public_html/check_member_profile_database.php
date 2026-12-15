<?php
/**
 * Check Member Profile Database Requirements
 * 
 * This script checks if all required tables and columns exist for the member profile page.
 * Run this in your browser to see what's missing.
 */

require_once 'db_config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Member Profile Database Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { color: blue; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .section { margin: 30px 0; padding: 15px; border: 1px solid #ccc; }
    </style>
</head>
<body>
    <h1>Member Profile Database Requirements Check</h1>
    
    <?php
    $allGood = true;
    
    // Required tables
    $requiredTables = [
        'users',
        'active_memberships',  // CRITICAL - API needs this
        'bookings',
        'classes',
        'payment_history'
    ];
    
    // Required columns for each table
    $requiredColumns = [
        'users' => ['id', 'first_name', 'last_name', 'email', 'phone_number', 'profile_picture_url', 'belt_color', 'dob', 'created_at'],
        'active_memberships' => ['id', 'user_id', 'membership_type', 'start_date', 'end_date', 'payment_status', 'payment_amount', 'payment_due_date', 'last_payment_date', 'class_credits'],
        'bookings' => ['id', 'user_id', 'class_id', 'booking_date', 'attended', 'status'],
        'classes' => ['id', 'name', 'start_time'],
        'payment_history' => ['id', 'user_id', 'membership_id', 'payment_amount', 'payment_date', 'payment_method', 'payment_status', 'notes', 'created_at']
    ];
    
    echo "<div class='section'>";
    echo "<h2>1. Checking Required Tables</h2>";
    
    foreach ($requiredTables as $table) {
        $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
        if ($result && mysqli_num_rows($result) > 0) {
            echo "<p class='success'>✓ Table '$table' exists</p>";
        } else {
            echo "<p class='error'>✗ Table '$table' DOES NOT EXIST - This will cause errors!</p>";
            $allGood = false;
        }
    }
    echo "</div>";
    
    echo "<div class='section'>";
    echo "<h2>2. Checking Required Columns</h2>";
    
    foreach ($requiredColumns as $table => $columns) {
        // Check if table exists first
        $tableCheck = mysqli_query($link, "SHOW TABLES LIKE '$table'");
        if (!$tableCheck || mysqli_num_rows($tableCheck) == 0) {
            echo "<p class='error'>⚠ Cannot check columns for '$table' - table does not exist</p>";
            continue;
        }
        
        echo "<h3>Table: $table</h3>";
        $result = mysqli_query($link, "DESCRIBE $table");
        $existingColumns = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $existingColumns[] = $row['Field'];
            }
        }
        
        foreach ($columns as $column) {
            if (in_array($column, $existingColumns)) {
                echo "<p class='success' style='margin-left: 20px;'>✓ Column '$column' exists</p>";
            } else {
                echo "<p class='error' style='margin-left: 20px;'>✗ Column '$column' MISSING from '$table'</p>";
                $allGood = false;
            }
        }
    }
    echo "</div>";
    
    echo "<div class='section'>";
    echo "<h2>3. Testing API Query (Member ID 291)</h2>";
    
    $testMemberId = 291;
    
    // Test users query
    $userQuery = "SELECT id, first_name, last_name, email, phone_number, profile_picture_url, belt_color, dob, address, line_id, created_at FROM users WHERE id = ?";
    $stmt = mysqli_prepare($link, $userQuery);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $testMemberId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if ($user) {
            echo "<p class='success'>✓ User query works - Found user: " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</p>";
        } else {
            echo "<p class='warning'>⚠ User query works but no user found with ID $testMemberId</p>";
        }
    } else {
        echo "<p class='error'>✗ User query failed: " . mysqli_error($link) . "</p>";
        $allGood = false;
    }
    
    // Test active_memberships query
    $membershipQuery = "SELECT id, membership_type, start_date, end_date, payment_status, payment_amount, payment_due_date, last_payment_date, class_credits FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1";
    $stmt = mysqli_prepare($link, $membershipQuery);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $testMemberId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $membership = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        if ($membership) {
            echo "<p class='success'>✓ Membership query works - Found membership: " . htmlspecialchars($membership['membership_type'] ?? 'N/A') . "</p>";
        } else {
            echo "<p class='info'>ℹ Membership query works but no active membership found for user ID $testMemberId</p>";
        }
    } else {
        echo "<p class='error'>✗ Membership query failed: " . mysqli_error($link) . "</p>";
        $allGood = false;
    }
    
    echo "</div>";
    
    echo "<div class='section'>";
    if ($allGood) {
        echo "<h2 class='success'>✓ All Required Tables and Columns Exist!</h2>";
        echo "<p>The database structure looks good. If you're still getting errors, check the PHP error logs for the actual error message.</p>";
    } else {
        echo "<h2 class='error'>✗ Some Required Tables/Columns Are Missing</h2>";
        echo "<p>Please run the SQL script 'verify_member_profile_tables.sql' or create the missing tables/columns manually.</p>";
        echo "<p>See 'MEMBER_PROFILE_DATA_REQUIREMENTS.md' for detailed requirements.</p>";
    }
    echo "</div>";
    
    mysqli_close($link);
    ?>
</body>
</html>

