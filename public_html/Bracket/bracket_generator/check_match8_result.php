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

echo "<h1>Check Match 8 Result Status</h1>";

// Check if there's already a result for match ID 11394
$query = "SELECT * FROM competition_results WHERE competition_id = 3 AND round = 2";
$result = mysqli_query($link, $query);

echo "<h2>Existing Results for Competition 3, Round 2:</h2>";
if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Competitor1 ID</th><th>Competitor2 ID</th><th>Winner ID</th><th>Result Type</th><th>Created</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['competitor1_id'] . "</td>";
        echo "<td>" . $row['competitor2_id'] . "</td>";
        echo "<td>" . $row['winner_id'] . "</td>";
        echo "<td>" . $row['result_type'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No results found for Round 2.</p>";
}

// Check the match schedule for match 8
echo "<h2>Match 8 Schedule Details:</h2>";
$query = "SELECT * FROM competition_match_schedule WHERE match_number = 8";
$result = mysqli_query($link, $query);

if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<p><strong>Match ID:</strong> " . $row['id'] . "</p>";
    echo "<p><strong>Competitor1 ID:</strong> " . $row['competitor1_id'] . "</p>";
    echo "<p><strong>Competitor2 ID:</strong> " . ($row['competitor2_id'] ?: 'NULL') . "</p>";
    echo "<p><strong>Competitor1 Name:</strong> " . $row['competitor1_name'] . "</p>";
    echo "<p><strong>Competitor2 Name:</strong> " . $row['competitor2_name'] . "</p>";
    echo "<p><strong>Bracket Type:</strong> " . $row['bracket_type'] . "</p>";
}

mysqli_close($link);
?>
