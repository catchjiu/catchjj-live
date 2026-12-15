<?php
require_once '../db_config.php';

echo "<h2>Debug Academy Lookup</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Check database structure
echo "<h3>Database Structure Check:</h3>";
$required_tables = ['comp_coaches', 'academies', 'users', 'competition_entries', 'competitions'];
$missing_tables = [];

foreach ($required_tables as $table) {
    $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' missing</p>";
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    echo "<p style='color: red;'><strong>Missing tables:</strong> " . implode(', ', $missing_tables) . "</p>";
    echo "<p>You may need to run the database setup scripts first.</p>";
}

// Show database name and some general counts
echo "<h4>Database Information:</h4>";
$db_name = mysqli_get_dbname($link);
echo "<p><strong>Current Database:</strong> $db_name</p>";

// Show some general counts
$tables_to_count = ['comp_coaches', 'academies', 'users', 'competition_entries', 'competitions'];
foreach ($tables_to_count as $table) {
    if (!in_array($table, $missing_tables)) {
        $result = mysqli_query($link, "SELECT COUNT(*) as count FROM $table");
        if ($result) {
            $count = mysqli_fetch_assoc($result)['count'];
            echo "<p><strong>$table:</strong> $count records</p>";
        }
    }
}

// Check if there are any users in academy ID 2
echo "<h4>Users in Academy ID 2:</h4>";
$stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = 2");
$stmt->execute();
$result = $stmt->get_result();
$academy_users_count = $result->fetch_assoc()['count'];
echo "<p><strong>Users in Academy ID 2:</strong> $academy_users_count</p>";

if ($academy_users_count > 0) {
    $stmt = $link->prepare("SELECT id, username, first_name, last_name, email, role, status FROM users WHERE academy_id = 2 LIMIT 5");
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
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

// First, let's see what coaches exist in the database
echo "<h3>Available Coaches in Database:</h3>";
$stmt = $link->prepare("SELECT id, username, full_name, academy_id, status FROM comp_coaches ORDER BY id");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>No coaches found in database!</p>";
    echo "<p>You may need to create a coach account first.</p>";
    exit;
}

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Academy ID</th><th>Status</th></tr>";

