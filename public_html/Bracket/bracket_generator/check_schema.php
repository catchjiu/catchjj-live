<?php
// Check database schema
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

echo "<h1>Database Schema Check</h1>";

// Check if competitor1_name and competitor2_name columns exist
$query = "DESCRIBE competition_match_schedule";
$result = mysqli_query($link, $query);

echo "<h2>competition_match_schedule table structure:</h2>";
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}

echo "</table>";

// Check if we need to add the columns
$has_competitor1_name = false;
$has_competitor2_name = false;

$result = mysqli_query($link, "DESCRIBE competition_match_schedule");
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['Field'] === 'competitor1_name') {
        $has_competitor1_name = true;
    }
    if ($row['Field'] === 'competitor2_name') {
        $has_competitor2_name = true;
    }
}

echo "<h2>Column Status:</h2>";
echo "competitor1_name: " . ($has_competitor1_name ? "EXISTS" : "MISSING") . "<br>";
echo "competitor2_name: " . ($has_competitor2_name ? "EXISTS" : "MISSING") . "<br>";

if (!$has_competitor1_name || !$has_competitor2_name) {
    echo "<h2>Adding missing columns:</h2>";
    
    if (!$has_competitor1_name) {
        $alter_query = "ALTER TABLE competition_match_schedule ADD COLUMN competitor1_name VARCHAR(255) DEFAULT NULL";
        if (mysqli_query($link, $alter_query)) {
            echo "✅ Added competitor1_name column<br>";
        } else {
            echo "❌ Error adding competitor1_name: " . mysqli_error($link) . "<br>";
        }
    }
    
    if (!$has_competitor2_name) {
        $alter_query = "ALTER TABLE competition_match_schedule ADD COLUMN competitor2_name VARCHAR(255) DEFAULT NULL";
        if (mysqli_query($link, $alter_query)) {
            echo "✅ Added competitor2_name column<br>";
        } else {
            echo "❌ Error adding competitor2_name: " . mysqli_error($link) . "<br>";
        }
    }
}
?>
