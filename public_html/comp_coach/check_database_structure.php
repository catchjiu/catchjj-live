<?php
/**
 * Check Database Structure for Division Count Issue
 */
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

echo "<h2>Database Structure Check</h2>";

// Check the competition_entries table structure
echo "<h3>Competition Entries Table Structure:</h3>";
$result = $link->query("DESCRIBE competition_entries");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for any data type mismatches
echo "<h3>Sample Data from Competition Entries:</h3>";
$result = $link->query("
    SELECT 
        id,
        user_id,
        competition_id,
        weight_class,
        age_division,
        belt_level,
        registration_status,
        LENGTH(weight_class) as wc_length,
        LENGTH(age_division) as ad_length,
        LENGTH(belt_level) as bl_length
    FROM competition_entries 
    LIMIT 10
");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>User ID</th><th>Comp ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Status</th><th>WC Len</th><th>AD Len</th><th>BL Len</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['user_id']}</td>";
    echo "<td>{$row['competition_id']}</td>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>'{$row['registration_status']}'</td>";
    echo "<td>{$row['wc_length']}</td>";
    echo "<td>{$row['ad_length']}</td>";
    echo "<td>{$row['bl_length']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for any NULL values
echo "<h3>Checking for NULL Values:</h3>";
$result = $link->query("
    SELECT 
        COUNT(*) as total_entries,
        COUNT(weight_class) as wc_not_null,
        COUNT(age_division) as ad_not_null,
        COUNT(belt_level) as bl_not_null,
        COUNT(competition_id) as comp_not_null
    FROM competition_entries
");

$null_check = $result->fetch_assoc();
echo "<p><strong>Total entries:</strong> {$null_check['total_entries']}</p>";
echo "<p><strong>Weight class not null:</strong> {$null_check['wc_not_null']}</p>";
echo "<p><strong>Age division not null:</strong> {$null_check['ad_not_null']}</p>";
echo "<p><strong>Belt level not null:</strong> {$null_check['bl_not_null']}</p>";
echo "<p><strong>Competition ID not null:</strong> {$null_check['comp_not_null']}</p>";

// Check for exact duplicates
echo "<h3>Checking for Exact Duplicates:</h3>";
$result = $link->query("
    SELECT 
        competition_id,
        weight_class,
        age_division,
        belt_level,
        COUNT(*) as count
    FROM competition_entries
    WHERE registration_status = 'confirmed'
    GROUP BY competition_id, weight_class, age_division, belt_level
    HAVING COUNT(*) > 1
    ORDER BY competition_id, weight_class, age_division, belt_level
");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Competition ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Count</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['competition_id']}</td>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>{$row['count']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for any trailing spaces or hidden characters
echo "<h3>Checking for Hidden Characters:</h3>";
$result = $link->query("
    SELECT 
        id,
        weight_class,
        age_division,
        belt_level,
        HEX(weight_class) as wc_hex,
        HEX(age_division) as ad_hex,
        HEX(belt_level) as bl_hex
    FROM competition_entries 
    LIMIT 5
");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>WC Hex</th><th>AD Hex</th><th>BL Hex</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>{$row['wc_hex']}</td>";
    echo "<td>{$row['ad_hex']}</td>";
    echo "<td>{$row['bl_hex']}</td>";
    echo "</tr>";
}
echo "</table>";
?>
