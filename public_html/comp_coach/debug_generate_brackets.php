<?php
// Debug script to check why generate_brackets.php isn't loading
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug: Generate Brackets Issues</h2>";

// Test 1: Check if we can start a session
echo "<h3>1. Session Test</h3>";
try {
    session_start();
    echo "✅ Session started successfully<br>";
} catch (Exception $e) {
    echo "❌ Session error: " . $e->getMessage() . "<br>";
}

// Test 2: Check database connection
echo "<h3>2. Database Connection Test</h3>";
try {
    require_once '../db_config.php';
    if (isset($link) && $link) {
        echo "✅ Database connection successful<br>";
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Check required tables exist
echo "<h3>3. Required Tables Test</h3>";
if (isset($link) && $link) {
    $required_tables = [
        'competitions',
        'competition_entries', 
        'competition_brackets',
        'competition_match_schedule'
    ];
    
    foreach ($required_tables as $table) {
        $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
        if (mysqli_num_rows($result) > 0) {
            echo "✅ Table '$table' exists<br>";
        } else {
            echo "❌ Table '$table' missing<br>";
        }
    }
}

// Test 4: Check if admin session exists
echo "<h3>4. Admin Session Test</h3>";
if (isset($_SESSION['admin_loggedin'])) {
    echo "✅ Admin logged in: " . ($_SESSION['admin_loggedin'] ? 'Yes' : 'No') . "<br>";
} else {
    echo "❌ No admin session found<br>";
}

// Test 5: Check file permissions
echo "<h3>5. File Permissions Test</h3>";
$file_path = __DIR__ . '/generate_brackets.php';
if (file_exists($file_path)) {
    echo "✅ generate_brackets.php exists<br>";
    if (is_readable($file_path)) {
        echo "✅ File is readable<br>";
    } else {
        echo "❌ File is not readable<br>";
    }
} else {
    echo "❌ generate_brackets.php not found<br>";
}

// Test 6: Check for PHP syntax errors
echo "<h3>6. PHP Syntax Test</h3>";
$file_path = __DIR__ . '/generate_brackets.php';
if (file_exists($file_path)) {
    $output = shell_exec("php -l '$file_path' 2>&1");
    if (strpos($output, 'No syntax errors') !== false) {
        echo "✅ No syntax errors in generate_brackets.php<br>";
    } else {
        echo "❌ Syntax errors found:<br>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
    }
}

// Test 7: Check if we can access competitions
echo "<h3>7. Competitions Data Test</h3>";
if (isset($link) && $link) {
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competitions");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Found " . $row['count'] . " competitions in database<br>";
    } else {
        echo "❌ Error querying competitions: " . mysqli_error($link) . "<br>";
    }
}

// Test 8: Check competition entries
echo "<h3>8. Competition Entries Test</h3>";
if (isset($link) && $link) {
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE registration_status = 'confirmed'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Found " . $row['count'] . " confirmed competition entries<br>";
    } else {
        echo "❌ Error querying competition entries: " . mysqli_error($link) . "<br>";
    }
}

echo "<h3>9. Quick Fix Suggestions</h3>";
echo "<ul>";
echo "<li>If tables are missing, run: <code>coach_organisation/setup_competition_planner_database.sql</code></li>";
echo "<li>If admin session is missing, log in through admin panel first</li>";
echo "<li>If file permissions are wrong, check file ownership and permissions</li>";
echo "<li>If syntax errors exist, fix them in the PHP file</li>";
echo "</ul>";

echo "<p><a href='generate_brackets.php'>Try generate_brackets.php again</a></p>";
?>
