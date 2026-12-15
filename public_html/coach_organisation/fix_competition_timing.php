<?php
/**
 * Fix Competition Timing
 * This script will fix the competition start time and regenerate brackets
 */

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    die('Access denied. Please log in as admin.');
}

$competition_id = $_GET['competition_id'] ?? 3;

try {
    // First, let's check the current competition start time
    $stmt = $link->prepare("SELECT start_time FROM competitions WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $competition = $result->fetch_assoc();
    
    echo "<h2>Current Competition Start Time: " . ($competition['start_time'] ?? 'NULL') . "</h2>";
    
    // Update competition start time to 11:00:00
    $stmt = $link->prepare("UPDATE competitions SET start_time = '11:00:00' WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    echo "<p>✅ Updated competition start time to 11:00:00</p>";
    
    // Clear existing brackets
    $stmt = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    $stmt = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    echo "<p>✅ Cleared existing brackets</p>";
    
    // Regenerate brackets
    require_once 'generate_brackets.php';
    
    $result = generateCompetitionBrackets($competition_id, 'double', 1, $link);
    
    if ($result['success']) {
        echo "<p>✅ Successfully regenerated brackets with correct timing</p>";
        echo "<p><a href='view_brackets.php?competition_id=$competition_id'>View Brackets</a></p>";
    } else {
        echo "<p>❌ Error regenerating brackets: " . $result['message'] . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

