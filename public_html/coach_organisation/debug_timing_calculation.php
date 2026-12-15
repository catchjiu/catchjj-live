<?php
echo "Testing time calculation:\n";

$competition_start = '11:00:00';
$start_parts = explode(':', $competition_start);
$competition_start_minutes = ($start_parts[0] * 60) + $start_parts[1];

echo "Competition start minutes: " . $competition_start_minutes . "\n";

$match_offset = 10;
$absolute_time = $competition_start_minutes + $match_offset;

echo "Absolute time (10 min offset): " . $absolute_time . "\n";

$hours = floor($absolute_time / 60);
$minutes = $absolute_time % 60;

echo "Converted to time: " . sprintf('%02d:%02d', $hours, $minutes) . "\n";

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

echo "\nTesting formatMatchTime function:\n";
echo "Relative time (10 min offset): " . formatMatchTime('11:00:00', 10) . "\n";
echo "Absolute time (670 min): " . formatMatchTime('11:00:00', 670) . "\n";
echo "Absolute time (680 min): " . formatMatchTime('11:00:00', 680) . "\n";
?>

