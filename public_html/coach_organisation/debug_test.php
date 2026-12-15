<?php
session_start();
require_once '../db_config.php';

echo "<h1>Debug Test</h1>";

// Test database connection
if ($link) {
    echo "<p>Database connection: SUCCESS</p>";
} else {
    echo "<p>Database connection: FAILED</p>";
    exit;
}

// Check if we have a competition ID
$competition_id = $_GET['competition_id'] ?? null;
if (!$competition_id) {
    echo "<p>No competition ID provided. Add ?competition_id=X to URL</p>";
    exit;
}

echo "<p>Testing competition ID: $competition_id</p>";

// Check competition details
$stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $competition = $result->fetch_assoc();
    echo "<p>Competition: " . $competition['name'] . " - Start time: " . ($competition['start_time'] ?? 'NULL') . "</p>";
} else {
    echo "<p>Competition not found</p>";
    exit;
}

// Check match schedule
$stmt = $link->prepare("SELECT * FROM competition_match_schedule WHERE competition_id = ? ORDER BY start_time_minutes ASC");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<h2>Match Schedule Data</h2>";
echo "<table border='1'>";
echo "<tr><th>Division</th><th>Round</th><th>Match</th><th>Duration</th><th>Start Time</th><th>Notes</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['division_key']) . "</td>";
    echo "<td>" . $row['round_number'] . "</td>";
    echo "<td>" . $row['match_number'] . "</td>";
    echo "<td>" . $row['duration_minutes'] . "</td>";
    echo "<td>" . $row['start_time_minutes'] . "</td>";
    echo "<td>" . htmlspecialchars($row['notes'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check competitor details
$stmt = $link->prepare("
    SELECT 
        ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class,
        u.first_name, u.last_name, u.profile_picture_url,
        a.id as academy_id, a.name as academy_name, a.logo_url
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    LEFT JOIN academies a ON ce.academy_id = a.id
    WHERE ce.competition_id = ?
");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<h2>Competitor Details</h2>";
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Name</th><th>Age Division</th><th>Profile Pic</th><th>Academy</th><th>Logo</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['profile_picture_url'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($row['academy_name'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($row['logo_url'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test the getMatchDuration function
echo "<h2>Duration Test</h2>";
function getMatchDuration($age_division) {
    switch ($age_division) {
        case 'Kid 1':
        case 'KID 1':
        case 'kid 1':
            return 2;
        case 'Kid 2':
        case 'KID 2':
        case 'kid 2':
            return 2;
        case 'Kid 3':
        case 'KID 3':
        case 'kid 3':
            return 3;
        case 'Kid 4':
        case 'KID 4':
        case 'kid 4':
            return 4;
        case 'Kid 5':
        case 'KID 5':
        case 'kid 5':
            return 4;
        case 'Kid 6':
        case 'KID 6':
        case 'kid 6':
            return 4;
        default:
            return 5;
    }
}

$test_divisions = ['KID 2', 'KID 3', 'KID 4', 'Adult'];
foreach ($test_divisions as $div) {
    echo "<p>$div: " . getMatchDuration($div) . " minutes</p>";
}
?>
