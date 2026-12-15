<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

require_once "session_middleware.php";
require_once "db_config.php";
ensureSessionStarted();
if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once "includes/member_lang_helpers.php";
} else {
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_lang_script_tags() { return ''; }
}

if (!function_exists('member_page_default_lang')) {
    function member_page_default_lang($link, $user_id)
    {
        if (isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
            return function_exists('normalize_member_lang')
                ? normalize_member_lang($_SESSION['lang'])
                : $_SESSION['lang'];
        }
        if (function_exists('fetch_member_default_language') && $user_id > 0) {
            return fetch_member_default_language($link, $user_id);
        }
        return 'en';
    }
}

requireLogin();
$user_id = getCurrentUserId();
$user_role = getCurrentUserRole();

// --- Check for Active Membership ---
$is_membership_active = false;
// Admins and coaches always have access
if (in_array($user_role, ['admin', 'coach'], true)) {
    $is_membership_active = true;
} else {
    $sql_check = "SELECT id FROM active_memberships WHERE user_id = ? AND end_date >= CURDATE() LIMIT 1";
    if ($stmt_check = mysqli_prepare($link, $sql_check)) {
        mysqli_stmt_bind_param($stmt_check, "i", $user_id);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $is_membership_active = true;
        }
        mysqli_stmt_close($stmt_check);
    }
}


// --- LANGUAGE HANDLING ---
$translations = [
    'en' => [
        'page_title' => 'Technique Library',
        'back_to_dashboard' => 'Back to Dashboard',
        'welcome' => 'Technique Library',
        'description' => 'Browse our curated collection of techniques, updated weekly by our world-class coaches.',
        'filter_by_tag' => 'Filter by Tag...',
        'all_tags' => 'All Techniques',
        'no_techniques' => 'No techniques found for the selected tag.',
        'by_coach' => 'By Coach',
        'renew_membership_title' => 'Membership Required',
        'renew_membership_message' => 'This content is for active members only. Please renew your membership to access our full technique library.',
        'renew_membership_button' => 'Renew Membership',
    ],
    'zh' => [
        'page_title' => '技術庫',
        'back_to_dashboard' => '返回儀表板',
        'welcome' => '技術庫',
        'description' => '瀏覽我們由世界級教練每週更新的精選技術合集。',
        'filter_by_tag' => '按標籤篩選...',
        'all_tags' => '所有技術',
        'no_techniques' => '找不到所選標籤的技術。',
        'by_coach' => '教練',
        'renew_membership_title' => '需要有效會員資格',
        'renew_membership_message' => '此內容僅供有效會員觀看。請續訂您的會員資格以訪問我們的完整技術庫。',
        'renew_membership_button' => '續訂會員資格',
    ]
];
$lang = $_SESSION['lang'] ?? 'en';

// Define tags (should match the management page)
$tags_list = [
    'guard' => '防禦', 'sweep' => '掃技', 'half guard' => '半防禦', 'mount' => '騎乘', 
    'back' => '背部控制', 'guard passing' => '過防禦', 'half guard passing' => '過半防禦', 
    'submission' => '降伏', 'judo' => '柔道', 'wrestling' => '摔跤', 
    'side control' => '側壓', 'kesi gatame' => '袈裟固'
];

// Fetch all technique posts only if membership is active
$technique_posts = [];
if ($is_membership_active) {
    $sql = "SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) as coach_name 
            FROM technique_of_the_week t
            LEFT JOIN users u ON t.coach_id = u.id
            ORDER BY t.created_at DESC";

    if ($result = mysqli_query($link, $sql)) {
        while ($row = mysqli_fetch_assoc($result)) {
            $technique_posts[] = $row;
        }
        mysqli_free_result($result);
    }
}
$member_default_lang = member_page_default_lang($link, (int) $user_id);
mysqli_close($link);

// Function to get YouTube embed URL from various link formats
function get_youtube_embed_url($url) {
    $video_id = '';
    $pattern = '/(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';
    preg_match($pattern, $url, $matches);
    if (isset($matches[1])) {
        $video_id = $matches[1];
    }
    if (!empty($video_id)) {
        return 'https://www.youtube.com/embed/' . $video_id;
    }
    return ''; // Return empty string if no valid ID found
}

