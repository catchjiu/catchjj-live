<?php
/**
 * Test database connection from comp_coach directory
 */

echo "<h2>Testing Database Connection</h2>";

// Test 1: Check if we can include the db_config
echo "<h3>Test 1: Including db_config.php</h3>";
try {
    require_once '../db_config.php';
    echo "✅ db_config.php included successfully<br>";
    
    if (isset($link)) {
        echo "✅ \$link variable is set<br>";
        
        if ($link instanceof mysqli) {
            echo "✅ \$link is a valid mysqli connection<br>";
            
            // Test 2: Check connection status
            echo "<h3>Test 2: Database Connection Status</h3>";
            if ($link->ping()) {
                echo "✅ Database connection is working<br>";
                
                // Test 3: Check if comp_coaches table exists
                echo "<h3>Test 3: Checking comp_coaches table</h3>";
                $result = $link->query("SHOW TABLES LIKE 'comp_coaches'");
                if ($result && $result->num_rows > 0) {
                    echo "✅ comp_coaches table exists<br>";
                    
                    // Test 4: Check table structure
                    echo "<h3>Test 4: Table Structure</h3>";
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

echo "<h3>Test Complete</h3>";
?>
