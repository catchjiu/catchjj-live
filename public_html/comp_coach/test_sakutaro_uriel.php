<?php
/**
 * Targeted Test for Sakutaro and Uriel Division Issue
 */
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();

// Get the coach's academy_id first
$stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
$stmt->bind_param("i", $coach_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("No coach found");
}

$coach = $result->fetch_assoc();
$academy_id = $coach['academy_id'];

echo "<h2>Targeted Test: Sakutaro vs Uriel Division Issue</h2>";

// First, let's find both athletes' entries
echo "<h3>Finding Both Athletes:</h3>";

$stmt = $link->prepare("
    SELECT 
        ce.id,
        ce.user_id,
        ce.competition_id,
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        ce.registration_status,
        u.first_name,
        u.last_name
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    WHERE ce.academy_id = ? 
    AND (
        (u.first_name = 'Sakutaro' AND u.last_name = 'Mizuguchi') OR
        (u.first_name = 'Uriel' AND u.last_name = 'Velasco Wu')
    )
    ORDER BY u.first_name
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Name</th><th>Entry ID</th><th>User ID</th><th>Competition ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Status</th></tr>";

$athletes = [];
while ($row = $result->fetch_assoc()) {
    $athletes[] = $row;
    echo "<tr>";
    echo "<td>{$row['first_name']} {$row['last_name']}</td>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['user_id']}</td>";
    echo "<td>{$row['competition_id']}</td>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>'{$row['registration_status']}'</td>";
    echo "</tr>";
}
echo "</table>";

if (count($athletes) == 2) {
    $sakutaro = $athletes[0];
    $uriel = $athletes[1];
    
    echo "<h3>Analysis:</h3>";
    
    // Check if they're in the same competition
    if ($sakutaro['competition_id'] == $uriel['competition_id']) {
        echo "<p><strong>✓ Same Competition:</strong> Both are in competition ID {$sakutaro['competition_id']}</p>";
    } else {
        echo "<p><strong>✗ Different Competitions:</strong> Sakutaro in {$sakutaro['competition_id']}, Uriel in {$uriel['competition_id']}</p>";
    }
    
    // Check if they have the same weight class
    if ($sakutaro['weight_class'] === $uriel['weight_class']) {
        echo "<p><strong>✓ Same Weight Class:</strong> '{$sakutaro['weight_class']}'</p>";
    } else {
        echo "<p><strong>✗ Different Weight Classes:</strong> Sakutaro: '{$sakutaro['weight_class']}', Uriel: '{$uriel['weight_class']}'</p>";
        
        // Check for hidden characters
        echo "<p><strong>Weight Class Analysis:</strong></p>";
        echo "<ul>";
        echo "<li>Sakutaro length: " . strlen($sakutaro['weight_class']) . "</li>";
        echo "<li>Uriel length: " . strlen($uriel['weight_class']) . "</li>";
        echo "<li>Sakutaro hex: " . bin2hex($sakutaro['weight_class']) . "</li>";
        echo "<li>Uriel hex: " . bin2hex($uriel['weight_class']) . "</li>";
        echo "</ul>";
    }
    
    // Check if they have the same age division
    if ($sakutaro['age_division'] === $uriel['age_division']) {
        echo "<p><strong>✓ Same Age Division:</strong> '{$sakutaro['age_division']}'</p>";
    } else {
        echo "<p><strong>✗ Different Age Divisions:</strong> Sakutaro: '{$sakutaro['age_division']}', Uriel: '{$uriel['age_division']}'</p>";
    }
    
    // Check if they have the same belt level
    if ($sakutaro['belt_level'] === $uriel['belt_level']) {
        echo "<p><strong>✓ Same Belt Level:</strong> '{$sakutaro['belt_level']}'</p>";
    } else {
        echo "<p><strong>✗ Different Belt Levels:</strong> Sakutaro: '{$sakutaro['belt_level']}', Uriel: '{$uriel['belt_level']}'</p>";
    }
    
    // Check if they both have confirmed status
    if ($sakutaro['registration_status'] === 'confirmed' && $uriel['registration_status'] === 'confirmed') {
        echo "<p><strong>✓ Both Confirmed:</strong> Both have confirmed registration status</p>";
    } else {
        echo "<p><strong>✗ Status Mismatch:</strong> Sakutaro: '{$sakutaro['registration_status']}', Uriel: '{$uriel['registration_status']}'</p>";
    }
    
    // Now let's test the division count for Sakutaro
    echo "<h3>Testing Division Count for Sakutaro:</h3>";
    
    $test_query = "
        SELECT COUNT(DISTINCT ce2.user_id) - 1 as division_competitors_count
        FROM competition_entries ce2
        WHERE ce2.competition_id = {$sakutaro['competition_id']}
        AND ce2.weight_class = '{$sakutaro['weight_class']}'
        AND ce2.age_division = '{$sakutaro['age_division']}'
        AND ce2.belt_level = '{$sakutaro['belt_level']}'
        AND ce2.user_id != {$sakutaro['user_id']}
        AND ce2.registration_status = 'confirmed'
    ";
    
    echo "<p><strong>Test Query:</strong></p>";
    echo "<pre>" . htmlspecialchars($test_query) . "</pre>";
    
    $test_result = $link->query($test_query);
    if ($test_result) {
        $test_count = $test_result->fetch_assoc()['division_competitors_count'];
        echo "<p><strong>Result:</strong> $test_count</p>";
        
        // Let's also see what the raw count is
        $raw_query = "
            SELECT COUNT(DISTINCT ce2.user_id) as total_count
            FROM competition_entries ce2
            WHERE ce2.competition_id = {$sakutaro['competition_id']}
            AND ce2.weight_class = '{$sakutaro['weight_class']}'
            AND ce2.age_division = '{$sakutaro['age_division']}'
            AND ce2.belt_level = '{$sakutaro['belt_level']}'
            AND ce2.registration_status = 'confirmed'
        ";
        
        $raw_result = $link->query($raw_query);
        if ($raw_result) {
            $raw_count = $raw_result->fetch_assoc()['total_count'];
            echo "<p><strong>Total in division:</strong> $raw_count</p>";
        }
        
        // Show all competitors in this division
        echo "<p><strong>All Competitors in This Division:</strong></p>";
        
        $competitors_query = "
            SELECT 
                u.first_name,
                u.last_name,
                ce2.registration_status,
                a.name as academy_name
            FROM competition_entries ce2
            INNER JOIN users u ON ce2.user_id = u.id
            LEFT JOIN academies a ON u.academy_id = a.id
            WHERE ce2.competition_id = {$sakutaro['competition_id']}
            AND ce2.weight_class = '{$sakutaro['weight_class']}'
            AND ce2.age_division = '{$sakutaro['age_division']}'
            AND ce2.belt_level = '{$sakutaro['belt_level']}'
            AND ce2.registration_status = 'confirmed'
            ORDER BY u.last_name, u.first_name
        ";
        
        $competitors_result = $link->query($competitors_query);
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Name</th><th>Academy</th><th>Status</th></tr>";
        
        while ($competitor = $competitors_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$competitor['first_name']} {$competitor['last_name']}</td>";
            echo "<td>{$competitor['academy_name']}</td>";
            echo "<td>{$competitor['registration_status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p><strong>Query Error:</strong> " . $link->error . "</p>";
    }
    
} else {
    echo "<p>Could not find both athletes</p>";
}
?>
