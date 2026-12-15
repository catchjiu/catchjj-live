<?php
/**
 * Brackets API Endpoint
 * Provides JSON data for bracket information
 */

// Set content type to JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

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

// Test database connection
if (!isset($link) || !$link) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

// Get request parameters
$action = $_GET['action'] ?? 'list';
$competition_id = $_GET['competition_id'] ?? '';
$division = $_GET['division'] ?? '';
$gender = $_GET['gender'] ?? '';
$format = $_GET['format'] ?? 'json';

try {
    switch ($action) {
        case 'list':
            $result = getBracketsList($competition_id, $division, $gender);
            break;
        case 'competitions':
            $result = getCompetitionsList();
            break;
        case 'divisions':
            $result = getDivisionsList($competition_id);
            break;
        case 'matches':
            $result = getMatchesList($competition_id, $division, $gender);
            break;
        case 'stats':
            $result = getBracketStats($competition_id);
            break;
        default:
            throw new Exception('Invalid action');
    }
    
    // Return appropriate response
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        echo convertToCSV($result);
    } else {
        echo json_encode($result, JSON_PRETTY_PRINT);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}

/**
 * Get brackets list - Updated to work with actual match data table
 */
function getBracketsList($competition_id = '', $division = '', $gender = '') {
    global $link;
    
    // First, get all unique divisions from the competition_match_schedule table
    $query = "
        SELECT DISTINCT 
            cms.division_key,
            cms.competition_id,
            c.name as competition_name,
            c.date as competition_date,
            c.location as competition_location,
            c.status as competition_status
        FROM competition_match_schedule cms
        LEFT JOIN competitions c ON cms.competition_id = c.id
    ";
    
    $conditions = [];
    $params = [];
    
    if ($competition_id) {
        $conditions[] = "cms.competition_id = ?";
        $params[] = $competition_id;
    }
    
    if ($division) {
        $conditions[] = "cms.division_key LIKE ?";
        $params[] = $division . '%';
    }
    
    if ($gender) {
        $conditions[] = "cms.division_key LIKE ?";
        $params[] = '%' . $gender . '%';
    }
    
    if (!empty($conditions)) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }
    
    $query .= " ORDER BY c.date DESC, cms.division_key";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        throw new Exception("Error preparing query: " . mysqli_error($link));
    }
    
    if (!empty($params)) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception("Error executing query: " . mysqli_error($link));
    }
    
    $brackets = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Get all matches for this division with competitor details
        $matches_query = "
            SELECT 
                cms.id, cms.match_number, cms.round_number, cms.round_label,
                cms.competitor1_id, cms.competitor2_id, cms.competitor1_name, cms.competitor2_name,
                cms.winner_id, cms.winner_name,
                cms.start_time_minutes, cms.duration_minutes, cms.estimated_end_time_minutes,
                cms.actual_start_time, cms.actual_end_time, cms.result_type, cms.notes, cms.bracket_type,
                u1.first_name as competitor1_first_name, u1.last_name as competitor1_last_name, u1.profile_picture_url as competitor1_profile_pic,
                u2.first_name as competitor2_first_name, u2.last_name as competitor2_last_name, u2.profile_picture_url as competitor2_profile_pic
            FROM competition_match_schedule cms
            LEFT JOIN competition_entries ce1 ON cms.competitor1_id = ce1.id
            LEFT JOIN users u1 ON ce1.user_id = u1.id
            LEFT JOIN competition_entries ce2 ON cms.competitor2_id = ce2.id
            LEFT JOIN users u2 ON ce2.user_id = u2.id
            WHERE cms.competition_id = ? AND cms.division_key = ?
            ORDER BY cms.match_number
        ";
        
        $matches_stmt = mysqli_prepare($link, $matches_query);
        mysqli_stmt_bind_param($matches_stmt, 'is', $row['competition_id'], $row['division_key']);
        mysqli_stmt_execute($matches_stmt);
        $matches_result = mysqli_stmt_get_result($matches_stmt);
        
        $matches = [];
        while ($match_row = mysqli_fetch_assoc($matches_result)) {
            // Build competitor names - use stored names first, then fall back to user names
            $competitor1_name = 'TBD';
            $competitor1_profile_pic = null;
            
            if ($match_row['competitor1_name']) {
                // Use stored name (e.g., "Winner of Match 1")
                $competitor1_name = $match_row['competitor1_name'];
            } elseif ($match_row['competitor1_id'] && $match_row['competitor1_first_name']) {
                // Fall back to user name
                $competitor1_name = trim($match_row['competitor1_first_name'] . ' ' . $match_row['competitor1_last_name']);
                $competitor1_profile_pic = $match_row['competitor1_profile_pic'];
            }
            
            $competitor2_name = 'TBD';
            $competitor2_profile_pic = null;
            
            if ($match_row['competitor2_name'] === 'BYE') {
                // BYE match
                $competitor2_name = 'BYE';
            } elseif ($match_row['competitor2_name']) {
                // Use stored name (e.g., "Winner of Match 1")
                $competitor2_name = $match_row['competitor2_name'];
            } elseif ($match_row['competitor2_id'] && $match_row['competitor2_first_name']) {
                // Fall back to user name
                $competitor2_name = trim($match_row['competitor2_first_name'] . ' ' . $match_row['competitor2_last_name']);
                $competitor2_profile_pic = $match_row['competitor2_profile_pic'];
            }
            
            $matches[] = [
                'id' => (int)$match_row['id'],
                'match_number' => (int)$match_row['match_number'],
                'round_number' => (int)$match_row['round_number'],
                'round_label' => $match_row['round_label'],
                'competitor1_id' => $match_row['competitor1_id'] ? (int)$match_row['competitor1_id'] : null,
                'competitor2_id' => $match_row['competitor2_id'] ? (int)$match_row['competitor2_id'] : null,
                'competitor1_name' => $competitor1_name,
                'competitor2_name' => $competitor2_name,
                'competitor1_profile_pic' => $competitor1_profile_pic,
                'competitor2_profile_pic' => $competitor2_profile_pic,
                'winner_id' => $match_row['winner_id'] ? (int)$match_row['winner_id'] : null,
                'winner_name' => $match_row['winner_name'],
                'start_time_minutes' => (int)$match_row['start_time_minutes'],
                'duration_minutes' => (int)$match_row['duration_minutes'],
                'estimated_end_time_minutes' => (int)$match_row['estimated_end_time_minutes'],
                'actual_start_time' => $match_row['actual_start_time'],
                'actual_end_time' => $match_row['actual_end_time'],
                'result_type' => $match_row['result_type'],
                'notes' => $match_row['notes'],
                'bracket_type' => $match_row['bracket_type']
            ];
        }
        mysqli_stmt_close($matches_stmt);
        
        // Extract division info
        $division_parts = explode('_', $row['division_key']);
        $age_division = $division_parts[0] ?? '';
        $gender_part = $division_parts[1] ?? '';
        $weight_class = $division_parts[2] ?? '';
        $belt_level = $division_parts[3] ?? '';
        
        $brackets[] = [
            'id' => $row['competition_id'] . '_' . $row['division_key'], // Create unique ID
            'competition_id' => (int)$row['competition_id'],
            'division_key' => $row['division_key'],
            'matches' => $matches,
            'competition' => [
                'id' => (int)$row['competition_id'],
                'name' => $row['competition_name'],
                'date' => $row['competition_date'],
                'location' => $row['competition_location'],
                'status' => $row['competition_status']
            ],
            'division' => [
                'age_division' => $age_division,
                'gender' => $gender_part,
                'weight_class' => $weight_class,
                'belt_level' => $belt_level
            ],
            'stats' => [
                'total_matches' => count($matches),
                'total_duration' => array_sum(array_column($matches, 'duration_minutes')),
                'rounds' => count(array_unique(array_column($matches, 'round_number')))
            ]
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    return [
        'success' => true,
        'data' => $brackets,
        'count' => count($brackets),
        'filters' => [
            'competition_id' => $competition_id,
            'division' => $division,
            'gender' => $gender
        ]
    ];
}

