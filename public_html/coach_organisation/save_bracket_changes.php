<?php
/**
 * Save Bracket Changes
 * Handles drag-and-drop bracket modifications
 */

require_once '../db_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['competition_id']) || !isset($input['division_key']) || !isset($input['matches'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

$competition_id = $input['competition_id'];
$division_key = $input['division_key'];
$matches = $input['matches'];

try {
    $link = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($link->connect_error) {
        throw new Exception("Connection failed: " . $link->connect_error);
    }
    
    // Get current bracket data
    $stmt = $link->prepare("SELECT bracket_data FROM competition_brackets WHERE competition_id = ? AND division_key = ?");
    $stmt->bind_param("is", $competition_id, $division_key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Bracket not found");
    }
    
    $bracket_data = json_decode($result->fetch_assoc()['bracket_data'], true);
    
    // Update bracket data with new competitor positions
    $updated = false;
    
    if (isset($bracket_data['winners_bracket']['matches'])) {
        foreach ($bracket_data['winners_bracket']['matches'] as &$match) {
            $match_id = $match['match_number'];
            
            // Find corresponding match data from input
            $match_data = null;
            foreach ($matches as $input_match) {
                if ($input_match['match_id'] == $match_id) {
                    $match_data = $input_match;
                    break;
                }
            }
            
            if ($match_data) {
                // Update competitor1
                if ($match_data['competitor1']) {
                    $match['competitor1'] = [
                        'id' => $match_data['competitor1']['id'],
                        'name' => $match_data['competitor1']['name'],
                        'academy_name' => $match_data['competitor1']['academy'],
                        'profile_picture_url' => $match['competitor1']['profile_picture_url'] ?? '',
                        'flag_url' => 'https://via.placeholder.com/24x16?text=FLAG' // Default flag
                    ];
                } else {
                    $match['competitor1'] = null;
                }
                
                // Update competitor2
                if ($match_data['competitor2']) {
                    $match['competitor2'] = [
                        'id' => $match_data['competitor2']['id'],
                        'name' => $match_data['competitor2']['name'],
                        'academy_name' => $match_data['competitor2']['academy'],
                        'profile_picture_url' => $match['competitor2']['profile_picture_url'] ?? '',
                        'flag_url' => 'https://via.placeholder.com/24x16?text=FLAG' // Default flag
                    ];
                } else {
                    $match['competitor2'] = null;
                }
                
                $updated = true;
            }
        }
    }
    
    if (isset($bracket_data['losers_bracket']['matches'])) {
        foreach ($bracket_data['losers_bracket']['matches'] as &$match) {
            $match_id = $match['match_number'];
            
            // Find corresponding match data from input
            $match_data = null;
            foreach ($matches as $input_match) {
                if ($input_match['match_id'] == $match_id) {
                    $match_data = $input_match;
                    break;
                }
            }
            
            if ($match_data) {
                // Update competitor1
                if ($match_data['competitor1']) {
                    $match['competitor1'] = [
                        'id' => $match_data['competitor1']['id'],
                        'name' => $match_data['competitor1']['name'],
                        'academy_name' => $match_data['competitor1']['academy'],
                        'profile_picture_url' => $match['competitor1']['profile_picture_url'] ?? '',
                        'flag_url' => 'https://via.placeholder.com/24x16?text=FLAG' // Default flag
                    ];
                } else {
                    $match['competitor1'] = null;
                }
                
                // Update competitor2
                if ($match_data['competitor2']) {
                    $match['competitor2'] = [
                        'id' => $match_data['competitor2']['id'],
                        'name' => $match_data['competitor2']['name'],
                        'academy_name' => $match_data['competitor2']['academy'],
                        'profile_picture_url' => $match['competitor2']['profile_picture_url'] ?? '',
                        'flag_url' => 'https://via.placeholder.com/24x16?text=FLAG' // Default flag
                    ];
                } else {
                    $match['competitor2'] = null;
                }
                
                $updated = true;
            }
        }
    }
    
    if ($updated) {
        // Save updated bracket data
        $updated_bracket_data = json_encode($bracket_data);
        $stmt = $link->prepare("UPDATE competition_brackets SET bracket_data = ? WHERE competition_id = ? AND division_key = ?");
        $stmt->bind_param("sis", $updated_bracket_data, $competition_id, $division_key);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Bracket updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes were made']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No matching matches found to update']);
    }
    
    $link->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
