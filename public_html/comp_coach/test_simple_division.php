<?php
/**
 * Simple Test for Division Count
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

echo "<h2>Simple Division Count Test</h2>";

// Let's check if Sakutaro and Uriel are in the same competition
echo "<h3>Checking Sakutaro and Uriel's Competition Entries:</h3>";

$stmt = $link->prepare("
    SELECT 
        u.first_name,
        u.last_name,
        ce.competition_id,
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        ce.registration_status
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    WHERE ce.academy_id = ? 
    AND u.first_name IN ('Sakutaro', 'Uriel')
    AND u.last_name IN ('Mizuguchi', 'Velasco Wu')
    ORDER BY u.first_name
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Name</th><th>Competition ID</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Status</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['first_name']} {$row['last_name']}</td>";
    echo "<td>{$row['competition_id']}</td>";
    echo "<td>{$row['weight_class']}</td>";
    echo "<td>{$row['age_division']}</td>";
    echo "<td>{$row['belt_level']}</td>";
    echo "<td>{$row['registration_status']}</td>";
    echo "</tr>";
}
echo "</table>";

// Now let's test the division count for a specific case
echo "<h3>Testing Division Count Logic:</h3>";

// Get Sakutaro's entry
$stmt = $link->prepare("
    SELECT 
        ce.competition_id,
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        ce.user_id
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    WHERE ce.academy_id = ? AND u.first_name = 'Sakutaro' AND u.last_name = 'Mizuguchi'
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $sakutaro = $result->fetch_assoc();
    
    echo "<p><strong>Sakutaro's Division:</strong></p>";
    echo "<ul>";
    echo "<li>Competition ID: {$sakutaro['competition_id']}</li>";
    echo "<li>Weight Class: '{$sakutaro['weight_class']}'</li>";
    echo "<li>Age Division: '{$sakutaro['age_division']}'</li>";
    echo "<li>Belt Level: '{$sakutaro['belt_level']}'</li>";
    echo "</ul>";
    
    // Count total competitors in this division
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
    
    echo "<p>Total competitors in this division: <strong>$total_count</strong></p>";
    
    // Count competitors excluding Sakutaro
    $stmt = $link->prepare("
        SELECT COUNT(DISTINCT ce2.user_id) as other_count
        FROM competition_entries ce2
        WHERE ce2.competition_id = ?
        AND ce2.weight_class = ?
        AND ce2.age_division = ?
        AND ce2.belt_level = ?
        AND ce2.user_id != ?
        AND ce2.registration_status = 'confirmed'
    ");
    $stmt->bind_param("isssi", 
        $sakutaro['competition_id'],
        $sakutaro['weight_class'],
        $sakutaro['age_division'],
        $sakutaro['belt_level'],
        $sakutaro['user_id']
    );
    $stmt->execute();
    $other_count_result = $stmt->get_result();
    $other_count = $other_count_result->fetch_assoc()['other_count'];
    
    echo "<p>Other competitors in this division: <strong>$other_count</strong></p>";
    
    // Show all competitors in this division
    echo "<p><strong>All Competitors in This Division:</strong></p>";
    
    $stmt = $link->prepare("
        SELECT 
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
    echo "<p>Could not find Sakutaro's entry</p>";
}

// Let's also check if there are any exact string matches
echo "<h3>Checking for Exact String Matches:</h3>";

$stmt = $link->prepare("
    SELECT 
        ce.weight_class,
        ce.age_division,
        ce.belt_level,
        COUNT(*) as count,
        GROUP_CONCAT(CONCAT(u.first_name, ' ', u.last_name) SEPARATOR ', ') as names
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    WHERE ce.academy_id = ?
    GROUP BY ce.weight_class, ce.age_division, ce.belt_level
    HAVING COUNT(*) > 1
    ORDER BY ce.weight_class, ce.age_division, ce.belt_level
");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Weight Class</th><th>Age Division</th><th>Belt Level</th><th>Count</th><th>Names</th></tr>";

while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>'{$row['weight_class']}'</td>";
    echo "<td>'{$row['age_division']}'</td>";
    echo "<td>'{$row['belt_level']}'</td>";
    echo "<td>{$row['count']}</td>";
    echo "<td>{$row['names']}</td>";
    echo "</tr>";
}
echo "</table>";
?>
