<?php
require_once __DIR__ . '/session_middleware.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/member_lang_helpers.php';

requireLogin();

$user_id = getCurrentUserId();
$user_name = getCurrentUserName();

$default_language = fetch_member_default_language($link, (int) $user_id);
$lang = $default_language;
$_SESSION['lang'] = $lang;

if (empty($_SESSION['referral_csrf'])) {
    $_SESSION['referral_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['referral_csrf'];
?>
<!DOCTYPE html>
<html lang="<?php echo member_lang_html_attr($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refer a Friend — Catch Jiu Jitsu</title>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { accent: { DEFAULT: '#e11d48', dark: '#9f1239', light: '#fb7185' } },
                    fontFamily: { sans: ['Inter', 'Noto Sans TC', 'sans-serif'], display: ['Cormorant Garamond', 'serif'] }
                }
            }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Inter:wght@400;500;600;700&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', 'Noto Sans TC', sans-serif; background: #07070f; color: #e2e2f0; min-height: 100vh; }
        .panel { background: linear-gradient(135deg, #0e0e21 0%, #0a0a18 100%); border: 1px solid #1c1c32; border-radius: 1rem; }
        .field { background: #090912; border: 1px solid rgba(255,255,255,0.08); color: #e2e2f0; }
        .field:focus { outline: none; border-color: rgba(225,29,72,0.5); box-shadow: 0 0 0 3px rgba(225,29,72,0.12); }
    </style>
</head>
<body>
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between gap-4 mb-8">
            <a href="<?php echo htmlspecialchars(app_path('/dashboard.php')); ?>" class="text-sm text-slate-400 hover:text-slate-200 transition">&larr; <span class="lang" data-lang-en="Back to dashboard" data-lang-zh="返回會員中心">Back to dashboard</span></a>
            <div class="flex gap-2">
                <button type="button" id="lang-en" class="px-3 py-1.5 rounded-lg text-sm font-semibold">EN</button>
                <button type="button" id="lang-zh" class="px-3 py-1.5 rounded-lg text-sm font-semibold">中文</button>
            </div>
        </div>

        <div class="panel p-6 sm:p-8 mb-6">
            <span class="inline-block text-[10px] font-bold uppercase tracking-[0.14em] text-accent bg-accent/10 border border-accent/20 rounded-full px-3 py-1 mb-4 lang" data-lang-en="Limited Time" data-lang-zh="限時優惠">Limited Time</span>
            <h1 class="font-display text-3xl sm:text-4xl font-semibold text-slate-100 leading-tight mb-3 lang" data-lang-en="Refer a friend, get 1 month free" data-lang-zh="介紹朋友入會，即享一個月免費會籍">Refer a friend, get 1 month free</h1>
            <p class="text-slate-400 text-sm mb-6">
                <span class="lang" data-lang-en="Hi <?php echo htmlspecialchars($user_name); ?>, thanks for helping grow our community." data-lang-zh="<?php echo htmlspecialchars($user_name); ?>，感謝您協助我們推廣 Catch 柔術。">Hi <?php echo htmlspecialchars($user_name); ?>, thanks for helping grow our community.</span>
            </p>

            <div class="space-y-4 text-sm text-slate-300 leading-relaxed">
                <p class="lang" data-lang-en="Know someone who would love training here? Share their details below. When they sign up as a new member, you receive one free month on us." data-lang-zh="認識想加入的朋友嗎？請在下方提交他們的資料。朋友成功成為新會員後，您即可享有一個月免費會籍。">Know someone who would love training here? Share their details below. When they sign up as a new member, you receive one free month on us.</p>
                <ol class="list-decimal pl-5 space-y-2">
                    <li class="lang" data-lang-en="Tell your friend about Catch Jiu Jitsu" data-lang-zh="向朋友介紹 Catch 柔術">Tell your friend about Catch Jiu Jitsu</li>
                    <li class="lang" data-lang-en="Submit their contact details using the form below" data-lang-zh="使用下方表格提交朋友的聯絡資料">Submit their contact details using the form below</li>
                    <li class="lang" data-lang-en="Our team will contact them to arrange a visit or trial" data-lang-zh="我們的團隊會聯絡他們安排參觀或試堂">Our team will contact them to arrange a visit or trial</li>
                    <li class="lang" data-lang-en="When they join, you get 1 month free" data-lang-zh="朋友成功入會後，您即可享一個月免費會籍">When they join, you get 1 month free</li>
                </ol>
                <p class="text-slate-500 text-xs lang" data-lang-en="Offer valid until July 1, 2026. Terms and conditions apply. Only new members qualify." data-lang-zh="優惠有效期至 2026 年 7 月 1 日。條款及細則適用。僅適用於新會員。">Offer valid until July 1, 2026. Terms and conditions apply. Only new members qualify.</p>
            </div>
        </div>

        <div class="panel p-6 sm:p-8">
            <h2 class="text-lg font-semibold text-slate-100 mb-1 lang" data-lang-en="Your friend's details" data-lang-zh="朋友的資料">Your friend's details</h2>
            <p class="text-sm text-slate-500 mb-6 lang" data-lang-en="Use the same information you would for a free trial signup." data-lang-zh="請填寫與免費試堂申請相同的資料。">Use the same information you would for a free trial signup.</p>

            <form id="referral-form" class="space-y-4">
                <input type="hidden" name="language" id="form-language" value="<?php echo htmlspecialchars($lang); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                <div>
                    <label for="name" class="block mb-2 text-sm font-medium text-slate-200 lang" data-lang-en="Full name" data-lang-zh="姓名">Full name</label>
                    <input class="field w-full rounded-lg px-3 py-2.5 text-sm" id="name" name="name" type="text" required minlength="2" maxlength="50">
                </div>
                <div>
                    <label for="age" class="block mb-2 text-sm font-medium text-slate-200 lang" data-lang-en="Age" data-lang-zh="年齡">Age</label>
                    <input class="field w-full rounded-lg px-3 py-2.5 text-sm" id="age" name="age" type="number" required min="3" max="100">
                </div>
                <div>
                    <label for="phone" class="block mb-2 text-sm font-medium text-slate-200 lang" data-lang-en="Phone number" data-lang-zh="電話號碼">Phone number</label>
                    <input class="field w-full rounded-lg px-3 py-2.5 text-sm" id="phone" name="phone" type="tel" required>
                </div>
                <div>
                    <label for="line_id" class="block mb-2 text-sm font-medium text-slate-200 lang" data-lang-en="Line ID (optional)" data-lang-zh="Line ID（選填）">Line ID (optional)</label>
                    <input class="field w-full rounded-lg px-3 py-2.5 text-sm" id="line_id" name="line_id" type="text" maxlength="30">
                </div>
                <div>
                    <label for="email" class="block mb-2 text-sm font-medium text-slate-200 lang" data-lang-en="Email" data-lang-zh="電郵">Email</label>
                    <input class="field w-full rounded-lg px-3 py-2.5 text-sm" id="email" name="email" type="email" required>
                </div>

                <p id="form-error" class="hidden text-sm text-red-400 text-center"></p>
                <p id="form-success" class="hidden text-sm text-green-400 text-center"></p>

                <button type="submit" id="submit-btn" class="w-full py-3 rounded-xl bg-accent hover:bg-accent-dark text-white font-semibold text-sm transition lang" data-lang-en="Submit referral" data-lang-zh="提交推薦">Submit referral</button>
            </form>
        </div>
    </div>

<?php echo member_lang_script_tags(); ?>
<script>window.__memberDefaultLang = <?php echo json_encode($default_language); ?>;</script>
<script>
let currentLang = MemberLang.resolveCurrentLang();

function updateLanguage() {
    currentLang = MemberLang.updateLanguage({
        dashboardToggle: true,
        enSelectors: ['#lang-en'],
        zhSelectors: ['#lang-zh']
    });
    document.getElementById('form-language').value = currentLang;
}

MemberLang.init({
    dashboardToggle: true,
    enSelectors: ['#lang-en'],
    zhSelectors: ['#lang-zh'],
    onUpdate: function(lang) {
        currentLang = lang;
        document.getElementById('form-language').value = lang;
    }
});
currentLang = MemberLang.currentLang;
updateLanguage();

document.getElementById('referral-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('submit-btn');
    const err = document.getElementById('form-error');
    const ok = document.getElementById('form-success');
    err.classList.add('hidden');
    ok.classList.add('hidden');
    btn.disabled = true;

    try {
        const res = await fetch(<?php echo json_encode(app_path('/referral_handler.php')); ?>, {
            method: 'POST',
            body: new FormData(e.target)
        });
        const raw = await res.text();
        let data;
        try {
            data = JSON.parse(raw);
        } catch (parseErr) {
            err.textContent = currentLang === 'zh'
                ? '伺服器回應錯誤，請重新整理後再試。'
                : 'Server response error. Please refresh and try again.';
            err.classList.remove('hidden');
            btn.disabled = false;
            return;
        }
        if (!data.success) {
            err.textContent = data.message || 'Something went wrong.';
            err.classList.remove('hidden');
            btn.disabled = false;
            return;
        }
        ok.textContent = data.message;
        ok.classList.remove('hidden');
        e.target.reset();
        document.getElementById('form-language').value = currentLang;
    } catch (ex) {
        err.textContent = currentLang === 'zh' ? '網絡錯誤，請稍後再試。' : 'Network error. Please try again.';
        err.classList.remove('hidden');
        btn.disabled = false;
    }
});
</script>
</body>
</html>
