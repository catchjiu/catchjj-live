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

echo "<h1>Test Insert Result for Match 8</h1>";

// Try to insert a result for Match 8 with the same data that would be sent
$competition_id = 3;
$competitor1_id = 35;
$competitor2_id = null; // BYE match
$winner_id = 35;
$match_type = 'kids_elimination';
$round = 2;
$result_type = 'submission';
$notes = 'Test insertion';

$insert_query = "
    INSERT INTO competition_results 
    (competition_id, competitor1_id, competitor2_id, winner_id, match_type, round, result_type, notes, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

$insert_stmt = mysqli_prepare($link, $insert_query);

if ($insert_stmt) {
    mysqli_stmt_bind_param($insert_stmt, 'iiiisiss', 
        $competition_id, 
        $competitor1_id, 
        $competitor2_id, 
        $winner_id, 
        $match_type, 
        $round, 
        $result_type, 
        $notes
    );
    
    if (mysqli_stmt_execute($insert_stmt)) {
        echo "<p>✅ Successfully inserted result for Match 8</p>";
        echo "<p>Result ID: " . mysqli_insert_id($link) . "</p>";
    } else {
        echo "<p>❌ Failed to insert result: " . mysqli_error($link) . "</p>";
        echo "<p>MySQL Error Code: " . mysqli_errno($link) . "</p>";
    }
    
    mysqli_stmt_close($insert_stmt);
} else {
    echo "<p>❌ Failed to prepare statement: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
?>
