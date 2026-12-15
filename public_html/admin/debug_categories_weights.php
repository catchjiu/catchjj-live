<?php
// Debug script to check what's happening with the weight class fix
require_once '../db_config.php';

echo "<h2>Debug: Competition Categories Weight Classes</h2>";

$competition_id = 3;

echo "<h3>Step 1: Database Connection Test</h3>";
if ($link) {
    echo "✅ Database connected successfully<br>";
} else {
    echo "❌ Database connection failed: " . mysqli_connect_error() . "<br>";
    exit;
}

echo "<h3>Step 2: Check if competition_categories table exists</h3>";
$table_check = "SHOW TABLES LIKE 'competition_categories'";
$result = mysqli_query($link, $table_check);
if (mysqli_num_rows($result) > 0) {
    echo "✅ competition_categories table exists<br>";
} else {
    echo "❌ competition_categories table does not exist<br>";
    exit;
}

echo "<h3>Step 3: Check table structure</h3>";
$structure_sql = "DESCRIBE competition_categories";
$result = mysqli_query($link, $structure_sql);
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = mysqli_fetch_assoc($result)) {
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

echo "<h3>Step 4: Check if competition exists</h3>";
$comp_check = "SELECT id, name FROM competitions WHERE id = ?";
$stmt = mysqli_prepare($link, $comp_check);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($row = mysqli_fetch_assoc($result)) {
    echo "✅ Competition found: " . $row['name'] . " (ID: " . $row['id'] . ")<br>";
} else {
    echo "❌ Competition with ID $competition_id not found<br>";
    exit;
}

echo "<h3>Step 5: Count categories for this competition</h3>";
$count_sql = "SELECT COUNT(*) as total FROM competition_categories WHERE competition_id = ?";
$stmt = mysqli_prepare($link, $count_sql);
mysqli_stmt_bind_param($stmt, "i", $competition_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
echo "Total categories: " . $row['total'] . "<br>";

if ($row['total'] > 0) {
    echo "<h3>Step 6: Sample categories</h3>";
    $sample_sql = "SELECT id, age_division, weight_class, belt_level, gender 
                   FROM competition_categories 
                   WHERE competition_id = ? 
                   LIMIT 10";
    $stmt = mysqli_prepare($link, $sample_sql);
    mysqli_stmt_bind_param($stmt, "i", $competition_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Age Division</th><th>Weight Class</th><th>Belt Level</th><th>Gender</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['age_division'] . "</td>";
        echo "<td>" . $row['weight_class'] . "</td>";
        echo "<td>" . $row['belt_level'] . "</td>";
        echo "<td>" . $row['gender'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No categories found for competition ID $competition_id<br>";
}

echo "<h3>Step 7: Check for errors</h3>";
if (mysqli_error($link)) {
    echo "❌ MySQL Error: " . mysqli_error($link) . "<br>";
} else {
    echo "✅ No MySQL errors<br>";
}

echo "<h3>Step 8: PHP Error Check</h3>";
if (error_get_last()) {
    echo "❌ PHP Error: " . print_r(error_get_last(), true) . "<br>";
} else {
    echo "✅ No PHP errors<br>";
}

echo "<p><a href='fix_competition_categories_weights.php?competition_id=$competition_id'>Try the fix script again</a></p>";
?>
