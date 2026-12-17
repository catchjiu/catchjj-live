<?php
declare(strict_types=1);

/**
 * Book a Free Trial modal — LINE (recommended) or email form.
 * Set $trialContactLang to 'en' or 'zh' before including.
 */
require_once __DIR__ . '/recaptcha_site_key.php';

$trialContactLang = $trialContactLang ?? ($pageLang ?? 'en');
$isZh = ($trialContactLang === 'zh');

$trialCopy = $isZh ? [
    'title' => '預約免費體驗課',
    'intro' => '選擇聯絡方式 — 大多數人透過 LINE 聯絡我們，回覆最快。',
    'recommended' => '推薦',
    'line_heading' => '透過 LINE 聯絡我們',
    'line_body' => '點擊下方按鈕開啟對話。請告訴我們您的姓名、年齡，以及希望來訪的時間。',
    'line_btn' => '開啟 LINE 對話',
    'line_url' => 'https://line.me/R/oaMessage/@catchjiujitsu/?%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E6%83%B3%E9%A0%90%E7%B4%84%E5%85%8D%E8%B2%BB%E9%AB%94%E9%A9%97%E8%AA%B2',
    'or' => '或',
    'email_choice' => '線上預約體驗課',
    'signup_note' => '免費體驗僅限在地居民。訪客單堂 NT$600，一週 NT$2,000。',
    'back' => '返回',
    'name' => '姓名',
    'name_hint' => '請輸入您的姓名',
    'age' => '年齡',
    'age_hint' => '年齡必須在3到100之間',
    'phone' => '電話號碼',
    'phone_hint' => '電話或電子郵件擇一即可',
    'email' => '電子郵件',
    'email_hint' => '電話或電子郵件擇一即可',
    'recaptcha_error' => '請完成reCAPTCHA驗證',
    'submit' => '提交請求',
] : [
    'title' => 'Book a Free Trial',
    'intro' => 'Choose how you\'d like to get in touch — most people message us on LINE for the fastest reply.',
    'recommended' => 'Recommended',
    'line_heading' => 'Message us on LINE',
    'line_body' => 'Tap below to open a chat with us. Tell us your name, age, and when you\'d like to visit.',
    'line_btn' => 'Open LINE Chat',
    'line_url' => 'https://line.me/R/oaMessage/@catchjiujitsu/?Hi%2C%20I%27d%20like%20to%20book%20a%20free%20trial%20class',
    'or' => 'or',
    'email_choice' => 'Book a trial online',
    'signup_note' => 'Free trials are for people living locally. Visitors pay drop-in: NT$600 per class or NT$2,000 per week.',
    'back' => 'Back',
    'name' => 'Name',
    'name_hint' => 'Your full name',
    'age' => 'Age',
    'age_hint' => 'Age must be between 3 and 100',
    'phone' => 'Phone Number',
    'phone_hint' => 'Phone or email is enough',
    'email' => 'Email',
    'email_hint' => 'Phone or email is enough',
    'recaptcha_error' => 'Please complete the reCAPTCHA verification',
    'submit' => 'Submit Request',
];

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
</style>
<?php
$lineIcon = '<svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>';
?>
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="contact-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<h3 class="text-2xl font-bold text-slate-100"><?php echo htmlspecialchars($trialCopy['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
<button type="button" class="text-slate-500 hover:text-slate-100 text-3xl" id="close-contact-modal" aria-label="<?php echo $isZh ? '關閉' : 'Close'; ?>">×</button>
</header>
<div class="p-6 overflow-auto" id="form-container">
<div id="trial-contact-choice">
<p class="text-center text-sm text-slate-400 mb-5"><?php echo htmlspecialchars($trialCopy['intro'], ENT_QUOTES, 'UTF-8'); ?></p>
<div class="rounded-xl border border-[#06C755]/40 bg-[#06C755]/10 p-5 mb-4">
<span class="inline-block text-[10px] font-bold uppercase tracking-wider text-[#06C755] bg-[#06C755]/20 px-2 py-0.5 rounded-full mb-3"><?php echo htmlspecialchars($trialCopy['recommended'], ENT_QUOTES, 'UTF-8'); ?></span>
<h4 class="text-lg font-bold text-slate-100 mb-1"><?php echo htmlspecialchars($trialCopy['line_heading'], ENT_QUOTES, 'UTF-8'); ?></h4>
<p class="text-sm text-slate-400 mb-4"><?php echo htmlspecialchars($trialCopy['line_body'], ENT_QUOTES, 'UTF-8'); ?></p>
<a class="flex items-center justify-center gap-2 w-full text-white font-semibold rounded-lg text-sm px-5 py-3 text-center transition hover:brightness-110" href="<?php echo htmlspecialchars($trialCopy['line_url'], ENT_QUOTES, 'UTF-8'); ?>" rel="noopener noreferrer" style="background-color:#06C755" target="_blank">
<?php echo $lineIcon; ?>
<?php echo htmlspecialchars($trialCopy['line_btn'], ENT_QUOTES, 'UTF-8'); ?>
</a>
<p class="text-xs text-slate-500 text-center mt-3">@catchjiujitsu</p>
</div>
<div class="relative flex items-center py-2">
<div class="flex-grow border-t border-white/10"></div>
<span class="flex-shrink mx-3 text-xs text-slate-500 uppercase tracking-wider"><?php echo htmlspecialchars($trialCopy['or'], ENT_QUOTES, 'UTF-8'); ?></span>
<div class="flex-grow border-t border-white/10"></div>
</div>
<a class="w-full mt-2 block text-slate-300 hover:text-slate-100 border border-white/10 hover:border-white/20 bg-zinc-950 font-medium rounded-lg text-sm px-5 py-3 text-center transition" href="/trial-signup.html"><?php echo htmlspecialchars($trialCopy['email_choice'], ENT_QUOTES, 'UTF-8'); ?></a>
<p class="text-xs text-slate-500 text-center mt-3"><?php echo htmlspecialchars($trialCopy['signup_note'], ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<div class="hidden" id="trial-contact-email">
<button type="button" class="flex items-center gap-1 text-sm text-slate-400 hover:text-slate-200 mb-4 transition" id="trial-back-to-choice">
<span aria-hidden="true">←</span> <?php echo htmlspecialchars($trialCopy['back'], ENT_QUOTES, 'UTF-8'); ?>
</button>
<form action="/free_trial_handler.php" class="space-y-4" id="contact-form" method="POST">
<input id="user-language" name="language" type="hidden" value="<?php echo $isZh ? 'zh' : 'en'; ?>"/>
<input name="contact_method" type="hidden" value="email"/>
<div class="absolute left-[-9999px] top-[-9999px] opacity-0 pointer-events-none">
<input autocomplete="off" name="website" tabindex="-1" type="text"/>
</div>
<input id="csrf-token" name="csrf_token" type="hidden"/>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="trial-name"><?php echo htmlspecialchars($trialCopy['name'], ENT_QUOTES, 'UTF-8'); ?></label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="trial-name" maxlength="80" minlength="2" name="name" autocomplete="name" required title="<?php echo $isZh ? '請輸入姓名' : 'Please enter your name'; ?>" type="text"/>
<div class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($trialCopy['name_hint'], ENT_QUOTES, 'UTF-8'); ?></div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="trial-age"><?php echo htmlspecialchars($trialCopy['age'], ENT_QUOTES, 'UTF-8'); ?></label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="trial-age" max="100" min="3" name="age" autocomplete="off" inputmode="numeric" required title="<?php echo $isZh ? '請輸入有效年齡' : 'Please enter a valid age between 3 and 100'; ?>" type="number"/>
<div class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($trialCopy['age_hint'], ENT_QUOTES, 'UTF-8'); ?></div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="trial-phone"><?php echo htmlspecialchars($trialCopy['phone'], ENT_QUOTES, 'UTF-8'); ?></label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="trial-phone" name="phone" autocomplete="tel" title="<?php echo $isZh ? '請輸入電話' : 'Please enter a phone number'; ?>" type="tel"/>
<div class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($trialCopy['phone_hint'], ENT_QUOTES, 'UTF-8'); ?></div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="trial-email"><?php echo htmlspecialchars($trialCopy['email'], ENT_QUOTES, 'UTF-8'); ?></label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="trial-email" name="email" autocomplete="email" title="<?php echo $isZh ? '請輸入電子郵件' : 'Please enter an email address'; ?>" type="email"/>
<div class="text-xs text-slate-500 mt-1"><?php echo htmlspecialchars($trialCopy['email_hint'], ENT_QUOTES, 'UTF-8'); ?></div>
</div>
<div class="flex justify-center">
<div class="g-recaptcha" data-callback="onRecaptchaSuccess" data-expired-callback="onRecaptchaExpired" data-sitekey="<?php echo recaptcha_site_key_attr(); ?>"></div>
</div>
<div class="text-red-500 text-sm text-center hidden" id="recaptcha-error"><?php echo htmlspecialchars($trialCopy['recaptcha_error'], ENT_QUOTES, 'UTF-8'); ?></div>
<button type="submit" class="w-full text-white bg-violet-600 hover:bg-violet-500 focus:ring-4 focus:outline-none focus:ring-violet-900 font-medium rounded-lg text-sm px-5 py-2.5 text-center opacity-50 cursor-not-allowed" disabled id="submit-btn"><?php echo htmlspecialchars($trialCopy['submit'], ENT_QUOTES, 'UTF-8'); ?></button>
</form>
<div class="hidden mt-4 text-center" id="form-status">
<p class="text-lg font-semibold text-slate-100" id="form-status-message"></p>
</div>
</div>
</div>
</div>
</div>
