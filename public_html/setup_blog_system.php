<?php
/**
 * Blog System Setup Script
 * Run this once to set up the blog database tables
 */

require_once 'db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Blog System Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border: 1px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border: 1px solid #bee5eb;
        }
        .step {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<div class='container'>
<h1>📝 Blog System Setup</h1>";

// Read and execute SQL file
$sql_file = file_get_contents('blog_database_setup.sql');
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

echo "<div class='step'>";
echo "<h3>Database Tables Creation</h3>";
if ($error_count === 0) {
    echo "<div class='success'>✅ Successfully created all database tables!</div>";
    echo "<div class='info'>
        <strong>Created tables:</strong>
        <ul>
            <li>blog_posts - Main blog posts table</li>
            <li>blog_categories - Blog categories</li>
            <li>blog_post_categories - Junction table for post categories</li>
        </ul>
    </div>";
} else {
    echo "<div class='error'>❌ Some errors occurred during setup:</div>";
    foreach ($errors as $error) {
        if (strpos($error, 'already exists') === false) {
            echo "<div class='error'>$error</div>";
        }
    }
}
echo "</div>";

// Create uploads directory
$upload_dir = 'uploads/blog/';
if (!file_exists($upload_dir)) {
    if (mkdir($upload_dir, 0777, true)) {
        echo "<div class='step'>";
        echo "<div class='success'>✅ Created uploads directory: $upload_dir</div>";
        echo "</div>";
    } else {
        echo "<div class='step'>";
        echo "<div class='error'>❌ Failed to create uploads directory. Please create it manually.</div>";
        echo "</div>";
    }
} else {
    echo "<div class='step'>";
    echo "<div class='info'>ℹ️ Uploads directory already exists</div>";
    echo "</div>";
}

// Check if admin_auth.php exists
if (file_exists('admin/admin_auth.php')) {
    echo "<div class='step'>";
    echo "<div class='success'>✅ Admin authentication file found</div>";
    echo "</div>";
} else {
    echo "<div class='step'>";
    echo "<div class='error'>❌ Warning: admin/admin_auth.php not found. Admin pages may not work properly.</div>";
    echo "</div>";
}

echo "<div class='step'>";
echo "<h3>📋 Next Steps</h3>";
echo "<div class='info'>
    <ol>
        <li>Go to <strong>admin/manage_blog.php</strong> to manage blog posts</li>
        <li>Click 'Create New Post' to create your first blog post</li>
        <li>Visit <strong>blog.php</strong> to view the public blog listing</li>
        <li>You can embed YouTube videos using the video button in the editor</li>
    </ol>
</div>";
echo "</div>";

echo "
<div style='text-align: center; margin-top: 30px;'>
    <a href='admin/manage_blog.php' class='btn'>Go to Blog Management</a>
    <a href='blog.php' class='btn' style='background: #28a745;'>View Public Blog</a>
</div>
";

echo "</div></body></html>";

mysqli_close($link);
?>

