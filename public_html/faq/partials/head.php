<?php
/**
 * FAQ standalone pages — shared <head> (expects $pageTitle, $pageDescription, $htmlLang, $canonicalUrl, $ogLocale).
 */
if (!isset($pageTitle, $pageDescription, $htmlLang, $canonicalUrl, $ogLocale)) {
    http_response_code(500);
    exit('FAQ page misconfigured.');
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/../../google_analytics.php'; ?>
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="en" href="https://catchjj.com/faq-en.php">
    <link rel="alternate" hreflang="zh-TW" href="https://catchjj.com/faq-zh.php">
    <link rel="alternate" hreflang="x-default" href="https://catchjj.com/faq-en.php">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="<?php echo htmlspecialchars($ogLocale, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:site_name" content="Catch Jiu Jitsu">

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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap"></noscript>
    <link rel="icon" href="favicon.png" type="image/png">
    <style>
        body { background: #08080a; color: #cbd5e1; }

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

        .cjj-hero-subtitle {
            font-weight: 300 !important;
            font-size: clamp(0.65rem, 1.4vw, 0.85rem) !important;
            letter-spacing: 0.22em !important;
            text-transform: uppercase !important;
            color: rgba(148, 163, 184, 0.85) !important;
            margin-top: 1.1rem !important;
            text-shadow: none !important;
        }

        .hero-carousel-shell {
            position: relative;
            overflow: hidden;
            border-radius: 1.5rem;
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        @media (min-width: 768px) {
            .hero-carousel-shell { min-height: 380px; }
        }
        @media (min-width: 1024px) {
            .hero-carousel-shell { min-height: 460px; }
        }
        .container {
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
            padding: 1rem;
        }
        @media (min-width: 768px) {
            .container { padding: 2rem; }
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
            .hero-slide { transition-duration: 0.01ms !important; }
            .hero-slide.is-active img { animation: none !important; }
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

        details.faq-item summary::-webkit-details-marker { display: none; }
        details.faq-item summary { list-style: none; }

        details.faq-item .faq-chevron {
            transition: transform 0.3s ease;
        }

        details.faq-item[open] .faq-chevron {
            transform: rotate(45deg);
        }

        .faq-highlight {
            background: rgba(234, 179, 8, 0.08);
            border: 1px solid rgba(234, 179, 8, 0.22);
            border-left: 4px solid #eab308;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-top: 0.75rem;
            color: #cbd5e1;
        }
    </style>
    <?php require_once __DIR__ . '/../../includes/marketing_heading_styles.php'; ?>
</head>
