<?php
/**
 * Test script to verify API endpoints are working correctly
 * Access this file via browser: http://localhost/test_api_endpoints.php
 */

require_once 'db_config.php';

echo "<h1>API Endpoints Test</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    pre { background: #f5f5f5; padding: 10px; border: 1px solid #ddd; overflow-x: auto; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ccc; }
</style>";

// Test 1: Database Connection
echo "<div class='test-section'>";
echo "<h2>Test 1: Database Connection</h2>";
if ($link) {
    echo "<p class='success'>✓ Database connection successful</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
} else {
    echo "<p class='error'>✗ Database connection failed</p>";
    die();
}
echo "</div>";

// Test 2: Check Required Tables
echo "<div class='test-section'>";
echo "<h2>Test 2: Required Tables</h2>";
$requiredTables = ['users', 'active_memberships', 'bookings', 'classes', 'payment_history'];
$tablesExist = true;

foreach ($requiredTables as $table) {
    $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<p class='success'>✓ Table '$table' exists</p>";
    } else {
        echo "<p class='error'>✗ Table '$table' does NOT exist</p>";
        $tablesExist = false;
    }
}
echo "</div>";

// Test 3: Test Members API Endpoint
echo "<div class='test-section'>";
echo "<h2>Test 3: Members API Endpoint</h2>";
echo "<p class='info'>Testing: /api/members.php</p>";

$membersUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
              '://' . $_SERVER['HTTP_HOST'] . '/api/members.php';

$ch = curl_init($membersUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    echo "<p class='success'>✓ API endpoint returned HTTP 200</p>";
    $data = json_decode($response, true);
    if ($data && isset($data['success']) && $data['success']) {
        echo "<p class='success'>✓ API response is valid JSON with success=true</p>";
        $memberCount = isset($data['data']) ? count($data['data']) : 0;
        echo "<p>Members returned: $memberCount</p>";
        if ($memberCount > 0) {
            echo "<p class='info'>Sample member data:</p>";
            echo "<pre>" . json_encode($data['data'][0], JSON_PRETTY_PRINT) . "</pre>";
        }
    } else {
        echo "<p class='error'>✗ API response format is invalid</p>";
        echo "<pre>$response</pre>";
    }
} else {
    echo "<p class='error'>✗ API endpoint returned HTTP $httpCode</p>";
    echo "<pre>$response</pre>";
}
echo "</div>";

// Test 4: Test Member Profile API Endpoint
echo "<div class='test-section'>";
echo "<h2>Test 4: Member Profile API Endpoint</h2>";
echo "<p class='info'>Testing: /api/member-profile.php</p>";

// Get first member ID
$memberQuery = "SELECT id FROM users WHERE role IN ('member', 'student', 'adult', 'child') LIMIT 1";
$memberResult = mysqli_query($link, $memberQuery);
if ($memberResult && $memberRow = mysqli_fetch_assoc($memberResult)) {
    $testMemberId = $memberRow['id'];
    echo "<p class='info'>Testing with member ID: $testMemberId</p>";
    
    $profileUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . 
                  '://' . $_SERVER['HTTP_HOST'] . '/api/member-profile.php?id=' . $testMemberId;
    
    $ch = curl_init($profileUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        echo "<p class='success'>✓ API endpoint returned HTTP 200</p>";
        $data = json_decode($response, true);
        if ($data && isset($data['success']) && $data['success']) {
            echo "<p class='success'>✓ API response is valid JSON with success=true</p>";
            if (isset($data['member'])) {
                echo "<p class='success'>✓ Member data included</p>";
                echo "<p>Member: " . htmlspecialchars($data['member']['firstName'] . ' ' . $data['member']['lastName']) . "</p>";
            }
            if (isset($data['membership'])) {
                echo "<p class='success'>✓ Membership data included</p>";
            }
            if (isset($data['attendance'])) {
                echo "<p>Attendance records: " . count($data['attendance']) . "</p>";
            }
            if (isset($data['transactions'])) {
                echo "<p>Transaction records: " . count($data['transactions']) . "</p>";
            }
        } else {
            echo "<p class='error'>✗ API response format is invalid</p>";
            echo "<pre>" . htmlspecialchars($response) . "</pre>";
        }
    } else {
        echo "<p class='error'>✗ API endpoint returned HTTP $httpCode</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
} else {
    echo "<p class='error'>✗ No members found to test with</p>";
}
echo "</div>";

// Test 5: Sample Data Query
echo "<div class='test-section'>";
echo "<h2>Test 5: Sample Data Check</h2>";

$countQuery = "SELECT COUNT(*) as count FROM users WHERE role IN ('member', 'student', 'adult', 'child')";
$countResult = mysqli_query($link, $countQuery);
$countRow = mysqli_fetch_assoc($countResult);
echo "<p>Total members in database: " . $countRow['count'] . "</p>";

$activeQuery = "SELECT COUNT(*) as count FROM active_memberships WHERE end_date >= CURDATE()";
$activeResult = mysqli_query($link, $activeQuery);
$activeRow = mysqli_fetch_assoc($activeResult);
echo "<p>Active memberships: " . $activeRow['count'] . "</p>";

$attendanceQuery = "SELECT COUNT(*) as count FROM bookings WHERE attended = 1";
$attendanceResult = mysqli_query($link, $attendanceQuery);
$attendanceRow = mysqli_fetch_assoc($attendanceResult);
echo "<p>Total attendance records: " . $attendanceRow['count'] . "</p>";
echo "</div>";

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<ul>";
echo "<li>If all tests pass, your API endpoints are ready to use</li>";
echo "<li>Configure the React apps with the correct API base URL</li>";
echo "<li>Run the React apps and test the integration</li>";
echo "</ul>";

mysqli_close($link);
?>