/**
 * Get competitions list
 */
function getCompetitionsList() {
    global $link;
    
    $query = "SELECT id, name, date, location, status FROM competitions ORDER BY date DESC";
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        throw new Exception("Error fetching competitions: " . mysqli_error($link));
    }
    
    $competitions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $competitions[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'date' => $row['date'],
            'location' => $row['location'],
            'status' => $row['status']
        ];
    }
    
    return [
        'success' => true,
        'data' => $competitions,
        'count' => count($competitions)
    ];
}

/**
 * Get divisions list
 */
function getDivisionsList($competition_id = '') {
    global $link;
    
    $query = "SELECT DISTINCT division_key FROM competition_match_schedule";
    $params = [];
    
    if ($competition_id) {
        $query .= " WHERE competition_id = ?";
        $params[] = $competition_id;
    }
    
    $query .= " ORDER BY division_key";
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        throw new Exception("Error preparing query: " . mysqli_error($link));
    }
    
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, 's', $params[0]);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception("Error executing query: " . mysqli_error($link));
    }
    
    $divisions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $parts = explode('_', $row['division_key']);
        $divisions[] = [
            'key' => $row['division_key'],
            'age_division' => $parts[0] ?? '',
            'gender' => $parts[1] ?? '',
            'weight_class' => $parts[2] ?? '',
            'belt_level' => $parts[3] ?? ''
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    return [
        'success' => true,
        'data' => $divisions,
        'count' => count($divisions)
    ];
}

