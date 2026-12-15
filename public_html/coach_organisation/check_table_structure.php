<?php
/**
 * Check Table Structure
 * Examine the actual database table structure
 */

require_once 'db_config_local.php';

echo "<h2>Checking Database Table Structure</h2>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    // Check competition_entries table structure
    echo "<h3>competition_entries table structure:</h3>";
    $result = mysqli_query($link, "DESCRIBE competition_entries");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td><td>" . $row['Default'] . "</td><td>" . $row['Extra'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Error: " . mysqli_error($link) . "</p>";
    }
    
    // Check competition_brackets table structure
    echo "<h3>competition_brackets table structure:</h3>";
    $result = mysqli_query($link, "DESCRIBE competition_brackets");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Key'] . "</td><td>" . $row['Default'] . "</td><td>" . $row['Extra'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Error: " . mysqli_error($link) . "</p>";
    }
    
    // Check competitions table
    echo "<h3>competitions table structure:</h3>";
    $result = mysqli_query($link, "DESCRIBE competitions");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Null'] . "</td><td>" . $row['Default'] . "</td><td>" . $row['Extra'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Error: " . mysqli_error($link) . "</p>";
    }
    
    // Check competition_match_schedule table
    echo "<h3>competition_match_schedule table structure:</h3>";
    $result = mysqli_query($link, "DESCRIBE competition_match_schedule");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['Field'] . "</td><td>" . $row['Type'] . "</td><td>" . $row['Default'] . "</td><td>" . $row['Extra'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Error: " . mysqli_error($link) . "</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

