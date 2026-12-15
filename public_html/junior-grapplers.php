<?php
declare(strict_types=1);

/**
 * Junior Grapplers (9–15) — conversion landing page
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'en';
$grapplersProgram = 'junior';
$canonicalPath = '/junior-grapplers.php';
$pageUrl = SITE_URL . $canonicalPath;

$juniorScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'junior', false)
    : grapplers_schedule_fallback('junior', false);

$pageTitle = 'Junior Grapplers (9-15) | Teens & Tweens BJJ in Kaohsiung | Catch Jiu Jitsu';
$pageDescription = 'Brazilian Jiu-Jitsu for ages 9–15 in Kaohsiung — same belt standards as Youth, with coaching that matches growing athletes. Book a free trial.';
$ogImage = SITE_URL . '/4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg';

// ── JSON-LD @graph (Course, Person, BreadcrumbList, ImageObject, WebPage) ───
$addr = BUSINESS_ADDRESS;
$danImageUrl = SITE_URL . '/IMG_8762.jpg';
$emmaImageUrl = SITE_URL . '/coach-emma.png';
$jamesImageUrl = SITE_URL . '/james-pic.jpg';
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
                    'name' => 'Junior Grapplers (9-15)',
                    'item' => $pageUrl,
                ],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => 'Junior Grapplers — Brazilian Jiu-Jitsu (Ages 9-15)',
            'description' => 'Skill-building Brazilian Jiu-Jitsu for tweens and young teens at Catch Jiu Jitsu in Kaohsiung — competition-aware coaching, same belt framework as Youth, and character-first culture.',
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
            'educationalLevel' => 'Beginner to intermediate (ages 9-15)',
            'teaches' => [
                'Brazilian Jiu-Jitsu for growing athletes',
                'Competition fundamentals and pacing',
                'Problem-solving and constraints-led learning',
                'Partner respect and tap-out culture',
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
                ['@id' => $pageUrl . '#james'],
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
            'description' => 'Head coach at Catch Jiu Jitsu with almost 20 years on the mats, leading Junior Grapplers with competition-tested standards and clear expectations for young athletes.',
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
            'description' => 'Assistant instructor and gym manager at Catch Jiu Jitsu — purple belt with ~10 years of training, bilingual (Chinese/English), supporting Junior athletes with the same patience she brings to families across the gym.',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#james',
            'name' => 'James',
            'jobTitle' => 'Assistant Instructor',
            'image' => ['@id' => $jamesImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                'Junior martial arts coaching',
                'Competition preparation for young athletes',
            ],
            'description' => 'Assistant instructor at Catch Jiu Jitsu — purple belt with around eight years of training; father of two Junior Grapplers who have earned gold medals and are building real skill on the grey belt.',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => 'Junior Grapplers BJJ class — young athletes training at Catch Jiu Jitsu Kaohsiung',
            'description' => 'Students aged 9-15 training Brazilian Jiu-Jitsu at Catch Jiu Jitsu in Kaohsiung, Taiwan.',
            'caption' => 'Junior Grapplers class at Catch Jiu Jitsu Kaohsiung',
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
            '@id' => $jamesImageUrl . '#portrait',
            'url' => $jamesImageUrl,
            'contentUrl' => $jamesImageUrl,
            'name' => 'James — Assistant Instructor Catch Jiu Jitsu Kaohsiung',
            'description' => 'Professional portrait — Junior Grapplers assistant coach.',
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
    <?php $altZh = SITE_URL . '/junior-grapplers-zh.php'; ?>
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW" href="<?php echo htmlspecialchars($altZh, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="junior BJJ Kaohsiung, teens BJJ Taiwan, Brazilian Jiu Jitsu 9-15, Catch Jiu Jitsu, 高雄青少年巴西柔術">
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
$grapplersNavActive = 'junior';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = '4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg';
$grapplersHeroImageAlt = 'Young athletes aged 9-15 training Brazilian Jiu-Jitsu at Catch Jiu Jitsu Kaohsiung — Junior Grapplers drills and teamwork';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Junior+BJJ';
$grapplersHeroEyebrow = 'Junior Grapplers · Ages 9–15';
$grapplersHeroTitleHtml = 'Train Smart. <span class="text-gradient">Build real confidence.</span>';
$grapplersHeroDescription = 'Brazilian Jiu-Jitsu for tweens and teens in Kaohsiung. Same belt standards as Youth, with coaching that matches growing athletes. Safe, respected, and genuinely challenging.';
$grapplersHeroCtaSecondary = 'See a typical class';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY JUNIOR (9–15) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">Why Junior Grapplers (9–15) hits different</h2>
                <p class="mt-4 text-slate-400 text-lg">Bodies are stronger, attention spans longer, and emotions more complex — this is the window where grappling becomes a serious athletic habit without losing respect or play.</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For hesitant kids (and worried parents)</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">If your child is nervous, you're not alone. Many start unsure and discover confidence on the mat. We go slow, explain everything, and pair newer kids with patient partners. No throwing into the deep end.</p>
                    <p class="text-slate-400 text-xs">Tap culture is sacred — the instant they say stop, we stop. Injury risk drops with coached progression and matched partners.</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For real growth (not just belts)</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Juniors learn to solve problems under pressure, own their mistakes, and lead without drama. That translates to handling school stress, navigating peer drama, and building actual confidence.</p>
                    <p class="text-slate-400 text-xs">A belt at Catch is earned through genuine competency — not participation trophies. Kids notice the difference.</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">For kids who need a reason to get off the screen</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">BJJ is one of the few things that genuinely competes with a phone — because you have to be present. One confused second on the mat and you&apos;re under someone. That focus isn&apos;t forced. It&apos;s earned. Parents consistently notice the carryover within weeks.</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">What your athlete gets at Catch</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>A safe learning environment.</strong> Tap culture is non-negotiable. Coaches pair newer athletes with patient partners and scale intensity to match experience — not ego.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Real problem-solving skills.</strong> Instead of drilling the same move 20 times, coaches set constraints and athletes discover solutions under live pressure. That's how learning actually sticks.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>Measurable confidence growth.</strong> Within a few months, quieter kids find their voice, anxious kids learn to manage pressure, and all kids feel genuinely competent.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>A culture that values character.</strong> Respect, discipline, and how you treat your partner matter as much as technical skill. Coaches spotlight integrity, not drama.</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="Coach-led Brazilian Jiu-Jitsu instruction for Junior students at Catch Jiu Jitsu Kaohsiung"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Coaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Coaching scales with age — clear cues, honest feedback.</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg" alt="Junior BJJ students partnering in grappling drills — Catch Jiu Jitsu"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Partner+drills';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Partners rotate with purpose — everyone stays accountable.</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">Book your free trial class</button>
                <p class="text-slate-500 text-sm mt-4">No commitment. Coaches orient new athletes and parents. Intensity always matches experience.</p>
            </div>
        </section>

        <?php
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = 'A day in Junior Grapplers class';
        $grapplersTimelineIntro = 'Same rhythm families know from Youth — arrival, focus, warm-up, constraints-led technique, partner rounds, and line-up — with older-athlete standards.';
        $grapplersTimelineBadge = 'We use constraints-led pedagogy: coaches design the problem, athletes find the solution under real conditions.';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => 'Arrival &amp; greeting', 'text' => 'Coaches welcome each student by name. Shoes come off, hands are sanitized, and we set a calm start so newcomers feel seen within minutes.'],
            ['icon' => 'focus', 'title' => 'Meditation time', 'text' => 'We lead a short meditation to settle busy minds and step into class with intention — especially helpful for scholastic stress and after-school energy.'],
            ['icon' => 'warmup', 'title' => 'Warm-up', 'text' => 'We move through a focused warm-up so joints and lungs are ready for drilling and controlled rolling.'],
            ['icon' => 'technique', 'title' => 'Technique through a constraints-led approach', 'text' => 'We believe experience is the best teacher. Our staff design situations where athletes must solve grappling problems on the mat. With careful constraints, we guide them toward solutions they discover themselves — building sharper grapplers and deeper buy-in.'],
            ['icon' => 'partners', 'title' => 'Partner rounds', 'text' => 'Pairs rotate through coached rounds with tap-out culture emphasized every session so athletes feel in control of intensity and stops.'],
            ['icon' => 'lineup', 'title' => 'Line-up', 'text' => 'After class we line up, debrief what we learned, and announce an MVP — most valuable player — for someone who brought great attitude and effort.'],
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
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid leads Junior Grapplers with the same black-belt standards that built Catch — pressure-tested skill and honest communication.</p>
                        <p>Dan has trained Brazilian Jiu-Jitsu for almost 20 years and competed at a high level — including recent black belt wins such as Marianas Pro in Taiwan. He is also an undefeated MMA fighter (5-0), experience that shapes how he teaches composure when rounds get uncomfortable.</p>
                        <p>With juniors, Dan pushes clarity: what matters in a scramble, how to reset after a mistake, and how to train assertively without bullying partners. Parents hear him praise problem-solving and good attitude as loudly as any medal — because those traits decide who thrives as a teenager on the mats.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> 3rd Degree Brazilian Jiu-Jitsu Black Belt, Judo Black Belt.</p>
                        <p><strong class="text-slate-100">Safety philosophy:</strong> Until our young athletes get their first stripe (3-4 months) on their belt they cannot be submitted in live training, this makes any injury chance very low. Dan fuses Catch&apos;s curriculum (BJJ + judo movement + wrestling fundamentals) so juniors build grappling IQ that thrives in tournaments, school sports, and daily resilience.</p>
                        <p><strong class="text-slate-100">What families notice:</strong> quieter confidence when standing up for themselves, calmer responses when things do not go their way, and training partners who check in with each other after hard rounds.</p>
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
                        <p class="text-slate-100 font-semibold text-lg">Assistant Instructor · Bilingual Youth &amp; Junior Specialist, Gym Manager</p>
                        <p>Emma keeps Catch running day to day — and still shows up on the mat with a purple belt earned through real reps, including representing Kaohsiung at the National Games.</p>
                        <p>With Junior athletes, she expects more independence: mapping class plans, journaling techniques, and leading peers during warm-ups. She still reads the human underneath the rank — who needs pushed, who needs patience — and adjusts to each child. Her bilingual fluency keeps families in the loop in the language they speak at home.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> Purple belt in Brazilian Jiu-Jitsu, ~10 years training experience, National Games representative, bilingual (Chinese/English), full-time coaching and gym management.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> High-trust communication, individualized motivation, and culture that makes teenagers feel seen.</p>
                        <p><strong class="text-slate-100">Why athletes respond:</strong> Emma blends firm standards with warmth — the combo of coach and manager who genuinely cares.</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="james-pic.jpg" alt="Coach James — Catch Jiu Jitsu assistant instructor, Junior Grapplers coach, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/94a3b8?text=Coach+James';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Coach James · Assistant Instructor</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Assistant Instructor · Parent-Athlete Who Trains Beside His Kids</p>
                        <p>James is a purple belt with roughly eight years on the mats — calm under pressure, detail-oriented, and quietly competitive. He did not parachute into coaching from the sidelines: two of his own children train in Junior Grapplers, both now grey belts who have stood atop gold-medal spots on the podium.</p>
                        <p>That dual hat — dad and coach — shows up in how he talks to teenagers. He knows the juggle of school, nerves before brackets, and the temptation to compare yourself to teammates. James celebrates the slow grind of grey-belt fundamentals because he watches his own kids earn them the right way.</p>
                        <p>On the floor he is allergic to shortcuts. He wants positions that hold up against resistance and attitudes that hold up after a tough round. Athletes get direct feedback paired with encouragement; parents get honesty about effort versus outcomes. James reinforces that family culture extends to every teammate — no clowning on beginners, no coasting when it is your turn to lead a drill.</p>
                        <p><strong class="text-slate-100">Credentials:</strong> Purple belt in Brazilian Jiu-Jitsu, ~8 years training experience, father-coach embedded in the Junior program with junior athletes who have earned competitive gold while progressing through Catch's belt standards.</p>
                        <p><strong class="text-slate-100">Teaching style:</strong> Clear progressions, accountability without shame, and competition-aware coaching that still prizes respect and technical honesty.</p>
                        <p><strong class="text-slate-100">Why juniors listen:</strong> He models the lifestyle — training consistently, parenting athletes, and proving that discipline at home and discipline on the mat are the same muscle.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">How we teach juniors (and why it matters)</h2>
                <p class="mt-4 text-slate-400 text-lg">Most programs drill techniques. Catch teaches young athletes to think on the mat.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Constraints-Led Pedagogy</h3>
                        <p class="text-slate-300 leading-relaxed">Instead of “here&apos;s the move, repeat it,” coaches set up live rounds with specific constraints — like “pass without using your hands” or “escape using only frames.” Athletes have to <em>find</em> the solution under real resistance. That is how teenagers actually learn grappling.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Representative Learning</h3>
                        <p class="text-slate-300 leading-relaxed">Every drill stays alive. Juniors are not polishing dead moves against a static partner — they are solving problems against someone who is actively resisting and adapting.</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">Your Path, Not One Size Fits All</h3>
                        <p class="text-slate-300 leading-relaxed">A newer white belt and an experienced grey belt can run the same constraint game and both learn at their level. Nobody coasts. Nobody drowns. Progress is measurable and earned.</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">This is what separates gyms where kids are bored and stagnated, from gyms where athletes build skill that holds up in competition and daily life.</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="Junior BJJ instruction emphasizing problem-solving under pressure at Catch Jiu Jitsu"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">Coaches set the problem. Athletes find the solution.</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">Why this matters for ages 9–15</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• Athletes learn by doing, not memorizing</li>
                            <li>• Progress feels earned, not handed out</li>
                            <li>• Injury risk drops with tap culture and matched partners</li>
                            <li>• Confidence builds for school, sports, and competition</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS — PARENT FOCUS ========= -->
        <!-- [TESTIMONIALS: Replace with approved parent quotes & optional photos] -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">What parents say</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">Junior athletes and their families grow together — focus, grit, and friendships that survive puberty.</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">"My daughter was terrified of failing in front of others. Three months later she's asking to roll against the older kids — not because she's fearless, but because she trusts herself now."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Jennifer</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Fearful → Confident</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">"Our son was glued to screens and got anxious easily. Jiu-Jitsu gave him a real outlet — he comes home tired in the best way, sleeps better, and actually talks about what he learned."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Marcus</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Overwhelmed → Grounded</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">"We'd tried three other gyms. The difference here? Coaches actually know our kids' names and what they struggle with. They're not just teaching moves — they're raising young people."</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Angela</strong><br>
                        <span class="text-violet-400 text-xs font-medium">Anonymous gym → Real community</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">Junior belt framework</h2>
                <p class="text-center text-slate-500 text-sm mb-10">Ages 9–15 · Same standards as Youth Grapplers</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>A belt at Catch is not a reward for showing up. It is recognition that a student has developed genuine competency — the ability to perceive a problem on the mat and produce an effective response under real conditions. That standard does not bend for age, size, or how long a student has been attending.</p>
                    <p>This program is built for the long game. A student who joins Junior Grapplers at nine and earns a green belt has invested years developing skills that actually work — not belt stripes for participation.</p>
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
                    ['title' => 'Coach visibility & pacing', 'body' => 'Junior classes usually have 3-4 coaches on the mat, so every student is getting some 1 on 1 time — we catch bad habits before they become injuries.'],
                    ['title' => 'Age-appropriate intensity', 'body' => 'Hard rounds happen when the children are ready for the challenge. Intensity scales with readiness and weight class reality.'],
                    ['title' => 'Tap-out culture', 'body' => 'We train stopping the instant a partner taps or verbally stops — ownership of boundaries is how teenagers learn real courage.'],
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
                            <?php foreach ($juniorScheduleRows as $row): ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars((string) $row['day_of_week'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['start_time'], ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string) $row['end_time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_schedule_row_ages_label($row, 'junior', 'en'), ENT_QUOTES, 'UTF-8'); ?></td>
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
                $juniorFaqs = array(
                    array('q' => 'Is my child ready - zero experience?', 'a' => 'Yes. We start with fundamentals designed for kids who are brand new. Coaches assess your child first, build safety and basics gradually. Most of our strongest Juniors started completely new.'),
                    array('q' => 'Is it actually safe?', 'a' => 'Yes. Tap culture is non-negotiable - the instant they tap or say stop, we stop. Coaches pair newer kids with patient, respectful partners. Intensity scales with experience. If your child has past injuries or health concerns, tell us and we adjust.'),
                    array('q' => 'What if my child gets scared or wants to quit?', 'a' => 'Many kids are nervous the first few weeks - that is totally normal. Coaches go slow and explain everything. We recommend sticking with it for 4-6 classes before deciding. Often the breakthrough happens around week 3-4 when they realize they can actually do this.'),
                    array('q' => 'How often should we train?', 'a' => 'Twice weekly is the minimum we accept, kids who can only train once a week don&apos;t make enough progress and hold back the class. 3 or more times per week and you will see them progress very quickly.'),
                    array('q' => 'Will this help with school stress or anxiety?', 'a' => 'Many parents notice it. A predictable structure, honest feedback, and solving problems under pressure helps anxious kids feel more grounded. Some kids journal what they learned, others just sleep better.'),
                    array('q' => 'What about bullying or cliques?', 'a' => 'Respect and partner care are non-negotiable at Catch. We actively discourage cliques and spotlight kids who help others. Coaches know every student by name and what they struggle with. If something feels off, tell us immediately.'),
                    array('q' => 'What should they bring to the first class?', 'a' => 'For the free trial: fitted athletic clothing (no zippers, no jewelry), a water bottle. Once enrolled: a quality youth gi protects fingers and shows commitment - staff helps with sizing. Hygiene and trimmed nails are expected.'),
                );
                foreach ($juniorFaqs as $faq):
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
                <h2 class="text-3xl font-bold text-slate-100 mb-2">How to get started (no pressure)</h2>
                <p class="text-slate-400 mb-8">Free trial class, then flexible monthly membership. No contracts. Many families train together with sibling discounts.</p>

                <div class="grid md:grid-cols-3 gap-4 mb-10">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">Weekdays</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                        <p class="text-xs text-slate-500 mt-3">Perfect if school schedule allows mid-week</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">Weekends</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                        <p class="text-xs text-slate-500 mt-3">Sat/Sun classes fit most schedules</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">Unlimited</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,500</p>
                        <p class="text-slate-400 text-sm mt-1">per month</p>
                        <p class="text-xs text-slate-500 mt-3">Best value if training 3+ times weekly</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">Every membership includes</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Access to all Junior classes (within your package)</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Constraints-led pedagogy coaching from certified instructors</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Structured progression tracking and honest feedback on growth</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Belt testing when ready</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>Community events and a culture that values character</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">Here's the real deal</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">Start with a free trial class — no credit card needed. If your child loves it and you see the growth, pick a package that fits your family's schedule and budget.</p>
                        <p class="text-slate-400 text-xs mb-3">We offer sibling discounts — many families train together. Flexible scheduling. No long-term contracts.</p>
                        <p class="text-slate-400 text-xs italic">We make money when families are happy and seeing real progress — not when you feel locked in.</p>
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
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">Your athlete&apos;s first class is free</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">No pressure to enroll. Just come try it. Coaches will match intensity to experience, explain how we teach, and answer every parent question.</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        Learn constraints-led methodology
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Train with respectful, driven partners
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        Build skill without ego or hazing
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
                    · <a href="youth-grapplers.php" class="hover:text-white">Youth (5–8)</a>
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
