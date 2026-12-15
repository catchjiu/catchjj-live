<?php
require_once '../db_config.php';

echo "<h2>Check Users Table Structure</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

echo "<h3>Step 1: Show actual table structure</h3>";

$result = mysqli_query($link, "DESCRIBE users");
if ($result) {
    echo "<p><strong>Users table columns:</strong></p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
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
    echo "<p style='color: red;'>✗ DESCRIBE failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 2: Check what columns we can actually read</h3>";

$user_id = 433;

// Try to read the user with only the columns we know exist
$result = mysqli_query($link, "SELECT id, first_name, last_name, email, role, status, academy_id FROM users WHERE id = $user_id");
if ($result) {
    $user = mysqli_fetch_assoc($result);
    echo "<p style='color: green;'>✓ User 433 data (using correct columns):</p>";
    echo "<ul>";
    echo "<li>ID: " . $user['id'] . "</li>";
    echo "<li>Name: " . $user['first_name'] . " " . $user['last_name'] . "</li>";
    echo "<li>Email: " . $user['email'] . "</li>";
    echo "<li>Role: " . $user['role'] . "</li>";
    echo "<li>Status: " . $user['status'] . "</li>";
    echo "<li>Academy ID: " . $user['academy_id'] . "</li>";
    echo "</ul>";
    
    echo "<h3>Dashboard Eligibility Check:</h3>";
    if (($user['role'] == 'competitor' || $user['role'] == 'member') && $user['status'] == 'active') {
        echo "<p style='color: green;'>✅ User 433 meets dashboard criteria!</p>";
    } else {
        echo "<p style='color: orange;'>⚠ User 433 does NOT meet dashboard criteria:</p>";
        echo "<p>Role: " . $user['role'] . " (needs 'competitor' or 'member')</p>";
        echo "<p>Status: " . $user['status'] . " (needs 'active')</p>";
        echo "<p>Academy ID: " . $user['academy_id'] . " (needs 2)</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 3: Test the actual dashboard query</h3>";

$academy_id = 2;
$sql = "SELECT id, first_name, last_name, email, role, status FROM users WHERE academy_id = $academy_id AND (role = 'competitor' OR role = 'member') AND status = 'active'";

echo "<p><strong>Corrected Dashboard Query:</strong> " . htmlspecialchars($sql) . "</p>";

$result = mysqli_query($link, $sql);
if ($result) {
    $athlete_count = mysqli_num_rows($result);
    echo "<p style='color: green;'>✓ Dashboard query works! Found $athlete_count athletes</p>";
    
    if ($athlete_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Dashboard query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>Structure check complete!</strong></p>";

mysqli_close($link);
?>
