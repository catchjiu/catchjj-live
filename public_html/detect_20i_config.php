<?php
/**
 * Detect 20i Hosting Configuration
 * Check for existing URL rewriting setup
 */

echo "<h2>🔍 Detecting 20i Hosting Configuration</h2>";

// Check for 20i specific files
$twentyi_files = [
    '.htaccess',
    'nginx.conf',
    'web.config',
    'public_html/.htaccess',
    'public_html/nginx.conf',
    'public_html/web.config'
];

echo "<h3>📁 Configuration Files Check</h3>";
foreach ($twentyi_files as $file) {
    if (file_exists($file)) {
        echo "<p>✅ Found: $file</p>";
        if ($file === '.htaccess') {
            $content = file_get_contents($file);
            if (strpos($content, 'RewriteEngine') !== false) {
                echo "<p>&nbsp;&nbsp;→ Contains RewriteEngine rules</p>";
            }
            if (strpos($content, 'try_files') !== false) {
                echo "<p>&nbsp;&nbsp;→ Contains try_files rules</p>";
            }
        }
    } else {
        echo "<p>❌ Not found: $file</p>";
    }
}

// Check server headers for 20i
echo "<h3>🌐 Server Headers</h3>";
$headers = get_headers('https://catchjj.com', 1);
foreach ($headers as $key => $value) {
    if (is_string($key)) {
        echo "<p><strong>$key:</strong> $value</p>";
    }
}

// Test if clean URLs are working
echo "<h3>🧪 Clean URL Test</h3>";

// Test current request
$current_uri = $_SERVER['REQUEST_URI'] ?? '';
$current_script = $_SERVER['SCRIPT_NAME'] ?? '';

echo "<p><strong>Current URI:</strong> $current_uri</p>";
echo "<p><strong>Current Script:</strong> $current_script</p>";

// Check if we're accessing a clean URL
if ($current_uri === '/detect_20i_config' || $current_uri === '/detect_20i_config.php') {
    echo "<p>✅ You're accessing this via a clean URL!</p>";
} else {
    echo "<p>❌ You're accessing this via a direct .php URL</p>";
}

echo "<h3>🔧 20i Control Panel Check</h3>";
echo "<p>Log into your 20i control panel and look for:</p>";
echo "<ul>";
echo "<li><strong>Web Hosting</strong> → <strong>Your Domain</strong> → <strong>Advanced</strong></li>";
echo "<li><strong>URL Rewriting</strong> or <strong>Clean URLs</strong> settings</li>";
echo "<li><strong>Apache/Nginx Configuration</strong> options</li>";
echo "<li><strong>Custom .htaccess</strong> or <strong>Nginx Config</strong> sections</li>";
echo "</ul>";

echo "<h3>📋 Common 20i URL Rewriting Methods</h3>";
echo "<ol>";
echo "<li><strong>Automatic .htaccess conversion</strong> - 20i converts .htaccess to Nginx rules</li>";
echo "<li><strong>Built-in try_files</strong> - Nginx configured with try_files directive</li>";
echo "<li><strong>Custom Nginx config</strong> - You can add custom Nginx rules</li>";
echo "<li><strong>PHP router</strong> - Fallback to PHP-based URL handling</li>";
echo "</ol>";

echo "<h3>🎯 Quick Test</h3>";
echo "<p>Try accessing these URLs:</p>";
echo "<ul>";
echo "<li><a href='/blog' target='_blank'>/blog</a> (should work if URL rewriting is enabled)</li>";
echo "<li><a href='/admin' target='_blank'>/admin</a> (should work if URL rewriting is enabled)</li>";
echo "<li><a href='/test-rewrite' target='_blank'>/test-rewrite</a> (should work if URL rewriting is enabled)</li>";
echo "</ul>";

echo "<h3>📞 20i Support Template</h3>";
echo "<blockquote>";
echo "<p><strong>Subject:</strong> Enable Clean URLs for PHP Application</p>";
echo "<p><strong>Message:</strong></p>";
echo "<p>Hi,</p>";
echo "<p>I have a PHP application that needs clean URLs to work properly. Currently, I need to access pages like /blog.php, but I need them to work as /blog instead.</p>";
echo "<p>Can you help me enable URL rewriting on my Nginx server? I believe this can be done with the 'try_files' directive or by converting my .htaccess file to Nginx rules.</p>";
echo "<p>My domain is catchjj.com and I have a .htaccess file ready if needed.</p>";
echo "<p>Thanks!</p>";
echo "</blockquote>";
?>
