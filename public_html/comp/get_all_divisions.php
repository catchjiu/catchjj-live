<?php
// get_all_divisions.php
// API endpoint to fetch all divisions and their competitors for a given competition

header('Content-Type: application/json');

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware and database config
require_once "session_middleware.php";
require_once "../db_config.php";

// Get competition ID from the request
$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    echo json_encode(['success' => false, 'message' => 'Competition ID not provided.']);
    exit;
}

// Fetch all entries for the competition, excluding cancelled ones
$sql = "SELECT
            ce.age_division,
            ce.weight_class,
            ce.belt_level,
            u.id as user_id,
            u.first_name,
            u.last_name,
            u.profile_picture_url,
            u.dob
        FROM
            competition_entries ce
        JOIN
            users u ON ce.user_id = u.id
        WHERE
            ce.competition_id = ?
            AND ce.registration_status IN ('confirmed', 'pending')
        ORDER BY
            ce.age_division, ce.weight_class, ce.belt_level, u.last_name, u.first_name";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$divisions = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Create a unique key for each division
    $division_key = $row['age_division'] . '|' . $row['weight_class'] . '|' . $row['belt_level'];

    // Initialize the division array if it doesn't exist
    if (!isset($divisions[$division_key])) {
        $divisions[$division_key] = [
            'age_division' => $row['age_division'],
            'weight_class' => $row['weight_class'],
            'belt_level' => $row['belt_level'],
            'competitor_count' => 0,
            'competitors' => []
        ];
    }

    // Calculate competitor's age
    $age = null;
    if ($row['dob']) {
        try {
            $dob_date = new DateTime($row['dob']);
            $today = new DateTime();
            $age = $today->diff($dob_date)->y;
        } catch (Exception $e) {
            $age = null;
        }
    }

    // Add competitor to the division
    $divisions[$division_key]['competitors'][] = [
        'id' => $row['user_id'],
        'first_name' => $row['first_name'],
        'last_name' => $row['last_name'],
        'profile_picture_url' => $row['profile_picture_url'],
        'age' => $age
    ];
    $divisions[$division_key]['competitor_count']++;
}
mysqli_stmt_close($stmt);

// Return the structured data as JSON
echo json_encode(['success' => true, 'divisions' => array_values($divisions)]);

mysqli_close($link);
?>
