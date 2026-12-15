<?php
// Simple test to check if the competitor list page works
require_once '../db_config.php';

echo "<h2>Testing Competitor List Database Connection</h2>";

// Test database connection
if ($link) {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Test the query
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
        LIMIT 5
    ";
    
    $result = mysqli_query($link, $sql);
    
    if ($result) {
        echo "<p style='color: green;'>✓ Query executed successfully</p>";
        
        $count = mysqli_num_rows($result);
        echo "<p>Found {$count} confirmed competitors (showing first 5)</p>";
        
        if ($count > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Name</th><th>Academy</th><th>Belt</th><th>Age Division</th><th>Weight Class</th><th>Weight (kg)</th><th>Payment</th></tr>";
            
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['competitor_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['academy_name'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($row['belt_level']) . "</td>";
                echo "<td>" . htmlspecialchars($row['age_division']) . "</td>";
                echo "<td>" . htmlspecialchars($row['weight_class']) . "</td>";
                echo "<td>" . htmlspecialchars($row['weight']) . "</td>";
                echo "<td>" . htmlspecialchars($row['payment_status']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>No confirmed competitors found in database</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Query failed: " . mysqli_error($link) . "</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
}

echo "<p><a href='competitor_list.php'>View Full Competitor List</a></p>";
?>
