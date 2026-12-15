<?php
/**
 * API Endpoint: Blog Comments
 * Handles adding comments to blog posts
 */

// Start session
session_start();

// Include database configuration
require_once __DIR__ . '/../db_config.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['id']) || empty($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to post a comment']);
    exit;
}

$user_id = $_SESSION['id'];

try {
    if (!$link) {
        throw new Exception('Database connection not available');
    }

    // Get JSON data
    $data = json_decode(file_get_contents('php://input'), true);
    
    $post_id = isset($data['post_id']) ? intval($data['post_id']) : 0;
    $comment_text = isset($data['comment_text']) ? trim($data['comment_text']) : '';
    $parent_comment_id = isset($data['parent_comment_id']) && !empty($data['parent_comment_id']) ? intval($data['parent_comment_id']) : null;
    
    // Validate input
    if (empty($post_id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Post ID is required']);
        exit;
    }
    
    if (empty($comment_text)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Comment text is required']);
        exit;
    }
    
    // Verify post exists
    $post_check = "SELECT id FROM blog_posts WHERE id = ? AND status = 'published'";
    $post_stmt = mysqli_prepare($link, $post_check);
    mysqli_stmt_bind_param($post_stmt, 'i', $post_id);
    mysqli_stmt_execute($post_stmt);
    $post_result = mysqli_stmt_get_result($post_stmt);
    
    if (mysqli_num_rows($post_result) === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit;
    }
    
    // If parent_comment_id is provided, verify it exists
    if ($parent_comment_id !== null) {
        $parent_check = "SELECT id FROM blog_comments WHERE id = ? AND post_id = ?";
        $parent_stmt = mysqli_prepare($link, $parent_check);
        mysqli_stmt_bind_param($parent_stmt, 'ii', $parent_comment_id, $post_id);
        mysqli_stmt_execute($parent_stmt);
        $parent_result = mysqli_stmt_get_result($parent_stmt);
        
        if (mysqli_num_rows($parent_result) === 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Parent comment not found']);
            exit;
        }
    }
    
    // Check if blog_comments table exists
    $table_check = "SHOW TABLES LIKE 'blog_comments'";
    $table_result = mysqli_query($link, $table_check);
    if (mysqli_num_rows($table_result) === 0) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Comments table does not exist. Please run setup_blog_comments.sql first.'
        ]);
        exit;
    }
    
    // Insert comment - handle NULL parent_comment_id
    $sql = "INSERT INTO blog_comments (post_id, user_id, parent_comment_id, comment_text, status) VALUES (?, ?, ?, ?, 'approved')";
    $stmt = mysqli_prepare($link, $sql);
    
    if (!$stmt) {
        $error = mysqli_error($link);
        error_log("Blog comment prepare error: " . $error);
        throw new Exception('Failed to prepare statement: ' . $error);
    }
    
    // Bind parameters - use 'i' for integers, 's' for string, and handle NULL properly
    // For NULL values, we need to bind it differently
    mysqli_stmt_bind_param($stmt, 'iiis', $post_id, $user_id, $parent_comment_id, $comment_text);
    
    // If parent_comment_id is NULL, we need to set it to NULL explicitly
    if ($parent_comment_id === null) {
        // Create a new statement that handles NULL properly
        mysqli_stmt_close($stmt);
        $sql = "INSERT INTO blog_comments (post_id, user_id, parent_comment_id, comment_text, status) VALUES (?, ?, NULL, ?, 'approved')";
        $stmt = mysqli_prepare($link, $sql);
        if (!$stmt) {
            $error = mysqli_error($link);
            error_log("Blog comment prepare error (NULL): " . $error);
            throw new Exception('Failed to prepare statement: ' . $error);
        }
        mysqli_stmt_bind_param($stmt, 'iis', $post_id, $user_id, $comment_text);
    }
    
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        error_log("Blog comment execute error: " . $error);
        throw new Exception('Failed to execute statement: ' . $error);
    }
    
    $comment_id = mysqli_insert_id($link);
    
    // Get the newly created comment with user info
    $get_comment_sql = "SELECT 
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
    WHERE bc.id = ?";
    
    $get_stmt = mysqli_prepare($link, $get_comment_sql);
    mysqli_stmt_bind_param($get_stmt, 'i', $comment_id);
    mysqli_stmt_execute($get_stmt);
    $comment_result = mysqli_stmt_get_result($get_stmt);
    $new_comment = mysqli_fetch_assoc($comment_result);
    
    echo json_encode([
        'success' => true,
        'comment' => $new_comment,
        'message' => 'Comment posted successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    $error_message = $e->getMessage();
    error_log("Blog comment API error: " . $error_message);
    
    // Don't expose internal errors to users, but log them
    $user_message = 'An error occurred while posting your comment. Please try again.';
    if (strpos($error_message, 'table does not exist') !== false) {
        $user_message = 'Comments system is not set up. Please contact the administrator.';
    }
    
    echo json_encode([
        'success' => false,
        'message' => $user_message,
        'debug' => (defined('DEBUG') && DEBUG) ? $error_message : null
    ]);
}
?>

