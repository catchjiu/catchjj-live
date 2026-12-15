<?php
require_once '../db_config.php';

echo "<h2>Basic Database Setup</h2>";

if (!$link) {
    echo "<p style='color: red;'>Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>Database connected successfully</p>";

// Check if tables exist and create them if needed
$tables_to_create = [
    'comp_coaches' => "
        CREATE TABLE IF NOT EXISTS comp_coaches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            full_name VARCHAR(100) NOT NULL,
            academy_id INT,
            phone VARCHAR(20),
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'academies' => "
        CREATE TABLE IF NOT EXISTS academies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            location VARCHAR(255),
            logo_url VARCHAR(255),
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'users' => "
        CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            birth_year INT,
            weight DECIMAL(5,2),
            belt_level VARCHAR(20),
            role ENUM('member', 'competitor', 'admin') DEFAULT 'member',
            academy_id INT,
            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'competitions' => "
        CREATE TABLE IF NOT EXISTS competitions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            date DATE NOT NULL,
            location VARCHAR(255),
            description TEXT,
            registration_deadline DATE,
            max_participants INT,
            status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ",
    
    'competition_entries' => "
        CREATE TABLE IF NOT EXISTS competition_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            competition_id INT NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            academy_id INT,
            birth_year INT,
            weight DECIMAL(5,2),
            belt_level VARCHAR(20),
            age_division VARCHAR(20),
            weight_class VARCHAR(20),
            registration_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    "
];

$created_tables = [];
$errors = [];

foreach ($tables_to_create as $table_name => $sql) {
    echo "<h3>Creating table: $table_name</h3>";
    
    try {
        if (mysqli_query($link, $sql)) {
            echo "<p style='color: green;'>✓ Table '$table_name' created successfully</p>";
            $created_tables[] = $table_name;
        } else {
            echo "<p style='color: red;'>✗ Error creating table '$table_name': " . mysqli_error($link) . "</p>";
            $errors[] = "Failed to create $table_name: " . mysqli_error($link);
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Exception creating table '$table_name': " . $e->getMessage() . "</p>";
        $errors[] = "Exception creating $table_name: " . $e->getMessage();
    }
}

// Insert sample data if tables are empty
if (empty($errors)) {
    echo "<h3>Inserting Sample Data</h3>";
    
    // Check if academies table is empty
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM academies");
    $academy_count = mysqli_fetch_assoc($result)['count'];
    
    if ($academy_count == 0) {
        echo "<p>Inserting sample academy...</p>";
        $sql = "INSERT INTO academies (name, location) VALUES ('Sample BJJ Academy', 'Sample Location')";
        if (mysqli_query($link, $sql)) {
            $academy_id = mysqli_insert_id($link);
            echo "<p style='color: green;'>✓ Sample academy created with ID: $academy_id</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to create sample academy: " . mysqli_error($link) . "</p>";
        }
    } else {
        $academy_id = 1; // Use existing academy
        echo "<p>Using existing academy with ID: $academy_id</p>";
    }
    
    // Check if comp_coaches table is empty
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM comp_coaches");
    $coach_count = mysqli_fetch_assoc($result)['count'];
    
    if ($coach_count == 0) {
        echo "<p>Inserting sample coach...</p>";
        $password_hash = password_hash('coach123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO comp_coaches (username, password_hash, full_name, academy_id, email) 
                VALUES ('coach1', '$password_hash', 'Sample Coach', $academy_id, 'coach@example.com')";
        if (mysqli_query($link, $sql)) {
            $coach_id = mysqli_insert_id($link);
            echo "<p style='color: green;'>✓ Sample coach created with ID: $coach_id</p>";
            echo "<p><strong>Login credentials:</strong> Username: coach1, Password: coach123</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to create sample coach: " . mysqli_error($link) . "</p>";
        }
    } else {
        echo "<p>Coaches already exist in database</p>";
    }
    
    // Check if users table is empty
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM users");
    $user_count = mysqli_fetch_assoc($result)['count'];
    
    if ($user_count == 0) {
        echo "<p>Inserting sample users...</p>";
        $password_hash = password_hash('user123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, email, password_hash, first_name, last_name, birth_year, weight, belt_level, role, academy_id) 
                VALUES 
                ('athlete1', 'athlete1@example.com', '$password_hash', 'John', 'Doe', 2005, 65.5, 'Blue', 'competitor', $academy_id),
                ('athlete2', 'athlete2@example.com', '$password_hash', 'Jane', 'Smith', 2006, 58.2, 'White', 'competitor', $academy_id)";
        if (mysqli_query($link, $sql)) {
            echo "<p style='color: green;'>✓ Sample athletes created</p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to create sample athletes: " . mysqli_error($link) . "</p>";
        }
    } else {
        echo "<p>Users already exist in database</p>";
    }
}

// Show final status
echo "<hr>";
echo "<h3>Setup Summary</h3>";
if (empty($errors)) {
    echo "<p style='color: green;'>✓ Database setup completed successfully!</p>";
    echo "<p><strong>Created tables:</strong> " . implode(', ', $created_tables) . "</p>";
} else {
    echo "<p style='color: red;'>✗ Database setup completed with errors</p>";
    echo "<p><strong>Errors:</strong></p>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li style='color: red;'>$error</li>";
    }
    echo "</ul>";
}

echo "<p><a href='debug_academy_lookup.php'>Test Database Setup</a></p>";
echo "<p><a href='coach_dashboard.php'>Go to Coach Dashboard</a></p>";

mysqli_close($link);
?>
