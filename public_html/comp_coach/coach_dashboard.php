<?php
/**
 * Coach Dashboard - Competition Management
 * 
 * UPDATED: Now automatically shows all athletes from the coach's academy
 * - Combines directly assigned athletes with academy athletes from competitions
 * - Removes the need for separate "Academy Athletes in Competitions" section
 * - Coaches can manage any athlete from their academy
 * - MULTILINGUAL: Supports English and Chinese with automatic browser language detection
 */
require_once 'coach_auth.php';
require_once 'coach_languages.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';
$coach_academy = $_SESSION['coach_academy'] ?? '';

// Get current language
$lang = getCurrentLanguage();

        // Get athletes from coach's academy who are registered for competitions
        $all_academy_athletes = getAllAcademyAthletes($coach_id);

// Keep the old variables for backward compatibility and statistics
$assigned_athletes = getCoachAthletes($coach_id);
$academy_athletes = getAcademyAthletesFromCompetitions($coach_id);

// Get all competitions with registration counts for this academy
$competitions_with_counts = getAcademyCompetitionRegistrations($coach_id);

// Get all competitions for display
$all_competitions = getAllCompetitions();

// Create a lookup array for competition counts
$athlete_competition_counts = [];
foreach ($all_competitions as $competition) {
    $count = 0;
    foreach ($competitions_with_counts as $comp_with_count) {
        if ($comp_with_count['id'] == $competition['id']) {
            $count = $comp_with_count['athlete_count'];
            break;
        }
    }
    $athlete_competition_counts[$competition['id']] = $count;
}

