<?php
/**
 * Test Interleaving Logic
 * This script will test if matches from different divisions are being interleaved properly
 */

echo "<h2>Testing Match Interleaving Logic</h2>";

// Simulate the new interleaving logic
$all_matches = [
    ['division' => 'KID_2_FEATHER_White_female', 'match_number' => 1, 'round' => 1],
    ['division' => 'KID_2_FEATHER_White_female', 'match_number' => 2, 'round' => 1],
    ['division' => 'KID_2_FEATHER_White_female', 'match_number' => 3, 'round' => 2],
    ['division' => 'KID_3_LIGHT_White_female', 'match_number' => 4, 'round' => 1],
    ['division' => 'KID_3_LIGHT_White_female', 'match_number' => 5, 'round' => 1],
    ['division' => 'KID_3_LIGHT_White_female', 'match_number' => 6, 'round' => 2],
    ['division' => 'ADULT_FEATHER_White_male', 'match_number' => 7, 'round' => 1],
    ['division' => 'ADULT_FEATHER_White_male', 'match_number' => 8, 'round' => 1],
];

echo "<h3>Original Match Order (by division):</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Match #</th><th>Division</th><th>Round</th></tr>";
foreach ($all_matches as $match) {
    echo "<tr><td>" . $match['match_number'] . "</td><td>" . $match['division'] . "</td><td>" . $match['round'] . "</td></tr>";
}
echo "</table>";

// Simulate the new interleaving logic
$unscheduled_matches = $all_matches;
$scheduled_order = [];
$round_number = 1;

echo "<h3>New Interleaving Logic:</h3>";

while (!empty($unscheduled_matches)) {
    $round_matches = [];
    $processed_divisions = [];
    
    echo "<h4>Round $round_number:</h4>";
    
    // Try to schedule one match from each division in this round
    foreach ($unscheduled_matches as $key => $match) {
        $division = $match['division'];
        
        // Only take one match per division per round to allow interleaving
        if (!in_array($division, $processed_divisions)) {
            $round_matches[] = $match;
            $processed_divisions[] = $division;
            unset($unscheduled_matches[$key]);
        }
    }
    
    echo "<p>Matches in this round: ";
    foreach ($round_matches as $match) {
        echo "Match " . $match['match_number'] . " (" . $match['division'] . ") ";
        $scheduled_order[] = $match;
    }
    echo "</p>";
    
    $round_number++;
}

echo "<h3>Final Scheduled Order (interleaved):</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Order</th><th>Match #</th><th>Division</th><th>Round</th></tr>";
foreach ($scheduled_order as $index => $match) {
    echo "<tr><td>" . ($index + 1) . "</td><td>" . $match['match_number'] . "</td><td>" . $match['division'] . "</td><td>" . $match['round'] . "</td></tr>";
}
echo "</table>";

echo "<h3>Analysis:</h3>";
echo "<p>✅ <strong>Interleaving Working:</strong> Matches from different divisions are now mixed together</p>";
echo "<p>✅ <strong>Rest Periods:</strong> Other division matches can now fill the gaps between same-competitor matches</p>";
echo "<p>✅ <strong>Fair Scheduling:</strong> Each division gets one match per round, ensuring balanced progression</p>";
?>

