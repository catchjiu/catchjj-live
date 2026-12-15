<?php
// Comprehensive debugging tool for coach dashboard
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Coach Dashboard Debug Tool</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    .info { color: blue; }
    .step { margin: 10px 0; padding: 10px; border: 1px solid #ccc; }
</style>";

$debug_steps = [];
$current_step = 0;

function debug_step($title, $callback) {
    global $debug_steps, $current_step;
    $current_step++;
    
    echo "<div class='step'>";
    echo "<h3>Step $current_step: $title</h3>";
    
    try {
        $result = $callback();
        if ($result === true) {
            echo "<span class='success'>✓ PASSED</span>";
            $debug_steps[] = "Step $current_step: PASSED";
        } else {
            echo "<span class='error'>✗ FAILED: " . $result . "</span>";
            $debug_steps[] = "Step $current_step: FAILED - " . $result;
        }
    } catch (Exception $e) {
        echo "<span class='error'>✗ EXCEPTION: " . $e->getMessage() . "</span>";
        $debug_steps[] = "Step $current_step: EXCEPTION - " . $e->getMessage();
    } catch (Error $e) {
        echo "<span class='error'>✗ FATAL ERROR: " . $e->getMessage() . "</span>";
        $debug_steps[] = "Step $current_step: FATAL ERROR - " . $e->getMessage();
    }
    
    echo "</div>";
}

// Step 1: Check if we can access the file
debug_step("File Access Check", function() {
    if (!file_exists(__FILE__)) {
        return "Cannot access debug file";
    }
    return true;
});

// Step 2: Check PHP version and basic functionality
debug_step("PHP Environment", function() {
    echo "<div class='info'>PHP Version: " . phpversion() . "</div>";
    echo "<div class='info'>Current Directory: " . getcwd() . "</div>";
    echo "<div class='info'>Script Path: " . __FILE__ . "</div>";
    return true;
});

// Step 3: Check if db_config.php exists and is accessible
debug_step("Database Config File Access", function() {
    $db_config_path = "../db_config.php";
    if (!file_exists($db_config_path)) {
        return "db_config.php not found at: $db_config_path";
    }
    
    if (!is_readable($db_config_path)) {
        return "db_config.php is not readable";
    }
    
    echo "<div class='info'>db_config.php found and readable</div>";
    return true;
});

// Step 4: Try to include db_config.php
debug_step("Include Database Config", function() {
    try {
        require_once "../db_config.php";
        echo "<div class='info'>Database config included successfully</div>";
        
        // Check if database constants are defined
        if (!defined('DB_SERVER')) {
            return "DB_SERVER constant not defined";
        }
        if (!defined('DB_USERNAME')) {
            return "DB_USERNAME constant not defined";
        }
        if (!defined('DB_NAME')) {
            return "DB_NAME constant not defined";
        }
        
        echo "<div class='info'>Database constants defined: " . DB_SERVER . " / " . DB_NAME . "</div>";
        return true;
    } catch (Exception $e) {
        return "Exception including db_config.php: " . $e->getMessage();
    } catch (Error $e) {
        return "Fatal error including db_config.php: " . $e->getMessage();
    }
});

// Step 5: Check database connection
debug_step("Database Connection", function() {
    if (!isset($link)) {
        return "\$link variable not set after including db_config.php";
    }
    
    if (!$link) {
        return "Database connection failed";
    }
    
    // Test the connection
    $test_query = "SELECT 1 as test";
    $result = mysqli_query($link, $test_query);
    if (!$result) {
        return "Database query test failed: " . mysqli_error($link);
    }
    
    echo "<div class='info'>Database connection successful</div>";
    return true;
});

// Step 6: Check session functionality
debug_step("Session Functionality", function() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return "Session already started";
    }
    
    session_start();
    
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return "Failed to start session";
    }
    
    echo "<div class='info'>Session started successfully</div>";
    echo "<div class='info'>Session ID: " . session_id() . "</div>";
    return true;
});

// Step 7: Check session variables
debug_step("Session Variables Check", function() {
    echo "<div class='info'>Current session variables:</div>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    if (empty($_SESSION)) {
        echo "<div class='warning'>Session is empty - user not logged in</div>";
    } else {
        if (!isset($_SESSION['loggedin'])) {
            echo "<div class='warning'>Session 'loggedin' not set</div>";
        } else {
            echo "<div class='info'>Session 'loggedin': " . ($_SESSION['loggedin'] ? 'true' : 'false') . "</div>";
        }
        
        if (!isset($_SESSION['role'])) {
            echo "<div class='warning'>Session 'role' not set</div>";
        } else {
            echo "<div class='info'>Session 'role': " . $_SESSION['role'] . "</div>";
        }
        
        if (!isset($_SESSION['id'])) {
            echo "<div class='warning'>Session 'id' not set</div>";
        } else {
            echo "<div class='info'>Session 'id': " . $_SESSION['id'] . "</div>";
        }
    }
    
    return true;
});

