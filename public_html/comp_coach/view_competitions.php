<?php
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';

// Get all competitions
$competitions = getAllCompetitions();

// Get coach's athletes
$athletes = getCoachAthletes($coach_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Competitions - Competition Coach</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .competition-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 2rem;
        }
        .competition-card:hover {
            transform: translateY(-5px);
        }
        .division-badge {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            margin: 0.1rem;
        }
        .status-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        .btn-action {
            border-radius: 20px;
            padding: 0.5rem 1rem;
        }
        .live-bracket-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .live-bracket-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        .belt-level {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        .competitor-count {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 0.25rem 0.75rem;
            font-weight: bold;
        }
        .competition-summary {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: none;
            border-radius: 10px;
        }
        .summary-stat {
            padding: 0.5rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.3);
            margin: 0.25rem;
        }
        .summary-stat strong {
            color: #1976d2;
            font-size: 1.5rem;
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
                <a class="nav-link" href="coach_dashboard.php">
                    <i class="fas fa-home me-1"></i>Dashboard
                </a>
                <a class="nav-link" href="manage_athletes.php">
                    <i class="fas fa-users me-1"></i>Athletes
                </a>
                <a class="nav-link active" href="view_competitions.php">
                    <i class="fas fa-trophy me-1"></i>Competitions
                </a>
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($coach_name); ?>
                </span>
                <a class="nav-link" href="coach_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1 class="display-4 mb-2">Competition Brackets</h1>
            <p class="lead mb-0">View live brackets and register athletes for upcoming tournaments</p>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Filter Options -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="showOnlyLiveBrackets" checked>
                            <label class="form-check-label" for="showOnlyLiveBrackets">
                                <i class="fas fa-trophy me-2"></i>Show only competitions with live brackets
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if (empty($competitions)): ?>
            <div class="text-center py-5">
                <i class="fas fa-trophy fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">No Competitions Available</h4>
                <p class="text-muted">There are currently no upcoming competitions.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($competitions as $competition): ?>
                    <div class="col-12">
                        <div class="competition-card card">
                            <div class="card-header bg-primary text-white">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h4 class="mb-1"><?php echo htmlspecialchars($competition['name']); ?></h4>
                                        <p class="mb-0">
                                            <i class="fas fa-calendar me-2"></i>
                                            <?php echo date('l, F j, Y', strtotime($competition['date'])); ?>
                                            <span class="ms-3">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php 
                                                if (isset($competition['start_time']) && $competition['start_time']) {
                                                    $time = new DateTime($competition['start_time']);
                                                    echo $time->format('g:i A');
                                                } else {
                                                    echo '9:00 AM';
                                                }
                                                ?>
                                            </span>
                                            <span class="ms-3">
                                                <i class="fas fa-map-marker-alt me-1"></i>
                                                <?php echo htmlspecialchars($competition['location']); ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <?php
                                        $status_class = '';
                                        $status_text = '';
                                        switch ($competition['status']) {
                                            case 'upcoming':
                                                $status_class = 'bg-success';
                                                $status_text = 'Upcoming';
                                                break;
                                            case 'active':
                                                $status_class = 'bg-warning';
                                                $status_text = 'Active';
                                                break;
                                            case 'completed':
                                                $status_class = 'bg-secondary';
                                                $status_text = 'Completed';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'bg-danger';
                                                $status_text = 'Cancelled';
                                                break;
                                        }
                                        ?>
                                        <span class="status-badge badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <?php if ($competition['description']): ?>
                                    <p class="card-text mb-3"><?php echo htmlspecialchars($competition['description']); ?></p>
                                <?php endif; ?>
                                
                                <!-- Competition Summary -->
                                <?php
                                $live_brackets = getLiveBrackets($competition['id']);
                                $total_brackets = count($live_brackets);
                                $total_competitors = array_sum(array_column($live_brackets, 'current_participants'));
                                ?>
                                <div class="alert competition-summary mb-3">
                                    <div class="row text-center">
                                        <div class="col-md-4">
                                            <div class="summary-stat">
                                                <strong><?php echo $total_brackets; ?></strong><br>
                                                <small class="text-muted">Live Brackets</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="summary-stat">
                                                <strong><?php echo $total_competitors; ?></strong><br>
                                                <small class="text-muted">Total Competitors</small>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="summary-stat">
                                                <strong><?php echo $athlete_count; ?></strong><br>
                                                <small class="text-muted">Your Athletes</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <small class="text-muted">Registration Deadline</small>
                                        <div class="fw-bold">
                                            <?php if ($competition['registration_deadline']): ?>
                                                <?php echo date('M j, Y', strtotime($competition['registration_deadline'])); ?>
                                            <?php else: ?>
                                                Not specified
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Max Participants</small>
                                        <div class="fw-bold">
                                            <?php echo $competition['max_participants'] ?: 'Unlimited'; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Your Athletes</small>
                                        <div class="fw-bold">
                                            <?php 
                                            $athlete_count = getCoachAthletesInCompetition($coach_id, $competition['id']);
                                            echo $athlete_count; 
                                            ?>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Actions</small>
                                        <div>
                                            <a href="competition_details.php?id=<?php echo $competition['id']; ?>" class="btn btn-info btn-sm btn-action">
                                                <i class="fas fa-eye me-1"></i>View Details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Live Brackets -->
                                <div class="mt-4">
                                    <h6 class="mb-3">
                                        <i class="fas fa-trophy me-2"></i>Live Brackets
                                    </h6>
                                    <div class="row">
                                        <?php
                                        if (!empty($live_brackets)):
                                            foreach ($live_brackets as $bracket):
                                        ?>
                                            <div class="col-md-4 col-lg-3 mb-2">
                                                <div class="card border-0 bg-success text-white live-bracket-card">
                                                    <div class="card-body p-2 text-center">
                                                        <div class="belt-level"><?php echo htmlspecialchars($bracket['belt_level']); ?> Belt</div>
                                                        <div class="small"><?php echo htmlspecialchars($bracket['age_division']); ?></div>
                                                        <div class="small"><?php echo htmlspecialchars($bracket['weight_class']); ?></div>
                                                        <div class="small">
                                                            <?php if ($bracket['min_weight'] > 0): ?>
                                                                <?php echo $bracket['min_weight']; ?>kg - 
                                                            <?php endif; ?>
                                                            <?php echo $bracket['max_weight'] < 999 ? $bracket['max_weight'] . 'kg' : $bracket['max_weight'] . '+'; ?>
                                                        </div>
                                                        <div class="competitor-count">
                                                            <?php echo $bracket['current_participants']; ?> competitors
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php 
                                            endforeach;
                                        else:
                                        ?>
                                            <div class="col-12">
                                                <p class="text-muted text-center">No live brackets yet. Divisions will appear here once competitors register.</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Quick Actions -->
                                <div class="mt-4 pt-3 border-top">
                                    <div class="d-flex gap-2 flex-wrap">
                                        <a href="register_athlete.php?competition=<?php echo $competition['id']; ?>" class="btn btn-success btn-action">
                                            <i class="fas fa-user-plus me-2"></i>Register Athlete
                                        </a>
                                        <a href="competition_details.php?id=<?php echo $competition['id']; ?>" class="btn btn-info btn-action">
                                            <i class="fas fa-list me-2"></i>View All Entries
                                        </a>
                                        <a href="manage_registrations.php?competition=<?php echo $competition['id']; ?>" class="btn btn-warning btn-action">
                                            <i class="fas fa-edit me-2"></i>Manage Entries
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const showOnlyLiveBrackets = document.getElementById('showOnlyLiveBrackets');
            const competitionCards = document.querySelectorAll('.competition-card');
            
            function filterCompetitions() {
                const showOnlyLive = showOnlyLiveBrackets.checked;
                
                competitionCards.forEach(card => {
                    const liveBracketsSection = card.querySelector('.alert-info');
                    const hasLiveBrackets = liveBracketsSection && 
                        liveBracketsSection.querySelector('strong').textContent.trim() !== '0';
                    
                    if (showOnlyLive && !hasLiveBrackets) {
                        card.style.display = 'none';
                    } else {
                        card.style.display = 'block';
                    }
                });
            }
            
            showOnlyLiveBrackets.addEventListener('change', filterCompetitions);
            
            // Initial filter
            filterCompetitions();
        });
    </script>
</body>
</html>
