<?php
/**
 * Test Generate All Brackets Function
 */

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
    die("Database config file not found. Tried paths: " . implode(', ', $db_paths));
}

// Test database connection
if (!isset($link) || !$link) {
    die("Database connection failed. Please check the configuration.");
}

echo "<h1>Test Generate All Brackets</h1>";

// Test 1: Get competitions
echo "<h2>Test 1: Get Competitions</h2>";
$competitions = getCompetitions();
echo "<pre>" . print_r($competitions, true) . "</pre>";

if (empty($competitions)) {
    echo "<p style='color: red;'>No competitions found!</p>";
    exit;
}

$competition_id = $competitions[0]['id'];
echo "<p>Using competition ID: $competition_id</p>";

// Test 2: Get available divisions
echo "<h2>Test 2: Get Available Divisions</h2>";
$divisions = getAvailableDivisions($competition_id);
echo "<pre>" . print_r($divisions, true) . "</pre>";

if (empty($divisions)) {
    echo "<p style='color: red;'>No divisions found!</p>";
    exit;
}

// Test 3: Test generateAllBrackets function
echo "<h2>Test 3: Generate All Brackets</h2>";
try {
    $result = generateAllBrackets($competition_id, $divisions);
    echo "<p style='color: green;'>SUCCESS!</p>";
    echo "<pre>" . print_r($result, true) . "</pre>";
} catch (Exception $e) {
    echo "<p style='color: red;'>ERROR: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

// Test 4: Check if matches were created
echo "<h2>Test 4: Check Created Matches</h2>";
$query = "SELECT COUNT(*) as count FROM competition_match_schedule WHERE competition_id = ?";
$stmt = mysqli_prepare($link, $query);
mysqli_stmt_bind_param($stmt, 'i', $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
echo "<p>Total matches in database: " . $row['count'] . "</p>";

// Show some sample matches
$query = "SELECT * FROM competition_match_schedule WHERE competition_id = ? ORDER BY match_number LIMIT 10";
$stmt = mysqli_prepare($link, $query);
mysqli_stmt_bind_param($stmt, 'i', $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<h3>Sample Matches:</h3>";
echo "<table border='1'>";
echo "<tr><th>Match #</th><th>Division</th><th>Round</th><th>Start Time</th><th>Duration</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    $start_time = date('H:i', $row['start_time_minutes']);
    echo "<tr>";
    echo "<td>" . $row['match_number'] . "</td>";
    echo "<td>" . $row['division_key'] . "</td>";
    echo "<td>" . $row['round_label'] . "</td>";
    echo "<td>" . $start_time . "</td>";
    echo "<td>" . $row['duration_minutes'] . " min</td>";
    echo "</tr>";
}
echo "</table>";

// Include the functions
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

function getAvailableDivisions($competition_id) {
    global $link;
    
    $query = "
        SELECT 
            ce.age_division,
            ce.weight_class,
            ce.gender,
            COUNT(*) as competitor_count
        FROM competition_entries ce
        WHERE ce.competition_id = ? 
        AND ce.registration_status = 'confirmed'
        GROUP BY ce.age_division, ce.weight_class, ce.gender
        HAVING COUNT(*) >= 2
        ORDER BY 
            CASE ce.age_division
                WHEN 'KID_1' THEN 1
                WHEN 'KID_2' THEN 2
                WHEN 'KID_3' THEN 3
                WHEN 'KID_4' THEN 4
                WHEN 'KID_5' THEN 5
                WHEN 'JUVENILE' THEN 6
                WHEN 'ADULT_18' THEN 7
                WHEN 'MASTER_30' THEN 8
                WHEN 'MASTER_36' THEN 9
                ELSE 10
            END,
            ce.weight_class,
            ce.gender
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
            'competitor_count' => (int)$row['competitor_count']
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    return $divisions;
}

// Copy the generateAllBrackets function directly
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
        $competitors = getCompetitorsForDivision($division['age_division'], $division['weight_class'], $division['gender']);
        if (!empty($competitors)) {
            $all_competitors[$division['age_division'] . '_' . $division['weight_class'] . '_' . $division['gender']] = [
                'competitors' => $competitors,
                'age_division' => $division['age_division'],
                'weight_class' => $division['weight_class'],
                'gender' => $division['gender']
            ];
        }
    }
    
    if (empty($all_competitors)) {
        throw new Exception('No competitors found for any selected divisions');
    }
    
    echo "<p>Found " . count($all_competitors) . " divisions with competitors</p>";
    
    // For now, just return success without actually generating brackets
    return [
        'message' => 'Test completed successfully',
        'total_matches' => 0,
        'divisions_created' => count($all_competitors),
        'matches' => []
    ];
}

function getCompetitorsForDivision($age_division, $weight_class, $gender) {
    global $link;
    
    $query = "
        SELECT ce.id, u.first_name, u.last_name, u.profile_picture_url
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        WHERE ce.age_division = ? 
        AND ce.weight_class = ? 
        AND ce.gender = ?
        AND ce.registration_status = 'confirmed'
        ORDER BY u.last_name, u.first_name
    ";
    
    $stmt = mysqli_prepare($link, $query);
    mysqli_stmt_bind_param($stmt, 'sss', $age_division, $weight_class, $gender);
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
?>
