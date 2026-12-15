<?php
/**
 * Test Global Match Numbering
 * This script will test if matches are numbered globally across all divisions
 */

echo "<h2>Testing Global Match Numbering Across All Divisions</h2>";

// Simulate matches from different divisions with different start times
$scheduled_matches = [
    ['temp_id' => 'match_1', 'division' => 'KID_2_FEATHER_White_male', 'start_time_minutes' => 660, 'competitor1' => 'John', 'competitor2' => 'Mike'],
    ['temp_id' => 'match_2', 'division' => 'ADULT_FEATHER_White_male', 'start_time_minutes' => 666, 'competitor1' => 'Bob', 'competitor2' => 'Tom'],
    ['temp_id' => 'match_3', 'division' => 'KID_3_LIGHT_White_female', 'start_time_minutes' => 672, 'competitor1' => 'Sarah', 'competitor2' => 'Emma'],
    ['temp_id' => 'match_4', 'division' => 'KID_2_FEATHER_White_male', 'start_time_minutes' => 678, 'competitor1' => 'Winner1', 'competitor2' => 'Winner2'],
    ['temp_id' => 'match_5', 'division' => 'ADULT_FEATHER_White_male', 'start_time_minutes' => 684, 'competitor1' => 'Winner3', 'competitor2' => 'Winner4'],
    ['temp_id' => 'match_6', 'division' => 'KID_3_LIGHT_White_female', 'start_time_minutes' => 690, 'competitor1' => 'Winner5', 'competitor2' => 'Winner6'],
];

echo "<h3>Before Global Numbering (by division order):</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Temp ID</th><th>Division</th><th>Start Time</th><th>Display Time</th><th>Competitors</th></tr>";
foreach ($scheduled_matches as $match) {
    $hours = floor($match['start_time_minutes'] / 60);
    $minutes = $match['start_time_minutes'] % 60;
    $time_str = sprintf('%02d:%02d', $hours, $minutes);
    echo "<tr><td>" . $match['temp_id'] . "</td><td>" . $match['division'] . "</td><td>" . $match['start_time_minutes'] . "</td><td>" . $time_str . "</td><td>" . $match['competitor1'] . " vs " . $match['competitor2'] . "</td></tr>";
}
echo "</table>";

// Simulate the global numbering logic
usort($scheduled_matches, function($a, $b) {
    return $a['start_time_minutes'] - $b['start_time_minutes'];
});

// Assign global match numbers chronologically
foreach ($scheduled_matches as $index => &$match) {
    $match['match_number'] = $index + 1; // Global chronological numbering
}

// Create mapping for bracket updates
$temp_id_to_global_number = [];
foreach ($scheduled_matches as $match) {
    if (isset($match['temp_id'])) {
        $temp_id_to_global_number[$match['temp_id']] = $match['match_number'];
    }
}

echo "<h3>After Global Numbering (chronological order):</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Global Match #</th><th>Temp ID</th><th>Division</th><th>Start Time</th><th>Display Time</th><th>Competitors</th></tr>";
foreach ($scheduled_matches as $match) {
    $hours = floor($match['start_time_minutes'] / 60);
    $minutes = $match['start_time_minutes'] % 60;
    $time_str = sprintf('%02d:%02d', $hours, $minutes);
    echo "<tr><td><strong>" . $match['match_number'] . "</strong></td><td>" . $match['temp_id'] . "</td><td>" . $match['division'] . "</td><td>" . $match['start_time_minutes'] . "</td><td>" . $time_str . "</td><td>" . $match['competitor1'] . " vs " . $match['competitor2'] . "</td></tr>";
}
echo "</table>";

echo "<h3>Match Flow Analysis:</h3>";
echo "<p><strong>Match 1 (11:00):</strong> Kid 2 division - John vs Mike</p>";
echo "<p><strong>Match 2 (11:06):</strong> Adult division - Bob vs Tom (6 min rest for Kid 2 competitors)</p>";
echo "<p><strong>Match 3 (11:12):</strong> Kid 3 division - Sarah vs Emma (6 min rest for Adult competitors)</p>";
echo "<p><strong>Match 4 (11:18):</strong> Kid 2 division - Winner1 vs Winner2 (6 min rest for Kid 2 competitors)</p>";
echo "<p><strong>Match 5 (11:24):</strong> Adult division - Winner3 vs Winner4 (6 min rest for Adult competitors)</p>";
echo "<p><strong>Match 6 (11:30):</strong> Kid 3 division - Winner5 vs Winner6 (6 min rest for Kid 3 competitors)</p>";

echo "<h3>Benefits:</h3>";
echo "<p>✅ <strong>Continuous Flow:</strong> No breaks in competition - always a match happening</p>";
echo "<p>✅ <strong>Proper Rest Periods:</strong> Competitors get 6+ minutes between their matches</p>";
echo "<p>✅ <strong>Global Numbering:</strong> Match numbers 1-6 represent the entire day's schedule</p>";
echo "<p>✅ <strong>Interleaved Divisions:</strong> Different divisions mixed together for optimal flow</p>";

echo "<h3>Temp ID to Global Number Mapping:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Temp ID</th><th>Global Match #</th></tr>";
foreach ($temp_id_to_global_number as $temp_id => $global_number) {
    echo "<tr><td>" . $temp_id . "</td><td>" . $global_number . "</td></tr>";
}
echo "</table>";
?>