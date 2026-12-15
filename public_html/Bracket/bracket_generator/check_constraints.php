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

echo "<h1>Check Table Constraints</h1>";

// Check constraints on competition_results table
$query = "SHOW CREATE TABLE competition_results";
$result = mysqli_query($link, $query);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<h2>competition_results Table Structure:</h2>";
    echo "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
} else {
    echo "<p>Error getting table structure: " . mysqli_error($link) . "</p>";
}

// Check indexes
$query = "SHOW INDEX FROM competition_results";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<h2>Indexes on competition_results:</h2>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Table</th><th>Non_unique</th><th>Key_name</th><th>Seq_in_index</th><th>Column_name</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['Table'] . "</td>";
        echo "<td>" . $row['Non_unique'] . "</td>";
        echo "<td>" . $row['Key_name'] . "</td>";
        echo "<td>" . $row['Seq_in_index'] . "</td>";
        echo "<td>" . $row['Column_name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

mysqli_close($link);
?>
