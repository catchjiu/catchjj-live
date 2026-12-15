<?php
/**
 * Blog Language Handler
 * Manages language switching and translations for the blog system
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_config.php';

// Language detection and switching
function getBlogLanguage() {
    // Check if language is being switched
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'zh'])) {
        $_SESSION['blog_lang'] = $_GET['lang'];
        // Redirect to remove lang parameter from URL
        $current_url = strtok($_SERVER["REQUEST_URI"], '?');
        header("Location: $current_url");
        exit();
    }
    
    // Check session language
    if (isset($_SESSION['blog_lang'])) {
        return $_SESSION['blog_lang'];
    }
    
    // Check main site language
    if (isset($_SESSION['lang'])) {
        return $_SESSION['lang'];
    }
    
    // Default to Chinese (Taiwan audience). Only switch to English for explicit English browsers.
    $browser_lang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'zh', 0, 2);
    return ($browser_lang === 'en') ? 'en' : 'zh';
}

// Get current language
$current_lang = getBlogLanguage();

// Load translations from database
function getBlogTranslations($lang) {
    global $link;
    
    $sql = "SELECT setting_key, setting_value FROM blog_language_settings WHERE language_code = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 's', $lang);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $translations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $translations[$row['setting_key']] = $row['setting_value'];
    }
    
    return $translations;
}

// Get translations for current language
$translations = getBlogTranslations($current_lang);

// Function to get translated text
function t($key, $default = '') {
    global $translations;
    return $translations[$key] ?? $default ?? $key;
}

// Function to get blog post content in current language
function getLocalizedPostContent($post) {
    global $current_lang;
    
    if ($current_lang === 'zh') {
        // Only show Chinese content if translation is checked
        if (isset($post['translation_checked']) && $post['translation_checked'] == 1) {
            return [
                'title' => !empty($post['title_zh']) ? $post['title_zh'] : $post['title'],
                'content' => !empty($post['content_zh']) ? $post['content_zh'] : $post['content'],
                'excerpt' => !empty($post['excerpt_zh']) ? $post['excerpt_zh'] : $post['excerpt']
            ];
        } else {
            // Fall back to English if Chinese translation is not checked
            return [
                'title' => $post['title'],
                'content' => $post['content'],
                'excerpt' => $post['excerpt']
            ];
        }
    } else {
        return [
            'title' => $post['title'],
            'content' => $post['content'],
            'excerpt' => $post['excerpt']
        ];
    }
}

// Function to get language toggle HTML
function getLanguageToggle() {
    global $current_lang;
    
    $current_url = $_SERVER['REQUEST_URI'];
    $en_url = $current_url . (strpos($current_url, '?') !== false ? '&' : '?') . 'lang=en';
    $zh_url = $current_url . (strpos($current_url, '?') !== false ? '&' : '?') . 'lang=zh';
    
    return '
    <div class="language-toggle">
        <a href="' . $en_url . '" class="lang-btn ' . ($current_lang === 'en' ? 'active' : '') . '">EN</a>
        <span class="lang-separator">|</span>
        <a href="' . $zh_url . '" class="lang-btn ' . ($current_lang === 'zh' ? 'active' : '') . '">中文</a>
    </div>';
}

// Function to format date in current language
function formatDate($date, $format = null) {
    global $current_lang;
    
    if ($current_lang === 'zh') {
        $months = [
            'January' => '一月', 'February' => '二月', 'March' => '三月',
            'April' => '四月', 'May' => '五月', 'June' => '六月',
            'July' => '七月', 'August' => '八月', 'September' => '九月',
            'October' => '十月', 'November' => '十一月', 'December' => '十二月'
        ];
        
        $formatted = date('F d, Y', strtotime($date));
        foreach ($months as $en => $zh) {
            $formatted = str_replace($en, $zh, $formatted);
        }
        return $formatted;
    } else {
        return date($format ?? 'M d, Y', strtotime($date));
    }
}

// Function to get number format for current language
function formatNumber($number) {
    global $current_lang;
    
    if ($current_lang === 'zh') {
        // Chinese number formatting (if needed)
        return number_format($number);
    } else {
        return number_format($number);
    }
}
?>
