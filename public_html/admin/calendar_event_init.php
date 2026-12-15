<?php
/**
 * Calendar Event Initialization
 * Sets up the calendar_event_id column and syncs existing memberships
 */
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin"]);
require_once "calendar_event_manager.php";

$message = '';
$error = '';

// Check if Google Calendar is connected
$access_token = $_SESSION['google_calendar_token'] ?? null;
$calendar_id = $_SESSION['google_calendar_id'] ?? '27f081a445cb8c92b3aec742ff6001b802a79ab40061b2cb7a80e38328ed12c0@group.calendar.google.com';
$is_authenticated = !empty($access_token);

// Handle initialization
if (isset($_POST['action']) && $_POST['action'] === 'init' && $is_authenticated) {
    try {
        // Check if column exists, add if not
        $check_column = "SHOW COLUMNS FROM active_memberships LIKE 'calendar_event_id'";
        $result = mysqli_query($link, $check_column);
        
        if (mysqli_num_rows($result) == 0) {
            // Add the column
            $add_column = "ALTER TABLE active_memberships ADD COLUMN calendar_event_id VARCHAR(255) NULL AFTER updated_at";
            mysqli_query($link, $add_column);
            $message .= "Added calendar_event_id column to active_memberships table.<br>";
        } else {
            $message .= "calendar_event_id column already exists.<br>";
        }
        
        // Get all active memberships without calendar events
        $sql = "SELECT 
            am.id as membership_id,
            u.first_name,
            u.last_name,
            u.email,
            am.membership_type,
            am.end_date
        FROM active_memberships am
        INNER JOIN users u ON am.user_id = u.id
        WHERE am.end_date >= CURDATE()
        AND (am.calendar_event_id IS NULL OR am.calendar_event_id = '')
        ORDER BY am.end_date ASC
        LIMIT 50"; // Process 50 at a time
        
        $result = mysqli_query($link, $sql);
        $memberships = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $memberships[] = $row;
        }
        
        $created = 0;
        $errors = 0;
        
        foreach ($memberships as $membership) {
            $event_result = createCalendarEventWithId($access_token, $membership, $calendar_id);
            if ($event_result['success'] && isset($event_result['event_id'])) {
                storeCalendarEventId($link, $membership['membership_id'], $event_result['event_id']);
                $created++;
            } else {
                $errors++;
            }
            // Small delay to avoid rate limiting
            usleep(200000); // 0.2 seconds
        }
        
        $message .= "Created $created calendar event(s). " . ($errors > 0 ? "$errors error(s) occurred." : "");
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar Event Initialization - Catch Jiu Jitsu</title>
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
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation -->
    <nav class="glass-card shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center space-x-6">
                    <a href="calendar_sync.php" class="text-gray-600 hover:text-gray-900 transition-colors duration-200 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        <span class="font-medium">Back to Calendar Sync</span>
                    </a>
                    <div class="h-6 w-px bg-gray-300"></div>
                    <h1 class="text-2xl font-bold text-gray-900">Calendar Event Initialization</h1>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if ($error): ?>
            <div class="glass-card rounded-2xl p-6 mb-6 bg-red-50 border-red-200">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-600 text-2xl mr-4"></i>
                    <div>
                        <h3 class="font-semibold text-red-800">Error</h3>
                        <p class="text-red-700"><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="glass-card rounded-2xl p-6 mb-6 bg-green-50 border-green-200">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 text-2xl mr-4"></i>
                    <div>
                        <h3 class="font-semibold text-green-800">Success!</h3>
                        <p class="text-green-700"><?php echo $message; ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="glass-card rounded-2xl p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-4">Initialize Calendar Events</h2>
            
            <?php if (!$is_authenticated): ?>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                    <p class="text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Please connect to Google Calendar first in <a href="calendar_sync.php" class="underline font-semibold">Calendar Sync</a>.
                    </p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h3 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>What this does:
                        </h3>
                        <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
                            <li>Adds the <code>calendar_event_id</code> column to your database (if it doesn't exist)</li>
                            <li>Creates calendar events for existing memberships that don't have events yet</li>
                            <li>Stores event IDs so future updates can delete and recreate events automatically</li>
                        </ul>
                    </div>
                    
                    <form method="POST" class="pt-4">
                        <input type="hidden" name="action" value="init">
                        <button type="submit" 
                                class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors duration-200 font-medium"
                                onclick="return confirm('This will create calendar events for memberships without events. Continue?');">
                            <i class="fas fa-play mr-2"></i>Initialize Calendar Events
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div class="glass-card rounded-2xl p-6">
            <h3 class="text-xl font-semibold text-gray-900 mb-4">How It Works</h3>
            <div class="space-y-3 text-gray-700">
                <p><strong>Automatic Updates:</strong> When someone pays and their membership is renewed, the system will automatically:</p>
                <ol class="list-decimal list-inside space-y-2 ml-4">
                    <li>Delete their old calendar event (if it exists)</li>
                    <li>Create a new calendar event with the updated expiry date</li>
                    <li>Store the event ID for future updates</li>
                </ol>
                <p class="mt-4"><strong>Manual Sync:</strong> You can also use the main <a href="calendar_sync.php" class="text-blue-600 hover:underline">Calendar Sync</a> page to sync all memberships at once.</p>
            </div>
        </div>
    </div>
</body>
</html>

