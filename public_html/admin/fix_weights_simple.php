<?php
// Simple weight class fix - step by step
require_once '../db_config.php';

echo "<h2>Simple Weight Class Fix</h2>";

$competition_id = 3;

echo "<h3>Step 1: Check database connection</h3>";
if (!$link) {
    echo "❌ Database connection failed: " . mysqli_connect_error();
    exit;
}
echo "✅ Database connected";

echo "<h3>Step 2: Check competition exists</h3>";
$sql = "SELECT name FROM competitions WHERE id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($result)) {
    echo "✅ Competition: " . $row['name'];
} else {
    echo "❌ Competition not found";
    exit;
}

echo "<h3>Step 3: Count current categories</h3>";
$sql = "SELECT COUNT(*) as count FROM competition_categories WHERE competition_id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
echo "Total categories: " . $row['count'];

if ($row['count'] == 0) {
    echo "<br>❌ No categories found - this might be the problem!";
    echo "<br><a href='create_grey_belt_divisions.php?competition_id=$competition_id'>Create categories first</a>";
    exit;
}

echo "<h3>Step 4: Show sample categories</h3>";
$sql = "SELECT age_division, weight_class, belt_level, gender 
        FROM competition_categories 
        WHERE competition_id = ? 
        ORDER BY age_division, weight_class 
        LIMIT 5";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
    echo "<tr>";
    echo "<td>" . $row['age_division'] . "</td>";
    echo "<td>" . $row['weight_class'] . "</td>";
    echo "<td>" . $row['belt_level'] . "</td>";
    echo "<td>" . $row['gender'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Step 5: Check for KID divisions</h3>";
$sql = "SELECT DISTINCT age_division FROM competition_categories WHERE competition_id = ? AND age_division LIKE 'KID%'";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$kid_divisions = [];
while ($row = mysqli_fetch_assoc($result)) {
    $kid_divisions[] = $row['age_division'];
}

if (empty($kid_divisions)) {
    echo "❌ No KID divisions found!";
} else {
    echo "✅ Found KID divisions: " . implode(", ", $kid_divisions);
}

echo "<h3>Next Steps:</h3>";
echo "<p>If you see categories above, the issue might be in the original script's logic.</p>";
echo "<p>If no categories are shown, we need to create them first.</p>";
echo "<p><a href='view_competition_entries.php?competition_id=$competition_id'>Back to Competition Entries</a></p>";
?>
