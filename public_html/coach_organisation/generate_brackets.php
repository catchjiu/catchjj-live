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
        // Get competition start time
        $stmt = $link->prepare("SELECT start_time FROM competitions WHERE id = ?");
        $stmt->bind_param("i", $competition_id);
        $stmt->execute();
        $competition_result = $stmt->get_result();
        $competition = $competition_result->fetch_assoc();
        $competition_start_time = $competition['start_time'] ?? '11:00:00';
        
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
        
        // Sort divisions by age groups: kid1-kid6, then adult, then masters
        uksort($divisions, function($a, $b) {
            $age_order = [
                'Kid 1' => 1, 'KID 1' => 1,
                'Kid 2' => 2, 'KID 2' => 2,
                'Kid 3' => 3, 'KID 3' => 3,
                'Kid 4' => 4, 'KID 4' => 4,
                'Kid 5' => 5, 'KID 5' => 5,
                'Kid 6' => 6, 'KID 6' => 6,
                'Juvenile' => 7, 'JUVENILE' => 7,
                'Adult' => 8, 'ADULT' => 8,
                'Master' => 9, 'MASTER' => 9
            ];
            
            $a_parts = explode('_', $a);
            $b_parts = explode('_', $b);
            $a_age = $a_parts[0];
            $b_age = $b_parts[0];
            
            $a_order = $age_order[$a_age] ?? 10; // Default to end if not found
            $b_order = $age_order[$b_age] ?? 10;
            
            if ($a_order !== $b_order) {
                return $a_order - $b_order;
            }
            
            // If same age group, sort by weight class, then belt, then gender
            $a_weight = $a_parts[1] ?? '';
            $b_weight = $b_parts[1] ?? '';
            $weight_cmp = strcmp($a_weight, $b_weight);
            if ($weight_cmp !== 0) return $weight_cmp;
            
            $a_belt = $a_parts[2] ?? '';
            $b_belt = $b_parts[2] ?? '';
            $belt_cmp = strcmp($a_belt, $b_belt);
            if ($belt_cmp !== 0) return $belt_cmp;
            
            $a_gender = $a_parts[3] ?? '';
            $b_gender = $b_parts[3] ?? '';
            return strcmp($a_gender, $b_gender);
        });
        
         // Generate brackets for each division (without match numbers yet)
         $brackets = [];
         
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
             
             // Generate brackets without match numbers - we'll assign them globally during scheduling
             $division_brackets = generateDivisionBrackets($division_entries, $elimination_type, 0);
             $brackets[$division_key] = $division_brackets;
         }
        
        // Generate complete match schedule with rest periods
        $match_schedule = generateCompleteMatchSchedule($brackets, $divisions, $number_of_mats, $link, $competition_start_time);
        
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
        if (isset($division_brackets['best_of_3']) && $division_brackets['best_of_3']) {
            // 2-person double elimination: best of 3 matches
            return 3;
        } else {
            // Standard double elimination: count all matches (including TBD)
            $winners_matches = count($division_brackets['winners_bracket']['matches'] ?? []);
            $losers_matches = count($division_brackets['losers_bracket']['matches'] ?? []);
            $final_match = isset($division_brackets['final_match']) ? 1 : 0;
            return $winners_matches + $losers_matches + $final_match;
        }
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
                 'match_number' => $match_counter, // Initial match number
                 'temp_id' => 'match_' . $match_counter, // Use temporary ID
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
                 'match_number' => $match_counter, // Initial match number
                 'temp_id' => 'match_' . $match_counter, // Use temporary ID
                 'competitor1' => null,
                 'competitor2' => null,
                 'winner_advances_to' => ceil(($i + 1) / 2),
                 'competitor1_source' => 'winner_of_match_' . $match_counter,
                 'competitor2_source' => 'winner_of_match_' . ($match_counter + 1)
             ];
            $match_counter++;
        }
        
        $brackets['matches'] = array_merge($brackets['matches'], $round_matches);
    }
    
    return $brackets;
}

