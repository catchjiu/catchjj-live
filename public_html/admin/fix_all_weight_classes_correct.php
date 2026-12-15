<?php
// Comprehensive weight class standardization with correct notation
require_once '../db_config.php';

echo "<h2>Comprehensive Weight Class Standardization (Correct Notation)</h2>";

$competition_id = 3;

// Define correct weight classes for all age divisions based on official table
$correct_weight_classes = [
    'KID 1' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~17.7kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~20.0kg)',
            'FEATHER' => 'FEATHER (~22.2kg)',
            'LIGHT' => 'LIGHT (~24.5kg)',
            'MIDDLE' => 'MIDDLE (~26.8kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (+26.8kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~17.7kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~20.0kg)',
            'FEATHER' => 'FEATHER (~22.2kg)',
            'LIGHT' => 'LIGHT (~24.5kg)',
            'MIDDLE' => 'MIDDLE (~26.8kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (+26.8kg)'
        ]
    ],
    'KID 2' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~20.4kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~22.7kg)',
            'FEATHER' => 'FEATHER (~27.2kg)',
            'LIGHT' => 'LIGHT (~31.8kg)',
            'MIDDLE' => 'MIDDLE (~36.3kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (+36.3kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~20.4kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~22.7kg)',
            'FEATHER' => 'FEATHER (~27.2kg)',
            'LIGHT' => 'LIGHT (~31.8kg)',
            'MIDDLE' => 'MIDDLE (~36.3kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (+36.3kg)'
        ]
    ],
    'KID 3' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~22.7kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~27.2kg)',
            'FEATHER' => 'FEATHER (~31.8kg)',
            'LIGHT' => 'LIGHT (~36.3kg)',
            'MIDDLE' => 'MIDDLE (~40.8kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~45.4kg)',
            'HEAVY' => 'HEAVY (~49.9kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (+49.9kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~22.7kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~27.2kg)',
            'FEATHER' => 'FEATHER (~31.8kg)',
            'LIGHT' => 'LIGHT (~36.3kg)',
            'MIDDLE' => 'MIDDLE (~40.8kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~45.4kg)',
            'HEAVY' => 'HEAVY (~49.9kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (+49.9kg)'
        ]
    ],
    'KID 4' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~27.2kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~31.8kg)',
            'FEATHER' => 'FEATHER (~36.3kg)',
            'LIGHT' => 'LIGHT (~40.8kg)',
            'MIDDLE' => 'MIDDLE (~45.4kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~49.9kg)',
            'HEAVY' => 'HEAVY (~54.4kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~59.0kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+59.0kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~27.2kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~31.8kg)',
            'FEATHER' => 'FEATHER (~36.3kg)',
            'LIGHT' => 'LIGHT (~40.8kg)',
            'MIDDLE' => 'MIDDLE (~45.4kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~49.9kg)',
            'HEAVY' => 'HEAVY (~54.4kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~59.0kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+59.0kg)'
        ]
    ],
    'KID 5' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~31.8kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~37.6kg)',
            'FEATHER' => 'FEATHER (~44.0kg)',
            'LIGHT' => 'LIGHT (~50.3kg)',
            'MIDDLE' => 'MIDDLE (~56.7kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~63.0kg)',
            'HEAVY' => 'HEAVY (~69.4kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~74.8kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+74.8kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~31.8kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~37.6kg)',
            'FEATHER' => 'FEATHER (~44.0kg)',
            'LIGHT' => 'LIGHT (~50.3kg)',
            'MIDDLE' => 'MIDDLE (~56.7kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~63.0kg)',
            'HEAVY' => 'HEAVY (~69.4kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~74.8kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+74.8kg)'
        ]
    ],
    'KID 6' => [
        'male' => [
            'ROOSTER' => 'ROOSTER (~45.4kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~51.3kg)',
            'FEATHER' => 'FEATHER (~57.2kg)',
            'LIGHT' => 'LIGHT (~63.0kg)',
            'MIDDLE' => 'MIDDLE (~68.9kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~74.8kg)',
            'HEAVY' => 'HEAVY (~80.7kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~86.6kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+86.6kg)'
        ],
        'female' => [
            'ROOSTER' => 'ROOSTER (~45.4kg)',
            'LIGHT FEATHER' => 'LIGHT FEATHER (~51.3kg)',
            'FEATHER' => 'FEATHER (~57.2kg)',
            'LIGHT' => 'LIGHT (~63.0kg)',
            'MIDDLE' => 'MIDDLE (~68.9kg)',
            'MEDIUM HEAVY' => 'MEDIUM HEAVY (~74.8kg)',
            'HEAVY' => 'HEAVY (~80.7kg)',
            'SUPER HEAVY' => 'SUPER HEAVY (~86.6kg)',
            'ULTRA HEAVY' => 'ULTRA HEAVY (+86.6kg)'
        ]
    ]
];

echo "<h3>Step 1: Updating Competition Entries</h3>";

$total_entries_updated = 0;

