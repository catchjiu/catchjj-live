<?php
require_once '../admin/admin_auth.php';

// Require admin access
requireAdminAccess(['admin']);

// Include database configuration
require_once '../db_config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error_message = '';
$success_message = '';

// Get all academies for the dropdown
$academies = [];
try {
    $stmt = $link->prepare("SELECT id, name, logo_url FROM academies WHERE is_active = TRUE ORDER BY name");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $academies[] = $row;
    }
} catch (Exception $e) {
    error_log("Get academies error: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'create_coach') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $academy_id = $_POST['academy_id'] ?? '';
            $phone = trim($_POST['phone'] ?? '');
            
            // Validation
            if (empty($username) || empty($password) || empty($full_name) || empty($academy_id)) {
                $error_message = 'Username, password, full name, and academy are required.';
            } elseif ($password !== $confirm_password) {
                $error_message = 'Passwords do not match.';
            } elseif (strlen($password) < 6) {
                $error_message = 'Password must be at least 6 characters long.';
            } else {
                try {
                    // Check if username already exists
                    $stmt = $link->prepare("SELECT id FROM comp_coaches WHERE username = ?");
                    $stmt->bind_param("s", $username);
                    $stmt->execute();
                    
                    if ($stmt->get_result()->num_rows > 0) {
                        $error_message = 'Username already exists.';
                    } else {
                        // Create coach account
                        $password_hash = password_hash($password, PASSWORD_DEFAULT);
                        $admin_id = $_SESSION['id'] ?? 1;
                        
                        $stmt = $link->prepare("INSERT INTO comp_coaches (username, password_hash, email, full_name, academy_id, phone, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssisi", $username, $password_hash, $email, $full_name, $academy_id, $phone, $admin_id);
                        $stmt->execute();
                        
                        $coach_id = $link->insert_id;
                        
                        // Set default permissions
                        $permissions = ['view_athletes', 'edit_athletes', 'register_athletes', 'view_competitions', 'edit_divisions'];
                        foreach ($permissions as $permission) {
                            $stmt = $link->prepare("INSERT INTO comp_coach_permissions (coach_id, permission_type, granted_by) VALUES (?, ?, ?)");
                            $stmt->bind_param("isi", $coach_id, $permission, $admin_id);
                            $stmt->execute();
                        }
                        
                        $success_message = "Coach account created successfully! Username: $username, Password: $password";
                        
                        // Clear form data
                        $_POST = array();
                    }
                } catch (Exception $e) {
                    $error_message = 'An error occurred while creating the coach account.';
                    error_log("Create coach error: " . $e->getMessage());
                }
            }
        } elseif ($action === 'update_status') {
            $coach_id = $_POST['coach_id'] ?? '';
            $new_status = $_POST['new_status'] ?? '';
            
            if ($coach_id && $new_status) {
                try {
                    $stmt = $link->prepare("UPDATE comp_coaches SET status = ? WHERE id = ?");
                    $stmt->bind_param("si", $new_status, $coach_id);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows > 0) {
                        $success_message = "Coach status updated successfully.";
                    } else {
                        $error_message = "Failed to update coach status.";
                    }
                } catch (Exception $e) {
                    $error_message = 'An error occurred while updating the coach status.';
                    error_log("Update coach status error: " . $e->getMessage());
                }
            }
        } elseif ($action === 'delete_coach') {
            $coach_id = $_POST['coach_id'] ?? '';
            
            if ($coach_id) {
                try {
                    // Soft delete - set status to suspended
                    $stmt = $link->prepare("UPDATE comp_coaches SET status = 'suspended' WHERE id = ?");
                    $stmt->bind_param("i", $coach_id);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows > 0) {
                        $success_message = "Coach account suspended successfully.";
                    } else {
                        $error_message = "Failed to suspend coach account.";
                    }
                } catch (Exception $e) {
                    $error_message = 'An error occurred while suspending the coach account.';
                    error_log("Suspend coach error: " . $e->getMessage());
                }
            }
        } elseif ($action === 'change_password') {
            $coach_id = $_POST['coach_id'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($coach_id) || empty($new_password) || empty($confirm_password)) {
                $error_message = 'All fields are required.';
            } elseif ($new_password !== $confirm_password) {
                $error_message = 'Passwords do not match.';
            } elseif (strlen($new_password) < 6) {
                $error_message = 'Password must be at least 6 characters long.';
            } else {
                try {
                    // Hash the new password
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    // Update the password
                    $stmt = $link->prepare("UPDATE comp_coaches SET password_hash = ? WHERE id = ?");
                    $stmt->bind_param("si", $password_hash, $coach_id);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows > 0) {
                        $success_message = "Password changed successfully.";
                    } else {
                        $error_message = "Failed to change password.";
                    }
                } catch (Exception $e) {
                    $error_message = 'An error occurred while changing the password.';
                    error_log("Change password error: " . $e->getMessage());
                }
            }
        }
    }
}

