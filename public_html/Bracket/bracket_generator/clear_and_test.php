<?php
// Clear database and test fresh generation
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

echo "<h1>Clear and Test Fresh Generation</h1>";

// Clear existing matches
echo "<h2>Clearing existing matches...</h2>";
$clear_query = "DELETE FROM competition_match_schedule WHERE competition_id = 3";
if (mysqli_query($link, $clear_query)) {
    echo "✅ Cleared existing matches<br>";
} else {
    echo "❌ Error clearing matches: " . mysqli_error($link) . "<br>";
}

// Define the getMatchDuration function
function getMatchDuration($age_division) {
    // Handle both formats: "KID 2" and "KID_2"
    if (strpos($age_division, 'KID 1') === 0 || strpos($age_division, 'KID 2') === 0 || 
        strpos($age_division, 'KID_1') === 0 || strpos($age_division, 'KID_2') === 0) {
        return 2; // 2 minutes
    } elseif (strpos($age_division, 'KID 3') === 0 || strpos($age_division, 'KID_3') === 0) {
        return 3; // 3 minutes
    } elseif (strpos($age_division, 'KID 4') === 0 || strpos($age_division, 'KID 5') === 0 ||
              strpos($age_division, 'KID_4') === 0 || strpos($age_division, 'KID_5') === 0) {
        return 4; // 4 minutes
    } else {
        return 5; // 5 minutes for adults and masters
    }
}

// Test the getMatchDuration function
echo "<h2>Testing getMatchDuration function:</h2>";
$test_divisions = ['KID 2', 'KID 3', 'KID 4', 'KID 5', 'ADULT 18'];

foreach ($test_divisions as $division) {
    $duration = getMatchDuration($division);
    echo "Division: $division → Duration: $duration minutes<br>";
}

// Test with actual generation
echo "<h2>Testing fresh generation...</h2>";
// Don't include index.php as it will redeclare functions

// Simulate the AJAX call
$_POST['action'] = 'generate_all_brackets';
$_POST['competition_id'] = '3';
$_POST['divisions'] = json_encode([
    ['age_division' => 'KID 2', 'weight_class' => 'FEATHER (~27.2kg)', 'gender' => 'male', 'belt_level' => 'White'],
    ['age_division' => 'KID 3', 'weight_class' => 'FEATHER (~31.8kg)', 'gender' => 'male', 'belt_level' => 'White']
]);

try {
    $result = generateAllBrackets($_POST['competition_id'], json_decode($_POST['divisions'], true));
    echo "<p style='color: green;'>✅ Generation successful!</p>";
    echo "<pre>" . print_r($result, true) . "</pre>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// Check the results
echo "<h2>Checking generated matches:</h2>";
$check_query = "SELECT match_number, division_key, start_time_minutes, duration_minutes FROM competition_match_schedule WHERE competition_id = 3 ORDER BY match_number LIMIT 5";
$result = mysqli_query($link, $check_query);

echo "<table border='1'>";
echo "<tr><th>Match #</th><th>Division</th><th>Start Time</th><th>Duration</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $start_hour = floor($row['start_time_minutes'] / 60);
    $start_minute = $row['start_time_minutes'] % 60;
    $start_time_formatted = sprintf("%02d:%02d", $start_hour, $start_minute);
    
    echo "<tr>";
    echo "<td>" . $row['match_number'] . "</td>";
    echo "<td>" . $row['division_key'] . "</td>";
    echo "<td>" . $start_time_formatted . "</td>";
    echo "<td>" . $row['duration_minutes'] . " min</td>";
    echo "</tr>";
}

echo "</table>";
?>
