<?php
// Fix match_type ENUM to include bracket_type values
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

echo "<h1>Fix match_type ENUM</h1>";

// Update the match_type column to include all bracket_type values
$query = "ALTER TABLE competition_results MODIFY COLUMN match_type ENUM(
    'elimination', 
    'consolation', 
    'final',
    'kids_elimination',
    'kids_3_person',
    'best_of_3',
    'kids_4_person',
    'single_elimination'
) NOT NULL";

if (mysqli_query($link, $query)) {
    echo "✅ match_type ENUM updated successfully!<br>";
} else {
    echo "❌ Error updating match_type ENUM: " . mysqli_error($link) . "<br>";
}

echo "<br>✅ Fix completed!";
?>
