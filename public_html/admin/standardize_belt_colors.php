<?php
/*
 * Belt Color Standardization Script
 * This script standardizes all belt color entries in the database
 * to use just color names (White, Blue, etc.) without "Belt"
 */

require_once '../db_config.php';

echo "<h2>Belt Color Standardization Script</h2>";
echo "<p>This script will standardize all belt color entries to remove ' Belt' suffix.</p>";

// Check current belt colors in database
$check_sql = "SELECT DISTINCT belt_color, COUNT(*) as count FROM users WHERE belt_color IS NOT NULL AND belt_color != '' GROUP BY belt_color ORDER BY belt_color";
$result = mysqli_query($link, $check_sql);

echo "<h3>Current Belt Colors in Database:</h3>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th style='padding: 8px;'>Belt Color</th><th style='padding: 8px;'>Count</th></tr>";

$needs_update = false;
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr><td style='padding: 8px;'>" . htmlspecialchars($row['belt_color']) . "</td><td style='padding: 8px;'>" . $row['count'] . "</td></tr>";
    if (strpos($row['belt_color'], ' Belt') !== false) {
        $needs_update = true;
    }
}
echo "</table>";

if (!$needs_update) {
    echo "<p style='color: green;'><strong>✅ All belt colors are already standardized!</strong></p>";
    mysqli_close($link);
    exit;
}

// Show what will be updated
echo "<h3>Standardization Changes:</h3>";
$update_mappings = [
    'White Belt' => 'White',
    'Yellow Belt' => 'Yellow',
    'Orange Belt' => 'Orange',
    'Green Belt' => 'Green',
    'Blue Belt' => 'Blue', 
    'Grey Belt' => 'Grey',
    'Purple Belt' => 'Purple',
    'Brown Belt' => 'Brown',
    'Black Belt' => 'Black'
];

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th style='padding: 8px;'>From</th><th style='padding: 8px;'>To</th></tr>";
foreach ($update_mappings as $from => $to) {
    echo "<tr><td style='padding: 8px;'>$from</td><td style='padding: 8px;'>$to</td></tr>";
}
echo "</table>";

// Perform the updates if requested
if (isset($_GET['execute']) && $_GET['execute'] === 'true') {
    echo "<h3>Executing Updates...</h3>";
    
    $total_updated = 0;
    foreach ($update_mappings as $from => $to) {
        $update_sql = "UPDATE users SET belt_color = ? WHERE belt_color = ?";
        $stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($stmt, "ss", $to, $from);
        
        if (mysqli_stmt_execute($stmt)) {
            $affected = mysqli_stmt_affected_rows($stmt);
            if ($affected > 0) {
                echo "<p>✅ Updated $affected records from '$from' to '$to'</p>";
                $total_updated += $affected;
            }
        } else {
            echo "<p style='color: red;'>❌ Error updating '$from': " . mysqli_error($link) . "</p>";
        }
        mysqli_stmt_close($stmt);
    }
    
    echo "<p style='color: green;'><strong>✅ Standardization complete! Updated $total_updated total records.</strong></p>";
    
    // Show updated results
    echo "<h3>Updated Belt Colors:</h3>";
    $result2 = mysqli_query($link, $check_sql);
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th style='padding: 8px;'>Belt Color</th><th style='padding: 8px;'>Count</th></tr>";
    while ($row = mysqli_fetch_assoc($result2)) {
        echo "<tr><td style='padding: 8px;'>" . htmlspecialchars($row['belt_color']) . "</td><td style='padding: 8px;'>" . $row['count'] . "</td></tr>";
    }
    echo "</table>";
    
} else {
    echo "<p><strong>⚠️ This is a preview. No changes have been made yet.</strong></p>";
    echo "<p><a href='?execute=true' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Execute Standardization</a></p>";
    echo "<p style='color: #666; font-size: 0.9em;'>Note: This will update all existing belt color entries in the database.</p>";
}

mysqli_close($link);
?>
