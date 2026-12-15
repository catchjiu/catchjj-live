<?php
require_once '../db_config.php';

echo "<h2>Correct Academies Table Test</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

// First, let's see what columns actually exist in the academies table
echo "<p><strong>Step 1:</strong> Checking academies table structure...</p>";

$result = mysqli_query($link, "DESCRIBE academies");
if ($result) {
    echo "<p style='color: green;'>✓ Table structure query works</p>";
    echo "<p><strong>Columns in academies table:</strong></p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . $row['Field'] . " (" . $row['Type'] . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Failed to describe table: " . mysqli_error($link) . "</p>";
    exit;
}

// Now let's try to get Academy ID 2 with only existing columns
echo "<p><strong>Step 2:</strong> Looking for Academy ID 2 (using correct columns)...</p>";

$result = mysqli_query($link, "SELECT id, name FROM academies WHERE id = 2");
if ($result) {
    echo "<p style='color: green;'>✓ Academy query works with correct columns</p>";
    
    if (mysqli_num_rows($result) > 0) {
        $academy = mysqli_fetch_assoc($result);
        echo "<p style='color: green;'>✓ Academy found: " . $academy['name'] . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠ No academy found with ID 2</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Academy query failed: " . mysqli_error($link) . "</p>";
}

// Check what academies do exist
echo "<p><strong>Step 3:</strong> Available academies...</p>";

$result = mysqli_query($link, "SELECT id, name FROM academies ORDER BY id LIMIT 10");
if ($result) {
    echo "<p style='color: green;'>✓ Academies list query works</p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>ID " . $row['id'] . ": " . $row['name'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Academies list query failed: " . mysqli_error($link) . "</p>";
}

// Now let's check users in Academy ID 2
echo "<p><strong>Step 4:</strong> Checking users in Academy ID 2...</p>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = 2");
if ($result) {
    echo "<p style='color: green;'>✓ Users count query works</p>";
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Users in Academy ID 2: $count</p>";
    
    if ($count > 0) {
        // Show some users
        $result2 = mysqli_query($link, "SELECT id, username, first_name, last_name, role FROM users WHERE academy_id = 2 LIMIT 5");
        if ($result2) {
            echo "<p><strong>Sample users:</strong></p>";
            echo "<ul>";
            while ($row = mysqli_fetch_assoc($result2)) {
                echo "<li>" . $row['first_name'] . " " . $row['last_name'] . " (" . $row['role'] . ")</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ Users count query failed: " . mysqli_error($link) . "</p>";
}

// Check competition entries for Academy ID 2
echo "<p><strong>Step 5:</strong> Checking competition entries for Academy ID 2...</p>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = 2");
if ($result) {
    echo "<p style='color: green;'>✓ Competition entries count query works</p>";
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Competition entries for Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Competition entries count query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>All tests completed!</strong></p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
