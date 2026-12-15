<?php
// Test the duration and rest period fixes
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

echo "<h1>Testing Duration and Rest Period Fixes</h1>";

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

function determineBracketType($age_division, $competitor_count) {
    if (strpos($age_division, 'KID') === 0) {
        return 'kids_elimination';
    } else {
        return 'single_elimination';
    }
}

function generateMatches($competitors, $bracket_type, $age_division) {
    if ($bracket_type === 'kids_elimination') {
        return generateKidsElimination($competitors);
    } else {
        return generateSingleElimination($competitors);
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

function generateSingleElimination($competitors) {
    // Similar to kids elimination but for adults
    return generateKidsElimination($competitors);
}

function scheduleAllMatches($all_matches, $competition_id) {
    $scheduled_matches = [];
    $start_time = 11 * 60; // 11:00 AM in minutes
    $current_time = $start_time;
    
    // Track competitor rest times (2-5 match breaks)
    $competitor_rest_times = [];
    $match_number = 1;
    
    // Create a queue of all matches to be scheduled
    $match_queue = $all_matches;
    $max_attempts = count($all_matches) * 3; // Prevent infinite loops
    $attempts = 0;
    
    while (!empty($match_queue) && $attempts < $max_attempts) {
        $attempts++;
        $scheduled_this_round = false;
        
        // Try to schedule matches from the queue
        for ($i = count($match_queue) - 1; $i >= 0; $i--) {
            $match = $match_queue[$i];
            $competitor1_id = $match['competitor1_id'];
            $competitor2_id = $match['competitor2_id'];
            
            // Check if competitors need rest time (2-5 match breaks)
            $can_schedule = true;
            if ($competitor1_id && isset($competitor_rest_times[$competitor1_id])) {
                if ($competitor_rest_times[$competitor1_id] > $match_number) {
                    $can_schedule = false;
                }
            }
            if ($competitor2_id && isset($competitor_rest_times[$competitor2_id])) {
                if ($competitor_rest_times[$competitor2_id] > $match_number) {
                    $can_schedule = false;
                }
            }
            
            // If competitors can schedule, do it
            if ($can_schedule) {
                $age_division = $match['age_division'];
                $match_duration = getMatchDuration($age_division);
                
                // Schedule the match
                $estimated_end = $current_time + $match_duration;
                
                $scheduled_match = $match;
                $scheduled_match['start_time_minutes'] = $current_time;
                $scheduled_match['duration_minutes'] = $match_duration;
                $scheduled_match['estimated_end_time_minutes'] = $estimated_end;
                $scheduled_match['match_number'] = $match_number;
                
                $scheduled_matches[] = $scheduled_match;
                
                // Update competitor rest times (2-5 match breaks)
                $rest_matches = rand(2, 5); // 2-5 match breaks
                if ($competitor1_id) {
                    $competitor_rest_times[$competitor1_id] = $match_number + $rest_matches;
                }
                if ($competitor2_id) {
                    $competitor_rest_times[$competitor2_id] = $match_number + $rest_matches;
                }
                
                $current_time = $estimated_end;
                $match_number++;
                
                // Remove this match from the queue
                array_splice($match_queue, $i, 1);
                $scheduled_this_round = true;
            }
        }
        
        // If no matches could be scheduled this round, break to prevent infinite loop
        if (!$scheduled_this_round) {
            break;
        }
    }
    
    // If there are still unscheduled matches, schedule them anyway (fallback)
    foreach ($match_queue as $match) {
        $age_division = $match['age_division'];
        $match_duration = getMatchDuration($age_division);
        
        $estimated_end = $current_time + $match_duration;
        
        $scheduled_match = $match;
        $scheduled_match['start_time_minutes'] = $current_time;
        $scheduled_match['duration_minutes'] = $match_duration;
        $scheduled_match['estimated_end_time_minutes'] = $estimated_end;
        $scheduled_match['match_number'] = $match_number;
        
        $scheduled_matches[] = $scheduled_match;
        
        $current_time = $estimated_end;
        $match_number++;
    }
    
    return $scheduled_matches;
}

// Test 1: Check getMatchDuration function
echo "<h2>1. Testing getMatchDuration function:</h2>";
$test_divisions = ['KID 1', 'KID 2', 'KID 3', 'KID 4', 'KID 5', 'ADULT 18'];

foreach ($test_divisions as $division) {
    $duration = getMatchDuration($division);
    echo "Division: $division → Duration: $duration minutes<br>";
}

// Test 2: Generate brackets and check duration
echo "<h2>2. Testing bracket generation with correct duration:</h2>";

// Create mock competitors for testing
$mock_competitors = [
    ['id' => 1, 'name' => 'Test Competitor 1'],
    ['id' => 2, 'name' => 'Test Competitor 2'],
    ['id' => 3, 'name' => 'Test Competitor 3'],
    ['id' => 4, 'name' => 'Test Competitor 4']
];

// Test different bracket sizes
$test_cases = [
    ['age_division' => 'KID 2', 'competitors' => array_slice($mock_competitors, 0, 2)],
    ['age_division' => 'KID 3', 'competitors' => array_slice($mock_competitors, 0, 3)],
    ['age_division' => 'KID 4', 'competitors' => array_slice($mock_competitors, 0, 4)],
    ['age_division' => 'ADULT 18', 'competitors' => array_slice($mock_competitors, 0, 2)]
];

$all_matches = [];
foreach ($test_cases as $test_case) {
    $age_division = $test_case['age_division'];
    $competitors = $test_case['competitors'];
    
    $competitor_count = count($competitors);
    $bracket_type = determineBracketType($age_division, $competitor_count);
    $matches = generateMatches($competitors, $bracket_type, $age_division);
    
    // Add division info to each match
    foreach ($matches as &$match) {
        $match['division_key'] = $age_division . '_test';
        $match['age_division'] = $age_division;
        $match['weight_class'] = 'TEST';
        $match['gender'] = 'male';
        $match['belt_level'] = 'White';
        $match['bracket_type'] = $bracket_type;
    }
    
    $all_matches = array_merge($all_matches, $matches);
    echo "Generated " . count($matches) . " matches for $age_division ($competitor_count competitors)<br>";
}

echo "Generated " . count($all_matches) . " total matches<br>";

// Test 3: Schedule matches and check duration
echo "<h2>3. Testing match scheduling with correct duration:</h2>";
$scheduled_matches = scheduleAllMatches($all_matches, 3);

echo "Scheduled " . count($scheduled_matches) . " matches<br>";

// Show first few matches with their details
echo "<table border='1'>";
echo "<tr><th>Match #</th><th>Division</th><th>Start Time</th><th>Duration</th><th>Competitors</th></tr>";

foreach (array_slice($scheduled_matches, 0, 10) as $match) {
    $start_hour = floor($match['start_time_minutes'] / 60);
    $start_minute = $match['start_time_minutes'] % 60;
    $start_time_formatted = sprintf("%02d:%02d", $start_hour, $start_minute);
    
    echo "<tr>";
    echo "<td>" . $match['match_number'] . "</td>";
    echo "<td>" . $match['age_division'] . "</td>";
    echo "<td>" . $start_time_formatted . "</td>";
    echo "<td>" . $match['duration_minutes'] . " min</td>";
    echo "<td>" . ($match['competitor1_id'] ? 'Competitor 1' : 'TBD') . " vs " . ($match['competitor2_id'] ? 'Competitor 2' : 'TBD') . "</td>";
    echo "</tr>";
}

echo "</table>";

// Test 4: Check if rest periods are being observed
echo "<h2>4. Checking rest periods:</h2>";
$competitor_matches = [];
foreach ($scheduled_matches as $match) {
    if ($match['competitor1_id']) {
        $competitor_matches[$match['competitor1_id']][] = $match['match_number'];
    }
    if ($match['competitor2_id']) {
        $competitor_matches[$match['competitor2_id']][] = $match['match_number'];
    }
}

foreach ($competitor_matches as $competitor_id => $match_numbers) {
    if (count($match_numbers) > 1) {
        sort($match_numbers);
        $gaps = [];
        for ($i = 1; $i < count($match_numbers); $i++) {
            $gaps[] = $match_numbers[$i] - $match_numbers[$i-1];
        }
        echo "Competitor $competitor_id: matches " . implode(', ', $match_numbers) . " (gaps: " . implode(', ', $gaps) . ")<br>";
    }
}

echo "<br>✅ All tests completed!";
?>
