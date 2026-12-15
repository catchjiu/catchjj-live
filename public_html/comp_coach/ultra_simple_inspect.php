<?php
require_once '../db_config.php';

echo "<h2>Ultra Simple Inspection - One Query at a Time</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Test 1: Basic academy_id check</h3>";
$result = mysqli_query($link, "SELECT academy_id, COUNT(*) as count FROM users WHERE academy_id REGEXP '[^0-9]' GROUP BY academy_id");
if ($result) {
    $non_numeric = mysqli_num_rows($result);
    if ($non_numeric > 0) {
        echo "<p style='color: red;'>⚠ Found $non_numeric non-numeric academy_id values</p>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<p>academy_id: '" . $row['academy_id'] . "' - Count: " . $row['count'] . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ All academy_id values are numeric</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Test 1 failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 2: Simple length check</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE LENGTH(username) > 100");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ Username length check: " . $row['count'] . " users with long usernames</p>";
} else {
    echo "<p style='color: red;'>✗ Test 2 failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 3: Email length check</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE LENGTH(email) > 100");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ Email length check: " . $row['count'] . " users with long emails</p>";
} else {
    echo "<p style='color: red;'>✗ Test 3 failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 4: Get user IDs</h3>";
$result = mysqli_query($link, "SELECT id FROM users WHERE academy_id = $academy_id ORDER BY id");
if ($result) {
    $user_ids = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $user_ids[] = $row['id'];
    }
    echo "<p>✓ Found " . count($user_ids) . " users: " . implode(', ', $user_ids) . "</p>";
} else {
    echo "<p style='color: red;'>✗ Test 4 failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Test 5: Test first user</h3>";
if (isset($user_ids[0])) {
    $first_user_id = $user_ids[0];
    $result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $first_user_id");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✓ First user: " . $row['username'] . " (ID: " . $row['id'] . ")</p>";
    } else {
        echo "<p style='color: red;'>✗ Test 5 failed: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ No users to test</p>";
}

echo "<h3>Test 6: Test second user</h3>";
if (isset($user_ids[1])) {
    $second_user_id = $user_ids[1];
    $result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $second_user_id");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✓ Second user: " . $row['username'] . " (ID: " . $row['id'] . ")</p>";
    } else {
        echo "<p style='color: red;'>✗ Test 6 failed: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ No second user to test</p>";
}

echo "<hr>";
echo "<p><strong>All tests completed!</strong></p>";

mysqli_close($link);
?>