// Determine the correct dashboard link based on user role
$dashboard_link = "dashboard.php";
if (!empty($user_role)) {
    switch ($user_role) {
        case 'parent':
            $dashboard_link = "parents_dashboard.php";
            break;
        case 'admin':
            $dashboard_link = "admin/admin_dashboard.php";
            break;
        case 'member':
        default:
            $dashboard_link = "dashboard.php";
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($member_default_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Technique Library - Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        body{font-family:'Inter',sans-serif;background:#08080a;color:#e2e8f0;min-height:100vh}
        .top-nav{background:rgba(8,8,10,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,255,255,.06)}
        .nav-link{padding:5px 12px;border-radius:8px;font-size:13px;font-weight:500;color:#64748b;transition:all .15s;text-decoration:none;white-space:nowrap}
        .nav-link:hover{color:#e2e8f0;background:rgba(255,255,255,.05)}
        .nav-link.active{color:#fff;background:rgba(124,58,237,.15)}
        .dark-card{background:#111115;border:1px solid rgba(255,255,255,.06);border-radius:14px;overflow:hidden;display:flex;flex-direction:column}
        .dark-input{background:#0e0e12;border:1px solid rgba(255,255,255,.10);color:#e2e8f0;border-radius:8px;padding:9px 12px;font-size:13px;outline:none;transition:border-color .15s;width:100%}
        .dark-input:focus{border-color:#7c3aed}
        select.dark-input option{background:#111115}
        .btn-ghost{background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .15s}
        .btn-ghost:hover{background:rgba(255,255,255,.1);color:#e2e8f0}
        .btn-primary{display:inline-flex;align-items:center;background:#7c3aed;color:#fff;border:none;border-radius:8px;padding:10px 22px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;transition:background .15s}
        .btn-primary:hover{background:#6d28d9}
        .video-container{position:relative;padding-bottom:56.25%;height:0;overflow:hidden;background:#000;border-radius:0}
        .video-container iframe{position:absolute;top:0;left:0;width:100%;height:100%}
        .tag-chip{display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;background:rgba(124,58,237,.15);color:#a78bfa}
        .lang-chip-en{background:rgba(59,130,246,.15);color:#60a5fa}
        .lang-chip-zh{background:rgba(16,185,129,.15);color:#34d399}
        .prose-dark{color:#94a3b8;font-size:13px;line-height:1.6}
        .prose-dark img{max-width:100%;border-radius:8px;margin:8px 0}
        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}
    </style>
</head>
<body>

<!-- NAV -->
<nav class="top-nav sticky top-0 z-40 h-12 flex items-center">
    <div class="max-w-screen-xl mx-auto px-5 w-full flex items-center justify-between">
        <a href="<?php echo $dashboard_link; ?>" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <div class="hidden md:flex items-center gap-0.5">
            <a href="technique_of_the_week.php" class="nav-link active lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
            <a href="news.php" class="nav-link lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
            <a href="blog.php" class="nav-link lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
            <a href="events.php" class="nav-link lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
            <a href="upcoming_competitions.php" class="nav-link lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
            <a href="user_settings.php" class="nav-link lang" data-lang-en="Settings" data-lang-zh="設定">Settings</a>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1.5 text-[12px]">
                <button id="lang-en" class="font-bold text-violet-400">EN</button>
                <span class="text-slate-700">|</span>
                <button id="lang-zh" class="text-slate-600 hover:text-slate-400 font-medium">中文</button>
            </div>
            <a href="logout.php" class="btn-ghost text-[12px] py-1.5 px-3 lang" data-lang-en="Logout" data-lang-zh="登出">Logout</a>
        </div>
    </div>
</nav>

<!-- MAIN -->
<main class="max-w-screen-xl mx-auto px-5 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-black text-white tracking-tight lang" data-lang-en="Technique Library" data-lang-zh="技術庫">Technique Library</h1>
        <p class="text-slate-500 text-sm mt-1 lang" data-lang-en="Browse our curated collection of techniques, updated regularly by our coaches." data-lang-zh="瀏覽我們由世界級教練每週更新的精選技術合集。">Browse our curated collection of techniques, updated regularly by our coaches.</p>
    </div>

    <?php if ($is_membership_active): ?>
        <!-- Filters -->
        <div class="flex flex-col sm:flex-row gap-3 mb-7 max-w-xl">
            <select id="language-filter" class="dark-input">
                <option value="all" class="lang" data-lang-en="All Languages" data-lang-zh="所有語言">All Languages</option>
                <option value="English">English</option>
                <option value="中文">中文</option>
            </select>
            <select id="tag-filter" class="dark-input">
                <option value="all" class="lang" data-lang-en="All Techniques" data-lang-zh="所有技術">All Techniques</option>
                <?php foreach ($tags_list as $en_tag => $zh_tag): ?>
                    <option value="<?php echo htmlspecialchars($en_tag); ?>"><?php echo htmlspecialchars(ucwords($en_tag)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Techniques Grid -->
        <div id="technique-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php if (empty($technique_posts)): ?>
                <div class="col-span-full dark-card p-16 text-center">
                    <svg class="w-12 h-12 mx-auto text-slate-700 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-slate-400 font-semibold lang" data-lang-en="No techniques posted yet." data-lang-zh="尚未發布任何技巧。">No techniques posted yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($technique_posts as $post): ?>
                    <div class="technique-card dark-card" data-tags="<?php echo htmlspecialchars($post['tags']); ?>" data-language="<?php echo htmlspecialchars($post['language_tag']); ?>">
                        <div class="video-container">
                            <?php $embed_url = get_youtube_embed_url($post['youtube_url']); ?>
                            <?php if (!empty($embed_url)): ?>
                                <iframe src="<?php echo $embed_url; ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                            <?php endif; ?>
                        </div>
                        <div class="p-5 flex flex-col flex-grow">
                            <div class="flex justify-between items-start gap-2 mb-1.5">
                                <h3 class="text-base font-bold text-white leading-snug"><?php echo htmlspecialchars($post['title']); ?></h3>
                                <span class="tag-chip flex-shrink-0 <?php echo $post['language_tag'] === 'English' ? 'lang-chip-en' : 'lang-chip-zh'; ?>">
                                    <?php echo htmlspecialchars($post['language_tag']); ?>
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mb-3">
                                <span class="lang" data-lang-en="By Coach" data-lang-zh="教練">By Coach</span> <?php echo htmlspecialchars($post['coach_name']); ?> &bull; <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                            </p>
                            <div class="prose-dark flex-grow"><?php echo $post['description']; ?></div>
                            <?php
                                $post_tags = array_filter(array_map('trim', explode(',', $post['tags'])));
                                if (!empty($post_tags)):
                            ?>
                            <div class="mt-4 pt-4 border-t border-white/[0.05] flex flex-wrap gap-1.5">
                                <?php foreach ($post_tags as $tag): ?>
                                    <span class="tag-chip"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div id="no-results" class="hidden text-center text-slate-500 mt-10 py-12">
            <p class="lang" data-lang-en="No techniques found for the selected filters." data-lang-zh="找不到所選標籤的技術。">No techniques found for the selected filters.</p>
        </div>

    <?php else: ?>
        <!-- Membership required -->
        <div class="max-w-xl mx-auto dark-card p-10 text-center mt-10">
            <svg class="w-14 h-14 mx-auto text-slate-700 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            <h2 class="text-xl font-bold text-white mb-2 lang" data-lang-en="Membership Required" data-lang-zh="需要有效會員資格">Membership Required</h2>
            <p class="text-slate-500 text-sm mb-6 lang" data-lang-en="This content is for active members only. Please renew your membership to access the full technique library." data-lang-zh="此內容僅供有效會員觀看。請續訂您的會員資格以訪問我們的完整技術庫。">This content is for active members only. Please renew your membership to access the full technique library.</p>
            <a href="dashboard.php" class="btn-primary lang" data-lang-en="Back to Dashboard" data-lang-zh="返回儀表板">Back to Dashboard</a>
        </div>
    <?php endif; ?>
</main>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentLang = MemberLang.resolveCurrentLang();
    function updateLanguage() { currentLang = MemberLang.updateLanguage({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] }); }
    MemberLang.init({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] });
    currentLang = MemberLang.currentLang;

    const languageFilter = document.getElementById('language-filter');
    const tagFilter = document.getElementById('tag-filter');
    const techniqueGrid = document.getElementById('technique-grid');
    const noResults = document.getElementById('no-results');

    function filterTechniques() {
        if (!techniqueGrid) return;
        const selLang = languageFilter ? languageFilter.value : 'all';
        const selTag  = tagFilter ? tagFilter.value : 'all';
        let visible = 0;
        techniqueGrid.querySelectorAll('.technique-card').forEach(card => {
            const langMatch = selLang === 'all' || card.dataset.language === selLang;
            const tagMatch  = selTag  === 'all' || (card.dataset.tags && card.dataset.tags.includes(selTag));
            card.style.display = (langMatch && tagMatch) ? 'flex' : 'none';
            if (langMatch && tagMatch) visible++;
        });
        if (noResults) noResults.classList.toggle('hidden', visible > 0);
    }

    if (languageFilter) languageFilter.addEventListener('change', filterTechniques);
    if (tagFilter)      tagFilter.addEventListener('change', filterTechniques);

    updateLanguage();
});
</script>
</body>
</html>
