<?php
/**
 * Clear Brackets Handler
 * Deletes all brackets and match schedules for a competition
 */

session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header('Location: ../admin/admin_login.html');
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $competition_id = $_POST['competition_id'] ?? '';
    
    if ($competition_id) {
        try {
            // Get competition name for confirmation
            $stmt = $link->prepare("SELECT name FROM competitions WHERE id = ?");
            $stmt->bind_param("i", $competition_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $competition = $result->fetch_assoc();
                $competition_name = $competition['name'];
                
                // Start transaction
                $link->begin_transaction();
                
                // Count existing brackets and matches for reporting
                $stmt = $link->prepare("SELECT COUNT(*) as bracket_count FROM competition_brackets WHERE competition_id = ?");
                $stmt->bind_param("i", $competition_id);
                $stmt->execute();
                $bracket_count = $stmt->get_result()->fetch_assoc()['bracket_count'];
                
                $stmt = $link->prepare("SELECT COUNT(*) as match_count FROM competition_match_schedule WHERE competition_id = ?");
                $stmt->bind_param("i", $competition_id);
                $stmt->execute();
                $match_count = $stmt->get_result()->fetch_assoc()['match_count'];
                
                // Delete match schedules first (due to foreign key constraints)
                $stmt = $link->prepare("DELETE FROM competition_match_schedule WHERE competition_id = ?");
                $stmt->bind_param("i", $competition_id);
                $stmt->execute();
                
                // Delete brackets
                $stmt = $link->prepare("DELETE FROM competition_brackets WHERE competition_id = ?");
                $stmt->bind_param("i", $competition_id);
                $stmt->execute();
                
                // Commit transaction
                $link->commit();
                
                $message = "Successfully cleared brackets for '$competition_name'. Deleted $bracket_count bracket(s) and $match_count match(es).";
                
            } else {
                $error = "Competition not found.";
            }
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $link->rollback();
            $error = "Error clearing brackets: " . $e->getMessage();
        }
    } else {
        $error = "Missing competition ID.";
    }
} else {
    $error = "Invalid request method.";
}

// Redirect back to competition planner with message
$redirect_url = 'competition_planner.php';
if ($message) {
    $redirect_url .= '?message=' . urlencode($message);
} elseif ($error) {
    $redirect_url .= '?error=' . urlencode($error);
}

header('Location: ' . $redirect_url);
exit();
?>

