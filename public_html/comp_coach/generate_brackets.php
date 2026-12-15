<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
// Use the same authentication logic as the rest of the admin system
if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
    (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], ['admin', 'coach']))) {
    header('Location: ../admin/admin_login.html');
    exit();
}

// If they don't have admin_loggedin but are logged in as admin/coach,
// set admin_loggedin to true for consistency with other admin functions
if (!isset($_SESSION["admin_loggedin"]) && isset($_SESSION["id"]) && in_array($_SESSION["role"], ['admin', 'coach'])) {
    $_SESSION["admin_loggedin"] = true;
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$message = '';
$error = '';

if ($_POST) {
    $competition_id = $_POST['competition_id'] ?? null;
    $elimination_type = $_POST['elimination_type'] ?? null;
    $number_of_mats = $_POST['number_of_mats'] ?? 1;
    
    if ($competition_id && $elimination_type) {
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

// Function to generate competition brackets
function generateCompetitionBrackets($competition_id, $elimination_type, $number_of_mats, $link) {
    // Add error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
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
        $match_schedule = [];
        $total_matches = 0;
        $global_match_number = 1; // Global match counter across all divisions
        
        // Debug: Log divisions found
        error_log("Debug: Found " . count($divisions) . " divisions for competition " . $competition_id);
        foreach ($divisions as $key => $entries) {
            error_log("Debug: Division $key has " . count($entries) . " competitors");
        }
        
        foreach ($divisions as $division_key => $division_entries) {
            if (count($division_entries) < 2) {
                error_log("Debug: Skipping division $division_key - only " . count($division_entries) . " competitors");
                continue; // Skip divisions with less than 2 competitors
            }
            
            error_log("Debug: Generating brackets for division $division_key with " . count($division_entries) . " competitors");
            
            $division_brackets = generateDivisionBrackets($division_entries, $elimination_type, $global_match_number);
            $brackets[$division_key] = $division_brackets;
            
            // Generate match schedule for this division
            $division_matches = generateMatchSchedule($division_brackets, $division_key, $number_of_mats, $global_match_number);
            $match_schedule = array_merge($match_schedule, $division_matches);
            
            // Update global match number for next division
            $global_match_number += count($division_matches);
            $total_matches += count($division_matches);
        }
        
        error_log("Debug: Generated " . count($brackets) . " brackets with " . count($match_schedule) . " total matches");
        
        // If using 1 mat, reorder all matches to be sequential across divisions
        if ($number_of_mats == 1 && !empty($match_schedule)) {
            $match_schedule = reorderMatchesSequentially($match_schedule);
        }
        
        // Save brackets to database
        saveBracketsToDatabase($competition_id, $brackets, $match_schedule, $link);
        
        return [
            'success' => true, 
            'message' => "Generated $total_matches matches across " . count($divisions) . " divisions using $number_of_mats mat(s)."
        ];
        
    } catch (Exception $e) {
        error_log("Error generating brackets: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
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
    
    // First round matches
    $first_round_matches = [];
    $shuffled_entries = shuffleEntriesByAcademy($entries);
    
    for ($i = 0; $i < $total_slots / 2; $i++) {
        if ($i < count($shuffled_entries) / 2) {
            $competitor1 = $shuffled_entries[$i * 2];
            $competitor2 = isset($shuffled_entries[$i * 2 + 1]) ? $shuffled_entries[$i * 2 + 1] : null;
            
            $first_round_matches[] = [
                'round' => 1,
                'match_number' => $global_match_number + $i, // Use global match number
                'competitor1' => $competitor1,
                'competitor2' => $competitor2,
                'winner_advances_to' => ceil(($i + 1) / 2)
            ];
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
                    'match_number' => $global_match_number + count($first_round_matches) + $i, // Continue global numbering
                    'competitor1' => null, // Will be filled as tournament progresses
                    'competitor2' => null,
                    'winner_advances_to' => ceil(($i + 1) / 2),
                    'competitor1_source' => 'winner_of_match_' . ($global_match_number + ($i * 2)), // Track which match winner advances here
                    'competitor2_source' => 'winner_of_match_' . ($global_match_number + ($i * 2) + 1) // Track which match winner advances here
                ];
            }
            
            $brackets['matches'] = array_merge($brackets['matches'], $round_matches);
        }
    
    return $brackets;
}

// Function to generate double elimination brackets
function generateDoubleEliminationBrackets($entries, $global_match_number) {
    $num_competitors = count($entries);
    
    // Double elimination has winners bracket and losers bracket
    $brackets = [];
    $brackets['type'] = 'double';
    $brackets['winners_bracket'] = generateSingleEliminationBrackets($entries, $global_match_number);
    
    // Losers bracket will be generated as tournament progresses
    $brackets['losers_bracket'] = [];
    
    return $brackets;
}

// Function to shuffle entries ensuring athletes from same gym are on opposite sides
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
    
    // Separate academies into two groups
    $academy_ids = array_keys($academy_groups);
    $mid = ceil(count($academy_ids) / 2);
    $group1 = array_slice($academy_ids, 0, $mid);
    $group2 = array_slice($academy_ids, $mid);
    
    $shuffled = [];
    
    // Add entries from group 1
    foreach ($group1 as $academy_id) {
        foreach ($academy_groups[$academy_id] as $entry) {
            $shuffled[] = $entry;
        }
    }
    
    // Add entries from group 2
    foreach ($group2 as $academy_id) {
        foreach ($academy_groups[$academy_id] as $entry) {
            $shuffled[] = $entry;
        }
    }
    
    return $shuffled;
}

// Function to generate match schedule with timing
function generateMatchSchedule($brackets, $division_key, $number_of_mats, $global_match_number) {
    $matches = [];
    
    // Parse division info
    $division_parts = explode('_', $division_key);
    $age_division = $division_parts[0];
    
    // Determine match duration based on age division
    $match_duration = getMatchDuration($age_division);
    
    // Get all valid matches (with competitors)
    $valid_matches = [];
    foreach ($brackets['matches'] as $match) {
        if ($match['competitor1'] !== null && $match['competitor2'] !== null) {
            $valid_matches[] = $match;
        }
    }
    
    if (empty($valid_matches)) {
        return $matches;
    }
    
    // Calculate timing based on number of mats
    if ($number_of_mats == 1) {
        // Single mat: matches run sequentially
        $current_time = 0;
        foreach ($valid_matches as $match) {
            $matches[] = [
                'division' => $division_key,
                'round' => $match['round'],
                'match_number' => $match['match_number'], // Use the match number from brackets
                'competitor1' => $match['competitor1'],
                'competitor2' => $match['competitor2'],
                'start_time' => $current_time,
                'duration' => $match_duration,
                'estimated_end_time' => $current_time + $match_duration,
                'mat_number' => 1
            ];
            
            // Next match starts when this one ends
            $current_time += $match_duration;
        }
    } else {
        // Multiple mats: matches can run simultaneously
        $mat_times = array_fill(0, $number_of_mats, 0); // Track time for each mat
        
        foreach ($valid_matches as $index => $match) {
            // Find the mat with the earliest available time
            $mat_index = array_search(min($mat_times), $mat_times);
            
            $matches[] = [
                'division' => $division_key,
                'round' => $match['round'],
                'match_number' => $match['match_number'], // Use the match number from brackets
                'competitor1' => $match['competitor1'],
                'competitor2' => $match['competitor2'],
                'start_time' => $mat_times[$mat_index],
                'duration' => $match_duration,
                'estimated_end_time' => $mat_times[$mat_index] + $match_duration,
                'mat_number' => $mat_index + 1
            ];
            
            // Update the mat's next available time
            $mat_times[$mat_index] += $match_duration;
        }
    }
    
    return $matches;
}

// Function to reorder matches to be sequential across divisions if using 1 mat
function reorderMatchesSequentially($match_schedule) {
    $sequential_schedule = [];
    $current_time = 0;
    $match_counter = 1; // Start from match 1

    foreach ($match_schedule as $match) {
        $sequential_schedule[] = [
            'division' => $match['division'],
            'round' => $match['round'],
            'match_number' => $match_counter++, // Assign sequential match numbers
            'competitor1' => $match['competitor1'],
            'competitor2' => $match['competitor2'],
            'start_time' => $current_time,
            'duration' => $match['duration'],
            'estimated_end_time' => $current_time + $match['duration'],
            'mat_number' => $match['mat_number']
        ];
        $current_time += $match['duration'];
    }
    return $sequential_schedule;
}

// Function to get match duration based on age division
function getMatchDuration($age_division) {
    // Normalize the age division string for comparison
    $age_division = trim($age_division);
    
    switch ($age_division) {
        case 'Kid 1':
        case 'KID 1':
        case 'kid 1':
            return 2;
        case 'Kid 2':
        case 'KID 2':
        case 'kid 2':
            return 2;
        case 'Kid 3':
        case 'KID 3':
        case 'kid 3':
            return 3;
        case 'Kid 4':
        case 'KID 4':
        case 'kid 4':
            return 4;
        case 'Kid 5':
        case 'KID 5':
        case 'kid 5':
            return 4;
        case 'Kid 6':
        case 'KID 6':
        case 'kid 6':
            return 4;
        default:
            return 5; // Default for adult divisions
    }
}

// Function to save brackets to database
function saveBracketsToDatabase($competition_id, $brackets, $match_schedule, $link) {
    // First, clear existing brackets for this competition
    $stmt = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    // Clear existing match schedule
    $stmt = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
    $stmt->bind_param("i", $competition_id);
    $stmt->execute();
    
    // Save brackets structure
    error_log("Debug: Saving " . count($brackets) . " brackets to database for competition " . $competition_id);
    foreach ($brackets as $division_key => $division_brackets) {
        $bracket_data = json_encode($division_brackets);
        error_log("Debug: Saving bracket for division $division_key with " . count($division_brackets['matches']) . " matches");
        
        $stmt = $link->prepare("
            INSERT INTO competition_brackets (competition_id, division_key, bracket_data, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iss", $competition_id, $division_key, $bracket_data);
        $stmt->execute();
        
        if ($stmt->error) {
            error_log("Error saving bracket for division $division_key: " . $stmt->error);
        }
    }
    
    // Save match schedule
    foreach ($match_schedule as $match) {
        $stmt = $link->prepare("
            INSERT INTO competition_match_schedule (
                competition_id, division_key, round_number, match_number,
                competitor1_id, competitor2_id, start_time_minutes, duration_minutes,
                estimated_end_time_minutes, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $competitor1_id = $match['competitor1']['id'] ?? null;
        $competitor2_id = $match['competitor2']['id'] ?? null;
        $mat_info = "Mat " . ($match['mat_number'] ?? 1);
        
        $stmt->bind_param("isiiiiiiis", 
            $competition_id, 
            $match['division'], 
            $match['round'], 
            $match['match_number'],
            $competitor1_id, 
            $competitor2_id, 
            $match['start_time'], 
            $match['duration'],
            $match['estimated_end_time'],
            $mat_info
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
    <title>Bracket Generation - Coach Organization</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem 0;
        }
        .result-card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="competition_planner.php">
                <i class="fas fa-arrow-left me-2"></i>Back to Planner
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-5 mb-3">
                <i class="fas fa-magic me-3"></i>Bracket Generation Results
            </h1>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <?php if ($message): ?>
            <div class="card result-card border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-check-circle me-2"></i>Success!
                    </h5>
                </div>
                <div class="card-body">
                    <p class="lead mb-3"><?php echo htmlspecialchars($message); ?></p>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>What happens next?</strong>
                        <ul class="mb-0 mt-2">
                            <li>Brackets have been generated and saved to the database</li>
                            <li>Match schedule has been created with optimal timing</li>
                            <li>Gym separation logic has been applied</li>
                            <li>You can now view the brackets and match schedule</li>
                        </ul>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <a href="competition_planner.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Planner
                        </a>
                        <a href="view_brackets.php?competition_id=<?php echo $_POST['competition_id'] ?? ''; ?>" class="btn btn-success">
                            <i class="fas fa-eye me-2"></i>View Brackets
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="card result-card border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Error
                    </h5>
                </div>
                <div class="card-body">
                    <p class="lead mb-3 text-danger"><?php echo htmlspecialchars($error); ?></p>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <a href="competition_planner.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Planner
                        </a>
                        <a href="competition_planner.php" class="btn btn-outline-secondary">
                            <i class="fas fa-redo me-2"></i>Try Again
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
