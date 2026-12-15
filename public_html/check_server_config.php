<?php
echo "<h2>🔍 Server Configuration Check</h2>";

// Check if mod_rewrite is enabled
if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    $mod_rewrite = in_array('mod_rewrite', $modules);
    echo "<p><strong>mod_rewrite:</strong> " . ($mod_rewrite ? "✅ Enabled" : "❌ Disabled") . "</p>";
} else {
    echo "<p><strong>mod_rewrite:</strong> ⚠️ Cannot check (not Apache or function disabled)</p>";
}

// Check .htaccess file
echo "<p><strong>.htaccess file:</strong> " . (file_exists('.htaccess') ? "✅ Exists" : "❌ Missing") . "</p>";

// Check file permissions
if (file_exists('.htaccess')) {
    $perms = fileperms('.htaccess');
    echo "<p><strong>.htaccess permissions:</strong> " . substr(sprintf('%o', $perms), -4) . "</p>";
}

// Check server software
echo "<p><strong>Server Software:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";

// Check if AllowOverride is enabled (this is the most common issue)
echo "<p><strong>Document Root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "</p>";

// Test rewrite rules
echo "<h3>🧪 Testing Rewrite Rules</h3>";
echo "<p>If you can see this page at <code>check_server_config.php</code>, basic PHP is working.</p>";
echo "<p>Try accessing: <a href='test-rewrite'>test-rewrite</a> (should show 'Rewrite is working!')</p>";
echo "<p>Try accessing: <a href='blog'>blog</a> (should show your blog page)</p>";

// Check for conflicting .htaccess files
echo "<h3>📁 .htaccess Files Found</h3>";
$htaccess_files = glob('**/.htaccess*', GLOB_BRACE);
foreach ($htaccess_files as $file) {
    echo "<p>📄 $file</p>";
}

// Check uploads directory
echo "<h3>📁 Uploads Directory Check</h3>";
if (is_dir('uploads')) {
    echo "<p>✅ uploads/ directory exists</p>";
    $files = scandir('uploads');
    $image_files = array_filter($files, function($file) {
        return preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file);
    });
    echo "<p>🖼️ Image files found: " . count($image_files) . "</p>";
    if (count($image_files) > 0) {
        echo "<p>Sample images:</p><ul>";
        foreach (array_slice($image_files, 0, 5) as $file) {
            echo "<li><a href='uploads/$file' target='_blank'>$file</a></li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p>❌ uploads/ directory missing</p>";
}

echo "<h3>🔧 Common Issues & Solutions</h3>";
echo "<ol>";
echo "<li><strong>AllowOverride None:</strong> Your hosting provider might have disabled .htaccess files</li>";
echo "<li><strong>mod_rewrite disabled:</strong> The rewrite module might not be enabled</li>";
echo "<li><strong>File permissions:</strong> .htaccess file might not be readable</li>";
echo "<li><strong>Conflicting rules:</strong> Multiple .htaccess files might conflict</li>";
echo "<li><strong>Server configuration:</strong> Virtual host settings might override .htaccess</li>";
echo "</ol>";

echo "<h3>📞 Next Steps</h3>";
echo "<p>1. Test the links above</p>";
echo "<p>2. Check with your hosting provider about AllowOverride settings</p>";
echo "<p>3. Verify mod_rewrite is enabled on your server</p>";
echo "<p>4. Check server error logs for specific error messages</p>";
?>
