<?php
/**
 * Test API endpoints
 */

echo "<h1>API Test</h1>";

// Test the brackets API
echo "<h2>Testing Brackets API</h2>";
$url = "http://localhost/catchjj/Bracket/api/brackets.php?action=list";
$response = file_get_contents($url);

if ($response === false) {
    echo "<p style='color: red;'>❌ Failed to get response from API</p>";
} else {
    echo "<p style='color: green;'>✅ API Response received</p>";
    echo "<h3>Response:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}

// Test competitions API
echo "<h2>Testing Competitions API</h2>";
$url = "http://localhost/catchjj/Bracket/api/brackets.php?action=competitions";
$response = file_get_contents($url);

if ($response === false) {
    echo "<p style='color: red;'>❌ Failed to get response from competitions API</p>";
} else {
    echo "<p style='color: green;'>✅ Competitions API Response received</p>";
    echo "<h3>Response:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}

// Test divisions API
echo "<h2>Testing Divisions API</h2>";
$url = "http://localhost/catchjj/Bracket/api/brackets.php?action=divisions";
$response = file_get_contents($url);

if ($response === false) {
    echo "<p style='color: red;'>❌ Failed to get response from divisions API</p>";
} else {
    echo "<p style='color: green;'>✅ Divisions API Response received</p>";
    echo "<h3>Response:</h3>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}
?>
