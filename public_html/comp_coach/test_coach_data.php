<?php
require_once '../db_config.php';

echo "<h2>Testing Coach-Athlete Database</h2>";

// Test database connection
if (!$link) {
    echo "<p style='color: red;'>Database connection failed: " . mysqli_connect_error() . "</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Check if tables exist
$tables = ['comp_coaches', 'comp_coach_athletes', 'users', 'competition_entries'];
foreach ($tables as $table) {
    $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
    }
}

echo "<hr>";

// Check comp_coaches table
echo "<h3>Comp Coaches:</h3>";
$result = mysqli_query($link, "SELECT id, username, full_name, academy_id, status FROM comp_coaches");
if ($result) {
    if (mysqli_num_rows($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Academy ID</th><th>Status</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['full_name'] . "</td>";
            echo "<td>" . $row['academy_id'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No coaches found</p>";
    }
} else {
    echo "<p style='color: red;'>Error querying comp_coaches: " . mysqli_error($link) . "</p>";
}

echo "<hr>";

// Check comp_coach_athletes table
echo "<h3>Coach-Athlete Relationships:</h3>";
$result = mysqli_query($link, "SELECT cca.id, cca.coach_id, cca.user_id, cca.status, cca.assigned_date, c.full_name as coach_name, u.first_name, u.last_name FROM comp_coach_athletes cca LEFT JOIN comp_coaches c ON cca.coach_id = c.id LEFT JOIN users u ON cca.user_id = u.id");
if ($result) {
    if (mysqli_num_rows($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Coach ID</th><th>User ID</th><th>Status</th><th>Assigned Date</th><th>Coach Name</th><th>Athlete Name</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['coach_id'] . "</td>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "<td>" . $row['assigned_date'] . "</td>";
            echo "<td>" . $row['coach_name'] . "</td>";
            echo "<td>" . ($row['first_name'] ? $row['first_name'] . ' ' . $row['last_name'] : 'Unknown') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No coach-athlete relationships found</p>";
    }
} else {
    echo "<p style='color: red;'>Error querying comp_coach_athletes: " . mysqli_error($link) . "</p>";
}

echo "<hr>";

// Check users table for potential athletes
echo "<h3>Users (Potential Athletes):</h3>";
$result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role, academy_id FROM users WHERE role IN ('competitor', 'member') LIMIT 20");
if ($result) {
    if (mysqli_num_rows($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Academy ID</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['username'] . "</td>";
            echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['academy_id'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No users found</p>";
    }
} else {
    echo "<p style='color: red;'>Error querying users: " . mysqli_error($link) . "</p>";
}

echo "<hr>";

// Check academies table
echo "<h3>Academies:</h3>";
$result = mysqli_query($link, "SELECT id, name, location FROM academies LIMIT 10");
if ($result) {
    if (mysqli_num_rows($result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Location</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['location'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No academies found</p>";
    }
} else {
    echo "<p style='color: red;'>Error querying academies: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
?>
