<?php
require_once 'coach_auth.php';

echo "<h2>Test Updated Dashboard Functions</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✓ Database connection successful</p>";

$academy_id = 2;

echo "<h3>Step 1: Test the updated getAcademyAthletesFromCompetitions function</h3>";

// Test the updated function that should now include all competition data
$academy_athletes = getAcademyAthletesFromCompetitions(2); // Using coach ID 2 for testing

if ($academy_athletes) {
    echo "<p style='color: green;'>🎉 Function returned " . count($academy_athletes) . " athletes!</p>";
    
    foreach ($academy_athletes as $index => $athlete) {
        echo "<h4>Athlete " . ($index + 1) . ":</h4>";
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $athlete['id'] . "</li>";
        echo "<li><strong>Name:</strong> " . $athlete['first_name'] . " " . $athlete['last_name'] . "</li>";
        echo "<li><strong>Email:</strong> " . $athlete['email'] . "</li>";
        echo "<li><strong>Role:</strong> " . $athlete['role'] . "</li>";
        echo "<li><strong>Account Status:</strong> " . $athlete['account_status'] . "</li>";
        echo "<li><strong>Birth Year:</strong> " . ($athlete['birth_year'] ?? 'N/A') . "</li>";
        echo "<li><strong>Weight:</strong> " . ($athlete['weight'] ?? 'N/A') . " kg</li>";
        echo "<li><strong>Belt Level:</strong> " . ($athlete['belt_level'] ?? 'N/A') . "</li>";
        echo "<li><strong>Age Division:</strong> " . ($athlete['age_division'] ?? 'N/A') . "</li>";
        echo "<li><strong>Weight Class:</strong> " . ($athlete['weight_class'] ?? 'N/A') . "</li>";
        echo "<li><strong>Registration Status:</strong> " . ($athlete['registration_status'] ?? 'N/A') . "</li>";
        echo "<li><strong>Payment Status:</strong> " . ($athlete['payment_status'] ?? 'N/A') . "</li>";
        echo "<li><strong>Payment Date:</strong> " . ($athlete['payment_date'] ?? 'N/A') . "</li>";
        echo "<li><strong>Registration Date:</strong> " . ($athlete['registration_date'] ?? 'N/A') . "</li>";
        echo "<li><strong>Competition Count:</strong> " . $athlete['competition_count'] . "</li>";
        echo "<li><strong>Competitions:</strong> " . ($athlete['competitions'] ?? 'N/A') . "</li>";
        echo "</ul>";
        echo "<hr>";
    }
} else {
    echo "<p style='color: red;'>✗ Function returned no athletes</p>";
}

echo "<h3>Step 2: Test the updated getCoachAthletes function</h3>";

$assigned_athletes = getCoachAthletes(2); // Using coach ID 2 for testing

if ($assigned_athletes) {
    echo "<p style='color: green;'>🎉 getCoachAthletes returned " . count($assigned_athletes) . " athletes!</p>";
    
    foreach ($assigned_athletes as $index => $athlete) {
        echo "<h4>Assigned Athlete " . ($index + 1) . ":</h4>";
        echo "<ul>";
        echo "<li><strong>ID:</strong> " . $athlete['id'] . "</li>";
        echo "<li><strong>Name:</strong> " . $athlete['first_name'] . " " . $athlete['last_name'] . "</li>";
        echo "<li><strong>Email:</strong> " . $athlete['email'] . "</li>";
        echo "<li><strong>Role:</strong> " . $athlete['role'] . "</li>";
        echo "<li><strong>Account Status:</strong> " . $athlete['account_status'] . "</li>";
        echo "<li><strong>Assigned Date:</strong> " . ($athlete['assigned_date'] ?? 'N/A') . "</li>";
        echo "<li><strong>Assignment Status:</strong> " . ($athlete['assignment_status'] ?? 'N/A') . "</li>";
        echo "<li><strong>Notes:</strong> " . ($athlete['notes'] ?? 'N/A') . "</li>";
        echo "</ul>";
        echo "<hr>";
    }
} else {
    echo "<p style='color: orange;'>⚠ No assigned athletes found (this is normal if no athletes are assigned to this coach)</p>";
}

echo "<hr>";
echo "<p><strong>Test complete!</strong></p>";

if (count($academy_athletes) > 0) {
    echo "<p style='color: green; font-weight: bold;'>🎉 Your updated dashboard should now show all competition details!</p>";
    echo "<p><a href='coach_dashboard.php'>Test Updated Coach Dashboard</a></p>";
} else {
    echo "<p style='color: orange;'>⚠ No academy athletes found. Check the function logic.</p>";
}

mysqli_close($link);
?>
