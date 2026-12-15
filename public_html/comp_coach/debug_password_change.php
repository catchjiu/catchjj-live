<?php
/**
 * Debug Password Change Handler
 * Shows detailed information about the password change process
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>Password Change Debug Information</h2>";

// Check session
echo "<h3>Session Information</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session data: <pre>" . print_r($_SESSION, true) . "</pre>";

// Check if coach is logged in
if (isset($_SESSION['coach_loggedin']) && $_SESSION['coach_loggedin'] === true) {
    echo "✅ Coach is logged in<br>";
    echo "Coach ID: " . ($_SESSION['coach_id'] ?? 'Not set') . "<br>";
    echo "Coach Username: " . ($_SESSION['coach_username'] ?? 'Not set') . "<br>";
    echo "Coach Name: " . ($_SESSION['coach_name'] ?? 'Not set') . "<br>";
} else {
    echo "❌ Coach is not logged in<br>";
    echo "Session variables:<br>";
    foreach ($_SESSION as $key => $value) {
        echo "- $key: " . (is_array($value) ? 'Array' : $value) . "<br>";
    }
}

// Check database connection
echo "<h3>Database Connection Test</h3>";
try {
    require_once '../db_config.php';
    echo "✅ db_config.php included successfully<br>";
    
    if (isset($link)) {
        echo "✅ \$link variable is set<br>";
        
        if ($link instanceof mysqli) {
            echo "✅ \$link is a valid mysqli connection<br>";
            
            if ($link->ping()) {
                echo "✅ Database connection is working<br>";
                
                // Check comp_coaches table
                echo "<h3>Comp Coaches Table Check</h3>";
                $result = $link->query("SHOW TABLES LIKE 'comp_coaches'");
                if ($result && $result->num_rows > 0) {
                    echo "✅ comp_coaches table exists<br>";
                    
                    // Check table structure
                    $result = $link->query("DESCRIBE comp_coaches");
                    if ($result) {
                        echo "✅ Table structure:<br>";
                        echo "<table border='1'>";
                        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        
                        // Check if current coach exists
                        if (isset($_SESSION['coach_id'])) {
                            echo "<h3>Current Coach Check</h3>";
                            $coach_id = $_SESSION['coach_id'];
                            $stmt = $link->prepare("SELECT * FROM comp_coaches WHERE id = ?");
                            if ($stmt) {
                                $stmt->bind_param("i", $coach_id);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                
                                if ($result->num_rows > 0) {
                                    $coach = $result->fetch_assoc();
                                    echo "✅ Coach found in database<br>";
                                    echo "Coach data: <pre>" . print_r($coach, true) . "</pre>";
                                } else {
                                    echo "❌ Coach not found in database with ID: $coach_id<br>";
                                }
                            } else {
                                echo "❌ Failed to prepare statement: " . $link->error . "<br>";
                            }
                        }
                    } else {
                        echo "❌ Failed to describe table: " . $link->error . "<br>";
                    }
                } else {
                    echo "❌ comp_coaches table does not exist<br>";
                }
            } else {
                echo "❌ Database connection failed: " . $link->error . "<br>";
            }
        } else {
            echo "❌ \$link is not a valid mysqli connection<br>";
        }
    } else {
        echo "❌ \$link variable is not set<br>";
    }
} catch (Exception $e) {
    echo "❌ Error including db_config.php: " . $e->getMessage() . "<br>";
}

// Check POST data if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
}

echo "<h3>Debug Complete</h3>";
echo "<p><a href='coach_dashboard.php'>Back to Dashboard</a></p>";
?>
