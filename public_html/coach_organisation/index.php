<?php
session_start();
require_once '../db_config.php';

// Check if user is logged in and has admin permissions
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header('Location: ../admin/admin_login.html');
    exit();
}

$admin_id = $_SESSION['admin_id'] ?? $_SESSION['id'] ?? 0;
$admin_name = $_SESSION['admin_name'] ?? $_SESSION['username'] ?? 'Admin';

// Get quick stats
$competition_count = 0;
$bracket_count = 0;

try {
    $stmt = $link->prepare("SELECT COUNT(*) as count FROM competitions WHERE status IN ('upcoming', 'active')");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $competition_count = $result->fetch_assoc()['count'];
    }
    
    $stmt = $link->prepare("SELECT COUNT(*) as count FROM competition_brackets");
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $bracket_count = $result->fetch_assoc()['count'];
    }
} catch (Exception $e) {
    // Ignore errors for stats
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coach Organization Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
        }
        .feature-card {
            transition: transform 0.2s;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .stats-card {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
        }
        .quick-action {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border: none;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-trophy me-2"></i>Coach Organization
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($admin_name); ?>
                </span>
                <a class="nav-link" href="../coach/coach_dashboard.php">
                    <i class="fas fa-arrow-left me-1"></i>Back to Admin Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 mb-3">
                <i class="fas fa-chess-board me-3"></i>Competition Management System
            </h1>
            <p class="lead">Professional tournament planning, bracket generation, and match management</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container my-5">
        <!-- Quick Stats -->
        <div class="row mb-5">
            <div class="col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2"><?php echo $competition_count; ?></div>
                        <h5 class="mb-0">Active Competitions</h5>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card stats-card h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2"><?php echo $bracket_count; ?></div>
                        <h5 class="mb-0">Generated Brackets</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Features -->
        <div class="row mb-5">
            <div class="col-lg-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-magic fa-3x text-primary"></i>
                        </div>
                        <h4 class="card-title">Competition Planner</h4>
                        <p class="card-text">
                            Generate professional tournament brackets with intelligent gym separation logic, 
                            automatic match scheduling, and optimal timing calculations.
                        </p>
                        <a href="competition_planner.php" class="btn btn-primary">
                            <i class="fas fa-rocket me-2"></i>Start Planning
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-sitemap fa-3x text-success"></i>
                        </div>
                        <h4 class="card-title">Bracket Management</h4>
                        <p class="card-text">
                            View and manage generated brackets, track tournament progress, 
                            and manage match schedules with beautiful visual representations.
                        </p>
                        <a href="competition_planner.php" class="btn btn-success">
                            <i class="fas fa-eye me-2"></i>View Brackets
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 mb-4">
                <div class="card feature-card h-100">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-university fa-3x text-purple"></i>
                        </div>
                        <h4 class="card-title">Academy Management</h4>
                        <p class="card-text">
                            Add, edit, and manage competition academies, upload logos, 
                            and control academy status for tournament organization.
                        </p>
                        <a href="manage_academies.php" class="btn btn-purple">
                            <i class="fas fa-university me-2"></i>Manage Academies
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card quick-action">
                    <div class="card-body text-center">
                        <h4 class="mb-3">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h4>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                            <a href="competition_planner.php" class="btn btn-light btn-lg">
                                <i class="fas fa-plus me-2"></i>Create New Tournament
                            </a>
                            <a href="competition_planner.php" class="btn btn-light btn-lg">
                                <i class="fas fa-clock me-2"></i>View Match Schedule
                            </a>
                            <a href="manage_academies.php" class="btn btn-light btn-lg">
                                <i class="fas fa-university me-2"></i>Manage Academies
                            </a>
                            <a href="competition_planner.php" class="btn btn-light btn-lg">
                                <i class="fas fa-chart-bar me-2"></i>Tournament Analytics
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Information -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>System Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary">Features</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Smart bracket generation</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Gym separation logic</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Automatic match timing</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Professional visual design</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary">Tournament Types</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-arrow-down text-primary me-2"></i>Single Elimination</li>
                                    <li><i class="fas fa-arrows-alt-v text-primary me-2"></i>Double Elimination</li>
                                    <li><i class="fas fa-clock text-primary me-2"></i>Age-based timing</li>
                                    <li><i class="fas fa-users text-primary me-2"></i>Multi-academy support</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
