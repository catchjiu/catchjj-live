<?php
/*
 * The Ultimate Gym Check-In System - Premium Edition
 * Version: 5.0 (Logo-Inspired Premium Design)
 * Description: A stunning check-in system designed to complement the academy logo
 */

// --- GLOBAL ERROR HANDLER ---
function handle_exception($e) {
    $error_msg = "Check-In System Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine();
    error_log($error_msg);
    
    // Also log to a specific file for easier debugging
    $log_file = __DIR__ . '/checkin_errors.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $error_msg\n", FILE_APPEND | LOCK_EX);
    
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug_info' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'timestamp' => $timestamp
        ]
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
        // Manual check-in disabled - system uses automatic check-in only
        echo json_encode(['success' => false, 'message' => 'Manual check-in disabled. System uses automatic check-in only.']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
    }
    exit;
}

// --- CORE FUNCTIONS ---
function get_member_details($member_id) {
    header('Content-Type: application/json');
    
    // Enhanced logging for debugging
    $log_file = __DIR__ . '/checkin_debug.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] get_member_details called with ID: $member_id\n", FILE_APPEND | LOCK_EX);

    if (empty($member_id) || !is_numeric($member_id)) {
        $error_msg = 'Invalid Member ID format: ' . $member_id;
        file_put_contents($log_file, "[$timestamp] ERROR: $error_msg\n", FILE_APPEND | LOCK_EX);
        echo json_encode(['success' => false, 'message' => $error_msg]);
        return;
    }
    
    $db_config_path = __DIR__ . '/../db_config.php';
    file_put_contents($log_file, "[$timestamp] Looking for db_config at: $db_config_path\n", FILE_APPEND | LOCK_EX);
    
    if (!file_exists($db_config_path)) {
        $real_path = realpath(__DIR__ . '/..');
        $error_msg = "Configuration Error: db_config.php not found. Looked at: $db_config_path (Real path: $real_path)";
        file_put_contents($log_file, "[$timestamp] ERROR: $error_msg\n", FILE_APPEND | LOCK_EX);
        throw new Exception($error_msg);
    }
    
    file_put_contents($log_file, "[$timestamp] db_config.php found, attempting to include\n", FILE_APPEND | LOCK_EX);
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
                
                // ===== AUTOMATIC CHECK-IN ONLY =====
                // System automatically checks in members when they scan QR codes
                // Time window: 15 minutes before to 15 minutes after class start
                $minutes_until_start = $class_row['minutes_until_start'];
                
                // Enhanced logging for debugging
                error_log("Auto Check-in Debug: User {$user_db_id}, Class {$class_row['id']} ({$class_row['name']}), Minutes until start: {$minutes_until_start}");
                
                if ($minutes_until_start >= -15 && $minutes_until_start <= 15) {
                    // Auto-check-in for this class - UPDATE ATTENDED COLUMN
                    $auto_checkin_sql = "UPDATE bookings SET attended = 1, status = 'attended' WHERE id = ? AND user_id = ? AND booking_date = CURDATE()";
                    $stmt_auto = mysqli_prepare($link, $auto_checkin_sql);
                    mysqli_stmt_bind_param($stmt_auto, "ii", $class_row['id'], $user_db_id);
                    
                    if (mysqli_stmt_execute($stmt_auto)) {
                        $affected_rows = mysqli_stmt_affected_rows($stmt_auto);
                        if ($affected_rows > 0) {
                            $member_data['auto_checked_in'][] = $class_row;
                            // Enhanced logging
                            error_log("✅ Auto-check-in SUCCESS: User {$user_db_id} checked in for class {$class_row['id']} ({$class_row['name']}) - {$affected_rows} rows updated");
                        } else {
                            error_log("⚠️ Auto-check-in NO ROWS: User {$user_db_id} for class {$class_row['id']} - booking may already be attended or not found");
                        }
                    } else {
                        error_log("❌ Auto-check-in ERROR: User {$user_db_id} for class {$class_row['id']} - " . mysqli_error($link));
                    }
                    mysqli_stmt_close($stmt_auto);
                } else {
                    error_log("⏰ Auto-check-in SKIPPED: User {$user_db_id}, Class {$class_row['id']} - outside time window ({$minutes_until_start} minutes)");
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
    <title>Catch Jiu Jitsu Academy - Member Check-In</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --logo-teal: #14b8a6;
            --logo-cyan: #06b6d4;
            --logo-purple: #8b5cf6;
            --logo-pink: #ec4899;
            --primary-gradient: linear-gradient(135deg, var(--logo-teal) 0%, var(--logo-cyan) 25%, var(--logo-purple) 75%, var(--logo-pink) 100%);
            --success-gradient: linear-gradient(135deg, #10b981 0%, #06b6d4 100%);
            --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
            --dark-gradient: linear-gradient(135deg, #1f2937 0%, #374151 100%);
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 25%, #334155 50%, #475569 75%, #64748b 100%);
            min-height: 100vh;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            -webkit-touch-callout: none;
            touch-action: manipulation;
            cursor: none;
            overflow: hidden;
        }

        body.show-cursor {
            cursor: default;
        }

        .logo-glow {
            filter: drop-shadow(0 0 20px rgba(20, 184, 166, 0.5)) drop-shadow(0 0 40px rgba(139, 92, 246, 0.3));
            animation: logoFloat 4s ease-in-out infinite;
        }

        @keyframes logoFloat {
            0%, 100% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(-10px) scale(1.02); }
        }

        .main-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(30px);
            -webkit-backdrop-filter: blur(30px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 3rem;
            box-shadow: 
                0 0 80px rgba(20, 184, 166, 0.1),
                0 0 120px rgba(139, 92, 246, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .main-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--primary-gradient);
            opacity: 0.03;
            z-index: -1;
        }

        .title-gradient {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: titlePulse 3s ease-in-out infinite;
        }

        @keyframes titlePulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        .input-container {
            position: relative;
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            border: 2px solid transparent;
            border-radius: 2rem;
            padding: 0.5rem;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.320, 1);
            background-clip: padding-box;
        }

        .input-container::before {
            content: '';
            position: absolute;
            inset: 0;
            padding: 2px;
            background: var(--primary-gradient);
            border-radius: inherit;
            mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            mask-composite: xor;
            -webkit-mask-composite: xor;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .input-container.focused::before {
            opacity: 1;
        }

        .member-input {
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: 1.5rem;
            padding: 2rem;
            text-align: center;
            font-size: 2.5rem;
            font-weight: 800;
            letter-spacing: 0.3em;
            color: #1f2937;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .member-input:focus {
            outline: none;
            box-shadow: 
                inset 0 2px 10px rgba(0, 0, 0, 0.1),
                0 0 0 4px rgba(20, 184, 166, 0.2);
        }

        .member-input::placeholder {
            color: #9ca3af;
            font-weight: 600;
        }

        .academy-text {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            font-size: 1.5rem;
            text-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
            animation: textGlow 4s ease-in-out infinite;
        }

        @keyframes textGlow {
            0%, 100% { text-shadow: 0 2px 20px rgba(0, 0, 0, 0.3); }
            50% { text-shadow: 0 2px 30px rgba(20, 184, 166, 0.2), 0 2px 20px rgba(0, 0, 0, 0.3); }
        }

        .floating-elements {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .floating-circle {
            position: absolute;
            border-radius: 50%;
            background: var(--primary-gradient);
            opacity: 0.1;
            animation: floatCircle 8s ease-in-out infinite;
        }

        .floating-circle:nth-child(1) {
            width: 120px;
            height: 120px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }

        .floating-circle:nth-child(2) {
            width: 80px;
            height: 80px;
            top: 20%;
            right: 15%;
            animation-delay: 2s;
        }

        .floating-circle:nth-child(3) {
            width: 150px;
            height: 150px;
            bottom: 15%;
            left: 20%;
            animation-delay: 4s;
        }

        .floating-circle:nth-child(4) {
            width: 100px;
            height: 100px;
            bottom: 10%;
            right: 10%;
            animation-delay: 6s;
        }

        @keyframes floatCircle {
            0%, 100% { 
                transform: translateY(0px) rotate(0deg);
                opacity: 0.1;
            }
            33% { 
                transform: translateY(-20px) rotate(120deg);
                opacity: 0.2;
            }
            66% { 
                transform: translateY(10px) rotate(240deg);
                opacity: 0.05;
            }
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 2rem;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            transition: all 0.4s cubic-bezier(0.23, 1, 0.320, 1);
        }

        .glass-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.15),
                0 0 40px rgba(20, 184, 166, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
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
            background: repeating-conic-gradient(from 0deg at 50% 50%, transparent 0deg, rgba(255,255,255,0.05) 30deg, transparent 60deg);
            animation: rotate 25s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .profile-picture {
            border-radius: 50%;
            border: 8px solid rgba(255, 255, 255, 0.3);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.2), 
                inset 0 0 0 8px rgba(255, 255, 255, 0.1),
                0 0 60px rgba(20, 184, 166, 0.3);
            transition: all 0.4s ease;
            position: relative;
            z-index: 10;
        }

        .profile-picture:hover {
            transform: scale(1.05);
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.3), 
                inset 0 0 0 8px rgba(255, 255, 255, 0.2),
                0 0 80px rgba(20, 184, 166, 0.4);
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

        .class-item:hover::before {
            opacity: 0.1;
        }

        .class-item:hover {
            transform: translateX(10px);
            border-color: #14b8a6;
            box-shadow: 0 10px 25px rgba(20, 184, 166, 0.3);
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
            box-shadow: 0 15px 35px rgba(20, 184, 166, 0.4);
        }

        .loader {
            width: 80px;
            height: 80px;
            border: 8px solid rgba(255, 255, 255, 0.3);
            border-top: 8px solid #14b8a6;
            border-radius: 50%;
            animation: spin 1.5s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .main-container {
                margin: 1rem;
                border-radius: 2rem;
            }
            
            .member-input {
                font-size: 2rem;
                padding: 1.5rem;
            }
            
            .title-gradient {
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-elements">
        <div class="floating-circle"></div>
        <div class="floating-circle"></div>
        <div class="floating-circle"></div>
        <div class="floating-circle"></div>
    </div>

    <div id="check-in-app" class="min-h-screen flex items-center justify-center p-6">

        <!-- Language toggle (top-right, subtle) -->
        <div style="position:fixed;top:16px;right:16px;z-index:9999;">
            <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn" style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);color:rgba(255,255,255,0.7);padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;backdrop-filter:blur(4px);">中文</button>
        </div>

        <!-- Premium Entry Screen -->
        <div id="resting-screen" class="main-container p-16 text-center max-w-4xl w-full entrance-animation">
            <div class="mb-12">
                <img src="../logo.png" alt="Catch Jiu Jitsu Academy" class="mx-auto h-32 w-auto mb-8 logo-glow">
                <h1 class="text-7xl font-black title-gradient mb-6" data-en="Member Check-In" data-zh="会员签到">Member Check-In</h1>
                <p class="academy-text mb-16">CATCH JIU JITSU ACADEMY</p>
            </div>
            
            <form id="check-in-form" class="max-w-2xl mx-auto">
                <div class="input-container" id="input-container">
                    <input id="member-id-input" 
                           type="tel" 
                           class="member-input" 
                           placeholder="MEMBER ID" 
                           autocomplete="off"
                           maxlength="10">
                </div>
            </form>
        </div>

        <!-- Loading Screen -->
        <div id="loading-screen" class="main-container p-24 text-center hidden">
            <div class="relative">
                <div class="loader mx-auto"></div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-20 h-20 border-4 border-teal-200 rounded-full pulse-ring"></div>
                </div>
            </div>
            <p class="mt-12 text-white font-semibold text-2xl" data-en="Searching for member..." data-zh="正在搜索会员...">Searching for member...</p>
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
        const inputContainer = document.getElementById('input-container');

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
        
        // Navigation control
        let preventNavigation = false;

        // Input focus effects
        memberIdInput.addEventListener('focus', () => {
            inputContainer.classList.add('focused');
        });

        memberIdInput.addEventListener('blur', () => {
            inputContainer.classList.remove('focused');
        });

        // Mouse auto-hide functionality
        function showMouse() {
            if (!isMouseVisible) {
                document.body.classList.add('show-cursor');
                isMouseVisible = true;
            }
            
            clearTimeout(mouseHideTimeout);
            
            mouseHideTimeout = setTimeout(() => {
                document.body.classList.remove('show-cursor');
                isMouseVisible = false;
            }, 3000);
        }

        document.addEventListener('mousemove', showMouse);
        document.addEventListener('mousedown', showMouse);

        // Enhanced focus management for 24/7 kiosk operation
        let focusCheckInterval;
        let lastFocusTime = Date.now();
        let focusLostCount = 0;
        let pageStartTime = Date.now();

        function ensureInputFocus() {
            const now = Date.now();
            const isRestingScreenVisible = !restingScreen.classList.contains('hidden');
            const isInputFocused = document.activeElement === memberIdInput;
            
            // Only manage focus when on resting screen and not in admin mode
            if (isRestingScreenVisible && !isAdminMode) {
                if (!isInputFocused) {
                    focusLostCount++;
                    console.log('🚨 Input focus lost! Count:', focusLostCount, 'Last focus:', Math.round((now - lastFocusTime) / 1000), 'seconds ago');
                    
                    // Force focus back with multiple methods
                    memberIdInput.focus();
                    memberIdInput.click();
                    memberIdInput.select();
                    
                    // Clear any existing value that might be stuck
                    if (memberIdInput.value && memberIdInput.value.length > 10) {
                        console.log('🧹 Clearing potentially stuck value:', memberIdInput.value);
                        memberIdInput.value = '';
                    }
                    
                    // If focus keeps getting lost, something is seriously wrong
                    if (focusLostCount > 15) {
                        console.error('🔥 Critical: Input losing focus repeatedly - potential page refresh needed');
                        
                        // Auto-refresh if focus issues persist (but not too frequently)
                        const uptime = now - pageStartTime;
                        if (focusLostCount > 25 && uptime > 300000) { // 5 minutes minimum uptime
                            console.log('🔄 Auto-refreshing page due to persistent focus issues');
                            window.location.reload();
                        }
                    }
                } else {
                    lastFocusTime = now;
                    if (focusLostCount > 0) {
                        console.log('✅ Input focus restored after', focusLostCount, 'attempts');
                        focusLostCount = Math.max(0, focusLostCount - 2); // Gradually reduce count when working
                    }
                }
            }
        }

        // Aggressive focus management - check every 3 seconds
        memberIdInput.focus();
        focusCheckInterval = setInterval(ensureInputFocus, 3000);

        // Additional focus triggers for various scenarios
        document.addEventListener('click', (e) => {
            if (e.target !== memberIdInput && !isAdminMode && !restingScreen.classList.contains('hidden')) {
                setTimeout(() => {
                    memberIdInput.focus();
                    console.log('🎯 Refocused after click on:', e.target.tagName);
                }, 100);
            }
        });

        document.addEventListener('focusin', (e) => {
            if (e.target !== memberIdInput && !isAdminMode && !restingScreen.classList.contains('hidden')) {
                console.log('🎯 Focus stolen by:', e.target.tagName, e.target.className || e.target.id);
                setTimeout(() => memberIdInput.focus(), 100);
            }
        });

        // Handle visibility changes (screen sleep, browser minimize, etc.)
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                console.log('👁️ Page became visible - ensuring focus and clearing potential issues');
                setTimeout(() => {
                    memberIdInput.focus();
                    memberIdInput.click();
                    memberIdInput.value = ''; // Clear any stuck values
                    focusLostCount = 0; // Reset focus issues
                }, 500);
            }
        });

        // Handle window focus events
        window.addEventListener('focus', () => {
            console.log('🪟 Window focused - ensuring input focus');
            setTimeout(() => {
                memberIdInput.focus();
                memberIdInput.select();
            }, 200);
        });

        // Periodic health check and cleanup (every 10 minutes)
        setInterval(() => {
            const uptime = Math.round((Date.now() - pageStartTime) / 60000);
            console.log('💓 Health check - Uptime:', uptime, 'minutes, Focus issues:', focusLostCount);
            
            // Clear any stuck values
            if (memberIdInput.value && memberIdInput.value.length > 15) {
                console.log('🧹 Clearing potentially stuck long value during health check');
                memberIdInput.value = '';
            }
            
            // Ensure focus
            if (!isAdminMode && !restingScreen.classList.contains('hidden')) {
                memberIdInput.focus();
            }
            
            // Memory cleanup
            if (window.gc && uptime % 60 === 0) { // Every hour if available
                console.log('🗑️ Running garbage collection');
                window.gc();
            }
        }, 600000); // 10 minutes

        // Automatic page refresh for long-term stability (every 8 hours)
        setTimeout(() => {
            console.log('🔄 Scheduled 8-hour refresh for long-term stability');
            window.location.reload();
        }, 8 * 60 * 60 * 1000); // 8 hours

        // Initialize page
        document.addEventListener('DOMContentLoaded', () => {
            document.body.classList.remove('show-cursor');
            isMouseVisible = false;
            
            // Test network connectivity on load
            testConnectivity();
            
            setTimeout(() => {
                memberIdInput.focus();
            }, 500);
        });

        // Network connectivity test
        async function testConnectivity() {
            console.log('🌐 Testing connectivity...');
            console.log('Current URL:', window.location.href);
            console.log('Navigator online:', navigator.onLine);
            console.log('User Agent:', navigator.userAgent);
            
            try {
                // Test if we can reach our own server
                const testResponse = await fetch(window.location.pathname + '?test=1', {
                    method: 'GET',
                    cache: 'no-cache'
                });
                
                console.log('🔗 Server connectivity test:', {
                    status: testResponse.status,
                    statusText: testResponse.statusText,
                    url: testResponse.url
                });
                
                if (!testResponse.ok) {
                    showDebugError(`Server not reachable: ${testResponse.status} ${testResponse.statusText}`);
                }
            } catch (error) {
                console.error('❌ Connectivity test failed:', error);
                showDebugError(`Network Error: ${error.message}`);
            }
        }

        // Auto-search after 3 digits - Enhanced for QR/Barcode scanners
        let lastInputTime = 0;
        let scannerBuffer = '';
        let scannerTimeout;

        // Handle both manual typing and scanner input
        memberIdInput.addEventListener('input', (e) => {
            const memberId = e.target.value.trim();
            console.log('📝 Input event:', memberId, 'Length:', memberId.length);
            
            if (window.autoSearchTimeout) {
                clearTimeout(window.autoSearchTimeout);
            }
            
            if (memberId.length >= 3) {
                window.autoSearchTimeout = setTimeout(async () => {
                    console.log('🔍 Auto-search triggered for:', memberId);
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    await handleMemberScan(memberId);
                }, 500);
            }
        });

        // Enhanced scanner detection - many scanners send data very quickly
        memberIdInput.addEventListener('keydown', (e) => {
            const currentTime = Date.now();
            const timeDiff = currentTime - lastInputTime;
            
            console.log('⌨️ Keydown:', e.key, 'Time diff:', timeDiff);
            
            // If characters are coming very fast (< 50ms apart), it's likely a scanner
            if (timeDiff < 50 && e.key !== 'Enter') {
                scannerBuffer += e.key;
                console.log('📱 Scanner buffer:', scannerBuffer);
            }
            
            // Handle Enter key (common scanner ending)
            if (e.key === 'Enter') {
                e.preventDefault();
                const finalValue = memberIdInput.value.trim() || scannerBuffer;
                console.log('🎯 Enter pressed - Final value:', finalValue);
                
                if (finalValue && finalValue.length >= 3) {
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    handleMemberScan(finalValue);
                }
                scannerBuffer = '';
                return false;
            }
            
            lastInputTime = currentTime;
            
            // Clear scanner buffer after delay
            clearTimeout(scannerTimeout);
            scannerTimeout = setTimeout(() => {
                scannerBuffer = '';
            }, 100);
        });

        // Additional event listeners for different scanner types
        memberIdInput.addEventListener('paste', (e) => {
            console.log('📋 Paste event detected');
            setTimeout(() => {
                const memberId = memberIdInput.value.trim();
                if (memberId && memberId.length >= 3) {
                    console.log('🔍 Paste search triggered for:', memberId);
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    handleMemberScan(memberId);
                }
            }, 100);
        });

        // Some scanners trigger change event
        memberIdInput.addEventListener('change', (e) => {
            console.log('🔄 Change event detected');
            const memberId = e.target.value.trim();
            if (memberId && memberId.length >= 3) {
                console.log('🔍 Change search triggered for:', memberId);
                setTimeout(() => {
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    handleMemberScan(memberId);
                }, 200);
            }
        });

        // Monitor for rapid value changes (scanner characteristic)
        let lastValue = '';
        setInterval(() => {
            const currentValue = memberIdInput.value.trim();
            if (currentValue !== lastValue && currentValue.length >= 3) {
                const timeSinceLastInput = Date.now() - lastInputTime;
                // If value changed but no recent keystrokes, might be scanner
                if (timeSinceLastInput > 1000) {
                    console.log('🔍 Value change detected:', currentValue);
                    clearTimeout(resetTimeout);
                    clearTimeout(inactivityTimer);
                    showScreen('loading-screen');
                    handleMemberScan(currentValue);
                }
            }
            lastValue = currentValue;
        }, 500);

        // --- API Communication ---
        async function apiCall(action, data) {
            try {
                console.log('🚀 API Call Starting:', { action, data, url: window.location.pathname });
                
                const response = await fetch(window.location.pathname, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action, ...data })
                });
                
                console.log('📡 Response received:', { 
                    status: response.status, 
                    statusText: response.statusText,
                    headers: Object.fromEntries(response.headers.entries())
                });
                
                const contentType = response.headers.get("content-type");
                if (!contentType || !contentType.includes("application/json")) {
                    const textError = await response.text();
                    console.error('❌ Non-JSON response:', textError);
                    throw new Error(`Server returned a non-JSON response. Response: ${textError.substring(0, 200)}...`);
                }

                if (!response.ok) {
                    const errorResult = await response.json().catch(() => ({ message: 'An unknown server error occurred.' }));
                    console.error('❌ HTTP Error:', errorResult);
                    throw new Error(errorResult.message);
                }
                
                const result = await response.json();
                console.log('✅ API Success:', result);
                return result;
            } catch (error) {
                console.error('💥 API Call Failed:', {
                    message: error.message,
                    stack: error.stack,
                    action: action,
                    data: data,
                    url: window.location.href
                });
                
                // Show a visual error on screen for debugging
                showDebugError(`API Error: ${error.message}`);
                
                return { success: false, message: error.message };
            }
        }

        async function handleMemberScan(memberId) {
            preventNavigation = true; // Start preventing navigation during member lookup
            
            const result = await apiCall('get_member_details', { member_id: memberId });
            
            if (result.success) {
                const memberData = result.data;
                
                console.log('Member data received:', memberData);
                console.log('User role:', memberData.role);
                
                if (memberData.role && memberData.role.toLowerCase() === 'admin') {
                    console.log('Admin card detected! Unlocking system...');
                    preventNavigation = false; // Allow navigation in admin mode
                    unlockAdminMode(memberData.first_name);
                    return;
                }
                
                if (isAdminMode) {
                    console.log('Locking admin mode for member card');
                    lockAdminMode();
                }
                
                renderMemberStatus(memberData);
                
                if (memberData.auto_checked_in && memberData.auto_checked_in.length > 0) {
                    const autoCheckInMessage = `Auto-checked in for ${memberData.auto_checked_in.length} class(es)!`;
                    console.log(autoCheckInMessage);
                }
                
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
            preventNavigation = false; // Allow navigation in admin mode
            
            showAdminUnlockMessage(adminName);
            
            setTimeout(() => {
                if (isAdminMode) {
                    lockAdminMode();
                }
            }, adminUnlockDuration);
            
            soundSuccess.play().catch(err => console.error("Admin unlock sound failed", err));
        }

        function lockAdminMode() {
            isAdminMode = false;
            adminUnlockTime = 0;
            hideAdminUnlockMessage();
            resetApp();
        }

        function showAdminUnlockMessage(adminName) {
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

        function updateAdminStatusIndicator() {
            let statusIndicator = document.getElementById('admin-status-indicator');
            
            if (isAdminMode) {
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
                if (statusIndicator) {
                    statusIndicator.remove();
                }
            }
        }

        setInterval(updateAdminStatusIndicator, 1000);

        app.addEventListener('click', async (e) => {
            const resetButton = e.target.closest('.reset-button');
            
            if (resetButton) {
                resetApp();
            }
        });

        // Add inactivity timer for any user interaction
        app.addEventListener('mousedown', (e) => {
            if (!e.target.closest('#check-in-form') && !e.target.closest('#member-id-input')) {
                resetInactivityTimer();
            }
        });
        app.addEventListener('keydown', (e) => {
            if (e.target.id !== 'member-id-input') {
                resetInactivityTimer();
            }
        });
        app.addEventListener('touchstart', (e) => {
            if (!e.target.closest('#check-in-form') && !e.target.closest('#member-id-input')) {
                resetInactivityTimer();
            }
        });

        // Force fullscreen and security
        function forceFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {
                    console.log('Fullscreen request failed');
                });
            }
        }
        
        document.addEventListener('DOMContentLoaded', forceFullscreen);
        
        setInterval(() => {
            if (!isAdminMode && !document.fullscreenElement) {
                forceFullscreen();
            }
        }, 1000);

        document.addEventListener('keydown', e => {
            if (!isAdminMode) {
                if (['F5', 'F11', 'F12', 'Escape'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
                
                if (e.ctrlKey && ['r', 'w', 'n', 't', 'l'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
                
                if (e.altKey && ['F4', 'Tab', 'F'].includes(e.key)) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        document.addEventListener('contextmenu', e => {
            if (!isAdminMode) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });

        window.addEventListener('beforeunload', e => {
            // Only prevent navigation if explicitly needed and not in admin mode
            if (!isAdminMode && preventNavigation) {
                e.preventDefault();
                e.returnValue = 'Member check-in in progress. Are you sure you want to leave?';
                return e.returnValue;
            }
        });

        document.addEventListener('fullscreenchange', () => {
            if (!isAdminMode && !document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            }
        });

        document.addEventListener('mousedown', (e) => {
            if (!isAdminMode) {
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

        document.addEventListener('touchstart', (e) => {
            if (!isAdminMode) {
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
            
            if (screenName === 'resting-screen') {
                setTimeout(() => {
                    memberIdInput.focus();
                    inputContainer.classList.add('focused');
                    setTimeout(() => {
                        inputContainer.classList.remove('focused');
                    }, 1000);
                }, 200);
            }
        }

        function resetApp() {
            clearTimeout(resetTimeout);
            clearTimeout(inactivityTimer);
            memberIdInput.value = '';
            preventNavigation = false; // Allow navigation when back to entry screen
            showScreen('resting-screen');
            
            setTimeout(() => {
                memberIdInput.focus();
            }, 100);
        }

        function startInactivityTimer() {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                resetApp();
            }, 5000);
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

        function showDebugError(message) {
            // Create a persistent debug error display
            let debugDiv = document.getElementById('debug-error');
            if (!debugDiv) {
                debugDiv = document.createElement('div');
                debugDiv.id = 'debug-error';
                debugDiv.className = 'fixed bottom-4 left-4 right-4 bg-red-600 text-white p-4 rounded-lg z-50 font-mono text-sm';
                document.body.appendChild(debugDiv);
            }
            
            const timestamp = new Date().toLocaleTimeString();
            debugDiv.innerHTML = `
                <div class="font-bold">Debug Error [${timestamp}]</div>
                <div class="mt-2">${message}</div>
                <div class="mt-2 text-xs">
                    URL: ${window.location.href}<br>
                    User Agent: ${navigator.userAgent}<br>
                    Online: ${navigator.onLine}
                </div>
                <button onclick="this.parentElement.remove()" class="absolute top-2 right-2 text-white hover:text-red-200">✕</button>
            `;
            
            // Auto-remove after 10 seconds
            setTimeout(() => {
                if (debugDiv.parentElement) {
                    debugDiv.remove();
                }
            }, 10000);
        }

        function renderError(message) {
            const html = `
                <div class="glass-card p-12 text-center bg-red-50/80 border-2 border-red-200/50 entrance-animation max-w-2xl mx-auto">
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
                <div class="glass-card p-12 text-center bg-green-50/80 border-2 border-green-200/50 entrance-animation max-w-2xl mx-auto">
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
             const profilePic = data.profile_picture_url ? `../uploads/${data.profile_picture_url.replace('uploads/', '')}` : 'https://placehold.co/200x200/14b8a6/ffffff?text=' + encodeURIComponent(name.charAt(0));
             
             let statusBadge, statusMessage, statusClass;
             if (data.is_active && !data.already_checked_in) {
                 statusBadge = `<span class="status-success px-8 py-4 rounded-full font-bold text-xl floating-badge">✨ Active</span>`;
                 statusMessage = language === 'zh' ? `歡迎回來, ${name}!` : `Welcome back, ${name}!`;
                 statusClass = 'status-success';
             } else if (data.already_checked_in) {
                 if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                     statusBadge = `<span class="status-success px-8 py-4 rounded-full font-bold text-xl floating-badge">🤖 Auto Checked In</span>`;
                     statusMessage = language === 'zh' ? `自動簽到成功, ${name}!` : `Auto Checked In, ${name}!`;
                 } else {
                     statusBadge = `<span class="status-warning px-8 py-4 rounded-full font-bold text-xl floating-badge">✅ Checked In</span>`;
                     statusMessage = language === 'zh' ? '今日已簽到' : 'Already Checked In Today';
                 }
                 statusClass = 'status-success';
             } else {
                 statusBadge = `<span class="status-inactive px-8 py-4 rounded-full font-bold text-xl floating-badge">⚠️ Expired</span>`;
                 statusMessage = language === 'zh' ? '會員資格已過期' : 'Membership Expired';
                 statusClass = 'status-inactive';
             }

             const beltColors = {
                 'White': '#f8fafc', 'Yellow': '#fbbf24', 'Orange': '#f97316', 'Green': '#10b981', 'Blue': '#3b82f6', 'Grey': '#9ca3af', 'Purple': '#8b5cf6', 'Brown': '#78350f', 'Black': '#18181b'
             };
             const normalizedBeltColor = data.belt_color ? data.belt_color.replace(' Belt', '') : '';
             const beltTextColor = normalizedBeltColor === 'White' ? '#18181b' : '#ffffff';
             const beltHtml = normalizedBeltColor ? 
                 `<span class="belt-badge text-lg" style="background-color: ${beltColors[normalizedBeltColor] || '#6b7280'}; color: ${beltTextColor};">${normalizedBeltColor} Belt</span>` : '';

             // Always use larger, wider layout for member display
             const profileSize = 'w-56 h-56';
             const heroHeight = 'py-16';
             const titleSize = 'text-6xl';
             const messageSize = 'text-3xl';

             const html = `
                 <div class="glass-card welcome-animation w-full max-w-7xl mx-auto">
                     <!-- Hero Profile Section with Stats -->
                     <div class="profile-hero text-center text-white relative ${heroHeight}">
                         <img src="${profilePic}" alt="Profile Picture" class="profile-picture ${profileSize} mx-auto object-cover">
                         <div class="mt-8 relative z-10">
                             <h1 class="${titleSize} font-black mb-6">${name}</h1>
                             <p class="${messageSize} font-light mb-8">${statusMessage}</p>
                             <div class="flex justify-center items-center gap-6 mb-12">
                                 ${statusBadge}
                                 ${beltHtml}
                             </div>
                             
                             <!-- Stats on Hero Background -->
                             <div class="relative z-10">
                                 ${generateWideStats(data, language)}
                             </div>
                         </div>
                     </div>

                     <!-- Class Check-in Section -->
                     <div class="p-12">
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

        function generateWideStats(data, language) {
            const isClassPass = data.membership_type === '10 Class Pass';
            
            const labels = {
                membership: language === 'zh' ? '會員類型' : 'Membership',
                expires: language === 'zh' ? '到期日' : 'Expires',
                thisMonth: language === 'zh' ? '本月課程' : 'Classes This Month',
                thisYear: language === 'zh' ? '今年課程' : 'Classes This Year',
                remaining: language === 'zh' ? '剩餘課程' : 'Classes Remaining',
                credits: language === 'zh' ? '點數' : 'Credits'
            };

            // Create a 4-column wide layout for spacious display
            let statsHtml = '';
            if (isClassPass) {
                // For class pass: Membership, Expires, Credits, This Month, Remaining
                statsHtml = `
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div class="hero-stat-card text-center py-6">
                            <h3 class="text-lg font-semibold text-white/70 mb-3">${labels.membership}</h3>
                            <p class="text-2xl font-black text-white">${data.membership_type || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center py-6">
                            <h3 class="text-lg font-semibold text-white/70 mb-3">${labels.expires}</h3>
                            <p class="text-2xl font-black text-white">${data.end_date || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center py-6">
                            <h3 class="text-lg font-semibold text-white/70 mb-3">${labels.credits}</h3>
                            <p class="text-2xl font-black text-white">${data.class_credits === null ? 'Unlimited' : data.class_credits}</p>
                        </div>
                        <div class="hero-stat-card text-center py-6">
                            <h3 class="text-lg font-semibold text-white/70 mb-3">${labels.thisMonth}</h3>
                            <p class="text-4xl font-black text-cyan-300">${data.month_classes}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        <div class="hero-stat-card text-center py-8">
                            <h3 class="text-2xl font-semibold text-white/70 mb-4">${labels.remaining}</h3>
                            <p class="text-6xl font-black text-cyan-300">${data.class_credits || 0}</p>
                        </div>
                    </div>`;
            } else {
                // For unlimited: Membership, Expires, This Month, This Year
                statsHtml = `
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="hero-stat-card text-center py-8">
                            <h3 class="text-xl font-semibold text-white/70 mb-4">${labels.membership}</h3>
                            <p class="text-2xl font-black text-white">${data.membership_type || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center py-8">
                            <h3 class="text-xl font-semibold text-white/70 mb-4">${labels.expires}</h3>
                            <p class="text-2xl font-black text-white">${data.end_date || 'N/A'}</p>
                        </div>
                        <div class="hero-stat-card text-center py-8">
                            <h3 class="text-xl font-semibold text-white/70 mb-4">${labels.thisMonth}</h3>
                            <p class="text-5xl font-black text-cyan-300">${data.month_classes}</p>
                        </div>
                        <div class="hero-stat-card text-center py-8">
                            <h3 class="text-xl font-semibold text-white/70 mb-4">${labels.thisYear}</h3>
                            <p class="text-5xl font-black text-cyan-300">${data.year_classes}</p>
                        </div>
                    </div>`;
            }

            return statsHtml;
        }

        function generateCompactStats(data, language) {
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

        function generateFullStats(data, language) {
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
                
                if (data.auto_checked_in && data.auto_checked_in.length > 0) {
                    const autoCheckedList = data.auto_checked_in.map(cls => {
                        const className = language === 'zh' && cls.name_zh ? cls.name_zh : cls.name;
                        const classTime = cls.start_time.substring(0, 5);
                        return `<div class="class-item bg-gradient-to-r from-teal-50 to-cyan-50 border-teal-200 py-3">
                                    <div class="flex items-center gap-4">
                                        <div class="text-lg font-black text-teal-600 bg-teal-100 rounded-lg px-3 py-1">${classTime}</div>
                                        <div class="flex-grow">
                                            <h4 class="text-lg font-bold text-teal-800">${className}</h4>
                                            <p class="text-sm text-teal-600">🤖 Auto Checked In</p>
                                        </div>
                                        <div class="text-2xl">✨</div>
                                    </div>
                                </div>`;
                    }).join('');
                    attendedList += autoCheckedList;
                }
                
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
                    (language === 'zh' ? '今日課程 (自動簽到)' : 'Today\'s Classes (Auto Checked In)') : 
                    (language === 'zh' ? '今日已參加課程' : 'Attended Classes Today');
                return `<h3 class="text-2xl font-black title-gradient text-center mb-4">${title}</h3>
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

            const upcomingClasses = data.classes_booked.filter(cls => {
                const classStartTime = new Date();
                classStartTime.setHours(parseInt(cls.start_time.split(':')[0]), parseInt(cls.start_time.split(':')[1]), 0);
                const now = new Date();
                const diffMinutes = Math.floor((classStartTime - now) / (1000 * 60));
                return diffMinutes > 15;
            });

            if (upcomingClasses.length === 0) {
                return `<div class="text-center py-12">
                            <div class="text-6xl mb-6">⏰</div>
                            <h3 class="text-2xl font-bold text-gray-700 mb-4">Auto Check-in Active</h3>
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
                        <h3 class="text-3xl font-black title-gradient mb-4">${upcomingTitle}</h3>
                    </div>
                    <div class="space-y-4">${upcomingList}</div>`;
        }
    });
    </script>
<script src="admin_i18n.js"></script>
</body>
</html>
