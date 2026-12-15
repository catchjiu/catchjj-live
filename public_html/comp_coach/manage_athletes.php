<?php
/**
 * View Competition Athletes - Competition Coach
 * 
 * UPDATED: Shows all athletes from the coach's academy who are registered for competitions
 * - Automatically includes athletes from competitions (no manual assignment needed)
 * - Coaches can change athlete divisions for competition entries
 * - Simplified view focused on athlete information and competition status
 * - MULTILINGUAL: Supports English and Chinese with automatic browser language detection
 */
require_once 'coach_auth.php';
require_once 'coach_languages.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';

// Get current language
$lang = getCurrentLanguage();

// Get athletes from coach's academy who are registered for competitions
$athletes = getAllAcademyAthletes($coach_id);

// Keep the old variable for backward compatibility in the functions below
$assigned_athletes = getCoachAthletes($coach_id);

// Handle athlete status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $athlete_id = $_POST['athlete_id'] ?? '';
    $action = $_POST['action'] ?? '';
    
    if ($action === 'remove_athlete' && $athlete_id) {
        // Remove athlete from coach's list
        try {
            global $link;
            $stmt = $link->prepare("UPDATE comp_coach_athletes SET status = 'inactive' WHERE coach_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $coach_id, $athlete_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $success_message = getTranslation('athlete_removed', $lang);
                // Refresh athlete list
                $athletes = getAllAcademyAthletes($coach_id);
            } else {
                $error_message = getTranslation('failed_remove_athlete', $lang);
            }
        } catch (Exception $e) {
            $error_message = getTranslation('error_removing_athlete', $lang);
            error_log("Remove athlete error: " . $e->getMessage());
        }
    }
    
    if ($action === 'change_division' && $athlete_id) {
        // Change athlete division
        try {
            global $link;
            $new_age_division = $_POST['new_age_division'] ?? '';
            $new_weight_class = $_POST['new_weight_class'] ?? '';
            $notes = $_POST['division_notes'] ?? '';
            
            if ($new_age_division && $new_weight_class) {
                // Update the competition entry with new division
                $stmt = $link->prepare("UPDATE competition_entries SET age_division = ?, weight_class = ?, updated_at = NOW() WHERE user_id = ?");
                $stmt->bind_param("ssi", $new_age_division, $new_weight_class, $athlete_id);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    $success_message = getTranslation('athlete_division_updated', $lang);
                    // Refresh athlete list
                    $athletes = getAllAcademyAthletes($coach_id);
                } else {
                    $error_message = getTranslation('failed_update_division', $lang);
                }
            } else {
                $error_message = getTranslation('select_both_divisions', $lang);
            }
        } catch (Exception $e) {
            $error_message = getTranslation('error_updating_division', $lang);
            error_log("Change division error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getTranslation('manage_athletes', $lang); ?> - <?php echo getTranslation('competition_coach', $lang); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        .athlete-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1rem;
        }
        .athlete-card:hover {
            transform: translateY(-3px);
        }
        .athlete-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .btn-action {
            border-radius: 20px;
            padding: 0.5rem 1rem;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .division-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.6rem;
            border-radius: 12px;
        }
        .division-info {
            font-size: 0.75rem;
            line-height: 1.2;
        }
        .competitor-count {
            font-weight: 600;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="coach_dashboard.php?lang=<?php echo $lang; ?>">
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
                <a class="nav-link" href="coach_dashboard.php?lang=<?php echo $lang; ?>">
                    <i class="fas fa-home me-1"></i><?php echo getTranslation('dashboard', $lang); ?>
                </a>
                <a class="nav-link active" href="manage_athletes.php?lang=<?php echo $lang; ?>">
                    <i class="fas fa-users me-1"></i><?php echo getTranslation('athletes', $lang); ?>
                </a>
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

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-4 mb-2"><?php echo getTranslation('view_competition_athletes', $lang); ?></h1>
                    <p class="lead mb-0"><?php echo getTranslation('view_manage_divisions', $lang); ?></p>
                </div>

            </div>
        </div>
    </div>

    <div class="container mt-4">
        <!-- Messages -->
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Athletes List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i><?php echo getTranslation('my_academy_competition_athletes', $lang); ?> (<?php echo count($athletes); ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($athletes)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted"><?php echo getTranslation('no_competition_athletes_yet', $lang); ?></h4>
                                <p class="text-muted"><?php echo getTranslation('no_athletes_registered_yet', $lang); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($athletes as $athlete): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="athlete-card card">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-3">
                                                    <?php if ($athlete['profile_picture_url']): ?>
                                                        <img src="../<?php echo htmlspecialchars($athlete['profile_picture_url']); ?>" 
                                                             alt="<?php echo htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']); ?>" 
                                                             class="rounded-circle me-3" 
                                                             style="width: 60px; height: 60px; object-fit: cover;"
                                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <?php endif; ?>
                                                    <div class="athlete-avatar me-3" <?php echo ($athlete['profile_picture_url'] ? 'style="display: none;"' : ''); ?>>
                                                        <?php echo strtoupper(substr($athlete['first_name'], 0, 1) . substr($athlete['last_name'], 0, 1)); ?>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']); ?></h6>
                                                        <small class="text-muted"><?php echo htmlspecialchars($athlete['email']); ?></small>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="badge bg-info division-badge mb-1">
                                                            <?php 
                                                            $competitor_count = $athlete['division_competitors_count'] ?? 0;
                                                            if ($competitor_count > 0) {
                                                                echo $competitor_count . ' ' . getTranslation('in_division', $lang);
                                                            } else {
                                                                echo getTranslation('solo_division', $lang);
                                                            }
                                                            ?>
                                                        </div>
                                                        <div class="small text-muted division-info">
                                                            <?php echo htmlspecialchars($athlete['age_division'] ?? 'N/A'); ?> • 
                                                            <?php echo htmlspecialchars($athlete['weight_class'] ?? 'N/A'); ?> • 
                                                            <?php echo htmlspecialchars($athlete['belt_level'] ?? 'N/A'); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                                                                            <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('belt_level', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['belt_level'] ?? 'N/A'); ?></div>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('weight', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['weight'] ?? 'N/A'); ?> <?php echo getTranslation('kg', $lang); ?></div>
                                                        </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                                                                            <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('birth_year', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['birth_year'] ?? 'N/A'); ?></div>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('weight_class', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['weight_class'] ?? 'N/A'); ?></div>
                                                        </div>
                                                </div>
                                                
                                                <div class="row mb-3">
                                                                                                            <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('age_division', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['age_division'] ?? 'N/A'); ?></div>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted"><?php echo getTranslation('weight_class', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($athlete['weight_class'] ?? 'N/A'); ?></div>
                                                        </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <div class="row">
                                                        <div class="col-3">
                                                            <small class="text-muted"><?php echo getTranslation('competitions', $lang); ?></small>
                                                            <div class="fw-bold"><?php echo $athlete['competition_count'] ?? 0; ?></div>
                                                        </div>
                                                        <div class="col-3">
                                                            <small class="text-muted"><?php echo getTranslation('division_size', $lang); ?></small>
                                                            <div class="fw-bold competitor-count">
                                                                <?php 
                                                                $competitor_count = $athlete['division_competitors_count'] ?? 0;
                                                                if ($competitor_count > 0) {
                                                                    echo $competitor_count . ' ' . getTranslation('competitor', $lang) . ($competitor_count != 1 ? 's' : '');
                                                                } else {
                                                                    echo getTranslation('no_competitors', $lang);
                                                                }
                                                                ?>
                                                            </div>
                                                        </div>
                                                        <div class="col-3">
                                                            <small class="text-muted"><?php echo getTranslation('registration_status', $lang); ?></small>
                                                            <div class="badge <?php echo ($athlete['registration_status'] === 'confirmed') ? 'bg-success' : 'bg-warning'; ?>">
                                                                <?php echo ucfirst($athlete['registration_status'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                        <div class="col-3">
                                                            <small class="text-muted"><?php echo getTranslation('payment_status', $lang); ?></small>
                                                            <div class="badge <?php echo ($athlete['payment_status'] === 'paid') ? 'bg-success' : (($athlete['payment_status'] === 'pending') ? 'bg-warning' : 'bg-danger'); ?>">
                                                                <?php echo ucfirst($athlete['payment_status'] ?? 'N/A'); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                
                                                <div class="d-flex gap-2 mb-2">
                                                    <button type="button" class="btn btn-warning btn-sm btn-action flex-fill" 
                                                            onclick="changeDivision(<?php echo $athlete['id']; ?>, '<?php echo htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']); ?>', '<?php echo htmlspecialchars($athlete['age_division'] ?? ''); ?>', '<?php echo htmlspecialchars($athlete['weight_class'] ?? ''); ?>')">
                                                        <i class="fas fa-exchange-alt me-1"></i><?php echo getTranslation('change_division', $lang); ?>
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

    <!-- Remove Athlete Confirmation Modal -->
    <div class="modal fade" id="removeAthleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo getTranslation('remove_athlete', $lang); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><?php echo getTranslation('confirm_remove_athlete', $lang); ?> <strong id="athleteName"></strong> <?php echo getTranslation('from_athlete_list', $lang); ?>?</p>
                    <p class="text-muted"><?php echo getTranslation('remove_management_only', $lang); ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo getTranslation('cancel', $lang); ?></button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="remove_athlete">
                        <input type="hidden" name="athlete_id" id="athleteId">
                        <button type="submit" class="btn btn-danger"><?php echo getTranslation('remove_athlete', $lang); ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Division Modal -->
    <div class="modal fade" id="changeDivisionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo getTranslation('change_athlete_division', $lang); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><?php echo getTranslation('change_division_for', $lang); ?> <strong id="divisionAthleteName"></strong></p>
                    
                    <form id="changeDivisionForm" method="POST">
                        <input type="hidden" name="action" value="change_division">
                        <input type="hidden" name="athlete_id" id="divisionAthleteId">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_age_division" class="form-label"><?php echo getTranslation('age_division', $lang); ?></label>
                                <select class="form-select" id="new_age_division" name="new_age_division" required>
                                    <option value=""><?php echo getTranslation('select_age_division', $lang); ?></option>
                                    <option value="KID 1">KID 1 (4-5 years)</option>
                                    <option value="KID 2">KID 2 (6-7 years)</option>
                                    <option value="KID 3">KID 3 (8-9 years)</option>
                                    <option value="KID 4">KID 4 (10-11 years)</option>
                                    <option value="JUNIOR 1">JUNIOR 1 (12-13 years)</option>
                                    <option value="JUNIOR 2">JUNIOR 2 (14-15 years)</option>
                                    <option value="ADULT">ADULT (16+ years)</option>
                                    <option value="MASTER 1">MASTER 1 (30-35 years)</option>
                                    <option value="MASTER 2">MASTER 2 (36-40 years)</option>
                                    <option value="MASTER 3">MASTER 3 (41-45 years)</option>
                                    <option value="MASTER 4">MASTER 4 (46-50 years)</option>
                                    <option value="MASTER 5">MASTER 5 (51+ years)</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="new_weight_class" class="form-label"><?php echo getTranslation('weight_class', $lang); ?></label>
                                <select class="form-select" id="new_weight_class" name="new_weight_class" required>
                                    <option value=""><?php echo getTranslation('select_weight_class', $lang); ?></option>
                                    <option value="ROOSTER (~57.5kg)">ROOSTER (~57.5kg)</option>
                                    <option value="LIGHT FEATHER (~64kg)">LIGHT FEATHER (~64kg)</option>
                                    <option value="FEATHER (~70kg)">FEATHER (~70kg)</option>
                                    <option value="LIGHT (~76kg)">LIGHT (~76kg)</option>
                                    <option value="MIDDLE (~82.3kg)">MIDDLE (~82.3kg)</option>
                                    <option value="MIDDLE HEAVY (~88.3kg)">MIDDLE HEAVY (~88.3kg)</option>
                                    <option value="HEAVY (~94.3kg)">HEAVY (~94.3kg)</option>
                                    <option value="SUPER HEAVY (~100.5kg)">SUPER HEAVY (~100.5kg)</option>
                                    <option value="ULTRA HEAVY (100.5kg+)">ULTRA HEAVY (100.5kg+)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="division_notes" class="form-label"><?php echo getTranslation('notes', $lang); ?> (<?php echo getTranslation('optional', $lang); ?>)</label>
                            <textarea class="form-control" id="division_notes" name="division_notes" rows="2" placeholder="<?php echo getTranslation('add_division_change_notes', $lang); ?>"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo getTranslation('cancel', $lang); ?></button>
                    <button type="submit" form="changeDivisionForm" class="btn btn-warning"><?php echo getTranslation('update_division', $lang); ?></button>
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
        function confirmRemoveAthlete(athleteId, athleteName) {
            document.getElementById('athleteId').value = athleteId;
            document.getElementById('athleteName').textContent = athleteName;
            new bootstrap.Modal(document.getElementById('removeAthleteModal')).show();
        }
        
        function changeDivision(athleteId, athleteName, currentAgeDivision, currentWeightClass) {
            document.getElementById('divisionAthleteId').value = athleteId;
            document.getElementById('divisionAthleteName').textContent = athleteName;
            
            // Set current values if they exist
            if (currentAgeDivision) {
                document.getElementById('new_age_division').value = currentAgeDivision;
            }
            if (currentWeightClass) {
                document.getElementById('new_weight_class').value = currentWeightClass;
            }
            
            new bootstrap.Modal(document.getElementById('changeDivisionModal')).show();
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
