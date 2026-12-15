<?php
/**
 * Check Bracket Data - Local MAMP
 * Check what bracket data actually exists
 */

// Use local MAMP database
$host = 'localhost';
$username = 'root';
$password = 'root';
$database = 'catchjj-tn-35303030e735';

$competition_id = 3;
$division_key = 'KID 2_FEATHER (~27.2kg)_White_female';

echo "<h2>Checking Bracket Data (Local MAMP)</h2>";
echo "<p><strong>Competition ID:</strong> $competition_id</p>";
echo "<p><strong>Division Key:</strong> $division_key</p>";

try {
    $link = new mysqli($host, $username, $password, $database);
    
    if ($link->connect_error) {
        throw new Exception("Database connection failed: " . $link->connect_error);
    }
    
    echo "<p>✅ Database connection successful</p>";
    
    // Check all bracket records for this competition
    $stmt = $link->prepare("SELECT id, division_key, bracket_data FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    $bracket_result = $stmt->get_result();
    
    echo "<h3>All Brackets for Competition $competition_id:</h3>";
    if ($bracket_result->num_rows > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Division Key</th><th>Has Data</th><th>Data Preview</th></tr>";
        
        while ($row = $bracket_result->fetch_assoc()) {
            $has_data = !empty($row['bracket_data']);
            $data_preview = $has_data ? substr($row['bracket_data'], 0, 100) . '...' : 'No data';
            
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['division_key']) . "</td>";
            echo "<td>" . ($has_data ? 'Yes' : 'No') . "</td>";
            echo "<td>" . htmlspecialchars($data_preview) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check specific division
        $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
        $stmt->bind_param("is", $competition_id, $division_key);
        $stmt->execute();
        $specific_result = $stmt->get_result();
        
        if ($specific_result->num_rows > 0) {
            echo "<h3>Specific Division Data:</h3>";
            $bracket_data = json_decode($specific_result->fetch_assoc()['bracket_data'], true);
            
            if ($bracket_data) {
                echo "<p>✅ Bracket data parsed successfully</p>";
                echo "<p><strong>Type:</strong> " . (isset($bracket_data['type']) ? $bracket_data['type'] : 'Not set') . "</p>";
                
                if (isset($bracket_data['winners_bracket']['matches'])) {
                    echo "<p>✅ Winners bracket has " . count($bracket_data['winners_bracket']['matches']) . " matches</p>";
                    
                    // Show first few matches
                    echo "<h4>First 3 Matches:</h4>";
                    for ($i = 0; $i < min(3, count($bracket_data['winners_bracket']['matches'])); $i++) {
                        $match = $bracket_data['winners_bracket']['matches'][$i];
                        echo "<p><strong>Match " . ($i + 1) . ":</strong> ";
                        echo "Round " . $match['round'] . " - ";
                        echo "Competitor1: " . (isset($match['competitor1']['name']) ? $match['competitor1']['name'] : 'TBD') . " vs ";
                        echo "Competitor2: " . (isset($match['competitor2']['name']) ? $match['competitor2']['name'] : 'TBD');
                        echo "</p>";
                    }
                } else {
                    echo "<p>❌ No winners bracket matches found</p>";
                    echo "<p><strong>Available keys:</strong> " . implode(', ', array_keys($bracket_data)) . "</p>";
                }
            } else {
                echo "<p>❌ Failed to parse bracket data JSON</p>";
            }
        } else {
            echo "<p>❌ No bracket data found for specific division</p>";
        }
        
    } else {
        echo "<p>❌ No bracket records found for this competition</p>";
    }
    
    $link->close();
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>

