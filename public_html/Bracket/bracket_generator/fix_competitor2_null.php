<?php
// Fix competitor2_id to allow NULL values for BYE matches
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

echo "<h1>Fix competitor2_id to Allow NULL Values</h1>";

// Alter the table to allow NULL values for competitor2_id
$query = "ALTER TABLE competition_results MODIFY COLUMN competitor2_id int(11) NULL";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<p>✅ Successfully updated competitor2_id to allow NULL values</p>";
} else {
    echo "<p>❌ Error updating table: " . mysqli_error($link) . "</p>";
}

// Verify the change
$verify_query = "DESCRIBE competition_results";
$verify_result = mysqli_query($link, $verify_query);

if ($verify_result) {
    echo "<h2>Updated Schema:</h2>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($verify_result)) {
        $highlight = $row['Field'] === 'competitor2_id' ? 'style="background-color: #90EE90;"' : '';
        echo "<tr $highlight>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Error verifying schema: " . mysqli_error($link);
}

echo "<br>✅ Fix completed!";
?>
