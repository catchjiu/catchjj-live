<?php
// Fix Remaining Weight Class Format Issues
// This script handles the edge cases that couldn't be automatically fixed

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

echo "<h2>Fixing Remaining Weight Class Format Issues for Competition ID: $competition_id</h2>";

// Show the problematic entries
echo "<h3>Problematic Weight Class Formats:</h3>";
$problem_sql = "SELECT id, weight_class, age_division, belt_level, 
                       u.first_name, u.last_name
                FROM competition_entries ce
                LEFT JOIN users u ON ce.user_id = u.id
                WHERE ce.competition_id = ? 
                AND (weight_class LIKE '%（%' OR weight_class LIKE '%KG%' OR weight_class LIKE '%+%')
                ORDER BY weight_class";
$problem_stmt = mysqli_prepare($link, $problem_sql);
mysqli_stmt_bind_param($problem_stmt, "i", $competition_id);
mysqli_stmt_execute($problem_stmt);
$problem_result = mysqli_stmt_get_result($problem_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>ID</th><th>Name</th><th>Age Division</th><th>Belt Level</th><th>Current Weight Class</th><th>Suggested Fix</th></tr>";

$fixes_needed = [];
while ($row = mysqli_fetch_assoc($problem_result)) {
    $current = $row['weight_class'];
    $suggested = '';
    
    // Handle Chinese parentheses and uppercase KG
    if (strpos($current, '（') !== false || strpos($current, 'KG') !== false) {
        $suggested = str_replace(['（', '）', 'KG'], [' (~', 'kg)', 'kg'], $current);
    }
    // Handle ULTRA HEAVY entries
    elseif (strpos($current, 'ULTRA HEAVY') !== false) {
        if (strpos($current, '+100.2kg') !== false) {
            $suggested = 'ULTRA HEAVY (+100.2kg)';
        } elseif (strpos($current, '+59.0kg') !== false) {
            $suggested = 'ULTRA HEAVY (+59.0kg)';
        }
    }
    
    if ($suggested && $suggested !== $current) {
        $fixes_needed[] = [
            'id' => $row['id'],
            'current' => $current,
            'suggested' => $suggested,
            'name' => $row['first_name'] . ' ' . $row['last_name']
        ];
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
    echo "<td>" . htmlspecialchars($current) . "</td>";
    echo "<td>" . htmlspecialchars($suggested ?: 'No fix available') . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($problem_stmt);

if (!empty($fixes_needed)) {
    echo "<h3>Applying Fixes:</h3>";
    echo "<ul>";
    
    $updated_count = 0;
    foreach ($fixes_needed as $fix) {
        // Update the competition_entries table
        $update_sql = "UPDATE competition_entries 
                       SET weight_class = ? 
                       WHERE id = ?";
        $update_stmt = mysqli_prepare($link, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $fix['suggested'], $fix['id']);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo "<li style='color: green;'>✓ Updated {$fix['name']}: '{$fix['current']}' → '{$fix['suggested']}'</li>";
            $updated_count++;
        } else {
            echo "<li style='color: red;'>✗ Error updating {$fix['name']}: " . mysqli_error($link) . "</li>";
        }
        mysqli_stmt_close($update_stmt);
    }
    echo "</ul>";
    
    echo "<h3>Summary:</h3>";
    echo "<p><strong>Total entries fixed:</strong> $updated_count</p>";
    
    if ($updated_count > 0) {
        echo "<p style='color: green;'><strong>✓ All problematic weight class formats have been fixed!</strong></p>";
    }
} else {
    echo "<h3>Good News!</h3>";
    echo "<p style='color: green;'>No problematic weight class formats found that need fixing.</p>";
}

// Show final verification
echo "<h3>Final Verification - All Weight Class Formats:</h3>";
$final_sql = "SELECT weight_class, COUNT(*) as count 
              FROM competition_entries 
              WHERE competition_id = ?
              GROUP BY weight_class 
              ORDER BY count DESC";
$final_stmt = mysqli_prepare($link, $final_sql);
mysqli_stmt_bind_param($final_stmt, "i", $competition_id);
mysqli_stmt_execute($final_stmt);
$final_result = mysqli_stmt_get_result($final_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Weight Class Format</th><th>Count</th><th>Status</th></tr>";
while ($row = mysqli_fetch_assoc($final_result)) {
    $format = $row['weight_class'];
    $count = $row['count'];
    
    // Check if format is clean
    $is_clean = !preg_match('/[（）]/', $format) && !preg_match('/KG/i', $format);
    $status = $is_clean ? "✓ Clean" : "⚠ Needs attention";
    $color = $is_clean ? "green" : "orange";
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($format) . "</td>";
    echo "<td>" . htmlspecialchars($count) . "</td>";
    echo "<td style='color: $color;'>$status</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($final_stmt);

// Check if Ling Kai is now in the right division
echo "<h3>Checking FEATHER Division:</h3>";
$feather_sql = "SELECT ce.id, u.first_name, u.last_name, ce.weight_class, ce.age_division, ce.belt_level
                FROM competition_entries ce
                LEFT JOIN users u ON ce.user_id = u.id
                WHERE ce.competition_id = ? 
                AND ce.weight_class LIKE 'FEATHER%'
                AND ce.age_division = 'KID 3'
                AND ce.belt_level = 'Grey'
                ORDER BY u.last_name, u.first_name";
$feather_stmt = mysqli_prepare($link, $feather_sql);
mysqli_stmt_bind_param($feather_stmt, "i", $competition_id);
mysqli_stmt_execute($feather_stmt);
$feather_result = mysqli_stmt_get_result($feather_stmt);

echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Name</th><th>Weight Class</th><th>Age Division</th><th>Belt Level</th></tr>";
while ($row = mysqli_fetch_assoc($feather_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
    echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
    echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
    echo "</tr>";
}
echo "</table>";
mysqli_stmt_close($feather_stmt);

echo "<p><a href='view_competition_entries.php?id=$competition_id'>Return to Competition Entries</a></p>";

mysqli_close($link);
?>
