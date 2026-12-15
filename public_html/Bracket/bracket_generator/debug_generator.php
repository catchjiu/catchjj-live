<?php
// Debug the bracket generator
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

echo "<h1>Debug Bracket Generator</h1>";

// Include the functions from index.php
require_once 'index.php';

// Test 1: Check if we can get divisions
echo "<h2>1. Testing getAvailableDivisions:</h2>";
try {
    $divisions = getAvailableDivisions(3);
    echo "Found " . count($divisions) . " divisions<br>";
    if (count($divisions) > 0) {
        echo "First few divisions:<br>";
        for ($i = 0; $i < min(3, count($divisions)); $i++) {
            echo "- " . $divisions[$i]['display_name'] . " (" . $divisions[$i]['competitor_count'] . " competitors)<br>";
        }
    }
} catch (Exception $e) {
    echo "Error getting divisions: " . $e->getMessage() . "<br>";
}

// Test 2: Check if we can get competitors for a division
echo "<h2>2. Testing getCompetitorsForDivision:</h2>";
try {
    $competitors = getCompetitorsForDivision('KID 2', 'FEATHER (~27.2kg)', 'male', 'White');
    echo "Found " . count($competitors) . " competitors for KID 2 FEATHER Male White<br>";
    if (count($competitors) > 0) {
        echo "First competitor: " . $competitors[0]['name'] . "<br>";
    }
} catch (Exception $e) {
    echo "Error getting competitors: " . $e->getMessage() . "<br>";
}

// Test 3: Check if we can generate matches for a simple case
echo "<h2>3. Testing match generation:</h2>";
try {
    $mock_competitors = [
        ['id' => 1, 'name' => 'Test 1'],
        ['id' => 2, 'name' => 'Test 2']
    ];
    
    $matches = generateKidsElimination($mock_competitors);
    echo "Generated " . count($matches) . " matches for 2-person bracket<br>";
    foreach ($matches as $match) {
        echo "- " . $match['round_label'] . ": " . $match['competitor1_name'] . " vs " . $match['competitor2_name'] . "<br>";
    }
} catch (Exception $e) {
    echo "Error generating matches: " . $e->getMessage() . "<br>";
}

// Test 4: Check current database state
echo "<h2>4. Checking current database state:</h2>";
$check_query = "SELECT COUNT(*) as count FROM competition_match_schedule WHERE competition_id = 3";
$result = mysqli_query($link, $check_query);
$row = mysqli_fetch_assoc($result);
echo "Current matches in database: " . $row['count'] . "<br>";

// Test 5: Test the API endpoint
echo "<h2>5. Testing API endpoint:</h2>";
$api_url = "http://localhost/catchjj/Bracket/api/brackets.php?competition_id=3";
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json'
    ]
]);

$api_response = file_get_contents($api_url, false, $context);
if ($api_response === false) {
    echo "Error calling API<br>";
} else {
    $api_data = json_decode($api_response, true);
    echo "API Response: " . json_encode($api_data, JSON_PRETTY_PRINT) . "<br>";
}

echo "<br>✅ Debug completed!";
?>
