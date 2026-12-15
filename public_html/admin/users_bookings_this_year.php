<?php
/**
 * Admin Page: Users and Classes Booked This Year
 * Ranked by booking count. Kids = member_type child or both; every other type is an adult.
 *
 * Live PHP 8.1 throws on a database error and hides the message, which is a blank page.
 */
$bookings_error_sent = false;
function bookings_show_error($message) {
    global $bookings_error_sent;
    if ($bookings_error_sent) {
        return;
    }
    $bookings_error_sent = true;
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<pre style="white-space:pre-wrap;padding:24px;font:14px/1.5 monospace">Bookings page error: '
        . htmlspecialchars((string) $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . '</pre>';
}
register_shutdown_function(function () {
    $err = error_get_last();
    $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!$err || !in_array($err['type'], $fatal, true)) {
        return;
    }
    bookings_show_error($err['message']);
});
set_exception_handler(function (Throwable $e) {
    bookings_show_error($e->getMessage());
    exit;
});

require_once __DIR__ . '/../db_config.php';
session_start();
require_once __DIR__ . '/admin_auth.php';
requireAdminAccess(['admin', 'coach']);

// PHP 8.1 throws on mysqli errors. With display_errors off, that is a blank page.
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

function bookings_h($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bookings_photo_src($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url) || str_starts_with($url, '/')) {
        return $url;
    }
    return '../' . ltrim($url, '/');
}

function bookings_initials($first, $last) {
    $pick = function ($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        return function_exists('mb_substr') ? mb_substr($value, 0, 1) : substr($value, 0, 1);
    };
    $initials = $pick($first) . $pick($last);
    $initials = function_exists('mb_strtoupper') ? mb_strtoupper($initials) : strtoupper($initials);
    return $initials !== '' ? $initials : '?';
}

function bookings_ordinal($n) {
    $n = (int) $n;
    $mod100 = $n % 100;
    if ($mod100 >= 11 && $mod100 <= 13) {
        return $n . 'th';
    }
    switch ($n % 10) {
        case 1: return $n . 'st';
        case 2: return $n . 'nd';
        case 3: return $n . 'rd';
        default: return $n . 'th';
    }
}

function bookings_is_kid($member_type) {
    $type = strtolower(trim((string) $member_type));
    return $type === 'child' || $type === 'both';
}

$current_year = (int) date('Y');
$start_date   = $current_year . '-01-01';
$end_date     = $current_year . '-12-31';

