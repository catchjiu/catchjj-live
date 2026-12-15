<?php
// Setup Comment System for Coaching Reviews
require_once "db_config.php";

echo "<h1>Setting up Comment System</h1>";

// SQL commands to execute
$sql_commands = [
    "DROP TABLE IF EXISTS coaching_reviews",
    
    "CREATE TABLE coaching_reviews (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        coaching_log_id INT UNSIGNED NOT NULL,
        reviewer_id INT UNSIGNED NOT NULL,
        parent_comment_id INT UNSIGNED NULL,
        comment_text TEXT NOT NULL,
        rating INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_coaching_log (coaching_log_id),
        KEY idx_reviewer (reviewer_id),
        KEY idx_parent (parent_comment_id),
        KEY idx_created (created_at),
        CONSTRAINT fk_reviews_log_id FOREIGN KEY (coaching_log_id) REFERENCES coaching_logs(id) ON DELETE CASCADE,
        CONSTRAINT fk_reviews_reviewer_id FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_reviews_parent_id FOREIGN KEY (parent_comment_id) REFERENCES coaching_reviews(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    
    "CREATE INDEX idx_reviews_thread ON coaching_reviews(coaching_log_id, parent_comment_id, created_at)",
    "CREATE INDEX idx_reviews_rating ON coaching_reviews(coaching_log_id, rating)"
];

$success_count = 0;
$error_count = 0;

foreach ($sql_commands as $sql) {
    echo "<p><strong>Executing:</strong> " . substr($sql, 0, 50) . "...</p>";
    
    if (mysqli_query($link, $sql)) {
        echo "<p style='color: green;'>✓ Success</p>";
        $success_count++;
    } else {
        echo "<p style='color: red;'>✗ Error: " . mysqli_error($link) . "</p>";
        $error_count++;
    }
}

echo "<h2>Setup Complete</h2>";
echo "<p>Success: {$success_count}</p>";
echo "<p>Errors: {$error_count}</p>";

if ($error_count == 0) {
    echo "<p style='color: green; font-weight: bold;'>Comment system setup completed successfully!</p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li>Add comments to coaching logs</li>";
    echo "<li>Reply to other coaches' comments</li>";
    echo "<li>Rate classes (1-10)</li>";
    echo "<li>Build threaded discussions</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red; font-weight: bold;'>Setup completed with errors. Please check the error messages above.</p>";
}

mysqli_close($link);
?>
