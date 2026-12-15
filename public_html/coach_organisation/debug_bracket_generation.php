<?php
echo "Debugging Bracket Generation Logic\n";
echo "==================================\n\n";

// Simulate the exact logic from generateCompleteMatchSchedule
$competition_start_time = '11:00:00';
echo "Competition start time: $competition_start_time\n";

// Convert competition start time to minutes from midnight
$start_time_parts = explode(':', $competition_start_time);
$competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];

echo "Parsed parts: " . implode(', ', $start_time_parts) . "\n";
echo "Competition start minutes: $competition_start_minutes\n";

// Simulate match scheduling
$mat_times = array_fill(0, 1, 0); // 1 mat
$best_time = 0; // First match starts at time 0
$match_duration = 2; // 2 minutes for Kid 2

echo "\nMatch scheduling simulation:\n";
echo "Best time (relative): $best_time\n";
echo "Match duration: $match_duration\n";

// This is the key calculation
$absolute_start_time = $competition_start_minutes + $best_time;
echo "Absolute start time: $competition_start_minutes + $best_time = $absolute_start_time\n";

// Convert to time format
$hours = floor($absolute_start_time / 60);
$minutes = $absolute_start_time % 60;
$time_str = sprintf('%02d:%02d', $hours, $minutes);
echo "Converted to time: $time_str\n";

// Test what happens with the actual stored value
echo "\nTesting with stored value 790:\n";
$stored_time = 790;
$hours = floor($stored_time / 60);
$minutes = $stored_time % 60;
$time_str = sprintf('%02d:%02d', $hours, $minutes);
echo "790 minutes = $time_str\n";

// Calculate what the relative time should be
$relative_time = $stored_time - $competition_start_minutes;
echo "Relative time: $stored_time - $competition_start_minutes = $relative_time\n";

// Test the formatMatchTime function
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    // Convert competition start time to minutes from midnight
    $start_time_parts = explode(':', $competition_start_time);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    
    // If offset_minutes is greater than competition start time, it's likely an absolute time
    // Convert it to relative time
    if ($offset_minutes > $competition_start_minutes) {
        $offset_minutes = $offset_minutes - $competition_start_minutes;
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}

echo "\nformatMatchTime test:\n";
echo "formatMatchTime('11:00:00', 790) = " . formatMatchTime('11:00:00', 790) . "\n";
echo "formatMatchTime('11:00:00', 10) = " . formatMatchTime('11:00:00', 10) . "\n";
?>

