<?php
require __DIR__ . '/includes/homepage_api.php';
require_once __DIR__ . '/includes/app_paths.php';
require_once __DIR__ . '/db_config.php';
require_once __DIR__ . '/includes/class_type_helpers.php';
require_once __DIR__ . '/includes/recaptcha_site_key.php';
if (APP_BASE_PATH !== '') {
    app_start_html_rewriter();
}

// Chinese homepage — only handle explicit switches back to English
if (!isset($_GET['api'])) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (isset($_GET['lang'])) {
        $l = strtolower(trim((string) $_GET['lang']));
        if ($l === 'en') {
            setcookie('catchjj_ui', 'en', time() + 31536000, '/', '', $secure, false);
            header('Location: index.php', true, 302);
            exit;
        }
        if ($l === 'zh') {
            setcookie('catchjj_ui', 'zh', time() + 31536000, '/', '', $secure, false);
            header('Location: index-zh.php', true, 302);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-Hant-TW" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/google_analytics.php'; ?>
    <title>Catch 巴西柔術｜高雄巴西柔術・兒童與成人柔術、柔道</title>
    <meta name="description" content="高雄前金區巴西柔術，兒童、青少年與成人課程，另有柔道。預約免費體驗。">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="https://catchjj.com/index-zh">

    <link rel="alternate" hreflang="en" href="https://catchjj.com/">
    <link rel="alternate" hreflang="zh-TW" href="https://catchjj.com/index-zh">
    <link rel="alternate" hreflang="x-default" href="https://catchjj.com/">

    <?php require_once "seo_helper.php"; ?>

    <!-- Local SEO geo tags — Qianjin District, Kaohsiung -->
    <meta name="geo.region" content="TW-KHH">
    <meta name="geo.placename" content="Kaohsiung, Taiwan">
    <meta name="geo.position" content="<?= BUSINESS_GEO['latitude'] ?>;<?= BUSINESS_GEO['longitude'] ?>">
    <meta name="ICBM" content="<?= BUSINESS_GEO['latitude'] ?>, <?= BUSINESS_GEO['longitude'] ?>">
    
    <?php
    // SEO helper loaded above for structured data and meta tags
    
    // Output Open Graph and Twitter Card tags
    outputSEOTags(
        "Catch 巴西柔術｜高雄巴西柔術・兒童與成人柔術、柔道",
        "高雄前金區巴西柔術，兒童、青少年與成人課程，另有柔道。預約免費體驗。",
        SITE_URL . '/logo.png',
        SITE_URL . '/index-zh',
        'website',
        'zh_TW'
    );

    // Structured data — all three schemas output in <head>
    outputStructuredData(getSportsActivityLocationSchema());
    outputStructuredData(getOrganizationSchema());
    outputStructuredData(getFAQSchema());
    ?>
    
    <link rel="stylesheet" href="/css/catchjj.css">
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap"></noscript>
    <style>
        /* Tailwind defer fallback — prevents flash of unstyled content */
        body { background: #08080a; color: #cbd5e1; }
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
        #navbar .cjj-nav-mobile-toggle { display: flex; align-items: center; gap: 0.75rem; flex-shrink: 0; }
        #navbar .cjj-nav-login {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #c4b5fd;
            white-space: nowrap;
            padding: 0.375rem 0.625rem;
            border-radius: 0.5rem;
            border: 1px solid rgba(139, 92, 246, 0.35);
            transition: color 0.2s, background 0.2s, border-color 0.2s;
        }
        #navbar .cjj-nav-login:hover {
            color: #ffffff;
            background: rgba(139, 92, 246, 0.15);
            border-color: rgba(167, 139, 250, 0.5);
        }
        #navbar #mobile-menu { display: none; background: #0c0c0f; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        #navbar #mobile-menu.is-open {
            display: block;
            max-height: calc(100dvh - 5rem);
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }
        @media (min-width: 768px) {
            #navbar #mobile-menu.is-open {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                max-width: 1280px;
                margin: 0 auto;
                padding: 0.5rem 1rem 1rem;
            }
            #navbar #mobile-menu.is-open .cjj-nav-menu-lang {
                grid-column: 1 / -1;
            }
        }
        #home { min-height: 380px; }

        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            padding-top: 80px;
            background: #08080a;
            color: #cbd5e1;
        }
        .text-gradient {
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            background-image: linear-gradient(to right, #a78bfa, #6366f1, #c4b5fd);
        }
        /**
         * Homepage hero — cinematic all-caps title + light subtitle
         */
        .cjj-hero-cinematic {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            font-weight: 900;
            font-size: clamp(2.8rem, 8vw, 6rem);
            letter-spacing: -0.045em;
            text-transform: uppercase;
            color: #ffffff;
            line-height: 0.95;
            text-shadow: 0 2px 40px rgba(0,0,0,0.95), 0 1px 3px rgba(0,0,0,0.8);
            display: inline-block;
        }

        /* Cinematic typography — homepage section headings (matches hero) */
        .container h2,
        .age-groups-title,
        #weekly-schedule h2,
        #location h2 {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
            font-weight: 900 !important;
            font-size: clamp(1.35rem, 3.2vw, 2rem) !important;
            letter-spacing: -0.035em !important;
            text-transform: uppercase !important;
            color: #ffffff !important;
            line-height: 1.05 !important;
            border-bottom-width: 0 !important;
            padding-bottom: 0 !important;
            text-shadow: 0 1px 20px rgba(0, 0, 0, 0.55);
        }
        .container h3,
        #weekly-schedule .cjj-sched-day-head h3,
        .cjj-pricing-glass h3 {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
            font-weight: 900 !important;
            font-size: clamp(0.95rem, 2vw, 1.2rem) !important;
            letter-spacing: 0.04em !important;
            text-transform: uppercase !important;
            color: #ffffff !important;
            line-height: 1.15 !important;
            text-shadow: 0 1px 12px rgba(0, 0, 0, 0.45);
        }
        .container h4,
        .modal h3,
        .modal h4 {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
            font-weight: 700 !important;
            font-size: clamp(0.8rem, 1.5vw, 0.95rem) !important;
            letter-spacing: 0.08em !important;
            text-transform: uppercase !important;
            color: rgba(248, 250, 252, 0.95) !important;
            line-height: 1.25 !important;
        }
        .modal h3 {
            font-weight: 900 !important;
            font-size: clamp(1.1rem, 2.5vw, 1.5rem) !important;
            letter-spacing: -0.02em !important;
            color: #ffffff !important;
        }
        #cjj-reviews-grid h4 {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
            font-weight: 600 !important;
            font-size: 0.875rem !important;
            letter-spacing: normal !important;
            text-transform: none !important;
            color: #f1f5f9 !important;
            text-shadow: none !important;
        }
        .age-group-card h3 {
            font-size: clamp(1.05rem, 2.2vw, 1.35rem) !important;
            letter-spacing: 0.02em !important;
            color: #ffffff !important;
        }
        #weekly-schedule h2 {
            font-size: clamp(1.75rem, 4.5vw, 3rem) !important;
            letter-spacing: -0.04em !important;
        }

        .cjj-hero-subtitle {
            font-weight: 300 !important;
            font-size: clamp(0.65rem, 1.4vw, 0.85rem) !important;
            letter-spacing: 0.22em !important;
            text-transform: uppercase !important;
            color: rgba(148, 163, 184, 0.85) !important;
            margin-top: 1.1rem !important;
            text-shadow: none !important;
        }
        .hero-carousel-copy .cjj-hero-subtitle + #open-contact-modal-top {
            margin-top: 1.4rem !important;
        }
        #open-contact-modal-top {
            background: #7c3aed !important;
            border: 1px solid #7c3aed !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.06em;
            text-transform: none;
            padding: 0.9rem 1.8rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 24px rgba(124, 58, 237, 0.35);
        }
        #open-contact-modal-bottom {
            background: #7c3aed !important;
            border: 1px solid #7c3aed !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.06em;
            text-transform: none;
            padding: 0.9rem 1.8rem;
            border-radius: 0.75rem;
        }
        .cjj-hero-h1 {
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            font-weight: 800;
            font-size: clamp(1.35rem, 4.2vw, 2.35rem);
            letter-spacing: -0.03em;
            color: #fff;
            line-height: 1.15;
            text-transform: none;
            text-shadow: 0 2px 24px rgba(0,0,0,0.85);
        }
        .cjj-hero-actions { display: flex; flex-wrap: wrap; gap: 0.75rem 1.25rem; justify-content: center; align-items: center; margin-top: 1.5rem; }
        .cjj-hero-secondary { color: #e2e8f0; font-weight: 600; font-size: 0.95rem; text-decoration: underline; text-underline-offset: 4px; }
        .cjj-lang-toggle { display: flex; align-items: center; gap: 0.4rem; font-size: 0.8rem; font-weight: 700; letter-spacing: 0.04em; margin-right: 0.75rem; }
        .cjj-lang-toggle a { color: #94a3b8; }
        .cjj-lang-toggle .is-current { color: #c4b5fd; }
        .cjj-sticky-bar { display: none; }
        @media (max-width: 767px) {
            .cjj-sticky-bar { display: flex; position: fixed; bottom: 0; left: 0; right: 0; z-index: 45; background: rgba(12,12,15,0.96); border-top: 1px solid rgba(255,255,255,0.1); padding: 0.5rem 0.75rem calc(0.5rem + env(safe-area-inset-bottom)); justify-content: space-around; }
            .cjj-sticky-bar a { color: #e2e8f0; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; text-align: center; text-decoration: none; padding: 0.35rem; }
            body { padding-bottom: 4.5rem; }
        }
        #open-contact-modal-top:hover,
        #open-contact-modal-bottom:hover {
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(167, 139, 250, 0.6) !important;
            box-shadow: 0 0 20px -5px rgba(139, 92, 246, 0.35);
            transform: none !important;
        }
        /* Homepage hero — full-bleed image carousel (“a day at Catch”) */
        #home.hero-carousel-shell {
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        #hero-carousel-track {
            pointer-events: none;
        }
        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 1.35s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 0;
        }
        .hero-slide.is-active {
            opacity: 1;
            z-index: 1;
        }
        .hero-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(1);
        }
        @keyframes heroKenBurns {
            from { transform: scale(1); }
            to { transform: scale(1.12); }
        }
        .hero-slide.is-active img {
            animation: heroKenBurns 7s ease-out forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            .hero-slide {
                transition-duration: 0.01ms !important;
            }
            .hero-slide.is-active img {
                animation: none !important;
            }
        }
        .cjj-panel {
            background: rgba(18, 18, 22, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.07), 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .cjj-panel:hover {
            border-color: rgba(167, 139, 250, 0.2);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.1), 0 0 0 1px rgba(139, 92, 246, 0.1), 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 40px -15px rgba(139, 92, 246, 0.15);
        }
        @supports (backdrop-filter: blur(1px)) {
            .cjj-panel {
                background: rgba(255, 255, 255, 0.03);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
            }
            .cjj-panel:hover {
                background: rgba(255, 255, 255, 0.05);
            }
        }

        /* Coach cards — glassmorphism */
        .glass-coach-card,
        #coaches .grid > div {
            background: rgba(18, 18, 22, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 16px;
            padding: 1.5rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .glass-coach-card:hover,
        #coaches .grid > div:hover {
            border-color: rgba(167, 139, 250, 0.25);
            box-shadow: 0 0 30px -8px rgba(139, 92, 246, 0.2);
        }
        @supports (backdrop-filter: blur(1px)) {
            .glass-coach-card,
            #coaches .grid > div {
                background: rgba(255, 255, 255, 0.03);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
            }
        }
        .glass-coach-card img,
        #coaches .grid > div img {
            border-color: transparent !important;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.4), 0 0 0 5px rgba(99, 102, 241, 0.15);
        }
        #coaches .grid > div img.cjj-coach-photo-btn {
            cursor: pointer;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        #coaches .grid > div img.cjj-coach-photo-btn:hover {
            opacity: 0.9;
            transform: scale(1.03);
        }

        /* Pricing plan display — glassmorphism */
        .cjj-pricing-glass {
            background: rgba(139, 92, 246, 0.12);
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06), 0 0 40px -20px rgba(139, 92, 246, 0.3);
        }
        @supports (backdrop-filter: blur(1px)) {
            .cjj-pricing-glass {
                background: rgba(139, 92, 246, 0.08);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
            }
        }

        /* Aside CTA — glass overlay on gradient box */
        aside > div.bg-gradient-to-br {
            position: relative;
            overflow: hidden;
            isolation: isolate;
        }
        aside > div.bg-gradient-to-br::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 0;
            border-radius: inherit;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.12), rgba(99, 102, 241, 0.06));
            pointer-events: none;
        }
        @supports (backdrop-filter: blur(1px)) {
            aside > div.bg-gradient-to-br::before {
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
            }
        }
        aside > div.bg-gradient-to-br > * {
            position: relative;
            z-index: 1;
        }

        #about, #coaches, #pricing, #testimonials, #gallery, #faq, #weekly-schedule, #location, #contact {
            scroll-margin-top: 5.5rem;
        }
        /* Age groups — cinematic underline accent */
        .age-groups-title {
            display: inline-block;
            position: relative;
            padding-bottom: 0.65rem;
        }
        .age-groups-title::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100%;
            max-width: 4rem;
            height: 2px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.25);
        }
        @media (min-width: 768px) {
            .age-groups-title::after {
                max-width: 5rem;
            }
        }

        /* Cinematic SVG section dividers */
        .section-divider {
            position: relative;
            width: 100%;
            overflow: hidden;
            line-height: 0;
            pointer-events: none;
            margin: 0;
            padding: 0;
        }
        .section-divider svg {
            display: block;
            width: 100%;
            height: 60px;
        }
        @media (min-width: 768px) {
            .section-divider svg {
                height: 80px;
            }
        }

        .modal {
            transition: opacity 0.25s ease;
        }
        .timetable-container::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .timetable-container::-webkit-scrollbar-track {
            background: #1a1a1f;
            border-radius: 10px;
        }
        .timetable-container::-webkit-scrollbar-thumb {
            background: #4b5563;
            border-radius: 10px;
        }
        .timetable-container::-webkit-scrollbar-thumb:hover {
            background: #6b7280;
        }
        .gallery-img {
            transition: transform 0.3s ease;
        }
        .gallery-img:hover {
            transform: scale(1.05);
        }
        .art-description {
            transition: all 0.3s ease-in-out;
        }
        .faq-item summary.faq-question:hover h4 {
            color: #a78bfa;
        }
        .faq-item summary.faq-question::-webkit-details-marker {
            display: none;
        }
        .faq-item summary.faq-question {
            list-style: none;
        }
        .faq-item .faq-icon {
            transition: transform 0.3s ease;
        }
        .faq-item[open] .faq-icon {
            transform: rotate(45deg);
        }
        
        /* Spam protection styles */
        .form-input-error {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }
        
        .form-input-success {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
        }
        
        .submit-btn-disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .submit-btn-disabled:hover {
            background-color: #7c3aed !important;
            transform: none !important;
        }

        /* Google Reviews widget */
        .cjj-review-card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .cjj-review-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.55);
            border-color: rgba(167, 139, 250, 0.25);
        }
        .cjj-review-text {
            display: -webkit-box;
            -webkit-line-clamp: 5;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Scroll-triggered entrance animations */
        .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity 0.55s ease, transform 0.55s ease;
        }
        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-delay-1 { transition-delay: 0.1s; }
        .reveal-delay-2 { transition-delay: 0.2s; }
        .reveal-delay-3 { transition-delay: 0.3s; }
        .reveal-delay-4 { transition-delay: 0.4s; }
        @media (prefers-reduced-motion: reduce) {
            .reveal {
                opacity: 1;
                transform: none;
                transition: none;
            }
            .reveal-delay-1,
            .reveal-delay-2,
            .reveal-delay-3,
            .reveal-delay-4 {
                transition-delay: 0s;
            }
        }

        /* ── Social Proof Ticker ── */
        .ticker-wrap {
            width: 100%;
            background: rgba(255,255,255,0.02);
            border-top: 1px solid rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            overflow: hidden;
            position: relative;
            height: 42px;
            display: flex;
            align-items: center;
        }
        .ticker-wrap::before,
        .ticker-wrap::after {
            content: '';
            position: absolute;
            top: 0;
            width: 80px;
            height: 100%;
            z-index: 2;
            pointer-events: none;
        }
        .ticker-wrap::before {
            left: 0;
            background: linear-gradient(to right, #08080a, transparent);
        }
        .ticker-wrap::after {
            right: 0;
            background: linear-gradient(to left, #08080a, transparent);
        }
        .ticker-track {
            display: flex;
            white-space: nowrap;
            will-change: transform;
            animation: ticker-scroll 35s linear infinite;
        }
        .ticker-wrap:hover .ticker-track {
            animation-play-state: paused;
        }
        @keyframes ticker-scroll {
            0%   { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        .ticker-item {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0 2.5rem;
            font-size: 0.75rem;
            font-weight: 500;
            color: rgba(148, 163, 184, 0.8);
            letter-spacing: 0.04em;
        }
        .ticker-item .ticker-icon {
            font-size: 0.85rem;
        }
        .ticker-separator {
            color: rgba(139, 92, 246, 0.4);
            padding: 0 0.5rem;
            font-size: 0.6rem;
        }
        @media (prefers-reduced-motion: reduce) {
            .ticker-track {
                animation: none !important;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body class="bg-[#08080a] text-slate-200 antialiased">
<!-- noscript Chinese content — guarantees crawlers without JS execution see full keyword set -->
<nav class="bg-[#0c0c0f]/95 backdrop-blur-md border-b border-white/[0.06] fixed top-0 left-0 right-0 z-40 shadow-[0_8px_30px_rgba(0,0,0,0.35)]" id="navbar">
<div class="container mx-auto px-4">
<div class="flex justify-between items-center h-20">
<a aria-label="Catch 柔術學院 — 首頁" class="cjj-nav-brand flex items-center shrink-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500" href="#home">
<img alt="Catch 柔術" class="cjj-nav-brand-logo" height="32" width="32" onerror="this.onerror=null;this.src='/logo.png';" src="/small%20logo.png"/>
<span class="cjj-nav-brand-text">Catch 柔術學院</span>
</a>
<div class="cjj-nav-mobile-toggle flex items-center">
<div class="cjj-lang-toggle" lang="zh-Hant">
<a href="/?lang=en">EN</a>
<span aria-hidden="true">|</span>
<span class="is-current">中文</span>
</div>
<button class="text-slate-200 hover:text-violet-400 focus:outline-none transition-colors" id="mobile-menu-button" type="button" aria-expanded="false" aria-controls="mobile-menu">
<svg class="h-6 w-6" fill="none" stroke="currentColor" viewbox="0 0 24 24">
<path d="M4 6h16M4 12h16m-7 6h7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
</svg>
</button>
</div>
</div>
</div>
<div class="bg-[#0c0c0f] border-t border-white/10" id="mobile-menu">
<a class="block w-full text-left py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#weekly-schedule">課程表</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#about">關於</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="/youth-grapplers-zh.php">幼兒柔術</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="/junior-grapplers-zh.php">青少年柔術</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="/adult-grapplers-zh.php">成人柔術</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#coaches">教練</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#pricing">價格</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#testimonials">家長推薦</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#gallery">照片庫</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#faq">常見問題</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="/blog">部落格</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#location">位置</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="#contact">聯絡我們</a>
<a class="block py-3 px-4 text-sm text-slate-400 hover:bg-white/[0.04] hover:text-slate-200 nav-link uppercase transition-colors" href="/login.php">登入</a>
</div>
</nav>
<div class="ticker-wrap" id="ticker-wrap" aria-label="Latest news and achievements" role="marquee">
    <div class="ticker-track" id="ticker-track">
        <!-- Items injected by JS -->
    </div>
</div>
<div class="container mx-auto p-4 md:p-8">
<header class="hero-carousel-shell relative overflow-hidden rounded-3xl shadow-lg min-h-[300px] md:min-h-[380px] lg:min-h-[460px] flex items-center justify-center isolate" id="home">
<div aria-hidden="true" class="absolute inset-0 z-0 bg-[#0c0c0f]" id="hero-carousel-track"></div>
<div class="absolute inset-0 z-[1] bg-gradient-to-b from-black/70 via-[#08080a]/80 to-[#08080a] pointer-events-none"></div>
<div class="hero-carousel-copy relative z-[2] text-center py-12 md:py-16 px-4 w-full max-w-4xl mx-auto">
<p class="cjj-hero-cinematic reveal">Catch 柔術</p>
<h1 class="cjj-hero-h1 mt-4 reveal reveal-delay-1">高雄巴西柔術｜兒童・青少年・成人</h1>
<div class="cjj-hero-actions reveal reveal-delay-2">
<button class="bg-violet-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/40 transition hover:bg-violet-500" id="open-contact-modal-top" type="button">預約免費體驗課</button>
<a class="cjj-hero-secondary" href="#weekly-schedule">課表與價格</a>
</div>
</div>
</header>
<div class="section-divider" aria-hidden="true">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="div1" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#0f0f13;stop-opacity:1"/>
                <stop offset="50%" style="stop-color:#13131a;stop-opacity:1"/>
                <stop offset="100%" style="stop-color:#0f0f13;stop-opacity:1"/>
            </linearGradient>
        </defs>
        <polygon points="0,0 1440,0 1440,80 0,30" fill="url(#div1)"/>
    </svg>
</div>
<main class="mt-12 grid grid-cols-1 lg:grid-cols-3 gap-8" id="about">
<div class="lg:col-span-2 space-y-8">
<section class="cjj-panel p-8 rounded-2xl transition reveal">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-blue-500 pb-2 inline-block">武術的最佳起點</h2>
<p class="mt-4 text-slate-300 text-base leading-relaxed">在 Catch 柔術，我們的課程超越了簡單、重複的練習。我們相信孩子們學習的最佳方式是通過實踐，而不僅僅是記憶。我們的教練設置有趣、具有挑戰性的場景，鼓勵孩子們探索、實驗，並找到自己的創意解決方案。這種獨特的解決問題方法培養了自然本能、適應性和真正的自信，遠遠超出了墊子上的範圍。</p>
<!-- Permanent Chinese paragraph — always in DOM, gives Google the Chinese keyword context -->
<p class="mt-3 text-slate-500 text-sm leading-relaxed" lang="zh-Hant">
                        Catch 柔術是高雄市前金區最專業的兒童武術道場，提供巴西柔術、柔道及摔跤三合一系統化訓練。我們為高雄兒童提供巴西柔術與高雄兒童柔道課程，課程涵蓋幼兒班（5–8歲）、青少年班（9–15歲）及成人班（16歲以上）。高雄柔道與高雄兒童武術首選，採用國際認可的限制主導教學法（CLA）。
                    </p>
</section>
<?php $homeAgeLang = 'zh'; include __DIR__ . '/includes/home_age_groups.php'; ?>
<section class="cjj-panel p-8 rounded-2xl transition reveal">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-green-500 pb-2 inline-block">充滿活力的三重藝術</h2>
<p class="mt-4 text-slate-300 text-base leading-relaxed">我們相信全面的擒抱方法。我們的學生不僅僅學習一種風格；他們會接觸到以下強大的組合：</p>
<div class="mt-4 space-y-4">
<div>
<div class="flex items-center justify-between">
<h4 class="text-lg font-semibold text-slate-100"><span class="text-green-500 font-bold mr-2">✔</span> <span>巴西柔術 (BJJ)</span></h4>
<button class="text-sm text-violet-400 hover:text-violet-300 hover:underline focus:outline-none view-more-btn">查看更多</button>
</div>
<p class="mt-2 text-slate-400 text-sm leading-relaxed hidden art-description">巴西柔術是一種以地面控制與降伏技術為核心的實戰性武術。它強調利用槓桿與重心轉換，即使身材較小的學員，也能有效控制甚至制服體型更大的對手。透過反覆實戰演練，學生不只提升自我防身能力，也培養冷靜思考與解決問題的能力。</p>
</div>
<div>
<div class="flex items-center justify-between">
<h4 class="text-lg font-semibold text-slate-100"><span class="text-green-500 font-bold mr-2">✔</span> <span>柔道</span></h4>
<button class="text-sm text-violet-400 hover:text-violet-300 hover:underline focus:outline-none view-more-btn">查看更多</button>
</div>
<p class="mt-2 text-slate-400 text-sm leading-relaxed hidden art-description">柔道被翻譯為「柔軟之道」，是一項充滿活力的奧林匹克運動，強調壯觀的摔投和擒拿。學生學習利用對手自身的力量來對付他們，以及在地面上強大的壓制和控制。柔道灌輸紀律、尊重和「精力善用，自他共榮」的原則。</p>
</div>
<div>
<div class="flex items-center justify-between">
<h4 class="text-lg font-semibold text-slate-100"><span class="text-green-500 font-bold mr-2">✔</span> <span>摔跤</span></h4>
<button class="text-sm text-violet-400 hover:text-violet-300 hover:underline focus:outline-none view-more-btn">查看更多</button>
</div>
<p class="mt-2 text-slate-400 text-sm leading-relaxed hidden art-description">作為世界上最古老的運動之一，摔跤是對運動能力、毅力和決心的終極考驗。它專注於摔倒、控制對手以及從不利位置逃脫。摔跤能培養出令人難以置信的體力、耐力和心理韌性，這將使學生在生活的各個方面受益。</p>
</div>
</div>
</section>
<section class="cjj-panel p-8 rounded-2xl transition reveal" id="coaches">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-yellow-500 pb-2 inline-block">認識教練</h2>
<div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-8 text-center">
<div class="reveal reveal-delay-1">
<img alt="Dan Reid" class="cjj-coach-photo-btn w-32 h-32 rounded-full mx-auto shadow-lg border-4 border-slate-600 object-cover" id="open-dan-modal-photo" src="/IMG_8762.webp" width="128" height="128" loading="lazy" onerror="this.onerror=null;this.src='/IMG_8762.jpg';"/>
<h3 class="mt-4 text-xl font-bold text-slate-100">Dan Reid</h3>
<p class="text-slate-400">總教練</p>
<button class="mt-2 text-sm text-violet-400 hover:text-violet-300 hover:underline" id="open-dan-modal">查看履歷</button>
</div>
<div class="reveal reveal-delay-2">
<img alt="Steven Lee" class="cjj-coach-photo-btn w-32 h-32 rounded-full mx-auto shadow-lg border-4 border-slate-600 object-cover" id="open-steven-modal-photo" src="/steven-1.webp" width="128" height="128" loading="lazy" onerror="this.onerror=null;this.src='/steven%20(1).jpg';"/>
<h3 class="mt-4 text-xl font-bold text-slate-100">Steven Lee</h3>
<p class="text-slate-400">柔道教練</p>
<button class="mt-2 text-sm text-violet-400 hover:text-violet-300 hover:underline" id="open-steven-modal">查看履歷</button>
</div>
<div class="reveal reveal-delay-3">
<img alt="Xiaoniu" class="cjj-coach-photo-btn w-32 h-32 rounded-full mx-auto shadow-lg border-4 border-slate-600 object-cover" id="open-xiaoniu-modal-photo" src="/xiaoniu.webp" width="128" height="128" loading="lazy" onerror="this.onerror=null;this.src='/xiaoniu.jpg';"/>
<h3 class="mt-4 text-xl font-bold text-slate-100">Xiaoniu</h3>
<p class="text-slate-400">摔跤教練</p>
<button class="mt-2 text-sm text-violet-400 hover:text-violet-300 hover:underline" id="open-xiaoniu-modal">查看履歷</button>
</div>
</div>
</section>
<!-- ==================================================== -->
<!-- ===== NEW INTERACTIVE PRICING SECTION START ====== -->
<!-- ==================================================== -->
<section class="cjj-panel p-8 rounded-2xl transition reveal" id="pricing">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-red-500 pb-2 inline-block">會員選項</h2>
<!-- Controls -->
<div class="mt-6 space-y-6">
<!-- Age Group Selector -->
<div>
<label class="text-lg font-semibold text-slate-100">1. 選擇年齡組</label>
<div class="mt-2 flex rounded-lg overflow-hidden border border-white/10 shadow-sm" id="pricing-age-selector" role="group">
<button class="pricing-age-btn w-full px-4 py-2 text-sm font-medium text-white bg-violet-600 hover:bg-violet-700 focus:z-10 focus:ring-2 focus:ring-violet-500 focus:outline-none transition-colors" data-age="adult" type="button">
<span>成人</span>
</button>
<button class="pricing-age-btn w-full px-4 py-2 text-sm font-medium text-slate-400 bg-zinc-950 hover:bg-white/[0.06] focus:z-10 focus:ring-2 focus:ring-violet-500 transition-colors" data-age="child" type="button">
<span>兒童</span>
</button>
</div>
</div>
<!-- Plan Type Selector -->
<div>
<label class="text-lg font-semibold text-slate-100">2. 選擇方案類型</label>
<div class="mt-2 grid grid-cols-2 md:grid-cols-3 gap-2" id="pricing-plan-selector" role="group">
<!-- Buttons will be dynamically inserted here -->
</div>
</div>
</div>
<!-- Pricing Display -->
<div class="mt-8 min-h-[200px]" id="pricing-display-container">
<!-- Plan details will be rendered here -->
</div>
</section>
<!-- ================================================== -->
<!-- ===== NEW INTERACTIVE PRICING SECTION END ====== -->
<!-- ================================================== -->
<section class="cjj-panel p-8 rounded-2xl transition reveal" id="testimonials">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-indigo-500 pb-2 inline-block">家長怎麼說</h2>
<div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="bg-indigo-500/10 p-6 rounded-xl border border-white/10 border-l-4 border-l-indigo-500 reveal reveal-delay-1">
<p class="text-slate-300 italic">「Catch 提供了一個安全且充滿支持的環境，我的孩子在這裡不僅身體更強壯，也建立了自信。教練們不只教技術，他們真正關心孩子們的情感成長和福祉。俗話說，養育一個孩子需要整個村莊的力量——對我們來說，Catch 就是那個村莊。」</p>
<p class="mt-4 font-bold text-right text-indigo-300">- Roxie，家長</p>
</div>
<div class="bg-teal-500/10 p-6 rounded-xl border border-white/10 border-l-4 border-l-teal-500 reveal reveal-delay-2">
<p class="text-slate-300 italic">「雙語的學習環境提升了我孩子的挫折容忍力...透過國際競賽認識各道館的朋友，互相學習，精進自我技術，可提前擴展孩子的國際觀，認識不同國家的朋友，進而交流，是很難得的學習環境。」</p>
<p class="mt-4 font-bold text-right text-teal-300">- 陳加/陳億，家長</p>
</div>
<div class="bg-pink-500/10 p-6 rounded-xl border border-white/10 border-l-4 border-l-pink-500 reveal reveal-delay-3">
<p class="text-slate-300 italic">「想讓孩子變勇敢、有自信、體力好又不亂揍人？那就來 CATCH 柔術！在翻滾中學自律、在笑聲中練肌力，重點是放電效果超強，爸媽終於可以安靜喝完一杯熱咖啡。」</p>
<p class="mt-4 font-bold text-right text-pink-300">- Melody，家長</p>
</div>
<div class="bg-orange-500/10 p-6 rounded-xl border border-white/10 border-l-4 border-l-orange-500 reveal reveal-delay-4">
<p class="text-slate-300 italic">「Catch 的社群非常支持和友善——孩子們既能作為個體成長，也能作為團隊的一份子取得成就——這太棒了！我的兒子現在把他從這裡學到的『專注の樂趣』帶入到他所做的每一件事中。」</p>
<p class="mt-4 font-bold text-right text-orange-300">- Jacob L.，家長</p>
</div>
</div>
</section>
<section class="cjj-panel p-8 rounded-2xl transition reveal" id="gallery">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-cyan-500 pb-2 inline-block">Catch 的一天</h2>
<div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-4" id="gallery-grid">
</div>
</section>
<!-- ================================================== -->
<!-- ============ NEW FAQ SECTION START =============== -->
<!-- ================================================== -->
<section class="cjj-panel p-8 rounded-2xl transition reveal" id="faq">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-fuchsia-500 pb-2 inline-block">常見問題</h2>
<p class="mt-4 text-slate-400 text-sm">以下是家長最常問的快速解答。完整指南（19 個主題）請見下方連結，會依您選擇的語言開啟。</p>
<div class="mt-6 space-y-4">
<!-- FAQ teasers (first 5) — full FAQ lives on faq-en.php / faq-zh.php -->
<details class="faq-item border-b border-white/10 pb-4 reveal reveal-delay-1">
<summary class="flex justify-between items-center cursor-pointer faq-question text-slate-100 hover:text-violet-400 transition-colors">
<h4 class="text-lg font-semibold">什麼是巴西柔術（BJJ）？</h4>
<span class="text-slate-500 text-3xl font-bold faq-icon">+</span>
</summary>
<div class="faq-answer mt-2 text-slate-400 text-sm">巴西柔術是以摔跤與地面控制為核心的武術，而不是拳打腳踢。孩子在安全、受控的環境中學習技術與槓桿原理。在 Catch，我們將巴西柔術結合柔道與摔跤，透過引導式練習建立完整的地面技術。</div>
</details>
<details class="faq-item border-b border-white/10 pb-4 reveal reveal-delay-2">
<summary class="flex justify-between items-center cursor-pointer faq-question text-slate-100 hover:text-violet-400 transition-colors">
<h4 class="text-lg font-semibold">巴西柔術和空手道、跆拳道等其他武術有什麼不同？</h4>
<span class="text-slate-500 text-3xl font-bold faq-icon">+</span>
</summary>
<div class="faq-answer mt-2 text-slate-400 text-sm">擊打類武術著重在拳腳得分；巴西柔術著重位置控制與降服技巧——許多家長認為這對「進入地面」的情境特別實用。柔道與巴西柔術相近但規則與重點不同。Catch 同時教授巴西柔術、柔道與摔跤，讓孩子有完整的技術組合。</div>
</details>
<details class="faq-item border-b border-white/10 pb-4 reveal reveal-delay-3">
<summary class="flex justify-between items-center cursor-pointer faq-question text-slate-100 hover:text-violet-400 transition-colors">
<h4 class="text-lg font-semibold">巴西柔術對兒童的真正好處是什麼？</h4>
<span class="text-slate-500 text-3xl font-bold faq-icon">+</span>
</summary>
<div class="faq-answer mt-2 text-slate-400 text-sm">身體方面：增強肌力、柔軟度、平衡與心肺，且不必承受擊打類運動的高衝撞。心理方面：培養韌性、解決問題能力（像「身體象棋」）、自信、專注與情緒調節。社交方面：建立友誼，並在團隊中健康理解勝負。</div>
</details>
<details class="faq-item border-b border-white/10 pb-4 reveal reveal-delay-4">
<summary class="flex justify-between items-center cursor-pointer faq-question text-slate-100 hover:text-violet-400 transition-colors">
<h4 class="text-lg font-semibold">巴西柔術會讓我的孩子變得更具攻擊性嗎？</h4>
<span class="text-slate-500 text-3xl font-bold faq-icon">+</span>
</summary>
<div class="faq-answer mt-2 text-slate-400 text-sm">通常是相反：孩子會發現真正的力量來自控制與技術，而不是欺負他人。巴西柔術提供宣洩能量的健康管道，也學習適度的應對方式。從第一天起，我們就強調尊重、運動精神，以及保護他人而非傷害他人。</div>
</details>
<details class="faq-item border-b border-white/10 pb-4 reveal reveal-delay-4">
<summary class="flex justify-between items-center cursor-pointer faq-question text-slate-100 hover:text-violet-400 transition-colors">
<h4 class="text-lg font-semibold">巴西柔術對幼童來說安全嗎？</h4>
<span class="text-slate-500 text-3xl font-bold faq-icon">+</span>
</summary>
<div class="faq-answer mt-2 text-slate-400 text-sm">安全——前提是訓練符合年齡。幼兒（5–8）課程著重基礎與遊戲；拍壓認輸讓孩子立即表達不適；對練受監督並循序漸進；教練團隊重視文化與控制力。在教學得當的情況下，巴西柔術的受傷風險往往不比一般運動高。</div>
</details>
<div class="pt-4 text-center">
<a class="inline-flex items-center justify-center gap-2 bg-violet-600 hover:bg-violet-500 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-105 text-sm md:text-base" href="faq-zh.php" id="faq-more-link">
<span>查看全部常見問題（完整指南）</span>
<span aria-hidden="true">→</span>
</a>
</div>
</div>
</section>
<!-- ================================================== -->
<!-- ============ NEW FAQ SECTION END ================= -->
<!-- ================================================== -->
</div>
<aside class="space-y-8">
<div class="cjj-panel p-6 text-center rounded-2xl transition reveal">
<img alt="Head Instructor Dan Reid" class="w-32 h-32 rounded-full mx-auto shadow-lg border-4 border-slate-600 object-cover" onerror="this.onerror=null;this.src='https://placehold.co/128x128/e0e0e0/333333?text=Dan';" src="/IMG_8762.webp" width="128" height="128" loading="lazy" onerror="this.onerror=null;this.src='/IMG_8762.jpg';"/>
<h3 class="mt-4 text-2xl font-bold text-slate-100">丹・里德教練</h3>
<p class="text-slate-400 font-semibold">總教練</p>
<div class="mt-4 space-y-2 text-left">
<p class="bg-white/5 border border-white/10 text-slate-300 p-2 rounded-lg text-sm flex items-center justify-center">巴西柔術黑帶三段</p>
<p class="bg-white/5 border border-white/10 text-slate-300 p-2 rounded-lg text-sm flex items-center justify-center">柔道黑帶</p>
</div>
<p class="mt-4 text-sm text-slate-500 italic">「憑藉多年的經驗，丹教練以一種既有趣又有效的方式為孩子們提供世界一流的指導。」</p>
</div>
<div class="hidden md:block bg-gradient-to-br from-violet-900 via-indigo-950 to-[#0c0c0f] border border-white/10 text-white p-8 rounded-2xl shadow-xl text-center reveal reveal-delay-1">
<h3 class="text-3xl font-black" id="class-count-text">正在加載課程數量...</h3>
<p class="mt-2 text-lg font-semibold">內容豐富，方便您的日程安排。</p>
<a class="mt-6 inline-block bg-white text-violet-700 font-bold py-3 px-6 rounded-xl shadow-md transition hover:bg-slate-100 hover:scale-105" href="#weekly-schedule">查看完整課表</a>
</div>
</aside>
</main>
<div class="section-divider" aria-hidden="true">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="div2" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#0c0c12;stop-opacity:1"/>
                <stop offset="40%" style="stop-color:#110d1a;stop-opacity:1"/>
                <stop offset="100%" style="stop-color:#0c0c12;stop-opacity:1"/>
            </linearGradient>
        </defs>
        <path d="M0,40 C360,80 1080,0 1440,40 L1440,80 L0,80 Z" fill="url(#div2)"/>
    </svg>
</div>
<?php $scheduleLang = 'zh'; include __DIR__ . '/includes/homepage_schedule.php'; ?>
<div class="section-divider" aria-hidden="true">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="div3" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#0e0e14;stop-opacity:1"/>
                <stop offset="50%" style="stop-color:#12101c;stop-opacity:1"/>
                <stop offset="100%" style="stop-color:#0e0e14;stop-opacity:1"/>
            </linearGradient>
        </defs>
        <path d="M0,40 C480,0 960,80 1440,40 L1440,80 L0,80 Z" fill="url(#div3)"/>
    </svg>
</div>
<!-- Google Reviews Widget -->
<section class="mt-8 cjj-panel p-8 rounded-2xl transition reveal" id="google-reviews">
<div class="text-center mb-8">
<h2 class="text-3xl font-bold text-slate-100 border-b-4 border-yellow-400 pb-2 inline-block">社群怎麼說</h2>
<p class="mt-4 text-lg text-slate-500" id="cjj-aggregate">
<span>正在載入評論...</span>
</p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="cjj-reviews-grid"></div>
</section>
<?php $mapLang = 'zh'; include __DIR__ . '/includes/homepage_location_map.php'; ?>
<div class="section-divider" aria-hidden="true">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="div4" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#0d0b14;stop-opacity:1"/>
                <stop offset="60%" style="stop-color:#110e1f;stop-opacity:1"/>
                <stop offset="100%" style="stop-color:#0d0b14;stop-opacity:1"/>
            </linearGradient>
        </defs>
        <polygon points="0,0 1440,50 1440,80 0,80" fill="url(#div4)"/>
    </svg>
</div>
<section class="mt-16 text-center cjj-panel p-10 rounded-2xl transition reveal" id="contact">
<h2 class="text-3xl font-bold text-slate-100">準備好加入樂趣了嗎？</h2>
<p class="mt-2 text-slate-400 max-w-2xl mx-auto">立即報名參加免費體驗課程，看看為什麼孩子和家長都喜歡 Catch 柔術。無需任何經驗！</p>
<p class="mt-4 text-sm text-slate-500 leading-relaxed">
<span lang="zh-Hant">成人與兒童巴西柔術及柔道 — 高雄</span>
</p>
<button class="mt-6 bg-violet-600 text-white font-bold py-4 px-8 rounded-xl shadow-lg shadow-violet-900/40 transition hover:bg-violet-500 hover:scale-105" id="open-contact-modal-bottom">預約免費體驗課</button>
</section>
</div>
<div class="section-divider" aria-hidden="true">
    <svg viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <linearGradient id="div5" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#050508;stop-opacity:1"/>
                <stop offset="50%" style="stop-color:#080508;stop-opacity:1"/>
                <stop offset="100%" style="stop-color:#050508;stop-opacity:1"/>
            </linearGradient>
        </defs>
        <path d="M0,0 C720,60 720,60 1440,0 L1440,60 L0,60 Z" fill="url(#div5)"/>
    </svg>
</div>
<footer class="bg-[#050508] border-t border-white/[0.06] text-slate-300 py-12">
<div class="container mx-auto px-4 text-center">
<h3 class="text-2xl font-bold mb-4 text-slate-100">追蹤我們</h3>
<div class="max-w-xl mx-auto">
<p class="text-slate-500 mb-2">Catch柔術</p>
<p class="text-slate-500 mb-6">801高雄市前金區中華三路79號3樓</p>
</div>
<div class="flex justify-center space-x-6">
<a aria-label="Facebook" class="text-slate-500 hover:text-violet-400 transition" href="https://www.facebook.com/catchjiujitsu" rel="noopener noreferrer" target="_blank">
<img alt="Facebook" class="w-8 h-8" src="/facebook.png" width="32" height="32"/>
</a>
<a aria-label="Instagram" class="text-slate-500 hover:text-violet-400 transition" href="https://www.instagram.com/catchjiujitsu" rel="noopener noreferrer" target="_blank">
<img alt="Instagram" class="w-8 h-8" src="/instagram.png" width="32" height="32"/>
</a>
<a aria-label="Line" class="text-slate-500 hover:text-violet-400 transition" href="https://line.me/R/ti/p/@catchjiujitsu" rel="noopener noreferrer" target="_blank">
<img alt="Line" class="w-8 h-8" src="/line.png" width="32" height="32"/>
</a>
</div>
<div class="mt-8 pt-8 border-t border-white/10 text-sm text-slate-600">
<p>© <span id="current-year"></span> Catch Jiu Jitsu. All Rights Reserved.</p>
</div>
</div>
</footer>
<!-- ==================================================== -->
<!-- ===== NEW INTERACTIVE SCHEDULE MODAL START ======= -->
<!-- ==================================================== -->
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="schedule-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-7xl max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<h3 class="text-2xl font-bold text-slate-100" id="schedule-modal-title"></h3>
<button class="text-slate-500 hover:text-slate-100 text-3xl" id="close-schedule-modal">×</button>
</header>
<!-- Age Selector for Schedule -->
<div class="p-4 border-b border-white/10 flex items-center justify-center space-x-2">
<div class="inline-flex rounded-lg overflow-hidden border border-white/10 shadow-sm" id="schedule-age-selector" role="group">
<button class="schedule-age-btn px-4 py-2 text-sm font-medium text-slate-400 bg-zinc-950 hover:bg-white/[0.06] hover:text-violet-300 focus:z-10 focus:ring-2 focus:ring-violet-500 transition-colors" data-age="adult" type="button">
<span>成人</span>
</button>
<button class="schedule-age-btn px-4 py-2 text-sm font-medium text-white bg-violet-600 hover:bg-violet-700 focus:z-10 focus:ring-2 focus:ring-violet-500 transition-colors" data-age="child" type="button">
<span>兒童</span>
</button>
</div>
</div>
<div class="p-2 sm:p-4 overflow-auto timetable-container" id="schedule-grid-container">
<!-- Schedule will be rendered here by JS -->
<div class="text-center p-8 text-slate-500">Loading schedule...</div>
</div>
</div>
</div>
<!-- ================================================== -->
<!-- ===== NEW INTERACTIVE SCHEDULE MODAL END ========= -->
<!-- ================================================== -->
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="contact-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<h3 class="text-2xl font-bold text-slate-100">預約免費體驗課</h3>
<button class="text-slate-500 hover:text-slate-100 text-3xl" id="close-contact-modal">×</button>
</header>
<div class="p-6 overflow-auto" id="form-container">
<div id="trial-contact-choice">
<p class="text-center text-sm text-slate-400 mb-5">選擇聯絡方式 — 大多數人透過 LINE 聯絡我們，回覆最快。</p>
<div class="rounded-xl border border-[#06C755]/40 bg-[#06C755]/10 p-5 mb-4">
<span class="inline-block text-[10px] font-bold uppercase tracking-wider text-[#06C755] bg-[#06C755]/20 px-2 py-0.5 rounded-full mb-3">推薦</span>
<h4 class="text-lg font-bold text-slate-100 mb-1">透過 LINE 聯絡我們</h4>
<p class="text-sm text-slate-400 mb-4">點擊下方按鈕開啟對話。請告訴我們您的姓名、年齡，以及希望來訪的時間。</p>
<a class="flex items-center justify-center gap-2 w-full text-white font-semibold rounded-lg text-sm px-5 py-3 text-center transition hover:brightness-110" href="https://line.me/R/oaMessage/@catchjiujitsu/?%E4%BD%A0%E5%A5%BD%EF%BC%8C%E6%88%91%E6%83%B3%E9%A0%90%E7%B4%84%E5%85%8D%E8%B2%BB%E9%AB%94%E9%A9%97%E8%AA%B2" rel="noopener noreferrer" style="background-color:#06C755" target="_blank">
<svg aria-hidden="true" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/></svg>
開啟 LINE 對話
</a>
<p class="text-xs text-slate-500 text-center mt-3">@catchjiujitsu</p>
</div>
<div class="relative flex items-center py-2">
<div class="flex-grow border-t border-white/10"></div>
<span class="flex-shrink mx-3 text-xs text-slate-500 uppercase tracking-wider">或</span>
<div class="flex-grow border-t border-white/10"></div>
</div>
<button class="w-full mt-2 text-slate-300 hover:text-slate-100 border border-white/10 hover:border-white/20 bg-zinc-950 font-medium rounded-lg text-sm px-5 py-3 text-center transition" id="trial-show-email" type="button">改以電子郵件提交</button>
</div>
<div class="hidden" id="trial-contact-email">
<button class="flex items-center gap-1 text-sm text-slate-400 hover:text-slate-200 mb-4 transition" id="trial-back-to-choice" type="button">
<span aria-hidden="true">←</span> 返回
</button>
<form action="/free_trial_handler.php" class="space-y-4" id="contact-form" method="POST">
<input id="user-language" name="language" type="hidden" value="zh"/>
<input name="contact_method" type="hidden" value="email"/>
<!-- Honeypot field to catch bots -->
<div class="absolute left-[-9999px] top-[-9999px] opacity-0 pointer-events-none">
<input autocomplete="off" name="website" tabindex="-1" type="text"/>
</div>
<!-- CSRF protection -->
<input id="csrf-token" name="csrf_token" type="hidden"/>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="name">姓名</label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="name" maxlength="80" minlength="2" name="name" autocomplete="name" required="" title="請輸入姓名" type="text"/>
<div class="text-xs text-slate-500 mt-1">您的姓名</div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="age">年齡</label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="age" max="100" min="3" name="age" autocomplete="off" inputmode="numeric" required="" title="Please enter a valid age between 3 and 100" type="number"/>
<div class="text-xs text-slate-500 mt-1">年齡必須在3到100之間</div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="phone">電話號碼</label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="phone" name="phone" autocomplete="tel" title="請輸入電話" type="tel"/>
<div class="text-xs text-slate-500 mt-1">電話或電子郵件擇一即可</div>
</div>
<div>
<label class="block mb-2 text-sm font-medium text-slate-100" for="email">電子郵件</label>
<input class="bg-zinc-950 border border-white/10 text-slate-100 text-sm rounded-lg focus:ring-violet-500 focus:border-violet-500 block w-full p-2.5" id="email" name="email" autocomplete="email" title="請輸入電子郵件" type="email"/>
<div class="text-xs text-slate-500 mt-1">電話或電子郵件擇一即可</div>
</div>
<!-- reCAPTCHA -->
<div class="flex justify-center">
<div class="g-recaptcha" data-callback="onRecaptchaSuccess" data-expired-callback="onRecaptchaExpired" data-sitekey="<?php echo recaptcha_site_key_attr(); ?>"></div>
</div>
<div class="text-red-500 text-sm text-center hidden" id="recaptcha-error">請完成reCAPTCHA驗證</div>
<button class="w-full text-white bg-violet-600 hover:bg-violet-500 focus:ring-4 focus:outline-none focus:ring-violet-900 font-medium rounded-lg text-sm px-5 py-2.5 text-center" disabled="" id="submit-btn" type="submit">提交請求</button>
</form>
<div class="hidden mt-4 text-center" id="form-status">
<p class="text-lg font-semibold text-slate-100" id="form-status-message"></p>
</div>
</div>
</div>
</div>
</div>
<div class="modal fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-80 p-4 hidden" id="gallery-modal">
<button class="absolute top-4 right-4 text-white text-5xl font-bold z-10" id="close-gallery-modal">×</button>
<button class="absolute left-4 text-white text-5xl font-bold z-10" id="prev-image">‹</button>
<button class="absolute right-4 text-white text-5xl font-bold z-10" id="next-image">›</button>
<div class="relative w-full h-full flex items-center justify-center">
<img alt="Gallery image" class="max-w-[90vw] max-h-[90vh] object-contain" id="lightbox-image" src=""/>
</div>
</div>
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="dan-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<div>
<h3 class="text-2xl font-bold text-slate-100">Dan Reid</h3>
<p class="text-sm text-slate-500">總教練</p>
</div>
<button class="text-slate-500 hover:text-slate-100 text-3xl" id="close-dan-modal">×</button>
</header>
<div class="p-6 overflow-auto text-slate-300">
<p class="mb-6">Dan 教練練習柔術已有 17 年，並在職業生涯中積極參賽。最近，他在台灣 Marianas Pro 黑帶組奪冠。除了漫長而成功的柔術生涯外，Dan 也是一位不敗的綜合格鬥選手，戰績為 5 勝 0 負。儘管他在比賽中成就斐然，作為教練才真正發光發熱，以培養國內頂尖格鬥運動員而聞名。Catch 柔術已協助國內許多優秀的兒童與成人學員，在全國及國際賽事中大放異彩。</p>
<div class="grid grid-cols-3 gap-4">
<img alt="Dan in action" class="rounded-lg object-cover w-full h-full" src="/dan-comp.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/dan-comp.jpg';"/>
<img alt="Dan coaching" class="rounded-lg object-cover w-full h-full" src="/dan-2.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/dan-2.jpg';"/>
<img alt="Dan with students" class="rounded-lg object-cover w-full h-full" src="/dan-3.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/dan-3.jpg';"/>
</div>
</div>
</div>
</div>
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="steven-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<div>
<h3 class="text-2xl font-bold text-slate-100">Steven Lee</h3>
<p class="text-sm text-slate-500">柔道黑帶 / 巴西柔術藍帶</p>
</div>
<button class="text-slate-500 hover:text-slate-100 text-3xl" id="close-steven-modal">×</button>
</header>
<div class="p-6 overflow-auto text-slate-300">
<p class="mb-6">義翔練習柔道已經十餘年。從國中開始接觸後，他便踏上了選手的這條路。在這條路上，他拿過全國賽的冠軍，也當過幾次國手。然而，對他而言最重要的還是柔道教會了他許多的禮儀，也帶給了他面對人生應有的正確心態。柔道講求「精力善用，自他共榮」，義翔希望可以把這句話的精神傳遞給來上他的課的小朋友們，不只健身也健心，讓身心一起成長。</p>
<div class="grid grid-cols-3 gap-4">
<img alt="Steven in action" class="rounded-lg object-cover w-full h-full" src="/steven-comp.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/steven-comp.jpg';"/>
<img alt="Steven coaching" class="rounded-lg object-cover w-full h-full" src="/steven-warm.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/steven-warm.jpg';"/>
<img alt="Steven with students" class="rounded-lg object-cover w-full h-full" src="/steven3.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/steven3.jpg';"/>
</div>
</div>
</div>
</div>
<div class="modal fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4 hidden" id="xiaoniu-modal">
<div class="bg-[#121216] text-slate-200 border border-white/[0.08] rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col">
<header class="flex items-center justify-between p-4 border-b border-white/10">
<div>
<h3 class="text-2xl font-bold text-slate-100">Xiaoniu</h3>
<p class="text-sm text-slate-500">摔跤教練</p>
</div>
<button class="text-slate-500 hover:text-slate-100 text-3xl" id="close-xiaoniu-modal">×</button>
</header>
<div class="p-6 overflow-auto text-slate-300">
<p class="mb-6">小牛教練是一位真正的綜合格鬥家，曾在多種不同風格的比賽中獲勝。小牛是兩屆全國搏擊柔術冠軍（並入選國家隊），也是全國柔術錦標賽的亞軍。他還是一名活躍的綜合格鬥選手，並曾參加過踢拳和散打比賽。他也是高雄市的摔跤冠軍，以其強力的摔法而聞名。</p>
<div class="grid grid-cols-3 gap-4">
<img alt="Xiaoniu in action" class="rounded-lg object-cover w-full h-full" src="/xiaoniu-comp.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/xiaoniu-comp.jpg';"/>
<img alt="Xiaoniu coaching" class="rounded-lg object-cover w-full h-full" src="/xiaoniu-comp2.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/xiaoniu-comp2.jpg';"/>
<img alt="Xiaoniu with students" class="rounded-lg object-cover w-full h-full" src="/xiaoniu-comp3.webp" width="800" height="600" loading="lazy" onerror="this.onerror=null;this.src='/xiaoniu-comp3.jpg';"/>
</div>
</div>
</div>
</div>
<script>
        document.addEventListener('DOMContentLoaded', function () {
            // A global object to hold the current language state
            const currentLang = { value: 'zh' };
            window.currentLang = currentLang; // exposed for the reviews widget

            (function initTicker() {
                const track = document.getElementById('ticker-track');
                if (!track) return;

                fetch('/api/ticker.php?lang=zh')
                    .then(r => r.json())
                    .then(items => {
                        if (!items || !items.length) return;

                        const buildSet = () => items.map(item =>
                            `<span class="ticker-item">
                                <span class="ticker-icon" aria-hidden="true">${item.icon}</span>
                                <span>${item.message}</span>
                            </span>
                            <span class="ticker-separator" aria-hidden="true">◆</span>`
                        ).join('');

                        track.innerHTML = buildSet() + buildSet();

                        const totalWidth = track.scrollWidth / 2;
                        const speed = Math.max(20, totalWidth / 25);
                        track.style.animationDuration = `${speed}s`;
                    })
                    .catch(() => {
                        const wrap = document.getElementById('ticker-wrap');
                        if (wrap) wrap.style.display = 'none';
                    });
            })();

            // --- DOM Element References ---
            const viewMoreBtns = document.querySelectorAll('.view-more-btn');
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            const navLinks = document.querySelectorAll('.nav-link');
            const contactForm = document.getElementById('contact-form');
            const trialContactChoice = document.getElementById('trial-contact-choice');
            const trialContactEmail = document.getElementById('trial-contact-email');
            const trialShowEmailBtn = document.getElementById('trial-show-email');
            const trialBackToChoiceBtn = document.getElementById('trial-back-to-choice');
            const formStatus = document.getElementById('form-status');
            const formStatusMessage = document.getElementById('form-status-message');

            function showTrialContactChoice() {
                if (trialContactChoice) trialContactChoice.classList.remove('hidden');
                if (trialContactEmail) trialContactEmail.classList.add('hidden');
            }

            function showTrialContactEmail() {
                if (trialContactChoice) trialContactChoice.classList.add('hidden');
                if (trialContactEmail) trialContactEmail.classList.remove('hidden');
            }

            if (trialShowEmailBtn) {
                trialShowEmailBtn.addEventListener('click', showTrialContactEmail);
            }
            if (trialBackToChoiceBtn) {
                trialBackToChoiceBtn.addEventListener('click', () => {
                    showTrialContactChoice();
                    if (formStatus) formStatus.classList.add('hidden');
                });
            }
            const galleryGrid = document.getElementById('gallery-grid');
            const galleryModal = document.getElementById('gallery-modal');
            const lightboxImage = document.getElementById('lightbox-image');
            const closeGalleryBtn = document.getElementById('close-gallery-modal');
            const prevBtn = document.getElementById('prev-image');
            const nextBtn = document.getElementById('next-image');
            const pricingDisplayContainer = document.getElementById('pricing-display-container');
            const scheduleGridContainer = document.getElementById('schedule-grid-container');
            const scheduleModalTitle = document.getElementById('schedule-modal-title');
            const classCountText = document.getElementById('class-count-text');
            
            // --- State Variables ---
            let allPlans = [];
            let allClasses = [];
            let currentPricingFilter = { age: 'adult', plan: '' };
            let currentScheduleFilter = { age: 'child' }; // Default to child
            let currentImageIndex = 0;
            const galleryImages = [
                { src: '/dan-comp.webp', fallback: '/dan-comp.jpg', alt: 'Head Coach Dan Reid competing in BJJ — Catch Jiu Jitsu Kaohsiung 高雄巴西柔術' },
                { src: '/Untitled-2.webp', fallback: '/Untitled-2.jpg', alt: 'Kids BJJ class training at Catch Jiu Jitsu Kaohsiung 高雄兒童巴西柔術課程' },
                { src: '/4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.webp', fallback: '/4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg', alt: 'Youth grappling training session — Catch Jiu Jitsu Kaohsiung 高雄青少年柔術' },
                { src: '/4c91677d-27ee-4e09-a2de-9176a97a56ff.webp', fallback: '/4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg', alt: 'Junior BJJ students sparring at Catch Jiu Jitsu 高雄前金區兒童柔術' },
                { src: '/e3e4346e-9a39-41e6-a9f4-63f4eff4edde.webp', fallback: '/e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg', alt: 'Kids martial arts class Kaohsiung — Brazilian Jiu Jitsu for children 高雄兒童武術' },
                { src: '/Untitled-1.webp', fallback: '/Untitled-1.jpg', alt: 'Catch Jiu Jitsu Kaohsiung gym — BJJ classes for all ages 高雄巴西柔術道場' },
            ];

            /** Homepage hero — crossfade carousel + subtle Ken Burns (same photos as gallery, “day at Catch”) */
            (function initHeroCarousel() {
                const track = document.getElementById('hero-carousel-track');
                if (!track) return;

                galleryImages.forEach(function (item, i) {
                    const slide = document.createElement('div');
                    slide.className = 'hero-slide' + (i === 0 ? ' is-active' : '');
                    const img = document.createElement('img');
                    img.src = item.src;
                    img.alt = item.alt;
                    img.width = 1280;
                    img.height = 720;
                    img.loading = i === 0 ? 'eager' : 'lazy';
                    img.decoding = 'async';
                    if (item.fallback) {
                        img.onerror = function () { this.onerror = null; this.src = item.fallback; };
                    }
                    if (i === 0) {
                        img.fetchPriority = 'high';
                    }
                    slide.appendChild(img);
                    track.appendChild(slide);
                });

                const slides = track.querySelectorAll('.hero-slide');
                if (slides.length < 2) return;

                let idx = 0;
                const motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
                let reducedMotion = motionQuery ? motionQuery.matches : false;

                function advanceHero() {
                    slides[idx].classList.remove('is-active');
                    const prevImg = slides[idx].querySelector('img');
                    if (prevImg) prevImg.style.animation = 'none';

                    idx = (idx + 1) % slides.length;
                    slides[idx].classList.add('is-active');
                    const activeImg = slides[idx].querySelector('img');
                    if (activeImg) {
                        void activeImg.offsetWidth;
                        activeImg.style.animation = '';
                    }
                }

                if (!reducedMotion) {
                    window.setTimeout(function () {
                        window.setInterval(advanceHero, 6000);
                    }, 3000);
                }
                if (motionQuery && motionQuery.addEventListener) {
                    motionQuery.addEventListener('change', function () {
                        reducedMotion = motionQuery.matches;
                    });
                } else if (motionQuery && motionQuery.addListener) {
                    motionQuery.addListener(function (e) {
                        reducedMotion = e.matches;
                    });
                }
            })();
            
            // Spam protection variables (moved to global scope)
            window.recaptchaCompleted = false;
            window.lastSubmissionTime = 0;
            window.SUBMISSION_COOLDOWN = 30000; // 30 seconds between submissions
            window.submissionAttempts = 0;
            window.MAX_ATTEMPTS = 5; // Maximum attempts per session

            window.setLanguage = function setLanguage() {
                currentLang.value = 'zh';
                const faqMoreLink = document.getElementById('faq-more-link');
                if (faqMoreLink) faqMoreLink.href = 'faq-zh.php';

                viewMoreBtns.forEach(btn => {
                    const description = btn.parentElement.nextElementSibling;
                    btn.textContent = description.classList.contains('hidden') ? '查看更多' : '收起';
                });

                renderPricingUI();
                renderScheduleUI();
                renderClassCount();
                if (typeof renderReviewCards === 'function') renderReviewCards('zh');
            };
            
            // --- Dynamic Content Rendering ---

            function escapeHtml(text) {
                if (text === undefined || text === null) return '';
                return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            /** Homepage pricing row label from duration_days (admin tiers: 30 / 90 / 180 / 365). */
            function membershipDurationLabel(days, lang) {
                const d = Number(days);
                const zh = lang === 'zh';
                if (d === 30) return zh ? '1 個月' : '1 Month';
                if (d === 90) return zh ? '3 個月' : '3 Month';
                if (d === 180) return zh ? '6 個月' : '6 Month';
                if (d === 365) return zh ? '1 年' : '1 Year';
                if (d > 0 && d % 30 === 0 && d < 365) {
                    const m = d / 30;
                    if (m === 1) return zh ? '1 個月' : '1 Month';
                    if (m === 3) return zh ? '3 個月' : '3 Month';
                    if (m === 6) return zh ? '6 個月' : '6 Month';
                }
                if (d > 0) return zh ? `${d} 天` : `${d} days`;
                return zh ? '—' : '—';
            }

            function renderPricingUI() {
                if (!allPlans.length) return;

                console.log('renderPricingUI called with filter:', currentPricingFilter);
                console.log('All plans:', allPlans);

                const pricingPlanSelector = document.getElementById('pricing-plan-selector');

                const targetAge = (currentPricingFilter.age || 'child').toLowerCase();
                
                // 1. Filter plans by category (age)
                let availablePlans = allPlans.filter(plan => {
                    const category = (plan.category || '').trim().toLowerCase();
                    return category === targetAge;
                });

                console.log(`Filtered plans for ${targetAge}:`, availablePlans);

                if (!availablePlans.length) {
                    pricingPlanSelector.innerHTML = '';
                    pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-slate-500">${currentLang.value === 'en' ? 'No plans available for this selection.' : '此選項沒有可用的方案。'}</div>`;
                    return;
                }

                // 2. Get a unique list of plan names (groups) for the buttons
                let uniquePlanGroups = [...new Set(availablePlans.map(p => p.plan_name))];
                const hideIf = (keepNeedle, dropNeedle) => {
                    const hasKeep = uniquePlanGroups.some(n => n.toLowerCase().includes(keepNeedle));
                    const hasDrop = uniquePlanGroups.some(n => n.toLowerCase().includes(dropNeedle));
                    if (hasKeep && hasDrop) {
                        uniquePlanGroups = uniquePlanGroups.filter(n => !n.toLowerCase().includes(dropNeedle));
                    }
                };
                hideIf('unlimited', 'full-week');
                hideIf('3 classes', '3 days');

                if (!uniquePlanGroups.includes(currentPricingFilter.plan)) {
                    const unlimited = uniquePlanGroups.find(n => /unlimited/i.test(n));
                    currentPricingFilter.plan = unlimited || uniquePlanGroups[0] || '';
                }

                // 4. Render the plan type selector buttons
                pricingPlanSelector.innerHTML = uniquePlanGroups.map(planGroup => {
                    const isActive = planGroup === currentPricingFilter.plan;
                    const planForName = availablePlans.find(p => p.plan_name === planGroup);
                    const name = currentLang.value === 'zh' ? (planForName?.plan_name_zh || planGroup) : planGroup;
                    const activeClasses = 'text-white bg-violet-600 hover:bg-violet-700 border-violet-500';
                    const inactiveClasses = 'text-slate-400 bg-zinc-950 hover:bg-white/[0.06] border-white/10';
                    return `<button type="button" data-plan="${planGroup}" class="pricing-plan-btn flex-grow px-4 py-2 text-sm font-medium border rounded-lg focus:z-10 focus:ring-2 focus:ring-violet-500 transition-colors ${isActive ? activeClasses : inactiveClasses}">${name}</button>`;
                }).join('');

                // 5. Filter for the specific options of the selected plan type
                let selectedPlanOptions = availablePlans.filter(p => p.plan_name === currentPricingFilter.plan);
                // One row per duration tier — duplicate legacy DB rows collapse to earliest id per duration_days.
                selectedPlanOptions.sort((a, b) =>
                    Number(a.duration_days || 0) - Number(b.duration_days || 0) || Number(a.id || 0) - Number(b.id || 0));
                const byDuration = new Map();
                for (const row of selectedPlanOptions) {
                    const dKey = Number(row.duration_days);
                    if (!byDuration.has(dKey)) byDuration.set(dKey, row);
                }
                selectedPlanOptions = Array.from(byDuration.values()).sort((a, b) =>
                    Number(a.duration_days || 0) - Number(b.duration_days || 0));

                if (selectedPlanOptions.length > 0) {
                    const title = currentLang.value === 'zh' ? (selectedPlanOptions[0].plan_name_zh || selectedPlanOptions[0].plan_name) : selectedPlanOptions[0].plan_name;

                    const hasDurationTiers = selectedPlanOptions.some(o => Number(o.class_pass) !== 1);
                    const blurbSource = selectedPlanOptions.find(o => Number(o.class_pass) !== 1) || selectedPlanOptions[0];
                    const blurbRaw = currentLang.value === 'zh'
                        ? (blurbSource.description_zh || blurbSource.description || '')
                        : (blurbSource.description || '');
                    const blurb = String(blurbRaw).trim();
                    const blurbHtml = (hasDurationTiers && blurb)
                        ? `<p class="mt-2 text-slate-400 text-sm leading-relaxed">${escapeHtml(blurb)}</p>`
                        : '';

                    const listItems = selectedPlanOptions.map(option => {
                        const description = currentLang.value === 'zh' ? (option.description_zh || option.description) : option.description;
                        const isClassPass = Number(option.class_pass) === 1;
                        const rowLabel = isClassPass
                            ? description
                            : membershipDurationLabel(option.duration_days, currentLang.value);
                        const isSpecial = description.includes('!') || description.includes('！');
                        const specialClasses = isSpecial ? 'bg-emerald-500/15 border border-emerald-500/30 p-2 rounded-md' : '';
                        const priceValue = Number(option.price);
                        const formattedPrice = Number.isFinite(priceValue) ? priceValue.toLocaleString() : option.price;
                        return `<li class="flex justify-between items-center ${specialClasses}">
                                    <span class="flex-grow pr-4">${escapeHtml(rowLabel)}</span>
                                    <span class="font-bold text-lg text-violet-300">${formattedPrice}</span>
                                </li>`;
                    }).join('');

                    pricingDisplayContainer.innerHTML = `
                        <div class="cjj-pricing-glass rounded-xl p-6 border-l-4 border-l-violet-500">
                            <h3 class="text-2xl font-bold text-slate-100">${escapeHtml(title)}</h3>
                            ${blurbHtml}
                            <ul class="mt-4 space-y-3 text-slate-300">${listItems}</ul>
                        </div>`;
                } else {
                    pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-slate-500">${currentLang.value === 'en' ? 'No plans available for this selection.' : '此選項沒有可用的方案。'}</div>`;
                }

                document.querySelectorAll('.pricing-plan-btn').forEach(btn => {
                    btn.addEventListener('click', handlePricingPlanChange);
                });
            }

            function renderScheduleUI() {
                if (!allClasses.length) return;

                console.log('renderScheduleUI called with filter:', currentScheduleFilter);
                console.log('All classes:', allClasses);
                
                // Debug: Show age distribution of classes
                const ageDistribution = allClasses.reduce((acc, c) => {
                    acc[c.age || 'undefined'] = (acc[c.age || 'undefined'] || 0) + 1;
                    return acc;
                }, {});
                console.log('Age distribution of classes:', ageDistribution);

                // 1. Update Modal Title based on language and selected age
                const titleText = currentScheduleFilter.age === 'child' 
                    ? (currentLang.value === 'en' ? "Children's Class Timetable" : "兒童課程時間表")
                    : (currentLang.value === 'en' ? "Adults Class Timetable" : "成人課程時間表");
                scheduleModalTitle.textContent = titleText;

                // 2. Filter classes by age field first, then by specific class types if needed
                let filteredClasses = [];
                if (currentScheduleFilter.age === 'child') {
                    // Normalize age and prefer explicit age field; fallback to name keywords
                    filteredClasses = allClasses.filter(c => {
                        const ageValue = (c.age || '').toString().trim().toLowerCase();
                        if (ageValue === 'child' || ageValue === 'children' || ageValue === 'kids') return true;
                        if (ageValue === 'adult' || ageValue === 'adults') return false;
                        if (!ageValue) {
                            const name = c.name.toLowerCase();
                            return name.includes('kids') || name.includes('children') || name.includes('youth') || name.includes('junior');
                        }
                        return false;
                    });
                    console.log('Filtered classes for children:', filteredClasses);
                    console.log('Children classes by explicit age:', filteredClasses.filter(c => (c.age || '').toString().trim().toLowerCase().startsWith('child')));
                    console.log('Children classes by name fallback:', filteredClasses.filter(c => !(c.age || '').toString().trim()));
                } else if (currentScheduleFilter.age === 'adult') {
                    // Normalize age and prefer explicit age field; fallback to name keywords (includes judo)
                    filteredClasses = allClasses.filter(c => {
                        const ageValue = (c.age || '').toString().trim().toLowerCase();
                        if (ageValue === 'adult' || ageValue === 'adults') return true;
                        if (ageValue === 'child' || ageValue === 'children' || ageValue === 'kids') return false;
                        if (!ageValue) {
                            const name = c.name.toLowerCase();
                            return name.includes('adult') ||
                                   name.includes('judo') ||
                                   name.includes('bjj') ||
                                   name.includes('no-gi') || name.includes('no gi') ||
                                   name.includes('girls fitness') ||
                                   name.includes('10 class pass');
                        }
                        return false;
                    });
                    console.log('Filtered classes for adults:', filteredClasses);
                    console.log('Adult classes by explicit age:', filteredClasses.filter(c => (c.age || '').toString().trim().toLowerCase().startsWith('adult')));
                    console.log('Adult classes by name fallback:', filteredClasses.filter(c => !(c.age || '').toString().trim()));
                }

                // 3. Group classes by day
                const daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                const classesByDay = daysOfWeek.reduce((acc, day) => {
                    acc[day] = filteredClasses.filter(c => c.day_of_week === day).sort((a,b) => a.start_time.localeCompare(b.start_time));
                    return acc;
                }, {});

                const typeStyles = {
                    bjj:    { card: 'bg-[#4A90E2]/15 border-[#4A90E2]/35', badge: 'GI', badgeColor: '#4A90E2' },
                    no_gi:  { card: 'bg-[#9B51E0]/15 border-[#9B51E0]/35', badge: 'NO-GI', badgeColor: '#9B51E0' },
                    judo:   { card: 'bg-[#F2C94C]/15 border-[#F2C94C]/35', badge: 'JUDO', badgeColor: '#F2C94C' },
                    junior: { card: 'bg-[#6FCF97]/15 border-[#6FCF97]/35', badge: 'JR', badgeColor: '#6FCF97' },
                    youth:  { card: 'bg-[#56CCF2]/15 border-[#56CCF2]/35', badge: 'YTH', badgeColor: '#56CCF2' },
                    mixed:  { card: 'bg-[#F2994A]/15 border-[#F2994A]/35', badge: 'MIX', badgeColor: '#F2994A' },
                };
                const getTypeStyle = (c) => {
                    const t = (c.class_type || '').toLowerCase();
                    if (typeStyles[t]) return typeStyles[t];
                    const nameLower = (c.name || '').toLowerCase();
                    if (nameLower.includes('no-gi') || nameLower.includes('no gi')) return typeStyles.no_gi;
                    if (nameLower.includes('judo')) return typeStyles.judo;
                    if (nameLower.includes('junior') || nameLower.includes('teen')) return typeStyles.junior;
                    if (nameLower.includes('youth') || nameLower.includes('kids') || nameLower.includes('children')) return typeStyles.youth;
                    return typeStyles.bjj;
                };

                const dayTranslations = { en: daysOfWeek, zh: ['星期一', '星期二', '星期三', '星期四', '星期五', '星期六', '星期日'] };

                scheduleGridContainer.innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-7 gap-1">
                        ${daysOfWeek.map((day, index) => `
                            <div class="border-b md:border-b-0 md:border-r border-white/10 p-2">
                                <div class="font-bold text-center text-slate-100 p-2 border-b-2 border-white/15">${dayTranslations[currentLang.value][index]}</div>
                                <div class="space-y-2 mt-2">
                                    ${classesByDay[day].length > 0 ? classesByDay[day].map(c => {
                                        const st = getTypeStyle(c);
                                        const label = currentLang.value === 'zh' ? c.name_zh : c.name;
                                        return `
                                        <div class="${st.card} border p-2 rounded-lg text-sm text-slate-200">
                                            <span class="inline-block text-[10px] font-bold uppercase px-1 rounded mb-1" style="color:${st.badgeColor}">${st.badge}</span>
                                            <p class="font-bold">${label}</p>
                                            <p>${c.start_time} - ${c.end_time}</p>
                                        </div>`;
                                    }).join('') : `<div class="text-xs text-center text-slate-500 p-4">${currentLang.value === 'en' ? 'No classes' : '沒有課程'}</div>`}
                                </div>
                            </div>
                        `).join('')}
                    </div>
                `;
            }

            function renderClassCount() {
                if (!allClasses.length) return;
                
                console.log('renderClassCount called - clearing existing elements');
                console.log('All classes for counting:', allClasses);
                
                // Filter classes by age field first, then by specific class types if needed
                const childrenClasses = allClasses.filter(c => {
                    const ageValue = (c.age || '').toString().trim().toLowerCase();
                    if (ageValue === 'child' || ageValue === 'children' || ageValue === 'kids') return true;
                    if (ageValue === 'adult' || ageValue === 'adults') return false;
                    if (!ageValue) {
                        const name = c.name.toLowerCase();
                        return name.includes('kids') || name.includes('children') || name.includes('youth') || name.includes('junior');
                    }
                    return false;
                }).length;
                
                const adultClasses = allClasses.filter(c => {
                    const ageValue = (c.age || '').toString().trim().toLowerCase();
                    if (ageValue === 'adult' || ageValue === 'adults') return true;
                    if (ageValue === 'child' || ageValue === 'children' || ageValue === 'kids') return false;
                    if (!ageValue) {
                        const name = c.name.toLowerCase();
                        return name.includes('adult') ||
                               name.includes('judo') ||
                               name.includes('bjj') ||
                               name.includes('no-gi') || name.includes('no gi') ||
                               name.includes('girls fitness') ||
                               name.includes('10 class pass');
                    }
                    return false;
                }).length;
                
                console.log('Children classes count:', childrenClasses);
                console.log('Adult classes count:', adultClasses);
                
                const totalClasses = childrenClasses + adultClasses;

                // More robust clearing - look for any subtext elements near the classCountText
                const parentContainer = classCountText.parentNode;
                const existingSubTexts = parentContainer.querySelectorAll('p.text-base.font-semibold.mt-2');
                console.log(`Found ${existingSubTexts.length} existing subtext elements to remove`);
                existingSubTexts.forEach(subText => {
                    console.log('Removing subtext element:', subText.textContent);
                    subText.remove();
                });

                // Also check if there are any other elements that might be duplicates
                const allParagraphs = parentContainer.querySelectorAll('p');
                const duplicateSubTexts = Array.from(allParagraphs).filter(p => 
                    p !== classCountText && 
                    (p.textContent.includes('for Adults') || p.textContent.includes('成人') || p.textContent.includes('兒童'))
                );
                console.log(`Found ${duplicateSubTexts.length} duplicate subtext elements to remove`);
                duplicateSubTexts.forEach(subText => {
                    console.log('Removing duplicate subtext element:', subText.textContent);
                    subText.remove();
                });

                if (currentLang.value === 'en') {
                    classCountText.innerHTML = `${totalClasses} Classes Every Week!`;
                    const subText = document.createElement('p');
                    subText.className = 'text-base font-semibold mt-2 text-white/80';
                    subText.textContent = `${adultClasses} for Adults, ${childrenClasses} for Children`;
                    classCountText.after(subText);
                    console.log('Added English subtext:', subText.textContent);
                } else {
                    classCountText.innerHTML = `每週 ${totalClasses} 堂課！`;
                    const subText = document.createElement('p');
                    subText.className = 'text-base font-semibold mt-2 text-white/80';
                    subText.textContent = `成人 ${adultClasses} 堂，兒童 ${childrenClasses} 堂`;
                    classCountText.after(subText);
                    console.log('Added Chinese subtext:', subText.textContent);
                }
            }


            // --- Event Handlers ---
            
            // reCAPTCHA callback functions
            function onRecaptchaSuccess() {
                console.log('reCAPTCHA completed successfully');
                recaptchaCompleted = true;
                document.getElementById('recaptcha-error').classList.add('hidden');
                updateSubmitButtonState();
            }
            
            function onRecaptchaExpired() {
                console.log('reCAPTCHA expired');
                recaptchaCompleted = false;
                document.getElementById('recaptcha-error').classList.remove('hidden');
                updateSubmitButtonState();
            }
            
            // updateSubmitButtonState function moved to global scope below
            
            // generateCSRFToken function moved to global scope below
            
            // checkRecaptchaReady function moved to global scope below
            
            // Debug function to check reCAPTCHA state
            function debugRecaptchaState() {
                console.log('=== reCAPTCHA Debug Info ===');
                console.log('recaptchaCompleted:', window.recaptchaCompleted);
                console.log('submissionAttempts:', window.submissionAttempts);
                console.log('MAX_ATTEMPTS:', window.MAX_ATTEMPTS);
                console.log('grecaptcha available:', typeof grecaptcha !== 'undefined');
                if (typeof grecaptcha !== 'undefined') {
                    try {
                        const response = grecaptcha.getResponse();
                        console.log('reCAPTCHA response length:', response ? response.length : 0);
                        console.log('reCAPTCHA response exists:', !!response);
                    } catch (e) {
                        console.log('Error getting reCAPTCHA response:', e);
                    }
                }
                console.log('Submit button disabled:', document.getElementById('submit-btn')?.disabled);
                console.log('Submit button classes:', document.getElementById('submit-btn')?.className);
                console.log('========================');
            }
            
            // Manual reCAPTCHA reset function
            function manualResetRecaptcha() {
                if (typeof grecaptcha !== 'undefined') {
                    grecaptcha.reset();
                    window.recaptchaCompleted = false;
                    updateSubmitButtonState();
                    console.log('Manual reCAPTCHA reset completed');
                } else {
                    console.log('reCAPTCHA not available for manual reset');
                }
            }
            
            function checkRateLimit() {
                const now = Date.now();
                if (now - window.lastSubmissionTime < window.SUBMISSION_COOLDOWN) {
                    const remainingTime = Math.ceil((window.SUBMISSION_COOLDOWN - (now - window.lastSubmissionTime)) / 1000);
                    throw new Error(`Please wait ${remainingTime} seconds before submitting another request.`);
                }
                return true;
            }
            
            function validateFormData(formData) {
                // Check honeypot field
                if (formData.get('website')) {
                    throw new Error('Invalid form submission detected.');
                }
                
                const name = formData.get('name').trim();
                if (name.length < 2 || name.length > 80) {
                    throw new Error('請輸入姓名（至少2個字）。');
                }
                
                // Validate age
                const age = parseInt(formData.get('age'));
                if (isNaN(age) || age < 3 || age > 100) {
                    throw new Error('Please enter a valid age between 3 and 100.');
                }
                
                const phone = formData.get('phone').trim();
                const email = formData.get('email').trim();
                if (!phone && !email) {
                    throw new Error('請留下電話或電子郵件（擇一即可）。');
                }
                if (phone && !/^[\+]?[0-9\s\-\(\)]{8,20}$/.test(phone)) {
                    throw new Error('請輸入有效的電話號碼。');
                }
                if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    throw new Error('請輸入有效的電子郵件地址。');
                }
                
                return true;
            }
            
            function setupRealTimeValidation() {
                const inputs = contactForm.querySelectorAll('input[required], input[pattern]');
                
                inputs.forEach(input => {
                    input.addEventListener('blur', () => validateField(input));
                    input.addEventListener('input', () => clearFieldValidation(input));
                });
            }
            
            function validateField(field) {
                const value = field.value.trim();
                let isValid = true;
                let errorMessage = '';
                
                // Remove existing validation classes
                field.classList.remove('form-input-error', 'form-input-success');
                
                // Validate based on field type
                switch(field.name) {
                    case 'name':
                        if (value.length < 2 || value.length > 80) {
                            isValid = false;
                            errorMessage = '請輸入姓名。';
                        }
                        break;
                        
                    case 'age':
                        const age = parseInt(value);
                        if (isNaN(age) || age < 3 || age > 100) {
                            isValid = false;
                            errorMessage = 'Age must be between 3 and 100.';
                        }
                        break;
                        
                    case 'phone':
                        if (value && !/^[\+]?[0-9\s\-\(\)]{8,20}$/.test(value)) {
                            isValid = false;
                            errorMessage = '請輸入有效的電話號碼。';
                        }
                        break;
                    case 'email':
                        if (value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                            isValid = false;
                            errorMessage = '請輸入有效的電子郵件地址。';
                        }
                        break;
                }
                
                // Apply validation styling
                if (isValid && value) {
                    field.classList.add('form-input-success');
                } else if (!isValid) {
                    field.classList.add('form-input-error');
                    // Show error message below the field
                    showFieldError(field, errorMessage);
                }
            }
            
            function clearFieldValidation(field) {
                field.classList.remove('form-input-error', 'form-input-success');
                hideFieldError(field);
            }
            
            function showFieldError(field, message) {
                // Remove existing error message
                hideFieldError(field);
                
                // Create error message element
                const errorDiv = document.createElement('div');
                errorDiv.className = 'text-red-500 text-xs mt-1 field-error';
                errorDiv.textContent = message;
                
                // Insert after the field
                field.parentNode.appendChild(errorDiv);
            }
            
            function hideFieldError(field) {
                const existingError = field.parentNode.querySelector('.field-error');
                if (existingError) {
                    existingError.remove();
                }
            }

            function handlePricingAgeChange(e) {
                const button = e.currentTarget;
                const newAge = button.dataset.age;
                console.log('Pricing age changed from', currentPricingFilter.age, 'to', newAge);
                currentPricingFilter.age = newAge;
                
                document.querySelectorAll('.pricing-age-btn').forEach(btn => {
                    btn.classList.remove('bg-violet-600', 'text-white');
                    btn.classList.add('bg-zinc-950', 'text-slate-400');
                });
                button.classList.add('bg-violet-600', 'text-white');
                button.classList.remove('bg-zinc-950', 'text-slate-400');
                
                renderPricingUI();
            }

            function handlePricingPlanChange(e) {
                const newPlan = e.currentTarget.dataset.plan;
                console.log('Pricing plan changed from', currentPricingFilter.plan, 'to', newPlan);
                currentPricingFilter.plan = newPlan;
                renderPricingUI();
            }

            function handleScheduleAgeChange(e) {
                const button = e.currentTarget;
                const newAge = button.dataset.age;
                console.log('Schedule age changed from', currentScheduleFilter.age, 'to', newAge);
                currentScheduleFilter.age = newAge;

                document.querySelectorAll('.schedule-age-btn').forEach(btn => {
                    btn.classList.remove('bg-violet-600', 'text-white');
                    btn.classList.add('bg-zinc-950', 'text-slate-400');
                });
                button.classList.add('bg-violet-600', 'text-white');
                button.classList.remove('bg-zinc-950', 'text-slate-400');

                renderScheduleUI();
            }

            // --- Data Fetching and Initialization ---
            async function initializeDynamicContent() {
                // Show loading indicators
                pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-slate-500">正在載入方案…</div>`;
                scheduleGridContainer.innerHTML = `<div class="text-center p-8 text-slate-500">正在載入課表…</div>`;

                try {
                    const plansUrl = '/index.php?api=get_plans';
                    const classesUrl = '/index.php?api=get_classes';
                    const [plansResponse, classesResponse] = await Promise.all([
                        fetch(plansUrl, { cache: 'no-store' }),
                        fetch(classesUrl, { cache: 'no-store' })
                    ]);

                    if (!plansResponse.ok) throw new Error(`Failed to fetch plans: ${plansResponse.statusText}`);
                    allPlans = await plansResponse.json();
                    console.log('Loaded plans:', allPlans);

                    if (!classesResponse.ok) throw new Error(`Failed to fetch classes: ${classesResponse.statusText}`);
                    allClasses = await classesResponse.json();
                    console.log('Loaded classes:', allClasses);
                    
                    // Initial Render after successful fetch
                    setLanguage();

                } catch (error) {
                    console.error("Failed to fetch dynamic data:", error);
                    pricingDisplayContainer.innerHTML = `<p class="text-center p-8 text-red-500">錯誤：無法從資料庫載入方案。</p>`;
                    scheduleGridContainer.innerHTML = `<p class="text-center p-8 text-red-500">錯誤：無法從資料庫載入課表。</p>`;
                }
            }

            // --- General Event Listeners Setup ---
            
            // Mobile menu
            mobileMenuButton.addEventListener('click', () => {
                const open = mobileMenu.classList.toggle('is-open');
                mobileMenuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            navLinks.forEach(link => link.addEventListener('click', () => {
                mobileMenu.classList.remove('is-open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
            }));
            window.addEventListener('pageshow', (e) => {
                if (e.persisted) {
                    mobileMenu.classList.remove('is-open');
                    mobileMenuButton.setAttribute('aria-expanded', 'false');
                }
            });

            // Modals
            function openContactTrialModal() {
                loadRecaptchaOnce();
                const modal = document.getElementById('contact-modal');
                if (!modal) return;
                mobileMenu.classList.remove('is-open');
                mobileMenuButton.setAttribute('aria-expanded', 'false');
                modal.classList.remove('hidden');
                setLanguage();
                showTrialContactChoice();
                if (contactForm) contactForm.reset();

                const languageField = document.getElementById('user-language');
                if (languageField) {
                    languageField.value = 'zh';
                }

                window.recaptchaCompleted = false;
                window.submissionAttempts = 0;
                const csrfEl = document.getElementById('csrf-token');
                if (csrfEl && typeof window.generateCSRFToken === 'function') {
                    csrfEl.value = window.generateCSRFToken();
                }

                const recaptchaError = document.getElementById('recaptcha-error');
                if (recaptchaError) recaptchaError.classList.add('hidden');
                if (formStatus) formStatus.classList.add('hidden');

                setupRealTimeValidation();

                setTimeout(() => {
                    if (typeof grecaptcha !== 'undefined') {
                        grecaptcha.reset();
                    }
                    updateSubmitButtonState();
                }, 500);
            }

            function setupModal(openBtnIds, closeBtnId, modalId) {
                const openBtns = openBtnIds.map(id => document.getElementById(id)).filter(Boolean);
                const closeBtn = document.getElementById(closeBtnId);
                const modal = document.getElementById(modalId);

                if (openBtns.length === 0 || !closeBtn || !modal) {
                    return;
                }

                const openModal = () => {
                    if (modalId === 'contact-modal') {
                        openContactTrialModal();
                        return;
                    }
                    mobileMenu.classList.remove('is-open');
                    mobileMenuButton.setAttribute('aria-expanded', 'false');
                    modal.classList.remove('hidden');
                    setLanguage();
                };
                
                const closeModal = () => {
                    modal.classList.add('hidden');
                };

                openBtns.forEach(btn => {
                    btn.addEventListener('click', openModal);
                });

                closeBtn.addEventListener('click', closeModal);
                modal.addEventListener('click', (e) => { 
                    if (e.target === modal) closeModal(); 
                });
            }
            setupModal(['open-schedule-modal', 'open-schedule-modal-nav', 'open-schedule-modal-mobile'], 'close-schedule-modal', 'schedule-modal');
            setupModal(['open-contact-modal-top', 'open-contact-modal-bottom'], 'close-contact-modal', 'contact-modal');
            document.querySelectorAll('.js-open-trial-modal').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    openContactTrialModal();
                });
            });
            setupModal(['open-dan-modal', 'open-dan-modal-photo'], 'close-dan-modal', 'dan-modal');
            setupModal(['open-steven-modal', 'open-steven-modal-photo'], 'close-steven-modal', 'steven-modal');
            setupModal(['open-xiaoniu-modal', 'open-xiaoniu-modal-photo'], 'close-xiaoniu-modal', 'xiaoniu-modal');

            // Accordions
            viewMoreBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const description = btn.parentElement.nextElementSibling;
                    description.classList.toggle('hidden');
                    setLanguage(); // Refresh text
                });
            });

            // Contact Form
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                try {
                    // Check if reCAPTCHA is completed (with fallback check)
                    if (!window.recaptchaCompleted) {
                        // Fallback: check if reCAPTCHA response exists
                        if (typeof grecaptcha !== 'undefined') {
                            const recaptchaResponse = grecaptcha.getResponse();
                            if (recaptchaResponse) {
                                console.log('reCAPTCHA response found, enabling submission');
                                window.recaptchaCompleted = true;
                            } else {
                                showFormStatus('Please complete the reCAPTCHA verification.', 'error');
                                return;
                            }
                        } else {
                            showFormStatus('Please complete the reCAPTCHA verification.', 'error');
                            return;
                        }
                    }
                    
                    // Check rate limiting
                    checkRateLimit();
                    
                    // Check submission attempts
                    if (window.submissionAttempts >= window.MAX_ATTEMPTS) {
                        showFormStatus('Too many submission attempts. Please try again later.', 'error');
                        return;
                    }
                    
                    // Get form data
                    const formData = new FormData(contactForm);
                    
                    // Validate form data
                    validateFormData(formData);
                    
                    // Add CSRF token
                    formData.set('csrf_token', document.getElementById('csrf-token').value);
                    
                    // Show loading state
                    const submitBtn = contactForm.querySelector('button[type="submit"]');
                    const originalText = submitBtn.textContent;
                    submitBtn.textContent = 'Sending...';
                    submitBtn.disabled = true;
                    
                    // Submit to our local handler
                    fetch('/free_trial_handler.php', {
                        method: 'POST',
                        body: formData,
                        cache: 'no-store'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Show success message
                            showFormStatus('Thank you! Your free trial request has been submitted successfully. We will contact you soon.', 'success');
                            contactForm.reset();
                            
                            // Reset reCAPTCHA
                            grecaptcha.reset();
                            window.recaptchaCompleted = false;
                            updateSubmitButtonState();
                            
                            // Update submission tracking
                            window.lastSubmissionTime = Date.now();
                            window.submissionAttempts++;
                            
                            // Hide success message after longer time for better UX
                            setTimeout(() => {
                                document.getElementById('form-status').classList.add('hidden');
                            }, 8000);
                        } else {
                            // Show error message from server
                            showFormStatus(data.message || 'An error occurred. Please try again.', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showFormStatus(`Sorry, there was an error: ${error.message}`, 'error');
                        
                        // Increment submission attempts on error
                        window.submissionAttempts++;
                        
                        // Reset reCAPTCHA on error
                        grecaptcha.reset();
                        window.recaptchaCompleted = false;
                        updateSubmitButtonState();
                    })
                    .finally(() => {
                        // Reset button state
                        submitBtn.textContent = originalText;
                        updateSubmitButtonState();
                    });
                    
                } catch (error) {
                    console.error('Validation error:', error);
                    showFormStatus(error.message, 'error');
                }
            });
            
            function showFormStatus(message, type) {
                const statusContainer = document.getElementById('form-status');
                const statusMessage = document.getElementById('form-status-message');
                
                statusMessage.textContent = message;
                statusMessage.className = `text-lg font-semibold ${type === 'success' ? 'text-green-600' : 'text-red-600'}`;
                statusContainer.classList.remove('hidden');
                
                // Auto-hide after 5 seconds
                setTimeout(() => {
                    statusContainer.classList.add('hidden');
                }, 5000);
            }

            // Gallery
            galleryImages.forEach((item, index) => {
                const imgContainer = document.createElement('div');
                imgContainer.className = 'cursor-pointer overflow-hidden rounded-lg border border-white/10 shadow-lg shadow-black/40';
                const img = document.createElement('img');
                img.src = item.src;
                img.alt = item.alt;
                img.className = 'w-full h-full object-cover gallery-img';
                img.loading = 'lazy';
                img.decoding = 'async';
                img.dataset.index = index;
                img.onerror = function() { this.onerror=null; this.src='https://placehold.co/400x400/e0e0e0/333333?text=Image+not+found'; };
                imgContainer.appendChild(img);
                galleryGrid.appendChild(imgContainer);
            });
            
            function showImage(index) {
                currentImageIndex = index;
                lightboxImage.src = galleryImages[currentImageIndex].src;
                lightboxImage.alt = galleryImages[currentImageIndex].alt;
                galleryModal.classList.remove('hidden');
            }
            
            galleryGrid.addEventListener('click', (e) => { 
                if (e.target.tagName === 'IMG') {
                    showImage(parseInt(e.target.dataset.index));
                }
            });

            closeGalleryBtn.addEventListener('click', () => galleryModal.classList.add('hidden'));

            prevBtn.addEventListener('click', () => {
                currentImageIndex = (currentImageIndex > 0) ? currentImageIndex - 1 : galleryImages.length - 1;
                lightboxImage.src = galleryImages[currentImageIndex].src;
                lightboxImage.alt = galleryImages[currentImageIndex].alt;
            });

            nextBtn.addEventListener('click', () => {
                currentImageIndex = (currentImageIndex < galleryImages.length - 1) ? currentImageIndex + 1 : 0;
                lightboxImage.src = galleryImages[currentImageIndex].src;
                lightboxImage.alt = galleryImages[currentImageIndex].alt;
            });
            
            // Close gallery modal on overlay click
            galleryModal.addEventListener('click', (e) => {
                if (e.target === galleryModal) {
                    galleryModal.classList.add('hidden');
                }
            });

            // Pricing and Schedule filter buttons
            document.querySelectorAll('.pricing-age-btn').forEach(btn => btn.addEventListener('click', handlePricingAgeChange));
            document.querySelectorAll('.schedule-age-btn').forEach(btn => btn.addEventListener('click', handleScheduleAgeChange));

            // --- Final Initialization ---
            document.getElementById('current-year').textContent = new Date().getFullYear();
            // Initialize CSRF token
            document.getElementById('csrf-token').value = window.generateCSRFToken();
            
            // Initialize submit button state
            updateSubmitButtonState();
            
            // Check reCAPTCHA readiness (only after script is loaded on demand)
            if (window.recaptchaLoaded) {
                window.checkRecaptchaReady();
            }
            
            initializeDynamicContent();
            initRevealAnimations();
        });

        // Global functions for reCAPTCHA and form management
        let recaptchaLoaded = false;
        function loadRecaptchaOnce() {
            if (recaptchaLoaded) return;
            recaptchaLoaded = true;
            window.recaptchaLoaded = true;
            const s = document.createElement('script');
            s.src = 'https://www.google.com/recaptcha/api.js';
            s.async = true;
            s.onload = function () {
                if (typeof window.checkRecaptchaReady === 'function') {
                    window.checkRecaptchaReady();
                }
            };
            document.head.appendChild(s);
        }
        window.loadRecaptchaOnce = loadRecaptchaOnce;

        window.generateCSRFToken = function() {
            return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        };

        window.checkRecaptchaReady = function() {
            window.recaptchaReadyAttempts = (window.recaptchaReadyAttempts || 0) + 1;
            if (typeof grecaptcha !== 'undefined' && grecaptcha.ready) {
                grecaptcha.ready(function() {
                    var modal = document.getElementById('contact-modal');
                    if (modal && !modal.classList.contains('hidden')) {
                        updateSubmitButtonState();
                    }
                });
                return;
            }
            /* Stop polling if Google's script never loads (ad blocker / region) — avoids endless setTimeout chains */
            if (window.recaptchaReadyAttempts < 25) {
                setTimeout(window.checkRecaptchaReady, 1000);
            }
        };

        window.updateSubmitButtonState = function() {
            const submitBtn = document.getElementById('submit-btn');
            if (!submitBtn) return;
            if (window.recaptchaCompleted && window.submissionAttempts < window.MAX_ATTEMPTS) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed', 'submit-btn-disabled');
                submitBtn.classList.add('hover:bg-violet-500');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed', 'submit-btn-disabled');
                submitBtn.classList.remove('hover:bg-violet-500');
            }
        };

        // Move these functions to global scope so reCAPTCHA can find them
        window.onRecaptchaSuccess = function() {
            console.log('reCAPTCHA completed successfully');
            window.recaptchaCompleted = true;
            const errorElement = document.getElementById('recaptcha-error');
            if (errorElement) {
                errorElement.classList.add('hidden');
            }
            updateSubmitButtonState();
        };

        window.onRecaptchaExpired = function() {
            console.log('reCAPTCHA expired');
            window.recaptchaCompleted = false;
            const errorElement = document.getElementById('recaptcha-error');
            if (errorElement) {
                errorElement.classList.remove('hidden');
            }
            updateSubmitButtonState();
        };

        /* Scroll-triggered entrance animations (pure CSS + IntersectionObserver) */
        function initRevealAnimations() {
            document.querySelectorAll('.cjj-panel:not(.reveal)').forEach(function (el) {
                el.classList.add('reveal');
            });

            var reveals = document.querySelectorAll('.reveal:not(.is-visible)');

            if (typeof IntersectionObserver === 'undefined') {
                reveals.forEach(function (el) {
                    el.classList.add('is-visible');
                });
                return;
            }

            if (!window.__cjjRevealObserver) {
                window.__cjjRevealObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            window.__cjjRevealObserver.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12 });
            }

            reveals.forEach(function (el) {
                if (!el.dataset.revealObserved) {
                    el.dataset.revealObserved = '1';
                    window.__cjjRevealObserver.observe(el);
                }
            });
        }

        window.initRevealAnimations = initRevealAnimations;


    </script>
