<?php
// Get live match results for bracket display
require_once '../db_config.php';

header('Content-Type: application/json');

try {
    
    // Get all completed matches with their results
    $sql = "SELECT 
                tm.match_number,
                tm.division_id,
                tm.competitor1,
                tm.competitor2,
                tm.winner,
                tm.status,
                tm.round_type,
                mr.final_winner,
                mr.round1_winner,
                mr.round2_winner,
                mr.round3_winner
            FROM tournament_matches tm
            LEFT JOIN match_results mr ON tm.id = mr.match_id
            WHERE tm.status = 'completed'
            ORDER BY tm.match_number";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organize results by division
    $divisionResults = [];
    foreach ($results as $result) {
        $divisionId = $result['division_id'];
        if (!isset($divisionResults[$divisionId])) {
            $divisionResults[$divisionId] = [];
        }
        $divisionResults[$divisionId][] = $result;
    }
    
    echo json_encode([
        'success' => true,
        'results' => $divisionResults
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
