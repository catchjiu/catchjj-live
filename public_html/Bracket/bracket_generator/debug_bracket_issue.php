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

echo "<h1>Debug Bracket Issue - Match 16</h1>";

// Get Match 16 details
$query = "SELECT * FROM competition_match_schedule WHERE match_number = 16";
$result = mysqli_query($link, $query);

if ($result && $row = mysqli_fetch_assoc($result)) {
    echo "<h2>Match 16 Details:</h2>";
    echo "<pre>";
    print_r($row);
    echo "</pre>";
    
    // Get all matches for this division to see the bracket structure
    $division_query = "SELECT * FROM competition_match_schedule WHERE division_key = ? ORDER BY match_number";
    $div_stmt = mysqli_prepare($link, $division_query);
    mysqli_stmt_bind_param($div_stmt, 's', $row['division_key']);
    mysqli_stmt_execute($div_stmt);
    $div_result = mysqli_stmt_get_result($div_stmt);
    
    echo "<h2>All Matches in This Division:</h2>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Match #</th><th>Round</th><th>Label</th><th>Competitor1</th><th>Competitor2</th><th>Bracket Type</th></tr>";
    while ($div_row = mysqli_fetch_assoc($div_result)) {
        echo "<tr>";
        echo "<td>" . $div_row['match_number'] . "</td>";
        echo "<td>" . $div_row['round_number'] . "</td>";
        echo "<td>" . $div_row['round_label'] . "</td>";
        echo "<td>" . $div_row['competitor1_name'] . "</td>";
        echo "<td>" . $div_row['competitor2_name'] . "</td>";
        echo "<td>" . $div_row['bracket_type'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if there are any results for this division
    $results_query = "SELECT * FROM competition_results WHERE competition_id = ? ORDER BY round, id";
    $results_stmt = mysqli_prepare($link, $results_query);
    mysqli_stmt_bind_param($results_stmt, 'i', $row['competition_id']);
    mysqli_stmt_execute($results_stmt);
    $results_result = mysqli_stmt_get_result($results_stmt);
    
    echo "<h2>Results for This Competition:</h2>";
    if ($results_result && mysqli_num_rows($results_result) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Round</th><th>Competitor1</th><th>Competitor2</th><th>Winner</th><th>Result Type</th></tr>";
        while ($result_row = mysqli_fetch_assoc($results_result)) {
            echo "<tr>";
            echo "<td>" . $result_row['id'] . "</td>";
            echo "<td>" . $result_row['round'] . "</td>";
            echo "<td>" . $result_row['competitor1_id'] . "</td>";
            echo "<td>" . $result_row['competitor2_id'] . "</td>";
            echo "<td>" . $result_row['winner_id'] . "</td>";
            echo "<td>" . $result_row['result_type'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No results found for this competition.</p>";
    }
    
} else {
    echo "<p>Match 16 not found or error: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
?>
