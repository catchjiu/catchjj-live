<?php
require_once '../db_config.php';

echo "<h2>Test User Fields Individually</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$user_id = 433;

echo "<h3>Testing each field for User ID 433</h3>";

// Test 1: Just ID
echo "<p><strong>Test 1: ID only</strong></p>";
$result = mysqli_query($link, "SELECT id FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ ID query works: " . $row['id'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ ID query failed: " . mysqli_error($link) . "</p>";
}

// Test 2: Add username
echo "<p><strong>Test 2: ID + username</strong></p>";
$result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Username query works: " . $row['username'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Username query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: username field is corrupted!</p>";
    exit;
}

// Test 3: Add first_name
echo "<p><strong>Test 3: ID + username + first_name</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ First name query works: " . $row['first_name'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ First name query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: first_name field is corrupted!</p>";
    exit;
}

// Test 4: Add last_name
echo "<p><strong>Test 4: ID + username + first_name + last_name</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Last name query works: " . $row['last_name'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Last name query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: last_name field is corrupted!</p>";
    exit;
}

// Test 5: Add email
echo "<p><strong>Test 5: ID + username + first_name + last_name + email</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Email query works: " . $row['email'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Email query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: email field is corrupted!</p>";
    exit;
}

// Test 6: Add role
echo "<p><strong>Test 6: ID + username + first_name + last_name + email + role</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Role query works: " . $row['role'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Role query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: role field is corrupted!</p>";
    exit;
}

// Test 7: Add status
echo "<p><strong>Test 7: ID + username + first_name + last_name + email + role + status</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role, status FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Status query works: " . $row['status'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Status query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: status field is corrupted!</p>";
    exit;
}

// Test 8: Add academy_id
echo "<p><strong>Test 8: ID + username + first_name + last_name + email + role + status + academy_id</strong></p>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role, status, academy_id FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ Academy ID query works: " . $row['academy_id'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Academy ID query failed: " . mysqli_error($link) . "</p>";
    echo "<p style='color: red;'>⚠ PROBLEM: academy_id field is corrupted!</p>";
    exit;
}

echo "<hr>";
echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS! All user fields are readable!</p>";

echo "<h3>Complete User Record:</h3>";
$result = mysqli_query($link, "SELECT * FROM users WHERE id = $user_id");
if ($result) {
    $user = mysqli_fetch_assoc($result);
    echo "<ul>";
    echo "<li><strong>ID:</strong> " . $user['id'] . "</li>";
    echo "<li><strong>Username:</strong> " . $user['username'] . "</li>";
    echo "<li><strong>Name:</strong> " . $user['first_name'] . " " . $user['last_name'] . "</li>";
    echo "<li><strong>Email:</strong> " . $user['email'] . "</li>";
    echo "<li><strong>Role:</strong> " . $user['role'] . "</li>";
    echo "<li><strong>Status:</strong> " . $user['status'] . "</li>";
    echo "<li><strong>Academy ID:</strong> " . $user['academy_id'] . "</li>";
    echo "</ul>";
    
    echo "<h3>Dashboard Eligibility Check:</h3>";
    if (($user['role'] == 'competitor' || $user['role'] == 'member') && $user['status'] == 'active') {
        echo "<p style='color: green;'>✅ User 433 meets dashboard criteria!</p>";
        echo "<p>Role: " . $user['role'] . " ✓</p>";
        echo "<p>Status: " . $user['status'] . " ✓</p>";
        echo "<p>Academy ID: " . $user['academy_id'] . " ✓</p>";
    } else {
        echo "<p style='color: orange;'>⚠ User 433 does NOT meet dashboard criteria:</p>";
        echo "<p>Role: " . $user['role'] . " (needs 'competitor' or 'member')</p>";
        echo "<p>Status: " . $user['status'] . " (needs 'active')</p>";
        echo "<p>Academy ID: " . $user['academy_id'] . " (needs 2)</p>";
    }
}

mysqli_close($link);
?>
