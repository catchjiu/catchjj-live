<?php
/**
 * Test Bracket Viewer
 * Simple test to verify the bracket viewer is working
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Database connection - try multiple paths
$db_paths = [
    '../db_config.php',      // One level up
    '../../db_config.php',   // Two levels up
    '../../../db_config.php' // Three levels up
];

$db_loaded = false;
foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    die("Database configuration file not found. Tried paths: " . implode(', ', $db_paths));
}

// Test database connection
if (!isset($link) || !$link) {
    die("Database connection failed. Please check the configuration.");
}

// Test if we can access the bracket viewer
echo "<h1>Bracket Viewer Test</h1>";
echo "<p>Testing database connection and bracket data...</p>";

try {
    // Test database connection
    $query = "SELECT COUNT(*) as count FROM competitions";
    $result = mysqli_query($link, $query);
    
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Database connection successful. Found {$row['count']} competitions.</p>";
    } else {
        echo "<p>❌ Database query failed: " . mysqli_error($link) . "</p>";
    }
    
    // Test match data
    $query = "SELECT COUNT(*) as count FROM competition_match_schedule";
    $result = mysqli_query($link, $query);
    
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Found {$row['count']} matches in database.</p>";
    } else {
        echo "<p>❌ Matches query failed: " . mysqli_error($link) . "</p>";
    }
    
    // Test unique divisions
    $query = "SELECT COUNT(DISTINCT division_key) as count FROM competition_match_schedule";
    $result = mysqli_query($link, $query);
    
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>✅ Found {$row['count']} unique divisions in database.</p>";
    } else {
        echo "<p>❌ Divisions query failed: " . mysqli_error($link) . "</p>";
    }
    
    // Show sample match data
    $query = "SELECT * FROM competition_match_schedule LIMIT 5";
    $result = mysqli_query($link, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>Sample Match Data:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Match #</th><th>Division</th><th>Round</th><th>Duration</th><th>Status</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>{$row['match_number']}</td>";
            echo "<td>{$row['division_key']}</td>";
            echo "<td>{$row['round_label']}</td>";
            echo "<td>{$row['duration_minutes']} min</td>";
            echo "<td>{$row['result_type']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test if bracket viewer files exist
    $files_to_check = [
        'index.php',
        'css/main.css',
        'css/running-order.css',
        'css/bracket-display.css',
        'js/main.js',
        'js/running-order.js',
        'js/bracket-display.js',
        'components/running-order.php',
        'components/individual-brackets.php',
        'api/brackets.php'
    ];
    
    echo "<h2>File Check</h2>";
    foreach ($files_to_check as $file) {
        if (file_exists($file)) {
            echo "<p>✅ {$file} exists</p>";
        } else {
            echo "<p>❌ {$file} missing</p>";
        }
    }
    
    // Test bracket viewer access
    echo "<h2>Bracket Viewer Access</h2>";
    echo "<p><a href='index.php' target='_blank'>Open Bracket Viewer</a></p>";
    echo "<p><a href='index.php?view=running_order' target='_blank'>Open Running Order View</a></p>";
    echo "<p><a href='index.php?view=individual_brackets' target='_blank'>Open Individual Brackets View</a></p>";
    
    // Test API endpoints
    echo "<h2>API Endpoints</h2>";
    echo "<p><a href='api/brackets.php?action=list' target='_blank'>Test Brackets API</a></p>";
    echo "<p><a href='api/brackets.php?action=competitions' target='_blank'>Test Competitions API</a></p>";
    echo "<p><a href='api/brackets.php?action=stats' target='_blank'>Test Stats API</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Complete</h2>";
echo "<p>If all tests pass, your bracket viewer should be working correctly!</p>";
?>
