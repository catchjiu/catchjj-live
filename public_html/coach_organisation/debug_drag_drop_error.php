<?php
/**
 * Debug Drag and Drop Error
 * This script will help identify what's causing the 500 error
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debugging Drag and Drop Bracket Error</h2>";

// Test database connection
echo "<h3>1. Testing Database Connection</h3>";
try {
    require_once 'db_config_local.php';
    $link = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    // Test competition query
    $competition_id = 3;
    $stmt = $link->prepare("SELECT name, start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $competition = $stmt->get_result()->fetch_assoc();
    
    if ($competition) {
        echo "<p>✅ Competition found: " . htmlspecialchars($competition['name']) . "</p>";
        echo "<p>Start time: " . htmlspecialchars($competition['start_time']) . "</p>";
    } else {
        echo "<p>❌ No competition found with ID $competition_id</p>";
    }
    
    // Test division key
    $division_key = 'KID_2_FEATHER_White_female';
    echo "<h3>2. Testing Division Key: $division_key</h3>";
    
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        echo "<p>✅ Bracket data found for division</p>";
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        
        if ($bracket_data) {
            echo "<p>✅ Bracket data parsed successfully</p>";
            echo "<p>Bracket type: " . (isset($bracket_data['type']) ? $bracket_data['type'] : 'Not set') . "</p>";
            
            if (isset($bracket_data['winners_bracket']['matches'])) {
                echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
            }
        } else {
            echo "<p>❌ Failed to parse bracket data JSON</p>";
        }
    } else {
        echo "<p>❌ No bracket data found for division</p>";
        
        // List available divisions
        $stmt = $link->prepare("SELECT division_key FROM competition_brackets WHERE competition_id = ?");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $divisions_result = $stmt->get_result();
        
        echo "<p>Available divisions:</p><ul>";
        while ($row = $divisions_result->fetch_assoc()) {
            echo "<li>" . htmlspecialchars($row['division_key']) . "</li>";
        }
        echo "</ul>";
    }
    
    // Test match schedule
    echo "<h3>3. Testing Match Schedule</h3>";
    $stmt = $link->prepare("SELECT match_number, start_time_minutes, mat_number FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number ASC LIMIT 5");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $schedule_result = $stmt->get_result();
    
    if ($schedule_result->num_rows > 0) {
        echo "<p>✅ Match schedule found with " . $schedule_result->num_rows . " matches</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Match Number</th><th>Start Time (minutes)</th><th>Mat Number</th></tr>";
        while ($row = $schedule_result->fetch_assoc()) {
            echo "<tr><td>" . $row['match_number'] . "</td><td>" . $row['start_time_minutes'] . "</td><td>" . $row['mat_number'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No match schedule found</p>";
    }
    
    // Test competitor details
    echo "<h3>4. Testing Competitor Details</h3>";
    $stmt = $link->prepare("
        SELECT ce.id, ce.first_name, ce.last_name, ce.profile_picture_url, 
               a.name as academy_name, a.logo_url as academy_logo,
               c.flag_url
        FROM competition_entries ce
        LEFT JOIN academies a ON ce.academy_id = a.id
        LEFT JOIN countries c ON ce.country_id = c.id
        WHERE ce.competition_id = ? AND ce.division_key = ?
    ");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    if ($competitors_result->num_rows > 0) {
        echo "<p>✅ Found " . $competitors_result->num_rows . " competitors for division</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Academy</th><th>Profile Pic</th><th>Flag</th></tr>";
        while ($row = $competitors_result->fetch_assoc()) {
            echo "<tr><td>" . $row['id'] . "</td><td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td><td>" . $row['academy_name'] . "</td><td>" . ($row['profile_picture_url'] ? 'Yes' : 'No') . "</td><td>" . ($row['flag_url'] ? 'Yes' : 'No') . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p>❌ No competitors found for division</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Stack trace:</p><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<h3>5. PHP Configuration</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Error Reporting: " . error_reporting() . "</p>";
echo "<p>Display Errors: " . ini_get('display_errors') . "</p>";
echo "<p>Memory Limit: " . ini_get('memory_limit') . "</p>";
echo "<p>Max Execution Time: " . ini_get('max_execution_time') . "</p>";
?>
