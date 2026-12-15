<?php
require_once '../db_config.php';

echo "<h2>Quick Academy ID 2 Debug</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Check Academy ID 2 specifically
$academy_id = 2;

echo "<h3>Academy ID 2 Information</h3>";

// Get academy details
$stmt = $link->prepare("SELECT id, name, location FROM academies WHERE id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $academy = $result->fetch_assoc();
    echo "<p><strong>Academy:</strong> " . $academy['name'] . " (Location: " . $academy['location'] . ")</p>";
} else {
    echo "<p style='color: red;'>Academy ID 2 not found!</p>";
    exit;
}

// Count users in Academy ID 2
$stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$user_count = $result->fetch_assoc()['count'];

echo "<p><strong>Users in Academy ID 2:</strong> $user_count</p>";

if ($user_count > 0) {
    // Show some users
    $stmt = $link->prepare("SELECT id, username, first_name, last_name, email, role, status FROM users WHERE academy_id = ? LIMIT 10");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h4>Sample Users in Academy ID 2:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Count competition entries for Academy ID 2
$stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$entry_count = $result->fetch_assoc()['count'];

echo "<p><strong>Competition Entries for Academy ID 2:</strong> $entry_count</p>";

if ($entry_count > 0) {
    // Show some entries
    $stmt = $link->prepare("
        SELECT ce.id, ce.user_id, ce.competition_id, ce.academy_id, ce.registration_status,
               u.first_name, u.last_name, c.name as competition_name
        FROM competition_entries ce
        INNER JOIN users u ON ce.user_id = u.id
        INNER JOIN competitions c ON ce.competition_id = c.id
        WHERE ce.academy_id = ?
        ORDER BY c.date DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<h4>Competition Entries for Academy ID 2:</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Entry ID</th><th>User ID</th><th>User Name</th><th>Competition</th><th>Status</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['competition_name'] . "</td>";
        echo "<td>" . $row['registration_status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the main query that the dashboard uses
echo "<h3>Testing Dashboard Query</h3>";

$sql = "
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
    WHERE (ce.academy_id = $academy_id OR u.academy_id = $academy_id) 
      AND (u.role = 'competitor' OR u.role = 'member')
      AND u.status = 'active'
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
";

echo "<p><strong>SQL Query:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$result = mysqli_query($link, $sql);
if ($result) {
    $count = mysqli_num_rows($result);
    echo "<p><strong>Query Results:</strong> $count athletes found</p>";
    
    if ($count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Competition Count</th></tr>";
        
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['role'] . "</td>";
            echo "<td>" . $row['competition_count'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No athletes found by the query</p>";
        
        // Try simpler queries to debug
        echo "<h4>Debugging Queries:</h4>";
        
        // Query 1: Just users in academy
        $stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = ? AND (role = 'competitor' OR role = 'member') AND status = 'active'");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count1 = $result->fetch_assoc()['count'];
        echo "<p><strong>Users in academy (competitor/member, active):</strong> $count1</p>";
        
        // Query 2: Users with competition entries
        $stmt = $link->prepare("SELECT COUNT(DISTINCT u.id) as count FROM users u INNER JOIN competition_entries ce ON u.id = ce.user_id WHERE u.academy_id = ?");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count2 = $result->fetch_assoc()['count'];
        echo "<p><strong>Users with competition entries:</strong> $count2</p>";
        
        // Query 3: Competition entries for academy
        $stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = ?");
        $stmt->bind_param("i", $academy_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count3 = $result->fetch_assoc()['count'];
        echo "<p><strong>Competition entries for academy:</strong> $count3</p>";
    }
} else {
    echo "<p style='color: red;'>Query error: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
echo "<hr>";
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
?>
