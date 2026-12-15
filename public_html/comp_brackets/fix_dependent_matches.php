<?php
// Fix dependent matches that should already be updated
require_once '../db_config.php';

echo "<h1>Fix Dependent Matches</h1>";

try {
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Get all completed matches
    $sql = "SELECT match_number, winner FROM tournament_matches WHERE status = 'completed' AND winner IS NOT NULL ORDER BY match_number";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $completedMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($completedMatches) . " completed matches</p>";
    
    foreach ($completedMatches as $match) {
        $matchNumber = $match['match_number'];
        $winner = $match['winner'];
        
        echo "<p>Processing Match #$matchNumber - Winner: $winner</p>";
        
        // Update dependent matches for this completed match
        updateDependentMatches($pdo, $matchNumber, $winner);
    }
    
    echo "<p style='color: green;'>✅ All dependent matches have been updated!</p>";
    echo "<p><a href='tournament_manager.html'>Back to Tournament Manager</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

function updateDependentMatches($pdo, $completedMatchNumber, $winner) {
    // Find matches that reference this completed match
    $dependentPatterns = [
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
        $result1 = $stmt1->execute([':winner' => $winner, ':pattern' => $pattern]);
        
        if ($result1 && $stmt1->rowCount() > 0) {
            echo "<p style='color: blue;'>  → Updated competitor1 in " . $stmt1->rowCount() . " matches</p>";
        }
        
        // Update competitor2 if it matches the pattern
        $sql2 = "UPDATE tournament_matches SET competitor2 = :winner WHERE competitor2 = :pattern";
        $stmt2 = $pdo->prepare($sql2);
        $result2 = $stmt2->execute([':winner' => $winner, ':pattern' => $pattern]);
        
        if ($result2 && $stmt2->rowCount() > 0) {
            echo "<p style='color: blue;'>  → Updated competitor2 in " . $stmt2->rowCount() . " matches</p>";
        }
    }
    
    // Special handling for specific match patterns
    if ($completedMatchNumber == 3) {
        // Match 3 winner should update Match 11
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 11";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([':winner' => $winner]);
        if ($result && $stmt->rowCount() > 0) {
            echo "<p style='color: green;'>  → Updated Match 11 with winner from Match 3</p>";
        }
    }
    
    if ($completedMatchNumber == 8) {
        // Match 8 winner should update Match 32
        $sql = "UPDATE tournament_matches SET competitor1 = :winner WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([':winner' => $winner]);
        if ($result && $stmt->rowCount() > 0) {
            echo "<p style='color: green;'>  → Updated Match 32 with winner from Match 8</p>";
        }
    }
    
    if ($completedMatchNumber == 14) {
        // Match 14 winner should update Match 32
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 32";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([':winner' => $winner]);
        if ($result && $stmt->rowCount() > 0) {
            echo "<p style='color: green;'>  → Updated Match 32 with winner from Match 14</p>";
        }
    }
    
    if ($completedMatchNumber == 20) {
        // Match 20 winner should update Match 28
        $sql = "UPDATE tournament_matches SET competitor2 = :winner WHERE match_number = 28";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([':winner' => $winner]);
        if ($result && $stmt->rowCount() > 0) {
            echo "<p style='color: green;'>  → Updated Match 28 with winner from Match 20</p>";
        }
    }
}
?>
