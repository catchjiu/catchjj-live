<?php
require_once '../db_config.php';

echo "<h2>Minimal Debug - Step by Step</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connected successfully</p>";

echo "<p>Step 1: Testing basic query...</p>";

// Test 1: Simple query
$result = mysqli_query($link, "SELECT 1 as test");
if ($result) {
    echo "<p style='color: green;'>✓ Basic query works</p>";
} else {
    echo "<p style='color: red;'>✗ Basic query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 2: Testing academies table...</p>";

// Test 2: Check academies table
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM academies");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Academies table accessible: $count records</p>";
} else {
    echo "<p style='color: red;'>✗ Academies query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 3: Testing specific academy lookup...</p>";

// Test 3: Look for Academy ID 2
$result = mysqli_query($link, "SELECT id, name, location FROM academies WHERE id = 2");
if ($result) {
    if (mysqli_num_rows($result) > 0) {
        $academy = mysqli_fetch_assoc($result);
        echo "<p style='color: green;'>✓ Academy ID 2 found: " . $academy['name'] . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠ Academy ID 2 not found</p>";
        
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
    echo "<p style='color: red;'>✗ Academy lookup failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 4: Testing users table...</p>";

// Test 4: Check users table
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Users table accessible: $count records</p>";
} else {
    echo "<p style='color: red;'>✗ Users query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 5: Testing users in Academy ID 2...</p>";

// Test 5: Count users in Academy ID 2
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = 2");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Users in Academy ID 2: $count records</p>";
    
    if ($count > 0) {
        // Show first few users
        $result2 = mysqli_query($link, "SELECT id, username, first_name, last_name, role FROM users WHERE academy_id = 2 LIMIT 3");
        if ($result2) {
            echo "<p>Sample users:</p>";
            echo "<ul>";
            while ($row = mysqli_fetch_assoc($result2)) {
                echo "<li>" . $row['first_name'] . " " . $row['last_name'] . " (" . $row['role'] . ")</li>";
            }
            echo "</ul>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ Users in academy query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 6: Testing competition entries...</p>";

// Test 6: Check competition entries
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Competition entries: $count records</p>";
} else {
    echo "<p style='color: red;'>✗ Competition entries query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 7: Testing competition entries for Academy ID 2...</p>";

// Test 7: Count competition entries for Academy ID 2
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = 2");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Competition entries for Academy ID 2: $count records</p>";
} else {
    echo "<p style='color: red;'>✗ Competition entries for academy query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<p>Step 8: Testing the main dashboard query...</p>";

// Test 8: Try the main query
$sql = "
    SELECT COUNT(DISTINCT u.id) as count
    FROM users u
    INNER JOIN competition_entries ce ON u.id = ce.user_id
    INNER JOIN competitions c ON ce.competition_id = c.id
    WHERE (ce.academy_id = 2 OR u.academy_id = 2) 
      AND (u.role = 'competitor' OR u.role = 'member')
      AND u.status = 'active'
";

echo "<p><strong>Testing SQL:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$result = mysqli_query($link, $sql);
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p style='color: green;'>✓ Main query works: $count athletes found</p>";
} else {
    echo "<p style='color: red;'>✗ Main query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "<p>All tests completed. Check the results above to see where the issue is.</p>";

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