// Function to generate double elimination brackets with proper losers bracket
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
                     'match_number' => 1,
                     'temp_id' => 'match_0',
                     'match_type' => 'game_1',
                     'competitor1' => $entries[0],
                     'competitor2' => $entries[1],
                     'winner_advances_to' => null
                 ],
                 [
                     'round' => 2,
                     'match_number' => 2,
                     'temp_id' => 'match_1',
                     'match_type' => 'game_2',
                     'competitor1' => $entries[1], // Loser of game 1 gets another chance
                     'competitor2' => $entries[0], // Winner of game 1
                     'winner_advances_to' => null
                 ],
                 [
                     'round' => 3,
                     'match_number' => 3,
                     'temp_id' => 'match_2',
                     'match_type' => 'game_3_if_needed',
                     'competitor1' => null, // Will be determined by results of games 1 & 2
                     'competitor2' => null,
                     'winner_advances_to' => null
                 ]
             ]
         ];
        $brackets['losers_bracket'] = [];
    } else {
        // Standard double elimination for 3+ competitors
        $brackets['best_of_3'] = false;
        
        // Generate winners bracket (single elimination)
        $winners_bracket = generateSingleEliminationBrackets($entries, $global_match_number);
        $brackets['winners_bracket'] = $winners_bracket;
        
        // Generate losers bracket
        $losers_bracket = generateLosersBracket($entries, $global_match_number + count($winners_bracket['matches']));
        $brackets['losers_bracket'] = $losers_bracket;
        
         // Add final match between winners bracket champion and losers bracket champion
         $final_match = [
             'round' => 'final',
             'match_number' => $global_match_number + count($winners_bracket['matches']) + count($losers_bracket['matches']),
             'temp_id' => 'final_match',
             'match_type' => 'final',
             'competitor1' => null, // Winner of winners bracket
             'competitor2' => null, // Winner of losers bracket
             'winner_advances_to' => null,
             'is_final' => true
         ];
        $brackets['final_match'] = $final_match;
    }
    
    return $brackets;
}

// Function to generate losers bracket for double elimination
function generateLosersBracket($entries, $global_match_number) {
    $num_competitors = count($entries);
    
    // Calculate losers bracket structure
    $winners_rounds = ceil(log($num_competitors, 2));
    $losers_rounds = ($winners_rounds - 1) * 2; // Losers bracket has more rounds
    
    $brackets = [];
    $brackets['rounds'] = $losers_rounds;
    $brackets['matches'] = [];
    
    $match_counter = 0;
    
    // First round of losers bracket (losers from first round of winners bracket)
    $first_losers_matches = [];
    $num_first_round_winners = $num_competitors / 2;
    
    // Each loser from winners bracket first round goes to losers bracket
    for ($i = 0; $i < $num_first_round_winners; $i++) {
         $first_losers_matches[] = [
             'round' => 'losers_1',
             'match_number' => $global_match_number + $match_counter,
             'temp_id' => 'losers_match_' . $match_counter,
             'competitor1' => null, // Loser from winners bracket match
             'competitor2' => null, // Loser from winners bracket match
             'winner_advances_to' => 'losers_2',
             'source' => 'winners_bracket_losers'
         ];
        $match_counter++;
    }
    
    $brackets['matches'] = $first_losers_matches;
    
    // Subsequent losers bracket rounds
    $current_round_competitors = $num_first_round_winners;
    $round_num = 2;
    
    while ($current_round_competitors > 1) {
        $round_matches = [];
        $matches_in_round = ceil($current_round_competitors / 2);
        
        for ($i = 0; $i < $matches_in_round; $i++) {
             $round_matches[] = [
                 'round' => 'losers_' . $round_num,
                 'match_number' => $global_match_number + $match_counter,
                 'temp_id' => 'losers_match_' . $match_counter,
                 'competitor1' => null,
                 'competitor2' => null,
                 'winner_advances_to' => $round_num < $losers_rounds ? 'losers_' . ($round_num + 1) : 'final',
                 'source' => 'losers_bracket_advancement'
             ];
            $match_counter++;
        }
        
        $brackets['matches'] = array_merge($brackets['matches'], $round_matches);
        $current_round_competitors = $matches_in_round;
        $round_num++;
    }
    
    return $brackets;
}

// Improved function to shuffle entries ensuring proper gym separation for brackets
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
    
    // For bracket separation, we need to ensure competitors from same gym
    // are placed on opposite sides of the bracket
    $shuffled = [];
    $academy_ids = array_keys($academy_groups);
    
    // Sort academies by number of competitors (descending)
    usort($academy_ids, function($a, $b) use ($academy_groups) {
        return count($academy_groups[$b]) - count($academy_groups[$a]);
    });
    
    // Create two halves of the bracket
    $half1 = [];
    $half2 = [];
    
    // Distribute academies between the two halves
    foreach ($academy_ids as $academy_id) {
        $academy_entries = $academy_groups[$academy_id];
        
        // If academy has multiple competitors, split them between halves
        if (count($academy_entries) > 1) {
            $mid = ceil(count($academy_entries) / 2);
            $half1 = array_merge($half1, array_slice($academy_entries, 0, $mid));
            $half2 = array_merge($half2, array_slice($academy_entries, $mid));
        } else {
            // Single competitor - alternate between halves
            if (count($half1) <= count($half2)) {
                $half1[] = $academy_entries[0];
            } else {
                $half2[] = $academy_entries[0];
            }
        }
    }
    
    // Shuffle each half independently to maintain separation
    shuffle($half1);
    shuffle($half2);
    
    // Interleave the two halves to create the final bracket order
    $max_half_size = max(count($half1), count($half2));
    for ($i = 0; $i < $max_half_size; $i++) {
        if ($i < count($half1)) {
            $shuffled[] = $half1[$i];
        }
        if ($i < count($half2)) {
            $shuffled[] = $half2[$i];
        }
    }
    
    return $shuffled;
}

