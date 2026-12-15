<?php
// Competition Dashboard - Comprehensive Competition Management
// This file provides a centralized hub for all competition-related functions

// Enable error display for debugging - REMOVE OR COMMENT OUT ONCE DEPLOYED TO PRODUCTION
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the session middleware for standardized session management
require_once "../session_middleware.php";

// Include the database config
require_once "../db_config.php";

// Require admin access
requireAdminAccess();

// Get current user information
$user_id = getCurrentUserId();
$user_name = getCurrentUserName();

// Fetch competition statistics
$total_competitions_sql = "SELECT COUNT(id) AS total_competitions FROM competitions";
$total_competitions_result = mysqli_query($link, $total_competitions_sql);
$total_competitions = mysqli_fetch_assoc($total_competitions_result)['total_competitions'];

$active_competitions_sql = "SELECT COUNT(id) AS active_competitions FROM competitions WHERE status = 'active'";
$active_competitions_result = mysqli_query($link, $active_competitions_sql);
$active_competitions = mysqli_fetch_assoc($active_competitions_result)['active_competitions'];

$total_competitors_sql = "SELECT COUNT(DISTINCT user_id) AS total_competitors FROM competition_entries";
$total_competitors_result = mysqli_query($link, $total_competitors_sql);
$total_competitors = mysqli_fetch_assoc($total_competitors_result)['total_competitors'];

$upcoming_competitions_sql = "SELECT COUNT(id) AS upcoming_competitions FROM competitions WHERE date >= CURDATE() AND status = 'active'";
$upcoming_competitions_result = mysqli_query($link, $upcoming_competitions_sql);
$upcoming_competitions = mysqli_fetch_assoc($upcoming_competitions_result)['upcoming_competitions'];

// Fetch recent competitions
$recent_competitions_sql = "SELECT id, name, date, status, location FROM competitions ORDER BY date DESC LIMIT 5";
$recent_competitions_result = mysqli_query($link, $recent_competitions_sql);

// Fetch recent entries
$recent_entries_sql = "SELECT ce.id, ce.competition_id, ce.user_id, u.first_name, u.last_name, c.name as competition_name, ce.registration_date 
                       FROM competition_entries ce 
                       JOIN users u ON ce.user_id = u.id 
                       JOIN competitions c ON ce.competition_id = c.id 
                       ORDER BY ce.registration_date DESC LIMIT 5";
