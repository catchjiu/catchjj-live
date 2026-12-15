<?php
// Debug version of Add Competitor - Admin
// This helps identify where the HTTP 500 error is occurring

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Add Competitor Debug - Step by Step</h1>";

echo "<h2>Step 1: Basic PHP Check</h2>";
echo "✅ PHP is working<br>";

echo "<h2>Step 2: Session Check</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "✅ Session started<br>";

echo "<h2>Step 3: Include Files Check</h2>";

try {
    echo "Including session_middleware.php...<br>";
    require_once "../session_middleware.php";
    echo "✅ session_middleware.php included successfully<br>";
} catch (Exception $e) {
    echo "❌ Error including session_middleware.php: " . $e->getMessage() . "<br>";
    die();
}

try {
    echo "Including db_config.php...<br>";
    require_once "../db_config.php";
    echo "✅ db_config.php included successfully<br>";
} catch (Exception $e) {
    echo "❌ Error including db_config.php: " . $e->getMessage() . "<br>";
    die();
}

echo "<h2>Step 4: Database Connection Check</h2>";
if (isset($link) && $link) {
    echo "✅ Database connection available<br>";
} else {
    echo "❌ Database connection failed<br>";
    die();
}

echo "<h2>Step 5: Session Variables Check</h2>";
echo "Session variables:<br>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Step 6: Admin Access Check</h2>";
try {
    echo "Checking admin access...<br>";
    requireAdminAccess();
    echo "✅ Admin access granted<br>";
} catch (Exception $e) {
    echo "❌ Admin access error: " . $e->getMessage() . "<br>";
    die();
}

echo "<h2>Step 7: Database Queries Check</h2>";

// Test competitions query
try {
    $competitions_sql = "SELECT id, name, date, location, status, registration_deadline FROM competitions WHERE status IN ('upcoming', 'active') ORDER BY date ASC";
    $competitions_result = mysqli_query($link, $competitions_sql);
    if ($competitions_result) {
        $count = mysqli_num_rows($competitions_result);
        echo "✅ Competitions query successful - Found $count competitions<br>";
        mysqli_free_result($competitions_result);
    } else {
        echo "❌ Competitions query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Competitions query exception: " . $e->getMessage() . "<br>";
}

// Test users query
try {
    $users_sql = "SELECT id, first_name, last_name, email, role, dob, gender, academy_id FROM users WHERE role IN ('member', 'competitor') ORDER BY first_name, last_name";
    $users_result = mysqli_query($link, $users_sql);
    if ($users_result) {
        $count = mysqli_num_rows($users_result);
        echo "✅ Users query successful - Found $count users<br>";
        mysqli_free_result($users_result);
    } else {
        echo "❌ Users query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Users query exception: " . $e->getMessage() . "<br>";
}

echo "<h2>Step 8: Function Definitions Check</h2>";

// Test function definitions
if (function_exists('calculateAgeDivision')) {
    echo "✅ calculateAgeDivision function exists<br>";
} else {
    echo "❌ calculateAgeDivision function missing<br>";
}

if (function_exists('calculateWeightClass')) {
    echo "✅ calculateWeightClass function exists<br>";
} else {
    echo "❌ calculateWeightClass function missing<br>";
}

echo "<h2>Step 9: Next Steps</h2>";
echo "<p>If all steps above show ✅, the issue might be in the HTML/JavaScript part.</p>";
echo "<p><a href='add_competitor.php'>Try the full Add Competitor page</a></p>";
echo "<p><a href='competition_dashboard.php'>Back to Competition Dashboard</a></p>";
?>
