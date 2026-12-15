<?php
/**
 * Champions Viewer Page
 * Displays all academy champions with their achievements
 */

ini_set('display_errors', 0);
error_reporting(0);

// Include database configuration
require_once 'db_config.php';
require_once 'includes/member_lang_helpers.php';
session_start();

// Set timezone
date_default_timezone_set('Asia/Taipei');

// Get filter parameter
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Build query with filter
$sql = "SELECT 
            id,
            name,
            belt_level,
            medals_gold,
            medals_silver,
            medals_bronze,
            portrait_image,
            display_order,
            champion_type
        FROM champions
        WHERE is_active = 1";

// Add type filter if specified
if ($type_filter === 'child' || $type_filter === 'adult') {
    $sql .= " AND champion_type = '" . mysqli_real_escape_string($link, $type_filter) . "'";
}

$sql .= " ORDER BY display_order ASC, name ASC";

$champions = [];
if ($result = mysqli_query($link, $sql)) {
    while ($row = mysqli_fetch_assoc($result)) {
        $champions[] = $row;
    }
    mysqli_free_result($result);
} else {
    $error = "Error fetching champions: " . mysqli_error($link);
}

$member_default_lang = 'en';
if (!empty($_SESSION['loggedin']) && !empty($_SESSION['id'])) {
    $member_default_lang = fetch_member_default_language($link, (int) $_SESSION['id']);
}
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($member_default_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Champions — Catch JJ</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <meta property="og:title" content="Champions - CATCH JIU JITSU ACADEMY">
    <meta property="og:description" content="Meet our academy champions and their greatest achievements">
    <meta property="og:image" content="https://catchjj.com/og-champ.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/png">
    <meta property="og:url" content="https://catchjj.com/champions.php">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Catch Jiu Jitsu">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Champions - CATCH JIU JITSU ACADEMY">
    <meta name="twitter:description" content="Meet our academy champions and their greatest achievements">
    <meta name="twitter:image" content="https://catchjj.com/og-champ.png">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { accent: { DEFAULT: '#e11d48', dark: '#9f1239', light: '#fb7185' } },
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
                }
            }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; }
        body { font-family: 'Inter', sans-serif; background: #07070f; color: #e2e2f0; min-height: 100vh; }
        .dash-card {
            background: rgba(15,15,35,0.7);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 0.875rem;
            backdrop-filter: blur(8px);
        }
        .champion-portrait { position: relative; padding-top: 133%; overflow: hidden; background: #0b0b1c; border-radius: 0.875rem 0.875rem 0 0; }
        .champion-portrait img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease; }
        .champion-card:hover .champion-portrait img { transform: scale(1.05); }
        .filter-pill { display: inline-flex; align-items: center; padding: 0.4rem 1rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600; border: 1px solid rgba(255,255,255,0.08); color: #5a5a7a; text-decoration: none; transition: all 0.15s; }
        .filter-pill:hover { color: #d1d1e8; border-color: rgba(225,29,72,0.3); background: rgba(225,29,72,0.06); }
        .filter-pill.active { background: rgba(225,29,72,0.15); color: #e11d48; border-color: rgba(225,29,72,0.4); }
    </style>
</head>
<body class="antialiased">

    <!-- Top bar -->
    <header class="sticky top-0 z-20 flex items-center gap-4 px-4 md:px-8 h-14 border-b border-white/5 bg-[#07070f]/90 backdrop-blur-xl">
        <a href="javascript:history.back()" class="flex items-center gap-1.5 text-slate-500 hover:text-slate-300 transition text-sm">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span class="lang" data-lang-en="Back" data-lang-zh="返回">Back</span>
        </a>
        <div class="flex items-center gap-2 ml-2">
            <img src="images/catch-logo.png" alt="Catch JJ" class="h-6 w-auto" onerror="this.style.display='none'">
            <span class="text-sm font-bold text-slate-100 tracking-wide">Catch JJ</span>
        </div>
        <div class="ml-auto flex items-center gap-3">
            <!-- Language switcher -->
            <div class="flex items-center gap-1 text-xs text-slate-600">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/></svg>
                <button id="lang-en" class="font-bold px-1 transition">EN</button>
                <span class="text-slate-700">|</span>
                <button id="lang-zh" class="px-1 hover:text-slate-300 transition">中文</button>
            </div>
            <svg class="w-4 h-4 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            <span class="text-sm font-semibold text-slate-200 lang" data-lang-en="Champions" data-lang-zh="冠軍">Champions</span>
        </div>
    </header>

    <!-- Hero -->
    <div class="relative overflow-hidden border-b border-white/5">
        <div class="absolute inset-0 bg-gradient-to-br from-accent/10 via-transparent to-transparent pointer-events-none"></div>
        <div class="max-w-6xl mx-auto px-4 md:px-8 py-14 md:py-20 text-center relative">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent/10 border border-accent/25 text-accent text-xs font-semibold uppercase tracking-widest mb-5">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                <span class="lang" data-lang-en="Academy Honours" data-lang-zh="學院榮譽">Academy Honours</span>
            </div>
            <h1 class="text-4xl md:text-6xl font-black text-white tracking-tight mb-3 lang" data-lang-en="Our Champions" data-lang-zh="我們的冠軍">Our Champions</h1>
            <p class="text-slate-500 text-base md:text-lg max-w-xl mx-auto lang" data-lang-en="The athletes who represent Catch JJ on the competition floor." data-lang-zh="代表 Catch JJ 在競技場上披荊斬棘的運動員。">The athletes who represent Catch JJ on the competition floor.</p>
        </div>
    </div>

    <!-- Main content -->
    <main class="max-w-6xl mx-auto px-4 md:px-8 py-10">

        <!-- Filter pills -->
        <div class="flex items-center gap-2 mb-8 flex-wrap">
            <a href="champions.php" class="filter-pill <?php echo $type_filter === '' ? 'active' : ''; ?>"><span class="lang" data-lang-en="All" data-lang-zh="全部">All</span></a>
            <a href="champions.php?type=adult" class="filter-pill <?php echo $type_filter === 'adult' ? 'active' : ''; ?>"><span class="lang" data-lang-en="Adults" data-lang-zh="成人">Adults</span></a>
            <a href="champions.php?type=child" class="filter-pill <?php echo $type_filter === 'child' ? 'active' : ''; ?>"><span class="lang" data-lang-en="Children" data-lang-zh="兒童">Children</span></a>
            <?php if (!empty($champions)): ?>
            <span class="ml-auto text-xs text-slate-600"><?php echo count($champions); ?> <span class="lang" data-lang-en="champion<?php echo count($champions) !== 1 ? 's' : ''; ?>" data-lang-zh="位冠軍">champion<?php echo count($champions) !== 1 ? 's' : ''; ?></span></span>
            <?php endif; ?>
        </div>

        <?php if (isset($error)): ?>
        <div class="dash-card p-6 border-l-4 border-red-500 text-red-400">
            <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
        </div>

        <?php elseif (empty($champions)): ?>
        <div class="dash-card p-16 text-center">
            <svg class="w-14 h-14 text-slate-800 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            <h2 class="text-xl font-bold text-slate-300 mb-2 lang" data-lang-en="No Champions Found" data-lang-zh="暫無冠軍資料">No Champions Found</h2>
            <p class="text-slate-600 mb-6 lang" data-lang-en="<?php echo $type_filter ? 'No ' . ucfirst($type_filter) . ' champions found.' : 'Check back soon.'; ?>" data-lang-zh="<?php echo $type_filter ? '暫無' . ($type_filter === 'child' ? '兒童' : '成人') . '冠軍資料。' : '敬請期待。'; ?>"><?php echo $type_filter ? 'No ' . ucfirst($type_filter) . ' champions found.' : 'Check back soon.'; ?></p>
            <?php if ($type_filter): ?>
            <a href="champions.php" class="text-sm text-accent hover:text-accent/80 transition lang" data-lang-en="View All Champions" data-lang-zh="查看所有冠軍">View All Champions</a>
            <?php endif; ?>
        </div>

        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <?php foreach ($champions as $champion): ?>
            <div class="champion-card dash-card overflow-hidden group transition-all duration-300 hover:-translate-y-1 hover:border-accent/25 hover:shadow-[0_0_30px_rgba(225,29,72,0.08)] flex flex-col">
                <!-- Portrait -->
                <div class="champion-portrait">
                    <?php if (!empty($champion['portrait_image']) && file_exists($champion['portrait_image'])): ?>
                        <img src="<?php echo htmlspecialchars($champion['portrait_image']); ?>"
                             alt="<?php echo htmlspecialchars($champion['name']); ?>">
                    <?php else: ?>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <svg class="w-16 h-16 text-slate-800" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                    <?php endif; ?>
                    <!-- Belt badge overlay -->
                    <div class="absolute bottom-3 left-3 right-3">
                        <span class="inline-block text-xs font-bold px-2.5 py-1 rounded-full bg-black/70 backdrop-blur-sm border border-white/10 text-slate-200 uppercase tracking-wide">
                            <?php echo htmlspecialchars($champion['belt_level']); ?>
                        </span>
                    </div>
                    <?php if (!empty($champion['champion_type'])): ?>
                    <div class="absolute top-3 right-3">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?php echo $champion['champion_type'] === 'child' ? 'bg-blue-500/20 text-blue-300 border border-blue-500/30' : 'bg-accent/20 text-accent border border-accent/30'; ?> lang" data-lang-en="<?php echo ucfirst($champion['champion_type']); ?>" data-lang-zh="<?php echo $champion['champion_type'] === 'child' ? '兒童' : '成人'; ?>">
                            <?php echo ucfirst($champion['champion_type']); ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Info -->
                <div class="p-4 flex flex-col flex-1">
                    <h2 class="font-bold text-slate-100 text-base uppercase tracking-wide leading-tight mb-3">
                        <?php echo htmlspecialchars($champion['name']); ?>
                    </h2>
                    <?php
                    $g = (int)$champion['medals_gold'];
                    $s = (int)$champion['medals_silver'];
                    $b = (int)$champion['medals_bronze'];
                    if ($g + $s + $b > 0):
                    ?>
                    <div class="mt-auto pt-3 border-t border-white/5">
                        <p class="text-xs font-semibold text-slate-600 uppercase tracking-widest mb-2 lang" data-lang-en="Medals" data-lang-zh="獎牌">Medals</p>
                        <div class="flex gap-2 flex-wrap">
                            <?php if ($g > 0): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold"
                                  style="background:rgba(212,175,55,0.15);color:#d4af37;border:1px solid rgba(212,175,55,0.35);">
                                🥇 <?php echo $g; ?>
                            </span>
                            <?php endif; ?>
                            <?php if ($s > 0): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold"
                                  style="background:rgba(156,163,175,0.15);color:#9ca3af;border:1px solid rgba(156,163,175,0.35);">
                                🥈 <?php echo $s; ?>
                            </span>
                            <?php endif; ?>
                            <?php if ($b > 0): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold"
                                  style="background:rgba(180,120,60,0.15);color:#c97c44;border:1px solid rgba(180,120,60,0.35);">
                                🥉 <?php echo $b; ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </main>

    <footer class="border-t border-white/5 py-8 text-center text-xs text-slate-700 mt-10">
        &copy; <?php echo date('Y'); ?> Catch JJ &mdash; <span class="lang" data-lang-en="All rights reserved." data-lang-zh="版權所有。">All rights reserved.</span>
    </footer>

    <?php echo member_lang_script_tags(); ?>
    <script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
    <script>
        let currentLang = MemberLang.resolveCurrentLang();
        function updateLanguage() { currentLang = MemberLang.updateLanguage({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] }); }
        MemberLang.init({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] });
        currentLang = MemberLang.currentLang;
    </script>
</body>
</html>

