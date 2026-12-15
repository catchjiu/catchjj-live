<?php
require_once '../db_config.php';

echo "<h2>Minimal Test - Find the Hanging Query</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Test 1: Basic COUNT query</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ COUNT query works: " . $row['count'] . " users</p>";
} else {
    echo "<p style='color: red;'>✗ COUNT query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 2: Simple SELECT with LIMIT 1</h3>";
$result = mysqli_query($link, "SELECT id, username FROM users WHERE academy_id = $academy_id LIMIT 1");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ SELECT query works: User ID " . $row['id'] . " (" . $row['username'] . ")</p>";
} else {
    echo "<p style='color: red;'>✗ SELECT query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 3: Check table structure</h3>";
$result = mysqli_query($link, "DESCRIBE users");
if ($result) {
    echo "<p>✓ DESCRIBE query works. Columns:</p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . $row['Field'] . " - " . $row['Type'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ DESCRIBE query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 4: Check for NULL values</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id IS NULL");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ NULL check works: " . $row['count'] . " users with NULL academy_id</p>";
} else {
    echo "<p style='color: red;'>✗ NULL check failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 5: Check for empty string values</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = ''");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ Empty string check works: " . $row['count'] . " users with empty academy_id</p>";
} else {
    echo "<p style='color: red;'>✗ Empty string check failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 6: Check specific academy_id value</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = '$academy_id'");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ Specific value check works: " . $row['count'] . " users with academy_id = $academy_id</p>";
} else {
    echo "<p style='color: red;'>✗ Specific value check failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>All tests completed!</strong></p>";

mysqli_close($link);
?>
