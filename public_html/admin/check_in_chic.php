<?php
/*
 * The Ultimate Gym Check-In System - Chic Edition
 * Version: 4.0 (Premium Chic Design)
 * Description: A stunning, modern check-in system with prominent profile display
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
    } elseif ($action === 'check_in_multiple_bookings') {
        check_in_multiple_bookings($input['booking_ids'] ?? [], $input['user_id'] ?? 0);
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

function check_in_multiple_bookings($booking_ids, $user_id) {
    header('Content-Type: application/json');

    if (empty($booking_ids) || !is_array($booking_ids) || empty($user_id)) {
        echo json_encode(['success' => false, 'message' => 'Invalid Booking IDs or User ID.']);
        return;
    }

    $db_config_path = __DIR__ . '/../db_config.php';
    if (!file_exists($db_config_path)) {
        throw new Exception("Configuration Error: 'db_config.php' not found.");
    }
    require_once $db_config_path;

    $update_sql = "UPDATE bookings SET attended = 1 WHERE id = ? AND user_id = ? AND booking_date = CURDATE()";
    $stmt = mysqli_prepare($link, $update_sql);
    
    $success_count = 0;
    foreach ($booking_ids as $booking_id) {
        mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            $success_count++;
        }
    }
    
    if ($success_count > 0) {
        echo json_encode(['success' => true, 'message' => "Successfully checked in for {$success_count} class(es)!"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No bookings were updated. They may have already been checked in.']);
    }
    mysqli_stmt_close($stmt);
    mysqli_close($link);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Gym Check-In System - Chic Edition</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #4a6741 100%);
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
            touch-action: manipulation;
            cursor: none; /* Hide cursor by default */
        }

        body.show-cursor {
            cursor: default;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 2rem;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.1);
            transition: all 0.4s cubic-bezier(0.23, 1, 0.320, 1);
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 35px 65px rgba(0, 0, 0, 0.15);
        }

        .profile-hero {
            position: relative;
            background: var(--primary-gradient);
            border-radius: 2rem;
            padding: 3rem;
            overflow: hidden;
        }

        .profile-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: repeating-conic-gradient(from 0deg at 50% 50%, transparent 0deg, rgba(255,255,255,0.1) 30deg, transparent 60deg);
            animation: rotate 20s linear infinite;
        }

        .profile-hero::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 70%, rgba(255,255,255,0.2) 0%, transparent 50%);
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .profile-picture {
            border-radius: 50%;
            border: 8px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2), inset 0 0 0 8px rgba(255, 255, 255, 0.1);
            transition: all 0.4s ease;
            position: relative;
            z-index: 10;
        }

        .profile-picture:hover {
            transform: scale(1.05);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3), inset 0 0 0 8px rgba(255, 255, 255, 0.2);
        }

        .profile-picture.w-32 {
            border: 6px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2), inset 0 0 0 6px rgba(255, 255, 255, 0.1);
        }

        .profile-picture.w-32:hover {
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3), inset 0 0 0 6px rgba(255, 255, 255, 0.2);
        }

        .floating-badge {
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .pulse-ring {
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { transform: scale(1); opacity: 1; }
            100% { transform: scale(1.3); opacity: 0; }
        }

        .gradient-text {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 1.5rem;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.6), transparent);
            transition: left 0.5s;
        }

        .stat-card:hover::before {
            left: 100%;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .hero-stat-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 1.25rem;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .hero-stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .hero-stat-card:hover::before {
            left: 100%;
        }

        .hero-stat-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .class-item {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 1.25rem;
            padding: 1.5rem;
            margin: 1rem 0;
            border: 2px solid transparent;
            transition: all 0.3s cubic-bezier(0.23, 1, 0.320, 1);
            position: relative;
            overflow: hidden;
        }

        .class-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--success-gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .class-item:hover::before,
        .class-item.selected::before {
            opacity: 0.1;
        }

        .class-item:hover {
            transform: translateX(10px);
            border-color: #4facfe;
            box-shadow: 0 10px 25px rgba(79, 172, 254, 0.3);
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 1.5rem;
            padding: 1rem 2rem;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .loader {
            width: 80px;
            height: 80px;
            border: 8px solid rgba(255, 255, 255, 0.3);
            border-top: 8px solid #667eea;
            border-radius: 50%;
            animation: spin 1.5s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .belt-badge {
            padding: 0.5rem 1.5rem;
            border-radius: 2rem;
            font-weight: 700;
            color: white;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
            position: relative;
            overflow: hidden;
        }

        .belt-badge::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.2) 50%, transparent 70%);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .welcome-animation {
            animation: welcomeIn 0.8s cubic-bezier(0.23, 1, 0.320, 1);
        }

        @keyframes welcomeIn {
            0% {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .status-success {
            background: var(--success-gradient);
            color: white;
        }

        .status-warning {
            background: var(--warning-gradient);
            color: white;
        }

        .status-inactive {
            background: var(--dark-gradient);
            color: white;
        }

        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            animation: particle-float 6s infinite;
        }

        @keyframes particle-float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 1;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 0.5;
            }
        }

        .entrance-animation {
            animation: entranceSlide 0.6s cubic-bezier(0.23, 1, 0.320, 1);
        }

        @keyframes entranceSlide {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">

    <div id="check-in-app" class="w-full max-w-6xl mx-auto">

        <!-- Resting/Initial Screen -->
        <div id="resting-screen" class="glass-card p-12 text-center entrance-animation">
            <div class="relative">
                <!-- Floating particles -->
                <div class="particle" style="width: 6px; height: 6px; top: 20%; left: 10%; animation-delay: 0s;"></div>
                <div class="particle" style="width: 4px; height: 4px; top: 60%; left: 80%; animation-delay: 2s;"></div>
                <div class="particle" style="width: 8px; height: 8px; top: 80%; left: 20%; animation-delay: 4s;"></div>
                
                <img src="../logo.png" alt="Gym Logo" class="mx-auto h-24 w-auto mb-8 floating-badge">
                <h1 class="text-6xl font-black gradient-text mb-4">Member Check-In</h1>
                <p class="text-gray-600 text-xl mb-12">Catch Jiu Jitsu Academy</p>
                
                <form id="check-in-form" class="max-w-md mx-auto">
                    <div class="relative">
                        <input id="member-id-input" type="tel" 
                               class="w-full p-6 text-center text-3xl font-bold tracking-widest bg-white/30 backdrop-blur-sm border-2 border-white/20 rounded-2xl focus:ring-4 focus:ring-blue-300 focus:border-blue-500 transition-all duration-300 placeholder-gray-500" 
                               placeholder="MEMBER ID" 
                               autocomplete="off">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-r from-blue-400 to-purple-500 opacity-0 -z-10 blur transition-opacity duration-300" id="input-glow"></div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Loading Screen -->
        <div id="loading-screen" class="glass-card p-24 text-center hidden">
            <div class="relative">
                <div class="loader mx-auto"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-16 h-16 border-4 border-purple-200 rounded-full pulse-ring"></div>
                </div>
            </div>
            <p class="mt-12 text-gray-700 font-semibold text-2xl">Searching for member...</p>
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
        const inputGlow = document.getElementById('input-glow');

        const soundSuccess = document.getElementById('sound-success');
        const soundError = document.getElementById('sound-error');

        let resetTimeout;
        let inactivityTimer;
        
        // Admin unlock system variables
        let isAdminMode = false;
        let adminUnlockTime = 0;
        let adminUnlockDuration = 300000; // 5 minutes in milliseconds
        let lastScannedCard = null;

        // Mouse auto-hide variables
        let mouseHideTimeout;
        let isMouseVisible = false;

        // Input focus effects
        memberIdInput.addEventListener('focus', () => {
            inputGlow.style.opacity = '0.3';
        });

        memberIdInput.addEventListener('blur', () => {
            inputGlow.style.opacity = '0';
        });

        // Mouse auto-hide functionality
        function showMouse() {
            if (!isMouseVisible) {
                document.body.classList.add('show-cursor');
                isMouseVisible = true;
            }
            
            // Clear existing timeout
            clearTimeout(mouseHideTimeout);
            
            // Set new timeout to hide mouse after 3 seconds of inactivity
            mouseHideTimeout = setTimeout(() => {
                document.body.classList.remove('show-cursor');
                isMouseVisible = false;
            }, 3000);
        }

        // Show mouse on any movement
        document.addEventListener('mousemove', showMouse);
        document.addEventListener('mousedown', showMouse);

        // Enhanced focus management
        function ensureInputFocus() {
            // Only focus if we're on the resting screen and not in admin mode
            if (!restingScreen.classList.contains('hidden') && !isAdminMode) {
                if (document.activeElement !== memberIdInput) {
                    memberIdInput.focus();
                }
            }
        }

        // Focus management on various events
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                setTimeout(ensureInputFocus, 100);
            }
        });

        window.addEventListener('focus', () => {
            setTimeout(ensureInputFocus, 100);
        });

        // Periodically ensure focus (every 2 seconds)
        setInterval(ensureInputFocus, 2000);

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
                    throw new Error(`Server returned a non-JSON response. Response: ${textError.substring(0, 200)}...`);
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
                
                // Play different sound based on membership status
                if (memberData.is_active) {
                    soundSuccess.play().catch(err => console.error("Success sound failed", err));
                } else {
                    soundError.play().catch(err => console.error("Expired sound failed", err));
                }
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

        // Initialize page - hide mouse and focus input
        document.addEventListener('DOMContentLoaded', () => {
            // Hide mouse initially
            document.body.classList.remove('show-cursor');
            isMouseVisible = false;
            
            // Ensure input is focused on load
            setTimeout(() => {
                memberIdInput.focus();
            }, 500);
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
                    e.target.closest(`#${id}`)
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
                    e.target.closest(`#${id}`)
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
                    inputGlow.style.opacity = '0.3';
                    setTimeout(() => {
                        inputGlow.style.opacity = '0';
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
            }, 5000); // 5 seconds
        }

        function resetInactivityTimer() {
            clearTimeout(inactivityTimer);
            startInactivityTimer();
        }

        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `fixed top-6 right-6 p-4 rounded-xl font-semibold text-white z-50 transform transition-all duration-300 translate-x-full`;
            
            if (type === 'warning') {
                notification.style.background = 'var(--warning-gradient)';
            } else if (type === 'success') {
                notification.style.background = 'var(--success-gradient)';
            } else {
                notification.style.background = 'var(--primary-gradient)';
            }
            
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        function renderError(message) {
            const html = `
                <div class="glass-card p-12 text-center bg-red-50/80 border-2 border-red-200/50 entrance-animation">
                    <div class="text-6xl mb-6">❌</div>
                    <h2 class="text-4xl font-bold text-red-800 mb-4">Error</h2>
                    <p class="text-red-600 text-xl mb-8" style="word-wrap: break-word;">${message}</p>
                    <button class="reset-button btn-primary bg-red-500 hover:bg-red-600">Try Again</button>
                </div>`;
            statusScreen.innerHTML = html;
            showScreen('status-screen');
            resetTimeout = setTimeout(resetApp, 10000);
            startInactivityTimer();
        }

        function renderSuccess(title, message) {
            const html = `
                <div class="glass-card p-12 text-center bg-green-50/80 border-2 border-green-200/50 entrance-animation">
                    <div class="text-6xl mb-6">✅</div>
                    <h2 class="text-4xl font-bold text-green-800 mb-4">${title}</h2>
                    <p class="text-green-600 text-xl mb-8">${message}</p>
                </div>`;
            statusScreen.innerHTML = html;
            showScreen('status-screen');
            resetTimeout = setTimeout(resetApp, 4000);
            startInactivityTimer();
        }

        function renderMemberStatus(data) {
            const language = data.default_language || 'en';
            const name = language === 'zh' && data.chinese_name ? data.chinese_name : data.first_name;
            const profilePic = data.profile_picture_url ? `../uploads/${data.profile_picture_url.replace('uploads/', '')}` : 'https://placehold.co/200x200/667eea/ffffff?text=' + encodeURIComponent(name.charAt(0));
            
            let statusBadge, statusMessage, statusClass;
            if (data.is_active && !data.already_checked_in) {
                statusBadge = `<span class="status-success px-6 py-3 rounded-full font-bold text-lg floating-badge">✨ Active</span>`;
                statusMessage = language === 'zh' ? `歡迎回來, ${name}!` : `Welcome back, ${name}!`;
                statusClass = 'status-success';
            } else if (data.already_checked_in) {
                if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                    statusBadge = `<span class="status-success px-6 py-3 rounded-full font-bold text-lg floating-badge">🤖 Auto Checked In</span>`;
                    statusMessage = language === 'zh' ? `自動簽到成功, ${name}!` : `Auto Checked In, ${name}!`;
                } else {
                    statusBadge = `<span class="status-warning px-6 py-3 rounded-full font-bold text-lg floating-badge">✅ Checked In</span>`;
                    statusMessage = language === 'zh' ? '今日已簽到' : 'Already Checked In Today';
                }
                statusClass = 'status-success';
            } else {
                statusBadge = `<span class="status-inactive px-6 py-3 rounded-full font-bold text-lg floating-badge">⚠️ Expired</span>`;
                statusMessage = language === 'zh' ? '會員資格已過期' : 'Membership Expired';
                statusClass = 'status-inactive';
            }

            const beltColors = {
                'White': '#f8fafc', 'Yellow': '#fbbf24', 'Orange': '#f97316', 'Green': '#10b981', 'Blue': '#3b82f6', 'Grey': '#9ca3af', 'Purple': '#8b5cf6', 'Brown': '#78350f', 'Black': '#18181b'
            };
            // Normalize belt color by removing ' Belt' suffix if present
            const normalizedBeltColor = data.belt_color ? data.belt_color.replace(' Belt', '') : '';
            const beltTextColor = normalizedBeltColor === 'White' ? '#18181b' : '#ffffff';
            const beltHtml = normalizedBeltColor ? 
                `<span class="belt-badge" style="background-color: ${beltColors[normalizedBeltColor] || '#6b7280'}; color: ${beltTextColor};">${normalizedBeltColor} Belt</span>` : '';

            // Determine if this is a checked-in state to use compact layout
            const isCheckedIn = data.already_checked_in;
            const profileSize = isCheckedIn ? 'w-32 h-32' : 'w-48 h-48';
            const heroHeight = isCheckedIn ? 'py-6' : 'py-12';
            const titleSize = isCheckedIn ? 'text-3xl' : 'text-5xl';
            const messageSize = isCheckedIn ? 'text-lg' : 'text-2xl';

            const html = `
                <div class="glass-card welcome-animation">
                    <!-- Hero Profile Section with Stats -->
                    <div class="profile-hero text-center text-white relative ${heroHeight}">
                        <img src="${profilePic}" alt="Profile Picture" class="profile-picture ${profileSize} mx-auto object-cover">
                        <div class="mt-4 relative z-10">
                            <h1 class="${titleSize} font-black mb-2">${name}</h1>
                            <p class="${messageSize} font-light mb-4">${statusMessage}</p>
                            <div class="flex justify-center items-center gap-4 mb-6">
                                ${statusBadge}
                                ${beltHtml}
                            </div>
                            
                            <!-- Stats on Hero Background -->
                            <div class="relative z-10">
                                ${isCheckedIn ? generateCompactStats(data) : generateFullStats(data)}
                            </div>
                        </div>
                    </div>

                    <!-- Class Check-in Section -->
                    <div class="${isCheckedIn ? 'p-4' : 'p-8'}">
                        <div id="class-check-in-section">
                            ${generateClassSection(data, language)}
                        </div>
                    </div>
                </div>`;
            
            statusScreen.innerHTML = html;
            showScreen('status-screen');
            resetTimeout = setTimeout(resetApp, 8000);
            startInactivityTimer();
        }

        function generateCompactStats(data) {
            const language = data.default_language || 'en';
            const isClassPass = data.membership_type === '10 Class Pass';
            
            const labels = {
                membership: language === 'zh' ? '會員類型' : 'Membership',
                expires: language === 'zh' ? '到期日' : 'Expires',
                thisMonth: language === 'zh' ? '本月課程' : 'This Month',
                thisYear: language === 'zh' ? '今年課程' : 'This Year',
                remaining: language === 'zh' ? '剩餘課程' : 'Remaining',
                credits: language === 'zh' ? '點數' : 'Credits'
            };

            return `
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <!-- Top Left: Membership -->
                    <div class="hero-stat-card text-center py-3">
                        <p class="text-xs font-semibold text-white/70 uppercase mb-1">${labels.membership}</p>
                        <p class="text-sm font-bold text-white">${data.membership_type || 'N/A'}</p>
                    </div>
                    <!-- Top Right: Expires -->
                    <div class="hero-stat-card text-center py-3">
                        <p class="text-xs font-semibold text-white/70 uppercase mb-1">${labels.expires}</p>
                        <p class="text-sm font-bold text-white">${data.end_date || 'N/A'}</p>
                    </div>
                    <!-- Bottom Left: This Month -->
                    <div class="hero-stat-card text-center py-3">
                        <p class="text-xs font-semibold text-white/70 uppercase mb-1">${labels.thisMonth}</p>
                        <p class="text-lg font-black text-cyan-300">${data.month_classes}</p>
                    </div>
                    <!-- Bottom Right: This Year OR Remaining (for class pass) -->
                    <div class="hero-stat-card text-center py-3">
                        <p class="text-xs font-semibold text-white/70 uppercase mb-1">${isClassPass ? labels.remaining : labels.thisYear}</p>
                        <p class="text-lg font-black text-cyan-300">${isClassPass ? (data.class_credits || 0) : data.year_classes}</p>
                    </div>
                </div>`;
        }

        function generateFullStats(data) {
            const language = data.default_language || 'en';
            const isClassPass = data.membership_type === '10 Class Pass';
            
            const labels = {
                membership: language === 'zh' ? '會員類型' : 'Membership',
                expires: language === 'zh' ? '到期日' : 'Expires',
                thisMonth: language === 'zh' ? '本月課程' : 'Classes This Month',
                thisYear: language === 'zh' ? '今年課程' : 'Classes This Year',
                remaining: language === 'zh' ? '剩餘課程' : 'Classes Remaining',
                credits: language === 'zh' ? '點數' : 'Credits'
            };

            let topRowHtml = '';
            if (isClassPass) {
                // For class pass members: Membership, Expires, Credits
                topRowHtml = `
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="hero-stat-card text-center">
                            <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.membership}</h3>
                            <p class="text-xl font-black text-white">${data.membership_type || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center">
                            <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.expires}</h3>
                            <p class="text-xl font-black text-white">${data.end_date || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center">
                            <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.credits}</h3>
                            <p class="text-xl font-black text-white">${data.class_credits === null ? 'Unlimited' : data.class_credits}</p>
                        </div>
                    </div>`;
            } else {
                // For regular members: Membership, Expires (no credits)
                topRowHtml = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div class="hero-stat-card text-center">
                            <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.membership}</h3>
                            <p class="text-xl font-black text-white">${data.membership_type || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center">
                            <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.expires}</h3>
                            <p class="text-xl font-black text-white">${data.end_date || 'N/A'}</p>
                        </div>
                    </div>`;
            }

            return `
                ${topRowHtml}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="hero-stat-card text-center">
                        <h3 class="text-sm font-semibold text-white/70 mb-2">${labels.thisMonth}</h3>
                        <p class="text-3xl font-black text-cyan-300">${data.month_classes}</p>
                    </div>
                    <div class="hero-stat-card text-center">
                        <h3 class="text-sm font-semibold text-white/70 mb-2">${isClassPass ? labels.remaining : labels.thisYear}</h3>
                        <p class="text-3xl font-black text-cyan-300">${isClassPass ? (data.class_credits || 0) : data.year_classes}</p>
                    </div>
                </div>`;
        }

        function generateClassSection(data, language) {
            if (data.already_checked_in) {
                let attendedList = '';
                
                // Show auto-checked in classes with special styling
                if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                    const autoCheckedList = data.auto_checked_in.map(cls => {
                        const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                        const classTime = cls.start_time.substring(0, 5);
                        return `<div class="class-item bg-gradient-to-r from-blue-50 to-cyan-50 border-blue-200 py-3">
                                    <div class="flex items-center gap-4">
                                        <div class="text-lg font-black text-blue-600 bg-blue-100 rounded-lg px-3 py-1">${classTime}</div>
                                        <div class="flex-grow">
                                            <h4 class="text-lg font-bold text-blue-800">${className}</h4>
                                            <p class="text-sm text-blue-600">🤖 Auto Checked In</p>
                                        </div>
                                        <div class="text-2xl">✨</div>
                                    </div>
                                </div>`;
                    }).join('');
                    attendedList += autoCheckedList;
                }
                
                // Show manually checked in classes
                if (data.attended_classes_today && data.attended_classes_today.length > 0) {
                    const manualCheckedList = data.attended_classes_today.map(cls => {
                        const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                        const classTime = cls.start_time.substring(0, 5);
                        return `<div class="class-item bg-gradient-to-r from-green-50 to-emerald-50 border-green-200 py-3">
                                    <div class="flex items-center gap-4">
                                        <div class="text-lg font-black text-green-600 bg-green-100 rounded-lg px-3 py-1">${classTime}</div>
                                        <div class="flex-grow">
                                            <h4 class="text-lg font-bold text-green-800">${className}</h4>
                                            <p class="text-sm text-green-600">✅ Attended</p>
                                        </div>
                                        <div class="text-2xl">🎯</div>
                                    </div>
                                </div>`;
                    }).join('');
                    attendedList += manualCheckedList;
                }
                
                const title = data.auto_checked_in && data.auto_checked_in.length > 0 ? 
                    'Today\'s Classes (Auto Checked In)' : 'Attended Classes Today';
                return `<h3 class="text-2xl font-black gradient-text text-center mb-4">${title}</h3>
                        <div class="space-y-2">${attendedList}</div>
                        <button class="reset-button btn-primary w-full mt-4 py-3 text-lg">Complete ✨</button>`;
            }
            
            if (!data.is_active) {
                return `<div class="text-center py-12">
                            <div class="text-6xl mb-6">💳</div>
                            <h3 class="text-2xl font-bold text-gray-700 mb-4">Membership Renewal Required</h3>
                            <p class="text-gray-600 text-lg mb-8">Please renew your membership to access classes</p>
                            <button class="reset-button btn-primary">Done</button>
                        </div>`;
            }
            
            if (data.classes_booked.length === 0) {
                return `<div class="text-center py-12">
                            <div class="text-6xl mb-6">📅</div>
                            <h3 class="text-2xl font-bold text-gray-700 mb-4">No Classes Booked</h3>
                            <p class="text-gray-600 text-lg mb-8">Book your classes to get started!</p>
                            <button class="reset-button btn-primary">Done</button>
                        </div>`;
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
                return `<div class="text-center py-12">
                            <div class="text-6xl mb-6">⏰</div>
                            <h3 class="text-2xl font-bold text-gray-700 mb-4">Ready for Auto Check-in</h3>
                            <p class="text-gray-600 text-lg mb-8">Auto-check-in will occur 15 minutes before class starts</p>
                            <button class="reset-button btn-primary">Done</button>
                        </div>`;
            }

            const upcomingList = upcomingClasses.map(cls => {
                const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                const classTime = cls.start_time.substring(0, 5);
                const diffMinutes = Math.floor((new Date().setHours(parseInt(cls.start_time.split(':')[0]), parseInt(cls.start_time.split(':')[1]), 0) - new Date()) / (1000 * 60));
                const autoCheckInText = language === 'zh' ? `${diffMinutes} 分鐘後自動簽到` : `Auto check-in in ${diffMinutes} min`;
                
                return `<div class="class-item">
                            <div class="flex items-center gap-6">
                                <div class="text-2xl font-black text-purple-600 bg-purple-100 rounded-xl px-4 py-2">${classTime}</div>
                                <div class="flex-grow">
                                    <h4 class="text-xl font-bold text-gray-800">${className}</h4>
                                    <p class="text-gray-600">${cls.duration} mins • ${autoCheckInText}</p>
                                </div>
                                <div class="text-2xl text-gray-400">⚡</div>
                            </div>
                        </div>`;
            }).join('');

            const upcomingTitle = language === 'zh' ? '即將開始的課程' : 'Upcoming Classes';
            
            return `<div class="text-center mb-8">
                        <h3 class="text-3xl font-black gradient-text mb-4">${upcomingTitle}</h3>
                    </div>
                    <div class="space-y-4">${upcomingList}</div>`;
        }
    });
    </script>
</body>
</html>
