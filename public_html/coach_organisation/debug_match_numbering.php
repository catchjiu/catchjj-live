<?php
/**
 * Debug script to test match numbering logic
 */

// Simulate the division ordering and match numbering logic
$test_divisions = [
    'Kid 2_Feather_White_female' => [
        'matches' => [
            ['match_number' => 1, 'competitor1' => 'Jia Chen', 'competitor2' => 'Sol Cristina Li'],
            ['match_number' => 2, 'competitor1' => 'Nina Liu', 'competitor2' => 'TBD'],
            ['match_number' => 3, 'competitor1' => 'TBD', 'competitor2' => 'TBD']
        ]
    ],
    'Kid 2_Feather_White_male' => [
        'matches' => [
            ['match_number' => 4, 'competitor1' => 'Yi Chen', 'competitor2' => 'Ray Chen'],
            ['match_number' => 5, 'competitor1' => 'Felix Wu', 'competitor2' => 'Ricky 黃'],
            ['match_number' => 6, 'competitor1' => 'Louie Lee', 'competitor2' => 'TBD'],
            ['match_number' => 7, 'competitor1' => 'TBD', 'competitor2' => 'TBD'],
            ['match_number' => 8, 'competitor1' => 'TBD', 'competitor2' => 'TBD'],
            ['match_number' => 9, 'competitor1' => 'TBD', 'competitor2' => 'TBD']
        ]
    ]
];

echo "<h2>Match Numbering Debug</h2>\n";
echo "<p>This shows how matches should be numbered sequentially across divisions.</p>\n";

$global_match_number = 1;

foreach ($test_divisions as $division_key => $division_data) {
    echo "<h3>Division: " . htmlspecialchars($division_key) . "</h3>\n";
    echo "<p>Total matches: " . count($division_data['matches']) . "</p>\n";
    
    echo "<ul>\n";
    foreach ($division_data['matches'] as $match) {
        echo "<li>Match " . $match['match_number'] . ": " . 
             htmlspecialchars($match['competitor1']) . " vs " . 
             htmlspecialchars($match['competitor2']) . "</li>\n";
    }
    echo "</ul>\n";
    
    $global_match_number += count($division_data['matches']);
    echo "<p><strong>Next division starts at match: " . $global_match_number . "</strong></p>\n";
    echo "<hr>\n";
}

echo "<h3>Summary</h3>\n";
echo "<p>If this is working correctly, you should see:</p>\n";
echo "<ul>\n";
echo "<li>First division: Matches 1, 2, 3</li>\n";
echo "<li>Second division: Matches 4, 5, 6, 7, 8, 9</li>\n";
echo "<li>Next division would start at match 10</li>\n";
echo "</ul>\n";
?>

