<?php
// Simplified bracket generation for testing
session_start();
require_once '../db_config.php';

echo "<h2>Bracket Generation - Simple Test</h2>";

// Test 1: Basic PHP functionality
echo "<h3>1. Basic PHP Test</h3>";
echo "✅ PHP is working<br>";

// Test 2: Session check
echo "<h3>2. Session Check</h3>";
echo "Session ID: " . session_id() . "<br>";
if (isset($_SESSION["id"])) {
    echo "✅ User ID: " . $_SESSION["id"] . "<br>";
    echo "✅ Role: " . ($_SESSION["role"] ?? 'not set') . "<br>";
} else {
    echo "❌ No user session found<br>";
}

// Test 3: Database connection
echo "<h3>3. Database Connection</h3>";
if (isset($link) && $link) {
    echo "✅ Database connected<br>";
    
    // Test 4: Check competitions
    echo "<h3>4. Competitions Check</h3>";
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competitions");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Found " . $row['count'] . " competitions<br>";
    } else {
        echo "❌ Error: " . mysqli_error($link) . "<br>";
    }
    
    // Test 5: Check competition entries
    echo "<h3>5. Competition Entries Check</h3>";
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE registration_status = 'confirmed'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "✅ Found " . $row['count'] . " confirmed entries<br>";
    } else {
        echo "❌ Error: " . mysqli_error($link) . "<br>";
    }
    
} else {
    echo "❌ Database connection failed<br>";
}

// Test 6: Memory usage
echo "<h3>6. Memory Usage</h3>";
echo "Memory usage: " . memory_get_usage(true) / 1024 / 1024 . " MB<br>";
echo "Memory limit: " . ini_get('memory_limit') . "<br>";

// Simple form for bracket generation
echo "<h3>7. Bracket Generation Form</h3>";
echo "<form method='POST'>";
echo "<label>Competition ID: </label>";
echo "<select name='competition_id'>";

if (isset($link) && $link) {
    $result = mysqli_query($link, "SELECT id, name FROM competitions ORDER BY id DESC");
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . "</option>";
    }
}
echo "</select><br><br>";

echo "<label>Elimination Type: </label>";
echo "<select name='elimination_type'>";
echo "<option value='single'>Single Elimination</option>";
echo "<option value='double'>Double Elimination</option>";
echo "</select><br><br>";

echo "<label>Number of Mats: </label>";
echo "<input type='number' name='number_of_mats' value='1' min='1' max='10'><br><br>";

echo "<button type='submit' name='generate'>Generate Brackets</button>";
echo "</form>";

// Handle form submission
if ($_POST && isset($_POST['generate'])) {
    echo "<h3>8. Processing Request</h3>";
    
    $competition_id = $_POST['competition_id'] ?? null;
    $elimination_type = $_POST['elimination_type'] ?? 'single';
    $number_of_mats = $_POST['number_of_mats'] ?? 1;
    
    echo "Competition ID: " . $competition_id . "<br>";
    echo "Elimination Type: " . $elimination_type . "<br>";
    echo "Number of Mats: " . $number_of_mats . "<br>";
    
    if ($competition_id) {
        // Simple bracket generation test
        echo "<h4>Generating Brackets...</h4>";
        
        try {
            // Get entries for this competition
            $stmt = mysqli_prepare($link, "
                SELECT 
                    ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender,
                    u.first_name, u.last_name
                FROM competition_entries ce
                JOIN users u ON ce.user_id = u.id
                WHERE ce.competition_id = ? AND ce.registration_status = 'confirmed'
                ORDER BY ce.age_division, ce.weight_class, ce.belt_level, ce.gender
            ");
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $competition_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                $entries = [];
                while ($row = mysqli_fetch_assoc($result)) {
                    $entries[] = $row;
                }
                
                echo "✅ Found " . count($entries) . " confirmed entries<br>";
                
                if (count($entries) > 0) {
                    // Group by division
                    $divisions = [];
                    foreach ($entries as $entry) {
                        $key = $entry['age_division'] . '_' . $entry['weight_class'] . '_' . $entry['belt_level'] . '_' . $entry['gender'];
                        if (!isset($divisions[$key])) {
                            $divisions[$key] = [];
                        }
                        $divisions[$key][] = $entry;
                    }
                    
                    echo "✅ Created " . count($divisions) . " divisions<br>";
                    
                    foreach ($divisions as $division_key => $division_entries) {
                        echo "<strong>Division:</strong> " . htmlspecialchars($division_key) . " (" . count($division_entries) . " competitors)<br>";
                    }
                    
                    echo "<br><p style='color: green; font-weight: bold;'>✅ Basic bracket generation successful!</p>";
                    echo "<p>The full bracket generation system should work now.</p>";
                    echo "<p><a href='generate_brackets.php'>Try the full bracket generation</a></p>";
                    
                } else {
                    echo "❌ No entries found for this competition<br>";
                }
                
                mysqli_stmt_close($stmt);
            } else {
                echo "❌ Error preparing statement: " . mysqli_error($link) . "<br>";
            }
            
        } catch (Exception $e) {
            echo "❌ Error: " . $e->getMessage() . "<br>";
        }
    }
}

echo "<br><p><a href='debug_generate_brackets.php'>Back to Diagnostics</a></p>";
?>
