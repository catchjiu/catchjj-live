<?php
// Get Available Competitions
// This file fetches competitions that are currently accepting registrations

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database config
require_once "../db_config.php";

// Set response header
header('Content-Type: application/json');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get competitions that are upcoming, active, and accepting registrations
    $sql = "SELECT c.id, c.name, c.date, c.start_time, c.location, c.description, c.registration_deadline, c.max_participants, c.status,
                   (SELECT COUNT(*) FROM competition_entries ce WHERE ce.competition_id = c.id) as current_participants
            FROM competitions c 
            WHERE c.status IN ('upcoming', 'active')
            AND (c.registration_deadline >= CURDATE() OR c.status = 'active')
            ORDER BY c.date ASC";
    
    $result = mysqli_query($link, $sql);
    
    if (!$result) {
        throw new Exception('Failed to fetch competitions: ' . mysqli_error($link));
    }
    
    $competitions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Calculate days until deadline
        $deadline = new DateTime($row['registration_deadline']);
        $today = new DateTime();
        $days_until_deadline = $today->diff($deadline)->days;
        
        // Calculate days until competition
        $competition_date = new DateTime($row['date']);
        $days_until_competition = $today->diff($competition_date)->days;
        
        $competitions[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'date' => $row['date'],
            'start_time' => $row['start_time'],
            'location' => $row['location'],
            'description' => $row['description'],
            'registration_deadline' => $row['registration_deadline'],
            'max_participants' => $row['max_participants'],
            'current_participants' => $row['current_participants'],
            'available_spots' => $row['max_participants'] - $row['current_participants'],
            'days_until_deadline' => $days_until_deadline,
            'days_until_competition' => $days_until_competition,
            'is_registration_open' => $days_until_deadline > 0 || $row['status'] === 'active',
            'status' => $row['status'] ?? 'upcoming'
        ];
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'competitions' => $competitions,
        'total_competitions' => count($competitions)
    ]);
    
} catch (Exception $e) {
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Error $e) {
    // Return system error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'System error occurred. Please try again later.'
    ]);
}

// Close database connection
mysqli_close($link);
?>
