<?php
declare(strict_types=1);

/**
 * Book a Free Trial chooser — LINE (@catchjiujitsu) or self-serve /trial-signup.html.
 * Set $trialContactLang to 'en' or 'zh' before including.
 * Copy also uses .lang + data-lang-en/zh so in-page EN/中文 switchers stay in sync.
 */
$trialContactLang = $trialContactLang ?? ($pageLang ?? 'en');
$isZh = ($trialContactLang === 'zh');

$lineUrlEn = 'https://line.me/R/oaMessage/@catchjiujitsu/?Hi%2C%20I%27d%20like%20to%20book%20a%20free%20trial%20class';
$lineUrlZh = 'https://line.me/R/oaMessage/@catchjiujitsu/?%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E6%83%B3%E9%A0%90%E7%B4%84%E5%85%8D%E8%B2%BB%E9%AB%94%E9%A9%97%E8%AA%B2';
$lineUrl = $isZh ? $lineUrlZh : $lineUrlEn;

if (!function_exists('cjj_trial_lang')) {
    function cjj_trial_lang(string $en, string $zh, bool $isZh): string
    {
        $text = $isZh ? $zh : $en;
        return '<span class="lang" data-lang-en="' . htmlspecialchars($en, ENT_QUOTES, 'UTF-8')
            . '" data-lang-zh="' . htmlspecialchars($zh, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

$closeLabel = $isZh ? '關閉' : 'Close';
$lineIcon = '<svg aria-hidden="true" class="w-6 h-6 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>';
?>
<style>
button.js-open-trial-modal.inline-link-style {
    background: transparent;
    border: 0;
    padding: 0;
    cursor: pointer;
    font: inherit;
    display: inline;
}
#contact-modal.hidden {
    display: none !important;
}
#contact-modal:not(.hidden) {
    display: flex !important;
}
.cjj-trial-choice {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.cjj-trial-choice-btn {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    width: 100%;
    min-height: 44px;
    padding: 1rem 1.1rem;
    border-radius: 0.9rem;
    text-decoration: none;
    text-align: left;
    transition: filter 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
}
.cjj-trial-choice-btn:hover {
    filter: brightness(1.06);
}
.cjj-trial-choice-btn:focus-visible {
    outline: 2px solid #c4b5fd;
    outline-offset: 3px;
}
.cjj-trial-choice-btn--line {
    background: #06C755;
    color: #fff;
    box-shadow: 0 8px 24px -12px rgba(6, 199, 85, 0.7);
}
.cjj-trial-choice-btn--signup {
    background: #d4af37;
    color: #0a0605;
    box-shadow: 0 8px 24px -12px rgba(212, 175, 55, 0.55);
}
.cjj-trial-choice-copy {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}
.cjj-trial-choice-title {
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.2;
}
.cjj-trial-choice-sub {
    font-size: 0.8rem;
    font-weight: 500;
    opacity: 0.88;
    line-height: 1.35;
}
.cjj-trial-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 44px;
    min-height: 44px;
    margin: -0.5rem -0.35rem -0.5rem 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: #94a3b8;
    font-size: 1.75rem;
    line-height: 1;
    cursor: pointer;
    border-radius: 0.5rem;
}
.cjj-trial-close:hover { color: #f1f5f9; }
.cjj-trial-close:focus-visible {
    outline: 2px solid #c4b5fd;
    outline-offset: 2px;
}
</style>
<div class="modal cjj-trial-dialog fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden"
     id="contact-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="trial-chooser-title"
     aria-hidden="true">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col" role="document">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<h3 class="text-2xl font-bold text-slate-100" id="trial-chooser-title"><?php echo cjj_trial_lang('Book a Free Trial', '預約免費體驗課', $isZh); ?></h3>
<button type="button" class="cjj-trial-close" id="close-contact-modal" aria-label="<?php echo htmlspecialchars($closeLabel, ENT_QUOTES, 'UTF-8'); ?>" data-lang-en="Close" data-lang-zh="關閉">×</button>
</header>
<div class="p-6 overflow-auto" id="form-container">
<div id="trial-contact-choice">
<p class="text-center text-sm text-slate-400 mb-5"><?php echo cjj_trial_lang('Choose how you want to book — message us, or sign up and pick a class yourself.', '選擇預約方式 — 傳訊給我們，或自行註冊並挑選課程。', $isZh); ?></p>
<div class="cjj-trial-choice">
<a class="cjj-trial-choice-btn cjj-trial-choice-btn--line"
   id="trial-chooser-line"
   href="<?php echo htmlspecialchars($lineUrl, ENT_QUOTES, 'UTF-8'); ?>"
   data-href-en="<?php echo htmlspecialchars($lineUrlEn, ENT_QUOTES, 'UTF-8'); ?>"
   data-href-zh="<?php echo htmlspecialchars($lineUrlZh, ENT_QUOTES, 'UTF-8'); ?>"
   rel="noopener noreferrer"
   target="_blank">
<?php echo $lineIcon; ?>
<span class="cjj-trial-choice-copy">
<span class="cjj-trial-choice-title"><?php echo cjj_trial_lang('Message us on LINE', '透過 LINE 聯絡我們', $isZh); ?></span>
<span class="cjj-trial-choice-sub"><?php echo cjj_trial_lang('Chat with us, we reply fast', '傳訊息給我們，回覆很快', $isZh); ?></span>
<span class="cjj-trial-choice-sub" style="opacity:0.75">@catchjiujitsu</span>
</span>
</a>
<a class="cjj-trial-choice-btn cjj-trial-choice-btn--signup" href="/trial-signup.html">
<span class="cjj-trial-choice-copy" style="padding-left:0.15rem">
<span class="cjj-trial-choice-title"><?php echo cjj_trial_lang('Sign up & book online', '線上註冊並預約', $isZh); ?></span>
<span class="cjj-trial-choice-sub"><?php echo cjj_trial_lang('Create a trial account and pick your class', '建立體驗帳號，自行挑選課程', $isZh); ?></span>
</span>
</a>
</div>
<p class="text-xs text-slate-500 text-center mt-5"><?php echo cjj_trial_lang('Free trials are for people living locally. Visitors pay drop-in: NT$600 per class or NT$2,000 per week.', '免費體驗僅限在地居民。訪客單堂 NT$600，一週 NT$2,000。', $isZh); ?></p>
</div>
</div>
</div>
</div>
