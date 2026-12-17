<?php
/**
 * Marketing site nav — same as homepage (index.php / index-zh.php).
 *
 * Optional:
 *   $siteNavLang       'en' | 'zh' (default: en)
 *   $siteNavHome       homepage URL (default: index.php or index-zh.php)
 *   $siteNavAltLangUrl alternate language URL (default: index-zh.php?lang=zh or index.php?lang=en)
 *   $siteNavFaqActive       highlight FAQ link when true
 *   $siteNavGrapplerActive  highlight Youth/Junior/Adult BJJ link: 'youth' | 'junior' | 'adult'
 */
$siteNavLang = $siteNavLang ?? 'en';
$isZhNav = $siteNavLang === 'zh';
$siteNavHome = $siteNavHome ?? ($isZhNav ? 'index-zh.php' : 'index.php');
$siteNavAltLangUrl = $siteNavAltLangUrl ?? ($isZhNav ? 'index.php?lang=en' : 'index-zh.php?lang=zh');
$siteNavFaqActive = $siteNavFaqActive ?? false;
$siteNavGrapplerActive = $siteNavGrapplerActive ?? null;
$siteNavGoldLangPill = $siteNavGoldLangPill ?? false;

$siteNavGrapplerHrefs = $isZhNav
    ? ['youth' => 'youth-grapplers-zh.php', 'junior' => 'junior-grapplers-zh.php', 'adult' => 'adult-grapplers-zh.php']
    : ['youth' => 'youth-grapplers.php', 'junior' => 'junior-grapplers.php', 'adult' => 'adult-grapplers.php'];
$siteNavActiveGrapplerHref = ($siteNavGrapplerActive && isset($siteNavGrapplerHrefs[$siteNavGrapplerActive]))
    ? $siteNavGrapplerHrefs[$siteNavGrapplerActive]
    : null;

$linkClass = 'text-slate-400 hover:text-violet-400 px-3 py-2 rounded-md text-sm font-medium uppercase transition-colors no-underline';
$activeClass = 'text-violet-400 px-3 py-2 rounded-md text-sm font-medium uppercase transition-colors no-underline';
$mobileLinkClass = 'block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors no-underline';

$navItems = $isZhNav
    ? [
        ['href' => $siteNavHome . '#about', 'label' => '關於'],
        ['href' => 'youth-grapplers-zh.php', 'label' => '幼兒柔術'],
        ['href' => 'junior-grapplers-zh.php', 'label' => '青少年柔術'],
        ['href' => 'adult-grapplers-zh.php', 'label' => '成人柔術'],
        ['href' => $siteNavHome . '#coaches', 'label' => '教練'],
        ['href' => $siteNavHome . '#pricing', 'label' => '價格'],
        ['href' => $siteNavHome . '#testimonials', 'label' => '家長推薦'],
        ['href' => $siteNavHome . '#gallery', 'label' => '照片庫'],
        ['href' => $siteNavFaqActive ? 'faq-zh.php' : $siteNavHome . '#faq', 'label' => '常見問題', 'active' => $siteNavFaqActive],
        ['href' => 'blog.php', 'label' => '部落格'],
        ['href' => $siteNavHome . '#weekly-schedule', 'label' => '課程表'],
        ['href' => $siteNavHome . '#location', 'label' => '位置'],
        ['href' => $siteNavHome . '#contact', 'label' => '聯絡我們'],
    ]
    : [
        ['href' => $siteNavHome . '#about', 'label' => 'About'],
        ['href' => 'youth-grapplers.php', 'label' => 'Youth BJJ'],
        ['href' => 'junior-grapplers.php', 'label' => 'Junior BJJ'],
        ['href' => 'adult-grapplers.php', 'label' => 'Adult BJJ'],
        ['href' => $siteNavHome . '#coaches', 'label' => 'Coaches'],
        ['href' => $siteNavHome . '#pricing', 'label' => 'Pricing'],
        ['href' => $siteNavHome . '#testimonials', 'label' => 'Testimonials'],
        ['href' => $siteNavHome . '#gallery', 'label' => 'Gallery'],
        ['href' => $siteNavFaqActive ? 'faq-en.php' : $siteNavHome . '#faq', 'label' => 'FAQ', 'active' => $siteNavFaqActive],
        ['href' => 'blog.php', 'label' => 'Blog'],
        ['href' => $siteNavHome . '#weekly-schedule', 'label' => 'Schedule'],
        ['href' => $siteNavHome . '#location', 'label' => 'Location'],
        ['href' => $siteNavHome . '#contact', 'label' => 'Contact'],
    ];

