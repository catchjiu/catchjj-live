<?php
// Comprehensive weight class standardization
require_once '../db_config.php';

echo "<h2>Comprehensive Weight Class Standardization</h2>";

$competition_id = 3;

// Define the standard weight class format mapping
$weight_class_mapping = [
    'ROOSTER' => 'ROOSTER (~22.7kg)',
    'LIGHT FEATHER' => 'LIGHT FEATHER (~27.2kg)', 
    'FEATHER' => 'FEATHER (~31.8kg)',
    'LIGHT' => 'LIGHT (~36.3kg)',
    'MIDDLE' => 'MIDDLE (~40.8kg)',
    'MEDIUM HEAVY' => 'MEDIUM HEAVY (~45.4kg)',
    'HEAVY' => 'HEAVY (~50.3kg)',
    'SUPER HEAVY' => 'SUPER HEAVY (~54.4kg)',
    'ULTRA HEAVY' => 'ULTRA HEAVY (~59.0kg)'
];

echo "<h3>Step 1: Updating Competition Entries</h3>";

// Update competition_entries table
$update_count = 0;
foreach ($weight_class_mapping as $base_class => $standard_class) {
    $sql = "UPDATE competition_entries 
            SET weight_class = ? 
            WHERE competition_id = ? 
            AND weight_class = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $standard_class, $competition_id, $base_class);
    
    if (mysqli_stmt_execute($stmt)) {
        $affected_rows = mysqli_affected_rows($link);
        if ($affected_rows > 0) {
            echo "✅ Updated $affected_rows entries: '$base_class' → '$standard_class'<br>";
            $update_count += $affected_rows;
        }
    } else {
        echo "❌ Error updating '$base_class': " . mysqli_error($link) . "<br>";
    }
    mysqli_stmt_close($stmt);
}

echo "<p><strong>Total entries updated: $update_count</strong></p>";

echo "<h3>Step 2: Updating Competition Categories</h3>";

// Update competition_categories table
$category_update_count = 0;
foreach ($weight_class_mapping as $base_class => $standard_class) {
    $sql = "UPDATE competition_categories 
            SET weight_class = ? 
            WHERE competition_id = ? 
            AND weight_class = ?";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $standard_class, $competition_id, $base_class);
    
    if (mysqli_stmt_execute($stmt)) {
        $affected_rows = mysqli_affected_rows($link);
        if ($affected_rows > 0) {
            echo "✅ Updated $affected_rows categories: '$base_class' → '$standard_class'<br>";
            $category_update_count += $affected_rows;
        }
    } else {
        echo "❌ Error updating category '$base_class': " . mysqli_error($link) . "<br>";
    }
    mysqli_stmt_close($stmt);
}

echo "<p><strong>Total categories updated: $category_update_count</strong></p>";

echo "<h3>Step 3: Verification</h3>";

// Check current state
$sql = "SELECT age_division, weight_class, belt_level, gender, COUNT(*) as count
        FROM competition_entries 
        WHERE competition_id = ? 
        GROUP BY age_division, weight_class, belt_level, gender
        ORDER BY age_division, weight_class, belt_level, gender";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th><th>Count</th><th>Status</th></tr>";

$total_competitors = 0;
$inconsistent_groups = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $total_competitors += $row['count'];
    
    // Check if weight class has proper format
    $has_weight_range = (strpos($row['weight_class'], ' (~') !== false || strpos($row['weight_class'], ' (+') !== false);
    $status = $has_weight_range ? '✅ Standard' : '❌ Missing range';
    
    if (!$has_weight_range) {
        $inconsistent_groups++;
    }
    
    echo "<tr>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "<td>" . $row['count'] . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p><strong>Total competitors:</strong> $total_competitors</p>";
echo "<p><strong>Inconsistent groups:</strong> $inconsistent_groups</p>";

if ($inconsistent_groups == 0) {
    echo "<p style='color: green; font-weight: bold;'>✅ All weight classes are now standardized!</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ Some weight classes still need manual fixing.</p>";
}

echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
echo "<p><a href='../coach_organisation/view_brackets.php?competition_id=$competition_id'>View Brackets</a></p>";
?>
