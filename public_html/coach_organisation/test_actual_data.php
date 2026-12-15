<?php
/**
 * Test Actual Data
 * Check what data is actually in the database
 */

require_once 'db_config_local.php';

echo "<h2>Testing Actual Database Data</h2>";

try {
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    // Check competitions
    echo "<h3>Competitions:</h3>";
    $result = mysqli_query($link, "SELECT * FROM competitions");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Date</th><th>Start Time</th><th>Status</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['name'] . "</td><td>" . $row['date'] . "</td><td>" . $row['start_time'] . "</td><td>" . $row['status'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    // Check competition entries
    echo "<h3>Competition Entries (first 10):</h3>";
    $result = mysqli_query($link, "SELECT id, competition_id, gender, age_division, weight_class, belt_level FROM competition_entries LIMIT 10");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Comp ID</th><th>Gender</th><th>Age Division</th><th>Weight Class</th><th>Belt Level</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['competition_id'] . "</td><td>" . $row['gender'] . "</td><td>" . $row['age_division'] . "</td><td>" . $row['weight_class'] . "</td><td>" . $row['belt_level'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    // Check competition brackets
    echo "<h3>Competition Brackets:</h3>";
    $result = mysqli_query($link, "SELECT id, competition_id, division_key FROM competition_brackets");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Comp ID</th><th>Division Key</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['competition_id'] . "</td><td>" . $row['division_key'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    // Check competition match schedule
    echo "<h3>Competition Match Schedule (first 10):</h3>";
    $result = mysqli_query($link, "SELECT * FROM competition_match_schedule LIMIT 10");
    if ($result) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Comp ID</th><th>Division Key</th><th>Match Number</th><th>Start Time</th></tr>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['competition_id'] . "</td><td>" . $row['division_key'] . "</td><td>" . $row['match_number'] . "</td><td>" . $row['start_time_minutes'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

