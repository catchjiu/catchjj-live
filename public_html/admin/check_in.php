<?php
/*
 * The Ultimate Gym Check-In System
 * Version: 3.9 (Enhanced Features)
 * Description: A complete, modern, and robust check-in system.
 */

// --- GLOBAL ERROR HANDLER ---
function handle_exception($e) {
    error_log("Check-In System Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
    exit;
}
set_exception_handler('handle_exception');


// --- ROUTER ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';

    if ($action === 'get_member_details') {
        get_member_details($input['member_id'] ?? '');
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
    }
    exit;
}


// --- CORE FUNCTIONS ---
function get_member_details($member_id) {
    header('Content-Type: application/json');

    if (empty($member_id) || !is_numeric($member_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid Member ID format.']);
        return;
    }
    
    $db_config_path = __DIR__ . '/../db_config.php';
    if (!file_exists($db_config_path)) {
        throw new Exception("Configuration Error: db_config.php not found. The server is looking for it at this exact path: " . realpath(__DIR__ . '/..') . '/db_config.php');
    }
    require_once $db_config_path;
    
    // For kiosk mode, we'll skip the admin authentication requirement
    // since this is meant to be used by gym members directly
    // session_start();
    // if (!isset($_SESSION["admin_loggedin"]) || $_SESSION["admin_loggedin"] !== true) {
    //     echo json_encode(['success' => false, 'message' => 'Authentication Error. Please log in again.']);
    //     return;
    // }

    // --- SQL QUERY (Added u.belt_color and u.role) ---
    $sql = "
        SELECT 
            u.id, u.first_name, u.last_name, u.profile_picture_url, u.chinese_name, u.default_language, u.belt_color, u.role,
            m.end_date, m.membership_type, m.class_credits,
            (SELECT COUNT(*) FROM bookings WHERE user_id = u.id AND booking_date >= DATE_FORMAT(CURDATE(), '%Y-01-01') AND attended = 1) as year_classes,
            (SELECT COUNT(*) FROM bookings WHERE user_id = u.id AND booking_date >= CURDATE() - INTERVAL 30 DAY AND attended = 1) as month_classes
        FROM 
            users u
        LEFT JOIN 
            active_memberships m ON u.id = m.user_id AND m.end_date >= CURDATE()
        WHERE 
            u.old_card = ? AND u.role IN ('member', 'coach', 'admin')
        LIMIT 1
    ";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "s", $member_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($member_data = mysqli_fetch_assoc($result)) {
        $user_db_id = $member_data['id'];
        
        $checkin_today_sql = "SELECT COUNT(*) AS count FROM bookings WHERE user_id = ? AND booking_date = CURDATE() AND attended = 1";
        $stmt_checkin = mysqli_prepare($link, $checkin_today_sql);
        mysqli_stmt_bind_param($stmt_checkin, "i", $user_db_id);
        mysqli_stmt_execute($stmt_checkin);
        $checkin_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_checkin))['count'];
        mysqli_stmt_close($stmt_checkin);
        
        $member_data['already_checked_in'] = $checkin_count > 0;
        $member_data['is_active'] = ($member_data['end_date'] !== null);
        
        // --- NEW: Fetch attended classes if already checked in ---
        $member_data['attended_classes_today'] = [];
        if ($member_data['already_checked_in']) {
             $attended_sql = "
                SELECT c.start_time, c.name, c.name_zh, TIMESTAMPDIFF(MINUTE, c.start_time, c.end_time) AS duration 
                FROM bookings b 
                JOIN classes c ON b.class_id = c.id 
                WHERE b.user_id = ? AND b.booking_date = CURDATE() AND b.attended = 1";
            $stmt_attended = mysqli_prepare($link, $attended_sql);
            mysqli_stmt_bind_param($stmt_attended, "i", $user_db_id);
            mysqli_stmt_execute($stmt_attended);
            $attended_result = mysqli_stmt_get_result($stmt_attended);
            while ($class_row = mysqli_fetch_assoc($attended_result)) {
                $member_data['attended_classes_today'][] = $class_row;
            }
            mysqli_stmt_close($stmt_attended);
        }

        $member_data['classes_booked'] = [];
        $member_data['auto_checked_in'] = [];
        
        if ($member_data['is_active'] && !$member_data['already_checked_in']) {
            // Get all booked classes for today
            $booked_classes_sql = "
                SELECT b.id, c.start_time, c.name, c.name_zh, TIMESTAMPDIFF(MINUTE, c.start_time, c.end_time) AS duration,
                       TIMESTAMPDIFF(MINUTE, NOW(), CONCAT(CURDATE(), ' ', c.start_time)) AS minutes_until_start
                FROM bookings b 
                JOIN classes c ON b.class_id = c.id 
                WHERE b.user_id = ? AND b.booking_date = CURDATE() AND b.attended = 0
                ORDER BY c.start_time ASC";
            $stmt_classes = mysqli_prepare($link, $booked_classes_sql);
            mysqli_stmt_bind_param($stmt_classes, "i", $user_db_id);
            mysqli_stmt_execute($stmt_classes);
            $classes_result = mysqli_stmt_get_result($stmt_classes);
            
            while ($class_row = mysqli_fetch_assoc($classes_result)) {
                $member_data['classes_booked'][] = $class_row;
                
                // Auto-check-in logic: 15 minutes before to 15 minutes after class start
                $minutes_until_start = $class_row['minutes_until_start'];
                if ($minutes_until_start >= -15 && $minutes_until_start <= 15) {
                    // Auto-check-in for this class
                    $auto_checkin_sql = "UPDATE bookings SET attended = 1 WHERE id = ? AND user_id = ? AND booking_date = CURDATE()";
                    $stmt_auto = mysqli_prepare($link, $auto_checkin_sql);
                    mysqli_stmt_bind_param($stmt_auto, "ii", $class_row['id'], $user_db_id);
                    
                    if (mysqli_stmt_execute($stmt_auto) && mysqli_stmt_affected_rows($stmt_auto) > 0) {
                        $member_data['auto_checked_in'][] = $class_row;
                        // Log the auto-check-in
                        error_log("Auto-check-in: User {$user_db_id} automatically checked in for class {$class_row['id']} at " . date('Y-m-d H:i:s'));
                    }
                    mysqli_stmt_close($stmt_auto);
                }
            }
            mysqli_stmt_close($stmt_classes);
            
            // If auto-check-in occurred, update the already_checked_in status
            if (!empty($member_data['auto_checked_in'])) {
                $member_data['already_checked_in'] = true;
                $member_data['attended_classes_today'] = $member_data['auto_checked_in'];
            }
        }

        echo json_encode(['success' => true, 'data' => $member_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Member not found.']);
    }
    mysqli_stmt_close($stmt);
    mysqli_close($link);
}