// Get all coaches
$coaches = [];
try {
    $stmt = $link->prepare("
        SELECT c.*, 
               a.name as academy_name,
               a.logo_url as academy_logo,
               COUNT(cca.user_id) as athlete_count,
               c.last_login
        FROM comp_coaches c
        LEFT JOIN academies a ON c.academy_id = a.id
        LEFT JOIN comp_coach_athletes cca ON c.id = cca.coach_id AND cca.status = 'active'
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $coaches[] = $row;
    }
} catch (Exception $e) {
    error_log("Get coaches error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Competition Coaches - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .coach-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1rem;
        }
        .coach-card:hover {
            transform: translateY(-3px);
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 0.5rem 0.75rem;
        }
        .btn-action {
            border-radius: 20px;
            padding: 0.5rem 1rem;
        }
        .academy-logo {
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
        }
        .academy-logo:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="fas fa-cog me-2"></i>Admin Dashboard
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="admin_dashboard.php">
                    <i class="fas fa-home me-1"></i>Dashboard
                </a>
                <a class="nav-link active" href="manage_comp_coaches.php">
                    <i class="fas fa-users me-1"></i>Competition Coaches
                </a>
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Admin
                </span>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-md-8">
                <h1 class="display-4">Manage Competition Coaches</h1>
                <p class="lead">Create and manage competition coach accounts</p>
            </div>
            <div class="col-md-4 text-end">
                <button type="button" class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#createCoachModal">
                    <i class="fas fa-user-plus me-2"></i>Create New Coach
                </button>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Coaches List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>Competition Coaches (<?php echo count($coaches); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($coaches)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No Coaches Created</h4>
                                <p class="text-muted">Create your first competition coach account to get started.</p>
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCoachModal">
                                    <i class="fas fa-user-plus me-2"></i>Create First Coach
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($coaches as $coach): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="coach-card card">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($coach['full_name']); ?></h6>
                                                        <small class="text-muted">@<?php echo htmlspecialchars($coach['username']); ?></small>
                                                    </div>
                                                    <?php
                                                    $status_class = '';
                                                    $status_text = '';
                                                    switch ($coach['status']) {
                                                        case 'active':
                                                            $status_class = 'bg-success';
                                                            $status_text = 'Active';
                                                            break;
                                                        case 'inactive':
                                                            $status_class = 'bg-secondary';
                                                            $status_text = 'Inactive';
                                                            break;
                                                        case 'suspended':
                                                            $status_class = 'bg-danger';
                                                            $status_text = 'Suspended';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="status-badge badge <?php echo $status_class; ?>">
                                                        <?php echo $status_text; ?>
                                                    </span>
                                                </div>
                                                
                                                                                                 <div class="mb-3">
                                                     <?php if ($coach['academy_name']): ?>
                                                         <div class="small text-muted">
                                                             <i class="fas fa-building me-1"></i>
                                                             <?php echo htmlspecialchars($coach['academy_name']); ?>
                                                         </div>
                                                         <?php if ($coach['academy_logo']): ?>
                                                             <div class="mt-2">
                                                                 <img src="<?php echo htmlspecialchars($coach['academy_logo']); ?>" 
                                                                      alt="<?php echo htmlspecialchars($coach['academy_name']); ?> Logo" 
                                                                      class="academy-logo" style="max-height: 30px; max-width: 100px; object-fit: contain;">
                                                             </div>
                                                         <?php endif; ?>
                                                     <?php endif; ?>
                                                    
                                                    <?php if ($coach['email']): ?>
                                                        <div class="small text-muted">
                                                            <i class="fas fa-envelope me-1"></i>
                                                            <?php echo htmlspecialchars($coach['email']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($coach['phone']): ?>
                                                        <div class="small text-muted">
                                                            <i class="fas fa-phone me-1"></i>
                                                            <?php echo htmlspecialchars($coach['phone']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                    <div class="col-6">
                                                        <small class="text-muted">Athletes</small>
                                                        <div class="fw-bold"><?php echo $coach['athlete_count']; ?></div>
                                                    </div>
                                                    <div class="col-6">
                                                        <small class="text-muted">Last Login</small>
                                                        <div class="fw-bold">
                                                            <?php 
                                                            if ($coach['last_login']) {
                                                                echo date('M j', strtotime($coach['last_login']));
                                                            } else {
                                                                echo 'Never';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-warning btn-sm btn-action flex-fill" 
                                                            onclick="showStatusModal(<?php echo $coach['id']; ?>, '<?php echo $coach['status']; ?>', '<?php echo htmlspecialchars($coach['full_name']); ?>')">
                                                        <i class="fas fa-edit me-1"></i>Status
                                                    </button>
                                                    <button type="button" class="btn btn-info btn-sm btn-action" 
                                                            onclick="showChangePasswordModal(<?php echo $coach['id']; ?>, '<?php echo htmlspecialchars($coach['full_name']); ?>')">
                                                        <i class="fas fa-key me-1"></i>Password
                                                    </button>
                                                    <button type="button" class="btn btn-danger btn-sm btn-action" 
                                                            onclick="confirmDeleteCoach(<?php echo $coach['id']; ?>, '<?php echo htmlspecialchars($coach['full_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Coach Modal -->
    <div class="modal fade" id="createCoachModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Competition Coach</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_coach">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                                <small class="text-muted">This will be their login username</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        
                                                 <div class="mb-3">
                             <label for="academy_id" class="form-label">Academy *</label>
                             <select class="form-select" id="academy_id" name="academy_id" required>
                                 <option value="">Select an Academy</option>
                                 <?php foreach ($academies as $academy): ?>
                                     <option value="<?php echo $academy['id']; ?>" <?php echo ($academy['id'] == ($_POST['academy_id'] ?? '')) ? 'selected' : ''; ?>>
                                         <?php echo htmlspecialchars($academy['name']); ?>
                                     </option>
                                 <?php endforeach; ?>
                             </select>
                             <small class="text-muted">Select the academy this coach belongs to</small>
                         </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Coach Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Coach Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="coach_id" id="statusCoachId">
                        
                        <p>Update status for <strong id="statusCoachName"></strong></p>
                        
                        <div class="mb-3">
                            <label for="new_status" class="form-label">New Status</label>
                            <select class="form-select" id="new_status" name="new_status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Coach Modal -->
    <div class="modal fade" id="deleteCoachModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Suspend Coach Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to suspend <strong id="deleteCoachName"></strong>'s account?</p>
                    <p class="text-muted">This will prevent them from logging in and managing athletes.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_coach">
                        <input type="hidden" name="coach_id" id="deleteCoachId">
                        <button type="submit" class="btn btn-danger">Suspend Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Coach Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="change_password">
                        <input type="hidden" name="coach_id" id="passwordCoachId">
                        
                        <p>Change password for <strong id="passwordCoachName"></strong></p>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info">Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showStatusModal(coachId, currentStatus, coachName) {
            document.getElementById('statusCoachId').value = coachId;
            document.getElementById('statusCoachName').textContent = coachName;
            document.getElementById('new_status').value = currentStatus;
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }
        
        function confirmDeleteCoach(coachId, coachName) {
            document.getElementById('deleteCoachId').value = coachId;
            document.getElementById('deleteCoachName').textContent = coachName;
            new bootstrap.Modal(document.getElementById('deleteCoachModal')).show();
        }
        
        function showChangePasswordModal(coachId, coachName) {
            document.getElementById('passwordCoachId').value = coachId;
            document.getElementById('passwordCoachName').textContent = coachName;
            // Clear previous password inputs
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
            new bootstrap.Modal(document.getElementById('changePasswordModal')).show();
        }
    </script>
</body>
</html>
