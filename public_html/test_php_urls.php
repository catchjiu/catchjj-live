<?php
/**
 * Test PHP Clean URLs on 20i
 * Since index.html works at catchjj.com, let's test PHP files
 */

echo "<h2>🧪 Testing PHP Clean URLs on 20i</h2>";

echo "<h3>✅ Confirmed Working:</h3>";
echo "<ul>";
echo "<li>✅ catchjj.com → index.html (static file rewriting works!)</li>";
echo "<li>✅ This means 20i has URL rewriting enabled</li>";
echo "</ul>";

echo "<h3>🧪 Testing PHP Files:</h3>";

// Test if we can access this file via clean URL
$current_uri = $_SERVER['REQUEST_URI'] ?? '';
$current_script = $_SERVER['SCRIPT_NAME'] ?? '';

echo "<p><strong>Current URI:</strong> $current_uri</p>";
echo "<p><strong>Current Script:</strong> $current_script</p>";

if ($current_uri === '/test_php_urls' || $current_uri === '/test_php_urls.php') {
    echo "<p>✅ <strong>SUCCESS!</strong> You're accessing this via a clean URL!</p>";
    echo "<p>This means PHP clean URLs are working!</p>";
} else {
    echo "<p>❌ You're accessing this via a direct .php URL</p>";
    echo "<p>PHP clean URLs might not be working yet</p>";
}

echo "<h3>🔍 Let's Test More URLs:</h3>";

$test_files = [
    'blog.php' => 'Blog page',
    'admin/admin_dashboard.php' => 'Admin dashboard',
    'about.php' => 'About page (if exists)',
    'contact.php' => 'Contact page (if exists)'
];

echo "<h4>Direct PHP URLs (should work):</h4>";
foreach ($test_files as $file => $description) {
    if (file_exists($file)) {
        echo "<p>✅ <a href='/$file' target='_blank'>/$file</a> - $description</p>";
    } else {
        echo "<p>❌ $file - Not found</p>";
    }
}

echo "<h4>Clean URLs (testing if they work):</h4>";
$clean_urls = [
    'blog' => 'Blog page',
    'admin' => 'Admin dashboard', 
    'about' => 'About page',
    'contact' => 'Contact page'
];

foreach ($clean_urls as $url => $description) {
    echo "<p>🧪 <a href='/$url' target='_blank'>/$url</a> - $description</p>";
}

echo "<h3>🎯 Next Steps:</h3>";
echo "<ol>";
echo "<li>Test the clean URL links above</li>";
echo "<li>If they work → You're all set! 🎉</li>";
echo "<li>If they don't work → 20i might need PHP-specific configuration</li>";
echo "</ol>";

echo "<h3>🔧 If Clean URLs Don't Work for PHP:</h3>";
echo "<p>20i might have URL rewriting for static files but not PHP files.</p>";
echo "<p>In this case, you can:</p>";
echo "<ul>";
echo "<li>Contact 20i support about PHP URL rewriting</li>";
echo "<li>Use the PHP router solution I created earlier</li>";
echo "<li>Use direct .php URLs for now</li>";
echo "</ul>";

echo "<h3>📞 20i Support Message (if needed):</h3>";
echo "<blockquote>";
echo "<p><strong>Subject:</strong> PHP Clean URLs Not Working</p>";
echo "<p>Hi,</p>";
echo "<p>I can access static files via clean URLs (like catchjj.com shows index.html), but PHP files still need the .php extension (like catchjj.com/blog.php instead of catchjj.com/blog).</p>";
echo "<p>Can you help me enable clean URLs for PHP files as well? I have a .htaccess file ready if needed.</p>";
echo "<p>Thanks!</p>";
echo "</blockquote>";
?>
