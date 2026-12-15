<?php
// Debug match count issue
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

echo "<h1>Debug Match Count Issue</h1>";

// Test with a simple 2-person bracket
$test_competitors = [
    ['id' => 1, 'name' => 'Competitor 1'],
    ['id' => 2, 'name' => 'Competitor 2']
];

echo "<h2>Testing 2-person bracket generation:</h2>";

// Include the bracket generation functions
require_once 'index.php';

// Test generateKidsElimination for 2 competitors
$matches = generateKidsElimination($test_competitors, 'KID 2', 'FEATHER', 'male', 'White');

echo "<h3>Generated matches:</h3>";
echo "<p>Total matches: " . count($matches) . "</p>";

foreach ($matches as $i => $match) {
    echo "<div style='border: 1px solid #ccc; margin: 5px; padding: 10px;'>";
    echo "<strong>Match " . ($i + 1) . ":</strong><br>";
    echo "Round: " . $match['round_number'] . "<br>";
    echo "Label: " . $match['round_label'] . "<br>";
    echo "Competitor 1: " . ($match['competitor1_id'] ?: 'null') . " (" . ($match['competitor1_name'] ?: 'null') . ")<br>";
    echo "Competitor 2: " . ($match['competitor2_id'] ?: 'null') . " (" . ($match['competitor2_name'] ?: 'null') . ")<br>";
    echo "</div>";
}

echo "<br>✅ Debug completed!";
?>
