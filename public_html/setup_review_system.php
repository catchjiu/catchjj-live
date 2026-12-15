<?php
// Setup script for the new review system
// This script will update the existing coaching_logs table and create the coaching_reviews table

require_once "db_config.php";

echo "<h1>Setting up Review System</h1>";

try {
    // Check if the new columns already exist
    $check_sql = "SHOW COLUMNS FROM coaching_logs LIKE 'youtube_video_url'";
    $result = mysqli_query($link, $check_sql);
    
    if (mysqli_num_rows($result) == 0) {
        // Add new columns to coaching_logs table
        echo "<p>Adding new columns to coaching_logs table...</p>";
        
        $alter_sql = "ALTER TABLE coaching_logs 
                      ADD COLUMN youtube_video_url VARCHAR(500) NULL AFTER notes,
                      ADD COLUMN submitted_for_review BOOLEAN DEFAULT FALSE AFTER youtube_video_url,
                      ADD COLUMN review_status ENUM('pending', 'in_review', 'completed') DEFAULT 'pending' AFTER submitted_for_review";
        
        if (mysqli_query($link, $alter_sql)) {
            echo "<p style='color: green;'>✓ New columns added successfully!</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding columns: " . mysqli_error($link) . "</p>";
        }
        
        // Add index for review status
        $index_sql = "ALTER TABLE coaching_logs ADD INDEX idx_review_status (review_status)";
        if (mysqli_query($link, $index_sql)) {
            echo "<p style='color: green;'>✓ Review status index added successfully!</p>";
        } else {
            echo "<p style='color: red;'>✗ Error adding index: " . mysqli_error($link) . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ New columns already exist in coaching_logs table.</p>";
    }
    
    // Check if coaching_reviews table exists
    $check_reviews_sql = "SHOW TABLES LIKE 'coaching_reviews'";
    $reviews_result = mysqli_query($link, $check_reviews_sql);
    
    if (mysqli_num_rows($reviews_result) == 0) {
        // Create coaching_reviews table
        echo "<p>Creating coaching_reviews table...</p>";
        
        // First create the table without foreign key constraints
        $create_reviews_sql = "CREATE TABLE coaching_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            coaching_log_id INT NOT NULL,
            reviewer_coach_id INT NOT NULL,
            technical_feedback TEXT,
            teaching_feedback TEXT,
            overall_rating INT CHECK (overall_rating >= 1 AND overall_rating <= 5),
            suggestions TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_coaching_log (coaching_log_id),
            INDEX idx_reviewer (reviewer_coach_id)
        )";
        
        if (mysqli_query($link, $create_reviews_sql)) {
            echo "<p style='color: green;'>✓ coaching_reviews table created successfully!</p>";
            
            // Now add foreign key constraints separately
            echo "<p>Adding foreign key constraints...</p>";
            
            $fk1_sql = "ALTER TABLE coaching_reviews 
                        ADD CONSTRAINT fk_coaching_reviews_log_id 
                        FOREIGN KEY (coaching_log_id) REFERENCES coaching_logs(id) ON DELETE CASCADE";
            
            if (mysqli_query($link, $fk1_sql)) {
                echo "<p style='color: green;'>✓ Foreign key to coaching_logs added successfully!</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding foreign key to coaching_logs: " . mysqli_error($link) . "</p>";
            }
            
            $fk2_sql = "ALTER TABLE coaching_reviews 
                        ADD CONSTRAINT fk_coaching_reviews_reviewer_id 
                        FOREIGN KEY (reviewer_coach_id) REFERENCES users(id) ON DELETE CASCADE";
            
            if (mysqli_query($link, $fk2_sql)) {
                echo "<p style='color: green;'>✓ Foreign key to users added successfully!</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding foreign key to users: " . mysqli_error($link) . "</p>";
            }
            
            // Add unique constraint
            $unique_sql = "ALTER TABLE coaching_reviews 
                          ADD CONSTRAINT unique_review 
                          UNIQUE (coaching_log_id, reviewer_coach_id)";
            
            if (mysqli_query($link, $unique_sql)) {
                echo "<p style='color: green;'>✓ Unique constraint added successfully!</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding unique constraint: " . mysqli_error($link) . "</p>";
            }
            
        } else {
            echo "<p style='color: red;'>✗ Error creating table: " . mysqli_error($link) . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ coaching_reviews table already exists.</p>";
        
        // Check if foreign keys exist
        $check_fk_sql = "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE 
                        WHERE TABLE_SCHEMA = DATABASE() 
                        AND TABLE_NAME = 'coaching_reviews' 
                        AND REFERENCED_TABLE_NAME IS NOT NULL";
        $fk_result = mysqli_query($link, $check_fk_sql);
        
        if (mysqli_num_rows($fk_result) == 0) {
            echo "<p>Adding missing foreign key constraints...</p>";
            
            $fk1_sql = "ALTER TABLE coaching_reviews 
                        ADD CONSTRAINT fk_coaching_reviews_log_id 
                        FOREIGN KEY (coaching_log_id) REFERENCES coaching_logs(id) ON DELETE CASCADE";
            
            if (mysqli_query($link, $fk1_sql)) {
                echo "<p style='color: green;'>✓ Foreign key to coaching_logs added successfully!</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding foreign key to coaching_logs: " . mysqli_error($link) . "</p>";
            }
            
            $fk2_sql = "ALTER TABLE coaching_reviews 
                        ADD CONSTRAINT fk_coaching_reviews_reviewer_id 
                        FOREIGN KEY (reviewer_coach_id) REFERENCES users(id) ON DELETE CASCADE";
            
            if (mysqli_query($link, $fk2_sql)) {
                echo "<p style='color: green;'>✓ Foreign key to users added successfully!</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding foreign key to users: " . mysqli_error($link) . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ Foreign key constraints already exist.</p>";
        }
    }
    
    echo "<h2>Setup Complete!</h2>";
    echo "<p>The review system is now ready to use.</p>";
    echo "<p><a href='coach/coach_dashboard.php'>Go to Coach Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

mysqli_close($link);
?>
