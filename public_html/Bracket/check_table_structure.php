<?php
/**
 * Check competition_match_schedule table structure
 */

// Database connection
require_once '../db_config.php';

echo "<h1>Competition Match Schedule Table Structure</h1>";

if (!isset($link) || !$link) {
    die("Database connection failed");
}

// Get table structure
$query = "DESCRIBE competition_match_schedule";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<h2>Table Columns:</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error describing table: " . mysqli_error($link) . "</p>";
}

// Get sample data
echo "<h2>Sample Data (first 3 rows):</h2>";
$query = "SELECT * FROM competition_match_schedule LIMIT 3";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    
    // Get column names
    $columns = [];
    while ($field = mysqli_fetch_field($result)) {
        $columns[] = $field->name;
    }
    
    // Print header
    echo "<tr>";
    foreach ($columns as $column) {
        echo "<th>{$column}</th>";
    }
    echo "</tr>";
    
    // Print data
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        foreach ($columns as $column) {
            $value = $row[$column] ?? 'NULL';
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No data found or error: " . mysqli_error($link) . "</p>";
}

// Check for division_key column specifically
echo "<h2>Division Key Check:</h2>";
$query = "SELECT DISTINCT division_key FROM competition_match_schedule LIMIT 5";
$result = mysqli_query($link, $query);

if ($result) {
    echo "<p>✅ division_key column exists and contains data:</p>";
    echo "<ul>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<li>" . htmlspecialchars($row['division_key']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>❌ Error with division_key: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
?>