$recent_entries_result = mysqli_query($link, $recent_entries_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Competition Dashboard - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6',
                        secondary: '#1E40AF',
                        accent: '#10B981',
                        warning: '#F59E0B',
                        danger: '#EF4444'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-4">
                    <a href="admin_dashboard.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-arrow-left text-xl"></i>
                    </a>
                    <h1 class="text-2xl font-bold text-gray-900">Competition Dashboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($user_name); ?></span>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Breadcrumb Navigation -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2">
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2">
                <li>
                    <a href="admin_dashboard.php" class="text-gray-500 hover:text-gray-700 text-sm">
                        <i class="fas fa-home mr-1"></i>Admin Dashboard
                    </a>
                </li>
                <li>
                    <span class="text-gray-400 mx-2">/</span>
                </li>
                <li>
                    <span class="text-gray-900 text-sm font-medium">Competition Dashboard</span>
                </li>
            </ol>
        </nav>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Quick Stats Summary -->
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-lg shadow-lg p-6 mb-8">
            <div class="text-center text-white">
                <h2 class="text-2xl font-bold mb-2">Competition Management Hub</h2>
                <p class="text-indigo-100 mb-4">Centralized control for all competition-related activities</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <p class="text-2xl font-bold"><?php echo $total_competitions; ?></p>
                        <p class="text-sm text-indigo-100">Total</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <p class="text-2xl font-bold"><?php echo $active_competitions; ?></p>
                        <p class="text-sm text-indigo-100">Active</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <p class="text-2xl font-bold"><?php echo $total_competitors; ?></p>
                        <p class="text-sm text-indigo-100">Competitors</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3">
                        <p class="text-2xl font-bold"><?php echo $upcoming_competitions; ?></p>
                        <p class="text-sm text-indigo-100">Upcoming</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        <i class="fas fa-trophy text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Competitions</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $total_competitions; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        <i class="fas fa-play-circle text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active Competitions</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $active_competitions; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                        <i class="fas fa-users text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Competitors</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $total_competitors; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-orange-100 text-orange-600">
                        <i class="fas fa-calendar-alt text-2xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Upcoming</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $upcoming_competitions; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Action Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Competition Management -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-indigo-100 text-indigo-600 mr-4">
                        <i class="fas fa-cogs text-2xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-900">Competition Management</h2>
                </div>
                <p class="text-gray-600 mb-6">Create, edit, and manage all competitions in the system.</p>
                <div class="space-y-3">
                    <a href="manage_competitions.php" class="block w-full bg-indigo-600 text-white text-center py-3 px-4 rounded-lg hover:bg-indigo-700 transition font-medium">
                        <i class="fas fa-list mr-2"></i>Manage Competitions
                    </a>
                    <a href="edit_competition.php" class="block w-full bg-green-600 text-white text-center py-3 px-4 rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-plus mr-2"></i>Create New Competition
                    </a>
                </div>
            </div>

            <!-- Entry Management -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-user-check text-2xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-900">Entry Management</h2>
                </div>
                <p class="text-gray-600 mb-6">View and manage all competition entries and registrations.</p>
                <div class="space-y-3">
                    <a href="view_competition_entries.php" class="block w-full bg-blue-600 text-white text-center py-3 px-4 rounded-lg hover:bg-blue-700 transition font-medium">
                        <i class="fas fa-eye mr-2"></i>View All Entries
                    </a>
                    <a href="add_competitor.php" class="block w-full bg-green-600 text-white text-center py-3 px-4 rounded-lg hover:bg-green-700 transition font-medium">
                        <i class="fas fa-user-plus mr-2"></i>Add Competitor
                    </a>
                    <a href="manage_comp_coaches.php" class="block w-full bg-purple-600 text-white text-center py-3 px-4 rounded-lg hover:bg-purple-700 transition font-medium">
                        <i class="fas fa-user-tie mr-2"></i>Manage Competition Coaches
                    </a>
                </div>
            </div>
        </div>

        <!-- Advanced Competition Tools -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Competition Planning & Brackets -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-teal-100 text-teal-600 mr-4">
                        <i class="fas fa-sitemap text-2xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-900">Competition Planning</h2>
                </div>
                <p class="text-gray-600 mb-6">Advanced tools for planning competitions and generating brackets.</p>
                <div class="space-y-3">
                    <a href="../coach_organisation/competition_planner.php" class="block w-full bg-teal-600 text-white text-center py-3 px-4 rounded-lg hover:bg-teal-700 transition font-medium">
                        <i class="fas fa-calendar-check mr-2"></i>Competition Planner
                    </a>
                    <a href="../coach_organisation/generate_brackets.php" class="block w-full bg-cyan-600 text-white text-center py-3 px-4 rounded-lg hover:bg-cyan-700 transition font-medium">
                        <i class="fas fa-project-diagram mr-2"></i>Generate Brackets
                    </a>
                    <a href="../coach_organisation/view_brackets.php" class="block w-full bg-indigo-600 text-white text-center py-3 px-4 rounded-lg hover:bg-indigo-700 transition font-medium">
                        <i class="fas fa-eye mr-2"></i>View Brackets
                    </a>
                </div>
            </div>

            <!-- Competition Organization -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center mb-4">
                    <div class="p-3 rounded-full bg-orange-100 text-orange-600 mr-4">
                        <i class="fas fa-tasks text-2xl"></i>
                    </div>
                    <h2 class="text-xl font-semibold text-gray-900">Organization Tools</h2>
                </div>
                <p class="text-gray-600 mb-6">Tools for organizing and managing competition logistics.</p>
                <div class="space-y-3">
                    <a href="../coach_organisation/index.php" class="block w-full bg-orange-600 text-white text-center py-3 px-4 rounded-lg hover:bg-orange-700 transition font-medium">
                        <i class="fas fa-home mr-2"></i>Coach Organization Hub
                    </a>
                    <a href="manage_events.php" class="block w-full bg-red-600 text-white text-center py-3 px-4 rounded-lg hover:bg-red-700 transition font-medium">
                        <i class="fas fa-calendar mr-2"></i>Manage Events
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Competitions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Competitions</h3>
                <div class="space-y-3">
                    <?php if (mysqli_num_rows($recent_competitions_result) > 0): ?>
                        <?php while ($competition = mysqli_fetch_assoc($recent_competitions_result)): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($competition['name']); ?></p>
                                    <p class="text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($competition['date'])); ?> • 
                                        <?php echo htmlspecialchars($competition['location']); ?>
                                    </p>
                                </div>
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                                    <?php echo $competition['status'] === 'active' ? 'bg-green-100 text-green-800' : 
                                        ($competition['status'] === 'completed' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'); ?>">
                                    <?php echo ucfirst($competition['status']); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">No competitions found</p>
                    <?php endif; ?>
                </div>
                <div class="mt-4">
                    <a href="manage_competitions.php" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                        View All Competitions <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>

            <!-- Recent Entries -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Entries</h3>
                <div class="space-y-3">
                    <?php if (mysqli_num_rows($recent_entries_result) > 0): ?>
                        <?php while ($entry = mysqli_fetch_assoc($recent_entries_result)): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">
                                        <?php echo htmlspecialchars($entry['first_name'] . ' ' . $entry['last_name']); ?>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($entry['competition_name']); ?>
                                    </p>
                                </div>
                                <span class="text-xs text-gray-500">
                                    <?php echo date('M j', strtotime($entry['registration_date'])); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">No entries found</p>
                    <?php endif; ?>
                </div>
                <div class="mt-4">
                    <a href="view_competition_entries.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        View All Entries <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Quick Actions Footer -->
        <div class="mt-8 bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="edit_competition.php" class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-indigo-400 hover:bg-indigo-50 transition group">
                    <div class="text-center">
                        <i class="fas fa-plus-circle text-3xl text-gray-400 group-hover:text-indigo-500 mb-2"></i>
                        <p class="text-sm font-medium text-gray-900">Create Competition</p>
                    </div>
                </a>
                
                <a href="../coach_organisation/competition_planner.php" class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-teal-400 hover:bg-teal-50 transition group">
                    <div class="text-center">
                        <i class="fas fa-calendar-check text-3xl text-gray-400 group-hover:text-teal-500 mb-2"></i>
                        <p class="text-sm font-medium text-gray-900">Plan Competition</p>
                    </div>
                </a>
                
                <a href="view_competition_entries.php" class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-400 hover:bg-blue-50 transition group">
                    <div class="text-center">
                        <i class="fas fa-users text-3xl text-gray-400 group-hover:text-blue-500 mb-2"></i>
                        <p class="text-sm font-medium text-gray-900">View Entries</p>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Add any interactive functionality here
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects and transitions
            const cards = document.querySelectorAll('.bg-white');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.2s ease-in-out';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>

<?php
// Close database connection
if (isset($link)) {
    mysqli_close($link);
}
?>
