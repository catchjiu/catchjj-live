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

echo "<h1>Check for Duplicate Results</h1>";

// Check for duplicate results in competition_results
$query = "SELECT competition_id, round, COUNT(*) as count FROM competition_results GROUP BY competition_id, round HAVING COUNT(*) > 1";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>Duplicate Results Found:</h2>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<p>Competition ID: {$row['competition_id']}, Round: {$row['round']}, Count: {$row['count']}</p>";
    }
} else {
    echo "<p>No duplicate results found.</p>";
}

// Check all results for round 2
echo "<h2>All Results for Round 2:</h2>";
$query = "SELECT * FROM competition_results WHERE round = 2 ORDER BY id";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Competition ID</th><th>Competitor1 ID</th><th>Competitor2 ID</th><th>Winner ID</th><th>Round</th><th>Result Type</th><th>Created</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['competition_id'] . "</td>";
        echo "<td>" . $row['competitor1_id'] . "</td>";
        echo "<td>" . $row['competitor2_id'] . "</td>";
        echo "<td>" . $row['winner_id'] . "</td>";
        echo "<td>" . $row['round'] . "</td>";
        echo "<td>" . $row['result_type'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

mysqli_close($link);
?>
