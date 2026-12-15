<?php
/**
 * Blog Post Handler
 * Processes blog post creation and editing
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get form data
    $title = mysqli_real_escape_string($link, trim($_POST['title'] ?? ''));
    $title_zh = mysqli_real_escape_string($link, trim($_POST['title_zh'] ?? ''));
    $excerpt = mysqli_real_escape_string($link, trim($_POST['excerpt'] ?? ''));
    $excerpt_zh = mysqli_real_escape_string($link, trim($_POST['excerpt_zh'] ?? ''));
    $content = $_POST['content'] ?? '';
    $content_zh = $_POST['content_zh'] ?? '';
    $author_name = mysqli_real_escape_string($link, trim($_POST['author_name'] ?? 'Admin'));
    $status = mysqli_real_escape_string($link, $_POST['status'] ?? 'draft');
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    
    // Validate
    if (empty($title)) {
        throw new Exception('Title is required');
    }
    
    if (empty($content)) {
        throw new Exception('Content is required');
    }
    
    // Generate slug from title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    
    // Check if slug exists (for new posts or different posts)
    $slug_check = "SELECT id FROM blog_posts WHERE slug = '$slug'";
    if ($post_id > 0) {
        $slug_check .= " AND id != $post_id";
    }
    $slug_result = mysqli_query($link, $slug_check);
    
    if (mysqli_num_rows($slug_result) > 0) {
        // Slug exists, add number
        $slug = $slug . '-' . time();
    }
    
    // Handle image upload
    $featured_image = '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/blog/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception('Invalid image format. Allowed: JPG, PNG, GIF, WebP');
        }
        
        // Generate unique filename
        $new_filename = uniqid('blog_', true) . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_path)) {
            $featured_image = 'uploads/blog/' . $new_filename;
        }
    }
    
    // Prepare SQL
    if ($post_id > 0) {
        // Update existing post
        $sql = "UPDATE blog_posts SET 
                title = '$title',
                title_zh = '$title_zh',
                slug = '$slug',
                content = ?,
                content_zh = ?,
                excerpt = '$excerpt',
                excerpt_zh = '$excerpt_zh',
                author_name = '$author_name',
                status = '$status'";
        
        if (!empty($featured_image)) {
            $sql .= ", featured_image = '$featured_image'";
        }
        
        if ($status === 'published') {
            $sql .= ", published_at = CURRENT_TIMESTAMP";
        }
        
        $sql .= " WHERE id = $post_id";
        
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $content, $content_zh);
        
    } else {
        // Insert new post
        $published_at = ($status === 'published') ? 'CURRENT_TIMESTAMP' : 'NULL';
        
        $sql = "INSERT INTO blog_posts (title, title_zh, slug, content, content_zh, excerpt, excerpt_zh, featured_image, author_name, status, published_at) 
                VALUES ('$title', '$title_zh', '$slug', ?, ?, '$excerpt', '$excerpt_zh', '$featured_image', '$author_name', '$status', $published_at)";
        
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, 'ss', $content, $content_zh);
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Database error: ' . mysqli_error($link));
    }
    
    $final_post_id = ($post_id > 0) ? $post_id : mysqli_insert_id($link);
    
    // Redirect to manage page
    header('Location: manage_blog.php?success=1&action=' . ($post_id > 0 ? 'updated' : 'created'));
    exit();
    
} catch (Exception $e) {
    error_log("Blog post handler error: " . $e->getMessage());
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'manage_blog.php') . '?error=' . urlencode($e->getMessage()));
    exit();
}
?>

