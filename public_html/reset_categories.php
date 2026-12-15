<?php
/**
 * Reset Categories to BJJ-specific ones
 */

require_once 'db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Reset Categories</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
<h1>🔄 Reset Categories to BJJ-specific ones</h1>";

// Test connection
if (!$link) {
    echo "<div class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</div>";
    exit();
}

echo "<div class='success'>✅ Database connection successful</div>";

// Clear existing categories
echo "<h2>Clearing existing categories...</h2>";
$clear_categories = "DELETE FROM blog_categories";
if (mysqli_query($link, $clear_categories)) {
    echo "<div class='success'>✅ Cleared existing categories</div>";
} else {
    echo "<div class='error'>❌ Error clearing categories: " . mysqli_error($link) . "</div>";
}

// Clear post-category relationships
$clear_relationships = "DELETE FROM blog_post_categories";
if (mysqli_query($link, $clear_relationships)) {
    echo "<div class='success'>✅ Cleared post-category relationships</div>";
} else {
    echo "<div class='error'>❌ Error clearing relationships: " . mysqli_error($link) . "</div>";
}

// Insert BJJ-specific categories
echo "<h2>Inserting BJJ-specific categories...</h2>";

$bjj_categories = [
    "('Kids BJJ', 'kids-bjj', 'Content related to children\\'s Brazilian Jiu-Jitsu training', '#FF6B6B')",
    "('Coaching Philosophy', 'coaching-philosophy', 'Insights into teaching methods and coaching approaches', '#4ECDC4')",
    "('Safety', 'safety', 'Safety guidelines and injury prevention', '#45B7D1')",
    "('Comp Team', 'comp-team', 'Competition team updates and training', '#96CEB4')",
    "('BJJ Basics', 'bjj-basics', 'Fundamental techniques and concepts', '#FFEAA7')",
    "('Techniques', 'techniques', 'Specific techniques and drills', '#DDA0DD')"
];

foreach ($bjj_categories as $category) {
    $sql = "INSERT INTO blog_categories (name, slug, description, color) VALUES $category";
    if (mysqli_query($link, $sql)) {
        echo "<div class='success'>✅ Added: " . explode("'", $category)[1] . "</div>";
    } else {
        echo "<div class='error'>❌ Error adding category: " . mysqli_error($link) . "</div>";
    }
}

// Verify categories
echo "<h2>Verification</h2>";
$verify_sql = "SELECT COUNT(*) as count FROM blog_categories";
$result = mysqli_query($link, $verify_sql);
$count = mysqli_fetch_assoc($result)['count'];

if ($count == 6) {
    echo "<div class='success'>✅ Successfully reset to 6 BJJ categories!</div>";
} else {
    echo "<div class='error'>❌ Expected 6 categories, found $count</div>";
}

// Show the new categories
$show_categories = "SELECT * FROM blog_categories ORDER BY name";
$result = mysqli_query($link, $show_categories);

echo "<h2>New Categories:</h2>";
echo "<div class='info'>";
while ($category = mysqli_fetch_assoc($result)) {
    echo "<p><strong style='color: {$category['color']};'>{$category['name']}</strong> - {$category['description']}</p>";
}
echo "</div>";

echo "<h2>🎉 Reset Complete!</h2>";
echo "<div class='info'>
    <p><strong>Your categories are now set to BJJ-specific ones!</strong></p>
    <p>You can now:</p>
    <ul>
        <li>Create posts with proper BJJ categories</li>
        <li>Filter posts by BJJ topics</li>
        <li>Organize content by training focus</li>
    </ul>
    <p><a href='admin/create_blog_post.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Create New Post</a></p>
</div>";

echo "</body></html>";

mysqli_close($link);
?>
