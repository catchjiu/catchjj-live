<?php
/**
 * Navigation for public blog pages.
 * Logged-in members see the dashboard nav; guests see the marketing site nav.
 *
 * Optional: $blogNavActive — 'blog' (default)
 */
$blogNavActive = $blogNavActive ?? 'blog';
$isLoggedIn = isset($_SESSION['loggedin']) && $_SESSION['loggedin'];
$isZh = ($current_lang ?? getBlogLanguage()) === 'zh';
$homeUrl = $isZh ? 'index-zh.php' : 'index.php';

$publicNavLinks = $isZh
    ? [
        ['href' => $homeUrl . '#about', 'label' => '關於'],
        ['href' => 'youth-grapplers-zh.php', 'label' => '幼兒柔術'],
        ['href' => 'junior-grapplers-zh.php', 'label' => '青少年柔術'],
        ['href' => 'adult-grapplers-zh.php', 'label' => '成人柔術'],
        ['href' => $homeUrl . '#coaches', 'label' => '教練'],
        ['href' => $homeUrl . '#pricing', 'label' => '價格'],
        ['href' => $homeUrl . '#testimonials', 'label' => '家長推薦'],
        ['href' => $homeUrl . '#gallery', 'label' => '照片庫'],
        ['href' => $homeUrl . '#faq', 'label' => '常見問題'],
        ['href' => 'blog.php', 'label' => '部落格', 'active' => true],
        ['href' => $homeUrl . '#weekly-schedule', 'label' => '課程表'],
        ['href' => $homeUrl . '#location', 'label' => '位置'],
        ['href' => $homeUrl . '#contact', 'label' => '聯絡我們'],
    ]
    : [
        ['href' => $homeUrl . '#about', 'label' => 'About'],
        ['href' => 'youth-grapplers.php', 'label' => 'Youth BJJ'],
        ['href' => 'junior-grapplers.php', 'label' => 'Junior BJJ'],
        ['href' => 'adult-grapplers.php', 'label' => 'Adult BJJ'],
        ['href' => $homeUrl . '#coaches', 'label' => 'Coaches'],
        ['href' => $homeUrl . '#pricing', 'label' => 'Pricing'],
        ['href' => $homeUrl . '#testimonials', 'label' => 'Testimonials'],
        ['href' => $homeUrl . '#gallery', 'label' => 'Gallery'],
        ['href' => $homeUrl . '#faq', 'label' => 'FAQ'],
        ['href' => 'blog.php', 'label' => 'Blog', 'active' => true],
        ['href' => $homeUrl . '#weekly-schedule', 'label' => 'Schedule'],
        ['href' => $homeUrl . '#location', 'label' => 'Location'],
        ['href' => $homeUrl . '#contact', 'label' => 'Contact'],
    ];

$loginLabel = $isZh ? '登入' : 'Log In';
$logoutLabel = $isZh ? '登出' : 'Logout';
$navBrandText = $isZh ? 'Catch 柔術學院' : 'Catch Jiu Jitsu Academy';
$homeAria = $isZh ? 'Catch 柔術學院 — 首頁' : 'Catch Jiu Jitsu Academy — Home';
$publicLinkClass = 'text-slate-400 hover:text-violet-400 px-3 py-2 rounded-md text-sm font-medium uppercase transition-colors';
$publicActiveClass = 'text-violet-400 px-3 py-2 rounded-md text-sm font-medium uppercase transition-colors';
$mobileLinkClass = 'block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors';
?>

