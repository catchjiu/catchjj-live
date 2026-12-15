<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Database connection - try multiple paths
$db_paths = [
    '../../db_config.php',  // Two levels up
    '../db_config.php',     // One level up
    '../../../db_config.php' // Three levels up
];

$db_loaded = false;
foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    http_response_code(500);
    echo json_encode(['error' => 'Database config file not found. Tried paths: ' . implode(', ', $db_paths)]);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields (competitor2_id is optional for BYE matches)
    $required_fields = ['match_id', 'competitor1_id', 'winner_id', 'result_type'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $match_id = (int)$input['match_id'];
    $competitor1_id = (int)$input['competitor1_id'];
    $competitor2_id = isset($input['competitor2_id']) && $input['competitor2_id'] !== '' ? (int)$input['competitor2_id'] : null;
    $winner_id = (int)$input['winner_id'];
    $result_type = strtolower(trim($input['result_type'])); // Normalize result_type
    $notes = $input['notes'] ?? '';
    
    // Validate result_type against allowed ENUM values
    $allowed_result_types = ['submission', 'points', 'advantage', 'disqualification', 'forfeit'];
    if (!in_array($result_type, $allowed_result_types)) {
        throw new Exception("Invalid result_type: '$result_type'. Allowed values: " . implode(', ', $allowed_result_types));
    }
    
    // Check if this is a BYE match by looking at the stored competitor2_name
    $bye_check_query = "SELECT competitor2_name FROM competition_match_schedule WHERE id = ?";
    $bye_check_stmt = mysqli_prepare($link, $bye_check_query);
    mysqli_stmt_bind_param($bye_check_stmt, 'i', $match_id);
    mysqli_stmt_execute($bye_check_stmt);
    $bye_check_result = mysqli_stmt_get_result($bye_check_stmt);
    $bye_check_data = mysqli_fetch_assoc($bye_check_result);
    mysqli_stmt_close($bye_check_stmt);
    
    // Handle BYE matches - if competitor2_name is "BYE" or "TBD", winner must be competitor1
    if ($bye_check_data && ($bye_check_data['competitor2_name'] === 'BYE' || $bye_check_data['competitor2_name'] === 'TBD')) {
        if ($winner_id !== $competitor1_id) {
            throw new Exception('For BYE matches, the winner must be the single competitor');
        }
        // Use 'forfeit' for BYE matches since it's a valid ENUM value
        $result_type = 'forfeit';
        $notes = 'Advancement due to BYE';
    } else {
        // Validate winner_id is one of the competitors for regular matches
        if ($winner_id !== $competitor1_id && $winner_id !== $competitor2_id) {
            throw new Exception('Winner must be one of the competitors');
        }
    }
    
    // Get match details first
    $match_query = "
        SELECT cms.*, c.id as competition_id, cms.round_number, cms.bracket_type
        FROM competition_match_schedule cms
        LEFT JOIN competitions c ON cms.competition_id = c.id
        WHERE cms.id = ?
    ";
    
    $match_stmt = mysqli_prepare($link, $match_query);
    mysqli_stmt_bind_param($match_stmt, 'i', $match_id);
    mysqli_stmt_execute($match_stmt);
    $match_result = mysqli_stmt_get_result($match_stmt);
    $match_data = mysqli_fetch_assoc($match_result);
    mysqli_stmt_close($match_stmt);
    
    if (!$match_data) {
        throw new Exception('Match not found');
    }
    
    // Start transaction
    mysqli_begin_transaction($link);
    
    try {
        // Insert into competition_results
        $insert_query = "
            INSERT INTO competition_results 
            (competition_id, competitor1_id, competitor2_id, winner_id, match_type, round, result_type, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $insert_stmt = mysqli_prepare($link, $insert_query);
        
        // Map bracket_type to match_type ENUM values
        $bracket_type = $match_data['bracket_type'];
        $match_type = 'elimination'; // Default value
        
        switch ($bracket_type) {
            case 'single_elimination':
            case 'kids_elimination':
                $match_type = 'elimination';
                break;
            case 'kids_3_person':
            case 'consolation':
                $match_type = 'consolation';
                break;
            case 'final':
                $match_type = 'final';
                break;
            default:
                $match_type = 'elimination'; // Default fallback
                break;
        }
        
    // Debug: Log the values being inserted
    error_log("=== COMPLETE MATCH DEBUG ===");
    error_log("Raw input data: " . json_encode($input));
    error_log("Parsed values:");
    error_log("  match_id: " . $match_id);
    error_log("  competitor1_id: " . $competitor1_id);
    error_log("  competitor2_id: " . ($competitor2_id ?? 'NULL'));
    error_log("  winner_id: " . $winner_id);
    error_log("  result_type: '" . $result_type . "' (length: " . strlen($result_type) . ")");
    error_log("  notes: " . $notes);
    error_log("Match data from database:");
    error_log("  competition_id: " . $match_data['competition_id']);
    error_log("  match_type: " . $match_type);
    error_log("  round: " . $match_data['round_number']);
    error_log("===============================");
        
        mysqli_stmt_bind_param($insert_stmt, 'iiiisiss', 
            $match_data['competition_id'], 
            $competitor1_id, 
            $competitor2_id, 
            $winner_id, 
            $match_type, 
            $match_data['round_number'], 
            $result_type, 
            $notes
        );
        
        if (!mysqli_stmt_execute($insert_stmt)) {
            throw new Exception('Failed to insert competition result: ' . mysqli_error($link));
        }
        
        $result_id = mysqli_insert_id($link);
        mysqli_stmt_close($insert_stmt);
        
        // Update competition_match_schedule with winner
        $update_query = "
            UPDATE competition_match_schedule 
            SET winner_id = ?, result_type = ?, notes = ?, updated_at = NOW()
            WHERE id = ?
        ";
        
        $update_stmt = mysqli_prepare($link, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'issi', $winner_id, $result_type, $notes, $match_id);
        
        if (!mysqli_stmt_execute($update_stmt)) {
            throw new Exception('Failed to update match: ' . mysqli_error($link));
        }
        
        mysqli_stmt_close($update_stmt);
        
        // Update next round matches with the winner
        updateNextRoundMatches($link, $match_data, $winner_id);
        
        // Commit transaction
        mysqli_commit($link);
        
        echo json_encode([
            'success' => true,
            'message' => 'Match completed successfully',
            'result_id' => $result_id,
            'winner_id' => $winner_id,
            'result_type' => $result_type
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction
        mysqli_rollback($link);
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Update next round matches with the winner
 */
function updateNextRoundMatches($link, $match_data, $winner_id) {
    $competition_id = $match_data['competition_id'];
    $division_key = $match_data['division_key'];
    $current_round = $match_data['round_number'];
    $current_match_id = $match_data['id'];
    
    // Get winner's name and profile picture for display
    $winner_query = "
        SELECT u.first_name, u.last_name, u.profile_picture_url
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        WHERE ce.id = ?
    ";
    
    $winner_stmt = mysqli_prepare($link, $winner_query);
    mysqli_stmt_bind_param($winner_stmt, 'i', $winner_id);
    mysqli_stmt_execute($winner_stmt);
    $winner_result = mysqli_stmt_get_result($winner_stmt);
    $winner_data = mysqli_fetch_assoc($winner_result);
    mysqli_stmt_close($winner_stmt);
    
    $winner_name = '';
    if ($winner_data) {
        $winner_name = trim($winner_data['first_name'] . ' ' . $winner_data['last_name']);
    }
    
    // Determine which round the winner should advance to based on current round and bracket type
    $target_round = null;
    if ($current_round == 1 && $match_data['bracket_type'] == 'kids_3_person') {
        // For 3-person brackets: winner of round 1 goes to final (round 3)
        $target_round = 3;
    } else {
        // For other brackets: winner goes to next round
        $target_round = $current_round + 1;
    }
    
    // Find the target round match that should contain this winner
    $next_match_query = "
        SELECT id, competitor1_id, competitor2_id, round_number, round_label
        FROM competition_match_schedule 
        WHERE competition_id = ? 
        AND division_key = ? 
        AND round_number = ?
        AND (competitor1_id IS NULL OR competitor2_id IS NULL)
        ORDER BY match_number
        LIMIT 1
    ";
    
    $next_match_stmt = mysqli_prepare($link, $next_match_query);
    mysqli_stmt_bind_param($next_match_stmt, 'isi', $competition_id, $division_key, $target_round);
    mysqli_stmt_execute($next_match_stmt);
    $next_match_result = mysqli_stmt_get_result($next_match_stmt);
    $next_match = mysqli_fetch_assoc($next_match_result);
    mysqli_stmt_close($next_match_stmt);
    
    if ($next_match) {
        // Determine which competitor slot to fill
        $update_field = null;
        if ($next_match['competitor1_id'] === null) {
            $update_field = 'competitor1_id';
        } elseif ($next_match['competitor2_id'] === null) {
            $update_field = 'competitor2_id';
        }
        
        if ($update_field) {
            // Update the next round match with both competitor_id and competitor_name
            $name_field = $update_field === 'competitor1_id' ? 'competitor1_name' : 'competitor2_name';
            $update_query = "UPDATE competition_match_schedule SET $update_field = ?, $name_field = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($link, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'isi', $winner_id, $winner_name, $next_match['id']);
            
            if (mysqli_stmt_execute($update_stmt)) {
                error_log("Updated next round match {$next_match['id']} with winner $winner_id ($winner_name)");
            } else {
                error_log("Failed to update next round match: " . mysqli_error($link));
            }
            
            mysqli_stmt_close($update_stmt);
        }
    }
    
    // For 3-person brackets, also advance the loser of round 1 to round 2
    if ($current_round == 1 && $match_data['bracket_type'] == 'kids_3_person') {
        // Get the loser ID (the competitor who didn't win)
        $loser_id = null;
        if ($winner_id == $match_data['competitor1_id']) {
            $loser_id = $match_data['competitor2_id'];
        } elseif ($winner_id == $match_data['competitor2_id']) {
            $loser_id = $match_data['competitor1_id'];
        }
        
        if ($loser_id) {
            // Get loser's name
            $loser_query = "
                SELECT u.first_name, u.last_name, u.profile_picture_url
                FROM competition_entries ce
                LEFT JOIN users u ON ce.user_id = u.id
                WHERE ce.id = ?
            ";
            
            $loser_stmt = mysqli_prepare($link, $loser_query);
            mysqli_stmt_bind_param($loser_stmt, 'i', $loser_id);
            mysqli_stmt_execute($loser_stmt);
            $loser_result = mysqli_stmt_get_result($loser_stmt);
            $loser_data = mysqli_fetch_assoc($loser_result);
            mysqli_stmt_close($loser_stmt);
            
            $loser_name = '';
            if ($loser_data) {
                $loser_name = trim($loser_data['first_name'] . ' ' . $loser_data['last_name']);
            }
            
            // Find round 2 match for the loser
            $loser_match_query = "
                SELECT id, competitor1_id, competitor2_id, round_number, round_label
                FROM competition_match_schedule 
                WHERE competition_id = ? 
                AND division_key = ? 
                AND round_number = 2
                AND (competitor1_id IS NULL OR competitor2_id IS NULL)
                ORDER BY match_number
                LIMIT 1
            ";
            
            $loser_match_stmt = mysqli_prepare($link, $loser_match_query);
            mysqli_stmt_bind_param($loser_match_stmt, 'is', $competition_id, $division_key);
            mysqli_stmt_execute($loser_match_stmt);
            $loser_match_result = mysqli_stmt_get_result($loser_match_stmt);
            $loser_match = mysqli_fetch_assoc($loser_match_result);
            mysqli_stmt_close($loser_match_stmt);
            
            if ($loser_match) {
                // Determine which competitor slot to fill for loser
                $loser_update_field = null;
                if ($loser_match['competitor1_id'] === null) {
                    $loser_update_field = 'competitor1_id';
                } elseif ($loser_match['competitor2_id'] === null) {
                    $loser_update_field = 'competitor2_id';
                }
                
                if ($loser_update_field) {
                    $loser_name_field = $loser_update_field === 'competitor1_id' ? 'competitor1_name' : 'competitor2_name';
                    $loser_update_query = "UPDATE competition_match_schedule SET $loser_update_field = ?, $loser_name_field = ? WHERE id = ?";
                    $loser_update_stmt = mysqli_prepare($link, $loser_update_query);
                    mysqli_stmt_bind_param($loser_update_stmt, 'isi', $loser_id, $loser_name, $loser_match['id']);
                    
                    if (mysqli_stmt_execute($loser_update_stmt)) {
                        error_log("Updated round 2 match {$loser_match['id']} with loser $loser_id ($loser_name)");
                    } else {
                        error_log("Failed to update round 2 match: " . mysqli_error($link));
                    }
                    
                    mysqli_stmt_close($loser_update_stmt);
                }
            }
        }
    }
    
    // For elimination brackets, handle bronze medal match advancement
    if ($current_round == 2 && $match_data['bracket_type'] == 'kids_elimination') {
        // This is a semi-final match - loser should go to bronze medal match
        $loser_id = null;
        if ($winner_id == $match_data['competitor1_id']) {
            $loser_id = $match_data['competitor2_id'];
        } elseif ($winner_id == $match_data['competitor2_id']) {
            $loser_id = $match_data['competitor1_id'];
        }
        
        if ($loser_id) {
            // Get loser's name
            $loser_query = "
                SELECT u.first_name, u.last_name, u.profile_picture_url
                FROM competition_entries ce
                LEFT JOIN users u ON ce.user_id = u.id
                WHERE ce.id = ?
            ";
            
            $loser_stmt = mysqli_prepare($link, $loser_query);
            mysqli_stmt_bind_param($loser_stmt, 'i', $loser_id);
            mysqli_stmt_execute($loser_stmt);
            $loser_result = mysqli_stmt_get_result($loser_stmt);
            $loser_data = mysqli_fetch_assoc($loser_result);
            mysqli_stmt_close($loser_stmt);
            
            $loser_name = '';
            if ($loser_data) {
                $loser_name = trim($loser_data['first_name'] . ' ' . $loser_data['last_name']);
            }
            
            // Find bronze medal match for the loser
            $bronze_match_query = "
                SELECT id, competitor1_id, competitor2_id, round_number, round_label
                FROM competition_match_schedule 
                WHERE competition_id = ? 
                AND division_key = ? 
                AND round_label = 'Bronze Medal Match'
                AND (competitor1_id IS NULL OR competitor2_id IS NULL)
                ORDER BY match_number
                LIMIT 1
            ";
            
            $bronze_match_stmt = mysqli_prepare($link, $bronze_match_query);
            mysqli_stmt_bind_param($bronze_match_stmt, 'is', $competition_id, $division_key);
            mysqli_stmt_execute($bronze_match_stmt);
            $bronze_match_result = mysqli_stmt_get_result($bronze_match_stmt);
            $bronze_match = mysqli_fetch_assoc($bronze_match_result);
            mysqli_stmt_close($bronze_match_stmt);
            
            if ($bronze_match) {
                // Determine which competitor slot to fill for bronze match
                $bronze_update_field = null;
                if ($bronze_match['competitor1_id'] === null) {
                    $bronze_update_field = 'competitor1_id';
                } elseif ($bronze_match['competitor2_id'] === null) {
                    $bronze_update_field = 'competitor2_id';
                }
                
                if ($bronze_update_field) {
                    $bronze_name_field = $bronze_update_field === 'competitor1_id' ? 'competitor1_name' : 'competitor2_name';
                    $bronze_update_query = "UPDATE competition_match_schedule SET $bronze_update_field = ?, $bronze_name_field = ? WHERE id = ?";
                    $bronze_update_stmt = mysqli_prepare($link, $bronze_update_query);
                    mysqli_stmt_bind_param($bronze_update_stmt, 'isi', $loser_id, $loser_name, $bronze_match['id']);
                    
                    if (mysqli_stmt_execute($bronze_update_stmt)) {
                        error_log("Updated bronze medal match {$bronze_match['id']} with semi-final loser $loser_id ($loser_name)");
                    } else {
                        error_log("Failed to update bronze medal match: " . mysqli_error($link));
                    }
                    
                    mysqli_stmt_close($bronze_update_stmt);
                }
            }
        }
    }
}
?>
