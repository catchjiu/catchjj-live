<?php
// Simple test to check academies loading
require_once '../db_config.php';

echo "<h1>Simple Academies Test</h1>";

if (!$link) {
    echo "Database connection failed";
    exit;
}

echo "Database connected successfully<br>";

// Test the academies query
$sql = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name";
$result = mysqli_query($link, $sql);

if ($result) {
    echo "Query successful<br>";
    echo "Number of academies: " . mysqli_num_rows($result) . "<br>";
    
    if (mysqli_num_rows($result) > 0) {
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<li>" . $row['id'] . " - " . $row['name'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "No academies found<br>";
    }
} else {
    echo "Query failed: " . mysqli_error($link) . "<br>";
}

mysqli_close($link);
?>
