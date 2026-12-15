<?php
require_once '../db_config.php';

echo "<h2>Check Why Athletes Aren't Showing in Dashboard</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Check all users in Academy ID 2</h3>";

$result = mysqli_query($link, "SELECT id, username, first_name, last_name, role, status FROM users WHERE academy_id = $academy_id ORDER BY id");
if ($result) {
    $user_count = mysqli_num_rows($result);
    echo "<p>Found $user_count users in Academy ID 2:</p>";
    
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
} else {
    echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 2: Check dashboard criteria</h3>";

// The dashboard looks for: role = 'competitor' OR role = 'member' AND status = 'active'
echo "<p><strong>Dashboard criteria:</strong></p>";
echo "<ul>";
echo "<li>Role must be 'competitor' OR 'member'</li>";
echo "<li>Status must be 'active'</li>";
echo "</ul>";

echo "<h3>Step 3: Check users that meet dashboard criteria</h3>";

$sql = "SELECT id, username, first_name, last_name, role, status FROM users WHERE academy_id = ? AND (role = 'competitor' OR role = 'member') AND status = 'active'";

echo "<p><strong>SQL Query:</strong> " . htmlspecialchars($sql) . "</p>";

$stmt = $link->prepare($sql);
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

$athlete_count = mysqli_num_rows($result);
echo "<p><strong>Dashboard query results:</strong> $athlete_count athletes found</p>";

if ($athlete_count > 0) {
    echo "<p style='color: green;'>✓ Athletes found that should show in dashboard:</p>";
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
} else {
    echo "<p style='color: orange;'>⚠ No athletes found. Let's check why:</p>";
    
    // Check each criteria separately
    echo "<h4>Checking each criteria:</h4>";
    
    // Check role criteria
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id AND (role = 'competitor' OR role = 'member')");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Users with correct role (competitor OR member): " . $row['count'] . "</p>";
    }
    
    // Check status criteria
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id AND status = 'active'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Users with active status: " . $row['count'] . "</p>";
    }
    
    // Check both criteria
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id AND (role = 'competitor' OR role = 'member') AND status = 'active'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Users meeting BOTH criteria: " . $row['count'] . "</p>";
    }
}

echo "<h3>Step 4: Check competition entries</h3>";

$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = $academy_id");
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>Competition entries for Academy ID 2: " . $row['count'] . "</p>";
    
    if ($row['count'] > 0) {
        echo "<p>Let's see the competition entries:</p>";
        $entries = mysqli_query($link, "SELECT ce.id, ce.user_id, ce.competition_id, ce.registration_status, u.first_name, u.last_name FROM competition_entries ce INNER JOIN users u ON ce.user_id = u.id WHERE ce.academy_id = $academy_id");
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Entry ID</th><th>User ID</th><th>User Name</th><th>Competition ID</th><th>Status</th></tr>";
        
        while ($entry = mysqli_fetch_assoc($entries)) {
            echo "<tr>";
            echo "<td>" . $entry['id'] . "</td>";
            echo "<td>" . $entry['user_id'] . "</td>";
            echo "<td>" . $entry['first_name'] . " " . $entry['last_name'] . "</td>";
            echo "<td>" . $entry['competition_id'] . "</td>";
            echo "<td>" . $entry['registration_status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

echo "<hr>";
echo "<p><strong>Diagnosis complete!</strong></p>";

if ($athlete_count > 0) {
    echo "<p style='color: green;'>✓ Your coach dashboard should work! Found $athlete_count athletes.</p>";
    echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";
} else {
    echo "<p style='color: orange;'>⚠ No athletes found. Check the criteria above.</p>";
}

mysqli_close($link);
?>