$loginLabel = $isZhNav ? '登入' : 'Log In';
$navBrandText = $isZhNav ? 'Catch 柔術學院' : 'Catch Jiu Jitsu Academy';
$homeAria = $isZhNav ? 'Catch 柔術學院 — 首頁' : 'Catch Jiu Jitsu Academy — Home';
// Header "Log in" link next to the language toggle. Hidden on the login page itself so its header stays unchanged.
$siteNavShowHeaderLogin = $siteNavShowHeaderLogin ?? !preg_match('#/login(\\.php)?/?$#i', (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));

if (!function_exists('app_path')) {
    require_once __DIR__ . '/app_paths.php';
}
// Root-absolute paths required: relative URLs break under /1to1/ (rewrite returns HTML).
$navLogoSrc = app_path('/logo.png');
$navLogoFallback = app_path('/logo.png');
?>
<style>
#navbar { background: rgba(12, 12, 15, 0.95); position: fixed; top: 0; left: 0; right: 0; z-index: 40; border-bottom: 1px solid rgba(255, 255, 255, 0.06); }
#navbar a { text-decoration: none; color: #94a3b8; }
#navbar .cjj-nav-brand { gap: 0.625rem; }
#navbar .cjj-nav-brand-logo {
    height: 2rem;
    width: 2rem;
    object-fit: contain;
    flex-shrink: 0;
    filter: brightness(0) invert(1);
}
#navbar .cjj-nav-brand-text {
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
    font-weight: 900;
    font-size: clamp(0.7rem, 2.2vw, 0.95rem);
    letter-spacing: -0.04em;
    text-transform: uppercase;
    color: #ffffff;
    line-height: 1;
    white-space: nowrap;
}
#navbar .cjj-nav-brand:hover .cjj-nav-brand-text { color: #ffffff; }
#navbar .cjj-nav-inner { max-width: 1280px; margin: 0 auto; padding: 0 1rem; }
#navbar .cjj-nav-inner > .flex { display: flex; justify-content: space-between; align-items: center; height: 5rem; width: 100%; }
#navbar .cjj-nav-mobile-toggle { display: flex; align-items: center; gap: 0.75rem; flex-shrink: 0; }
#navbar .cjj-nav-lang {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.8rem;
    letter-spacing: 0.02em;
    white-space: nowrap;
}
#navbar .cjj-nav-lang a {
    color: #94a3b8;
    font-weight: 500;
    transition: color 0.2s;
}
#navbar .cjj-nav-lang a:hover { color: #a78bfa; }
#navbar .cjj-nav-lang .is-active {
    color: #a78bfa;
    font-weight: 700;
}
#navbar .cjj-nav-lang a.cjj-lang-pill {
    color: #e8c97e;
    min-height: 44px;
    min-width: 44px;
    padding: 0.35rem 0.8rem;
    border-radius: 0.65rem;
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    border: 1px solid rgba(212, 175, 55, 0.35);
    background: rgba(212, 175, 55, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
#navbar .cjj-nav-lang a.cjj-lang-pill:hover {
    color: #f5e3b0;
    background: rgba(212, 175, 55, 0.14);
    border-color: rgba(212, 175, 55, 0.5);
}
/* Header login link beside the language toggle (PIX-22) */
#navbar .cjj-nav-login-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    align-self: center;
    min-height: 44px;
    min-width: 36px;
    padding: 0 0 0 10px;
    margin-left: 2px;
    border-left: 1px solid rgba(255, 255, 255, 0.16);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.02em;
    line-height: 1;
    color: #cbd5e1;
    white-space: nowrap;
    text-decoration: none;
    transition: color 0.2s;
}
#navbar .cjj-nav-login-link:hover,
#navbar .cjj-nav-login-link:focus-visible { color: #a78bfa; }
@media (max-width: 767px) {
    /* Tighten the phone header so logo, EN | 中文, Log in and the menu fit on one line down to 360px. */
    #navbar.cjj-has-header-login .container { padding-left: 0.625rem; padding-right: 0.5rem; }
    #navbar.cjj-has-header-login .cjj-nav-mobile-toggle { gap: 0.5rem; }
    #navbar.cjj-has-header-login .cjj-lang-toggle { margin-right: 0; }
    #navbar.cjj-has-header-login .cjj-nav-brand { gap: 0.375rem; }
    #navbar.cjj-has-header-login .cjj-nav-login-link { padding-left: 8px; margin-left: 0; }
}
@media (max-width: 367px) {
    #navbar.cjj-has-header-login .cjj-nav-brand-text { font-size: 0.625rem; letter-spacing: -0.05em; }
}
#navbar #mobile-menu { display: none; background: #0c0c0f; border-top: 1px solid rgba(255, 255, 255, 0.1); }
#navbar #mobile-menu.is-open { display: block; }
@media (min-width: 768px) {
    #navbar #mobile-menu.is-open {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        max-width: 1280px;
        margin: 0 auto;
        padding: 0.5rem 1rem 1rem;
    }
}
</style>
<nav class="bg-[#0c0c0f]/95 backdrop-blur-md border-b border-white/[0.06] fixed top-0 left-0 right-0 z-40 shadow-[0_8px_30px_rgba(0,0,0,0.35)]<?php echo $siteNavShowHeaderLogin ? ' cjj-has-header-login' : ''; ?>" id="navbar">
    <div class="container mx-auto px-4 cjj-nav-inner">
        <div class="flex justify-between items-center h-20 w-full">
            <a aria-label="<?php echo htmlspecialchars($homeAria, ENT_QUOTES, 'UTF-8'); ?>" class="cjj-nav-brand flex items-center shrink-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500" href="<?php echo htmlspecialchars($siteNavHome, ENT_QUOTES, 'UTF-8'); ?>">
                <img alt="" class="cjj-nav-brand-logo" height="32" width="32" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($navLogoFallback, ENT_QUOTES, 'UTF-8'); ?>';" src="<?php echo htmlspecialchars($navLogoSrc, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="cjj-nav-brand-text"><?php echo htmlspecialchars($navBrandText, ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
            <div class="cjj-nav-mobile-toggle flex items-center">
                <div class="cjj-nav-lang" aria-label="<?php echo $isZhNav ? '語言' : 'Language'; ?>">
                    <?php if (!empty($siteNavGoldLangPill)): ?>
                    <a class="cjj-lang-pill no-underline" href="<?php echo htmlspecialchars($siteNavAltLangUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $isZhNav ? 'EN' : '中文'; ?></a>
                    <?php elseif ($isZhNav): ?>
                    <a class="no-underline" href="<?php echo htmlspecialchars($siteNavAltLangUrl, ENT_QUOTES, 'UTF-8'); ?>">EN</a>
                    <span class="text-slate-600" aria-hidden="true">|</span>
                    <span class="is-active">中文</span>
                    <?php else: ?>
                    <span class="is-active">EN</span>
                    <span class="text-slate-600" aria-hidden="true">|</span>
                    <a class="no-underline" href="<?php echo htmlspecialchars($siteNavAltLangUrl, ENT_QUOTES, 'UTF-8'); ?>">中文</a>
                    <?php endif; ?>
                </div>
                <?php if ($siteNavShowHeaderLogin): ?>
                <a class="cjj-nav-login-link" href="/login.php"><?php echo $isZhNav ? '登入' : 'Log in'; ?></a>
                <?php endif; ?>
                <button class="text-slate-200 hover:text-violet-400 focus:outline-none transition-colors" id="mobile-menu-button" type="button" aria-expanded="false" aria-controls="mobile-menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16M4 12h16m-7 6h7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <div class="bg-[#0c0c0f] border-t border-white/10" id="mobile-menu">
        <?php foreach ($navItems as $item):
            $isActive = !empty($item['active']) || ($siteNavActiveGrapplerHref && $item['href'] === $siteNavActiveGrapplerHref);
            $class = $mobileLinkClass . ($isActive ? ' text-violet-400 font-semibold' : '');
        ?>
        <a class="<?php echo $class; ?>" href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $isActive ? ' aria-current="page"' : ''; ?>><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endforeach; ?>
        <a class="<?php echo $mobileLinkClass; ?>" href="/login.php"><?php echo htmlspecialchars($loginLabel, ENT_QUOTES, 'UTF-8'); ?></a>
    </div>
</nav>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('mobile-menu-button');
    var menu = document.getElementById('mobile-menu');
    if (!btn || !menu) return;
    btn.addEventListener('click', function () {
        var open = menu.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    menu.querySelectorAll('.nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            menu.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
        });
    });
});
</script>
