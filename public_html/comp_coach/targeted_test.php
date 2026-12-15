<?php
require_once '../db_config.php';

echo "<h2>Targeted Query Test</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

// Test 1: Try to get academy ID 2 with a timeout
echo "<p><strong>Test 1:</strong> Looking for Academy ID 2...</p>";

// Set a timeout for this query
$timeout = 10; // 10 seconds
$link->query("SET SESSION wait_timeout = $timeout");

$start_time = time();
$result = mysqli_query($link, "SELECT id, name, location FROM academies WHERE id = 2");
$end_time = time();

if ($result) {
    $duration = $end_time - $start_time;
    echo "<p style='color: green;'>✓ Academy query completed in {$duration} seconds</p>";
    
    if (mysqli_num_rows($result) > 0) {
        $academy = mysqli_fetch_assoc($result);
        echo "<p style='color: green;'>✓ Academy found: " . $academy['name'] . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠ No academy found with ID 2</p>";
        
        // Show what academies do exist
        echo "<p>Available academies:</p>";
        $result2 = mysqli_query($link, "SELECT id, name FROM academies ORDER BY id LIMIT 5");
        if ($result2) {
            echo "<ul>";
            while ($row = mysqli_fetch_assoc($result2)) {
                echo "<li>ID " . $row['id'] . ": " . $row['name'] . "</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ Academy query failed: " . mysqli_error($link) . "</p>";
}

// Test 2: Check if there are users in Academy ID 2
echo "<p><strong>Test 2:</strong> Counting users in Academy ID 2...</p>";

$start_time = time();
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = 2");
$end_time = time();

if ($result) {
    $duration = $end_time - $start_time;
    echo "<p style='color: green;'>✓ Users count query completed in {$duration} seconds</p>";
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Users in Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Users count query failed: " . mysqli_error($link) . "</p>";
}

// Test 3: Check competition entries for Academy ID 2
echo "<p><strong>Test 3:</strong> Counting competition entries for Academy ID 2...</p>";

$start_time = time();
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = 2");
$end_time = time();

if ($result) {
    $duration = $end_time - $start_time;
    echo "<p style='color: green;'>✓ Competition entries count query completed in {$duration} seconds</p>";
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Competition entries for Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Competition entries count query failed: " . mysqli_error($link) . "</p>";
}

// Test 4: Try a simple JOIN query
echo "<p><strong>Test 4:</strong> Testing simple JOIN query...</p>";

$start_time = time();
$sql = "SELECT u.id, u.first_name, u.last_name FROM users u INNER JOIN academies a ON u.academy_id = a.id WHERE a.id = 2 LIMIT 5";
$result = mysqli_query($link, $sql);
$end_time = time();

if ($result) {
    $duration = $end_time - $start_time;
    echo "<p style='color: green;'>✓ JOIN query completed in {$duration} seconds</p>";
    $count = mysqli_num_rows($result);
    echo "<p style='color: green;'>✓ Found $count users with JOIN</p>";
} else {
    echo "<p style='color: red;'>✗ JOIN query failed: " . mysqli_error($link) . "</p>";
}

// Test 5: Check table structure
echo "<p><strong>Test 5:</strong> Checking table structure...</p>";

$tables_to_check = ['academies', 'users', 'competition_entries'];
foreach ($tables_to_check as $table) {
    $result = mysqli_query($link, "DESCRIBE $table");
    if ($result) {
        $count = mysqli_num_rows($result);
        echo "<p style='color: green;'>✓ $table table structure: $count columns</p>";
    } else {
        echo "<p style='color: red;'>✗ Failed to describe $table: " . mysqli_error($link) . "</p>";
    }
}

echo "<hr>";
echo "<p><strong>All targeted tests completed!</strong></p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
