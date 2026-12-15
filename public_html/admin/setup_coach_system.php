<?php
require_once '../db_config.php';

echo "<h2>Setting up Competition Coach System</h2>";

try {
    // 1. Create comp_coaches table
    echo "<h3>1. Creating comp_coaches table...</h3>";
    $sql = "CREATE TABLE IF NOT EXISTS comp_coaches (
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
        last_login TIMESTAMP NULL,
        created_by INT UNSIGNED COMMENT 'Admin who created this coach account'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($link->query($sql)) {
        echo "<p style='color: green;'>✓ comp_coaches table created/verified</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating comp_coaches table: " . $link->error . "</p>";
    }
    
    // 2. Create comp_coach_athletes table
    echo "<h3>2. Creating comp_coach_athletes table...</h3>";
    $sql = "CREATE TABLE IF NOT EXISTS comp_coach_athletes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        coach_id INT NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('active', 'inactive') DEFAULT 'active',
        notes TEXT,
        UNIQUE KEY unique_coach_athlete (coach_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($link->query($sql)) {
        echo "<p style='color: green;'>✓ comp_coach_athletes table created/verified</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating comp_coach_athletes table: " . $link->error . "</p>";
    }
    
    // 3. Create comp_coach_permissions table
    echo "<h3>3. Creating comp_coach_permissions table...</h3>";
    $sql = "CREATE TABLE IF NOT EXISTS comp_coach_permissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        coach_id INT NOT NULL,
        permission_type ENUM('view_athletes', 'edit_athletes', 'register_athletes', 'view_competitions', 'edit_divisions') NOT NULL,
        granted BOOLEAN DEFAULT TRUE,
        granted_by INT UNSIGNED COMMENT 'Admin who granted this permission',
        granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_coach_permission (coach_id, permission_type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($link->query($sql)) {
        echo "<p style='color: green;'>✓ comp_coach_permissions table created/verified</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating comp_coach_permissions table: " . $link->error . "</p>";
    }
    
    // 4. Check if academies table exists
    echo "<h3>4. Checking academies table...</h3>";
    $result = $link->query("SHOW TABLES LIKE 'academies'");
    if ($result->num_rows > 0) {
        echo "<p style='color: green;'>✓ academies table exists</p>";
        
        // Check if it has logo_url column
        $result = $link->query("SHOW COLUMNS FROM academies LIKE 'logo_url'");
        if ($result->num_rows > 0) {
            echo "<p style='color: green;'>✓ academies table has logo_url column</p>";
        } else {
            echo "<p style='color: orange;'>⚠ academies table missing logo_url column</p>";
            echo "<p>Adding logo_url column...</p>";
            $sql = "ALTER TABLE academies ADD COLUMN logo_url VARCHAR(500) AFTER name";
            if ($link->query($sql)) {
                echo "<p style='color: green;'>✓ logo_url column added</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding logo_url column: " . $link->error . "</p>";
            }
        }
    } else {
        echo "<p style='color: red;'>✗ academies table does not exist</p>";
        echo "<p>Please run: <code>source add_catch_jiu_jitsu_academy.sql</code></p>";
    }
    
    // 5. Add foreign key constraints if they don't exist
    echo "<h3>5. Adding foreign key constraints...</h3>";
    
    // Check if academy_id foreign key exists
    $result = $link->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                           WHERE TABLE_NAME = 'comp_coaches' AND COLUMN_NAME = 'academy_id' 
                           AND REFERENCED_TABLE_NAME = 'academies'");
    
    if ($result->num_rows == 0) {
        echo "<p>Adding academy_id foreign key...</p>";
        $sql = "ALTER TABLE comp_coaches ADD CONSTRAINT fk_comp_coaches_academy 
                FOREIGN KEY (academy_id) REFERENCES academies(id) ON DELETE SET NULL";
        if ($link->query($sql)) {
            echo "<p style='color: green;'>✓ academy_id foreign key added</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding foreign key: " . $link->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✓ academy_id foreign key already exists</p>";
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p>Now you can:</p>";
    echo "<p>1. <a href='manage_comp_coaches.php'>Go to Manage Competition Coaches</a></p>";
    echo "<p>2. <a href='test_coach_table.php'>Test Database Structure</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error during setup: " . $e->getMessage() . "</p>";
}
?>
