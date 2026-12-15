<?php
// Simple test to verify the fixes work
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

echo "<h1>Simple Test - Checking Current Data</h1>";

// Check what's currently in the database
$query = "SELECT match_number, division_key, start_time_minutes, duration_minutes, competitor1_name, competitor2_name FROM competition_match_schedule WHERE competition_id = 3 ORDER BY match_number";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>Current matches in database:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Match #</th><th>Division Key</th><th>Start Time</th><th>Duration</th><th>Competitor 1</th><th>Competitor 2</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $start_hour = floor($row['start_time_minutes'] / 60);
        $start_minute = $row['start_time_minutes'] % 60;
        $start_time_formatted = sprintf("%02d:%02d", $start_hour, $start_minute);
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['division_key'] . "</td>";
        echo "<td>" . $start_time_formatted . "</td>";
        echo "<td>" . $row['duration_minutes'] . " min</td>";
        echo "<td>" . $row['competitor1_name'] . "</td>";
        echo "<td>" . $row['competitor2_name'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No matches found in database.</p>";
}

echo "<br>✅ Test completed!";
?>
