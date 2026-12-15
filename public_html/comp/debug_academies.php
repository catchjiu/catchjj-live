<?php
// Debug script to test academies query
require_once '../db_config.php';

echo "<h1>Academies Debug</h1>";

// Test 1: Check if database connection is working
echo "<h2>Database Connection Test</h2>";
if ($link) {
    echo "✓ Database connection successful<br>";
    echo "Server: " . DB_SERVER . "<br>";
    echo "Database: " . DB_NAME . "<br>";
} else {
    echo "✗ Database connection failed<br>";
    exit;
}

// Test 2: Check if academies table exists
echo "<h2>Table Check</h2>";
$table_check = mysqli_query($link, "SHOW TABLES LIKE 'academies'");
if ($table_check && mysqli_num_rows($table_check) > 0) {
    echo "✓ Academies table exists<br>";
} else {
    echo "✗ Academies table does not exist<br>";
    echo "Error: " . mysqli_error($link) . "<br>";
}

// Test 3: Check academies table structure
echo "<h2>Table Structure</h2>";
$structure = mysqli_query($link, "DESCRIBE academies");
if ($structure) {
    echo "✓ Table structure retrieved<br>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = mysqli_fetch_assoc($structure)) {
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
} else {
    echo "✗ Could not get table structure: " . mysqli_error($link) . "<br>";
}

// Test 4: Check academies data
echo "<h2>Academies Data</h2>";
$data_check = mysqli_query($link, "SELECT * FROM academies LIMIT 5");
if ($data_check) {
    echo "✓ Data query successful<br>";
    echo "Number of rows: " . mysqli_num_rows($data_check) . "<br>";
    if (mysqli_num_rows($data_check) > 0) {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Active</th></tr>";
        while ($row = mysqli_fetch_assoc($data_check)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['name'] . "</td>";
            echo "<td>" . $row['is_active'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No academies found in table<br>";
    }
} else {
    echo "✗ Data query failed: " . mysqli_error($link) . "<br>";
}

// Test 5: Test the specific query used in competitor_settings.php
echo "<h2>Specific Query Test</h2>";
$specific_query = "SELECT id, name FROM academies WHERE is_active = TRUE ORDER BY name";
$result = mysqli_query($link, $specific_query);
if ($result) {
    echo "✓ Query successful: " . $specific_query . "<br>";
    echo "Number of results: " . mysqli_num_rows($result) . "<br>";
    if (mysqli_num_rows($result) > 0) {
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<li>" . $row['id'] . " - " . $row['name'] . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "✗ Query failed: " . mysqli_error($link) . "<br>";
}

// Test 6: Test alternative query with is_active = 1
echo "<h2>Alternative Query Test (is_active = 1)</h2>";
$alt_query = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name";
$result2 = mysqli_query($link, $alt_query);
if ($result2) {
    echo "✓ Alternative query successful: " . $alt_query . "<br>";
    echo "Number of results: " . mysqli_num_rows($result2) . "<br>";
    if (mysqli_num_rows($result2) > 0) {
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result2)) {
            echo "<li>" . $row['id'] . " - " . $row['name'] . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "✗ Alternative query failed: " . mysqli_error($link) . "<br>";
}

mysqli_close($link);
?>
