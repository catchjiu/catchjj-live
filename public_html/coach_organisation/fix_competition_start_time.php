<?php
/**
 * Script to fix competition start time
 */

require_once '../db_config.php';

echo "<h2>Fix Competition Start Time</h2>\n";

// Get all competitions
$stmt = $link->prepare("SELECT id, name, date, start_time FROM competitions ORDER BY id DESC LIMIT 10");
$stmt->execute();
$result = $stmt->get_result();

echo "<h3>Current Competitions</h3>\n";
echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
echo "<tr><th>ID</th><th>Name</th><th>Date</th><th>Start Time</th><th>Action</th></tr>\n";

while ($row = $result->fetch_assoc()) {
    echo "<tr>\n";
    echo "<td>" . $row['id'] . "</td>\n";
    echo "<td>" . htmlspecialchars($row['name']) . "</td>\n";
    echo "<td>" . htmlspecialchars($row['date']) . "</td>\n";
    echo "<td>" . htmlspecialchars($row['start_time'] ?? 'NULL') . "</td>\n";
    echo "<td><a href='?fix_id=" . $row['id'] . "'>Fix to 11:00</a></td>\n";
    echo "</tr>\n";
}
echo "</table>\n";

// Fix specific competition if requested
if (isset($_GET['fix_id'])) {
    $competition_id = (int)$_GET['fix_id'];
    
    // Update the competition start time to 11:00
    $stmt = $link->prepare("UPDATE competitions SET start_time = '11:00:00' WHERE id = ?");
    $stmt->bind_param("i", $competition_id);
    
    if ($stmt->execute()) {
        echo "<div style='color: green; font-weight: bold;'>✅ Competition $competition_id start time updated to 11:00:00</div>\n";
        
        // Also update any existing match schedules to recalculate times
        echo "<p>Note: You may need to regenerate brackets for this competition to update match times.</p>\n";
    } else {
        echo "<div style='color: red; font-weight: bold;'>❌ Failed to update competition start time</div>\n";
    }
}

echo "<h3>Instructions</h3>\n";
echo "<ol>\n";
echo "<li>Click 'Fix to 11:00' for the competition you want to fix</li>\n";
echo "<li>After fixing the start time, regenerate the brackets for that competition</li>\n";
echo "<li>This will recalculate all match times based on the correct 11:00 start time</li>\n";
echo "</ol>\n";
?>

