<?php
/**
 * Shared class detail — goal, notes, videos, breakdown, discussion.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_config.php';
require_once dirname(__DIR__) . '/admin/admin_auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$lang = oto_resolve_lang();
$booking_id = (int) ($_GET['id'] ?? 0);
$is_admin = hasAdminAccess(['admin', 'coach']);

if (!$is_admin) {
    oto_require_member();
} elseif (empty($_SESSION['loggedin']) && empty($_SESSION['admin_loggedin'])) {
    oto_require_admin();
}

$booking = oto_get_booking($link, $booking_id);
if (!$booking || !oto_can_view_booking($booking, oto_current_user_id(), $is_admin)) {
    http_response_code(404);
    echo $lang === 'zh' ? '找不到課程。' : 'Class not found.';
    exit;
}

$videos = oto_list_videos($link, $booking_id);
$messages = oto_list_messages($link, $booking_id);
$apiUrl = app_path('/1to1/api.php');
$backUrl = $is_admin ? app_path('/1to1/admin/index.php') : app_path('/1to1/dashboard.php');
$classUrl = app_path('/1to1/class.php') . '?id=' . $booking_id;
$name = trim(($booking['first_name'] ?? '') . ' ' . ($booking['last_name'] ?? ''));

$videos_before = [];
$videos_after = [];
foreach ($videos as $v) {
    if (($v['phase'] ?? '') === 'after') {
        $videos_after[] = $v;
    } else {
        $videos_before[] = $v;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(oto_t('class_detail'), ENT_QUOTES, 'UTF-8'); ?> — Catch</title>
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
    <style>
        .yt-wrap { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 0.75rem; }
        .yt-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .msg-bubble { border: 1px solid rgba(255,255,255,0.08); border-radius: 0.9rem; padding: 0.75rem 0.9rem; background: rgba(255,255,255,0.03); }
        .msg-mine { border-color: rgba(124,58,237,0.35); background: rgba(124,58,237,0.12); }
        textarea.oto-input { min-height: 6rem; resize: vertical; }
    </style>
</head>
<body class="oto-bg antialiased">
    <header class="border-b border-white/[0.06] bg-[#0c0c0f]/90 backdrop-blur sticky top-0 z-30">
        <div class="max-w-3xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="text-xs uppercase tracking-widest text-slate-500 hover:text-violet-400 no-underline">
                    ← <?php echo htmlspecialchars(oto_t('back_dashboard'), ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <h1 class="cjj-page-title !text-2xl mt-1"><?php echo htmlspecialchars(oto_t('class_detail'), ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="text-sm text-slate-400 mt-1">
                    <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
                    · <?php echo htmlspecialchars($booking['booking_date'] . ' ' . $booking['start_time'] . '–' . $booking['end_time'], ENT_QUOTES, 'UTF-8'); ?>
                    · <span class="uppercase tracking-wide text-xs <?php echo $booking['status'] === 'confirmed' ? 'text-emerald-400' : 'text-orange-400'; ?>">
                        <?php echo htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </p>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a href="<?php echo htmlspecialchars($classUrl . '&lang=en', ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $lang === 'en' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">EN</a>
                <span class="text-slate-700">|</span>
                <a href="<?php echo htmlspecialchars($classUrl . '&lang=zh', ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $lang === 'zh' ? 'text-violet-400 font-bold' : 'text-slate-500'; ?> no-underline">中文</a>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-8 pb-20 space-y-5">
        <!-- Goal -->
        <section class="dash-card p-5">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-3"><?php echo htmlspecialchars(oto_t('client_goal'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if ($is_admin): ?>
                <p class="text-slate-200 whitespace-pre-wrap text-sm leading-relaxed" id="goal-display">
                    <?php echo $booking['client_goal']
                        ? htmlspecialchars($booking['client_goal'], ENT_QUOTES, 'UTF-8')
                        : htmlspecialchars(oto_t('no_goal'), ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php else: ?>
                <textarea id="client-goal" class="oto-input" placeholder="<?php echo htmlspecialchars(oto_t('goal_placeholder'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) ($booking['client_goal'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                <button type="button" id="save-goal" class="btn-dark mt-3"><?php echo htmlspecialchars(oto_t('save'), ENT_QUOTES, 'UTF-8'); ?></button>
            <?php endif; ?>
        </section>

        <!-- Admin notes -->
        <section class="dash-card p-5">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-3"><?php echo htmlspecialchars(oto_t('admin_notes'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php if ($is_admin): ?>
                <textarea id="admin-notes" class="oto-input" placeholder="Private coaching notes…"><?php echo htmlspecialchars((string) ($booking['admin_notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                <button type="button" id="save-notes" class="btn-dark mt-3"><?php echo htmlspecialchars(oto_t('save'), ENT_QUOTES, 'UTF-8'); ?></button>
            <?php else: ?>
                <p class="text-slate-200 whitespace-pre-wrap text-sm leading-relaxed">
                    <?php echo $booking['admin_notes']
                        ? htmlspecialchars($booking['admin_notes'], ENT_QUOTES, 'UTF-8')
                        : htmlspecialchars(oto_t('no_notes'), ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>
        </section>

        <!-- Videos -->
        <section class="dash-card p-5">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-4"><?php echo htmlspecialchars(oto_t('videos'), ENT_QUOTES, 'UTF-8'); ?></h2>

            <h3 class="text-sm font-semibold text-violet-300 mb-2"><?php echo htmlspecialchars(oto_t('videos_before'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <div id="videos-before" class="space-y-4 mb-6">
                <?php if (empty($videos_before)): ?>
                    <p class="text-slate-500 text-sm empty-before"><?php echo htmlspecialchars(oto_t('no_videos'), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <?php foreach ($videos_before as $v): ?>
                    <?php require __DIR__ . '/includes/video_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <h3 class="text-sm font-semibold text-violet-300 mb-2"><?php echo htmlspecialchars(oto_t('videos_after'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <div id="videos-after" class="space-y-4 mb-4">
                <?php if (empty($videos_after)): ?>
                    <p class="text-slate-500 text-sm empty-after"><?php echo htmlspecialchars(oto_t('no_videos'), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <?php foreach ($videos_after as $v): ?>
                    <?php require __DIR__ . '/includes/video_card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($is_admin): ?>
            <div class="border-t border-white/10 pt-4 mt-2 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400"><?php echo htmlspecialchars(oto_t('add_video'), ENT_QUOTES, 'UTF-8'); ?></p>
                <input type="url" id="video-url" class="oto-input" placeholder="https://youtube.com/watch?v=…">
                <input type="text" id="video-label" class="oto-input" placeholder="<?php echo htmlspecialchars(oto_t('video_label'), ENT_QUOTES, 'UTF-8'); ?>">
                <select id="video-phase" class="oto-input">
                    <option value="before"><?php echo htmlspecialchars(oto_t('videos_before'), ENT_QUOTES, 'UTF-8'); ?></option>
                    <option value="after"><?php echo htmlspecialchars(oto_t('videos_after'), ENT_QUOTES, 'UTF-8'); ?></option>
                </select>
                <button type="button" id="add-video" class="btn-dark"><?php echo htmlspecialchars(oto_t('add_video'), ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
            <?php endif; ?>
        </section>

        <!-- Breakdown -->
        <section class="dash-card p-5">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-3"><?php echo htmlspecialchars(oto_t('class_breakdown'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <textarea id="class-breakdown" class="oto-input" placeholder="<?php echo $lang === 'zh' ? '這堂課練了什麼、重點、回家練習…' : 'What we covered, key points, homework…'; ?>"><?php echo htmlspecialchars((string) ($booking['class_breakdown'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            <button type="button" id="save-breakdown" class="btn-dark mt-3"><?php echo htmlspecialchars(oto_t('save'), ENT_QUOTES, 'UTF-8'); ?></button>
        </section>

        <!-- Discussion -->
        <section class="dash-card p-5">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-4"><?php echo htmlspecialchars(oto_t('discussion'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <div id="messages" class="space-y-3 mb-4">
                <?php if (empty($messages)): ?>
                    <p class="text-slate-500 text-sm" id="no-messages"><?php echo htmlspecialchars(oto_t('no_messages'), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php else: ?>
                    <?php foreach ($messages as $m):
                        $mine = (int) $m['user_id'] === oto_current_user_id();
                        $author = trim(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? ''));
                    ?>
                    <div class="msg-bubble <?php echo $mine ? 'msg-mine' : ''; ?>">
                        <div class="flex justify-between gap-2 mb-1">
                            <span class="text-xs font-bold text-slate-300"><?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="text-[10px] text-slate-500"><?php echo htmlspecialchars((string) $m['created_at'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <p class="text-sm text-slate-200 whitespace-pre-wrap"><?php echo htmlspecialchars($m['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <textarea id="message-body" class="oto-input !min-h-[4.5rem]" placeholder="<?php echo htmlspecialchars(oto_t('message_placeholder'), ENT_QUOTES, 'UTF-8'); ?>"></textarea>
            <button type="button" id="post-message" class="cjj-btn-primary !inline-flex !w-auto mt-3"><?php echo htmlspecialchars(oto_t('post_message'), ENT_QUOTES, 'UTF-8'); ?></button>
        </section>
    </main>

    <div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 hidden bg-violet-700 text-white px-4 py-3 rounded-xl text-sm shadow-lg z-50"></div>

    <script>
    (function () {
        const apiUrl = <?php echo json_encode($apiUrl, JSON_UNESCAPED_SLASHES); ?>;
        const bookingId = <?php echo (int) $booking_id; ?>;
        const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
        const uid = <?php echo (int) oto_current_user_id(); ?>;
        const toast = document.getElementById('toast');

        function showToast(msg) {
            toast.textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 2400);
        }

        async function post(payload) {
            const res = await fetch(apiUrl, {
                method: 'POST',
                body: new URLSearchParams(payload),
                credentials: 'same-origin'
            });
            return res.json();
        }

        async function saveFields(extra) {
            const payload = Object.assign({ action: 'save_class', booking_id: String(bookingId) }, extra);
            const data = await post(payload);
            showToast(data.message || (data.ok ? 'OK' : 'Error'));
        }

        const saveGoal = document.getElementById('save-goal');
        if (saveGoal) {
            saveGoal.addEventListener('click', () => saveFields({
                client_goal: document.getElementById('client-goal').value
            }));
        }
        const saveNotes = document.getElementById('save-notes');
        if (saveNotes) {
            saveNotes.addEventListener('click', () => saveFields({
                admin_notes: document.getElementById('admin-notes').value,
                class_breakdown: document.getElementById('class-breakdown').value
            }));
        }
        document.getElementById('save-breakdown').addEventListener('click', () => {
            const payload = { class_breakdown: document.getElementById('class-breakdown').value };
            if (isAdmin) {
                payload.admin_notes = document.getElementById('admin-notes')
                    ? document.getElementById('admin-notes').value
                    : '';
            } else {
                payload.client_goal = document.getElementById('client-goal')
                    ? document.getElementById('client-goal').value
                    : '';
            }
            saveFields(payload);
        });

        const addVideoBtn = document.getElementById('add-video');
        if (addVideoBtn) {
            addVideoBtn.addEventListener('click', async () => {
                const data = await post({
                    action: 'add_video',
                    booking_id: String(bookingId),
                    youtube_url: document.getElementById('video-url').value,
                    label: document.getElementById('video-label').value,
                    phase: document.getElementById('video-phase').value
                });
                showToast(data.message || (data.ok ? 'OK' : 'Error'));
                if (data.ok) location.reload();
            });
        }

        document.querySelectorAll('.delete-video').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Remove this video?')) return;
                const data = await post({
                    action: 'delete_video',
                    video_id: btn.getAttribute('data-id')
                });
                showToast(data.message || (data.ok ? 'OK' : 'Error'));
                if (data.ok) location.reload();
            });
        });

        document.getElementById('post-message').addEventListener('click', async () => {
            const body = document.getElementById('message-body').value;
            const data = await post({
                action: 'add_message',
                booking_id: String(bookingId),
                body
            });
            showToast(data.message || (data.ok ? 'OK' : 'Error'));
            if (data.ok) location.reload();
        });
    })();
    </script>
</body>
</html>
