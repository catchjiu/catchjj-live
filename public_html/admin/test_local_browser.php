<?php
// Test local browser compatibility
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Local Browser Compatibility</h2>";

// Test 1: Basic PHP
echo "<h3>Test 1: Basic PHP</h3>";
echo "✓ PHP is working<br>";

// Test 2: Session handling
echo "<h3>Test 2: Session Handling</h3>";
try {
    session_start();
    echo "✓ Session started<br>";
    
    // Set test session
    $_SESSION['test'] = 'working';
    echo "✓ Session variable set<br>";
    
    if (isset($_SESSION['test']) && $_SESSION['test'] === 'working') {
        echo "✓ Session variable retrieved<br>";
    } else {
        echo "✗ Session variable retrieval failed<br>";
    }
} catch (Exception $e) {
    echo "✗ Session error: " . $e->getMessage() . "<br>";
}

// Test 3: Database connection
echo "<h3>Test 3: Database Connection</h3>";
try {
    require_once "../db_config.php";
    echo "✓ Database config loaded<br>";
    
    if ($link) {
        echo "✓ Database connection successful<br>";
        
        // Test simple query
        $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE role = 'member'");
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "✓ Query successful: " . $row['count'] . " members<br>";
        } else {
            echo "✗ Query failed: " . mysqli_error($link) . "<br>";
        }
        
        mysqli_close($link);
    } else {
        echo "✗ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

// Test 4: Admin auth functions
echo "<h3>Test 4: Admin Auth Functions</h3>";
try {
    require_once "admin_auth.php";
    echo "✓ Admin auth loaded<br>";
    
    if (function_exists('requireAdminAccess')) {
        echo "✓ requireAdminAccess function exists<br>";
        
        // Test the function
        $result = requireAdminAccess(['admin', 'coach']);
        echo "✓ Admin access check completed<br>";
    } else {
        echo "✗ requireAdminAccess function not found<br>";
    }
} catch (Exception $e) {
    echo "✗ Admin auth error: " . $e->getMessage() . "<br>";
}

// Test 5: Check for any output buffering issues
echo "<h3>Test 5: Output Buffering</h3>";
if (ob_get_level() > 0) {
    echo "✓ Output buffering is active (level: " . ob_get_level() . ")<br>";
} else {
    echo "⚠ Output buffering is not active<br>";
}

// Test 6: Check headers
echo "<h3>Test 6: Headers</h3>";
if (headers_sent($file, $line)) {
    echo "⚠ Headers already sent in $file:$line<br>";
} else {
    echo "✓ Headers not yet sent<br>";
}

echo "<hr>";
echo "<h3>Summary</h3>";
echo "<p>If all tests above show ✓ marks, the issue might be in the specific queries or HTML template.</p>";
echo "<p>If any test shows ✗ marks, that's what's causing your local 500 error.</p>";
echo "<p><strong>Next step:</strong> Try accessing the regular admin dashboard again to see if any of these tests reveal the issue.</p>";
?>
