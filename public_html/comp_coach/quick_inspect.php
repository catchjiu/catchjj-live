<?php
require_once '../db_config.php';

echo "<h2>Quick Data Inspection</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>1. Check academy_id data types</h3>";

// Check for non-numeric academy_id values
$result = mysqli_query($link, "SELECT academy_id, COUNT(*) as count FROM users WHERE academy_id REGEXP '[^0-9]' GROUP BY academy_id");
if ($result) {
    $non_numeric = mysqli_num_rows($result);
    if ($non_numeric > 0) {
        echo "<p style='color: red;'>⚠ Found $non_numeric non-numeric academy_id values:</p>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<p>academy_id: '" . $row['academy_id'] . "' - Count: " . $row['count'] . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ All academy_id values are numeric</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Non-numeric check failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>2. Check for problematic text values</h3>";

// Check for extremely long usernames or emails
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE LENGTH(username) > 100 OR LENGTH(email) > 100");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) {
        echo "<p style='color: red;'>⚠ Found " . $row['count'] . " users with extremely long text values</p>";
    } else {
        echo "<p style='color: green;'>✓ No extremely long text values found</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Length check failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>3. Test individual user records</h3>";

// Get just the IDs first
$result = mysqli_query($link, "SELECT id FROM users WHERE academy_id = $academy_id ORDER BY id");
if ($result) {
    $user_ids = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $user_ids[] = $row['id'];
    }
    
    echo "<p>Found " . count($user_ids) . " users in Academy ID $academy_id</p>";
    
    if (count($user_ids) > 0) {
        echo "<p>User IDs: " . implode(', ', $user_ids) . "</p>";
        
        // Test each user individually
        foreach ($user_ids as $user_id) {
            echo "<p>Testing user ID $user_id...</p>";
            
            // Try a very simple query
            $test_result = mysqli_query($link, "SELECT id FROM users WHERE id = $user_id");
            if ($test_result) {
                $user_data = mysqli_fetch_assoc($test_result);
                echo "<p style='color: green;'>✓ User $user_id exists</p>";
            } else {
                echo "<p style='color: red;'>✗ User $user_id query failed: " . mysqli_error($link) . "</p>";
            }
        }
    }
} else {
    echo "<p style='color: red;'>✗ Could not get user IDs: " . mysqli_error($link) . "</p>";
}

echo "<h3>4. Try a different approach - use LIMIT</h3>";

// Try with LIMIT to see if it's a result set issue
$result = mysqli_query($link, "SELECT id, username FROM users WHERE academy_id = $academy_id ORDER BY id LIMIT 1");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ LIMIT 1 query works: User " . $row['username'] . " (ID: " . $row['id'] . ")</p>";
} else {
    echo "<p style='color: red;'>✗ LIMIT 1 query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>Quick inspection complete!</strong></p>";

mysqli_close($link);
?>
