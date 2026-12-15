<?php
// Test match completion to see what's causing the error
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

echo "<h1>Test Match Completion</h1>";

// Test data
$competition_id = 3;
$competitor1_id = 56;
$competitor2_id = 26;
$winner_id = 56;
$match_type = 'kids_elimination';
$round = 1;
$result_type = 'submission';
$notes = 'Test match completion';

echo "Testing with data:<br>";
echo "competition_id: $competition_id<br>";
echo "competitor1_id: $competitor1_id<br>";
echo "competitor2_id: $competitor2_id<br>";
echo "winner_id: $winner_id<br>";
echo "match_type: $match_type<br>";
echo "round: $round<br>";
echo "result_type: $result_type<br>";
echo "notes: $notes<br>";

// Test the insert
$insert_query = "
    INSERT INTO competition_results 
    (competition_id, competitor1_id, competitor2_id, winner_id, match_type, round, result_type, notes, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
";

$insert_stmt = mysqli_prepare($link, $insert_query);

if (!$insert_stmt) {
    echo "<br>❌ Error preparing statement: " . mysqli_error($link) . "<br>";
    exit;
}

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
    echo "<br>✅ Insert successful!<br>";
    $result_id = mysqli_insert_id($link);
    echo "Result ID: $result_id<br>";
} else {
    echo "<br>❌ Insert failed: " . mysqli_stmt_error($insert_stmt) . "<br>";
}

mysqli_stmt_close($insert_stmt);

echo "<br>✅ Test completed!";
?>