<?php if ($isLoggedIn): ?>
<!-- Member nav -->
<nav id="navbar" class="blog-member-nav" style="background:rgba(8,8,10,.92);border-bottom:1px solid rgba(255,255,255,.06);position:sticky;top:0;z-index:40;backdrop-filter:blur(12px);">
    <div style="max-width:1200px;margin:0 auto;padding:0 20px;height:48px;display:flex;align-items:center;justify-content:space-between;">
        <a href="dashboard.php" style="display:flex;align-items:center;gap:6px;color:#94a3b8;font-size:13px;font-weight:500;text-decoration:none;transition:color .15s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#94a3b8'">
            <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Dashboard
        </a>
        <div class="member-nav-links" style="display:flex;align-items:center;gap:2px;">
            <a href="technique_of_the_week.php" class="nav-link-dark nav-link">Instructional</a>
            <a href="news.php" class="nav-link-dark nav-link">News</a>
            <a href="blog.php" class="nav-link-dark active nav-link">Blog</a>
            <a href="events.php" class="nav-link-dark nav-link">Events</a>
            <a href="upcoming_competitions.php" class="nav-link-dark nav-link">Competitions</a>
            <a href="user_settings.php" class="nav-link-dark nav-link">Settings</a>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="display:flex;align-items:center;gap:6px;font-size:12px;">
                <button id="lang-en-desktop" class="lang-btn-dark active-lang">EN</button>
                <span style="color:#334155;">|</span>
                <button id="lang-zh-desktop" class="lang-btn-dark">中文</button>
            </div>
            <a href="logout.php" style="background:rgba(255,255,255,.06);color:#94a3b8;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:5px 12px;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s;" onmouseover="this.style.background='rgba(255,255,255,.1)';this.style.color='#e2e8f0'" onmouseout="this.style.background='rgba(255,255,255,.06)';this.style.color='#94a3b8'"><?php echo htmlspecialchars($logoutLabel, ENT_QUOTES, 'UTF-8'); ?></a>
            <button id="mobile-menu-button" style="display:none;color:#94a3b8;background:none;border:none;cursor:pointer;padding:4px;">
                <svg style="width:20px;height:20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"/></svg>
            </button>
        </div>
    </div>
    <div id="mobile-menu" style="display:none;border-top:1px solid rgba(255,255,255,.06);padding:8px 0;">
        <a href="technique_of_the_week.php" class="nav-link" style="display:block;padding:10px 20px;color:#6b7280;font-size:13px;text-decoration:none;">Instructional</a>
        <a href="news.php" class="nav-link" style="display:block;padding:10px 20px;color:#6b7280;font-size:13px;text-decoration:none;">News</a>
        <a href="blog.php" class="nav-link" style="display:block;padding:10px 20px;color:#a78bfa;font-size:13px;text-decoration:none;font-weight:600;">Blog</a>
        <a href="events.php" class="nav-link" style="display:block;padding:10px 20px;color:#6b7280;font-size:13px;text-decoration:none;">Events</a>
        <a href="upcoming_competitions.php" class="nav-link" style="display:block;padding:10px 20px;color:#6b7280;font-size:13px;text-decoration:none;">Competitions</a>
        <a href="user_settings.php" class="nav-link" style="display:block;padding:10px 20px;color:#6b7280;font-size:13px;text-decoration:none;">Settings</a>
    </div>
</nav>
<?php else: ?>
<!-- Public site nav -->
<style>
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
#navbar .cjj-nav-mobile-toggle { display: flex; align-items: center; }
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
<style>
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
@media (max-width: 767px) {
    /* Blog language buttons are wide and 中文 wraps at 360px; keep them compact and on one line. */
    #navbar.blog-public-nav.cjj-has-header-login .lang-btn-dark { padding-left: 4px; padding-right: 4px; white-space: nowrap; }
    #navbar.blog-public-nav.cjj-has-header-login .space-x-2 > :not([hidden]) ~ :not([hidden]) { margin-left: 0.25rem; margin-right: 0.25rem; }
}
</style>
<nav id="navbar" class="blog-public-nav cjj-has-header-login bg-[#0c0c0f]/95 backdrop-blur-md border-b border-white/[0.06] sticky top-0 z-40 shadow-[0_8px_30px_rgba(0,0,0,0.35)]">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center h-20">
            <a aria-label="<?php echo htmlspecialchars($homeAria, ENT_QUOTES, 'UTF-8'); ?>" class="cjj-nav-brand flex items-center shrink-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500" href="<?php echo htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <img alt="" class="cjj-nav-brand-logo" height="32" width="32" onerror="this.onerror=null;this.src='logo.png';" src="small%20logo.png">
                <span class="cjj-nav-brand-text"><?php echo htmlspecialchars($navBrandText, ENT_QUOTES, 'UTF-8'); ?></span>
            </a>
            <div class="cjj-nav-mobile-toggle flex items-center gap-3">
                <div class="flex items-center space-x-2 text-sm">
                    <button id="lang-en-desktop" class="lang-btn-dark <?php echo $isZh ? '' : 'active-lang font-bold text-violet-400'; ?>">EN</button>
                    <span class="text-slate-600">|</span>
                    <button id="lang-zh-desktop" class="lang-btn-dark <?php echo $isZh ? 'active-lang font-bold text-violet-400' : ''; ?>">中文</button>
                </div>
                <a class="cjj-nav-login-link" href="/login.php"><?php echo $isZh ? '登入' : 'Log in'; ?></a>
                <button class="text-slate-200 hover:text-violet-400 focus:outline-none transition-colors" id="mobile-menu-button" type="button" aria-expanded="false" aria-controls="mobile-menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16m-7 6h7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
    <div class="bg-[#0c0c0f] border-t border-white/10" id="mobile-menu">
        <?php foreach ($publicNavLinks as $link):
            $class = $mobileLinkClass . (!empty($link['active']) ? ' text-violet-400 font-semibold' : '');
        ?>
        <a class="<?php echo $class; ?>" href="<?php echo htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8'); ?></a>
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
<?php endif; ?>
