<?php
// Competition Access Session Middleware
// This middleware ensures users with competition access (competitors, members, coaches) can access the comp folder

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to require competition access (allows competitors, members, and coaches)
function requireCompetitionAccess() {
    // Check if user is logged in
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        header('Location: ../login.html');
        exit;
    }
    
    // Check if user has access to competitions (competitor, member, or coach)
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['competitor', 'member', 'coach'])) {
        // Redirect to main dashboard with message
        header('Location: ../dashboard.php?message=competition_access_available');
        exit;
    }
}

// Function to check if user has access to competitions
function hasCompetitionAccess() {
    return isset($_SESSION['loggedin']) && 
           $_SESSION['loggedin'] === true && 
           isset($_SESSION['role']) && 
           in_array($_SESSION['role'], ['competitor', 'member', 'coach']);
}

// Function to get current user ID (for competition access)
function getCurrentCompetitorId() {
    if (hasCompetitionAccess()) {
        return $_SESSION['id'] ?? null;
    }
    return null;
}

// Function to get current user name (for competition access)
function getCurrentCompetitorName() {
    if (hasCompetitionAccess()) {
        $first_name = $_SESSION['first_name'] ?? '';
        $last_name = $_SESSION['last_name'] ?? '';
        return trim($first_name . ' ' . $last_name);
    }
    return '';
}

// Function to get current user role (for competition access)
function getCurrentCompetitorRole() {
    if (hasCompetitionAccess()) {
        return $_SESSION['role'] ?? '';
    }
    return '';
}

// Function to validate session for AJAX requests (competition access version)
function validateCompetitionSessionForAjax() {
    if (!hasCompetitionAccess()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }
}

// Auto-redirect if accessed directly without proper session
if (basename($_SERVER['PHP_SELF']) !== 'signup.html' && 
    basename($_SERVER['PHP_SELF']) !== 'signup_handler.php' && 
    basename($_SERVER['PHP_SELF']) !== 'verification_sent.html') {
    
    if (!hasCompetitionAccess()) {
        // If user doesn't have competition access, redirect
        if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
            // User is logged in but doesn't have competition access
            header('Location: ../dashboard.php?message=competition_access_available');
            exit;
        } else {
            // User is not logged in
            header('Location: ../login.html');
            exit;
        }
    }
}
?>
