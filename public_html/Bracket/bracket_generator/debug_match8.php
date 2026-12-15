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

echo "<h1>Debug Match 8</h1>";

// Get Match 8 details
$query = "SELECT * FROM competition_match_schedule WHERE match_number = 8";
$result = mysqli_query($link, $query);

if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<h2>Match 8 Details:</h2>";
    echo "<pre>";
    print_r($row);
    echo "</pre>";
    
    // Check if there are any existing results for this match
    $results_query = "SELECT * FROM competition_results WHERE competition_id = ? AND round = ?";
    $stmt = mysqli_prepare($link, $results_query);
    mysqli_stmt_bind_param($stmt, 'ii', $row['competition_id'], $row['round_number']);
    mysqli_stmt_execute($stmt);
    $results = mysqli_stmt_get_result($stmt);
    
    echo "<h2>Existing Results for Match 8:</h2>";
    if ($results && $result_row = mysqli_fetch_assoc($results)) {
        echo "<pre>";
        print_r($result_row);
        echo "</pre>";
    } else {
        echo "<p>No existing results found.</p>";
    }
    mysqli_stmt_close($stmt);
    
} else {
    echo "<p>Match 8 not found or error: " . mysqli_error($link) . "</p>";
}

// Check the result_type ENUM again
echo "<h2>Result Type ENUM Values:</h2>";
$enum_query = "SHOW COLUMNS FROM competition_results LIKE 'result_type'";
$enum_result = mysqli_query($link, $enum_query);
if ($enum_result) {
    $enum_row = mysqli_fetch_assoc($enum_result);
    echo "<p><strong>Type:</strong> " . $enum_row['Type'] . "</p>";
}

mysqli_close($link);
?>
