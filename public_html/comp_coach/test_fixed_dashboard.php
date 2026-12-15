<?php
require_once 'coach_auth.php';

echo "<h2>Test Fixed Dashboard Functions</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Test the fixed getAcademyAthletesFromCompetitions function</h3>";

// Test the exact query that was failing
$sql = "
    SELECT DISTINCT 
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.role,
        u.account_status,
        COUNT(ce.competition_id) as competition_count,
        GROUP_CONCAT(DISTINCT c.name ORDER BY c.date DESC SEPARATOR ', ') as competitions
    FROM users u
    INNER JOIN competition_entries ce ON u.id = ce.user_id
    INNER JOIN competitions c ON ce.competition_id = c.id
    WHERE ce.academy_id = ? AND (u.role = 'competitor' OR u.role = 'member') AND u.account_status = 'active'
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
";

echo "<p><strong>Fixed Query:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$stmt = $link->prepare($sql);
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

$athlete_count = mysqli_num_rows($result);
echo "<p><strong>Query Results:</strong> $athlete_count athletes found</p>";

if ($athlete_count > 0) {
    echo "<p style='color: green;'>🎉 SUCCESS! The fixed query works!</p>";
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Competition Count</th><th>Competitions</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['account_status'] . "</td>";
        echo "<td>" . $row['competition_count'] . "</td>";
        echo "<td>" . $row['competitions'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠ No athletes found. Let's check why:</p>";
    
    // Check each part of the criteria
    echo "<h4>Checking criteria:</h4>";
    
    // Check users in academy with correct role
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id AND (role = 'competitor' OR role = 'member')");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Users with correct role (competitor OR member): " . $row['count'] . "</p>";
    }
    
    // Check users with active status
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = $academy_id AND account_status = 'active'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Users with active status: " . $row['count'] . "</p>";
    }
    
    // Check competition entries
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = $academy_id");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>Competition entries for academy: " . $row['count'] . "</p>";
    }
}

echo "<hr>";
echo "<p><strong>Test complete!</strong></p>";

if ($athlete_count > 0) {
    echo "<p style='color: green; font-weight: bold;'>🎉 Your coach dashboard should now work!</p>";
    echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard</a></p>";
} else {
    echo "<p style='color: orange;'>⚠ Still no athletes found. Check the criteria above.</p>";
}

mysqli_close($link);
?>
