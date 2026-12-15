<?php
// Check what bracket_type values are stored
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

echo "<h1>Check Bracket Types</h1>";

// Check what bracket_type values are in the database
$query = "SELECT DISTINCT bracket_type FROM competition_match_schedule WHERE competition_id = 3";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<h2>Bracket Types in Database:</h2>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . $row['bracket_type'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No bracket types found.</p>";
}

// Check what match_type values are allowed in the ENUM
$query = "SHOW COLUMNS FROM competition_results LIKE 'match_type'";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    echo "<h2>Allowed match_type values:</h2>";
    echo "<p>" . $row['Type'] . "</p>";
}

echo "<br>✅ Check completed!";
?>
