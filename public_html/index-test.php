<?php
// ── Inline API endpoints (avoids .htaccess rewrite issues) ──────────────────
if (isset($_GET['api'])) {
    require_once __DIR__ . '/db_config.php';
    header('Content-Type: application/json; charset=utf-8');
    if ($_GET['api'] === 'get_plans') {
        $result = $link->query("SELECT id, plan_name, category, price, duration_days, description, description_zh, plan_name_zh, class_pass FROM membership_plans ORDER BY price ASC");
        $plans  = [];
        if ($result) { while ($row = $result->fetch_assoc()) $plans[] = $row; }
        $link->close();
        echo json_encode($plans);
        exit;
    }
    if ($_GET['api'] === 'get_classes') {
        $result  = $link->query("SELECT name, name_zh, day_of_week, start_time, end_time, is_active, age FROM classes WHERE is_active = 1");
        $classes = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['start_time'] = date('H:i', strtotime($row['start_time']));
                $row['end_time']   = date('H:i', strtotime($row['end_time']));
                $classes[] = $row;
            }
        }
        $link->close();
        echo json_encode($classes);
        exit;
    }
    http_response_code(404);
    echo json_encode(['error' => 'Unknown endpoint']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-Hant-TW" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kids BJJ Kaohsiung | Brazilian Jiu Jitsu & Martial Arts | Catch Jiu Jitsu 高雄兒童巴西柔術</title>
    <meta name="description" content="Kaohsiung's top kids BJJ gym. Expert Brazilian Jiu Jitsu classes for children & adults in Qianjin District. 高雄最專業的兒童巴西柔術道場，前金區。Kids martial arts Kaohsiung — Youth (5–8), Junior (9–15), Adult 16+. Book a free trial today!">
    <meta name="keywords" content="kids BJJ Kaohsiung, Kaohsiung BJJ, jiu jitsu Kaohsiung, Brazilian Jiu Jitsu Kaohsiung, kids martial arts Kaohsiung, kids judo Kaohsiung, Kaohsiung judo, BJJ Kaohsiung, Kaohsiung Jiu Jitsu, 高雄巴西柔術, 高雄兒童巴西柔術, 高雄柔術, 高雄兒童武術, 兒童巴西柔術, 兒童柔術高雄, 高雄武術道場, 巴西柔術高雄, 高雄兒童柔道, 高雄柔道, 兒童柔道高雄, 高雄柔道道場, Catch Jiu Jitsu, Catch 巴西柔術">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="https://catchjj.com/">
    <link rel="alternate" hreflang="en" href="https://catchjj.com/">
    <link rel="alternate" hreflang="zh-TW" href="https://catchjj.com/">
    <link rel="alternate" hreflang="x-default" href="https://catchjj.com/">
    <meta name="geo.region" content="TW-KHH">
    <meta name="geo.placename" content="Kaohsiung, Taiwan">
    <meta name="geo.position" content="22.6313;120.2978">
    <meta name="ICBM" content="22.6313, 120.2978">

    <?php
    require_once "seo_helper.php";
    outputSEOTags(
        "Kids BJJ Kaohsiung | Catch Jiu Jitsu 高雄兒童巴西柔術",
        "Kaohsiung's top kids BJJ gym. Brazilian Jiu Jitsu & martial arts for children and adults in Qianjin District. 高雄最專業的兒童巴西柔術道場。Book a free trial today!",
        SITE_URL . '/logo.png',
        SITE_URL . '/'
    );
    outputStructuredData(getSportsActivityLocationSchema());
    outputStructuredData(getOrganizationSchema());
    outputStructuredData(getFAQSchema());
    ?>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'serif': ['"Playfair Display"', 'Georgia', 'serif'],
                        'sans': ['Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        'gold': { DEFAULT: '#c9a84c', light: '#e8d28a', dark: '#a07830' },
                    },
                    keyframes: {
                        'fade-in-up': {
                            '0%': { opacity: '0', transform: 'translateY(28px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' },
                        }
                    },
                    animation: {
                        'fade-in-up': 'fade-in-up 0.7s ease both',
                    }
                }
            }
        }
    </script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <link rel="icon" href="/favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ── Root Variables ─────────────────────────────────── */
        :root {
            --bg-primary:   #0a0a0a;
            --bg-secondary: #111111;
            --bg-card:      #141414;
            --bg-elevated:  #1a1a1a;
            --gold:         #c9a84c;
            --gold-light:   #e8d28a;
            --gold-dark:    #a07830;
            --emerald:      #10b981;
            --emerald-dim:  #065f46;
            --border:       rgba(255,255,255,0.07);
            --border-hover: rgba(201,168,76,0.35);
            --text-primary: #f0ece3;
            --text-muted:   #808080;
            --text-dim:     #505050;
            --glass-bg:     rgba(14,14,14,0.72);
            --glass-border: rgba(255,255,255,0.09);
            --glow-gold:    0 0 28px rgba(201,168,76,0.18), 0 4px 24px rgba(0,0,0,0.5);
            --glow-card:    0 0 0 1px rgba(201,168,76,0.2), 0 8px 32px rgba(0,0,0,0.6);
        }

        /* ── Base ───────────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; }

        html { background: var(--bg-primary); }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background-color: var(--bg-primary);
            color: var(--text-primary);
            padding-top: 80px;
            letter-spacing: 0.01em;
            -webkit-font-smoothing: antialiased;
        }

        /* ── Typography ─────────────────────────────────────── */
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }

        h1, h2, h3, .heading-serif {
            font-family: 'Playfair Display', Georgia, serif;
            letter-spacing: -0.01em;
        }

        /* ── Glass Nav ──────────────────────────────────────── */
        #navbar {
            background: var(--glass-bg);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--glass-border);
            transition: background 0.4s ease;
        }

        /* ── Hero ───────────────────────────────────────────── */
        .hero-section {
            position: relative;
            overflow: hidden;
            background: var(--bg-primary);
        }
        /* Radial vignette */
        .hero-section::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 50% 0%, rgba(201,168,76,0.07) 0%, transparent 70%),
                radial-gradient(ellipse 50% 40% at 80% 80%, rgba(6,95,70,0.06) 0%, transparent 60%);
            pointer-events: none;
            z-index: 0;
        }
        /* Grain / noise overlay */
        .hero-section::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='300'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.75' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='300' height='300' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
            opacity: 0.04;
            pointer-events: none;
            z-index: 1;
        }
        .hero-content { position: relative; z-index: 2; }

        /* ── Gold Gradient Text ──────────────────────────────── */
        .text-gold-gradient {
            background: linear-gradient(135deg, var(--gold-light) 0%, var(--gold) 50%, var(--gold-dark) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
        }

        /* ── Decorative Section Title ────────────────────────── */
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-primary);
            display: inline-block;
            position: relative;
            padding-bottom: 0.5rem;
        }
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 2.5rem;
            height: 2px;
            background: linear-gradient(90deg, var(--gold), transparent);
        }

        /* ── Dark Cards ──────────────────────────────────────── */
        .dark-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 1rem;
            transition: border-color 0.4s ease, box-shadow 0.4s ease, transform 0.4s ease;
        }
        .dark-card:hover {
            border-color: var(--border-hover);
            box-shadow: var(--glow-card);
            transform: translateY(-2px);
        }

        /* Glass card variant */
        .glass-card {
            background: rgba(20,20,20,0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 1rem;
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        .glass-card:hover {
            border-color: rgba(201,168,76,0.25);
            box-shadow: 0 0 32px rgba(201,168,76,0.1), 0 8px 40px rgba(0,0,0,0.6);
        }

        /* ── Accent Cards (age groups) ───────────────────────── */
        .accent-card-gold  { border-left: 3px solid var(--gold); }
        .accent-card-emerald { border-left: 3px solid var(--emerald-dim); }
        .accent-card-slate  { border-left: 3px solid #4a5568; }

        /* ── Buttons ─────────────────────────────────────────── */
        .btn-gold {
            display: inline-block;
            background: linear-gradient(135deg, var(--gold-dark) 0%, var(--gold) 60%, var(--gold-light) 100%);
            color: #0a0a0a;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-size: 0.8rem;
            padding: 0.85rem 2rem;
            border-radius: 0.375rem;
            border: none;
            cursor: pointer;
            transition: all 0.4s ease;
            box-shadow: 0 4px 20px rgba(201,168,76,0.3);
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(201,168,76,0.45);
            filter: brightness(1.08);
        }

        .btn-outline-gold {
            display: inline-block;
            background: transparent;
            color: var(--gold);
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            font-size: 0.78rem;
            padding: 0.75rem 1.75rem;
            border-radius: 0.375rem;
            border: 1px solid var(--gold);
            cursor: pointer;
            transition: all 0.4s ease;
        }
        .btn-outline-gold:hover {
            background: rgba(201,168,76,0.1);
            box-shadow: 0 0 20px rgba(201,168,76,0.2);
            transform: translateY(-1px);
        }

        .btn-ghost {
            display: inline-block;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.8rem;
            font-weight: 500;
            letter-spacing: 0.04em;
            padding: 0.4rem 0;
            border: none;
            cursor: pointer;
            transition: color 0.4s ease;
            border-bottom: 1px solid transparent;
        }
        .btn-ghost:hover {
            color: var(--gold);
            border-bottom-color: var(--gold);
        }

        /* ── Nav Links ───────────────────────────────────────── */
        .nav-link-dark {
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            padding: 0.4rem 0.6rem;
            border-radius: 0.25rem;
            transition: color 0.4s ease;
            background: transparent;
            border: none;
            cursor: pointer;
        }
        .nav-link-dark:hover { color: var(--gold); }

        /* ── Images — grayscale, full-color on hover ─────────── */
        .img-grayscale {
            filter: grayscale(80%) brightness(0.85);
            transition: filter 0.6s ease;
        }
        .img-grayscale:hover {
            filter: grayscale(0%) brightness(1);
        }

        /* Coach portrait rings */
        .coach-portrait {
            border: 2px solid rgba(201,168,76,0.35);
            box-shadow: 0 0 20px rgba(201,168,76,0.12);
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        .coach-portrait:hover {
            border-color: var(--gold);
            box-shadow: 0 0 30px rgba(201,168,76,0.3);
        }

        /* ── Scroll-reveal animation ─────────────────────────── */
        .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ── FAQ Accordion ───────────────────────────────────── */
        .faq-question { cursor: pointer; transition: color 0.3s ease; }
        .faq-question:hover { color: var(--gold) !important; }
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.35s ease-in-out;
        }
        .faq-answer.open { max-height: 500px; }
        .faq-icon { transition: transform 0.3s ease; }
        .faq-icon.rotate { transform: rotate(45deg); }

        /* ── View-more accordion ─────────────────────────────── */
        .art-description { transition: all 0.3s ease-in-out; }

        /* ── Gallery images ──────────────────────────────────── */
        .gallery-img {
            filter: grayscale(60%) brightness(0.8);
            transition: filter 0.5s ease, transform 0.5s ease;
        }
        .gallery-img:hover {
            filter: grayscale(0%) brightness(1);
            transform: scale(1.04);
        }

        /* ── Modal ───────────────────────────────────────────── */
        .modal { transition: opacity 0.25s ease; }

        /* ── Scrollbar ───────────────────────────────────────── */
        .timetable-container::-webkit-scrollbar { width: 6px; height: 6px; }
        .timetable-container::-webkit-scrollbar-track { background: #1a1a1a; border-radius: 10px; }
        .timetable-container::-webkit-scrollbar-thumb { background: #333; border-radius: 10px; }
        .timetable-container::-webkit-scrollbar-thumb:hover { background: var(--gold-dark); }

        /* ── Form inputs ─────────────────────────────────────── */
        .form-input-dark {
            background: var(--bg-elevated);
            border: 1px solid var(--border);
            color: var(--text-primary);
            border-radius: 0.5rem;
            padding: 0.6rem 0.875rem;
            width: 100%;
            font-size: 0.875rem;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            outline: none;
        }
        .form-input-dark:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(201,168,76,0.12);
        }
        .form-input-dark::placeholder { color: var(--text-dim); }
        .form-input-error  { border-color: #ef4444 !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.1) !important; }
        .form-input-success { border-color: #10b981 !important; box-shadow: 0 0 0 3px rgba(16,185,129,0.1) !important; }

        /* ── Reviews ─────────────────────────────────────────── */
        .cjj-review-card {
            transition: transform 0.4s ease, box-shadow 0.4s ease, border-color 0.4s ease;
        }
        .cjj-review-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--glow-card);
        }
        .cjj-review-text {
            display: -webkit-box;
            -webkit-line-clamp: 5;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* ── Class count card ────────────────────────────────── */
        .class-count-card {
            background: linear-gradient(135deg, #0f0f0f 0%, #1a1208 50%, #0f0f0f 100%);
            border: 1px solid rgba(201,168,76,0.25);
            box-shadow: 0 0 40px rgba(201,168,76,0.08);
        }

        /* ── Testimonial quote marks ─────────────────────────── */
        .testimonial-card::before {
            content: '\201C';
            font-family: 'Playfair Display', serif;
            font-size: 5rem;
            line-height: 1;
            color: var(--gold);
            opacity: 0.15;
            position: absolute;
            top: 0.5rem;
            left: 1rem;
        }

        /* ── Horizontal divider ──────────────────────────────── */
        .divider { border: none; border-top: 1px solid var(--border); }

        /* ── Mobile menu ─────────────────────────────────────── */
        #mobile-menu {
            background: rgba(10,10,10,0.97);
            backdrop-filter: blur(16px);
            border-top: 1px solid var(--border);
        }

        /* ── Pricing display ─────────────────────────────────── */
        .pricing-plan-display {
            background: linear-gradient(135deg, #131009 0%, #1a1509 100%);
            border: 1px solid rgba(201,168,76,0.2);
            border-left: 3px solid var(--gold);
            border-radius: 0.75rem;
        }

        /* ── Subtle badge ────────────────────────────────────── */
        .badge-gold {
            display: inline-block;
            padding: 0.2rem 0.65rem;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--gold);
            border: 1px solid rgba(201,168,76,0.4);
            border-radius: 99px;
        }

        /* ── Footer ──────────────────────────────────────────── */
        footer { background: #050505; border-top: 1px solid var(--border); }

        /* ── Checkmark list ──────────────────────────────────── */
        .check-gold { color: var(--gold); }
    </style>
</head>

<body>

<!-- noscript Chinese content -->
<noscript>
    <div lang="zh-Hant" style="position:absolute;left:-9999px;top:0;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
        <h1>Catch 柔術 — 高雄兒童巴西柔術道場</h1>
        <p>高雄市前金區最專業的巴西柔術兒童課程。我們提供高雄的巴西柔術兒童訓練，涵蓋幼兒柔術（5–8歲）、青少年柔術（9–15歲）及成人巴西柔術（16歲以上）。高雄兒童武術、高雄柔術、高雄巴西柔術首選道場。</p>
        <address>高雄市前金區中華三路79號3樓 | 電話：請見網站</address>
    </div>
</noscript>

<!-- ═══════════════════════════════════ NAV ════════════════════════════════════ -->
<nav id="navbar" class="fixed top-0 left-0 right-0 z-40">
    <div class="container mx-auto px-6">
        <div class="flex justify-between items-center h-20">
            <a href="#home" class="flex items-center space-x-3">
                <img src="logo.png" alt="Catch Jiu Jitsu Logo" class="h-10 w-10 img-grayscale" onerror="this.onerror=null;this.src='https://placehold.co/48x48/1a1a1a/c9a84c?text=CJJ';">
                <span class="font-serif font-semibold text-lg tracking-wide" style="color:var(--text-primary)">Catch <span style="color:var(--gold)">Jiu Jitsu</span></span>
            </a>

            <div class="hidden md:flex items-center space-x-1">
                <a href="#about"        class="nav-link-dark lang" data-lang-en="About"       data-lang-zh="關於">About</a>
                <a href="#coaches"      class="nav-link-dark lang" data-lang-en="Coaches"     data-lang-zh="教練">Coaches</a>
                <a href="#pricing"      class="nav-link-dark lang" data-lang-en="Pricing"     data-lang-zh="價格">Pricing</a>
                <a href="#testimonials" class="nav-link-dark lang" data-lang-en="Testimonials" data-lang-zh="家長推薦">Testimonials</a>
                <a href="#gallery"      class="nav-link-dark lang" data-lang-en="Gallery"     data-lang-zh="照片庫">Gallery</a>
                <a href="#faq"          class="nav-link-dark lang" data-lang-en="FAQ"         data-lang-zh="常見問題">FAQ</a>
                <a href="/blog.php"         class="nav-link-dark lang" data-lang-en="Blog"        data-lang-zh="部落格">Blog</a>
                <button id="open-schedule-modal-nav" class="nav-link-dark lang" data-lang-en="Schedule" data-lang-zh="課程表">Schedule</button>
                <a href="#contact"      class="nav-link-dark lang" data-lang-en="Contact"     data-lang-zh="聯絡我們">Contact</a>
                <a href="login.html"    class="nav-link-dark lang" data-lang-en="Log In"      data-lang-zh="登入">Log In</a>

                <div class="pl-4 flex items-center space-x-2 text-xs border-l ml-2" style="border-color:var(--border)">
                    <button id="lang-en-desktop" style="color:var(--gold);font-weight:700;background:none;border:none;cursor:pointer;letter-spacing:0.05em;">EN</button>
                    <span style="color:var(--border)">|</span>
                    <button id="lang-zh-desktop" style="color:var(--text-muted);font-weight:400;background:none;border:none;cursor:pointer;letter-spacing:0.05em;" class="hover:text-gold-DEFAULT transition-colors duration-300">中文</button>
                </div>
            </div>

            <div class="md:hidden flex items-center">
                <button id="mobile-menu-button" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16m-7 6h7" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" class="md:hidden hidden">
        <a href="#about"        class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="About"        data-lang-zh="關於">About</a>
        <a href="#coaches"      class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Coaches"      data-lang-zh="教練">Coaches</a>
        <a href="#pricing"      class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Pricing"      data-lang-zh="價格">Pricing</a>
        <a href="#testimonials" class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Testimonials" data-lang-zh="家長推薦">Testimonials</a>
        <a href="#gallery"      class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Gallery"      data-lang-zh="照片庫">Gallery</a>
        <a href="#faq"          class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="FAQ"          data-lang-zh="常見問題">FAQ</a>
        <a href="/blog.php"         class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Blog"         data-lang-zh="部落格">Blog</a>
        <button id="open-schedule-modal-mobile" class="w-full text-left py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Schedule" data-lang-zh="課程表">Schedule</button>
        <a href="#contact"      class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Contact"      data-lang-zh="聯絡我們">Contact</a>
        <a href="login.html"    class="block py-3 px-6 text-sm nav-link-dark lang nav-link" data-lang-en="Log In"       data-lang-zh="登入">Log In</a>
        <div class="py-4 px-6" style="border-top:1px solid var(--border)">
            <div id="lang-switcher-mobile" class="flex items-center space-x-4 text-sm">
                <button id="lang-en-mobile" style="font-weight:700;color:var(--gold);background:none;border:none;cursor:pointer;">English</button>
                <span style="color:var(--border)">|</span>
                <button id="lang-zh-mobile" style="font-weight:400;color:var(--text-muted);background:none;border:none;cursor:pointer;">中文</button>
            </div>
        </div>
    </div>
</nav>

<!-- ═══════════════════════════════════ HERO ═══════════════════════════════════ -->
<header id="home" class="hero-section py-32 md:py-44 px-6">
    <div class="hero-content container mx-auto text-center max-w-4xl">
        <span class="badge-gold">Kaohsiung · Taiwan</span>
        <h1 class="mt-6 font-serif text-5xl md:text-7xl font-bold leading-tight">
            <span class="text-gold-gradient lang" data-lang-en="Catch Jiu Jitsu" data-lang-zh="Catch 柔術">Catch Jiu Jitsu</span>
        </h1>
        <p class="mt-5 text-lg md:text-xl font-light tracking-widest uppercase" style="color:var(--text-muted);letter-spacing:0.2em;">
            <span class="lang" data-lang-en="Asia's Premier Jiu Jitsu Program for Children" data-lang-zh="亞洲頂級的兒童柔術課程">Asia's Premier Jiu Jitsu Program for Children</span>
        </p>
        <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
            <button id="open-contact-modal-top" class="btn-gold lang" data-lang-en="Book a Free Trial Class" data-lang-zh="預約免費試聽課">Book a Free Trial Class</button>
            <button id="open-schedule-modal-hero" class="btn-outline-gold lang" data-lang-en="View Schedule" data-lang-zh="查看課程表">View Schedule</button>
        </div>
    </div>
</header>

<!-- ═══════════════════════════════ MAIN GRID ══════════════════════════════════ -->
<div class="container mx-auto px-4 md:px-8 py-16">

    <main id="about" class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- ── LEFT / MAIN COLUMN ── -->
        <div class="lg:col-span-2 space-y-8">

            <!-- About -->
            <section class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="The Best Start in Martial Arts" data-lang-zh="武術的最佳起點">The Best Start in Martial Arts</h2>
                <p class="mt-6 leading-relaxed text-sm md:text-base lang" style="color:var(--text-muted)"
                   data-lang-en="At Catch Jiu Jitsu, our curriculum goes beyond simple, repetitive drills. We believe the best way for children to learn is by doing, not just memorizing. Our coaches set up fun, challenging scenarios that encourage children to explore, experiment, and find their own creative solutions. This unique, problem-solving approach builds natural instinct, adaptability, and true confidence that extends far beyond the mat."
                   data-lang-zh="在 Catch 柔術，我們的課程超越了簡單、重複的練習。我們相信孩子們學習的最佳方式是通過實踐，而不僅僅是記憶。我們的教練設置有趣、具有挑戰性的場景，鼓勵孩子們探索、實驗，並找到自己的創意解決方案。這種獨特的解決問題方法培養了自然本能、適應性和真正的自信，遠遠超出了墊子上的範圍。">
                    At Catch Jiu Jitsu, our curriculum goes beyond simple, repetitive drills. We believe the best way for children to learn is by doing, not just memorizing. Our coaches set up fun, challenging scenarios that encourage children to explore, experiment, and find their own creative solutions. This unique, problem-solving approach builds natural instinct, adaptability, and true confidence that extends far beyond the mat.
                </p>
                <p class="mt-4 text-xs leading-relaxed" style="color:var(--text-dim)" lang="zh-Hant">
                    Catch 柔術是高雄市前金區最專業的兒童武術道場，提供巴西柔術、柔道及摔跤三合一系統化訓練。我們為高雄兒童提供巴西柔術與高雄兒童柔道課程，課程涵蓋幼兒班（5–8歲）、青少年班（9–15歲）及成人班（16歲以上）。高雄柔道與高雄兒童武術首選，採用國際認可的限制主導教學法（CLA）。
                </p>
            </section>

            <!-- Age Groups -->
            <section class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="Our Age Groups" data-lang-zh="我們的年齡分組">Our Age Groups</h2>
                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-5">
                    <!-- Youth -->
                    <div class="glass-card accent-card-gold p-6 flex flex-col">
                        <span class="badge-gold text-xs self-start mb-3">5–8 yrs</span>
                        <h3 class="font-serif text-xl font-semibold lang" style="color:var(--text-primary)" data-lang-en="Youth Grapplers" data-lang-zh="兒童柔術 (5–8 歲)">Youth Grapplers</h3>
                        <p class="mt-3 text-xs leading-relaxed flex-grow lang" style="color:var(--text-muted)"
                           data-lang-en="Our youngest group focuses on fundamental movements, coordination, and fun! Through games and structured play, children learn the basics of Jiu Jitsu in a safe and supportive environment."
                           data-lang-zh="這個年齡是建立身體協調與安全意識的黃金階段。我們採用適合兒童理解方式的專業柔術訓練，在實際對抗與技術演練中，讓孩子學會正確使用身體、提升專注力。">
                            Our youngest group focuses on fundamental movements, coordination, and fun! Through games and structured play, children learn the basics of Jiu Jitsu in a safe and supportive environment.
                        </p>
                        <button id="open-youth-modal" class="btn-ghost mt-4 self-start lang" data-lang-en="Learn More →" data-lang-zh="查看更多 →">Learn More →</button>
                    </div>
                    <!-- Junior -->
                    <div class="glass-card p-6 flex flex-col" style="border-left:3px solid #6d28d9">
                        <span class="text-xs self-start mb-3 inline-block px-2 py-0.5 rounded-full" style="color:#a78bfa;border:1px solid rgba(167,139,250,0.4)">9–15 yrs</span>
                        <h3 class="font-serif text-xl font-semibold lang" style="color:var(--text-primary)" data-lang-en="Junior Grapplers" data-lang-zh="青少年柔術 (9–15 歲)">Junior Grapplers</h3>
                        <p class="mt-3 text-xs leading-relaxed flex-grow lang" style="color:var(--text-muted)"
                           data-lang-en="This class builds on the fundamentals with more advanced techniques in BJJ, Judo, and Wrestling. We focus on technique, sparring, and sportsmanship to prepare them for the next level."
                           data-lang-zh="青少年階段的理解能力與身體素質更成熟，課程內容在基礎之上，會進一步深化技術細節與實戰應用。">
                            This class builds on the fundamentals with more advanced techniques in BJJ, Judo, and Wrestling. We focus on technique, sparring, and sportsmanship to prepare them for the next level.
                        </p>
                        <button id="open-junior-modal" class="mt-4 self-start text-xs font-medium transition-colors duration-300 bg-transparent border-none cursor-pointer" style="color:#8b5cf6;letter-spacing:0.04em;" data-lang-en="Learn More →" data-lang-zh="查看更多 →" class="lang">Learn More →</button>
                    </div>
                    <!-- Adult -->
                    <div class="glass-card accent-card-emerald p-6 flex flex-col">
                        <span class="text-xs self-start mb-3 inline-block px-2 py-0.5 rounded-full" style="color:var(--emerald);border:1px solid rgba(16,185,129,0.35)">16+</span>
                        <h3 class="font-serif text-xl font-semibold lang" style="color:var(--text-primary)" data-lang-en="Adult Training" data-lang-zh="成人訓練 16+">Adult Training</h3>
                        <p class="mt-3 text-xs leading-relaxed flex-grow lang" style="color:var(--text-muted)"
                           data-lang-en="We have one of the top competition teams in the Country. However, we pride ourselves on being welcoming and friendly to beginners. Our system will have you ready to compete in no time."
                           data-lang-zh="我們擁有國內頂尖的競賽團隊之一。然而，我們以對初學者非常友善和歡迎而自豪。我們的系統化教練方式都能讓您在短時間內準備好參賽。">
                            We have one of the top competition teams in the Country. However, we pride ourselves on being welcoming and friendly to beginners. Our system will have you ready to compete in no time.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Arts Trio -->
            <section class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="A Dynamic Trio of Arts" data-lang-zh="充滿活力的三重藝術">A Dynamic Trio of Arts</h2>
                <p class="mt-6 text-sm leading-relaxed lang" style="color:var(--text-muted)"
                   data-lang-en="We believe in a holistic approach to grappling. Our students don't just learn one style; they are exposed to a powerful combination of:"
                   data-lang-zh="我們相信全面的擒抱方法。我們的學生不僅僅學習一種風格；他們會接觸到以下強大的組合：">
                    We believe in a holistic approach to grappling. Our students don't just learn one style; they are exposed to a powerful combination of:
                </p>
                <div class="mt-6 space-y-5">
                    <!-- BJJ -->
                    <div style="border-bottom:1px solid var(--border);padding-bottom:1.25rem;">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-semibold" style="color:var(--text-primary)">
                                <span class="check-gold mr-2 font-bold">✦</span>
                                <span class="lang" data-lang-en="Brazilian Jiu-Jitsu (BJJ)" data-lang-zh="巴西柔術 (BJJ)">Brazilian Jiu-Jitsu (BJJ)</span>
                            </h4>
                            <button class="btn-ghost text-xs view-more-btn lang" data-lang-en="View More" data-lang-zh="查看更多" data-lang-en-less="View Less" data-lang-zh-less="收起">View More</button>
                        </div>
                        <p class="mt-3 text-xs leading-relaxed hidden art-description lang" style="color:var(--text-muted)"
                           data-lang-en="Often called 'the gentle art,' BJJ is a grappling-based martial art that focuses on the skill of controlling a resisting opponent in ways that force them to submit. It emphasizes taking an opponent to the ground, controlling them, and using techniques like joint-locks and chokeholds to defeat them. Because it relies on leverage and technique rather than size and strength, it's an ideal self-defense system for people of all ages and sizes."
                           data-lang-zh="巴西柔術是一種以地面控制與降伏技術為核心的實戰性武術。它強調利用槓桿與重心轉換，即使身材較小的學員，也能有效控制甚至制服體型更大的對手。透過反覆實戰演練，學生不只提升自我防身能力，也培養冷靜思考與解決問題的能力。"></p>
                    </div>
                    <!-- Judo -->
                    <div style="border-bottom:1px solid var(--border);padding-bottom:1.25rem;">
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-semibold" style="color:var(--text-primary)">
                                <span class="check-gold mr-2 font-bold">✦</span>
                                <span class="lang" data-lang-en="Judo" data-lang-zh="柔道">Judo</span>
                            </h4>
                            <button class="btn-ghost text-xs view-more-btn lang" data-lang-en="View More" data-lang-zh="查看更多" data-lang-en-less="View Less" data-lang-zh-less="收起">View More</button>
                        </div>
                        <p class="mt-3 text-xs leading-relaxed hidden art-description lang" style="color:var(--text-muted)"
                           data-lang-en="Translated as 'the gentle way,' Judo is a dynamic Olympic sport that emphasizes spectacular throws and takedowns. Students learn to use an opponent's own force against them, along with powerful pins and control on the ground. Judo instills discipline, respect, and the principle of 'maximum efficiency, minimum effort.'"
                           data-lang-zh="柔道被翻譯為「柔道」，是一項充滿活力的奧林匹克運動，強調壯觀的摔投和擒拿。學生學習利用對手自身的力量來對付他們，以及在地面上強大的壓制和控制。柔道灌輸紀律、尊重和精力善用的原則。"></p>
                    </div>
                    <!-- Wrestling -->
                    <div>
                        <div class="flex items-center justify-between">
                            <h4 class="text-base font-semibold" style="color:var(--text-primary)">
                                <span class="check-gold mr-2 font-bold">✦</span>
                                <span class="lang" data-lang-en="Wrestling" data-lang-zh="摔跤">Wrestling</span>
                            </h4>
                            <button class="btn-ghost text-xs view-more-btn lang" data-lang-en="View More" data-lang-zh="查看更多" data-lang-en-less="View Less" data-lang-zh-less="收起">View More</button>
                        </div>
                        <p class="mt-3 text-xs leading-relaxed hidden art-description lang" style="color:var(--text-muted)"
                           data-lang-en="One of the world's oldest sports, wrestling is the ultimate test of athleticism, grit, and determination. It focuses on takedowns, controlling an opponent, and escaping from bad positions. Wrestling builds incredible physical strength, endurance, and mental toughness that benefits students in all aspects of life."
                           data-lang-zh="作為世界上最古老的運動之一，摔跤是對運動能力、毅力和決心的終極考驗。它專注於摔倒、控制對手以及從不利位置逃脫。摔跤能培養出令人難以置信的體力、耐力和心理韌性，這將使學生在生活的各個方面受益。"></p>
                    </div>
                </div>
            </section>

            <!-- Coaches -->
            <section id="coaches" class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="Meet the Coaches" data-lang-zh="認識教練">Meet the Coaches</h2>
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-8 text-center">
                    <div>
                        <img src="IMG_8762.jpg" alt="Dan Reid" class="w-28 h-28 rounded-full mx-auto object-cover coach-portrait img-grayscale">
                        <h3 class="mt-4 font-serif text-lg font-semibold" style="color:var(--text-primary)">Dan Reid</h3>
                        <p class="text-xs mt-1 tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Head Coach" data-lang-zh="總教練">Head Coach</p>
                        <button id="open-dan-modal" class="btn-ghost mt-2 lang" data-lang-en="View Resume →" data-lang-zh="查看履歷 →">View Resume →</button>
                    </div>
                    <div>
                        <img src="steven (1).jpg" alt="Steven Lee" class="w-28 h-28 rounded-full mx-auto object-cover coach-portrait img-grayscale">
                        <h3 class="mt-4 font-serif text-lg font-semibold" style="color:var(--text-primary)">Steven Lee</h3>
                        <p class="text-xs mt-1 tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Judo Coach" data-lang-zh="柔道教練">Judo Coach</p>
                        <button id="open-steven-modal" class="btn-ghost mt-2 lang" data-lang-en="View Resume →" data-lang-zh="查看履歷 →">View Resume →</button>
                    </div>
                    <div>
                        <img src="xiaoniu.jpg" alt="Xiaoniu" class="w-28 h-28 rounded-full mx-auto object-cover coach-portrait img-grayscale">
                        <h3 class="mt-4 font-serif text-lg font-semibold" style="color:var(--text-primary)">Xiaoniu</h3>
                        <p class="text-xs mt-1 tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Wrestling Coach" data-lang-zh="摔跤教練">Wrestling Coach</p>
                        <button id="open-xiaoniu-modal" class="btn-ghost mt-2 lang" data-lang-en="View Resume →" data-lang-zh="查看履歷 →">View Resume →</button>
                    </div>
                </div>
            </section>

            <!-- Pricing -->
            <section id="pricing" class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="Membership Options" data-lang-zh="會員選項">Membership Options</h2>

                <div class="mt-8 space-y-6">
                    <!-- Age Group Selector -->
                    <div>
                        <label class="text-xs font-semibold tracking-widest uppercase lang" style="color:var(--text-muted)" data-lang-en="1. Select Age Group" data-lang-zh="1. 選擇年齡組">1. Select Age Group</label>
                        <div id="pricing-age-selector" class="mt-3 inline-flex rounded-md overflow-hidden" style="border:1px solid var(--border)" role="group">
                            <button type="button" data-age="adult" class="pricing-age-btn px-5 py-2.5 text-xs font-medium tracking-wider uppercase transition-all duration-300" style="color:var(--text-muted);background:transparent;border:none;cursor:pointer;">
                                <span class="lang" data-lang-en="Adult" data-lang-zh="成人">Adult</span>
                            </button>
                            <button type="button" data-age="child" class="pricing-age-btn px-5 py-2.5 text-xs font-medium tracking-wider uppercase transition-all duration-300" style="color:#0a0a0a;background:var(--gold);border:none;cursor:pointer;">
                                <span class="lang" data-lang-en="Child" data-lang-zh="兒童">Child</span>
                            </button>
                        </div>
                    </div>
                    <!-- Plan Selector -->
                    <div>
                        <label class="text-xs font-semibold tracking-widest uppercase lang" style="color:var(--text-muted)" data-lang-en="2. Select Plan Type" data-lang-zh="2. 選擇方案類型">2. Select Plan Type</label>
                        <div id="pricing-plan-selector" class="mt-3 grid grid-cols-2 md:grid-cols-3 gap-2" role="group"></div>
                    </div>
                </div>
                <div id="pricing-display-container" class="mt-8 min-h-[160px]"></div>
            </section>

            <!-- Testimonials -->
            <section id="testimonials" class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="What Our Parents Say" data-lang-zh="家長怎麼說">What Our Parents Say</h2>
                <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div class="glass-card p-6 relative overflow-hidden testimonial-card">
                        <p class="relative z-10 text-sm leading-relaxed italic lang" style="color:var(--text-muted)"
                           data-lang-en="&quot;Catch provides a safe and supportive environment where my child can grow physically stronger and build confidence. The coaches don&apos;t just teach techniques — they genuinely care about the children&apos;s emotional growth and well-being. As the saying goes, it takes a village to raise a child — and for us, Catch is that village.&quot;"
                           data-lang-zh="「Catch 提供了一個安全且充滿支持的環境，我的孩子在這裡不僅身體更強壯，也建立了自信。教練們不只教技術，他們真正關心孩子們的情感成長和福祉。俗話說，養育一個孩子需要整個村莊的力量——對我們來說，Catch 就是那個村莊。」">
                            "Catch provides a safe and supportive environment where my child can grow physically stronger and build confidence. The coaches don't just teach techniques — they genuinely care about the children's emotional growth and well-being."
                        </p>
                        <p class="mt-4 text-xs font-semibold tracking-wider uppercase text-right lang" style="color:var(--gold)" data-lang-en="— Roxie, Parent" data-lang-zh="— Roxie，家長">— Roxie, Parent</p>
                    </div>

                    <div class="glass-card p-6 relative overflow-hidden testimonial-card">
                        <p class="relative z-10 text-sm leading-relaxed italic lang" style="color:var(--text-muted)"
                           data-lang-en='"The bilingual learning environment has improved my child&apos;s tolerance for frustration... Through international competitions, they meet friends from other gyms, learn from each other, improve their skills, and expand their international perspective."'
                           data-lang-zh='「雙語的學習環境提升了我孩子的挫折容忍力...透過國際競賽認識各道館的朋友，互相學習，精進自我技術，可提前擴展孩子的國際觀，認識不同國家的朋友，進而交流，是很難得的學習環境。」'>
                            "The bilingual learning environment has improved my child's tolerance for frustration... Through international competitions, they meet friends from other gyms, learn from each other, improve their skills, and expand their international perspective."
                        </p>
                        <p class="mt-4 text-xs font-semibold tracking-wider uppercase text-right lang" style="color:var(--gold)" data-lang-en="— 陳加/陳億, Parent" data-lang-zh="— 陳加/陳億，家長">— 陳加/陳億, Parent</p>
                    </div>

                    <div class="glass-card p-6 relative overflow-hidden testimonial-card">
                        <p class="relative z-10 text-sm leading-relaxed italic lang" style="color:var(--text-muted)"
                           data-lang-en='"Want your child to be brave, confident, and have great stamina? Then come to CATCH! They learn self-discipline while rolling, build muscle while laughing, and most importantly, they burn off so much energy that parents can finally enjoy a quiet cup of hot coffee."'
                           data-lang-zh='「想讓孩子變勇敢、有自信、體力好又不亂揍人？那就來 CATCH 柔術！在翻滾中學自律、在笑聲中練肌力，重點是放電效果超強，爸媽終於可以安靜喝完一杯熱咖啡。」'>
                            "Want your child to be brave, confident, and have great stamina? Then come to CATCH! They learn self-discipline while rolling, build muscle while laughing, and most importantly, they burn off so much energy that parents can finally enjoy a quiet cup of hot coffee."
                        </p>
                        <p class="mt-4 text-xs font-semibold tracking-wider uppercase text-right lang" style="color:var(--gold)" data-lang-en="— Melody, Parent" data-lang-zh="— Melody，家長">— Melody, Parent</p>
                    </div>

                    <div class="glass-card p-6 relative overflow-hidden testimonial-card">
                        <p class="relative z-10 text-sm leading-relaxed italic lang" style="color:var(--text-muted)"
                           data-lang-en="&quot;The Catch community is highly supportive and friendly - they can achieve both as individuals and as a team - it&apos;s great! My son takes this focused fun approach to all he does now.&quot;"
                           data-lang-zh="「Catch 的社群非常支持和友善——孩子們既能作為個體成長，也能作為團隊的一份子取得成就——這太棒了！我的兒子現在把他從這裡學到的『專注の樂趣』帶入到他所做的每一件事中。」">
                            "The Catch community is highly supportive and friendly - they can achieve both as individuals and as a team - it's great! My son takes this focused fun approach to all he does now."
                        </p>
                        <p class="mt-4 text-xs font-semibold tracking-wider uppercase text-right lang" style="color:var(--gold)" data-lang-en="— Jacob L., Parent" data-lang-zh="— Jacob L.，家長">— Jacob L., Parent</p>
                    </div>

                </div>
            </section>

            <!-- Gallery -->
            <section id="gallery" class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="A Day at Catch" data-lang-zh="Catch 的一天">A Day at Catch</h2>
                <div id="gallery-grid" class="mt-8 grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
            </section>

            <!-- FAQ -->
            <section id="faq" class="dark-card p-8 md:p-10 reveal">
                <h2 class="section-title lang" data-lang-en="Frequently Asked Questions" data-lang-zh="常見問題">Frequently Asked Questions</h2>
                <div class="mt-8 space-y-0">

                    <?php
                    $faqs = [
                        ['en' => 'What is Brazilian Jiu Jitsu (BJJ)?', 'zh' => '什麼是巴西柔術 (BJJ)？',
                         'a_en' => 'BJJ is a martial art and combat sport that focuses on grappling and ground fighting. It teaches that a smaller, weaker person can successfully defend against a bigger, stronger assailant by using leverage and proper technique, especially by applying joint-locks and chokeholds to submit the opponent.',
                         'a_zh' => '巴西柔術是一種武術和搏擊運動，專注於擒抱和地面格鬥。它教導較小、較弱的人如何利用槓桿原理和適當的技術，特別是通過施加關節鎖和絞技來制服對手，從而成功地對抗比自己大、比自己強的攻擊者。'],
                        ['en' => 'Will my child get hurt?', 'zh' => '我的孩子會受傷嗎？',
                         'a_en' => 'Safety is our top priority. Our instructors are highly trained to ensure all techniques are taught in a controlled, safe environment. We use padded mats, and our rolling (sparring) sessions are closely supervised. We focus on control and technique, not on strength or aggression, to minimize risk.',
                         'a_zh' => '安全是我們的首要任務。我們的教練都經過嚴格訓練，確保所有技術都在受控、安全的環境中教授。我們使用軟墊，並且我們的滾動（對打）課程都受到嚴格監督。我們專注於控制和技術，而不是力量或攻擊性，以最大限度地降低風險。'],
                        ['en' => 'What should my child wear to class?', 'zh' => '我的孩子上課應該穿什麼？',
                         'a_en' => 'For the first trial class, comfortable athletic clothing (without zippers or buttons) is perfect. After joining, students will need a Gi (the traditional uniform for BJJ), which can be purchased at our gym.',
                         'a_zh' => '對於第一次試聽課，穿著舒適的運動服（沒有拉鍊或鈕扣）即可。加入後，學生需要一套柔術服（BJJ的傳統制服），可以在我們的道館購買。'],
                        ['en' => 'Will BJJ make my child more aggressive?', 'zh' => '巴西柔術會讓我的孩子變得更有攻擊性嗎？',
                         'a_en' => 'The opposite is true. Martial arts like BJJ instill discipline, respect, and self-control. Students learn to handle conflict in a controlled environment and develop the confidence to avoid fights, not seek them out.',
                         'a_zh' => '事實正好相反。像巴西柔術這樣的武術灌輸紀律、尊重和自我控制。學生學習如何在受控的環境中處理衝突，並培養自信心以避免打架，而不是尋求打鬥。'],
                        ['en' => 'What are the benefits of BJJ for children?', 'zh' => '巴西柔術對兒童有什麼好處？',
                         'a_en' => 'BJJ offers improved physical fitness, coordination, and strength. Mentally, it boosts confidence, teaches discipline, and enhances problem-solving skills. It also provides a safe outlet for children to burn energy and develop social skills.',
                         'a_zh' => '巴西柔術為兒童帶來廣泛的好處，包括提升體能、協調性和力量。在心智上，它能增強自信、培養紀律，並提高解決問題的能力。它還為孩子們提供了一個安全的管道來消耗精力，並與同儕和教練建立社交技能。'],
                        ['en' => 'What is the minimum age to start?', 'zh' => '最低的開始年齡是多少？',
                         'a_en' => 'We have programs specifically designed for children as young as 5 years old. Our Youth Grapplers class focuses on fundamental movements and is tailored for their age group, making it a perfect starting point.',
                         'a_zh' => '我們為年齡小至5歲的兒童設計了專門的課程。我們的幼年擒抱者課程專注於基本動作，並為他們的年齡量身定制，是一個完美的起點。'],
                        ['en' => 'How long does it take to get a black belt?', 'zh' => '獲得黑帶需要多長時間？',
                         'a_en' => 'The path to black belt takes many years of consistent training and dedication. For children, the belt system progresses through colored belts (white, grey, yellow, orange, green) before transitioning to the adult system. The focus is on learning and growth, not on the rank itself.',
                         'a_zh' => '通往黑帶的道路需要多年的持續訓練和奉獻。對於兒童來說，腰帶系統會先經歷一系列有色腰帶（白、灰、黃、橙、綠），然後再過渡到成人系統。我們注重的是學習和成長，而不是腰帶本身。'],
                        ['en' => 'Does my child have to compete?', 'zh' => '我的孩子一定要參加比賽嗎？',
                         'a_en' => 'No, competition is entirely optional. We have many students who train purely for fitness, self-defense, and fun. For those who are interested, we offer competition-specific training in a supportive, low-pressure environment.',
                         'a_zh' => '不，比賽完全是可選的。我們有很多學生純粹為了健身、自衛和樂趣而訓練。對於那些感興趣的孩子，我們提供專門的比賽訓練和指導，在一個支持性和低壓力的環境中為他們準備比賽。'],
                        ['en' => 'What if my child is shy or not athletic?', 'zh' => '如果我的孩子很害羞或不愛運動怎麼辦？',
                         'a_en' => 'BJJ is perfect for children who may be shy or lack confidence. It provides a structured, one-on-one environment for sparring that can help them overcome shyness. Our program builds confidence and physical literacy from the ground up — no prior athletic ability required.',
                         'a_zh' => '巴西柔術非常適合可能害羞或缺乏自信的孩子。它提供了一個結構化、一對一的對打環境，可以幫助他們克服害羞，並學會尊重地與他人互動。我們的課程從零開始建立自信和身體素養，所以不需要任何先前的運動能力。'],
                        ['en' => 'How is BJJ different from Karate or Taekwondo?', 'zh' => '巴西柔術與空手道或跆拳道等其他武術有何不同？',
                         'a_en' => 'While striking arts like Karate and Taekwondo focus on kicks and punches, BJJ is a grappling art that specializes in takedowns and ground fighting. It emphasizes using leverage and technique to control and submit an opponent, making it highly effective for self-defense.',
                         'a_zh' => '空手道和跆拳道等打擊類武術主要專注於踢腿和拳擊，而巴西柔術是一種擒抱類武術，專精於摔倒和地面格鬥。它強調利用槓桿和技術來控制並制服對手，使其在自衛方面非常有效，並能發展出一套獨特的技能。'],
                    ];
                    foreach ($faqs as $faq): ?>
                    <div style="border-bottom:1px solid var(--border);padding:1.25rem 0;">
                        <div class="flex justify-between items-center faq-question" style="color:var(--text-primary)">
                            <h4 class="text-sm font-semibold pr-4 lang" data-lang-en="<?= htmlspecialchars($faq['en']) ?>" data-lang-zh="<?= htmlspecialchars($faq['zh']) ?>"><?= htmlspecialchars($faq['en']) ?></h4>
                            <span style="color:var(--text-muted);font-size:1.5rem;line-height:1;flex-shrink:0" class="faq-icon">+</span>
                        </div>
                        <div class="faq-answer mt-2 text-xs leading-relaxed lang" style="color:var(--text-muted)"
                             data-lang-en="<?= htmlspecialchars($faq['a_en']) ?>"
                             data-lang-zh="<?= htmlspecialchars($faq['a_zh']) ?>"></div>
                    </div>
                    <?php endforeach; ?>

                </div>
            </section>
        </div>
        <!-- ── END LEFT COLUMN ── -->

        <!-- ── SIDEBAR ── -->
        <aside class="space-y-8">

            <!-- Coach spotlight -->
            <div class="dark-card p-6 text-center reveal">
                <img src="IMG_8762.jpg" alt="Head Instructor Dan Reid" class="w-28 h-28 rounded-full mx-auto object-cover coach-portrait img-grayscale"
                     onerror="this.onerror=null;this.src='https://placehold.co/128x128/1a1a1a/c9a84c?text=Dan';">
                <h3 class="mt-5 font-serif text-xl font-semibold lang" style="color:var(--text-primary)" data-lang-en="Coach Dan Reid" data-lang-zh="丹・里德教練">Coach Dan Reid</h3>
                <p class="text-xs mt-1 tracking-widest uppercase lang" style="color:var(--text-muted)" data-lang-en="Head Instructor" data-lang-zh="總教練">Head Instructor</p>
                <div class="mt-5 space-y-2">
                    <p class="text-xs py-2 px-3 rounded lang" style="background:var(--bg-elevated);color:var(--text-muted);border:1px solid var(--border)" data-lang-en="3rd Degree BJJ Black Belt" data-lang-zh="巴西柔術黑帶三段">3rd Degree BJJ Black Belt</p>
                    <p class="text-xs py-2 px-3 rounded lang" style="background:var(--bg-elevated);color:var(--text-muted);border:1px solid var(--border)" data-lang-en="Black Belt in Judo" data-lang-zh="柔道黑帶">Black Belt in Judo</p>
                </div>
                <p class="mt-5 text-xs italic leading-relaxed lang" style="color:var(--text-dim)"
                   data-lang-en='"With years of experience, Coach Dan provides world-class instruction in a way that is both fun and effective for children."'
                   data-lang-zh='"憑藉多年的經驗，丹教練以一種既有趣又有效的方式為孩子們提供世界一流的指導。"'>
                    "With years of experience, Coach Dan provides world-class instruction in a way that is both fun and effective for children."
                </p>
            </div>

            <!-- Class count -->
            <div class="class-count-card rounded-2xl p-8 text-center reveal">
                <h3 id="class-count-text" class="font-serif text-3xl font-bold lang" style="color:var(--text-primary)" data-lang-en="Loading class count..." data-lang-zh="正在加載課程數量...">Loading class count...</h3>
                <p class="mt-3 text-sm lang" style="color:var(--text-muted)" data-lang-en="Action-packed and convenient for your schedule." data-lang-zh="內容豐富，方便您的日程安排。">Action-packed and convenient for your schedule.</p>
                <button id="open-schedule-modal" class="btn-gold mt-6 lang" data-lang-en="View Full Schedule" data-lang-zh="查看完整課表">View Full Schedule</button>
            </div>

        </aside>
        <!-- ── END SIDEBAR ── -->

    </main>

    <!-- ── Google Reviews ── -->
    <section id="google-reviews" class="mt-12 dark-card p-8 md:p-10 reveal">
        <div class="text-center mb-10">
            <h2 class="section-title lang" data-lang-en="What Our Community Says" data-lang-zh="社群怎麼說">What Our Community Says</h2>
            <p id="cjj-aggregate" class="mt-5 text-sm" style="color:var(--text-muted)">
                <span class="lang" data-lang-en="Loading reviews..." data-lang-zh="正在載入評論...">Loading reviews...</span>
            </p>
        </div>
        <div id="cjj-reviews-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5"></div>
    </section>

    <!-- ── Contact CTA ── -->
    <section id="contact" class="mt-12 py-20 text-center reveal" style="background:linear-gradient(135deg,#0f0f0f 0%,#121009 50%,#0f0f0f 100%);border:1px solid var(--border);border-radius:1rem;">
        <span class="badge-gold">Start Your Journey</span>
        <h2 class="mt-6 font-serif text-4xl md:text-5xl font-bold lang" style="color:var(--text-primary)"
            data-lang-en="Ready to Join the Mat?" data-lang-zh="準備好加入了嗎？">Ready to Join the Mat?</h2>
        <p class="mt-4 max-w-xl mx-auto text-sm leading-relaxed lang" style="color:var(--text-muted)"
           data-lang-en="Sign up for a free trial class today and see why children and parents love Catch Jiu Jitsu. No experience necessary!"
           data-lang-zh="立即報名參加免費試聽課程，看看為什麼孩子和家長都喜歡 Catch 柔術。無需任何經驗！">
            Sign up for a free trial class today and see why children and parents love Catch Jiu Jitsu. No experience necessary!
        </p>
        <address class="mt-4 not-italic text-xs" style="color:var(--text-dim)">
            <span lang="zh-Hant">高雄市前金區中華三路79號3樓 &nbsp;|&nbsp; 高雄兒童巴西柔術 &nbsp;·&nbsp; 高雄兒童柔道 &nbsp;·&nbsp; 高雄兒童武術</span>
            <br>3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City 801 &nbsp;|&nbsp; Kids BJJ &amp; Judo Kaohsiung
        </address>
        <button id="open-contact-modal-bottom" class="btn-gold mt-8 lang" data-lang-en="Book a Free Trial Class" data-lang-zh="預約免費試聽課">Book a Free Trial Class</button>
    </section>

</div>
<!-- ── END MAIN CONTAINER ── -->

<!-- ═══════════════════════════════════ FOOTER ════════════════════════════════ -->
<footer class="py-16 mt-8">
    <div class="container mx-auto px-6 text-center">
        <h3 class="font-serif text-2xl font-semibold mb-2" style="color:var(--text-primary)">
            <span class="lang" data-lang-en="Follow Us" data-lang-zh="追蹤我們">Follow Us</span>
        </h3>
        <div class="max-w-md mx-auto mt-4">
            <p class="text-sm lang" style="color:var(--text-muted)" data-lang-en="Catch Jiu Jitsu" data-lang-zh="Catch柔術">Catch Jiu Jitsu</p>
            <p class="text-xs mt-1 lang" style="color:var(--text-dim)"
               data-lang-en="3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City, 801"
               data-lang-zh="801高雄市前金區中華三路79號3樓">3F, No. 79, Jhonghua 3rd Rd, Qianjin District, Kaohsiung City, 801</p>
        </div>
        <div class="flex justify-center space-x-6 mt-8">
            <a href="https://www.facebook.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="transition-opacity duration-300 hover:opacity-70" aria-label="Facebook">
                <img src="facebook.png" alt="Facebook" class="w-7 h-7 img-grayscale">
            </a>
            <a href="https://www.instagram.com/catchjiujitsu" target="_blank" rel="noopener noreferrer" class="transition-opacity duration-300 hover:opacity-70" aria-label="Instagram">
                <img src="instagram.png" alt="Instagram" class="w-7 h-7 img-grayscale">
            </a>
            <a href="https://line.me/R/ti/p/@catchjiujitsu" target="_blank" rel="noopener noreferrer" class="transition-opacity duration-300 hover:opacity-70" aria-label="Line">
                <img src="line.png" alt="Line" class="w-7 h-7 img-grayscale">
            </a>
        </div>
        <div class="mt-10 pt-8 text-xs" style="color:var(--text-dim);border-top:1px solid var(--border)">
            <p>&copy; <span id="current-year"></span> Catch Jiu Jitsu. All Rights Reserved.</p>
        </div>
    </div>
</footer>


<!-- ══════════════════════════════ MODALS ══════════════════════════════════════ -->

<!-- Schedule Modal -->
<div id="schedule-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-7xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <h3 id="schedule-modal-title" class="font-serif text-2xl font-bold" style="color:var(--text-primary)"></h3>
            <button id="close-schedule-modal" class="text-3xl transition-colors duration-300" style="color:var(--text-muted);background:none;border:none;cursor:pointer;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--text-muted)'">&times;</button>
        </header>
        <div class="p-4" style="border-bottom:1px solid var(--border)">
            <div id="schedule-age-selector" class="inline-flex rounded-md overflow-hidden" style="border:1px solid var(--border)" role="group">
                <button type="button" data-age="adult" class="schedule-age-btn px-5 py-2.5 text-xs font-medium tracking-wider uppercase transition-all duration-300" style="color:var(--text-muted);background:transparent;border:none;cursor:pointer;">
                    <span class="lang" data-lang-en="Adult" data-lang-zh="成人">Adult</span>
                </button>
                <button type="button" data-age="child" class="schedule-age-btn px-5 py-2.5 text-xs font-medium tracking-wider uppercase transition-all duration-300" style="color:#0a0a0a;background:var(--gold);border:none;cursor:pointer;">
                    <span class="lang" data-lang-en="Children" data-lang-zh="兒童">Children</span>
                </button>
            </div>
        </div>
        <div id="schedule-grid-container" class="p-3 sm:p-5 overflow-auto timetable-container">
            <div class="text-center p-8 text-sm" style="color:var(--text-muted)">Loading schedule...</div>
        </div>
    </div>
</div>

<!-- Contact / Book Trial Modal -->
<div id="contact-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <h3 class="font-serif text-2xl font-bold lang" style="color:var(--text-primary)" data-lang-en="Book a Free Trial" data-lang-zh="預約免費試聽課">Book a Free Trial</h3>
            <button id="close-contact-modal" class="text-3xl transition-colors duration-300" style="color:var(--text-muted);background:none;border:none;cursor:pointer;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--text-muted)'">&times;</button>
        </header>
        <div id="form-container" class="p-6 overflow-auto">
            <form id="contact-form" action="free_trial_handler.php" method="POST" class="space-y-4">
                <input type="hidden" id="user-language" name="language" value="en">
                <div class="absolute left-[-9999px] top-[-9999px] opacity-0 pointer-events-none">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="csrf_token" id="csrf-token">

                <div>
                    <label for="name" class="block mb-2 text-xs font-semibold tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Name" data-lang-zh="姓名">Name</label>
                    <input type="text" id="name" name="name" class="form-input-dark" required minlength="2" maxlength="50" pattern="[A-Za-z\s\u4e00-\u9fff]+" title="Please enter a valid name">
                    <div class="text-xs mt-1 lang" style="color:var(--text-dim)" data-lang-en="Minimum 2 characters, letters and spaces only" data-lang-zh="最少2個字符，僅限字母和空格">Minimum 2 characters, letters and spaces only</div>
                </div>
                <div>
                    <label for="age" class="block mb-2 text-xs font-semibold tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Age" data-lang-zh="年齡">Age</label>
                    <input type="number" id="age" name="age" class="form-input-dark" required min="3" max="100">
                    <div class="text-xs mt-1 lang" style="color:var(--text-dim)" data-lang-en="Age must be between 3 and 100" data-lang-zh="年齡必須在3到100之間">Age must be between 3 and 100</div>
                </div>
                <div>
                    <label for="phone" class="block mb-2 text-xs font-semibold tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Phone Number" data-lang-zh="電話號碼">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-input-dark" required pattern="[\+]?[0-9\s\-\(\)]{8,20}">
                    <div class="text-xs mt-1 lang" style="color:var(--text-dim)" data-lang-en="Enter a valid phone number" data-lang-zh="請輸入有效的電話號碼">Enter a valid phone number</div>
                </div>
                <div>
                    <label for="line-id" class="block mb-2 text-xs font-semibold tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Line ID" data-lang-zh="Line ID">Line ID</label>
                    <input type="text" id="line-id" name="line_id" class="form-input-dark" maxlength="30" pattern="[A-Za-z0-9_]+">
                    <div class="text-xs mt-1 lang" style="color:var(--text-dim)" data-lang-en="Optional: Enter your Line ID" data-lang-zh="可選：輸入您的Line ID">Optional: Enter your Line ID</div>
                </div>
                <div>
                    <label for="email" class="block mb-2 text-xs font-semibold tracking-wider uppercase lang" style="color:var(--text-muted)" data-lang-en="Email" data-lang-zh="電子郵件">Email</label>
                    <input type="email" id="email" name="email" class="form-input-dark" required pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                    <div class="text-xs mt-1 lang" style="color:var(--text-dim)" data-lang-en="Enter a valid email address" data-lang-zh="請輸入有效的電子郵件地址">Enter a valid email address</div>
                </div>

                <div class="flex justify-center">
                    <div class="g-recaptcha" data-sitekey="6Le_u6UrAAAAAOniBUtLGjUOe8IYbOfNMsbs5dNL" data-callback="onRecaptchaSuccess" data-expired-callback="onRecaptchaExpired" data-theme="dark"></div>
                </div>
                <div id="recaptcha-error" class="text-red-400 text-xs text-center hidden lang" data-lang-en="Please complete the reCAPTCHA verification" data-lang-zh="請完成reCAPTCHA驗證">Please complete the reCAPTCHA verification</div>

                <button type="submit" id="submit-btn" class="btn-gold w-full lang" style="border-radius:0.5rem;" data-lang-en="Submit Request" data-lang-zh="提交請求" disabled>Submit Request</button>
            </form>
            <div id="form-status" class="hidden mt-4 text-center">
                <p id="form-status-message" class="text-sm font-semibold"></p>
            </div>
        </div>
    </div>
</div>

<!-- Gallery Lightbox -->
<div id="gallery-modal" class="modal fixed inset-0 z-[60] flex items-center justify-center bg-black bg-opacity-95 p-4 hidden">
    <button id="close-gallery-modal" class="absolute top-4 right-4 text-5xl font-thin z-10 transition-colors duration-300" style="color:var(--text-muted);background:none;border:none;cursor:pointer;" onmouseover="this.style.color='white'" onmouseout="this.style.color='var(--text-muted)'">&times;</button>
    <button id="prev-image" class="absolute left-4 text-4xl font-thin z-10 transition-colors duration-300" style="color:var(--text-muted);background:none;border:none;cursor:pointer;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--text-muted)'">&lsaquo;</button>
    <button id="next-image" class="absolute right-4 text-4xl font-thin z-10 transition-colors duration-300" style="color:var(--text-muted);background:none;border:none;cursor:pointer;" onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--text-muted)'">&rsaquo;</button>
    <div class="relative w-full h-full flex items-center justify-center">
        <img id="lightbox-image" src="" alt="Gallery image" class="max-w-[90vw] max-h-[90vh] object-contain">
    </div>
</div>

<!-- Coach Modals -->
<div id="dan-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <div>
                <h3 class="font-serif text-2xl font-bold" style="color:var(--text-primary)">Dan Reid</h3>
                <p class="text-xs tracking-wider uppercase mt-1 lang" style="color:var(--text-muted)" data-lang-en="Head Coach" data-lang-zh="總教練">Head Coach</p>
            </div>
            <button id="close-dan-modal" class="text-3xl" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">&times;</button>
        </header>
        <div class="p-6 overflow-auto">
            <p class="text-sm leading-relaxed lang" style="color:var(--text-muted)"
               data-lang-en="Coach Dan has been training Jiu Jitsu for 17 years and has actively competed throughout his career. Most recently winning the Marianas Pro in Taiwan at black belt. As well as a long and successful Jiu Jitsu career Dan also is an undefeated MMA fighter with a record of 5-0. Despite his competition success it is as a coach that he really shines, known for training some of the best combat sports athletes in the Country."
               data-lang-zh="Dan教練練習柔術已有17年，並在他的職業生涯中積極參賽。最近，他在台灣的Marianas Pro黑帶組比賽中獲勝。除了漫長而成功的柔術生涯外，Dan也是一位不敗的綜合格鬥選手，戰績為5勝0負。儘管他在比賽中取得了成功，但作為一名教練，他才真正大放異彩，以訓練國內一些最優秀的格鬥運動員而聞名。">Coach Dan has been training Jiu Jitsu for 17 years and has actively competed throughout his career. Most recently winning the Marianas Pro in Taiwan at black belt. Also an undefeated MMA fighter (5-0). Despite his competition success it is as a coach that he really shines, known for training some of the best combat sports athletes in the Country.</p>
            <div class="mt-6 grid grid-cols-3 gap-3">
                <img src="dan-comp.jpg" alt="Dan in action" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="dan-2.jpg" alt="Dan coaching" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="dan-3.jpg" alt="Dan with students" class="rounded-lg object-cover w-full h-full img-grayscale">
            </div>
        </div>
    </div>
</div>

<div id="steven-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <div>
                <h3 class="font-serif text-2xl font-bold" style="color:var(--text-primary)">Steven Lee</h3>
                <p class="text-xs tracking-wider uppercase mt-1 lang" style="color:var(--text-muted)" data-lang-en="Judo black belt / Jiu Jitsu blue belt" data-lang-zh="柔道黑帶 / 巴西柔術藍帶">Judo black belt / Jiu Jitsu blue belt</p>
            </div>
            <button id="close-steven-modal" class="text-3xl" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">&times;</button>
        </header>
        <div class="p-6 overflow-auto">
            <p class="text-sm leading-relaxed lang" style="color:var(--text-muted)"
               data-lang-en="Steven has been practicing judo for over a decade. After being introduced to it in junior high, he embarked on the path of a competitive athlete. Along this journey, he has won national championships and represented his country multiple times. For him, the most important aspect of judo is the etiquette it has taught him and the correct mindset it has instilled in him for facing life."
               data-lang-zh="義翔練習柔道已經十餘年。從國中開始接觸後，他便踏上了選手的這條路。在這條路上，他拿過全國賽的冠軍，也當過幾次國手。然而，對他而言最重要的還是柔道教會了他許多的禮儀，也帶給了他面對人生應有的正確心態。柔道講求「精力善用，自他共榮」，義翔希望可以把這句話的精神傳遞給來上他的課的小朋友們，不只健身也健心，讓身心一起成長。">Steven has been practicing judo for over a decade. He has won national championships and represented his country multiple times. For him, judo's most important aspect is the etiquette and mindset it instills — "Maximum Efficiency, Mutual Welfare and Benefit."</p>
            <div class="mt-6 grid grid-cols-3 gap-3">
                <img src="steven-comp.jpg" alt="Steven in action" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="steven-warm.jpg" alt="Steven coaching" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="steven3.jpg" alt="Steven with students" class="rounded-lg object-cover w-full h-full img-grayscale">
            </div>
        </div>
    </div>
</div>

<div id="xiaoniu-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <div>
                <h3 class="font-serif text-2xl font-bold" style="color:var(--text-primary)">Xiaoniu</h3>
                <p class="text-xs tracking-wider uppercase mt-1 lang" style="color:var(--text-muted)" data-lang-en="Wrestling Coach" data-lang-zh="摔跤教練">Wrestling Coach</p>
            </div>
            <button id="close-xiaoniu-modal" class="text-3xl" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">&times;</button>
        </header>
        <div class="p-6 overflow-auto">
            <p class="text-sm leading-relaxed lang" style="color:var(--text-muted)"
               data-lang-en="Coach Xiaoniu is a true Mixed Martial artist, having competed and won in many different styles. Xiaoniu is a 2 time national combat Jiu Jitsu Champion (earning a place in the national team) and runner up for national Jiu Jitsu championships. He is also an active MMA fighter as well as having competed in Kick boxing and Sanda. He is also Kaohsiung City wrestling champion and is known for his powerful takedowns."
               data-lang-zh="小牛教練是一位真正的綜合格鬥家，曾在多種不同風格的比賽中獲勝。小牛是兩屆全國搏擊柔術冠軍（並入選國家隊），也是全國柔術錦標賽的亞軍。他還是一名活躍的綜合格鬥選手，並曾參加過踢拳和散打比賽。他也是高雄市的摔跤冠軍，以其強力的摔法而聞名。">Coach Xiaoniu is a true Mixed Martial artist. A 2-time national combat Jiu Jitsu Champion, national team member, Kaohsiung City wrestling champion, and active MMA fighter known for his powerful takedowns.</p>
            <div class="mt-6 grid grid-cols-3 gap-3">
                <img src="xiaoniu-comp.jpg" alt="Xiaoniu in action" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="xiaoniu-comp2.jpg" alt="Xiaoniu coaching" class="rounded-lg object-cover w-full h-full img-grayscale">
                <img src="xiaoniu-comp3.jpg" alt="Xiaoniu with students" class="rounded-lg object-cover w-full h-full img-grayscale">
            </div>
        </div>
    </div>
</div>

<!-- Class Info Modals -->
<div id="youth-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <div>
                <h3 class="font-serif text-2xl font-bold lang" style="color:var(--text-primary)" data-lang-en="Youth Grapplers (5-8 yrs)" data-lang-zh="幼年擒抱者 (5-8 歲)">Youth Grapplers (5-8 yrs)</h3>
                <p class="text-xs tracking-wider uppercase mt-1 lang" style="color:var(--text-muted)" data-lang-en="Building Foundational Skills" data-lang-zh="建立基礎技能">Building Foundational Skills</p>
            </div>
            <button id="close-youth-modal" class="text-3xl" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">&times;</button>
        </header>
        <div class="p-6 overflow-auto">
            <p class="text-sm leading-relaxed lang" style="color:var(--text-muted)"
               data-lang-en="Our Youth Grapplers program is all about building a love for martial arts through fun and games. We focus on developing essential motor skills, balance, and coordination in a safe, playful environment. Children learn the very basics of Jiu Jitsu concepts like control and position, which builds their confidence and teaches them discipline and respect for their training partners and coaches."
               data-lang-zh="我們的幼年擒抱者課程旨在通過趣味和遊戲培養對武術的熱愛。我們專注於在安全、有趣的環境中發展基本的運動技能、平衡感和協調能力。孩子們學習柔術最基本的概念，如控制和位置，這有助於建立他們的自信心，並教導他們紀律以及對訓練夥伴和教練的尊重。">Our Youth Grapplers program is all about building a love for martial arts through fun and games. We focus on developing essential motor skills, balance, and coordination in a safe, playful environment.</p>
            <div class="mt-6 grid grid-cols-3 gap-3">
                <img src="https://placehold.co/400x400/141414/c9a84c?text=Fun+Games" alt="Youth class fun" class="rounded-lg object-cover w-full h-full">
                <img src="https://placehold.co/400x400/141414/c9a84c?text=Learning" alt="Youth class learning" class="rounded-lg object-cover w-full h-full">
                <img src="https://placehold.co/400x400/141414/c9a84c?text=Teamwork" alt="Youth class teamwork" class="rounded-lg object-cover w-full h-full">
            </div>
        </div>
    </div>
</div>

<div id="junior-modal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-80 p-4 hidden">
    <div class="rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col" style="background:var(--bg-card);border:1px solid var(--border)">
        <header class="flex items-center justify-between p-5" style="border-bottom:1px solid var(--border)">
            <div>
                <h3 class="font-serif text-2xl font-bold lang" style="color:var(--text-primary)" data-lang-en="Junior Grapplers (9-15 yrs)" data-lang-zh="少年擒抱者 (9-15 歲)">Junior Grapplers (9-15 yrs)</h3>
                <p class="text-xs tracking-wider uppercase mt-1 lang" style="color:var(--text-muted)" data-lang-en="Developing Advanced Techniques" data-lang-zh="發展高級技術">Developing Advanced Techniques</p>
            </div>
            <button id="close-junior-modal" class="text-3xl" style="color:var(--text-muted);background:none;border:none;cursor:pointer;">&times;</button>
        </header>
        <div class="p-6 overflow-auto">
            <p class="text-sm leading-relaxed lang" style="color:var(--text-muted)"
               data-lang-en="The Junior Grapplers class takes the foundational skills to the next level. In this program, students delve deeper into the techniques of BJJ, Judo, and Wrestling. We introduce controlled, live sparring (rolling) to help them apply what they've learned in a dynamic setting. This class strongly emphasizes sportsmanship, problem-solving under pressure, and building the resilience needed for competition and life."
               data-lang-zh="少年擒抱者課程將基礎技能提升到一個新的水平。在這個課程中，學生們將更深入地學習巴西柔術、柔道和摔跤的技術。我們引入了受控的實戰對打（滾動），幫助他們在動態的環境中應用所學。這個課程特別強調體育精神、在壓力下解決問題的能力，以及為比賽和生活建立所需的韌性。">The Junior Grapplers class takes the foundational skills to the next level — deeper BJJ, Judo, and Wrestling techniques with controlled live sparring. This class emphasizes sportsmanship, problem-solving under pressure, and the resilience needed for competition and life.</p>
            <div class="mt-6 grid grid-cols-3 gap-3">
                <img src="https://placehold.co/400x400/141414/8b5cf6?text=Technique" alt="Junior class technique" class="rounded-lg object-cover w-full h-full">
                <img src="https://placehold.co/400x400/141414/8b5cf6?text=Sparring" alt="Junior class sparring" class="rounded-lg object-cover w-full h-full">
                <img src="https://placehold.co/400x400/141414/8b5cf6?text=Focus" alt="Junior class focus" class="rounded-lg object-cover w-full h-full">
            </div>
        </div>
    </div>
</div>


<!-- ═══════════════════════════════ JAVASCRIPT ══════════════════════════════════ -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const currentLang = { value: 'en' };
        window.currentLang = currentLang;

        const langElements         = document.querySelectorAll('.lang');
        const langEnDesktop        = document.getElementById('lang-en-desktop');
        const langZhDesktop        = document.getElementById('lang-zh-desktop');
        const langEnMobile         = document.getElementById('lang-en-mobile');
        const langZhMobile         = document.getElementById('lang-zh-mobile');
        const viewMoreBtns         = document.querySelectorAll('.view-more-btn');
        const mobileMenuButton     = document.getElementById('mobile-menu-button');
        const mobileMenu           = document.getElementById('mobile-menu');
        const navLinks             = document.querySelectorAll('.nav-link');
        const contactForm          = document.getElementById('contact-form');
        const galleryGrid          = document.getElementById('gallery-grid');
        const galleryModal         = document.getElementById('gallery-modal');
        const lightboxImage        = document.getElementById('lightbox-image');
        const closeGalleryBtn      = document.getElementById('close-gallery-modal');
        const prevBtn              = document.getElementById('prev-image');
        const nextBtn              = document.getElementById('next-image');
        const pricingDisplayContainer = document.getElementById('pricing-display-container');
        const scheduleGridContainer   = document.getElementById('schedule-grid-container');
        const scheduleModalTitle      = document.getElementById('schedule-modal-title');
        const classCountText          = document.getElementById('class-count-text');
        const faqItems                = document.querySelectorAll('.faq-question');

        let allPlans = [];
        let allClasses = [];
        let currentPricingFilter  = { age: 'child', plan: '' };
        let currentScheduleFilter = { age: 'child' };
        let currentImageIndex = 0;
        const galleryImages = [
            { src: 'dan-comp.jpg',                                    alt: 'Head Coach Dan Reid competing in BJJ — Catch Jiu Jitsu Kaohsiung 高雄巴西柔術' },
            { src: 'Untitled-2.jpg',                                  alt: 'Kids BJJ class training at Catch Jiu Jitsu Kaohsiung 高雄兒童巴西柔術課程' },
            { src: '4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg',       alt: 'Youth grappling training session — Catch Jiu Jitsu Kaohsiung 高雄青少年柔術' },
            { src: '4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg',       alt: 'Junior BJJ students sparring at Catch Jiu Jitsu 高雄前金區兒童柔術' },
            { src: 'e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg',       alt: 'Kids martial arts class Kaohsiung — Brazilian Jiu Jitsu for children 高雄兒童武術' },
            { src: 'Untitled-1.jpg',                                  alt: 'Catch Jiu Jitsu Kaohsiung gym — BJJ classes for all ages 高雄巴西柔術道場' },
        ];

        window.recaptchaCompleted  = false;
        window.lastSubmissionTime  = 0;
        window.SUBMISSION_COOLDOWN = 30000;
        window.submissionAttempts  = 0;
        window.MAX_ATTEMPTS        = 5;

        // ── Language Switcher Styles ──────────────────────────
        function updateSwitcherStyles(lang) {
            const gold   = 'var(--gold)';
            const muted  = 'var(--text-muted)';
            langEnDesktop.style.color      = lang === 'en' ? gold : muted;
            langEnDesktop.style.fontWeight = lang === 'en' ? '700' : '400';
            langZhDesktop.style.color      = lang === 'zh' ? gold : muted;
            langZhDesktop.style.fontWeight = lang === 'zh' ? '700' : '400';
            langEnMobile.style.color       = lang === 'en' ? gold : muted;
            langEnMobile.style.fontWeight  = lang === 'en' ? '700' : '400';
            langZhMobile.style.color       = lang === 'zh' ? gold : muted;
            langZhMobile.style.fontWeight  = lang === 'zh' ? '700' : '400';
        }

        window.setLanguage = function setLanguage(lang) {
            currentLang.value = lang;
            langElements.forEach(el => {
                const text = el.getAttribute(`data-lang-${lang}`);
                if (text) el.innerHTML = text;
            });
            viewMoreBtns.forEach(btn => {
                const description = btn.parentElement.nextElementSibling;
                const key = description.classList.contains('hidden') ? `data-lang-${lang}` : `data-lang-${lang}-less`;
                btn.textContent = btn.getAttribute(key);
            });
            updateSwitcherStyles(lang);
            renderPricingUI();
            renderScheduleUI();
            renderClassCount();
            if (typeof renderReviewCards === 'function') renderReviewCards(lang);
        };

        // ── Pricing Render ────────────────────────────────────
        function renderPricingUI() {
            if (!allPlans.length) return;
            const pricingPlanSelector = document.getElementById('pricing-plan-selector');
            const targetAge = (currentPricingFilter.age || 'child').toLowerCase();
            let availablePlans = allPlans.filter(plan => (plan.category || '').trim().toLowerCase() === targetAge);

            if (!availablePlans.length) {
                pricingPlanSelector.innerHTML = '';
                pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-sm" style="color:var(--text-muted)">${currentLang.value === 'en' ? 'No plans available for this selection.' : '此選項沒有可用的方案。'}</div>`;
                return;
            }

            const uniquePlanGroups = [...new Set(availablePlans.map(p => p.plan_name))];
            if (!uniquePlanGroups.includes(currentPricingFilter.plan)) {
                currentPricingFilter.plan = uniquePlanGroups[0] || '';
            }

            pricingPlanSelector.innerHTML = uniquePlanGroups.map(planGroup => {
                const isActive    = planGroup === currentPricingFilter.plan;
                const planForName = availablePlans.find(p => p.plan_name === planGroup);
                const name        = currentLang.value === 'zh' ? (planForName?.plan_name_zh || planGroup) : planGroup;
                const activeStyle = `color:#0a0a0a;background:var(--gold);border:1px solid var(--gold);`;
                const inactiveStyle = `color:var(--text-muted);background:transparent;border:1px solid var(--border);`;
                return `<button type="button" data-plan="${planGroup}"
                    class="pricing-plan-btn px-4 py-2.5 text-xs font-medium tracking-wider uppercase rounded-md transition-all duration-300 cursor-pointer"
                    style="${isActive ? activeStyle : inactiveStyle}">${name}</button>`;
            }).join('');

                let selectedPlanOptions = availablePlans.filter(p => p.plan_name === currentPricingFilter.plan);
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
                const title     = currentLang.value === 'zh' ? (selectedPlanOptions[0].plan_name_zh || selectedPlanOptions[0].plan_name) : selectedPlanOptions[0].plan_name;
                const listItems = selectedPlanOptions.map(option => {
                    const description  = currentLang.value === 'zh' ? (option.description_zh || option.description) : option.description;
                    const isSpecial    = description.includes('!') || description.includes('！');
                    const specialStyle = isSpecial ? 'background:rgba(201,168,76,0.1);padding:0.5rem 0.75rem;border-radius:0.375rem;' : '';
                    const priceValue   = Number(option.price);
                    const formattedPrice = Number.isFinite(priceValue) ? priceValue.toLocaleString() : option.price;
                    return `<li class="flex justify-between items-center py-2" style="${specialStyle}border-bottom:1px solid var(--border)">
                                <span class="flex-grow pr-4 text-sm" style="color:var(--text-muted)">${description}</span>
                                <span class="font-semibold text-base whitespace-nowrap" style="color:var(--gold)">${formattedPrice}</span>
                            </li>`;
                }).join('');

                pricingDisplayContainer.innerHTML = `
                    <div class="pricing-plan-display p-6 mt-4">
                        <h3 class="font-serif text-xl font-bold" style="color:var(--text-primary)">${title}</h3>
                        <ul class="mt-4 space-y-1">${listItems}</ul>
                    </div>`;
            } else {
                pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-sm" style="color:var(--text-muted)">${currentLang.value === 'en' ? 'No plans available.' : '沒有可用的方案。'}</div>`;
            }

            document.querySelectorAll('.pricing-plan-btn').forEach(btn => btn.addEventListener('click', handlePricingPlanChange));
        }

        // ── Schedule Render ───────────────────────────────────
        function renderScheduleUI() {
            if (!allClasses.length) return;

            const titleText = currentScheduleFilter.age === 'child'
                ? (currentLang.value === 'en' ? "Children's Class Timetable" : "兒童課程時間表")
                : (currentLang.value === 'en' ? "Adults Class Timetable"    : "成人課程時間表");
            scheduleModalTitle.textContent = titleText;

            let filteredClasses = [];
            if (currentScheduleFilter.age === 'child') {
                filteredClasses = allClasses.filter(c => {
                    const av = (c.age || '').toString().trim().toLowerCase();
                    if (av === 'child' || av === 'children' || av === 'kids') return true;
                    if (av === 'adult' || av === 'adults') return false;
                    if (!av) { const n = c.name.toLowerCase(); return n.includes('kids') || n.includes('children') || n.includes('youth') || n.includes('junior'); }
                    return false;
                });
            } else {
                filteredClasses = allClasses.filter(c => {
                    const av = (c.age || '').toString().trim().toLowerCase();
                    if (av === 'adult' || av === 'adults') return true;
                    if (av === 'child' || av === 'children' || av === 'kids') return false;
                    if (!av) { const n = c.name.toLowerCase(); return n.includes('adult') || n.includes('judo') || n.includes('bjj') || n.includes('no-gi') || n.includes('no gi') || n.includes('girls fitness') || n.includes('10 class pass'); }
                    return false;
                });
            }

            const daysOfWeek   = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
            const classesByDay = daysOfWeek.reduce((acc, day) => {
                acc[day] = filteredClasses.filter(c => c.day_of_week === day).sort((a,b) => a.start_time.localeCompare(b.start_time));
                return acc;
            }, {});

            // Dark-theme class card colors
            const getClassCardColor = (className) => {
                const n = className.toLowerCase();
                if (n.includes('wrestling'))                      return 'border-l-2 border-yellow-400/50 bg-yellow-900/20';
                if (n.includes('judo'))                           return 'border-l-2 border-emerald-400/50 bg-emerald-900/20';
                if (n.includes('no-gi') || n.includes('no gi'))  return 'border-l-2 border-purple-400/50 bg-purple-900/20';
                if (n.includes('comp'))                           return 'border-l-2 border-red-400/50 bg-red-900/20';
                if (n.includes('bjj') || n.includes('beginners')) return 'border-l-2 border-blue-400/50 bg-blue-900/20';
                return 'border-l-2 border-gray-500/50 bg-white/5';
            };

            const dayTranslations = { en: daysOfWeek, zh: ['星期一','星期二','星期三','星期四','星期五','星期六','星期日'] };

            scheduleGridContainer.innerHTML = `
                <div class="grid grid-cols-1 md:grid-cols-7 gap-1">
                    ${daysOfWeek.map((day, i) => `
                        <div style="border-right:1px solid var(--border);padding:0.5rem">
                            <div class="font-semibold text-center text-xs tracking-wider uppercase py-2" style="color:var(--gold);border-bottom:1px solid var(--border)">${dayTranslations[currentLang.value][i]}</div>
                            <div class="space-y-2 mt-2">
                                ${classesByDay[day].length > 0
                                    ? classesByDay[day].map(c => `
                                        <div class="${getClassCardColor(c.name)} p-2 rounded-md text-xs">
                                            <p class="font-semibold" style="color:var(--text-primary)">${currentLang.value === 'zh' ? c.name_zh : c.name}</p>
                                            <p style="color:var(--text-muted)">${c.start_time} – ${c.end_time}</p>
                                        </div>`).join('')
                                    : `<div class="text-center text-xs py-4" style="color:var(--text-dim)">${currentLang.value === 'en' ? 'No classes' : '沒有課程'}</div>`
                                }
                            </div>
                        </div>`).join('')}
                </div>`;
        }

        // ── Class Count ───────────────────────────────────────
        function renderClassCount() {
            if (!allClasses.length) return;
            const childrenClasses = allClasses.filter(c => {
                const av = (c.age || '').toString().trim().toLowerCase();
                if (av === 'child' || av === 'children' || av === 'kids') return true;
                if (av === 'adult' || av === 'adults') return false;
                if (!av) { const n = c.name.toLowerCase(); return n.includes('kids') || n.includes('children') || n.includes('youth') || n.includes('junior'); }
                return false;
            }).length;
            const adultClasses = allClasses.filter(c => {
                const av = (c.age || '').toString().trim().toLowerCase();
                if (av === 'adult' || av === 'adults') return true;
                if (av === 'child' || av === 'children' || av === 'kids') return false;
                if (!av) { const n = c.name.toLowerCase(); return n.includes('adult') || n.includes('judo') || n.includes('bjj') || n.includes('no-gi') || n.includes('no gi') || n.includes('girls fitness') || n.includes('10 class pass'); }
                return false;
            }).length;
            const totalClasses = childrenClasses + adultClasses;

            const parentContainer = classCountText.parentNode;
            parentContainer.querySelectorAll('p.class-count-sub').forEach(el => el.remove());

            if (currentLang.value === 'en') {
                classCountText.innerHTML = `${totalClasses} Classes Every Week!`;
                const sub = document.createElement('p');
                sub.className = 'class-count-sub text-sm mt-2';
                sub.style.color = 'var(--text-muted)';
                sub.textContent = `${adultClasses} for Adults · ${childrenClasses} for Children`;
                classCountText.after(sub);
            } else {
                classCountText.innerHTML = `每週 ${totalClasses} 堂課！`;
                const sub = document.createElement('p');
                sub.className = 'class-count-sub text-sm mt-2';
                sub.style.color = 'var(--text-muted)';
                sub.textContent = `成人 ${adultClasses} 堂 · 兒童 ${childrenClasses} 堂`;
                classCountText.after(sub);
            }
        }

        // ── Pricing event handlers ────────────────────────────
        function handlePricingAgeChange(e) {
            const btn = e.currentTarget;
            currentPricingFilter.age = btn.dataset.age;
            document.querySelectorAll('.pricing-age-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color      = 'var(--text-muted)';
            });
            btn.style.background = 'var(--gold)';
            btn.style.color      = '#0a0a0a';
            renderPricingUI();
        }

        function handlePricingPlanChange(e) {
            currentPricingFilter.plan = e.currentTarget.dataset.plan;
            renderPricingUI();
        }

        function handleScheduleAgeChange(e) {
            const btn = e.currentTarget;
            currentScheduleFilter.age = btn.dataset.age;
            document.querySelectorAll('.schedule-age-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color      = 'var(--text-muted)';
            });
            btn.style.background = 'var(--gold)';
            btn.style.color      = '#0a0a0a';
            renderScheduleUI();
        }

        // ── Data Fetch ────────────────────────────────────────
        // Use the current page's own URL so the API works regardless of filename
        const API_BASE = window.location.pathname;

        async function initializeDynamicContent() {
            pricingDisplayContainer.innerHTML = `<div class="text-center p-8 text-sm" style="color:var(--text-muted)">${currentLang.value === 'en' ? 'Loading pricing...' : '正在加載價格...'}</div>`;
            scheduleGridContainer.innerHTML   = `<div class="text-center p-8 text-sm" style="color:var(--text-muted)">${currentLang.value === 'en' ? 'Loading schedule...' : '正在加載課表...'}</div>`;
            try {
                const [plansRes, classesRes] = await Promise.all([
                    fetch(`${API_BASE}?api=get_plans`),
                    fetch(`${API_BASE}?api=get_classes`)
                ]);
                allPlans   = await plansRes.json();
                allClasses = await classesRes.json();
                setLanguage(currentLang.value);
            } catch (err) {
                console.error('Failed to fetch dynamic data:', err);
                pricingDisplayContainer.innerHTML = `<p class="text-center p-8 text-sm" style="color:#ef4444">${currentLang.value === 'en' ? 'Error: Could not load pricing options.' : '錯誤：無法加載價格選項。'}</p>`;
                scheduleGridContainer.innerHTML   = `<p class="text-center p-8 text-sm" style="color:#ef4444">${currentLang.value === 'en' ? 'Error: Could not load the schedule.' : '錯誤：無法加載課表。'}</p>`;
            }
        }

        // ── Language Listeners ────────────────────────────────
        langEnDesktop.addEventListener('click', () => setLanguage('en'));
        langZhDesktop.addEventListener('click', () => setLanguage('zh'));
        langEnMobile.addEventListener('click',  () => setLanguage('en'));
        langZhMobile.addEventListener('click',  () => setLanguage('zh'));

        // ── Mobile Menu ───────────────────────────────────────
        mobileMenuButton.addEventListener('click', () => mobileMenu.classList.toggle('hidden'));
        navLinks.forEach(link => link.addEventListener('click', () => mobileMenu.classList.add('hidden')));

        // ── Modal Setup ───────────────────────────────────────
        function setupModal(openBtnIds, closeBtnId, modalId) {
            const openBtns = openBtnIds.map(id => document.getElementById(id)).filter(Boolean);
            const closeBtn = document.getElementById(closeBtnId);
            const modal    = document.getElementById(modalId);
            if (!openBtns.length || !closeBtn || !modal) return;

            const openModal = () => {
                mobileMenu.classList.add('hidden');
                modal.classList.remove('hidden');
                setLanguage(currentLang.value);
                if (modalId === 'contact-modal') {
                    const lf = document.getElementById('user-language');
                    if (lf) lf.value = currentLang.value;
                    window.recaptchaCompleted    = false;
                    window.submissionAttempts    = 0;
                    document.getElementById('csrf-token').value = window.generateCSRFToken();
                    document.getElementById('recaptcha-error').classList.add('hidden');
                    document.getElementById('form-status').classList.add('hidden');
                    setupRealTimeValidation();
                    setTimeout(() => {
                        if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                        updateSubmitButtonState();
                    }, 500);
                }
            };
            const closeModal = () => modal.classList.add('hidden');

            openBtns.forEach(btn => btn.addEventListener('click', openModal));
            closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
        }

        setupModal(['open-schedule-modal', 'open-schedule-modal-hero', 'open-schedule-modal-nav', 'open-schedule-modal-mobile'], 'close-schedule-modal', 'schedule-modal');
        setupModal(['open-contact-modal-top', 'open-contact-modal-bottom'], 'close-contact-modal', 'contact-modal');
        setupModal(['open-dan-modal'],    'close-dan-modal',    'dan-modal');
        setupModal(['open-steven-modal'], 'close-steven-modal', 'steven-modal');
        setupModal(['open-xiaoniu-modal'],'close-xiaoniu-modal','xiaoniu-modal');
        setupModal(['open-youth-modal'],  'close-youth-modal',  'youth-modal');
        setupModal(['open-junior-modal'], 'close-junior-modal', 'junior-modal');

        // ── Accordions ────────────────────────────────────────
        viewMoreBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const desc = btn.parentElement.nextElementSibling;
                desc.classList.toggle('hidden');
                setLanguage(currentLang.value);
            });
        });

        faqItems.forEach(item => {
            item.addEventListener('click', () => {
                const answer = item.nextElementSibling;
                const icon   = item.querySelector('.faq-icon');
                answer.classList.toggle('open');
                icon.classList.toggle('rotate');
            });
        });

        // ── Form Validation ───────────────────────────────────
        function setupRealTimeValidation() {
            const inputs = contactForm.querySelectorAll('input[required], input[pattern]');
            inputs.forEach(input => {
                input.addEventListener('blur',  () => validateField(input));
                input.addEventListener('input', () => clearFieldValidation(input));
            });
        }

        function validateField(field) {
            const value = field.value.trim();
            let isValid = true;
            let errorMessage = '';
            field.classList.remove('form-input-error', 'form-input-success');
            switch(field.name) {
                case 'name':
                    if (value.length < 2 || value.length > 50 || !/^[A-Za-z\s\u4e00-\u9fff]+$/.test(value)) {
                        isValid = false; errorMessage = 'Name must be 2-50 letters and spaces only.';
                    } break;
                case 'age':
                    const age = parseInt(value);
                    if (isNaN(age) || age < 3 || age > 100) { isValid = false; errorMessage = 'Age must be between 3 and 100.'; }
                    break;
                case 'phone':
                    if (!/^[\+]?[0-9\s\-\(\)]{8,20}$/.test(value)) { isValid = false; errorMessage = 'Please enter a valid phone number.'; }
                    break;
                case 'email':
                    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(value)) { isValid = false; errorMessage = 'Please enter a valid email address.'; }
                    break;
                case 'line_id':
                    if (value && !/^[A-Za-z0-9_]+$/.test(value)) { isValid = false; errorMessage = 'Line ID: letters, numbers, and underscores only.'; }
                    break;
            }
            if (isValid && value) { field.classList.add('form-input-success'); }
            else if (!isValid)    { field.classList.add('form-input-error'); showFieldError(field, errorMessage); }
        }

        function clearFieldValidation(field) {
            field.classList.remove('form-input-error', 'form-input-success');
            hideFieldError(field);
        }
        function showFieldError(field, msg) {
            hideFieldError(field);
            const div = document.createElement('div');
            div.className = 'text-xs mt-1 field-error';
            div.style.color = '#ef4444';
            div.textContent = msg;
            field.parentNode.appendChild(div);
        }
        function hideFieldError(field) {
            const e = field.parentNode.querySelector('.field-error');
            if (e) e.remove();
        }

        function validateFormData(formData) {
            if (formData.get('website')) throw new Error('Invalid form submission detected.');
            const name = formData.get('name').trim();
            if (name.length < 2 || name.length > 50 || !/^[A-Za-z\s\u4e00-\u9fff]+$/.test(name)) throw new Error('Please enter a valid name.');
            const age = parseInt(formData.get('age'));
            if (isNaN(age) || age < 3 || age > 100) throw new Error('Please enter a valid age between 3 and 100.');
            const phone = formData.get('phone').trim();
            if (!/^[\+]?[0-9\s\-\(\)]{8,20}$/.test(phone)) throw new Error('Please enter a valid phone number.');
            const email = formData.get('email').trim();
            if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(email)) throw new Error('Please enter a valid email address.');
            const lineId = formData.get('line_id').trim();
            if (lineId && !/^[A-Za-z0-9_]+$/.test(lineId)) throw new Error('Line ID can contain letters, numbers, and underscores only.');
            return true;
        }

        function checkRateLimit() {
            const now = Date.now();
            if (now - window.lastSubmissionTime < window.SUBMISSION_COOLDOWN) {
                const r = Math.ceil((window.SUBMISSION_COOLDOWN - (now - window.lastSubmissionTime)) / 1000);
                throw new Error(`Please wait ${r} seconds before submitting another request.`);
            }
            return true;
        }

        // ── Contact Form Submit ───────────────────────────────
        if (!contactForm) { console.error('contact-form not found'); }
        contactForm && contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            try {
                if (!window.recaptchaCompleted) {
                    if (typeof grecaptcha !== 'undefined') {
                        const r = grecaptcha.getResponse();
                        if (r) { window.recaptchaCompleted = true; }
                        else   { showFormStatus('Please complete the reCAPTCHA verification.', 'error'); return; }
                    } else { showFormStatus('Please complete the reCAPTCHA verification.', 'error'); return; }
                }
                checkRateLimit();
                if (window.submissionAttempts >= window.MAX_ATTEMPTS) { showFormStatus('Too many submission attempts. Please try again later.', 'error'); return; }
                const formData = new FormData(contactForm);
                validateFormData(formData);
                formData.set('csrf_token', document.getElementById('csrf-token').value);
                const submitBtn  = contactForm.querySelector('button[type="submit"]');
                const origText   = submitBtn.textContent;
                submitBtn.textContent = currentLang.value === 'en' ? 'Sending...' : '發送中...';
                submitBtn.disabled    = true;
                fetch('free_trial_handler.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            showFormStatus('Thank you! Your free trial request has been submitted successfully. We will contact you soon.', 'success');
                            contactForm.reset();
                            grecaptcha.reset();
                            window.recaptchaCompleted = false;
                            updateSubmitButtonState();
                            window.lastSubmissionTime = Date.now();
                            window.submissionAttempts++;
                            setTimeout(() => document.getElementById('form-status').classList.add('hidden'), 8000);
                        } else { showFormStatus(data.message || 'An error occurred. Please try again.', 'error'); }
                    })
                    .catch(err => {
                        showFormStatus(`Sorry, there was an error: ${err.message}`, 'error');
                        window.submissionAttempts++;
                        grecaptcha.reset();
                        window.recaptchaCompleted = false;
                        updateSubmitButtonState();
                    })
                    .finally(() => { submitBtn.textContent = origText; updateSubmitButtonState(); });
            } catch (err) { showFormStatus(err.message, 'error'); }
        });

        function showFormStatus(message, type) {
            const el  = document.getElementById('form-status');
            const msg = document.getElementById('form-status-message');
            msg.textContent = message;
            msg.style.color = type === 'success' ? '#10b981' : '#ef4444';
            el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 5000);
        }

        // ── Gallery ───────────────────────────────────────────
        galleryImages.forEach((item, index) => {
            const wrap = document.createElement('div');
            wrap.className = 'cursor-pointer overflow-hidden rounded-xl';
            wrap.style.cssText = 'border:1px solid var(--border);transition:border-color 0.4s ease;aspect-ratio:1';
            wrap.onmouseover = () => wrap.style.borderColor = 'rgba(201,168,76,0.35)';
            wrap.onmouseout  = () => wrap.style.borderColor = 'var(--border)';
            const img = document.createElement('img');
            img.src   = item.src;
            img.alt   = item.alt;
            img.className   = 'w-full h-full object-cover gallery-img';
            img.dataset.index = index;
            img.onerror = function() { this.onerror=null; this.src='https://placehold.co/400x400/141414/333333?text=Image'; };
            wrap.appendChild(img);
            galleryGrid.appendChild(wrap);
        });

        function showImage(index) {
            currentImageIndex     = index;
            lightboxImage.src     = galleryImages[currentImageIndex].src;
            lightboxImage.alt     = galleryImages[currentImageIndex].alt;
            galleryModal.classList.remove('hidden');
        }

        galleryGrid.addEventListener('click', e => { if (e.target.tagName === 'IMG') showImage(parseInt(e.target.dataset.index)); });
        closeGalleryBtn.addEventListener('click', () => galleryModal.classList.add('hidden'));
        prevBtn.addEventListener('click', () => { currentImageIndex = (currentImageIndex > 0) ? currentImageIndex - 1 : galleryImages.length - 1; lightboxImage.src = galleryImages[currentImageIndex].src; lightboxImage.alt = galleryImages[currentImageIndex].alt; });
        nextBtn.addEventListener('click', () => { currentImageIndex = (currentImageIndex < galleryImages.length - 1) ? currentImageIndex + 1 : 0; lightboxImage.src = galleryImages[currentImageIndex].src; lightboxImage.alt = galleryImages[currentImageIndex].alt; });
        galleryModal.addEventListener('click', e => { if (e.target === galleryModal) galleryModal.classList.add('hidden'); });

        // ── Pricing / Schedule filter buttons ─────────────────
        document.querySelectorAll('.pricing-age-btn').forEach(btn  => btn.addEventListener('click', handlePricingAgeChange));
        document.querySelectorAll('.schedule-age-btn').forEach(btn => btn.addEventListener('click', handleScheduleAgeChange));

        // ── Scroll Reveal ─────────────────────────────────────
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

        // ── Init ──────────────────────────────────────────────
        document.getElementById('current-year').textContent = new Date().getFullYear();
        const userLang = navigator.language || navigator.userLanguage;
        currentLang.value = userLang.startsWith('zh') ? 'zh' : 'en';
        document.getElementById('csrf-token').value = window.generateCSRFToken();
        updateSubmitButtonState();
        window.checkRecaptchaReady();
        initializeDynamicContent();
    });

    // ── Global functions (reCAPTCHA callbacks) ────────────────
    window.generateCSRFToken = function() {
        return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
    };

    window.checkRecaptchaReady = function() {
        if (typeof grecaptcha !== 'undefined' && grecaptcha.ready) {
            grecaptcha.ready(() => {
                const modal = document.getElementById('contact-modal');
                if (modal && !modal.classList.contains('hidden')) updateSubmitButtonState();
            });
        } else { setTimeout(window.checkRecaptchaReady, 1000); }
    };

    window.updateSubmitButtonState = function() {
        const btn = document.getElementById('submit-btn');
        if (!btn) return;
        if (window.recaptchaCompleted && window.submissionAttempts < window.MAX_ATTEMPTS) {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor  = 'pointer';
        } else {
            btn.disabled = true;
            btn.style.opacity = '0.45';
            btn.style.cursor  = 'not-allowed';
        }
    };

    window.onRecaptchaSuccess = function() {
        window.recaptchaCompleted = true;
        const el = document.getElementById('recaptcha-error');
        if (el) el.classList.add('hidden');
        updateSubmitButtonState();
    };

    window.onRecaptchaExpired = function() {
        window.recaptchaCompleted = false;
        const el = document.getElementById('recaptcha-error');
        if (el) el.classList.remove('hidden');
        updateSubmitButtonState();
    };
