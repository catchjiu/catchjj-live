<?php
declare(strict_types=1);

/**
 * Adult Grapplers (16+) — conversion landing page
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'en';
$grapplersProgram = 'adult';
$canonicalPath = '/adult-grapplers.php';
$pageUrl = SITE_URL . $canonicalPath;
$altZh = SITE_URL . '/adult-grapplers-zh.php';

$adultScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'adult', false)
    : grapplers_schedule_fallback('adult', false);

$pageTitle = 'Adult Grapplers (16+) | BJJ for Beginners & Competitors | Catch Jiu Jitsu Kaohsiung';
$pageDescription = 'Brazilian Jiu-Jitsu for adults 16+ in Kaohsiung — beginner-friendly fundamentals, competition team depth, and BJJ + Judo + Wrestling under one roof. Book a free trial.';
$ogImage = SITE_URL . '/dan-2.jpg';

// ── JSON-LD @graph (Course, Person, BreadcrumbList, ImageObject, WebPage) ───
$addr = BUSINESS_ADDRESS;
$danImageUrl = SITE_URL . '/IMG_8762.jpg';
$stevenImageUrl = SITE_URL . '/steven%20(1).jpg';
$charlesImageUrl = SITE_URL . '/charles.jpg';
$heroImageUrl = $ogImage;

$schemaGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => SITE_URL . '/#website',
            'name' => SITE_NAME,
            'url' => SITE_URL,
            'logo' => SITE_URL . '/logo.png',
        ],
        [
            '@type' => 'WebPage',
            '@id' => $pageUrl . '#webpage',
            'url' => $pageUrl,
            'name' => $pageTitle,
            'description' => $pageDescription,
            'isPartOf' => ['@id' => SITE_URL . '/#website'],
            'breadcrumb' => ['@id' => $pageUrl . '#breadcrumb'],
            'primaryImageOfPage' => ['@id' => $heroImageUrl . '#hero'],
            'about' => ['@id' => $pageUrl . '#course'],
            'inLanguage' => 'en',
        ],
        [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => SITE_URL . '/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Adult Grapplers (16+)',
                    'item' => $pageUrl,
                ],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => 'Adult Grapplers — Brazilian Jiu-Jitsu (Ages 16+)',
            'description' => 'Brazilian Jiu-Jitsu for adults at Catch Jiu Jitsu in Kaohsiung — fundamentals for beginners, competition depth for athletes, and integrated Judo and Wrestling training.',
            'provider' => [
                '@type' => 'SportsActivityLocation',
                '@id' => SITE_URL . '/#gym',
                'name' => SITE_NAME,
                'url' => SITE_URL,
                'telephone' => BUSINESS_PHONE,
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $addr['streetAddress'],
                    'addressLocality' => $addr['addressLocality'],
                    'addressRegion' => $addr['addressRegion'],
                    'postalCode' => $addr['postalCode'],
                    'addressCountry' => $addr['addressCountry'],
                ],
            ],
            'educationalLevel' => 'Beginner to advanced (ages 16+)',
            'teaches' => [
                'Brazilian Jiu-Jitsu fundamentals and live training',
                'Judo throws and standing grappling',
                'Wrestling takedowns and control',
                'Competition preparation and sportsmanship',
            ],
            'offers' => [
                '@type' => 'Offer',
                'category' => 'Membership',
                'priceCurrency' => 'TWD',
                'availability' => 'https://schema.org/InStock',
                'url' => $pageUrl,
            ],
            'hasCourseInstance' => [
                '@type' => 'CourseInstance',
                'courseWorkload' => 'PT90M',
                'inLanguage' => ['en', 'zh-Hant'],
                'location' => [
                    '@type' => 'Place',
                    'name' => SITE_NAME,
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $addr['streetAddress'],
                        'addressLocality' => $addr['addressLocality'],
                        'addressRegion' => $addr['addressRegion'],
                        'postalCode' => $addr['postalCode'],
                        'addressCountry' => $addr['addressCountry'],
                    ],
                ],
            ],
            'instructor' => [
                ['@id' => $pageUrl . '#dan-reid'],
                ['@id' => $pageUrl . '#steven'],
                ['@id' => $pageUrl . '#charles'],
            ],
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#dan-reid',
            'name' => 'Daniel Reid',
            'alternateName' => 'Dan Reid',
            'jobTitle' => 'Head Instructor',
            'image' => ['@id' => $danImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => ['Brazilian Jiu-Jitsu', 'Judo', 'MMA', 'Competition coaching'],
            'award' => [
                'Marianas Pro Taiwan — Black Belt Champion',
                'Undefeated professional MMA record (5-0)',
            ],
            'description' => 'Head coach at Catch Jiu Jitsu with almost 20 years on the mats — Marianas Pro black belt champion, undefeated professional MMA fighter, and coach to some of Taiwan\'s top combat sports athletes.',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#steven',
            'name' => 'Steven Lee',
            'jobTitle' => 'Judo Coach',
            'image' => ['@id' => $stevenImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Judo',
                'Brazilian Jiu-Jitsu',
                'Standing grappling',
                'Competition etiquette',
            ],
            'description' => 'Judo black belt and BJJ blue belt at Catch Jiu Jitsu — national champion, international competitor, and coach who emphasizes maximum efficiency and mutual welfare on and off the mat.',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#charles',
            'name' => 'Charles',
            'jobTitle' => 'Assistant Coach',
            'image' => ['@id' => $charlesImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                'Guard play',
                'Guard passing',
                'Competition strategy',
            ],
            'description' => 'Assistant coach at Catch Jiu Jitsu — national games runner-up, ASJJF open weight class champion, and well-rounded grappler specializing in modern guard and passing.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => 'Adult BJJ class at Catch Jiu Jitsu Kaohsiung',
            'description' => 'Adults training Brazilian Jiu-Jitsu at Catch Jiu Jitsu in Kaohsiung, Taiwan.',
            'caption' => 'Adult Grapplers at Catch Jiu Jitsu Kaohsiung',
            'representativeOfPage' => true,
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $danImageUrl . '#portrait',
            'url' => $danImageUrl,
            'contentUrl' => $danImageUrl,
            'name' => 'Dan Reid — Head Coach Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional head coach portrait — 3rd degree BJJ black belt and Judo black belt.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $stevenImageUrl . '#portrait',
            'url' => $stevenImageUrl,
            'contentUrl' => $stevenImageUrl,
            'name' => 'Steven Lee — Judo Coach Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional portrait — Judo black belt and standing grappling coach.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $charlesImageUrl . '#portrait',
            'url' => $charlesImageUrl,
            'contentUrl' => $charlesImageUrl,
            'name' => 'Charles — Assistant Coach Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional portrait — guard and guard-passing specialist.',
        ],
        [
            '@type' => 'LocalBusiness',
            '@id' => $pageUrl . '#local',
            'name' => SITE_NAME,
            'url' => SITE_URL,
            'telephone' => BUSINESS_PHONE,
            'priceRange' => '$$',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $addr['streetAddress'],
                'addressLocality' => $addr['addressLocality'],
                'addressRegion' => $addr['addressRegion'],
                'postalCode' => $addr['postalCode'],
                'addressCountry' => $addr['addressCountry'],
            ],
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => BUSINESS_GEO['latitude'],
                'longitude' => BUSINESS_GEO['longitude'],
            ],
            'openingHoursSpecification' => [
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                    'opens' => '10:00',
                    'closes' => '21:00',
                ],
                [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Saturday', 'Sunday'],
                    'opens' => '10:00',
                    'closes' => '18:00',
                ],
            ],
            'parentOrganization' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => SITE_URL],
        ],
    ],
];

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW" href="<?php echo htmlspecialchars($altZh, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="adult BJJ Kaohsiung, Brazilian Jiu Jitsu beginners Taiwan, Catch Jiu Jitsu, 高雄成人巴西柔術, BJJ 16+">
    <?php outputSEOTags($pageTitle, $pageDescription, $ogImage, $pageUrl); ?>
    <script type="application/ld+json"><?php echo json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); ?></script>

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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <?php require_once __DIR__ . '/includes/marketing_hero_carousel_styles.php'; ?>
    <?php require_once __DIR__ . '/includes/marketing_heading_styles.php'; ?>
    <link rel="icon" href="/favicon.png" type="image/png">
    <style>
        * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; padding-top: 80px; background: #08080a; color: #cbd5e1; }
        .text-gradient {
            background-clip: text; -webkit-background-clip: text; color: transparent;
            background-image: linear-gradient(to right, #a78bfa, #6366f1, #c4b5fd);
        }
        .cjj-panel {
            background: #121216;
            border: 1px solid rgba(255,255,255,0.06);
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.45);
        }
        .cjj-panel:hover { border-color: rgba(255,255,255,0.1); }
        details.youth-faq summary::-webkit-details-marker { display: none; }
        details.youth-faq summary { list-style: none; }
        details.youth-faq .faq-plus { transition: transform 0.25s ease; }
        details.youth-faq[open] .faq-plus { transform: rotate(45deg); }
    </style>
</head>
<body class="grapplers-page bg-[#08080a] text-slate-200 antialiased">
<?php
$grapplersNavLang = 'en';
$grapplersNavActive = 'adult';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = 'dan-2.jpg';
$grapplersHeroImageAlt = 'Adults training Brazilian Jiu-Jitsu at Catch Jiu Jitsu Kaohsiung — fundamentals, sparring, and competition team';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Adult+BJJ';
$grapplersHeroEyebrow = 'Adult Grapplers · Ages 16+';
$grapplersHeroTitleHtml = 'Build Real Skill. <span class="text-gradient">No experience required.</span>';
$grapplersHeroDescription = 'Brazilian Jiu-Jitsu for beginners and competitors in Kaohsiung. Constraints-led teaching, a tap-first culture, and coaches who\'ve trained at the highest levels in Taiwan.';
$grapplersHeroCtaSecondary = 'See how we teach';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY ADULT (16+) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">Why adults choose Catch</h2>
                <p class="mt-4 text-slate-400 text-lg">Whether you are brand new, returning after a break, or chasing medals — you get structure, great partners, and coaches who have competed at the highest levels in Taiwan.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <!-- LENA: Beginners & Culture -->
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For first-timers</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">No prior martial arts required. Many members started in their twenties, thirties, and beyond. Our classes build real skill and confidence before sparring — you never feel thrown into the deep end.</p>
                    <p class="text-slate-400 text-xs">Culture matters: tap early, train hard, respect partners. The room stays technical and welcoming.</p>
                </div>

                <!-- SASHA: Fitness & Community -->
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For transformation seekers</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Members report: stronger bodies, better sleep, sharper focus, and genuine friendships. BJJ builds both fitness and mental resilience — the kind that lasts beyond the mat.</p>
                    <p class="text-slate-400 text-xs">Many adult members are parents in our Youth or Junior programs. Shared language on the mats often strengthens family.</p>
                </div>

                <!-- WILLIAM: Methodology & Competition Depth -->
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For serious athletes</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Catch has one of Taiwan's strongest competition teams — and every adult member, competitor or not, trains under the same rigorous methodology. BJJ + Judo + Wrestling, integrated.</p>
                    <p class="text-slate-400 text-xs">Coaches support both recreational depth and podium goals without ego. Your path is yours.</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">What you actually get</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Beginner-friendly structure.</strong> Warm-up → technique → situational drilling → sparring (when ready). Same intensity, different timelines.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>A complete grappling toolkit.</strong> BJJ for ground fighting, Judo for throws and stand-up, Wrestling for takedowns — the way fights actually work.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Honest coaching.</strong> Coaches call out what works and what needs work — so you progress faster, not just feel good.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Partners you want to see.</strong> Tap culture and clear boundaries mean you can train hard without getting hurt.</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="dan-comp.jpg" alt="Adult Brazilian Jiu-Jitsu competition training at Catch Jiu Jitsu Kaohsiung"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Competition';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Competition-tested coaching — optional, never forced.</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="xiaoniu-comp2.jpg" alt="Adult wrestling and grappling drills at Catch Jiu Jitsu"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Drills';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">BJJ, Judo, and Wrestling — one academy, one community.</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">Book your free trial class</button>
                <p class="text-slate-500 text-sm mt-4">No commitment. Coaches orient first-timers. You'll roll within your experience level.</p>
            </div>
        </section>

        <?php
        // Layout: 'cards' (no photos) or 'images' (photo timeline — set $grapplersTimelineLayout = 'images' when you have suitable shots)
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = 'A typical adult class';
        $grapplersTimelineIntro = 'Structured warm-up, technical instruction, situational drilling, and live rolling — scaled to your experience level.';
        $grapplersTimelineBadge = 'We use constraints-led pedagogy: coaches design the problem, you find the solution under real conditions.';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => 'Arrival &amp; check-in', 'text' => 'Change, stretch, and say hello. Coaches know regulars by name and orient first-timers within minutes — gi or no-gi, fundamentals or advanced track.'],
            ['icon' => 'warmup', 'title' => 'Warm-up', 'text' => 'Joint prep, movement drills, and activation so your body is ready for technical work and rolling — not jumping cold into hard rounds.'],
            ['icon' => 'technique', 'title' => 'Technique &amp; situational drilling', 'text' => 'Coaches teach a focused theme — position, sweep, pass, or submission — then run situational rounds with clear constraints so you solve problems under pressure.'],
            ['icon' => 'standup', 'title' => 'Stand-up &amp; integration', 'text' => 'Depending on the day, Judo throws or wrestling entries plug into BJJ rounds so your game works from the feet to the floor.'],
            ['icon' => 'sparring', 'title' => 'Sparring (when ready)', 'text' => 'Controlled rounds with tap-out culture front and center. Newer students drill more; experienced athletes roll with purpose — coaches match partners when possible.'],
            ['icon' => 'cooldown', 'title' => 'Cool-down &amp; review', 'text' => 'We close with a quick debrief and question time — what worked, what to study, and how to carry the lesson into open mat or competition prep.'],
        ];
        include __DIR__ . '/includes/grapplers_class_timeline.php';
        ?>

        <!-- ========= 4. MEET YOUR COACH ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-12">Meet your coach</h2>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <!-- [PHOTO: Dan Reid professional headshot — swap when you have studio portrait] -->
                    <figure class="mx-auto lg:mx-0">
                        <img src="IMG_8762.jpg" alt="Dan Reid — Catch Jiu Jitsu head coach, 3rd degree Brazilian Jiu-Jitsu black belt and Judo black belt, Kaohsiung Taiwan"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a78bfa?text=Coach+Dan';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Dan Reid · Head Instructor</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid built Catch’s adult program on black-belt standards — pressure-tested skill, honest feedback, and a room where beginners and competitors both belong.</p>
                        <p>Dan has trained Brazilian Jiu-Jitsu for almost 20 years and competed at a high level — including recent black belt wins such as Marianas Pro in Taiwan. He is also an undefeated MMA fighter (5-0). Despite his competition résumé, he is known first as a coach who develops some of the best combat sports athletes in the country.</p>
                        <p><strong class="text-slate-100">Pedagogy:</strong> Dan doesn’t run technique-of-the-week classes. Instead, he designs live problems — constrained rolling scenarios where you have to find real solutions under pressure. Beginners solve at their level; advanced students dig deeper. Everyone gets faster results.</p>
                        <p><strong class="text-slate-100">With adults:</strong> Dan emphasizes clarity under pressure: what to prioritize in a scramble, how to reset after a mistake, and how to train hard without injuring partners. Whether you want fitness, self-defense confidence, or a podium, you get the same respect and attention to detail.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> 3rd Degree Brazilian Jiu-Jitsu Black Belt, Judo Black Belt.</p>
                        <p><strong class="text-slate-100">Coaching philosophy:</strong> Tapping is sacred, intensity scales with readiness, and ego stops at the door. Dan integrates BJJ, Judo movement, and wrestling fundamentals so your grappling works in sport, self-defense context, and daily life.</p>
                        <p><strong class="text-slate-100">What members notice:</strong> Faster technical progress, calmer responses when things go wrong, and a community that pushes you.</p>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl md:text-3xl font-bold text-slate-100 text-center mt-14 mb-8">Specialist coaches</h3>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="steven (1).jpg" alt="Steven Lee — Catch Jiu Jitsu Judo coach, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/c4b5fd?text=Coach+Steven';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Steven Lee · Judo Coach</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Judo Coach · National Champion &amp; International Competitor</p>
                        <p>Steven has practiced Judo for over a decade — national championships, international representation, and a deep respect for etiquette that shapes how Catch adults train on the feet.</p>
                        <p>He teaches maximum efficiency, mutual welfare, and composure under pressure. His standing work plugs directly into BJJ — so you are not learning throws in isolation.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> Judo black belt, Brazilian Jiu-Jitsu blue belt.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> Technical precision, cultural respect, and progressive intensity that meets beginners where they are.</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="charles.jpg" alt="Charles — Catch Jiu Jitsu assistant coach, guard and guard passing specialist, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/94a3b8?text=Coach+Charles';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Charles · Assistant Coach</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Assistant Coach · Guard &amp; Guard Passing</p>
                        <p>Charles is a very well rounded grappler, able to play on top or bottom effortlessly. He is national games runner up and multiple time ASJJF open weight class champion.</p>
                        <p>Adults who want a complete game learn how to win the first exchange, learn to pass everyone&apos;s guard, and have an unpassable guard.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> National games runner up, ASJJF open weight class champion.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> High-tempo drilling, competition realism, and clear cues for adults who enjoy the modern game.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">How we teach (and why it matters)</h2>
                <p class="mt-4 text-slate-400 text-lg">Most BJJ gyms drill techniques. Catch teaches you to think.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Constraints-Led Pedagogy</h3>
                        <p class="text-slate-300 leading-relaxed">Instead of "here's the move, repeat it 20 times," coaches set up live rolling with specific constraints — like "pass the guard without using your hands" or "escape bottom mount using only footwork." You have to <em>find</em> the solution under real pressure. Your nervous system learns faster because the conditions match a real match.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Representative Learning</h3>
                        <p class="text-slate-300 leading-relaxed">Every drill stays alive. You're not perfecting a dead move against a static opponent — you're solving problems against a partner who's actively resisting. This is how your brain actually learns grappling.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Your Path, Not One Size Fits All</h3>
                        <p class="text-slate-300 leading-relaxed">A beginner and a black belt can run the same constraint game and both learn at their level. Nobody gets bored. Nobody gets in over their head. Progress is measurable.</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">This is what separates gyms where they stagnate for years from gyms where people actually develop skill quickly.</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="Adult BJJ technique instruction emphasizing problem-solving under pressure at Catch Jiu Jitsu"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Coaches set the problem. You find the solution.</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">Why this matters for beginners</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• You learn by doing, not by memorizing</li>
                            <li>• Progress feels real, not artificial</li>
                            <li>• Injury risk drops because you're solving, not just drilling</li>
                            <li>• Your confidence builds faster (and it sticks)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS — BEGINNER FOCUS ========= -->
        <!-- [TESTIMONIALS: Replace with approved member quotes & optional photos] -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">What members say</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">Adults train for fitness, competition, stress relief, and community. Here's what beginners actually experience.</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">"I was terrified. But the coaches don't let you embarrass yourself — they make you feel safe while you're learning. Two years in, I'm stronger and I actually believe I can and will win gold medals."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Marvin</strong><span class="text-slate-500"> · Started age 32, zero BJJ experience</span><br>
                        <span class="text-violet-400 text-xs font-medium">Nervous → Confident</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">"I've tried gyms where you just drill the same move over and over. Here, each class is actually teaching me how to think on the mat. I progress way faster."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Daniel</strong><span class="text-slate-500"> · Member, 29</span><br>
                        <span class="text-violet-400 text-xs font-medium">Frustrated → Progressing</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">"Catch is the first place I've trained where the culture actually backs what they say. 'Tapping is sacred' isn't just a phrase — they mean it. Zero egos, high standards."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">James</strong><span class="text-slate-500"> · Member, 35</span><br>
                        <span class="text-violet-400 text-xs font-medium">Skeptical → All-in</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">Adult belt progression (ASJJF)</h2>
                <p class="text-center text-slate-500 text-sm mb-10">Ages 16+ · ASJJF standards</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>A belt at Catch is not a reward for showing up. It is recognition that a student has developed genuine competency — the ability to perceive a problem on the mat and produce an effective response under real conditions. That standard does not bend for age, size, or how long a student has been attending.</p>
                    <p>Adult belts are earned through consistent training, technical depth, and time on the mats — typically years between major promotions, with standards that hold up in competition and daily training.</p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php
                    $belts = [
                        ['name' => 'White', 'border' => 'border-slate-300/80', 'time' => '1–2 years typical', 'learning' => 'Survival, posture, basic escapes, and fundamental positions. Learning to train safely and communicate through taps.', 'before' => 'Consistent attendance, understands gym culture, can roll without panicking or injuring partners.'],
                        ['name' => 'Blue', 'border' => 'border-blue-500/70', 'time' => '2–4 years typical', 'learning' => 'Building a coherent game: guard retention, passing chains, and linking attacks. Beginning to impose strategy in rolls.', 'before' => 'Technical depth in core positions, competes or spars with intention, mentors newer students informally.'],
                        ['name' => 'Purple', 'border' => 'border-purple-500/70', 'time' => '2–4 years typical', 'learning' => 'Refining personal style, advanced transitions, and coaching others. High-level problem-solving under fatigue.', 'before' => 'Deep positional understanding, reliable competition performance or equivalent sparring standard, leadership on the mat.'],
                        ['name' => 'Brown', 'border' => 'border-amber-600/70', 'time' => '1–3 years typical', 'learning' => 'Polishing details, teaching fundamentals, and competing at advanced levels with composure.', 'before' => 'Mastery of core systems, contributes to academy culture, coaches with clarity.'],
                        ['name' => 'Black', 'border' => 'border-slate-900/80 ring-2 ring-violet-500/30', 'time' => 'Years of dedication', 'learning' => 'Lifetime study — teaching, innovating, and embodying the art. Standards vary by degree and contribution.', 'before' => 'Demonstrated excellence in technique, teaching, and character over many years on the mats.'],
                    ];
                    foreach ($belts as $b):
                    ?>
                    <div class="cjj-panel rounded-2xl p-6 transition border-t-4 <?php echo $b['border']; ?>">
                        <h3 class="text-lg font-black text-slate-100 mb-4"><span class="uppercase tracking-wide"><?php echo htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8'); ?> belt</span> <span class="text-slate-500 font-bold normal-case">— <?php echo htmlspecialchars($b['time'], ENT_QUOTES, 'UTF-8'); ?></span></h3>
                        <p class="text-xs uppercase tracking-wide text-violet-400 mb-2">Learning to solve</p>
                        <p class="text-slate-400 text-sm mb-4 leading-relaxed"><?php echo htmlspecialchars($b['learning'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs uppercase tracking-wide text-violet-400 mb-2">Before progression</p>
                        <p class="text-slate-400 text-sm leading-relaxed"><?php echo htmlspecialchars($b['before'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <p class="text-center text-slate-200 font-medium mt-12 max-w-2xl mx-auto leading-relaxed">At Catch, every belt means something. That is only possible because we do not give them away.</p>
                <p class="text-center text-sm text-slate-500 mt-10">Questions about promotions? Ask coaches after class or see our <a href="faq-en.php" class="text-violet-400 hover:text-violet-300 underline">FAQ</a>.</p>
            </div>
        </section>

        <!-- ========= 7. SAFETY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-10">Safety &amp; supervision</h2>
            <div class="rounded-2xl border border-amber-500/25 bg-amber-500/[0.06] p-8 md:p-10 mb-8">
                <p class="text-slate-200 text-center text-lg font-medium">Using a Constraints Led Approach, each class is live and fun and most importantly safe.</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $safety = [
                    ['title' => 'Coach visibility & pacing', 'body' => 'Classes stay structured enough for coaches to catch risky habits before they become injuries — especially important for beginners.'],
                    ['title' => 'Scaled intensity', 'body' => 'Hard rounds happen with consent and partner matching. Intensity scales with experience and goals.'],
                    ['title' => 'Tap-out culture', 'body' => 'We train stopping the instant a partner taps or verbally stops — ownership of boundaries is how adults train sustainably for decades.'],
                    ['title' => 'Injury prevention habits', 'body' => 'Structured warm-ups, controlled entries to rolling, and hygiene expectations mirror serious athletic programs.'],
                    ['title' => 'Emergency readiness', 'body' => 'Staff carry first-aid expectations; emergency contacts on file; clear evacuation paths and incident reporting protocols.'],
                ];
                foreach ($safety as $card):
                ?>
                <div class="cjj-panel rounded-xl p-6 transition">
                    <h3 class="font-bold text-slate-100 mb-2"><?php echo htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="text-slate-400 text-sm leading-relaxed"><?php echo htmlspecialchars($card['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ========= 8. SCHEDULE ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-4xl">
            <div class="cjj-panel rounded-2xl p-8 transition">
                <?php include __DIR__ . '/includes/grapplers_schedule_selector.php'; ?>
                <div class="overflow-x-auto rounded-xl border border-white/10">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-white/[0.04] text-slate-300 uppercase text-xs tracking-wide">
                            <tr>
                                <th class="px-4 py-3">Day</th>
                                <th class="px-4 py-3">Time</th>
                                <th class="px-4 py-3">Class</th>
                                <th class="px-4 py-3">Ages</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10 text-slate-300">
                            <?php foreach ($adultScheduleRows as $row): ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars((string) $row['day_of_week'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['start_time'], ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string) $row['end_time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_program_ages_label('adult', 'en'), ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="index.php" class="inline-flex justify-center border border-white/15 hover:border-violet-500/40 text-slate-200 font-semibold py-3 px-6 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] transition">View all classes (homepage)</a>
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/30 transition">Book a free trial</button>
                </div>
            </div>
        </section>

        <!-- ========= 9. FAQ — BEGINNER OBJECTION HANDLING ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-3xl">
            <h2 class="text-3xl font-bold text-slate-100 text-center mb-10">Questions before you book?</h2>
            <div class="space-y-3">
                <?php
                $adultFaqs = [
                    ['q' => 'I have zero martial arts experience. Can I really do this?', 'a' => 'Yes. We start you on day one with fundamentals designed for adults who are brand new. Many members started in their twenties, thirties, even forties — no prior experience required.'],
                    ['q' => 'Will I get hurt?', 'a' => 'Tap culture is non-negotiable at Catch — the instant you tap or say stop, we stop. Coaches pair beginners with experienced, responsible partners. Injury risk drops significantly when you have coached progression and partners who respect boundaries.'],
                    ['q' => 'What if I\'m out of shape?', 'a' => 'BJJ gets you in shape. Start where you are, work at your pace, and the conditioning comes naturally. Many members report better sleep, more energy, and visible strength gains within 2–3 months of consistent training.'],
                    ['q' => 'Is this only for people who want to compete?', 'a' => 'No. Competition is optional. Many members train for fitness, stress relief, confidence, and community. Coaches support both recreational and competitive paths equally.'],
                    ['q' => 'What if I trained at another gym before?', 'a' => 'We assess your habits and safety first, then integrate you at the right level. We would rather rebuild foundations than let ego skip steps. Most transitions happen smoothly.'],
                    ['q' => 'How often do I need to train?', 'a' => 'Twice weekly maintains solid progress. Three or more accelerates it (if recovery allows). But start with 2x/week and build from there. Consistency beats occasional intensity.'],
                    ['q' => 'What should I bring to my first class?', 'a' => 'For your free trial: fitted athletic clothing (no zippers, no jewelry). For future gi classes, a quality gi helps — staff can advise on sizing. No-gi classes need a rash guard and shorts.'],
                    ['q' => 'How long before I feel like I know what I\'m doing?', 'a' => 'Most beginners feel competent by month 3–4. You won\'t be advanced, but you\'ll understand positions, escapes, and how to roll safely. Real progress kicks in after consistent training.'],
                ];
                foreach ($adultFaqs as $faq):
                ?>
                <details class="youth-faq cjj-panel rounded-xl px-5 py-2 transition group">
                    <summary class="flex justify-between items-center cursor-pointer py-4 gap-4 text-slate-100 font-semibold hover:text-violet-400 transition-colors">
                        <span><?php echo htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="faq-plus text-slate-500 text-2xl shrink-0">+</span>
                    </summary>
                    <div class="pb-4 text-slate-400 text-sm leading-relaxed border-t border-white/10 pt-4"><?php echo $faq['a']; ?></div>
                </details>
                <?php endforeach; ?>
            </div>
            <p class="text-center mt-10 text-slate-500 text-sm">Still have questions? See our full <a href="faq-en.php" class="text-violet-400 hover:text-violet-300 underline">FAQ library</a> or message us — we're happy to chat.</p>
        </section>

        <!-- ========= 10. PRICING — CONVERSION-FRIENDLY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-5xl">
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <h2 class="text-3xl font-bold text-slate-100 mb-2">Pricing &amp; enrollment</h2>
                <p class="text-slate-400 mb-8">Adult membership — billed in TWD. No long-term contracts. Start with a free trial to see if Catch fits your life.</p>

                <div class="grid md:grid-cols-2 gap-4 mb-10 max-w-2xl mx-auto">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">Try it out</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">10-Class Pass</p>
                        <p class="text-slate-400 text-sm mt-3 font-medium">NT$4,000</p>
                        <p class="text-slate-500 text-xs mt-1">Use within 3 months</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">Best for commitment</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">Unlimited</p>
                        <p class="text-slate-400 text-sm mt-3 font-medium">NT$3,500<span class="text-xs">/month</span></p>
                        <p class="text-slate-500 text-xs mt-1">Cancel anytime</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">Every membership includes</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Access to all adult BJJ, Judo, and Wrestling classes</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Coach-designed progression feedback</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Belt testing and promotion pathway</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Community events and academy culture</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">Here's the deal</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">Start with a free trial class. If it clicks, grab a 10-class pass and see if the methodology and community align with your goals. Then upgrade to unlimited when you're ready.</p>
                        <p class="text-slate-400 text-xs">No pressure. No long-term contracts. We make money when you're happy — not when you're trapped.</p>
                    </div>
                </div>

                <div class="text-center mt-10">
                    <p class="text-slate-400 text-sm mb-6">Ready to start?</p>
                    <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-4 px-10 rounded-xl shadow-lg shadow-violet-900/40 transition hover:scale-[1.02]">Book your free trial class</button>
                </div>
            </div>
        </section>

        <!-- ========= 11. FINAL CTA — SUMMARY & URGENCY ========= -->
        <section class="container mx-auto px-4 pb-20 max-w-4xl">
            <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-violet-900/80 via-indigo-950 to-[#08080a] p-10 md:p-14 text-center shadow-2xl shadow-black/40">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">Your first class is free</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">No pressure to join. Just come try it. Coaches will match intensity to your experience, explain how we teach, and answer every question you have.</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        Learn constraints-led methodology
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Meet supportive partners
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Train without fear or judgment
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-white text-violet-800 hover:bg-slate-100 font-bold py-4 px-12 rounded-xl shadow-lg transition hover:scale-[1.02]">Book your trial</button>
                    <a href="faq-en.php" class="inline-flex justify-center border border-white/30 hover:border-white text-white font-semibold py-4 px-12 rounded-xl transition bg-white/5 hover:bg-white/10">Read our FAQ first</a>
                </div>

                <p class="text-white/60 text-sm mb-6">Have a question before booking? We're <button type="button" class="js-open-trial-modal inline-link-style text-white underline hover:text-violet-200">here to answer</button>.</p>
                <hr class="border-white/10 mb-6">
                <p class="text-white/50 text-xs">
                    <a href="index.php" class="hover:text-white">Home</a>
                    · <a href="junior-grapplers.php" class="hover:text-white">Junior (9–15)</a>
                    · <a href="youth-grapplers.php" class="hover:text-white">Youth (5–8)</a>
                </p>
            </div>
        </section>
    </main>

<?php
$trialContactLang = $pageLang;
include __DIR__ . '/includes/trial_contact_modal.php';
include __DIR__ . '/includes/trial_contact_scripts.php';
include __DIR__ . '/faq/partials/footer.php';
?>
</body>
</html>
