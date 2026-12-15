<?php
// Reset competition results
require_once '../db_config.php';

echo "<h1>Reset Competition Results</h1>";

try {
    
    // Reset all matches to pending status
    $sql = "UPDATE tournament_matches SET 
            status = 'pending', 
            winner = NULL, 
            match_notes = NULL,
            updated_at = CURRENT_TIMESTAMP";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    echo "<p style='color: green;'>✅ Reset " . $stmt->rowCount() . " matches to pending status</p>";
    
    // Clear match results
    $sql = "DELETE FROM match_results";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    echo "<p style='color: green;'>✅ Cleared all match results</p>";
    
    // Reset competitor names to original placeholders
    $placeholders = [
        // Match 11 - depends on Match 3
        [11, 'competitor2', '(Winner of Match 3)'],
        // Match 28 - depends on Match 20
        [28, 'competitor2', '(Winner of Match 20)'],
        // Match 32 - depends on Matches 8 and 14
        [32, 'competitor1', '(Winner of Match 8)'],
        [32, 'competitor2', '(Winner of Match 14)'],
        // Match 36 - Bronze medal
        [36, 'competitor1', '(Loser of SF1)'],
        [36, 'competitor2', '(Loser of SF2)'],
        // Match 44 - Bronze medal
        [44, 'competitor1', '(Loser of SF1)'],
        [44, 'competitor2', '(Loser of SF2)'],
        // Match 46 - Final
        [46, 'competitor1', '(Winner of Match 11)'],
        [46, 'competitor2', '(Winner of Match 17)'],
        // Match 57 - Final
        [57, 'competitor1', '(Winner of Match 28)'],
        [57, 'competitor2', '(Winner of Match 32)'],
        // Match 69 - Bronze medal
        [69, 'competitor1', '(Loser of SF1)'],
        [69, 'competitor2', '(Loser of SF2)'],
        // Match 73 - Bronze medal
        [73, 'competitor1', '(Loser of SF1)'],
        [73, 'competitor2', '(Loser of SF2)'],
        // Match 77 - Semi-final
        [77, 'competitor2', '(Winner of Match 67)'],
        // Match 81 - Semi-final
        [81, 'competitor1', 'Loren Li'],
        [81, 'competitor2', 'Brian Liu'],
        // Match 82 - Final
        [82, 'competitor1', '(Winner of Match 51)'],
        [82, 'competitor2', '(Winner of Match 58)'],
        // Match 86 - Final
        [86, 'competitor1', '(Winner of Match 53)'],
        [86, 'competitor2', '(Winner of Match 61)'],
        // Match 91 - Bronze medal
        [91, 'competitor1', '(Loser of SF1)'],
        [91, 'competitor2', '(Loser of SF2)'],
        // Match 95 - Final
        [95, 'competitor1', '(Winner of Match 77)'],
        [95, 'competitor2', '(Winner of Match 81)']
    ];
    
    foreach ($placeholders as $placeholder) {
        $sql = "UPDATE tournament_matches SET {$placeholder[1]} = :value WHERE match_number = :match_number";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':value' => $placeholder[2],
            ':match_number' => $placeholder[0]
        ]);
    }
    
    echo "<p style='color: green;'>✅ Reset all placeholder competitors</p>";
    
    echo "<hr>";
    echo "<h2>Competition Reset Complete!</h2>";
    echo "<p>All matches have been reset to pending status and are ready for a fresh start.</p>";
    echo "<p><a href='tournament_manager.html' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to Tournament Manager</a></p>";
    echo "<p><a href='index.html' style='background: #48bb78; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; margin-left: 10px;'>View Brackets</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
