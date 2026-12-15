<?php
// Get All Active Competitors
// This script fetches all competitors who have registered for competitions

require_once "session_middleware.php";
require_once "../db_config.php";

// Check if user has competition access
if (!hasCompetitionAccess()) {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

header('Content-Type: application/json');

try {
    // Fetch all competitors who have registered for competitions
    $sql = "SELECT DISTINCT 
                u.id,
                u.first_name,
                u.last_name,
                u.dob,
                u.belt_color,
                u.academy_id,
                a.name as academy_name,
                u.profile_picture_url,
                COUNT(ce.id) as competition_count
            FROM users u
            INNER JOIN competition_entries ce ON u.id = ce.user_id
            INNER JOIN competitions c ON ce.competition_id = c.id
            LEFT JOIN academies a ON u.academy_id = a.id
            WHERE c.status IN ('active', 'confirmed', 'pending', 'pending_approval')
            GROUP BY u.id, u.first_name, u.last_name, u.dob, u.belt_color, u.academy_id, a.name, u.profile_picture_url
            ORDER BY a.name, u.last_name, u.first_name";
    
    $result = mysqli_query($link, $sql);
    
    if (!$result) {
        throw new Exception("Database query failed: " . mysqli_error($link));
    }
    
    $competitors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Calculate age
        $age = null;
        if ($row['dob']) {
            try {
                $dob = new DateTime($row['dob']);
                $now = new DateTime();
                $age = $now->diff($dob)->y;
            } catch (Exception $e) {
                $age = null;
            }
        }
        
        $competitors[] = [
            'id' => $row['id'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'dob' => $row['dob'],
            'age' => $age,
            'belt_color' => $row['belt_color'],
            'academy_id' => $row['academy_id'],
            'academy_name' => $row['academy_name'],
            'profile_picture_url' => $row['profile_picture_url'],
            'competition_count' => $row['competition_count']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'competitors' => $competitors,
        'total_count' => count($competitors)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

mysqli_close($link);
?>
