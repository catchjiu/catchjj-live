<?php
/**
 * Register Athlete - Competition Coach
 * 
 * Allows coaches to register new athletes or assign existing athletes to competitions
 * - Supports profile picture uploads with masking
 * - Automatically calculates age divisions and weight classes
 * - Integrates with competition registration system
 */
require_once 'coach_auth.php';

// Require authentication
requireCoachAccess();

$coach_id = getCurrentCoachId();
$coach_name = $_SESSION['coach_name'] ?? 'Coach';

$error_message = '';
$success_message = '';

// Get available competitions
$competitions = getAllCompetitions();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug logging
    error_log("Athlete registration form submitted");
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $birth_year = $_POST['birth_year'] ?? '';
    $weight = $_POST['weight'] ?? '';
    $belt_level = $_POST['belt_level'] ?? '';
    $age_division = $_POST['age_division'] ?? '';
    $weight_class = $_POST['weight_class'] ?? '';
    $competition_id = $_POST['competition_id'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $gender = $_POST['gender'] ?? 'male'; // Default to male if not provided
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($birth_year) || 
        empty($weight) || empty($belt_level) || empty($age_division) || empty($weight_class) || empty($competition_id)) {
        $error_message = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif ($birth_year < 1900 || $birth_year > date('Y')) {
        $error_message = 'Please enter a valid birth year.';
    } elseif ($weight <= 0 || $weight > 500) {
        $error_message = 'Weight must be between 10 and 500 kg.';
    } elseif (empty($age_division) || empty($weight_class)) {
        $error_message = 'Please select both age division and weight class.';
    } elseif (!in_array($age_division, ['KID 1', 'KID 2', 'KID 3', 'KID 4', 'KID 5', 'KID 6'])) {
        $error_message = 'Please select a valid age division.';
    } else {
        // Validate weight class based on age division
        $valid_weight_classes = [
            'KID 1' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY'],
            'KID 2' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY'],
            'KID 3' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY'],
            'KID 4' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY'],
            'KID 5' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY'],
            'KID 6' => ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY']
        ];
        
        if (!in_array($weight_class, $valid_weight_classes[$age_division])) {
            $error_message = 'Please select a valid weight class for the selected age division.';
        } else {
            try {
                global $link;
                
                // Start transaction
                $link->begin_transaction();
                
                // Get coach's academy_id
                $stmt = $link->prepare("SELECT academy_id FROM comp_coaches WHERE id = ?");
                $stmt->bind_param("i", $coach_id);
                $stmt->execute();
                $coach_result = $stmt->get_result();
                
                if ($coach_result->num_rows === 0) {
                    throw new Exception("Coach not found");
                }
                
                $coach_data = $coach_result->fetch_assoc();
                $academy_id = $coach_data['academy_id'];
                
                if (!$academy_id) {
                    throw new Exception("Coach is not associated with an academy");
                }
                
                // Check if user already exists
                $stmt = $link->prepare("SELECT id, academy_id FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                // Get profile picture URL if uploaded
                $profile_picture_url = $_POST['profile_picture_url'] ?? null;
                
                if ($result->num_rows > 0) {
                    // User exists, get their ID
                    $user = $result->fetch_assoc();
                    $user_id = $user['id'];
                    
                    // Update user's academy_id if they don't have one or if it's different
                    if (empty($user['academy_id']) || $user['academy_id'] != $academy_id) {
                        $stmt = $link->prepare("UPDATE users SET academy_id = ? WHERE id = ?");
                        $stmt->bind_param("ii", $academy_id, $user_id);
                        $stmt->execute();
                    }
                    
                    // Update profile picture if provided
                    if ($profile_picture_url) {
                        $stmt = $link->prepare("UPDATE users SET profile_picture_url = ? WHERE id = ?");
                        $stmt->bind_param("si", $profile_picture_url, $user_id);
                        $stmt->execute();
                    }
                    
                    // Check if already assigned to this coach
                    $stmt = $link->prepare("SELECT id FROM comp_coach_athletes WHERE coach_id = ? AND user_id = ?");
                    $stmt->bind_param("ii", $coach_id, $user_id);
                    $stmt->execute();
                    
                    if ($stmt->get_result()->num_rows > 0) {
                        $error_message = 'This athlete is already assigned to you.';
                    } else {
                        // Assign existing user to coach
                        $stmt = $link->prepare("INSERT INTO comp_coach_athletes (coach_id, user_id, notes) VALUES (?, ?, ?)");
                        $stmt->bind_param("iis", $coach_id, $user_id, $notes);
                        $stmt->execute();
                    }
                    
                    // Check if user is already registered for this competition
                    $stmt = $link->prepare("SELECT id FROM competition_entries WHERE competition_id = ? AND user_id = ?");
                    $stmt->bind_param("ii", $competition_id, $user_id);
                    $stmt->execute();
                    
                    if ($stmt->get_result()->num_rows > 0) {
                        $error_message = 'This athlete is already registered for this competition.';
                    } else {
                        // Get user's gender from their profile
                        $gender_stmt = $link->prepare("SELECT gender FROM users WHERE id = ?");
                        $gender_stmt->bind_param("i", $user_id);
                        $gender_stmt->execute();
                        $gender_result = $gender_stmt->get_result();
                        $user_data = $gender_result->fetch_assoc();
                        $user_gender = $user_data['gender'] ?? 'male'; // Default to male if not set
                        $gender_stmt->close();
                        
                        // Register existing user for competition
                        $stmt = $link->prepare("INSERT INTO competition_entries (competition_id, user_id, gender, birth_year, weight, belt_level, age_division, weight_class, registration_status, payment_status, academy_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?)");
                        $stmt->bind_param("iiisidsssi", $competition_id, $user_id, $user_gender, $birth_year, $weight, $belt_level, $age_division, $weight_class, $academy_id);
                        $stmt->execute();
                        
                        $success_message = "Existing athlete registered successfully! They have been assigned to the $age_division - $weight_class division.";
                        
                        // Clear form data
                        $_POST = array();
                    }
                } else {
                    // Create new user
                    
                    // Get academy name
                    $stmt = $link->prepare("SELECT name FROM academies WHERE id = ?");
                    $stmt->bind_param("i", $academy_id);
                    $stmt->execute();
                    $academy_result = $stmt->get_result();
                    $academy_name = $academy_result->fetch_assoc()['name'];
                    
                    // Create new user with profile picture and gender
                    $stmt = $link->prepare("INSERT INTO users (email, first_name, last_name, gender, birth_year, weight, belt_level, role, account_status, academy_id, academy, profile_picture_url) VALUES (?, ?, ?, ?, ?, ?, ?, 'competitor', 'active', ?, ?, ?)");
                    $stmt->bind_param("ssssidsssss", $email, $first_name, $last_name, $gender, $birth_year, $weight, $belt_level, $academy_id, $academy_name, $profile_picture_url ?? '');
                    $stmt->execute();
                    
                    $user_id = $link->insert_id;
                    
                    // Assign to coach
                    $stmt = $link->prepare("INSERT INTO comp_coach_athletes (coach_id, user_id, notes) VALUES (?, ?, ?)");
                    $stmt->bind_param("iis", $coach_id, $user_id, $notes);
                    $stmt->execute();
                    
                    // Register for competition
                    $stmt = $link->prepare("INSERT INTO competition_entries (competition_id, user_id, gender, birth_year, weight, belt_level, age_division, weight_class, registration_status, payment_status, academy_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?)");
                    $stmt->bind_param("iiisidsssi", $competition_id, $user_id, $gender, $birth_year, $weight, $belt_level, $age_division, $weight_class, $academy_id);
                    $stmt->execute();
                    
                    $success_message = "New athlete created and registered successfully! They have been assigned to the $age_division - $weight_class division.";
                    
                    // Clear form data
                    $_POST = array();
                }
                
                $link->commit();
                
            } catch (Exception $e) {
                $link->rollback();
                $error_message = 'An error occurred while registering the athlete: ' . $e->getMessage();
                error_log("Athlete registration error: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Athlete - Competition Coach</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.css" rel="stylesheet">
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        .image-upload-container {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background: #f8f9fa;
            transition: border-color 0.3s ease;
        }
        .image-upload-container:hover {
            border-color: #667eea;
        }
        .image-upload-container.dragover {
            border-color: #667eea;
            background: #e8f0fe;
        }
        .cropper-container {
            max-width: 100%;
            margin: 20px 0;
        }
        .profile-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .upload-icon {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 15px;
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
                <a class="nav-link" href="view_competitions.php">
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
            <h1 class="display-4 mb-2">Register New Athlete</h1>
            <p class="lead mb-0">Add a new athlete to your competition team</p>
        </div>
    </div>

    <div class="container mt-4">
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

        <!-- Registration Form -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-user-plus me-2"></i>Athlete Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data" id="athleteForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="birth_year" class="form-label">Birth Year *</label>
                                    <select class="form-select" id="birth_year" name="birth_year" required>
                                        <option value="">Select Birth Year</option>
                                        <?php for ($year = date('Y') - 6; $year >= date('Y') - 17; $year--): ?>
                                            <option value="<?php echo $year; ?>" <?php echo ($_POST['birth_year'] ?? '') == $year ? 'selected' : ''; ?>>
                                                <?php echo $year; ?> (Age: <?php echo date('Y') - $year; ?>)
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="weight" class="form-label">Weight (kg) *</label>
                                    <input type="number" class="form-control" id="weight" name="weight" 
                                           value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>" 
                                           step="0.1" min="10" max="500" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="belt_level" class="form-label">Belt Level *</label>
                                    <select class="form-select" id="belt_level" name="belt_level" required>
                                        <option value="">Select Belt Level</option>
                                        <option value="White" <?php echo ($_POST['belt_level'] ?? '') == 'White' ? 'selected' : ''; ?>>White</option>
                                        <option value="Grey" <?php echo ($_POST['belt_level'] ?? '') == 'Grey' ? 'selected' : ''; ?>>Grey</option>
                                        <option value="Yellow" <?php echo ($_POST['belt_level'] ?? '') == 'Yellow' ? 'selected' : ''; ?>>Yellow</option>
                                        <option value="Orange" <?php echo ($_POST['belt_level'] ?? '') == 'Orange' ? 'selected' : ''; ?>>Orange</option>
                                        <option value="Green" <?php echo ($_POST['belt_level'] ?? '') == 'Green' ? 'selected' : ''; ?>>Green</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Profile Picture</label>
                                <div class="image-upload-container" id="imageUploadContainer">
                                    <div id="uploadPrompt">
                                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                        <h5>Upload Profile Picture</h5>
                                        <p class="text-muted">Drag & drop an image here or click to browse</p>
                                        <input type="file" id="profilePictureInput" name="profile_picture" accept="image/*" style="display: none;">
                                        <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('profilePictureInput').click()">
                                            <i class="fas fa-folder-open me-2"></i>Browse Files
                                        </button>
                                        <small class="d-block mt-2 text-muted">Supports JPG, PNG, GIF. Max size: 5MB</small>
                                    </div>
                                    <div id="imagePreview" style="display: none;">
                                        <img id="previewImg" src="" alt="Preview" class="profile-preview">
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-primary btn-sm me-2" onclick="openCropper()">
                                                <i class="fas fa-crop me-1"></i>Crop Image
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="removeImage()">
                                                <i class="fas fa-trash me-1"></i>Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" id="profilePictureUrl" name="profile_picture_url" value="">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="age_division" class="form-label">Age Division *</label>
                                    <select class="form-select" id="age_division" name="age_division" required onchange="updateWeightClasses()">
                                        <option value="">Select Age Division</option>
                                        <option value="KID 1" <?php echo ($_POST['age_division'] ?? '') == 'KID 1' ? 'selected' : ''; ?>>KID 1 (Ages 6-7)</option>
                                        <option value="KID 2" <?php echo ($_POST['age_division'] ?? '') == 'KID 2' ? 'selected' : ''; ?>>KID 2 (Ages 8-9)</option>
                                        <option value="KID 3" <?php echo ($_POST['age_division'] ?? '') == 'KID 3' ? 'selected' : ''; ?>>KID 3 (Ages 10-11)</option>
                                        <option value="KID 4" <?php echo ($_POST['age_division'] ?? '') == 'KID 4' ? 'selected' : ''; ?>>KID 4 (Ages 12-13)</option>
                                        <option value="KID 5" <?php echo ($_POST['age_division'] ?? '') == 'KID 5' ? 'selected' : ''; ?>>KID 5 (Ages 14-15)</option>
                                        <option value="KID 6" <?php echo ($_POST['age_division'] ?? '') == 'KID 6' ? 'selected' : ''; ?>>KID 6 (Ages 16-17)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="weight_class" class="form-label">Weight Class *</label>
                                    <select class="form-select" id="weight_class" name="weight_class" required>
                                        <option value="">Select Age Division First</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="competition_id" class="form-label">Competition *</label>
                                <select class="form-select" id="competition_id" name="competition_id" required>
                                    <option value="">Select Competition</option>
                                    <?php foreach ($competitions as $competition): ?>
                                        <option value="<?php echo $competition['id']; ?>" <?php echo ($_POST['competition_id'] ?? '') == $competition['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($competition['name']); ?> - <?php echo date('M j, Y', strtotime($competition['date'])); ?>
                                            <?php 
                                            if (isset($competition['start_time']) && $competition['start_time']) {
                                                $time = new DateTime($competition['start_time']);
                                                echo ' (' . $time->format('g:i A') . ')';
                                            }
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="Any additional notes about the athlete..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="manage_athletes.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Athletes
                                </a>
                                <button type="submit" class="btn btn-primary ms-auto">
                                    <i class="fas fa-user-plus me-2"></i>Register Athlete
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Cropper Modal -->
    <div class="modal fade" id="cropperModal" tabindex="-1" aria-labelledby="cropperModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cropperModalLabel">Crop Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="cropper-container">
                        <img id="cropperImage" src="" alt="Image to crop" style="max-width: 100%;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="cropButton">Crop & Save</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.12/cropper.min.js"></script>
    <script>
        // Weight class definitions for each age division
        const weightClasses = {
            'KID 1': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY'],
            'KID 2': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY'],
            'KID 3': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY'],
            'KID 4': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY'],
            'KID 5': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY'],
            'KID 6': ['ROOSTER', 'LIGHT FEATHER', 'FEATHER', 'LIGHT', 'MIDDLE', 'MEDIUM HEAVY', 'HEAVY', 'SUPER HEAVY', 'ULTRA HEAVY']
        };

        function updateWeightClasses() {
            const ageDivision = document.getElementById('age_division').value;
            const weightClassSelect = document.getElementById('weight_class');
            
            // Clear existing options
            weightClassSelect.innerHTML = '<option value="">Select Weight Class</option>';
            
            if (ageDivision && weightClasses[ageDivision]) {
                weightClasses[ageDivision].forEach(weightClass => {
                    const option = document.createElement('option');
                    option.value = weightClass;
                    option.textContent = weightClass;
                    weightClassSelect.appendChild(option);
                });
            }
        }

        // Initialize weight classes on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateWeightClasses();
            initializeImageUpload();
        });

        // Image upload and cropping functionality
        let cropper = null;
        let currentImageFile = null;

        function initializeImageUpload() {
            const container = document.getElementById('imageUploadContainer');
            const input = document.getElementById('profilePictureInput');

            // Drag and drop functionality
            container.addEventListener('dragover', function(e) {
                e.preventDefault();
                container.classList.add('dragover');
            });

            container.addEventListener('dragleave', function(e) {
                e.preventDefault();
                container.classList.remove('dragover');
            });

            container.addEventListener('drop', function(e) {
                e.preventDefault();
                container.classList.remove('dragover');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    handleImageFile(files[0]);
                }
            });

            // File input change
            input.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    handleImageFile(e.target.files[0]);
                }
            });
        }

        function handleImageFile(file) {
            // Validate file type
            if (!file.type.startsWith('image/')) {
                alert('Please select a valid image file.');
                return;
            }

            // Validate file size (5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB.');
                return;
            }

            currentImageFile = file;
            const reader = new FileReader();
            
            reader.onload = function(e) {
                document.getElementById('previewImg').src = e.target.result;
                document.getElementById('uploadPrompt').style.display = 'none';
                document.getElementById('imagePreview').style.display = 'block';
            };
            
            reader.readAsDataURL(file);
        }

        function openCropper() {
            if (!currentImageFile) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('cropperImage').src = e.target.result;
                const modal = new bootstrap.Modal(document.getElementById('cropperModal'));
                modal.show();
                
                // Initialize cropper after modal is shown
                setTimeout(() => {
                    if (cropper) {
                        cropper.destroy();
                    }
                    
                    cropper = new Cropper(document.getElementById('cropperImage'), {
                        aspectRatio: 1, // Square aspect ratio
                        viewMode: 1,
                        dragMode: 'move',
                        autoCropArea: 1,
                        restore: false,
                        guides: true,
                        center: true,
                        highlight: false,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                    });
                }, 100);
            };
            reader.readAsDataURL(currentImageFile);
        }

        function removeImage() {
            currentImageFile = null;
            document.getElementById('profilePictureInput').value = '';
            document.getElementById('profilePictureUrl').value = '';
            document.getElementById('uploadPrompt').style.display = 'block';
            document.getElementById('imagePreview').style.display = 'none';
        }

        // Handle crop button click
        document.getElementById('cropButton').addEventListener('click', function() {
            if (!cropper) return;
            
            const canvas = cropper.getCroppedCanvas({
                width: 300,
                height: 300,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            });
            
            // Convert canvas to blob
            canvas.toBlob(function(blob) {
                // Create FormData and upload
                const formData = new FormData();
                formData.append('profile_picture', blob, 'cropped_image.jpg');
                
                fetch('upload_profile_picture.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update preview and hidden input
                        document.getElementById('previewImg').src = '../' + data.url;
                        document.getElementById('profilePictureUrl').value = data.url;
                        
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('cropperModal'));
                        modal.hide();
                        
                        // Show success message
                        alert('Profile picture uploaded successfully!');
                    } else {
                        alert('Upload failed: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Upload failed. Please try again.');
                });
            }, 'image/jpeg', 0.9);
        });
    </script>
</body>
</html>
