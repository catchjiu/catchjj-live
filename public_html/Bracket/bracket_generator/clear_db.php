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

// Clear existing matches
$clear_query = "DELETE FROM competition_match_schedule WHERE competition_id = 3";
if (mysqli_query($link, $clear_query)) {
    echo "✅ Database cleared successfully\n";
} else {
    echo "❌ Error clearing database: " . mysqli_error($link) . "\n";
}
?>