$coaches = [];
while ($row = $result->fetch_assoc()) {
    $coaches[] = $row;
    echo "<tr>";
    echo "<td>" . $row['id'] . "</td>";
    echo "<td>" . $row['username'] . "</td>";
    echo "<td>" . $row['full_name'] . "</td>";
    echo "<td>" . ($row['academy_id'] ?: 'NULL') . "</td>";
    echo "<td>" . $row['status'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Use the first available coach for testing
$test_coach_id = $coaches[0]['id'];
echo "<h3>Testing with Coach ID: $test_coach_id (" . $coaches[0]['full_name'] . ")</h3>";

// Test session simulation
echo "<h4>Session Test:</h4>";
echo "<p>Simulating coach login to test session storage...</p>";

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simulate setting coach session data
$_SESSION['coach_loggedin'] = true;
$_SESSION['coach_id'] = $test_coach_id;
$_SESSION['coach_academy_id'] = $coaches[0]['academy_id'];
$_SESSION['coach_name'] = $coaches[0]['full_name'];

echo "<p><strong>Session Data Set:</strong></p>";
echo "<ul>";
echo "<li>coach_loggedin: " . ($_SESSION['coach_loggedin'] ? 'true' : 'false') . "</li>";
echo "<li>coach_id: " . ($_SESSION['coach_id'] ?? 'Not set') . "</li>";
echo "<li>coach_academy_id: " . ($_SESSION['coach_academy_id'] ?? 'Not set') . "</li>";
echo "<li>coach_name: " . ($_SESSION['coach_name'] ?? 'Not set') . "</li>";
echo "</ul>";

// 1. Check if coach exists and get their academy_id
$stmt = $link->prepare("SELECT id, username, full_name, academy_id, status FROM comp_coaches WHERE id = ?");
$stmt->bind_param("i", $test_coach_id);
$stmt->execute();
$result = $stmt->get_result();

$coach = $result->fetch_assoc();
echo "<h4>Coach Information:</h4>";
echo "<ul>";
echo "<li>ID: " . $coach['id'] . "</li>";
echo "<li>Username: " . $coach['username'] . "</li>";
echo "<li>Full Name: " . $coach['full_name'] . "</li>";
echo "<li>Academy ID: " . ($coach['academy_id'] ?: 'NULL') . "</li>";
echo "<li>Status: " . $coach['status'] . "</li>";
echo "</ul>";

if (!$coach['academy_id']) {
    echo "<p style='color: red;'>This coach has no academy_id set!</p>";
    exit;
}

$academy_id = $coach['academy_id'];

// 2. Check what academy this ID refers to
$stmt = $link->prepare("SELECT id, name, location FROM academies WHERE id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>Academy ID $academy_id not found in academies table</p>";
    exit;
}

$academy = $result->fetch_assoc();
echo "<h4>Academy Information:</h4>";
echo "<ul>";
echo "<li>ID: " . $academy['id'] . "</li>";
echo "<li>Name: " . $academy['name'] . "</li>";
echo "<li>Location: " . $academy['location'] . "</li>";
echo "</ul>";

// Also show all academies in the database
echo "<h4>All Academies in Database:</h4>";
$stmt = $link->prepare("SELECT id, name, location FROM academies ORDER BY id");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color: red;'>No academies found in database!</p>";
} else {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Location</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['location'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 3. Check how many users are in this academy
$stmt = $link->prepare("SELECT COUNT(*) as count FROM users WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$total_users = $result->fetch_assoc()['count'];

echo "<h4>Users in Academy:</h4>";
echo "<p>Total users: $total_users</p>";

if ($total_users > 0) {
    $stmt = $link->prepare("
        SELECT id, username, first_name, last_name, email, role, status, academy_id 
        FROM users 
        WHERE academy_id = ? 
        ORDER BY first_name, last_name
        LIMIT 10
    ");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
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

// 4. Check competition entries for this academy
$stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = ?");
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();
$total_entries = $result->fetch_assoc()['count'];

echo "<h4>Competition Entries for Academy:</h4>";
echo "<p>Total entries: $total_entries</p>";

if ($total_entries > 0) {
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

// 5. Test the actual function logic
echo "<h4>Testing Function Logic:</h4>";

// Simulate the function logic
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
    WHERE (ce.academy_id = ? OR u.academy_id = ?) 
      AND (u.role = 'competitor' OR u.role = 'member')
      AND u.status = 'active'
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
");
$stmt->bind_param("ii", $academy_id, $academy_id);
$stmt->execute();
$result = $stmt->get_result();

echo "<p>Query 1 (through competitions): " . $result->num_rows . " results</p>";

if ($result->num_rows === 0) {
    echo "<p>No results from competitions query, testing fallback...</p>";
    
    $stmt = $link->prepare("
        SELECT 
            u.id,
            u.first_name,
            u.last_name,
            u.email,
            u.belt_level,
            u.weight,
            u.birth_year,
            u.role,
            0 as competition_count,
            '' as competitions
        FROM users u
        WHERE u.academy_id = ? 
          AND (u.role = 'competitor' OR u.role = 'member')
          AND u.status = 'active'
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    echo "<p>Query 2 (fallback to users): " . $result->num_rows . " results</p>";
}

if ($result->num_rows > 0) {
    echo "<h5>Results:</h5>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Competition Count</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . ' ' . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $athlete['competition_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test the actual function from coach_auth.php
echo "<h4>Testing getAcademyAthletesFromCompetitions Function:</h4>";
echo "<p>Testing the actual function logic...</p>";

// Include the coach_auth.php file to test the function
require_once 'coach_auth.php';

// Test the function
$athletes = getAcademyAthletesFromCompetitions($test_coach_id);
echo "<p><strong>Function returned:</strong> " . count($athletes) . " athletes</p>";

if (count($athletes) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Competition Count</th></tr>";
    
    foreach (array_slice($athletes, 0, 5) as $athlete) {
        echo "<tr>";
        echo "<td>" . $athlete['id'] . "</td>";
        echo "<td>" . $athlete['first_name'] . ' ' . $athlete['last_name'] . "</td>";
        echo "<td>" . $athlete['email'] . "</td>";
        echo "<td>" . $athlete['role'] . "</td>";
        echo "<td>" . $row['competition_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>No athletes returned by the function</p>";
}

mysqli_close($link);
echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "<p><a href='test_session.php'>Test Session</a> - Check if coach session is working properly</p>";
echo "<p><a href='setup_basic_database.php'>Setup Basic Database</a> - Create tables and sample data if missing</p>";
echo "<p><a href='coach_dashboard.php'>Return to Coach Dashboard</a></p>";
?>
