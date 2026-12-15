<?php
require_once '../db_config.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['updates']) || !is_array($input['updates'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data']);
    exit;
}

$updates = $input['updates'];
$updated_count = 0;
$errors = [];

try {
    // Start transaction
    mysqli_begin_transaction($link);
    
    foreach ($updates as $update) {
        $entry_id = intval($update['entry_id']);
        $weight = floatval($update['weight']);
        
        // Validate input
        if ($entry_id <= 0 || $weight <= 0 || $weight > 200) {
            $errors[] = "Invalid weight for entry ID {$entry_id}";
            continue;
        }
        
        // Update weight in database
        $sql = "UPDATE competition_entries SET weight = ? WHERE id = ?";
        $stmt = mysqli_prepare($link, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "di", $weight, $entry_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $updated_count++;
            } else {
                $errors[] = "Failed to update weight for entry ID {$entry_id}: " . mysqli_stmt_error($stmt);
            }
            
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Failed to prepare statement for entry ID {$entry_id}: " . mysqli_error($link);
        }
    }
    
    // Commit transaction
    mysqli_commit($link);
    
    // Prepare response
    $response = [
        'success' => true,
        'updated' => $updated_count,
        'total' => count($updates)
    ];
    
    if (!empty($errors)) {
        $response['warnings'] = $errors;
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($link);
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

mysqli_close($link);
?>

