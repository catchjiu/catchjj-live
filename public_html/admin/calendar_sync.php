<?php
/**
 * Google Calendar Sync - Sync Membership Expiry Dates to Google Calendar
 * 
 * This page allows you to sync membership expiry dates to your Google Calendar.
 * Requires Google Calendar API credentials and OAuth authentication.
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);

// Google Calendar API Configuration
define('GOOGLE_CLIENT_ID', '922156120830-otgd2hnq4gqa7563tf4v51ojsh9b096v.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
define('GOOGLE_REDIRECT_URI', (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/calendar_sync_callback.php');
define('GOOGLE_SCOPES', 'https://www.googleapis.com/auth/calendar');

// Check if we have a stored access token
$access_token = $_SESSION['google_calendar_token'] ?? null;
$is_authenticated = !empty($access_token);

// Get or set calendar ID (defaults to the membership expiry calendar)
$calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';

// Handle calendar ID update
if (isset($_POST['calendar_id'])) {
    $_SESSION['google_calendar_id'] = trim($_POST['calendar_id']);
    $calendar_id = $_SESSION['google_calendar_id'];
    header('Location: calendar_sync.php?calendar_updated=1');
    exit;
}

// Get action from request
$action = $_GET['action'] ?? '';
$sync_result = null;

// Handle actions
if ($action === 'sync' && $is_authenticated) {
    // Use AJAX-based sync to avoid timeouts
    // The actual sync will be handled by calendar_sync_ajax.php
} elseif ($action === 'disconnect') {
    unset($_SESSION['google_calendar_token']);
    unset($_SESSION['google_refresh_token']);
    header('Location: calendar_sync.php');
    exit;
}

// Get membership expiry data
$memberships_sql = "SELECT 
    u.id as user_id,
    u.first_name,
    u.last_name,
    u.email,
    am.id as membership_id,
    am.membership_type,
    am.end_date,
    am.payment_status,
    CASE 
        WHEN am.end_date >= CURDATE() THEN 'active'
        ELSE 'expired'
    END as membership_status
FROM users u
INNER JOIN active_memberships am ON u.id = am.user_id
WHERE am.end_date >= CURDATE()
ORDER BY am.end_date ASC";

$memberships_result = mysqli_query($link, $memberships_sql);
$memberships = [];
while ($row = mysqli_fetch_assoc($memberships_result)) {
    $memberships[] = $row;
}

// Count statistics
$total_active = count($memberships);
$upcoming_30_days = 0;
$upcoming_7_days = 0;
foreach ($memberships as $m) {
    $days_until = (strtotime($m['end_date']) - time()) / (24 * 60 * 60);
    if ($days_until <= 30) $upcoming_30_days++;
    if ($days_until <= 7) $upcoming_7_days++;
}

// Get birthday statistics - only members who have had an active membership
$birthdays_sql = "SELECT COUNT(DISTINCT u.id) as total 
    FROM users u
    WHERE u.dob IS NOT NULL 
        AND u.dob != '0000-00-00' 
        AND u.dob != '' 
        AND u.role != 'admin'
        AND (
            EXISTS (
                SELECT 1 FROM active_memberships am 
                WHERE am.user_id = u.id
            )
            OR EXISTS (
                SELECT 1 FROM membership_history mh 
                WHERE mh.user_id = u.id
            )
        )";
$birthdays_result = mysqli_query($link, $birthdays_sql);
$birthdays_row = mysqli_fetch_assoc($birthdays_result);
$total_birthdays = $birthdays_row['total'] ?? 0;

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Calendar Sync - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            font-family: "Inter", -apple-system, BlinkMacSystemFont, sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        .hover-lift {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation -->
    <nav class="glass-card shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-6">
                    <a href="admin_dashboard.php" class="text-gray-600 hover:text-gray-900 transition-colors duration-200 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span class="font-medium">Dashboard</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-2xl font-bold text-gray-900">Google Calendar Sync</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="billing_premium.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors duration-200 font-medium">
                        <i class="fas fa-credit-card mr-2"></i>Billing
                    </a>
                    <a href="../logout.php" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors duration-200 font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Header -->
        <div class="text-center mb-12">
            <h2 class="text-4xl font-bold text-gray-900 mb-4">Sync Membership Expiry Dates</h2>
            <p class="text-xl text-gray-600">Automatically sync membership expiry dates to your Google Calendar</p>
        </div>

        <!-- Status Messages -->
        <?php if (isset($_SESSION['calendar_sync_success'])): ?>
            <div class="glass-card rounded-2xl p-6 mb-6 bg-green-50 border-green-200">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 text-2xl mr-4"></i>
                    <div>
                        <h3 class="font-semibold text-green-800">Success!</h3>
                        <p class="text-green-700"><?php echo htmlspecialchars($_SESSION['calendar_sync_success']); ?></p>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['calendar_sync_success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['calendar_sync_error'])): ?>
            <div class="glass-card rounded-2xl p-6 mb-6 bg-red-50 border-red-200">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 text-2xl mr-4"></i>
                    <div>
                        <h3 class="font-semibold text-red-800">Error</h3>
                        <p class="text-red-700"><?php echo htmlspecialchars($_SESSION['calendar_sync_error']); ?></p>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['calendar_sync_error']); ?>
        <?php endif; ?>
        
        <?php if ($sync_result): ?>
            <div class="glass-card rounded-2xl p-6 mb-6 <?php echo $sync_result['success'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'; ?>">
                <div class="flex items-center">
                    <i class="fas <?php echo $sync_result['success'] ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-red-600'; ?> text-2xl mr-4"></i>
                    <div>
                        <h3 class="font-semibold <?php echo $sync_result['success'] ? 'text-green-800' : 'text-red-800'; ?>">
                            <?php echo $sync_result['success'] ? 'Sync Successful!' : 'Sync Failed'; ?>
                        </h3>
                        <p class="<?php echo $sync_result['success'] ? 'text-green-700' : 'text-red-700'; ?>">
                            <?php echo htmlspecialchars($sync_result['message']); ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Authentication Status -->
        <div class="glass-card rounded-2xl p-6 mb-8">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="w-16 h-16 rounded-full <?php echo $is_authenticated ? 'bg-green-100' : 'bg-gray-100'; ?> flex items-center justify-center">
                        <i class="fas <?php echo $is_authenticated ? 'fa-check text-green-600' : 'fa-times text-gray-400'; ?> text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">
                            <?php echo $is_authenticated ? 'Connected to Google Calendar' : 'Not Connected'; ?>
                        </h3>
                        <p class="text-gray-600">
                            <?php echo $is_authenticated ? 'You are authenticated and ready to sync' : 'Connect your Google account to start syncing'; ?>
                        </p>
                    </div>
                </div>
                <div>
                    <?php if ($is_authenticated): ?>
                        <a href="calendar_sync.php?action=disconnect" class="bg-red-600 text-white px-6 py-3 rounded-lg hover:bg-red-700 transition-colors duration-200 font-medium">
                            <i class="fas fa-unlink mr-2"></i>Disconnect
                        </a>
                    <?php else: ?>
                        <a href="calendar_sync_auth.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors duration-200 font-medium">
                            <i class="fab fa-google mr-2"></i>Connect Google Calendar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-xl">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Active Memberships</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $total_active; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-xl">
                        <i class="fas fa-calendar-week text-yellow-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Expiring in 30 Days</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $upcoming_30_days; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="glass-card rounded-2xl p-6 hover-lift">
                <div class="flex items-center">
                    <div class="p-3 bg-orange-100 rounded-xl">
                        <i class="fas fa-exclamation-triangle text-orange-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Expiring in 7 Days</p>
                        <p class="text-2xl font-bold text-gray-900"><?php echo $upcoming_7_days; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calendar ID Configuration -->
        <?php if ($is_authenticated): ?>
            <div class="glass-card rounded-2xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">
                    <i class="fas fa-cog mr-2"></i>Calendar Settings
                </h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Calendar ID
                        </label>
                        <input type="text" 
                               name="calendar_id" 
                               value="<?php echo htmlspecialchars($calendar_id); ?>" 
                               placeholder="primary or your-calendar-id@group.calendar.google.com"
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200">
                        <p class="text-sm text-gray-600 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Use "primary" for your default calendar, or enter a specific calendar ID from Google Calendar settings → Integrate calendar
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                            Current: <code class="bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($calendar_id); ?></code>
                        </p>
                    </div>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors duration-200 font-medium">
                        <i class="fas fa-save mr-2"></i>Save Calendar ID
                    </button>
                </form>
                <?php if (isset($_GET['calendar_updated'])): ?>
                    <div class="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
                        <p class="text-green-800 text-sm">
                            <i class="fas fa-check-circle mr-2"></i>Calendar ID updated successfully!
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Sync Options -->
        <?php if ($is_authenticated): ?>
            <div class="glass-card rounded-2xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">Sync Options</h3>
                <div class="space-y-4">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>What will be synced?
                        </h4>
                        <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
                            <li>All active memberships (expiry date in the future)</li>
                            <li>Each membership creates a calendar event on the expiry date</li>
                            <li>Event title: "Membership Expires: [Member Name]"</li>
                            <li>Event includes member name, email, and membership type</li>
                            <li>Events will be added to: <strong>Membership Expiry Calendar</strong></li>
                        </ul>
                    </div>
                    
                    <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                        <div>
                            <p class="font-semibold text-gray-900">Ready to sync <?php echo $total_active; ?> membership(s)</p>
                            <p class="text-sm text-gray-600">This will create calendar events for all active memberships</p>
                        </div>
                        <button id="syncButton" 
                                class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors duration-200 font-medium"
                                onclick="startSync()">
                            <i class="fas fa-sync mr-2"></i>Sync to Calendar
                        </button>
                    </div>
                    <div id="syncProgress" class="hidden mt-4">
                        <div class="bg-gray-200 rounded-full h-4 mb-2">
                            <div id="progressBar" class="bg-green-600 h-4 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <p id="progressText" class="text-sm text-gray-600">Preparing sync...</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Setup Instructions -->
        <?php if (!defined('GOOGLE_CLIENT_ID') || GOOGLE_CLIENT_ID === 'YOUR_CLIENT_ID_HERE'): ?>
            <div class="glass-card rounded-2xl p-6 bg-yellow-50 border-yellow-200">
                <h3 class="text-xl font-semibold text-yellow-900 mb-4">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Setup Required
                </h3>
                <p class="text-yellow-800 mb-4">
                    Google Calendar API credentials need to be configured. Please see the setup instructions in <code>admin/GOOGLE_CALENDAR_SETUP.md</code>
                </p>
                <a href="GOOGLE_CALENDAR_SETUP.md" class="text-yellow-900 hover:text-yellow-700 underline font-medium">
                    View Setup Instructions →
                </a>
            </div>
        <?php endif; ?>

        <!-- Birthday Sync Section -->
        <?php if ($is_authenticated): ?>
            <div class="glass-card rounded-2xl p-6 mb-8">
                <h3 class="text-xl font-semibold text-gray-900 mb-4">
                    <i class="fas fa-birthday-cake mr-2 text-pink-500"></i>Birthday Sync
                </h3>
                <div class="space-y-4">
                    <div class="bg-pink-50 border border-pink-200 rounded-lg p-4">
                        <h4 class="font-semibold text-pink-900 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>What will be synced?
                        </h4>
                        <ul class="text-sm text-pink-800 space-y-1 list-disc list-inside">
                            <li>All members with birthdays (date of birth on file)</li>
                            <li>Each birthday creates a calendar event on their birthday</li>
                            <li>Event title: "🎂 Birthday: [Member Name] (Turning [Age])"</li>
                            <li>Event includes age, email, belt color, and profile picture</li>
                            <li>Events will be added to: <strong>Membership Expiry Calendar</strong></li>
                        </ul>
                    </div>
                    
                    <div class="flex items-center justify-between pt-4 border-t border-gray-200">
                        <div>
                            <p class="font-semibold text-gray-900">Ready to sync <?php echo $total_birthdays; ?> birthday(s)</p>
                            <p class="text-sm text-gray-600">This will create calendar events for all member birthdays</p>
                        </div>
                        <button id="syncBirthdayButton" 
                                class="bg-pink-600 text-white px-6 py-3 rounded-lg hover:bg-pink-700 transition-colors duration-200 font-medium"
                                onclick="startBirthdaySync()">
                            <i class="fas fa-birthday-cake mr-2"></i>Sync Birthdays
                        </button>
                    </div>
                    <div id="birthdaySyncProgress" class="hidden mt-4">
                        <div class="bg-gray-200 rounded-full h-4 mb-2">
                            <div id="birthdayProgressBar" class="bg-pink-600 h-4 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <p id="birthdayProgressText" class="text-sm text-gray-600">Preparing sync...</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Preview of Memberships to Sync -->
        <div class="glass-card rounded-2xl p-6">
            <h3 class="text-xl font-semibold text-gray-900 mb-4">Memberships to Sync</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b-2 border-gray-200">
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Member</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Membership Type</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Expiry Date</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700">Days Until Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($memberships, 0, 20) as $membership): ?>
                            <?php
                            $days_until = (strtotime($membership['end_date']) - time()) / (24 * 60 * 60);
                            $is_urgent = $days_until <= 7;
                            ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-gray-900">
                                        <?php echo htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo htmlspecialchars($membership['email']); ?>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-gray-700">
                                    <?php echo htmlspecialchars($membership['membership_type'] ?? 'N/A'); ?>
                                </td>
                                <td class="py-3 px-4 text-gray-700">
                                    <?php echo date("M j, Y", strtotime($membership['end_date'])); ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-3 py-1 rounded-lg text-sm font-semibold <?php echo $is_urgent ? 'bg-red-100 text-red-800' : ($days_until <= 30 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                        <?php echo round($days_until); ?> days
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (count($memberships) > 20): ?>
                    <p class="text-center text-gray-600 mt-4">
                        Showing first 20 of <?php echo count($memberships); ?> memberships
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function startSync() {
            if (!confirm('This will create <?php echo $total_active; ?> calendar events. This may take a few minutes. Continue?')) {
                return;
            }
            
            const syncButton = document.getElementById('syncButton');
            const syncProgress = document.getElementById('syncProgress');
            const progressBar = document.getElementById('progressBar');
            const progressText = document.getElementById('progressText');
            
            syncButton.disabled = true;
            syncButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Syncing...';
            syncProgress.classList.remove('hidden');
            
            let processed = 0;
            const total = <?php echo $total_active; ?>;
            const batchSize = 5; // Process 5 at a time to avoid timeouts
            
            function processBatch(startIndex) {
                fetch('calendar_sync_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `start=${startIndex}&batch_size=${batchSize}`
                })
                .then(async response => {
                    // Check if response is ok
                    if (!response.ok) {
                        // Try to get error text
                        let errorText = `HTTP ${response.status}: ${response.statusText}`;
                        try {
                            const text = await response.text();
                            if (text) {
                                // Try to parse as JSON first
                                try {
                                    const json = JSON.parse(text);
                                    errorText = json.error || text;
                                } catch {
                                    errorText = text.substring(0, 200); // Limit length
                                }
                            }
                        } catch (e) {
                            // If we can't read the text, use status
                            errorText = `HTTP ${response.status}: ${response.statusText}`;
                        }
                        throw new Error(errorText);
                    }
                    // Response is ok, parse as JSON
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    processed += data.processed || 0;
                    const percentage = Math.min(100, Math.round((processed / total) * 100));
                    progressBar.style.width = percentage + '%';
                    
                    // Show error details if available
                    let errorInfo = `(${data.created || 0} created, ${data.errors || 0} errors)`;
                    if (data.error_details && data.error_details.length > 0) {
                        const firstError = data.error_details[0];
                        errorInfo += ` - First error: ${firstError.error}`;
                    }
                    progressText.textContent = `Synced ${processed} of ${total} memberships... ${errorInfo}`;
                    
                    if (data.has_more && processed < total) {
                        // Process next batch after a short delay
                        setTimeout(() => processBatch(startIndex + batchSize), 500);
                    } else {
                        // Done
                        syncButton.disabled = false;
                        if (data.errors > 0) {
                            syncButton.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Sync Complete (with errors)';
                            progressBar.classList.remove('bg-green-600');
                            progressBar.classList.add('bg-yellow-600');
                        } else {
                            syncButton.innerHTML = '<i class="fas fa-check mr-2"></i>Sync Complete';
                            progressBar.classList.remove('bg-green-600');
                            progressBar.classList.add('bg-blue-600');
                        }
                        progressText.textContent = `Synced ${processed} membership(s)! ${data.created || 0} events created, ${data.errors || 0} errors.`;
                        
                        // Reload page after 2 seconds to show results
                        setTimeout(() => {
                            window.location.href = 'calendar_sync.php?sync_complete=1&created=' + (data.created || 0) + '&errors=' + (data.errors || 0);
                        }, 2000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    syncButton.disabled = false;
                    syncButton.innerHTML = '<i class="fas fa-sync mr-2"></i>Sync to Calendar';
                    progressText.textContent = 'Error occurred: ' + error.message;
                    progressBar.classList.remove('bg-green-600');
                    progressBar.classList.add('bg-red-600');
                });
            }
            
            // Start processing
            processBatch(0);
        }
        
        function startBirthdaySync() {
            if (!confirm('This will create <?php echo $total_birthdays; ?> birthday calendar events. This may take a few minutes. Continue?')) {
                return;
            }
            
            const syncButton = document.getElementById('syncBirthdayButton');
            const syncProgress = document.getElementById('birthdaySyncProgress');
            const progressBar = document.getElementById('birthdayProgressBar');
            const progressText = document.getElementById('birthdayProgressText');
            
            syncButton.disabled = true;
            syncButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Syncing...';
            syncProgress.classList.remove('hidden');
            
            let processed = 0;
            const total = <?php echo $total_birthdays; ?>;
            const batchSize = 5; // Process 5 at a time to avoid timeouts
            
            function processBatch(startIndex) {
                fetch('calendar_birthday_sync_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `start=${startIndex}&batch_size=${batchSize}`
                })
                .then(async response => {
                    if (!response.ok) {
                        let errorText = `HTTP ${response.status}: ${response.statusText}`;
                        try {
                            const text = await response.text();
                            if (text) {
                                try {
                                    const json = JSON.parse(text);
                                    errorText = json.error || text;
                                } catch {
                                    errorText = text.substring(0, 200);
                                }
                            }
                        } catch (e) {
                            errorText = `HTTP ${response.status}: ${response.statusText}`;
                        }
                        throw new Error(errorText);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    processed += data.processed || 0;
                    const percentage = Math.min(100, Math.round((processed / total) * 100));
                    progressBar.style.width = percentage + '%';
                    
                    let errorInfo = `(${data.created || 0} created, ${data.errors || 0} errors)`;
                    if (data.error_details && data.error_details.length > 0) {
                        const firstError = data.error_details[0];
                        errorInfo += ` - First error: ${firstError.error}`;
                    }
                    progressText.textContent = `Synced ${processed} of ${total} birthdays... ${errorInfo}`;
                    
                    if (data.has_more && processed < total) {
                        setTimeout(() => processBatch(startIndex + batchSize), 500);
                    } else {
                        syncButton.disabled = false;
                        if (data.errors > 0) {
                            syncButton.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Sync Complete (with errors)';
                            progressBar.classList.remove('bg-pink-600');
                            progressBar.classList.add('bg-yellow-600');
                        } else {
                            syncButton.innerHTML = '<i class="fas fa-check mr-2"></i>Sync Complete';
                            progressBar.classList.remove('bg-pink-600');
                            progressBar.classList.add('bg-blue-600');
                        }
                        progressText.textContent = `Synced ${processed} birthday(s)! ${data.created || 0} events created, ${data.errors || 0} errors.`;
                        
                        setTimeout(() => {
                            window.location.href = 'calendar_sync.php?birthday_sync_complete=1&created=' + (data.created || 0) + '&errors=' + (data.errors || 0);
                        }, 2000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    syncButton.disabled = false;
                    syncButton.innerHTML = '<i class="fas fa-birthday-cake mr-2"></i>Sync Birthdays';
                    progressText.textContent = 'Error occurred: ' + error.message;
                    progressBar.classList.remove('bg-pink-600');
                    progressBar.classList.add('bg-red-600');
                });
            }
            
            // Start processing
            processBatch(0);
        }
        
        // Show success message if redirected after sync
        <?php if (isset($_GET['sync_complete'])): ?>
            setTimeout(() => {
                const successDiv = document.createElement('div');
                successDiv.className = 'glass-card rounded-2xl p-6 mb-6 bg-green-50 border-green-200';
                successDiv.innerHTML = `
                    <div class="flex items-center">
                        <i class="fas fa-check-circle text-green-600 text-2xl mr-4"></i>
                        <div>
                            <h3 class="font-semibold text-green-800">Sync Complete!</h3>
                            <p class="text-green-700">Calendar events have been created successfully.</p>
                        </div>
                    </div>
                `;
                const container = document.querySelector('.max-w-7xl');
                if (container) {
                    container.insertBefore(successDiv, container.firstChild);
                }
            }, 100);
        <?php endif; ?>
    </script>
</body>
</html>

<?php
/**
 * Sync memberships to Google Calendar
 */
