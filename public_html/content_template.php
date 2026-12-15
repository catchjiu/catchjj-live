<?php
// Start the session at the very beginning of the script
session_start();

require_once "db_config.php";
$content_type = $_GET['type'] ?? 'news'; // Default to 'news' if not specified

// Set page title based on content type
$page_titles = [
    'news' => ['en' => 'News', 'zh' => '最新消息'],
    'announcement' => ['en' => 'Announcements', 'zh' => '公告'],
    'event' => ['en' => 'Events', 'zh' => '活動']
];
$page_title_en = $page_titles[$content_type]['en'] ?? 'Content';
$page_title_zh = $page_titles[$content_type]['zh'] ?? '內容';

$posts = [];
$sql = "SELECT * FROM site_content WHERE type = ? ORDER BY publish_date DESC";
if ($stmt = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($stmt, "s", $content_type);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $posts[] = $row;
    }
    mysqli_stmt_close($stmt);
}
mysqli_close($link);

// --- New code for dashboard button ---

// Get the user's role from the session. Use a default value if not set.
$user_role = $_SESSION['role'] ?? '';
$dashboard_url = '';

// Determine the dashboard URL based on the user's role
if ($user_role === 'coach') {
    $dashboard_url = 'dashboard.php';
} elseif ($user_role === 'parent') {
    $dashboard_url = 'parents_dashboard.php';
} elseif ($user_role === 'member') {
    $dashboard_url = 'dashboard.php';
} elseif ($user_role === 'admin') {
    $dashboard_url = 'admin/admin_dashboard.php';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include 'google_analytics.php'; ?>
    <title><?php echo $page_title_en; ?> | Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        body{font-family:'Inter',sans-serif;background:#08080a;color:#e2e8f0;min-height:100vh}
        .top-nav{background:rgba(8,8,10,.92);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,255,255,.06)}
        .nav-link{padding:5px 12px;border-radius:8px;font-size:13px;font-weight:500;color:#64748b;transition:all .15s;text-decoration:none;white-space:nowrap}
        .nav-link:hover{color:#e2e8f0;background:rgba(255,255,255,.05)}
        .nav-link.active{color:#fff;background:rgba(124,58,237,.15)}
        .dark-card{background:#111115;border:1px solid rgba(255,255,255,.06);border-radius:14px}
        .btn-ghost{background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .15s}
        .btn-ghost:hover{background:rgba(255,255,255,.1);color:#e2e8f0}
        .post-content img{max-width:100%;height:auto;margin:12px 0;border-radius:8px}
        .post-content h1,.post-content h2,.post-content h3{font-weight:700;margin-bottom:8px;color:#e2e8f0}
        .post-content p{color:#94a3b8;margin-bottom:8px;line-height:1.7}
        .post-content a{color:#a78bfa;text-decoration:underline}
        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}
    </style>
</head>
<body>
<nav class="top-nav sticky top-0 z-40 h-12 flex items-center">
    <div class="max-w-screen-xl mx-auto px-5 w-full flex items-center justify-between">
        <?php if ($dashboard_url): ?>
        <a href="<?php echo $dashboard_url; ?>" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <?php else: ?>
        <a href="index.html" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Home
        </a>
        <?php endif; ?>
        <div class="hidden md:flex items-center gap-0.5">
            <a href="technique_of_the_week.php" class="nav-link">Instructional</a>
            <a href="news.php" class="nav-link <?php echo $content_type === 'news' ? 'active' : ''; ?>">News</a>
            <a href="blog.php" class="nav-link">Blog</a>
            <a href="events.php" class="nav-link">Events</a>
            <a href="upcoming_competitions.php" class="nav-link">Competitions</a>
            <a href="user_settings.php" class="nav-link">Settings</a>
        </div>
        <div>
            <?php if ($dashboard_url): ?>
            <a href="logout.php" class="btn-ghost text-[12px] py-1.5 px-3">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="max-w-3xl mx-auto px-5 py-10">
    <div class="mb-8">
        <h1 class="text-2xl font-black text-white tracking-tight"><?php echo $page_title_en; ?></h1>
        <p class="text-slate-600 text-sm mt-0.5"><?php echo $page_title_zh; ?></p>
    </div>
    <div class="space-y-5">
        <?php if (empty($posts)): ?>
            <div class="dark-card p-12 text-center">
                <p class="text-slate-500">No content found for this section.</p>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="dark-card p-7">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-white"><?php echo htmlspecialchars($post['title']); ?></h2>
                            <?php if (!empty($post['title_zh'])): ?>
                            <h3 class="text-base text-slate-500 mt-0.5"><?php echo htmlspecialchars($post['title_zh']); ?></h3>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-slate-600 flex-shrink-0"><?php echo date('F j, Y', strtotime($post['publish_date'])); ?></span>
                    </div>
                    <div class="post-content text-slate-400 text-sm leading-relaxed"><?php echo $post['content']; ?></div>
                    <?php if (!empty($post['content_zh'])): ?>
                    <div class="post-content mt-4 pt-4 border-t border-white/[0.05] text-slate-500 text-sm italic leading-relaxed"><?php echo $post['content_zh']; ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>