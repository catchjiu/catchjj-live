<?php
// Minimal version of Add Competitor to test for HTTP 500 errors

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error display
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Add Competitor - Minimal Test</h1>";

// Check session
echo "<h2>Session Check</h2>";
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    echo "✅ Logged in as: " . ($_SESSION['role'] ?? 'Unknown') . "<br>";
} else {
    echo "❌ Not logged in<br>";
    echo "<p><a href='admin_login.html'>Login here</a></p>";
    exit;
}

// Check role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'coach'])) {
    echo "❌ Access denied. Admin or coach role required.<br>";
    exit;
}

echo "✅ Access granted<br>";

// Include database
try {
    require_once "../db_config.php";
    echo "✅ Database config loaded<br>";
} catch (Exception $e) {
    echo "❌ Database config error: " . $e->getMessage() . "<br>";
    exit;
}

// Test database connection
if (isset($link) && $link) {
    echo "✅ Database connected<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit;
}

// Test basic query
try {
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competitions WHERE status IN ('upcoming', 'active')");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Found " . $row['count'] . " active competitions<br>";
        mysqli_free_result($result);
    } else {
        echo "❌ Query failed: " . mysqli_error($link) . "<br>";
    }
} catch (Exception $e) {
    echo "❌ Query exception: " . $e->getMessage() . "<br>";
}

echo "<h2>Basic Form</h2>";
echo "<form method='POST'>";
echo "<p>Competition ID: <input type='number' name='competition_id' required></p>";
echo "<p>User ID: <input type='number' name='user_id' required></p>";
echo "<p>Birth Year: <input type='number' name='birth_year' min='1980' max='2021' required></p>";
echo "<p>Weight (kg): <input type='number' name='weight' step='0.1' required></p>";
echo "<p>Belt Level: <select name='belt_level' required>";
echo "<option value=''>Select belt</option>";
echo "<option value='White'>White</option>";
echo "<option value='Blue'>Blue</option>";
echo "<option value='Purple'>Purple</option>";
echo "<option value='Brown'>Brown</option>";
echo "<option value='Black'>Black</option>";
echo "</select></p>";
echo "<p>Gender: <select name='gender' required>";
echo "<option value=''>Select gender</option>";
echo "<option value='male'>Male</option>";
echo "<option value='female'>Female</option>";
echo "</select></p>";
echo "<p><input type='submit' value='Add Competitor'></p>";
echo "</form>";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h2>Form Submitted</h2>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // Basic validation
    $required = ['competition_id', 'user_id', 'birth_year', 'weight', 'belt_level', 'gender'];
    $missing = [];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        echo "❌ Missing fields: " . implode(', ', $missing) . "<br>";
    } else {
        echo "✅ All fields provided<br>";
        
        // Try to insert (simplified)
        try {
            $sql = "INSERT INTO competition_entries (competition_id, user_id, academy_id, gender, birth_year, weight, belt_level, age_division, weight_class, registration_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'ADULT 18', 'ROOSTER', 'confirmed')";
            $stmt = mysqli_prepare($link, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "iiisid", 
                    $_POST['competition_id'], 
                    $_POST['user_id'], 
                    1, // default academy_id
                    $_POST['gender'], 
                    $_POST['birth_year'], 
                    $_POST['weight'], 
                    $_POST['belt_level']
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    echo "✅ Competitor added successfully!<br>";
                } else {
                    echo "❌ Insert failed: " . mysqli_error($link) . "<br>";
                }
                mysqli_stmt_close($stmt);
            } else {
                echo "❌ Prepare failed: " . mysqli_error($link) . "<br>";
            }
        } catch (Exception $e) {
            echo "❌ Exception: " . $e->getMessage() . "<br>";
        }
    }
}

echo "<p><a href='competition_dashboard.php'>Back to Dashboard</a></p>";
?>
