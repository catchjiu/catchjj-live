<?php
/**
 * Debug Database Connection
 * Test database connection and data retrieval
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h1>Database Connection Debug</h1>";

// Test database connection - try multiple paths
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
    echo "<p style='color: red;'>❌ Database config file not found!</p>";
    echo "<p>Tried paths: " . implode(', ', $db_paths) . "</p>";
    exit;
}

echo "<h2>1. Database Connection Test</h2>";
if (!isset($link) || !$link) {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
    echo "<p>Error: " . (isset($link) ? mysqli_error($link) : 'No connection object') . "</p>";
    exit;
} else {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
}

echo "<h2>2. Test Basic Queries</h2>";

// Test competitions table
$query = "SELECT COUNT(*) as count FROM competitions";
$result = mysqli_query($link, $query);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✅ Competitions table: {$row['count']} records</p>";
} else {
    echo "<p style='color: red;'>❌ Competitions query failed: " . mysqli_error($link) . "</p>";
}

// Test competition_match_schedule table
$query = "SELECT COUNT(*) as count FROM competition_match_schedule";
$result = mysqli_query($link, $query);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    echo "<p>✅ Competition Match Schedule table: {$row['count']} records</p>";
} else {
    echo "<p style='color: red;'>❌ Competition Match Schedule query failed: " . mysqli_error($link) . "</p>";
}

echo "<h2>3. Test Bracket Data Query</h2>";

// Test the actual query used by the bracket viewer
$query = "
    SELECT DISTINCT 
        cms.division_key,
        cms.competition_id,
        c.name as competition_name,
        c.date as competition_date,
        c.location as competition_location,
        c.status as competition_status
    FROM competition_match_schedule cms
    LEFT JOIN competitions c ON cms.competition_id = c.id
    ORDER BY c.date DESC, cms.division_key
    LIMIT 5
";

$result = mysqli_query($link, $query);
if ($result) {
    echo "<p style='color: green;'>✅ Bracket query successful!</p>";
    echo "<p>Found " . mysqli_num_rows($result) . " divisions</p>";
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Competition ID</th><th>Division Key</th><th>Competition Name</th><th>Date</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>{$row['competition_id']}</td>";
        echo "<td>{$row['division_key']}</td>";
        echo "<td>{$row['competition_name']}</td>";
        echo "<td>{$row['competition_date']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ Bracket query failed: " . mysqli_error($link) . "</p>";
}

echo "<h2>4. Test API Endpoint</h2>";
echo "<p><a href='api/brackets.php?action=list' target='_blank'>Test Brackets API</a></p>";
echo "<p><a href='api/brackets.php?action=competitions' target='_blank'>Test Competitions API</a></p>";

echo "<h2>5. Test Main Bracket Viewer</h2>";
echo "<p><a href='index.php' target='_blank'>Open Bracket Viewer</a></p>";

echo "<h2>Debug Complete</h2>";
?>
