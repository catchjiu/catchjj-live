<?php
require_once '../db_config.php';

echo "<h2>Debug: Coach ID 4 Athletes Issue</h2>";

// 1. Check coach details
echo "<h3>1. Coach Details (ID: 4)</h3>";
$stmt = $link->prepare("SELECT * FROM comp_coaches WHERE id = 4");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $coach = $result->fetch_assoc();
    echo "<p><strong>Coach:</strong> " . $coach['full_name'] . " (@" . $coach['username'] . ")</p>";
    echo "<p><strong>Academy ID:</strong> " . $coach['academy_id'] . "</p>";
    echo "<p><strong>Status:</strong> " . $coach['status'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Coach ID 4 not found!</p>";
    exit;
}

// 2. Check academy details
echo "<h3>2. Academy Details</h3>";
$stmt = $link->prepare("SELECT * FROM academies WHERE id = ?");
$stmt->bind_param("i", $coach['academy_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $academy = $result->fetch_assoc();
    echo "<p><strong>Academy:</strong> " . $academy['name'] . "</p>";
    echo "<p><strong>Logo URL:</strong> " . $academy['logo_url'] . "</p>";
} else {
    echo "<p style='color: red;'>✗ Academy not found!</p>";
    exit;
}

// 3. Check users from this academy
echo "<h3>3. Users from Academy ID " . $coach['academy_id'] . "</h3>";
$stmt = $link->prepare("SELECT id, username, first_name, last_name, email, role, academy_id FROM users WHERE academy_id = ?");
$stmt->bind_param("i", $coach['academy_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p><strong>Total users in academy:</strong> " . $result->num_rows . "</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Academy ID</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['academy_id'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ No users found in this academy!</p>";
}

// 4. Check competition entries for users from this academy
echo "<h3>4. Competition Entries for Academy Users</h3>";
$stmt = $link->prepare("
    SELECT 
        ce.id,
        ce.user_id,
        ce.competition_id,
        u.first_name,
        u.last_name,
        c.name as competition_name
    FROM competition_entries ce
    INNER JOIN users u ON ce.user_id = u.id
    INNER JOIN competitions c ON ce.competition_id = c.id
    WHERE u.academy_id = ?
    ORDER BY c.date DESC
");
$stmt->bind_param("i", $coach['academy_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p><strong>Total competition entries:</strong> " . $result->num_rows . "</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Entry ID</th><th>User ID</th><th>Name</th><th>Competition</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['competition_name'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ No competition entries found for academy users!</p>";
}

// 5. Test the actual function query (Updated to include both member and competitor roles)
echo "<h3>5. Testing getAcademyAthletesFromCompetitions Function (Updated)</h3>";
$stmt = $link->prepare("
    SELECT DISTINCT 
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.belt_level,
        u.weight,
        u.birth_year,
        u.role,
        COUNT(ce.competition_id) as competition_count,
        GROUP_CONCAT(DISTINCT c.name ORDER BY c.date DESC SEPARATOR ', ') as competitions
    FROM users u
    INNER JOIN competition_entries ce ON u.id = ce.user_id
    INNER JOIN competitions c ON ce.competition_id = c.id
    WHERE u.academy_id = ? AND (u.role = 'competitor' OR u.role = 'member')
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
");
$stmt->bind_param("i", $coach['academy_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<p><strong>Function result - Athletes found:</strong> " . $result->num_rows . "</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Belt</th><th>Weight</th><th>Role</th><th>Comp Count</th><th>Competitions</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['belt_level'] . "</td>";
        echo "<td>" . $row['weight'] . "kg</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['competition_count'] . "</td>";
        echo "<td>" . $row['competitions'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ Function query returned no results!</p>";
    
    // Check if the issue is with the role filter
    echo "<h4>Checking without role filter:</h4>";
    $stmt = $link->prepare("
        SELECT DISTINCT 
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.role
        FROM users u
        INNER JOIN competition_entries ce ON u.id = ce.user_id
        WHERE u.academy_id = ?
        GROUP BY u.id
    ");
    $stmt->bind_param("i", $coach['academy_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo "<p><strong>Users found without role filter:</strong> " . $result->num_rows . "</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

echo "<h3>6. Summary</h3>";
echo "<p>This debug script should help identify why coach ID 4 isn't seeing athletes.</p>";
echo "<p>Common issues:</p>";
echo "<ul>";
echo "<li>Users don't have 'competitor' role</li>";
echo "<li>Users aren't registered in competitions</li>";
echo "<li>Academy ID mismatch</li>";
echo "<li>Missing competition entries</li>";
echo "</ul>";
?>