// Calculate total registrations this month
$current_month = date('Y-m');
$monthly_registrations = 0;
foreach ($all_academy_athletes as $athlete) {
    // Count competitions this month (simplified approach)
    if (isset($athlete['competitions']) && strpos($athlete['competitions'], $current_month) !== false) {
        $monthly_registrations++;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getTranslation('competition_management_dashboard', $lang); ?> - <?php echo getTranslation('competition_coach', $lang); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 2.5rem;
            color: #667eea;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
        }
        .competition-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }
        .competition-card:hover {
            transform: translateY(-3px);
        }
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
        .academy-logo-dashboard {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .academy-logo-dashboard:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3) !important;
        }
        .academy-logo-container {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        
        .athlete-details-modal .form-control-plaintext {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 0.5rem 0.75rem;
            font-weight: 500;
            color: #495057;
        }
        
        .athlete-details-modal .modal-header {
            border-bottom: 2px solid #007bff;
        }
        
        .athlete-details-modal .text-primary {
            color: #007bff !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-trophy me-2"></i><?php echo getTranslation('competition_coach', $lang); ?>
            </a>
            <div class="navbar-nav ms-auto">
                <!-- Language Toggle -->
                <div class="navbar-text me-3">
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="?lang=en" class="btn btn-outline-light <?php echo $lang === 'en' ? 'active' : ''; ?>">EN</a>
                        <a href="?lang=zh" class="btn btn-outline-light <?php echo $lang === 'zh' ? 'active' : ''; ?>">中</a>
                    </div>
                </div>
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($coach_name); ?>
                </span>
                <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#settingsModal">
                    <i class="fas fa-cog me-1"></i><?php echo getTranslation('settings', $lang); ?>
                </a>
                <a class="nav-link" href="coach_logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i><?php echo getTranslation('logout', $lang); ?>
                </a>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-2"><?php echo getTranslation('welcome', $lang); ?>, <?php echo htmlspecialchars($coach_name); ?>!</h1>
                    <p class="lead mb-0">
                        <?php if ($coach_academy): ?>
                            <?php echo getTranslation('managing_athletes_from', $lang); ?> <?php echo htmlspecialchars($coach_academy); ?>
                        <?php else: ?>
                            <?php echo getTranslation('competition_management_dashboard', $lang); ?>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <?php if (isset($_SESSION['coach_academy_logo']) && $_SESSION['coach_academy_logo']): ?>
                        <div class="academy-logo-container mb-3">
                            <img src="<?php echo htmlspecialchars($_SESSION['coach_academy_logo']); ?>" 
                                 alt="<?php echo htmlspecialchars($coach_academy); ?> Logo" 
                                 class="academy-logo-dashboard" 
                                 style="max-height: 80px; max-width: 200px; object-fit: contain; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                        </div>
                    <?php endif; ?>
                    <a href="manage_athletes.php?lang=<?php echo $lang; ?>" class="btn btn-light btn-lg btn-action">
                        <i class="fas fa-users me-2"></i><?php echo getTranslation('manage_athletes', $lang); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars(urldecode($_GET['success'])); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Row -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="stat-card text-center">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo count($all_academy_athletes); ?></div>
                    <div class="text-muted"><?php echo getTranslation('my_academy_athletes', $lang); ?></div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="stat-card text-center">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-medal"></i>
                    </div>
                    <div class="stat-number"><?php echo count($all_academy_athletes); ?></div>
                    <div class="text-muted"><?php echo getTranslation('competition_athletes', $lang); ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card text-center">
                    <div class="stat-icon mb-3">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-number"><?php echo count($all_competitions); ?></div>
                    <div class="text-muted"><?php echo getTranslation('active_competitions', $lang); ?></div>
                </div>
            </div>
        </div>





        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i><?php echo getTranslation('quick_actions', $lang); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <a href="manage_athletes.php?lang=<?php echo $lang; ?>" class="btn btn-warning w-100 btn-action">
                                    <i class="fas fa-users me-2"></i><?php echo getTranslation('manage_athletes', $lang); ?>
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <a href="view_brackets.php?lang=<?php echo $lang; ?>" class="btn btn-secondary w-100 btn-action">
                                    <i class="fas fa-sitemap me-2"></i><?php echo getTranslation('view_brackets', $lang); ?>
                                </a>
                            </div>
                            <div class="col-md-4 mb-2">
                                <!-- Manage Academies button removed - coaches should not have access to this feature -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Athletes -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i><?php echo getTranslation('my_academy_competition_athletes', $lang); ?>
                            <a href="manage_athletes.php?lang=<?php echo $lang; ?>" class="btn btn-sm btn-light float-end"><?php echo getTranslation('view_all', $lang); ?></a>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($all_academy_athletes)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-users fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-2"><?php echo getTranslation('no_athletes_yet', $lang); ?></p>
                                <small class="text-muted"><?php echo getTranslation('athletes_will_appear', $lang); ?></small>
                            </div>
                        <?php else: ?>
                            <?php foreach (array_slice($all_academy_athletes, 0, 5) as $athlete): ?>
                                <div class="athlete-card card mb-2">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-envelope me-1"></i><?php echo getTranslation('email', $lang); ?>: <?php echo htmlspecialchars($athlete['email']); ?>
                                                </small>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i><?php echo getTranslation('role', $lang); ?>: <?php echo htmlspecialchars(ucfirst($athlete['role'])); ?>
                                                </small>
                                                <?php if (isset($athlete['competition_count'])): ?>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-medal me-1"></i><?php echo $athlete['competition_count']; ?> <?php echo getTranslation('competition_s', $lang); ?>
                                                </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block mb-1">
                                                    <span class="badge bg-info"><?php echo getTranslation('academy_member', $lang) ?? 'Academy Member'; ?></span>
                                                </small>
                                                <div class="text-center">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="viewAthleteDetails(<?php echo $athlete['id']; ?>, '<?php echo htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']); ?>', '<?php echo htmlspecialchars($athlete['email'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['birth_year'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['weight'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['belt_level'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['age_division'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['weight_class'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['competition_count'] ?? '0'); ?>', '<?php echo htmlspecialchars($athlete['competitions'] ?? ''); ?>')">
                                                        <i class="fas fa-eye me-1"></i><?php echo getTranslation('view_details', $lang) ?? 'View Details'; ?>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Next Competition -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-trophy me-2"></i><?php echo getTranslation('next_competition', $lang); ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($all_competitions)): ?>
                            <p class="text-muted text-center"><?php echo getTranslation('no_upcoming_competitions', $lang); ?></p>
                        <?php else: ?>
                            <?php 
                            $next_competition = $all_competitions[0]; // Get the first (most recent) competition
                            ?>
                            <div class="text-center py-4">
                                <h4 class="text-primary mb-3"><?php echo htmlspecialchars($next_competition['name']); ?></h4>
                                <div class="d-flex justify-content-center align-items-center mb-3">
                                    <i class="fas fa-calendar-alt fa-2x text-info me-3"></i>
                                    <div class="text-start">
                                        <h5 class="mb-1"><?php echo date('l, F j, Y', strtotime($next_competition['date'])); ?></h5>
                                        <small class="text-muted">
                                            <?php 
                                            if (isset($next_competition['start_time']) && $next_competition['start_time']) {
                                                // Format the start_time from the database
                                                $time = new DateTime($next_competition['start_time']);
                                                echo $time->format('g:i A');
                                            } else {
                                                // Fallback to default time if start_time is not set
                                                echo '9:00 AM';
                                            }
                                            ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="badge bg-success fs-6">
                                    <i class="fas fa-users me-2"></i>
                                    <?php 
                                    // Direct database query to get total athletes for this competition
                                    $total_competition_athletes = 0;
                                    $stmt = $link->prepare("SELECT COUNT(*) as total FROM competition_entries WHERE competition_id = ? AND registration_status = 'confirmed'");
                                    $stmt->bind_param("i", $next_competition['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    if ($result && $row = $result->fetch_assoc()) {
                                        $total_competition_athletes = $row['total'];
                                    }
                                    echo $total_competition_athletes;
                                    ?> <?php echo getTranslation('athletes_registered', $lang); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>



    </div>

    <!-- Athlete Details Modal -->
    <div class="modal fade athlete-details-modal" id="athleteDetailsModal" tabindex="-1" aria-labelledby="athleteDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="athleteDetailsModalLabel">
                        <i class="fas fa-user me-2"></i>Athlete Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-user-circle me-2"></i>Personal Information
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Full Name</label>
                                <div class="form-control-plaintext" id="athlete_name"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Email</label>
                                <div class="form-control-plaintext" id="athlete_email"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Birth Year</label>
                                <div class="form-control-plaintext" id="athlete_birth_year"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-medal me-2"></i>Competition Details
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Belt Level</label>
                                <div class="form-control-plaintext" id="athlete_belt_level"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Age Division</label>
                                <div class="form-control-plaintext" id="athlete_age_division"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Weight Class</label>
                                <div class="form-control-plaintext" id="athlete_weight_class"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Weight</label>
                                <div class="form-control-plaintext" id="athlete_weight"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-trophy me-2"></i>Competition History
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Total Competitions</label>
                                <div class="form-control-plaintext" id="athlete_competition_count"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Competitions Participated</label>
                                <div class="form-control-plaintext" id="athlete_competitions"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <?php echo getTranslation('close', $lang) ?? 'Close'; ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Modal -->
    <div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="settingsModalLabel">
                        <i class="fas fa-cog me-2"></i><?php echo getTranslation('settings', $lang); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Password Change Form -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            <i class="fas fa-key me-2"></i><?php echo getTranslation('change_password', $lang); ?>
                        </h6>
                        <form id="passwordChangeForm" method="POST" action="change_password_handler.php">
                            <input type="hidden" name="lang" value="<?php echo $lang; ?>">
                            <div class="mb-3">
                                <label for="current_password" class="form-label"><?php echo getTranslation('current_password', $lang); ?></label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label"><?php echo getTranslation('new_password', $lang); ?></label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="form-text"><?php echo getTranslation('password_requirements', $lang); ?></div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label"><?php echo getTranslation('confirm_password', $lang); ?></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i><?php echo getTranslation('update_password', $lang); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Language Settings -->
                    <div class="mb-3">
                        <h6 class="mb-3">
                            <i class="fas fa-globe me-2"></i><?php echo getTranslation('language_preferences', $lang); ?>
                        </h6>
                        <div class="btn-group w-100" role="group">
                            <a href="?lang=en" class="btn btn-outline-primary <?php echo $lang === 'en' ? 'active' : ''; ?>">
                                <i class="fas fa-flag me-1"></i>English
                            </a>
                            <a href="?lang=zh" class="btn btn-outline-primary <?php echo $lang === 'zh' ? 'active' : ''; ?>">
                                <i class="fas fa-flag me-1"></i>中文
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <?php echo getTranslation('close', $lang); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewAthleteDetails(athleteId, fullName, email, birthYear, weight, beltLevel, ageDivision, weightClass, competitionCount, competitions) {
            // Populate the modal with athlete details
            document.getElementById('athlete_name').textContent = fullName;
            document.getElementById('athlete_email').textContent = email || 'Not provided';
            document.getElementById('athlete_birth_year').textContent = birthYear || 'Not provided';
            document.getElementById('athlete_weight').textContent = weight ? weight + ' kg' : 'Not provided';
            document.getElementById('athlete_belt_level').textContent = beltLevel ? beltLevel.charAt(0).toUpperCase() + beltLevel.slice(1) + ' Belt' : 'Not provided';
            document.getElementById('athlete_age_division').textContent = ageDivision || 'Not provided';
            document.getElementById('athlete_weight_class').textContent = weightClass || 'Not provided';
            document.getElementById('athlete_competition_count').textContent = competitionCount + ' competition(s)';
            document.getElementById('athlete_competitions').textContent = competitions || 'No competitions yet';
            
            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('athleteDetailsModal'));
            modal.show();
        }
        

        
        // Password change form validation
        document.addEventListener('DOMContentLoaded', function() {
            const passwordForm = document.getElementById('passwordChangeForm');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('<?php echo getTranslation('passwords_dont_match', $lang); ?>');
                        return false;
                    }
                    
                    if (newPassword.length < 8) {
                        e.preventDefault();
                        alert('<?php echo getTranslation('password_too_short', $lang); ?>');
                        return false;
                    }
                    
                    if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/.test(newPassword)) {
                        e.preventDefault();
                        alert('<?php echo getTranslation('password_requirements_not_met', $lang); ?>');
                        return false;
                    }
                });
            }
        });
    </script>
</body>
</html>
