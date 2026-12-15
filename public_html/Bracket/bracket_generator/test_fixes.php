<?php
// Test the fixes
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

echo "<h1>Testing Bracket Generation Fixes</h1>";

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

function formatDivisionName($age_division, $weight_class, $gender, $belt_level = '') {
    $age_names = [
        'KID 1' => 'Kid 1',
        'KID 2' => 'Kid 2', 
        'KID 3' => 'Kid 3',
        'KID 4' => 'Kid 4',
        'KID 5' => 'Kid 5',
        'KID 6' => 'Kid 6',
        'JUVENILE 16-17' => 'Juvenile (16-17)',
        'ADULT 18' => 'Adult 18+',
        'MASTER 30' => 'Master 30+',
        'MASTER 36' => 'Master 36+'
    ];
    
    $age_name = $age_names[$age_division] ?? $age_division;
    $belt_part = $belt_level ? ' - ' . $belt_level : '';
    return $age_name . ' - ' . $weight_class . ' - ' . ucfirst($gender) . $belt_part;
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
            'competitor2_id' => $competitors[1]['id']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (if needed)',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id']
        ];
        $matches[] = [
            'round_number' => 3,
            'round_label' => 'Match 3 (if needed)',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id']
        ];
    } elseif ($competitor_count == 3) {
        // 3 person bracket: loser of first match faces person on other side, winner fights in final
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Match 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (Loser vs 3rd)',
            'competitor1_id' => null, // Will be filled by loser of Match 1
            'competitor2_id' => $competitors[2]['id']
        ];
        $matches[] = [
            'round_number' => 3,
            'round_label' => 'Final',
            'competitor1_id' => null, // Will be filled by winner of Match 1
            'competitor2_id' => null  // Will be filled by winner of Match 2
        ];
    } elseif ($competitor_count == 4) {
        // 4 person bracket: both winners from semi-final fight in final, both losers fight for bronze
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id']
        ];
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 2',
            'competitor1_id' => $competitors[2]['id'],
            'competitor2_id' => $competitors[3]['id']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Bronze Medal Match',
            'competitor1_id' => null, // Will be filled by loser of Semi-Final 1
            'competitor2_id' => null  // Will be filled by loser of Semi-Final 2
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Gold Medal Match',
            'competitor1_id' => null, // Will be filled by winner of Semi-Final 1
            'competitor2_id' => null  // Will be filled by winner of Semi-Final 2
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
                'competitor2_id' => $competitors[$i + 1]['id']
            ];
        } else {
            // Odd competitor gets a bye
            $round1_matches[] = [
                'round_number' => 1,
                'round_label' => 'Round 1 Match ' . (count($round1_matches) + 1) . ' (Bye)',
                'competitor1_id' => $competitors[$i]['id'],
                'competitor2_id' => null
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
                    'competitor2_id' => null
                ];
            } else {
                // Odd competitor gets a bye
                $round_matches[] = [
                    'round_number' => $round,
                    'round_label' => 'Winners Round ' . $round . ' Match ' . (count($round_matches) + 1) . ' (Bye)',
                    'competitor1_id' => null,
                    'competitor2_id' => null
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
        'competitor2_id' => null
    ];
    
    return $matches;
}

// Test 1: Check getMatchDuration function
echo "<h2>1. Testing getMatchDuration function:</h2>";
$test_divisions = ['KID 2', 'KID 3', 'KID 4', 'KID 5', 'ADULT 18'];

foreach ($test_divisions as $division) {
    $duration = getMatchDuration($division);
    echo "Division: $division → Duration: $duration minutes<br>";
}

// Test 2: Check formatDivisionName function
echo "<h2>2. Testing formatDivisionName function:</h2>";
echo "Test 1: " . formatDivisionName('KID 2', 'FEATHER (~27.2kg)', 'male', 'White') . "<br>";
echo "Test 2: " . formatDivisionName('KID 3', 'LIGHT (~36.3kg)', 'female', 'Blue') . "<br>";

// Test 3: Generate a small bracket and check duration
echo "<h2>3. Testing bracket generation with correct duration:</h2>";

// Simulate generating brackets for KID 2
$test_competitors = [
    ['id' => 1, 'name' => 'Test Competitor 1'],
    ['id' => 2, 'name' => 'Test Competitor 2']
];

$matches = generateKidsElimination($test_competitors);
echo "Generated " . count($matches) . " matches for 2-person bracket<br>";

foreach ($matches as $match) {
    echo "Round " . $match['round_number'] . ": " . $match['round_label'] . "<br>";
}

// Test 4: Check if duration is applied correctly
echo "<h2>4. Testing duration application:</h2>";
$age_division = 'KID 2';
$duration = getMatchDuration($age_division);
echo "KID 2 should have duration: $duration minutes<br>";

// Test 5: Check database for existing matches
echo "<h2>5. Checking existing matches in database:</h2>";
$query = "SELECT match_number, division_key, duration_minutes FROM competition_match_schedule WHERE competition_id = 3 ORDER BY match_number LIMIT 5";
$result = mysqli_query($link, $query);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1'>";
    echo "<tr><th>Match #</th><th>Division</th><th>Duration</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['match_number'] . "</td>";
        echo "<td>" . $row['division_key'] . "</td>";
        echo "<td>" . $row['duration_minutes'] . " min</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No matches found in database. Generate some brackets first!<br>";
}

// Test 6: Test bracket logic for different sizes
echo "<h2>6. Testing bracket logic for different sizes:</h2>";

// 4 person bracket
$competitors_4 = [
    ['id' => 1, 'name' => 'A'],
    ['id' => 2, 'name' => 'B'],
    ['id' => 3, 'name' => 'C'],
    ['id' => 4, 'name' => 'D']
];

$matches_4 = generateKidsElimination($competitors_4);
echo "4-person bracket generated " . count($matches_4) . " matches:<br>";
foreach ($matches_4 as $match) {
    echo "- " . $match['round_label'] . " (Round " . $match['round_number'] . ")<br>";
}

echo "<br>✅ All tests completed!";
?>
