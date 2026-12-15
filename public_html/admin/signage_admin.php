<?php
/**
 * Signage Design Studio — comprehensive editor for july.php digital display
 */

require_once '../db_config.php';
require_once '../includes/signage_helpers.php';
require_once 'admin_auth.php';
require_once '../includes/signage_technique.php';
requireAdminAccess(['admin', 'coach']);

if (!$link) {
    http_response_code(500);
    die('Database connection unavailable.');
}

signage_ensure_tables($link);
signage_seed_defaults($link);

$defaults = signage_default_settings();
$icon_options = signage_icon_options();
$color_presets = signage_color_presets();

$flash = '';
$flash_type = 'success';
$active_tab = $_GET['tab'] ?? 'overview';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    if ($action === 'add_announcement') {
        $msg    = trim($_POST['message'] ?? '');
        $msg_zh = trim($_POST['message_zh'] ?? '');
        $icon   = trim($_POST['icon'] ?? '⭐');
        $order  = (int)($_POST['sort_order'] ?? 0);
        if ($msg) {
            $stmt = mysqli_prepare($link, "INSERT INTO signage_announcements (message, message_zh, icon, sort_order) VALUES (?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'sssi', $msg, $msg_zh, $icon, $order);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $flash = 'Announcement added.';
            $active_tab = 'ticker';
        } else {
            $flash = 'English message is required.';
            $flash_type = 'error';
            $active_tab = 'ticker';
        }
    }

    if ($action === 'edit_announcement') {
        $id     = (int)($_POST['id'] ?? 0);
        $msg    = trim($_POST['message'] ?? '');
        $msg_zh = trim($_POST['message_zh'] ?? '');
        $icon   = trim($_POST['icon'] ?? '⭐');
        $order  = (int)($_POST['sort_order'] ?? 0);
        if ($id && $msg) {
            $stmt = mysqli_prepare($link, "UPDATE signage_announcements SET message=?, message_zh=?, icon=?, sort_order=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'sssii', $msg, $msg_zh, $icon, $order, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $flash = 'Announcement updated.';
            $active_tab = 'ticker';
        }
    }

    if ($action === 'toggle_announcement') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            mysqli_query($link, "UPDATE signage_announcements SET is_active = NOT is_active WHERE id = $id");
            $flash = 'Announcement updated.';
            $active_tab = 'ticker';
        }
    }

    if ($action === 'delete_announcement') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            mysqli_query($link, "DELETE FROM signage_announcements WHERE id = $id");
            $flash = 'Announcement deleted.';
            $active_tab = 'ticker';
        }
    }

    if ($action === 'move_up' || $action === 'move_down') {
        $id  = (int)($_POST['id'] ?? 0);
        $dir = $action === 'move_up' ? -1 : 1;
        if ($id) {
            $row = mysqli_fetch_assoc(mysqli_query($link, "SELECT sort_order FROM signage_announcements WHERE id=$id"));
            if ($row) {
                $newOrder = (int)$row['sort_order'] + $dir;
                mysqli_query($link, "UPDATE signage_announcements SET sort_order=$newOrder WHERE id=$id");
                $flash = 'Order updated.';
            }
        }
        $active_tab = 'ticker';
    }

    if ($action === 'save_settings') {
        $section = trim($_POST['section'] ?? 'display');
        $active_tab = $section === 'weather' ? 'weather' : $section;

        $field_groups = [
            'display' => ['signage_enabled', 'page_title', 'ticker_label', 'ticker_speed_sec', 'slide_duration_sec', 'logo_url'],
            'slides'  => ['show_slide_schedule', 'show_slide_competitions', 'show_slide_social', 'show_slide_weather',
                          'comp_cta_icon', 'comp_cta_title_en', 'comp_cta_title_zh', 'comp_cta_sub_en', 'comp_cta_sub_zh'],
            'branding'=> ['color_gold', 'color_gold_soft', 'color_crimson', 'color_background'],
            'social'  => ['social_label_en', 'social_label_zh', 'social_title_en', 'social_footer_en', 'social_footer_zh',
                          'instagram_url', 'instagram_handle', 'facebook_url', 'facebook_handle'],
            'weather' => ['tip_title_en', 'tip_title_zh', 'summer_tip_en', 'summer_tip_zh', 'tip_icon', 'weather_lat', 'weather_lon'],
        ];

        $fields = $field_groups[$section] ?? [];
        $values = [];

        foreach ($fields as $field) {
            $textAlt = $field . '_text';
            $raw = trim($_POST[$textAlt] ?? $_POST[$field] ?? '');
            if (strpos($field, 'show_slide_') === 0 || $field === 'signage_enabled') {
                $values[$field] = isset($_POST[$field]) ? '1' : '0';
            } elseif (strpos($field, 'color_') === 0) {
                $values[$field] = signage_sanitize_hex_color($raw, $defaults[$field] ?? '#000000');
            } elseif (in_array($field, ['ticker_speed_sec', 'slide_duration_sec'], true)) {
                $num = max(5, min(120, (int)$raw));
                $values[$field] = (string)$num;
            } elseif (in_array($field, ['weather_lat', 'weather_lon'], true)) {
                $values[$field] = is_numeric($raw) ? $raw : ($defaults[$field] ?? '0');
            } else {
                $values[$field] = $raw;
            }
        }

        if ($fields) {
            signage_save_settings($link, $fields, $values);
            $flash = 'Settings saved.';
        }
    }

    if ($action === 'save_technique_video') {
        $active_tab = 'techvideo';
        $aud = $_POST['audience'] ?? '';
        $raw = trim((string) ($_POST['video_url'] ?? ''));
        $vid = signage_youtube_id($raw);
        if ($aud !== 'kids' && $aud !== 'adults') {
            $flash = 'Choose kids or adults.'; $flash_type = 'error';
        } elseif ($raw !== '' && $vid === '') {
            $flash = 'That does not look like a YouTube link.'; $flash_type = 'error';
        } elseif (!signage_technique_ensure($link)) {
            $flash = 'Run migrations/add_signage_round4.sql first.'; $flash_type = 'error';
        } else {
            $stmt = mysqli_prepare($link, "INSERT INTO signage_technique (audience, video_id) VALUES (?, NULLIF(?, ''))
                ON DUPLICATE KEY UPDATE video_id = VALUES(video_id)");
            mysqli_stmt_bind_param($stmt, 'ss', $aud, $vid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $flash = $vid === '' ? 'Video removed - the TV shows the picture again.' : 'Video saved - it plays on the TV within a minute.';
        }
    }

    if ($action === 'apply_color_preset') {
        $preset_key = trim($_POST['preset_key'] ?? '');
        if (isset($color_presets[$preset_key])) {
            $preset = $color_presets[$preset_key];
            $fields = ['color_gold', 'color_gold_soft', 'color_crimson', 'color_background'];
            $values = [];
            foreach ($fields as $f) {
                $values[$f] = $preset[$f];
            }
            signage_save_settings($link, $fields, $values);
            $flash = 'Color theme applied: ' . $preset['label'];
            $active_tab = 'branding';
        }
    }
}

$announcements = signage_fetch_announcements($link);
$tech_rows = signage_technique_ensure($link) ? signage_technique_fetch($link) : [];
$settings = signage_get_settings($link);
$active_count = count(array_filter($announcements, function ($a) {
    return !empty($a['is_active']);
}));
$visible_slides = (int)($settings['show_slide_schedule'] ?? 1)
    + (int)($settings['show_slide_competitions'] ?? 1)
    + (int)($settings['show_slide_social'] ?? 1)
    + (int)($settings['show_slide_weather'] ?? 1);

mysqli_close($link);

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$tabs = [
    'overview' => ['icon' => '📺', 'label' => 'Overview'],
    'ticker'   => ['icon' => '📣', 'label' => 'Ticker'],
    'slides'   => ['icon' => '🎬', 'label' => 'Slides'],
    'branding' => ['icon' => '🎨', 'label' => 'Branding'],
    'social'   => ['icon' => '📱', 'label' => 'Social & QR'],
    'techvideo' => ['icon' => '&#9654;', 'label' => 'Technique video'],
    'weather'  => ['icon' => '⛅', 'label' => 'Weather & Tips'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signage Design Studio — Catch JJ</title>
    <?php require_once __DIR__ . '/../includes/site_assets.php'; echo cjj_stylesheet_tag(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .studio-tab { border-bottom: 2px solid transparent; color: #94a3b8; transition: color .15s, border-color .15s; }
        .studio-tab:hover { color: #e2e8f0; }
        .studio-tab.active { color: #fbbf24; border-bottom-color: #fbbf24; }
        .field-label { display:block; font-size:12px; font-weight:600; color:#64748b; margin-bottom:4px; text-transform:uppercase; letter-spacing:.04em; }
        .field-input { width:100%; background:#0f172a; border:1px solid rgba(255,255,255,.08); border-radius:10px; padding:9px 12px; font-size:13px; color:#e2e8f0; outline:none; transition:border-color .15s; }
        .field-input:focus { border-color: rgba(251,191,36,.45); }
        .panel { background:#111827; border:1px solid rgba(255,255,255,.06); border-radius:16px; }
        .preview-frame-wrap { background:#000; border-radius:12px; overflow:hidden; border:1px solid rgba(255,255,255,.08); aspect-ratio:16/9; }
        .preview-frame-wrap iframe { width:1920px; height:1080px; border:0; transform-origin: top left; pointer-events:none; }
        .toggle-row { display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-radius:12px; background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); }
        .toggle-row input[type=checkbox] { width:18px; height:18px; accent-color:#fbbf24; }
        .preset-btn { border:1px solid rgba(255,255,255,.1); border-radius:12px; padding:12px; cursor:pointer; transition:transform .15s, border-color .15s; }
        .preset-btn:hover { transform:translateY(-1px); border-color:rgba(251,191,36,.35); }
        .emoji-pick { font-size:18px; padding:4px 6px; border-radius:8px; border:1px solid transparent; background:transparent; cursor:pointer; }
        .emoji-pick:hover { background:rgba(255,255,255,.08); border-color:rgba(255,255,255,.1); }
        .ann-row { display:flex; gap:12px; align-items:center; padding:12px; border-radius:12px; border:1px solid rgba(255,255,255,.06); background:rgba(255,255,255,.02); }
        .ann-row.inactive { opacity:.55; }
        .btn-gold { background:linear-gradient(135deg,#fbbf24,#d97706); color:#111; font-weight:700; border-radius:10px; padding:9px 16px; font-size:13px; transition:opacity .15s; }
        .btn-gold:hover { opacity:.9; }
        .btn-ghost { background:rgba(255,255,255,.06); color:#cbd5e1; font-weight:600; border-radius:10px; padding:7px 12px; font-size:12px; }
        .btn-ghost:hover { background:rgba(255,255,255,.1); }
        .btn-danger { background:rgba(239,68,68,.15); color:#fca5a5; font-weight:600; border-radius:10px; padding:7px 12px; font-size:12px; }
        .stat-card { background:rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.06); border-radius:14px; padding:16px; }
    </style>
</head>
<body class="bg-[#0a0a0f] text-slate-200 min-h-screen">

<!-- Top bar -->
<header class="sticky top-0 z-30 bg-[#0c0c0f]/95 backdrop-blur border-b border-white/[0.06]">
    <div class="max-w-[1600px] mx-auto px-5 py-3 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="admin_dashboard.php" class="text-slate-500 hover:text-slate-300 text-sm font-semibold shrink-0">&larr; Dashboard</a>
            <span class="text-slate-700">|</span>
            <div class="min-w-0">
                <h1 class="font-black text-lg text-white truncate">📺 Signage Design Studio</h1>
                <p class="text-[11px] text-slate-500 truncate">Design &amp; manage the gym TV display · <code class="text-slate-600">/admin/july.php</code></p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="reloadPreview()" class="btn-ghost">↻ Refresh Preview</button>
            <a href="/admin/july.php" target="_blank" class="btn-gold">Open Live Display ↗</a>
        </div>
    </div>
    <nav class="max-w-[1600px] mx-auto px-5 flex gap-5 overflow-x-auto">
        <?php foreach ($tabs as $key => $tab): ?>
        <a href="?tab=<?= h($key) ?>" class="studio-tab whitespace-nowrap py-3 text-sm font-semibold <?= $active_tab === $key ? 'active' : '' ?>">
            <?= $tab['icon'] ?> <?= h($tab['label']) ?>
        </a>
        <?php endforeach; ?>
    </nav>
</header>

<div class="max-w-[1600px] mx-auto px-5 py-6">
    <?php if ($flash): ?>
    <div class="mb-5 px-4 py-3 rounded-xl font-semibold text-sm <?= $flash_type === 'error' ? 'bg-red-500/15 text-red-300 border border-red-500/20' : 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/20' ?>">
        <?= h($flash) ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">

        <!-- Editor panel -->
        <div class="xl:col-span-3 space-y-5">

            <?php if ($active_tab === 'overview'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Display Overview</h2>
                    <p class="text-sm text-slate-500 mt-1">Your signage rotates <?= h($visible_slides) ?> slide<?= $visible_slides !== 1 ? 's' : '' ?> with a live class schedule on the left panel.</p>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="stat-card">
                        <div class="text-2xl font-black text-amber-400"><?= count($announcements) ?></div>
                        <div class="text-xs text-slate-500 mt-1">Ticker items</div>
                    </div>
                    <div class="stat-card">
                        <div class="text-2xl font-black text-emerald-400"><?= $active_count ?></div>
                        <div class="text-xs text-slate-500 mt-1">Active ticker</div>
                    </div>
                    <div class="stat-card">
                        <div class="text-2xl font-black text-violet-400"><?= $visible_slides ?></div>
                        <div class="text-xs text-slate-500 mt-1">Visible slides</div>
                    </div>
                    <div class="stat-card">
                        <div class="text-2xl font-black <?= ($settings['signage_enabled'] ?? '1') === '1' ? 'text-emerald-400' : 'text-red-400' ?>"><?= ($settings['signage_enabled'] ?? '1') === '1' ? 'ON' : 'OFF' ?></div>
                        <div class="text-xs text-slate-500 mt-1">Display status</div>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-3">
                    <a href="?tab=ticker" class="panel p-4 hover:border-amber-500/30 transition block">
                        <div class="font-bold text-white">📣 Edit Ticker</div>
                        <p class="text-xs text-slate-500 mt-1">Scrolling announcements at the top of the screen</p>
                    </a>
                    <a href="?tab=branding" class="panel p-4 hover:border-amber-500/30 transition block">
                        <div class="font-bold text-white">🎨 Brand Colors</div>
                        <p class="text-xs text-slate-500 mt-1">Gold, crimson, and background theme</p>
                    </a>
                    <a href="manage_upcoming_competitions.php" class="panel p-4 hover:border-amber-500/30 transition block">
                        <div class="font-bold text-white">🏆 Competitions</div>
                        <p class="text-xs text-slate-500 mt-1">Manage upcoming events shown on slide 2</p>
                    </a>
                    <a href="weekly_view.php" class="panel p-4 hover:border-amber-500/30 transition block">
                        <div class="font-bold text-white">📅 Class Schedule</div>
                        <p class="text-xs text-slate-500 mt-1">Schedule data is pulled from weekly classes</p>
                    </a>
                </div>
                <form method="POST" class="panel p-5 space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="section" value="display">
                    <h3 class="font-bold text-white">Display Controls</h3>
                    <label class="toggle-row cursor-pointer">
                        <span><span class="font-semibold text-sm">Enable signage display</span><br><span class="text-xs text-slate-500">When off, the TV page shows a maintenance message</span></span>
                        <input type="checkbox" name="signage_enabled" value="1" <?= ($settings['signage_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    </label>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="field-label">Browser Tab Title</label>
                            <input class="field-input" name="page_title" value="<?= h($settings['page_title'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="field-label">Logo URL</label>
                            <input class="field-input" name="logo_url" value="<?= h($settings['logo_url'] ?? '') ?>" placeholder="/logo.png">
                        </div>
                        <div>
                            <label class="field-label">Ticker Label (top-left badge)</label>
                            <input class="field-input" name="ticker_label" value="<?= h($settings['ticker_label'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="field-label">Ticker scroll speed (seconds)</label>
                            <input class="field-input" type="number" min="5" max="120" name="ticker_speed_sec" value="<?= h($settings['ticker_speed_sec'] ?? '40') ?>">
                        </div>
                        <div>
                            <label class="field-label">Slide duration (seconds)</label>
                            <input class="field-input" type="number" min="5" max="120" name="slide_duration_sec" value="<?= h($settings['slide_duration_sec'] ?? '12') ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn-gold">Save Display Settings</button>
                </form>
            </section>

            <?php elseif ($active_tab === 'ticker'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Ticker Announcements</h2>
                    <p class="text-sm text-slate-500 mt-1">Bilingual messages scroll across the top bar. Lower sort order appears first.</p>
                </div>
                <form method="POST" class="panel p-5 space-y-4 border border-white/[0.04]">
                    <input type="hidden" name="action" value="add_announcement">
                    <h3 class="font-bold text-amber-400 text-sm uppercase tracking-wide">Add Announcement</h3>
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="field-label">English *</label>
                            <input class="field-input" name="message" required placeholder="Free trial class available">
                        </div>
                        <div>
                            <label class="field-label">Chinese 中文</label>
                            <input class="field-input" name="message_zh" placeholder="免費試聽課開放預約">
                        </div>
                        <div>
                            <label class="field-label">Icon</label>
                            <div class="flex items-center gap-2 flex-wrap">
                                <input class="field-input w-20 text-center text-xl" name="icon" id="add-icon" value="⭐" maxlength="8">
                                <?php foreach ($icon_options as $em): ?>
                                <button type="button" class="emoji-pick" onclick="document.getElementById('add-icon').value='<?= $em ?>'"><?= $em ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Sort Order</label>
                            <input class="field-input w-28" type="number" name="sort_order" value="0" min="0">
                        </div>
                    </div>
                    <button type="submit" class="btn-gold">Add to Ticker</button>
                </form>

                <?php if (empty($announcements)): ?>
                <p class="text-center text-slate-500 text-sm py-6">No custom announcements — default fallbacks will show until you add one.</p>
                <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($announcements as $ann): ?>
                    <div class="ann-row <?= $ann['is_active'] ? '' : 'inactive' ?>">
                        <span class="text-2xl shrink-0"><?= h($ann['icon']) ?></span>
                        <form method="POST" class="flex-1 grid md:grid-cols-2 gap-2 min-w-0">
                            <input type="hidden" name="action" value="edit_announcement">
                            <input type="hidden" name="id" value="<?= (int)$ann['id'] ?>">
                            <input class="field-input" name="message" value="<?= h($ann['message']) ?>" required>
                            <input class="field-input" name="message_zh" value="<?= h($ann['message_zh'] ?? '') ?>">
                            <div class="flex gap-2 md:col-span-2">
                                <input class="field-input w-16 text-center text-lg" name="icon" value="<?= h($ann['icon']) ?>" maxlength="8">
                                <input class="field-input w-24" type="number" name="sort_order" value="<?= (int)$ann['sort_order'] ?>" min="0">
                                <button type="submit" class="btn-ghost">Save</button>
                            </div>
                        </form>
                        <div class="flex flex-col gap-1 shrink-0">
                            <span class="text-[10px] font-bold uppercase tracking-wide text-center px-2 py-0.5 rounded-full <?= $ann['is_active'] ? 'bg-emerald-500/20 text-emerald-400' : 'bg-slate-700 text-slate-400' ?>"><?= $ann['is_active'] ? 'Live' : 'Hidden' ?></span>
                            <div class="flex gap-1">
                                <form method="POST"><input type="hidden" name="action" value="toggle_announcement"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><button class="btn-ghost text-[11px]"><?= $ann['is_active'] ? 'Hide' : 'Show' ?></button></form>
                                <form method="POST"><input type="hidden" name="action" value="move_up"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><button class="btn-ghost text-[11px]">↑</button></form>
                                <form method="POST"><input type="hidden" name="action" value="move_down"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><button class="btn-ghost text-[11px]">↓</button></form>
                                <form method="POST" onsubmit="return confirm('Delete this announcement?')"><input type="hidden" name="action" value="delete_announcement"><input type="hidden" name="id" value="<?= (int)$ann['id'] ?>"><button class="btn-danger text-[11px]">✕</button></form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <?php elseif ($active_tab === 'slides'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Slide Content</h2>
                    <p class="text-sm text-slate-500 mt-1">Choose which rotating slides appear on the right panel.</p>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="section" value="slides">
                    <div class="space-y-2">
                        <label class="toggle-row cursor-pointer"><span class="font-semibold text-sm">📅 Weekly Schedule</span><input type="checkbox" name="show_slide_schedule" value="1" <?= ($settings['show_slide_schedule'] ?? '1') === '1' ? 'checked' : '' ?>></label>
                        <label class="toggle-row cursor-pointer"><span class="font-semibold text-sm">🏆 Competition Spotlight</span><input type="checkbox" name="show_slide_competitions" value="1" <?= ($settings['show_slide_competitions'] ?? '1') === '1' ? 'checked' : '' ?>></label>
                        <label class="toggle-row cursor-pointer"><span class="font-semibold text-sm">📱 Social Media &amp; QR Codes</span><input type="checkbox" name="show_slide_social" value="1" <?= ($settings['show_slide_social'] ?? '1') === '1' ? 'checked' : '' ?>></label>
                        <label class="toggle-row cursor-pointer"><span class="font-semibold text-sm">⛅ Kaohsiung Weather &amp; Training Tip</span><input type="checkbox" name="show_slide_weather" value="1" <?= ($settings['show_slide_weather'] ?? '1') === '1' ? 'checked' : '' ?>></label>
                    </div>
                    <div class="panel p-5 space-y-4 border border-white/[0.04]">
                        <h3 class="font-bold text-white text-sm">Competition Slide — Call to Action</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div><label class="field-label">Icon</label><input class="field-input w-20 text-center text-xl" name="comp_cta_icon" value="<?= h($settings['comp_cta_icon'] ?? '🥋') ?>"></div>
                            <div></div>
                            <div><label class="field-label">Title EN</label><input class="field-input" name="comp_cta_title_en" value="<?= h($settings['comp_cta_title_en'] ?? '') ?>"></div>
                            <div><label class="field-label">Title 中文</label><input class="field-input" name="comp_cta_title_zh" value="<?= h($settings['comp_cta_title_zh'] ?? '') ?>"></div>
                            <div><label class="field-label">Subtitle EN</label><input class="field-input" name="comp_cta_sub_en" value="<?= h($settings['comp_cta_sub_en'] ?? '') ?>"></div>
                            <div><label class="field-label">Subtitle 中文</label><input class="field-input" name="comp_cta_sub_zh" value="<?= h($settings['comp_cta_sub_zh'] ?? '') ?>"></div>
                        </div>
                    </div>
                    <button type="submit" class="btn-gold">Save Slide Settings</button>
                </form>
            </section>

            <?php elseif ($active_tab === 'branding'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Brand &amp; Colors</h2>
                    <p class="text-sm text-slate-500 mt-1">Customize the luxury gold/crimson theme used across the display.</p>
                </div>
                <div class="grid md:grid-cols-3 gap-3">
                    <?php foreach ($color_presets as $key => $preset): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="apply_color_preset">
                        <input type="hidden" name="preset_key" value="<?= h($key) ?>">
                        <button type="submit" class="preset-btn w-full text-left">
                            <div class="flex gap-2 mb-2">
                                <span class="w-6 h-6 rounded-full border border-white/10" style="background:<?= h($preset['color_gold']) ?>"></span>
                                <span class="w-6 h-6 rounded-full border border-white/10" style="background:<?= h($preset['color_crimson']) ?>"></span>
                                <span class="w-6 h-6 rounded-full border border-white/10" style="background:<?= h($preset['color_background']) ?>"></span>
                            </div>
                            <div class="font-bold text-sm text-white"><?= h($preset['label']) ?></div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Click to apply</div>
                        </button>
                    </form>
                    <?php endforeach; ?>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="section" value="branding">
                    <div class="grid md:grid-cols-2 gap-4">
                        <?php
                        $color_fields = [
                            'color_gold' => 'Primary Gold',
                            'color_gold_soft' => 'Soft Gold',
                            'color_crimson' => 'Accent Crimson',
                            'color_background' => 'Background',
                        ];
                        foreach ($color_fields as $field => $label):
                        ?>
                        <div>
                            <label class="field-label"><?= h($label) ?></label>
                            <div class="flex gap-2 items-center">
                                <input type="color" name="<?= h($field) ?>" value="<?= h($settings[$field] ?? $defaults[$field]) ?>" class="w-12 h-10 rounded-lg border-0 cursor-pointer bg-transparent">
                                <input class="field-input font-mono" name="<?= h($field) ?>_text" value="<?= h($settings[$field] ?? $defaults[$field]) ?>" oninput="this.previousElementSibling.value=this.value" onchange="document.querySelector('[name=<?= h($field) ?>]').value=this.value">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="text-xs text-slate-500">Use the color picker — hex values sync automatically on save via the picker input.</p>
                    <button type="submit" class="btn-gold">Save Brand Colors</button>
                </form>
            </section>

            <?php elseif ($active_tab === 'social'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Social Media &amp; QR Codes</h2>
                    <p class="text-sm text-slate-500 mt-1">QR codes are generated from the URLs below. Handles are shown under each code.</p>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="section" value="social">
                    <div class="grid md:grid-cols-2 gap-4">
                        <div><label class="field-label">Section Label EN</label><input class="field-input" name="social_label_en" value="<?= h($settings['social_label_en'] ?? '') ?>"></div>
                        <div><label class="field-label">Section Label 中文</label><input class="field-input" name="social_label_zh" value="<?= h($settings['social_label_zh'] ?? '') ?>"></div>
                        <div class="md:col-span-2"><label class="field-label">Slide Title</label><input class="field-input" name="social_title_en" value="<?= h($settings['social_title_en'] ?? '') ?>"></div>
                        <div class="md:col-span-2"><label class="field-label">Footer EN</label><input class="field-input" name="social_footer_en" value="<?= h($settings['social_footer_en'] ?? '') ?>"></div>
                        <div class="md:col-span-2"><label class="field-label">Footer 中文</label><input class="field-input" name="social_footer_zh" value="<?= h($settings['social_footer_zh'] ?? '') ?>"></div>
                    </div>
                    <div class="panel p-5 space-y-4 border border-pink-500/20">
                        <h3 class="font-bold text-pink-300 text-sm">📸 Instagram</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div><label class="field-label">Profile URL</label><input class="field-input" name="instagram_url" value="<?= h($settings['instagram_url'] ?? '') ?>"></div>
                            <div><label class="field-label">Handle</label><input class="field-input" name="instagram_handle" value="<?= h($settings['instagram_handle'] ?? '') ?>"></div>
                        </div>
                    </div>
                    <div class="panel p-5 space-y-4 border border-blue-500/20">
                        <h3 class="font-bold text-blue-300 text-sm">👍 Facebook</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div><label class="field-label">Page URL</label><input class="field-input" name="facebook_url" value="<?= h($settings['facebook_url'] ?? '') ?>"></div>
                            <div><label class="field-label">Handle</label><input class="field-input" name="facebook_handle" value="<?= h($settings['facebook_handle'] ?? '') ?>"></div>
                        </div>
                    </div>
                    <button type="submit" class="btn-gold">Save Social Settings</button>
                </form>
            </section>

            <?php elseif ($active_tab === 'techvideo'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Technique of the week &middot; YouTube video</h2>
                    <p class="text-sm text-slate-500 mt-1">Paste a YouTube link (watch, youtu.be or Shorts). The TV plays it muted on a loop instead of the picture. Leave it empty to go back to the picture. Title and text are still edited in the staff app.</p>
                </div>
                <?php foreach (['kids' => 'Kids', 'adults' => 'Adults'] as $aud => $label): $vid = $tech_rows[$aud]['videoId'] ?? ''; ?>
                <form method="POST" class="panel p-5 space-y-3 border border-white/[0.04]">
                    <input type="hidden" name="action" value="save_technique_video">
                    <input type="hidden" name="audience" value="<?= h($aud) ?>">
                    <h3 class="font-bold text-white text-sm"><?= h($label) ?><?php if (!empty($tech_rows[$aud]['titleEn'])): ?> &middot; <span class="text-slate-400"><?= h($tech_rows[$aud]['titleEn']) ?></span><?php endif; ?></h3>
                    <input class="field-input" name="video_url" placeholder="https://www.youtube.com/watch?v=..." value="<?= $vid ? h('https://youtu.be/' . $vid) : '' ?>">
                    <?php if ($vid): ?><img src="https://i.ytimg.com/vi/<?= h($vid) ?>/hqdefault.jpg" alt="" class="rounded-lg w-64"><?php endif; ?>
                    <button type="submit" class="btn-gold">Save <?= h($label) ?> video</button>
                </form>
                <?php endforeach; ?>
            </section>

            <?php elseif ($active_tab === 'weather'): ?>
            <section class="panel p-6 space-y-5">
                <div>
                    <h2 class="text-xl font-black text-white">Weather &amp; Training Tips</h2>
                    <p class="text-sm text-slate-500 mt-1">Live weather for Kaohsiung plus a bilingual tip card on the weather slide.</p>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_settings">
                    <input type="hidden" name="section" value="weather">
                    <div class="grid md:grid-cols-2 gap-4">
                        <div><label class="field-label">Latitude</label><input class="field-input" name="weather_lat" value="<?= h($settings['weather_lat'] ?? '') ?>"></div>
                        <div><label class="field-label">Longitude</label><input class="field-input" name="weather_lon" value="<?= h($settings['weather_lon'] ?? '') ?>"></div>
                        <div><label class="field-label">Tip Title EN</label><input class="field-input" name="tip_title_en" value="<?= h($settings['tip_title_en'] ?? '') ?>"></div>
                        <div><label class="field-label">Tip Title 中文</label><input class="field-input" name="tip_title_zh" value="<?= h($settings['tip_title_zh'] ?? '') ?>"></div>
                        <div><label class="field-label">Tip Icon</label><input class="field-input w-20 text-center text-xl" name="tip_icon" id="tip-icon" value="<?= h($settings['tip_icon'] ?? '🥤') ?>"></div>
                        <div class="flex flex-wrap gap-1 items-end pb-1">
                            <?php foreach ($icon_options as $em): ?>
                            <button type="button" class="emoji-pick" onclick="document.getElementById('tip-icon').value='<?= $em ?>'"><?= $em ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div><label class="field-label">Tip Text EN</label><textarea class="field-input" name="summer_tip_en" rows="3"><?= h($settings['summer_tip_en'] ?? '') ?></textarea></div>
                        <div><label class="field-label">Tip Text 中文</label><textarea class="field-input" name="summer_tip_zh" rows="3"><?= h($settings['summer_tip_zh'] ?? '') ?></textarea></div>
                    </div>
                    <button type="submit" class="btn-gold">Save Weather &amp; Tips</button>
                </form>
            </section>
            <?php endif; ?>

        </div>

        <!-- Live preview -->
        <div class="xl:col-span-2">
            <div class="panel p-4 sticky top-36">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-white text-sm">Live Preview</h3>
                    <span class="text-[10px] text-slate-500 uppercase tracking-wider">1920×1080 scaled</span>
                </div>
                <div class="preview-frame-wrap" id="preview-wrap">
                    <iframe id="preview-frame" src="/admin/july.php" title="Signage preview"></iframe>
                </div>
                <p class="text-[11px] text-slate-500 mt-3 leading-relaxed">
                    Changes to ticker, colors, and slide text appear within ~10 minutes on the TV, or immediately after refreshing the display browser. Use <strong class="text-slate-400">Refresh Preview</strong> here to check your work.
                </p>
            </div>
        </div>

    </div>
</div>

<script>
function reloadPreview() {
    const frame = document.getElementById('preview-frame');
    frame.src = '/admin/july.php?_=' + Date.now();
}

function scalePreview() {
    const wrap = document.getElementById('preview-wrap');
    const frame = document.getElementById('preview-frame');
    if (!wrap || !frame) return;
    const scale = wrap.clientWidth / 1920;
    frame.style.transform = 'scale(' + scale + ')';
    wrap.style.height = (1080 * scale) + 'px';
}

window.addEventListener('load', scalePreview);
window.addEventListener('resize', scalePreview);

// Sync color picker text fields with hidden color inputs on branding form submit
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        ['color_gold','color_gold_soft','color_crimson','color_background'].forEach(name => {
            const picker = form.querySelector('[name="' + name + '"]');
            const text = form.querySelector('[name="' + name + '_text"]');
            if (picker && text) picker.value = text.value;
        });
    });
});
</script>
</body>
</html>
