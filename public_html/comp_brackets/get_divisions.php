<?php
// Get tournament divisions from tournament_matches table
require_once __DIR__ . '/../db_config.php';

header('Content-Type: application/json');

try {
    // Get unique divisions from tournament_matches
    $sql = "
        SELECT DISTINCT 
            tm.division_id,
            tm.division_name
        FROM tournament_matches tm
        ORDER BY tm.division_name
    ";
    
    $result = mysqli_query($link, $sql);
    
    if (!$result) {
        throw new Exception("Database error: " . mysqli_error($link));
    }
    
    $divisions = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Parse division name to extract components
        $division_name = $row['division_name'];
        $age_division = '';
        $gender = '';
        $weight_class = '';
        $belt_level = '';
        
        // Parse division name like "ADULT - LIGHT FEATHER - White - Male"
        $parts = explode(' - ', $division_name);
        if (count($parts) >= 4) {
            $age_division = $parts[0];
            $weight_class = $parts[1];
            $belt_level = $parts[2];
            $gender = $parts[3];
        }
        
        $divisions[] = [
            'id' => $row['division_id'],
            'name' => $division_name,
            'division_key' => $row['division_id'],
            'age_division' => $age_division,
            'gender' => $gender,
            'weight_class' => $weight_class,
            'belt_level' => $belt_level,
            'competition_id' => 1,
            'competition_name' => 'Catch Jiu Jitsu Youth Invitational'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'divisions' => $divisions
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
