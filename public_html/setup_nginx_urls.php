<?php
/**
 * Nginx URL Setup Helper
 * This script helps you set up clean URLs on Nginx
 */

echo "<h2>🔧 Nginx Clean URLs Setup</h2>";

echo "<h3>📋 Your Current Setup:</h3>";
echo "<ul>";
echo "<li>✅ Server: Nginx 1.26.1</li>";
echo "<li>✅ Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</li>";
echo "<li>✅ PHP Working: Yes</li>";
echo "<li>❌ .htaccess: Not supported on Nginx</li>";
echo "</ul>";

echo "<h3>🎯 Solution Options:</h3>";

echo "<h4>Option 1: Nginx Configuration (Recommended)</h4>";
echo "<p>Add the nginx.conf rules to your server configuration:</p>";
echo "<ol>";
echo "<li>Contact your hosting provider</li>";
echo "<li>Ask them to add the nginx.conf rules to your server block</li>";
echo "<li>Or ask them to enable 'try_files' directive for clean URLs</li>";
echo "</ol>";

echo "<h4>Option 2: PHP Router (Quick Fix)</h4>";
echo "<p>Use the PHP-based router I created:</p>";
echo "<ol>";
echo "<li>Rename your current index.php to index_original.php</li>";
echo "<li>Rename index_router.php to index.php</li>";
echo "<li>Test the clean URLs</li>";
echo "</ol>";

echo "<h4>Option 3: Direct PHP URLs</h4>";
echo "<p>Use the original .php URLs for now:</p>";
echo "<ul>";
echo "<li><a href='blog.php'>Blog</a></li>";
echo "<li><a href='admin/admin_dashboard.php'>Admin Dashboard</a></li>";
echo "<li><a href='about.php'>About</a></li>";
echo "</ul>";

echo "<h3>🧪 Test Current URLs:</h3>";
echo "<p><a href='test-rewrite.php'>test-rewrite.php</a> - Should work</p>";
echo "<p><a href='blog.php'>blog.php</a> - Should work</p>";
echo "<p><a href='admin/admin_dashboard.php'>admin/admin_dashboard.php</a> - Should work</p>";

echo "<h3>📞 What to Ask Your Hosting Provider:</h3>";
echo "<blockquote>";
echo "<p><strong>\"I need to enable clean URLs on my Nginx server. Can you help me configure the 'try_files' directive to handle clean URLs like /blog, /about, etc.? I have a PHP application that needs URL rewriting.\"</strong></p>";
echo "</blockquote>";

echo "<h3>🔧 Quick Test:</h3>";
echo "<p>Try these URLs to see what works:</p>";
echo "<ul>";
echo "<li><a href='/blog'>/blog</a> (clean URL - might not work yet)</li>";
echo "<li><a href='/blog.php'>/blog.php</a> (direct URL - should work)</li>";
echo "<li><a href='/test-rewrite'>/test-rewrite</a> (clean URL - might not work yet)</li>";
echo "<li><a href='/test-rewrite.php'>/test-rewrite.php</a> (direct URL - should work)</li>";
echo "</ul>";

echo "<h3>📁 Files Created:</h3>";
echo "<ul>";
echo "<li>📄 nginx.conf - Nginx configuration rules</li>";
echo "<li>📄 index_router.php - PHP-based URL router</li>";
echo "<li>📄 check_server_config.php - Server diagnostic tool</li>";
echo "</ul>";
?>
