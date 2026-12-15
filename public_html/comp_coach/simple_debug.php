<?php
require_once '../db_config.php';

echo "<h2>Simple Database Debug</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Step 1: Check basic table existence
echo "<h3>Step 1: Table Check</h3>";
$tables = ['comp_coaches', 'academies', 'users', 'competition_entries', 'competitions'];
foreach ($tables as $table) {
    $result = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "<p style='color: green;'>✓ Table '$table' exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Table '$table' missing</p>";
    }
}

// Step 2: Count records in each table
echo "<h3>Step 2: Record Counts</h3>";
foreach ($tables as $table) {
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM `$table`");
    if ($result) {
        $count = mysqli_fetch_assoc($result)['count'];
        echo "<p><strong>$table:</strong> $count records</p>";
    } else {
        echo "<p style='color: red;'><strong>$table:</strong> Error: " . mysqli_error($link) . "</p>";
    }
}

// Step 3: Check coaches
echo "<h3>Step 3: Coaches</h3>";
$result = mysqli_query($link, "SELECT id, username, full_name, academy_id, status FROM comp_coaches ORDER BY id");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Academy ID</th><th>Status</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . ($row['academy_id'] ?: 'NULL') . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No coaches found or error: " . mysqli_error($link) . "</p>";
}

// Step 4: Check academies
echo "<h3>Step 4: Academies</h3>";
$result = mysqli_query($link, "SELECT id, name, location FROM academies ORDER BY id");
if ($result && mysqli_num_rows($result) > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Location</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['location'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No academies found or error: " . mysqli_error($link) . "</p>";
}

// Step 5: Check users in academy ID 2
echo "<h3>Step 5: Users in Academy ID 2</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM users WHERE academy_id = 2");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p><strong>Total users in Academy ID 2:</strong> $count</p>";
    
    if ($count > 0) {
        $result = mysqli_query($link, "SELECT id, username, first_name, last_name, email, role, status FROM users WHERE academy_id = 2 LIMIT 10");
        if ($result) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr>";
            
            while ($row = mysqli_fetch_assoc($result)) {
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
    }
} else {
    echo "<p style='color: red;'>Error counting users: " . mysqli_error($link) . "</p>";
}

// Step 6: Check competition entries for academy ID 2
echo "<h3>Step 6: Competition Entries for Academy ID 2</h3>";
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM competition_entries WHERE academy_id = 2");
if ($result) {
    $count = mysqli_fetch_assoc($result)['count'];
    echo "<p><strong>Total competition entries for Academy ID 2:</strong> $count</p>";
    
    if ($count > 0) {
        $result = mysqli_query($link, "
            SELECT ce.id, ce.user_id, ce.competition_id, ce.academy_id, ce.registration_status,
                   u.first_name, u.last_name, c.name as competition_name
            FROM competition_entries ce
            INNER JOIN users u ON ce.user_id = u.id
            INNER JOIN competitions c ON ce.competition_id = c.id
            WHERE ce.academy_id = 2
            ORDER BY c.date DESC
            LIMIT 10
        ");
        if ($result) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Entry ID</th><th>User ID</th><th>User Name</th><th>Competition</th><th>Status</th></tr>";
            
            while ($row = mysqli_fetch_assoc($result)) {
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
    }
} else {
    echo "<p style='color: red;'>Error counting competition entries: " . mysqli_error($link) . "</p>";
}

// Step 7: Test the query logic
echo "<h3>Step 7: Test Query Logic</h3>";
$academy_id = 2;

// Test the main query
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

echo "<p><strong>Testing SQL:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$result = mysqli_query($link, $sql);
if ($result) {
    $count = mysqli_num_rows($result);
    echo "<p><strong>Query results:</strong> $count athletes found</p>";
    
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
    }
} else {
    echo "<p style='color: red;'>Query error: " . mysqli_error($link) . "</p>";
}

mysqli_close($link);
echo "<hr>";
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";
echo "<p><a href='debug_academy_lookup.php'>Full Debug Script</a></p>";
?>
