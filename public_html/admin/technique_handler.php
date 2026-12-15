<?php
// Suppress all output and errors to ensure clean JSON response
error_reporting(0);
ini_set('display_errors', 0);

// THE FIX: Include the database config FIRST.
require_once "../db_config.php";

// Now that the settings are loaded, start the session.
session_start();

// Include the admin authentication helper
require_once "admin_auth.php";

// Check if the user has admin access
requireAdminAccess(['admin']);

// Set content type to JSON
header('Content-Type: application/json');

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$action = $_POST['action'] ?? '';

// Debug logging
error_log("Technique handler called with action: " . $action);
error_log("POST data: " . print_r($_POST, true));

switch ($action) {
    case 'create':
        error_log("Starting create case");
        $title = trim($_POST['title'] ?? '');
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        // Handle tags - could be array from checkboxes or string from form
        $tags = '';
        if (isset($_POST['tags'])) {
            error_log("Tags received: " . print_r($_POST['tags'], true));
            if (is_array($_POST['tags'])) {
                // If it's an array from checkboxes, join them
                $tags = implode(',', array_filter($_POST['tags']));
                error_log("Tags joined: " . $tags);
            } else {
                // If it's a string, use it directly
                $tags = trim($_POST['tags']);
                error_log("Tags as string: " . $tags);
            }
        }
        
        $language_tag = $_POST['language_tag'] ?? 'English';
        $coach_id = $_POST['coach_id'] ?? '';

        if (empty($title) || empty($youtube_url) || empty($coach_id)) {
            echo json_encode(['success' => false, 'message' => 'Title, YouTube URL, and Coach are required.']);
            exit;
        }

        // Validate coach_id exists and is a coach/admin
        $coach_check_sql = "SELECT id FROM users WHERE id = ? AND role IN ('coach', 'admin')";
        $stmt_coach_check = mysqli_prepare($link, $coach_check_sql);
        mysqli_stmt_bind_param($stmt_coach_check, "i", $coach_id);
        mysqli_stmt_execute($stmt_coach_check);
        $coach_result = mysqli_stmt_get_result($stmt_coach_check);
        
        if (mysqli_num_rows($coach_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid coach selected.']);
            mysqli_stmt_close($stmt_coach_check);
            exit;
        }
        mysqli_stmt_close($stmt_coach_check);

        error_log("About to prepare insert statement");
        $insert_sql = "INSERT INTO technique_of_the_week (coach_id, title, description, tags, language_tag, youtube_url, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt_insert = mysqli_prepare($link, $insert_sql);
        
        if (!$stmt_insert) {
            echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . mysqli_error($link)]);
            exit;
        }
        
        mysqli_stmt_bind_param($stmt_insert, "isssss", $coach_id, $title, $description, $tags, $language_tag, $youtube_url);
        
        if (mysqli_stmt_execute($stmt_insert)) {
            echo json_encode(['success' => true, 'message' => 'Technique post created successfully!']);
        } else {
            $error_msg = mysqli_stmt_error($stmt_insert);
            error_log("Database error on insert: " . $error_msg);
            echo json_encode(['success' => false, 'message' => 'Error creating technique post: ' . $error_msg]);
        }
        mysqli_stmt_close($stmt_insert);
        break;

    case 'update':
        $post_id = $_POST['post_id'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        // Handle tags - could be array from checkboxes or string from form
        $tags = '';
        if (isset($_POST['tags'])) {
            error_log("Tags received (update): " . print_r($_POST['tags'], true));
            if (is_array($_POST['tags'])) {
                // If it's an array from checkboxes, join them
                $tags = implode(',', array_filter($_POST['tags']));
                error_log("Tags joined (update): " . $tags);
            } else {
                // If it's a string, use it directly
                $tags = trim($_POST['tags']);
                error_log("Tags as string (update): " . $tags);
            }
        }
        
        $language_tag = $_POST['language_tag'] ?? 'English';
        $coach_id = $_POST['coach_id'] ?? '';

        if (empty($post_id) || empty($title) || empty($youtube_url) || empty($coach_id)) {
            echo json_encode(['success' => false, 'message' => 'Post ID, Title, YouTube URL, and Coach are required.']);
            exit;
        }

        // Validate coach_id exists and is a coach/admin
        $coach_check_sql = "SELECT id FROM users WHERE id = ? AND role IN ('coach', 'admin')";
        $stmt_coach_check = mysqli_prepare($link, $coach_check_sql);
        mysqli_stmt_bind_param($stmt_coach_check, "i", $coach_id);
        mysqli_stmt_execute($stmt_coach_check);
        $coach_result = mysqli_stmt_get_result($stmt_coach_check);
        
        if (mysqli_num_rows($coach_result) === 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid coach selected.']);
            mysqli_stmt_close($stmt_coach_check);
            exit;
        }
        mysqli_stmt_close($stmt_coach_check);

        $update_sql = "UPDATE technique_of_the_week SET coach_id = ?, title = ?, description = ?, tags = ?, language_tag = ?, youtube_url = ? WHERE id = ?";
        $stmt_update = mysqli_prepare($link, $update_sql);
        
        if (!$stmt_update) {
            echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . mysqli_error($link)]);
            exit;
        }
        
        mysqli_stmt_bind_param($stmt_update, "isssssi", $coach_id, $title, $description, $tags, $language_tag, $youtube_url, $post_id);
        
        if (mysqli_stmt_execute($stmt_update)) {
            echo json_encode(['success' => true, 'message' => 'Technique post updated successfully!']);
        } else {
            $error_msg = mysqli_stmt_error($stmt_update);
            error_log("Database error on update: " . $error_msg);
            echo json_encode(['success' => false, 'message' => 'Error updating technique post: ' . $error_msg]);
        }
        mysqli_stmt_close($stmt_update);
        break;

    case 'delete':
        $post_id = $_POST['post_id'] ?? '';

        if (empty($post_id)) {
            echo json_encode(['success' => false, 'message' => 'Post ID is required.']);
            exit;
        }

        $delete_sql = "DELETE FROM technique_of_the_week WHERE id = ?";
        $stmt_delete = mysqli_prepare($link, $delete_sql);
        
        if (!$stmt_delete) {
            echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . mysqli_error($link)]);
            exit;
        }
        
        mysqli_stmt_bind_param($stmt_delete, "i", $post_id);
        
        if (mysqli_stmt_execute($stmt_delete)) {
            echo json_encode(['success' => true, 'message' => 'Technique post deleted successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting technique post: ' . mysqli_stmt_error($stmt_delete)]);
        }
        mysqli_stmt_close($stmt_delete);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
        break;
}

mysqli_close($link);
exit;
?>
