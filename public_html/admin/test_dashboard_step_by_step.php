<?php
// Step-by-step test of admin dashboard to find the 500 error
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Step-by-Step Admin Dashboard Test</h2>";

// Step 1: Basic PHP
echo "<h3>Step 1: Basic PHP</h3>";
echo "✓ PHP is working<br>";

// Step 2: Database config
echo "<h3>Step 2: Database Configuration</h3>";
try {
    require_once "../db_config.php";
    echo "✓ Database config loaded<br>";
    
    if ($link) {
        echo "✓ Database connection successful<br>";
    } else {
        echo "✗ Database connection failed<br>";
        exit;
    }
} catch (Exception $e) {
    echo "✗ Database config error: " . $e->getMessage() . "<br>";
    exit;
}

// Step 3: Session start
echo "<h3>Step 3: Session Management</h3>";
try {
    session_start();
    echo "✓ Session started<br>";
    
    // Set test admin session
    $_SESSION['id'] = 1;
    $_SESSION['role'] = 'admin';
    $_SESSION['admin_loggedin'] = true;
    $_SESSION['full_name'] = 'Test Admin';
    echo "✓ Admin session created<br>";
} catch (Exception $e) {
    echo "✗ Session error: " . $e->getMessage() . "<br>";
    exit;
}

// Step 4: Admin auth
echo "<h3>Step 4: Admin Authentication</h3>";
try {
    require_once "admin_auth.php";
    echo "✓ Admin auth loaded<br>";
    
    if (function_exists('requireAdminAccess')) {
        echo "✓ requireAdminAccess function exists<br>";
        
        // Test the function
        $result = requireAdminAccess(['admin', 'coach']);
        echo "✓ Admin access check completed<br>";
    } else {
        echo "✗ requireAdminAccess function not found<br>";
        exit;
    }
} catch (Exception $e) {
    echo "✗ Admin auth error: " . $e->getMessage() . "<br>";
    exit;
}

// Step 5: Test basic queries one by one
echo "<h3>Step 5: Testing Basic Queries</h3>";

// Query 1: Total members
echo "<h4>Query 1: Total Members</h4>";
try {
    $sql = "SELECT COUNT(id) AS total_members FROM users WHERE role = 'member'";
    $result = mysqli_query($link, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✓ Total members: " . $row['total_members'] . "<br>";
    } else {
        echo "✗ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Query 2: Active memberships
echo "<h4>Query 2: Active Memberships</h4>";
try {
    $sql = "SELECT COUNT(DISTINCT user_id) AS active_memberships FROM active_memberships WHERE end_date >= CURDATE()";
    $result = mysqli_query($link, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✓ Active memberships: " . $row['active_memberships'] . "<br>";
    } else {
        echo "✗ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Query 3: Today's bookings
echo "<h4>Query 3: Today's Bookings</h4>";
try {
    $sql = "SELECT COUNT(id) AS today_bookings FROM bookings WHERE booking_date = CURDATE()";
    $result = mysqli_query($link, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✓ Today's bookings: " . $row['today_bookings'] . "<br>";
    } else {
        echo "✗ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Query 4: Active adults
echo "<h4>Query 4: Active Adults</h4>";
try {
    $sql = "SELECT COUNT(DISTINCT u.id) AS active_adults FROM users u JOIN active_memberships m ON u.id = m.user_id WHERE u.member_type = 'Adult' AND m.end_date >= CURDATE()";
    $result = mysqli_query($link, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✓ Active adults: " . $row['active_adults'] . "<br>";
    } else {
        echo "✗ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Query 5: Active children
echo "<h4>Query 5: Active Children</h4>";
try {
    $sql = "SELECT COUNT(DISTINCT u.id) AS active_children FROM users u JOIN active_memberships m ON u.id = m.user_id WHERE u.member_type = 'Child' AND m.end_date >= CURDATE()";
    $result = mysqli_query($link, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✓ Active children: " . $row['active_children'] . "<br>";
    } else {
        echo "✗ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Step 6: Test prepared statements
echo "<h3>Step 6: Testing Prepared Statements</h3>";

// Test week bookings
echo "<h4>Week Bookings Query</h4>";
try {
    $start_of_week = date('Y-m-d', strtotime('monday this week'));
    $end_of_week = date('Y-m-d', strtotime('sunday this week'));
    $sql = "SELECT COUNT(id) AS week_bookings FROM bookings WHERE booking_date BETWEEN ? AND ?";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $start_of_week, $end_of_week);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        echo "✓ Week bookings: " . $row['week_bookings'] . "<br>";
        mysqli_stmt_close($stmt);
    } else {
        echo "✗ Prepared statement failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Test monthly revenue
echo "<h4>Monthly Revenue Query</h4>";
try {
    $current_month = date('Y-m');
    $sql = "SELECT COALESCE(SUM(payment_amount), 0) AS monthly_revenue FROM payment_history WHERE DATE_FORMAT(payment_date, '%Y-%m') = ? AND payment_status = 'completed'";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $current_month);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        echo "✓ Monthly revenue: $" . number_format($row['monthly_revenue'], 2) . "<br>";
        mysqli_stmt_close($stmt);
    } else {
        echo "✗ Prepared statement failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Test new members (this is the one that might be causing issues)
echo "<h4>New Members Query (created_at)</h4>";
try {
    $current_month = date('Y-m');
    $sql = "SELECT COUNT(*) AS new_members FROM users WHERE role = 'member' AND DATE_FORMAT(created_at, '%Y-%m') = ?";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $current_month);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        echo "✓ New members this month: " . $row['new_members'] . "<br>";
        mysqli_stmt_close($stmt);
    } else {
        echo "✗ Prepared statement failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Test monthly renewals
echo "<h4>Monthly Renewals Query</h4>";
try {
    $current_month = date('Y-m');
    $sql = "SELECT COUNT(*) AS monthly_renewals FROM active_memberships WHERE DATE_FORMAT(start_date, '%Y-%m') = ?";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $current_month);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        echo "✓ Monthly renewals: " . $row['monthly_renewals'] . "<br>";
        mysqli_stmt_close($stmt);
    } else {
        echo "✗ Prepared statement failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

// Step 7: Test unread messages
echo "<h3>Step 7: Testing Unread Messages</h3>";
try {
    $user_id = $_SESSION['id'];
    $sql = "SELECT COUNT(*) as count FROM message_recipients WHERE recipient_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        echo "✓ Unread messages: " . $row['count'] . "<br>";
        mysqli_stmt_close($stmt);
    } else {
        echo "✗ Prepared statement failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "✗ Exception: " . $e->getMessage() . "<br>";
}

mysqli_close($link);

echo "<hr>";
echo "<h3>Test Complete</h3>";
echo "<p>If all steps above show ✓ marks, the issue is likely in the HTML template or elsewhere.</p>";
echo "<p>If any step shows ✗ marks, that's where your 500 error is occurring.</p>";
?>
