<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(['admin']);

// ── AJAX search — handled inside the same file to avoid mixed-content issues ──
if (isset($_GET['ajax']) && $_GET['ajax'] === 'search') {
    ob_start();
    header('Content-Type: application/json; charset=utf-8');
    $q = trim($_GET['q'] ?? '');
    if (strlen($q) < 1) { ob_end_clean(); echo json_encode([]); exit; }
    $like = '%' . $q . '%';
    $sql  = "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.member_type, u.belt_color, u.profile_picture_url
             FROM users u
             WHERE (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
             ORDER BY u.last_name, u.first_name LIMIT 12";
    $users = [];
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) $users[] = $row;
        mysqli_stmt_close($stmt);
    }
    mysqli_close($link);
    ob_end_clean();
    echo json_encode($users);
    exit;
}

$admin_name = $_SESSION['full_name'] ?? 'Admin';
mysqli_close($link);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View As — Catch Jiu Jitsu Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #08080a; color: #e2e8f0; min-height: 100vh; }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #111115; }
        ::-webkit-scrollbar-thumb { background: #2d2d3a; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #7c3aed; }

        .top-nav { background: rgba(8,8,10,0.95); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.06); }
        .dark-card { background: #111115; border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; }
        .dark-input { background: #0e0e12; border: 1px solid rgba(255,255,255,0.10); color: #e2e8f0; border-radius: 10px; padding: 10px 14px; font-size: 14px; outline: none; transition: border-color .15s, box-shadow .15s; width: 100%; }
        .dark-input:focus { border-color: #7c3aed; box-shadow: 0 0 0 3px rgba(124,58,237,0.15); }
        .dark-input::placeholder { color: #4b5563; }

        .btn-primary { background: #7c3aed; color: #fff; border: none; border-radius: 10px; padding: 11px 24px; font-size: 14px; font-weight: 600; cursor: pointer; transition: background .15s, transform .1s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary:hover { background: #6d28d9; }
        .btn-primary:active { transform: scale(0.98); }
        .btn-primary:disabled { background: #3b2f5e; color: #6b5fa0; cursor: not-allowed; }

        .btn-ghost { background: rgba(255,255,255,0.05); color: #94a3b8; border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 7px 16px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all .15s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn-ghost:hover { background: rgba(255,255,255,0.09); color: #e2e8f0; }

        /* Search dropdown */
        .search-wrap { position: relative; }
        .search-dropdown { position: absolute; top: calc(100% + 6px); left: 0; right: 0; background: #14141a; border: 1px solid rgba(255,255,255,0.10); border-radius: 12px; z-index: 50; max-height: 340px; overflow-y: auto; box-shadow: 0 16px 48px rgba(0,0,0,0.6); display: none; }
        .search-dropdown.open { display: block; }
        .search-result-item { display: flex; align-items: center; gap: 12px; padding: 10px 14px; cursor: pointer; transition: background .12s; border-bottom: 1px solid rgba(255,255,255,0.04); }
        .search-result-item:last-child { border-bottom: none; }
        .search-result-item:hover, .search-result-item.focused { background: rgba(124,58,237,0.12); }
        .result-avatar { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #1a1a2e; }
        .result-avatar-fallback { width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg,#4c1d95,#7c3aed); display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; color: #fff; }
        .result-name { font-size: 14px; font-weight: 600; color: #e2e8f0; }
        .result-meta { font-size: 12px; color: #64748b; margin-top: 1px; }
        .search-empty { padding: 20px; text-align: center; color: #4b5563; font-size: 13px; }

        /* Role / type badges */
        .badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .badge-member  { background: rgba(124,58,237,0.15); color: #a78bfa; }
        .badge-coach   { background: rgba(6,182,212,0.15);  color: #22d3ee; }
        .badge-admin   { background: rgba(239,68,68,0.15);  color: #f87171; }
        .badge-parent  { background: rgba(16,185,129,0.15); color: #34d399; }
        .badge-adult   { background: rgba(59,130,246,0.15); color: #60a5fa; }
        .badge-child   { background: rgba(245,158,11,0.15); color: #fbbf24; }
        .badge-student { background: rgba(16,185,129,0.15); color: #34d399; }

        /* Belt dot */
        .belt-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 4px; }
        .belt-white  { background: #e5e7eb; border: 1px solid #9ca3af; }
        .belt-yellow { background: #fbbf24; }
        .belt-orange { background: #f97316; }
        .belt-green  { background: #22c55e; }
        .belt-blue   { background: #3b82f6; }
        .belt-grey, .belt-gray { background: #9ca3af; }
        .belt-purple { background: #a855f7; }
        .belt-brown  { background: #92400e; }
        .belt-black  { background: #1f2937; border: 1px solid #4b5563; }

        /* Selected user card */
        .selected-card { background: rgba(124,58,237,0.08); border: 1px solid rgba(124,58,237,0.25); border-radius: 14px; padding: 20px 24px; display: flex; align-items: center; gap: 18px; }
        .selected-avatar { width: 60px; height: 60px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #1a1a2e; border: 2px solid rgba(124,58,237,0.4); }
        .selected-avatar-fallback { width: 60px; height: 60px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg,#4c1d95,#7c3aed); display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800; color: #fff; border: 2px solid rgba(124,58,237,0.4); }

        /* Animated indicator */
        @keyframes pulse-ring { 0%,100%{opacity:.6;transform:scale(1)} 50%{opacity:1;transform:scale(1.05)} }
        .live-dot { width: 8px; height: 8px; border-radius: 50%; background: #a78bfa; display: inline-block; animation: pulse-ring 2s ease-in-out infinite; }

        /* Recent list */
        .recent-item { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: 10px; cursor: pointer; transition: background .12s; }
        .recent-item:hover { background: rgba(255,255,255,0.04); }
        .recent-item-avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; flex-shrink: 0; background: #1a1a2e; }
        .recent-item-avatar-fallback { width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg,#4c1d95,#7c3aed); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; color: #fff; }

        .spinner { display: inline-block; width: 18px; height: 18px; border: 2px solid rgba(255,255,255,0.15); border-top-color: #a78bfa; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>

<!-- TOP NAV -->
<nav class="top-nav sticky top-0 z-30 px-6 py-3.5 flex items-center justify-between">
    <div class="flex items-center gap-4">
        <a href="admin_dashboard.php" class="btn-ghost">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span data-en="Dashboard" data-zh="仪表盘">Dashboard</span>
        </a>
        <div class="h-5 w-px bg-white/10"></div>
        <div class="flex items-center gap-2.5">
            <div class="w-7 h-7 rounded-lg bg-purple-600/20 border border-purple-500/30 flex items-center justify-center">
                <i class="fa-solid fa-eye text-purple-400 text-xs"></i>
            </div>
            <span class="text-sm font-semibold text-slate-200" data-en="View As" data-zh="以成员视角查看">View As</span>
        </div>
    </div>
    <div class="flex items-center gap-3 text-sm text-slate-500">
        <button onclick="CatchI18n.toggle()" class="i18n-toggle-btn btn-ghost btn-sm">中文</button>
        <i class="fa-solid fa-user-shield text-slate-600"></i>
        <span><?php echo htmlspecialchars($admin_name); ?></span>
    </div>
</nav>

<!-- PAGE CONTENT -->
<div class="max-w-2xl mx-auto px-4 py-10">

    <!-- Header -->
    <div class="mb-8">
        <div class="flex items-center gap-3 mb-2">
            <div class="w-10 h-10 rounded-xl bg-purple-600/20 border border-purple-500/25 flex items-center justify-center">
                <i class="fa-solid fa-masks-theater text-purple-400"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-100" data-en="View As Member" data-zh="以会员视角查看">View As Member</h1>
        </div>
        <p class="text-sm text-slate-500 ml-13 pl-0.5" data-en="Search for any member and load their dashboard exactly as they see it. Your admin session is saved and restored when you exit." data-zh="搜索任意会员，以其视角加载仪表盘。退出时管理员会话将自动恢复。">Search for any member and load their dashboard exactly as they see it. Your admin session is saved and restored when you exit.</p>
    </div>

    <!-- Error message -->
    <?php if (isset($_GET['error'])): ?>
    <div class="mb-5 flex items-center gap-3 px-4 py-3 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm">
        <i class="fa-solid fa-triangle-exclamation flex-shrink-0"></i>
        <?php
        $err = $_GET['error'];
        if ($err === 'not_found') echo 'Member not found.';
        elseif ($err === 'invalid') echo 'Invalid member selected.';
        else echo 'An error occurred. Please try again.';
        ?>
    </div>
    <?php endif; ?>

    <!-- Search Card -->
    <div class="dark-card p-6 mb-5">
        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">
            <i class="fa-solid fa-magnifying-glass mr-1.5"></i>Search Member
        </label>

        <div class="search-wrap" id="searchWrap">
            <div class="relative">
                <input
                    type="text"
                    id="searchInput"
                    class="dark-input pr-10"
                    placeholder="Type a name or email…"
                    autocomplete="off"
                    spellcheck="false"
                >
                <div id="searchSpinner" class="absolute right-3 top-1/2 -translate-y-1/2 hidden">
                    <div class="spinner"></div>
                </div>
            </div>
            <div class="search-dropdown" id="searchDropdown" role="listbox"></div>
        </div>
    </div>

    <!-- Selected User Card -->
    <div id="selectedCard" class="dark-card p-6 mb-5 hidden">
        <div class="flex items-center gap-2 mb-4">
            <div class="live-dot"></div>
            <span class="text-xs font-semibold text-purple-400 uppercase tracking-wider">Selected Member</span>
        </div>
        <div class="selected-card">
            <div id="selectedAvatar"></div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap mb-1">
                    <span id="selectedName" class="text-lg font-bold text-slate-100 truncate"></span>
                    <span id="selectedRoleBadge" class="badge"></span>
                    <span id="selectedTypeBadge" class="badge"></span>
                </div>
                <div class="text-sm text-slate-500" id="selectedEmail"></div>
                <div class="flex items-center gap-1.5 mt-1.5" id="selectedBelt"></div>
            </div>
            <button id="viewBtn" class="btn-primary flex-shrink-0" onclick="launchViewAs()">
                <i class="fa-solid fa-eye"></i>
                View Dashboard
            </button>
        </div>
        <p class="text-xs text-slate-600 mt-3">
            <i class="fa-solid fa-circle-info mr-1"></i>
            You will be taken to their dashboard. A banner at the top will let you exit back to admin at any time.
        </p>
    </div>

    <!-- How it works -->
    <div class="dark-card p-5">
        <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-4">How it works</h3>
        <div class="space-y-3">
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 rounded-full bg-purple-600/20 border border-purple-500/30 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-purple-400">1</span>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-300">Search for a member</div>
                    <div class="text-xs text-slate-600 mt-0.5">Type a name or email to find the member you want to inspect.</div>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 rounded-full bg-purple-600/20 border border-purple-500/30 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-purple-400">2</span>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-300">Click View Dashboard</div>
                    <div class="text-xs text-slate-600 mt-0.5">Their dashboard loads exactly as they see it — real data, real state.</div>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <div class="w-6 h-6 rounded-full bg-purple-600/20 border border-purple-500/30 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-purple-400">3</span>
                </div>
                <div>
                    <div class="text-sm font-medium text-slate-300">Exit via the admin banner</div>
                    <div class="text-xs text-slate-600 mt-0.5">A purple banner appears at the top of their dashboard. Click <strong class="text-slate-400">Exit View As</strong> to return here instantly.</div>
                </div>
            </div>
        </div>
    </div>

</div><!-- /max-w -->

<script>
let selectedUser = null;
let searchTimeout = null;

const searchInput   = document.getElementById('searchInput');
const searchDropdown = document.getElementById('searchDropdown');
const searchSpinner  = document.getElementById('searchSpinner');
const selectedCard   = document.getElementById('selectedCard');

// ── Search ──────────────────────────────────────────────────────────────────
searchInput.addEventListener('input', () => {
    const q = searchInput.value.trim();
    clearTimeout(searchTimeout);
    if (q.length < 1) {
        closeDropdown();
        return;
    }
    searchTimeout = setTimeout(() => runSearch(q), 250);
});

searchInput.addEventListener('keydown', e => {
    const items = searchDropdown.querySelectorAll('.search-result-item');
    const focused = searchDropdown.querySelector('.search-result-item.focused');
    let idx = Array.from(items).indexOf(focused);
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (idx < items.length - 1) { items[idx]?.classList.remove('focused'); items[idx+1]?.classList.add('focused'); items[idx+1]?.scrollIntoView({block:'nearest'}); }
        else if (idx === -1 && items.length) { items[0].classList.add('focused'); items[0].scrollIntoView({block:'nearest'}); }
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (idx > 0) { items[idx]?.classList.remove('focused'); items[idx-1]?.classList.add('focused'); items[idx-1]?.scrollIntoView({block:'nearest'}); }
    } else if (e.key === 'Enter') {
        if (focused) { focused.click(); }
    } else if (e.key === 'Escape') {
        closeDropdown();
    }
});

document.addEventListener('click', e => {
    if (!document.getElementById('searchWrap').contains(e.target)) closeDropdown();
});

async function runSearch(q) {
    searchSpinner.classList.remove('hidden');
    try {
        const res  = await fetch(`${window.location.pathname}?ajax=search&q=${encodeURIComponent(q)}`, { credentials: 'same-origin' });
        if (res.status === 403) {
            searchDropdown.innerHTML = '<div class="search-empty"><i class="fa-solid fa-lock mb-2 block text-2xl text-slate-700"></i>Session expired — please reload the page</div>';
            searchDropdown.classList.add('open');
            return;
        }
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch {
            console.error('Search response was not JSON:', text.slice(0, 300));
            searchDropdown.innerHTML = '<div class="search-empty">Search unavailable — check the console for details</div>';
            searchDropdown.classList.add('open');
            return;
        }
        if (data.error) {
            searchDropdown.innerHTML = `<div class="search-empty">${escHtml(data.error)}</div>`;
            searchDropdown.classList.add('open');
            return;
        }
        renderDropdown(data);
    } catch (err) {
        console.error('Search fetch error:', err);
        searchDropdown.innerHTML = '<div class="search-empty">Network error — try again</div>';
        searchDropdown.classList.add('open');
    } finally {
        searchSpinner.classList.add('hidden');
    }
}

function renderDropdown(users) {
    if (!users.length) {
        searchDropdown.innerHTML = '<div class="search-empty"><i class="fa-solid fa-user-slash mb-2 block text-2xl text-slate-700"></i>No members found</div>';
        searchDropdown.classList.add('open');
        return;
    }
    searchDropdown.innerHTML = users.map(u => {
        const initials = ((u.first_name?.[0] ?? '') + (u.last_name?.[0] ?? '')).toUpperCase();
        const avatarHtml = u.profile_picture_url
            ? `<img src="${escHtml(u.profile_picture_url)}" class="result-avatar" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">`
            : '';
        const fallbackStyle = u.profile_picture_url ? 'display:none' : '';
        const belt = (u.belt_color || '').toLowerCase();
        const beltDot = belt ? `<span class="belt-dot belt-${belt}"></span><span style="font-size:11px;color:#64748b">${escHtml(u.belt_color)}</span>` : '';
        const roleClass = `badge-${escHtml(u.role)}`;
        const typeClass = u.member_type ? `badge-${escHtml(u.member_type)}` : '';
        return `<div class="search-result-item" onclick="selectUser(${JSON.stringify(u).replace(/"/g,'&quot;')})" role="option">
            ${avatarHtml}
            <div class="result-avatar-fallback" style="${fallbackStyle}">${initials}</div>
            <div class="flex-1 min-w-0">
                <div class="result-name">${escHtml(u.first_name)} ${escHtml(u.last_name)}</div>
                <div class="result-meta">${escHtml(u.email)}${beltDot ? ' &middot; ' + beltDot : ''}</div>
            </div>
            <div class="flex gap-1 flex-shrink-0">
                <span class="badge ${roleClass}">${escHtml(u.role)}</span>
                ${u.member_type ? `<span class="badge ${typeClass}">${escHtml(u.member_type)}</span>` : ''}
            </div>
        </div>`;
    }).join('');
    searchDropdown.classList.add('open');
}

function closeDropdown() {
    searchDropdown.classList.remove('open');
}

// ── Select user ─────────────────────────────────────────────────────────────
function selectUser(u) {
    selectedUser = u;
    closeDropdown();
    searchInput.value = u.first_name + ' ' + u.last_name;

    const initials = ((u.first_name?.[0] ?? '') + (u.last_name?.[0] ?? '')).toUpperCase();
    const avatarEl = document.getElementById('selectedAvatar');

    if (u.profile_picture_url) {
        avatarEl.innerHTML = `<img src="${escHtml(u.profile_picture_url)}" class="selected-avatar" alt="" onerror="this.outerHTML='<div class=selected-avatar-fallback>${initials}</div>'">`;
    } else {
        avatarEl.innerHTML = `<div class="selected-avatar-fallback">${initials}</div>`;
    }

    document.getElementById('selectedName').textContent  = u.first_name + ' ' + u.last_name;
    document.getElementById('selectedEmail').textContent = u.email;

    const roleBadge = document.getElementById('selectedRoleBadge');
    roleBadge.className = `badge badge-${u.role}`;
    roleBadge.textContent = u.role;

    const typeBadge = document.getElementById('selectedTypeBadge');
    if (u.member_type) {
        typeBadge.className = `badge badge-${u.member_type}`;
        typeBadge.textContent = u.member_type;
        typeBadge.style.display = '';
    } else {
        typeBadge.style.display = 'none';
    }

    const belt = (u.belt_color || '').toLowerCase();
    document.getElementById('selectedBelt').innerHTML = belt
        ? `<span class="belt-dot belt-${belt}"></span><span class="text-xs text-slate-500">${escHtml(u.belt_color)} Belt</span>`
        : '';

    selectedCard.classList.remove('hidden');
    selectedCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ── Launch ───────────────────────────────────────────────────────────────────
function launchViewAs() {
    if (!selectedUser) return;
    const btn = document.getElementById('viewBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Loading…';
    window.location.href = `view_as_handler.php?action=start&user_id=${selectedUser.id}`;
}

// ── Util ─────────────────────────────────────────────────────────────────────
function escHtml(str) {
    if (str == null) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
<script src="admin_i18n.js"></script>
</body>
</html>
