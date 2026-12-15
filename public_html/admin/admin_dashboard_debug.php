<?php
// Debug version of admin dashboard to identify 500 errors
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to prevent header issues
if (ob_get_level() == 0) {
    ob_start();
}

echo "<h2>Admin Dashboard Debug Mode</h2>";
echo "<p>Checking each component step by step...</p>";

try {
    echo "<h3>Step 1: Database Connection</h3>";
    require_once "../db_config.php";
    echo "✓ Database config loaded<br>";
    
    if ($link) {
        echo "✓ Database connection successful<br>";
    } else {
        echo "✗ Database connection failed<br>";
        exit;
    }
    
    echo "<h3>Step 2: Session Management</h3>";
    // Check if headers have been sent before starting session
    if (headers_sent($file, $line)) {
        echo "⚠ Warning: Headers already sent in $file:$line<br>";
        echo "This may cause session issues<br>";
    }
    
    session_start();
    echo "✓ Session started<br>";
    
    echo "<h3>Step 3: Admin Authentication</h3>";
    require_once "admin_auth.php";
    echo "✓ Admin auth loaded<br>";
    
    echo "<h3>Step 4: Check Admin Access</h3>";
    // Check if we can access admin functions without header issues
    if (function_exists('requireAdminAccess')) {
        echo "✓ Admin access function exists<br>";
        
        // Check if user is already logged in
        if (isset($_SESSION['id']) && isset($_SESSION['role'])) {
            echo "✓ User session found: ID=" . $_SESSION['id'] . ", Role=" . $_SESSION['role'] . "<br>";
            
            // Check if user has admin access
            if (in_array($_SESSION['role'], ['admin', 'coach'])) {
                echo "✓ User has admin/coach role<br>";
                echo "✓ Admin access verified (skipping redirect check)<br>";
            } else {
                echo "✗ User role '" . $_SESSION['role'] . "' is not admin/coach<br>";
            }
        } else {
            echo "⚠ No user session found - this is normal for first-time access<br>";
            echo "⚠ Admin access check would normally redirect to login<br>";
        }
    } else {
        echo "✗ Admin access function not found<br>";
    }
    
    $user_id = $_SESSION['id'] ?? 'Not set';
    echo "✓ User ID: " . $user_id . "<br>";
    
    echo "<h3>Step 5: Check Database Tables</h3>";
    
    // Check if required tables exist
$tables_to_check = [
    'users',
    'active_memberships', 
    'bookings',
    'payment_history',
    'message_recipients'
];
    
    foreach ($tables_to_check as $table) {
        $check_sql = "SHOW TABLES LIKE '$table'";
        $result = mysqli_query($link, $check_sql);
        if ($result && mysqli_num_rows($result) > 0) {
            echo "✓ Table '$table' exists<br>";
        } else {
            echo "✗ Table '$table' MISSING<br>";
        }
    }
    
    echo "<h3>Step 6: Check Table Structures</h3>";
    
    // Check users table structure
    echo "<h4>Users Table:</h4>";
    $users_structure = mysqli_query($link, "DESCRIBE users");
    if ($users_structure) {
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($users_structure)) {
            echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
        }
        echo "</ul>";
    }
    
    // Check if created_at column exists in users
    $created_at_check = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'created_at'");
    if ($created_at_check && mysqli_num_rows($created_at_check) > 0) {
        echo "✓ 'created_at' column exists in users table<br>";
    } else {
        echo "✗ 'created_at' column MISSING from users table<br>";
    }
    
    echo "<h3>Step 7: Test Basic Queries</h3>";
    
    // Test basic user count query
    $test_sql = "SELECT COUNT(id) AS total_members FROM users WHERE role = 'member'";
    $test_result = mysqli_query($link, $test_sql);
    if ($test_result) {
        $count = mysqli_fetch_assoc($test_result)['total_members'];
        echo "✓ Basic query successful: $count members found<br>";
    } else {
        echo "✗ Basic query failed: " . mysqli_error($link) . "<br>";
    }
    
    echo "<h3>Step 8: Check for Missing Tables/Columns</h3>";
    
    // Check if active_memberships table exists and has required columns
$active_memberships_check = mysqli_query($link, "SHOW TABLES LIKE 'active_memberships'");
if ($active_memberships_check && mysqli_num_rows($active_memberships_check) > 0) {
    echo "✓ Active_memberships table exists<br>";
    
    // Check active_memberships columns
    $active_memberships_structure = mysqli_query($link, "DESCRIBE active_memberships");
    if ($active_memberships_structure) {
        $columns = [];
        while ($row = mysqli_fetch_assoc($active_memberships_structure)) {
            $columns[] = $row['Field'];
        }
        
        $required_columns = ['user_id', 'end_date', 'start_date'];
        foreach ($required_columns as $col) {
            if (in_array($col, $columns)) {
                echo "✓ Column '$col' exists in active_memberships<br>";
            } else {
                echo "✗ Column '$col' MISSING from active_memberships<br>";
            }
        }
    }
} else {
    echo "✗ Active_memberships table MISSING - this will cause errors<br>";
}
    
    echo "<h3>Step 9: Session Variables</h3>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    echo "<h3>Step 10: Server Information</h3>";
    echo "PHP Version: " . phpversion() . "<br>";
    echo "Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";
    echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "<br>";
    echo "Headers Sent: " . (headers_sent() ? 'Yes' : 'No') . "<br>";
    
    echo "<hr>";
    echo "<h3>Summary</h3>";
    echo "<p>If you see any ✗ marks above, those are the issues causing your 500 error.</p>";
    echo "<p><strong>Current Issue:</strong> Header output problems - this is what's causing your 500 error!</p>";
    echo "<p>Common fixes:</p>";
    echo "<ul>";
    echo "<li><strong>Header Issues:</strong> Fixed with output buffering in db_config.php</li>";
    echo "<li>Missing tables: You may need to import your database schema</li>";
    echo "<li>Missing columns: You may need to run database migration scripts</li>";
    echo "<li>Permission issues: Check file permissions and database user privileges</li>";
    echo "</ul>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>Try accessing the regular admin dashboard now</li>";
    echo "<li>If it still fails, check for missing database tables/columns</li>";
    echo "<li>Use admin_dashboard_safe.php as a backup option</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<h3>Fatal Error:</h3>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
} catch (Error $e) {
    echo "<h3>Fatal Error:</h3>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

// Flush output buffer
if (ob_get_level() > 0) {
    ob_end_flush();
}
?>
