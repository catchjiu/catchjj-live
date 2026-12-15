<?php
/**
 * Bracket Generator - Main Interface
 * 
 * A comprehensive tool for generating and managing competition brackets
 * Features:
 * - Clear all brackets and results
 * - Generate new brackets based on age division, weight class, and gender
 * - Advanced bracket logic for different age groups
 * - Automatic timing and scheduling
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Database connection - try multiple paths
$db_paths = [
    '../db_config.php',      // One level up
    '../../db_config.php',   // Two levels up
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
    error_log("Critical: Database config file not found. Tried paths: " . implode(', ', $db_paths));
    die("Database configuration file not found. Please check the file paths.");
}

// Test database connection
if (!isset($link) || !$link) {
    error_log("Critical: Database connection not available");
    die("Database connection failed. Please check the configuration.");
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    error_log("AJAX request received: " . $_POST['action']);
    
    try {
        switch ($_POST['action']) {
            case 'clear_all':
                $result = clearAllBracketsAndResults();
                break;
            case 'get_competitors':
                $result = getCompetitorsForDivision($_POST['age_division'], $_POST['weight_class'], $_POST['gender']);
                break;
            case 'get_divisions':
                $result = getAvailableDivisions($_POST['competition_id']);
                break;
            case 'generate_brackets':
                $result = generateBrackets($_POST['competition_id'], $_POST['competitors'], $_POST['age_division'], $_POST['weight_class'], $_POST['gender']);
                break;
            case 'generate_all_brackets':
                error_log("generate_all_brackets called with competition_id: " . $_POST['competition_id']);
                error_log("divisions data: " . print_r($_POST['divisions'], true));
                $divisions = json_decode($_POST['divisions'], true);
                error_log("decoded divisions: " . print_r($divisions, true));
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('Invalid JSON in divisions data: ' . json_last_error_msg());
                }
                
                $result = generateAllBrackets($_POST['competition_id'], $divisions);
                error_log("generateAllBrackets completed successfully");
                break;
            case 'get_competitions':
                $result = getCompetitions();
                break;
            case 'test_generate':
                $result = ['message' => 'Test endpoint working', 'timestamp' => date('Y-m-d H:i:s')];
                break;
            default:
                throw new Exception('Invalid action');
        }
        
        echo json_encode(['success' => true, 'data' => $result]);
    } catch (Exception $e) {
        error_log("Exception in AJAX handler: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Get competitions for dropdown
$competitions = getCompetitions();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bracket Generator - Catch Jiu Jitsu</title>
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="css/generator.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-cogs"></i>
                    <h1>Bracket Generator</h1>
                </div>
                <nav class="nav">
                    <a href="../index.php" class="nav-link">
                        <i class="fas fa-arrow-left"></i>
                        Back to Brackets
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <!-- Warning Section -->
            <div class="warning-section">
                <div class="warning-card">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>⚠️ Production Database</h3>
                    <p>You are working with the production database. All changes will affect live data.</p>
                </div>
            </div>

            <!-- Clear All Section -->
            <section class="section">
                <div class="section-header">
                    <h2><i class="fas fa-trash-alt"></i> Clear All Data</h2>
                    <p>Remove all existing brackets and results from the database</p>
                </div>
                <div class="section-content">
                    <button id="clearAllBtn" class="btn btn-danger">
                        <i class="fas fa-trash"></i>
                        Clear All Brackets & Results
                    </button>
                    <div id="clearStatus" class="status-message"></div>
                </div>
            </section>

            <!-- Generate All Brackets Section -->
            <section class="section">
                <div class="section-header">
                    <h2><i class="fas fa-rocket"></i> Generate All Brackets</h2>
                    <p>Automatically create all available brackets for a competition with proper running order and timing</p>
                </div>
                <div class="section-content">
                    <form id="bulkBracketForm" class="bracket-form">
                        <div class="form-group">
                            <label for="bulk_competition_id">Competition:</label>
                            <select id="bulk_competition_id" name="competition_id" required>
                                <option value="">Select Competition</option>
                                <?php foreach ($competitions as $comp): ?>
                                    <option value="<?php echo $comp['id']; ?>">
                                        <?php echo htmlspecialchars($comp['name'] . ' - ' . $comp['date']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <div id="divisionsPreview" class="divisions-preview" style="display: none;">
                                <h4>Available Divisions:</h4>
                                <div id="divisionsList" class="divisions-list">
                                    <p class="placeholder">Select a competition to preview available divisions</p>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" id="generateAllBtn" disabled>
                                <i class="fas fa-rocket"></i>
                                Generate All Brackets
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Generate Single Bracket Section -->
            <section class="section">
                <div class="section-header">
                    <h2><i class="fas fa-plus-circle"></i> Generate Single Bracket</h2>
                    <p>Create brackets for a specific division only</p>
                </div>
                <div class="section-content">
                    <form id="bracketForm" class="bracket-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="competition_id">Competition:</label>
                                <select id="competition_id" name="competition_id" required>
                                    <option value="">Select Competition</option>
                                    <?php foreach ($competitions as $comp): ?>
                                        <option value="<?php echo $comp['id']; ?>">
                                            <?php echo htmlspecialchars($comp['name'] . ' - ' . $comp['date']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="age_division">Age Division:</label>
                                <select id="age_division" name="age_division" required>
                                    <option value="">Select Age Division</option>
                                    <option value="KID_1">Kid 1</option>
                                    <option value="KID_2">Kid 2</option>
                                    <option value="KID_3">Kid 3</option>
                                    <option value="KID_4">Kid 4</option>
                                    <option value="KID_5">Kid 5</option>
                                    <option value="JUVENILE">Juvenile (16-17)</option>
                                    <option value="ADULT_18">Adult 18+</option>
                                    <option value="MASTER_30">Master 30+</option>
                                    <option value="MASTER_36">Master 36+</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="weight_class">Weight Class:</label>
                                <input type="text" id="weight_class" name="weight_class" placeholder="e.g., Light, Middle, Heavy" required>
                            </div>

                            <div class="form-group">
                                <label for="gender">Gender:</label>
                                <select id="gender" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Select Competitors:</label>
                            <div id="competitorsList" class="competitors-list">
                                <p class="placeholder">Select age division, weight class, and gender to load competitors</p>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary" id="generateBtn" disabled>
                                <i class="fas fa-magic"></i>
                                Generate Single Bracket
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Generated Brackets Preview -->
            <section class="section" id="previewSection" style="display: none;">
                <div class="section-header">
                    <h2><i class="fas fa-eye"></i> Generated Brackets Preview</h2>
                    <p>Review the generated brackets before confirming</p>
                </div>
                <div class="section-content">
                    <div id="bracketsPreview"></div>
                    <div class="form-actions">
                        <button id="confirmGenerateBtn" class="btn btn-success">
                            <i class="fas fa-check"></i>
                            Confirm & Save Brackets
                        </button>
                        <button id="cancelGenerateBtn" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Loading Modal -->
    <div id="loadingModal" class="modal">
        <div class="modal-content">
            <div class="loading-spinner"></div>
            <h3>Generating Brackets...</h3>
            <p>Please wait while we create the brackets and schedule matches.</p>
        </div>
    </div>

    <script src="js/generator.js"></script>
</body>
</html>

<?php
/**
 * Helper Functions
 */

