<?php
echo "Detailed Timing Debug\n";
echo "====================\n\n";

// Simulate the exact bracket generation logic
$competition_start_time = '11:00:00';
$start_time_parts = explode(':', $competition_start_time);
$competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];

echo "Competition start time: $competition_start_time\n";
echo "Competition start minutes: $competition_start_minutes\n\n";

// Simulate the match scheduling loop
$mat_times = array_fill(0, 1, 0); // 1 mat
$competitor_last_match = []; // Track when each competitor last fought
$match_counter = 1;

echo "Simulating match scheduling:\n";
echo "Initial mat_times: " . implode(', ', $mat_times) . "\n";
echo "Initial competitor_last_match: " . (empty($competitor_last_match) ? 'empty' : implode(', ', $competitor_last_match)) . "\n\n";

// Simulate first few matches
for ($i = 1; $i <= 3; $i++) {
    echo "--- Match $i ---\n";
    
    // Check if competitors need rest (simulate no competitors for first match)
    $competitor1_id = null;
    $competitor2_id = null;
    
    $earliest_start_time = 0;
    
    if ($competitor1_id && isset($competitor_last_match[$competitor1_id])) {
        $competitor1_last_relative = $competitor_last_match[$competitor1_id] - $competition_start_minutes;
        $earliest_start_time = max($earliest_start_time, $competitor1_last_relative + 2);
        echo "Competitor1 last relative: $competitor1_last_relative\n";
    }
    
    if ($competitor2_id && isset($competitor_last_match[$competitor2_id])) {
        $competitor2_last_relative = $competitor_last_match[$competitor2_id] - $competition_start_minutes;
        $earliest_start_time = max($earliest_start_time, $competitor2_last_relative + 2);
        echo "Competitor2 last relative: $competitor2_last_relative\n";
    }
    
    echo "Earliest start time: $earliest_start_time\n";
    
    // Find the best mat for this match
    $best_mat = 0;
    $best_time = PHP_INT_MAX;
    
    for ($mat = 0; $mat < 1; $mat++) {
        $mat_start_time = max($mat_times[$mat], $earliest_start_time);
        echo "Mat $mat start time: max($mat_times[$mat], $earliest_start_time) = $mat_start_time\n";
        if ($mat_start_time < $best_time) {
            $best_time = $mat_start_time;
            $best_mat = $mat;
        }
    }
    
    echo "Best time: $best_time\n";
    echo "Best mat: $best_mat\n";
    
    // Schedule the match
    $absolute_start_time = $competition_start_minutes + $best_time;
    echo "Absolute start time: $competition_start_minutes + $best_time = $absolute_start_time\n";
    
    $hours = floor($absolute_start_time / 60);
    $minutes = $absolute_start_time % 60;
    $time_str = sprintf('%02d:%02d', $hours, $minutes);
    echo "Converted to time: $time_str\n";
    
    // Update mat time and competitor last match time
    $match_duration = 2; // Kid 2 duration
    $mat_times[$best_mat] = $best_time + $match_duration;
    echo "Updated mat time: $mat_times[$best_mat]\n";
    
    if ($competitor1_id) {
        $competitor_last_match[$competitor1_id] = $absolute_start_time;
    }
    if ($competitor2_id) {
        $competitor_last_match[$competitor2_id] = $absolute_start_time;
    }
    
    echo "Mat times after update: " . implode(', ', $mat_times) . "\n";
    echo "Competitor last match after update: " . (empty($competitor_last_match) ? 'empty' : implode(', ', $competitor_last_match)) . "\n\n";
}

echo "Expected vs Actual:\n";
echo "Expected first match: 660 + 0 = 660 (11:00)\n";
echo "Actual first match: 790 (13:10)\n";
echo "Difference: 790 - 660 = 130 minutes (2 hours 10 minutes)\n";
?>

