<?php
/**
 * Member referral popup — included on dashboard after login.
 * Expects $show_referral_popup_modal (bool).
 */
if (empty($show_referral_popup_modal)) {
    return;
}
?>
<div id="referral-popup-overlay" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="referral-popup-title">
    <div id="referral-popup-panel" class="modal-panel modal-enter w-full max-w-md overflow-hidden relative">
        <div class="absolute top-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-accent/60 to-transparent"></div>

        <button id="referral-popup-close" type="button" class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center rounded-lg bg-slate-800/80 text-slate-400 hover:text-slate-200 hover:bg-slate-700 text-xl leading-none transition z-10" aria-label="Close">&times;</button>

        <div class="px-6 pt-7 pb-5 border-b border-slate-800/80">
            <span class="inline-block text-[10px] font-bold uppercase tracking-[0.14em] text-accent bg-accent/10 border border-accent/20 rounded-full px-3 py-1 mb-3 lang" data-lang-en="Limited Time" data-lang-zh="限時優惠">Limited Time</span>
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-slate-500 mb-1">Catch Jiu Jitsu</p>
            <h2 id="referral-popup-title" class="font-display text-2xl font-semibold text-slate-100 leading-tight lang" data-lang-en="Refer a friend, get 1 month free" data-lang-zh="介紹朋友入會，即享一個月免費會籍">Refer a friend, get 1 month free</h2>
        </div>

        <div class="px-6 py-5">
            <div class="flex items-start gap-3.5 mb-4">
                <div class="w-10 h-10 rounded-full bg-accent/10 border border-accent/20 flex items-center justify-center text-lg flex-shrink-0">&#128101;</div>
                <div>
                    <p class="text-sm text-slate-300 leading-relaxed lang" data-lang-en="Know someone who'd love training here? Introduce them. When they sign up, you get a full month on us." data-lang-zh="認識想加入的朋友嗎？成功介紹朋友入會，即可獲得一個月免費會籍！">Know someone who'd love training here? Introduce them. When they sign up, you get a full month on us.</p>
                    <p class="text-sm text-accent font-medium mt-2 lang" data-lang-en="Please speak to our staff at the front desk to take part in this offer." data-lang-zh="請直接與前台職員聯絡，以參加此優惠。">Please speak to our staff at the front desk to take part in this offer.</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-800 bg-slate-900/40 p-4 mb-4">
                <div class="flex items-start gap-2.5 mb-3">
                    <span class="w-5 h-5 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                    <p class="text-sm text-slate-300 lang" data-lang-en="Tell your friend about Catch Jiu Jitsu" data-lang-zh="向朋友介紹 Catch Jiu Jitsu">Tell your friend about Catch Jiu Jitsu</p>
                </div>
                <div class="flex items-start gap-2.5 mb-3">
                    <span class="w-5 h-5 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                    <p class="text-sm text-slate-300 lang" data-lang-en="They sign up as a new member" data-lang-zh="朋友成功成為新會員">They sign up as a new member</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                    <p class="text-sm text-slate-300 lang" data-lang-en="You receive 1 month free, on us" data-lang-zh="你即可享有一個月免費會籍">You receive 1 month free, on us</p>
                </div>
            </div>

            <p class="text-xs text-slate-500 text-center mb-5 lang" data-lang-en="This offer runs until July 1, 2026. Terms and conditions apply." data-lang-zh="優惠有效期至 2026 年 7 月 1 日。條款及細則適用。">This offer runs until July 1, 2026. Terms and conditions apply.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <button id="referral-popup-not-interested" type="button" class="w-full py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold text-sm border border-slate-700 transition lang" data-lang-en="Not interested" data-lang-zh="不感興趣">Not interested</button>
                <button id="referral-popup-remind-later" type="button" class="w-full py-3 rounded-xl bg-accent hover:bg-accent-dark text-white font-semibold text-sm transition lang" data-lang-en="Remind me later" data-lang-zh="稍後提醒我">Remind me later</button>
            </div>
        </div>
    </div>
</div>
