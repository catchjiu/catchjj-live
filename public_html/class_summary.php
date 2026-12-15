<?php
/**
 * Class Summary — browse/search coaches' summaries of classes.
 * Members see their age group (child + "both" = kids classes, everyone else = adult classes);
 * coaches and admins see every class. Parents can pass ?id=<child_id>.
 */

date_default_timezone_set('Asia/Taipei');

require_once "session_middleware.php";
require_once "db_config.php";
require_once __DIR__ . '/includes/class_summary_helpers.php';

ensureSessionStarted();

if (is_readable(__DIR__ . '/includes/member_lang_helpers.php')) {
    require_once __DIR__ . '/includes/member_lang_helpers.php';
} else {
    function normalize_member_lang($lang) { return in_array($lang, ['en', 'zh', 'ja'], true) ? $lang : 'en'; }
    function member_lang_html_attr($lang) { return $lang === 'zh' ? 'zh-Hant' : ($lang === 'ja' ? 'ja' : 'en'); }
    function fetch_member_default_language($link, $user_id) { return 'en'; }
    function member_lang_script_tags() { return ''; }
}

requireLogin();

$user_role = getCurrentUserRole();
$viewer_id = (int) getCurrentUserId();
$member_id = $viewer_id;
$dashboard_link = $user_role === 'parent' ? 'parents_dashboard.php' : 'dashboard.php';

if ($user_role === 'parent' && isset($_GET['id'])) {
    $child_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($child_id) {
        $stmt = mysqli_prepare($link, "SELECT id FROM users WHERE id = ? AND parent_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $child_id, $viewer_id);
        mysqli_stmt_execute($stmt);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $member_id = $child_id;
            $dashboard_link = "manage_child.php?id=" . $child_id;
        }
        mysqli_stmt_close($stmt);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'search_class_summaries') {
    validateSessionForAjax();
    header('Content-Type: application/json');

    try {
        $class_ids = null;
        $audience = 'all';
        if (!in_array($user_role, ['coach', 'admin'], true)) {
            $member_type = '';
            $stmt = mysqli_prepare($link, "SELECT member_type FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $member_id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if ($row) {
                $member_type = (string) $row['member_type'];
            }
            $audience = classSummaryMemberAudience($member_type);
            $class_ids = classSummaryVisibleClassIds($link, $audience);
        }
            $month = trim((string)($_POST['month'] ?? ''));
            if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = '';
            }
            $filter_class = (int)($_POST['class_id'] ?? 0);
            if ($filter_class > 0) {
                $class_ids = $class_ids === null ? [$filter_class] : array_values(array_intersect($class_ids, [$filter_class]));
            }
            $results = classSummarySearch($link, $_POST['q'] ?? '', 200, $class_ids, $month);
            echo json_encode(['success' => true, 'audience' => $audience, 'month' => $month, 'results' => $results], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        error_log('class_summary.php: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to load class summaries.']);
    }
    exit;
}

