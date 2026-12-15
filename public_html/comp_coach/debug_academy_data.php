<?php
require_once '../db_config.php';

echo "<h2>Debug Academy Data</h2>";

// Check what academy_id coach 4 has
echo "<h3>Coach 4 Information:</h3>";
$stmt = $link->prepare("SELECT * FROM comp_coaches WHERE id = 4");
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $coach = $result->fetch_assoc();
    echo "<p><strong>Coach ID:</strong> " . $coach['id'] . "</p>";
    echo "<p><strong>Coach Name:</strong> " . $coach['full_name'] . "</p>";
    echo "<p><strong>Academy ID:</strong> " . $coach['academy_id'] . "</p>";
    echo "<p><strong>Username:</strong> " . $coach['username'] . "</p>";
} else {
    echo "<p style='color: red;'>Coach 4 not found!</p>";
}

// Check what academies exist
echo "<h3>All Academies:</h3>";
$result = $link->query("SELECT * FROM academies ORDER BY id");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Logo URL</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['logo_url'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No academies found!</p>";
}

// Check competition_entries table structure
echo "<h3>Competition Entries Table Structure:</h3>";
$result = $link->query("DESCRIBE competition_entries");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check sample competition entries
echo "<h3>Sample Competition Entries:</h3>";
$result = $link->query("SELECT * FROM competition_entries LIMIT 5");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>User ID</th><th>Academy ID</th><th>Competition ID</th><th>Other Fields</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['academy_id'] . "</td>";
        echo "<td>" . $row['competition_id'] . "</td>";
        echo "<td>" . implode(', ', array_slice($row, 4)) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check if there's a mismatch between academy names and IDs
echo "<h3>Academy Name vs ID Check:</h3>";
$stmt = $link->prepare("
    SELECT 
        ce.id,
        ce.user_id,
        ce.academy_id,
        u.first_name,
        u.last_name,
        a.name as academy_name,
        a.id as academy_table_id
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    LEFT JOIN academies a ON ce.academy_id = a.id
    LIMIT 10
");
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Entry ID</th><th>User</th><th>CE Academy ID</th><th>Academy Name</th><th>Academy Table ID</th><th>Match?</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $match = ($row['academy_id'] == $row['academy_table_id']) ? '✓' : '✗';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['academy_id'] . "</td>";
        echo "<td>" . $row['academy_name'] . "</td>";
        echo "<td>" . $row['academy_table_id'] . "</td>";
        echo "<td>" . $match . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>
