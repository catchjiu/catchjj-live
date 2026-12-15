<?php
require_once '../db_config.php';

echo "<h2>Simple Academy Verification - Step by Step</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Academy Details</h3>";
$stmt = $link->prepare("SELECT id, name FROM academies WHERE id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$academy = $result->fetch_assoc();

echo "<p>✓ Academy: " . $academy['name'] . " (ID: $academy_id)</p>";

echo "<h3>Step 2: User Count</h3>";
$stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$user_count = $result->fetch_assoc()['count'];

echo "<p>✓ Total users in academy: $user_count</p>";

echo "<h3>Step 3: List Users (Simple Query)</h3>";
$stmt = $link->prepare("SELECT id, username, first_name, last_name FROM users WHERE academy_id = ? LIMIT 5");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>✓ Users found:</p>";
echo "<ul>";
while ($row = $result->fetch_assoc()) {
    echo "<li>ID: " . $row['id'] . " - " . $row['first_name'] . " " . $row['last_name'] . " (" . $row['username'] . ")</li>";
}
echo "</ul>";

echo "<h3>Step 4: Competition Entries Count</h3>";
$stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$entry_count = $result->fetch_assoc()['count'];

echo "<p>✓ Competition entries for academy: $entry_count</p>";

echo "<h3>Step 5: Test Dashboard Query (Simplified)</h3>";

// Simplified version of the dashboard query
$sql = "SELECT id, first_name, last_name, role, status FROM users WHERE academy_id = ? AND (role = 'competitor' OR role = 'member') AND status = 'active'";

echo "<p><strong>SQL:</strong> " . htmlspecialchars($sql) . "</p>";

$stmt = $link->prepare($sql);
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

$athlete_count = mysqli_num_rows($result);
echo "<p>✓ Dashboard query results: $athlete_count athletes found</p>";

if ($athlete_count > 0) {
    echo "<p><strong>Athletes found:</strong></p>";
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . $row['first_name'] . " " . $row['last_name'] . " (Role: " . $row['role'] . ", Status: " . $row['status'] . ")</li>";
    }
    echo "</ul>";
    
    echo "<p style='color: green; font-weight: bold;'>🎉 SUCCESS! Your coach dashboard should now work!</p>";
} else {
    echo "<p style='color: orange;'>⚠ No athletes found. Possible issues:</p>";
    echo "<ul>";
    echo "<li>Users don't have role = 'competitor' or 'member'</li>";
    echo "<li>Users don't have status = 'active'</li>";
    echo "<li>Users are in different academies</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<p><a href='coach_dashboard.php'>Test Coach Dashboard Now</a></p>";

mysqli_close($link);
?>
