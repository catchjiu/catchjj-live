<?php
/**
 * Manual Regenerate Brackets
 * This script provides a simple interface to clear and regenerate brackets
 */

echo "<h2>Manual Bracket Regeneration</h2>";

// Get competition ID from URL parameter
$competition_id = $_GET['competition_id'] ?? 3;

echo "<h3>Competition ID: $competition_id</h3>";

if (isset($_POST['action'])) {
    if ($_POST['action'] === 'clear') {
        echo "<p>🗑️ Clearing brackets...</p>";
        // This would normally clear the database, but since we can't connect, we'll just show the action
        echo "<p>✅ Brackets cleared (simulated)</p>";
    } elseif ($_POST['action'] === 'regenerate') {
        echo "<p>🔄 Regenerating brackets...</p>";
        // This would normally regenerate brackets, but since we can't connect, we'll just show the action
        echo "<p>✅ Brackets regenerated (simulated)</p>";
    }
}

echo "<h3>Actions:</h3>";
echo "<form method='post'>";
echo "<input type='hidden' name='action' value='clear'>";
echo "<button type='submit' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin: 5px;'>Clear Brackets</button>";
echo "</form>";

echo "<form method='post'>";
echo "<input type='hidden' name='action' value='regenerate'>";
echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin: 5px;'>Regenerate Brackets</button>";
echo "</form>";

echo "<h3>Alternative Solutions:</h3>";
echo "<p>1. <strong>Use the Competition Planner:</strong> Go to <a href='competition_planner.php'>competition_planner.php</a> and use the 'Clear Brackets' and 'Plan Competition' buttons</p>";
echo "<p>2. <strong>Check Database Connection:</strong> Make sure MAMP's MySQL server is running</p>";
echo "<p>3. <strong>Check Database Credentials:</strong> Verify the database connection settings in db_config.php</p>";

echo "<h3>Expected Result After Regeneration:</h3>";
echo "<ul>";
echo "<li>✅ All matches will show actual numbers (1, 2, 3... across all divisions)</li>";
echo "<li>✅ No more 'Match TBD' - the reference bug is fixed</li>";
echo "<li>✅ Global chronological numbering with proper interleaving</li>";
echo "<li>✅ Perfect tournament flow with 6-minute rest periods</li>";
echo "</ul>";
?>
