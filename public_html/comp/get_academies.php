<?php
// File: get_academies.php
// This script fetches academies from the database for the competitor signup form

// Include your database configuration file
require_once '../db_config.php';

// Set the content type to JSON and specify UTF-8 charset for Chinese characters
header('Content-Type: application/json; charset=utf-8');

// SQL query to select all active academies from the academies table
$sql = "SELECT id, name FROM academies WHERE is_active = 1 ORDER BY name ASC";
$result = $link->query($sql);

$academies = [];
if ($result && $result->num_rows > 0) {
    // Loop through each row of the result set
    while($row = $result->fetch_assoc()) {
        $academies[] = $row;
    }
}

// Close the database connection
$link->close();

// Encode the academies array into a JSON string and output it
echo json_encode($academies);
?>