if (isset($_GET['user_id'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $uid = (int) $_GET['user_id'];
    $rows = [];
    $error = '';
    if ($uid < 1) {
        $error = 'Missing member.';
    } else {
        $detail_sql = "SELECT b.booking_date, b.attended, COALESCE(c.name, '') AS class_name
            FROM bookings b
            LEFT JOIN classes c ON c.id = b.class_id
            WHERE b.user_id = ? AND b.booking_date BETWEEN ? AND ?
            ORDER BY b.booking_date ASC";
        $detail_stmt = mysqli_prepare($link, $detail_sql);
        if (!$detail_stmt) {
            $error = mysqli_error($link);
        } else {
            mysqli_stmt_bind_param($detail_stmt, 'iss', $uid, $start_date, $end_date);
            if (!mysqli_stmt_execute($detail_stmt)) {
                $error = mysqli_stmt_error($detail_stmt);
            } else {
                $detail_result = mysqli_stmt_get_result($detail_stmt);
                if ($detail_result) {
                    while ($row = mysqli_fetch_assoc($detail_result)) {
                        $rows[] = [
                            'date' => (string) $row['booking_date'],
                            'class_name' => (string) $row['class_name'],
                            'attended' => (bool) $row['attended'],
                        ];
                    }
                    mysqli_free_result($detail_result);
                } else {
                    $error = mysqli_stmt_error($detail_stmt) ?: 'Could not read classes.';
                }
            }
            mysqli_stmt_close($detail_stmt);
        }
    }
    mysqli_close($link);
    echo json_encode(
        $error !== '' ? ['ok' => false, 'error' => $error] : ['ok' => true, 'bookings' => $rows],
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

$has_photo = false;
$photo_check = mysqli_query($link, "SHOW COLUMNS FROM users LIKE 'profile_picture_url'");
if ($photo_check) {
    $has_photo = mysqli_num_rows($photo_check) > 0;
    mysqli_free_result($photo_check);
}
$photo_select = $has_photo ? 'u.profile_picture_url,' : '';
$photo_group = $has_photo ? ', u.profile_picture_url' : '';

$sql = "SELECT
            u.id AS user_id,
            u.first_name,
            u.last_name,
            u.member_type,
            {$photo_select}
            COUNT(b.id) AS booking_count
        FROM bookings b
        INNER JOIN users u ON u.id = b.user_id
        WHERE b.booking_date BETWEEN ? AND ?
        GROUP BY u.id, u.first_name, u.last_name, u.member_type{$photo_group}
        ORDER BY booking_count DESC, u.last_name ASC, u.first_name ASC";

$users_bookings = [];
$query_error = '';
$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
    $query_error = mysqli_error($link);
} else {
    mysqli_stmt_bind_param($stmt, 'ss', $start_date, $end_date);
    if (!mysqli_stmt_execute($stmt)) {
        $query_error = mysqli_stmt_error($stmt);
    } else {
        $result = mysqli_stmt_get_result($stmt);
        if (!$result) {
            $query_error = mysqli_stmt_error($stmt) ?: 'Could not read bookings.';
        } else {
            while ($row = mysqli_fetch_assoc($result)) {
                $first = (string) ($row['first_name'] ?? '');
                $last = (string) ($row['last_name'] ?? '');
                $users_bookings[] = [
                    'user_id'     => (int) $row['user_id'],
                    'name'        => trim($first . ' ' . $last),
                    'first_name'  => $first,
                    'last_name'   => $last,
                    'member_type' => strtolower(trim((string) ($row['member_type'] ?? ''))),
                    'photo'       => (string) ($row['profile_picture_url'] ?? ''),
                    'count'       => (int) $row['booking_count'],
                ];
            }
            mysqli_free_result($result);
        }
    }
    mysqli_stmt_close($stmt);
}
mysqli_close($link);

foreach ($users_bookings as &$ub) {
    $ub['is_kid'] = bookings_is_kid($ub['member_type']);
    $ub['category'] = $ub['is_kid'] ? 'kids' : 'adult';
}
unset($ub);

usort($users_bookings, function ($a, $b) {
    if ($a['count'] !== $b['count']) {
        return $b['count'] <=> $a['count'];
    }
    return strcasecmp($a['name'], $b['name']);
});

$rank = 0;
$place = 0;
$previous = null;
foreach ($users_bookings as &$ub) {
    $place++;
    if ($previous === null || $ub['count'] !== $previous) {
        $rank = $place;
        $previous = $ub['count'];
    }
    $ub['rank'] = $rank;
}
unset($ub);

$member_total = count($users_bookings);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings <?php echo $current_year; ?> — Catch JJ Admin</title>
    <?php
    $siteAssets = __DIR__ . '/../includes/site_assets.php';
    if (is_file($siteAssets)) {
        require_once $siteAssets;
    }
    if (function_exists('cjj_stylesheet_tag')) {
        echo cjj_stylesheet_tag();
    } else {
        echo '<script src="https://cdn.tailwindcss.com"></script>';
    }
    ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { background: #08080a; font-family: 'Inter', sans-serif; color: #e2e8f0; }
        .detail-panel { display: none; }
        .detail-panel.open { display: block; }
        .member-row { cursor: pointer; transition: background 0.15s; }
        .member-row:hover { background: rgba(124,58,237,0.06); }
        .chevron { transition: transform 0.2s; }
        .chevron.open { transform: rotate(90deg); }
        .filter-btn { border: 1px solid rgba(255,255,255,0.08); transition: all 0.15s; }
        .filter-btn.active { border-color: #7c3aed; background: rgba(124,58,237,0.18); color: #a78bfa; }
        .member-card.is-1 { border-color: rgba(251,191,36,0.38); }
        .member-card.is-2 { border-color: rgba(226,232,240,0.22); }
        .member-card.is-3 { border-color: rgba(251,146,60,0.32); }
        .rank-label { min-width: 3.4rem; text-align: right; font-size: 12px; font-weight: 800; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; flex-shrink: 0; }
        .rank-1 { color: #fbbf24; }
        .rank-2 { color: #e2e8f0; }
        .rank-3 { color: #fdba74; }
        .rank-n { color: #64748b; }
        .member-avatar { width: 36px; height: 36px; border-radius: 999px; object-fit: cover; flex-shrink: 0; background: #1c1c22; border: 1px solid rgba(255,255,255,0.08); }
        .member-avatar-fallback { display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; letter-spacing: 0.02em; }
        .member-avatar-fallback[hidden] { display: none !important; }
        #export-btn:disabled { opacity: 0.4; cursor: not-allowed; }
    </style>
</head>
<body class="min-h-screen">

    <header class="sticky top-0 z-40 border-b border-white/5 bg-[#08080a]/90 backdrop-blur-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="admin_dashboard.php" class="flex items-center gap-1.5 text-slate-400 hover:text-white transition text-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    <span data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
                </a>
                <span class="text-slate-700">|</span>
                <h1 class="text-sm font-bold text-white"><span data-en="Bookings" data-zh="预约记录">Bookings</span> <?php echo $current_year; ?></h1>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="CatchI18n.toggle(); refreshLabels();" class="i18n-toggle-btn text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-white/5 text-slate-400 border border-white/10 hover:bg-white/10 transition">中文</button>
                <a href="../logout.php" class="text-[11px] font-semibold px-3 py-1.5 rounded-lg bg-red-500/10 text-red-400 border border-red-500/20 hover:bg-red-500/20 transition" data-en="Logout" data-zh="退出登录">Logout</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-5">

        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input id="search-input" type="text" data-ph-en="Search member name…" data-ph-zh="搜索会员姓名…" placeholder="Search member name…"
                    class="w-full bg-[#111115] border border-white/8 rounded-xl pl-9 pr-4 py-2.5 text-sm text-slate-200 placeholder-slate-600 focus:outline-none focus:border-violet-500/60 transition">
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="filter-btn active text-slate-300 text-[12px] font-semibold px-3.5 py-2 rounded-lg" data-filter="all" data-en="All" data-zh="全部">All</button>
                <button type="button" class="filter-btn text-slate-400 text-[12px] font-semibold px-3.5 py-2 rounded-lg" data-filter="adult" data-en="Adults" data-zh="成人">Adults</button>
                <button type="button" class="filter-btn text-slate-400 text-[12px] font-semibold px-3.5 py-2 rounded-lg" data-filter="kids" data-en="Kids" data-zh="儿童">Kids</button>
            </div>
            <button type="button" id="export-btn" class="flex items-center gap-1.5 text-[12px] font-semibold px-3.5 py-2 rounded-lg bg-amber-400 text-slate-950 hover:bg-amber-300 transition"
                data-title-en="Exports the top 10 of the list you are viewing. In the print dialog, choose Save as PDF."
                data-title-zh="导出当前列表的前十名。在打印窗口中选择“另存为 PDF”。">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
                <span data-en="Export top 10 PDF" data-zh="导出前十名 PDF">Export top 10 PDF</span>
            </button>
            <button type="button" id="expand-all-btn" class="text-[12px] font-semibold px-3.5 py-2 rounded-lg border border-white/8 text-slate-400 hover:text-white hover:border-white/20 transition">
                Expand all
            </button>
        </div>

        <div class="space-y-1">
            <p class="text-[12px] text-slate-500" id="summary-text">
                <?php echo $member_total; ?> members ranked by bookings in <?php echo $current_year; ?>
            </p>
            <p class="text-[11px] text-slate-600" data-en="Child and both count as kids. Every other member type counts as an adult." data-zh="会员类型为 child 或 both 的计入儿童，其余计入成人。">Child and both count as kids. Every other member type counts as an adult.</p>
        </div>

        <div id="member-list" class="space-y-2">
        <?php
        $index = 0;
        foreach ($users_bookings as $ub):
            $index++;
            $name        = $ub['name'];
            $mtype       = $ub['member_type'];
            $is_kid      = $ub['is_kid'];
            $category    = $ub['category'];
            $count       = (int) $ub['count'];
            $rank_n      = (int) $ub['rank'];
            $rank_class  = $rank_n === 1 ? 'rank-1' : ($rank_n === 2 ? 'rank-2' : ($rank_n === 3 ? 'rank-3' : 'rank-n'));
            $card_class  = $rank_n === 1 ? ' is-1' : ($rank_n === 2 ? ' is-2' : ($rank_n === 3 ? ' is-3' : ''));
            $badge_class = $is_kid ? 'bg-sky-500/10 text-sky-300 border-sky-500/20' : 'bg-violet-500/10 text-violet-300 border-violet-500/20';
            $badge_en    = $is_kid ? 'Kids' : 'Adult';
            $badge_zh    = $is_kid ? '儿童' : '成人';
            $photo       = bookings_photo_src($ub['photo']);
            $initials    = bookings_initials($ub['first_name'], $ub['last_name']);
            $fallback_bg = $is_kid ? 'background:#0c4a6e;color:#7dd3fc' : 'background:#2e1065;color:#c4b5fd';
            $search_name = strtolower($name);
            if (function_exists('mb_strtolower')) {
                try {
                    $lower = mb_strtolower($name, 'UTF-8');
                    if (is_string($lower) && $lower !== '') {
                        $search_name = $lower;
                    }
                } catch (Throwable $e) {
                    $search_name = strtolower($name);
                }
            }
            $uid         = 'user-' . (int) $ub['user_id'];
            $chip_en = '';
            $chip_zh = '';
            if ($mtype === 'both') { $chip_en = 'Both'; $chip_zh = '两者'; }
            elseif ($mtype === 'girls') { $chip_en = 'Girls'; $chip_zh = '女生'; }
            elseif ($mtype === 'student') { $chip_en = 'Student'; $chip_zh = '学生'; }
        ?>
        <div class="member-card rounded-xl border border-white/6 bg-[#0f0f13] overflow-hidden<?php echo $card_class; ?>"
            data-uid="<?php echo bookings_h($uid); ?>"
            data-user-id="<?php echo (int) $ub['user_id']; ?>"
            data-category="<?php echo $category; ?>"
            data-name="<?php echo bookings_h($search_name); ?>"
            data-count="<?php echo $count; ?>"
            data-initials="<?php echo bookings_h($initials); ?>"
            data-rank="<?php echo $rank_n; ?>">

            <div class="member-row flex items-center gap-3 px-4 py-3">
                <svg class="chevron w-4 h-4 text-slate-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>

                <span class="rank-label <?php echo $rank_class; ?>"><?php echo bookings_ordinal($rank_n); ?></span>

                <?php if ($photo !== ''): ?>
                    <img class="member-avatar" src="<?php echo bookings_h($photo); ?>" alt="" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                    <span class="member-avatar member-avatar-fallback" style="<?php echo $fallback_bg; ?>" hidden><?php echo bookings_h($initials); ?></span>
                <?php else: ?>
                    <span class="member-avatar member-avatar-fallback" style="<?php echo $fallback_bg; ?>"><?php echo bookings_h($initials); ?></span>
                <?php endif; ?>

                <span class="member-name font-semibold text-sm text-white flex-1 min-w-0 truncate" title="<?php echo bookings_h($name); ?>"><?php echo bookings_h($name); ?></span>

                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full border <?php echo $badge_class; ?> flex-shrink-0" data-en="<?php echo $badge_en; ?>" data-zh="<?php echo $badge_zh; ?>"><?php echo $badge_en; ?></span>
                <?php if ($chip_en !== ''): ?>
                    <span class="text-[10px] font-medium px-2 py-0.5 rounded-full border border-white/10 text-slate-400 flex-shrink-0" data-en="<?php echo $chip_en; ?>" data-zh="<?php echo $chip_zh; ?>"><?php echo $chip_en; ?></span>
                <?php endif; ?>

                <span class="text-[13px] font-bold text-slate-200 flex-shrink-0 tabular-nums min-w-[2rem] text-right"><?php echo $count; ?></span>
                <span class="text-[10px] text-slate-600 flex-shrink-0" data-en="bookings" data-zh="次预约">bookings</span>
            </div>

            <div class="detail-panel border-t border-white/5 bg-[#0b0b0e] px-5 py-4">
                <p class="detail-status text-slate-500 text-sm">Loading classes…</p>
                <div class="detail-pills flex flex-wrap gap-2"></div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>

        <?php if ($query_error !== ''): ?>
        <p class="text-sm text-red-300 bg-red-500/10 border border-red-500/30 rounded-xl px-4 py-3"><?php echo bookings_h($query_error); ?></p>
        <?php endif; ?>

        <?php if ($member_total === 0 && $query_error === ''): ?>
        <div class="text-center py-16 text-slate-600">
            <svg class="w-12 h-12 mx-auto mb-4 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5"/></svg>
            <p class="text-sm" data-en="No bookings found for <?php echo $current_year; ?>." data-zh="<?php echo $current_year; ?> 年没有预约记录。">No bookings found for <?php echo $current_year; ?>.</p>
        </div>
        <?php endif; ?>

    </main>

    <script>
        const YEAR = <?php echo (int) $current_year; ?>;
        let activeFilter = 'all';
        let allExpanded = false;

        function isZh() {
            return window.CatchI18n && CatchI18n.current() === 'zh';
        }

        function ordinal(n) {
            if (isZh()) return '第' + n + '名';
            const mod100 = n % 100;
            if (mod100 >= 11 && mod100 <= 13) return n + 'th';
            switch (n % 10) {
                case 1: return n + 'st';
                case 2: return n + 'nd';
                case 3: return n + 'rd';
                default: return n + 'th';
            }
        }

        function peopleWord(n, filter) {
            if (isZh()) {
                if (filter === 'kids') return '名儿童';
                if (filter === 'adult') return '名成人';
                return '名会员';
            }
            if (filter === 'kids') return n === 1 ? 'kid' : 'kids';
            if (filter === 'adult') return n === 1 ? 'adult' : 'adults';
            return n === 1 ? 'member' : 'members';
        }

        function paintRank(card, rank) {
            const label = card.querySelector('.rank-label');
            label.textContent = ordinal(rank);
            label.classList.remove('rank-1', 'rank-2', 'rank-3', 'rank-n');
            label.classList.add(rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-n');
            card.classList.remove('is-1', 'is-2', 'is-3');
            if (rank === 1) card.classList.add('is-1');
            else if (rank === 2) card.classList.add('is-2');
            else if (rank === 3) card.classList.add('is-3');
            card.dataset.rank = String(rank);
        }

        function poolCards() {
            return Array.from(document.querySelectorAll('.member-card')).filter(card =>
                activeFilter === 'all' || card.dataset.category === activeFilter
            );
        }

        function rankedPool() {
            let rank = 0, place = 0, prev = null;
            return poolCards().map(card => {
                place++;
                const count = parseInt(card.dataset.count, 10);
                if (prev === null || count !== prev) {
                    rank = place;
                    prev = count;
                }
                const img = card.querySelector('img.member-avatar');
                return {
                    card,
                    rank,
                    count,
                    name: card.querySelector('.member-name').textContent.trim(),
                    photo: img && !img.hidden ? (img.getAttribute('src') || '') : '',
                    initials: card.dataset.initials || '?',
                    category: card.dataset.category
                };
            });
        }

        function applyFilters() {
            const query = document.getElementById('search-input').value.trim().toLowerCase();
            const ranked = rankedPool();
            const inPool = new Set(ranked.map(row => row.card));
            ranked.forEach(row => paintRank(row.card, row.rank));

            let visible = 0;
            document.querySelectorAll('.member-card').forEach(card => {
                const nameMatch = !query || (card.dataset.name || '').includes(query);
                const show = inPool.has(card) && nameMatch;
                card.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            const summary = document.getElementById('summary-text');
            if (query) {
                summary.textContent = isZh() ? ('显示 ' + visible + ' 名') : (visible + ' shown');
            } else {
                const n = ranked.length;
                summary.textContent = isZh()
                    ? (n + peopleWord(n, activeFilter) + '，按 ' + YEAR + ' 年预约次数排名')
                    : (n + ' ' + peopleWord(n, activeFilter) + ' ranked by bookings in ' + YEAR);
            }

            const search = document.getElementById('search-input');
            search.placeholder = isZh() ? search.dataset.phZh : search.dataset.phEn;
            document.getElementById('export-btn').disabled = ranked.length === 0;
            document.getElementById('expand-all-btn').textContent = allExpanded
                ? (isZh() ? '全部收起' : 'Collapse all')
                : (isZh() ? '全部展开' : 'Expand all');
        }

        function refreshLabels() {
            applyFilters();
        }

        function loadDetails(card) {
            if (card.dataset.loaded === '1' || card.dataset.loading === '1') return;
            card.dataset.loading = '1';
            const status = card.querySelector('.detail-status');
            const pills = card.querySelector('.detail-pills');
            fetch('users_bookings_this_year.php?user_id=' + encodeURIComponent(card.dataset.userId), { credentials: 'same-origin' })
                .then(response => response.json())
                .then(data => {
                    if (!data || !data.ok) throw new Error((data && data.error) || 'fail');
                    if (!data.bookings.length) {
                        status.hidden = false;
                        status.textContent = isZh() ? '没有预约。' : 'No bookings.';
                        card.dataset.loaded = '1';
                        return;
                    }
                    status.hidden = true;
                    pills.innerHTML = data.bookings.map(booking => {
                        const pill = booking.attended
                            ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20'
                            : 'bg-slate-800 text-slate-400 border border-slate-700';
                        const check = booking.attended
                            ? '<svg class="w-3 h-3 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>'
                            : '';
                        return '<span class="inline-flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-1 rounded-lg ' + pill + '">'
                            + esc(booking.class_name) + ' <span class="opacity-50">' + esc(booking.date) + '</span>' + check + '</span>';
                    }).join('');
                    card.dataset.loaded = '1';
                })
                .catch(() => {
                    status.hidden = false;
                    status.textContent = isZh() ? '无法加载课程。' : 'Could not load classes.';
                })
                .finally(() => {
                    card.dataset.loading = '0';
                });
        }

        function toggleCard(card) {
            const opening = !card.querySelector('.detail-panel').classList.contains('open');
            card.querySelector('.detail-panel').classList.toggle('open');
            card.querySelector('.chevron').classList.toggle('open');
            if (opening) loadDetails(card);
        }

        document.getElementById('member-list').addEventListener('click', (event) => {
            const row = event.target.closest('.member-row');
            if (!row) return;
            toggleCard(row.closest('.member-card'));
        });

        document.getElementById('expand-all-btn').addEventListener('click', () => {
            allExpanded = !allExpanded;
            document.querySelectorAll('.member-card').forEach(card => {
                if (card.style.display === 'none') return;
                card.querySelector('.detail-panel').classList.toggle('open', allExpanded);
                card.querySelector('.chevron').classList.toggle('open', allExpanded);
                if (allExpanded) loadDetails(card);
            });
            applyFilters();
        });

        document.querySelectorAll('.filter-btn[data-filter]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.filter-btn[data-filter]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeFilter = btn.dataset.filter;
                allExpanded = false;
                document.querySelectorAll('.member-card').forEach(card => {
                    card.querySelector('.detail-panel').classList.remove('open');
                    card.querySelector('.chevron').classList.remove('open');
                });
                applyFilters();
            });
        });

        document.getElementById('search-input').addEventListener('input', applyFilters);

        function esc(value) {
            return String(value).replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        function filterTitle() {
            if (activeFilter === 'kids') return isZh() ? '儿童' : 'Kids';
            if (activeFilter === 'adult') return isZh() ? '成人' : 'Adults';
            return isZh() ? '全部会员' : 'All members';
        }

        function groupLabel(category) {
            return category === 'kids' ? (isZh() ? '儿童' : 'Kids') : (isZh() ? '成人' : 'Adult');
        }

        function buildPrintHtml(rows) {
            const zh = isZh();
            const title = 'Catch JJ ' + YEAR + ' ' + (zh ? '预约排行榜前十名' : 'top 10 bookings') + ' — ' + filterTitle();
            const heading = zh ? (YEAR + ' 年预约排行榜') : (YEAR + ' Booking Leaderboard');
            const sub = (zh ? '前十名 · ' : 'Top 10 · ') + filterTitle();
            const note = zh
                ? '会员类型为 child 或 both 的计入儿童，其余计入成人。'
                : 'Child and both count as kids. Every other member type counts as an adult.';
            const bookingsWord = zh ? '次预约' : 'bookings';
            const saveLabel = zh ? '另存为 PDF' : 'Save as PDF';
            const saveHint = zh ? '在打印窗口的目标打印机中选择“另存为 PDF”。' : 'In the print dialog, choose Save as PDF as the printer.';
            const body = rows.map(row => {
                const tone = row.rank === 1 ? 'gold' : row.rank === 2 ? 'silver' : row.rank === 3 ? 'bronze' : '';
                const face = row.photo
                    ? '<img src="' + esc(row.photo) + '" alt="" data-initials="' + esc(row.initials) + '" onerror="var s=document.createElement(\'span\');s.className=\'avatar fallback\';s.textContent=this.dataset.initials;this.replaceWith(s);">'
                    : '<span class="avatar fallback">' + esc(row.initials) + '</span>';
                return '<li class="row ' + tone + '">'
                    + '<div class="place">' + esc(ordinal(row.rank)) + '</div>'
                    + face
                    + '<div class="who"><div class="name">' + esc(row.name) + '</div><div class="meta">' + esc(groupLabel(row.category)) + '</div></div>'
                    + '<div class="score"><strong>' + row.count + '</strong><span>' + bookingsWord + '</span></div>'
                    + '</li>';
            }).join('');

            return '<!DOCTYPE html><html lang="' + (zh ? 'zh' : 'en') + '"><head><meta charset="UTF-8">'
                + '<base href="' + esc(location.href) + '">'
                + '<title>' + esc(title) + '</title>'
                + '<style>'
                + '@page{size:A4;margin:14mm}'
                + 'body{margin:0;background:#e7ece9;color:#203731;font-family:"Segoe UI","Microsoft JhengHei","PingFang TC",sans-serif}'
                + '.toolbar{position:sticky;top:0;display:flex;justify-content:space-between;gap:12px;align-items:center;padding:12px 16px;background:#203731;color:#fff}'
                + '.toolbar button{background:#FFB612;color:#203731;border:0;border-radius:8px;font-weight:700;padding:8px 14px;cursor:pointer}'
                + '.toolbar p{margin:0;font-size:13px;color:#d5ddd9}'
                + '.sheet{max-width:760px;margin:24px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(32,55,49,.12)}'
                + '.head{display:flex;gap:16px;align-items:center;padding:22px 28px;background:#203731;color:#fff}'
                + '.head img{width:52px;height:52px;object-fit:contain;background:#fff;border-radius:10px}'
                + '.kicker{margin:0;color:#FFB612;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}'
                + 'h1{margin:2px 0 0;font-size:22px}'
                + '.sub{margin:4px 0 0;color:#d5ddd9;font-size:14px}'
                + '.note{margin:0;padding:10px 28px;background:#fff8e8;color:#6b5420;font-size:12px}'
                + 'ol{list-style:none;margin:0;padding:8px 0 16px}'
                + '.row{display:flex;align-items:center;gap:14px;padding:10px 28px}'
                + '.row + .row{border-top:1px solid #e7ece9}'
                + '.gold{background:#fff8e8}.silver{background:#f7f8f8}.bronze{background:#fff4ec}'
                + '.place{width:72px;font-weight:800;font-size:16px;flex-shrink:0}'
                + '.gold .place{color:#a16207}.silver .place{color:#475569}.bronze .place{color:#c2410c}'
                + '.row img,.avatar{width:46px;height:46px;border-radius:999px;object-fit:cover;background:#e7ece9;flex-shrink:0}'
                + '.fallback{display:flex;align-items:center;justify-content:center;font-weight:700;color:#203731}'
                + '.who{flex:1;min-width:0}.name{font-weight:700;font-size:16px}.meta{color:#60746c;font-size:12px;margin-top:2px}'
                + '.score{text-align:right}.score strong{display:block;font-size:22px;line-height:1}.score span{color:#60746c;font-size:11px}'
                + '@media print{body{background:#fff}.toolbar{display:none}.sheet{margin:0;box-shadow:none;border-radius:0;max-width:none}}'
                + '</style></head><body>'
                + '<div class="toolbar"><p>' + esc(saveHint) + '</p><button type="button" onclick="window.print()">' + esc(saveLabel) + '</button></div>'
                + '<article class="sheet"><header class="head"><img src="../images/logo-256.png" alt="" onerror="this.style.display=\'none\'"><div>'
                + '<p class="kicker">Catch Jiu Jitsu</p><h1>' + esc(heading) + '</h1><p class="sub">' + esc(sub) + '</p></div></header>'
                + '<p class="note">' + esc(note) + '</p><ol>' + body + '</ol></article>'
                + '</body></html>';
        }

        function exportTopTen() {
            const rows = rankedPool().slice(0, 10);
            if (!rows.length) return;
            const popup = window.open('', '_blank');
            if (!popup) return;
            popup.document.open();
            popup.document.write(buildPrintHtml(rows));
            popup.document.close();
            const finish = () => {
                if (popup.__printed) return;
                popup.__printed = true;
                popup.focus();
                popup.print();
            };
            const imgs = Array.from(popup.document.images || []);
            let left = imgs.length;
            if (!left) {
                setTimeout(finish, 200);
                return;
            }
            const tick = () => { if (--left <= 0) setTimeout(finish, 200); };
            imgs.forEach(img => {
                if (img.complete) tick();
                else {
                    img.addEventListener('load', tick);
                    img.addEventListener('error', tick);
                }
            });
            setTimeout(finish, 4000);
        }

        document.getElementById('export-btn').addEventListener('click', exportTopTen);
    </script>
<script src="admin_i18n.js"></script>
<script>applyFilters();</script>
</body>
</html>
