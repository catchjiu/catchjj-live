<?php
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? null;
    $action = $_POST['action'] ?? 'assign';
    
    if (!$user_id) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit;
    }
    
    try {
        if ($action === 'assign') {
            // Check if athlete is already assigned to this coach
            $stmt = $link->prepare("SELECT id FROM comp_coach_athletes WHERE coach_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $coach_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Athlete is already assigned to you']);
                exit;
            }
            
            // Assign athlete to coach
            $stmt = $link->prepare("INSERT INTO comp_coach_athletes (coach_id, user_id, assigned_date, status, notes) VALUES (?, ?, NOW(), 'active', 'Assigned via dashboard')");
            $stmt->bind_param("ii", $coach_id, $user_id);
            
            if ($stmt->execute()) {
                // For AJAX requests, return JSON
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    echo json_encode(['success' => true, 'message' => 'Athlete assigned successfully']);
                } else {
                    // For form submissions, show success page
                    header('Location: assignment_success.php?action=assign&user_id=' . $user_id);
                    exit;
                }
            } else {
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                    echo json_encode(['success' => false, 'message' => 'Failed to assign athlete']);
                } else {
                    echo "Failed to assign athlete";
                }
            }
            
        } elseif ($action === 'unassign') {
            // Remove athlete assignment
            $stmt = $link->prepare("DELETE FROM comp_coach_athletes WHERE coach_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $coach_id, $user_id);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Athlete unassigned successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to unassign athlete']);
            }
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
} else {
    // GET request - show assignment form
    $user_id = $_GET['user_id'] ?? null;
    
    if (!$user_id) {
        echo "User ID is required";
        exit;
    }
    
    // Get user details
    $stmt = $link->prepare("SELECT id, first_name, last_name, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        echo "User not found";
        exit;
    }
    
    // Check current assignment status
    $stmt = $link->prepare("SELECT id, status, assigned_date, notes FROM comp_coach_athletes WHERE coach_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $coach_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $assignment = $result->fetch_assoc();
    
    $is_assigned = $assignment !== null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Athlete - <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>
                            <?php echo $is_assigned ? 'Manage Athlete Assignment' : 'Assign Athlete to Coach'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6>Athlete Details:</h6>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><strong>Role:</strong> <?php echo htmlspecialchars(ucfirst($user['role'])); ?></p>
                        </div>
                        
                        <?php if ($is_assigned): ?>
                            <div class="alert alert-info">
                                <strong>Current Assignment:</strong><br>
                                <strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($assignment['status'])); ?><br>
                                <strong>Assigned Date:</strong> <?php echo date('M j, Y', strtotime($assignment['assigned_date'])); ?><br>
                                <?php if ($assignment['notes']): ?>
                                    <strong>Notes:</strong> <?php echo htmlspecialchars($assignment['notes']); ?>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                                <input type="hidden" name="action" value="unassign">
                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to unassign this athlete?')">
                                    <i class="fas fa-user-minus me-1"></i>Unassign Athlete
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                                <input type="hidden" name="action" value="assign">
                                
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Assignment Notes (Optional):</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Add any notes about this assignment..."></textarea>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-user-plus me-1"></i>Assign Athlete
                                    </button>
                                    <a href="coach_dashboard.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
mysqli_close($link);
?>