function syncMembershipsToCalendar($link, $access_token) {
    try {
        // Get all active memberships
        $sql = "SELECT 
            u.id as user_id,
            u.first_name,
            u.last_name,
            u.email,
            am.id as membership_id,
            am.membership_type,
            am.end_date
        FROM users u
        INNER JOIN active_memberships am ON u.id = am.user_id
        WHERE am.end_date >= CURDATE()
        ORDER BY am.end_date ASC";
        
        $result = mysqli_query($link, $sql);
        $memberships = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $memberships[] = $row;
        }
        
        $created = 0;
        $errors = 0;
        
        foreach ($memberships as $membership) {
            $event_created = createCalendarEvent($access_token, $membership);
            if ($event_created) {
                $created++;
            } else {
                $errors++;
            }
        }
        
        return [
            'success' => $errors === 0,
            'message' => "Successfully created $created calendar event(s). " . ($errors > 0 ? "$errors error(s) occurred." : "")
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error syncing to calendar: ' . $e->getMessage()
        ];
    }
}

/**
 * Create a calendar event for a membership expiry
 */
function createCalendarEvent($access_token, $membership) {
    $member_name = $membership['first_name'] . ' ' . $membership['last_name'];
    $membership_type = $membership['membership_type'] ?? 'Membership';
    $expiry_date = $membership['end_date'];
    
    // Create event data
    $event = [
        'summary' => "Membership Expires: $member_name",
        'description' => "Membership Type: $membership_type\nMember Email: {$membership['email']}\nMembership ID: {$membership['membership_id']}",
        'start' => [
            'date' => $expiry_date,
            'timeZone' => 'Asia/Taipei'
        ],
        'end' => [
            'date' => $expiry_date,
            'timeZone' => 'Asia/Taipei'
        ],
        'reminders' => [
            'useDefault' => false,
            'overrides' => [
                ['method' => 'email', 'minutes' => 1440], // 1 day before
                ['method' => 'popup', 'minutes' => 1440]   // 1 day before
            ]
        ]
    ];
    
    // Make API call to Google Calendar
    $url = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($event));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        return true;
    } else {
        error_log("Google Calendar API Error: HTTP $http_code - $response");
        return false;
    }
}
?>

