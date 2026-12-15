<?php
// Test database update functionality
require_once '../db_config.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Test updating a match
    $testData = [
        'match_number' => 1,
        'status' => 'completed',
        'winner' => 'Test Winner'
    ];
    
    // Build update query
    $updateFields = [];
    $params = [':match_number' => $testData['match_number']];
    
    if ($testData['status'] !== null) {
        $updateFields[] = 'status = :status';
        $params[':status'] = $testData['status'];
    }
    
    if ($testData['winner'] !== null) {
        $updateFields[] = 'winner = :winner';
        $params[':winner'] = $testData['winner'];
    }
    
    $sql = "UPDATE tournament_matches SET " . implode(', ', $updateFields) . " WHERE match_number = :match_number";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        echo json_encode([
            'success' => true,
            'message' => 'Test update successful',
            'sql' => $sql,
            'params' => $params
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Test update failed',
            'sql' => $sql,
            'params' => $params
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
