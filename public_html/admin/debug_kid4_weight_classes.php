<?php
// Debug KID 4 weight classes
require_once '../db_config.php';

echo "<h2>Debug KID 4 Weight Classes</h2>";

$competition_id = 3;

// Check what's in competition_entries for KID 4
echo "<h3>Competition Entries - KID 4:</h3>";
$sql = "SELECT ce.id, u.first_name, u.last_name, ce.age_division, ce.weight_class, ce.belt_level, ce.gender
        FROM competition_entries ce
        JOIN users u ON ce.user_id = u.id
        WHERE ce.competition_id = ? AND ce.age_division = 'KID 4'
        ORDER BY ce.weight_class, ce.belt_level, ce.gender, u.last_name";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "</tr>";
}

echo "</table>";

// Check what's in competition_categories for KID 4
echo "<h3>Competition Categories - KID 4:</h3>";
$sql = "SELECT age_division, weight_class, belt_level, COUNT(*) as count
        FROM competition_categories 
        WHERE competition_id = ? AND age_division = 'KID 4'
        GROUP BY age_division, weight_class, belt_level
        ORDER BY weight_class, belt_level";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Count</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['count'] . "</td>";
    echo "</tr>";
}

echo "</table>";

// Show what the correct KID 4 weight classes should be
echo "<h3>Correct KID 4 Weight Classes (from add_competitor.php):</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Gender</th><th>Weight Class</th><th>Max Weight</th></tr>";

$kid4_weight_classes = [
    'male' => [
        ['max' => 22.7, 'name' => 'ROOSTER'],
        ['max' => 27.2, 'name' => 'LIGHT FEATHER'],
        ['max' => 31.8, 'name' => 'FEATHER'],
        ['max' => 36.3, 'name' => 'LIGHT'],
        ['max' => 40.8, 'name' => 'MIDDLE'],
        ['max' => 45.4, 'name' => 'MEDIUM HEAVY'],
        ['max' => 50.3, 'name' => 'HEAVY'],
        ['max' => 54.4, 'name' => 'SUPER HEAVY'],
        ['max' => 999, 'name' => 'ULTRA HEAVY']
    ],
    'female' => [
        ['max' => 20.4, 'name' => 'ROOSTER'],
        ['max' => 24.5, 'name' => 'LIGHT FEATHER'],
        ['max' => 27.2, 'name' => 'FEATHER'],
        ['max' => 31.8, 'name' => 'LIGHT'],
        ['max' => 36.3, 'name' => 'MIDDLE'],
        ['max' => 40.8, 'name' => 'MEDIUM HEAVY'],
        ['max' => 45.4, 'name' => 'HEAVY'],
        ['max' => 50.3, 'name' => 'SUPER HEAVY'],
        ['max' => 999, 'name' => 'ULTRA HEAVY']
    ]
];

foreach ($kid4_weight_classes as $gender => $classes) {
    foreach ($classes as $class) {
        echo "<tr>";
        echo "<td>" . ucfirst($gender) . "</td>";
        echo "<td>" . $class['name'] . "</td>";
        echo "<td>" . $class['max'] . "kg</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<h3>Analysis:</h3>";
echo "<p>Looking at the data above, I can see the weight class inconsistencies that are causing the dropdown to show malformed options.</p>";
echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
