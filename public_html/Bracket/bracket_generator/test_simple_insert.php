<?php
// Test simple insert to isolate the issue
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

echo "<h1>Test Simple Insert</h1>";

// Test the exact same query and parameters
$query = "
    INSERT INTO competition_match_schedule 
    (competition_id, division_key, round_number, match_number, round_label,
     competitor1_id, competitor2_id, competitor1_name, competitor2_name,
     start_time_minutes, duration_minutes, estimated_end_time_minutes, bracket_type, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

$stmt = mysqli_prepare($link, $query);

if (!$stmt) {
    echo "Error preparing statement: " . mysqli_error($link) . "<br>";
    exit;
}

// Test parameters
$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_male_White';
$round_number = 1;
$match_number = 1;
$round_label = 'Match 1';
$competitor1_id = 1;
$competitor2_id = 2;
$competitor1_name = 'Test Competitor 1';
$competitor2_name = 'Test Competitor 2';
$start_time_minutes = 660;
$duration_minutes = 2;
$estimated_end_time_minutes = 662;
$bracket_type = 'kids_elimination';

echo "Testing with parameters:<br>";
echo "competition_id: $competition_id (type: " . gettype($competition_id) . ")<br>";
echo "division_key: $division_key (type: " . gettype($division_key) . ")<br>";
echo "round_number: $round_number (type: " . gettype($round_number) . ")<br>";
echo "match_number: $match_number (type: " . gettype($match_number) . ")<br>";
echo "round_label: $round_label (type: " . gettype($round_label) . ")<br>";
echo "competitor1_id: $competitor1_id (type: " . gettype($competitor1_id) . ")<br>";
echo "competitor2_id: $competitor2_id (type: " . gettype($competitor2_id) . ")<br>";
echo "competitor1_name: $competitor1_name (type: " . gettype($competitor1_name) . ")<br>";
echo "competitor2_name: $competitor2_name (type: " . gettype($competitor2_name) . ")<br>";
echo "start_time_minutes: $start_time_minutes (type: " . gettype($start_time_minutes) . ")<br>";
echo "duration_minutes: $duration_minutes (type: " . gettype($duration_minutes) . ")<br>";
echo "estimated_end_time_minutes: $estimated_end_time_minutes (type: " . gettype($estimated_end_time_minutes) . ")<br>";
echo "bracket_type: $bracket_type (type: " . gettype($bracket_type) . ")<br>";

echo "<br>Type string: isiiisssiiis (13 characters)<br>";
echo "Parameter count: 13<br>";

try {
    mysqli_stmt_bind_param($stmt, 'isiiisssiiis',
        $competition_id,
        $division_key,
        $round_number,
        $match_number,
        $round_label,
        $competitor1_id,
        $competitor2_id,
        $competitor1_name,
        $competitor2_name,
        $start_time_minutes,
        $duration_minutes,
        $estimated_end_time_minutes,
        $bracket_type
    );
    
    echo "✅ mysqli_stmt_bind_param succeeded!<br>";
    
    if (mysqli_stmt_execute($stmt)) {
        echo "✅ mysqli_stmt_execute succeeded!<br>";
    } else {
        echo "❌ mysqli_stmt_execute failed: " . mysqli_stmt_error($stmt) . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

mysqli_stmt_close($stmt);

echo "<br>✅ Test completed!";
?>
