<?php
// Update tournament match
require_once '../db_config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['match_number'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Match number is required'
    ]);
    exit;
}

try {
    
    $matchNumber = $input['match_number'];
    $status = $input['status'] ?? null;
    $winner = $input['winner'] ?? null;
    $notes = $input['notes'] ?? null;
    
    // Build update query
    $updateFields = [];
    $params = [':match_number' => $matchNumber];
    
    if ($status !== null) {
        $updateFields[] = 'status = :status';
        $params[':status'] = $status;
    }
    
    if ($winner !== null) {
        $updateFields[] = 'winner = :winner';
        $params[':winner'] = $winner;
    }
    
    if ($notes !== null) {
        $updateFields[] = 'match_notes = :notes';
        $params[':notes'] = $notes;
    }
    
    if (empty($updateFields)) {
        echo json_encode([
            'success' => false,
            'message' => 'No fields to update'
        ]);
        exit;
    }
    
    $sql = "UPDATE tournament_matches SET " . implode(', ', $updateFields) . " WHERE match_number = :match_number";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        // If match is completed, create match result record and update dependent matches
        if ($status === 'completed' && $winner) {
            $resultSql = "INSERT INTO match_results (match_id, final_winner) 
                         SELECT id, :winner FROM tournament_matches WHERE match_number = :match_number
                         ON DUPLICATE KEY UPDATE final_winner = :winner2";
            $resultStmt = $pdo->prepare($resultSql);
            $resultStmt->execute([
                ':winner' => $winner, 
                ':match_number' => $matchNumber,
                ':winner2' => $winner
            ]);
            
            // Update dependent matches that reference this match
            updateDependentMatches($pdo, $matchNumber, $winner);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Match updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update match'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

function updateDependentMatches($pdo, $completedMatchNumber, $winner) {
    // Find matches that reference this completed match
    $dependentPatterns = [
        "(Winner of Match $completedMatchNumber)",
        "(Winner of Match $completedMatchNumber)",
        "Winner of Match $completedMatchNumber",
        "Winner of QF$completedMatchNumber",
        "Winner of SF$completedMatchNumber",
        "Loser of Match $completedMatchNumber",
        "Loser of SF$completedMatchNumber"
    ];
    
    foreach ($dependentPatterns as $pattern) {
        // Update competitor1 if it matches the pattern
        $sql1 = "UPDATE tournament_matches SET competitor1 = :winner WHERE competitor1 = :pattern";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([':winner' => $winner, ':pattern' => $pattern]);
        
        // Update competitor2 if it matches the pattern
        $sql2 = "UPDATE tournament_matches SET competitor2 = :winner WHERE competitor2 = :pattern";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([':winner' => $winner, ':pattern' => $pattern]);
    }
    
    // Special handling for specific match patterns
    if ($completedMatchNumber == 3) {
        // Match 3 winner should update Match 11
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 11";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':winner' => $winner]);
    }
    
    if ($completedMatchNumber == 8) {
        // Match 8 winner should update Match 32
        $sql = "UPDATE tournament_matches SET competitor1 = :winner WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':winner' => $winner]);
    }
    
    if ($completedMatchNumber == 14) {
        // Match 14 winner should update Match 32
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':winner' => $winner]);
    }
    
    if ($completedMatchNumber == 20) {
        // Match 20 winner should update Match 28
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 28";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':winner' => $winner]);
    }
    
    // Add more specific match dependencies as needed
    // This covers the main bracket progression patterns
}
?>
