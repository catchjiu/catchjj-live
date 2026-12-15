<?php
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

// Check what's in the database
$query = "SELECT DISTINCT gender FROM competition_entries WHERE competition_id = 3 LIMIT 10";
$result = mysqli_query($link, $query);

echo "<h2>Gender values in database:</h2>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "Gender: '" . $row['gender'] . "'<br>";
}

// Test the formatDivisionName function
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

echo "<h2>Test formatDivisionName function:</h2>";
echo "Test 1: " . formatDivisionName('KID 2', 'FEATHER (~27.2kg)', 'male', 'White') . "<br>";
echo "Test 2: " . formatDivisionName('KID 2', 'FEATHER (~27.2kg)', 'malekg', 'White') . "<br>";
?>
