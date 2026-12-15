<?php
// Add Competitor to Competition
// This file allows admins to add users with member or competitor role to competitions

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "../session_middleware.php";

// Include the database config
require_once "../db_config.php";

// Check database connection
if (!isset($link) || !$link) {
    die("Database connection failed. Please check your configuration.");
}

// Check if user is logged in and has admin/coach role
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: admin_login.html");
    exit;
}

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'coach'])) {
    die("Access denied. Admin or coach role required.");
}

$error_message = '';
$success_message = '';

// Get available competitions
$competitions = [];
try {
    $competitions_sql = "SELECT id, name, date, location, status, registration_deadline FROM competitions WHERE status IN ('upcoming', 'active') ORDER BY date ASC";
    $competitions_result = mysqli_query($link, $competitions_sql);
    if ($competitions_result) {
        while ($row = mysqli_fetch_assoc($competitions_result)) {
            $competitions[] = $row;
        }
        mysqli_free_result($competitions_result);
    }
} catch (Exception $e) {
    error_log("Error fetching competitions: " . $e->getMessage());
}

// Get available users (members and competitors)
$users = [];
try {
    $users_sql = "SELECT id, first_name, last_name, email, role, dob, gender, academy_id FROM users WHERE role IN ('member', 'competitor') ORDER BY first_name, last_name";
    $users_result = mysqli_query($link, $users_sql);
    if ($users_result) {
        while ($row = mysqli_fetch_assoc($users_result)) {
            $users[] = $row;
        }
        mysqli_free_result($users_result);
    }
} catch (Exception $e) {
    error_log("Error fetching users: " . $e->getMessage());
}

// Get available academies
$academies = [];
try {
    $academies_sql = "SELECT id, name FROM academies ORDER BY name";
    $academies_result = mysqli_query($link, $academies_sql);
    if ($academies_result) {
        while ($row = mysqli_fetch_assoc($academies_result)) {
            $academies[] = $row;
        }
        mysqli_free_result($academies_result);
    }
} catch (Exception $e) {
    error_log("Error fetching academies: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $competition_id = $_POST['competition_id'] ?? '';
        $user_id = $_POST['user_id'] ?? '';
        $birth_year = $_POST['birth_year'] ?? '';
        $weight = $_POST['weight'] ?? '';
        $belt_level = $_POST['belt_level'] ?? '';
        $gender = $_POST['gender'] ?? '';
        
        if (!$competition_id || !$user_id || !$birth_year || !$weight || !$belt_level || !$gender) {
            $error_message = 'All fields are required.';
        } else {
            // Check if user is already registered for this competition
            $existing_sql = "SELECT id FROM competition_entries WHERE competition_id = ? AND user_id = ?";
            $existing_stmt = mysqli_prepare($link, $existing_sql);
            if (!$existing_stmt) {
                $error_message = 'Database error: ' . mysqli_error($link);
            } else {
                mysqli_stmt_bind_param($existing_stmt, "ii", $competition_id, $user_id);
                mysqli_stmt_execute($existing_stmt);
                $existing_result = mysqli_stmt_get_result($existing_stmt);
                
                if (mysqli_num_rows($existing_result) > 0) {
                    $error_message = 'This user is already registered for this competition.';
                } else {
                    // Calculate age division and weight class
                    $age_division = calculateAgeDivision($birth_year);
                    $weight_class = calculateWeightClass($weight, $age_division, $gender);
                    
                    // Get user's academy_id
                    $academy_sql = "SELECT academy_id FROM users WHERE id = ?";
                    $academy_stmt = mysqli_prepare($link, $academy_sql);
                    if (!$academy_stmt) {
                        $error_message = 'Database error: ' . mysqli_error($link);
                    } else {
                        mysqli_stmt_bind_param($academy_stmt, "i", $user_id);
                        mysqli_stmt_execute($academy_stmt);
                        $academy_result = mysqli_stmt_get_result($academy_stmt);
                        $user_academy = mysqli_fetch_assoc($academy_result);
                        $academy_id = $user_academy['academy_id'] ?? null;
                        mysqli_stmt_close($academy_stmt);
                        
                        // Insert competition entry
                        $insert_sql = "INSERT INTO competition_entries (competition_id, user_id, academy_id, gender, birth_year, weight, belt_level, age_division, weight_class, registration_status) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')";
                        $insert_stmt = mysqli_prepare($link, $insert_sql);
                        if (!$insert_stmt) {
                            $error_message = 'Database error: ' . mysqli_error($link);
                        } else {
                            mysqli_stmt_bind_param($insert_stmt, "iiisidsss", $competition_id, $user_id, $academy_id, $gender, $birth_year, $weight, $belt_level, $age_division, $weight_class);
                            
                            if (mysqli_stmt_execute($insert_stmt)) {
                                $success_message = 'Competitor added successfully!';
                                
                                // Try to update category participant count (optional - don't fail if this doesn't work)
                                try {
                                    $update_category_sql = "UPDATE competition_categories 
                                                           SET current_participants = current_participants + 1 
                                                           WHERE competition_id = ? AND age_division = ? AND gender = ? AND weight_class = ?";
                                    $update_category_stmt = mysqli_prepare($link, $update_category_sql);
                                    if ($update_category_stmt) {
                                        mysqli_stmt_bind_param($update_category_stmt, "isss", $competition_id, $age_division, $gender, $weight_class);
                                        mysqli_stmt_execute($update_category_stmt);
                                        mysqli_stmt_close($update_category_stmt);
                                    }
                                } catch (Exception $e) {
                                    // Log the error but don't fail the main operation
                                    error_log("Warning: Could not update competition_categories: " . $e->getMessage());
                                }
                                
                                // Clear form data
                                $_POST = array();
                            } else {
                                $error_message = 'Failed to add competitor: ' . mysqli_error($link);
                            }
                            mysqli_stmt_close($insert_stmt);
                        }
                    }
                }
                mysqli_stmt_close($existing_stmt);
            }
        }
    } catch (Exception $e) {
        $error_message = 'An error occurred: ' . $e->getMessage();
        error_log("Error in add_competitor.php: " . $e->getMessage());
    }
}

