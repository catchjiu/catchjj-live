<?php
// API endpoint to get competition categories for division change modal
header('Content-Type: application/json');

require_once '../db_config.php';

$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    echo json_encode(['success' => false, 'message' => 'Competition ID required']);
    exit;
}

try {
    // Get all competition categories for this competition
    $sql = "SELECT DISTINCT age_division, weight_class, belt_level, gender 
            FROM competition_categories 
            WHERE competition_id = ? 
            ORDER BY age_division, weight_class, belt_level, gender";
    
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $competition_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $categories = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = [
            'age_division' => $row['age_division'],
            'weight_class' => $row['weight_class'],
            'belt_level' => $row['belt_level'],
            'gender' => $row['gender']
        ];
    }
    
    mysqli_stmt_close($stmt);
    
    echo json_encode([
        'success' => true,
        'categories' => $categories
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
