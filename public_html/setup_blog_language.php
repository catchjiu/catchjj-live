<?php
/**
 * Setup Blog Language Support
 * Run this to add multilingual support to the blog system
 */

require_once 'db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Setup Blog Language Support</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
<h1>🌐 Setup Blog Language Support</h1>";

// Test connection
if (!$link) {
    echo "<div class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</div>";
    exit();
}

echo "<div class='success'>✅ Database connection successful</div>";

// Read and execute language setup SQL
$sql_file = file_get_contents('blog_language_setup.sql');
$statements = array_filter(array_map('trim', explode(';', $sql_file)));

$success_count = 0;
$error_count = 0;
$errors = [];

foreach ($statements as $statement) {
    if (empty($statement) || strpos($statement, '--') === 0) {
        continue;
    }
    
    if (mysqli_query($link, $statement)) {
        $success_count++;
    } else {
        $error_count++;
        $errors[] = mysqli_error($link);
    }
}

echo "<h2>Database Updates</h2>";
if ($error_count === 0) {
    echo "<div class='success'>✅ Successfully updated database for language support!</div>";
    echo "<div class='info'>
        <strong>Added:</strong>
        <ul>
            <li>Chinese language columns (title_zh, content_zh, excerpt_zh)</li>
            <li>Language settings table with translations</li>
            <li>English and Chinese UI translations</li>
        </ul>
    </div>";
} else {
    echo "<div class='error'>❌ Some errors occurred:</div>";
    foreach ($errors as $error) {
        if (strpos($error, 'already exists') === false) {
            echo "<div class='error'>$error</div>";
        }
    }
}

// Test language functionality
echo "<h2>Testing Language Support</h2>";

// Test if language settings table exists and has data
$test_sql = "SELECT COUNT(*) as count FROM blog_language_settings WHERE language_code = 'en'";
$test_result = mysqli_query($link, $test_sql);

if ($test_result) {
    $count = mysqli_fetch_assoc($test_result)['count'];
    if ($count > 0) {
        echo "<div class='success'>✅ Language translations loaded ($count English translations)</div>";
    } else {
        echo "<div class='error'>❌ No language translations found</div>";
    }
} else {
    echo "<div class='error'>❌ Error testing language support: " . mysqli_error($link) . "</div>";
}

// Test blog_posts table structure
$test_columns = "SHOW COLUMNS FROM blog_posts LIKE '%_zh'";
$columns_result = mysqli_query($link, $test_columns);

if ($columns_result && mysqli_num_rows($columns_result) > 0) {
    echo "<div class='success'>✅ Chinese language columns added to blog_posts table</div>";
} else {
    echo "<div class='error'>❌ Chinese language columns not found</div>";
}

echo "<h2>Next Steps</h2>";
echo "<div class='info'>
    <ol>
        <li>Visit <a href='blog.php'>blog.php</a> to see the language toggle</li>
        <li>Click '中文' to switch to Chinese</li>
        <li>Go to <a href='admin/manage_blog.php'>admin/manage_blog.php</a> to create multilingual posts</li>
        <li>When creating posts, you can add Chinese translations</li>
    </ol>
</div>";

echo "<h2>Language Toggle Features</h2>";
echo "<div class='info'>
    <ul>
        <li>🌐 Language toggle in navigation (EN | 中文)</li>
        <li>📝 Blog posts display in selected language</li>
        <li>📅 Dates formatted for each language</li>
        <li>🔢 Numbers formatted appropriately</li>
        <li>🎨 All UI text translated</li>
    </ul>
</div>";

echo "<div style='text-align: center; margin-top: 30px;'>
    <a href='blog.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>View Blog</a>
    <a href='admin/manage_blog.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Manage Blog</a>
</div>";

echo "</body></html>";

mysqli_close($link);
?>
