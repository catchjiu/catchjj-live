<?php
// Start output buffering to prevent unwanted output from breaking the JSON response
ob_start();

// Disable error display for a cleaner JSON response
ini_set('display_errors', 'Off');
error_reporting(E_ALL); // Still log errors, but don't display them

require_once "../db_config.php";
require_once __DIR__ . '/class_type_lib.php';
require_once __DIR__ . '/../includes/class_show_helpers.php';
session_start();
require_once "admin_auth.php";
requireAdminAccess(['admin', 'coach']);

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$class_id = $_POST['class_id'] ?? null;
$name_en = trim($_POST['name_en'] ?? '');
$name_zh = trim($_POST['name_zh'] ?? '');
$day_of_week = $_POST['day_of_week'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';
$coach_id = $_POST['coach_id'] ?? null;
$capacity = $_POST['capacity'] ?? null; // Retrieve capacity
$member_types = $_POST['member_types'] ?? []; // Retrieve member types array
$program = strtolower(trim((string)($_POST['program'] ?? 'adult')));
$allowed_programs = ['adult', 'junior', 'youth', 'mixed'];
if (!in_array($program, $allowed_programs, true)) {
    $program = 'adult';
}
$class_type = class_type_normalize((string)($_POST['class_type'] ?? 'bjj'));
$hasClassTypeCol = classes_table_has_class_type($link);
$hasCompCol = classes_table_ensure_is_comp($link);
$is_comp = isset($_POST['is_comp']) ? 1 : 0;
$is_active = isset($_POST['is_active']) ? 1 : 0; // Checkbox value
// Show on schedule: active classes always show; inactive classes use the Show checkbox.
$show_on_schedule = class_show_value_for_save($is_active, $_POST['show_on_schedule'] ?? null);

// Debug logging
error_log("Member types received: " . print_r($member_types, true));

// Normalize member_types values to lowercase/trim and restrict to allowed set
$allowed_member_types = ['adult', 'child', 'girls'];
$member_types = array_map(function($v) { return strtolower(trim((string)$v)); }, (array)$member_types);
$member_types = array_values(array_unique(array_intersect($member_types, $allowed_member_types)));

// Age field logic removed - using member_types JSON column instead

// Convert member types array to JSON
$member_types_json = json_encode($member_types);
error_log("Member types JSON: " . $member_types_json);

// Ensure $link is available from db_config.php
if (!isset($link) || !$link) {
    echo json_encode(['success' => false, 'message' => 'Database connection not established.']);
    exit;
}

try {
    if ($action === 'add') {
        if (empty($name_en) || empty($name_zh) || empty($day_of_week) || empty($start_time) || empty($end_time) || empty($capacity) || count($member_types) === 0) {
            throw new Exception("All class fields (English name, Chinese name, day, start time, end time, capacity, and member types) are required for adding.");
        }

        if ($hasClassTypeCol && $hasCompCol) {
            $sql = "INSERT INTO classes (name, name_zh, day_of_week, start_time, end_time, coach_id, capacity, is_active, member_types, program, class_type, is_comp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        } elseif ($hasClassTypeCol) {
            $sql = "INSERT INTO classes (name, name_zh, day_of_week, start_time, end_time, coach_id, capacity, is_active, member_types, program, class_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        } elseif ($hasCompCol) {
            $sql = "INSERT INTO classes (name, name_zh, day_of_week, start_time, end_time, coach_id, capacity, is_active, member_types, program, is_comp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        } else {
            $sql = "INSERT INTO classes (name, name_zh, day_of_week, start_time, end_time, coach_id, capacity, is_active, member_types, program) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        }
        if ($stmt = mysqli_prepare($link, $sql)) {
            if ($hasClassTypeCol && $hasCompCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiisssi", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $class_type, $is_comp);
            } elseif ($hasClassTypeCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiisss", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $class_type);
            } elseif ($hasCompCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiissi", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $is_comp);
            } else {
                mysqli_stmt_bind_param($stmt, "sssssiiiss", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program);
            }
            if (!mysqli_stmt_execute($stmt)) {
                $error_msg = mysqli_error($link);
                error_log("SQL Error adding class: " . $error_msg);
                // Check if it's a column doesn't exist error
                if (strpos($error_msg, "member_types") !== false || strpos($error_msg, "program") !== false || strpos($error_msg, "class_type") !== false) {
                    throw new Exception("Database needs migration. Run migrations/add_classes_program.sql and add_classes_class_type.sql in phpMyAdmin.");
                }
                throw new Exception("Error adding class: " . $error_msg);
            }
            // Clean the output buffer before echoing the JSON
            ob_end_clean();
            class_save_show_on_schedule($link, (int) mysqli_insert_id($link), $show_on_schedule);
            echo json_encode(['success' => true, 'message' => 'Class added successfully!']);
            mysqli_stmt_close($stmt);
        } else {
            throw new Exception("Error preparing add class statement: " . mysqli_error($link));
        }
    } elseif ($action === 'edit') {
        if (empty($class_id) || empty($name_en) || empty($name_zh) || empty($day_of_week) || empty($start_time) || empty($end_time) || empty($capacity) || count($member_types) === 0) {
            throw new Exception("All class fields (ID, English name, Chinese name, day, start time, end time, capacity, and member types) are required for editing.");
        }

        if ($hasClassTypeCol && $hasCompCol) {
            $sql = "UPDATE classes SET name = ?, name_zh = ?, day_of_week = ?, start_time = ?, end_time = ?, coach_id = ?, capacity = ?, is_active = ?, member_types = ?, program = ?, class_type = ?, is_comp = ? WHERE id = ?";
        } elseif ($hasClassTypeCol) {
            $sql = "UPDATE classes SET name = ?, name_zh = ?, day_of_week = ?, start_time = ?, end_time = ?, coach_id = ?, capacity = ?, is_active = ?, member_types = ?, program = ?, class_type = ? WHERE id = ?";
        } elseif ($hasCompCol) {
            $sql = "UPDATE classes SET name = ?, name_zh = ?, day_of_week = ?, start_time = ?, end_time = ?, coach_id = ?, capacity = ?, is_active = ?, member_types = ?, program = ?, is_comp = ? WHERE id = ?";
        } else {
            $sql = "UPDATE classes SET name = ?, name_zh = ?, day_of_week = ?, start_time = ?, end_time = ?, coach_id = ?, capacity = ?, is_active = ?, member_types = ?, program = ? WHERE id = ?";
        }
        if ($stmt = mysqli_prepare($link, $sql)) {
            if ($hasClassTypeCol && $hasCompCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiisssii", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $class_type, $is_comp, $class_id);
            } elseif ($hasClassTypeCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiisssi", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $class_type, $class_id);
            } elseif ($hasCompCol) {
                mysqli_stmt_bind_param($stmt, "sssssiiissii", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $is_comp, $class_id);
            } else {
                mysqli_stmt_bind_param($stmt, "sssssiiissi", $name_en, $name_zh, $day_of_week, $start_time, $end_time, $coach_id, $capacity, $is_active, $member_types_json, $program, $class_id);
            }
            if (!mysqli_stmt_execute($stmt)) {
                $error_msg = mysqli_error($link);
                error_log("SQL Error updating class: " . $error_msg);
                // Check if it's a column doesn't exist error
                if (strpos($error_msg, "member_types") !== false || strpos($error_msg, "program") !== false || strpos($error_msg, "class_type") !== false) {
                    throw new Exception("Database needs migration. Run migrations/add_classes_program.sql and add_classes_class_type.sql in phpMyAdmin.");
                }
                throw new Exception("Error updating class: " . $error_msg);
            }
            // Clean the output buffer before echoing the JSON
            ob_end_clean();
            class_save_show_on_schedule($link, (int) $class_id, $show_on_schedule);
            echo json_encode(['success' => true, 'message' => 'Class updated successfully!']);
            mysqli_stmt_close($stmt);
        } else {
            throw new Exception("Error preparing update class statement: " . mysqli_error($link));
        }
    } elseif ($action === 'delete') {
        if (empty($class_id)) {
            throw new Exception("Class ID is required for deletion.");
        }
        $sql = "DELETE FROM classes WHERE id = ?";
        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $class_id);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Error deleting class: " . mysqli_error($link));
            }
            // Clean the output buffer before echoing the JSON
            ob_end_clean();
            echo json_encode(['success' => true, 'message' => 'Class deleted successfully!']);
            mysqli_stmt_close($stmt);
        } else {
            throw new Exception("Error preparing delete class statement: " . mysqli_error($link));
        }
    } else {
        throw new Exception("Invalid action specified.");
    }
} catch (Exception $e) {
    error_log("Manage Classes Handler Error: " . $e->getMessage());
    // Clean the output buffer on error, then echo JSON
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($link) && is_object($link) && mysqli_ping($link)) {
        mysqli_close($link);
    }
}
?>