<?php
echo "<h2>Basic Database Test</h2>";

// Test 1: Basic PHP
echo "<p>✓ PHP is working</p>";

// Test 2: Include database config
echo "<p>Including database config...</p>";
require_once '../db_config.php';
echo "<p>✓ Database config included</p>";

// Test 3: Check connection
if (!$link) {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
    exit;
}
echo "<p>✓ Database connection successful</p>";

// Test 4: Simple query
echo "<p>Testing simple query...</p>";
$result = mysqli_query($link, "SELECT 1 as test");
if ($result) {
    echo "<p>✓ Simple query works</p>";
} else {
    echo "<p style='color: red;'>✗ Simple query failed: " . mysqli_error($link) . "</p>";
    exit;
}

// Test 5: Check if we can see tables
echo "<p>Checking tables...</p>";
$result = mysqli_query($link, "SHOW TABLES");
if ($result) {
    echo "<p>✓ SHOW TABLES works</p>";
    $count = mysqli_num_rows($result);
    echo "<p>Found $count tables</p>";
} else {
    echo "<p style='color: red;'>✗ SHOW TABLES failed: " . mysqli_error($link) . "</p>";
    exit;
}

// Test 6: Try to count academies
echo "<p>Counting academies...</p>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM academies");
if ($result) {
    echo "<p>✓ Academies count query works</p>";
    $row = mysqli_fetch_assoc($result);
    echo "<p>Academies table has " . $row['count'] . " records</p>";
} else {
    echo "<p style='color: red;'>✗ Academies count failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<hr>";
echo "<p><strong>All basic tests passed!</strong></p>";
echo "<p>If you see this message, the basic database connection is working.</p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
