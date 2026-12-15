<?php
/**
 * Client 1-to-1 dashboard — matches member dashboard dark theme.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

oto_require_member();
$lang = oto_resolve_lang();
$user_id = oto_current_user_id();
$pack = oto_get_active_pack($link, $user_id);
$monday = oto_week_monday($_GET['week'] ?? null);
$apiUrl = app_path('/1to1/api.php');
$homeUrl = app_path('/1to1');
$name = $_SESSION['full_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(oto_t('dashboard'), ENT_QUOTES, 'UTF-8'); ?> — Catch</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: { gold: { DEFAULT: '#d4af37', soft: '#e8c97e' } }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <?php require __DIR__ . '/includes/app_styles.php'; ?>
</head>
<body class="oto-bg antialiased">
    <header class="border-b border-white/[0.06] bg-[#0c0c0f]/90 backdrop-blur sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="<?php echo htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>" class="text-xs uppercase tracking-widest text-slate-500 hover:text-violet-400 no-underline">
                    ← <?php echo htmlspecialchars(oto_t('back_home'), ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <h1 class="cjj-page-title !text-2xl mt-1"><?php echo htmlspecialchars(oto_t('dashboard'), ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="text-sm text-slate-500"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a href="?lang=en&week=<?php echo urlencode($monday); ?>" class="<?php echo $lang === 'en' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">EN</a>
                <span class="text-slate-700">|</span>
                <a href="?lang=zh&week=<?php echo urlencode($monday); ?>" class="<?php echo $lang === 'zh' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">中文</a>
                <a href="<?php echo htmlspecialchars(app_path('/logout.php'), ENT_QUOTES, 'UTF-8'); ?>" class="ml-2 text-slate-300 hover:text-white font-semibold no-underline">
                    <?php echo htmlspecialchars(oto_t('logout'), ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8 pb-16">
        <?php if (!$pack): ?>
            <div class="dash-card p-6 mb-6 border-l-4 border-violet-500">
                <p class="text-slate-300"><?php echo htmlspecialchars(oto_t('no_pack'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        <?php else: ?>
            <div class="grid sm:grid-cols-2 gap-4 mb-8">
                <div class="dash-card p-5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/60 mb-2"><?php echo htmlspecialchars(oto_t('classes_remaining'), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-4xl font-black text-white" id="classes-remaining"><?php echo (int) $pack['classes_remaining']; ?></p>
                </div>
                <div class="dash-card p-5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/60 mb-2"><?php echo htmlspecialchars(oto_t('expires'), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-4xl font-black text-white" id="expires-at"><?php echo htmlspecialchars($pack['expires_at'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="dash-card p-4 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="font-bold text-white text-lg">
                    <?php echo htmlspecialchars(oto_t('week_of'), ENT_QUOTES, 'UTF-8'); ?>
                    <span id="week-label" class="text-gold-soft"><?php echo htmlspecialchars($monday, ENT_QUOTES, 'UTF-8'); ?></span>
                </h2>
                <div class="flex gap-2">
                    <button type="button" id="prev-week" class="btn-soft"><?php echo htmlspecialchars(oto_t('prev_week'), ENT_QUOTES, 'UTF-8'); ?></button>
                    <button type="button" id="next-week" class="btn-soft"><?php echo htmlspecialchars(oto_t('next_week'), ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </div>
            <div class="hairline-gold mb-4"></div>
            <div class="overflow-x-auto">
                <div id="calendar" class="min-w-[640px]"></div>
            </div>
        </div>
    </main>

    <div id="modal" class="fixed inset-0 modal-bg hidden items-center justify-center z-50 p-4">
        <div class="dash-card p-6 max-w-md w-full">
            <h3 id="modal-title" class="font-bold text-xl text-white mb-2"></h3>
            <p id="modal-msg" class="text-slate-400 mb-4"></p>
            <div id="goal-wrap" class="hidden mb-5">
                <label for="book-goal" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2"><?php echo htmlspecialchars(oto_t('goal_label'), ENT_QUOTES, 'UTF-8'); ?></label>
                <textarea id="book-goal" class="oto-input !min-h-[5rem]" placeholder="<?php echo htmlspecialchars(oto_t('goal_placeholder'), ENT_QUOTES, 'UTF-8'); ?>"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" id="modal-close" class="btn-soft"><?php echo htmlspecialchars(oto_t('close'), ENT_QUOTES, 'UTF-8'); ?></button>
                <button type="button" id="modal-confirm" class="cjj-btn-primary !w-auto !inline-flex"><?php echo htmlspecialchars(oto_t('confirm'), ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </div>

    <div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 hidden bg-violet-700 text-white px-4 py-3 rounded-xl text-sm shadow-lg z-50"></div>

    <script>
    (function () {
        const apiUrl = <?php echo json_encode($apiUrl, JSON_UNESCAPED_SLASHES); ?>;
        const classBase = <?php echo json_encode(app_path('/1to1/class.php'), JSON_UNESCAPED_SLASHES); ?>;
        const i18n = {
            available: <?php echo json_encode(oto_t('available')); ?>,
            pending: <?php echo json_encode(oto_t('pending')); ?>,
            confirmed: <?php echo json_encode(oto_t('confirmed')); ?>,
            taken: <?php echo json_encode(oto_t('taken')); ?>,
            past: <?php echo json_encode(oto_t('past')); ?>,
            book: <?php echo json_encode(oto_t('book')); ?>,
            cancel: <?php echo json_encode(oto_t('cancel')); ?>,
            viewClass: <?php echo json_encode(oto_t('view_class')); ?>,
            confirmBookTitle: <?php echo json_encode(oto_t('confirm_book_title')); ?>,
            confirmBookMsg: <?php echo json_encode(oto_t('confirm_book_msg')); ?>,
            confirmCancelTitle: <?php echo json_encode(oto_t('confirm_cancel_title')); ?>,
            confirmCancelMsg: <?php echo json_encode(oto_t('confirm_cancel_msg')); ?>,
            error: <?php echo json_encode(oto_t('error')); ?>,
            days: [
                <?php echo json_encode(oto_t('mon')); ?>,
                <?php echo json_encode(oto_t('tue')); ?>,
                <?php echo json_encode(oto_t('wed')); ?>,
                <?php echo json_encode(oto_t('thu')); ?>,
                <?php echo json_encode(oto_t('fri')); ?>
            ]
        };
        let weekStart = <?php echo json_encode($monday); ?>;
        let pendingAction = null;
        const canBookInitially = <?php echo json_encode($pack && oto_pack_is_bookable($pack)); ?>;

        const calendarEl = document.getElementById('calendar');
        const weekLabel = document.getElementById('week-label');
        const modal = document.getElementById('modal');
        const modalTitle = document.getElementById('modal-title');
        const modalMsg = document.getElementById('modal-msg');
        const goalWrap = document.getElementById('goal-wrap');
        const bookGoal = document.getElementById('book-goal');
        const toast = document.getElementById('toast');

        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 2800);
        }

        function openModal(title, msg, action, showGoal) {
            modalTitle.textContent = title;
            modalMsg.textContent = msg;
            pendingAction = action;
            if (showGoal) {
                goalWrap.classList.remove('hidden');
                bookGoal.value = '';
            } else {
                goalWrap.classList.add('hidden');
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            pendingAction = null;
            goalWrap.classList.add('hidden');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.getElementById('modal-close').addEventListener('click', closeModal);
        document.getElementById('modal-confirm').addEventListener('click', async () => {
            if (!pendingAction) return;
            const action = Object.assign({}, pendingAction);
            if (action.action === 'book') {
                action.client_goal = bookGoal.value || '';
            }
            closeModal();
            const body = new URLSearchParams(action);
            try {
                const res = await fetch(apiUrl, { method: 'POST', body, credentials: 'same-origin' });
                const data = await res.json();
                showToast(data.message || (data.ok ? 'OK' : i18n.error));
                if (data.ok) {
                    loadWeek(weekStart);
                    if (data.booking_id) {
                        setTimeout(() => { window.location.href = classBase + '?id=' + data.booking_id; }, 600);
                    }
                }
            } catch (e) {
                showToast(i18n.error);
            }
        });

        function addDays(ymd, n) {
            const d = new Date(ymd + 'T12:00:00');
            d.setDate(d.getDate() + n);
            return d.toISOString().slice(0, 10);
        }

        function isPast(date, time) {
            const slot = new Date(date + 'T' + time + ':00');
            return slot.getTime() <= Date.now();
        }

        async function loadWeek(monday) {
            weekStart = monday;
            weekLabel.textContent = monday;
            const body = new URLSearchParams({ action: 'week', week_start: monday });
            const res = await fetch(apiUrl, { method: 'POST', body, credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) {
                showToast(data.message || i18n.error);
                return;
            }
            if (data.pack) {
                const rem = document.getElementById('classes-remaining');
                const exp = document.getElementById('expires-at');
                if (rem) rem.textContent = data.pack.classes_remaining;
                if (exp) exp.textContent = data.pack.expires_at;
            }
            renderCalendar(data);
        }

        function renderCalendar(data) {
            const days = data.days;
            const hours = data.hours;
            const mine = data.mine || {};
            const takenSet = new Set(data.taken || []);
            const bookable = data.pack ? data.pack.bookable : canBookInitially;

            let html = '<div class="grid grid-cols-6 gap-2 mb-2 text-xs font-bold text-slate-500">';
            html += '<div></div>';
            days.forEach((d, i) => {
                html += `<div class="text-center text-slate-400">${i18n.days[i]}<br><span class="font-normal text-slate-500">${d.slice(5)}</span></div>`;
            });
            html += '</div>';

            hours.forEach(hour => {
                html += '<div class="grid grid-cols-6 gap-2 mb-2">';
                html += `<div class="text-xs font-semibold text-gold-soft/80 flex items-center">${hour}</div>`;
                days.forEach(date => {
                    const key = date + '|' + hour;
                    const my = mine[key];
                    let cls = 'slot ';
                    let label = '';
                    let click = '';

                    if (isPast(date, hour) && !my) {
                        cls += 'slot-past';
                        label = i18n.past;
                    } else if (my) {
                        cls += my.status === 'confirmed' ? 'slot-confirmed' : 'slot-pending';
                        label = my.status === 'confirmed' ? i18n.confirmed : i18n.pending;
                        label += `<br><a href="${classBase}?id=${my.id}" class="underline font-semibold text-violet-300 hover:text-violet-200">${i18n.viewClass}</a>`;
                        if (date > new Date().toISOString().slice(0, 10)) {
                            label += `<br><button type="button" class="underline font-semibold cancel-btn text-white/90" data-cancel="${my.id}">${i18n.cancel}</button>`;
                        }
                    } else if (takenSet.has(key)) {
                        cls += 'slot-taken';
                        label = i18n.taken;
                    } else if (bookable && !isPast(date, hour)) {
                        cls += 'slot-available';
                        label = i18n.available;
                        click = `data-book-date="${date}" data-book-time="${hour}"`;
                    } else {
                        cls += 'slot-taken';
                        label = i18n.taken;
                    }

                    html += `<div class="${cls}" ${click}>${label}</div>`;
                });
                html += '</div>';
            });

            calendarEl.innerHTML = html;

            calendarEl.querySelectorAll('[data-book-date]').forEach(el => {
                el.addEventListener('click', () => {
                    const date = el.getAttribute('data-book-date');
                    const time = el.getAttribute('data-book-time');
                    openModal(i18n.confirmBookTitle, i18n.confirmBookMsg + ' ' + date + ' ' + time, {
                        action: 'book',
                        booking_date: date,
                        start_time: time
                    }, true);
                });
            });
            calendarEl.querySelectorAll('.cancel-btn').forEach(el => {
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openModal(i18n.confirmCancelTitle, i18n.confirmCancelMsg, {
                        action: 'cancel',
                        booking_id: el.getAttribute('data-cancel')
                    }, false);
                });
            });
        }

        document.getElementById('prev-week').addEventListener('click', () => loadWeek(addDays(weekStart, -7)));
        document.getElementById('next-week').addEventListener('click', () => loadWeek(addDays(weekStart, 7)));

        loadWeek(weekStart);
    })();
    </script>
</body>
</html>
