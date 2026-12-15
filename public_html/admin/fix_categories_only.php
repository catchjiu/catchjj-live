<?php
// Fix competition categories only
require_once '../db_config.php';

echo "<h2>Fixing Competition Categories Only</h2>";

$competition_id = 3;

// Define correct weight classes for all age divisions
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

echo "<h3>Updating Competition Categories</h3>";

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

echo "<p>Found " . count($categories) . " competition categories to check.</p>";

foreach ($categories as $category) {
    $age_division = $category['age_division'];
    $gender = strtolower($category['gender']);
    $current_weight_class = $category['weight_class'];
    
    echo "<p>Processing: $age_division $gender - '$current_weight_class'</p>";
    
    // Check if we have correct weight classes for this age division
    if (isset($correct_weight_classes[$age_division][$gender])) {
        // Extract base weight class (remove any existing weight range)
        $base_weight_class = trim(explode(' (~', explode(' (+', $current_weight_class)[0])[0]);
        
        echo "<p>Base weight class: '$base_weight_class'</p>";
        
        // Find the correct weight class with proper range
        if (isset($correct_weight_classes[$age_division][$gender][$base_weight_class])) {
            $correct_weight_class = $correct_weight_classes[$age_division][$gender][$base_weight_class];
            
            echo "<p>Correct weight class: '$correct_weight_class'</p>";
            
            if ($current_weight_class !== $correct_weight_class) {
                // Update the category
                $update_sql = "UPDATE competition_categories SET weight_class = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "si", $correct_weight_class, $category['id']);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    echo "✅ Updated category ID " . $category['id'] . " ($age_division $gender): '$current_weight_class' → '$correct_weight_class'<br>";
                    $total_categories_updated++;
                } else {
                    echo "❌ Error updating category ID " . $category['id'] . ": " . mysqli_error($link) . "<br>";
                }
                mysqli_stmt_close($update_stmt);
            } else {
                echo "✅ Category ID " . $category['id'] . " already has correct weight class<br>";
            }
        } else {
            echo "⚠️ No mapping found for base weight class '$base_weight_class' in $age_division $gender<br>";
        }
    } else {
        echo "⚠️ No mapping found for age division '$age_division' $gender<br>";
    }
    
    echo "<hr>";
}

echo "<h3>Summary:</h3>";
echo "<p><strong>Total categories updated: $total_categories_updated</strong></p>";

if ($total_categories_updated > 0) {
    echo "<p style='color: green; font-weight: bold;'>✅ Competition categories have been updated!</p>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ No categories needed updating.</p>";
}

echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
