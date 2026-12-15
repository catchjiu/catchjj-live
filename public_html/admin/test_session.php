<?php
// Test file to check session status
require_once "../db_config.php";

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Session Test</h2>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session Status: " . session_status() . "</p>";

echo "<h3>Session Variables:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Admin Access Check:</h3>";
require_once "admin_auth.php";

if (hasAdminAccess(['admin'])) {
    echo "<p style='color: green;'>✓ Admin access granted!</p>";
} else {
    echo "<p style='color: red;'>✗ Admin access denied!</p>";
}

echo "<h3>Database Connection:</h3>";
if (isset($link) && $link) {
    echo "<p style='color: green;'>✓ Database connection successful!</p>";
} else {
    echo "<p style='color: red;'>✗ Database connection failed!</p>";
}

echo "<p><a href='admin_login.html'>Go to Admin Login</a></p>";
echo "<p><a href='admin_dashboard.php'>Go to Admin Dashboard</a></p>";
echo "<p><a href='manage_comp_coaches.php'>Go to Manage Coaches</a></p>";
?>
