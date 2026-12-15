<?php
session_start();

echo "<h2>Session Test</h2>";

// Check if we're in a coach session
if (isset($_SESSION['coach_loggedin']) && $_SESSION['coach_loggedin'] === true) {
    echo "<p style='color: green;'>✓ Coach session is active</p>";
    echo "<h3>Session Data:</h3>";
    echo "<ul>";
    echo "<li><strong>coach_loggedin:</strong> " . ($_SESSION['coach_loggedin'] ? 'true' : 'false') . "</li>";
    echo "<li><strong>coach_id:</strong> " . ($_SESSION['coach_id'] ?? 'Not set') . "</li>";
    echo "<li><strong>coach_username:</strong> " . ($_SESSION['coach_username'] ?? 'Not set') . "</li>";
    echo "<li><strong>coach_name:</strong> " . ($_SESSION['coach_name'] ?? 'Not set') . "</li>";
    echo "<li><strong>coach_academy:</strong> " . ($_SESSION['coach_academy'] ?? 'Not set') . "</li>";
    echo "<li><strong>coach_academy_id:</strong> " . ($_SESSION['coach_academy_id'] ?? 'Not set') . "</li>";
    echo "<li><strong>coach_academy_logo:</strong> " . ($_SESSION['coach_academy_logo'] ?? 'Not set') . "</li>";
    echo "</ul>";
    
    if (isset($_SESSION['coach_academy_id']) && $_SESSION['coach_academy_id']) {
        echo "<p style='color: green;'>✓ Academy ID is set in session</p>";
    } else {
        echo "<p style='color: red;'>✗ Academy ID is NOT set in session</p>";
    }
} else {
    echo "<p style='color: red;'>✗ No active coach session found</p>";
    echo "<p>You need to log in as a coach first.</p>";
    echo "<p><a href='coach_login.php'>Go to Coach Login</a></p>";
}

echo "<hr>";
echo "<h3>All Session Variables:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<hr>";
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
echo "<p><a href='debug_academy_lookup.php'>Debug Academy Lookup</a></p>";
?>
