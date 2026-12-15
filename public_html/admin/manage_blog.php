<?php
/**
 * Blog Management Interface
 * Admin interface for creating, editing, and managing blog posts
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Check if the user has admin access (including editor role for blog management)
requireAdminAccess(['admin', 'coach', 'editor']);

// Ensure editors can only access blog-related pages
requireBlogAccessOnly();

// Get filter parameters
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search_filter = isset($_GET['search']) ? $_GET['search'] : '';

// Build query with filters
$sql = "SELECT bp.*, 
        GROUP_CONCAT(bc.name SEPARATOR ', ') as categories,
        GROUP_CONCAT(bc.slug SEPARATOR ', ') as category_slugs
        FROM blog_posts bp
        LEFT JOIN blog_post_categories bpc ON bp.id = bpc.post_id
        LEFT JOIN blog_categories bc ON bpc.category_id = bc.id";

$where_conditions = [];
$params = [];

if ($category_filter) {
    $where_conditions[] = "bc.slug = ?";
    $params[] = $category_filter;
}

if ($search_filter) {
    $where_conditions[] = "(bp.title LIKE ? OR bp.title_zh LIKE ? OR bp.content LIKE ? OR bp.content_zh LIKE ?)";
    $search_term = "%$search_filter%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

$sql .= " GROUP BY bp.id ORDER BY bp.created_at DESC";

// Prepare and execute query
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
        $posts[] = $row;
    }
}

// Get all categories for filter dropdown
$categories_sql = "SELECT * FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($link, $categories_sql);
$categories = [];
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Blog Posts - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            font-size: 32px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
        }
        
        .content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        .posts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .post-card {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .post-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .post-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }
        
        .post-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .post-content {
            padding: 20px;
        }
        
        .post-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .post-meta {
            font-size: 12px;
            color: #999;
            margin-bottom: 15px;
        }
        
        .post-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .status-published {
            background: #d4edda;
            color: #155724;
        }
        
        .status-draft {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-archived {
            background: #f8d7da;
            color: #721c24;
        }
        
        .post-actions {
            display: flex;
            gap: 10px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .empty-state h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
        
        .filters {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            min-width: 150px;
        }
        
        .filter-group input[type="text"] {
            min-width: 200px;
        }
        
        .btn-filter {
            background: #28a745;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
            margin-top: 20px;
        }
        
        .btn-clear {
            background: #6c757d;
            color: white;
            padding: 8px 20px;
            font-size: 14px;
            margin-top: 20px;
        }
        
        .category-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }
        
        .category-tag {
            background: #e9ecef;
            color: #495057;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        /* Post Tags */
        .post-tags {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .post-tag {
            background: #f1f3f4;
            color: #5f6368;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s;
            border: 1px solid #e8eaed;
        }
        
        .post-tag:hover {
            background: #e8f0fe;
            color: #1a73e8;
            border-color: #1a73e8;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (shouldShowDashboardLink()): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <a href="admin_dashboard.php" class="back-link">← <span data-en="Back to Dashboard" data-zh="返回仪表盘">Back to Dashboard</span></a>
            <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn" style="background:#f3f4f6;border:1px solid #d1d5db;color:#374151;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;">中文</button>
        </div>
        <?php endif; ?>
        
        <div class="header">
            <h1>📝 <span data-en="Blog Management" data-zh="博客管理">Blog Management</span></h1>
            <a href="create_blog_post.php" class="btn btn-primary"><span data-en="+ New Blog Post" data-zh="+ 新建博客文章">+ New Blog Post</span></a>
        </div>
        
        <div class="content">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    $action = $_GET['action'] ?? 'saved';
                    if ($action === 'created') {
                        echo '✅ Blog post created successfully!';
                    } elseif ($action === 'updated') {
                        echo '✅ Blog post updated successfully!';
                    } elseif ($action === 'deleted') {
                        echo '✅ Blog post deleted successfully!';
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    ❌ Error: <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Filter Controls -->
            <div class="filters">
                <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap; width: 100%;">
                    <div class="filter-group">
                        <label for="category">Filter by Category:</label>
                        <select name="category" id="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category['slug']); ?>" 
                                        <?php echo ($category_filter === $category['slug']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search">Search Posts:</label>
                        <input type="text" name="search" id="search" 
                               placeholder="Search titles and content..." 
                               value="<?php echo htmlspecialchars($search_filter); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-filter">🔍 Filter</button>
                    <a href="manage_blog.php" class="btn btn-clear">🗑️ Clear</a>
                </form>
            </div>
            
            <?php if (empty($posts)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <h2>No blog posts yet</h2>
                    <p>Create your first blog post to get started</p>
                    <br>
                    <a href="create_blog_post.php" class="btn btn-primary">Create First Post</a>
                </div>
            <?php else: ?>
                <div class="posts-grid">
                    <?php foreach ($posts as $post): ?>
                        <div class="post-card">
                            <div class="post-image">
                                <?php if (!empty($post['featured_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div style="display: none; align-items: center; justify-content: center; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-size: 48px;">
                                        📄
                                    </div>
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; font-size: 48px;">
                                        📄
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="post-content">
                                <div class="post-title"><?php echo htmlspecialchars($post['title']); ?></div>
                                
                                <?php if (!empty($post['categories'])): ?>
                                    <div class="category-tags">
                                        <?php 
                                        $category_names = explode(', ', $post['categories']);
                                        foreach ($category_names as $category_name): 
                                        ?>
                                            <span class="category-tag"><?php echo htmlspecialchars(trim($category_name)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="post-meta">
                                    <?php echo date('M d, Y', strtotime($post['created_at'])); ?> 
                                    <?php if ($post['author_name']): ?>
                                        | By <?php echo htmlspecialchars($post['author_name']); ?>
                                    <?php endif; ?>
                                    | 👁️ <?php echo $post['views']; ?> views
                                </div>
                                
                                <?php if (!empty($post['tags'])): ?>
                                    <div class="post-tags">
                                        <?php 
                                        $post_tags = explode(',', $post['tags']);
                                        foreach ($post_tags as $tag): 
                                            if (!empty(trim($tag))): ?>
                                                <span class="post-tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                            <?php endif; 
                                        endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 10px;">
                                    <span class="post-status status-<?php echo $post['status']; ?>">
                                        <?php echo ucfirst($post['status']); ?>
                                    </span>
                                    <?php if (isset($post['translation_checked']) && $post['translation_checked'] == 1): ?>
                                        <span class="post-status" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
                                            ✓ Translated
                                        </span>
                                    <?php else: ?>
                                        <span class="post-status" style="background: #fff3cd; color: #856404; border: 1px solid #ffc107;">
                                            ⚠ Translation Pending
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="post-actions">
                                    <a href="edit_blog_post.php?id=<?php echo $post['id']; ?>" class="btn btn-edit">Edit</a>
                                    <a href="delete_blog_post.php?id=<?php echo $post['id']; ?>" 
                                       class="btn btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this post?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<script src="admin_i18n.js"></script>
</body>
</html>

