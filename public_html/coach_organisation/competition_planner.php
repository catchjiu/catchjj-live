<?php
session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header('Location: ../admin/admin_login.html');
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$message = $_GET['message'] ?? '';
$error = $_GET['error'] ?? '';

// Get competitions
$competitions = [];
$stmt = $link->prepare("
    SELECT id, name, date, location, status 
    FROM competitions 
    WHERE status IN ('upcoming', 'active') 
    ORDER BY date ASC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $competitions[] = $row;
}

// Get academies for gym separation logic
$academies = [];
$stmt = $link->prepare("SELECT id, name, logo_url FROM academies WHERE is_active = 1");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $academies[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competition Planner - Coach Organization</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .competition-card {
            transition: transform 0.2s;
            border: 2px solid #e9ecef;
        }
        .competition-card:hover {
            transform: translateY(-5px);
            border-color: #007bff;
            box-shadow: 0 4px 15px rgba(0,123,255,0.1);
        }
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
        }
        .feature-icon {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-trophy me-2"></i>Competition Planner
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../coach/coach_dashboard.php">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-3">
                <i class="fas fa-chess-board me-3"></i>Competition Bracket Planner
            </h1>
            <p class="lead">Generate professional brackets, schedule matches, and optimize tournament flow</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Competition Selection -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Select Competition to Plan
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($competitions)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No Competitions Available</h5>
                        <p class="text-muted">There are no upcoming or active competitions to plan.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($competitions as $competition): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card competition-card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title text-primary">
                                            <i class="fas fa-trophy me-2"></i><?php echo htmlspecialchars($competition['name']); ?>
                                        </h6>
                                        
                                        <div class="mb-2">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('M j, Y', strtotime($competition['date'])); ?>
                                            </small>
                                        </div>
                                        
                                        <?php if ($competition['location']): ?>
                                            <div class="mb-2">
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($competition['location']); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="mb-3">
                                            <span class="badge bg-<?php echo $competition['status'] === 'active' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($competition['status']); ?>
                                            </span>
                                        </div>
                                        
                                        <button class="btn btn-primary btn-sm w-100 mb-2" 
                                                onclick="planCompetition(<?php echo $competition['id']; ?>, '<?php echo htmlspecialchars($competition['name']); ?>')">
                                            <i class="fas fa-magic me-1"></i>Plan Competition
                                        </button>
                                        
                                        <button class="btn btn-outline-info btn-sm w-100 mb-2" 
                                                onclick="viewBrackets(<?php echo $competition['id']; ?>)">
                                            <i class="fas fa-eye me-1"></i>View Brackets
                                        </button>
                                        
                                        <button class="btn btn-outline-warning btn-sm w-100 mb-2" 
                                                onclick="clearBrackets(<?php echo $competition['id']; ?>, '<?php echo htmlspecialchars($competition['name']); ?>')">
                                            <i class="fas fa-trash me-1"></i>Clear Brackets
                                        </button>
                                        
                                        <a href="match_selector.php?competition_id=<?php echo $competition['id']; ?>" 
                                           class="btn btn-success btn-sm w-100 mb-2">
                                            <i class="fas fa-fist-raised me-1"></i>BJJ Scoreboard
                                        </a>
                                        <a href="bjj_scoreboard_offline.php" 
                                           class="btn btn-outline-secondary btn-sm w-100">
                                            <i class="fas fa-wifi-slash me-1"></i>Offline Scoreboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Match Duration Reference -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Match Duration Reference
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6 class="text-primary">Kid Divisions</h6>
                        <ul class="list-unstyled">
                            <li><strong>Kid 1 & 2:</strong> 2 minutes</li>
                            <li><strong>Kid 3 & 4:</strong> 3 minutes</li>
                            <li><strong>Kid 5 & 6:</strong> 4 minutes</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6 class="text-primary">Tournament Features</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Gym separation logic</li>
                            <li><i class="fas fa-check text-success me-2"></i>2-match breaks</li>
                            <li><i class="fas fa-check text-success me-2"></i>Automatic timing</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h6 class="text-primary">Bracket Types</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-arrow-down text-primary me-2"></i>Single Elimination</li>
                            <li><i class="fas fa-arrows-alt-v text-primary me-2"></i>Double Elimination</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function planCompetition(competitionId, competitionName) {
            // Create modal for bracket configuration
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.id = 'bracketConfigModal';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Configure Tournament Brackets</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="bracketConfigForm">
                                <div class="mb-3">
                                    <label for="bracketType" class="form-label">Tournament Format</label>
                                    <select class="form-select" id="bracketType" name="elimination_type" required>
                                        <option value="">Select format...</option>
                                        <option value="single">Single Elimination</option>
                                        <option value="double">Double Elimination</option>
                                        <option value="round_robin">Round Robin</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="numberOfMats" class="form-label">Number of Mats</label>
                                    <select class="form-select" id="numberOfMats" name="number_of_mats" required>
                                        <option value="">Select number of mats...</option>
                                        <option value="1">1 Mat</option>
                                        <option value="2">2 Mats</option>
                                        <option value="3">3 Mats</option>
                                        <option value="4">4 Mats</option>
                                    </select>
                                </div>
                                <div class="alert alert-info">
                                    <small>
                                        <strong>Match Duration Reference:</strong><br>
                                        • Kid 1 & 2: 2 minutes<br>
                                        • Kid 3 & 4: 3 minutes<br>
                                        • Kid 5 & 6: 4 minutes<br>
                                        • Adult/Master: 5 minutes
                                    </small>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" onclick="submitBracketConfig(${competitionId})">Generate Brackets</button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Show modal
            const bootstrapModal = new bootstrap.Modal(modal);
            bootstrapModal.show();
            
            // Clean up modal after it's hidden
            modal.addEventListener('hidden.bs.modal', function() {
                document.body.removeChild(modal);
            });
        }

        function submitBracketConfig(competitionId) {
            const form = document.getElementById('bracketConfigForm');
            const formData = new FormData(form);
            
            if (!formData.get('elimination_type') || !formData.get('number_of_mats')) {
                alert('Please select both tournament format and number of mats.');
                return;
            }
            
            // Create form and submit
            const submitForm = document.createElement('form');
            submitForm.method = 'POST';
            submitForm.action = 'generate_brackets.php';
            
            const competitionInput = document.createElement('input');
            competitionInput.type = 'hidden';
            competitionInput.name = 'competition_id';
            competitionInput.value = competitionId;
            
            const typeInput = document.createElement('input');
            typeInput.type = 'hidden';
            typeInput.name = 'elimination_type';
            typeInput.value = formData.get('elimination_type');
            
            const matsInput = document.createElement('input');
            matsInput.type = 'hidden';
            matsInput.name = 'number_of_mats';
            matsInput.value = formData.get('number_of_mats');
            
            submitForm.appendChild(competitionInput);
            submitForm.appendChild(typeInput);
            submitForm.appendChild(matsInput);
            document.body.appendChild(submitForm);
            
            // Close modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('bracketConfigModal'));
            modal.hide();
            
            // Submit form
            submitForm.submit();
        }

        function viewBrackets(competitionId) {
            window.location.href = 'view_brackets.php?competition_id=' + competitionId;
        }

        function clearBrackets(competitionId, competitionName) {
            // Show confirmation dialog
            if (confirm('Are you sure you want to clear all brackets for "' + competitionName + '"?\n\nThis will delete all existing brackets and match schedules for this competition. This action cannot be undone.')) {
                // Create form and submit to clear brackets
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'clear_brackets.php';
                
                const competitionInput = document.createElement('input');
                competitionInput.type = 'hidden';
                competitionInput.name = 'competition_id';
                competitionInput.value = competitionId;
                
                form.appendChild(competitionInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