// Function to calculate age division based on birth year
function calculateAgeDivision($birth_year) {
    $birth_year = (int)$birth_year;
    
    if ($birth_year >= 2020 && $birth_year <= 2021) {
        return 'KID 1';
    } elseif ($birth_year >= 2018 && $birth_year <= 2019) {
        return 'KID 2';
    } elseif ($birth_year >= 2016 && $birth_year <= 2017) {
        return 'KID 3';
    } elseif ($birth_year >= 2014 && $birth_year <= 2015) {
        return 'KID 4';
    } elseif ($birth_year >= 2012 && $birth_year <= 2013) {
        return 'KID 5';
    } elseif ($birth_year >= 2010 && $birth_year <= 2011) {
        return 'KID 6';
    } elseif ($birth_year >= 2008 && $birth_year <= 2009) {
        return 'JUVENILE 16-17';
    } elseif ($birth_year >= 1996 && $birth_year <= 2007) {
        return 'ADULT 18';
    } elseif ($birth_year >= 1990 && $birth_year <= 1995) {
        return 'MASTER 30';
    } elseif ($birth_year >= 1985 && $birth_year <= 1989) {
        return 'MASTER 36';
    } elseif ($birth_year >= 1980 && $birth_year <= 1984) {
        return 'MASTER 41';
    } else {
        return 'ADULT 18';
    }
}

