<?php
// Fix Weight Class Format Inconsistency
// This script standardizes weight class formats to prevent duplicate divisions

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

echo "<h2>Fixing Weight Class Format for Competition ID: $competition_id</h2>";

// First, let's see what weight class formats exist in competition_entries
echo "<h3>Current Weight Class Formats in Competition Entries:</h3>";
$formats_sql = "SELECT weight_class, COUNT(*) as count 
                FROM competition_entries 
                WHERE competition_id = ?
                GROUP BY weight_class 
                ORDER BY count DESC";
$formats_stmt = mysqli_prepare($link, $formats_sql);
mysqli_stmt_bind_param($formats_stmt, "i", $competition_id);
mysqli_stmt_execute($formats_stmt);
$formats_result = mysqli_stmt_get_result($formats_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Weight Class Format</th><th>Count</th><th>Action Needed</th></tr>";
$needs_fixing = [];

while ($row = mysqli_fetch_assoc($formats_result)) {
    $weight_class = $row['weight_class'];
    $count = $row['count'];
    $needs_fix = false;
    
    if (strpos($weight_class, ' (~') !== false) {
        $action = "✓ Has weight range";
    } else {
        $action = "⚠ Missing weight range";
        $needs_fix = true;
        $needs_fixing[] = $weight_class;
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($weight_class) . "</td>";
    echo "<td>" . htmlspecialchars($count) . "</td>";
    echo "<td>" . $action . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($formats_stmt);

// Show what formats exist in competition_categories
echo "<h3>Weight Class Formats in Competition Categories:</h3>";
$categories_sql = "SELECT weight_class, COUNT(*) as count 
                   FROM competition_categories 
                   WHERE competition_id = ?
                   GROUP BY weight_class 
                   ORDER BY count DESC";
$categories_stmt = mysqli_prepare($link, $categories_sql);
mysqli_stmt_bind_param($categories_stmt, "i", $competition_id);
mysqli_stmt_execute($categories_stmt);
$categories_result = mysqli_stmt_get_result($categories_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Weight Class Format</th><th>Count</th></tr>";
while ($row = mysqli_fetch_assoc($categories_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($categories_stmt);

if (!empty($needs_fixing)) {
    echo "<h3>Fixing Weight Class Formats:</h3>";
    
    // Create a mapping of base weight classes to their full format with weight ranges
    $weight_class_mapping = [
        'ROOSTER' => 'ROOSTER (~22.7kg)',
        'LIGHT FEATHER' => 'LIGHT FEATHER (~27.2kg)',
        'FEATHER' => 'FEATHER (~31.8kg)',
        'LIGHT' => 'LIGHT (~40.8kg)',
        'MIDDLE' => 'MIDDLE (~45.4kg)',
        'MEDIUM HEAVY' => 'MEDIUM HEAVY (~54.4kg)',
        'HEAVY' => 'HEAVY (~63.0kg)',
        'SUPER HEAVY' => 'SUPER HEAVY (+63.0kg)',
        'ULTRA HEAVY' => 'ULTRA HEAVY (+81.6kg)'
    ];
    
    echo "<ul>";
    $updated_count = 0;
    
    foreach ($needs_fixing as $base_weight_class) {
        if (isset($weight_class_mapping[$base_weight_class])) {
            $new_format = $weight_class_mapping[$base_weight_class];
            
            // Update competition_entries
            $update_entries_sql = "UPDATE competition_entries 
                                   SET weight_class = ? 
                                   WHERE competition_id = ? AND weight_class = ?";
            $update_entries_stmt = mysqli_prepare($link, $update_entries_sql);
            mysqli_stmt_bind_param($update_entries_stmt, "sis", $new_format, $competition_id, $base_weight_class);
            
            if (mysqli_stmt_execute($update_entries_stmt)) {
                $affected_entries = mysqli_stmt_affected_rows($update_entries_stmt);
                echo "<li style='color: green;'>✓ Updated $affected_entries entries: '$base_weight_class' → '$new_format'</li>";
                $updated_count += $affected_entries;
            } else {
                echo "<li style='color: red;'>✗ Error updating entries for '$base_weight_class': " . mysqli_error($link) . "</li>";
            }
            mysqli_stmt_close($update_entries_stmt);
            
            // Update competition_categories
            $update_categories_sql = "UPDATE competition_categories 
                                      SET weight_class = ? 
                                      WHERE competition_id = ? AND weight_class = ?";
            $update_categories_stmt = mysqli_prepare($link, $update_categories_sql);
            mysqli_stmt_bind_param($update_categories_stmt, "sis", $new_format, $competition_id, $base_weight_class);
            
            if (mysqli_stmt_execute($update_categories_stmt)) {
                $affected_categories = mysqli_stmt_affected_rows($update_categories_stmt);
                echo "<li style='color: green;'>✓ Updated $affected_categories categories: '$base_weight_class' → '$new_format'</li>";
            } else {
                echo "<li style='color: orange;'>⚠ Could not update categories for '$base_weight_class': " . mysqli_error($link) . "</li>";
            }
            mysqli_stmt_close($update_categories_stmt);
        } else {
            echo "<li style='color: orange;'>⚠ No mapping found for '$base_weight_class'</li>";
        }
    }
    echo "</ul>";
    
    echo "<h3>Summary:</h3>";
    echo "<p><strong>Total entries updated:</strong> $updated_count</p>";
    
    if ($updated_count > 0) {
        echo "<p style='color: green;'><strong>✓ Weight class formats have been standardized!</strong></p>";
        echo "<p>Now all competitors should appear in the same divisions regardless of how they were originally entered.</p>";
    }
} else {
    echo "<h3>Good News!</h3>";
    echo "<p style='color: green;'>All weight class formats already have weight ranges. No fixes needed.</p>";
}

echo "<h3>Verification - Current State:</h3>";
// Show the updated formats
$verify_sql = "SELECT weight_class, COUNT(*) as count 
               FROM competition_entries 
               WHERE competition_id = ?
               GROUP BY weight_class 
               ORDER BY count DESC";
$verify_stmt = mysqli_prepare($link, $verify_sql);
mysqli_stmt_bind_param($verify_stmt, "i", $competition_id);
mysqli_stmt_execute($verify_stmt);
$verify_result = mysqli_stmt_get_result($verify_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Weight Class Format</th><th>Count</th></tr>";
while ($row = mysqli_fetch_assoc($verify_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($verify_stmt);

echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";

mysqli_close($link);
?>
