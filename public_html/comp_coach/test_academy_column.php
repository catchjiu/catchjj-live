<?php
require_once '../db_config.php';

echo "<h2>Testing Academy Column in Competition Entries</h2>";

// Check if the academy_id column exists
$result = $link->query("SHOW COLUMNS FROM competition_entries LIKE 'academy_id'");
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>✓ academy_id column exists in competition_entries table</p>";
} else {
    echo "<p style='color: red;'>✗ academy_id column does not exist. Run the SQL script first!</p>";
    echo "<p>Run: <code>source comp_coach/add_academy_to_competition_entries.sql</code></p>";
    exit;
}

// Test the updated function
echo "<h3>Testing Updated Function</h3>";
require_once 'coach_auth.php';

// Test with coach ID 4
$coach_id = 4;
echo "<p>Testing with Coach ID: $coach_id</p>";

$athletes = getAcademyAthletesFromCompetitions($coach_id);
echo "<p><strong>Athletes found:</strong> " . count($athletes) . "</p>";

if (count($athletes) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Comp Count</th><th>Competitions</th></tr>";
    foreach ($athletes as $athlete) {
        echo "<tr>";
        echo "<td>" . $athlete['id'] . "</td>";
        echo "<td>" . $athlete['first_name'] . " " . $athlete['last_name'] . "</td>";
        echo "<td>" . $athlete['email'] . "</td>";
        echo "<td>" . $athlete['role'] . "</td>";
        echo "<td>" . $athlete['competition_count'] . "</td>";
        echo "<td>" . $athlete['competitions'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>No athletes found. This could mean:</p>";
    echo "<ul>";
    echo "<li>No users from this academy have registered for competitions yet</li>";
    echo "<li>The academy_id column hasn't been populated</li>";
    echo "<li>There are no competition entries</li>";
    echo "</ul>";
}

// Check competition entries by academy
echo "<h3>Competition Entries by Academy</h3>";
$stmt = $link->prepare("
    SELECT 
        ce.id,
        ce.user_id,
        ce.academy_id,
        u.first_name,
        u.last_name,
        a.name as academy_name,
        c.name as competition_name
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    JOIN academies a ON ce.academy_id = a.id
    JOIN competitions c ON ce.competition_id = c.id
    WHERE ce.academy_id IS NOT NULL
    ORDER BY a.name, u.last_name
    LIMIT 20
");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p><strong>Total competition entries with academy:</strong> " . $result->num_rows . "</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Entry ID</th><th>User</th><th>Academy</th><th>Competition</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['academy_name'] . "</td>";
        echo "<td>" . $row['competition_name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No competition entries found with academy_id!</p>";
}

echo "<h3>Next Steps:</h3>";
echo "<p>1. If the academy_id column doesn't exist, run the SQL script</p>";
echo "<p>2. If no athletes are found, check if users have registered for competitions</p>";
echo "<p>3. The updated function should now work much faster and more reliably</p>";
?>
