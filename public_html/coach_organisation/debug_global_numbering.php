<?php
/**
 * Debug Global Match Numbering
 * This script will test if the global numbering is working correctly
 */

echo "<h2>Debug Global Match Numbering</h2>";

// Simulate bracket data with temp_id
$brackets = [
    'KID_2_FEATHER_White_male' => [
        'type' => 'single',
        'matches' => [
            [
                'temp_id' => 'match_0',
                'round' => 1,
                'competitor1' => ['name' => 'John Doe'],
                'competitor2' => ['name' => 'Jane Smith']
            ],
            [
                'temp_id' => 'match_1',
                'round' => 2,
                'competitor1' => null,
                'competitor2' => null
            ]
        ]
    ]
];

// Simulate match schedule with global numbering
$match_schedule = [
    [
        'temp_id' => 'match_0',
        'match_number' => 1,
        'start_time_minutes' => 660,
        'division' => 'KID_2_FEATHER_White_male'
    ],
    [
        'temp_id' => 'match_1',
        'match_number' => 3,
        'start_time_minutes' => 672,
        'division' => 'KID_2_FEATHER_White_male'
    ]
];

echo "<h3>Before Global Numbering:</h3>";
foreach ($brackets['KID_2_FEATHER_White_male']['matches'] as $match) {
    echo "<p>Match: temp_id=" . $match['temp_id'] . ", match_number=" . ($match['match_number'] ?? 'NOT SET') . "</p>";
}

// Simulate the global numbering fix
$temp_id_to_global_number = [];
foreach ($match_schedule as $match) {
    if (isset($match['temp_id'])) {
        $temp_id_to_global_number[$match['temp_id']] = $match['match_number'];
    }
}

echo "<h3>Temp ID to Global Number Mapping:</h3>";
foreach ($temp_id_to_global_number as $temp_id => $global_number) {
    echo "<p>$temp_id → $global_number</p>";
}

// Update the bracket structures with global match numbers
foreach ($brackets as $division_key => &$division_brackets) {
    if (isset($division_brackets['matches'])) {
        foreach ($division_brackets['matches'] as &$match) {
            if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                echo "<p>✅ Updated " . $match['temp_id'] . " → Match " . $match['match_number'] . "</p>";
            } else {
                echo "<p>❌ No mapping found for " . ($match['temp_id'] ?? 'NO_TEMP_ID') . "</p>";
            }
        }
    }
}

echo "<h3>After Global Numbering:</h3>";
foreach ($brackets['KID_2_FEATHER_White_male']['matches'] as $match) {
    echo "<p>Match: temp_id=" . $match['temp_id'] . ", match_number=" . ($match['match_number'] ?? 'NOT SET') . "</p>";
}

echo "<h3>JSON Output (what gets saved to database):</h3>";
echo "<pre>" . json_encode($brackets, JSON_PRETTY_PRINT) . "</pre>";
?>
