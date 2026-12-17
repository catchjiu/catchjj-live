<?php
declare(strict_types=1);

require_once __DIR__ . '/db_config.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: private, no-store, must-revalidate, max-age=0');

$siteNavLang = 'en';
$siteNavHome = 'index.php';
$siteNavAltLangUrl = 'index-zh.php?lang=zh';
$loginLogoSrc = app_path('/small%20logo.png');
$loginLogoFallback = app_path('/logo.png');

if (!function_exists('getSafeInternalReturnUrl')) {
    function getSafeInternalReturnUrl($url) {
        if (!is_string($url) || $url === '') {
            return null;
        }
        $url = trim($url);
        if (strlen($url) > 200) {
            return null;
        }
        if (preg_match('/^(https?:)?\/\//i', $url)) {
            return null;
        }
        if (strpos($url, '..') !== false || strpos($url, "\n") !== false || strpos($url, "\r") !== false) {
            return null;
        }
        if (!preg_match('/^[a-zA-Z0-9_\-\/]+\.(php|html)(\?[a-zA-Z0-9_\-\.=&%]*)?$/', $url)) {
            return null;
        }
        return $url;
    }
}

if (!function_exists('oto_safe_redirect_path')) {
    function oto_safe_redirect_path($redirect) {
        if (!is_string($redirect) || $redirect === '') {
            return null;
        }
        $redirect = trim($redirect);
        if (preg_match('#^https?://#i', $redirect) || strpos($redirect, '//') === 0) {
            return null;
        }
        $path = $redirect[0] === '/' ? $redirect : '/' . $redirect;
        $base = defined('APP_BASE_PATH') ? (string) APP_BASE_PATH : '';
        if ($base !== '' && strpos($path, $base . '/') === 0) {
            $pathForCheck = substr($path, strlen($base));
        } else {
            $pathForCheck = $path;
        }
        if (!preg_match('#^/1to1(/|$)#', $pathForCheck)) {
            return null;
        }
        return $path;
    }
}

$redirectParam = $_GET['redirect'] ?? null;
$returnParam = $_GET['return'] ?? '';
$loginRedirect = is_string($redirectParam) ? (oto_safe_redirect_path($redirectParam) ?? '') : '';
$loginReturn = is_string($returnParam) ? (getSafeInternalReturnUrl($returnParam) ?? '') : '';
$loginHandlerAction = app_path('/login_handler.php');
$isCctReturn = ($loginReturn === 'cct.php');
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Member login — Catch Jiu Jitsu Kaohsiung. 會員登入。">
    <title>Login — Catch Jiu Jitsu</title>
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
                }
            }
        }
    </script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap"></noscript>
    <?php require_once __DIR__ . '/includes/marketing_styles.php'; ?>
    <style>
        @property --login-ring-angle {
            syntax: '<angle>';
            initial-value: 0deg;
            inherits: false;
        }
        @keyframes login-ring-spin {
            to { --login-ring-angle: 360deg; }
        }
        @keyframes login-logo-glow {
            0%, 100% { opacity: 0.45; transform: scale(1); }
            50% { opacity: 0.75; transform: scale(1.06); }
        }
        .login-logo-stage {
            position: relative;
            width: 6.5rem;
            height: 6.5rem;
            margin: 0 auto 1.75rem;
        }
        .login-logo-glow {
            position: absolute;
            inset: -18%;
            border-radius: 9999px;
            background: radial-gradient(circle, rgba(124, 58, 237, 0.35) 0%, rgba(212, 175, 55, 0.12) 42%, transparent 70%);
            filter: blur(10px);
            animation: login-logo-glow 4.5s ease-in-out infinite;
            pointer-events: none;
        }
        .login-logo-ring {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 9999px;
            padding: 3px;
            background: conic-gradient(
                from var(--login-ring-angle),
                #7c3aed 0%,
                rgba(212, 175, 55, 0.9) 18%,
                transparent 36%,
                #a78bfa 52%,
                rgba(225, 29, 72, 0.75) 72%,
                transparent 88%,
                #7c3aed 100%
            );
            animation: login-ring-spin 9s linear infinite;
            box-shadow:
                0 0 32px -8px rgba(124, 58, 237, 0.55),
                0 0 48px -16px rgba(212, 175, 55, 0.25);
        }
        .login-logo-inner {
            width: 100%;
            height: 100%;
            border-radius: 9999px;
            background:
                radial-gradient(circle at 30% 25%, rgba(255, 255, 255, 0.08), transparent 55%),
                linear-gradient(155deg, #14141c 0%, #08080a 100%);
            border: 3px solid #07070f;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem;
        }
        .login-logo-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: brightness(0) invert(1) drop-shadow(0 2px 10px rgba(0, 0, 0, 0.4));
        }
        @media (prefers-reduced-motion: reduce) {
            .login-logo-ring,
            .login-logo-glow { animation: none; }
        }
    </style>
</head>
<body class="bg-[#08080a] text-slate-200 antialiased min-h-screen flex flex-col">

<?php require_once __DIR__ . '/includes/homepage_site_nav.php'; ?>