// Function to calculate weight class based on weight, age division, and gender
function calculateWeightClass($weight, $age_division, $gender) {
    $weight = (float)$weight;
    
    // Define weight classes for each age division
    $weightClassMap = [
        'KID 1' => [
            'male' => [
                ['max' => 17.7, 'name' => 'ROOSTER'],
                ['max' => 20.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 22.2, 'name' => 'FEATHER'],
                ['max' => 24.5, 'name' => 'LIGHT'],
                ['max' => 26.8, 'name' => 'MIDDLE'],
                ['max' => 999, 'name' => 'MEDIUM HEAVY']
            ],
            'female' => [
                ['max' => 17.7, 'name' => 'ROOSTER'],
                ['max' => 20.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 22.2, 'name' => 'FEATHER'],
                ['max' => 24.5, 'name' => 'LIGHT'],
                ['max' => 26.8, 'name' => 'MIDDLE'],
                ['max' => 999, 'name' => 'MEDIUM HEAVY']
            ]
        ],
        'KID 2' => [
            'male' => [
                ['max' => 20.4, 'name' => 'ROOSTER'],
                ['max' => 22.7, 'name' => 'LIGHT FEATHER'],
                ['max' => 27.2, 'name' => 'FEATHER'],
                ['max' => 31.8, 'name' => 'LIGHT'],
                ['max' => 36.3, 'name' => 'MIDDLE'],
                ['max' => 999, 'name' => 'MEDIUM HEAVY']
            ],
            'female' => [
                ['max' => 20.4, 'name' => 'ROOSTER'],
                ['max' => 22.7, 'name' => 'LIGHT FEATHER'],
                ['max' => 27.2, 'name' => 'FEATHER'],
                ['max' => 31.8, 'name' => 'LIGHT'],
                ['max' => 36.3, 'name' => 'MIDDLE'],
                ['max' => 999, 'name' => 'MEDIUM HEAVY']
            ]
        ],
        'KID 3' => [
            'male' => [
                ['max' => 22.7, 'name' => 'ROOSTER'],
                ['max' => 27.2, 'name' => 'LIGHT FEATHER'],
                ['max' => 31.8, 'name' => 'FEATHER'],
                ['max' => 36.3, 'name' => 'LIGHT'],
                ['max' => 40.8, 'name' => 'MIDDLE'],
                ['max' => 45.4, 'name' => 'MEDIUM HEAVY'],
                ['max' => 49.9, 'name' => 'HEAVY'],
                ['max' => 999, 'name' => 'SUPER HEAVY']
            ],
            'female' => [
                ['max' => 22.7, 'name' => 'ROOSTER'],
                ['max' => 27.2, 'name' => 'LIGHT FEATHER'],
                ['max' => 31.8, 'name' => 'FEATHER'],
                ['max' => 36.3, 'name' => 'LIGHT'],
                ['max' => 40.8, 'name' => 'MIDDLE'],
                ['max' => 45.4, 'name' => 'MEDIUM HEAVY'],
                ['max' => 49.9, 'name' => 'HEAVY'],
                ['max' => 999, 'name' => 'SUPER HEAVY']
            ]
        ],
        'KID 4' => [
            'male' => [
                ['max' => 27.2, 'name' => 'ROOSTER'],
                ['max' => 31.8, 'name' => 'LIGHT FEATHER'],
                ['max' => 36.3, 'name' => 'FEATHER'],
                ['max' => 40.8, 'name' => 'LIGHT'],
                ['max' => 45.4, 'name' => 'MIDDLE'],
                ['max' => 49.9, 'name' => 'MEDIUM HEAVY'],
                ['max' => 54.4, 'name' => 'HEAVY'],
                ['max' => 59.0, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 27.2, 'name' => 'ROOSTER'],
                ['max' => 31.8, 'name' => 'LIGHT FEATHER'],
                ['max' => 36.3, 'name' => 'FEATHER'],
                ['max' => 40.8, 'name' => 'LIGHT'],
                ['max' => 45.4, 'name' => 'MIDDLE'],
                ['max' => 49.9, 'name' => 'MEDIUM HEAVY'],
                ['max' => 54.4, 'name' => 'HEAVY'],
                ['max' => 59.0, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ]
        ],
        'KID 5' => [
            'male' => [
                ['max' => 31.8, 'name' => 'ROOSTER'],
                ['max' => 37.6, 'name' => 'LIGHT FEATHER'],
                ['max' => 44.0, 'name' => 'FEATHER'],
                ['max' => 50.3, 'name' => 'LIGHT'],
                ['max' => 56.7, 'name' => 'MIDDLE'],
                ['max' => 63.0, 'name' => 'MEDIUM HEAVY'],
                ['max' => 69.4, 'name' => 'HEAVY'],
                ['max' => 74.8, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 31.8, 'name' => 'ROOSTER'],
                ['max' => 37.6, 'name' => 'LIGHT FEATHER'],
                ['max' => 44.0, 'name' => 'FEATHER'],
                ['max' => 50.3, 'name' => 'LIGHT'],
                ['max' => 56.7, 'name' => 'MIDDLE'],
                ['max' => 63.0, 'name' => 'MEDIUM HEAVY'],
                ['max' => 69.4, 'name' => 'HEAVY'],
                ['max' => 74.8, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ]
        ],
        'KID 6' => [
            'male' => [
                ['max' => 45.4, 'name' => 'ROOSTER'],
                ['max' => 51.3, 'name' => 'LIGHT FEATHER'],
                ['max' => 57.2, 'name' => 'FEATHER'],
                ['max' => 63.0, 'name' => 'LIGHT'],
                ['max' => 68.9, 'name' => 'MIDDLE'],
                ['max' => 74.8, 'name' => 'MEDIUM HEAVY'],
                ['max' => 80.7, 'name' => 'HEAVY'],
                ['max' => 86.6, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 45.4, 'name' => 'ROOSTER'],
                ['max' => 51.3, 'name' => 'LIGHT FEATHER'],
                ['max' => 57.2, 'name' => 'FEATHER'],
                ['max' => 63.0, 'name' => 'LIGHT'],
                ['max' => 68.9, 'name' => 'MIDDLE'],
                ['max' => 74.8, 'name' => 'MEDIUM HEAVY'],
                ['max' => 80.7, 'name' => 'HEAVY'],
                ['max' => 86.6, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ]
        ],
        'JUVENILE 16-17' => [
            'male' => [
                ['max' => 54.4, 'name' => 'ROOSTER'],
                ['max' => 61.2, 'name' => 'LIGHT FEATHER'],
                ['max' => 68.0, 'name' => 'FEATHER'],
                ['max' => 74.8, 'name' => 'LIGHT'],
                ['max' => 81.6, 'name' => 'MIDDLE'],
                ['max' => 88.5, 'name' => 'MEDIUM HEAVY'],
                ['max' => 999, 'name' => 'HEAVY']
            ],
            'female' => [
                ['max' => 47.6, 'name' => 'ROOSTER'],
                ['max' => 52.2, 'name' => 'LIGHT FEATHER'],
                ['max' => 59.0, 'name' => 'FEATHER'],
                ['max' => 65.8, 'name' => 'LIGHT'],
                ['max' => 72.6, 'name' => 'MIDDLE'],
                ['max' => 999, 'name' => 'MEDIUM HEAVY']
            ]
        ],
        'ADULT 18' => [
            'male' => [
                ['max' => 57.6, 'name' => 'ROOSTER'],
                ['max' => 64.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 70.0, 'name' => 'FEATHER'],
                ['max' => 76.0, 'name' => 'LIGHT'],
                ['max' => 82.1, 'name' => 'MIDDLE'],
                ['max' => 88.2, 'name' => 'MEDIUM HEAVY'],
                ['max' => 94.1, 'name' => 'HEAVY'],
                ['max' => 100.2, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 48.5, 'name' => 'ROOSTER'],
                ['max' => 54.4, 'name' => 'LIGHT FEATHER'],
                ['max' => 61.2, 'name' => 'FEATHER'],
                ['max' => 68.0, 'name' => 'LIGHT'],
                ['max' => 74.8, 'name' => 'MIDDLE'],
                ['max' => 81.6, 'name' => 'MEDIUM HEAVY'],
                ['max' => 999, 'name' => 'HEAVY']
            ]
        ],
        'MASTER 30' => [
            'male' => [
                ['max' => 57.6, 'name' => 'ROOSTER'],
                ['max' => 64.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 70.0, 'name' => 'FEATHER'],
                ['max' => 76.0, 'name' => 'LIGHT'],
                ['max' => 82.1, 'name' => 'MIDDLE'],
                ['max' => 88.2, 'name' => 'MEDIUM HEAVY'],
                ['max' => 94.1, 'name' => 'HEAVY'],
                ['max' => 100.2, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 48.5, 'name' => 'ROOSTER'],
                ['max' => 54.4, 'name' => 'LIGHT FEATHER'],
                ['max' => 61.2, 'name' => 'FEATHER'],
                ['max' => 68.0, 'name' => 'LIGHT'],
                ['max' => 74.8, 'name' => 'MIDDLE'],
                ['max' => 81.6, 'name' => 'MEDIUM HEAVY'],
                ['max' => 999, 'name' => 'HEAVY']
            ]
        ],
        'MASTER 36' => [
            'male' => [
                ['max' => 57.6, 'name' => 'ROOSTER'],
                ['max' => 64.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 70.0, 'name' => 'FEATHER'],
                ['max' => 76.0, 'name' => 'LIGHT'],
                ['max' => 82.1, 'name' => 'MIDDLE'],
                ['max' => 88.2, 'name' => 'MEDIUM HEAVY'],
                ['max' => 94.1, 'name' => 'HEAVY'],
                ['max' => 100.2, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 48.5, 'name' => 'ROOSTER'],
                ['max' => 54.4, 'name' => 'LIGHT FEATHER'],
                ['max' => 61.2, 'name' => 'FEATHER'],
                ['max' => 68.0, 'name' => 'LIGHT'],
                ['max' => 74.8, 'name' => 'MIDDLE'],
                ['max' => 81.6, 'name' => 'MEDIUM HEAVY'],
                ['max' => 999, 'name' => 'HEAVY']
            ]
        ],
        'MASTER 41' => [
            'male' => [
                ['max' => 57.6, 'name' => 'ROOSTER'],
                ['max' => 64.0, 'name' => 'LIGHT FEATHER'],
                ['max' => 70.0, 'name' => 'FEATHER'],
                ['max' => 76.0, 'name' => 'LIGHT'],
                ['max' => 82.1, 'name' => 'MIDDLE'],
                ['max' => 88.2, 'name' => 'MEDIUM HEAVY'],
                ['max' => 94.1, 'name' => 'HEAVY'],
                ['max' => 100.2, 'name' => 'SUPER HEAVY'],
                ['max' => 999, 'name' => 'ULTRA HEAVY']
            ],
            'female' => [
                ['max' => 48.5, 'name' => 'ROOSTER'],
                ['max' => 54.4, 'name' => 'LIGHT FEATHER'],
                ['max' => 61.2, 'name' => 'FEATHER'],
                ['max' => 68.0, 'name' => 'LIGHT'],
                ['max' => 74.8, 'name' => 'MIDDLE'],
                ['max' => 81.6, 'name' => 'MEDIUM HEAVY'],
                ['max' => 999, 'name' => 'HEAVY']
            ]
        ]
    ];
    
    if (isset($weightClassMap[$age_division][$gender])) {
        $classes = $weightClassMap[$age_division][$gender];
        foreach ($classes as $class) {
            if ($weight <= $class['max']) {
                return $class['name'];
            }
        }
    }
    
    return 'ULTRA HEAVY';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Competitor - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="competition_dashboard.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Competition Dashboard
                    </a>
                </div>
                <div class="flex items-center">
                    <span class="text-gray-700 font-medium">Admin Panel</span>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Add Competitor to Competition</h1>
            <p class="mt-2 text-gray-600">Add users with member or competitor role to competitions and update their details.</p>
        </div>

        <!-- Messages -->
        <?php if ($error_message): ?>
            <div class="mb-6 bg-red-50 border border-red-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-800"><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="mb-6 bg-green-50 border border-green-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check-circle text-green-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-800"><?php echo htmlspecialchars($success_message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <div class="bg-white shadow rounded-lg">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Competitor Information</h3>
            </div>
            <form method="POST" class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Competition Selection -->
                    <div>
                        <label for="competition_id" class="block text-sm font-medium text-gray-700">Competition *</label>
                        <select id="competition_id" name="competition_id" required class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                            <option value="">Select a competition</option>
                            <?php foreach ($competitions as $competition): ?>
                                <option value="<?php echo $competition['id']; ?>" <?php echo ($_POST['competition_id'] ?? '') == $competition['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($competition['name']); ?> - <?php echo date('M j, Y', strtotime($competition['date'])); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- User Selection -->
                    <div>
                        <label for="user_id" class="block text-sm font-medium text-gray-700">User *</label>
                        <select id="user_id" name="user_id" required class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                            <option value="">Select a user</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo ($_POST['user_id'] ?? '') == $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> (<?php echo ucfirst($user['role']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Birth Year -->
                    <div>
                        <label for="birth_year" class="block text-sm font-medium text-gray-700">Birth Year *</label>
                        <input type="number" id="birth_year" name="birth_year" min="1980" max="2021" required 
                               value="<?php echo htmlspecialchars($_POST['birth_year'] ?? ''); ?>"
                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="e.g., 1983">
                        <p class="mt-1 text-sm text-gray-500">Enter the birth year to calculate age division</p>
                    </div>

                    <!-- Weight -->
                    <div>
                        <label for="weight" class="block text-sm font-medium text-gray-700">Weight (kg) *</label>
                        <input type="number" id="weight" name="weight" step="0.1" required 
                               value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>"
                               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="e.g., 25.5">
                        <p class="mt-1 text-sm text-gray-500">Enter weight in kilograms</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Belt Level -->
                    <div>
                        <label for="belt_level" class="block text-sm font-medium text-gray-700">Belt Level *</label>
                        <select id="belt_level" name="belt_level" required class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                            <option value="">Select belt level</option>
                            <option value="White" <?php echo ($_POST['belt_level'] ?? '') == 'White' ? 'selected' : ''; ?>>White</option>
                            <option value="Grey" <?php echo ($_POST['belt_level'] ?? '') == 'Grey' ? 'selected' : ''; ?>>Grey</option>
                            <option value="Blue" <?php echo ($_POST['belt_level'] ?? '') == 'Blue' ? 'selected' : ''; ?>>Blue</option>
                            <option value="Purple" <?php echo ($_POST['belt_level'] ?? '') == 'Purple' ? 'selected' : ''; ?>>Purple</option>
                            <option value="Brown" <?php echo ($_POST['belt_level'] ?? '') == 'Brown' ? 'selected' : ''; ?>>Brown</option>
                            <option value="Black" <?php echo ($_POST['belt_level'] ?? '') == 'Black' ? 'selected' : ''; ?>>Black</option>
                        </select>
                    </div>

                    <!-- Gender -->
                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700">Gender *</label>
                        <select id="gender" name="gender" required class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                            <option value="">Select gender</option>
                            <option value="male" <?php echo ($_POST['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo ($_POST['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                </div>

                <!-- Calculated Results Display -->
                <div id="calculatedResults" class="hidden bg-blue-50 border border-blue-200 rounded-md p-4">
                    <h4 class="text-sm font-medium text-blue-800 mb-3">Calculated Results</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <span class="text-sm font-medium text-blue-700">Age Division:</span>
                            <span id="ageDivisionResult" class="ml-2 text-sm text-blue-900"></span>
                        </div>
                        <div>
                            <span class="text-sm font-medium text-blue-700">Weight Class:</span>
                            <span id="weightClassResult" class="ml-2 text-sm text-blue-900"></span>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <i class="fas fa-user-plus mr-2"></i>Add Competitor
                    </button>
                </div>
            </form>
        </div>

        <!-- Instructions -->
        <div class="mt-8 bg-yellow-50 border border-yellow-200 rounded-md p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-yellow-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">How it works</h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Select a competition and user from the dropdowns</li>
                            <li>Update the user's birth year, weight, belt level, and gender if needed</li>
                            <li>The system will automatically calculate the appropriate age division and weight class</li>
                            <li>The competitor will be registered with 'confirmed' status</li>
                            <li>You can view all entries in the "View All Entries" section</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Real-time calculation display
        const birthYearInput = document.getElementById('birth_year');
        const weightInput = document.getElementById('weight');
        const genderSelect = document.getElementById('gender');
        const calculatedResults = document.getElementById('calculatedResults');
        const ageDivisionResult = document.getElementById('ageDivisionResult');
        const weightClassResult = document.getElementById('weightClassResult');

        function updateCalculations() {
            const birthYear = birthYearInput.value;
            const weight = weightInput.value;
            const gender = genderSelect.value;

            if (birthYear && weight && gender) {
                // Calculate age division
                const birthYearInt = parseInt(birthYear);
                let ageDivision = '';
                
                if (birthYearInt >= 2020 && birthYearInt <= 2021) {
                    ageDivision = 'KID 1';
                } else if (birthYearInt >= 2018 && birthYearInt <= 2019) {
                    ageDivision = 'KID 2';
                } else if (birthYearInt >= 2016 && birthYearInt <= 2017) {
                    ageDivision = 'KID 3';
                } else if (birthYearInt >= 2014 && birthYearInt <= 2015) {
                    ageDivision = 'KID 4';
                } else if (birthYearInt >= 2012 && birthYearInt <= 2013) {
                    ageDivision = 'KID 5';
                } else if (birthYearInt >= 2010 && birthYearInt <= 2011) {
                    ageDivision = 'KID 6';
                } else if (birthYearInt >= 2008 && birthYearInt <= 2009) {
                    ageDivision = 'JUVENILE 16-17';
                } else if (birthYearInt >= 1996 && birthYearInt <= 2007) {
                    ageDivision = 'ADULT 18';
                } else if (birthYearInt >= 1990 && birthYearInt <= 1995) {
                    ageDivision = 'MASTER 30';
                } else if (birthYearInt >= 1985 && birthYearInt <= 1989) {
                    ageDivision = 'MASTER 36';
                } else if (birthYearInt >= 1980 && birthYearInt <= 1984) {
                    ageDivision = 'MASTER 41';
                } else {
                    ageDivision = 'ADULT 18';
                }

                // Calculate weight class (simplified version for display)
                const weightFloat = parseFloat(weight);
                let weightClass = 'ULTRA HEAVY';
                
                // This is a simplified calculation - the actual calculation is done server-side
                if (ageDivision.startsWith('KID')) {
                    if (weightFloat <= 17.7) weightClass = 'ROOSTER';
                    else if (weightFloat <= 20.0) weightClass = 'LIGHT FEATHER';
                    else if (weightFloat <= 22.2) weightClass = 'FEATHER';
                    else if (weightFloat <= 24.5) weightClass = 'LIGHT';
                    else if (weightFloat <= 26.8) weightClass = 'MIDDLE';
                    else weightClass = 'MEDIUM HEAVY';
                } else if (ageDivision === 'JUVENILE 16-17') {
                    if (weightFloat <= 54.4) weightClass = 'ROOSTER';
                    else if (weightFloat <= 61.2) weightClass = 'LIGHT FEATHER';
                    else if (weightFloat <= 68.0) weightClass = 'FEATHER';
                    else if (weightFloat <= 74.8) weightClass = 'LIGHT';
                    else if (weightFloat <= 81.6) weightClass = 'MIDDLE';
                    else weightClass = 'MEDIUM HEAVY';
                } else {
                    if (weightFloat <= 57.6) weightClass = 'ROOSTER';
                    else if (weightFloat <= 64.0) weightClass = 'LIGHT FEATHER';
                    else if (weightFloat <= 70.0) weightClass = 'FEATHER';
                    else if (weightFloat <= 76.0) weightClass = 'LIGHT';
                    else if (weightFloat <= 82.1) weightClass = 'MIDDLE';
                    else if (weightFloat <= 88.2) weightClass = 'MEDIUM HEAVY';
                    else if (weightFloat <= 94.1) weightClass = 'HEAVY';
                    else if (weightFloat <= 100.2) weightClass = 'SUPER HEAVY';
                    else weightClass = 'ULTRA HEAVY';
                }

                ageDivisionResult.textContent = ageDivision;
                weightClassResult.textContent = weightClass;
                calculatedResults.classList.remove('hidden');
            } else {
                calculatedResults.classList.add('hidden');
            }
        }

        // Add event listeners for real-time updates
        birthYearInput.addEventListener('input', updateCalculations);
        weightInput.addEventListener('input', updateCalculations);
        genderSelect.addEventListener('change', updateCalculations);

        // Initialize calculations if form has values
        if (birthYearInput.value && weightInput.value && genderSelect.value) {
            updateCalculations();
        }
    </script>
</body>
</html>
