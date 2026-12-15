<?php
/**
 * Simple PHP Router for 20i
 * Handles clean URLs when server-level rewriting isn't available
 */

// Get the requested path
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = trim($path, '/');

// Remove query string
$path = strtok($path, '?');

// If accessing root or home, show index.html
if (empty($path) || $path === 'home') {
    if (file_exists('index.html')) {
        include 'index.html';
        exit;
    }
}

// Handle specific routes
$routes = [
    // Blog routes
    'blog' => 'blog.php',
    'admin' => 'admin/admin_dashboard.php',
    'admin/blog' => 'admin/manage_blog.php',
    'admin/blog/create' => 'admin/create_blog_post.php',
    
    // General pages
    'about' => 'about.php',
    'contact' => 'contact.php',
    'classes' => 'classes.php',
    'schedule' => 'schedule.php',
    'pricing' => 'pricing.php',
    'gallery' => 'gallery.php',
    'login' => 'login.php',
    'register' => 'register.php',
    'dashboard' => 'dashboard.php',
    'profile' => 'profile.php',
    
    // Test pages
    'test_php_urls' => 'test_php_urls.php',
    'test-rewrite' => 'test-rewrite.php',
    'check_server_config' => 'check_server_config.php',
    'detect_20i_config' => 'detect_20i_config.php',
    '20i_php_urls_fix' => '20i_php_urls_fix.php',
];

// Handle blog post URLs (blog/post-slug)
if (preg_match('/^blog\/([a-zA-Z0-9\-]+)$/', $path, $matches)) {
    $_GET['slug'] = $matches[1];
    include 'blog_post.php';
    exit;
}

// Handle blog category URLs (blog/category/category-name)
if (preg_match('/^blog\/category\/([a-zA-Z0-9\-]+)$/', $path, $matches)) {
    $_GET['category'] = $matches[1];
    include 'blog.php';
    exit;
}

// Handle blog search URLs (blog/search/query)
if (preg_match('/^blog\/search\/(.+)$/', $path, $matches)) {
    $_GET['search'] = urldecode($matches[1]);
    include 'blog.php';
    exit;
}

// Handle admin edit URLs (admin/blog/edit/123)
if (preg_match('/^admin\/blog\/edit\/([0-9]+)$/', $path, $matches)) {
    $_GET['id'] = $matches[1];
    include 'admin/edit_blog_post.php';
    exit;
}

// Check if we have a direct route
if (isset($routes[$path])) {
    if (file_exists($routes[$path])) {
        include $routes[$path];
        exit;
    }
}

// Check if it's a PHP file
if (file_exists($path . '.php')) {
    include $path . '.php';
    exit;
}

// Check if it's an HTML file
if (file_exists($path . '.html')) {
    include $path . '.html';
    exit;
}

// 404 - Page not found
http_response_code(404);
?>
<!DOCTYPE html>
<html>
<head>
    <title>404 - Page Not Found</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        h1 { color: #e74c3c; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1>404 - Page Not Found</h1>
    <p>The requested page '<?php echo htmlspecialchars($path); ?>' was not found.</p>
    <p><a href="/">Go to Home</a> | <a href="/blog">Go to Blog</a> | <a href="/admin">Go to Admin</a></p>
</body>
</html>
