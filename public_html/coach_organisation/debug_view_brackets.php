<?php
// Debug script to identify the 500 error in view_brackets.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug: View Brackets 500 Error</h2>";

// Test 1: Basic PHP functionality
echo "<h3>1. Basic PHP Test</h3>";
echo "✅ PHP is working<br>";

// Test 2: Session check
echo "<h3>2. Session Check</h3>";
session_start();
echo "Session ID: " . session_id() . "<br>";
if (isset($_SESSION["id"])) {
    echo "✅ User ID: " . $_SESSION["id"] . "<br>";
    echo "✅ Role: " . ($_SESSION["role"] ?? 'not set') . "<br>";
} else {
    echo "❌ No user session found<br>";
}

// Test 3: Database connection
echo "<h3>3. Database Connection</h3>";
require_once '../db_config.php';
if (isset($link) && $link) {
    echo "✅ Database connected<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit;
}

// Test 4: Check if competition exists
echo "<h3>4. Competition Check</h3>";
$competition_id = 3;
$stmt = $link->prepare("SELECT id, name, date, location, status, start_time FROM competitions WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $competition = $result->fetch_assoc();
        echo "✅ Competition found: " . htmlspecialchars($competition['name']) . "<br>";
    } else {
        echo "❌ Competition ID 3 not found<br>";
    }
    mysqli_stmt_close($stmt);
} else {
    echo "❌ Error preparing competition statement: " . mysqli_error($link) . "<br>";
}

// Test 5: Check brackets data
echo "<h3>5. Brackets Data Check</h3>";
$brackets = [];
$stmt = $link->prepare("SELECT division_key, bracket_data FROM competition_brackets WHERE competition_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $brackets[$row['division_key']] = json_decode($row['bracket_data'], true);
    }
    echo "✅ Found " . count($brackets) . " brackets<br>";
    
    if (!empty($brackets)) {
        echo "<h4>Bracket Details:</h4>";
        foreach ($brackets as $key => $data) {
            echo "<strong>Key:</strong> " . htmlspecialchars($key) . "<br>";
            echo "<strong>Type:</strong> " . ($data['type'] ?? 'single') . "<br>";
            
            // Count matches based on bracket type
            $match_count = 0;
            if (isset($data['type']) && $data['type'] === 'double') {
                // Double elimination: count matches from winners bracket
                $match_count = count($data['winners_bracket']['matches'] ?? []);
                echo "<strong>Double Elimination - Winners Bracket Matches:</strong> " . $match_count . "<br>";
            } else {
                // Single elimination: count matches directly
                $match_count = count($data['matches'] ?? []);
                echo "<strong>Single Elimination - Matches:</strong> " . $match_count . "<br>";
            }
            
            // Check if data structure is valid
            if (isset($data['matches']) || isset($data['winners_bracket'])) {
                echo "✅ Valid bracket structure<br>";
            } else {
                echo "❌ Invalid bracket structure<br>";
                echo "<pre>" . print_r($data, true) . "</pre>";
            }
            echo "<hr>";
        }
    }
    mysqli_stmt_close($stmt);
} else {
    echo "❌ Error preparing brackets statement: " . mysqli_error($link) . "<br>";
}

// Test 6: Check match schedule
echo "<h3>6. Match Schedule Check</h3>";
$match_schedule = [];
$stmt = $link->prepare("
    SELECT * FROM competition_match_schedule 
    WHERE competition_id = ? 
    ORDER BY start_time_minutes ASC
");
if ($stmt) {
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $match_schedule[] = $row;
    }
    echo "✅ Found " . count($match_schedule) . " scheduled matches<br>";
    mysqli_stmt_close($stmt);
} else {
    echo "❌ Error preparing match schedule statement: " . mysqli_error($link) . "<br>";
}

// Test 7: Memory usage
echo "<h3>7. Memory Usage</h3>";
echo "Memory usage: " . memory_get_usage(true) / 1024 / 1024 . " MB<br>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";

// Test 8: Try to include the problematic file step by step
echo "<h3>8. File Inclusion Test</h3>";

// Test the functions that might be causing issues
echo "<h4>Testing Functions:</h4>";

// Test formatMatchTime function
function formatMatchTime($competition_start_time, $offset_minutes) {
    if (!$competition_start_time) {
        $hours = floor($offset_minutes / 60);
        $minutes = $offset_minutes % 60;
        return sprintf('%02d:%02d', $hours, $minutes);
    }
    
    $start_time = new DateTime($competition_start_time);
    $start_time->add(new DateInterval('PT' . $offset_minutes . 'M'));
    return $start_time->format('H:i');
}

try {
    $test_time = formatMatchTime('09:00:00', 60);
    echo "✅ formatMatchTime function works: " . $test_time . "<br>";
} catch (Exception $e) {
    echo "❌ formatMatchTime function error: " . $e->getMessage() . "<br>";
}

// Test getProfilePictureUrl function
function getProfilePictureUrl($profile_picture_url) {
    if ($profile_picture_url && !empty($profile_picture_url)) {
        if (filter_var($profile_picture_url, FILTER_VALIDATE_URL)) {
            return $profile_picture_url;
        }
        return '/uploads/profile_pictures/' . $profile_picture_url;
    }
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNGRkZGRkYiIHN0cm9rZT0iI0RFRUVGRiIgc3Ryb2tlLXdpZHRoPSIyIi8+CjxjaXJjbGUgY3g9IjIwIiBjeT0iMTYiIHI9IjYiIGZpbGw9IiM2Qzc1N0QiLz4KPHBhdGggZD0iTTggMzJDMCAyNCAwIDE0IDggNkMyNCA4IDI0IDMyIDggMzJaIiBmaWxsPSIjNkM3NTdEIi8+Cjwvc3ZnPgo=';
}

try {
    $test_url = getProfilePictureUrl('test.jpg');
    echo "✅ getProfilePictureUrl function works<br>";
} catch (Exception $e) {
    echo "❌ getProfilePictureUrl function error: " . $e->getMessage() . "<br>";
}

echo "<br><h3>9. Recommendations</h3>";
echo "<ul>";
echo "<li>If you see any ❌ errors above, those need to be fixed first</li>";
echo "<li>If all tests pass, the issue might be in the HTML/CSS or JavaScript</li>";
echo "<li>Check your server error logs for more specific error messages</li>";
echo "</ul>";

echo "<br><p><a href='view_brackets.php?competition_id=3'>Try view_brackets.php again</a></p>";
echo "<p><a href='debug_generate_brackets.php'>Back to bracket generation diagnostics</a></p>";
?>
