<?php
require_once '../db_config.php';

echo "<h2>Check Competition Entries Table Structure</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

echo "<h3>Step 1: Show competition_entries table structure</h3>";

$result = mysqli_query($link, "DESCRIBE competition_entries");
if ($result) {
    echo "<p><strong>Competition entries table columns:</strong></p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ DESCRIBE failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 2: Show sample competition entry data</h3>";

$result = mysqli_query($link, "SELECT * FROM competition_entries WHERE academy_id = 2 LIMIT 3");
if ($result) {
    $entry_count = mysqli_num_rows($result);
    echo "<p><strong>Sample competition entries for Academy ID 2:</strong> $entry_count entries</p>";
    
    if ($entry_count > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr>";
        
        // Get column names for headers
        $first_row = mysqli_fetch_assoc($result);
        if ($first_row) {
            foreach ($first_row as $column => $value) {
                echo "<th>" . $column . "</th>";
            }
            echo "</tr>";
            
            // Reset result pointer and show all rows
            mysqli_data_seek($result, 0);
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                foreach ($row as $value) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
                echo "</tr>";
            }
        }
        echo "</table>";
    }
} else {
    echo "<p style='color: red;'>✗ Sample data query failed: " . mysqli_error($link) . "</p>";
}

echo "<h3>Step 3: Test enhanced athlete query with competition details</h3>";

$academy_id = 2;
$sql = "
    SELECT DISTINCT 
        u.id,
        u.first_name,
        u.last_name,
        u.email,
        u.role,
        u.account_status,
        ce.birth_year,
        ce.age_division,
        ce.weight_class,
        ce.payment_status,
        COUNT(ce.competition_id) as competition_count,
        GROUP_CONCAT(DISTINCT c.name ORDER BY c.date DESC SEPARATOR ', ') as competitions
    FROM users u
    INNER JOIN competition_entries ce ON u.id = ce.user_id
    INNER JOIN competitions c ON ce.competition_id = c.id
    WHERE ce.academy_id = ? AND (u.role = 'competitor' OR u.role = 'member') AND u.account_status = 'active'
    GROUP BY u.id
    ORDER BY u.first_name, u.last_name
";

echo "<p><strong>Enhanced Query:</strong></p>";
echo "<pre>" . htmlspecialchars($sql) . "</pre>";

$stmt = $link->prepare($sql);
$stmt->bind_param("i", $academy_id);
$stmt->execute();
$result = $stmt->get_result();

$athlete_count = mysqli_num_rows($result);
echo "<p><strong>Enhanced Query Results:</strong> $athlete_count athletes found</p>";

if ($athlete_count > 0) {
    echo "<p style='color: green;'>🎉 Enhanced query works!</p>";
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Birth Year</th><th>Age Division</th><th>Weight Class</th><th>Payment Status</th><th>Competition Count</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . ($row['birth_year'] ?? 'N/A') . "</td>";
        echo "<td>" . ($row['age_division'] ?? 'N/A') . "</td>";
        echo "<td>" . ($row['weight_class'] ?? 'N/A') . "</td>";
        echo "<td>" . ($row['payment_status'] ?? 'N/A') . "</td>";
        echo "<td>" . $row['competition_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠ No athletes found with enhanced query</p>";
}

echo "<hr>";
echo "<p><strong>Structure check complete!</strong></p>";

mysqli_close($link);
?>
