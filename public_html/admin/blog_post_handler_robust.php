<?php
/**
 * Robust Blog Post Handler
 * Handles large content and provides better error messages
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Set longer execution time for large content
set_time_limit(300);
ini_set('memory_limit', '256M');

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Check if content is too large
    $content_length = $_SERVER['CONTENT_LENGTH'] ?? 0;
    $max_post_size = convertToBytes(ini_get('post_max_size'));
    
    if ($content_length > $max_post_size) {
        throw new Exception('Content too large. Maximum allowed: ' . ini_get('post_max_size') . '. Please reduce content size or contact administrator.');
    }
    
    // Get form data with better error handling
    $title = mysqli_real_escape_string($link, trim($_POST['title'] ?? ''));
    $title_zh = mysqli_real_escape_string($link, trim($_POST['title_zh'] ?? ''));
    $excerpt = mysqli_real_escape_string($link, trim($_POST['excerpt'] ?? ''));
    $excerpt_zh = mysqli_real_escape_string($link, trim($_POST['excerpt_zh'] ?? ''));
    $content = $_POST['content'] ?? '';
    $content_zh = $_POST['content_zh'] ?? '';
    $author_name = mysqli_real_escape_string($link, trim($_POST['author_name'] ?? 'Admin'));
    $status = mysqli_real_escape_string($link, $_POST['status'] ?? 'draft');
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $translation_checked = isset($_POST['translation_checked']) && $_POST['translation_checked'] == '1' ? 1 : 0;
    
    // Validate required fields - at least one language must have content
    if (empty($title) && empty($title_zh)) {
        throw new Exception('At least one title (English or Chinese) is required');
    }
    
    if (empty($content) && empty($content_zh)) {
        throw new Exception('At least one content (English or Chinese) is required');
    }
    
    // Use English as fallback if Chinese is empty
    if (empty($title)) {
        $title = $title_zh;
    }
    if (empty($title_zh)) {
        $title_zh = $title;
    }
    if (empty($content)) {
        $content = $content_zh;
    }
    if (empty($content_zh)) {
        $content_zh = $content;
    }
    if (empty($excerpt)) {
        $excerpt = $excerpt_zh;
    }
    if (empty($excerpt_zh)) {
        $excerpt_zh = $excerpt;
    }
    
    // Check content size
    $max_content_size = 2000000; // 2MB limit for total content
    $total_content_size = strlen($content) + strlen($content_zh);
    
    if ($total_content_size > $max_content_size) {
        throw new Exception('Total content too large. Please reduce the amount of text or images. Maximum: 2MB total content.');
    }
    
    // Generate slug from title
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    
    // Check if slug exists
    $slug_check = "SELECT id FROM blog_posts WHERE slug = '$slug'";
    if ($post_id > 0) {
        $slug_check .= " AND id != $post_id";
    }
    $slug_result = mysqli_query($link, $slug_check);
    
    if (mysqli_num_rows($slug_result) > 0) {
        $slug = $slug . '-' . time();
    }
    
    // Handle image upload with size check (optional)
    $featured_image = '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/blog/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                // If can't create directory, continue without image
                $featured_image = '';
            }
        }
        
        if (file_exists($upload_dir)) {
            // Check file size (5MB limit - more generous)
            $file_size = $_FILES['featured_image']['size'];
            if ($file_size > 5242880) { // 5MB
                throw new Exception('Image too large. Maximum size: 5MB');
            }
            
            $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff'];
            
            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('Invalid image format. Allowed: JPG, PNG, GIF, WebP, BMP, TIFF');
            }
            
            // Generate unique filename
            $new_filename = uniqid('blog_', true) . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_path)) {
                $featured_image = 'uploads/blog/' . $new_filename;
            } else {
                // If upload fails, continue without image rather than throwing error
                $featured_image = '';
            }
        }
    }
    
    // Prepare SQL with better error handling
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
                status = '$status',
                translation_checked = $translation_checked";
        
        if (!empty($featured_image)) {
            $sql .= ", featured_image = '$featured_image'";
        }
        
        if ($status === 'published') {
            $sql .= ", published_at = CURRENT_TIMESTAMP";
        }
        
        $sql .= " WHERE id = $post_id";
        
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, 'ss', $content, $content_zh);
        
    } else {
        // Insert new post
        $published_at = ($status === 'published') ? 'CURRENT_TIMESTAMP' : 'NULL';
        
        $sql = "INSERT INTO blog_posts (title, title_zh, slug, content, content_zh, excerpt, excerpt_zh, featured_image, author_name, status, translation_checked, published_at) 
                VALUES ('$title', '$title_zh', '$slug', ?, ?, '$excerpt', '$excerpt_zh', '$featured_image', '$author_name', '$status', $translation_checked, $published_at)";
        
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            throw new Exception('Database prepare error: ' . mysqli_error($link));
        }
        
        mysqli_stmt_bind_param($stmt, 'ss', $content, $content_zh);
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Database error: ' . mysqli_error($link));
    }
    
    $final_post_id = ($post_id > 0) ? $post_id : mysqli_insert_id($link);
    
    // Handle categories
    if (isset($_POST['categories']) && is_array($_POST['categories'])) {
        // First, remove existing categories for this post
        $delete_categories_sql = "DELETE FROM blog_post_categories WHERE post_id = ?";
        $delete_stmt = mysqli_prepare($link, $delete_categories_sql);
        if ($delete_stmt) {
            mysqli_stmt_bind_param($delete_stmt, "i", $final_post_id);
            mysqli_stmt_execute($delete_stmt);
            mysqli_stmt_close($delete_stmt);
        }
        
        // Insert new categories
        $category_sql = "INSERT INTO blog_post_categories (post_id, category_id) VALUES (?, ?)";
        $category_stmt = mysqli_prepare($link, $category_sql);
        
        if ($category_stmt) {
            foreach ($_POST['categories'] as $category_id) {
                $category_id = (int)$category_id;
                if ($category_id > 0) {
                    mysqli_stmt_bind_param($category_stmt, "ii", $final_post_id, $category_id);
                    mysqli_stmt_execute($category_stmt);
                }
            }
            mysqli_stmt_close($category_stmt);
        }
    }
    
    // Success response
    $response['success'] = true;
    $response['message'] = 'Blog post ' . ($post_id > 0 ? 'updated' : 'created') . ' successfully!';
    $response['post_id'] = $final_post_id;
    
    // Redirect to manage page
    header('Location: manage_blog.php?success=1&action=' . ($post_id > 0 ? 'updated' : 'created'));
    exit();
    
} catch (Exception $e) {
    error_log("Blog post handler error: " . $e->getMessage());
    
    // Return to form with error
    $error_message = urlencode($e->getMessage());
    $referer = $_SERVER['HTTP_REFERER'] ?? 'manage_blog.php';
    header("Location: $referer?error=$error_message");
    exit();
}

function convertToBytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    $val = (int)$val;
    
    switch($last) {
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    }
    
    return $val;
}
?>
