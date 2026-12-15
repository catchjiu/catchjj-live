<?php
// Test the clean URLs fix for coach dashboard
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Clean URLs Fix Test</h1>";

echo "<h2>Current Working Directory</h2>";
echo "<p>" . getcwd() . "</p>";

echo "<h2>Script Path</h2>";
echo "<p>" . __FILE__ . "</p>";

echo "<h2>Server PHP Self</h2>";
echo "<p>" . $_SERVER['PHP_SELF'] . "</p>";

echo "<h2>Test Database Config Path</h2>";
$db_path = __DIR__ . "/../db_config.php";
echo "<p>Database config path: $db_path</p>";

if (file_exists($db_path)) {
    echo "<p style='color: green;'>✓ Database config file exists</p>";
} else {
    echo "<p style='color: red;'>✗ Database config file not found</p>";
}

echo "<h2>Test Include</h2>";
try {
    require_once $db_path;
    echo "<p style='color: green;'>✓ Database config included successfully</p>";
    
    if (isset($link) && $link) {
        echo "<p style='color: green;'>✓ Database connection available</p>";
    } else {
        echo "<p style='color: red;'>✗ Database connection not available</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Coach Dashboard</h2>";
echo "<p><a href='coach_dashboard.php' target='_blank'>Test Coach Dashboard</a></p>";
?>
