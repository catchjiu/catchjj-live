<?php
/**
 * Test script to demonstrate the new division ordering
 * This shows how divisions will be ordered: kid1-kid6, then adult, then masters
 */

// Test data simulating different age divisions
$test_divisions = [
    'Adult_Heavy_Black_male',
    'Kid 3_Feather_White_female', 
    'Master_Super Heavy_Brown_male',
    'Kid 1_Light_White_male',
    'Kid 6_Middle_Blue_female',
    'Adult_Light_White_male',
    'Kid 2_Feather_Grey_female',
    'Master_Heavy_Black_male',
    'Kid 4_Middle_Green_male',
    'Kid 5_Heavy_Purple_female'
];

echo "<h2>Division Ordering Test</h2>\n";
echo "<p>This demonstrates the new ordering: Kid 1-6, then Adult, then Masters</p>\n";

// Apply the same sorting logic as in generate_brackets.php
uksort($test_divisions, function($a, $b) {
    $age_order = [
        'Kid 1' => 1, 'KID 1' => 1,
        'Kid 2' => 2, 'KID 2' => 2,
        'Kid 3' => 3, 'KID 3' => 3,
        'Kid 4' => 4, 'KID 4' => 4,
        'Kid 5' => 5, 'KID 5' => 5,
        'Kid 6' => 6, 'KID 6' => 6,
        'Juvenile' => 7, 'JUVENILE' => 7,
        'Adult' => 8, 'ADULT' => 8,
        'Master' => 9, 'MASTER' => 9
    ];
    
    $a_parts = explode('_', $a);
    $b_parts = explode('_', $b);
    $a_age = $a_parts[0];
    $b_age = $b_parts[0];
    
    $a_order = $age_order[$a_age] ?? 10; // Default to end if not found
    $b_order = $age_order[$b_age] ?? 10;
    
    if ($a_order !== $b_order) {
        return $a_order - $b_order;
    }
    
    // If same age group, sort by weight class, then belt, then gender
    $a_weight = $a_parts[1] ?? '';
    $b_weight = $b_parts[1] ?? '';
    $weight_cmp = strcmp($a_weight, $b_weight);
    if ($weight_cmp !== 0) return $weight_cmp;
    
    $a_belt = $a_parts[2] ?? '';
    $b_belt = $b_parts[2] ?? '';
    $belt_cmp = strcmp($a_belt, $b_belt);
    if ($belt_cmp !== 0) return $belt_cmp;
    
    $a_gender = $a_parts[3] ?? '';
    $b_gender = $b_parts[3] ?? '';
    return strcmp($a_gender, $b_gender);
});

echo "<h3>Before Sorting:</h3>\n";
echo "<ol>\n";
foreach ($test_divisions as $division) {
    echo "<li>" . htmlspecialchars($division) . "</li>\n";
}
echo "</ol>\n";

echo "<h3>After Sorting (New Order):</h3>\n";
echo "<ol>\n";
foreach ($test_divisions as $division) {
    $parts = explode('_', $division);
    $age = $parts[0];
    $weight = $parts[1];
    $belt = $parts[2];
    $gender = $parts[3];
    
    echo "<li><strong>" . htmlspecialchars($age) . "</strong> - " . 
         htmlspecialchars($weight) . " - " . 
         htmlspecialchars($belt) . " - " . 
         htmlspecialchars($gender) . "</li>\n";
}
echo "</ol>\n";

echo "<h3>Match Numbering Example:</h3>\n";
echo "<p>Matches will be numbered sequentially across all divisions:</p>\n";
$match_counter = 1;
foreach ($test_divisions as $division) {
    $parts = explode('_', $division);
    $age = $parts[0];
    
    // Simulate different numbers of matches per division
    $matches_per_division = rand(2, 6);
    
    echo "<p><strong>" . htmlspecialchars($age) . " division:</strong> ";
    for ($i = 0; $i < $matches_per_division; $i++) {
        echo "Match " . $match_counter++;
        if ($i < $matches_per_division - 1) echo ", ";
    }
    echo "</p>\n";
}

echo "<p><em>Note: This is a demonstration. Actual match counts depend on the number of competitors in each division.</em></p>\n";
?>

