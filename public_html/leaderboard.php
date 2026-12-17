<?php
// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Since this file is in the public folder, db_config.php is in the same directory.
require_once "db_config.php"; 
session_start();

// --- AJAX HANDLER ---
// This block handles requests to fetch leaderboard data.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_leaderboard') {
    header('Content-Type: application/json');

    // This endpoint is public, so no session check is needed here.

    $filter = $_POST['filter'] ?? 'adult';
    
    $sql = "
        SELECT 
            u.first_name, 
            u.last_name, 
            u.profile_picture_url,
            COUNT(b.id) AS class_count
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE
            b.attended = 1
            AND u.role = 'member'
    ";

    if ($filter === 'adult') {
        $sql .= " AND u.member_type = 'Adult'";
    } else { // 'child'
        $sql .= " AND u.member_type LIKE '%Child%'";
    }

    $sql .= "
        GROUP BY u.id, u.first_name, u.last_name, u.profile_picture_url
        ORDER BY class_count DESC
        LIMIT 10
    ";

    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $leaderboard = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    echo json_encode(['success' => true, 'leaderboard' => $leaderboard]);
    exit;
}
// --- END AJAX HANDLER ---

// No page security needed as this is a public-facing page.

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Leaderboard - Catch Jiu Jitsu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Noto+Sans+TC:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/cjj-auth.css">
    <link rel="stylesheet" href="/css/cjj-public.css">
</head>
<body class="cjj-public">
    <header class="cjj-auth-header">
        <a href="/" class="cjj-auth-brand">
            <img src="/small%20logo.png" alt="Catch Jiu Jitsu" class="cjj-auth-logo" onerror="this.src='/logo.png'">
            <span class="cjj-auth-brand-text">Catch <span class="cjj-gold">Academy</span></span>
        </a>
        <div class="cjj-auth-header-actions">
            <div id="lang-switcher-desktop" class="cjj-lang-toggle">
                <button type="button" id="lang-en-desktop" class="is-active">EN</button>
                <span>|</span>
                <button type="button" id="lang-zh-desktop">中文</button>
            </div>
            <a href="dashboard.php" class="cjj-auth-home">
                <span class="lang" data-lang-en="Dashboard" data-lang-zh="儀表板">Dashboard</span>
            </a>
        </div>
    </header>
    <div class="cjj-public-main" style="max-width:48rem;">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-8">
            <div>
                <h1 class="cjj-page-title lang" data-lang-en="Attendance Leaderboard" data-lang-zh="出席排行榜">Attendance Leaderboard</h1>
                <p class="cjj-page-subtitle lang" data-lang-en="Recognizing our most dedicated members." data-lang-zh="表彰我們最敬業的會員。">Recognizing our most dedicated members.</p>
            </div>
        </div>

        <!-- Filter Controls -->
        <div id="filter-buttons" class="flex justify-center items-center space-x-4 mb-8">
            <button class="filter-btn active lang" data-filter="adult" data-lang-en="Adults" data-lang-zh="成人">Adults</button>
            <button class="filter-btn lang" data-filter="child" data-lang-en="Children" data-lang-zh="兒童">Children</button>
        </div>

        <!-- Leaderboard List -->
        <div id="leaderboard-list" class="space-y-3">
            <div id="loader-container" class="flex justify-center p-12">
                <div class="loader"></div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const leaderboardList = document.getElementById('leaderboard-list');
        const filterButtons = document.getElementById('filter-buttons');
        let currentFilter = 'adult';
        let currentLang = localStorage.getItem('preferredLang') || 'en';

        function updateLanguage() {
            document.querySelectorAll('.lang').forEach(el => {
                const text = el.getAttribute(`data-lang-${currentLang}`);
                if (text) el.textContent = text;
            });
            const allEnBtns = document.querySelectorAll('#lang-en-desktop');
            const allZhBtns = document.querySelectorAll('#lang-zh-desktop');
            allEnBtns.forEach(btn => {
                btn.classList.toggle('is-active', currentLang === 'en');
            });
            allZhBtns.forEach(btn => {
                btn.classList.toggle('is-active', currentLang === 'zh');
            });
        }

        function setLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('preferredLang', lang);
            updateLanguage();
        }

        document.querySelectorAll('#lang-en-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('en')));
        document.querySelectorAll('#lang-zh-desktop').forEach(btn => btn.addEventListener('click', () => setLanguage('zh')));

        async function fetchLeaderboard(filter = 'adult') {
            leaderboardList.innerHTML = `<div id="loader-container" class="flex justify-center p-12"><div class="loader"></div></div>`;

            const formData = new FormData();
            formData.append('action', 'get_leaderboard');
            formData.append('filter', filter);

            try {
                const response = await fetch(window.location.pathname, { method: 'POST', body: formData });
                const result = await response.json();

                leaderboardList.innerHTML = '';

                if (result.success && result.leaderboard.length > 0) {
                    result.leaderboard.forEach((member, index) => {
                        const rank = index + 1;
                        const profilePic = member.profile_picture_url ? `uploads/${member.profile_picture_url.replace('uploads/', '')}` : '/img/no-photo.svg';
                        
                        let rankClass = 'rank-other';
                        if (rank === 1) rankClass = 'rank-1';
                        if (rank === 2) rankClass = 'rank-2';
                        if (rank === 3) rankClass = 'rank-3';

                        const item = document.createElement('div');
                        item.className = 'leaderboard-item flex items-center gap-4';
                        item.innerHTML = `
                            <div class="rank-circle ${rankClass}">${rank}</div>
                            <img src="${profilePic}" alt="Profile Picture" class="w-16 h-16 rounded-full object-cover" style="border:2px solid rgba(212,175,55,0.35);">
                            <div class="flex-grow">
                                <p class="text-xl font-bold text-slate-100">${member.first_name} ${member.last_name}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-black" style="color:#e8c97e;">${member.class_count}</p>
                                <p class="text-sm text-slate-400 font-semibold lang" data-lang-en="Classes" data-lang-zh="課程">Classes</p>
                            </div>
                        `;
                        leaderboardList.appendChild(item);
                    });
                } else {
                    leaderboardList.innerHTML = `<p class="text-center cjj-muted p-12 lang" data-lang-en="No attendance data found for this category yet." data-lang-zh="此類別尚無出席數據。">No attendance data found for this category yet.</p>`;
                }
            } catch (error) {
                console.error('Fetch failed:', error);
                leaderboardList.innerHTML = `<p class="text-center cjj-error-text p-12 lang" data-lang-en="An error occurred while fetching the leaderboard." data-lang-zh="讀取排行榜時發生錯誤。">An error occurred while fetching the leaderboard.</p>`;
            }
            updateLanguage();
        }

        filterButtons.addEventListener('click', (e) => {
            if (e.target.tagName === 'BUTTON') {
                document.querySelector('.filter-btn.active').classList.remove('active');
                e.target.classList.add('active');
                currentFilter = e.target.dataset.filter;
                fetchLeaderboard(currentFilter);
            }
        });

        // Initial Load
        fetchLeaderboard('adult');
        updateLanguage();
    });
    </script>
</body>
</html>
