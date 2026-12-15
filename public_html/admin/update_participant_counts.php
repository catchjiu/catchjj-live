<?php
// Update Participant Counts in Competition Categories
// This script recalculates and updates the current_participants count for each category

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database config
require_once "../db_config.php";

// Require admin access
require_once "../session_middleware.php";
requireAdminAccess();

// Get competition ID from URL
$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    die("Competition ID is required. Add ?competition_id=X to the URL.");
}

echo "<h2>Updating Participant Counts for Competition ID: $competition_id</h2>";

// First, let's see the current state
$before_sql = "SELECT cc.id, cc.age_division, cc.weight_class, cc.belt_level, cc.current_participants,
                      COUNT(ce.id) as actual_count
               FROM competition_categories cc
               LEFT JOIN competition_entries ce ON cc.competition_id = ce.competition_id 
                   AND cc.age_division = ce.age_division 
                   AND TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1)) = cc.weight_class
                   AND cc.belt_level = ce.belt_level
                   AND ce.registration_status != 'cancelled'
               WHERE cc.competition_id = ?
               GROUP BY cc.id, cc.age_division, cc.weight_class, cc.belt_level
               ORDER BY cc.age_division, cc.weight_class, cc.belt_level";
$before_stmt = mysqli_prepare($link, $before_sql);
mysqli_stmt_bind_param($before_stmt, "i", $competition_id);
mysqli_stmt_execute($before_stmt);
$before_result = mysqli_stmt_get_result($before_stmt);

echo "<h3>Current Status:</h3>";
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Stored Count</th><th>Actual Count</th><th>Status</th></tr>";

$total_updated = 0;
$total_accurate = 0;

while ($row = mysqli_fetch_assoc($before_result)) {
    $stored_count = $row['current_participants'];
    $actual_count = $row['actual_count'];
    $status = ($stored_count == $actual_count) ? "✓ Accurate" : "⚠ Needs Update";
    
    if ($stored_count != $actual_count) {
        $total_updated++;
    } else {
        $total_accurate++;
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
    echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
    echo "<td>" . htmlspecialchars($stored_count) . "</td>";
    echo "<td>" . htmlspecialchars($actual_count) . "</td>";
    echo "<td style='color: " . ($status == "✓ Accurate" ? "green" : "orange") . ";'>" . $status . "</td>";
    echo "</tr>";
}
echo "</table>";

// Update the counts
echo "<h3>Updating Participant Counts:</h3>";

$update_sql = "UPDATE competition_categories cc
               SET current_participants = (
                   SELECT COUNT(ce.id)
                   FROM competition_entries ce
                   WHERE ce.competition_id = cc.competition_id
                   AND ce.age_division = cc.age_division
                   AND TRIM(SUBSTRING_INDEX(ce.weight_class, ' (~', 1)) = cc.weight_class
                   AND ce.belt_level = cc.belt_level
                   AND ce.registration_status != 'cancelled'
               )
               WHERE cc.competition_id = ?";
$update_stmt = mysqli_prepare($link, $update_sql);
mysqli_stmt_bind_param($update_stmt, "i", $competition_id);

if (mysqli_stmt_execute($update_stmt)) {
    $affected_rows = mysqli_stmt_affected_rows($update_stmt);
    echo "<p style='color: green;'><strong>✓ Successfully updated $affected_rows categories</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error updating counts: " . mysqli_error($link) . "</strong></p>";
}
mysqli_stmt_close($update_stmt);

// Show the updated results
echo "<h3>Updated Results:</h3>";
$after_result = mysqli_query($link, $before_sql);
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Participant Count</th></tr>";

$total_participants = 0;
while ($row = mysqli_fetch_assoc($after_result)) {
    $total_participants += $row['actual_count'];
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
    echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
    echo "<td style='text-align: center;'>" . htmlspecialchars($row['actual_count']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p><strong>Total Participants:</strong> $total_participants</p>";
echo "<p><strong>Categories Updated:</strong> $total_updated</p>";
echo "<p><strong>Categories Already Accurate:</strong> $total_accurate</p>";

// Create a trigger to automatically maintain these counts
echo "<h3>Setting up Auto-Update Trigger:</h3>";

$trigger_sql = "CREATE TRIGGER IF NOT EXISTS update_participant_count_on_insert
                AFTER INSERT ON competition_entries
                FOR EACH ROW
                BEGIN
                    UPDATE competition_categories 
                    SET current_participants = (
                        SELECT COUNT(*) 
                        FROM competition_entries 
                        WHERE competition_id = NEW.competition_id 
                        AND age_division = NEW.age_division 
                        AND TRIM(SUBSTRING_INDEX(weight_class, ' (~', 1)) = (
                            SELECT weight_class FROM competition_categories 
                            WHERE competition_id = NEW.competition_id 
                            AND age_division = NEW.age_division 
                            AND belt_level = NEW.belt_level
                            AND weight_class = TRIM(SUBSTRING_INDEX(NEW.weight_class, ' (~', 1))
                            LIMIT 1
                        )
                        AND belt_level = NEW.belt_level
                        AND registration_status != 'cancelled'
                    )
                    WHERE competition_id = NEW.competition_id 
                    AND age_division = NEW.age_division 
                    AND weight_class = TRIM(SUBSTRING_INDEX(NEW.weight_class, ' (~', 1))
                    AND belt_level = NEW.belt_level;
                END";

if (mysqli_query($link, $trigger_sql)) {
    echo "<p style='color: green;'><strong>✓ Auto-update trigger created for new registrations</strong></p>";
} else {
    echo "<p style='color: orange;'><strong>⚠ Could not create trigger: " . mysqli_error($link) . "</strong></p>";
}

$trigger_sql2 = "CREATE TRIGGER IF NOT EXISTS update_participant_count_on_update
                 AFTER UPDATE ON competition_entries
                 FOR EACH ROW
                 BEGIN
                     -- Update counts for both old and new division combinations
                     UPDATE competition_categories 
                     SET current_participants = (
                         SELECT COUNT(*) 
                         FROM competition_entries 
                         WHERE competition_id = OLD.competition_id 
                         AND age_division = OLD.age_division 
                         AND weight_class = OLD.weight_class 
                         AND belt_level = OLD.belt_level
                         AND registration_status != 'cancelled'
                     )
                     WHERE competition_id = OLD.competition_id 
                     AND age_division = OLD.age_division 
                     AND weight_class = OLD.weight_class 
                     AND belt_level = OLD.belt_level;
                     
                     UPDATE competition_categories 
                     SET current_participants = (
                         SELECT COUNT(*) 
                         FROM competition_entries 
                         WHERE competition_id = NEW.competition_id 
                         AND age_division = NEW.age_division 
                         AND weight_class = NEW.weight_class 
                         AND belt_level = NEW.belt_level
                         AND registration_status != 'cancelled'
                     )
                     WHERE competition_id = NEW.competition_id 
                     AND age_division = NEW.age_division 
                     AND weight_class = NEW.weight_class 
                     AND belt_level = NEW.belt_level;
                 END";

if (mysqli_query($link, $trigger_sql2)) {
    echo "<p style='color: green;'><strong>✓ Auto-update trigger created for division changes</strong></p>";
} else {
    echo "<p style='color: orange;'><strong>⚠ Could not create update trigger: " . mysqli_error($link) . "</strong></p>";
}

echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";

mysqli_close($link);
?>
