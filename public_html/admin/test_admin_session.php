<?php
/*
 * Admin Session Test Script
 * This will help us see what's happening with the session in the admin folder
 */

echo "<h2>Admin Session Test</h2>";

// Start session
session_start();

echo "<h3>Current Session Data:</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

echo "<h3>Session Status:</h3>";
echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>Session Name:</strong> " . session_name() . "</p>";
echo "<p><strong>Session Path:</strong> " . session_save_path() . "</p>";

echo "<h3>Session Variables Check:</h3>";
$required_vars = ['loggedin', 'id', 'full_name', 'email', 'role', 'admin_loggedin'];

foreach ($required_vars as $var) {
    if (isset($_SESSION[$var])) {
        echo "<p style='color: green;'>✅ \$_SESSION['$var'] = " . $_SESSION[$var] . "</p>";
    } else {
        echo "<p style='color: red;'>❌ \$_SESSION['$var'] is NOT SET</p>";
    }
}

echo "<h3>Admin Access Check:</h3>";

// Include the admin auth helper
if (file_exists("admin_auth.php")) {
    require_once "admin_auth.php";
    echo "<p style='color: green;'>✅ Admin auth helper loaded</p>";
    
    // Test the admin access function
    $has_access = hasAdminAccess(['admin', 'coach']);
    if ($has_access) {
        echo "<p style='color: green;'>✅ hasAdminAccess() returns TRUE</p>";
    } else {
        echo "<p style='color: red;'>❌ hasAdminAccess() returns FALSE</p>";
    }
    
    // Test the require function
    try {
        requireAdminAccess(['admin', 'coach']);
        echo "<p style='color: green;'>✅ requireAdminAccess() passed</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ requireAdminAccess() failed: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Admin auth helper not found</p>";
}

echo "<h3>Database Connection Test:</h3>";

// Test database connection from admin folder
if (file_exists("../db_config.php")) {
    require_once "../db_config.php";
    if (isset($link) && $link) {
        echo "<p style='color: green;'>✅ Database connection successful from admin folder</p>";
        
        // Test a simple query
        $test_query = "SELECT COUNT(*) as count FROM users WHERE role = 'admin'";
        $result = mysqli_query($link, $test_query);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "<p style='color: green;'>✅ Database query successful: " . $row['count'] . " admin users found</p>";
        } else {
            echo "<p style='color: red;'>❌ Database query failed: " . mysqli_error($link) . "</p>";
        }
        
        mysqli_close($link);
    } else {
        echo "<p style='color: red;'>❌ Database connection failed from admin folder</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Database config not found from admin folder</p>";
}

echo "<h3>File Permissions Test:</h3>";

$files_to_check = [
    'admin_dashboard.php',
    'admin_auth.php',
    '../db_config.php',
    '../session_manager.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        if (is_readable($file)) {
            echo "<p style='color: green;'>✅ $file exists and is readable</p>";
        } else {
            echo "<p style='color: red;'>❌ $file exists but is NOT readable</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ $file does not exist</p>";
    }
}

echo "<hr>";
echo "<p><a href='../debug_login.php'>← Back to Login Debug</a></p>";
echo "<p><a href='admin_dashboard.php'>← Try Admin Dashboard Again</a></p>";
?>
