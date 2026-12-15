<?php
// Check what competitor IDs exist
$db_paths = ['../db_config.php', '../../db_config.php', '../../../db_config.php'];
$db_config_found = false;

foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_config_found = true;
        break;
    }
}

if (!$db_config_found) {
    die('Could not find db_config.php');
}

echo "<h1>Check Competitor IDs</h1>";

// Check competition entries for competition 3
$query = "SELECT id, user_id, age_division, weight_class, gender, belt_level FROM competition_entries WHERE competition_id = 3 ORDER BY id LIMIT 10";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>Competition Entries for Competition 3:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Age Division</th><th>Weight Class</th><th>Gender</th><th>Belt Level</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['age_division'] . "</td>";
        echo "<td>" . $row['weight_class'] . "</td>";
        echo "<td>" . $row['gender'] . "</td>";
        echo "<td>" . $row['belt_level'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No competition entries found for competition 3.</p>";
}

// Check total count
$count_query = "SELECT COUNT(*) as count FROM competition_entries WHERE competition_id = 3";
$count_result = mysqli_query($link, $count_query);
$count_row = mysqli_fetch_assoc($count_result);
echo "<p>Total entries: " . $count_row['count'] . "</p>";

echo "<br>✅ Check completed!";
?>