// Manual check-in function removed - system is now fully automatic



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Gym Check-In System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f0f2f5;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
            touch-action: manipulation;
        }
        .card {
            background-color: white;
            border-radius: 1.5rem;
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease-in-out;
        }
        .status-badge {
            border-radius: 9999px; padding: 0.25rem 0.75rem; font-size: 0.875rem;
            font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;
        }
        .status-active { background-color: #dcfce7; color: #166534; }
        .status-inactive { background-color: #fee2e2; color: #991b1b; }
        .class-label {
            transition: all 0.2s ease-in-out;
            cursor: pointer;
        }
        .class-label:hover {
            border-color: #3b82f6; /* blue-500 */
            background-color: #eff6ff; /* blue-50 */
        }
        input[type="checkbox"]:checked + .class-label {
            border-color: #2563eb; /* blue-600 */
            background-color: #dbeafe; /* blue-100 */
            box-shadow: 0 0 0 2px #60a5fa; /* blue-400 ring */
        }
        .belt {
            padding: 0.25rem 0.75rem;
            border-radius: 0.5rem;
            font-weight: 700;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        .loader {
            width: 150px; height: 150px; border: 15px solid #f3f3f3;
            border-top: 15px solid #3498db; border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <div id="check-in-app" class="w-full max-w-9xl mx-auto">

        <!-- Resting/Initial Screen -->
        <div id="resting-screen" class="card p-24 md:p-36 text-center">
            <img src="../logo.png" alt="Gym Logo" class="mx-auto h-60 w-auto mb-18">
            <h1 class="text-8xl font-black text-gray-800">Member Check-In</h1>
            <form id="check-in-form" class="max-w-3xl mx-auto mt-24">
                <input id="member-id-input" type="tel" class="w-full p-12 text-center text-6xl font-bold tracking-widest bg-gray-100 border-6 border-gray-200 rounded-3xl focus:ring-12 focus:ring-blue-300 focus:border-blue-500 transition" placeholder="MEMBER ID" autocomplete="off">
            </form>
            
            
        

        

        </div>

        <!-- Loading Screen -->
        <div id="loading-screen" class="card p-36 text-center hidden">
            <div class="loader mx-auto" style="width: 150px; height: 150px; border: 15px solid #f3f3f3; border-top: 15px solid #3498db;"></div>
            <p class="mt-18 text-gray-600 font-semibold text-3xl">Searching for member...</p>
        </div>

        <!-- Status Screen (Success or Error) -->
        <div id="status-screen" class="hidden"></div>
    
    </div>

    <!-- Audio elements -->
    <audio id="sound-success" src="active.wav"></audio>
    <audio id="sound-error" src="expired.mp3"></audio>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const app = document.getElementById('check-in-app');
        const restingScreen = document.getElementById('resting-screen');
        const loadingScreen = document.getElementById('loading-screen');
        const statusScreen = document.getElementById('status-screen');
        const checkInForm = document.getElementById('check-in-form');
        const memberIdInput = document.getElementById('member-id-input');

        const soundSuccess = document.getElementById('sound-success');
        const soundError = document.getElementById('sound-error');

        let resetTimeout;
        let inactivityTimer;
        
        // Admin unlock system variables
        let isAdminMode = false;
        let adminUnlockTime = 0;
        let adminUnlockDuration = 300000; // 5 minutes in milliseconds
        let lastScannedCard = null;

        // --- API Communication ---
        async function apiCall(action, data) {
            try {
                const response = await fetch(window.location.pathname, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, ...data })
                });
                
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    const textError = await response.text();
                    throw new Error(`Server returned a non-JSON response. Check the Network tab for details. Response: ${textError.substring(0, 200)}...`);
                }

                if (!response.ok) {
                    const errorResult = await response.json().catch(() => ({ message: 'An unknown server error occurred.' }));
                    throw new Error(errorResult.message);
                }
                return await response.json();
            } catch (error) {
                console.error('API Call Failed:', error);
                return { success: false, message: error.message };
            }
        }

        // --- Event Handlers ---
        // Form submit is no longer needed - using auto-search instead

        // Auto-search after 3 digits
        memberIdInput.addEventListener('input', (e) => {
            const memberId = e.target.value.trim();
            
            // Clear any existing timeout
            if (window.autoSearchTimeout) {
                clearTimeout(window.autoSearchTimeout);
            }
            
            // Auto-search after 3 digits with a small delay
            if (memberId.length >= 3) {
                window.autoSearchTimeout = setTimeout(async () => {
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    await handleMemberScan(memberId);
                }, 500); // 500ms delay to avoid too many requests
            }
        });

        app.addEventListener('click', async (e) => {
            const resetButton = e.target.closest('.reset-button');

            if (resetButton) {
                resetApp();
            }
        });

        // Add inactivity timer for any user interaction (but don't interfere with entry box)
        app.addEventListener('mousedown', (e) => {
            // Don't reset timer if clicking on entry form elements
            if (!e.target.closest('#check-in-form') && !e.target.closest('#member-id-input')) {
                resetInactivityTimer();
            }
        });
        app.addEventListener('keydown', (e) => {
            // Don't reset timer if typing in entry box
            if (e.target.id !== 'member-id-input') {
                resetInactivityTimer();
            }
        });
        app.addEventListener('touchstart', (e) => {
            // Don't reset timer if touching entry form elements
            if (!e.target.closest('#check-in-form') && !e.target.closest('#member-id-input')) {
                resetInactivityTimer();
            }
        });



        // Admin unlock system functions
        async function handleMemberScan(memberId) {
            const result = await apiCall('get_member_details', { member_id: memberId });
            
            if (result.success) {
                const memberData = result.data;
                
                // Debug: Log the member data to see what we're getting
                console.log('Member data received:', memberData);
                console.log('User role:', memberData.role);
                
                // Check if this is an admin card (case-insensitive check)
                if (memberData.role && memberData.role.toLowerCase() === 'admin') {
                    console.log('Admin card detected! Unlocking system...');
                    unlockAdminMode(memberData.first_name);
                    return; // Don't show member status for admin cards
                }
                
                // If not admin, lock the system and show member status
                if (isAdminMode) {
                    console.log('Locking admin mode for member card');
                    lockAdminMode();
                }
                
                // Show regular member status
                renderMemberStatus(memberData);
                
                // Show special message for auto-check-ins
                if (memberData.auto_checked_in && memberData.auto_checked_in.length > 0) {
                    const autoCheckInMessage = `Auto-checked in for ${memberData.auto_checked_in.length} class(es)!`;
                    console.log(autoCheckInMessage);
                }
                
                soundSuccess.play().catch(err => console.error("Success sound failed", err));
                startInactivityTimer();
            } else {
                renderError(result.message);
                soundError.play().catch(err => console.error("Error sound failed", err));
                startInactivityTimer();
            }
        }

        function unlockAdminMode(adminName) {
            isAdminMode = true;
            adminUnlockTime = Date.now();
            
            // Show admin unlock message
            showAdminUnlockMessage(adminName);
            
            // Auto-lock after duration
            setTimeout(() => {
                if (isAdminMode) {
                    lockAdminMode();
                }
            }, adminUnlockDuration);
            
            // Play admin unlock sound (optional)
            soundSuccess.play().catch(err => console.error("Admin unlock sound failed", err));
        }

        function lockAdminMode() {
            isAdminMode = false;
            adminUnlockTime = 0;
            hideAdminUnlockMessage();
            
            // Reset to entry screen
            resetApp();
        }

        function showAdminUnlockMessage(adminName) {
            // Remove existing message if any
            hideAdminUnlockMessage();
            
            const adminMessage = document.createElement('div');
            adminMessage.id = 'admin-unlock-message';
            adminMessage.innerHTML = `
                <div class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg z-50 font-bold shadow-lg">
                    🔓 ADMIN MODE: ${adminName}
                    <div class="text-sm mt-1">Scan member card to lock</div>
                </div>
            `;
            document.body.appendChild(adminMessage);
        }

        function hideAdminUnlockMessage() {
            const adminMessage = document.getElementById('admin-unlock-message');
            if (adminMessage) {
                adminMessage.remove();
            }
        }

        // Add admin status indicator (only show when unlocked)
        function updateAdminStatusIndicator() {
            let statusIndicator = document.getElementById('admin-status-indicator');
            
            if (isAdminMode) {
                // Show admin status when unlocked
                if (!statusIndicator) {
                    statusIndicator = document.createElement('div');
                    statusIndicator.id = 'admin-status-indicator';
                    statusIndicator.className = 'fixed top-4 left-4 z-40';
                    document.body.appendChild(statusIndicator);
                }
                
                const timeLeft = Math.max(0, Math.ceil((adminUnlockDuration - (Date.now() - adminUnlockTime)) / 1000));
                statusIndicator.innerHTML = `
                    <div class="bg-blue-500 text-white px-4 py-2 rounded-lg font-bold">
                        ⚡ ADMIN: ${timeLeft}s
                    </div>
                `;
            } else {
                // Hide status indicator when locked
                if (statusIndicator) {
                    statusIndicator.remove();
                }
            }
        }

        // Update status indicator every second
        setInterval(updateAdminStatusIndicator, 1000);
        

        
        // Force fullscreen on page load and maintain it when locked
        function forceFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {
                    console.log('Fullscreen request failed');
                });
            }
        }
        
        // Request fullscreen on page load
        document.addEventListener('DOMContentLoaded', forceFullscreen);
        
        // Maintain fullscreen when locked
        setInterval(() => {
            if (!isAdminMode && !document.fullscreenElement) {
                forceFullscreen();
            }
        }, 1000);

        // Prevent navigation and keyboard shortcuts when locked
        document.addEventListener('keydown', e => {
            if (!isAdminMode) {
                // Block common navigation keys
                if (['F5', 'F11', 'F12', 'Escape'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
                
                // Block Ctrl+ combinations
                if (e.ctrlKey && ['r', 'w', 'n', 't', 'l'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
                
                // Block Alt+ combinations
                if (e.altKey && ['F4', 'Tab', 'F'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        // Prevent right-click context menu when locked
        document.addEventListener('contextmenu', e => {
            if (!isAdminMode) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });

        // Prevent page refresh and navigation when locked
        window.addEventListener('beforeunload', e => {
            if (!isAdminMode) {
                e.preventDefault();
                e.returnValue = '';
                return false;
            }
        });

        // Prevent fullscreen exit when locked
        document.addEventListener('fullscreenchange', () => {
            if (!isAdminMode && !document.fullscreenElement) {
                // Try to re-enter fullscreen if user exits while locked
                document.documentElement.requestFullscreen().catch(() => {});
            }
        });

        // Block all mouse events except on allowed elements when locked
        document.addEventListener('mousedown', (e) => {
            if (!isAdminMode) {
                // Allow clicks only on specific elements
                const allowedElements = [
                    'check-in-form',
                    'member-id-input',
                    'reset-button'
                ];
                
                const isAllowed = allowedElements.some(id => 
                    e.target.id === id || 
                    e.target.closest(`#${id}`) ||
                    e.target.closest('.class-label') ||
                    e.target.closest('input[type="checkbox"]')
                );
                
                if (!isAllowed) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        });

        // Block all touch events except on allowed elements when locked
        document.addEventListener('touchstart', (e) => {
            if (!isAdminMode) {
                // Allow touches only on specific elements
                const allowedElements = [
                    'check-in-form',
                    'member-id-input',
                    'reset-button'
                ];
                
                const isAllowed = allowedElements.some(id => 
                    e.target.id === id || 
                    e.target.closest(`#${id}`) ||
                    e.target.closest('.class-label') ||
                    e.target.closest('input[type="checkbox"]')
                );
                
                if (!isAllowed) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        });

        // --- UI Rendering ---
        function showScreen(screenName) {
            restingScreen.classList.add('hidden');
            loadingScreen.classList.add('hidden');
            statusScreen.classList.add('hidden');
            document.getElementById(screenName).classList.remove('hidden');
            
            // Auto-focus entry box when showing resting screen
            if (screenName === 'resting-screen') {
                setTimeout(() => {
                    memberIdInput.focus();
                    // Add visual highlight to show it's ready
                    memberIdInput.classList.add('ring-4', 'ring-blue-300');
                    setTimeout(() => {
                        memberIdInput.classList.remove('ring-4', 'ring-blue-300');
                    }, 1000);
                }, 200);
            }
        }

        function resetApp() {
            clearTimeout(resetTimeout);
            clearTimeout(inactivityTimer);
            memberIdInput.value = '';
            showScreen('resting-screen');
            
            // Auto-focus the entry box when returning to resting screen
            setTimeout(() => {
                memberIdInput.focus();
            }, 100);
        }

        function startInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                resetApp();
            }, 3000); // 3 seconds
        }

        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            startInactivityTimer();
        }

        function renderError(message) {
            const lang = { en: 'Error', zh: '錯誤' };
            const html = `
                <div class="card p-8 md:p-12 text-center bg-red-50 border-2 border-red-200">
                    <h2 class="text-3xl font-bold text-red-800">${lang.en} / ${lang.zh}</h2>
                    <p class="text-red-600 mt-4 text-lg" style="word-wrap: break-word;">${message}</p>
                    <button class="reset-button w-full md:w-auto mt-8 py-3 px-8 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition">Try Again</button>
                </div>`;
            statusScreen.innerHTML = html;
            showScreen('status-screen');
            resetTimeout = setTimeout(resetApp, 15000);
            startInactivityTimer();
        }

        function renderSuccess(title, message) {
            const html = `
                <div class="card p-8 md:p-12 text-center bg-green-50 border-2 border-green-200">
                    <h2 class="text-3xl font-bold text-green-800">${title}</h2>
                    <p class="text-green-600 mt-4 text-lg">${message}</p>
                </div>`;
            statusScreen.innerHTML = html;
            showScreen('status-screen');
            resetTimeout = setTimeout(resetApp, 5000);
            startInactivityTimer();
        }

        function renderMemberStatus(data) {
            const language = data.default_language || 'en';
            const name = language === 'zh' && data.chinese_name ? data.chinese_name : data.first_name;
            const profilePic = data.profile_picture_url ? `../uploads/${data.profile_picture_url.replace('uploads/', '')}` : 'https://placehold.co/150x150/e2e8f0/475569?text=:)';
            
            let statusBadge, statusMessage;
            if (data.is_active && !data.already_checked_in) {
                statusBadge = `<span class="status-badge status-active">Active</span>`;
                statusMessage = language === 'zh' ? `歡迎, ${name}!` : `Welcome, ${name}!`;
            } else if (data.already_checked_in) {
                // Check if this was an auto-check-in
                if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                    statusBadge = `<span class="status-badge status-active">Auto Checked In</span>`;
                    statusMessage = language === 'zh' ? `自動簽到成功, ${name}!` : `Auto Checked In, ${name}!`;
                } else {
                    statusBadge = `<span class="status-badge status-inactive">Checked In</span>`;
                    statusMessage = language === 'zh' ? '今日已簽到' : 'Already Checked In Today';
                }
            } else {
                statusBadge = `<span class="status-badge status-inactive">Expired</span>`;
                statusMessage = language === 'zh' ? '會員資格已過期' : 'Membership Expired';
            }

            const beltColors = {
                'White': '#f8fafc', 'Yellow': '#fbbf24', 'Orange': '#f97316', 'Green': '#10b981', 'Blue': '#3b82f6', 'Grey': '#9ca3af', 'Purple': '#8b5cf6', 'Brown': '#78350f', 'Black': '#18181b'
            };
            // Normalize belt color by removing ' Belt' suffix if present
            const normalizedBeltColor = data.belt_color ? data.belt_color.replace(' Belt', '') : '';
            const beltTextColor = normalizedBeltColor === 'White' ? '#18181b' : '#ffffff';
            const beltHtml = normalizedBeltColor ? `<span class="belt" style="background-color: ${beltColors[normalizedBeltColor] || '#6b7280'}; color: ${beltTextColor};">${normalizedBeltColor} Belt</span>` : '';

            const html = `
                <div class="card p-6 md:p-8">
                    <!-- Member Header -->
                    <div class="flex flex-col md:flex-row items-center gap-6">
                        <img src="${profilePic}" alt="Profile Picture" class="w-28 h-28 rounded-full object-cover border-4 border-white shadow-lg">
                        <div class="text-center md:text-left flex-grow">
                            <div class="flex items-center justify-center md:justify-start gap-4">
                                <h2 class="text-4xl font-black text-gray-800">${name}</h2>
                                ${beltHtml}
                            </div>
                            <p class="text-gray-500 text-lg mt-2">${statusMessage}</p>
                        </div>
                        ${statusBadge}
                    </div>

                    <!-- Membership & Stats -->
                    <div class="mt-8 border-t border-gray-100 pt-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                             <div>
                                <p class="text-sm font-semibold text-gray-400 uppercase">Membership</p>
                                <p class="text-xl font-bold text-gray-700">${data.membership_type || 'N/A'}</p>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-400 uppercase">Expires</p>
                                <p class="text-xl font-bold text-gray-700">${data.end_date || 'N/A'}</p>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-400 uppercase">Credits</p>
                                <p class="text-xl font-bold text-gray-700">${data.class_credits === null ? 'Unlimited' : data.class_credits}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-center bg-gray-50 p-4 rounded-xl">
                             <div>
                                <p class="text-sm font-semibold text-gray-400 uppercase">Classes This Month</p>
                                <p class="text-2xl font-bold text-blue-600">${data.month_classes}</p>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-400 uppercase">Classes This Year</p>
                                <p class="text-2xl font-bold text-blue-600">${data.year_classes}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Class Check-in Section -->
                    <div id="class-check-in-section" class="mt-6 border-t border-gray-100 pt-6">
                        ${generateClassSection(data, language)}
                    </div>
                </div>`;
            
            statusScreen.innerHTML = html;
                         showScreen('status-screen');
             resetTimeout = setTimeout(resetApp, 5000);
             startInactivityTimer();
        }

        function generateClassSection(data, language) {
            if (data.already_checked_in) {
                let attendedList = '';
                
                // Show auto-checked in classes with special styling
                if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                    const autoCheckedList = data.auto_checked_in.map(cls => {
                        const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                        const classTime = cls.start_time.substring(0, 5);
                        return `<li class="p-4 bg-blue-50 border-2 border-blue-200 rounded-xl flex items-center gap-4">
                                    <span class="text-xl font-bold text-blue-700 bg-blue-100 rounded-lg px-3 py-1">${classTime}</span>
                                    <div><p class="font-bold text-blue-800">${className}</p></div>
                                    <span class="ml-auto font-bold text-blue-600">🤖 Auto Checked In</span>
                                </li>`;
                    }).join('');
                    attendedList += autoCheckedList;
                }
                
                // Show manually checked in classes
                if (data.attended_classes_today && data.attended_classes_today.length > 0) {
                    const manualCheckedList = data.attended_classes_today.map(cls => {
                        const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                        const classTime = cls.start_time.substring(0, 5);
                        return `<li class="p-4 bg-green-50 border-2 border-green-200 rounded-xl flex items-center gap-4">
                                    <span class="text-xl font-bold text-green-700 bg-green-100 rounded-lg px-3 py-1">${classTime}</span>
                                    <div><p class="font-bold text-green-800">${className}</p></div>
                                    <span class="ml-auto font-bold text-green-600">&#10003; Attended</span>
                                </li>`;
                    }).join('');
                    attendedList += manualCheckedList;
                }
                
                const title = data.auto_checked_in && data.auto_checked_in.length > 0 ? 
                    'Classes Today (Auto Checked In)' : 'Attended Classes Today';
                return `<h3 class="text-center text-xl font-bold text-gray-700 mb-4">${title}</h3><ul class="space-y-3">${attendedList}</ul><button class="reset-button w-full mt-6 py-3 px-6 bg-gray-200 text-gray-700 font-bold rounded-xl">Done</button>`;
            }
            if (!data.is_active) {
                return `<p class="text-center text-gray-500">Please renew membership to check in.</p><button class="reset-button w-full mt-4 py-3 px-6 bg-gray-200 text-gray-700 font-bold rounded-xl">Done</button>`;
            }
            if (data.classes_booked.length === 0) {
                return `<p class="text-center text-gray-500">No classes booked for today.</p><button class="reset-button w-full mt-4 py-3 px-6 bg-gray-200 text-gray-700 font-bold rounded-xl">Done</button>`;
            }

            // Show upcoming classes that are not yet in the check-in window
            const upcomingClasses = data.classes_booked.filter(cls => {
                const classStartTime = new Date();
                classStartTime.setHours(parseInt(cls.start_time.split(':')[0]), parseInt(cls.start_time.split(':')[1]), 0);
                const now = new Date();
                const diffMinutes = Math.floor((classStartTime - now) / (1000 * 60));
                return diffMinutes > 15; // More than 15 minutes until class starts
            });

            if (upcomingClasses.length === 0) {
                return `<p class="text-center text-gray-500">No upcoming classes today.</p><button class="reset-button w-full mt-4 py-3 px-6 bg-gray-200 text-gray-700 font-bold rounded-xl">Done</button>`;
            }

            const upcomingList = upcomingClasses.map(cls => {
                const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                const classTime = cls.start_time.substring(0, 5);
                const diffMinutes = Math.floor((new Date().setHours(parseInt(cls.start_time.split(':')[0]), parseInt(cls.start_time.split(':')[1]), 0) - new Date()) / (1000 * 60));
                
                return `<li class="p-4 bg-gray-50 border-2 border-gray-200 rounded-xl flex items-center gap-4">
                            <span class="text-xl font-bold text-gray-600 bg-gray-100 rounded-lg px-3 py-1">${classTime}</span>
                            <div>
                                <p class="font-bold text-gray-800">${className}</p>
                                <p class="text-sm text-gray-500">${cls.duration} mins</p>
                            </div>
                            <span class="ml-auto text-gray-500 text-sm">Starts in ${diffMinutes} min</span>
                        </li>`;
            }).join('');

            return `
                <h3 class="text-center text-xl font-bold text-gray-700 mb-4">Upcoming Classes Today</h3>
                <div class="text-center text-sm text-gray-500 mb-4">Auto-check-in will occur 15 minutes before class starts</div>
                <ul class="space-y-3">${upcomingList}</ul>
                <button class="reset-button w-full mt-6 py-3 px-6 bg-gray-200 text-gray-700 font-bold rounded-xl">Done</button>`;
        }
    });
    </script>
</body>
</html>
