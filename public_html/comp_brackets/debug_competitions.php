<?php
require_once '../db_config.php';

// Query to get all confirmed competitors with their details
$sql = "
    SELECT 
        ce.id as entry_id,
        CONCAT(u.first_name, ' ', u.last_name) as competitor_name,
        a.name as academy_name,
        ce.belt_level,
        ce.age_division,
        ce.weight_class,
        ce.payment_status,
        c.name as competition_name,
        ce.weight
    FROM competition_entries ce
    JOIN users u ON ce.user_id = u.id
    LEFT JOIN academies a ON u.academy_id = a.id
    JOIN competitions c ON ce.competition_id = c.id
    WHERE ce.registration_status = 'confirmed'
    ORDER BY c.name, ce.age_division, ce.weight_class, ce.belt_level, competitor_name
";

$result = mysqli_query($link, $sql);

if (!$result) {
    die("Error: " . mysqli_error($link));
}

$competitors = mysqli_fetch_all($result, MYSQLI_ASSOC);
$total_competitors = count($competitors);

// Group competitors by competition
$competitions = [];
foreach ($competitors as $competitor) {
    $comp_name = $competitor['competition_name'];
    if (!isset($competitions[$comp_name])) {
        $competitions[$comp_name] = [];
    }
    $competitions[$comp_name][] = $competitor;
}

echo "<h2>Debug: Competitions Data Structure</h2>";
echo "<p>Total competitors: " . $total_competitors . "</p>";
echo "<p>Number of competitions: " . count($competitions) . "</p>";

echo "<h3>Raw Competitions Array:</h3>";
echo "<pre>";
print_r($competitions);
echo "</pre>";

echo "<h3>JSON Encoded:</h3>";
echo "<pre>";
echo json_encode($competitions, JSON_PRETTY_PRINT);
echo "</pre>";

echo "<h3>JavaScript Test:</h3>";
echo "<script>";
echo "const competitions = " . json_encode($competitions) . ";";
echo "console.log('Competitions in JS:', competitions);";
echo "console.log('Keys:', Object.keys(competitions));";
echo "</script>";

mysqli_close($link);
?>