<main class="flex-1 flex flex-col items-center justify-center px-4 py-12 md:py-16">
    <div class="w-full max-w-md">
        <div class="cjj-panel rounded-2xl p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="login-logo-stage" aria-hidden="true">
                    <div class="login-logo-glow"></div>
                    <div class="login-logo-ring">
                        <div class="login-logo-inner">
                            <img
                                src="<?php echo htmlspecialchars($loginLogoSrc, ENT_QUOTES, 'UTF-8'); ?>"
                                alt=""
                                class="login-logo-img"
                                onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($loginLogoFallback, ENT_QUOTES, 'UTF-8'); ?>';"
                            >
                        </div>
                    </div>
                </div>
                <h1 class="cjj-page-title lang" data-lang-en="Member Login" data-lang-zh="會員登入">Member Login</h1>
                <p class="cjj-page-subtitle lang" data-lang-en="<?php echo $isCctReturn ? 'Log in to continue to Kids CCT registration' : 'Access your member portal'; ?>" data-lang-zh="<?php echo $isCctReturn ? '請登入以繼續 Kids CCT 報名' : '進入您的會員專區'; ?>"><?php echo $isCctReturn ? 'Log in to continue to Kids CCT registration' : 'Access your member portal'; ?></p>
                <div class="cjj-lang-toggle flex items-center justify-center gap-1 mt-5" role="group" aria-label="Language">
                    <button type="button" id="lang-en" class="is-active">EN</button>
                    <span class="text-slate-600 text-xs">|</span>
                    <button type="button" id="lang-zh">中文</button>
                </div>
            </div>

            <div id="error-message" class="hidden rounded-xl border border-red-500/35 bg-red-950/40 text-red-200 px-4 py-3 text-sm mb-6" role="alert">
                <span class="block sm:inline"></span>
            </div>

            <form id="login-form" action="<?php echo htmlspecialchars($loginHandlerAction, ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-6">
                <?php if ($loginRedirect !== ''): ?>
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($loginRedirect, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <?php if ($loginReturn !== ''): ?>
                <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($loginReturn, ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <div>
                    <label for="email" class="cjj-form-label block mb-2 lang" data-lang-en="Email" data-lang-zh="電子郵件">Email</label>
                    <input type="text" id="email" name="email" autocomplete="email" class="cjj-input" required>
                </div>
                <div>
                    <div class="flex items-center justify-between gap-3 flex-wrap mb-2">
                        <label for="password" class="cjj-form-label lang" data-lang-en="Password" data-lang-zh="密碼">Password</label>
                        <a href="forgot_password.php" class="text-xs font-semibold uppercase tracking-wider text-violet-400 hover:text-violet-300 transition-colors lang no-underline" data-lang-en="Forgot password?" data-lang-zh="忘記密碼？">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" autocomplete="current-password" class="cjj-input" required>
                </div>
                <div>
                    <button type="submit" class="cjj-btn-primary lang" data-lang-en="Log In" data-lang-zh="登入">Log In</button>
                </div>
            </form>

            <div class="mt-8 pt-6 border-t border-white/[0.06] text-center">
                <p class="text-sm text-slate-500">
                    <span class="lang" data-lang-en="Don't have an account?" data-lang-zh="還沒有帳號？">Don't have an account?</span>
                    <a href="/signup.html" class="font-semibold text-violet-400 hover:text-violet-300 transition-colors lang no-underline" data-lang-en="Sign Up" data-lang-zh="註冊">Sign Up</a>
                </p>
                <p class="text-sm text-slate-500 mt-3">
                    <span class="lang" data-lang-en="Free trial class?" data-lang-zh="免費體驗課？">Free trial class?</span>
                    <a href="/trial-signup.html" class="font-semibold text-violet-400 hover:text-violet-300 transition-colors lang no-underline" data-lang-en="Book a trial" data-lang-zh="預約體驗">Book a trial</a>
                </p>
            </div>
        </div>
    </div>
</main>

<footer class="border-t border-white/[0.06] py-8 mt-auto">
    <div class="container mx-auto px-4 text-center text-slate-600 text-sm">
        <p>&copy; <?php echo (int) date('Y'); ?> Catch Jiu Jitsu</p>
        <p class="mt-2"><a href="index.php" class="text-violet-400/90 hover:text-violet-300 transition-colors no-underline lang" data-lang-en="Back to homepage" data-lang-zh="返回首頁">Back to homepage</a></p>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var langElements = document.querySelectorAll('.lang');
    var langEn = document.getElementById('lang-en');
    var langZh = document.getElementById('lang-zh');

    function updateLangButtons(lang) {
        if (!langEn || !langZh) return;
        langEn.classList.toggle('is-active', lang === 'en');
        langZh.classList.toggle('is-active', lang === 'zh');
    }

    function setLanguage(lang) {
        langElements.forEach(function (el) {
            var text = el.getAttribute('data-lang-' + lang);
            if (text) el.textContent = text;
        });
        updateLangButtons(lang);
        document.documentElement.lang = lang === 'zh' ? 'zh-Hant' : 'en';
    }

    if (langEn) langEn.addEventListener('click', function () { setLanguage('en'); });
    if (langZh) langZh.addEventListener('click', function () { setLanguage('zh'); });

    var userLang = navigator.language || navigator.userLanguage || '';
    setLanguage(userLang.startsWith('zh') ? 'zh' : 'en');

    var urlParams = new URLSearchParams(window.location.search);
    var error = urlParams.get('error');
    if (error) {
        var errorMessageDiv = document.getElementById('error-message');
        if (errorMessageDiv) {
            var span = errorMessageDiv.querySelector('span');
            if (span) span.textContent = decodeURIComponent(error);
            errorMessageDiv.classList.remove('hidden');
        }
    }
});
</script>

</body>
</html>
