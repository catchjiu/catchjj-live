<?php
require_once '../db_config.php';

echo "<h2>Verify Academy Data - Academy ID 2</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

// Get academy details
$stmt = $link->prepare("SELECT id, name FROM academies WHERE id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$academy = $result->fetch_assoc();

echo "<h3>Academy: " . $academy['name'] . " (ID: $academy_id)</h3>";

// Count users in this academy
$stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$user_count = $result->fetch_assoc()['count'];

echo "<p><strong>Total users in academy:</strong> $user_count</p>";

if ($user_count > 0) {
    // Show all users in this academy
    $stmt = $link->prepare("SELECT id, username, first_name, last_name, email, role, status FROM users WHERE academy_id = ? ORDER BY first_name, last_name");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h4>Users in Academy ID 2:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Count competition entries for this academy
$stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$entry_count = $result->fetch_assoc()['count'];

echo "<p><strong>Competition entries for academy:</strong> $entry_count</p>";

if ($entry_count > 0) {
    // Show competition entries
    $stmt = $link->prepare("
        SELECT ce.id, ce.user_id, ce.competition_id, ce.registration_status,
               u.first_name, u.last_name, c.name as competition_name
        FROM competition_entries ce
        INNER JOIN users u ON ce.user_id = u.id
        INNER JOIN competitions c ON ce.competition_id = c.id
        WHERE ce.academy_id = ?
        ORDER BY c.date DESC
    ");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h4>Competition Entries:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Entry ID</th><th>User ID</th><th>User Name</th><th>Competition</th><th>Status</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['competition_name'] . "</td>";
        echo "<td>" . $row['registration_status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the dashboard query
echo "<h3>Testing Dashboard Query</h3>";

$sql = "
    SELECT DISTINCT 
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.role,
        COUNT(ce.competition_id) as competition_count
    FROM users u
    LEFT JOIN competition_entries ce ON u.id = ce.user_id
    LEFT JOIN competitions c ON ce.competition_id = c.id
    WHERE u.academy_id = ? 
      AND (u.role = 'competitor' OR u.role = 'member')
      AND u.status = 'active'
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
";

echo "<p><strong>SQL Query:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$stmt = $link->prepare($sql);
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

$athlete_count = mysqli_num_rows($result);
echo "<p><strong>Dashboard Query Results:</strong> $athlete_count athletes found</p>";

if ($athlete_count > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Competition Count</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['competition_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";
echo "<p><strong>Verification complete!</strong></p>";

if ($athlete_count > 0) {
    echo "<p style='color: green;'>✓ Your coach dashboard should now show $athlete_count athletes!</p>";
} else {
    echo "<p style='color: orange;'>⚠ No athletes found - check if users have correct role and status</p>";
}

mysqli_close($link);
echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";
?>
