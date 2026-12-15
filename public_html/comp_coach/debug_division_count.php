<?php
/**
 * Debug Division Count - Competition Coach
 * 
 * This script helps debug why division competitor counts are not working correctly
 */
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';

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

echo "<h2>Debug Division Count for Academy ID: $academy_id</h2>";

// Let's check what's in the competition_entries table for this academy
echo "<h3>All Competition Entries for Academy $academy_id:</h3>";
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
    ORDER BY ce.weight_class, ce.age_division, ce.belt_level
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>User</th><th>Competition</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Status</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['first_name']} {$row['last_name']}</td>";
    echo "<td>{$row['competition_id']}</td>";
    echo "<td>{$row['weight_class']}</td>";
    echo "<td>{$row['age_division']}</td>";
    echo "<td>{$row['belt_level']}</td>";
    echo "<td>{$row['registration_status']}</td>";
    echo "</tr>";
}
echo "</table>";

// Now let's test the division count for a specific athlete
echo "<h3>Testing Division Count for Sakutaro Mizuguchi:</h3>";

// Find Sakutaro's entry
$stmt = $link->prepare("
    SELECT 
        ce.id,
        ce.user_id,
        ce.competition_id,
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        ce.registration_status
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    WHERE ce.academy_id = ? AND u.first_name = 'Sakutaro' AND u.last_name = 'Mizuguchi'
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $sakutaro = $result->fetch_assoc();
    
    echo "<p><strong>Sakutaro's Entry:</strong></p>";
    echo "<ul>";
    echo "<li>Competition ID: {$sakutaro['competition_id']}</li>";
    echo "<li>Weight Class: {$sakutaro['weight_class']}</li>";
    echo "<li>Age Division: {$sakutaro['age_division']}</li>";
    echo "<li>Belt Level: {$sakutaro['belt_level']}</li>";
    echo "<li>Status: {$sakutaro['registration_status']}</li>";
    echo "</ul>";
    
    // Now let's manually count competitors in the same division
    echo "<p><strong>Manual Count of Competitors in Same Division:</strong></p>";
    
    $stmt = $link->prepare("
        SELECT COUNT(DISTINCT ce2.user_id) as total_count
        FROM competition_entries ce2
        WHERE ce2.competition_id = ?
        AND ce2.weight_class = ?
        AND ce2.age_division = ?
        AND ce2.belt_level = ?
        AND ce2.registration_status = 'confirmed'
    ");
    $stmt->bind_param("isss", 
        $sakutaro['competition_id'],
        $sakutaro['weight_class'],
        $sakutaro['age_division'],
        $sakutaro['belt_level']
    );
    $stmt->execute();
    $count_result = $stmt->get_result();
    $total_count = $count_result->fetch_assoc()['total_count'];
    
    echo "<p>Total competitors in same division: <strong>$total_count</strong></p>";
    
    // Show all competitors in the same division
    echo "<p><strong>All Competitors in Same Division:</strong></p>";
    
    $stmt = $link->prepare("
        SELECT 
            ce2.id,
            ce2.user_id,
            u.first_name,
            u.last_name,
            ce2.registration_status,
            a.name as academy_name
        FROM competition_entries ce2
        INNER JOIN users u ON ce2.user_id = u.id
        LEFT JOIN academies a ON u.academy_id = a.id
        WHERE ce2.competition_id = ?
        AND ce2.weight_class = ?
        AND ce2.age_division = ?
        AND ce2.belt_level = ?
        AND ce2.registration_status = 'confirmed'
        ORDER BY u.last_name, u.first_name
    ");
    $stmt->bind_param("isss", 
        $sakutaro['competition_id'],
        $sakutaro['weight_class'],
        $sakutaro['age_division'],
        $sakutaro['belt_level']
    );
    $stmt->execute();
    $competitors_result = $stmt->get_result();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Academy</th><th>Status</th></tr>";
    
    while ($competitor = $competitors_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$competitor['user_id']}</td>";
        echo "<td>{$competitor['first_name']} {$competitor['last_name']}</td>";
        echo "<td>{$competitor['academy_name']}</td>";
        echo "<td>{$competitor['registration_status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} else {
    echo "<p>Could not find Sakutaro's entry</p>";
}

// Let's also check if there are any data type mismatches
echo "<h3>Checking for Data Type Issues:</h3>";

$stmt = $link->prepare("
    SELECT 
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        COUNT(*) as count
    FROM competition_entries ce
    WHERE ce.academy_id = ?
    GROUP BY ce.weight_class, ce.age_division, ce.belt_level
    ORDER BY ce.weight_class, ce.age_division, ce.belt_level
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Count</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>{$row['count']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Raw SQL Query Test:</h3>";

// Test the exact subquery that's failing
if (isset($sakutaro)) {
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
    } else {
        echo "<p><strong>Query Error:</strong> " . $link->error . "</p>";
    }
}
?>
