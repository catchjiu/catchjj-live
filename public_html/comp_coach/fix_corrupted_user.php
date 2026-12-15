<?php
require_once '../db_config.php';

echo "<h2>Fix Corrupted User Record</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$user_id = 431;

echo "<h3>Step 1: Check current user data (safe fields only)</h3>";

// Check what we can safely read
$result = mysqli_query($link, "SELECT id, email, first_name, last_name FROM users WHERE id = $user_id");
if ($result) {
    $user_data = mysqli_fetch_assoc($result);
    echo "<p>✓ User ID $user_id data:</p>";
    echo "<ul>";
    echo "<li>Email: " . $user_data['email'] . "</li>";
    echo "<li>First Name: " . $user_data['first_name'] . "</li>";
    echo "<li>Last Name: " . $user_data['last_name'] . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Could not read user data: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<h3>Step 2: Generate a new username</h3>";

// Generate a new username based on the user's name
$first_name = $user_data['first_name'];
$last_name = $user_data['last_name'];

// Clean the names and create a username
$clean_first = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($first_name));
$clean_last = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($last_name));

$new_username = $clean_first . $clean_last . rand(100, 999);

echo "<p>Generated username: <strong>$new_username</strong></p>";

echo "<h3>Step 3: Fix the corrupted username</h3>";

// Update the corrupted username field
$sql = "UPDATE users SET username = ? WHERE id = ?";
$stmt = $link->prepare($sql);
$stmt->bind_param("si", $new_username, $user_id);

if ($stmt->execute()) {
    echo "<p style='color: green;'>✓ Username updated successfully!</p>";
    
    // Verify the fix
    $result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $user_id");
    if ($result) {
        $user_data = mysqli_fetch_assoc($result);
        echo "<p>✓ Verification: New username is '" . $user_data['username'] . "'</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Failed to update username: " . $stmt->error . "</p>";
}

echo "<h3>Step 4: Test if the user record is now readable</h3>";

// Test if we can now read the full user record
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email FROM users WHERE id = $user_id");
if ($result) {
    $user_data = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ SUCCESS! User record is now readable:</p>";
    echo "<ul>";
    echo "<li>ID: " . $user_data['id'] . "</li>";
    echo "<li>Username: " . $user_data['username'] . "</li>";
    echo "<li>Name: " . $user_data['first_name'] . " " . $user_data['last_name'] . "</li>";
    echo "<li>Email: " . $user_data['email'] . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ User record still not readable: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 5: Test the academy query</h3>";

// Test if the original problematic query now works
$academy_id = 2;
$result = mysqli_query($link, "SELECT id, username, first_name, last_name FROM users WHERE academy_id = $academy_id ORDER BY id");
if ($result) {
    $user_count = mysqli_num_rows($result);
    echo "<p style='color: green;'>✓ Academy query now works! Found $user_count users</p>";
    
    echo "<p><strong>Users in Academy ID 2:</strong></p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . $row['first_name'] . " " . $row['last_name'] . " (" . $row['username'] . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Academy query still fails: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>Fix complete!</strong></p>";
echo "<p>Your coach dashboard should now work properly!</p>";
echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";

mysqli_close($link);
?>
