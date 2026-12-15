<?php
// Test the final fixes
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

echo "<h1>Testing Final Fixes</h1>";

// Include the functions
function getMatchDuration($age_division) {
    // Handle both formats: "KID 2" and "KID_2"
    if (strpos($age_division, 'KID 1') === 0 || strpos($age_division, 'KID 2') === 0 || 
        strpos($age_division, 'KID_1') === 0 || strpos($age_division, 'KID_2') === 0) {
        return 2; // 2 minutes
    } elseif (strpos($age_division, 'KID 3') === 0 || strpos($age_division, 'KID_3') === 0) {
        return 3; // 3 minutes
    } elseif (strpos($age_division, 'KID 4') === 0 || strpos($age_division, 'KID 5') === 0 ||
              strpos($age_division, 'KID_4') === 0 || strpos($age_division, 'KID_5') === 0) {
        return 4; // 4 minutes
    } else {
        return 5; // 5 minutes for adults and masters
    }
}

function generateKidsElimination($competitors) {
    $competitor_count = count($competitors);
    $matches = [];
    
    if ($competitor_count == 2) {
        // 2 person bracket: best of 3 format
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Match 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (if needed)',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 3,
            'round_label' => 'Match 3 (if needed)',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
    } elseif ($competitor_count == 3) {
        // 3 person bracket: loser of first match faces person on other side, winner fights in final
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Match 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (Loser vs 3rd)',
            'competitor1_id' => null, // Will be filled by loser of Match 1
            'competitor2_id' => $competitors[2]['id'],
            'competitor1_name' => 'Loser of Match 1',
            'competitor2_name' => $competitors[2]['name']
        ];
        $matches[] = [
            'round_number' => 3,
            'round_label' => 'Final',
            'competitor1_id' => null, // Will be filled by winner of Match 1
            'competitor2_id' => null,  // Will be filled by winner of Match 2
            'competitor1_name' => 'Winner of Match 1',
            'competitor2_name' => 'Winner of Match 2'
        ];
    } elseif ($competitor_count == 4) {
        // 4 person bracket: both winners from semi-final fight in final, both losers fight for bronze
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 2',
            'competitor1_id' => $competitors[2]['id'],
            'competitor2_id' => $competitors[3]['id'],
            'competitor1_name' => $competitors[2]['name'],
            'competitor2_name' => $competitors[3]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Bronze Medal Match',
            'competitor1_id' => null, // Will be filled by loser of Semi-Final 1
            'competitor2_id' => null,  // Will be filled by loser of Semi-Final 2
            'competitor1_name' => 'Loser of Semi-Final 1',
            'competitor2_name' => 'Loser of Semi-Final 2'
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Gold Medal Match',
            'competitor1_id' => null, // Will be filled by winner of Semi-Final 1
            'competitor2_id' => null,  // Will be filled by winner of Semi-Final 2
            'competitor1_name' => 'Winner of Semi-Final 1',
            'competitor2_name' => 'Winner of Semi-Final 2'
        ];
    } else {
        // 5 or more: winners bracket for gold, losers bracket for bronze
        $matches = generateComplexBracket($competitors);
    }
    
    return $matches;
}

