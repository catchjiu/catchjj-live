<?php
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

echo "<h1>Check Competitor ID 35</h1>";

// Check if competitor ID 35 exists in competition_entries
$query = "SELECT * FROM competition_entries WHERE id = 35";
$result = mysqli_query($link, $query);

if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<h2>Competitor 35 Found:</h2>";
    echo "<pre>";
    print_r($row);
    echo "</pre>";
} else {
    echo "<p>❌ Competitor ID 35 NOT found in competition_entries table.</p>";
    echo "<p>Error: " . mysqli_error($link) . "</p>";
}

// Check what competitors exist for this competition
echo "<h2>All Competitors for Competition 3:</h2>";
$query = "SELECT id, user_id, age_division, weight_class, gender, belt_level FROM competition_entries WHERE competition_id = 3 ORDER BY id";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Age Division</th><th>Weight Class</th><th>Gender</th><th>Belt Level</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        $highlight = $row['id'] == 35 ? 'style="background-color: #ffcccc;"' : '';
        echo "<tr $highlight>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['age_division'] . "</td>";
        echo "<td>" . $row['weight_class'] . "</td>";
        echo "<td>" . $row['gender'] . "</td>";
        echo "<td>" . $row['belt_level'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

mysqli_close($link);
?>
