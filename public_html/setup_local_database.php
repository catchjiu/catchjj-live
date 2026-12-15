<?php
/*
 * Local Database Setup Script
 * This script will help you set up your local database for testing
 */

echo "<h2>Local Database Setup</h2>";

// Include the database configuration
require_once 'db_config.php';

if (!isset($link) || !$link) {
    echo "<p style='color: red;'>❌ Database connection failed. Please check your MAMP setup first.</p>";
    exit;
}

echo "<p style='color: green;'>✅ Connected to database: " . DB_NAME . "</p>";

// Check if we're in local environment
if (!isLocalEnvironment()) {
    echo "<p style='color: orange;'>⚠️ This script is designed for local development only.</p>";
    exit;
}

// Essential table creation queries for the complete system
$tables = [
    'users' => "
        CREATE TABLE IF NOT EXISTS `users` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `first_name` varchar(255) NOT NULL,
            `last_name` varchar(255) NOT NULL,
            `email` varchar(255) NOT NULL UNIQUE,
            `password_hash` varchar(255) NOT NULL,
            `role` varchar(50) DEFAULT 'member',
            `member_type` varchar(50) DEFAULT 'Adult',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'academies' => "
        CREATE TABLE IF NOT EXISTS `academies` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `location` varchar(255),
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'members' => "
        CREATE TABLE IF NOT EXISTS `members` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11),
            `name` varchar(255) NOT NULL,
            `email` varchar(255) NOT NULL,
            `phone` varchar(50),
            `belt_level` varchar(50),
            `academy_id` int(11),
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`academy_id`) REFERENCES `academies`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'classes' => "
        CREATE TABLE IF NOT EXISTS `classes` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `academy_id` int(11),
            `day_of_week` varchar(20),
            `start_time` time,
            `end_time` time,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`academy_id`) REFERENCES `academies`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'active_memberships' => "
        CREATE TABLE IF NOT EXISTS `active_memberships` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `status` varchar(50) DEFAULT 'active',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'bookings' => "
        CREATE TABLE IF NOT EXISTS `bookings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `class_id` int(11),
            `booking_date` date NOT NULL,
            `status` varchar(50) DEFAULT 'booked',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'payment_history' => "
        CREATE TABLE IF NOT EXISTS `payment_history` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `payment_amount` decimal(10,2) NOT NULL,
            `payment_date` date NOT NULL,
            `payment_status` varchar(50) DEFAULT 'completed',
            `payment_method` varchar(50),
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'competitions' => "
        CREATE TABLE IF NOT EXISTS `competitions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `date` date NOT NULL,
            `status` varchar(50) DEFAULT 'active',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'competition_entries' => "
        CREATE TABLE IF NOT EXISTS `competition_entries` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `competition_id` int(11) NOT NULL,
            `user_id` int(11) NOT NULL,
            `division` varchar(100),
            `weight_class` varchar(100),
            `status` varchar(50) DEFAULT 'registered',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`competition_id`) REFERENCES `competitions`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'membership_plans' => "
        CREATE TABLE IF NOT EXISTS `membership_plans` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `plan_name` varchar(255) NOT NULL,
            `category` varchar(100),
            `price` decimal(10,2) NOT NULL,
            `duration_days` int(11) NOT NULL,
            `class_pass` int(11) DEFAULT 0,
            `description` text,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'active_memberships' => "
        CREATE TABLE IF NOT EXISTS `active_memberships` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` int(11) NOT NULL,
            `membership_type` varchar(255) NOT NULL,
            `start_date` date NOT NULL,
            `end_date` date NOT NULL,
            `payment_status` varchar(50) DEFAULT 'pending',
            `payment_amount` decimal(10,2),
            `last_payment_date` date,
            `payment_due_date` date,
            `class_credits` int(11) DEFAULT 0,
            `is_frozen` tinyint(1) DEFAULT 0,
            `freeze_start_date` date,
            `freeze_end_date` date,
            `freeze_reason` text,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    "
];

// Create tables
$success_count = 0;
$total_tables = count($tables);

foreach ($tables as $table_name => $query) {
    if (mysqli_query($link, $query)) {
        echo "<p style='color: green;'>✅ Table '$table_name' created/verified successfully</p>";
        $success_count++;
    } else {
        echo "<p style='color: red;'>❌ Failed to create table '$table_name': " . mysqli_error($link) . "</p>";
    }
}

// Insert sample data for testing
echo "<hr><h3>Creating Sample Data for Testing</h3>";

// Create a sample academy
$academy_query = "INSERT IGNORE INTO academies (id, name, location) VALUES (1, 'Catch Jiu-Jitsu Academy', 'Kaohsiung, Taiwan')";
if (mysqli_query($link, $academy_query)) {
    echo "<p style='color: green;'>✅ Sample academy created</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Academy already exists or error: " . mysqli_error($link) . "</p>";
}

// Create a test user (password: test123)
$test_password = password_hash('test123', PASSWORD_DEFAULT);
$user_query = "INSERT IGNORE INTO users (id, first_name, last_name, email, password_hash, role, member_type) 
                VALUES (1, 'Test', 'User', 'test@example.com', '$test_password', 'admin', 'Adult')";
if (mysqli_query($link, $user_query)) {
    echo "<p style='color: green;'>✅ Test user created (email: test@example.com, password: test123)</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Test user already exists or error: " . mysqli_error($link) . "</p>";
}

// Create sample membership for the test user
$membership_query = "INSERT IGNORE INTO active_memberships (user_id, start_date, end_date, status) 
                     VALUES (1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active')";
if (mysqli_query($link, $membership_query)) {
    echo "<p style='color: green;'>✅ Sample membership created for test user</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Membership already exists or error: " . mysqli_error($link) . "</p>";
}

// Create sample class
$class_query = "INSERT IGNORE INTO classes (id, name, academy_id, day_of_week, start_time, end_time) 
                VALUES (1, 'BJJ Fundamentals', 1, 'Monday', '18:00:00', '19:30:00')";
if (mysqli_query($link, $class_query)) {
    echo "<p style='color: green;'>✅ Sample class created</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Class already exists or error: " . mysqli_error($link) . "</p>";
}

// Create sample competition
$competition_query = "INSERT IGNORE INTO competitions (id, name, date, status) 
                      VALUES (1, 'Local Tournament', DATE_ADD(CURDATE(), INTERVAL 2 MONTH), 'active')";
if (mysqli_query($link, $competition_query)) {
    echo "<p style='color: green;'>✅ Sample competition created</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Competition already exists or error: " . mysqli_error($link) . "</p>";
}

// Create sample membership plans
$plans_data = [
    ['Basic Monthly', 'Monthly', 99.99, 30, 0, 'Basic monthly membership'],
    ['Premium Monthly', 'Monthly', 149.99, 30, 0, 'Premium monthly membership with extra benefits'],
    ['Basic Yearly', 'Yearly', 999.99, 365, 0, 'Basic yearly membership'],
    ['Premium Yearly', 'Yearly', 1499.99, 365, 0, 'Premium yearly membership with extra benefits'],
    ['Class Pass 10', 'Class Pass', 199.99, 0, 10, '10 class pass package'],
    ['Class Pass 20', 'Class Pass', 349.99, 0, 20, '20 class pass package']
];

foreach ($plans_data as $plan) {
    $plan_query = "INSERT IGNORE INTO membership_plans (plan_name, category, price, duration_days, class_pass, description) 
                   VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($link, $plan_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssdss", $plan[0], $plan[1], $plan[2], $plan[3], $plan[4], $plan[5]);
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✅ Sample plan created: " . $plan[0] . "</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Plan creation failed: " . mysqli_error($link) . "</p>";
        }
        mysqli_stmt_close($stmt);
    }
}

// Create sample membership for the test user
$membership_query = "INSERT IGNORE INTO active_memberships (user_id, membership_type, start_date, end_date, payment_status, payment_amount, class_credits) 
                     VALUES (1, 'Premium Monthly', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH), 'completed', 149.99, 0)";
if (mysqli_query($link, $membership_query)) {
    echo "<p style='color: green;'>✅ Sample membership created for test user</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Membership already exists or error: " . mysqli_error($link) . "</p>";
}

echo "<hr>";
echo "<h3>Setup Summary</h3>";
echo "<p>Successfully created/verified: $success_count out of $total_tables tables</p>";

if ($success_count === $total_tables) {
    echo "<p style='color: green;'>🎉 Local database setup completed successfully!</p>";
    echo "<p>You can now test your website locally, including the admin dashboard.</p>";
    echo "<p><strong>Test Login Credentials:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Email:</strong> test@example.com</li>";
    echo "<li><strong>Password:</strong> test123</li>";
    echo "<li><strong>Role:</strong> admin</li>";
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ Some tables failed to create. Check the errors above.</p>";
}

// Show current database info
echo "<hr>";
echo "<h3>Current Database Information</h3>";
echo "<p><strong>Database Name:</strong> " . DB_NAME . "</p>";
echo "<p><strong>Server:</strong> " . DB_SERVER . "</p>";
echo "<p><strong>Username:</strong> " . DB_USERNAME . "</p>";

// List all tables in the database
$result = mysqli_query($link, "SHOW TABLES");
if ($result) {
    echo "<p><strong>Tables in database:</strong></p>";
    echo "<ul>";
    while ($row = mysqli_fetch_array($result)) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
}

mysqli_close($link);

echo "<hr>";
echo "<p><a href='test_local_database.php'>← Back to Database Test</a></p>";
echo "<p><a href='login.html'>← Test Login Page</a></p>";
echo "<p><a href='admin/admin_dashboard.php'>← Test Admin Dashboard</a></p>";
echo "<p><a href='index.php'>← Go to Main Site</a></p>";
?>
