<?php
// Fix competition categories to match official weight class table
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../db_config.php';

echo "<h2>Fixing Competition Categories Weight Classes</h2>";

$competition_id = 3;

echo "<p>Debug: Starting script...</p>";
echo "<p>Debug: Competition ID = $competition_id</p>";

// Test database connection
if (!$link) {
    echo "<p>❌ Database connection failed: " . mysqli_connect_error() . "</p>";
    exit;
}
echo "<p>✅ Database connected</p>";

// Official weight class table data
$official_weight_classes = [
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

echo "<h3>Step 1: Current Competition Categories</h3>";

echo "<p>Debug: About to query competition_categories table...</p>";

// Show current categories
$sql = "SELECT id, age_division, weight_class, belt_level, gender
        FROM competition_categories 
        WHERE competition_id = ? 
        ORDER BY age_division, weight_class, belt_level";

echo "<p>Debug: SQL query prepared</p>";

$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    echo "<p>❌ Prepare failed: " . mysqli_error($link) . "</p>";
    exit;
}
echo "<p>✅ Statement prepared</p>";

mysqli_stmt_bind_param($stmt, "i", $competition_id);
echo "<p>✅ Parameter bound</p>";

mysqli_stmt_execute($stmt);
echo "<p>✅ Query executed</p>";

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    echo "<p>❌ Get result failed: " . mysqli_error($link) . "</p>";
    exit;
}
echo "<p>✅ Result obtained</p>";

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Age Division</th><th>Current Weight Class</th><th>Belt Level</th><th>Gender</th><th>Correct Weight Class</th><th>Action</th></tr>";

$categories_to_update = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $age_division = $row['age_division'];
    $gender = strtolower($row['gender']);
    $current_weight_class = $row['weight_class'];
    
    // Extract base weight class
    $base_weight_class = trim(explode(' (~', explode(' (+', $current_weight_class)[0])[0]);
    
    // Get correct weight class
    $correct_weight_class = null;
    if (isset($official_weight_classes[$age_division][$gender][$base_weight_class])) {
        $correct_weight_class = $official_weight_classes[$age_division][$gender][$base_weight_class];
    }
    
    $needs_update = $correct_weight_class && $current_weight_class !== $correct_weight_class;
    if ($needs_update) {
        $categories_to_update++;
    }
    
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $age_division . "</td>";
    echo "<td>" . $current_weight_class . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "<td>" . ($correct_weight_class ?: 'No mapping') . "</td>";
    echo "<td>" . ($needs_update ? '<span style="color: red;">NEEDS UPDATE</span>' : '<span style="color: green;">Correct</span>') . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<p><strong>Categories that need updating: $categories_to_update</strong></p>";

if ($categories_to_update > 0) {
    echo "<h3>Step 2: Updating Categories</h3>";
    
    // Get all categories again for updating
    $sql = "SELECT id, age_division, weight_class, belt_level, gender
            FROM competition_categories 
            WHERE competition_id = ?";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $competition_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $updated_count = 0;

    while ($row = mysqli_fetch_assoc($result)) {
        $age_division = $row['age_division'];
        $gender = strtolower($row['gender']);
        $current_weight_class = $row['weight_class'];
        
        // Extract base weight class
        $base_weight_class = trim(explode(' (~', explode(' (+', $current_weight_class)[0])[0]);
        
        // Get correct weight class
        if (isset($official_weight_classes[$age_division][$gender][$base_weight_class])) {
            $correct_weight_class = $official_weight_classes[$age_division][$gender][$base_weight_class];
            
            if ($current_weight_class !== $correct_weight_class) {
                // Update the category
                $update_sql = "UPDATE competition_categories SET weight_class = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($link, $update_sql);
                mysqli_stmt_bind_param($update_stmt, "si", $correct_weight_class, $row['id']);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    echo "✅ Updated category ID " . $row['id'] . " ($age_division $gender): '$current_weight_class' → '$correct_weight_class'<br>";
                    $updated_count++;
                } else {
                    echo "❌ Error updating category ID " . $row['id'] . ": " . mysqli_error($link) . "<br>";
                }
                mysqli_stmt_close($update_stmt);
            }
        }
    }
    
    echo "<p><strong>Total categories updated: $updated_count</strong></p>";
} else {
    echo "<p style='color: green; font-weight: bold;'>✅ All categories already have correct weight classes!</p>";
}

echo "<h3>Step 3: Verification</h3>";

// Show updated categories
$sql = "SELECT age_division, weight_class, belt_level, gender, COUNT(*) as count
        FROM competition_categories 
        WHERE competition_id = ? 
        GROUP BY age_division, weight_class, belt_level, gender
        ORDER BY age_division, weight_class, belt_level, gender";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th><th>Count</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "<td>" . $row['count'] . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p>Competition categories have been updated to match the official weight class table.</p>";
echo "<p>Now each age division will show the correct weight ranges:</p>";
echo "<ul>";
echo "<li><strong>KID 1 LIGHT:</strong> ~24.5kg</li>";
echo "<li><strong>KID 2 LIGHT:</strong> ~31.8kg</li>";
echo "<li><strong>KID 3 LIGHT:</strong> ~36.3kg</li>";
echo "<li><strong>KID 4 LIGHT:</strong> ~40.8kg</li>";
echo "<li><strong>KID 5 LIGHT:</strong> ~50.3kg</li>";
echo "<li><strong>KID 6 LIGHT:</strong> ~63.0kg</li>";
echo "</ul>";

echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
