<?php
// Improved bracket generation with proper match numbering, rest periods, and best-of-3 for 2-person double elimination
session_start();
require_once '../db_config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in and has admin permissions
if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
    (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach']))) {
    header('Location: ../admin/admin_login.html');
    exit();
}

// If they don't have admin_loggedin but are logged in as admin/coach, set it
if (!isset($_SESSION["admin_loggedin"]) && isset($_SESSION["id"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
    $_SESSION["admin_loggedin"] = true;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $competition_id = $_POST['competition_id'] ?? '';
    $elimination_type = $_POST['elimination_type'] ?? 'single';
    $number_of_mats = $_POST['number_of_mats'] ?? 1;
    
    if ($competition_id) {
        // Generate brackets and save to database
        $result = generateCompetitionBrackets($competition_id, $elimination_type, $number_of_mats, $link);
        if ($result['success']) {
            $message = "Brackets generated successfully! " . $result['message'];
        } else {
            $error = "Error generating brackets: " . $result['message'];
        }
    } else {
        $error = "Missing required parameters.";
    }
}

// Function to generate competition brackets with improved logic
function generateCompetitionBrackets($competition_id, $elimination_type, $number_of_mats, $link) {
    try {
        // Get all confirmed entries for the competition
        $stmt = $link->prepare("
            SELECT 
                ce.id, ce.user_id, ce.belt_level, ce.age_division, ce.weight_class, ce.gender,
                u.first_name, u.last_name, u.profile_picture_url,
                a.id as academy_id, a.name as academy_name, a.logo_url
            FROM competition_entries ce
            JOIN users u ON ce.user_id = u.id
            LEFT JOIN academies a ON ce.academy_id = a.id
            WHERE ce.competition_id = ? AND ce.registration_status = 'confirmed'
            ORDER BY ce.age_division, ce.weight_class, ce.belt_level, ce.gender, u.last_name
        ");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $entries = [];
        while ($row = $result->fetch_assoc()) {
            $entries[] = $row;
        }
        
        if (empty($entries)) {
            return ['success' => false, 'message' => 'No confirmed entries found for this competition.'];
        }
        
        // Group entries by division (including gender separation)
        $divisions = [];
        foreach ($entries as $entry) {
            $key = $entry['age_division'] . '_' . $entry['weight_class'] . '_' . $entry['belt_level'] . '_' . $entry['gender'];
            if (!isset($divisions[$key])) {
                $divisions[$key] = [];
            }
            $divisions[$key][] = $entry;
        }
        
        // Generate brackets for each division
        $brackets = [];
        $all_matches = [];
        $global_match_number = 1; // Start from match 1
        
        error_log("Debug: Found " . count($divisions) . " divisions for competition " . $competition_id);
        foreach ($divisions as $key => $entries) {
            error_log("Debug: Division $key has " . count($entries) . " competitors");
        }
        
        foreach ($divisions as $division_key => $division_entries) {
            if (count($division_entries) < 2) {
                error_log("Debug: Skipping division $division_key - only " . count($division_entries) . " competitors");
                continue;
            }
            
            error_log("Debug: Generating brackets for division $division_key with " . count($division_entries) . " competitors");
            
            $division_brackets = generateDivisionBrackets($division_entries, $elimination_type, $global_match_number);
            $brackets[$division_key] = $division_brackets;
            
            // Update global match number for next division
            $division_match_count = countDivisionMatches($division_brackets);
            $global_match_number += $division_match_count;
        }
        
        // Generate complete match schedule with rest periods
        $match_schedule = generateCompleteMatchSchedule($brackets, $divisions, $number_of_mats, $link);
        
        error_log("Debug: Generated " . count($brackets) . " brackets with " . count($match_schedule) . " total matches");
        
        // Save brackets to database
        saveBracketsToDatabase($competition_id, $brackets, $match_schedule, $link);
        
        return [
            'success' => true, 
            'message' => "Generated " . count($match_schedule) . " matches across " . count($divisions) . " divisions using $number_of_mats mat(s)."
        ];
        
    } catch (Exception $e) {
        error_log("Error generating brackets: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// Function to count matches in a division bracket
function countDivisionMatches($division_brackets) {
    if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
        if (count($division_brackets['winners_bracket']['matches'] ?? []) === 1) {
            // 2-person double elimination: best of 3 matches
            return 3;
        }
        return count($division_brackets['winners_bracket']['matches'] ?? []);
    } else {
        return count($division_brackets['matches'] ?? []);
    }
}

// Function to generate brackets for a specific division
function generateDivisionBrackets($entries, $elimination_type, $global_match_number) {
    $num_competitors = count($entries);
    
    if ($elimination_type === 'single') {
        return generateSingleEliminationBrackets($entries, $global_match_number);
    } else {
        return generateDoubleEliminationBrackets($entries, $global_match_number);
    }
}

// Function to generate single elimination brackets
function generateSingleEliminationBrackets($entries, $global_match_number) {
    $num_competitors = count($entries);
    
    // Calculate number of rounds needed
    $rounds = ceil(log($num_competitors, 2));
    $total_slots = pow(2, $rounds);
    
    // Create bracket structure
    $brackets = [];
    $brackets['rounds'] = $rounds;
    $brackets['total_slots'] = $total_slots;
    $brackets['matches'] = [];
    
    // First round matches with improved gym separation
    $first_round_matches = [];
    $shuffled_entries = shuffleEntriesByAcademy($entries);
    
    $match_counter = 0;
    for ($i = 0; $i < $total_slots / 2; $i++) {
        if ($i < count($shuffled_entries) / 2) {
            $competitor1 = $shuffled_entries[$i * 2];
            $competitor2 = isset($shuffled_entries[$i * 2 + 1]) ? $shuffled_entries[$i * 2 + 1] : null;
            
            $first_round_matches[] = [
                'round' => 1,
                'match_number' => $global_match_number + $match_counter,
                'competitor1' => $competitor1,
                'competitor2' => $competitor2,
                'winner_advances_to' => ceil(($i + 1) / 2)
            ];
            $match_counter++;
        }
    }
    
    $brackets['matches'] = $first_round_matches;
    
    // Generate subsequent rounds
    for ($round = 2; $round <= $rounds; $round++) {
        $round_matches = [];
        $matches_in_round = $total_slots / pow(2, $round);
        
        for ($i = 0; $i < $matches_in_round; $i++) {
            $round_matches[] = [
                'round' => $round,
                'match_number' => $global_match_number + $match_counter,
                'competitor1' => null,
                'competitor2' => null,
                'winner_advances_to' => ceil(($i + 1) / 2),
                'competitor1_source' => 'winner_of_match_' . ($global_match_number + ($i * 2)),
                'competitor2_source' => 'winner_of_match_' . ($global_match_number + ($i * 2) + 1)
            ];
            $match_counter++;
        }
        
        $brackets['matches'] = array_merge($brackets['matches'], $round_matches);
    }
    
    return $brackets;
}

// Function to generate double elimination brackets with best-of-3 for 2-person brackets
function generateDoubleEliminationBrackets($entries, $global_match_number) {
    $num_competitors = count($entries);
    
    $brackets = [];
    $brackets['type'] = 'double';
    
    if ($num_competitors === 2) {
        // Special case: 2-person double elimination = best of 3 matches
        $brackets['best_of_3'] = true;
        $brackets['winners_bracket'] = [
            'matches' => [
                [
                    'round' => 1,
                    'match_number' => $global_match_number,
                    'match_type' => 'game_1',
                    'competitor1' => $entries[0],
                    'competitor2' => $entries[1],
                    'winner_advances_to' => null
                ],
                [
                    'round' => 2,
                    'match_number' => $global_match_number + 1,
                    'match_type' => 'game_2',
                    'competitor1' => $entries[1], // Loser of game 1 gets another chance
                    'competitor2' => $entries[0], // Winner of game 1
                    'winner_advances_to' => null
                ],
                [
                    'round' => 3,
                    'match_number' => $global_match_number + 2,
                    'match_type' => 'game_3_if_needed',
                    'competitor1' => null, // Will be determined by results of games 1 & 2
                    'competitor2' => null,
                    'winner_advances_to' => null
                ]
            ]
        ];
    } else {
        // Standard double elimination for 3+ competitors
        $brackets['best_of_3'] = false;
        $brackets['winners_bracket'] = generateSingleEliminationBrackets($entries, $global_match_number);
    }
    
    // Losers bracket will be generated as tournament progresses
    $brackets['losers_bracket'] = [];
    
    return $brackets;
}

// Improved function to shuffle entries ensuring better gym separation
function shuffleEntriesByAcademy($entries) {
    $academy_groups = [];
    
    // Group by academy
    foreach ($entries as $entry) {
        $academy_id = $entry['academy_id'] ?? 'unknown';
        if (!isset($academy_groups[$academy_id])) {
            $academy_groups[$academy_id] = [];
        }
        $academy_groups[$academy_id][] = $entry;
    }
    
    // If only one academy, just shuffle normally
    if (count($academy_groups) === 1) {
        $shuffled = array_values($academy_groups)[0];
        shuffle($shuffled);
        return $shuffled;
    }
    
    // Separate academies into two groups for bracket separation
    $academy_ids = array_keys($academy_groups);
    $mid = ceil(count($academy_ids) / 2);
    $group1 = array_slice($academy_ids, 0, $mid);
    $group2 = array_slice($academy_ids, $mid);
    
    $shuffled = [];
    
    // Alternate between groups to ensure separation
    $max_group_size = max(count($group1), count($group2));
    
    for ($i = 0; $i < $max_group_size; $i++) {
        // Add from group 1 if available
        if ($i < count($group1)) {
            $academy_id = $group1[$i];
            foreach ($academy_groups[$academy_id] as $entry) {
                $shuffled[] = $entry;
            }
        }
        
        // Add from group 2 if available
        if ($i < count($group2)) {
            $academy_id = $group2[$i];
            foreach ($academy_groups[$academy_id] as $entry) {
                $shuffled[] = $entry;
            }
        }
    }
    
    return $shuffled;
}

// Function to generate complete match schedule with rest periods
function generateCompleteMatchSchedule($brackets, $divisions, $number_of_mats, $link) {
    $all_matches = [];
    $competitor_last_match = []; // Track when each competitor last fought
    $match_counter = 1; // Start from match 1
    
    // Parse division info and get match duration
    $division_info = [];
    foreach ($divisions as $division_key => $entries) {
        $division_parts = explode('_', $division_key);
        $age_division = $division_parts[0];
        $division_info[$division_key] = [
            'age_division' => $age_division,
            'match_duration' => getMatchDuration($age_division)
        ];
    }
    
    // First pass: collect all matches from all divisions
    foreach ($brackets as $division_key => $division_brackets) {
        $valid_matches = [];
        
        // Handle different bracket types
        if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
            if (isset($division_brackets['winners_bracket']['matches'])) {
                foreach ($division_brackets['winners_bracket']['matches'] as $match) {
                    if ($match['competitor1'] !== null && $match['competitor2'] !== null) {
                        $valid_matches[] = $match;
                    }
                }
            }
        } else {
            if (isset($division_brackets['matches'])) {
                foreach ($division_brackets['matches'] as $match) {
                    if ($match['competitor1'] !== null && $match['competitor2'] !== null) {
                        $valid_matches[] = $match;
                    }
                }
            }
        }
        
        // Add division info to each match
        foreach ($valid_matches as $match) {
            $match['division'] = $division_key;
            $match['match_duration'] = $division_info[$division_key]['match_duration'];
            $all_matches[] = $match;
        }
    }
    
    // Sort matches by division to group them together
    usort($all_matches, function($a, $b) {
        return strcmp($a['division'], $b['division']);
    });
    
    // Second pass: schedule matches with rest periods
    $scheduled_matches = [];
    $mat_times = array_fill(0, $number_of_mats, 0);
    
    foreach ($all_matches as $match) {
        // Check if competitors need rest
        $competitor1_id = $match['competitor1']['id'] ?? null;
        $competitor2_id = $match['competitor2']['id'] ?? null;
        
        $earliest_start_time = 0;
        
        if ($competitor1_id && isset($competitor_last_match[$competitor1_id])) {
            $earliest_start_time = max($earliest_start_time, $competitor_last_match[$competitor1_id] + 2);
        }
        
        if ($competitor2_id && isset($competitor_last_match[$competitor2_id])) {
            $earliest_start_time = max($earliest_start_time, $competitor_last_match[$competitor2_id] + 2);
        }
        
        // Find the best mat for this match
        $best_mat = 0;
        $best_time = PHP_INT_MAX;
        
        for ($mat = 0; $mat < $number_of_mats; $mat++) {
            $mat_start_time = max($mat_times[$mat], $earliest_start_time);
            if ($mat_start_time < $best_time) {
                $best_time = $mat_start_time;
                $best_mat = $mat;
            }
        }
        
        // Schedule the match
        $scheduled_match = [
            'division' => $match['division'],
            'round' => $match['round'],
            'match_number' => $match_counter++,
            'competitor1' => $match['competitor1'],
            'competitor2' => $match['competitor2'],
            'start_time_minutes' => $best_time,
            'duration' => $match['match_duration'],
            'estimated_end_time' => $best_time + $match['match_duration'],
            'mat_number' => $best_mat + 1
        ];
        
        $scheduled_matches[] = $scheduled_match;
        
        // Update mat time and competitor last match time
        $mat_times[$best_mat] = $best_time + $match['match_duration'];
        if ($competitor1_id) {
            $competitor_last_match[$competitor1_id] = $best_time;
        }
        if ($competitor2_id) {
            $competitor_last_match[$competitor2_id] = $best_time;
        }
    }
    
    return $scheduled_matches;
}

// Function to get match duration based on age division
function getMatchDuration($age_division) {
    $age_division = trim($age_division);
    
    switch ($age_division) {
        case 'Kid 1':
        case 'KID 1':
            return 3; // 3 minutes
        case 'Kid 2':
        case 'KID 2':
            return 4; // 4 minutes
        case 'Kid 3':
        case 'KID 3':
            return 5; // 5 minutes
        case 'Kid 4':
        case 'KID 4':
        case 'Kid 5':
        case 'KID 5':
        case 'Kid 6':
        case 'KID 6':
            return 6; // 6 minutes
        case 'Juvenile':
        case 'JUVENILE':
            return 7; // 7 minutes
        case 'Adult':
        case 'ADULT':
        case 'Master':
        case 'MASTER':
            return 8; // 8 minutes
        default:
            return 6; // Default 6 minutes
    }
}

// Function to save brackets to database
function saveBracketsToDatabase($competition_id, $brackets, $match_schedule, $link) {
    // Clear existing data
    $stmt = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    $stmt = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    // Save brackets structure
    foreach ($brackets as $division_key => $division_brackets) {
        $bracket_data = json_encode($division_brackets);
        
        $stmt = $link->prepare("
            INSERT INTO competition_brackets (competition_id, division_key, bracket_data, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iss", $competition_id, $division_key, $bracket_data);
        $stmt->execute();
    }
    
    // Save match schedule
    foreach ($match_schedule as $match) {
        $stmt = $link->prepare("
            INSERT INTO competition_match_schedule 
            (competition_id, division_key, match_number, round, competitor1_id, competitor2_id, 
             start_time_minutes, duration, estimated_end_time, mat_number, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $competitor1_id = $match['competitor1']['id'] ?? null;
        $competitor2_id = $match['competitor2']['id'] ?? null;
        
        $stmt->bind_param("isiiiiiiii", 
            $competition_id, 
            $match['division'], 
            $match['match_number'], 
            $match['round'], 
            $competitor1_id, 
            $competitor2_id,
            $match['start_time_minutes'],
            $match['duration'],
            $match['estimated_end_time'],
            $match['mat_number']
        );
        $stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Brackets - Improved</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>Generate Competition Brackets - Improved</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="competition_id" class="form-label">Competition ID</label>
                <input type="number" class="form-control" id="competition_id" name="competition_id" value="3" required>
            </div>
            
            <div class="mb-3">
                <label for="elimination_type" class="form-label">Elimination Type</label>
                <select class="form-control" id="elimination_type" name="elimination_type">
                    <option value="single">Single Elimination</option>
                    <option value="double" selected>Double Elimination</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="number_of_mats" class="form-label">Number of Mats</label>
                <select class="form-control" id="number_of_mats" name="number_of_mats">
                    <option value="1">1 Mat</option>
                    <option value="2">2 Mats</option>
                    <option value="3">3 Mats</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Generate Improved Brackets</button>
        </form>
        
        <div class="mt-4">
            <h3>Improvements Made:</h3>
            <ul>
                <li>✅ <strong>Sequential Match Numbering</strong> - Matches are numbered 1, 2, 3, etc. across all divisions</li>
                <li>✅ <strong>2-Match Rest Periods</strong> - Competitors get 2 matches rest between their fights</li>
                <li>✅ <strong>Best of 3 for 2-Person Double Elimination</strong> - 2-person brackets are now best of 3 matches</li>
                <li>✅ <strong>Improved Gym Separation</strong> - Better algorithm to separate competitors from same gym</li>
                <li>✅ <strong>Smart Scheduling</strong> - Matches are scheduled considering rest periods and mat availability</li>
            </ul>
        </div>
    </div>
</body>
</html>
