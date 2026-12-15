<?php
// Debug server response for bracket generation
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

echo "<h1>Debug Server Response</h1>";

// Simulate the POST request that the JavaScript makes
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['action'] = 'generate_all_brackets';
$_POST['competition_id'] = '3';

// Mock divisions data
$mock_divisions = [
    [
        'age_division' => 'KID 2',
        'weight_class' => 'FEATHER (~27.2kg)',
        'gender' => 'male',
        'belt_level' => 'White',
        'competitor_count' => 5
    ],
    [
        'age_division' => 'KID 3',
        'weight_class' => 'FEATHER (~31.8kg)',
        'gender' => 'male',
        'belt_level' => 'White',
        'competitor_count' => 6
    ]
];

$_POST['divisions'] = json_encode($mock_divisions);

echo "<h2>1. Testing generateAllBrackets function directly:</h2>";

try {
    // Include the functions
    require_once 'index.php';
    
    // Call the function directly
    $result = generateAllBrackets(3, $mock_divisions);
    echo "Result: " . json_encode($result, JSON_PRETTY_PRINT) . "<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: " . $e->getTraceAsString() . "<br>";
}

echo "<h2>2. Testing the actual POST handling:</h2>";

// Capture output
ob_start();

try {
    // Simulate the actual request handling from index.php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'generate_all_brackets') {
            $competition_id = (int)$_POST['competition_id'];
            $divisions = json_decode($_POST['divisions'], true);
            
            if (!$divisions) {
                throw new Exception('Invalid divisions data');
            }
            
            $result = generateAllBrackets($competition_id, $divisions);
            
            header('Content-Type: application/json');
            echo json_encode($result);
        }
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$output = ob_get_clean();
echo "Raw output: " . htmlspecialchars($output) . "<br>";

// Try to decode the JSON
$decoded = json_decode($output, true);
if ($decoded === null) {
    echo "JSON decode error: " . json_last_error_msg() . "<br>";
} else {
    echo "Decoded JSON: " . json_encode($decoded, JSON_PRETTY_PRINT) . "<br>";
}

echo "<br>✅ Debug completed!";
?>
