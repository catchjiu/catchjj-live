<?php
// Debug why competition categories aren't updating
require_once '../db_config.php';

echo "<h2>Debug Competition Categories Update</h2>";

$competition_id = 3;

// First, let's see what competition categories exist
echo "<h3>Current Competition Categories:</h3>";
$sql = "SELECT id, age_division, weight_class, belt_level, gender
        FROM competition_categories 
        WHERE competition_id = ? 
        ORDER BY age_division, weight_class, belt_level, gender";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "</tr>";
}

echo "</table>";

// Now let's test the update logic
echo "<h3>Testing Update Logic:</h3>";

$correct_weight_classes = [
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
    ]
];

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

echo "<h4>Categories that need updating:</h4>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Age Division</th><th>Current Weight Class</th><th>Correct Weight Class</th><th>Gender</th><th>Action</th></tr>";

$categories_to_update = 0;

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
                echo "<tr>";
                echo "<td>" . $category['id'] . "</td>";
                echo "<td>" . $age_division . "</td>";
                echo "<td>" . $current_weight_class . "</td>";
                echo "<td>" . $correct_weight_class . "</td>";
                echo "<td>" . $category['gender'] . "</td>";
                echo "<td style='color: red;'>NEEDS UPDATE</td>";
                echo "</tr>";
                $categories_to_update++;
            } else {
                echo "<tr>";
                echo "<td>" . $category['id'] . "</td>";
                echo "<td>" . $age_division . "</td>";
                echo "<td>" . $current_weight_class . "</td>";
                echo "<td>" . $correct_weight_class . "</td>";
                echo "<td>" . $category['gender'] . "</td>";
                echo "<td style='color: green;'>Already correct</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr>";
            echo "<td>" . $category['id'] . "</td>";
            echo "<td>" . $age_division . "</td>";
            echo "<td>" . $current_weight_class . "</td>";
            echo "<td>No mapping found</td>";
            echo "<td>" . $category['gender'] . "</td>";
            echo "<td style='color: orange;'>No mapping</td>";
            echo "</tr>";
        }
    } else {
        echo "<tr>";
        echo "<td>" . $category['id'] . "</td>";
        echo "<td>" . $age_division . "</td>";
        echo "<td>" . $current_weight_class . "</td>";
        echo "<td>No mapping for this age division</td>";
        echo "<td>" . $category['gender'] . "</td>";
        echo "<td style='color: orange;'>No mapping</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<p><strong>Categories that need updating: $categories_to_update</strong></p>";

if ($categories_to_update > 0) {
    echo "<h4>Performing actual updates:</h4>";
    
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
                        echo "✅ Updated category ID " . $category['id'] . " ($age_division $gender): '$current_weight_class' → '$correct_weight_class'<br>";
                    } else {
                        echo "❌ Error updating category ID " . $category['id'] . ": " . mysqli_error($link) . "<br>";
                    }
                    mysqli_stmt_close($update_stmt);
                }
            }
        }
    }
} else {
    echo "<p style='color: green;'>All categories are already using the correct weight class format!</p>";
}

echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