$member_default_lang = 'en';
try {
    if (isset($_SESSION['lang']) && $_SESSION['lang'] !== '') {
        $member_default_lang = function_exists('normalize_member_lang') ? normalize_member_lang($_SESSION['lang']) : $_SESSION['lang'];
    } elseif ($member_id > 0 && function_exists('fetch_member_default_language')) {
        $member_default_lang = fetch_member_default_language($link, $member_id);
    }
} catch (Throwable $e) {
    error_log('class_summary.php lang: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(member_lang_html_attr($member_default_lang), ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>Class Summary &mdash; Catch Jiu-Jitsu</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        tailwind.config = {
            theme: { extend: { colors: { accent: { DEFAULT: '#e11d48', dark: '#9f1239' } }, fontFamily: { sans: ['Inter','system-ui','sans-serif'] } } }
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { -webkit-font-smoothing: antialiased; }
        body { font-family: 'Inter', sans-serif; background: #07070f; color: #e2e2f0; min-height: 100vh; }
        .dash-card {
            background: linear-gradient(135deg, #0e0e21 0%, #0a0a18 100%);
            border: 1px solid #1c1c32; border-radius: 1rem;
        }
        .field-input {
            width: 100%; padding: 0.625rem 0.875rem; border-radius: 0.625rem;
            background: #0a0a18; border: 1px solid #2a2a45; color: #e2e2f0;
            font-size: 0.875rem; transition: border-color 0.15s; outline: none;
        }
        .field-input:focus { border-color: rgba(225,29,72,0.5); box-shadow: 0 0 0 2px rgba(225,29,72,0.12); }
        .loader {
            width: 32px; height: 32px; border: 3px solid #1c1c32;
            border-top-color: #e11d48; border-radius: 50%;
            animation: spin 0.8s linear infinite; margin: 2rem auto;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        details > summary::-webkit-details-marker { display: none; }
        .nav-chip {
            flex-shrink: 0; padding: 0.35rem 0.7rem; border-radius: 999px;
            font-size: 0.7rem; font-weight: 600; border: 1px solid #2a2a45;
            background: #0a0a18; color: #8b8ba3; white-space: nowrap;
        }
        .nav-chip.active { border-color: rgba(225,29,72,0.45); background: rgba(225,29,72,0.12); color: #fda4af; }
        .date-heading { font-size: 0.7rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #55556f; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
    </style>
</head>
<body>

    <header class="sticky top-0 z-20 flex items-center justify-between px-4 sm:px-6 py-3 border-b border-slate-800/60" style="background:rgba(7,7,15,0.92);backdrop-filter:blur(14px);">
        <div class="flex items-center gap-3">
            <a href="<?php echo htmlspecialchars($dashboard_link, ENT_QUOTES, 'UTF-8'); ?>" class="flex items-center gap-2 p-2 rounded-lg text-slate-500 hover:text-slate-200 hover:bg-slate-800 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h1 class="text-sm font-semibold text-slate-200 lang" data-lang-en="Class Summary" data-lang-zh="課程總結">Class Summary</h1>
                <p id="library-audience" class="text-xs text-slate-600"></p>
            </div>
        </div>
        <div class="flex items-center gap-1 text-xs text-slate-600">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/></svg>
            <button id="lang-en-desktop" class="font-bold text-accent px-1">EN</button>
            <span class="text-slate-700">|</span>
            <button id="lang-zh-desktop" class="text-slate-500 hover:text-slate-300 px-1">中文</button>
            <a href="training_log.php<?php echo $member_id !== $viewer_id ? '?id=' . (int)$member_id : ''; ?>"
               class="ml-2 text-xs font-semibold px-2.5 py-1.5 rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200 hover:border-slate-600 transition lang"
               data-lang-en="Training Log" data-lang-zh="訓練日誌">Training Log</a>
        </div>
    </header>

    <main class="p-4 sm:p-6 max-w-3xl mx-auto">
        <div class="dash-card p-5">
            <div class="relative mb-3">
                <input id="library-search" type="search" autocomplete="off" class="field-input pr-9" placeholder="Search techniques, tags, class…">
                <button id="library-search-clear" type="button" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-md text-slate-500 hover:text-slate-200">&times;</button>
            </div>
            <div class="flex items-center gap-2 mb-3">
                <button id="month-prev" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200">‹</button>
                <button id="month-label" type="button" class="flex-1 text-sm font-semibold text-slate-200 py-1.5 rounded-lg hover:bg-slate-800/60"></button>
                <button id="month-next" type="button" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-800 text-slate-400 hover:text-slate-200">›</button>
                <button id="month-all" type="button" class="nav-chip lang" data-lang-en="All" data-lang-zh="全部">All</button>
            </div>
            <input id="month-picker" type="month" class="sr-only" tabindex="-1">
            <div id="class-chips" class="flex gap-1.5 overflow-x-auto no-scrollbar pb-2 mb-1"></div>
            <p id="library-count" class="text-[11px] text-slate-600 mb-3"></p>
            <div id="library-list">
                <div class="loader"></div>
            </div>
        </div>
    </main>

    <?php echo member_lang_script_tags(); ?>
    <script>window.__memberDefaultLang = <?php echo json_encode($member_default_lang); ?>;</script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const libraryList   = document.getElementById('library-list');
        const librarySearch = document.getElementById('library-search');
        const searchClear   = document.getElementById('library-search-clear');
        const monthLabel    = document.getElementById('month-label');
        const monthPicker   = document.getElementById('month-picker');
        const monthAllBtn   = document.getElementById('month-all');
        const classChips    = document.getElementById('class-chips');
        let currentLang = MemberLang.resolveCurrentLang();
        let libraryTimer = null;
        let libraryRequest = 0;
        let selectedMonth = new Date().toISOString().slice(0, 7);
        let selectedClassId = '';
        let cachedResults = [];

        function escHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }
        function shiftMonth(ym, delta) {
            const [y, m] = ym.split('-').map(Number);
            const d = new Date(y, m - 1 + delta, 1);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
        }
        function monthTitle(ym) {
            if (!ym) return currentLang === 'zh' ? '全部月份' : 'All months';
            const [y, m] = ym.split('-').map(Number);
            return new Date(y, m - 1, 1).toLocaleDateString(currentLang === 'zh' ? 'zh-Hant' : 'en', { month: 'long', year: 'numeric' });
        }
        function formatDay(iso) {
            const d = new Date(iso + 'T00:00:00');
            return d.toLocaleDateString(currentLang === 'zh' ? 'zh-Hant' : 'en', { weekday: 'short', month: 'short', day: 'numeric' });
        }

        function updateLanguage() {
            currentLang = MemberLang.updateLanguage({
                dashboardToggle: true,
                enSelectors: ['#lang-en-desktop'],
                zhSelectors: ['#lang-zh-desktop']
            });
        }
        MemberLang.init({
            dashboardToggle: true,
            enSelectors: ['#lang-en-desktop'],
            zhSelectors: ['#lang-zh-desktop'],
            onUpdate: function(lang) { currentLang = lang; renderMonthLabel(); renderLibrary(); }
        });
        currentLang = MemberLang.currentLang;
        document.getElementById('lang-en-desktop').addEventListener('click', () => { updateLanguage(); renderLibrary(); });
        document.getElementById('lang-zh-desktop').addEventListener('click', () => { updateLanguage(); renderLibrary(); });

        function renderMonthLabel() {
            monthLabel.textContent = monthTitle(selectedMonth);
            monthAllBtn.classList.toggle('active', !selectedMonth);
            monthPicker.value = selectedMonth || '';
        }

        async function apiCall(action, formData) {
            formData.append('action', action);
            try {
                const fetchUrl = window.location.pathname + window.location.search;
                const response = await fetch(fetchUrl, { method: 'POST', body: formData });
                return await response.json();
            } catch (error) {
                console.error('API Call Error:', error);
                return { success: false, message: 'A network error occurred.' };
            }
        }

        async function loadLibrary() {
            const q = librarySearch.value.trim();
            const requestId = ++libraryRequest;
            const zh = currentLang === 'zh';
            librarySearch.placeholder = zh ? '搜尋技術、標籤、課程…' : 'Search techniques, tags, class…';
            searchClear.classList.toggle('hidden', !q);
            renderMonthLabel();

            const fd = new FormData();
            fd.append('q', q);
            fd.append('month', q ? '' : selectedMonth);
            const result = await apiCall('search_class_summaries', fd);
            if (requestId !== libraryRequest) return;

            const audienceText = {
                kids:   ['Kids classes', '兒童課程'],
                adults: ['Adult classes', '成人課程'],
                all:    ['All classes', '所有課程']
            }[result.audience] || ['', ''];
            document.getElementById('library-audience').textContent = zh ? audienceText[1] : audienceText[0];
            cachedResults = result.success ? (result.results || []) : [];
            renderLibrary();
        }

        function renderClassChips() {
            const seen = new Map();
            cachedResults.forEach(r => {
                if (!r.class_id || seen.has(r.class_id)) return;
                seen.set(r.class_id, MemberLang.classDisplayName(r, currentLang) || r.name);
            });
            const zh = currentLang === 'zh';
            const allLabel = zh ? '全部課程' : 'All classes';
            let html = `<button type="button" class="nav-chip ${selectedClassId ? '' : 'active'}" data-class-id="">${escHtml(allLabel)}</button>`;
            seen.forEach((name, id) => {
                html += `<button type="button" class="nav-chip ${String(selectedClassId) === String(id) ? 'active' : ''}" data-class-id="${id}">${escHtml(name)}</button>`;
            });
            classChips.innerHTML = html;
        }

        function renderLibrary() {
            const zh = currentLang === 'zh';
            const q = librarySearch.value.trim();
            renderClassChips();
            const results = selectedClassId
                ? cachedResults.filter(r => String(r.class_id) === String(selectedClassId))
                : cachedResults;
            const countEl = document.getElementById('library-count');
            const searchHint = q ? (zh ? '（搜尋全部月份）' : ' (all months)') : '';
            countEl.textContent = results.length
                ? (zh ? `${results.length} 堂課${searchHint}` : `${results.length} classes${searchHint}`)
                : '';

            if (!results.length) {
                libraryList.innerHTML = `<p class="text-center text-slate-600 text-sm py-10">${escHtml(q
                    ? (zh ? '沒有符合的總結。' : 'No summaries match.')
                    : (zh ? '這個月份尚無課程總結。' : 'No class summaries this month.'))}</p>`;
                updateLanguage();
                return;
            }

            const groups = [];
            results.forEach(r => {
                const last = groups[groups.length - 1];
                if (!last || last.date !== r.session_date) groups.push({ date: r.session_date, items: [r] });
                else last.items.push(r);
            });

            libraryList.innerHTML = groups.map((g, gi) => {
                const cards = g.items.map((r, i) => {
                    const text = zh ? (r.summary_zh || r.summary_en) : (r.summary_en || r.summary_zh);
                    const ownTags = zh ? r.tags_zh : r.tags_en;
                    const tags = ownTags.length ? ownTags : (zh ? r.tags_en : r.tags_zh);
                    const name = MemberLang.classDisplayName(r, currentLang);
                    const lines = String(text || '').split('\n');
                    const headline = tags.length ? lines[0].replace(/^\s*(today|今天|今日|本日)\s*[:：]\s*/i, '') : '';
                    const body = tags.length ? lines.slice(1).join('\n').trim() : text;
                    const chips = tags.map(t =>
                        `<button type="button" class="library-tag text-[11px] font-semibold px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-300 border border-emerald-500/25 hover:bg-emerald-500/20" data-tag="${escHtml(t)}">#${escHtml(t)}</button>`
                    ).join('');
                    const time = String(r.start_time || '').slice(0, 5);
                    return `<details class="mb-2 rounded-xl border border-slate-800 bg-slate-900/40 open:border-slate-700" ${gi === 0 && i === 0 && !q ? 'open' : ''}>
                        <summary class="cursor-pointer list-none p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-100 text-sm">${escHtml(name)}${time ? ` <span class="text-slate-600 font-normal">${escHtml(time)}</span>` : ''}</p>
                                    ${headline ? `<p class="text-xs text-slate-400 mt-0.5">${escHtml(headline)}</p>` : ''}
                                </div>
                            </div>
                            ${chips ? `<div class="flex flex-wrap gap-1 mt-2.5">${chips}</div>` : ''}
                        </summary>
                        <p class="px-4 pb-4 text-sm text-slate-300 whitespace-pre-wrap leading-relaxed">${escHtml(body)}</p>
                    </details>`;
                }).join('');
                return `<div class="mb-5">
                    <p class="date-heading mb-2">${escHtml(formatDay(g.date))}</p>
                    ${cards}
                </div>`;
            }).join('');
            updateLanguage();
        }

        function setSearch(q) {
            librarySearch.value = q;
            loadLibrary();
        }

        librarySearch.addEventListener('input', () => {
            clearTimeout(libraryTimer);
            libraryTimer = setTimeout(loadLibrary, 250);
        });
        searchClear.addEventListener('click', () => setSearch(''));
        document.getElementById('month-prev').addEventListener('click', () => {
            selectedMonth = shiftMonth(selectedMonth || new Date().toISOString().slice(0, 7), -1);
            loadLibrary();
        });
        document.getElementById('month-next').addEventListener('click', () => {
            selectedMonth = shiftMonth(selectedMonth || new Date().toISOString().slice(0, 7), 1);
            loadLibrary();
        });
        monthAllBtn.addEventListener('click', () => {
            selectedMonth = '';
            loadLibrary();
        });
        monthLabel.addEventListener('click', () => {
            if (typeof monthPicker.showPicker === 'function') monthPicker.showPicker();
            else monthPicker.click();
        });
        monthPicker.addEventListener('change', () => {
            if (monthPicker.value) {
                selectedMonth = monthPicker.value;
                loadLibrary();
            }
        });
        classChips.addEventListener('click', e => {
            const chip = e.target.closest('[data-class-id]');
            if (!chip) return;
            selectedClassId = chip.dataset.classId;
            loadLibrary();
        });
        libraryList.addEventListener('click', e => {
            const tag = e.target.closest('.library-tag');
            if (!tag) return;
            e.preventDefault();
            setSearch(tag.dataset.tag);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        loadLibrary();
        updateLanguage();
    });
    </script>
</body>
</html>
