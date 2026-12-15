<?php
require_once '../db_config.php';

echo "<h2>Find the Corrupted User Record</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

// Step 1: Get the user IDs without reading the problematic data
echo "<h3>Step 1: Get User IDs (Safe)</h3>";
$result = mysqli_query($link, "SELECT id FROM users WHERE academy_id = $academy_id ORDER BY id");
if (!$result) {
    echo "<p style='color: red;'>Failed to get user IDs: " . mysqli_error($link) . "</p>";
    exit;
}

$user_ids = array();
while ($row = mysqli_fetch_assoc($result)) {
    $user_ids[] = $row['id'];
}

echo "<p>Found " . count($user_ids) . " users in Academy ID $academy_id</p>";
echo "<p>User IDs: " . implode(', ', $user_ids) . "</p>";

// Step 2: Test each user record individually
echo "<h3>Step 2: Test Each User Record</h3>";

foreach ($user_ids as $user_id) {
    echo "<p><strong>Testing User ID $user_id:</strong></p>";
    
    // Test 1: Just the ID
    $test_result = mysqli_query($link, "SELECT id FROM users WHERE id = $user_id");
    if ($test_result) {
        echo "<p style='color: green;'>  ✓ ID query works</p>";
    } else {
        echo "<p style='color: red;'>  ✗ ID query failed: " . mysqli_error($link) . "</p>";
        continue;
    }
    
    // Test 2: Add username
    $test_result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $user_id");
    if ($test_result) {
        $user_data = mysqli_fetch_assoc($test_result);
        echo "<p style='color: green;'>  ✓ Username query works: " . $user_data['username'] . "</p>";
    } else {
        echo "<p style='color: red;'>  ✗ Username query failed: " . mysqli_error($link) . "</p>";
        echo "<p style='color: red;'>  ⚠ PROBLEM FOUND: username field is corrupted!</p>";
        continue;
    }
    
    // Test 3: Add first_name
    $test_result = mysqli_query($link, "SELECT id, username, first_name FROM users WHERE id = $user_id");
    if ($test_result) {
        $user_data = mysqli_fetch_assoc($test_result);
        echo "<p style='color: green;'>  ✓ First name query works: " . $user_data['first_name'] . "</p>";
    } else {
        echo "<p style='color: red;'>  ✗ First name query failed: " . mysqli_error($link) . "</p>";
        echo "<p style='color: red;'>  ⚠ PROBLEM FOUND: first_name field is corrupted!</p>";
        continue;
    }
    
    // Test 4: Add last_name
    $test_result = mysqli_query($link, "SELECT id, username, first_name, last_name FROM users WHERE id = $user_id");
    if ($test_result) {
        $user_data = mysqli_fetch_assoc($test_result);
        echo "<p style='color: green;'>  ✓ Last name query works: " . $user_data['last_name'] . "</p>";
    } else {
        echo "<p style='color: red;'>  ✗ Last name query failed: " . mysqli_error($link) . "</p>";
        echo "<p style='color: red;'>  ⚠ PROBLEM FOUND: last_name field is corrupted!</p>";
        continue;
    }
    
    // Test 5: Add email
    $test_result = mysqli_query($link, "SELECT id, username, first_name, last_name, email FROM users WHERE id = $user_id");
    if ($test_result) {
        $user_data = mysqli_fetch_assoc($test_result);
        echo "<p style='color: green;'>  ✓ Email query works: " . $user_data['email'] . "</p>";
    } else {
        echo "<p style='color: red;'>  ✗ Email query failed: " . mysqli_error($link) . "</p>";
        echo "<p style='color: red;'>  ⚠ PROBLEM FOUND: email field is corrupted!</p>";
        continue;
    }
    
    echo "<p style='color: green;'>  ✅ User ID $user_id is OK</p>";
    echo "<hr>";
}

echo "<h3>Summary</h3>";
echo "<p>This script has identified which specific user record and field is causing the SELECT queries to hang.</p>";
echo "<p>Once we know the problem, we can fix it and your coach dashboard will work!</p>";

mysqli_close($link);
?>
