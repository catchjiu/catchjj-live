<?php
/**
 * Setup Local Database
 * This script will help set up the local MAMP database
 */

// Connect to MySQL without specifying a database
$link = mysqli_connect('localhost', 'root', 'root');

if (!$link) {
    die("Could not connect to MySQL: " . mysqli_connect_error());
}

echo "<h2>Setting up Local MAMP Database</h2>";

// List existing databases
echo "<h3>Existing Databases:</h3>";
$result = mysqli_query($link, "SHOW DATABASES");
if ($result) {
    echo "<ul>";
    while ($row = mysqli_fetch_array($result)) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Error listing databases: " . mysqli_error($link) . "</p>";
}

// Check if catchjj database exists
$result = mysqli_query($link, "SHOW DATABASES LIKE 'catchjj'");
if (mysqli_num_rows($result) > 0) {
    echo "<p>✅ Database 'catchjj' already exists</p>";
} else {
    echo "<p>❌ Database 'catchjj' does not exist</p>";
    echo "<p>You need to:</p>";
    echo "<ol>";
    echo "<li>Open MAMP</li>";
    echo "<li>Go to phpMyAdmin (http://localhost/phpMyAdmin/)</li>";
    echo "<li>Create a new database called 'catchjj'</li>";
    echo "<li>Import your database dump file</li>";
    echo "</ol>";
}

mysqli_close($link);
?>

