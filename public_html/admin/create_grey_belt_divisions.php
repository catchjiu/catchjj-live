<?php
// Create Grey Belt Divisions for Competition
// This script adds Grey Belt divisions to existing competition categories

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

echo "<h2>Creating Grey Belt Divisions for Competition ID: $competition_id</h2>";

// First, let's see what divisions already exist
$existing_sql = "SELECT DISTINCT age_division, weight_class, belt_level 
                 FROM competition_categories 
                 WHERE competition_id = ? 
                 ORDER BY age_division, weight_class, belt_level";
$existing_stmt = mysqli_prepare($link, $existing_sql);
mysqli_stmt_bind_param($existing_stmt, "i", $competition_id);
mysqli_stmt_execute($existing_stmt);
$existing_result = mysqli_stmt_get_result($existing_stmt);

echo "<h3>Existing Divisions:</h3>";
echo "<ul>";
while ($row = mysqli_fetch_assoc($existing_result)) {
    echo "<li>" . htmlspecialchars($row['age_division'] . " - " . $row['weight_class'] . " - " . $row['belt_level']) . "</li>";
}
echo "</ul>";

// Get all unique age division and weight class combinations (excluding belt level)
$combinations_sql = "SELECT DISTINCT age_division, weight_class, min_weight, max_weight 
                     FROM competition_categories 
                     WHERE competition_id = ? AND belt_level = 'White'
                     ORDER BY age_division, weight_class";
$combinations_stmt = mysqli_prepare($link, $combinations_sql);
mysqli_stmt_bind_param($combinations_stmt, "i", $competition_id);
mysqli_stmt_execute($combinations_stmt);
$combinations_result = mysqli_stmt_get_result($combinations_stmt);

$created_count = 0;
$skipped_count = 0;

echo "<h3>Creating Grey Belt Divisions:</h3>";
echo "<ul>";

while ($combination = mysqli_fetch_assoc($combinations_result)) {
    // Check if Grey Belt already exists for this combination
    $check_sql = "SELECT id FROM competition_categories 
                  WHERE competition_id = ? AND age_division = ? AND weight_class = ? AND belt_level = 'Grey'";
    $check_stmt = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "iss", $competition_id, $combination['age_division'], $combination['weight_class']);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo "<li style='color: orange;'>SKIPPED: " . htmlspecialchars($combination['age_division'] . " - " . $combination['weight_class'] . " - Grey Belt") . " (already exists)</li>";
        $skipped_count++;
    } else {
        // Create the Grey Belt division
        $create_sql = "INSERT INTO competition_categories (competition_id, age_division, weight_class, belt_level, min_weight, max_weight, max_participants) 
                       VALUES (?, ?, ?, 'Grey', ?, ?, 8)";
        $create_stmt = mysqli_prepare($link, $create_sql);
        mysqli_stmt_bind_param($create_stmt, "issdd", $competition_id, $combination['age_division'], $combination['weight_class'], $combination['min_weight'], $combination['max_weight']);
        
        if (mysqli_stmt_execute($create_stmt)) {
            echo "<li style='color: green;'>CREATED: " . htmlspecialchars($combination['age_division'] . " - " . $combination['weight_class'] . " - Grey Belt") . "</li>";
            $created_count++;
        } else {
            echo "<li style='color: red;'>ERROR: " . htmlspecialchars($combination['age_division'] . " - " . $combination['weight_class'] . " - Grey Belt") . " - " . mysqli_error($link) . "</li>";
        }
        mysqli_stmt_close($create_stmt);
    }
    mysqli_stmt_close($check_stmt);
}

echo "</ul>";

echo "<h3>Summary:</h3>";
echo "<p><strong>Created:</strong> $created_count Grey Belt divisions</p>";
echo "<p><strong>Skipped:</strong> $skipped_count (already existed)</p>";

if ($created_count > 0) {
    echo "<p style='color: green;'><strong>Success!</strong> You can now move competitors from White to Grey belt divisions.</p>";
    echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";
} else {
    echo "<p style='color: orange;'>No new divisions were created. All Grey Belt divisions may already exist.</p>";
    echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";
}

mysqli_close($link);
?>
