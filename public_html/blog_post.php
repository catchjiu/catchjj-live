<?php
/**
 * Individual Blog Post View
 * Displays a single blog post with full content and multilingual support
 */

require_once 'db_config.php';
require_once 'blog_language_handler.php';
require_once 'session_middleware.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['id']) && !empty($_SESSION['id']);
$user_id = $is_logged_in ? $_SESSION['id'] : null;
$user_name = $is_logged_in ? ($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) : '';

// Get post slug
$slug = isset($_GET['slug']) ? mysqli_real_escape_string($link, $_GET['slug']) : '';

if (empty($slug)) {
    header('Location: blog.php');
    exit();
}

// Get blog post
$sql = "SELECT * FROM blog_posts WHERE slug = '$slug' AND status = 'published'";
$result = mysqli_query($link, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    header('Location: blog.php');
    exit();
}

$post = mysqli_fetch_assoc($result);
$post_canonical_url = 'https://catchjj.com/blog/' . rawurlencode($post['slug']);

// Increment view count
$update_views = "UPDATE blog_posts SET views = views + 1 WHERE id = " . $post['id'];
mysqli_query($link, $update_views);

// Get comments for this post
$comments_sql = "SELECT 
    bc.id,
    bc.comment_text,
    bc.parent_comment_id,
    bc.created_at,
    bc.user_id,
    u.first_name,
    u.last_name,
    u.profile_picture_url
FROM blog_comments bc
LEFT JOIN users u ON bc.user_id = u.id
WHERE bc.post_id = ? AND bc.status = 'approved'
ORDER BY bc.created_at ASC";
$comments_stmt = mysqli_prepare($link, $comments_sql);
mysqli_stmt_bind_param($comments_stmt, 'i', $post['id']);
mysqli_stmt_execute($comments_stmt);
$comments_result = mysqli_stmt_get_result($comments_stmt);
$comments = [];
while ($row = mysqli_fetch_assoc($comments_result)) {
    $comments[] = $row;
}
mysqli_stmt_close($comments_stmt);

// Get related posts
$related_sql = "SELECT * FROM blog_posts 
                WHERE status = 'published' 
                AND id != " . $post['id'] . " 
                ORDER BY RAND() 
                LIMIT 3";
$related_result = mysqli_query($link, $related_sql);
$related_posts = [];
if ($related_result) {
    while ($row = mysqli_fetch_assoc($related_result)) {
        $related_posts[] = $row;
    }
}
?>
<!DOCTYPE html>
<?php
// --- Build both language versions upfront ---
// Google always crawls with English Accept-Language, so both versions must be
// present in the HTML simultaneously. CSS+JS toggle which one is visible to users.
$zhAvailable = !empty($post['content_zh']) && !empty($post['translation_checked']);

$enContent = [
    'title'   => $post['title'],
    'content' => $post['content'],
    'excerpt' => $post['excerpt'] ?: substr(strip_tags($post['content']), 0, 160),
];
$zhContent = $zhAvailable ? [
    'title'   => !empty($post['title_zh'])   ? $post['title_zh']   : $post['title'],
    'content' => $post['content_zh'],
    'excerpt' => !empty($post['excerpt_zh']) ? $post['excerpt_zh'] : substr(strip_tags($post['content_zh']), 0, 160),
] : $enContent;

// Active language for user-visible content (does not affect what Google crawls)
$isZh     = ($current_lang === 'zh');
$localized = $isZh ? $zhContent : $enContent;

// <title> and meta description: include Chinese first (priority language)
$metaTitle = $zhAvailable
    ? $zhContent['title'] . ' | ' . $enContent['title']
    : $enContent['title'];
