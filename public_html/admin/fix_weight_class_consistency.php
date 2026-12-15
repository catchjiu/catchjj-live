<?php
// Fix weight class consistency issues
require_once '../db_config.php';

echo "<h2>Fixing Weight Class Consistency Issues</h2>";

// Get all competition entries for competition ID 3
$competition_id = 3;

$sql = "SELECT id, age_division, weight_class, belt_level, gender, first_name, last_name 
        FROM competition_entries ce
        JOIN users u ON ce.user_id = u.id
        WHERE ce.competition_id = ? 
        ORDER BY age_division, weight_class, belt_level, gender, last_name";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$entries = [];
while ($row = mysqli_fetch_assoc($result)) {
    $entries[] = $row;
}

echo "<h3>Current Weight Class Issues:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th><th>Issue</th></tr>";

$issues_found = [];
$weight_class_mapping = [];

foreach ($entries as $entry) {
    $issue = '';
    $original_weight_class = $entry['weight_class'];
    
    // Check if weight class has weight range
    if (strpos($original_weight_class, ' (~') === false && strpos($original_weight_class, ' (+') === false) {
        $issue = 'Missing weight range';
        
        // Try to find matching weight class with range
        $base_weight_class = trim($original_weight_class);
        
        // Look for entries with the same base weight class but with weight range
        foreach ($entries as $other_entry) {
            if ($other_entry['id'] != $entry['id'] && 
                $other_entry['age_division'] == $entry['age_division'] && 
                $other_entry['belt_level'] == $entry['belt_level'] && 
                $other_entry['gender'] == $entry['gender']) {
                
                $other_weight_class = $other_entry['weight_class'];
                if (strpos($other_weight_class, ' (~') !== false || strpos($other_weight_class, ' (+') !== false) {
                    // Extract base weight class from the other entry
                    $other_base = trim(explode(' (~', explode(' (+', $other_weight_class)[0])[0]);
                    if ($other_base == $base_weight_class) {
                        $weight_class_mapping[$entry['id']] = $other_weight_class;
                        break;
                    }
                }
            }
        }
    }
    
    echo "<tr>";
    echo "<td>" . $entry['id'] . "</td>";
    echo "<td>" . $entry['first_name'] . " " . $entry['last_name'] . "</td>";
    echo "<td>" . $entry['age_division'] . "</td>";
    echo "<td>" . $original_weight_class . "</td>";
    echo "<td>" . $entry['belt_level'] . "</td>";
    echo "<td>" . $entry['gender'] . "</td>";
    echo "<td>" . $issue . "</td>";
    echo "</tr>";
    
    if ($issue) {
        $issues_found[] = $entry;
    }
}

echo "</table>";

if (!empty($weight_class_mapping)) {
    echo "<h3>Fixing Weight Class Formats:</h3>";
    
    foreach ($weight_class_mapping as $entry_id => $correct_weight_class) {
        $update_sql = "UPDATE competition_entries SET weight_class = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $correct_weight_class, $entry_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo "✅ Updated entry ID $entry_id: '$original_weight_class' → '$correct_weight_class'<br>";
        } else {
            echo "❌ Error updating entry ID $entry_id: " . mysqli_error($link) . "<br>";
        }
        mysqli_stmt_close($update_stmt);
    }
} else {
    echo "<p>No weight class format issues found that can be automatically fixed.</p>";
}

// Check for remaining inconsistencies
echo "<h3>Checking for Remaining Inconsistencies:</h3>";

$sql = "SELECT age_division, weight_class, belt_level, gender, COUNT(*) as count
        FROM competition_entries 
        WHERE competition_id = ? 
        GROUP BY age_division, weight_class, belt_level, gender
        ORDER BY age_division, weight_class, belt_level, gender";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$grouped_entries = [];
while ($row = mysqli_fetch_assoc($result)) {
    $key = $row['age_division'] . '_' . $row['belt_level'] . '_' . $row['gender'];
    if (!isset($grouped_entries[$key])) {
        $grouped_entries[$key] = [];
    }
    $grouped_entries[$key][] = $row;
}

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Age Division</th><th>Belt Level</th><th>Gender</th><th>Weight Classes</th><th>Total Competitors</th><th>Issue</th></tr>";

foreach ($grouped_entries as $key => $weight_classes) {
    if (count($weight_classes) > 1) {
        $age_division = $weight_classes[0]['age_division'];
        $belt_level = $weight_classes[0]['belt_level'];
        $gender = $weight_classes[0]['gender'];
        
        $total_competitors = array_sum(array_column($weight_classes, 'count'));
        $weight_class_list = implode(', ', array_column($weight_classes, 'weight_class'));
        
        echo "<tr>";
        echo "<td>$age_division</td>";
        echo "<td>$belt_level</td>";
        echo "<td>$gender</td>";
        echo "<td>$weight_class_list</td>";
        echo "<td>$total_competitors</td>";
        echo "<td style='color: red;'>Multiple weight class formats for same division!</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p>Weight class consistency check completed. Please review the results above.</p>";
echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
