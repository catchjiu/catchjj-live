<?php
/**
 * Delete Blog Post Handler
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Check if the user has admin access (including editor role for blog management)
requireAdminAccess(['admin', 'coach', 'editor']);

// Ensure editors can only access blog-related pages
requireBlogAccessOnly();

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($post_id === 0) {
    header('Location: manage_blog.php?error=Invalid post ID');
    exit();
}

// Get post to delete its image
$sql = "SELECT featured_image FROM blog_posts WHERE id = $post_id";
$result = mysqli_query($link, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $post = mysqli_fetch_assoc($result);
    
    // Delete post from database
    $delete_sql = "DELETE FROM blog_posts WHERE id = $post_id";
    
    if (mysqli_query($link, $delete_sql)) {
        // Delete featured image if exists
        if (!empty($post['featured_image']) && file_exists('../' . $post['featured_image'])) {
            unlink('../' . $post['featured_image']);
        }
        
        header('Location: manage_blog.php?success=1&action=deleted');
    } else {
        header('Location: manage_blog.php?error=Failed to delete post');
    }
} else {
    header('Location: manage_blog.php?error=Post not found');
}

exit();
?>

