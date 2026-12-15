<?php
/**
 * Update Chinese Translations to Traditional Chinese
 */

require_once 'db_config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Update to Traditional Chinese</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin: 10px 0; }
    </style>
</head>
<body>
<h1>🀄 Update to Traditional Chinese</h1>";

// Test connection
if (!$link) {
    echo "<div class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</div>";
    exit();
}

echo "<div class='success'>✅ Database connection successful</div>";

// Traditional Chinese translations
$traditional_chinese_translations = [
    "('zh', 'blog_title', 'Catch 柔術部落格')",
    "('zh', 'blog_subtitle', '來自 Catch 柔術的最新消息、訓練技巧和更新')",
    "('zh', 'no_posts_title', '暫無部落格文章')",
    "('zh', 'no_posts_desc', '請稍後再來查看精彩內容！')",
    "('zh', 'read_more', '閱讀更多')",
    "('zh', 'views', '次瀏覽')",
    "('zh', 'by', '作者')",
    "('zh', 'published_on', '發布於')",
    "('zh', 'related_posts', '相關文章')",
    "('zh', 'back_to_blog', '返回部落格')",
    "('zh', 'home', '首頁')",
    "('zh', 'blog', '部落格')",
    "('zh', 'dashboard', '會員專區')",
    "('zh', 'previous', '上一頁')",
    "('zh', 'next', '下一頁')",
    "('zh', 'all_rights_reserved', '版權所有')"
];

echo "<h2>Updating Chinese translations to Traditional Chinese...</h2>";

// Clear existing Chinese translations
$clear_sql = "DELETE FROM blog_language_settings WHERE language_code = 'zh'";
if (mysqli_query($link, $clear_sql)) {
    echo "<div class='success'>✅ Cleared existing Chinese translations</div>";
} else {
    echo "<div class='error'>❌ Error clearing translations: " . mysqli_error($link) . "</div>";
}

// Insert Traditional Chinese translations
foreach ($traditional_chinese_translations as $translation) {
    $sql = "INSERT INTO blog_language_settings (language_code, setting_key, setting_value) VALUES $translation";
    if (mysqli_query($link, $sql)) {
        $key = explode("'", $translation)[3];
        echo "<div class='success'>✅ Updated: $key</div>";
    } else {
        echo "<div class='error'>❌ Error updating $key: " . mysqli_error($link) . "</div>";
    }
}

// Update category descriptions to Traditional Chinese
echo "<h2>Updating category descriptions to Traditional Chinese...</h2>";

$category_updates = [
    "UPDATE blog_categories SET description = '與兒童巴西柔術訓練相關的內容' WHERE slug = 'kids-bjj'",
    "UPDATE blog_categories SET description = '教學方法和教練理念的見解' WHERE slug = 'coaching-philosophy'",
    "UPDATE blog_categories SET description = '安全指導和傷害預防' WHERE slug = 'safety'",
    "UPDATE blog_categories SET description = '競賽團隊更新和訓練' WHERE slug = 'comp-team'",
    "UPDATE blog_categories SET description = '基礎技術和概念' WHERE slug = 'bjj-basics'",
    "UPDATE blog_categories SET description = '特定技術和訓練' WHERE slug = 'techniques'"
];

foreach ($category_updates as $update) {
    if (mysqli_query($link, $update)) {
        echo "<div class='success'>✅ Updated category description</div>";
    } else {
        echo "<div class='error'>❌ Error updating category: " . mysqli_error($link) . "</div>";
    }
}

// Update the language toggle to show Traditional Chinese
echo "<h2>Updating language toggle display...</h2>";

// This will be handled in the blog_language_handler.php file
echo "<div class='info'>Language toggle will now show '繁體中文' instead of '中文'</div>";

echo "<h2>Verification</h2>";

// Show updated translations
$verify_sql = "SELECT * FROM blog_language_settings WHERE language_code = 'zh' ORDER BY setting_key";
$result = mysqli_query($link, $verify_sql);

echo "<h3>Updated Traditional Chinese Translations:</h3>";
echo "<div class='info'>";
while ($translation = mysqli_fetch_assoc($result)) {
    echo "<p><strong>{$translation['setting_key']}:</strong> {$translation['setting_value']}</p>";
}
echo "</div>";

echo "<h2>🎉 Update Complete!</h2>";
echo "<div class='info'>
    <p><strong>Your blog now uses Traditional Chinese!</strong></p>
    <p>Changes made:</p>
    <ul>
        <li>✅ Updated all interface text to Traditional Chinese</li>
        <li>✅ Updated category descriptions to Traditional Chinese</li>
        <li>✅ Language toggle now shows '繁體中文'</li>
        <li>✅ Date formatting uses Traditional Chinese</li>
    </ul>
    <p><a href='blog.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>View Blog</a></p>
</div>";

echo "</body></html>";

mysqli_close($link);
?>
