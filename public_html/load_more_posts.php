<?php
/**
 * AJAX endpoint for loading more blog posts (infinite scroll)
 */

require_once 'db_config.php';
require_once 'blog_language_handler.php';

// Set JSON header
header('Content-Type: application/json');

// Get parameters
$page = isset($_POST['page']) ? intval($_POST['page']) : 1;
$category_filter = isset($_POST['category']) ? $_POST['category'] : '';
$search_filter = isset($_POST['search']) ? $_POST['search'] : '';

// Validate page number
if ($page < 1) {
    echo json_encode(['success' => false, 'error' => 'Invalid page number']);
    exit();
}

$posts_per_page = 9;
$offset = ($page - 1) * $posts_per_page;

// If we're on page 3 or higher and have category filter, try loading without category filter
$use_category_filter = $category_filter && $page < 3;

// Build query with filters based on current language
$current_lang = getBlogLanguage();
if ($current_lang === 'zh') {
    // In Chinese mode, only show posts with verified Chinese translations
    $sql = "SELECT bp.*, 
            GROUP_CONCAT(bc.name SEPARATOR ', ') as categories,
            GROUP_CONCAT(bc.slug SEPARATOR ', ') as category_slugs
            FROM blog_posts bp
            LEFT JOIN blog_post_categories bpc ON bp.id = bpc.post_id
            LEFT JOIN blog_categories bc ON bpc.category_id = bc.id
            WHERE bp.status = 'published' 
            AND (
                (bp.title IS NOT NULL AND bp.title != '' AND bp.translation_checked = 1)
                OR 
                (bp.title_zh IS NOT NULL AND bp.title_zh != '' AND bp.content_zh IS NOT NULL AND bp.content_zh != '' AND bp.translation_checked = 1 AND (bp.title IS NULL OR bp.title = ''))
            )";
} else {
    // In English mode, show all English posts
    $sql = "SELECT bp.*, 
            GROUP_CONCAT(bc.name SEPARATOR ', ') as categories,
            GROUP_CONCAT(bc.slug SEPARATOR ', ') as category_slugs
            FROM blog_posts bp
            LEFT JOIN blog_post_categories bpc ON bp.id = bpc.post_id
            LEFT JOIN blog_categories bc ON bpc.category_id = bc.id
            WHERE bp.status = 'published' 
            AND (
                (bp.title IS NOT NULL AND bp.title != '')
                OR 
                (bp.title_zh IS NOT NULL AND bp.title_zh != '' AND bp.content_zh IS NOT NULL AND bp.content_zh != '' AND bp.translation_checked = 1 AND (bp.title IS NULL OR bp.title = ''))
            )";
}

$where_conditions = [];
$params = [];

if ($use_category_filter) {
    $where_conditions[] = "bc.slug = ?";
    $params[] = $category_filter;
}

if ($search_filter) {
    $where_conditions[] = "(bp.title LIKE ? OR bp.title_zh LIKE ? OR bp.content LIKE ? OR bp.content_zh LIKE ?)";
    $search_term = "%$search_filter%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY bp.id ORDER BY bp.published_at DESC, bp.created_at DESC LIMIT $posts_per_page OFFSET $offset";

// Execute query
if (!empty($params)) {
    $stmt = mysqli_prepare($link, $sql);
    if ($stmt) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = false;
    }
} else {
    $result = mysqli_query($link, $sql);
}

$posts = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $localized = getLocalizedPostContent($row);
        $posts[] = [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'title' => $localized['title'],
            'excerpt' => $localized['excerpt'],
            'featured_image' => $row['featured_image'],
            'author_name' => $row['author_name'],
            'published_at' => $row['published_at'],
            'created_at' => $row['created_at'],
            'views' => $row['views'],
            'categories' => $row['categories'],
            'tags' => $row['tags']
        ];
    }
}

// Debug logging
error_log("Load more posts - Page: $page, Offset: $offset, Posts found: " . count($posts));
error_log("SQL Query: " . $sql);
error_log("Parameters: " . json_encode($params));

// Return JSON response
echo json_encode([
    'success' => true,
    'posts' => $posts,
    'has_more' => count($posts) === $posts_per_page,
    'debug' => [
        'page' => $page,
        'offset' => $offset,
        'posts_count' => count($posts),
        'posts_per_page' => $posts_per_page,
        'sql' => $sql,
        'params' => $params
    ]
]);
?>
