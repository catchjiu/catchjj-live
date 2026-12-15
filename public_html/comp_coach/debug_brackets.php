<?php
/**
 * Debug file to test view_brackets.php query step by step
 */

require_once 'coach_auth.php';

echo "<h1>Debug View Brackets Query</h1>";

try {
    // Test 1: Check if we can get the current coach ID
    echo "<h2>Test 1: Coach Authentication</h2>";
    $coach_id = getCurrentCoachId();
    echo "Coach ID: " . ($coach_id ? $coach_id : 'NULL') . "<br>";
    
    if ($coach_id) {
        // Test 2: Check if we can get the coach's academy
        echo "<h2>Test 2: Coach Academy</h2>";
        $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
        $stmt->bind_param("i", $coach_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $coach = $result->fetch_assoc();
            $academy_id = $coach['academy_id'];
            echo "Academy ID: " . ($academy_id ? $academy_id : 'NULL') . "<br>";
            
            // Test 3: Check if we can get competitions
            echo "<h2>Test 3: Competitions</h2>";
            $stmt = $link->prepare("SELECT id, name, date, location FROM competitions ORDER BY date ASC");
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "Found " . $result->num_rows . " competitions<br>";
            while ($row = $result->fetch_assoc()) {
                echo "- " . $row['name'] . " (" . $row['date'] . ")<br>";
            }
            
            // Test 4: Check if we can get competition entries for the academy
            echo "<h2>Test 4: Academy Competition Entries</h2>";
            $stmt = $link->prepare("
                SELECT 
                    c.id as competition_id,
                    c.name as competition_name,
                    ce.belt_level,
                    ce.age_division,
                    ce.weight_class,
                    COUNT(ce.id) as competitor_count
                FROM competitions c
                INNER JOIN competition_entries ce ON c.id = ce.competition_id
                WHERE ce.academy_id = ? 
                AND ce.registration_status = 'confirmed'
                GROUP BY c.id, ce.belt_level, ce.age_division, ce.weight_class
                ORDER BY c.date ASC, ce.belt_level ASC, ce.age_division ASC, ce.weight_class ASC
            ");
            $stmt->bind_param("i", $academy_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "Found " . $result->num_rows . " brackets<br>";
            while ($row = $result->fetch_assoc()) {
                echo "- " . $row['competition_name'] . ": " . $row['belt_level'] . " " . $row['age_division'] . " " . $row['weight_class'] . " (" . $row['competitor_count'] . " competitors)<br>";
            }
            
            // Test 5: Check if we can get users data
            echo "<h2>Test 5: Users Data</h2>";
            $stmt = $link->prepare("
                SELECT 
                    ce.id as entry_id,
                    ce.user_id,
                    u.first_name,
                    u.last_name,
                    ce.weight
                FROM competition_entries ce
                INNER JOIN users u ON ce.user_id = u.id
                WHERE ce.academy_id = ? 
                AND ce.registration_status = 'confirmed'
                LIMIT 5
            ");
            $stmt->bind_param("i", $academy_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "Found " . $result->num_rows . " user entries<br>";
            while ($row = $result->fetch_assoc()) {
                echo "- Entry ID: " . $row['entry_id'] . ", User ID: " . $row['user_id'] . ", Name: " . $row['first_name'] . " " . $row['last_name'] . ", Weight: " . $row['weight'] . "kg<br>";
            }
            
            // Test 6: Test the full query step by step
            echo "<h2>Test 6: Full Query Test</h2>";
            $stmt = $link->prepare("
                SELECT 
                    c.id as competition_id,
                    c.name as competition_name,
                    c.date as competition_date,
                    c.location as competition_location,
                    ce.belt_level,
                    ce.age_division,
                    ce.weight_class,
                    ce.weight,
                    COUNT(ce.id) as competitor_count
                FROM competitions c
                INNER JOIN competition_entries ce ON c.id = ce.competition_id
                WHERE ce.academy_id = ? 
                AND ce.registration_status = 'confirmed'
                GROUP BY c.id, ce.belt_level, ce.age_division, ce.weight_class
                ORDER BY c.date ASC, ce.belt_level ASC, ce.age_division ASC, ce.weight_class ASC
            ");
            $stmt->bind_param("i", $academy_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "Found " . $result->num_rows . " bracket groups<br>";
            while ($row = $result->fetch_assoc()) {
                echo "- " . $row['competition_name'] . ": " . $row['belt_level'] . " " . $row['age_division'] . " " . $row['weight_class'] . " (" . $row['competitor_count'] . " competitors)<br>";
            }
            
        } else {
            echo "No coach found with ID: " . $coach_id . "<br>";
        }
    } else {
        echo "Could not get current coach ID<br>";
    }
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "Error message: " . $e->getMessage() . "<br>";
    echo "Error code: " . $e->getCode() . "<br>";
    echo "File: " . $e->getFile() . "<br>";
    echo "Line: " . $e->getLine() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<a href='view_brackets.php'>Try View Brackets Again</a>";
?>
