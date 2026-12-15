<?php
require_once '../db_config.php';

echo "<h2>Inspect Raw Data - Find the Problem</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Check table structure</h3>";
$result = mysqli_query($link, "DESCRIBE users");
if ($result) {
    echo "<p>✓ Table structure:</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ DESCRIBE failed</p>";
}

echo "<h3>Step 2: Check for data corruption</h3>";

// Check if there are any extremely long values
$result = mysqli_query($link, "SELECT MAX(LENGTH(username)) as max_username, MAX(LENGTH(email)) as max_email, MAX(LENGTH(first_name)) as max_first, MAX(LENGTH(last_name)) as max_last FROM users");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✓ Max column lengths:</p>";
    echo "<ul>";
    echo "<li>Username: " . $row['max_username'] . " characters</li>";
    echo "<li>Email: " . $row['max_email'] . " characters</li>";
    echo "<li>First Name: " . $row['max_first'] . " characters</li>";
    echo "<li>Last Name: " . $row['max_last'] . " characters</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ Length check failed</p>";
}

echo "<h3>Step 3: Check for problematic data types</h3>";

// Check if academy_id contains non-numeric values
$result = mysqli_query($link, "SELECT academy_id, COUNT(*) as count FROM users WHERE academy_id REGEXP '[^0-9]' GROUP BY academy_id");
if ($result) {
    $non_numeric = mysqli_num_rows($result);
    if ($non_numeric > 0) {
        echo "<p style='color: red;'>⚠ Found $non_numeric non-numeric academy_id values:</p>";
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<li>academy_id: '" . $row['academy_id'] . "' - Count: " . $row['count'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: green;'>✓ All academy_id values are numeric</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Non-numeric check failed</p>";
}

echo "<h3>Step 4: Try to identify the problematic record</h3>";

// Use a different approach - check each record individually
echo "<p>Checking each user record individually...</p>";

$result = mysqli_query($link, "SELECT id FROM users WHERE academy_id = $academy_id ORDER BY id");
if ($result) {
    $user_ids = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $user_ids[] = $row['id'];
    }
    
    echo "<p>Found " . count($user_ids) . " user IDs: " . implode(', ', $user_ids) . "</p>";
    
    // Test each user ID individually
    foreach ($user_ids as $user_id) {
        echo "<p>Testing user ID $user_id...</p>";
        
        $test_result = mysqli_query($link, "SELECT id, username FROM users WHERE id = $user_id");
        if ($test_result) {
            $user_data = mysqli_fetch_assoc($test_result);
            echo "<p style='color: green;'>✓ User $user_id: " . $user_data['username'] . "</p>";
        } else {
            echo "<p style='color: red;'>✗ User $user_id query failed: " . mysqli_error($link) . "</p>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ Could not get user IDs</p>";
}

echo "<hr>";
echo "<p><strong>Inspection complete!</strong></p>";

mysqli_close($link);
?>
