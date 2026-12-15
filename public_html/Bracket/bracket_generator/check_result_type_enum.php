<?php
// Check result_type ENUM values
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

echo "<h1>Check result_type ENUM Values</h1>";

// Check the current ENUM values
$query = "SHOW COLUMNS FROM competition_results LIKE 'result_type'";
$result = mysqli_query($link, $query);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<h2>Current result_type ENUM values:</h2>";
    echo "<p><strong>Type:</strong> " . $row['Type'] . "</p>";
    
    // Extract ENUM values
    preg_match("/enum\((.*)\)/", $row['Type'], $matches);
    if (isset($matches[1])) {
        $enum_values = str_replace("'", "", $matches[1]);
        $values = explode(',', $enum_values);
        echo "<h3>Allowed values:</h3>";
        echo "<ul>";
        foreach ($values as $value) {
            echo "<li>" . trim($value) . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "Error: " . mysqli_error($link);
}

echo "<br>✅ ENUM check completed!";
?>
