<?php
require_once '../db_config.php';

// Get competitor names from POST data
$competitor1 = $_POST['competitor1'] ?? '';
$competitor2 = $_POST['competitor2'] ?? '';

$response = [
    'success' => false,
    'competitor1' => ['name' => $competitor1, 'profile_picture' => null],
    'competitor2' => ['name' => $competitor2, 'profile_picture' => null]
];

if (empty($competitor1) || empty($competitor2)) {
    echo json_encode($response);
    exit;
}

try {
    // Function to find user by name (tries different combinations)
    function findUserByName($pdo, $name) {
        // Try exact match first
        $sql = "SELECT id, first_name, last_name, profile_picture_url FROM users WHERE CONCAT(first_name, ' ', last_name) = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            return $user;
        }
        
        // Try first name only
        $sql = "SELECT id, first_name, last_name, profile_picture_url FROM users WHERE first_name = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            return $user;
        }
        
        // Try last name only
        $sql = "SELECT id, first_name, last_name, profile_picture_url FROM users WHERE last_name = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            return $user;
        }
        
        // Try partial match on first name
        $sql = "SELECT id, first_name, last_name, profile_picture_url FROM users WHERE first_name LIKE ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["%$name%"]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user;
    }
    
    // Find both competitors
    $user1 = findUserByName($pdo, $competitor1);
    $user2 = findUserByName($pdo, $competitor2);
    
    if ($user1) {
        $response['competitor1']['profile_picture'] = $user1['profile_picture_url'];
        $response['competitor1']['full_name'] = $user1['first_name'] . ' ' . $user1['last_name'];
    }
    
    if ($user2) {
        $response['competitor2']['profile_picture'] = $user2['profile_picture_url'];
        $response['competitor2']['full_name'] = $user2['first_name'] . ' ' . $user2['last_name'];
    }
    
    $response['success'] = true;
    
} catch (PDOException $e) {
    $response['error'] = "Database error: " . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>
