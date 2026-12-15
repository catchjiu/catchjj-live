<?php
/**
 * Admin Authentication Helper
 * 
 * This file provides centralized authentication for admin pages.
 * It allows access for users who are either:
 * 1. Logged in through the separate admin login (admin_loggedin session)
 * 2. Already logged in as admin/coach through the regular dashboard
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireAdminAccess($allowed_roles = ['admin', 'coach']) {
    // Check if headers have already been sent
    if (headers_sent($file, $line)) {
        // If headers already sent, we can't redirect, so just check access
        if ((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
            (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], $allowed_roles))) {
            
            // Log the access attempt instead of redirecting
            error_log("Admin access denied - headers already sent in $file:$line");
            return false;
        }
        return true;
    }
    
    // Check if the user is logged in and has the required role
    // Allow access if either:
    // 1. They have admin_loggedin session (separate admin login)
    // 2. They are already logged in as admin/coach/editor through regular dashboard
    if((!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) && 
       (!isset($_SESSION["id"]) || !in_array($_SESSION["role"], $allowed_roles))){
        
        // Redirect to admin login page
        header("location: admin_login.html");
        exit;
    }
    
    // If they don't have admin_loggedin but are logged in as admin/coach/editor,
    // set admin_loggedin to true for consistency with other admin functions
    if (!isset($_SESSION["admin_loggedin"]) && isset($_SESSION["id"]) && in_array($_SESSION["role"], $allowed_roles)) {
        $_SESSION["admin_loggedin"] = true;
    }
    
    return true;
}

/**
 * Check if current user has admin access
 * Returns true if user can access admin functions, false otherwise
 */
function hasAdminAccess($allowed_roles = ['admin', 'coach']) {
    return (isset($_SESSION["admin_loggedin"]) && $_SESSION["admin_loggedin"] === true) ||
           (isset($_SESSION["id"]) && in_array($_SESSION["role"], $allowed_roles));
}

/**
 * Check if current user is an editor
 * Returns true if user has editor role
 */
function isEditor() {
    return isset($_SESSION["role"]) && $_SESSION["role"] === 'editor';
}

/**
 * Restrict editor access to blog-related pages only
 * Redirects editors away from non-blog admin pages
 */
function requireBlogAccessOnly() {
    if (!isEditor()) {
        return; // Not an editor, no restrictions
    }
    
    // Get current page filename
    $current_page = basename($_SERVER['PHP_SELF']);
    
    // List of allowed pages for editors (blog-related only)
    $allowed_pages = [
        'manage_blog.php',
        'create_blog_post.php',
        'edit_blog_post.php',
        'delete_blog_post.php'
    ];
    
    // If current page is not in the allowed list, redirect to manage_blog.php
    if (!in_array($current_page, $allowed_pages)) {
        header("location: manage_blog.php");
        exit;
    }
}

/**
 * Hide admin dashboard link for editors
 * Returns true if user should see the back to dashboard link
 */
function shouldShowDashboardLink() {
    return !isEditor();
}
?>
