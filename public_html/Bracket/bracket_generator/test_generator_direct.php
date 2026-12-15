<?php
// Test the bracket generator directly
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

echo "<h1>Testing Bracket Generator Directly</h1>";

// Include the bracket generator functions
require_once 'index.php';

// Test with competition ID 3
$competition_id = 3;

echo "<h2>1. Testing getAvailableDivisions:</h2>";
$divisions = getAvailableDivisions($competition_id);
echo "Found " . count($divisions) . " divisions:<br>";
foreach ($divisions as $division) {
    echo "- " . $division['display_name'] . " (" . $division['competitor_count'] . " competitors)<br>";
}

echo "<h2>2. Testing generateAllBrackets:</h2>";
try {
    $result = generateAllBrackets($competition_id, $divisions);
    echo "Result: " . json_encode($result) . "<br>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
}

echo "<h2>3. Checking generated matches:</h2>";
$check_query = "SELECT match_number, division_key, start_time_minutes, duration_minutes, competitor1_name, competitor2_name FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number";
$stmt = mysqli_prepare($link, $check_query);
mysqli_stmt_bind_param($stmt, 'i', $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result && mysqli_num_rows($result) > 0) {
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
