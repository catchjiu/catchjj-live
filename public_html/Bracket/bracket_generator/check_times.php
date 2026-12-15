<?php
// Check actual times in database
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

echo "<h1>Check Match Times</h1>";

// Check actual times in database
$query = "SELECT match_number, start_time_minutes, duration_minutes, estimated_end_time_minutes, round_label FROM competition_match_schedule WHERE competition_id = 3 ORDER BY match_number LIMIT 10";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>Match Times in Database:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Match #</th><th>Start Time (min)</th><th>Duration (min)</th><th>End Time (min)</th><th>Round Label</th><th>Start Time (HH:MM)</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        $start_hours = floor($row['start_time_minutes'] / 60);
        $start_mins = $row['start_time_minutes'] % 60;
        $start_time_formatted = sprintf('%d:%02d', $start_hours, $start_mins);
        
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['start_time_minutes'] . "</td>";
        echo "<td>" . $row['duration_minutes'] . "</td>";
        echo "<td>" . $row['estimated_end_time_minutes'] . "</td>";
        echo "<td>" . $row['round_label'] . "</td>";
        echo "<td>" . $start_time_formatted . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p>No matches found in database.</p>";
}

echo "<br>✅ Check completed!";
?>