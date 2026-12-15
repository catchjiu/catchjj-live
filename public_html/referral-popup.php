<?php
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/popup_announcement_helpers.php';

ensurePopupAnnouncementTables($link);

$preview_id = (int)($_GET['preview'] ?? 0);
$lang = (isset($_GET['lang']) && $_GET['lang'] === 'zh') ? 'zh' : 'en';
$htmlLang = $lang === 'zh' ? 'zh-Hant' : 'en';

$active_member_popup = null;
if ($preview_id > 0) {
    $active_member_popup = getPopupAnnouncementById($link, $preview_id);
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($htmlLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popup Preview — Catch Jiu Jitsu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { accent: { DEFAULT: '#e11d48', dark: '#9f1239' } },
                    fontFamily: { sans: ['Inter', 'Noto Sans TC', 'sans-serif'], display: ['Cormorant Garamond', 'serif'] }
                }
            }
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Inter:wght@400;500;600;700&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', 'Noto Sans TC', sans-serif; background: #07070f; color: #e2e2f0; min-height: 100vh; }
        .modal-panel { background: #0d0d20; border: 1px solid #1c1c32; border-radius: 1rem; box-shadow: 0 30px 60px rgba(0,0,0,0.8); }
        @keyframes modalIn { from { opacity:0; transform:scale(0.96) translateY(8px); } to { opacity:1; transform:scale(1) translateY(0); } }
        .modal-enter { animation: modalIn 0.2s ease forwards; }
        .popup-html-content .prose img { max-width: 100%; height: auto; border-radius: 0.5rem; }
        .popup-html-content .prose a { color: #fb7185; }
        .popup-html-content .prose p { margin-bottom: 0.75rem; color: #cbd5e1; font-size: 0.875rem; line-height: 1.6; }
    </style>
</head>
<body class="p-4">

<?php if (!$active_member_popup): ?>
<div class="max-w-lg mx-auto mt-20 text-center">
    <p class="text-slate-400 mb-4">No popup to preview. Open from Admin → Popup Announcements → Preview.</p>
    <a href="admin/manage_popup_announcements.php" class="text-accent underline">Go to Popup Announcements</a>
</div>
<?php else: ?>

<div class="fixed top-4 right-4 z-[70] flex gap-2">
    <a href="?preview=<?php echo $preview_id; ?>&lang=en" class="px-3 py-1.5 rounded-lg text-sm <?php echo $lang === 'en' ? 'bg-accent text-white' : 'bg-slate-800 text-slate-300'; ?>">EN</a>
    <a href="?preview=<?php echo $preview_id; ?>&lang=zh" class="px-3 py-1.5 rounded-lg text-sm <?php echo $lang === 'zh' ? 'bg-accent text-white' : 'bg-slate-800 text-slate-300'; ?>">中文</a>
</div>

<?php
$p = $active_member_popup;
$popup_id = (int)$p['id'];
?>
<div id="member-popup-overlay"
     class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] flex items-center justify-center p-4"
     data-popup-id="<?php echo $popup_id; ?>"
     data-show-frequency="<?php echo htmlspecialchars($p['show_frequency']); ?>">

    <div id="member-popup-panel" class="modal-panel modal-enter w-full max-w-md overflow-hidden relative max-h-[90vh] flex flex-col">
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-accent/60 to-transparent"></div>
        <button type="button" onclick="window.history.back()" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-lg bg-slate-800/80 text-slate-400 hover:text-slate-200 text-xl leading-none z-10">&times;</button>

        <div class="px-6 pt-7 pb-5 border-b border-slate-800/80 flex-shrink-0">
            <?php if (!empty($p['badge_en']) || !empty($p['badge_zh'])): ?>
            <span class="inline-block text-[10px] font-bold uppercase tracking-[0.14em] text-accent bg-accent/10 border border-accent/20 rounded-full px-3 py-1 mb-3 popup-lang-badge"
                  data-lang-en="<?php echo htmlspecialchars($p['badge_en'] ?? ''); ?>"
                  data-lang-zh="<?php echo htmlspecialchars($p['badge_zh'] ?? ''); ?>"><?php echo htmlspecialchars($lang === 'zh' ? ($p['badge_zh'] ?: $p['badge_en']) : ($p['badge_en'] ?: $p['badge_zh'])); ?></span>
            <?php endif; ?>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 mb-1">Catch Jiu Jitsu</p>
            <?php if (!empty($p['title_en']) || !empty($p['title_zh'])): ?>
            <h2 class="font-display text-2xl font-semibold text-slate-100 leading-tight popup-lang-title"
                data-lang-en="<?php echo htmlspecialchars($p['title_en'] ?? ''); ?>"
                data-lang-zh="<?php echo htmlspecialchars($p['title_zh'] ?? ''); ?>"><?php echo htmlspecialchars($lang === 'zh' ? ($p['title_zh'] ?: $p['title_en']) : ($p['title_en'] ?: $p['title_zh'])); ?></h2>
            <?php endif; ?>
        </div>

        <div class="px-6 py-5 overflow-y-auto flex-1">
            <?php if (!empty($p['image_url'])): ?>
            <div class="mb-4 rounded-xl overflow-hidden border border-slate-800">
                <img src="<?php echo htmlspecialchars($p['image_url']); ?>" alt="" class="w-full h-auto block">
            </div>
            <?php endif; ?>

            <div class="<?php echo !empty($p['icon']) ? 'flex items-start gap-3.5' : ''; ?> mb-4">
                <?php if (!empty($p['icon'])): ?>
                <div class="w-10 h-10 rounded-full bg-accent/10 border border-accent/20 flex items-center justify-center text-lg flex-shrink-0"><?php echo $p['icon']; ?></div>
                <?php endif; ?>
                <div class="min-w-0 flex-1 popup-html-content">
                    <div class="popup-html-en <?php echo $lang === 'zh' ? 'hidden' : ''; ?>"><?php echo $p['content_en'] ?? ''; ?></div>
                    <div class="popup-html-zh <?php echo $lang !== 'zh' ? 'hidden' : ''; ?>"><?php echo $p['content_zh'] ?? ''; ?></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button type="button" class="w-full py-3 rounded-xl bg-slate-800 text-slate-300 font-semibold text-sm border border-slate-700 popup-lang-btn-secondary"
                        data-lang-en="<?php echo htmlspecialchars($p['btn_secondary_en'] ?? 'Not interested'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($p['btn_secondary_zh'] ?? '不感興趣'); ?>"><?php echo htmlspecialchars($lang === 'zh' ? ($p['btn_secondary_zh'] ?? '不感興趣') : ($p['btn_secondary_en'] ?? 'Not interested')); ?></button>
                <?php if (!empty($p['btn_primary_url'])): ?>
                <a href="<?php echo htmlspecialchars($p['btn_primary_url']); ?>" class="w-full py-3 rounded-xl bg-accent text-white font-semibold text-sm text-center popup-lang-btn-primary"
                        data-lang-en="<?php echo htmlspecialchars($p['btn_primary_en'] ?? 'Remind me later'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($p['btn_primary_zh'] ?? '稍後提醒我'); ?>"><?php echo htmlspecialchars($lang === 'zh' ? ($p['btn_primary_zh'] ?? '稍後提醒我') : ($p['btn_primary_en'] ?? 'Remind me later')); ?></a>
                <?php else: ?>
                <button type="button" class="w-full py-3 rounded-xl bg-accent text-white font-semibold text-sm popup-lang-btn-primary"
                        data-lang-en="<?php echo htmlspecialchars($p['btn_primary_en'] ?? 'Remind me later'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($p['btn_primary_zh'] ?? '稍後提醒我'); ?>"><?php echo htmlspecialchars($lang === 'zh' ? ($p['btn_primary_zh'] ?? '稍後提醒我') : ($p['btn_primary_en'] ?? 'Remind me later')); ?></button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
</body>
</html>
