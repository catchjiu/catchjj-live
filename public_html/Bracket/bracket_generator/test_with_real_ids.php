<?php
// Test with real competitor IDs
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

echo "<h1>Test with Real Competitor IDs</h1>";

// Test direct insert with real competitor IDs
$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_male_White';
$round_number = 1;
$match_number = 1;
$round_label = 'Match 1';
$competitor1_id = 26; // Real competitor ID from the database
$competitor2_id = null; // Will be filled by winner of previous match
$competitor1_name = 'Test Competitor 1';
$competitor2_name = 'Winner of Match 1';
$start_time_minutes = 660;
$duration_minutes = 2;
$estimated_end_time_minutes = 662;
$bracket_type = 'kids_elimination';

$query = "
    INSERT INTO competition_match_schedule 
    (competition_id, division_key, round_number, match_number, round_label,
     competitor1_id, competitor2_id, competitor1_name, competitor2_name,
     start_time_minutes, duration_minutes, estimated_end_time_minutes, bracket_type, created_at)
    VALUES ($competition_id, '$division_key', $round_number, $match_number, '$round_label',
     " . ($competitor1_id ? $competitor1_id : 'NULL') . ", " . ($competitor2_id ? $competitor2_id : 'NULL') . ", '$competitor1_name', '$competitor2_name',
     $start_time_minutes, $duration_minutes, $estimated_end_time_minutes, '$bracket_type', NOW())
";

echo "Query: " . htmlspecialchars($query) . "<br>";

if (mysqli_query($link, $query)) {
    echo "✅ Insert with real competitor ID succeeded!<br>";
} else {
    echo "❌ Insert failed: " . mysqli_error($link) . "<br>";
}

echo "<br>✅ Test completed!";
?>
