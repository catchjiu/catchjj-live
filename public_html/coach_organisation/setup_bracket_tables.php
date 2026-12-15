<?php
// Setup script to create the required tables for bracket generation
require_once '../db_config.php';

echo "<h2>Setting up Bracket Generation Tables</h2>";

if (!isset($link) || !$link) {
    die("❌ Database connection failed");
}

echo "✅ Database connection successful<br><br>";

// Read and execute the SQL setup file
$sql_file = __DIR__ . '/setup_competition_planner_database.sql';

if (!file_exists($sql_file)) {
    die("❌ SQL setup file not found: $sql_file");
}

$sql_content = file_get_contents($sql_file);

// Split the SQL content into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql_content)));

$success_count = 0;
$error_count = 0;

foreach ($statements as $statement) {
    if (empty($statement) || strpos($statement, '--') === 0) {
        continue; // Skip empty statements and comments
    }
    
    echo "Executing: " . substr($statement, 0, 50) . "...<br>";
    
    if (mysqli_query($link, $statement)) {
        echo "✅ Success<br>";
        $success_count++;
    } else {
        echo "❌ Error: " . mysqli_error($link) . "<br>";
        $error_count++;
    }
}

echo "<br><h3>Summary</h3>";
echo "✅ Successful statements: $success_count<br>";
echo "❌ Failed statements: $error_count<br>";

if ($error_count == 0) {
    echo "<br><p style='color: green; font-weight: bold;'>🎉 All tables created successfully!</p>";
    echo "<p><a href='generate_brackets.php'>Try generate_brackets.php now</a></p>";
} else {
    echo "<br><p style='color: red; font-weight: bold;'>⚠️ Some errors occurred. Check the output above.</p>";
}

echo "<br><p><a href='debug_generate_brackets.php'>Run diagnostic check</a></p>";
?>
