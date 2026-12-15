<?php
/**
 * Member booking notification modal (coach-added / no-show).
 * Expects $active_booking_notification from booking_notification_helpers.
 */
if (empty($active_booking_notification)) {
    return;
}

$n = $active_booking_notification;
$notification_id = (int)$n['id'];
?>
<div id="booking-notification-overlay"
     class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[65] flex items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="booking-notification-title"
     data-notification-id="<?php echo $notification_id; ?>">

    <div id="booking-notification-panel" class="modal-panel modal-enter w-full max-w-md overflow-hidden relative max-h-[90vh] flex flex-col">
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-amber-500/60 to-transparent"></div>

        <button id="booking-notification-close" type="button"
                class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-lg bg-slate-800/80 text-slate-400 hover:text-slate-200 hover:bg-slate-700 text-xl leading-none transition z-10"
                aria-label="Close">&times;</button>

        <div class="px-6 pt-7 pb-5 border-b border-slate-800/80 flex-shrink-0">
            <span class="inline-block text-[10px] font-bold uppercase tracking-[0.14em] text-amber-400 bg-amber-400/10 border border-amber-400/20 rounded-full px-3 py-1 mb-3 booking-notif-lang-badge"
                  data-lang-en="Important"
                  data-lang-zh="重要提醒">Important</span>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 mb-1">Catch Jiu Jitsu</p>
            <h2 id="booking-notification-title" class="font-display text-2xl font-semibold text-slate-100 leading-tight booking-notif-lang-title"
                data-lang-en="<?php echo htmlspecialchars($n['title_en'] ?? ''); ?>"
                data-lang-zh="<?php echo htmlspecialchars($n['title_zh'] ?? ''); ?>"><?php echo htmlspecialchars($n['title_en'] ?? ''); ?></h2>
        </div>

        <div class="px-6 py-5 overflow-y-auto flex-1">
            <div class="min-w-0 flex-1 booking-notif-html-content mb-4">
                <div class="booking-notif-html-en prose prose-invert prose-sm max-w-none text-slate-300"><?php echo $n['content_en'] ?? ''; ?></div>
                <div class="booking-notif-html-zh prose prose-invert prose-sm max-w-none text-slate-300 hidden"><?php echo ($n['content_zh'] ?? '') !== '' ? $n['content_zh'] : ($n['content_en'] ?? ''); ?></div>
                <div class="booking-notif-html-ja prose prose-invert prose-sm max-w-none text-slate-300 hidden"><?php echo ($n['content_ja'] ?? '') !== '' ? $n['content_ja'] : ($n['content_en'] ?? ''); ?></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 flex-shrink-0">
                <button id="booking-notification-understood" type="button"
                        class="w-full py-3 rounded-xl bg-accent hover:bg-accent-dark text-white font-semibold text-sm transition booking-notif-lang-btn-understood"
                        data-lang-en="<?php echo htmlspecialchars($n['btn_understood_en'] ?? 'Understood'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($n['btn_understood_zh'] ?? '知道了'); ?>"><?php echo htmlspecialchars($n['btn_understood_en'] ?? 'Understood'); ?></button>
                <button id="booking-notification-remind" type="button"
                        class="w-full py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-sm border border-slate-700 transition booking-notif-lang-btn-remind"
                        data-lang-en="<?php echo htmlspecialchars($n['btn_remind_en'] ?? 'Remind me again'); ?>"
                        data-lang-zh="<?php echo htmlspecialchars($n['btn_remind_zh'] ?? '下次再提醒我'); ?>"><?php echo htmlspecialchars($n['btn_remind_en'] ?? 'Remind me again'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
    .booking-notif-html-content .prose p { margin-bottom: 0.75rem; }
    .booking-notif-html-content .prose ol { padding-left: 1.25rem; margin-bottom: 0.75rem; }
    .booking-notif-html-content .prose li { margin-bottom: 0.35rem; }
</style>