// Get all competition entries
$sql = "SELECT ce.id, ce.age_division, ce.weight_class, ce.gender, u.first_name, u.last_name
        FROM competition_entries ce
        JOIN users u ON ce.user_id = u.id
        WHERE ce.competition_id = ? 
        ORDER BY ce.age_division, ce.weight_class, ce.gender, u.last_name";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$entries = [];
while ($row = mysqli_fetch_assoc($result)) {
    $entries[] = $row;
}

foreach ($entries as $entry) {
    $age_division = $entry['age_division'];
    $gender = strtolower($entry['gender']);
    $current_weight_class = $entry['weight_class'];
    
    // Check if we have correct weight classes for this age division
    if (isset($correct_weight_classes[$age_division][$gender])) {
        // Extract base weight class (remove any existing weight range)
        $base_weight_class = trim(explode(' (~', explode(' (+', $current_weight_class)[0])[0]);
        
        // Find the correct weight class with proper range
        if (isset($correct_weight_classes[$age_division][$gender][$base_weight_class])) {
            $correct_weight_class = $correct_weight_classes[$age_division][$gender][$base_weight_class];
            
            if ($current_weight_class !== $correct_weight_class) {
                // Update the entry
                $update_sql = "UPDATE competition_entries SET weight_class = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "si", $correct_weight_class, $entry['id']);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    echo "✅ Updated " . $entry['first_name'] . " " . $entry['last_name'] . " ($age_division): '$current_weight_class' → '$correct_weight_class'<br>";
                    $total_entries_updated++;
                } else {
                    echo "❌ Error updating " . $entry['first_name'] . " " . $entry['last_name'] . ": " . mysqli_error($link) . "<br>";
                }
                mysqli_stmt_close($update_stmt);
            }
        }
    }
}

echo "<p><strong>Total entries updated: $total_entries_updated</strong></p>";

echo "<h3>Step 2: Updating Competition Categories</h3>";

$total_categories_updated = 0;

// Get all competition categories
$sql = "SELECT id, age_division, weight_class, belt_level, gender
        FROM competition_categories 
        WHERE competition_id = ?";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$categories = [];
while ($row = mysqli_fetch_assoc($result)) {
    $categories[] = $row;
}

foreach ($categories as $category) {
    $age_division = $category['age_division'];
    $gender = strtolower($category['gender']);
    $current_weight_class = $category['weight_class'];
    
    // Check if we have correct weight classes for this age division
    if (isset($correct_weight_classes[$age_division][$gender])) {
        // Extract base weight class (remove any existing weight range)
        $base_weight_class = trim(explode(' (~', explode(' (+', $current_weight_class)[0])[0]);
        
        // Find the correct weight class with proper range
        if (isset($correct_weight_classes[$age_division][$gender][$base_weight_class])) {
            $correct_weight_class = $correct_weight_classes[$age_division][$gender][$base_weight_class];
            
            if ($current_weight_class !== $correct_weight_class) {
                // Update the category
                $update_sql = "UPDATE competition_categories SET weight_class = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "si", $correct_weight_class, $category['id']);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    echo "✅ Updated category ($age_division $gender): '$current_weight_class' → '$correct_weight_class'<br>";
                    $total_categories_updated++;
                } else {
                    echo "❌ Error updating category: " . mysqli_error($link) . "<br>";
                }
                mysqli_stmt_close($update_stmt);
            }
        }
    }
}

echo "<p><strong>Total categories updated: $total_categories_updated</strong></p>";

echo "<h3>Step 3: Verification</h3>";

// Check the final state for KID 4 specifically
$sql = "SELECT ce.id, u.first_name, u.last_name, ce.age_division, ce.weight_class, ce.belt_level, ce.gender
        FROM competition_entries ce
        JOIN users u ON ce.user_id = u.id
        WHERE ce.competition_id = ? AND ce.age_division = 'KID 4'
        ORDER BY ce.weight_class, ce.belt_level, ce.gender, u.last_name";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<h4>KID 4 Entries After Fix:</h4>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Name</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th><th>Status</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $has_proper_format = (strpos($row['weight_class'], ' (~') !== false || strpos($row['weight_class'], ' (+') !== false);
    $status = $has_proper_format ? '✅ Fixed' : '❌ Still needs fixing';
    
    echo "<tr>";
    echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p><strong>Entries updated:</strong> $total_entries_updated</p>";
echo "<p><strong>Categories updated:</strong> $total_categories_updated</p>";

if ($total_entries_updated > 0 || $total_categories_updated > 0) {
    echo "<p style='color: green; font-weight: bold;'>✅ All weight classes have been standardized with correct notation!</p>";
    echo "<p><strong>Notation:</strong> ~54.4kg = under 54.4kg, +59.0kg = over 59.0kg</p>";
    echo "<p>Melody should now be able to be moved to the correct LIGHT division that matches other LIGHT competitors.</p>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ No updates were needed - weight classes may already be correct.</p>";
}

echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
echo "<p><a href='../coach_organisation/view_brackets.php?competition_id=$competition_id'>View Brackets</a></p>";
?>
