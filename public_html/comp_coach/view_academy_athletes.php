<?php
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';
$coach_academy = $_SESSION['coach_academy'] ?? '';

// Get coach's academy ID
$stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
$stmt->bind_param("i", $coach_id);
$stmt->execute();
$result = $stmt->get_result();
$coach_data = $result->fetch_assoc();
$academy_id = $coach_data['academy_id'] ?? null;

// Get all users from this academy
$academy_users = [];
if ($academy_id) {
    $stmt = $link->prepare("
        SELECT id, username, first_name, last_name, email, role, status, academy_id, belt_level, weight, birth_year
        FROM users 
        WHERE academy_id = ? AND role IN ('competitor', 'member')
        ORDER BY first_name, last_name
    ");
    $stmt->bind_param("i", $academy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $academy_users[] = $row;
    }
}

// Get competition entries for these users
$competition_entries = [];
if (!empty($academy_users)) {
    $user_ids = array_column($academy_users, 'id');
    $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
    
    $stmt = $link->prepare("
        SELECT ce.user_id, ce.competition_id, ce.registration_status, ce.payment_status,
               c.name as competition_name, c.date as competition_date
        FROM competition_entries ce
        INNER JOIN competitions c ON ce.competition_id = c.id
        WHERE ce.user_id IN ($placeholders)
        ORDER BY c.date DESC
    ");
    $stmt->bind_param(str_repeat('i', count($user_ids)), ...$user_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $competition_entries[$row['user_id']][] = $row;
    }
}

// Get existing coach-athlete relationships
$existing_assignments = [];
$stmt = $link->prepare("SELECT user_id FROM comp_coach_athletes WHERE coach_id = ? AND status = 'active'");
$stmt->bind_param("i", $coach_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $existing_assignments[] = $row['user_id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academy Athletes - Competition Coach</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .athlete-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .athlete-card:hover {
            transform: translateY(-2px);
        }
        .navbar-brand {
            font-weight: bold;
        }
        .btn-action {
            border-radius: 25px;
            padding: 0.5rem 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="coach_dashboard.php">
                <i class="fas fa-trophy me-2"></i>Competition Coach
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($coach_name); ?>
                </span>
                <a class="nav-link" href="coach_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <i class="fas fa-users me-2"></i>
                        Academy Athletes
                    </h2>
                    <a href="coach_dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>

                <!-- Academy Info -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Academy Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Academy:</strong> <?php echo htmlspecialchars($coach_academy ?: 'Not set'); ?></p>
                                <p><strong>Academy ID:</strong> <?php echo $academy_id ?: 'Not set'; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Total Athletes:</strong> <?php echo count($academy_users); ?></p>
                                <p><strong>Assigned to You:</strong> <?php echo count($existing_assignments); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (empty($academy_users)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Athletes Found</h5>
                            <p class="text-muted">
                                <?php if (!$academy_id): ?>
                                    Your coach account is not associated with an academy. Please contact an administrator.
                                <?php else: ?>
                                    No athletes are currently registered in your academy.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Athletes List -->
                    <div class="row">
                        <?php foreach ($academy_users as $user): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="athlete-card card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge <?php echo ($user['role'] === 'competitor') ? 'bg-primary' : 'bg-info'; ?> mb-1">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                                <br>
                                                <span class="badge <?php echo in_array($user['id'], $existing_assignments) ? 'bg-success' : 'bg-secondary'; ?>">
                                                    <?php echo in_array($user['id'], $existing_assignments) ? 'Assigned' : 'Not Assigned'; ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-2">
                                            <?php if ($user['belt_level']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-medal me-1"></i><?php echo htmlspecialchars($user['belt_level']); ?>
                                                </small><br>
                                            <?php endif; ?>
                                            <?php if ($user['weight']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-weight me-1"></i><?php echo htmlspecialchars($user['weight']); ?>kg
                                                </small><br>
                                            <?php endif; ?>
                                            <?php if ($user['birth_year']): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-birthday-cake me-1"></i><?php echo date('Y') - $user['birth_year']; ?> years old
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if (isset($competition_entries[$user['id']])): ?>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <strong>Competitions:</strong><br>
                                                    <?php foreach (array_slice($competition_entries[$user['id']], 0, 3) as $entry): ?>
                                                        <span class="badge bg-light text-dark me-1">
                                                            <?php echo htmlspecialchars($entry['competition_name']); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                    <?php if (count($competition_entries[$user['id']]) > 3): ?>
                                                        <small class="text-muted">+<?php echo count($competition_entries[$user['id']]) - 3; ?> more</small>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-flex gap-2">
                                            <?php if (!in_array($user['id'], $existing_assignments)): ?>
                                                <button type="button" class="btn btn-sm btn-success flex-fill" 
                                                        onclick="assignAthlete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                    <i class="fas fa-user-plus me-1"></i>Assign to Me
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-success flex-fill" disabled>
                                                    <i class="fas fa-check me-1"></i>Already Assigned
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                    onclick="viewAthleteDetails(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-eye"></i>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function assignAthlete(userId, userName) {
            if (confirm('Assign ' + userName + ' to you as their coach?')) {
                // TODO: Implement athlete assignment
                alert('Athlete assignment functionality will be implemented here.');
            }
        }
        
        function viewAthleteDetails(userId) {
            // TODO: Implement athlete details view
            alert('View athlete details for ID: ' + userId);
        }
    </script>
</body>
</html>
