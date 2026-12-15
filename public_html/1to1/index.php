<?php
/**
 * Public 1-to-1 pack pricing homepage — /1to1
 * Matches Catch marketing homepage design; single login for client + admin.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/db_config.php';
require_once dirname(__DIR__) . '/admin/admin_auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/lang.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$lang = oto_resolve_lang();
$packs = oto_packs();
$groupPacks = oto_group_packs();

$homeUrl = app_path('/1to1');
$siteNavLang = $lang;
$siteNavHome = $lang === 'zh' ? app_path('/index-zh.php') : app_path('/index.php');
$siteNavAltLangUrl = $homeUrl . ($lang === 'zh' ? '?lang=en' : '?lang=zh');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'zh' ? 'zh-Hant' : 'en'; ?>" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(oto_t('page_title'), ENT_QUOTES, 'UTF-8'); ?> — Catch Jiu Jitsu</title>
    <meta name="description" content="<?php echo htmlspecialchars(oto_t('tagline'), ENT_QUOTES, 'UTF-8'); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: { gold: { DEFAULT: '#d4af37', soft: '#e8c97e' } }
                }
            }
        }
    </script>
    <link rel="icon" href="<?php echo htmlspecialchars(app_path('/favicon.png'), ENT_QUOTES, 'UTF-8'); ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <?php require dirname(__DIR__) . '/includes/marketing_styles.php'; ?>
    <?php require __DIR__ . '/includes/app_styles.php'; ?>
    <style>
        body { padding-top: 80px; }
        .price-accent { color: #e8c97e; }
        .coach-spotlight {
            position: relative;
            overflow: hidden;
        }
        .coach-spotlight::after {
            content: '';
            position: absolute;
            inset: auto -20% -40% auto;
            width: 55%;
            height: 70%;
            background: radial-gradient(circle, rgba(124,58,237,0.22), transparent 70%);
            pointer-events: none;
        }
        .coach-portrait {
            width: 9.5rem;
            height: 9.5rem;
            border-radius: 9999px;
            object-fit: cover;
            border: 3px solid rgba(212,175,55,0.45);
            box-shadow:
                0 0 0 8px rgba(212,175,55,0.08),
                0 24px 50px -20px rgba(0,0,0,0.85);
        }
        .coach-cred {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.75rem;
            border-radius: 9999px;
            border: 1px solid rgba(212,175,55,0.28);
            background: rgba(212,175,55,0.07);
            color: #e8c97e;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .coach-strip img {
            width: 100%;
            aspect-ratio: 3 / 4;
            object-fit: cover;
            border-radius: 0.85rem;
            border: 1px solid rgba(255,255,255,0.08);
            transition: transform 0.35s ease, border-color 0.35s ease;
        }
        .coach-strip img:hover {
            transform: translateY(-3px) scale(1.02);
            border-color: rgba(167,139,250,0.45);
        }
        @media (min-width: 768px) {
            .coach-portrait { width: 11.5rem; height: 11.5rem; }
        }
    </style>
</head>
<body class="oto-bg antialiased">

<?php require dirname(__DIR__) . '/includes/homepage_site_nav.php'; ?>
<script>
(function () {
    var img = document.querySelector('#navbar .cjj-nav-brand-logo');
    if (img) {
        img.src = <?php echo json_encode(app_path('/logo.png'), JSON_UNESCAPED_SLASHES); ?>;
    }
})();
</script>

<main class="container mx-auto px-4 py-10 md:py-16 max-w-5xl">
    <section class="mb-12 md:mb-16 text-center md:text-left">
        <p class="cjj-page-subtitle !mt-0 mb-3">1 · to · 1</p>
        <h1 class="cjj-hero-cinematic mb-4"><?php echo htmlspecialchars(oto_t('page_title'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="text-slate-400 text-base md:text-lg max-w-xl mx-auto md:mx-0">
            <?php echo htmlspecialchars(oto_t('tagline'), ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </section>

    <section class="dash-card coach-spotlight p-6 md:p-8 mb-6">
        <div class="relative z-[1] grid md:grid-cols-[auto_1fr] gap-8 items-start">
            <div class="flex flex-col items-center md:items-start text-center md:text-left">
                <img
                    src="<?php echo htmlspecialchars(app_path('/IMG_8762.jpg'), ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars(oto_t('coach_name'), ENT_QUOTES, 'UTF-8'); ?>"
                    class="coach-portrait mb-4"
                    onerror="this.onerror=null;this.src='<?php echo htmlspecialchars(app_path('/logo.png'), ENT_QUOTES, 'UTF-8'); ?>';"
                >
                <p class="text-[10px] font-bold uppercase tracking-[0.28em] text-gold-soft/70 mb-2">
                    <?php echo htmlspecialchars(oto_t('coach_eyebrow'), ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <h2 class="text-3xl md:text-4xl font-black uppercase tracking-tight text-white leading-none">
                    <?php echo htmlspecialchars(oto_t('coach_name'), ENT_QUOTES, 'UTF-8'); ?>
                </h2>
                <p class="text-slate-400 mt-2 text-sm tracking-wide"><?php echo htmlspecialchars(oto_t('coach_title'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div>
                <div class="flex flex-wrap gap-2 mb-5 justify-center md:justify-start">
                    <span class="coach-cred"><?php echo htmlspecialchars(oto_t('coach_cred_years'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="coach-cred"><?php echo htmlspecialchars(oto_t('coach_cred_marianas'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="coach-cred"><?php echo htmlspecialchars(oto_t('coach_cred_mma'), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="coach-cred"><?php echo htmlspecialchars(oto_t('coach_cred_athletes'), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <p class="text-slate-300 leading-relaxed text-sm md:text-[0.95rem] mb-6">
                    <?php echo htmlspecialchars(oto_t('coach_bio'), ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <div class="coach-strip grid grid-cols-3 gap-3">
                    <img src="<?php echo htmlspecialchars(app_path('/dan-comp.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Dan competing">
                    <img src="<?php echo htmlspecialchars(app_path('/dan-2.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Dan coaching">
                    <img src="<?php echo htmlspecialchars(app_path('/dan-3.jpg'), ENT_QUOTES, 'UTF-8'); ?>" alt="Dan with students">
                </div>
            </div>
        </div>
    </section>

    <section class="dash-card p-6 md:p-8 mb-6">
        <h2 class="cjj-page-title !text-2xl mb-2"><?php echo htmlspecialchars(oto_t('pricing'), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="text-slate-400 text-sm mb-6"><?php echo htmlspecialchars(oto_t('pricing_sub'), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="grid md:grid-cols-3 gap-4">
            <?php foreach ($packs as $size => $pack): ?>
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5 hover:border-violet-500/40 transition">
                <p class="text-xs uppercase tracking-[0.18em] text-slate-500 mb-2">
                    <?php echo htmlspecialchars($lang === 'zh' ? $pack['label_zh'] : $pack['label_en'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p class="text-3xl font-black text-white tracking-tight mb-2">
                    <span class="price-accent"><?php echo htmlspecialchars(oto_t('nt'), ENT_QUOTES, 'UTF-8'); ?></span><?php echo number_format($pack['price']); ?>
                </p>
                <p class="text-sm text-slate-400">
                    <?php echo htmlspecialchars($lang === 'zh' ? $pack['validity_zh'] : $pack['validity_en'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="dash-card p-6 md:p-8 mb-6">
        <h2 class="cjj-page-title !text-2xl mb-2"><?php echo htmlspecialchars(oto_t('group_pricing'), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="text-slate-400 text-sm mb-6"><?php echo htmlspecialchars(oto_t('group_pricing_sub'), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="grid md:grid-cols-3 gap-4">
            <?php foreach ($groupPacks as $pack): ?>
            <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5 hover:border-violet-500/40 transition">
                <p class="text-xs uppercase tracking-[0.18em] text-slate-500 mb-2">
                    <?php echo htmlspecialchars($lang === 'zh' ? $pack['label_zh'] : $pack['label_en'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <p class="text-3xl font-black text-white tracking-tight">
                    <span class="price-accent"><?php echo htmlspecialchars(oto_t('nt'), ENT_QUOTES, 'UTF-8'); ?></span><?php echo number_format($pack['price']); ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="grid md:grid-cols-2 gap-4 mb-10">
        <div class="dash-card p-6">
            <h3 class="font-bold text-white text-lg mb-2"><?php echo htmlspecialchars(oto_t('availability'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <p class="text-slate-400 text-sm leading-relaxed"><?php echo htmlspecialchars(oto_t('availability_text'), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="dash-card p-6">
            <h3 class="font-bold text-white text-lg mb-2"><?php echo htmlspecialchars(oto_t('payment'), ENT_QUOTES, 'UTF-8'); ?></h3>
            <p class="text-slate-400 text-sm mb-4 leading-relaxed"><?php echo htmlspecialchars(oto_t('payment_text'), ENT_QUOTES, 'UTF-8'); ?></p>
            <dl class="text-sm space-y-2 divide-y divide-white/5">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500"><?php echo htmlspecialchars(oto_t('bank'), ENT_QUOTES, 'UTF-8'); ?></dt>
                    <dd class="text-slate-100 font-medium text-right">(808) E.SUN Bank</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500"><?php echo htmlspecialchars(oto_t('account_number'), ENT_QUOTES, 'UTF-8'); ?></dt>
                    <dd class="text-slate-100 font-mono font-semibold">0152968348025</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500"><?php echo htmlspecialchars(oto_t('account_name'), ENT_QUOTES, 'UTF-8'); ?></dt>
                    <dd class="text-slate-100 font-medium text-right">Catch Jiu Jitsu</dd>
                </div>
            </dl>
        </div>
    </section>
</main>

<footer class="border-t border-white/[0.06] py-8">
    <div class="container mx-auto px-4 text-center text-slate-600 text-sm">
        <p>&copy; <?php echo (int) date('Y'); ?> Catch Jiu Jitsu</p>
        <p class="mt-2">
            <a href="<?php echo htmlspecialchars($siteNavHome, ENT_QUOTES, 'UTF-8'); ?>" class="text-violet-400/90 hover:text-violet-300 no-underline">
                <?php echo $lang === 'zh' ? '返回首頁' : 'Back to homepage'; ?>
            </a>
        </p>
    </div>
</footer>
</body>
</html>
