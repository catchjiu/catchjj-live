<?php
/**
 * Admin: assign 1-to-1 packs, manage clients, approve bookings.
 * Dark theme aligned with main admin / member dashboard.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/db_config.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/lang.php';

oto_require_admin();
$lang = oto_resolve_lang();
$apiUrl = app_path('/1to1/api.php');
$classBase = app_path('/1to1/class.php');
$packs = oto_packs();
$clients = oto_list_active_clients($link);
$pending = oto_list_bookings($link, 'pending');
$upcoming = oto_list_bookings($link, 'upcoming');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>1-to-1 Admin — Catch</title>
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
    <?php require dirname(__DIR__) . '/includes/app_styles.php'; ?>
    <style>
        #member-results { max-height: 220px; overflow: auto; }
        .member-pick:hover { background: rgba(124,58,237,0.15); }
    </style>
</head>
<body class="oto-bg antialiased">
    <header class="border-b border-white/[0.06] bg-[#0c0c0f]/90 backdrop-blur sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="<?php echo htmlspecialchars(app_path('/1to1'), ENT_QUOTES, 'UTF-8'); ?>" class="text-xs uppercase tracking-widest text-slate-500 hover:text-violet-400 no-underline">← 1-to-1</a>
                <h1 class="cjj-page-title !text-2xl mt-1">1-to-1 Admin</h1>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a href="?lang=en" class="<?php echo $lang === 'en' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">EN</a>
                <span class="text-slate-700">|</span>
                <a href="?lang=zh" class="<?php echo $lang === 'zh' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">中文</a>
                <a href="<?php echo htmlspecialchars(app_path('/admin/admin_dashboard.php'), ENT_QUOTES, 'UTF-8'); ?>" class="ml-2 text-slate-300 hover:text-white font-semibold no-underline">Main Admin</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8 pb-16 space-y-6">
        <section class="dash-card p-5 md:p-6">
            <h2 class="font-bold text-white text-lg mb-4"><?php echo $lang === 'zh' ? '指派課程包' : 'Assign pack'; ?></h2>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1"><?php echo $lang === 'zh' ? '搜尋會員' : 'Search members'; ?></label>
                    <input type="text" id="member-q" class="oto-input" placeholder="Name or email">
                    <div id="member-results" class="mt-2 space-y-1"></div>
                    <p class="text-sm mt-3 text-slate-400">Selected: <strong id="selected-member" class="text-white"><?php echo $lang === 'zh' ? '尚未選擇' : 'None'; ?></strong></p>
                    <input type="hidden" id="user-id" value="">
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">Pack</label>
                        <select id="pack-size" class="oto-input">
                            <?php foreach ($packs as $size => $pack): ?>
                            <option value="<?php echo (int) $size; ?>">
                                <?php echo (int) $size; ?> — NT$<?php echo number_format($pack['price']); ?>
                                (<?php echo $lang === 'zh' ? $pack['validity_zh'] : $pack['validity_en']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1"><?php echo $lang === 'zh' ? '付款方式' : 'Payment method'; ?></label>
                        <select id="payment-method" class="oto-input">
                            <option value="cash"><?php echo $lang === 'zh' ? '現金' : 'Cash'; ?></option>
                            <option value="bank_transfer"><?php echo $lang === 'zh' ? '銀行轉帳' : 'Bank transfer'; ?></option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1"><?php echo $lang === 'zh' ? '備註' : 'Notes'; ?></label>
                        <input type="text" id="notes" class="oto-input">
                    </div>
                    <button type="button" id="assign-btn" class="btn-dark"><?php echo $lang === 'zh' ? '指派' : 'Assign pack'; ?></button>
                </div>
            </div>
        </section>

        <section class="dash-card p-5 md:p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-white text-lg"><?php echo $lang === 'zh' ? '有效學員' : 'Active clients'; ?></h2>
                <button type="button" id="reload-clients" class="btn-soft"><?php echo $lang === 'zh' ? '重新整理' : 'Refresh'; ?></button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm oto-table" id="clients-table">
                    <thead>
                        <tr class="text-left">
                            <th class="py-2 pr-2">Name</th>
                            <th class="py-2 pr-2">Pack</th>
                            <th class="py-2 pr-2">Left</th>
                            <th class="py-2 pr-2">Expires</th>
                            <th class="py-2 pr-2">Pay</th>
                            <th class="py-2">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $c): ?>
                        <tr data-client-id="<?php echo (int) $c['id']; ?>">
                            <td class="py-3 pr-2 text-slate-200">
                                <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                                <div class="text-xs text-slate-500"><?php echo htmlspecialchars($c['email'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="py-3 pr-2 text-slate-300"><?php echo (int) $c['pack_size']; ?></td>
                            <td class="py-3 pr-2">
                                <input type="number" min="0" class="oto-input !w-16 remaining-input" value="<?php echo (int) $c['classes_remaining']; ?>">
                            </td>
                            <td class="py-3 pr-2">
                                <input type="date" class="oto-input expires-input" value="<?php echo htmlspecialchars($c['expires_at'], ENT_QUOTES, 'UTF-8'); ?>">
                            </td>
                            <td class="py-3 pr-2 text-slate-400"><?php echo htmlspecialchars($c['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="py-3 space-x-1">
                                <button type="button" class="btn-dark save-client">Save</button>
                                <button type="button" class="btn-warn deactivate-client">Off</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($clients)): ?>
                        <tr><td colspan="6" class="py-6 text-slate-500"><?php echo $lang === 'zh' ? '尚無學員' : 'No active clients yet.'; ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dash-card p-5 md:p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-white text-lg"><?php echo $lang === 'zh' ? '待審核預約' : 'Pending bookings'; ?></h2>
                <button type="button" id="reload-bookings" class="btn-soft"><?php echo $lang === 'zh' ? '重新整理' : 'Refresh'; ?></button>
            </div>
            <div id="pending-list" class="space-y-3">
                <?php if (empty($pending)): ?>
                    <p class="text-slate-500 text-sm"><?php echo $lang === 'zh' ? '沒有待審核預約' : 'No pending bookings.'; ?></p>
                <?php else: ?>
                    <?php foreach ($pending as $b): ?>
                    <div class="flex flex-wrap items-center justify-between gap-3 border border-white/10 rounded-xl p-3 bg-white/[0.02]" data-booking-id="<?php echo (int) $b['id']; ?>">
                        <div>
                            <a href="<?php echo htmlspecialchars($classBase . '?id=' . (int) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" class="font-semibold text-white hover:text-violet-300 no-underline">
                                <?php echo htmlspecialchars($b['first_name'] . ' ' . $b['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <p class="text-sm text-slate-400"><?php echo htmlspecialchars($b['booking_date'] . ' · ' . $b['start_time'] . '–' . $b['end_time'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if (!empty($b['client_goal'])): ?>
                            <p class="text-xs text-gold-soft/80 mt-1 line-clamp-2"><?php echo htmlspecialchars(mb_substr($b['client_goal'], 0, 120), ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="<?php echo htmlspecialchars($classBase . '?id=' . (int) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn-soft no-underline"><?php echo $lang === 'zh' ? '查看' : 'Open'; ?></a>
                            <button type="button" class="btn-ok approve-btn">Approve</button>
                            <button type="button" class="btn-warn reject-btn">Reject</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="dash-card p-5 md:p-6">
            <h2 class="font-bold text-white text-lg mb-4"><?php echo $lang === 'zh' ? '即將到來' : 'Upcoming'; ?></h2>
            <div id="upcoming-list" class="space-y-2">
                <?php if (empty($upcoming)): ?>
                    <p class="text-slate-500 text-sm"><?php echo $lang === 'zh' ? '沒有即將到來的預約' : 'No upcoming bookings.'; ?></p>
                <?php else: ?>
                    <?php foreach ($upcoming as $b): ?>
                    <div class="flex flex-wrap items-center justify-between gap-3 border border-white/5 rounded-xl px-3 py-2" data-booking-id="<?php echo (int) $b['id']; ?>">
                        <div class="text-sm text-slate-300">
                            <a href="<?php echo htmlspecialchars($classBase . '?id=' . (int) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" class="font-semibold text-white hover:text-violet-300 no-underline">
                                <?php echo htmlspecialchars($b['first_name'] . ' ' . $b['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            — <?php echo htmlspecialchars($b['booking_date'] . ' ' . $b['start_time'], ENT_QUOTES, 'UTF-8'); ?>
                            <span class="ml-2 uppercase text-xs tracking-wide <?php echo $b['status'] === 'pending' ? 'text-orange-400' : 'text-emerald-400'; ?>">
                                <?php echo htmlspecialchars($b['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <a href="<?php echo htmlspecialchars($classBase . '?id=' . (int) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" class="btn-soft no-underline"><?php echo $lang === 'zh' ? '查看' : 'Open'; ?></a>
                            <?php if (in_array($b['status'], ['pending', 'confirmed'], true)): ?>
                            <button type="button" class="btn-soft admin-cancel-btn">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 hidden bg-violet-700 text-white px-4 py-3 rounded-xl text-sm shadow-lg z-50"></div>

    <script>
    (function () {
        const apiUrl = <?php echo json_encode($apiUrl, JSON_UNESCAPED_SLASHES); ?>;
        const toast = document.getElementById('toast');

        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 2800);
        }

        async function post(payload) {
            const res = await fetch(apiUrl, {
                method: 'POST',
                body: new URLSearchParams(payload),
                credentials: 'same-origin'
            });
            return res.json();
        }

        let searchTimer = null;
        document.getElementById('member-q').addEventListener('input', (e) => {
            clearTimeout(searchTimer);
            const q = e.target.value.trim();
            searchTimer = setTimeout(async () => {
                const box = document.getElementById('member-results');
                if (q.length < 1) {
                    box.innerHTML = '';
                    return;
                }
                const data = await post({ action: 'search_members', q });
                if (!data.ok) return;
                box.innerHTML = (data.members || []).map(m => `
                    <button type="button" class="w-full text-left px-3 py-2 rounded-lg member-pick text-slate-200"
                        data-id="${m.id}" data-name="${m.first_name} ${m.last_name}">
                        <span class="font-semibold">${m.first_name} ${m.last_name}</span>
                        <span class="text-xs text-slate-500 block">${m.email}</span>
                    </button>
                `).join('') || '<p class="text-sm text-slate-500">No matches</p>';
                box.querySelectorAll('.member-pick').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('user-id').value = btn.getAttribute('data-id');
                        document.getElementById('selected-member').textContent = btn.getAttribute('data-name');
                    });
                });
            }, 250);
        });

        document.getElementById('assign-btn').addEventListener('click', async () => {
            const userId = document.getElementById('user-id').value;
            if (!userId) {
                showToast('Select a member first.');
                return;
            }
            const data = await post({
                action: 'assign_pack',
                user_id: userId,
                pack_size: document.getElementById('pack-size').value,
                payment_method: document.getElementById('payment-method').value,
                notes: document.getElementById('notes').value
            });
            showToast(data.message || (data.ok ? 'OK' : 'Error'));
            if (data.ok) location.reload();
        });

        function bindClientRows(root) {
            root.querySelectorAll('.save-client').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const tr = btn.closest('tr');
                    const data = await post({
                        action: 'update_client',
                        client_id: tr.getAttribute('data-client-id'),
                        classes_remaining: tr.querySelector('.remaining-input').value,
                        expires_at: tr.querySelector('.expires-input').value
                    });
                    showToast(data.message || (data.ok ? 'Saved' : 'Error'));
                });
            });
            root.querySelectorAll('.deactivate-client').forEach(btn => {
                btn.addEventListener('click', async () => {
                    if (!confirm('Deactivate this pack?')) return;
                    const tr = btn.closest('tr');
                    const data = await post({
                        action: 'update_client',
                        client_id: tr.getAttribute('data-client-id'),
                        is_active: 0
                    });
                    showToast(data.message || (data.ok ? 'Done' : 'Error'));
                    if (data.ok) location.reload();
                });
            });
        }
        bindClientRows(document.getElementById('clients-table'));

        function bindBookingButtons(root) {
            root.querySelectorAll('.approve-btn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.closest('[data-booking-id]').getAttribute('data-booking-id');
                    const data = await post({ action: 'resolve_booking', booking_id: id, decision: 'approve' });
                    showToast(data.message || (data.ok ? 'OK' : 'Error'));
                    if (data.ok) location.reload();
                });
            });
            root.querySelectorAll('.reject-btn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.closest('[data-booking-id]').getAttribute('data-booking-id');
                    const data = await post({ action: 'resolve_booking', booking_id: id, decision: 'reject' });
                    showToast(data.message || (data.ok ? 'OK' : 'Error'));
                    if (data.ok) location.reload();
                });
            });
            root.querySelectorAll('.admin-cancel-btn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    if (!confirm('Cancel this booking and restore credit?')) return;
                    const id = btn.closest('[data-booking-id]').getAttribute('data-booking-id');
                    const data = await post({ action: 'admin_cancel', booking_id: id });
                    showToast(data.message || (data.ok ? 'OK' : 'Error'));
                    if (data.ok) location.reload();
                });
            });
        }
        bindBookingButtons(document.getElementById('pending-list'));
        bindBookingButtons(document.getElementById('upcoming-list'));

        document.getElementById('reload-clients').addEventListener('click', () => location.reload());
        document.getElementById('reload-bookings').addEventListener('click', () => location.reload());
    })();
    </script>
</body>
</html>
