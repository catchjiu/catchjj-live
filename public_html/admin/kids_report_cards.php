<?php
require_once "../db_config.php";
session_start();
require_once "admin_auth.php";
requireAdminAccess(["admin", "coach"]);

$apiUrl = app_path('/api/kids-report-cards.php');
$dashboardUrl = app_path('/admin/admin_dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kids Monthly Reports</title>
    <?php require_once __DIR__ . '/../includes/site_assets.php'; echo cjj_stylesheet_tag(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: Inter, system-ui, sans-serif; }
        .score-btn.is-on { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
            <div>
                <a href="<?php echo htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="text-sm font-semibold text-blue-700 hover:underline" data-en="Back to dashboard" data-zh="返回儀表板">Back to dashboard</a>
                <h1 class="text-2xl font-extrabold mt-1" data-en="Kids monthly reports" data-zh="兒童月報">Kids monthly reports</h1>
            </div>
            <button type="button" id="lang-toggle" class="text-sm font-bold text-slate-600 border border-slate-300 rounded-lg px-3 py-2">中文</button>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-2">
                <button type="button" id="week-prev" class="bg-white border border-slate-300 rounded-lg px-3 py-2 font-bold" data-en="Previous month" data-zh="上個月">Previous month</button>
                <p id="week-label" class="font-bold text-lg min-w-[12rem] text-center"></p>
                <button type="button" id="week-next" class="bg-white border border-slate-300 rounded-lg px-3 py-2 font-bold" data-en="Next month" data-zh="下個月">Next month</button>
            </div>
            <div id="filters" class="flex flex-wrap gap-2"></div>
        </div>

        <p id="page-error" class="hidden mb-4 rounded-lg bg-red-50 text-red-700 px-4 py-3 text-sm"></p>

        <div class="grid grid-cols-1 lg:grid-cols-[320px_minmax(0,1fr)] gap-4 items-start">
            <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div id="roster" class="divide-y divide-slate-100 max-h-[70vh] overflow-y-auto"></div>
            </section>
            <section id="editor" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 min-h-[24rem]"></section>
        </div>
    </main>

    <script>
    const API = <?php echo json_encode($apiUrl, JSON_UNESCAPED_SLASHES); ?>;
    const ui = {
        en: {
            previous: 'Previous month', next: 'Next month', all: 'All', missing: 'Missing', draft: 'Draft', sent: 'Sent',
            emptyRoster: 'No kids booked a kids class this month.',
            pick: 'Choose a child to write their report.',
            closed: 'This child has no kids class booking for this month.',
            notes: 'Notes', notesPh: 'Something specific the family should know…',
            save: 'Save draft', send: 'Send to parents', update: 'Update report',
            booked: 'Booked', checkedIn: 'Checked in', notRated: 'Not rated',
            saved: 'Draft saved', sentOk: 'Report sent to parents',
            confirmSend: 'Send this report card to parents?',
            loading: 'Loading…', required: 'Rate all ten items before sending.'
        },
        zh: {
            previous: '上個月', next: '下個月', all: '全部', missing: '未寫', draft: '草稿', sent: '已送出',
            emptyRoster: '這個月沒有孩子預約兒童課。',
            pick: '選一位孩子來寫月報。',
            closed: '這位孩子這個月沒有兒童課預約。',
            notes: '筆記', notesPh: '想讓家長知道的具體事情…',
            save: '儲存草稿', send: '送給家長', update: '更新月報',
            booked: '已預約', checkedIn: '已簽到', notRated: '未評',
            saved: '草稿已儲存', sentOk: '月報已送給家長',
            confirmSend: '要把這份月報送給家長嗎？',
            loading: '載入中…', required: '送出前請完成十項評分。'
        }
    };

    const state = {
        lang: localStorage.getItem('kidsReportAdminLang') || 'en',
        filter: 'all',
        weekStart: '',
        currentWeek: '',
        weekEnd: '',
        kids: [],
        criteria: [],
        scoreLabels: {},
        selectedId: 0,
        card: null,
        eligible: false,
        scores: {},
        notes: '',
        loading: false
    };

    const $ = id => document.getElementById(id);
    function t(key) { return (ui[state.lang] || ui.en)[key] || ui.en[key] || key; }
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    function labelOf(item) { return state.lang === 'zh' ? (item.zh || item.en) : (item.en || item.zh); }
    function hintOf(item) { return state.lang === 'zh' ? (item.hint_zh || '') : (item.hint_en || ''); }
    function scoreWord(n) {
        if (!n) return t('notRated');
        const row = state.scoreLabels[String(n)] || state.scoreLabels[n];
        return row ? labelOf(row) : String(n);
    }
    function parseDay(iso) {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d);
    }
    function formatWeek(start, end) {
        if (!start || !end) return '';
        const s = parseDay(start);
        const e = parseDay(end);
        const last = new Date(s.getFullYear(), s.getMonth() + 1, 0).getDate();
        const fullMonth = s.getDate() === 1 && s.getFullYear() === e.getFullYear() && s.getMonth() === e.getMonth() && e.getDate() === last;
        if (fullMonth) {
            if (state.lang === 'zh') return `${s.getFullYear()}年${s.getMonth() + 1}月`;
            const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            return `${months[s.getMonth()]} ${s.getFullYear()}`;
        }
        if (state.lang === 'zh') {
            return `${s.getMonth() + 1}月${s.getDate()}日 – ${e.getMonth() + 1}月${e.getDate()}日`;
        }
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        const sameYear = s.getFullYear() === e.getFullYear();
        const left = `${months[s.getMonth()]} ${s.getDate()}`;
        const right = `${months[e.getMonth()]} ${e.getDate()}` + (sameYear ? `, ${e.getFullYear()}` : '');
        return `${left} – ${right}`;
    }
    function shiftMonth(iso, delta) {
        const [y, m] = iso.split('-').map(Number);
        const d = new Date(y, m - 1 + delta, 1);
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        return `${d.getFullYear()}-${mm}-01`;
    }
    function applyStaticLang() {
        document.documentElement.lang = state.lang === 'zh' ? 'zh-Hant' : 'en';
        document.querySelectorAll('[data-en]').forEach(el => {
            const val = state.lang === 'zh' ? el.getAttribute('data-zh') : el.getAttribute('data-en');
            if (val != null) el.textContent = val;
        });
        $('lang-toggle').textContent = state.lang === 'zh' ? 'English' : '中文';
    }
    function showError(msg) {
        const el = $('page-error');
        el.classList.remove('bg-emerald-50', 'text-emerald-800');
        el.classList.add('bg-red-50', 'text-red-700');
        if (!msg) { el.classList.add('hidden'); el.textContent = ''; return; }
        el.textContent = msg;
        el.classList.remove('hidden');
    }
    function showOk(msg) {
        const el = $('page-error');
        el.classList.remove('bg-red-50', 'text-red-700', 'hidden');
        el.classList.add('bg-emerald-50', 'text-emerald-800');
        el.textContent = msg;
    }
    function statusCount(status) {
        if (status === 'all') return state.kids.length;
        return state.kids.filter(k => k.card_status === status).length;
    }
    function visibleKids() {
        if (state.filter === 'all') return state.kids;
        return state.kids.filter(k => k.card_status === state.filter);
    }

    function renderFilters() {
        const keys = ['all', 'missing', 'draft', 'sent'];
        $('filters').innerHTML = keys.map(key => {
            const on = state.filter === key;
            return `<button type="button" data-filter="${key}" class="px-3 py-2 rounded-lg text-sm font-bold border ${on ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300'}">${esc(t(key))} ${statusCount(key)}</button>`;
        }).join('');
    }

    function renderRoster() {
        const kids = visibleKids();
        if (!kids.length) {
            $('roster').innerHTML = `<p class="p-5 text-sm text-slate-500">${esc(t('emptyRoster'))}</p>`;
            return;
        }
        $('roster').innerHTML = kids.map(k => {
            const on = k.user_id === state.selectedId;
            const badge = k.card_status === 'sent'
                ? 'bg-emerald-100 text-emerald-800'
                : (k.card_status === 'draft' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600');
            return `<button type="button" data-user="${k.user_id}" class="w-full text-left px-4 py-3 hover:bg-slate-50 ${on ? 'bg-blue-50' : ''}">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold">${esc(k.name)}</span>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full ${badge}">${esc(t(k.card_status))}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">${esc(t('booked'))} ${k.class_count} · ${esc(t('checkedIn'))} ${k.checkin_count}</p>
            </button>`;
        }).join('');
    }

    function renderEditor() {
        const box = $('editor');
        if (!state.selectedId) {
            box.innerHTML = `<p class="text-slate-500">${esc(t('pick'))}</p>`;
            return;
        }
        if (state.loading) {
            box.innerHTML = `<p class="text-slate-500">${esc(t('loading'))}</p>`;
            return;
        }
        const kid = state.kids.find(k => k.user_id === state.selectedId);
        if (!kid) {
            box.innerHTML = `<p class="text-slate-500">${esc(t('pick'))}</p>`;
            return;
        }
        if (!state.eligible) {
            box.innerHTML = `<h2 class="text-xl font-extrabold">${esc(kid.name)}</h2><p class="mt-3 text-slate-500">${esc(t('closed'))}</p>`;
            return;
        }
        const sent = state.card && state.card.status === 'sent';
        const rows = state.criteria.map(item => {
            const current = state.scores[item.key] || 0;
            const buttons = [1, 2, 3, 4, 5].map(n => {
                const on = current === n;
                return `<button type="button" data-score-key="${esc(item.key)}" data-score="${n}" class="score-btn w-10 h-10 rounded-full border border-slate-300 font-bold ${on ? 'is-on' : 'bg-white'}">${n}</button>`;
            }).join('');
            return `<div class="py-3 border-b border-slate-100">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">${esc(labelOf(item))}</p>
                        <p class="text-xs text-slate-500">${esc(hintOf(item))}</p>
                    </div>
                    <p class="text-sm font-semibold text-blue-700 shrink-0" data-score-label="${esc(item.key)}">${esc(scoreWord(current))}</p>
                </div>
                <div class="flex gap-2 mt-2">${buttons}</div>
            </div>`;
        }).join('');
        box.innerHTML = `
            <div class="flex items-start justify-between gap-3 mb-2">
                <div>
                    <h2 class="text-xl font-extrabold">${esc(kid.name)}</h2>
                    <p class="text-sm text-slate-500">${esc(t('booked'))} ${kid.class_count} · ${esc(t('checkedIn'))} ${kid.checkin_count}</p>
                </div>
                <span class="text-xs font-bold px-2 py-1 rounded-full ${sent ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${esc(t(sent ? 'sent' : (state.card ? 'draft' : 'missing')))}</span>
            </div>
            ${rows}
            <label class="block mt-4 text-sm font-bold" for="report-notes">${esc(t('notes'))}</label>
            <textarea id="report-notes" class="mt-1 w-full border border-slate-300 rounded-xl p-3 min-h-[7rem]" placeholder="${esc(t('notesPh'))}">${esc(state.notes)}</textarea>
            <div class="flex flex-wrap gap-2 mt-4">
                ${sent ? '' : `<button type="button" id="save-draft" class="bg-slate-200 font-bold rounded-lg px-4 py-2">${esc(t('save'))}</button>`}
                <button type="button" id="send-report" class="bg-blue-600 text-white font-bold rounded-lg px-4 py-2">${esc(t(sent ? 'update' : 'send'))}</button>
            </div>`;
    }

    function render() {
        applyStaticLang();
        $('week-label').textContent = formatWeek(state.weekStart, state.weekEnd);
        $('week-next').disabled = !state.weekStart || state.weekStart >= state.currentWeek;
        $('week-next').classList.toggle('opacity-40', $('week-next').disabled);
        renderFilters();
        renderRoster();
        renderEditor();
    }

    async function loadRoster(weekStart) {
        showError('');
        const q = new URLSearchParams({ action: 'roster' });
        if (weekStart) q.set('week_start', weekStart);
        const res = await fetch(`${API}?${q}`, { credentials: 'same-origin', cache: 'no-store' });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Could not load roster');
        state.weekStart = data.week_start;
        state.weekEnd = data.week_end;
        state.currentWeek = data.current_week;
        state.kids = data.kids || [];
        state.criteria = data.criteria || [];
        state.scoreLabels = data.score_labels || {};
        if (state.selectedId && !state.kids.some(k => k.user_id === state.selectedId)) {
            state.selectedId = 0;
            state.card = null;
            state.eligible = false;
        }
        render();
        if (state.selectedId) await loadCard(state.selectedId);
    }

    function blankScores() {
        const scores = {};
        state.criteria.forEach(item => { scores[item.key] = null; });
        return scores;
    }

    async function loadCard(userId) {
        state.loading = true;
        state.selectedId = userId;
        render();
        const q = new URLSearchParams({ action: 'get', user_id: String(userId), week_start: state.weekStart });
        const res = await fetch(`${API}?${q}`, { credentials: 'same-origin', cache: 'no-store' });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Could not load report');
        state.criteria = data.criteria || state.criteria;
        state.scoreLabels = data.score_labels || state.scoreLabels;
        state.eligible = !!data.eligible;
        state.card = data.card;
        state.scores = blankScores();
        state.notes = '';
        if (data.card) {
            state.scores = Object.assign(state.scores, data.card.scores || {});
            state.notes = data.card.notes || '';
        }
        state.loading = false;
        render();
    }

    async function save(status) {
        const notes = $('report-notes') ? $('report-notes').value : state.notes;
        state.notes = notes;
        if (status === 'sent') {
            const missing = state.criteria.some(item => !state.scores[item.key]);
            if (missing) { showError(t('required')); return; }
            if (!window.confirm(t('confirmSend'))) return;
        }
        showError('');
        const res = await fetch(API, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'save',
                user_id: state.selectedId,
                week_start: state.weekStart,
                status,
                notes,
                scores: state.scores
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'Could not save');
        state.card = data.card;
        state.scores = Object.assign(blankScores(), data.card.scores || {});
        state.notes = data.card.notes || '';
        const kid = state.kids.find(k => k.user_id === state.selectedId);
        if (kid) kid.card_status = data.card.status;
        render();
        showOk(status === 'sent' ? t('sentOk') : t('saved'));
    }

    $('lang-toggle').addEventListener('click', () => {
        if ($('report-notes')) state.notes = $('report-notes').value;
        state.lang = state.lang === 'zh' ? 'en' : 'zh';
        localStorage.setItem('kidsReportAdminLang', state.lang);
        render();
    });
    $('week-prev').addEventListener('click', () => {
        if (!state.weekStart) return;
        loadRoster(shiftMonth(state.weekStart, -1)).catch(err => showError(err.message));
    });
    $('week-next').addEventListener('click', () => {
        if (!state.weekStart || state.weekStart >= state.currentWeek) return;
        loadRoster(shiftMonth(state.weekStart, 1)).catch(err => showError(err.message));
    });
    $('filters').addEventListener('click', e => {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;
        if ($('report-notes')) state.notes = $('report-notes').value;
        state.filter = btn.dataset.filter;
        render();
    });
    $('roster').addEventListener('click', e => {
        const btn = e.target.closest('[data-user]');
        if (!btn) return;
        loadCard(Number(btn.dataset.user)).catch(err => { state.loading = false; showError(err.message); render(); });
    });
    $('editor').addEventListener('click', e => {
        const score = e.target.closest('[data-score-key]');
        if (score) {
            if ($('report-notes')) state.notes = $('report-notes').value;
            const key = score.dataset.scoreKey;
            const n = Number(score.dataset.score);
            const sent = state.card && state.card.status === 'sent';
            state.scores[key] = (state.scores[key] === n && !sent) ? null : n;
            renderEditor();
            return;
        }
        if (e.target.closest('#save-draft')) save('draft').catch(err => showError(err.message));
        if (e.target.closest('#send-report')) save('sent').catch(err => showError(err.message));
    });

    applyStaticLang();
    loadRoster('').catch(err => showError(err.message));
    </script>
</body>
</html>
