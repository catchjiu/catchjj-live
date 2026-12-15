<?php
// Test the complete fixes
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

echo "<h1>Testing Complete Fixes</h1>";

// Clear existing data
echo "<h2>1. Clearing existing data:</h2>";
$clear_query = "DELETE FROM competition_match_schedule WHERE competition_id = 3";
if (mysqli_query($link, $clear_query)) {
    echo "✅ Database cleared successfully<br>";
} else {
    echo "❌ Error clearing database: " . mysqli_error($link) . "<br>";
}

// Test bracket generation
echo "<h2>2. Testing bracket generation:</h2>";

// Include the functions
function getMatchDuration($age_division) {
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
            'competitor1_id' => null,
            'competitor2_id' => null,
            'competitor1_name' => 'Loser of Semi-Final 1',
            'competitor2_name' => 'Loser of Semi-Final 2'
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Gold Medal Match',
            'competitor1_id' => null,
            'competitor2_id' => null,
            'competitor1_name' => 'Winner of Semi-Final 1',
            'competitor2_name' => 'Winner of Semi-Final 2'
        ];
    }
    
    return $matches;
}

function generateSingleElimination($competitors) {
    return generateKidsElimination($competitors);
}

function scheduleAllMatches($all_matches, $competition_id) {
    $scheduled_matches = [];
    $start_time = 11 * 60; // 11:00 AM in minutes
    $current_time = $start_time;
    
    // Sort matches by age division priority
    usort($all_matches, function($a, $b) {
        $age_priority = [
            'KID 1' => 1, 'KID 2' => 2, 'KID 3' => 3, 'KID 4' => 4, 'KID 5' => 5, 'KID 6' => 6,
            'JUVENILE 16-17' => 7, 'ADULT 18' => 8, 'MASTER 30' => 9, 'MASTER 36' => 10
        ];
        
        $a_priority = $age_priority[$a['age_division']] ?? 10;
        $b_priority = $age_priority[$b['age_division']] ?? 10;
        
        return $a_priority - $b_priority;
    });
    
    $match_number = 1;
    
    foreach ($all_matches as $match) {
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

// Create test data
$test_divisions = [
    ['age_division' => 'KID 2', 'weight_class' => 'FEATHER (~27.2kg)', 'gender' => 'male', 'belt_level' => 'White'],
    ['age_division' => 'KID 4', 'weight_class' => 'LIGHT (~40.8kg)', 'gender' => 'male', 'belt_level' => 'White'],
    ['age_division' => 'ADULT 18', 'weight_class' => 'FEATHER (~70.0kg)', 'gender' => 'male', 'belt_level' => 'White']
];

$all_matches = [];
foreach ($test_divisions as $division) {
    $mock_competitors = [
        ['id' => 1, 'name' => 'Test Competitor 1'],
        ['id' => 2, 'name' => 'Test Competitor 2'],
        ['id' => 3, 'name' => 'Test Competitor 3'],
        ['id' => 4, 'name' => 'Test Competitor 4']
    ];
    
    $competitor_count = $division['age_division'] === 'KID 4' ? 4 : 2;
    $competitors = array_slice($mock_competitors, 0, $competitor_count);
    
    $bracket_type = determineBracketType($division['age_division'], $competitor_count);
    $matches = generateMatches($competitors, $bracket_type, $division['age_division']);
    
    // Add division info to each match
    foreach ($matches as &$match) {
        $match['division_key'] = $division['age_division'] . '_' . $division['weight_class'] . '_' . $division['gender'] . '_' . $division['belt_level'];
        $match['age_division'] = $division['age_division'];
        $match['weight_class'] = $division['weight_class'];
        $match['gender'] = $division['gender'];
        $match['belt_level'] = $division['belt_level'];
        $match['bracket_type'] = $bracket_type;
    }
    
    $all_matches = array_merge($all_matches, $matches);
    echo "Generated " . count($matches) . " matches for " . $division['age_division'] . "<br>";
}

// Schedule matches
$scheduled_matches = scheduleAllMatches($all_matches, 3);

// Save to database
echo "<h2>3. Saving to database:</h2>";
$match_number = 1;

foreach ($scheduled_matches as $match) {
    $query = "
        INSERT INTO competition_match_schedule 
        (competition_id, division_key, round_number, match_number, round_label,
         competitor1_id, competitor2_id, competitor1_name, competitor2_name,
         start_time_minutes, duration_minutes, estimated_end_time_minutes, bracket_type, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ";
    
    $stmt = mysqli_prepare($link, $query);
    
    $competition_id = 3;
    $division_key = $match['division_key'];
    $round_number = $match['round_number'];
    $round_label = $match['round_label'];
    $competitor1_id = $match['competitor1_id'];
    $competitor2_id = $match['competitor2_id'];
    $competitor1_name = $match['competitor1_name'] ?? null;
    $competitor2_name = $match['competitor2_name'] ?? null;
    $start_time_minutes = $match['start_time_minutes'];
    $duration_minutes = $match['duration_minutes'];
    $estimated_end_time_minutes = $match['estimated_end_time_minutes'];
    $bracket_type = $match['bracket_type'];
    
    mysqli_stmt_bind_param($stmt, 'isiiisssiiis',
        $competition_id,
        $division_key,
        $round_number,
        $match_number,
        $round_label,
        $competitor1_id,
        $competitor2_id,
        $competitor1_name,
        $competitor2_name,
        $start_time_minutes,
        $duration_minutes,
        $estimated_end_time_minutes,
        $bracket_type
    );
    
    if (mysqli_stmt_execute($stmt)) {
        echo "✅ Match $match_number saved<br>";
    } else {
        echo "❌ Error saving match $match_number: " . mysqli_error($link) . "<br>";
    }
    
    mysqli_stmt_close($stmt);
    $match_number++;
}

// Check results
echo "<h2>4. Checking results:</h2>";
$check_query = "SELECT match_number, age_division, start_time_minutes, duration_minutes, competitor1_name, competitor2_name FROM competition_match_schedule WHERE competition_id = 3 ORDER BY match_number";
$result = mysqli_query($link, $check_query);

echo "<table border='1'>";
echo "<tr><th>Match #</th><th>Age Division</th><th>Start Time</th><th>Duration</th><th>Competitor 1</th><th>Competitor 2</th></tr>";

while ($row = mysqli_fetch_assoc($result)) {
    $start_hour = floor($row['start_time_minutes'] / 60);
    $start_minute = $row['start_time_minutes'] % 60;
    $start_time_formatted = sprintf("%02d:%02d", $start_hour, $start_minute);
    
    echo "<tr>";
    echo "<td>" . $row['match_number'] . "</td>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $start_time_formatted . "</td>";
    echo "<td>" . $row['duration_minutes'] . " min</td>";
    echo "<td>" . $row['competitor1_name'] . "</td>";
    echo "<td>" . $row['competitor2_name'] . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<br>✅ All tests completed!";
?>