$metaDesc = $zhAvailable ? $zhContent['excerpt'] : $enContent['excerpt'];
?>
<html lang="<?php echo $zhAvailable ? 'zh-Hant-TW' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bilingual title so Google indexes both language keyword sets -->
    <title><?php echo htmlspecialchars($metaTitle); ?> - <?php echo t('blog_title', 'Catch Jiu Jitsu Blog'); ?></title>
    <link rel="icon" type="image/png" href="favicon.png">
    <meta name="description" content="<?php echo htmlspecialchars($metaDesc); ?>">
    <!-- Always include Chinese keywords — Google reads these regardless of render language -->
    <meta name="keywords" content="高雄巴西柔術, 高雄兒童巴西柔術, 高雄柔術, 高雄兒童武術, 兒童巴西柔術, Kaohsiung BJJ, kids BJJ Kaohsiung, Brazilian Jiu Jitsu Kaohsiung, Catch Jiu Jitsu">

    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($post_canonical_url, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- hreflang: same URL serves both languages -->
    <link rel="alternate" hreflang="en"        href="<?php echo htmlspecialchars($post_canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW"     href="<?php echo htmlspecialchars($post_canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($post_canonical_url, ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Geo tags -->
    <meta name="geo.region"    content="TW-KHH">
    <meta name="geo.placename" content="Kaohsiung, Taiwan">

    <?php
    require_once 'seo_helper.php';

    $postImage = !empty($post['featured_image'])
        ? (preg_match('/^https?:\/\//i', $post['featured_image'])
            ? $post['featured_image']
            : SITE_URL . '/' . ltrim($post['featured_image'], '/'))
        : SITE_URL . '/logo.png';
    $postUrl = $post_canonical_url;

    outputSEOTags($metaTitle . ' - Catch Jiu Jitsu Blog', $metaDesc, $postImage, $postUrl, 'article');

    // Article JSON-LD — headline uses Chinese title so Google's zh-TW index gets the right signal
    $articleSchema = [
        '@context'         => 'https://schema.org',
        '@type'            => 'Article',
        'headline'         => $zhAvailable ? $zhContent['title'] : $enContent['title'],
        'alternativeHeadline' => $zhAvailable ? $enContent['title'] : null,
        'description'      => $metaDesc,
        'inLanguage'       => $zhAvailable ? 'zh-Hant-TW' : 'en',
        'image'            => $postImage,
        'url'              => $postUrl,
        'datePublished'    => date('c', strtotime($post['created_at'])),
        'dateModified'     => date('c', strtotime($post['updated_at'] ?: $post['created_at'])),
        'author'           => ['@type' => 'Organization', 'name' => 'Catch Jiu Jitsu', 'url' => 'https://catchjj.com'],
        'publisher'        => [
            '@type' => 'Organization',
            'name'  => 'Catch Jiu Jitsu',
            'logo'  => ['@type' => 'ImageObject', 'url' => SITE_URL . '/logo.png'],
        ],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $postUrl],
        'about'            => [
            '@type'         => 'SportsActivityLocation',
            'name'          => 'Catch Jiu Jitsu',
            'alternateName' => 'Catch 巴西柔術',
            'address'       => ['@type' => 'PostalAddress', 'addressLocality' => '高雄市前金區', 'addressRegion' => 'Kaohsiung City', 'addressCountry' => 'TW'],
        ],
    ];
    outputStructuredData($articleSchema);
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: #08080a;
            line-height: 1.6;
            color: #e2e8f0;
            min-height: 100vh;
        }

        /* Nav (shared with blog listing) */
        #navbar { background: rgba(8,8,10,.92) !important; border-bottom: 1px solid rgba(255,255,255,.06) !important; position: sticky; top: 0; z-index: 40; backdrop-filter: blur(12px); }
        #navbar a, #navbar button { text-decoration: none !important; cursor: pointer; font-family: 'Inter', sans-serif; }
        .nav-link-dark { padding: 5px 10px; border-radius: 7px; font-size: 13px; font-weight: 500; color: #64748b; transition: all .15s; text-decoration: none; white-space: nowrap; }
        .nav-link-dark:hover { color: #e2e8f0; background: rgba(255,255,255,.05); }
        .nav-link-dark.active { color: #fff; background: rgba(124,58,237,.15); }
        .lang-btn-dark { padding: 4px 10px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; background: none; border: none; color: #64748b; }
        .lang-btn-dark.active-lang { color: #a78bfa; font-weight: 700; }

        .back-link {
            display: inline-block;
            margin: 30px 0 20px 0;
            color: #a78bfa;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
        }

        .back-link:hover {
            color: #c4b5fd;
        }
        
        /* Article Container */
        .article-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px 60px 20px;
        }
        
        /* Featured Image */
        .featured-image {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        /* Article Header */
        .article-header {
            margin-bottom: 30px;
        }
        
        .article-title {
            font-size: 48px;
            font-weight: 900;
            color: #fff;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .article-meta {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            color: #6b7280;
            font-size: 16px;
        }
        
        .article-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .article-author {
            font-weight: 700;
            color: #a78bfa;
        }
        
        /* Article Tags */
        .article-tags {
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .article-tag {
            background: rgba(124,58,237,.12);
            color: #a78bfa;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid rgba(124,58,237,.2);
        }

        .article-tag:hover {
            background: rgba(124,58,237,.25);
        }
        
        /* Article Categories - comma-separated text */
        .article-categories {
            margin-top: 20px;
            font-size: 14px;
        }
        
        /* Article Content */
        .article-content {
            background: #111115;
            border: 1px solid rgba(255,255,255,.06);
            padding: 50px;
            border-radius: 15px;
            font-size: 18px;
            line-height: 1.8;
            margin-bottom: 50px;
            color: #cbd5e1;
        }

        .article-content h1,
        .article-content h2,
        .article-content h3,
        .article-content h4,
        .article-content h5,
        .article-content h6 {
            margin: 30px 0 15px 0;
            color: #f1f5f9;
            font-weight: 700;
        }
        
        .article-content h1 { font-size: 36px; }
        .article-content h2 { font-size: 32px; }
        .article-content h3 { font-size: 28px; }
        .article-content h4 { font-size: 24px; }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .article-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 25px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .article-content iframe {
            width: 100%;
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 25px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: block;
        }
        
        /* Ensure video iframes maintain aspect ratio */
        .article-content iframe[src*="youtube"],
        .article-content iframe[src*="vimeo"],
        .article-content iframe[src*="embed"] {
            aspect-ratio: 16 / 9;
            height: auto;
        }
        
        .article-content a {
            color: #a78bfa;
            text-decoration: none;
            border-bottom: 2px solid transparent;
            transition: border-color 0.3s;
        }

        .article-content a:hover {
            border-bottom-color: #a78bfa;
        }
        
        .article-content ul,
        .article-content ol {
            margin: 20px 0 20px 30px;
        }
        
        .article-content li {
            margin-bottom: 10px;
        }
        
        .article-content blockquote {
            border-left: 4px solid #7c3aed;
            margin: 25px 0;
            font-style: italic;
            color: #94a3b8;
            background: rgba(255,255,255,.03);
            padding: 20px;
            border-radius: 8px;
        }

        .article-content code {
            background: rgba(255,255,255,.06);
            color: #e2e8f0;
            padding: 3px 8px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 16px;
        }
        
        .article-content pre {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            margin: 25px 0;
        }
        
        .article-content pre code {
            background: transparent;
            padding: 0;
            color: #f8f8f2;
        }
        
        /* Related Posts */
        .related-posts {
            margin-top: 60px;
        }
        
        .related-posts h3 {
            font-size: 32px;
            margin-bottom: 30px;
            color: #fff;
            font-weight: 900;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .related-card {
            background: #111115;
            border: 1px solid rgba(255,255,255,.06);
            border-radius: 14px;
            overflow: hidden;
            transition: all .25s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .related-card:hover {
            transform: translateY(-4px);
            border-color: rgba(124,58,237,.3);
            box-shadow: 0 8px 32px rgba(0,0,0,.4);
        }

        .related-card-image {
            width: 100%;
            height: 150px;
            background: linear-gradient(135deg, #1e1040 0%, #2d1b69 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a78bfa;
            font-size: 40px;
        }
        
        .related-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .related-card-content {
            padding: 20px;
        }
        
        .related-card-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #e2e8f0;
        }

        .related-card-date {
            font-size: 14px;
            color: #6b7280;
        }
        
        /* Bilingual content toggling
           Both .bi-zh and .bi-en are always in the DOM so Google reads both.
           CSS shows only the active language to human visitors. */
        body.lang-zh .bi-en { display: none; }
        body.lang-zh .bi-zh { display: block; }
        body.lang-en .bi-zh { display: none; }
        body.lang-en .bi-en { display: block; }
        /* For inline spans (e.g. h1) use inline instead of block */
        body.lang-zh h1 .bi-en { display: none; }
        body.lang-zh h1 .bi-zh { display: inline; }
        body.lang-en h1 .bi-zh { display: none; }
        body.lang-en h1 .bi-en { display: inline; }

        /* Footer */
        .footer {
            background: #0a0a0e;
            border-top: 1px solid rgba(255,255,255,.06);
            color: #4b5563;
            text-align: center;
            padding: 30px 20px;
            margin-top: 60px;
        }

        @media (max-width: 768px) {
            .blog-member-nav .member-nav-links { display: none !important; }
            .blog-member-nav #mobile-menu-button { display: block !important; }
            .article-title { font-size: 32px; }
            .article-content { padding: 30px 20px; font-size: 16px; }
            .article-content iframe { width: 100%; margin-left: 0; margin-right: 0; }
            .related-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .article-content iframe { width: 100%; max-width: 100%; margin: 20px 0; }
        }
        
        /* Comments Section */
        .comments-section {
            margin-top: 60px;
            padding-top: 40px;
            border-top: 1px solid rgba(255,255,255,.08);
        }

        .comments-title {
            font-size: 28px;
            font-weight: 900;
            color: #fff;
            margin-bottom: 30px;
        }

        .comment-form-container {
            background: #111115;
            border: 1px solid rgba(255,255,255,.06);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .comment-form-header {
            margin-bottom: 15px;
            font-weight: 600;
            color: #e2e8f0;
        }

        .comment-textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            resize: vertical;
            transition: border-color 0.3s;
            background: #0e0e12;
            color: #e2e8f0;
        }

        .comment-textarea:focus {
            outline: none;
            border-color: #7c3aed;
        }
        
        .comment-form-actions {
            margin-top: 15px;
            display: flex;
            justify-content: flex-end;
        }
        
        .comment-submit-btn {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .comment-submit-btn:hover {
            background: #6d28d9;
        }

        .comment-submit-btn:disabled {
            background: #374151;
            cursor: not-allowed;
        }

        .comment-login-prompt {
            background: #111115;
            border: 1px solid rgba(255,255,255,.06);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 30px;
        }

        .comment-login-prompt p {
            margin-bottom: 15px;
            color: #6b7280;
        }

        .login-btn {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .login-btn:hover {
            background: #6d28d9;
        }
        
        .comments-list {
            margin-top: 30px;
        }
        
        .no-comments {
            text-align: center;
            color: #6b7280;
            padding: 40px;
            font-style: italic;
        }

        .comment-item {
            background: #111115;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,.06);
        }

        .comment-reply {
            margin-left: 40px;
            margin-top: 15px;
            background: #0e0e12;
        }
        
        .comment-header {
            margin-bottom: 12px;
        }
        
        .comment-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .comment-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .comment-avatar-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #7c3aed;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }
        
        .comment-author-info {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        
        .comment-author-name {
            font-weight: 600;
            color: #e2e8f0;
        }

        .comment-date {
            font-size: 13px;
            color: #6b7280;
        }

        .comment-body {
            color: #cbd5e1;
            line-height: 1.6;
            margin-bottom: 12px;
        }
        
        .comment-actions {
            margin-top: 12px;
        }
        
        .reply-btn {
            background: none;
            border: none;
            color: #a78bfa;
            font-size: 14px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .reply-btn:hover {
            background: rgba(255,255,255,.05);
        }

        .comment-replies {
            margin-top: 15px;
            padding-left: 20px;
            border-left: 2px solid rgba(255,255,255,.08);
        }
        
        /* Login Modal */
        .login-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .login-modal-content {
            background: #111115;
            border: 1px solid rgba(255,255,255,.08);
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        }

        .login-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .login-modal-header h3 {
            margin: 0;
            font-size: 24px;
            color: #fff;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            color: #6b7280;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            color: #e2e8f0;
        }
        
        .modal-login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 600;
            color: #94a3b8;
        }

        .form-group input {
            padding: 12px;
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
            background: #0e0e12;
            color: #e2e8f0;
        }

        .form-group input:focus {
            outline: none;
            border-color: #7c3aed;
        }

        .login-error {
            background: rgba(239,68,68,.15);
            color: #fca5a5;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }

        .login-submit-btn {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }

        .login-submit-btn:hover {
            background: #6d28d9;
        }

        .login-submit-btn:disabled {
            background: #374151;
            cursor: not-allowed;
        }
        
        @media (max-width: 768px) {
            .comment-reply {
                margin-left: 20px;
            }
            
            .login-modal-content {
                width: 95%;
                padding: 20px;
            }
        }
    </style>
</head>
<body class="lang-<?php echo $isZh ? 'zh' : 'en'; ?>">

<?php include __DIR__ . '/includes/blog_site_nav.php'; ?>

    <div class="article-container">
        <a href="blog.php" class="back-link">← <?php echo t('back_to_blog', 'Back to Blog'); ?></a>
        
        <?php if ($post['featured_image']): ?>
            <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                 alt="<?php echo htmlspecialchars($localized['title']); ?>" 
                 class="featured-image">
        <?php endif; ?>
        
        <div class="article-header">
            <h1 class="article-title">
                <?php if ($zhAvailable): ?>
                    <span class="bi-zh" lang="zh-Hant"><?php echo htmlspecialchars($zhContent['title']); ?></span>
                    <span class="bi-en" lang="en"><?php echo htmlspecialchars($enContent['title']); ?></span>
                <?php else: ?>
                    <?php echo htmlspecialchars($enContent['title']); ?>
                <?php endif; ?>
            </h1>
            
            <div class="article-meta">
                <?php if ($post['author_name']): ?>
                    <div class="article-meta-item">
                        <span>✍️</span>
                        <span class="article-author"><?php echo t('by', 'By'); ?> <?php echo htmlspecialchars($post['author_name']); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="article-meta-item">
                    <span>📅</span>
                    <span><?php echo t('published_on', 'Published on'); ?> <?php echo formatDate($post['published_at'] ?? $post['created_at']); ?></span>
                </div>
                
                <div class="article-meta-item">
                    <span>👁️</span>
                    <span><?php echo formatNumber($post['views']); ?> <?php echo t('views', 'views'); ?></span>
                </div>
            </div>
            
            <?php if (!empty($post['categories'])): ?>
                <div class="article-categories">
                    <?php echo htmlspecialchars($post['categories']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($post['tags'])): ?>
                <div class="article-tags">
                    <?php 
                    $post_tags = explode(',', $post['tags']);
                    foreach ($post_tags as $tag): 
                        if (!empty(trim($tag))): ?>
                            <span class="article-tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                        <?php endif; 
                    endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="article-content">
            <?php if ($zhAvailable): ?>
                <!-- Both language versions are always in the DOM.
                     Google reads both; CSS shows only the active one to users. -->
                <div class="bi-zh" lang="zh-Hant"><?php echo $zhContent['content']; ?></div>
                <div class="bi-en" lang="en"><?php echo $enContent['content']; ?></div>
            <?php else: ?>
                <?php echo $enContent['content']; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($related_posts)): ?>
            <div class="related-posts">
                <h3><?php echo t('related_posts', 'Related Posts'); ?></h3>
                <div class="related-grid">
                    <?php foreach ($related_posts as $related): 
                        $related_localized = getLocalizedPostContent($related);
                    ?>
                        <a href="blog_post.php?slug=<?php echo urlencode($related['slug']); ?>" class="related-card">
                            <div class="related-card-image">
                                <?php if ($related['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($related['featured_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($related_localized['title']); ?>">
                                <?php else: ?>
                                    📄
                                <?php endif; ?>
                            </div>
                            <div class="related-card-content">
                                <div class="related-card-title">
                                    <?php echo htmlspecialchars($related_localized['title']); ?>
                                </div>
                                <div class="related-card-date">
                                    <?php echo formatDate($related['published_at'] ?? $related['created_at']); ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Comments Section -->
        <div class="comments-section">
            <h3 class="comments-title"><?php echo t('comments', 'Comments'); ?> (<?php echo count($comments); ?>)</h3>
            
            <?php if ($is_logged_in): ?>
                <!-- Comment Form for Logged-in Users -->
                <div class="comment-form-container">
                    <form id="comment-form" class="comment-form">
                        <div class="comment-form-header">
                            <span><?php echo t('post_comment', 'Post a comment'); ?></span>
                        </div>
                        <textarea 
                            id="comment-text" 
                            name="comment" 
                            class="comment-textarea" 
                            placeholder="<?php echo t('write_comment', 'Write your comment here...'); ?>" 
                            required></textarea>
                        <div class="comment-form-actions">
                            <button type="submit" class="comment-submit-btn"><?php echo t('submit_comment', 'Submit Comment'); ?></button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <!-- Login Prompt for Non-logged-in Users -->
                <div class="comment-login-prompt">
                    <p><?php echo t('login_to_comment', 'Please log in to post a comment.'); ?></p>
                    <button id="show-login-modal" class="login-btn"><?php echo t('log_in', 'Log In'); ?></button>
                </div>
            <?php endif; ?>
            
            <!-- Comments List -->
            <div id="comments-list" class="comments-list">
                <?php if (empty($comments)): ?>
                    <p class="no-comments"><?php echo t('no_comments', 'No comments yet. Be the first to comment!'); ?></p>
                <?php else: ?>
                    <?php 
                    // Organize comments into parent and replies
                    $parent_comments = [];
                    $replies = [];
                    foreach ($comments as $comment) {
                        if ($comment['parent_comment_id'] === null) {
                            $parent_comments[] = $comment;
                        } else {
                            if (!isset($replies[$comment['parent_comment_id']])) {
                                $replies[$comment['parent_comment_id']] = [];
                            }
                            $replies[$comment['parent_comment_id']][] = $comment;
                        }
                    }
                    
                    foreach ($parent_comments as $comment): 
                    ?>
                        <div class="comment-item" data-comment-id="<?php echo $comment['id']; ?>">
                            <div class="comment-header">
                                <div class="comment-author">
                                    <?php if ($comment['profile_picture_url']): ?>
                                        <img src="<?php echo htmlspecialchars($comment['profile_picture_url']); ?>" alt="<?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?>" class="comment-avatar">
                                    <?php else: ?>
                                        <div class="comment-avatar-placeholder"><?php echo strtoupper(substr($comment['first_name'], 0, 1) . substr($comment['last_name'], 0, 1)); ?></div>
                                    <?php endif; ?>
                                    <div class="comment-author-info">
                                        <span class="comment-author-name"><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?></span>
                                        <span class="comment-date"><?php echo formatDate($comment['created_at']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="comment-body">
                                <p><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                            </div>
                            <?php if ($is_logged_in): ?>
                                <div class="comment-actions">
                                    <button class="reply-btn" data-parent-id="<?php echo $comment['id']; ?>"><?php echo t('reply', 'Reply'); ?></button>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Replies -->
                            <?php if (isset($replies[$comment['id']])): ?>
                                <div class="comment-replies">
                                    <?php foreach ($replies[$comment['id']] as $reply): ?>
                                        <div class="comment-item comment-reply" data-comment-id="<?php echo $reply['id']; ?>">
                                            <div class="comment-header">
                                                <div class="comment-author">
                                                    <?php if ($reply['profile_picture_url']): ?>
                                                        <img src="<?php echo htmlspecialchars($reply['profile_picture_url']); ?>" alt="<?php echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']); ?>" class="comment-avatar">
                                                    <?php else: ?>
                                                        <div class="comment-avatar-placeholder"><?php echo strtoupper(substr($reply['first_name'], 0, 1) . substr($reply['last_name'], 0, 1)); ?></div>
                                                    <?php endif; ?>
                                                    <div class="comment-author-info">
                                                        <span class="comment-author-name"><?php echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']); ?></span>
                                                        <span class="comment-date"><?php echo formatDate($reply['created_at']); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="comment-body">
                                                <p><?php echo nl2br(htmlspecialchars($reply['comment_text'])); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Login Modal -->
    <div id="login-modal" class="login-modal" style="display: none;">
        <div class="login-modal-content">
            <div class="login-modal-header">
                <h3><?php echo t('log_in', 'Log In'); ?></h3>
                <button class="close-modal" id="close-login-modal">&times;</button>
            </div>
            <form id="modal-login-form" class="modal-login-form">
                <div id="login-error" class="login-error" style="display: none;"></div>
                <div class="form-group">
                    <label for="modal-email"><?php echo t('email', 'Email'); ?></label>
                    <input type="email" id="modal-email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="modal-password"><?php echo t('password', 'Password'); ?></label>
                    <input type="password" id="modal-password" name="password" required>
                </div>
                <button type="submit" class="login-submit-btn"><?php echo t('log_in', 'Log In'); ?></button>
            </form>
        </div>
    </div>
    
    <div class="footer">
        <p>&copy; <?php echo date('Y'); ?> Catch Jiu Jitsu. All rights reserved.</p>
    </div>
    <?php
    // Output Article Schema for SEO
    if (file_exists('seo_helper.php')) {
        if (!empty($post['featured_image'])) {
            $articleImage = preg_match('/^https?:\/\//i', $post['featured_image'])
                ? $post['featured_image']
                : SITE_URL . '/' . ltrim($post['featured_image'], '/');
        } else {
            $articleImage = SITE_URL . '/logo.png';
        }
        $articleUrl = $post_canonical_url;
        $publishedDate = !empty($post['published_at']) ? date('c', strtotime($post['published_at'])) : date('c', strtotime($post['created_at']));
        $modifiedDate = !empty($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : $publishedDate;
        
        $articleSchema = getArticleSchema(
            $localized['title'],
            $postDescription,
            $post['author_name'] ?? 'Catch Jiu Jitsu',
            $publishedDate,
            $modifiedDate,
            $articleImage,
            $articleUrl
        );
        
        outputStructuredData($articleSchema);
    }
    ?>
    
    <script>
    const postId = <?php echo $post['id']; ?>;
    const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    
    // Login Modal
    const loginModal = document.getElementById('login-modal');
    const showLoginBtn = document.getElementById('show-login-modal');
    const closeLoginBtn = document.getElementById('close-login-modal');
    const modalLoginForm = document.getElementById('modal-login-form');
    const loginError = document.getElementById('login-error');
    
    if (showLoginBtn) {
        showLoginBtn.addEventListener('click', () => {
            loginModal.style.display = 'flex';
        });
    }
    
    if (closeLoginBtn) {
        closeLoginBtn.addEventListener('click', () => {
            loginModal.style.display = 'none';
            loginError.style.display = 'none';
        });
    }
    
    // Close modal when clicking outside
    if (loginModal) {
        loginModal.addEventListener('click', (e) => {
            if (e.target === loginModal) {
                loginModal.style.display = 'none';
                if (loginError) loginError.style.display = 'none';
            }
        });
    }
    
    // Login Form Submission
    if (modalLoginForm) {
        modalLoginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const email = document.getElementById('modal-email').value;
            const password = document.getElementById('modal-password').value;
            const submitBtn = modalLoginForm.querySelector('.login-submit-btn');
            
            submitBtn.disabled = true;
            if (loginError) loginError.style.display = 'none';
            
            try {
                const response = await fetch('/api/login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    credentials: 'include',
                    body: JSON.stringify({ email, password })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Login successful - reload page to show comment form
                    window.location.reload();
                } else {
                    if (loginError) {
                        loginError.textContent = data.message || 'Login failed. Please try again.';
                        loginError.style.display = 'block';
                    }
                    submitBtn.disabled = false;
                }
            } catch (error) {
                if (loginError) {
                    loginError.textContent = 'An error occurred. Please try again.';
                    loginError.style.display = 'block';
                }
                submitBtn.disabled = false;
            }
        });
    }
    
    // Comment Form Submission
    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const commentText = document.getElementById('comment-text').value.trim();
            const submitBtn = commentForm.querySelector('.comment-submit-btn');
            
            if (!commentText) {
                alert('Please enter a comment');
                return;
            }
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Posting...';
            
            try {
                const response = await fetch('api/blog_comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    credentials: 'include',
                    body: JSON.stringify({
                        post_id: postId,
                        comment_text: commentText,
                        parent_comment_id: null
                    })
                });
                
                // Check if response is OK
                if (!response.ok) {
                    const errorText = await response.text();
                    let errorMessage = 'Failed to post comment. Please try again.';
                    try {
                        const errorData = JSON.parse(errorText);
                        errorMessage = errorData.message || errorMessage;
                    } catch (e) {
                        console.error('Error response:', errorText);
                    }
                    alert(errorMessage);
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Comment';
                    return;
                }
                
                const data = await response.json();
                
                if (data.success) {
                    // Clear form
                    document.getElementById('comment-text').value = '';
                    
                    // Reload page to show new comment
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to post comment. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Comment';
                }
            } catch (error) {
                console.error('Comment submission error:', error);
                alert('An error occurred: ' + (error.message || 'Please try again.'));
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Comment';
            }
        });
    }
    
    // Reply Functionality
    document.querySelectorAll('.reply-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const parentId = this.getAttribute('data-parent-id');
            const commentItem = this.closest('.comment-item');
            
            // Check if reply form already exists
            let replyForm = commentItem.querySelector('.reply-form');
            
            if (replyForm) {
                replyForm.remove();
                return;
            }
            
            // Create reply form
            replyForm = document.createElement('div');
            replyForm.className = 'reply-form';
            replyForm.style.marginTop = '15px';
            replyForm.innerHTML = `
                <form class="comment-form">
                    <textarea class="comment-textarea" placeholder="Write your reply..." required></textarea>
                    <div class="comment-form-actions">
                        <button type="button" class="cancel-reply-btn" style="background: #374151; margin-right: 10px; color: #e2e8f0; border: none; padding: 12px 24px; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer;">Cancel</button>
                        <button type="submit" class="comment-submit-btn">Post Reply</button>
                    </div>
                </form>
            `;
            
            // Insert after comment body
            const commentBody = commentItem.querySelector('.comment-body');
            commentBody.parentNode.insertBefore(replyForm, commentBody.nextSibling);
            
            // Handle cancel
            replyForm.querySelector('.cancel-reply-btn').addEventListener('click', () => {
                replyForm.remove();
            });
            
            // Handle submit
            replyForm.querySelector('form').addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const replyText = replyForm.querySelector('textarea').value.trim();
                const submitBtn = replyForm.querySelector('.comment-submit-btn');
                
                if (!replyText) {
                    alert('Please enter a reply');
                    return;
                }
                
                submitBtn.disabled = true;
                submitBtn.textContent = 'Posting...';
                
                try {
                    const response = await fetch('api/blog_comment.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        credentials: 'include',
                        body: JSON.stringify({
                            post_id: postId,
                            comment_text: replyText,
                            parent_comment_id: parentId
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        // Reload page to show new reply
                        window.location.reload();
                    } else {
                        alert(data.message || 'Failed to post reply. Please try again.');
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Post Reply';
                    }
                } catch (error) {
                    alert('An error occurred. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Post Reply';
                }
            });
        });
    });
    </script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        function setLangButtonState(lang) {
            const isEn = lang === 'en';
            const langEn = document.getElementById('lang-en-desktop');
            const langZh = document.getElementById('lang-zh-desktop');
            if (langEn) {
                langEn.classList.toggle('active-lang', isEn);
                langEn.classList.toggle('font-bold', isEn);
                langEn.classList.toggle('text-violet-400', isEn);
            }
            if (langZh) {
                langZh.classList.toggle('active-lang', !isEn);
                langZh.classList.toggle('font-bold', !isEn);
                langZh.classList.toggle('text-violet-400', !isEn);
            }
        }

        function switchLanguage(lang) {
            document.body.className = 'lang-' + lang;
            setLangButtonState(lang);
            const url = new URL(window.location.href);
            url.searchParams.set('lang', lang);
            fetch(url.toString()).catch(function() {});
        }

        const langEnDesktop = document.getElementById('lang-en-desktop');
        const langZhDesktop = document.getElementById('lang-zh-desktop');
        if (langEnDesktop) langEnDesktop.addEventListener('click', function() { switchLanguage('en'); });
        if (langZhDesktop) langZhDesktop.addEventListener('click', function() { switchLanguage('zh'); });
    });
    </script>
</body>
</html>

