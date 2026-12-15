<?php
/**
 * Script to regenerate brackets with correct timing
 */

require_once '../db_config.php';

$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    echo "<h2>Regenerate Brackets with Correct Timing</h2>\n";
    echo "<p>Please provide a competition ID: ?competition_id=X</p>\n";
    exit;
}

echo "<h2>Regenerating Brackets for Competition ID: $competition_id</h2>\n";

// First, ensure the competition start time is set to 11:00
$stmt = $link->prepare("UPDATE competitions SET start_time = '11:00:00' WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();

echo "<p>✅ Competition start time set to 11:00:00</p>\n";

// Get the competition details
$stmt = $link->prepare("SELECT name, elimination_type, number_of_mats FROM competitions WHERE id = ?");
$stmt->bind_param("i", $competition_id);
$stmt->execute();
$result = $stmt->get_result();
$competition = $result->fetch_assoc();

if (!$competition) {
    echo "<p>❌ Competition not found</p>\n";
    exit;
}

echo "<p>Competition: " . htmlspecialchars($competition['name']) . "</p>\n";

// Include the bracket generation function
require_once 'generate_brackets.php';

// Regenerate brackets
$elimination_type = $competition['elimination_type'] ?? 'double';
$number_of_mats = $competition['number_of_mats'] ?? 1;

echo "<p>Regenerating brackets with:</p>\n";
echo "<ul>\n";
echo "<li>Elimination Type: $elimination_type</li>\n";
echo "<li>Number of Mats: $number_of_mats</li>\n";
echo "<li>Start Time: 11:00:00</li>\n";
echo "</ul>\n";

$result = generateCompetitionBrackets($competition_id, $elimination_type, $number_of_mats, $link);

if ($result['success']) {
    echo "<div style='color: green; font-weight: bold;'>✅ " . $result['message'] . "</div>\n";
    
    // Show some sample match times
    $stmt = $link->prepare("
        SELECT match_number, start_time_minutes, duration_minutes 
        FROM competition_match_schedule 
        WHERE competition_id = ? 
        ORDER BY start_time_minutes ASC 
        LIMIT 5
    ");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h3>Sample Match Times (First 5 matches):</h3>\n";
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Match #</th><th>Start Time (minutes)</th><th>Calculated Time</th><th>Duration</th></tr>\n";
    
    while ($row = $result->fetch_assoc()) {
        $start_time_minutes = $row['start_time_minutes'];
        $duration = $row['duration_minutes'];
        
        // Calculate time from 11:00 start
        $start_time = new DateTime('11:00:00');
        $start_time->add(new DateInterval('PT' . $start_time_minutes . 'M'));
        $calculated_time = $start_time->format('H:i');
        
        echo "<tr>\n";
        echo "<td>" . $row['match_number'] . "</td>\n";
        echo "<td>" . $start_time_minutes . " minutes</td>\n";
        echo "<td>" . $calculated_time . "</td>\n";
        echo "<td>" . $duration . " minutes</td>\n";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
} else {
    echo "<div style='color: red; font-weight: bold;'>❌ " . $result['message'] . "</div>\n";
}

echo "<p><a href='view_brackets.php?competition_id=$competition_id'>View Updated Brackets</a></p>\n";
?>

