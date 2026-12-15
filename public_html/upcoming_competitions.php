<?php
require_once "session_middleware.php";
require_once "db_config.php";
require_once "includes/member_lang_helpers.php";

requireLogin();
$user_id = getCurrentUserId();

// ── Check if the tables exist ──────────────────────────────────────────────
$tables_ok  = false;
$schema_msg = '';

$tbl_check = mysqli_query($link,
    "SELECT COUNT(*) AS cnt FROM information_schema.tables
     WHERE table_schema = DATABASE()
       AND table_name IN ('upcoming_competitions','competition_interests')");
if ($tbl_check) {
    $cnt = (int)mysqli_fetch_assoc($tbl_check)['cnt'];
    if ($cnt < 2) {
        $schema_msg = 'The upcoming competitions tables have not been created yet. Please ask your admin to run the setup SQL.';
    } else {
        $col_check = mysqli_query($link,
            "SELECT COUNT(*) AS cnt FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'upcoming_competitions'
               AND column_name IN ('start_date','end_date')");
        if ($col_check && (int)mysqli_fetch_assoc($col_check)['cnt'] === 2) {
            $tables_ok = true;
        } else {
            $schema_msg = 'The competitions table needs to be updated with start_date and end_date columns. Please run the ALTER TABLE statements in upcoming_competitions_setup.sql.';
        }
    }
}

// ── Handle AJAX interest POST ──────────────────────────────────────────────
$post_action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($post_action, ['set_interest', 'clear_interest'])) {
    header('Content-Type: application/json');
    if (!$tables_ok) {
        echo json_encode(['success' => false, 'message' => 'Tables not ready.']);
        exit;
    }
    $competition_id = (int)($_POST['competition_id'] ?? 0);

    $check = $competition_id ? mysqli_fetch_assoc(mysqli_query($link,
        "SELECT id FROM upcoming_competitions WHERE id = " . $competition_id . " AND is_active = 1")) : null;
    if (!$check) {
        echo json_encode(['success' => false, 'message' => 'Competition not found.']);
        exit;
    }

    if ($post_action === 'clear_interest') {
        $stmt = mysqli_prepare($link, "DELETE FROM competition_interests WHERE competition_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $competition_id, $user_id);
        echo mysqli_stmt_execute($stmt)
            ? json_encode(['success' => true])
            : json_encode(['success' => false, 'message' => mysqli_error($link)]);
        mysqli_stmt_close($stmt);
        mysqli_close($link);
        exit;
    }

    $status  = $_POST['status'] ?? '';
    $allowed = ['interested', 'signed_up', 'not_interested'];
    if (!in_array($status, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit;
    }

    $sql  = "INSERT INTO competition_interests (competition_id, user_id, status)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'iis', $competition_id, $user_id, $status);
    echo mysqli_stmt_execute($stmt)
        ? json_encode(['success' => true])
        : json_encode(['success' => false, 'message' => mysqli_error($link)]);
    mysqli_stmt_close($stmt);
    mysqli_close($link);
    exit;
}

// ── Fetch upcoming competitions ────────────────────────────────────────────
$competitions = [];
$past         = [];

if ($tables_ok) {
    $sql = "SELECT uc.id, uc.name, uc.start_date, uc.end_date,
                   uc.signup_url, uc.poster_image, uc.description,
                   ci.status AS user_status,
                   (SELECT COUNT(*) FROM competition_interests WHERE competition_id = uc.id AND status = 'signed_up')   AS count_signed_up,
                   (SELECT COUNT(*) FROM competition_interests WHERE competition_id = uc.id AND status = 'interested')  AS count_interested
            FROM upcoming_competitions uc
            LEFT JOIN competition_interests ci
                   ON ci.competition_id = uc.id AND ci.user_id = ?
            WHERE uc.is_active = 1 AND uc.end_date >= CURDATE()
            ORDER BY uc.start_date ASC";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $competitions[] = $row;
    }
    mysqli_stmt_close($stmt);

    $sql_past = "SELECT uc.id, uc.name, uc.start_date, uc.end_date,
                        uc.signup_url, uc.poster_image,
                        ci.status AS user_status
                 FROM upcoming_competitions uc
                 LEFT JOIN competition_interests ci
                        ON ci.competition_id = uc.id AND ci.user_id = ?
                 WHERE uc.is_active = 1 AND uc.end_date < CURDATE()
                 ORDER BY uc.start_date DESC
                 LIMIT 6";
    $stmt_past = mysqli_prepare($link, $sql_past);
    mysqli_stmt_bind_param($stmt_past, 'i', $user_id);
    mysqli_stmt_execute($stmt_past);
    $result_past = mysqli_stmt_get_result($stmt_past);
    while ($row = mysqli_fetch_assoc($result_past)) {
        $past[] = $row;
    }
    mysqli_stmt_close($stmt_past);
}

$member_default_lang = fetch_member_default_language($link, (int) $user_id);
mysqli_close($link);

// ── Helper: date range ─────────────────────────────────────────────────────
function formatDateRange($start, $end) {
    if ($start === $end) return date('F j, Y', strtotime($start));
    $s_m = date('n', strtotime($start));
    $e_m = date('n', strtotime($end));
    $s_y = date('Y', strtotime($start));
    $e_y = date('Y', strtotime($end));
    if ($s_y === $e_y && $s_m === $e_m) {
        return date('F j', strtotime($start)) . '–' . date('j, Y', strtotime($end));
    }
    return date('M j', strtotime($start)) . ' – ' . date('M j, Y', strtotime($end));
}
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($member_default_lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Upcoming Competitions — Catch Jiu Jitsu</title>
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
        .btn-ghost{background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;transition:all .15s}
        .btn-ghost:hover{background:rgba(255,255,255,.1);color:#e2e8f0}
        .interest-btn{flex:1;padding:8px 4px;border-radius:8px;font-size:11px;font-weight:700;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.04);color:#6b7280;cursor:pointer;transition:all .15s;min-width:0}
        .interest-btn:hover{border-color:rgba(255,255,255,.2);color:#e2e8f0;background:rgba(255,255,255,.08)}
        .active-interested{background:rgba(250,204,21,.2)!important;border-color:#facc15!important;color:#facc15!important}
        .active-signed_up{background:rgba(34,197,94,.2)!important;border-color:#22c55e!important;color:#22c55e!important}
        .active-not_interested{background:rgba(148,163,184,.12)!important;border-color:#94a3b8!important;color:#94a3b8!important}
        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}
    </style>
</head>
<body>

<!-- NAV -->
<nav class="top-nav sticky top-0 z-40 h-12 flex items-center">
    <div class="max-w-screen-xl mx-auto px-5 w-full flex items-center justify-between">
        <a href="dashboard.php" class="flex items-center gap-1.5 text-slate-400 hover:text-white text-sm font-medium transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <div class="hidden md:flex items-center gap-0.5">
            <a href="technique_of_the_week.php" class="nav-link lang" data-lang-en="Instructional" data-lang-zh="教學">Instructional</a>
            <a href="news.php" class="nav-link lang" data-lang-en="News" data-lang-zh="最新消息">News</a>
            <a href="blog.php" class="nav-link lang" data-lang-en="Blog" data-lang-zh="部落格">Blog</a>
            <a href="events.php" class="nav-link lang" data-lang-en="Events" data-lang-zh="活動">Events</a>
            <a href="upcoming_competitions.php" class="nav-link active lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</a>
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
        <h1 class="text-2xl font-black text-white tracking-tight lang" data-lang-en="Competitions" data-lang-zh="比賽">Competitions</h1>
        <p class="text-slate-500 text-sm mt-1 lang" data-lang-en="Let your coaches know your plans — mark yourself Interested, Signed Up, or Not Interested." data-lang-zh="讓您的教練了解您的計畫 — 標記為有興趣、已報名或沒興趣。">Let your coaches know your plans — mark yourself Interested, Signed Up, or Not Interested.</p>
    </div>

    <?php if ($schema_msg): ?>
        <div class="dark-card p-10 text-center">
            <p class="text-2xl mb-2">🛠️</p>
            <p class="text-white font-bold mb-1 lang" data-lang-en="Setup Required" data-lang-zh="需要設定">Setup Required</p>
            <p class="text-slate-500 text-sm"><?php echo htmlspecialchars($schema_msg); ?></p>
        </div>

    <?php elseif (empty($competitions)): ?>
        <div class="dark-card p-16 text-center">
            <p class="text-4xl mb-3">🏅</p>
            <p class="text-slate-300 font-semibold mb-1 lang" data-lang-en="No upcoming competitions right now" data-lang-zh="目前沒有即將到來的比賽">No upcoming competitions right now</p>
            <p class="text-slate-600 text-sm lang" data-lang-en="Check back soon — your coaches will post new events here." data-lang-zh="請稍後再來 — 您的教練將在此發布新活動。">Check back soon — your coaches will post new events here.</p>
        </div>

    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <?php foreach ($competitions as $comp):
                $user_status = $comp['user_status'] ?? null;
                $date_range  = formatDateRange($comp['start_date'], $comp['end_date']);
                $days_until  = (int)ceil((strtotime($comp['start_date']) - time()) / 86400);
                $is_today    = $days_until <= 0;
                $badge_en    = $is_today ? 'Happening Now!' : "in {$days_until} day" . ($days_until === 1 ? '' : 's');
                $badge_zh    = $is_today ? '正在進行中！' : "還有 {$days_until} 天";
            ?>
            <div class="dark-card" data-comp-id="<?php echo $comp['id']; ?>">
                <?php if (!empty($comp['poster_image'])): ?>
                    <div class="relative">
                        <img src="<?php echo htmlspecialchars($comp['poster_image']); ?>" alt="<?php echo htmlspecialchars($comp['name']); ?>" class="w-full object-cover" style="max-height:280px;">
                        <div class="absolute top-3 right-3 bg-black/70 text-white text-xs font-bold px-3 py-1 rounded-full backdrop-blur-sm">
                            <span class="lang" data-lang-en="<?php echo htmlspecialchars($badge_en); ?>" data-lang-zh="<?php echo htmlspecialchars($badge_zh); ?>"><?php echo htmlspecialchars($badge_en); ?></span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="h-32 flex items-center justify-center relative" style="background:linear-gradient(135deg,#1e1040,#2d1b69)">
                        <svg class="w-16 h-16 text-violet-400 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div class="absolute top-3 right-3 bg-violet-600/40 text-violet-200 text-xs font-bold px-3 py-1 rounded-full">
                            <span class="lang" data-lang-en="<?php echo htmlspecialchars($badge_en); ?>" data-lang-zh="<?php echo htmlspecialchars($badge_zh); ?>"><?php echo htmlspecialchars($badge_en); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="p-5 flex flex-col flex-grow">
                    <h2 class="text-base font-black text-white leading-snug mb-1"><?php echo htmlspecialchars($comp['name']); ?></h2>
                    <p class="text-xs font-semibold text-violet-400 flex items-center gap-1.5 mb-2">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 002 2z"/></svg>
                        <?php echo $date_range; ?>
                    </p>
                    <div class="flex items-center gap-2 mb-3">
                        <?php if ($comp['count_signed_up'] > 0): ?>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full"
                              style="background:rgba(34,197,94,.15);color:#22c55e;border:1px solid rgba(34,197,94,.25);">
                            ✅ <?php echo (int)$comp['count_signed_up']; ?> signed up
                        </span>
                        <?php endif; ?>
                        <?php if ($comp['count_interested'] > 0): ?>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full"
                              style="background:rgba(250,204,21,.12);color:#facc15;border:1px solid rgba(250,204,21,.2);">
                            ⭐ <?php echo (int)$comp['count_interested']; ?> interested
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($comp['description'])): ?>
                        <p class="text-sm text-slate-500 leading-relaxed mb-4 flex-grow"><?php echo nl2br(htmlspecialchars($comp['description'])); ?></p>
                    <?php else: ?>
                        <div class="flex-grow"></div>
                    <?php endif; ?>

                    <?php if (!empty($comp['signup_url'])): ?>
                        <a href="<?php echo htmlspecialchars($comp['signup_url']); ?>" target="_blank" rel="noopener noreferrer"
                           class="block w-full text-center font-bold py-2.5 px-4 rounded-xl mb-4 text-sm lang transition"
                           style="background:#7c3aed;color:#fff;"
                           onmouseover="this.style.background='#6d28d9'" onmouseout="this.style.background='#7c3aed'"
                           data-lang-en="🔗 Register / Sign Up" data-lang-zh="🔗 報名 / 註冊">🔗 Register / Sign Up</a>
                    <?php endif; ?>

                    <div class="border-t border-white/[0.06] pt-4 mt-auto">
                        <p class="text-[10px] text-slate-600 font-semibold uppercase tracking-wider mb-2 lang" data-lang-en="Your Status" data-lang-zh="您的狀態">Your Status</p>
                        <div class="flex gap-2">
                            <?php
                            $btns = [
                                ['status'=>'interested',     'en'=>'⭐ Interested',     'zh'=>'⭐ 有興趣'],
                                ['status'=>'signed_up',      'en'=>'✅ Signed Up',      'zh'=>'✅ 已報名'],
                                ['status'=>'not_interested', 'en'=>'❌ Not Int.',       'zh'=>'❌ 沒興趣'],
                            ];
                            foreach ($btns as $btn):
                                $active = ($user_status === $btn['status']) ? 'active-'.$btn['status'] : '';
                            ?>
                            <button class="interest-btn <?php echo $active; ?>"
                                    data-comp-id="<?php echo $comp['id']; ?>"
                                    data-status="<?php echo $btn['status']; ?>">
                                <span class="lang" data-lang-en="<?php echo $btn['en']; ?>" data-lang-zh="<?php echo $btn['zh']; ?>"><?php echo $btn['en']; ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Past Competitions -->
    <?php if (!empty($past)): ?>
        <div class="mt-12">
            <h2 class="text-base font-bold text-slate-500 mb-4 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="lang" data-lang-en="Recent Past Competitions" data-lang-zh="近期過去的比賽">Recent Past Competitions</span>
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($past as $comp):
                    $date_range = formatDateRange($comp['start_date'], $comp['end_date']); ?>
                <div class="flex items-center gap-4 p-4 rounded-xl opacity-60" style="background:#111115;border:1px solid rgba(255,255,255,.04);">
                    <?php if (!empty($comp['poster_image'])): ?>
                        <img src="<?php echo htmlspecialchars($comp['poster_image']); ?>" alt="" class="w-14 h-14 object-cover rounded-lg flex-shrink-0 grayscale">
                    <?php endif; ?>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-400 text-sm truncate"><?php echo htmlspecialchars($comp['name']); ?></p>
                        <p class="text-xs text-slate-600 mt-0.5">📅 <?php echo $date_range; ?></p>
                        <?php if (!empty($comp['signup_url'])): ?>
                            <a href="<?php echo htmlspecialchars($comp['signup_url']); ?>" target="_blank" class="text-xs text-violet-500 hover:underline lang" data-lang-en="Results / Info →" data-lang-zh="結果 / 資訊 →">Results / Info →</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
<script>
let currentLang = MemberLang.resolveCurrentLang();
function updateLanguage() { currentLang = MemberLang.updateLanguage({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] }); }
MemberLang.init({ dashboardToggle: true, enSelectors: ['#lang-en'], zhSelectors: ['#lang-zh'] });
currentLang = MemberLang.currentLang;

const activeClasses = { interested:'active-interested', signed_up:'active-signed_up', not_interested:'active-not_interested' };

document.querySelectorAll('.interest-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const compId   = this.dataset.compId;
        const status   = this.dataset.status;
        const card     = this.closest('.dark-card');
        const isActive = this.classList.contains(activeClasses[status]);

        card.querySelectorAll('.interest-btn').forEach(b => b.classList.remove(...Object.values(activeClasses)));

        if (isActive) {
            // Deselect: remove status
            try {
                const fd = new FormData();
                fd.append('action', 'clear_interest');
                fd.append('competition_id', compId);
                const res  = await fetch('upcoming_competitions.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success) console.error('Clear failed:', data.message);
            } catch(e) { console.error('Network error:', e); }
        } else {
            // Select new status
            this.classList.add(activeClasses[status]);
            try {
                const fd = new FormData();
                fd.append('action', 'set_interest');
                fd.append('competition_id', compId);
                fd.append('status', status);
                const res  = await fetch('upcoming_competitions.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success) console.error('Save failed:', data.message);
            } catch(e) { console.error('Network error:', e); }
        }
    });
});
</script>
</body>
</html>