function getCompetitions() {
    global $link;
    
    $query = "SELECT id, name, date, location, status FROM competitions ORDER BY date DESC";
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        throw new Exception("Error fetching competitions: " . mysqli_error($link));
    }
    
    $competitions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $competitions[] = $row;
    }
    
    return $competitions;
}

function clearAllBracketsAndResults() {
    global $link;
    
    mysqli_begin_transaction($link);
    
    try {
        // Clear competition results
        $result1 = mysqli_query($link, "DELETE FROM competition_results");
        if (!$result1) {
            throw new Exception("Error clearing competition results: " . mysqli_error($link));
        }
        
        // Clear competition match schedule
        $result2 = mysqli_query($link, "DELETE FROM competition_match_schedule");
        if (!$result2) {
            throw new Exception("Error clearing competition match schedule: " . mysqli_error($link));
        }
        
        mysqli_commit($link);
        
        return [
            'message' => 'All brackets and results have been cleared successfully',
            'results_cleared' => mysqli_affected_rows($link),
            'matches_cleared' => mysqli_affected_rows($link)
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function getCompetitorsForDivision($age_division, $weight_class, $gender, $belt_level = '') {
    global $link;
    
    $query = "
        SELECT ce.id, u.first_name, u.last_name, u.profile_picture_url
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        WHERE ce.age_division = ? 
        AND ce.weight_class = ? 
        AND ce.gender = ?
        AND ce.registration_status = 'confirmed'
    ";
    
    $params = [$age_division, $weight_class, $gender];
    $types = 'sss';
    
    if ($belt_level) {
        $query .= " AND ce.belt_level = ?";
        $params[] = $belt_level;
        $types .= 's';
    }
    
    $query .= " ORDER BY u.last_name, u.first_name";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $competitors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $competitors[] = [
            'id' => $row['id'],
            'name' => trim($row['first_name'] . ' ' . $row['last_name']),
            'profile_picture' => $row['profile_picture_url']
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    return $competitors;
}

function getAvailableDivisions($competition_id) {
    global $link;
    
    $query = "
        SELECT 
            ce.age_division,
            ce.weight_class,
            ce.gender,
            ce.belt_level,
            COUNT(*) as competitor_count
        FROM competition_entries ce
        WHERE ce.competition_id = ? 
        AND ce.registration_status = 'confirmed'
        GROUP BY ce.age_division, ce.weight_class, ce.gender, ce.belt_level
        HAVING COUNT(*) >= 2
        ORDER BY 
            CASE ce.age_division
                WHEN 'KID 1' THEN 1
                WHEN 'KID 2' THEN 2
                WHEN 'KID 3' THEN 3
                WHEN 'KID 4' THEN 4
                WHEN 'KID 5' THEN 5
                WHEN 'KID 6' THEN 6
                WHEN 'JUVENILE 16-17' THEN 7
                WHEN 'ADULT 18' THEN 8
                WHEN 'MASTER 30' THEN 9
                WHEN 'MASTER 36' THEN 10
                ELSE 11
            END,
            ce.weight_class,
            ce.gender,
            ce.belt_level
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'i', $competition_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $divisions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $divisions[] = [
            'age_division' => $row['age_division'],
            'weight_class' => $row['weight_class'],
            'gender' => $row['gender'],
            'belt_level' => $row['belt_level'],
            'competitor_count' => (int)$row['competitor_count'],
            'display_name' => formatDivisionName($row['age_division'], $row['weight_class'], $row['gender'], $row['belt_level'])
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    return $divisions;
}

function formatDivisionName($age_division, $weight_class, $gender, $belt_level = '') {
    $age_names = [
        'KID 1' => 'Kid 1',
        'KID 2' => 'Kid 2', 
        'KID 3' => 'Kid 3',
        'KID 4' => 'Kid 4',
        'KID 5' => 'Kid 5',
        'KID 6' => 'Kid 6',
        'JUVENILE 16-17' => 'Juvenile (16-17)',
        'ADULT 18' => 'Adult 18+',
        'MASTER 30' => 'Master 30+',
        'MASTER 36' => 'Master 36+'
    ];
    
    $age_name = $age_names[$age_division] ?? $age_division;
    $belt_part = $belt_level ? ' - ' . $belt_level : '';
    return $age_name . ' - ' . $weight_class . ' - ' . ucfirst($gender) . $belt_part;
}

function generateBrackets($competition_id, $competitors, $age_division, $weight_class, $gender) {
    global $link;
    
    if (empty($competitors)) {
        throw new Exception('No competitors selected');
    }
    
    $competitor_count = count($competitors);
    
    // Determine bracket type based on age division and competitor count
    $bracket_type = determineBracketType($age_division, $competitor_count);
    
    // Generate division key
    $division_key = generateDivisionKey($age_division, $weight_class, $gender);
    
    // Generate matches based on bracket type
    $matches = generateMatches($competitors, $bracket_type, $age_division);
    
    // Calculate timing
    $start_time = 11 * 60; // 11:00 AM in minutes
    $match_duration = getMatchDuration($age_division);
    
    // Save matches to database
    mysqli_begin_transaction($link);
    
    try {
        $match_number = 1;
        $current_time = $start_time;
        
        foreach ($matches as $match) {
            $query = "
                INSERT INTO competition_match_schedule 
                (competition_id, division_key, round_number, match_number, round_label,
                 competitor1_id, competitor2_id, start_time_minutes, duration_minutes, 
                 estimated_end_time_minutes, bracket_type, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ";
            
            $stmt = mysqli_prepare($link, $query);
            $estimated_end = $current_time + $match_duration;
            
            mysqli_stmt_bind_param($stmt, 'isiiisiiiii',
                $competition_id,
                $division_key,
                $match['round_number'],
                $match_number,
                $match['round_label'],
                $match['competitor1_id'],
                $match['competitor2_id'],
                $current_time,
                $match_duration,
                $estimated_end,
                $bracket_type
            );
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Error inserting match: " . mysqli_error($link));
            }
            
            mysqli_stmt_close($stmt);
            
            $match_number++;
            $current_time = $estimated_end;
        }
        
        mysqli_commit($link);
        
        return [
            'message' => 'Brackets generated successfully',
            'division_key' => $division_key,
            'matches_created' => count($matches),
            'bracket_type' => $bracket_type
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function generateAllBrackets($competition_id, $divisions) {
    global $link;
    
    error_log("generateAllBrackets function called with competition_id: $competition_id");
    error_log("divisions count: " . count($divisions));
    
    if (empty($divisions)) {
        error_log("No divisions provided");
        throw new Exception('No divisions selected');
    }
    
    // Get all competitors for all divisions
    $all_competitors = [];
    foreach ($divisions as $division) {
        $competitors = getCompetitorsForDivision($division['age_division'], $division['weight_class'], $division['gender'], $division['belt_level']);
        if (!empty($competitors)) {
            $division_key = $division['age_division'] . '_' . $division['weight_class'] . '_' . $division['gender'] . '_' . $division['belt_level'];
            $all_competitors[$division_key] = [
                'competitors' => $competitors,
                'age_division' => $division['age_division'],
                'weight_class' => $division['weight_class'],
                'gender' => $division['gender'],
                'belt_level' => $division['belt_level']
            ];
        }
    }
    
    if (empty($all_competitors)) {
        throw new Exception('No competitors found for any selected divisions');
    }
    
    // Generate all matches for all divisions
    $all_matches = [];
    foreach ($all_competitors as $division_key => $division_data) {
        $competitors = $division_data['competitors'];
        $age_division = $division_data['age_division'];
        $weight_class = $division_data['weight_class'];
        $gender = $division_data['gender'];
        $belt_level = $division_data['belt_level'];
        
        $competitor_count = count($competitors);
        $bracket_type = determineBracketType($age_division, $competitor_count);
        $matches = generateMatches($competitors, $bracket_type, $age_division);
        
        // Add division info to each match
        foreach ($matches as &$match) {
            $match['division_key'] = $division_key;
            $match['age_division'] = $age_division;
            $match['weight_class'] = $weight_class;
            $match['gender'] = $gender;
            $match['belt_level'] = $belt_level;
            $match['bracket_type'] = $bracket_type;
        }
        
        $all_matches = array_merge($all_matches, $matches);
    }
    
    // Sort matches by age division priority BEFORE scheduling
    usort($all_matches, function($a, $b) {
        $age_priority = [
            'KID 1' => 1, 'KID 2' => 2, 'KID 3' => 3, 'KID 4' => 4, 'KID 5' => 5, 'KID 6' => 6,
            'JUVENILE 16-17' => 7, 'ADULT 18' => 8, 'MASTER 30' => 9, 'MASTER 36' => 10
        ];
        
        $a_priority = $age_priority[$a['age_division']] ?? 10;
        $b_priority = $age_priority[$b['age_division']] ?? 10;
        
        if ($a_priority != $b_priority) {
            return $a_priority - $b_priority;
        }
        
        // Within same age division, sort by round number
        return $a['round_number'] - $b['round_number'];
    });
    
    // Schedule all matches with proper timing and global match numbering
    $scheduled_matches = scheduleAllMatches($all_matches, $competition_id);
    
    // Save all matches to database
    mysqli_begin_transaction($link);
    
    try {
        foreach ($scheduled_matches as $match) {
            $competitor1_id = $match['competitor1_id'] ? (int)$match['competitor1_id'] : 'NULL';
            $competitor2_id = $match['competitor2_id'] ? (int)$match['competitor2_id'] : 'NULL';
            $competitor1_name = isset($match['competitor1_name']) && $match['competitor1_name'] ? "'" . mysqli_real_escape_string($link, $match['competitor1_name']) . "'" : 'NULL';
            $competitor2_name = isset($match['competitor2_name']) && $match['competitor2_name'] ? "'" . mysqli_real_escape_string($link, $match['competitor2_name']) . "'" : 'NULL';
            
            $query = "
                INSERT INTO competition_match_schedule 
                (competition_id, division_key, round_number, match_number, round_label,
                 competitor1_id, competitor2_id, competitor1_name, competitor2_name,
                 start_time_minutes, duration_minutes, estimated_end_time_minutes, bracket_type, created_at)
                VALUES ($competition_id, '" . mysqli_real_escape_string($link, $match['division_key']) . "', 
                        {$match['round_number']}, {$match['match_number']}, '" . mysqli_real_escape_string($link, $match['round_label']) . "',
                        $competitor1_id, $competitor2_id, $competitor1_name, $competitor2_name,
                        {$match['start_time_minutes']}, {$match['duration_minutes']}, {$match['estimated_end_time_minutes']}, 
                        '" . mysqli_real_escape_string($link, $match['bracket_type']) . "', NOW())
            ";
            
            if (!mysqli_query($link, $query)) {
                throw new Exception("Error inserting match: " . mysqli_error($link));
            }
        }
        
        mysqli_commit($link);
        
        return [
            'message' => 'All brackets generated successfully',
            'total_matches' => count($scheduled_matches),
            'divisions_created' => count($all_competitors),
            'matches' => $scheduled_matches
        ];
        
    } catch (Exception $e) {
        mysqli_rollback($link);
        throw $e;
    }
}

function determineBracketType($age_division, $competitor_count) {
    if (strpos($age_division, 'KID') === 0) {
        // Kids brackets
        if ($competitor_count == 2) {
            return 'best_of_3';
        } elseif ($competitor_count == 3) {
            return 'kids_3_person';
        } elseif ($competitor_count == 4) {
            return 'kids_4_person';
        } else {
            return 'kids_elimination';
        }
    } else {
        // Adult brackets - single elimination
        return 'single_elimination';
    }
}

function generateDivisionKey($age_division, $weight_class, $gender) {
    return $age_division . '_' . $weight_class . '_' . $gender;
}

function generateMatches($competitors, $bracket_type, $age_division) {
    $matches = [];
    $competitor_count = count($competitors);
    
    switch ($bracket_type) {
        case 'best_of_3':
            // 2 person bracket - best of 3
            $matches = generateBestOf3($competitors);
            break;
            
        case 'kids_3_person':
            // 3 person bracket
            $matches = generateKids3Person($competitors);
            break;
            
        case 'kids_4_person':
            // 4 person bracket
            $matches = generateKids4Person($competitors);
            break;
            
        case 'kids_elimination':
            // 5+ person elimination
            $matches = generateKidsElimination($competitors);
            break;
            
        case 'single_elimination':
            // Adult single elimination
            $matches = generateSingleElimination($competitors);
            break;
    }
    
    return $matches;
}

function generateBestOf3($competitors) {
    $matches = [];
    
    // Match 1
    $matches[] = [
        'round_number' => 1,
        'round_label' => 'Match 1',
        'competitor1_id' => $competitors[0]['id'],
        'competitor2_id' => $competitors[1]['id']
    ];
    
    // Match 2 (if needed)
    $matches[] = [
        'round_number' => 2,
        'round_label' => 'Match 2 (if needed)',
        'competitor1_id' => $competitors[0]['id'],
        'competitor2_id' => $competitors[1]['id']
    ];
    
    // Match 3 (if needed)
    $matches[] = [
        'round_number' => 3,
        'round_label' => 'Match 3 (if needed)',
        'competitor1_id' => $competitors[0]['id'],
        'competitor2_id' => $competitors[1]['id']
    ];
    
    return $matches;
}

function generateKids3Person($competitors) {
    $matches = [];
    
    // Match 1: First two competitors
    $matches[] = [
        'round_number' => 1,
        'round_label' => 'Match 1',
        'competitor1_id' => $competitors[0]['id'],
        'competitor2_id' => $competitors[1]['id']
    ];
    
    // Match 2: Loser of Match 1 vs Competitor 3
    $matches[] = [
        'round_number' => 2,
        'round_label' => 'Match 2',
        'competitor1_id' => null, // Will be filled by loser of Match 1
        'competitor2_id' => $competitors[2]['id']
    ];
    
    // Match 3: Final
    $matches[] = [
        'round_number' => 3,
        'round_label' => 'Final',
        'competitor1_id' => null, // Will be filled by winner of Match 1
        'competitor2_id' => null  // Will be filled by winner of Match 2
    ];
    
    return $matches;
}

function generateKids4Person($competitors) {
    $matches = [];
    
    // Semi-finals
    $matches[] = [
        'round_number' => 1,
        'round_label' => 'Semi-Final 1',
        'competitor1_id' => $competitors[0]['id'],
        'competitor2_id' => $competitors[1]['id']
    ];
    
    $matches[] = [
        'round_number' => 1,
        'round_label' => 'Semi-Final 2',
        'competitor1_id' => $competitors[2]['id'],
        'competitor2_id' => $competitors[3]['id']
    ];
    
    // Bronze Medal Match
    $matches[] = [
        'round_number' => 2,
        'round_label' => 'Bronze Medal Match',
        'competitor1_id' => null, // Loser of Semi 1
        'competitor2_id' => null  // Loser of Semi 2
    ];
    
    // Gold Medal Match
    $matches[] = [
        'round_number' => 2,
        'round_label' => 'Gold Medal Match',
        'competitor1_id' => null, // Winner of Semi 1
        'competitor2_id' => null  // Winner of Semi 2
    ];
    
    return $matches;
}

function generateKidsElimination($competitors) {
    $competitor_count = count($competitors);
    $matches = [];
    
    if ($competitor_count == 2) {
        // 2 person bracket: best of 3 format (only 2 matches needed)
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Match 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (if needed)',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
    } elseif ($competitor_count == 3) {
        // 3 person bracket: 
        // Match 1: Fighter A vs Fighter B
        // Match 2: Loser of Match 1 vs Fighter C
        // Final: Winner of Match 1 vs Winner of Match 2
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Match 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Match 2 (Loser vs 3rd)',
            'competitor1_id' => null, // Will be filled by loser of Match 1
            'competitor2_id' => $competitors[2]['id'],
            'competitor1_name' => 'Loser of Match 1',
            'competitor2_name' => $competitors[2]['name']
        ];
        $matches[] = [
            'round_number' => 3,
            'round_label' => 'Final',
            'competitor1_id' => null, // Will be filled by winner of Match 1
            'competitor2_id' => null,  // Will be filled by winner of Match 2
            'competitor1_name' => 'Winner of Match 1',
            'competitor2_name' => 'Winner of Match 2'
        ];
    } elseif ($competitor_count == 4) {
        // 4 person bracket: both winners from semi-final fight in final, both losers fight for bronze
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 1',
            'competitor1_id' => $competitors[0]['id'],
            'competitor2_id' => $competitors[1]['id'],
            'competitor1_name' => $competitors[0]['name'],
            'competitor2_name' => $competitors[1]['name']
        ];
        $matches[] = [
            'round_number' => 1,
            'round_label' => 'Semi-Final 2',
            'competitor1_id' => $competitors[2]['id'],
            'competitor2_id' => $competitors[3]['id'],
            'competitor1_name' => $competitors[2]['name'],
            'competitor2_name' => $competitors[3]['name']
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Bronze Medal Match',
            'competitor1_id' => null, // Will be filled by loser of Semi-Final 1
            'competitor2_id' => null,  // Will be filled by loser of Semi-Final 2
            'competitor1_name' => 'Loser of Semi-Final 1',
            'competitor2_name' => 'Loser of Semi-Final 2'
        ];
        $matches[] = [
            'round_number' => 2,
            'round_label' => 'Gold Medal Match',
            'competitor1_id' => null, // Will be filled by winner of Semi-Final 1
            'competitor2_id' => null,  // Will be filled by winner of Semi-Final 2
            'competitor1_name' => 'Winner of Semi-Final 1',
            'competitor2_name' => 'Winner of Semi-Final 2'
        ];
    } else {
        // 5 or more: winners bracket for gold, losers bracket for bronze
        $matches = generateComplexBracket($competitors);
    }
    
    return $matches;
}

function generateComplexBracket($competitors) {
    $matches = [];
    $competitor_count = count($competitors);
    
    // First round - all competitors fight
    $round1_matches = [];
    for ($i = 0; $i < $competitor_count; $i += 2) {
        if ($i + 1 < $competitor_count) {
            $round1_matches[] = [
                'round_number' => 1,
                'round_label' => 'Round 1 Match ' . (count($round1_matches) + 1),
                'competitor1_id' => $competitors[$i]['id'],
                'competitor2_id' => $competitors[$i + 1]['id']
            ];
        } else {
            // Odd competitor gets a bye
            $round1_matches[] = [
                'round_number' => 1,
                'round_label' => 'Round 1 Match ' . (count($round1_matches) + 1) . ' (Bye)',
                'competitor1_id' => $competitors[$i]['id'],
                'competitor2_id' => null
            ];
        }
    }
    
    $matches = array_merge($matches, $round1_matches);
    
    // Continue with winners bracket
    $remaining_count = ceil($competitor_count / 2);
    $round = 2;
    
    while ($remaining_count > 1) {
        $round_matches = [];
        for ($i = 0; $i < $remaining_count; $i += 2) {
            if ($i + 1 < $remaining_count) {
                $round_matches[] = [
                    'round_number' => $round,
                    'round_label' => 'Winners Round ' . $round . ' Match ' . (count($round_matches) + 1),
                    'competitor1_id' => null, // Will be filled by winners
                    'competitor2_id' => null,
                    'competitor1_name' => 'Winner of Previous Round',
                    'competitor2_name' => 'Winner of Previous Round'
                ];
            } else {
                // Odd competitor gets a bye - create a special BYE match
                $round_matches[] = [
                    'round_number' => $round,
                    'round_label' => 'Winners Round ' . $round . ' Match ' . (count($round_matches) + 1) . ' (Bye)',
                    'competitor1_id' => null, // Will be filled by the winner of previous round
                    'competitor2_id' => null, // BYE - use NULL for database constraint
                    'competitor1_name' => 'Winner of Previous Round',
                    'competitor2_name' => 'BYE'
                ];
            }
        }
        
        $matches = array_merge($matches, $round_matches);
        $remaining_count = ceil($remaining_count / 2);
        $round++;
    }
    
    // Add bronze medal match for semi-finalists
    $matches[] = [
        'round_number' => $round,
        'round_label' => 'Bronze Medal Match',
        'competitor1_id' => null, // Will be filled by semi-final loser 1
        'competitor2_id' => null, // Will be filled by semi-final loser 2
        'competitor1_name' => 'Semi-Final Loser 1',
        'competitor2_name' => 'Semi-Final Loser 2'
    ];
    
    return $matches;
}

function generateSingleElimination($competitors) {
    // Similar to kids elimination but for adults
    return generateKidsElimination($competitors);
}

function getMatchDuration($age_division) {
    // Handle both formats: "KID 2" and "KID_2"
    if (strpos($age_division, 'KID 1') === 0 || strpos($age_division, 'KID 2') === 0 || 
        strpos($age_division, 'KID_1') === 0 || strpos($age_division, 'KID 2') === 0) {
        return 2; // 2 minutes
    } elseif (strpos($age_division, 'KID 3') === 0 || strpos($age_division, 'KID_3') === 0) {
        return 3; // 3 minutes
    } elseif (strpos($age_division, 'KID 4') === 0 || strpos($age_division, 'KID 5') === 0 ||
              strpos($age_division, 'KID_4') === 0 || strpos($age_division, 'KID_5') === 0) {
        return 4; // 4 minutes
    } else {
        return 5; // 5 minutes for adults and masters
    }
}

function scheduleAllMatches($all_matches, $competition_id) {
    $scheduled_matches = [];
    $start_time = 11 * 60; // 11:00 AM in minutes
    $current_time = $start_time;
    
    // Track competitor rest times (2-5 match breaks)
    $competitor_rest_times = [];
    $match_number = 1;
    
    // Create a queue of all matches to be scheduled
    $match_queue = $all_matches;
    $max_attempts = count($all_matches) * 3; // Prevent infinite loops
    $attempts = 0;
    
    // Define age priority for scheduling
    $age_priority = [
        'KID 1' => 1, 'KID 2' => 2, 'KID 3' => 3, 'KID 4' => 4, 'KID 5' => 5, 'KID 6' => 6,
        'JUVENILE 16-17' => 7, 'ADULT 18' => 8, 'MASTER 30' => 9, 'MASTER 36' => 10
    ];
    
    // Schedule matches sequentially by age division priority
    foreach ($match_queue as $match) {
        $age_division = $match['age_division'];
        $match_duration = getMatchDuration($age_division);
        
        // Schedule the match
        $estimated_end = $current_time + $match_duration;
        
        $scheduled_match = $match;
        $scheduled_match['start_time_minutes'] = $current_time;
        $scheduled_match['duration_minutes'] = $match_duration;
        $scheduled_match['estimated_end_time_minutes'] = $estimated_end;
        $scheduled_match['match_number'] = $match_number;
        
        $scheduled_matches[] = $scheduled_match;
        
        $current_time = $estimated_end;
        $match_number++;
    }
    
    
    return $scheduled_matches;
}
?>
