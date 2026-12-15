<?php
declare(strict_types=1);

/**
 * Youth Grapplers (5–8) — conversion landing page
 * Section comments mark areas for photo swaps and assistant coach bios.
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'en';
$grapplersProgram = 'youth';
$canonicalPath = '/youth-grapplers.php';
$pageUrl = SITE_URL . $canonicalPath;

$youthScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'youth', false)
    : grapplers_schedule_fallback('youth', false);

$pageTitle = 'Youth Grapplers (5-8) | Kids BJJ Classes in Kaohsiung | Catch Jiu Jitsu';
$pageDescription = 'Confidence-building Brazilian Jiu Jitsu classes for kids 5-8 in Kaohsiung. Safe, fun, skill-focused. Book your free trial today.';
// [PHOTO] Swap hero image — keep absolute URL for OG
$ogImage = SITE_URL . '/Untitled-2.jpg';

// ── JSON-LD @graph (Course, Person, BreadcrumbList, ImageObject, WebPage) ───
$addr = BUSINESS_ADDRESS;
$danImageUrl = SITE_URL . '/IMG_8762.jpg';
$emmaImageUrl = SITE_URL . '/coach-emma.png';
$zoeImageUrl = SITE_URL . '/coach-zoe.png';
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
                    'name' => 'Youth Grapplers (5-8)',
                    'item' => $pageUrl,
                ],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => 'Youth Grapplers — Brazilian Jiu-Jitsu (Ages 5-8)',
            'description' => 'Motor skills, focus, and confidence through age-appropriate Brazilian Jiu-Jitsu, Judo fundamentals, and wrestling movement at Catch Jiu Jitsu in Kaohsiung\'s Qianjin District.',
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
            'educationalLevel' => 'Beginner to intermediate (ages 5-8)',
            'teaches' => [
                'Brazilian Jiu-Jitsu fundamentals',
                'Safe falling and movement',
                'Partner cooperation and respect',
                'Problem-solving through grappling games',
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
                'courseWorkload' => 'PT45M',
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
                ['@id' => $pageUrl . '#emma'],
                ['@id' => $pageUrl . '#zoe'],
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
            'knowsAbout' => ['Brazilian Jiu-Jitsu', 'Judo', 'Youth martial arts coaching', 'Child motor development'],
            'award' => [
                'Marianas Pro Taiwan — Black Belt Champion',
                'Undefeated professional MMA record (5-0)',
            ],
            'description' => 'Head coach at Catch Jiu Jitsu with almost 20 years on the mats, recognised as one of the top Jiu Jitsu coaches in Asia, combining competition-tested grappling with a developmental approach for young learners.',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#emma',
            'name' => 'Emma',
            'jobTitle' => 'Assistant Instructor',
            'image' => ['@id' => $emmaImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                'Youth martial arts coaching',
                'Bilingual instruction',
                'Gym operations',
            ],
            'award' => [
                'National Games representative (Kaohsiung)',
            ],
            'description' => 'Assistant instructor and gym manager at Catch Jiu Jitsu — purple belt with ~10 years of training, bilingual (Chinese/English), focused on intuitive coaching for young learners.',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#zoe',
            'name' => 'Zoe',
            'jobTitle' => 'Assistant Instructor',
            'image' => ['@id' => $zoeImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                'Youth martial arts coaching',
                'Physical education',
                'Child motor development',
            ],
            'award' => [
                'National Games representative (Kaohsiung)',
            ],
            'description' => 'Assistant instructor at Catch Jiu Jitsu — purple belt with ~10 years of grappling, PE teacher at Kaohsiung American School, Youth Grapplers specialist.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => 'Youth BJJ class — smiling kids training grappling in Kaohsiung',
            'description' => 'Kids aged 5-8 enjoying Brazilian Jiu-Jitsu class at Catch Jiu Jitsu in Kaohsiung, Taiwan.',
            'caption' => 'Youth Grapplers class at Catch Jiu Jitsu Kaohsiung',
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
            '@id' => $emmaImageUrl . '#portrait',
            'url' => $emmaImageUrl,
            'contentUrl' => $emmaImageUrl,
            'name' => 'Emma — Assistant Instructor Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional portrait — assistant instructor, bilingual youth specialist and gym manager.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $zoeImageUrl . '#portrait',
            'url' => $zoeImageUrl,
            'contentUrl' => $zoeImageUrl,
            'name' => 'Zoe — Assistant Instructor Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional portrait — assistant instructor, Youth Grapplers specialist and PE educator.',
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
    <?php $altZh = SITE_URL . '/youth-grapplers-zh.php'; ?>
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW" href="<?php echo htmlspecialchars($altZh, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="kids BJJ Kaohsiung, youth grapplers, Brazilian Jiu Jitsu kids 5-8, children martial arts Kaohsiung, Catch Jiu Jitsu, 高雄兒童巴西柔術">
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
$grapplersNavActive = 'youth';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = 'Untitled-2.jpg';
$grapplersHeroImageAlt = 'Kids aged 5-8 smiling during Brazilian Jiu-Jitsu Youth class at Catch Jiu Jitsu Kaohsiung — grappling games and safe drills';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Youth+BJJ+Hero';
$grapplersHeroEyebrow = 'Youth Grapplers · Ages 5–8';
$grapplersHeroTitleHtml = 'Build Confidence, Coordination &amp; Courage — <span class="text-gradient">BJJ for Youth (5–8)</span>';
$grapplersHeroDescription = 'Where young grapplers discover their potential through play and problem-solving — with coaches who prioritize safety, respect, and real skill.';
$grapplersHeroCtaSecondary = 'See a typical class';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY YOUTH (5–8) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">Why ages 5–8 are ideal for starting BJJ</h2>
                <p class="mt-4 text-slate-400 text-lg">Kids are eager to move, ready for simple instructions, and still naturally playful — perfect for learning grappling through games, not lectures.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For parents worried: &ldquo;Is 5–8 too young?&rdquo;</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Five to eight is a great place to start. Kids are fearless enough to try, old enough to follow instructions, young enough to learn without ego. Our classes scale to each child's maturity level — no pressure, no faking toughness.</p>
                    <p class="text-slate-400 text-xs">We match partners for each drill to try to give each kid a challenge and also greatest chance to improve. Tap culture means your child always has a stop button.</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For real skill (not glorified babysitting)</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">We teach actual grappling fundamentals through games. Kids solve real problems under pressure, gain motor control, and earn belts the hard way. That confidence carries to the playground, the classroom, and beyond.</p>
                    <p class="text-slate-400 text-xs">No participation trophies. If your child advances, it means something — they did the work.</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For families seeking community</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Your kid isn't just learning from a coach — they're part of a group that respects each other. Parent friendships happen on the sideline. Many families train together for years. Siblings get discounts.</p>
                    <p class="text-slate-400 text-xs">This is a place where your kid belongs, not where you drop them off.</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">What your child actually gets</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Age-appropriate class flow.</strong> Arrival → calm focus → warm-up → problem-solving drills → partner rounds → line-up. Kids always know what is next.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Play that builds real skill.</strong> Constraints-led games teach balance, falling, and partner respect before anything flashy.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Kid-first coaches.</strong> Eye-level explanations, patient pacing, and celebration of effort before outcomes.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Safe tap culture from day one.</strong> Children learn to stop instantly, set boundaries, and train with partners they trust.</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg" alt="Youth grappling warm-up — kids practicing movement drills in kids BJJ class Kaohsiung Catch Jiu Jitsu"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Warm-up+photo';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Warm-ups double as coordination games.</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg" alt="Children partnering safely in Brazilian Jiu-Jitsu drills — Catch Jiu Jitsu Youth program Kaohsiung"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Partner+drills';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Partner work emphasizes teamwork and respect.</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">Book your free trial class</button>
                <p class="text-slate-500 text-sm mt-4">No commitment. Coaches orient new kids and parents. Intensity always matches readiness.</p>
            </div>
        </section>

        <?php
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = 'A day in Youth Grapplers class';
        $grapplersTimelineIntro = 'Every lesson follows a clear rhythm — arrival, focus, movement, problem-solving, and partnership — so kids know what to expect.';
        $grapplersTimelineBadge = 'We use constraints-led pedagogy: coaches design the puzzle, kids discover the answer on the mat.';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => 'Arrival &amp; greeting', 'text' => 'Coaches welcome each child by name. Shoes come off, hands are sanitized, and we set a calm start so anxious newcomers feel seen within minutes.'],
            ['icon' => 'focus', 'title' => 'Meditation time', 'text' => 'We lead a short, kid-friendly meditation to settle busy minds and transition into class with intention.'],
            ['icon' => 'warmup', 'title' => 'Warm-up', 'text' => 'We move through a short warm-up so bodies are loose, safe, and ready for jiu-jitsu.'],
            ['icon' => 'technique', 'title' => 'Technique through a constraints-led approach', 'text' => 'We believe experience is the best teacher. Our staff design situations where children must figure out how to solve grappling problems on the mat. With careful constraints, we guide them toward solutions they discover themselves — building more proficient grapplers (it&apos;s also a lot more fun).'],
            ['icon' => 'partners', 'title' => 'Partner rounds', 'text' => 'Pairs rotate through coached rounds with tap-out culture emphasized every session so kids feel in control of intensity and stops.'],
            ['icon' => 'lineup', 'title' => 'Line-up', 'text' => 'After class we line up, talk about what we learned that day, and announce an MVP — most valuable player — for someone who brought great attitude and effort.'],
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
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid leads Youth Grapplers with competition-tested skill and kid-first coaching habits.</p>
                        <p>Dan has trained Brazilian Jiu-Jitsu for almost 20 years and competed actively throughout — including recent black belt wins such as Marianas Pro in Taiwan. Outside the medal count, he is also an undefeated MMA fighter (5-0), experience that sharpened how he teaches calm under pressure.</p>
                        <p>Yet what parents notice first is not the accomplishments — it is how he speaks to children. Dan defaults to eye-level explanations, names every child on the mat, and celebrates effort before outcomes. He builds sequences kids can repeat: <em>see the grip, find your base, protect your neck, breathe</em>. Over weeks, shy students begin volunteering answers; energetic students learn to slow down for partners.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> 3rd Degree Brazilian Jiu-Jitsu Black Belt, Judo Black Belt, recognised as one of the top Jiu Jitsu coaches in Asia.</p>
                        <p><strong class="text-slate-100">Safety philosophy:</strong> Until our young athletes get their first stripe (3-4 months) on their belt they cannot be submitted in live training, this makes any injury chance very low. Dan pairs Catch's broader curriculum (BJJ + judo movement + wrestling fundamentals) so Youth Grapplers build coordination that transfers anywhere.</p>
                        <p><strong class="text-slate-100">Transformations parents recognize:</strong> the timid child who now raises a hand to drill first; the “always moving” child who can freeze-hit a stance when asked; the sibling pair who practice gentle rolls at home because they learned how to stop. Those signals matter more than viral clips — they mean your child is integrating discipline into identity.</p>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl md:text-3xl font-bold text-slate-100 text-center mt-14 mb-8">Assistant coaches</h3>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="coach-emma.png" alt="Coach Emma — Catch Jiu Jitsu assistant instructor, bilingual youth specialist and gym manager, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/c4b5fd?text=Coach+Emma';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Coach Emma · Assistant Instructor</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Assistant Instructor · Bilingual Youth Specialist &amp; Gym Manager</p>
                        <p>Emma is a full-time coach and the operational heart of Catch Jiu Jitsu — and she brings ten years of training plus an intuitive gift for reading what motivates each child.</p>
                        <p>As a purple belt who represented Kaohsiung at the National Games, Emma knows the work required to progress. But her real talent lies in spotting what drives a shy kid, an energetic kid, or a perfectionist — and adjusting her coaching to meet them there. Parents notice Emma remembers not just technique corrections, but the small things: which child lights up when praised specifically, which one needs space to figure things out alone, which sibling pair works best apart or together.</p>
                        <p>Her bilingual fluency (Chinese and English) means she can communicate with families in their home language and help young learners understand instructions without hesitation. For multilingual kids, that clarity removes a common barrier to confidence.</p>
                        <p>As full-time gym manager, Emma also carries Catch's day-to-day culture — she knows every family's schedule, celebrates every promotion and newcomers feel welcomed by name. That operational care shows on the mat: Youth Grapplers classes run like well-oiled teams because Emma thinks about the whole experience, not just the one hour.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> Purple belt in Brazilian Jiu-Jitsu, ~10 years training experience, National Games representative, bilingual (Chinese/English), full-time coaching and gym management.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> Intuitive and adaptive; reads individual motivation; clear communication in both languages; structures drills so every child feels successful and seen.</p>
                        <p><strong class="text-slate-100">Why kids respond:</strong> Emma notices what makes each kid tick — whether it is gentle encouragement, friendly challenge, or quiet confidence. She coaches the whole child, not just the technique.</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="coach-zoe.png" alt="Coach Zoe — Catch Jiu Jitsu assistant instructor, Youth Grapplers specialist and PE educator, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a5b4fc?text=Coach+Zoe';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Coach Zoe · Assistant Instructor</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Assistant Instructor · Youth Grapplers Specialist</p>
                        <p>Zoe brings ten years of grappling experience and a PE teacher&apos;s instinct for how children learn movement — making her a natural with the youngest students.</p>
                        <p>By day, Zoe teaches physical education at Kaohsiung American School, where she works with kids aged 5–12 across sports and coordination drills. By evening, she brings that same patience and clarity to the mat. Her purple belt reflects genuine progression (not shortcuts), and her representation of Kaohsiung at the National Games shows she trains seriously — yet her main joy is seeing a shy five-year-old suddenly trust their body enough to try a new position.</p>
                        <p>Zoe&apos;s superpower with Youth Grapplers is seeing what each child needs that day. Some kids need to be challenged harder; others need reassurance that struggling is normal. She adjusts on the fly without making anyone feel singled out. Parents notice she remembers small details — a child&apos;s favorite warm-up game, a sibling&apos;s name, what worked last week when a kid was nervous.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> Purple belt in Brazilian Jiu-Jitsu, ~10 years training experience, PE teaching certification, National Games representative.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> Encouraging without false praise; clear instructions; skilled at scaling drills so smaller or less experienced kids feel included, not left behind.</p>
                        <p><strong class="text-slate-100">Why kids respond:</strong> She moves like them, speaks at their level, and genuinely celebrates effort. Plus, her PE background means she spots postural habits other coaches might miss.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">How we teach kids (and why it matters)</h2>
                <p class="mt-4 text-slate-400 text-lg">Most kids programs drill moves like flashcards. Catch teaches young grapplers to think.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Constraints-Led Pedagogy</h3>
                        <p class="text-slate-300 leading-relaxed">Instead of “copy this move ten times,” coaches set up playful challenges with clear rules — like “keep your back off the mat” or “only use your legs to escape.” Kids have to <em>figure out</em> the answer with a partner who is actually moving. That is how young brains learn grappling.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Learning Through Play</h3>
                        <p class="text-slate-300 leading-relaxed">Every drill stays alive and age-appropriate. Kids are not posing against a static dummy — they are solving small problems against a friend who is resisting and learning too.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Every Child&apos;s Level</h3>
                        <p class="text-slate-300 leading-relaxed">A five-year-old and an eight-year-old can play the same constraint game and both succeed. Nobody is bored. Nobody is overwhelmed. Coaches adjust partners and intensity so progress is real.</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">This is what separates programs where kids memorize shapes from programs where kids build confidence that lasts.</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="Youth BJJ instruction emphasizing problem-solving through play at Catch Jiu Jitsu"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Coaches set the puzzle. Kids find the answer.</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">Why this matters for ages 5–8</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• Kids learn by doing, not memorizing</li>
                            <li>• Confidence grows from real wins on the mat</li>
                            <li>• Safer training because partners learn to stop and reset</li>
                            <li>• Skills transfer to school focus and other sports</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS ========= -->
        <!-- [TESTIMONIALS: Replace with approved parent quotes & optional photos] -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">What parents say</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">Real outcomes from families training at Catch — confidence, focus, and friendships.</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">“Our daughter was clingy in new rooms — within a month she marched onto the mat herself. Coaches noticed small wins in every class.”</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Laura</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Shy → confident</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">“He used to melt down when he lost games. BJJ gave him a language for trying again — tapping, resetting, laughing it off with teammates.”</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">James</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Big feelings → healthy resets</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">“Small class vibe means kids aren't lost in the crowd. We get specifics after class — what to practice at home without pressure.”</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Kevin</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Overstimulated → focused reps</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">Youth belt framework</h2>
                <p class="text-center text-slate-500 text-sm mb-10">Ages 5–8</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>A belt at Catch is not a reward for showing up. It is recognition that a student has developed genuine competency — the ability to perceive a problem on the mat and produce an effective response under real conditions. That standard does not bend for age, size, or how long a child has been attending.</p>
                    <p>This program is built for the long game. A student who begins at five years old and earns a green belt has spent a significant portion of their childhood developing real skill. That is the point.</p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php
                    $belts = [
                        ['name' => 'White', 'border' => 'border-slate-300/80', 'time' => '2–3 years', 'learning' => 'Safe, efficient movement. Structural frames under pressure. Shrimping, bridging, repositioning when trapped. Falling without fear.', 'before' => 'Responds to stop/start without prompting. Trains cooperatively without redirection. Movement is purposeful, not panicked.'],
                        ['name' => 'Grey', 'border' => 'border-slate-500/80', 'time' => '2–3 years', 'learning' => 'Surviving dominant positions. Guard retention under pressure. Managing a standing grip exchange.', 'before' => 'Taps early and without hesitation. Leads warm-up independently. Framing and shrimping are reflexive, not deliberate.'],
                        ['name' => 'Yellow', 'border' => 'border-yellow-500/70', 'time' => '2–3 years', 'learning' => 'Operating with a clear objective in positional rounds. Recognizing and attempting basic sweeps. Adjusting output for smaller partners.', 'before' => 'Rolls with genuine intention. Consistent sportsmanship. Begins reading partners rather than just reacting.'],
                        ['name' => 'Orange', 'border' => 'border-orange-500/70', 'time' => '2–3 years', 'learning' => 'Chaining movements between positions. Recognizing submission conditions and applying them correctly.', 'before' => 'Takes initiative without instruction. Holds themselves and partners to program standards. Leads by example.'],
                        ['name' => 'Green', 'border' => 'border-green-500/70', 'time' => '2–3 years', 'learning' => 'Imposing a game, not just responding to one. Managing a full match with an adaptive plan. Recognizing what a less experienced partner needs without sacrificing their own development.', 'before' => 'Consistent competition presence. Composed and intentional. An emerging individual style that is genuinely theirs. Beginning to coach themselves.'],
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
                <p class="text-slate-200 text-center text-lg font-medium">Designed for parents who ask hard questions first — here is how we answer them on the mat.</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $safety = [
                    ['title' => 'Low ratios & visible coaching', 'body' => 'Youth sessions keep classes small enough that coaches can correct posture hands-on and spot risky angles before they escalate.'],
                    ['title' => 'Age-appropriate curriculum', 'body' => 'No adult-intensity submissions or reckless drills — techniques scale to bodies still developing coordination.'],
                    ['title' => 'Tap-out culture', 'body' => 'Kids practice stopping immediately when a partner taps or says stop — autonomy over their bodies is non-negotiable.'],
                    ['title' => 'Injury prevention habits', 'body' => 'Warm-ups prepare wrists and necks; controlled entries into rolling; mats inspected and hygiene emphasized daily.'],
                    ['title' => 'Emergency readiness', 'body' => 'Staff carry first-aid training expectations; emergency contacts on file; Clear evacuation paths and incident reporting protocols.'],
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
                            <?php foreach ($youthScheduleRows as $row): ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars((string) $row['day_of_week'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['start_time'], ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string) $row['end_time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_schedule_row_ages_label($row, 'youth', 'en'), ENT_QUOTES, 'UTF-8'); ?></td>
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

        <!-- ========= 9. FAQ ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-3xl">
            <h2 class="text-3xl font-bold text-slate-100 text-center mb-10">Questions before you book?</h2>
            <div class="space-y-3">
                <?php
                $youthFaqs = [
                    ['q' => 'What if my child is very small or young for their age?', 'a' => 'We group drills by skill and maturity, not shirt size. Tiny grapplers often excel because leverage is literally built into BJJ. If you are unsure, book a trial — we will observe attention span and comfort with contact sports before recommending frequency.'],
                    ['q' => 'How do you support kids with anxiety or ADHD?', 'a' => 'Predictable class structure reduces anxiety; movement-heavy segments channel ADHD energy productively. Coaches offer quiet corner resets when needed and partner kids thoughtfully — never as punishment. Share strategies that work at home; we will mirror language where possible.'],
                    ['q' => 'What if they are nervous about new places?', 'a' => 'Arrive five minutes early to watch from the side. Kids may observe until curiosity wins — most join mid warm-up once they see it looks fun, not scary. You can stay onsite or step out; either works once trust builds.'],
                    ['q' => 'How often should they attend?', 'a' => 'Twice weekly is the minimum that we accept, kids who only train once a week get left behind and slow down the other children. Three times a week or more significantly increase how quickly your child progresses.'],
                    ['q' => 'Do they need previous experience?', 'a' => 'No. Youth Grapplers assumes zero background. We teach etiquette, falling, and partner respect before anything flashy.'],
                    ['q' => 'What should my child wear?', 'a' => 'Trial class: snug athletic clothes without zippers or jewelry. Ready to enroll? A fitted youth gi keeps fingers safe — staff advises sizing. Bare feet on mats only.'],
                    ['q' => 'Is BJJ safe for young children?', 'a' => 'With age-sized coaching, yes — often comparable or favorable to mainstream contact sports. We emphasize controlled drilling, tap culture, and gradual rolling exposure. Ask coaches anytime about how we modify intensity per child.'],
                    ['q' => 'How does Youth differ from Junior (9–15)?', 'a' => 'Our Junior and Adult programs follow the same training methodology as the Youth program, the same drills and games that have made many national champions adults are used with the youngest children. Intensity and focus might change but the games remain the same.'],
                ];
                foreach ($youthFaqs as $faq):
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
            <p class="text-center mt-10 text-slate-500 text-sm">Still have questions? See our full <a href="faq-en.php" class="text-violet-400 hover:text-violet-300 underline">FAQ library</a> or message us — we&apos;re happy to chat.</p>
        </section>

        <!-- ========= 10. PRICING — CONVERSION-FRIENDLY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-5xl">
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <h2 class="text-3xl font-bold text-slate-100 mb-2">Pricing &amp; enrollment</h2>
                <p class="text-slate-400 mb-8">Youth membership (ages 5–8) — billed in TWD. No long-term contracts. Start with a free trial to see if Catch fits your family.</p>

                <div class="grid md:grid-cols-3 gap-4 mb-10">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">Weekdays</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">Weekend</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">Unlimited</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,500</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">Every membership includes</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Coach-led Youth Grapplers curriculum</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Access to scheduled kids classes based on your package</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Structured progression feedback and belt testing when ready</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Community events and respect-first gym culture</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">Here&apos;s the deal</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">Start with a free trial. If your child loves it, pick the schedule that fits your week. Ask staff about sibling discounts — many families train together.</p>
                        <p class="text-slate-400 text-xs">No pressure. No long-term contracts. We grow when families are happy — not when you feel trapped.</p>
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
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">Your child&apos;s first class is free</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">No pressure to enroll. Just come try it. Coaches will match intensity to your child, explain how we teach, and answer every parent question.</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        Learn through play-based problem solving
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Meet patient, kid-first coaches
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Build confidence without pressure
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-white text-violet-800 hover:bg-slate-100 font-bold py-4 px-12 rounded-xl shadow-lg transition hover:scale-[1.02]">Book your trial</button>
                    <a href="faq-en.php" class="inline-flex justify-center border border-white/30 hover:border-white text-white font-semibold py-4 px-12 rounded-xl transition bg-white/5 hover:bg-white/10">Read our FAQ first</a>
                </div>

                <p class="text-white/60 text-sm mb-6">Have a question before booking? We&apos;re <button type="button" class="js-open-trial-modal inline-link-style text-white underline hover:text-violet-200">here to answer</button>.</p>
                <hr class="border-white/10 mb-6">
                <p class="text-white/50 text-xs">
                    <a href="index.php" class="hover:text-white">Home</a>
                    · <a href="junior-grapplers.php" class="hover:text-white">Junior (9–15)</a>
                    · <a href="adult-grapplers.php" class="hover:text-white">Adult (16+)</a>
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