<!-- Structured data is output in <head> via seo_helper.php (SportsActivityLocation, SportsOrganization, FAQPage) -->
<!-- Google Reviews Widget -->
<script>
        // Cached reviews data — populated once on load, re-used on language switch
        window.cjjReviewsData = null;

        const CJK_REGEX = /[\u3000-\u9fff\uf900-\ufaff\ufe30-\ufe4f]/;

        function isChineseReview(text) {
            return CJK_REGEX.test(text);
        }

        function renderReviewCards(lang) {
            if (!window.cjjReviewsData) return;

            const { rating, user_ratings_total, reviews } = window.cjjReviewsData;
            const aggregateEl = document.getElementById('cjj-aggregate');
            const grid = document.getElementById('cjj-reviews-grid');

            // Update aggregate line with language-aware text
            if (lang === 'zh') {
                aggregateEl.innerHTML = `
                    <strong class="text-slate-100">${rating.toFixed(1)}</strong>
                    <span class="text-amber-400 mx-1">★★★★★</span>
                    滿分 5 分，共 <strong class="text-slate-100">${user_ratings_total}</strong> 則 Google 評論
                `;
            } else {
                aggregateEl.innerHTML = `
                    <strong class="text-slate-100">${rating.toFixed(1)}</strong>
                    <span class="text-amber-400 mx-1">★★★★★</span>
                    out of 5 based on <strong class="text-slate-100">${user_ratings_total}</strong> Google Reviews
                `;
            }

            // Filter: 4+ stars AND matching language
            const filtered = reviews.filter(r =>
                r.rating >= 4 && (lang === 'zh' ? isChineseReview(r.text) : !isChineseReview(r.text))
            );

            // Fall back to all 4+ star reviews if none match the selected language
            const topReviews = filtered.length > 0
                ? filtered
                : reviews.filter(r => r.rating >= 4);

            grid.innerHTML = '';
            topReviews.forEach(function (review, index) {
                const filled  = '★'.repeat(review.rating);
                const empty   = '☆'.repeat(5 - review.rating);
                const initial = encodeURIComponent(review.author_name.charAt(0).toUpperCase());
                const delayClass = ' reveal-delay-' + ((index % 4) + 1);
                grid.insertAdjacentHTML('beforeend', `
                    <div class="cjj-review-card reveal${delayClass} bg-[#16161c] border border-white/[0.08] rounded-xl p-5 shadow-lg shadow-black/30">
                        <div class="flex items-center mb-4">
                            <img class="w-12 h-12 rounded-full mr-4 object-cover flex-shrink-0 ring-2 ring-white/10"
                                 src="${review.profile_photo_url}"
                                 alt="${review.author_name}"
                                 loading="lazy"
                                 onerror="this.src='https://placehold.co/48x48/1f2937/9ca3af?text=${initial}'">
                            <div>
                                <h4 class="font-semibold text-slate-100 text-sm">${review.author_name}</h4>
                                <span class="text-amber-400 text-base tracking-wider">${filled}${empty}</span>
                            </div>
                        </div>
                        <p class="cjj-review-text text-slate-400 text-sm leading-relaxed">${review.text}</p>
                        <span class="mt-4 block text-xs text-slate-500">${review.relative_time_description}</span>
                    </div>
                `);
            });

            if (typeof window.initRevealAnimations === 'function') {
                window.initRevealAnimations();
            }
        }

        function initGoogleMapsHomepage() {
            renderGoogleReviews();
            if (typeof window.initLocationMap === 'function') {
                window.initLocationMap();
            }
        }

        function renderGoogleReviews() {
            const placeId = "ChIJlzDMkA4FbjQRh9bo-rH4_1A";
            const aggregateEl = document.getElementById('cjj-aggregate');

            // Guard: if the Places library didn't load (e.g. API key domain restriction on localhost)
            if (!window.google || !google.maps || !google.maps.places) {
                aggregateEl.innerHTML = `
                    <span class="text-slate-500">
                        ${window.currentLang && window.currentLang.value === 'zh'
                            ? '目前無法載入評論。'
                            : 'Could not load reviews at this time.'}
                    </span>`;
                return;
            }

            const dummyDiv = document.createElement('div');
            const service = new google.maps.places.PlacesService(dummyDiv);

            service.getDetails({
                placeId: placeId,
                fields: ['name', 'rating', 'reviews', 'user_ratings_total']
            }, (place, status) => {
                if (status === google.maps.places.PlacesServiceStatus.OK && place.reviews) {
                    // Cache the data globally for language switches
                    window.cjjReviewsData = {
                        rating: place.rating,
                        user_ratings_total: place.user_ratings_total,
                        reviews: place.reviews
                    };
                    // Render with the currently active language
                    renderReviewCards(window.currentLang ? window.currentLang.value : 'en');
                } else {
                    aggregateEl.innerHTML = `
                        <span class="text-slate-500">
                            ${window.currentLang && window.currentLang.value === 'zh'
                                ? '目前無法載入評論。'
                                : 'Could not load reviews at this time.'}
                        </span>`;
                }
            });
        }

    </script>
<script>
        // If the Maps API fails to load (e.g. domain restriction), show a graceful fallback
        window.gm_authFailure = function() {
            const aggregateEl = document.getElementById('cjj-aggregate');
            if (aggregateEl) {
                aggregateEl.innerHTML = `<span class="text-slate-500">Could not load reviews at this time.</span>`;
            }
        };
    </script>
<?php require __DIR__ . '/includes/home_maps_loader.php'; ?>
<nav class="cjj-sticky-bar" aria-label="快速連結">
<a href="https://line.me/R/ti/p/@catchjiujitsu">LINE</a>
<a href="#weekly-schedule">課表</a>
<a href="#location">地圖</a>
</nav>
</body>
</html>