function generateComplexBracket($competitors) {
    $matches = [];
    $competitor_count = count($competitors);
    
    // First round - all competitors fight
    $round1_matches = [];
    for ($i = 0; $i < $competitor_count; $i += 2) {
        if ($i + 1 < $competitor_count) {
            $round1_matches[] = [
                'round_number' => 1,
                'round_label' => 'Round 1 Match ' . (count($round1_matches) + 1),
                'competitor1_id' => $competitors[$i]['id'],
                'competitor2_id' => $competitors[$i + 1]['id'],
                'competitor1_name' => $competitors[$i]['name'],
                'competitor2_name' => $competitors[$i + 1]['name']
            ];
        } else {
            // Odd competitor gets a bye
            $round1_matches[] = [
                'round_number' => 1,
                'round_label' => 'Round 1 Match ' . (count($round1_matches) + 1) . ' (Bye)',
                'competitor1_id' => $competitors[$i]['id'],
                'competitor2_id' => null,
                'competitor1_name' => $competitors[$i]['name'],
                'competitor2_name' => 'Bye'
            ];
        }
    }
    
    $matches = array_merge($matches, $round1_matches);
    
    // Continue with winners bracket
    $remaining_count = ceil($competitor_count / 2);
    $round = 2;
    
    while ($remaining_count > 1) {
        $round_matches = [];
        for ($i = 0; $i < $remaining_count; $i += 2) {
            if ($i + 1 < $remaining_count) {
                $round_matches[] = [
                    'round_number' => $round,
                    'round_label' => 'Winners Round ' . $round . ' Match ' . (count($round_matches) + 1),
                    'competitor1_id' => null, // Will be filled by winners
                    'competitor2_id' => null,
                    'competitor1_name' => 'Winner of Previous Round',
                    'competitor2_name' => 'Winner of Previous Round'
                ];
            } else {
                // Odd competitor gets a bye
                $round_matches[] = [
                    'round_number' => $round,
                    'round_label' => 'Winners Round ' . $round . ' Match ' . (count($round_matches) + 1) . ' (Bye)',
                    'competitor1_id' => null,
                    'competitor2_id' => null,
                    'competitor1_name' => 'Winner of Previous Round',
                    'competitor2_name' => 'Bye'
                ];
            }
        }
        
        $matches = array_merge($matches, $round_matches);
        $remaining_count = ceil($remaining_count / 2);
        $round++;
    }
    
    // Add bronze medal match
    $matches[] = [
        'round_number' => $round,
        'round_label' => 'Bronze Medal Match',
        'competitor1_id' => null, // Will be filled by losers bracket winner
        'competitor2_id' => null,
        'competitor1_name' => 'Loser of Previous Round',
        'competitor2_name' => 'Loser of Previous Round'
    ];
    
    return $matches;
}

// Test 1: Check getMatchDuration function
echo "<h2>1. Testing getMatchDuration function:</h2>";
$test_divisions = ['KID 1', 'KID 2', 'KID 3', 'KID 4', 'KID 5', 'ADULT 18'];

foreach ($test_divisions as $division) {
    $duration = getMatchDuration($division);
    echo "Division: $division → Duration: $duration minutes<br>";
}

// Test 2: Test bracket generation with proper names
echo "<h2>2. Testing bracket generation with proper names:</h2>";

// Create mock competitors for testing
$mock_competitors = [
    ['id' => 1, 'name' => 'John Smith'],
    ['id' => 2, 'name' => 'Jane Doe'],
    ['id' => 3, 'name' => 'Bob Johnson'],
    ['id' => 4, 'name' => 'Alice Brown']
];

// Test 4-person bracket
echo "<h3>4-Person Bracket (KID 4):</h3>";
$matches_4 = generateKidsElimination(array_slice($mock_competitors, 0, 4));

echo "<table border='1'>";
echo "<tr><th>Round</th><th>Match</th><th>Competitor 1</th><th>Competitor 2</th><th>Duration</th></tr>";

foreach ($matches_4 as $match) {
    $duration = getMatchDuration('KID 4');
    echo "<tr>";
    echo "<td>" . $match['round_number'] . "</td>";
    echo "<td>" . $match['round_label'] . "</td>";
    echo "<td>" . ($match['competitor1_name'] ?? 'TBD') . "</td>";
    echo "<td>" . ($match['competitor2_name'] ?? 'TBD') . "</td>";
    echo "<td>" . $duration . " min</td>";
    echo "</tr>";
}

echo "</table>";

// Test 3: Test age ordering
echo "<h2>3. Testing age ordering:</h2>";

$test_matches = [
    ['age_division' => 'ADULT 18', 'round_number' => 1],
    ['age_division' => 'KID 2', 'round_number' => 1],
    ['age_division' => 'KID 5', 'round_number' => 1],
    ['age_division' => 'KID 1', 'round_number' => 1],
    ['age_division' => 'KID 3', 'round_number' => 1]
];

// Sort by age priority
usort($test_matches, function($a, $b) {
    $age_priority = [
        'KID 1' => 1, 'KID 2' => 2, 'KID 3' => 3, 'KID 4' => 4, 'KID 5' => 5, 'KID 6' => 6,
        'JUVENILE 16-17' => 7, 'ADULT 18' => 8, 'MASTER 30' => 9, 'MASTER 36' => 10
    ];
    
    $a_priority = $age_priority[$a['age_division']] ?? 10;
    $b_priority = $age_priority[$b['age_division']] ?? 10;
    
    return $a_priority - $b_priority;
});

echo "Age ordering test (should be KID 1, KID 2, KID 3, KID 5, ADULT 18):<br>";
foreach ($test_matches as $match) {
    echo "- " . $match['age_division'] . "<br>";
}

echo "<br>✅ All tests completed!";
?>
