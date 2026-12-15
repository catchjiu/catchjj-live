<?php
/**
 * Member popup announcement modal.
 * Expects $active_member_popup (array) from popup_announcement_helpers.
 */
if (empty($active_member_popup)) {
    return;
}

$p = $active_member_popup;
$popup_id = (int)$p['id'];
?>
<div id="member-popup-overlay"
     class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="member-popup-title"
     data-popup-id="<?php echo $popup_id; ?>"
     data-show-frequency="<?php echo htmlspecialchars($p['show_frequency']); ?>">

    <div id="member-popup-panel" class="modal-panel modal-enter w-full max-w-md overflow-hidden relative max-h-[90vh] flex flex-col">
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-accent/60 to-transparent"></div>

        <button id="member-popup-close" type="button"
                class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-lg bg-slate-800/80 text-slate-400 hover:text-slate-200 hover:bg-slate-700 text-xl leading-none transition z-10"
                aria-label="Close">&times;</button>

        <div class="px-6 pt-7 pb-5 border-b border-slate-800/80 flex-shrink-0">
            <?php if (!empty($p['badge_en']) || !empty($p['badge_zh'])): ?>
            <span class="inline-block text-[10px] font-bold uppercase tracking-[0.14em] text-accent bg-accent/10 border border-accent/20 rounded-full px-3 py-1 mb-3 popup-lang-badge"
                  data-lang-en="<?php echo htmlspecialchars($p['badge_en'] ?? ''); ?>"
                  data-lang-zh="<?php echo htmlspecialchars($p['badge_zh'] ?? ''); ?>"><?php echo htmlspecialchars($p['badge_en'] ?: $p['badge_zh']); ?></span>
            <?php endif; ?>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 mb-1">Catch Jiu Jitsu</p>
            <?php if (!empty($p['title_en']) || !empty($p['title_zh'])): ?>
            <h2 id="member-popup-title" class="font-display text-2xl font-semibold text-slate-100 leading-tight popup-lang-title"
                data-lang-en="<?php echo htmlspecialchars($p['title_en'] ?? ''); ?>"
                data-lang-zh="<?php echo htmlspecialchars($p['title_zh'] ?? ''); ?>"><?php echo htmlspecialchars($p['title_en'] ?: $p['title_zh']); ?></h2>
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
                    <div class="popup-html-en prose prose-invert prose-sm max-w-none text-slate-300"><?php echo $p['content_en'] ?? ''; ?></div>
                    <div class="popup-html-zh prose prose-invert prose-sm max-w-none text-slate-300 hidden"><?php echo ($p['content_zh'] ?? '') !== '' ? $p['content_zh'] : ($p['content_en'] ?? ''); ?></div>
                    <div class="popup-html-ja prose prose-invert prose-sm max-w-none text-slate-300 hidden"><?php echo ($p['content_ja'] ?? '') !== '' ? $p['content_ja'] : ($p['content_en'] ?? ''); ?></div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-shrink-0">
                <button id="member-popup-not-interested" type="button"
                        class="w-full py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-sm border border-slate-700 transition popup-lang-btn-secondary"
                        data-lang-en="<?php echo htmlspecialchars($p['btn_secondary_en'] ?? 'Not interested'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($p['btn_secondary_zh'] ?? '不感興趣'); ?>"><?php echo htmlspecialchars($p['btn_secondary_en'] ?? 'Not interested'); ?></button>
                <button id="member-popup-remind-later" type="button"
                        class="w-full py-3 rounded-xl bg-accent hover:bg-accent-dark text-white font-semibold text-sm transition popup-lang-btn-primary"
                        data-lang-en="<?php echo htmlspecialchars($p['btn_primary_en'] ?? 'Remind me later'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($p['btn_primary_zh'] ?? '稍後提醒我'); ?>"
                        data-primary-url="<?php echo htmlspecialchars($p['btn_primary_url'] ?? ''); ?>"><?php echo htmlspecialchars($p['btn_primary_en'] ?? 'Remind me later'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
    .popup-html-content .prose img { max-width: 100%; height: auto; border-radius: 0.5rem; }
    .popup-html-content .prose a { color: #fb7185; }
    .popup-html-content .prose p { margin-bottom: 0.75rem; }
    .popup-html-content .prose ul, .popup-html-content .prose ol { padding-left: 1.25rem; }
</style>
