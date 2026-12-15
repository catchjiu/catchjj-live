<?php
require_once '../db_config.php';

echo "<h2>Check Competition Entries - Academy ID 2</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Check all competition entries for Academy ID 2</h3>";

$result = mysqli_query($link, "SELECT * FROM competition_entries WHERE academy_id = $academy_id");
if ($result) {
    $entry_count = mysqli_num_rows($result);
    echo "<p><strong>Total competition entries found:</strong> $entry_count</p>";
    
    if ($entry_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Entry ID</th><th>User ID</th><th>Competition ID</th><th>Academy ID</th><th>Registration Status</th><th>Created At</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['competition_id'] . "</td>";
            echo "<td>" . $row['academy_id'] . "</td>";
            echo "<td>" . $row['registration_status'] . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠ No competition entries found for Academy ID 2</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 2: Get user details for these entries</h3>";

if ($entry_count > 0) {
    $result = mysqli_query($link, "
        SELECT 
            ce.id as entry_id,
            ce.user_id,
            ce.competition_id,
            ce.registration_status,
            u.first_name,
            u.last_name,
            u.username,
            u.role,
            u.status
        FROM competition_entries ce
        INNER JOIN users u ON ce.user_id = u.id
        WHERE ce.academy_id = $academy_id
        ORDER BY u.first_name, u.last_name
    ");
    
    if ($result) {
        echo "<p><strong>Athletes registered for competitions:</strong></p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Entry ID</th><th>User ID</th><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Competition ID</th><th>Registration Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['entry_id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "<td>" . $row['competition_id'] . "</td>";
            echo "<td>" . $row['registration_status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ User details query failed: " . mysqli_error($link) . "</p>";
    }
}

echo "<h3>Step 3: Check competition details</h3>";

$result = mysqli_query($link, "SELECT id, name, date, location FROM competitions ORDER BY date DESC");
if ($result) {
    $comp_count = mysqli_num_rows($result);
    echo "<p><strong>Available competitions:</strong> $comp_count</p>";
    
    if ($comp_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Date</th><th>Location</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['date'] . "</td>";
            echo "<td>" . $row['location'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Competitions query failed: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<p><strong>Summary:</strong></p>";

if ($entry_count > 0) {
    echo "<p style='color: green;'>✓ Found $entry_count competition entries for Academy ID 2</p>";
    echo "<p>These athletes should show up in your coach dashboard!</p>";
    echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";
} else {
    echo "<p style='color: orange;'>⚠ No competition entries found</p>";
    echo "<p>This means either:</p>";
    echo "<ul>";
    echo "<li>No athletes from Academy ID 2 have registered for competitions yet</li>";
    echo "<li>The competition_entries table is empty</li>";
    echo "<li>There's a data issue</li>";
    echo "</ul>";
}

mysqli_close($link);
?>
