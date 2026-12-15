<?php
require_once '../db_config.php';

echo "<h2>Ultra Simple Debug</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connected successfully</p>";

echo "<p>Testing academy lookup...</p>";

// Test the exact query that's failing
$sql = "SELECT id, name, location FROM academies WHERE id = 2";
echo "<p><strong>SQL:</strong> $sql</p>";

$result = mysqli_query($link, $sql);
if ($result) {
    echo "<p style='color: green;'>✓ Query executed successfully</p>";
    
    if (mysqli_num_rows($result) > 0) {
        $academy = mysqli_fetch_assoc($result);
        echo "<p style='color: green;'>✓ Academy found: " . $academy['name'] . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠ No academy found with ID 2</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
}

echo "<p>Testing users count...</p>";

$sql2 = "SELECT COUNT(*) as count FROM users WHERE academy_id = 2";
echo "<p><strong>SQL:</strong> $sql2</p>";

$result2 = mysqli_query($link, $sql2);
if ($result2) {
    echo "<p style='color: green;'>✓ Users query executed successfully</p>";
    $count = mysqli_fetch_assoc($result2)['count'];
    echo "<p style='color: green;'>✓ Users in Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Users query failed: " . mysqli_error($link) . "</p>";
}

echo "<p>Testing competition entries count...</p>";

$sql3 = "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = 2";
echo "<p><strong>SQL:</strong> $sql3</p>";

$result3 = mysqli_query($link, $sql3);
if ($result3) {
    echo "<p style='color: green;'>✓ Competition entries query executed successfully</p>";
    $count = mysqli_fetch_assoc($result3)['count'];
    echo "<p style='color: green;'>✓ Competition entries for Academy ID 2: $count</p>";
} else {
    echo "<p style='color: red;'>✗ Competition entries query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>All tests completed!</strong></p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
