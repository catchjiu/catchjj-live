<?php
// Debug the sorting issue
$db_paths = ['../db_config.php', '../../db_config.php', '../../../db_config.php'];
$db_config_found = false;

foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_config_found = true;
        break;
    }
}

if (!$db_config_found) {
    die('Could not find db_config.php');
}

echo "<h1>Debug Sorting Issue</h1>";

// Test the sorting logic
$test_matches = [
    ['age_division' => 'KID 3', 'round_number' => 1, 'competitor1_id' => 1, 'competitor2_id' => 2],
    ['age_division' => 'KID 2', 'round_number' => 1, 'competitor1_id' => 3, 'competitor2_id' => 4],
    ['age_division' => 'KID 3', 'round_number' => 2, 'competitor1_id' => 5, 'competitor2_id' => 6],
    ['age_division' => 'KID 2', 'round_number' => 2, 'competitor1_id' => 7, 'competitor2_id' => 8],
];

echo "<h2>Before sorting:</h2>";
foreach ($test_matches as $i => $match) {
    echo "Match $i: {$match['age_division']} Round {$match['round_number']}<br>";
}

// Sort matches by age division priority
usort($test_matches, function($a, $b) {
    $age_priority = [
        'KID 1' => 1, 'KID 2' => 2, 'KID 3' => 3, 'KID 4' => 4, 'KID 5' => 5, 'KID 6' => 6,
        'JUVENILE 16-17' => 7, 'ADULT 18' => 8, 'MASTER 30' => 9, 'MASTER 36' => 10
    ];
    
    $a_priority = $age_priority[$a['age_division']] ?? 10;
    $b_priority = $age_priority[$b['age_division']] ?? 10;
    
    if ($a_priority != $b_priority) {
        return $a_priority - $b_priority;
    }
    
    // Within same age division, sort by round number
    return $a['round_number'] - $b['round_number'];
});

echo "<h2>After sorting:</h2>";
foreach ($test_matches as $i => $match) {
    echo "Match $i: {$match['age_division']} Round {$match['round_number']}<br>";
}

echo "<br>✅ Debug completed!";
?>
