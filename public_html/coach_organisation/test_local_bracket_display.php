<?php
/**
 * Test Local Bracket Display
 * Test the bracket display logic with local MAMP database
 */

// Use local MAMP database
$host = 'localhost';
$username = 'root';
$password = 'root';
$database = 'catchjj-tn-35303030e735';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Testing Local Bracket Display</h2>";

try {
    $link = new mysqli($host, $username, $password, $database);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    // Get bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    if ($bracket_result->num_rows > 0) {
        $bracket_data = json_decode($bracket_result->fetch_assoc()['bracket_data'], true);
        
        echo "<h3>Bracket Display Test:</h3>";
        
        // Test the display logic
        if (isset($bracket_data['winners_bracket']['matches'])) {
            $winners_matches = $bracket_data['winners_bracket']['matches'];
            $rounds = [];
            
            // Group matches by round
            foreach ($winners_matches as $match) {
                $round = $match['round'];
                if (!isset($rounds[$round])) {
                    $rounds[$round] = [];
                }
                $rounds[$round][] = $match;
            }
            
            // Display each round
            foreach ($rounds as $round_num => $round_matches) {
                echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
                echo "<h4>Round $round_num</h4>";
                
                foreach ($round_matches as $match) {
                    echo "<div style='border: 1px solid #ddd; margin: 5px; padding: 10px; background: #f9f9f9;'>";
                    echo "<strong>Match {$match['match_number']}</strong><br>";
                    
                    // Competitor 1
                    if (isset($match['competitor1']) && $match['competitor1'] && !empty($match['competitor1']['id'])) {
                        $comp1 = $match['competitor1'];
                        $comp1_name = $comp1['first_name'] . ' ' . $comp1['last_name'];
                        echo "Competitor 1: <strong>$comp1_name</strong> ({$comp1['academy_name']})<br>";
                    } else {
                        echo "Competitor 1: <strong>TBD</strong><br>";
                    }
                    
                    echo "VS<br>";
                    
                    // Competitor 2
                    if (isset($match['competitor2']) && $match['competitor2'] && !empty($match['competitor2']['id'])) {
                        $comp2 = $match['competitor2'];
                        $comp2_name = $comp2['first_name'] . ' ' . $comp2['last_name'];
                        echo "Competitor 2: <strong>$comp2_name</strong> ({$comp2['academy_name']})<br>";
                    } else {
                        echo "Competitor 2: <strong>TBD</strong><br>";
                    }
                    
                    echo "</div>";
                }
                
                echo "</div>";
            }
        } else {
            echo "<p>❌ No winners bracket matches found</p>";
        }
        
    } else {
        echo "<p>❌ No bracket data found</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

