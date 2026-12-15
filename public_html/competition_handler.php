<?php
// Competition Registration Handler
// This file processes competition registration form submissions

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "session_middleware.php";

// Include the database config
require_once "db_config.php";

// Require user to be logged in
requireLogin();

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();

// Debug: Log user information
error_log("Competition handler - User ID: $user_id, User Name: $user_name");

// Set response header
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get form data
    $competition_id = $_POST['competition_id'] ?? null;
    $birth_year = $_POST['birth_year'] ?? null;
    $weight = $_POST['weight'] ?? null;
    $belt_level = $_POST['belt_level'] ?? null;
    $age_division = $_POST['age_division'] ?? null;
    $weight_class = $_POST['weight_class'] ?? null;
    $form_gender = $_POST['gender'] ?? null;
    
    // Validate required fields
    if (!$competition_id || !$birth_year || !$weight || !$belt_level || !$age_division || !$weight_class) {
        throw new Exception('All fields are required');
    }
    
    // Validate competition exists and is accepting registrations
    $competition_sql = "SELECT id, name, status, registration_deadline, max_participants FROM competitions WHERE id = ? AND status = 'upcoming'";
    $competition_stmt = mysqli_prepare($link, $competition_sql);
    mysqli_stmt_bind_param($competition_stmt, "i", $competition_id);
    mysqli_stmt_execute($competition_stmt);
    $competition_result = mysqli_stmt_get_result($competition_stmt);
    $competition = mysqli_fetch_assoc($competition_result);
    mysqli_stmt_close($competition_stmt);
    
    if (!$competition) {
        throw new Exception('Competition not found or not accepting registrations');
    }
    
    // Check if registration deadline has passed
    if (strtotime($competition['registration_deadline']) < time()) {
        throw new Exception('Registration deadline has passed');
    }
    
    // Check if user is already registered for this competition
    $existing_sql = "SELECT id FROM competition_entries WHERE competition_id = ? AND user_id = ?";
    $existing_stmt = mysqli_prepare($link, $existing_sql);
    mysqli_stmt_bind_param($existing_stmt, "ii", $competition_id, $user_id);
    mysqli_stmt_execute($existing_stmt);
    $existing_result = mysqli_stmt_get_result($existing_stmt);
    
    if (mysqli_num_rows($existing_result) > 0) {
        throw new Exception('You are already registered for this competition');
    }
    mysqli_stmt_close($existing_stmt);
    
    // Check if the weight class is full
    $category_sql = "SELECT cc.max_participants, cc.current_participants 
                     FROM competition_categories cc 
                     WHERE cc.competition_id = ? AND cc.age_division = ? AND cc.weight_class = ?";
    $category_stmt = mysqli_prepare($link, $category_sql);
    mysqli_stmt_bind_param($category_stmt, "iss", $competition_id, $age_division, $weight_class);
    mysqli_stmt_execute($category_stmt);
    $category_result = mysqli_stmt_get_result($category_stmt);
    $category = mysqli_fetch_assoc($category_result);
    mysqli_stmt_close($category_stmt);
    
    if ($category && $category['current_participants'] >= $category['max_participants']) {
        throw new Exception('This weight class is full. Please contact the organizers.');
    }
    
    // Begin transaction
    mysqli_begin_transaction($link);
    
    try {
        // Get user's current academy_id and gender
        $academy_sql = "SELECT academy_id, gender FROM users WHERE id = ?";
        $academy_stmt = mysqli_prepare($link, $academy_sql);
        mysqli_stmt_bind_param($academy_stmt, "i", $user_id);
        mysqli_stmt_execute($academy_stmt);
        $academy_result = mysqli_stmt_get_result($academy_stmt);
        $user_data = mysqli_fetch_assoc($academy_result);
        $academy_id = $user_data['academy_id'] ?? null;
        
        // Use form gender if provided, otherwise use user's profile gender, default to male
        $user_gender = $form_gender ?? $user_data['gender'] ?? 'male';
        mysqli_stmt_close($academy_stmt);
        
        // Debug: Log the academy_id and gender being used
        error_log("Competition registration - User ID: $user_id, Academy ID: " . ($academy_id ?? 'NULL') . ", Gender: $user_gender");
        
        // If no academy_id found, throw an error
        if ($academy_id === null) {
            throw new Exception('User must have an academy assigned before registering for competitions. Please contact an administrator.');
        }
        
        // Insert competition entry
        $insert_sql = "INSERT INTO competition_entries (competition_id, user_id, academy_id, gender, birth_year, weight, belt_level, age_division, weight_class, registration_status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $insert_stmt = mysqli_prepare($link, $insert_sql);
        mysqli_stmt_bind_param($insert_stmt, "iiisidssss", $competition_id, $user_id, $academy_id, $user_gender, $birth_year, $weight, $belt_level, $age_division, $weight_class);
        
        if (!mysqli_stmt_execute($insert_stmt)) {
            throw new Exception('Failed to create competition entry: ' . mysqli_error($link));
        }
        
        $entry_id = mysqli_insert_id($link);
        mysqli_stmt_close($insert_stmt);
        
        // Update category participant count
        $update_category_sql = "UPDATE competition_categories 
                               SET current_participants = current_participants + 1 
                               WHERE competition_id = ? AND age_division = ? AND weight_class = ?";
        $update_category_stmt = mysqli_prepare($link, $update_category_sql);
        mysqli_stmt_bind_param($update_category_stmt, "iss", $competition_id, $age_division, $weight_class);
        
        if (!mysqli_stmt_execute($update_category_stmt)) {
            throw new Exception('Failed to update category count: ' . mysqli_error($link));
        }
        mysqli_stmt_close($update_category_stmt);
        
        // Commit transaction
        mysqli_commit($link);
        
        // Return success response
        echo json_encode([
            'success' => true,
            'message' => 'Registration successful!',
            'entry_id' => $entry_id,
            'competition' => $competition['name'],
            'age_division' => $age_division,
            'weight_class' => $weight_class
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($link);
        throw $e;
    }
    
} catch (Exception $e) {
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Error $e) {
    // Return system error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'System error occurred. Please try again later.'
    ]);
}

// Close database connection
mysqli_close($link);
?>