/**
 * Get matches list
 */
function getMatchesList($competition_id = '', $division = '', $gender = '') {
    $brackets = getBracketsList($competition_id, $division, $gender);
    
    $matches = [];
    foreach ($brackets['data'] as $bracket) {
        if (isset($bracket['bracket_data']['matches'])) {
            foreach ($bracket['bracket_data']['matches'] as $match) {
                $matches[] = [
                    'id' => $match['match_number'],
                    'bracket_id' => $bracket['id'],
                    'competition' => $bracket['competition'],
                    'division' => $bracket['division'],
                    'round' => $match['round'],
                    'round_label' => $match['round_label'] ?? '',
                    'duration_minutes' => $match['duration_minutes'] ?? 5,
                    'competitor1' => [
                        'id' => $match['competitor1_id'],
                        'name' => $match['competitor1_name'],
                        'team' => $match['competitor1_team']
                    ],
                    'competitor2' => [
                        'id' => $match['competitor2_id'],
                        'name' => $match['competitor2_name'],
                        'team' => $match['competitor2_team']
                    ],
                    'bracket_type' => $match['bracket_type'] ?? '',
                    'winner_id' => $match['winner_id'] ?? null
                ];
            }
        }
    }
    
    return [
        'success' => true,
        'data' => $matches,
        'count' => count($matches)
    ];
}

/**
 * Get bracket statistics
 */
function getBracketStats($competition_id = '') {
    $brackets = getBracketsList($competition_id);
    
    $stats = [
        'total_competitions' => 0,
        'total_brackets' => 0,
        'total_matches' => 0,
        'total_duration' => 0,
        'by_division' => [],
        'by_gender' => [],
        'by_status' => []
    ];
    
    $competitions = [];
    $divisions = [];
    $genders = [];
    
    foreach ($brackets['data'] as $bracket) {
        // Count competitions
        if (!in_array($bracket['competition']['id'], $competitions)) {
            $competitions[] = $bracket['competition']['id'];
            $stats['total_competitions']++;
        }
        
        // Count brackets
        $stats['total_brackets']++;
        
        // Count matches and duration
        if (isset($bracket['bracket_data']['matches'])) {
            $stats['total_matches'] += count($bracket['bracket_data']['matches']);
            $stats['total_duration'] += $bracket['stats']['total_duration'];
        }
        
        // Count by division
        $division = $bracket['division']['age_division'];
        if (!isset($stats['by_division'][$division])) {
            $stats['by_division'][$division] = 0;
        }
        $stats['by_division'][$division]++;
        
        // Count by gender
        $gender = $bracket['division']['gender'];
        if (!isset($stats['by_gender'][$gender])) {
            $stats['by_gender'][$gender] = 0;
        }
        $stats['by_gender'][$gender]++;
        
        // Count by status
        $status = $bracket['competition']['status'];
        if (!isset($stats['by_status'][$status])) {
            $stats['by_status'][$status] = 0;
        }
        $stats['by_status'][$status]++;
    }
    
    return [
        'success' => true,
        'data' => $stats
    ];
}

/**
 * Calculate total duration for bracket data
 */
function calculateTotalDuration($bracket_data) {
    if (!isset($bracket_data['matches'])) {
        return 0;
    }
    
    $total = 0;
    foreach ($bracket_data['matches'] as $match) {
        $total += $match['duration_minutes'] ?? 5;
    }
    
    return $total;
}

/**
 * Get rounds count for bracket data
 */
function getRoundsCount($bracket_data) {
    if (!isset($bracket_data['matches'])) {
        return 0;
    }
    
    $rounds = [];
    foreach ($bracket_data['matches'] as $match) {
        $rounds[] = $match['round'];
    }
    
    return count(array_unique($rounds));
}

/**
 * Convert data to CSV format
 */
function convertToCSV($data) {
    if (!isset($data['data']) || empty($data['data'])) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Get headers from first item
    $firstItem = $data['data'][0];
    $headers = array_keys($firstItem);
    fputcsv($output, $headers);
    
    // Add data rows
    foreach ($data['data'] as $row) {
        fputcsv($output, $row);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}
?>