// Step 8: Test session validation logic
debug_step("Session Validation Logic", function() {
    $is_logged_in = isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
    $has_valid_role = isset($_SESSION["role"]) && in_array($_SESSION["role"], ['admin', 'coach']);
    
    echo "<div class='info'>Is logged in: " . ($is_logged_in ? 'true' : 'false') . "</div>";
    echo "<div class='info'>Has valid role: " . ($has_valid_role ? 'true' : 'false') . "</div>";
    
    if (!$is_logged_in || !$has_valid_role) {
        echo "<div class='warning'>User would be redirected to login</div>";
        return "User not authorized - this is expected if not logged in as coach/admin";
    }
    
    return true;
});

// Step 9: Test specific coach dashboard components
debug_step("Coach Dashboard Components", function() {
    // Test if we can access the main coach dashboard file
    $coach_dashboard_path = "coach_dashboard.php";
    if (!file_exists($coach_dashboard_path)) {
        return "coach_dashboard.php not found in current directory";
    }
    
    // Try to read the first few lines to see if there are any syntax issues
    $lines = file($coach_dashboard_path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return "Cannot read coach_dashboard.php file";
    }
    
    echo "<div class='info'>coach_dashboard.php found and readable</div>";
    echo "<div class='info'>File has " . count($lines) . " lines</div>";
    
    // Check for obvious syntax issues in first 20 lines
    for ($i = 0; $i < min(20, count($lines)); $i++) {
        $line = trim($lines[$i]);
        if (!empty($line) && !preg_match('/^(<\?php|\/\*|\*|\/\/|$)/', $line)) {
            echo "<div class='info'>Line " . ($i + 1) . ": " . htmlspecialchars(substr($line, 0, 100)) . "</div>";
        }
    }
    
    return true;
});

// Step 10: Test file permissions
debug_step("File Permissions", function() {
    $files_to_check = [
        "../db_config.php",
        "coach_dashboard.php",
        "../session_middleware.php",
        "../session_manager.php"
    ];
    
    foreach ($files_to_check as $file) {
        if (file_exists($file)) {
            $perms = fileperms($file);
            $readable = is_readable($file);
            echo "<div class='info'>$file: " . ($readable ? 'readable' : 'NOT readable') . " (perms: " . substr(sprintf('%o', $perms), -4) . ")</div>";
        } else {
            echo "<div class='warning'>$file: not found</div>";
        }
    }
    
    return true;
});

// Summary
echo "<h2>Debug Summary</h2>";
echo "<div class='step'>";
echo "<h3>All Steps Completed</h3>";
foreach ($debug_steps as $step) {
    if (strpos($step, 'PASSED') !== false) {
        echo "<div class='success'>$step</div>";
    } else {
        echo "<div class='error'>$step</div>";
    }
}
echo "</div>";

// Recommendations
echo "<h2>Recommendations</h2>";
echo "<div class='step'>";
echo "<h3>Next Steps</h3>";
echo "<ol>";
echo "<li>If database connection failed, check your database credentials in db_config.php</li>";
echo "<li>If session issues, try logging in first through the main login page</li>";
echo "<li>If file permission issues, check file permissions on your server</li>";
echo "<li>If syntax errors, check the specific line mentioned in the error</li>";
echo "<li>If all steps pass but coach dashboard still fails, the issue might be in the HTML/JavaScript portion</li>";
echo "</ol>";
echo "</div>";

// Test login simulation
echo "<h2>Test Login Simulation</h2>";
echo "<div class='step'>";
echo "<h3>Simulate Coach Login</h3>";
echo "<p>To test with a logged-in session, you can manually set session variables:</p>";
echo "<pre>";
echo "// Add this to test with a coach session:\n";
echo "\$_SESSION['loggedin'] = true;\n";
echo "\$_SESSION['id'] = 1;\n";
echo "\$_SESSION['role'] = 'coach';\n";
echo "\$_SESSION['full_name'] = 'Test Coach';\n";
echo "</pre>";
echo "<p><a href='?simulate_login=1'>Click here to simulate a coach login</a></p>";
echo "</div>";

// Handle login simulation
if (isset($_GET['simulate_login'])) {
    $_SESSION['loggedin'] = true;
    $_SESSION['id'] = 1;
    $_SESSION['role'] = 'coach';
    $_SESSION['full_name'] = 'Test Coach';
    $_SESSION['email'] = 'test@example.com';
    echo "<div class='success'>Login simulation applied! Refresh the page to see updated session variables.</div>";
}

echo "<h2>Direct Coach Dashboard Test</h2>";
echo "<div class='step'>";
echo "<p><a href='coach_dashboard.php' target='_blank'>Click here to test the actual coach dashboard</a></p>";
echo "</div>";
?>
