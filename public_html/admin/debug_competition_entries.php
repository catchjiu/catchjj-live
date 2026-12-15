<?php
// Debug Competition Entries - Find the Real Data
// This script investigates what's actually in the competition_entries table

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the database config
require_once "../db_config.php";

// Require admin access
require_once "../session_middleware.php";
requireAdminAccess();

// Get competition ID from URL
$competition_id = $_GET['competition_id'] ?? null;

if (!$competition_id) {
    die("Competition ID is required. Add ?competition_id=X to the URL.");
}

echo "<h2>Debugging Competition Entries for Competition ID: $competition_id</h2>";

// First, let's see what competitions exist
echo "<h3>Available Competitions:</h3>";
$competitions_sql = "SELECT id, name, date FROM competitions ORDER BY date DESC";
$competitions_result = mysqli_query($link, $competitions_sql);
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>ID</th><th>Name</th><th>Date</th></tr>";
while ($row = mysqli_fetch_assoc($competitions_result)) {
    $highlight = ($row['id'] == $competition_id) ? "style='background-color: yellow;'" : "";
    echo "<tr $highlight>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['date']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check total entries for this competition
echo "<h3>Total Entries for Competition $competition_id:</h3>";
$total_sql = "SELECT COUNT(*) as total FROM competition_entries WHERE competition_id = ?";
$total_stmt = mysqli_prepare($link, $total_sql);
mysqli_stmt_bind_param($total_stmt, "i", $competition_id);
mysqli_stmt_execute($total_stmt);
$total_result = mysqli_stmt_get_result($total_stmt);
$total_row = mysqli_fetch_assoc($total_result);
echo "<p><strong>Total Entries:</strong> " . $total_row['total'] . "</p>";
mysqli_stmt_close($total_stmt);

// Check by registration status
echo "<h3>Entries by Registration Status:</h3>";
$status_sql = "SELECT registration_status, COUNT(*) as count 
               FROM competition_entries 
               WHERE competition_id = ? 
               GROUP BY registration_status";
$status_stmt = mysqli_prepare($link, $status_sql);
mysqli_stmt_bind_param($status_stmt, "i", $competition_id);
mysqli_stmt_execute($status_stmt);
$status_result = mysqli_stmt_get_result($status_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Status</th><th>Count</th></tr>";
while ($row = mysqli_fetch_assoc($status_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['registration_status']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($status_stmt);

// Check by belt level
echo "<h3>Entries by Belt Level:</h3>";
$belt_sql = "SELECT belt_level, COUNT(*) as count 
             FROM competition_entries 
             WHERE competition_id = ? 
             GROUP BY belt_level";
$belt_stmt = mysqli_prepare($link, $belt_sql);
mysqli_stmt_bind_param($belt_stmt, "i", $competition_id);
mysqli_stmt_execute($belt_stmt);
$belt_result = mysqli_stmt_get_result($belt_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Belt Level</th><th>Count</th></tr>";
while ($row = mysqli_fetch_assoc($belt_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($belt_stmt);

// Check by age division
echo "<h3>Entries by Age Division:</h3>";
$age_sql = "SELECT age_division, COUNT(*) as count 
            FROM competition_entries 
            WHERE competition_id = ? 
            GROUP BY age_division";
$age_stmt = mysqli_prepare($link, $age_sql);
mysqli_stmt_bind_param($age_stmt, "i", $competition_id);
mysqli_stmt_execute($age_stmt);
$age_result = mysqli_stmt_get_result($age_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Age Division</th><th>Count</th></tr>";
while ($row = mysqli_fetch_assoc($age_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($age_stmt);

// Show some sample entries
echo "<h3>Sample Entries (first 10):</h3>";
$sample_sql = "SELECT ce.id, ce.competition_id, ce.age_division, ce.weight_class, ce.belt_level, 
                      ce.registration_status, ce.payment_status, u.first_name, u.last_name
               FROM competition_entries ce
               LEFT JOIN users u ON ce.user_id = u.id
               WHERE ce.competition_id = ?
               ORDER BY ce.id
               LIMIT 10";
$sample_stmt = mysqli_prepare($link, $sample_sql);
mysqli_stmt_bind_param($sample_stmt, "i", $competition_id);
mysqli_stmt_execute($sample_stmt);
$sample_result = mysqli_stmt_get_result($sample_stmt);

if (mysqli_num_rows($sample_result) > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>ID</th><th>Name</th><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Status</th><th>Payment</th></tr>";
    while ($row = mysqli_fetch_assoc($sample_result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
        echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
        echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
        echo "<td>" . htmlspecialchars($row['registration_status']) . "</td>";
        echo "<td>" . htmlspecialchars($row['payment_status']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'><strong>No entries found for competition ID $competition_id!</strong></p>";
}
mysqli_stmt_close($sample_stmt);

// Check if there are entries for other competitions
echo "<h3>Entries in Other Competitions:</h3>";
$other_sql = "SELECT c.id, c.name, COUNT(ce.id) as count
              FROM competitions c
              LEFT JOIN competition_entries ce ON c.id = ce.competition_id
              GROUP BY c.id, c.name
              HAVING count > 0
              ORDER BY count DESC";
$other_result = mysqli_query($link, $other_sql);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Competition ID</th><th>Name</th><th>Entry Count</th></tr>";
while ($row = mysqli_fetch_assoc($other_result)) {
    $highlight = ($row['id'] == $competition_id) ? "style='background-color: yellow;'" : "";
    echo "<tr $highlight>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check for any entries that might be in the wrong competition
echo "<h3>All Competition Entries (to check for data issues):</h3>";
$all_sql = "SELECT ce.competition_id, c.name as competition_name, COUNT(*) as count
            FROM competition_entries ce
            LEFT JOIN competitions c ON ce.competition_id = c.id
            GROUP BY ce.competition_id, c.name
            ORDER BY count DESC";
$all_result = mysqli_query($link, $all_sql);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Competition ID</th><th>Competition Name</th><th>Entry Count</th></tr>";
while ($row = mysqli_fetch_assoc($all_result)) {
    $highlight = ($row['competition_id'] == $competition_id) ? "style='background-color: yellow;'" : "";
    echo "<tr $highlight>";
    echo "<td>" . htmlspecialchars($row['competition_id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['competition_name'] ?? 'Unknown') . "</td>";
    echo "<td>" . htmlspecialchars($row['count']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";

mysqli_close($link);
?>
