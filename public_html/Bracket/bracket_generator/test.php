<?php
/**
 * Test page for Bracket Generator
 * Simple test to verify database connection and basic functionality
 */

// Database connection - try multiple paths
$db_paths = [
    '../db_config.php',      // One level up
    '../../db_config.php',   // Two levels up
    '../../../db_config.php' // Three levels up
];

$db_loaded = false;
foreach ($db_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    die("Database config file not found. Tried paths: " . implode(', ', $db_paths));
}

echo "<h1>Bracket Generator Test</h1>";
echo "<h2>Database Connection</h2>";

if (isset($link) && $link) {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test competitions table
    $query = "SELECT COUNT(*) as count FROM competitions";
    $result = mysqli_query($link, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>📊 Competitions in database: " . $row['count'] . "</p>";
    }
    
    // Test competition_entries table
    $query = "SELECT COUNT(*) as count FROM competition_entries";
    $result = mysqli_query($link, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>👥 Competition entries in database: " . $row['count'] . "</p>";
    }
    
    // Test users table
    $query = "SELECT COUNT(*) as count FROM users";
    $result = mysqli_query($link, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>👤 Users in database: " . $row['count'] . "</p>";
    }
    
    // Test competition_match_schedule table
    $query = "SELECT COUNT(*) as count FROM competition_match_schedule";
    $result = mysqli_query($link, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>🥊 Matches in database: " . $row['count'] . "</p>";
    }
    
    // Test competition_results table
    $query = "SELECT COUNT(*) as count FROM competition_results";
    $result = mysqli_query($link, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "<p>🏆 Results in database: " . $row['count'] . "</p>";
    }
    
    echo "<h2>Sample Data</h2>";
    
    // Show sample competitions
    $query = "SELECT id, name, date, location FROM competitions ORDER BY date DESC LIMIT 5";
    $result = mysqli_query($link, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>Recent Competitions:</h3>";
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<li>" . htmlspecialchars($row['name']) . " - " . $row['date'] . " (" . htmlspecialchars($row['location']) . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No competitions found.</p>";
    }
    
    // Show sample competition entries
    $query = "
        SELECT ce.id, ce.age_division, ce.weight_class, ce.gender, u.first_name, u.last_name
        FROM competition_entries ce
        LEFT JOIN users u ON ce.user_id = u.id
        WHERE ce.registration_status = 'confirmed'
        LIMIT 10
    ";
    $result = mysqli_query($link, $query);
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<h3>Sample Competitors:</h3>";
        echo "<ul>";
        while ($row = mysqli_fetch_assoc($result)) {
            $name = trim($row['first_name'] . ' ' . $row['last_name']);
            echo "<li>" . htmlspecialchars($name) . " - " . $row['age_division'] . " " . $row['weight_class'] . " " . $row['gender'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No confirmed competitors found.</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
}

echo "<h2>Next Steps</h2>";
echo "<p><a href='index.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Bracket Generator</a></p>";
echo "<p><a href='../index.php' style='background: #4caf50; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Bracket Viewer</a></p>";
?>