</script>

<!-- Google Reviews Widget -->
<script>
    window.cjjReviewsData = null;
    const CJK_REGEX = /[\u3000-\u9fff\uf900-\ufaff\ufe30-\ufe4f]/;
    function isChineseReview(text) { return CJK_REGEX.test(text); }

    function renderReviewCards(lang) {
        if (!window.cjjReviewsData) return;
        const { rating, user_ratings_total, reviews } = window.cjjReviewsData;
        const aggregateEl = document.getElementById('cjj-aggregate');
        const grid        = document.getElementById('cjj-reviews-grid');

        if (lang === 'zh') {
            aggregateEl.innerHTML = `<strong style="color:var(--text-primary)">${rating.toFixed(1)}</strong> <span style="color:var(--gold)">★★★★★</span> 滿分 5 分，共 <strong style="color:var(--text-primary)">${user_ratings_total}</strong> 則 Google 評論`;
        } else {
            aggregateEl.innerHTML = `<strong style="color:var(--text-primary)">${rating.toFixed(1)}</strong> <span style="color:var(--gold)">★★★★★</span> out of 5 based on <strong style="color:var(--text-primary)">${user_ratings_total}</strong> Google Reviews`;
        }

        const filtered = reviews.filter(r => r.rating >= 4 && (lang === 'zh' ? isChineseReview(r.text) : !isChineseReview(r.text)));
        const topReviews = filtered.length > 0 ? filtered : reviews.filter(r => r.rating >= 4);

        grid.innerHTML = '';
        topReviews.forEach(review => {
            const filled  = '★'.repeat(review.rating);
            const empty   = '☆'.repeat(5 - review.rating);
            const initial = encodeURIComponent(review.author_name.charAt(0).toUpperCase());
            grid.insertAdjacentHTML('beforeend', `
                <div class="cjj-review-card glass-card p-5" style="border:1px solid var(--border)">
                    <div class="flex items-center mb-4">
                        <img class="w-10 h-10 rounded-full mr-3 object-cover flex-shrink-0 img-grayscale"
                             src="${review.profile_photo_url}"
                             alt="${review.author_name}"
                             loading="lazy"
                             onerror="this.src='https://placehold.co/48x48/1a1a1a/c9a84c?text=${initial}'">
                        <div>
                            <h4 class="font-semibold text-sm" style="color:var(--text-primary)">${review.author_name}</h4>
                            <span style="color:var(--gold);font-size:0.85rem;letter-spacing:0.05em">${filled}${empty}</span>
                        </div>
                    </div>
                    <p class="cjj-review-text text-xs leading-relaxed" style="color:var(--text-muted)">${review.text}</p>
                    <span class="mt-3 block text-xs" style="color:var(--text-dim)">${review.relative_time_description}</span>
                </div>`);
        });
    }

    function renderGoogleReviews() {
        const placeId  = "ChIJlzDMkA4FbjQRh9bo-rH4_1A";
        const dummyDiv = document.createElement('div');
        const service  = new google.maps.places.PlacesService(dummyDiv);
        service.getDetails({ placeId, fields: ['name','rating','reviews','user_ratings_total'] }, (place, status) => {
            const aggregateEl = document.getElementById('cjj-aggregate');
            if (status === google.maps.places.PlacesServiceStatus.OK && place.reviews) {
                window.cjjReviewsData = { rating: place.rating, user_ratings_total: place.user_ratings_total, reviews: place.reviews };
                renderReviewCards(window.currentLang ? window.currentLang.value : 'en');
            } else {
                aggregateEl.innerHTML = `<span style="color:var(--text-muted)">${window.currentLang && window.currentLang.value === 'zh' ? '目前無法載入評論。' : 'Could not load reviews at this time.'}</span>`;
            }
        });
    }
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBv57iaT2fK57-1mTZ70uBpq4EH-8blmU0&libraries=places&callback=renderGoogleReviews"></script>

</body>
</html>
