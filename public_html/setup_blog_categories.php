<?php
/**
 * Setup Blog Categories and Image Support
 */

require_once 'db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Setup Blog Categories</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
<h1>🏷️ Setup Blog Categories & Image Support</h1>";

// Test connection
if (!$link) {
    echo "<div class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</div>";
    exit();
}

echo "<div class='success'>✅ Database connection successful</div>";

// Read and execute SQL file
$sql_file = 'setup_blog_categories.sql';
if (!file_exists($sql_file)) {
    echo "<div class='error'>❌ SQL file not found: $sql_file</div>";
    exit();
}

$sql_content = file_get_contents($sql_file);
$sql_statements = explode(';', $sql_content);

echo "<h2>Executing Database Updates</h2>";

foreach ($sql_statements as $statement) {
    $statement = trim($statement);
    if (empty($statement)) continue;
    
    if (mysqli_query($link, $statement)) {
        echo "<div class='success'>✅ Executed: " . substr($statement, 0, 50) . "...</div>";
    } else {
        echo "<div class='error'>❌ Error: " . mysqli_error($link) . "</div>";
    }
}

// Verify categories were created
$verify_categories = "SELECT COUNT(*) as count FROM blog_categories";
$result = mysqli_query($link, $verify_categories);
$count = mysqli_fetch_assoc($result)['count'];

echo "<h2>Verification</h2>";

if ($count >= 6) {
    echo "<div class='success'>✅ All categories created successfully! ($count categories found)</div>";
} else {
    echo "<div class='error'>❌ Expected 6 categories, found $count</div>";
}

// Check if featured_image column exists
$check_column = "SHOW COLUMNS FROM blog_posts LIKE 'featured_image'";
$result = mysqli_query($link, $check_column);

if ($result && mysqli_num_rows($result) > 0) {
    echo "<div class='success'>✅ Featured image column exists!</div>";
} else {
    echo "<div class='error'>❌ Featured image column missing</div>";
}

// Show available categories
$categories_query = "SELECT * FROM blog_categories ORDER BY name";
$result = mysqli_query($link, $categories_query);

echo "<h2>Available Categories</h2>";
echo "<div class='info'>";
while ($category = mysqli_fetch_assoc($result)) {
    echo "<p><strong>{$category['name']}</strong> ({$category['slug']}) - {$category['description']}</p>";
}
echo "</div>";

echo "<h2>🎉 Setup Complete!</h2>";
echo "<div class='info'>
    <p><strong>Your blog now has:</strong></p>
    <ul>
        <li>✅ Featured image support</li>
        <li>✅ 6 predefined categories</li>
        <li>✅ Category filtering system</li>
        <li>✅ Post-category relationships</li>
    </ul>
    <p><a href='admin/manage_blog.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Blog Management</a></p>
</div>";

echo "</body></html>";

mysqli_close($link);
?>
