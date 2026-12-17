<?php
/**
 * Champions Handler
 * Handles CRUD operations for champions
 */

require_once '../db_config.php';
require_once 'admin_auth.php';

// Check if the user has admin access
requireAdminAccess(['admin', 'coach']);

// Get action and ID
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$id = $_GET['id'] ?? $_POST['id'] ?? null;

// Handle different actions
switch ($action) {
    case 'save':
        // Handle save (create or update)
        $name          = trim($_POST['name'] ?? '');
        $belt_level    = trim($_POST['belt_level'] ?? '');
        $champion_type = trim($_POST['champion_type'] ?? 'adult');
        $medals_gold   = max(0, intval($_POST['medals_gold']   ?? 0));
        $medals_silver = max(0, intval($_POST['medals_silver'] ?? 0));
        $medals_bronze = max(0, intval($_POST['medals_bronze'] ?? 0));
        $display_order = intval($_POST['display_order'] ?? 0);
        $is_active     = isset($_POST['is_active']) ? 1 : 0;
        $portrait_image = $_POST['portrait_image'] ?? null;
        // biggest_win is NOT NULL with no default (legacy column, no longer in the form).
        // Without a value, STRICT_TRANS_TABLES rejects new rows (Field 'biggest_win' doesn't have a default value).
        $biggest_win   = trim($_POST['biggest_win'] ?? '');

        // Validate champion_type
        if (!in_array($champion_type, ['child', 'adult'])) {
            $champion_type = 'adult';
        }

        // Validation
        if (empty($name)) {
            header('Location: edit_champion.php?error=' . urlencode('Name is required'));
            exit;
        }

        if (empty($belt_level)) {
            header('Location: edit_champion.php?error=' . urlencode('Belt level is required'));
            exit;
        }

        // If ID is provided, update existing champion
        if (!empty($id)) {
            if ($portrait_image) {
                $sql  = "UPDATE champions SET name=?, belt_level=?, champion_type=?, medals_gold=?, medals_silver=?, medals_bronze=?, portrait_image=?, display_order=?, is_active=? WHERE id=?";
                $stmt = mysqli_prepare($link, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssiiisiii", $name, $belt_level, $champion_type, $medals_gold, $medals_silver, $medals_bronze, $portrait_image, $display_order, $is_active, $id);
                }
            } else {
                $sql  = "UPDATE champions SET name=?, belt_level=?, champion_type=?, medals_gold=?, medals_silver=?, medals_bronze=?, display_order=?, is_active=? WHERE id=?";
                $stmt = mysqli_prepare($link, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssiiiiii", $name, $belt_level, $champion_type, $medals_gold, $medals_silver, $medals_bronze, $display_order, $is_active, $id);
                }
            }
        } else {
            // Create new champion
            if ($portrait_image) {
                $sql  = "INSERT INTO champions (name, belt_level, champion_type, medals_gold, medals_silver, medals_bronze, portrait_image, display_order, is_active, biggest_win) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($link, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssiiisiis", $name, $belt_level, $champion_type, $medals_gold, $medals_silver, $medals_bronze, $portrait_image, $display_order, $is_active, $biggest_win);
                }
            } else {
                $sql  = "INSERT INTO champions (name, belt_level, champion_type, medals_gold, medals_silver, medals_bronze, display_order, is_active, biggest_win) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($link, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "sssiiiiis", $name, $belt_level, $champion_type, $medals_gold, $medals_silver, $medals_bronze, $display_order, $is_active, $biggest_win);
                }
            }
        }
        
        $saved = false;
        if ($stmt) {
            try {
                $saved = mysqli_stmt_execute($stmt);
            } catch (mysqli_sql_exception $e) {
                error_log('champions_handler save failed: ' . $e->getMessage());
                $saved = false;
            }
        }
        if ($saved) {
            $action_type = !empty($id) ? 'updated' : 'created';
            header('Location: manage_champions.php?success=1&action=' . $action_type);
            exit;
        } else {
            $error_msg = mysqli_error($link) ?: 'Failed to save champion';
            header('Location: edit_champion.php?error=' . urlencode($error_msg) . (!empty($id) ? '&id=' . $id : ''));
            exit;
        }
        break;
        
    case 'delete':
        if (empty($id)) {
            header('Location: manage_champions.php?error=' . urlencode('Champion ID is required'));
            exit;
        }
        
        // Get the portrait image path before deleting
        $get_image_sql = "SELECT portrait_image FROM champions WHERE id = ?";
        $get_image_stmt = mysqli_prepare($link, $get_image_sql);
        mysqli_stmt_bind_param($get_image_stmt, "i", $id);
        mysqli_stmt_execute($get_image_stmt);
        $image_result = mysqli_stmt_get_result($get_image_stmt);
        $image_row = mysqli_fetch_assoc($image_result);
        
        // Delete the champion
        $sql = "DELETE FROM champions WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Optionally delete the image file
            if ($image_row && !empty($image_row['portrait_image']) && file_exists('../' . $image_row['portrait_image'])) {
                @unlink('../' . $image_row['portrait_image']);
            }
            
            header('Location: manage_champions.php?success=1&action=deleted');
            exit;
        } else {
            header('Location: manage_champions.php?error=' . urlencode('Failed to delete champion'));
            exit;
        }
        break;
        
    case 'toggle':
        if (empty($id)) {
            header('Location: manage_champions.php?error=' . urlencode('Champion ID is required'));
            exit;
        }
        
        // Toggle active status
        $sql = "UPDATE champions SET is_active = NOT is_active WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            header('Location: manage_champions.php?success=1&action=updated');
            exit;
        } else {
            header('Location: manage_champions.php?error=' . urlencode('Failed to update champion status'));
            exit;
        }
        break;
        
    default:
        header('Location: manage_champions.php?error=' . urlencode('Invalid action'));
        exit;
}

mysqli_close($link);
?>

