<?php
/**
 * Debug Bracket Structure
 * This script will test if bracket structures have proper match_number fields
 */

echo "<h2>Debug Bracket Structure</h2>";

// Simulate bracket generation
$brackets = [
    'KID_2_FEATHER_White_male' => [
        'type' => 'double',
        'winners_bracket' => [
            'matches' => [
                [
                    'temp_id' => 'match_1',
                    'match_number' => 8, // Original number
                    'round' => 1,
                    'competitor1' => ['id' => 1, 'name' => 'John'],
                    'competitor2' => ['id' => 2, 'name' => 'Mike']
                ],
                [
                    'temp_id' => 'match_2', 
                    'match_number' => 9, // Original number
                    'round' => 1,
                    'competitor1' => ['id' => 3, 'name' => 'Bob'],
                    'competitor2' => ['id' => 4, 'name' => 'Tom']
                ]
            ]
        ],
        'losers_bracket' => [
            'matches' => [
                [
                    'temp_id' => 'losers_match_1',
                    'match_number' => 10, // Original number
                    'round' => 'losers_1',
                    'competitor1' => null,
                    'competitor2' => null
                ]
            ]
        ]
    ]
];

echo "<h3>Before Global Numbering Update:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Division</th><th>Bracket</th><th>Temp ID</th><th>Match Number</th><th>Round</th></tr>";

foreach ($brackets as $division => $division_brackets) {
    if (isset($division_brackets['winners_bracket']['matches'])) {
        foreach ($division_brackets['winners_bracket']['matches'] as $match) {
            echo "<tr><td>$division</td><td>Winners</td><td>" . $match['temp_id'] . "</td><td>" . $match['match_number'] . "</td><td>" . $match['round'] . "</td></tr>";
        }
    }
    if (isset($division_brackets['losers_bracket']['matches'])) {
        foreach ($division_brackets['losers_bracket']['matches'] as $match) {
            echo "<tr><td>$division</td><td>Losers</td><td>" . $match['temp_id'] . "</td><td>" . $match['match_number'] . "</td><td>" . $match['round'] . "</td></tr>";
        }
    }
}
echo "</table>";

// Simulate the global numbering update
$temp_id_to_global_number = [
    'match_1' => 1,
    'match_2' => 2, 
    'losers_match_1' => 3
];

// Update the bracket structures with global match numbers
foreach ($brackets as $division_key => &$division_brackets) {
    if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
        // Update winners bracket
        if (isset($division_brackets['winners_bracket']['matches'])) {
            foreach ($division_brackets['winners_bracket']['matches'] as &$match) {
                if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                    $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                } else {
                    // Fallback: use original match_number if temp_id mapping fails
                    $match['match_number'] = $match['match_number'] ?? 0;
                }
            }
        }
        
        // Update losers bracket
        if (isset($division_brackets['losers_bracket']['matches'])) {
            foreach ($division_brackets['losers_bracket']['matches'] as &$match) {
                if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                    $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                } else {
                    // Fallback: use original match_number if temp_id mapping fails
                    $match['match_number'] = $match['match_number'] ?? 0;
                }
            }
        }
    }
}

echo "<h3>After Global Numbering Update:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Division</th><th>Bracket</th><th>Temp ID</th><th>Match Number</th><th>Round</th><th>Status</th></tr>";

foreach ($brackets as $division => $division_brackets) {
    if (isset($division_brackets['winners_bracket']['matches'])) {
        foreach ($division_brackets['winners_bracket']['matches'] as $match) {
            $status = isset($match['match_number']) && $match['match_number'] > 0 ? '✅' : '❌';
            echo "<tr><td>$division</td><td>Winners</td><td>" . $match['temp_id'] . "</td><td>" . $match['match_number'] . "</td><td>" . $match['round'] . "</td><td>$status</td></tr>";
        }
    }
    if (isset($division_brackets['losers_bracket']['matches'])) {
        foreach ($division_brackets['losers_bracket']['matches'] as $match) {
            $status = isset($match['match_number']) && $match['match_number'] > 0 ? '✅' : '❌';
            echo "<tr><td>$division</td><td>Losers</td><td>" . $match['temp_id'] . "</td><td>" . $match['match_number'] . "</td><td>" . $match['round'] . "</td><td>$status</td></tr>";
        }
    }
}
echo "</table>";

echo "<h3>Test View Brackets Logic:</h3>";
$matches = $brackets['KID_2_FEATHER_White_male']['winners_bracket']['matches'];
$match_schedule = [
    ['match_number' => 1, 'start_time_minutes' => 660],
    ['match_number' => 2, 'start_time_minutes' => 666],
    ['match_number' => 3, 'start_time_minutes' => 672]
];

$earliest_time = PHP_INT_MAX;
foreach ($matches as $match) {
    // Check if match has a valid match_number
    if (isset($match['match_number']) && $match['match_number'] > 0) {
        foreach ($match_schedule as $scheduled_match) {
            if ($scheduled_match['match_number'] == $match['match_number']) {
                $earliest_time = min($earliest_time, $scheduled_match['start_time_minutes']);
                break;
            }
        }
    }
}

if ($earliest_time < PHP_INT_MAX) {
    $hours = floor($earliest_time / 60);
    $minutes = $earliest_time % 60;
    $time_str = sprintf('%02d:%02d', $hours, $minutes);
    echo "<p>✅ <strong>Earliest time found:</strong> $time_str ($earliest_time minutes)</p>";
} else {
    echo "<p>❌ <strong>No earliest time found</strong> - this would cause the warning</p>";
}
?>