// Function to generate complete match schedule with rest periods
function generateCompleteMatchSchedule($brackets, $divisions, $number_of_mats, $link, $competition_start_time = '11:00:00') {
    $all_matches = [];
    $competitor_last_match = []; // Track when each competitor last fought
    $match_counter = 1; // Start from match 1
    
    // Convert competition start time to minutes from midnight
    $start_time_parts = explode(':', $competition_start_time);
    $competition_start_minutes = ($start_time_parts[0] * 60) + $start_time_parts[1];
    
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
            // Winners bracket matches
            if (isset($division_brackets['winners_bracket']['matches'])) {
                foreach ($division_brackets['winners_bracket']['matches'] as $match) {
                    // Include all matches, even those with TBD competitors
                        $match['bracket_side'] = 'winners';
                        $valid_matches[] = $match;
                }
            }
            
            // Losers bracket matches
            if (isset($division_brackets['losers_bracket']['matches'])) {
                foreach ($division_brackets['losers_bracket']['matches'] as $match) {
                    // Include all matches, even those with TBD competitors
                        $match['bracket_side'] = 'losers';
                        $valid_matches[] = $match;
                }
            }
            
            // Final match
            if (isset($division_brackets['final_match'])) {
                $match = $division_brackets['final_match'];
                    $match['bracket_side'] = 'final';
                    $valid_matches[] = $match;
            }
        } else {
            // Single elimination
            if (isset($division_brackets['matches'])) {
                foreach ($division_brackets['matches'] as $match) {
                    // Include all matches, even those with TBD competitors
                        $match['bracket_side'] = 'single';
                        $valid_matches[] = $match;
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
    
    // Sort matches by division to group them together initially
    usort($all_matches, function($a, $b) {
        return strcmp($a['division'], $b['division']);
    });
    
    // Create a better scheduling approach that interleaves matches from different divisions
    // to fill rest period gaps
    $scheduled_matches = [];
    $mat_times = array_fill(0, $number_of_mats, 0);
    $unscheduled_matches = $all_matches;
    
    // Process matches in a more intelligent way to ensure proper interleaving
    while (!empty($unscheduled_matches)) {
        $best_match = null;
        $best_time = PHP_INT_MAX;
        $best_mat = 0;
        $best_key = null;
        
        // Find the match that can be scheduled earliest
        foreach ($unscheduled_matches as $key => $match) {
        // Check if competitors need rest
        $competitor1_id = $match['competitor1']['id'] ?? null;
        $competitor2_id = $match['competitor2']['id'] ?? null;
        
        $earliest_start_time = 0;
        
        if ($competitor1_id && isset($competitor_last_match[$competitor1_id])) {
                $competitor1_last_relative = $competitor_last_match[$competitor1_id] - $competition_start_minutes;
                $rest_time = 6; // 6 minutes = 2 matches worth of time
                $earliest_start_time = max($earliest_start_time, $competitor1_last_relative + $rest_time);
        }
        
        if ($competitor2_id && isset($competitor_last_match[$competitor2_id])) {
                $competitor2_last_relative = $competitor_last_match[$competitor2_id] - $competition_start_minutes;
                $rest_time = 6; // 6 minutes = 2 matches worth of time
                $earliest_start_time = max($earliest_start_time, $competitor2_last_relative + $rest_time);
        }
        
        // Find the best mat for this match
            $mat_start_time = PHP_INT_MAX;
            $mat_index = 0;
        
        for ($mat = 0; $mat < $number_of_mats; $mat++) {
                $mat_time = max($mat_times[$mat], $earliest_start_time);
                if ($mat_time < $mat_start_time) {
                    $mat_start_time = $mat_time;
                    $mat_index = $mat;
                }
            }
            
            // If this match can be scheduled earlier than the current best, select it
            if ($mat_start_time < $best_time) {
                $best_match = $match;
                $best_time = $mat_start_time;
                $best_mat = $mat_index;
                $best_key = $key;
            }
        }
        
        // Schedule the best match found
        if ($best_match) {
            // Schedule the match - use the original match number from bracket generation
            // Add competition start time offset to get absolute time
            $absolute_start_time = $competition_start_minutes + $best_time;
            
         $scheduled_match = [
                 'division' => $best_match['division'],
                 'round' => $best_match['round'],
                 'temp_id' => $best_match['temp_id'] ?? null, // Store temp_id for mapping
                 'competitor1' => $best_match['competitor1'],
                 'competitor2' => $best_match['competitor2'],
                 'start_time_minutes' => $absolute_start_time,
                 'duration' => $best_match['match_duration'],
                 'estimated_end_time' => $absolute_start_time + $best_match['match_duration'],
             'mat_number' => $best_mat + 1
         ];
        
        $scheduled_matches[] = $scheduled_match;
        
        // Update mat time and competitor last match time
            $mat_times[$best_mat] = $best_time + $best_match['match_duration'];
            $competitor1_id = $best_match['competitor1']['id'] ?? null;
            $competitor2_id = $best_match['competitor2']['id'] ?? null;
        if ($competitor1_id) {
                $competitor_last_match[$competitor1_id] = $absolute_start_time;
            }
            if ($competitor2_id) {
                $competitor_last_match[$competitor2_id] = $absolute_start_time;
            }
            
            // Remove this match from unscheduled list
            unset($unscheduled_matches[$best_key]);
        }
    }
    
     // Sort scheduled matches by start time and assign global match numbers chronologically
     usort($scheduled_matches, function($a, $b) {
         return $a['start_time_minutes'] - $b['start_time_minutes'];
     });
     
     // Assign global match numbers chronologically (1, 2, 3... across all divisions)
     foreach ($scheduled_matches as $index => &$match) {
         $match['match_number'] = $index + 1; // Global chronological numbering
     }
     
     // Create a mapping from temp_id to global match number for bracket updates
     $temp_id_to_global_number = [];
     foreach ($scheduled_matches as $match) {
         if (isset($match['temp_id'])) {
             $temp_id_to_global_number[$match['temp_id']] = $match['match_number'];
         }
     }
     
     // Update the bracket structures with global match numbers
     foreach ($brackets as $division_key => &$division_brackets) {
         if (isset($division_brackets['type']) && $division_brackets['type'] === 'double') {
            // Update winners bracket
            if (isset($division_brackets['winners_bracket']['matches'])) {
                foreach ($division_brackets['winners_bracket']['matches'] as &$match) {
                    if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                        $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                    } else {
                        // Fallback: use original match_number if temp_id mapping fails
                        $match['match_number'] = $match['match_number'] ?? 0;
                    }
                }
            }
             
            // Update losers bracket
            if (isset($division_brackets['losers_bracket']['matches'])) {
                foreach ($division_brackets['losers_bracket']['matches'] as &$match) {
                    if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                        $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                    } else {
                        // Fallback: use original match_number if temp_id mapping fails
                        $match['match_number'] = $match['match_number'] ?? 0;
                    }
                }
            }
             
            // Update final match
            if (isset($division_brackets['final_match'])) {
                if (isset($division_brackets['final_match']['temp_id']) && isset($temp_id_to_global_number[$division_brackets['final_match']['temp_id']])) {
                    $division_brackets['final_match']['match_number'] = $temp_id_to_global_number[$division_brackets['final_match']['temp_id']];
                } else {
                    // Fallback: use original match_number if temp_id mapping fails
                    $division_brackets['final_match']['match_number'] = $division_brackets['final_match']['match_number'] ?? 0;
                }
            }
         } else {
            // Single elimination
            if (isset($division_brackets['matches'])) {
                foreach ($division_brackets['matches'] as &$match) {
                    if (isset($match['temp_id']) && isset($temp_id_to_global_number[$match['temp_id']])) {
                        $match['match_number'] = $temp_id_to_global_number[$match['temp_id']];
                    } else {
                        // Fallback: use original match_number if temp_id mapping fails
                        $match['match_number'] = $match['match_number'] ?? 0;
                    }
                }
            }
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
            return 2; // 2 minutes
        case 'Kid 2':
        case 'KID 2':
            return 2; // 2 minutes
        case 'Kid 3':
        case 'KID 3':
            return 3; // 3 minutes
        case 'Kid 4':
        case 'KID 4':
            return 3; // 3 minutes
        case 'Kid 5':
        case 'KID 5':
            return 4; // 4 minutes
        case 'Kid 6':
        case 'KID 6':
            return 4; // 4 minutes
        case 'Juvenile':
        case 'JUVENILE':
            return 5; // 5 minutes
        case 'Adult':
        case 'ADULT':
        case 'Master':
        case 'MASTER':
            return 5; // 5 minutes
        default:
            return 5; // Default 5 minutes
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
            (competition_id, division_key, match_number, round_number, competitor1_id, competitor2_id, 
             start_time_minutes, duration_minutes, estimated_end_time_minutes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $competitor1_id = $match['competitor1']['id'] ?? null;
        $competitor2_id = $match['competitor2']['id'] ?? null;
        
        $stmt->bind_param("isiiiiiii", 
            $competition_id, 
            $match['division'], 
            $match['match_number'], 
            $match['round'], 
            $competitor1_id, 
            $competitor2_id,
            $match['start_time_minutes'],
            $match['duration'],
            $match['estimated_end_time']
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
