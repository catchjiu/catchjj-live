/* Coach Portal: long-press email action sheet (trial follow-up + new sign-up email).
 * Staff-sent only; nothing is sent automatically. */
(function () {
    'use strict';

    function uiZh() {
        try { return window.StaffI18n && StaffI18n.current() === 'zh'; } catch (e) { return false; }
    }
    function L(en, zh) { return uiZh() ? zh : en; }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    function fmtWhen(v) {
        if (!v) return '';
        const s = String(v).replace('T', ' ');
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})/);
        if (!m) return s;
        return uiZh() ? (m[1] + '/' + m[2] + '/' + m[3] + ' ' + m[4] + ':' + m[5]) : (m[2] + '/' + m[3] + '/' + m[1] + ' ' + m[4] + ':' + m[5]);
    }

    let state = null;

    function sheet() {
        let el = document.getElementById('staff-email-sheet');
        if (el) return el;
        el = document.createElement('div');
        el.id = 'staff-email-sheet';
        el.className = 'hidden fixed inset-0 z-[95] flex items-end sm:items-center justify-center p-4';
        el.style.background = 'rgba(0,0,0,0.62)';
        el.innerHTML = [
            '<div class="w-full max-w-sm rounded-3xl p-5" style="background:#16121c;border:1px solid rgba(255,255,255,0.08);font-family:Inter,\'Noto Sans TC\',sans-serif">',
            '<p id="ses-kicker" class="text-[10px] font-bold uppercase tracking-[0.18em]" style="color:#e8c97e"></p>',
            '<p id="ses-name" class="text-lg font-semibold text-slate-50 mt-1 break-words"></p>',
            '<p id="ses-email" class="text-sm text-slate-400 break-all"></p>',
            '<p id="ses-class" class="text-xs text-slate-500 mt-0.5"></p>',
            '<p id="ses-status" class="text-sm mt-3 px-3 py-2 rounded-xl"></p>',
            '<div class="flex items-center justify-between mt-4">',
            '<span id="ses-lang-label" class="text-xs text-slate-400"></span>',
            '<div class="inline-flex rounded-xl p-0.5" style="background:rgba(255,255,255,0.06)" role="group">',
            '<button type="button" data-ses-lang="en" class="px-3 py-1.5 rounded-[10px] text-xs font-semibold">EN</button>',
            '<button type="button" data-ses-lang="zh" class="px-3 py-1.5 rounded-[10px] text-xs font-semibold">中文</button>',
            '</div></div>',
            '<p id="ses-note" class="text-xs text-slate-500 mt-3"></p>',
            '<p id="ses-feedback" class="hidden text-sm mt-3 px-3 py-2 rounded-xl"></p>',
            '<div class="flex gap-2 mt-5">',
            '<button type="button" id="ses-close" class="flex-1 py-3 rounded-2xl text-sm text-slate-300" style="background:rgba(255,255,255,0.06)"></button>',
            '<button type="button" id="ses-action" class="flex-[1.6] py-3 px-2 rounded-2xl text-sm font-semibold text-white inline-flex items-center justify-center gap-2"></button>',
            '</div></div>'].join('');
        el.addEventListener('click', e => {
            if (e.target === el && !(state && state.busy)) el.classList.add('hidden');
            const lb = e.target.closest('[data-ses-lang]');
            if (lb && state && !state.busy) {
                state.lang = lb.dataset.sesLang;
                paint();
            }
        });
        document.body.appendChild(el);
        return el;
    }

    function paint() {
        const el = sheet();
        const s = state;
        const trial = s.kind === 'trial';
        const already = !!(s.sentAt || s.sent);
        el.querySelector('#ses-kicker').textContent = trial
            ? L('Trial follow-up email', '體驗課後追蹤信')
            : L('New sign-up email', '新會員歡迎信');
        el.querySelector('#ses-name').innerHTML = esc(s.name) + (s.nickname ? ' <span style="color:#e8c97e">“' + esc(s.nickname) + '”</span>' : '');
        const em = el.querySelector('#ses-email');
        em.textContent = s.email ? s.email : L('No email on file', '沒有電子郵件');
        em.style.color = s.email ? '' : '#fca5a5';
        const cl = el.querySelector('#ses-class');
        cl.textContent = s.className || '';
        cl.classList.toggle('hidden', !s.className);
        const st = el.querySelector('#ses-status');
        if (already) {
            st.textContent = (trial ? L('Follow-up sent', '課後追蹤信已寄出') : L('New sign-up email sent', '新會員歡迎信已寄出'))
                + (s.sentAt ? ' ' + fmtWhen(s.sentAt) : '');
            st.style.cssText = 'background:rgba(34,197,94,0.12);color:#86efac;';
        } else {
            st.textContent = trial ? L('Follow-up not sent yet', '尚未寄送課後追蹤信') : L('New sign-up email not sent yet', '尚未寄送新會員歡迎信');
            st.style.cssText = 'background:rgba(212,175,55,0.12);color:#e8c97e;';
        }
        el.querySelector('#ses-lang-label').textContent = L('Email language', '信件語言');
        el.querySelectorAll('[data-ses-lang]').forEach(b => {
            const on = b.dataset.sesLang === s.lang;
            b.style.cssText = on ? 'background:#7c3aed;color:#fff;' : 'background:transparent;color:#94a3b8;';
        });
        const note = el.querySelector('#ses-note');
        note.textContent = trial
            ? L('Sent in the selected language. Applies to everyone booked on this trial account for this class (siblings included).', '以所選語言寄出。適用於此體驗帳號在這堂課預約的所有人（包含兄弟姐妹）。')
            : L('Sent in the selected language to the member’s email on file.', '以所選語言寄到會員登記的電子郵件。');
        const close = el.querySelector('#ses-close');
        close.textContent = s.done ? L('Done', '完成') : L('Cancel', '取消');
        close.disabled = !!s.busy;
        close.onclick = () => el.classList.add('hidden');
        const action = el.querySelector('#ses-action');
        let label;
        if (trial) label = already ? L('Resend trial follow-up email', '重新寄送體驗課後追蹤信') : L('Send trial follow-up email', '寄送體驗課後追蹤信');
        else label = already ? L('Resend new sign-up email', '重新寄送新會員歡迎信') : L('Send new sign-up email', '寄送新會員歡迎信');
        if (s.busy) {
            action.innerHTML = '<span style="width:16px;height:16px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;display:inline-block;animation:sesSpin .7s linear infinite"></span>'
                + esc(L('Sending…', '寄送中…'));
        } else {
            action.innerHTML = '<span class="material-symbols-outlined text-[18px]">send</span>' + esc(label);
        }
        action.style.background = 'linear-gradient(90deg,#7c3aed,#6d28d9)';
        const noEmail = !s.email;
        action.disabled = !!s.busy || noEmail || !!s.done;
        action.style.opacity = action.disabled && !s.busy ? '0.45' : '1';
        action.classList.toggle('hidden', !!s.done);
        action.onclick = send;
        if (!document.getElementById('ses-spin-style')) {
            const stl = document.createElement('style');
            stl.id = 'ses-spin-style';
            stl.textContent = '@keyframes sesSpin{to{transform:rotate(360deg)}}';
            document.head.appendChild(stl);
        }
    }

    function feedback(msg, ok) {
        const f = sheet().querySelector('#ses-feedback');
        f.textContent = msg;
        f.classList.remove('hidden');
        f.style.cssText = ok ? 'background:rgba(34,197,94,0.14);color:#86efac;' : 'background:rgba(239,68,68,0.14);color:#fca5a5;';
    }

    async function send() {
        const s = state;
        if (!s || s.busy) return;
        s.busy = true;
        sheet().querySelector('#ses-feedback').classList.add('hidden');
        paint();
        const trial = s.kind === 'trial';
        const body = trial
            ? { booking_id: Number(s.id), lang: s.lang, resend: !!(s.sentAt || s.sent) }
            : { user_id: Number(s.id), lang: s.lang, resend: !!(s.sentAt || s.sent) };
        try {
            const res = await fetch(s.api + '/' + (trial ? 'send-trial-followup.php' : 'send-welcome-email.php'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                body: JSON.stringify(body),
            });
            let data = null;
            try { data = await res.json(); } catch (e) { data = null; }
            if (res.status === 409 && data) {
                s.sentAt = data.followup_sent_at || data.welcome_email_sent_at || s.sentAt;
                s.sent = true;
                s.busy = false;
                paint();
                feedback(L('Already sent. Tap Resend to send it again.', '先前已寄出。如需再寄一次請按「重新寄送」。'), false);
                if (s.onSent) s.onSent({ already: true, data: data });
                return;
            }
            if (!res.ok || !data || !data.success) {
                const code = data && data.message;
                let msg = L('Could not send the email. Please try again.', '無法寄出信件，請再試一次。');
                if (code === 'no_email') msg = L('No valid email on file.', '沒有有效的電子郵件。');
                else if (res.status === 401) msg = L('Staff login required. Please log in again.', '需要教練登入，請重新登入。');
                else if (code === 'send_failed') msg = L('The mail server could not send the email. Please try again.', '郵件伺服器無法寄出，請再試一次。');
                throw new Error(msg);
            }
            s.busy = false;
            s.done = true;
            s.sent = true;
            s.sentAt = data.followup_sent_at || data.welcome_email_sent_at || '';
            paint();
            const to = data.email || s.email;
            feedback((data.resent ? L('Resent to ', '已重新寄送至 ') : L('Sent to ', '已寄送至 ')) + to
                + ' (' + (data.lang === 'zh' ? '中文' : 'EN') + ')', true);
            if (s.onSent) s.onSent({ data: data });
        } catch (err) {
            s.busy = false;
            paint();
            feedback(err && err.message ? err.message : L('Could not send the email. Please try again.', '無法寄出信件，請再試一次。'), false);
        }
    }

    function open(opts) {
        state = Object.assign({ lang: 'en', busy: false, done: false }, opts);
        if (state.lang !== 'zh') state.lang = 'en';
        sheet().querySelector('#ses-feedback').classList.add('hidden');
        paint();
        sheet().classList.remove('hidden');
    }

    /**
     * Long-press (~550ms) on rows matching selector.
     * opts: { selector, ignore, onLongPress(rowEl, event) }
     * Movement > 12px, scrolling, release or cancel clears the timer.
     */
    function attachLongPress(opts) {
        let timer = null, start = null, row = null, fromTouch = false, fired = false;
        const find = e => {
            const r = e.target.closest && e.target.closest(opts.selector);
            if (!r) return null;
            if (opts.ignore && e.target.closest(opts.ignore)) return null;
            return r;
        };
        const cancel = () => { clearTimeout(timer); timer = null; };
        const begin = e => {
            const r = find(e);
            if (!r) return;
            cancel();
            row = r;
            const p = e.touches ? e.touches[0] : e;
            start = { x: p.clientX, y: p.clientY };
            timer = setTimeout(() => {
                timer = null;
                fired = true;
                if (navigator.vibrate) { try { navigator.vibrate(12); } catch (x) {} }
                opts.onLongPress(row, e);
            }, 550);
        };
        const move = e => {
            if (!timer || !start) return;
            const p = e.touches ? e.touches[0] : e;
            if (Math.abs(p.clientX - start.x) > 12 || Math.abs(p.clientY - start.y) > 12) cancel();
        };
        document.addEventListener('touchstart', e => { fromTouch = true; begin(e); }, { passive: true });
        document.addEventListener('touchmove', move, { passive: true });
        document.addEventListener('touchend', () => { cancel(); setTimeout(() => { fromTouch = false; fired = false; }, 700); });
        document.addEventListener('touchcancel', () => { cancel(); fired = false; });
        document.addEventListener('mousedown', e => { if (fromTouch || e.button !== 0) return; begin(e); });
        document.addEventListener('mousemove', move);
        document.addEventListener('mouseup', () => { cancel(); setTimeout(() => { fired = false; }, 700); });
        document.addEventListener('scroll', cancel, true);
        document.addEventListener('contextmenu', e => { if (find(e)) e.preventDefault(); });
        document.addEventListener('click', e => {
            if (!fired) return;
            if (!find(e)) return;
            fired = false;
            e.preventDefault();
            e.stopPropagation();
        }, true);
    }

    window.StaffEmailSheet = { open: open, attachLongPress: attachLongPress, fmtWhen: fmtWhen, L: L };
})();
