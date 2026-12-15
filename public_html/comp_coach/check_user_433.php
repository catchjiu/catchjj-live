<?php
require_once '../db_config.php';

echo "<h2>Check User ID 433</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$user_id = 433;

echo "<h3>Step 1: Check if user 433 exists</h3>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE id = $user_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    if ($row['count'] > 0) {
        echo "<p style='color: green;'>✓ User ID 433 exists</p>";
    } else {
        echo "<p style='color: red;'>✗ User ID 433 does not exist</p>";
        exit;
    }
} else {
    echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
    exit;
}

echo "<h3>Step 2: Check user details</h3>";

$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role, status, academy_id FROM users WHERE id = $user_id");
if ($result) {
    $user = mysqli_fetch_assoc($result);
    echo "<p><strong>User Details:</strong></p>";
    echo "<ul>";
    echo "<li>ID: " . $user['id'] . "</li>";
    echo "<li>Username: " . $user['username'] . "</li>";
    echo "<li>Name: " . $user['first_name'] . " " . $user['last_name'] . "</li>";
    echo "<li>Email: " . $user['email'] . "</li>";
    echo "<li>Role: " . $user['role'] . "</li>";
    echo "<li>Status: " . $user['status'] . "</li>";
    echo "<li>Academy ID: " . $user['academy_id'] . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ User details query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 3: Check competition entry details</h3>";

$result = mysqli_query($link, "SELECT * FROM competition_entries WHERE user_id = $user_id");
if ($result) {
    $entry_count = mysqli_num_rows($result);
    echo "<p><strong>Competition entries for user 433:</strong> $entry_count</p>";
    
    if ($entry_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Entry ID</th><th>User ID</th><th>Competition ID</th><th>Academy ID</th><th>Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['competition_id'] . "</td>";
            echo "<td>" . $row['academy_id'] . "</td>";
            echo "<td>" . $row['registration_status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Competition entries query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 4: Check competition details</h3>";

$result = mysqli_query($link, "SELECT * FROM competitions WHERE id = 3");
if ($result) {
    $competition = mysqli_fetch_assoc($result);
    if ($competition) {
        echo "<p><strong>Competition Details:</strong></p>";
        echo "<ul>";
        echo "<li>ID: " . $competition['id'] . "</li>";
        echo "<li>Name: " . $competition['name'] . "</li>";
        echo "<li>Date: " . $competition['date'] . "</li>";
        echo "<li>Location: " . $competition['location'] . "</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: orange;'>⚠ Competition ID 3 not found</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Competition query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 5: Test the dashboard query</h3>";

// Test the exact query the dashboard uses
$academy_id = 2;
$sql = "SELECT id, username, first_name, last_name, role, status FROM users WHERE academy_id = $academy_id AND (role = 'competitor' OR role = 'member') AND status = 'active'";

echo "<p><strong>Dashboard Query:</strong> " . htmlspecialchars($sql) . "</p>";

$result = mysqli_query($link, $sql);
if ($result) {
    $athlete_count = mysqli_num_rows($result);
    echo "<p style='color: green;'>✓ Dashboard query works! Found $athlete_count athletes</p>";
    
    if ($athlete_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Role</th><th>Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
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
echo "<p><strong>Analysis complete!</strong></p>";

mysqli_close($link);
?>
