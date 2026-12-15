<?php
/**
 * Debug Drag and Drop
 * Test the drag-and-drop functionality with debugging
 */

// Use local MAMP database
$host = 'localhost';
$username = 'root';
$password = 'root';
$database = 'catchjj-tn-35303030e735';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Debug Drag and Drop Functionality</h2>";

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
        
        echo "<h3>Bracket Data Structure:</h3>";
        echo "<pre>" . htmlspecialchars(json_encode($bracket_data, JSON_PRETTY_PRINT)) . "</pre>";
        
        // Test the HTML generation
        echo "<h3>Generated HTML Test:</h3>";
        echo "<div style='border: 1px solid #ccc; padding: 10px;'>";
        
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
                echo "<div style='border: 1px solid #ddd; margin: 10px; padding: 10px;'>";
                echo "<h4>Round $round_num</h4>";
                
                foreach ($round_matches as $match) {
                    echo "<div class='match-box' data-match-id='{$match['match_number']}' data-round='$round_num' style='border: 2px solid #007bff; margin: 5px; padding: 10px; background: #f8f9fa;'>";
                    echo "<div>Match {$match['match_number']}</div>";
                    
                    // Competitor 1
                    if (isset($match['competitor1']) && $match['competitor1'] && !empty($match['competitor1']['id'])) {
                        $comp1 = $match['competitor1'];
                        $comp1_name = $comp1['first_name'] . ' ' . $comp1['last_name'];
                        echo "<div class='competitor' draggable='true' data-competitor-id='{$comp1['id']}' style='border: 1px solid #28a745; margin: 5px; padding: 5px; background: #d4edda; cursor: move;'>";
                        echo "<strong>$comp1_name</strong> ({$comp1['academy_name']})";
                        echo "</div>";
                    } else {
                        echo "<div class='tbd-competitor' style='border: 1px solid #6c757d; margin: 5px; padding: 5px; background: #e9ecef;'>TBD</div>";
                    }
                    
                    echo "<div>VS</div>";
                    
                    // Competitor 2
                    if (isset($match['competitor2']) && $match['competitor2'] && !empty($match['competitor2']['id'])) {
                        $comp2 = $match['competitor2'];
                        $comp2_name = $comp2['first_name'] . ' ' . $comp2['last_name'];
                        echo "<div class='competitor' draggable='true' data-competitor-id='{$comp2['id']}' style='border: 1px solid #28a745; margin: 5px; padding: 5px; background: #d4edda; cursor: move;'>";
                        echo "<strong>$comp2_name</strong> ({$comp2['academy_name']})";
                        echo "</div>";
                    } else {
                        echo "<div class='tbd-competitor' style='border: 1px solid #6c757d; margin: 5px; padding: 5px; background: #e9ecef;'>TBD</div>";
                    }
                    
                    echo "</div>";
                }
                
                echo "</div>";
            }
        }
        
        echo "</div>";
        
        // Add JavaScript debugging
        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, setting up drag and drop...');
            
            const competitors = document.querySelectorAll('.competitor[draggable=\"true\"]');
            console.log('Found ' + competitors.length + ' draggable competitors');
            
            const matchBoxes = document.querySelectorAll('.match-box');
            console.log('Found ' + matchBoxes.length + ' match boxes');
            
            competitors.forEach((competitor, index) => {
                console.log('Setting up competitor ' + index + ':', competitor);
                competitor.addEventListener('dragstart', function(e) {
                    console.log('Drag started on:', e.target);
                    e.target.style.opacity = '0.5';
                });
                
                competitor.addEventListener('dragend', function(e) {
                    console.log('Drag ended on:', e.target);
                    e.target.style.opacity = '1';
                });
            });
            
            matchBoxes.forEach((matchBox, index) => {
                console.log('Setting up match box ' + index + ':', matchBox);
                matchBox.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    console.log('Drag over match box:', e.target);
                });
                
                matchBox.addEventListener('drop', function(e) {
                    e.preventDefault();
                    console.log('Drop on match box:', e.target);
                });
            });
        });
        </script>";
        
    } else {
        echo "<p>❌ No bracket data found</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

