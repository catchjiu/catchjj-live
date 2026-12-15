<?php
/**
 * Very Simple Division Count Test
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

echo "<h2>Very Simple Division Count Test</h2>";

// Let's check what competitions exist
echo "<h3>All Competitions:</h3>";
$stmt = $link->prepare("SELECT id, name, date FROM competitions ORDER BY date DESC");
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>Name</th><th>Date</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['name']}</td>";
    echo "<td>{$row['date']}</td>";
    echo "</tr>";
}
echo "</table>";

// Now let's check all competition entries for this academy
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
    ORDER BY ce.competition_id, ce.weight_class, ce.age_division, ce.belt_level
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>User</th><th>Comp ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Status</th></tr>";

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

// Now let's test the exact subquery that's failing
echo "<h3>Testing the Exact Subquery:</h3>";

// Get the first entry to test with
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
    WHERE ce.academy_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $test_entry = $result->fetch_assoc();
    
    echo "<p><strong>Test Entry:</strong></p>";
    echo "<ul>";
    echo "<li>Entry ID: {$test_entry['id']}</li>";
    echo "<li>User ID: {$test_entry['user_id']}</li>";
    echo "<li>Competition ID: {$test_entry['competition_id']}</li>";
    echo "<li>Weight Class: '{$test_entry['weight_class']}'</li>";
    echo "<li>Age Division: '{$test_entry['age_division']}'</li>";
    echo "<li>Belt Level: '{$test_entry['belt_level']}'</li>";
    echo "<li>Status: '{$test_entry['registration_status']}'</li>";
    echo "</ul>";
    
    // Test the subquery
    $test_query = "
        SELECT COUNT(DISTINCT ce2.user_id) - 1 as division_competitors_count
        FROM competition_entries ce2
        WHERE ce2.competition_id = {$test_entry['competition_id']}
        AND ce2.weight_class = '{$test_entry['weight_class']}'
        AND ce2.age_division = '{$test_entry['age_division']}'
        AND ce2.belt_level = '{$test_entry['belt_level']}'
        AND ce2.user_id != {$test_entry['user_id']}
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
            WHERE ce2.competition_id = {$test_entry['competition_id']}
            AND ce2.weight_class = '{$test_entry['weight_class']}'
            AND ce2.age_division = '{$test_entry['age_division']}'
            AND ce2.belt_level = '{$test_entry['belt_level']}'
            AND ce2.registration_status = 'confirmed'
        ";
        
        echo "<p><strong>Raw Count Query:</strong></p>";
        echo "<pre>" . htmlspecialchars($raw_query) . "</pre>";
        
        $raw_result = $link->query($raw_query);
        if ($raw_result) {
            $raw_count = $raw_result->fetch_assoc()['total_count'];
            echo "<p><strong>Total in division:</strong> $raw_count</p>";
        }
        
    } else {
        echo "<p><strong>Query Error:</strong> " . $link->error . "</p>";
    }
} else {
    echo "<p>No entries found to test with</p>";
}
?>
