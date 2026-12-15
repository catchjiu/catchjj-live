<?php
/*
 * Debug Check-In System
 * Use this to diagnose issues with the check-in system
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Check-In System Debug</h2>";

// Test 1: Check if db_config.php exists
echo "<h3>1. Database Configuration Check</h3>";
$db_config_path = __DIR__ . '/../db_config.php';
echo "Looking for db_config.php at: " . $db_config_path . "<br>";

if (file_exists($db_config_path)) {
    echo "✅ db_config.php found<br>";
    
    // Test 2: Try to include and connect
    echo "<h3>2. Database Connection Test</h3>";
    try {
        require_once $db_config_path;
        
        if (isset($link)) {
            echo "✅ Database connection variable exists<br>";
            
            // Test connection
            if (mysqli_ping($link)) {
                echo "✅ Database connection is active<br>";
                
                // Test 3: Check if we can query the users table
                echo "<h3>3. Database Query Test</h3>";
                $test_query = "SELECT COUNT(*) as count FROM users WHERE role IN ('member', 'coach', 'admin') LIMIT 1";
                $result = mysqli_query($link, $test_query);
                
                if ($result) {
                    $row = mysqli_fetch_assoc($result);
                    echo "✅ Users table accessible, found " . $row['count'] . " users<br>";
                } else {
                    echo "❌ Cannot query users table: " . mysqli_error($link) . "<br>";
                }
                
            } else {
                echo "❌ Database connection failed: " . mysqli_error($link) . "<br>";
            }
        } else {
            echo "❌ Database connection variable not found<br>";
        }
    } catch (Exception $e) {
        echo "❌ Database connection error: " . $e->getMessage() . "<br>";
    }
} else {
    echo "❌ db_config.php not found<br>";
    echo "Real path: " . realpath(__DIR__ . '/..') . "<br>";
}

// Test 4: Check permissions
echo "<h3>4. File Permissions Check</h3>";
echo "Current directory: " . __DIR__ . "<br>";
echo "Parent directory: " . dirname(__DIR__) . "<br>";
echo "Web server user: " . get_current_user() . "<br>";

// Test 5: Test the API endpoint directly
echo "<h3>5. API Endpoint Test</h3>";
echo "<form method='POST' action=''>
        <label>Test Member ID: <input type='text' name='test_member_id' value='123'></label>
        <button type='submit' name='test_api'>Test API</button>
      </form>";

if (isset($_POST['test_api']) && !empty($_POST['test_member_id'])) {
    $test_id = $_POST['test_member_id'];
    echo "<h4>Testing API with Member ID: $test_id</h4>";
    
    // Simulate the API call
    if (file_exists($db_config_path)) {
        require_once $db_config_path;
        
        $sql = "
            SELECT 
                u.id, u.first_name, u.last_name, u.profile_picture_url, u.chinese_name, u.default_language, u.belt_color, u.role,
                m.end_date, m.membership_type, m.class_credits,
                (SELECT COUNT(*) FROM bookings WHERE user_id = u.id AND booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') AND attended = 1) as year_classes,
                (SELECT COUNT(*) FROM bookings WHERE user_id = u.id AND booking_date >= CURDATE() - INTERVAL 30 DAY AND attended = 1) as month_classes
            FROM 
                users u
            LEFT JOIN 
                active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()
            WHERE 
                u.old_card = ? AND u.role IN ('member', 'coach', 'admin')
            LIMIT 1
        ";
        
        $stmt = mysqli_prepare($link, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $test_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if ($member_data = mysqli_fetch_assoc($result)) {
                echo "✅ Member found: " . $member_data['first_name'] . " " . $member_data['last_name'] . "<br>";
                echo "Role: " . $member_data['role'] . "<br>";
                echo "Membership: " . $member_data['membership_type'] . "<br>";
                echo "Active until: " . $member_data['end_date'] . "<br>";
            } else {
                echo "❌ No member found with ID: $test_id<br>";
                
                // Check if any members exist at all
                $count_sql = "SELECT COUNT(*) as total FROM users WHERE role IN ('member', 'coach', 'admin')";
                $count_result = mysqli_query($link, $count_sql);
                $count_data = mysqli_fetch_assoc($count_result);
                echo "Total members in system: " . $count_data['total'] . "<br>";
            }
            mysqli_stmt_close($stmt);
        } else {
            echo "❌ Failed to prepare SQL statement: " . mysqli_error($link) . "<br>";
        }
    }
}

// Test 6: Check JavaScript console logs
echo "<h3>6. JavaScript Console Test</h3>";
echo "<p>Open browser developer tools (F12) and check the Console tab for any JavaScript errors.</p>";
echo "<script>
        console.log('Debug script loaded successfully');
        
        // Test API call
        async function testAPI() {
            try {
                console.log('Testing API call...');
                const response = await fetch('/admin/check_in_premium.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'get_member_details', member_id: '123' })
                });
                
                console.log('Response status:', response.status);
                console.log('Response headers:', response.headers);
                
                const result = await response.json();
                console.log('API Response:', result);
            } catch (error) {
                console.error('API Test Error:', error);
            }
        }
        
        // Auto-run the test
        setTimeout(testAPI, 1000);
      </script>";

echo "<h3>7. Network Test</h3>";
echo "<p>Check if the Pi can reach external services:</p>";
echo "<button onclick='testNetwork()'>Test Network</button>";
echo "<div id='networkResult'></div>";

echo "<script>
        function testNetwork() {
            const resultDiv = document.getElementById('networkResult');
            resultDiv.innerHTML = 'Testing network...';
            
            fetch('https://httpbin.org/json')
                .then(response => response.json())
                .then(data => {
                    resultDiv.innerHTML = '✅ Network connection working';
                })
                .catch(error => {
                    resultDiv.innerHTML = '❌ Network connection failed: ' + error.message;
                });
        }
      </script>";

?>

