<?php
declare(strict_types=1);

/**
 * 成人柔術班（16+ 歲）— 繁體中文版
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'zh';
$grapplersProgram = 'adult';
$canonicalPath = '/adult-grapplers-zh.php';
$pageUrl = SITE_URL . $canonicalPath;
$altEn = SITE_URL . '/adult-grapplers.php';

$adultDayZh = [
    'Monday' => '星期一',
    'Tuesday' => '星期二',
    'Wednesday' => '星期三',
    'Thursday' => '星期四',
    'Friday' => '星期五',
    'Saturday' => '星期六',
    'Sunday' => '星期日',
];

$adultScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'adult', true)
    : grapplers_schedule_fallback('adult', true);

$pageTitle = '成人柔術班（16+ 歲）｜高雄巴西柔術｜Catch Jiu Jitsu';
$pageDescription = '高雄 16 歲以上巴西柔術：初學友善、全國賽事隊深度，BJJ＋柔道＋摔角一館搞定。立即預約免費體驗。';
$ogImage = SITE_URL . '/dan-2.jpg';

// ── JSON-LD @graph ───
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
            'inLanguage' => 'zh-Hant',
        ],
        [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => '首頁', 'item' => SITE_URL . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => '成人柔術班（16+ 歲）', 'item' => $pageUrl],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => '成人柔術班 — 巴西柔術（16+ 歲）',
            'alternateName' => 'Adult Grapplers — Brazilian Jiu-Jitsu (Ages 16+)',
            'description' => '在高雄 Catch Jiu Jitsu，為成人提供扎實的巴西柔術——初學友善、賽事隊深度，並整合柔道與摔角訓練。',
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
            'educationalLevel' => '初階至進階（16+ 歲）',
            'teaches' => [
                '巴西柔術基礎與實戰訓練',
                '柔道摔法與站立角力',
                '摔角擒抱與上位控制',
                '比賽準備與運動精神',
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
                'inLanguage' => ['zh-Hant', 'en'],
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
            'jobTitle' => '總教練',
            'image' => ['@id' => $danImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => ['Brazilian Jiu-Jitsu', '柔道', 'MMA', '比賽指導'],
            'award' => ['Marianas Pro Taiwan — 黑帶組冠軍', '職業 MMA 不敗戰績（5–0）'],
            'description' => 'Catch Jiu Jitsu 總教練；近二十年柔術資歷，Marianas Pro 黑帶冠軍，職業 MMA 不敗，培育台灣頂尖格鬥運動員。',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#steven',
            'name' => 'Steven Lee',
            'jobTitle' => '柔道教練',
            'image' => ['@id' => $stevenImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => ['柔道', 'Brazilian Jiu-Jitsu', '站立角力', '比賽禮儀'],
            'description' => '柔道黑帶、巴西柔術藍帶——全國冠軍與國際賽經驗，強調效率、互助與場內外正確心態。',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#charles',
            'name' => 'Charles',
            'jobTitle' => '助理教練',
            'image' => ['@id' => $charlesImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => ['Brazilian Jiu-Jitsu', '守護', '破壽', '比賽策略'],
            'description' => 'Catch Jiu Jitsu 助理教練——全國運亞軍、ASJJF 無限制級冠軍，全面型角力選手，專精現代守護與破壽。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => '高雄 Catch Jiu Jitsu 成人巴西柔術課程',
            'description' => '成人在高雄 Catch Jiu Jitsu 進行巴西柔術訓練。',
            'caption' => 'Catch Jiu Jitsu 高雄成人柔術班',
            'representativeOfPage' => true,
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $danImageUrl . '#portrait',
            'url' => $danImageUrl,
            'contentUrl' => $danImageUrl,
            'name' => 'Dan Reid — Catch Jiu Jitsu 高雄總教練',
            'description' => '總教練肖像 — 巴西柔術三段黑帶與柔道黑帶。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $stevenImageUrl . '#portrait',
            'url' => $stevenImageUrl,
            'contentUrl' => $stevenImageUrl,
            'name' => 'Steven Lee — Catch Jiu Jitsu 柔道教練',
            'description' => '柔道黑帶教練肖像。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $charlesImageUrl . '#portrait',
            'url' => $charlesImageUrl,
            'contentUrl' => $charlesImageUrl,
            'name' => 'Charles — Catch Jiu Jitsu 助理教練',
            'description' => '守護與破壽專項教練肖像。',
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
<html lang="zh-Hant" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW" href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($altEn, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($altEn, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="高雄成人巴西柔術,16歲以上柔術,成人柔術班,Catch Jiu Jitsu,adult grapplers Kaohsiung">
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
$grapplersNavLang = 'zh';
$grapplersNavActive = 'adult';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = 'dan-2.jpg';
$grapplersHeroImageAlt = '成人在高雄 Catch Jiu Jitsu 進行巴西柔術訓練——基礎、對練與賽事隊';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Adult+BJJ';
$grapplersHeroEyebrow = '成人柔術班 · 16+ 歲';
$grapplersHeroTitleHtml = '練出真功夫。<span class="text-gradient">零基礎也歡迎。</span>';
$grapplersHeroDescription = '高雄成人巴西柔術——初學友善、限制引導式教學、拍地文化優先，以及曾在台灣最高層級比賽過的教練團隊。';
$grapplersHeroCtaPrimary = '預約免費體驗';
$grapplersHeroCtaSecondary = '了解我們怎麼教';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY ADULT (16+) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">為什麼成人在 Catch 訓練</h2>
                <p class="mt-4 text-slate-400 text-lg">無論你是完全新手、暫停後回鍋，還是在追獎牌——你都能獲得結構、優質搭檔，以及在台灣最高水準比賽過的教練。</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給完全新手</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">不需武術背景。許多會員從二十、三十歲，甚至更晚才開始。我們的課程在對練前先建立真正的技術與信心——你不會被直接丟進深水區。</p>
                    <p class="text-slate-400 text-xs">文化很重要：早拍、認真練、尊重搭檔。訓練空間保持技術導向且友善。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給想改變生活的人</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">會員常說：身體更強、睡眠更好、專注力更銳利，還有真誠的夥伴關係。柔術同時鍛鍊體能與心理韌性——那種在墊外也持續的力量。</p>
                    <p class="text-slate-400 text-xs">許多成人會員的孩子也在幼兒或青少年班。場上共同的語言，常讓家庭關係更緊密。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給認真選手</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">Catch 擁有台灣最強的賽事隊之一——每位成人會員，無論是否比賽，都在同一套嚴謹教學法下訓練。柔術＋柔道＋摔角，完整整合。</p>
                    <p class="text-slate-400 text-xs">教練同時支持休閒深度與衝台目標，不帶自我。你的路線由你決定。</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">你真正得到什麼</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>初學友善的結構。</strong> 暖身 → 技術 → 情境練習 → 對練（準備好時）。強度相同，節奏因人而異。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>完整的角力工具箱。</strong> 柔術負責地面、柔道負責摔法與站立、摔角負責擒抱——就像真實對戰那樣運作。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>誠實的指導。</strong> 教練會指出哪些有效、哪些需要加強——讓你進步更快，而不只是感覺良好。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>你想再見的搭檔。</strong> 拍地文化與清楚界線，讓你能認真訓練，又不會受傷。</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="dan-comp.jpg" alt="成人在高雄 Catch Jiu Jitsu 進行巴西柔術比賽訓練"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Competition';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">經比賽驗證的指導——可選，絕不強迫。</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="xiaoniu-comp2.jpg" alt="成人在 Catch Jiu Jitsu 進行摔角與角力練習"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Drills';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">柔術、柔道、摔角——一館、一個社群。</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">預約免費體驗</button>
                <p class="text-slate-500 text-sm mt-4">無需承諾。教練會帶領新手入門，對練強度依你的程度調整。</p>
            </div>
        </section>

        <?php
        // Layout: 'cards' (no photos) or 'images' (photo timeline — set $grapplersTimelineLayout = 'images' when you have suitable shots)
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = '一堂典型的成人課';
        $grapplersTimelineIntro = '結構化暖身、技術教學、情境練習與實戰對練——依你的程度調整。';
        $grapplersTimelineBadge = '我們採用限制引導式教學：教練設計問題，你在真實條件下找出解答。';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => '到館與報到', 'text' => '換裝、伸展、打招呼。教練記得常客，幾分鐘內帶領新手——道服或無道服、基礎班或進階班。'],
            ['icon' => 'warmup', 'title' => '暖身', 'text' => '關節準備、動作練習與啟動，讓身體準備好技術與對練——不是冷身體直接硬拚。'],
            ['icon' => 'technique', 'title' => '技術與情境練習', 'text' => '教練聚焦一個主題——位置、掃技、過 guard 或降伏——再以清楚限制的情境回合，讓你在壓力下解題。'],
            ['icon' => 'standup', 'title' => '站立與整合', 'text' => '依當日課程，柔道摔法或摔角進攻融入柔術回合，讓你的打法從站立到地面都連貫。'],
            ['icon' => 'sparring', 'title' => '對練（準備好時）', 'text' => '控制式回合，拍地文化置於核心。新手多練習；有經驗者帶目的對練——教練盡可能配對合適搭檔。'],
            ['icon' => 'cooldown', 'title' => '收操與回顧', 'text' => '簡短總結與發問時間——哪些有效、要複習什麼，以及如何把這堂課帶進 open mat 或比賽準備。'],
        ];
        include __DIR__ . '/includes/grapplers_class_timeline.php';
        ?>

        <!-- ========= 4. MEET YOUR COACH ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-12">認識你的教練</h2>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <!-- [PHOTO: Dan Reid professional headshot — swap when you have studio portrait] -->
                    <figure class="mx-auto lg:mx-0">
                        <img src="IMG_8762.jpg" alt="Dan Reid — Catch Jiu Jitsu 總教練，巴西柔術三段黑帶與柔道黑帶，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a78bfa?text=Coach+Dan';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Dan Reid · 總教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid 以黑帶標準打造 Catch 成人課程——技術經得起壓力測試、回饋誠實，初學者與選手都在同一間訓練房。</p>
                        <p>Dan 練習巴西柔術近二十年並持續在高水準賽場驗證——包含近期在台灣 Marianas Pro 的黑帶冠軍。他也是職業 MMA 不敗選手（5–0）。儘管戰績亮眼，他更以培育國內頂尖格鬥運動員的教練身分聞名。</p>
                        <p><strong class="text-slate-100">教學法：</strong> Dan 不開「本週一招」的課。他設計實戰問題——有明確限制的情境對練，讓你在壓力下找出真正解法。初學者在自己的層級解題；進階學員挖得更深。每個人都進步更快。</p>
                        <p><strong class="text-slate-100">面對成人：</strong> Dan 強調壓力下的清晰：混戰裡優先什麼、失誤後如何重置、如何認真訓練卻不傷搭檔。無論你追求體能、防身信心或獎台，都會得到同樣的尊重與細節。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術三段黑帶、柔道黑帶。</p>
                        <p><strong class="text-slate-100">指導理念：</strong> 拍地是神聖的；強度隨準備度調整；自尊留在門外。Dan 整合柔術、柔道移動與摔角基礎，讓你的角力在運動、防身與日常生活中都站得住腳。</p>
                        <p><strong class="text-slate-100">會員常說：</strong> 技術進步更快、出錯時更冷靜，以及會督促你前進的社群。</p>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl md:text-3xl font-bold text-slate-100 text-center mt-14 mb-8">專項教練</h3>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="steven (1).jpg" alt="Steven Lee — Catch Jiu Jitsu Judo coach, Kaohsiung"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/c4b5fd?text=Coach+Steven';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Steven Lee · 柔道教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">柔道教練 · 全國冠軍與國際賽選手</p>
                        <p>Steven 練習柔道超過十年——全國冠軍、國際賽代表，以及深刻影響 Catch 成人站立訓練的禮儀素養。</p>
                        <p>他教導最大效率、互助共榮，以及在壓力下保持沉著。站立技術直接融入柔術——摔法不會與地面脫節。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 柔道黑帶、巴西柔術藍帶。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 技術精準、文化尊重，強度循序漸進，初學者也能跟上。</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="charles.jpg" alt="Charles — Catch Jiu Jitsu 助理教練，守護與破壽專家，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/94a3b8?text=Coach+Charles';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Charles · 助理教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">助理教練 · 守護與破壽</p>
                        <p>Charles 是非常全面的角力選手，無論上位或下位都能自如發揮。全國運亞軍、多屆 ASJJF 無限制級冠軍。</p>
                        <p>想建立完整比賽風格的成人，會學會贏得第一次交換、破壞所有人的守護，並擁有難以通過的 guard。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 全國運亞軍、ASJJF 無限制級冠軍。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 高節奏操練、貼近比賽實戰、清晰提示，適合喜愛現代比賽風格的成人學員。</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">我們怎麼教（以及為什麼重要）</h2>
                <p class="mt-4 text-slate-400 text-lg">多數柔術館反覆練招式。Catch 教你思考。</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">限制引導式教學法</h3>
                        <p class="text-slate-300 leading-relaxed">不是「教你一招，重複二十次」，而是教練設計有明確限制的實戰對練——例如「不用手過 guard」或「只用腳法逃離下位 mount」。你必須在真實壓力下<em>找出</em>解法。神經系統學得更快，因為條件貼近真實比賽。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">代表性學習</h3>
                        <p class="text-slate-300 leading-relaxed">每個練習都保持「活」的狀態。你不是對靜止對手打磨死招式——你是在主動抵抗的搭檔身上解題。大腦就是這樣真正學會角力的。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">你的路線，不是一刀切</h3>
                        <p class="text-slate-300 leading-relaxed">初學者與黑帶可以跑同一個限制遊戲，卻都在自己的層級學習。沒人無聊，也沒人超出能力。進步可以衡量。</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">這就是讓道館多年原地踏步，與能讓學員快速真正進步的道館之間的差別。</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="成人巴西柔術技術教學——強調在壓力下解題"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">教練設定問題。你找出解答。</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">為什麼這對初學者很重要</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• 透過實作學習，而非死記招式</li>
                            <li>• 進步感真實，不是假象</li>
                            <li>• 受傷風險降低，因為你在解題，而不只是反覆練</li>
                            <li>• 信心建立更快（而且更持久）</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS — BEGINNER FOCUS ========= -->
        <!-- [TESTIMONIALS: Replace with approved member quotes & optional photos] -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">會員怎麼說</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">成人為體能、比賽、紓壓與社群而練——以下是初學者真實的體驗。</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「我一開始很害怕。但教練不會讓你難堪——他們讓你在學習時感到安全。兩年後，我變強了，也真的相信自己能夠、也會拿下金牌。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Marvin</strong><span class="text-slate-500"> · 32 歲開始，零柔術經驗</span><br>
                        <span class="text-violet-400 text-xs font-medium">緊張 → 有信心</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「我試過只反覆練同一招的道館。這裡每堂課真的在教我在墊上思考。我進步快很多。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Daniel</strong><span class="text-slate-500"> · 會員，29 歲</span><br>
                        <span class="text-violet-400 text-xs font-medium">挫折 → 持續進步</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">「Catch 是我第一個文化真的做到所說的道館。『拍地是神聖的』不是口號——他們是認真的。零自我，高標準。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">James</strong><span class="text-slate-500"> · 會員，35 歲</span><br>
                        <span class="text-violet-400 text-xs font-medium">懷疑 → 全心投入</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">成人腰帶進階（ASJJF）</h2>
                <p class="text-center text-slate-500 text-sm mb-10">16+ 歲 · ASJJF 標準</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>在 Catch，腰帶不是出席獎。它代表學員已具備真正的能力——在墊上察覺問題，並在真實條件下做出有效回應。這個標準不因年齡、體型或訓練多久而打折。</p>
                    <p>成人腰帶靠穩定訓練、技術深度與時間累積——主要晉級之間通常以年計，標準在比賽與日常對練中都站得住腳。</p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php
                    $belts = [
                        ['name' => '白', 'border' => 'border-slate-300/80', 'time' => '通常 1–2 年', 'learning' => '生存、姿勢、基本逃脫與位置。學會安全訓練與拍地溝通。', 'before' => '穩定出席、理解道館文化、對練不恐慌也不傷人。'],
                        ['name' => '藍', 'border' => 'border-blue-500/70', 'time' => '通常 2–4 年', 'learning' => '建立完整打法：守 guard、過 guard 鏈、連結攻擊。', 'before' => '核心位置技術深度、有意圖地對練或比賽、能帶新手。'],
                        ['name' => '紫', 'border' => 'border-purple-500/70', 'time' => '通常 2–4 年', 'learning' => '精煉個人風格、進階轉換、帶人與疲勞下解題。', 'before' => '位置理解深厚、比賽或對練達相當水準、場上領導力。'],
                        ['name' => '棕', 'border' => 'border-amber-600/70', 'time' => '通常 1–3 年', 'learning' => '打磨細節、教基礎、高強度比賽中保持冷靜。', 'before' => '核心系統成熟、貢獻道館文化、教學清晰。'],
                        ['name' => '黑', 'border' => 'border-slate-900/80 ring-2 ring-violet-500/30', 'time' => '多年投入', 'learning' => '終身學習——教學、創新、體現武道。', 'before' => '多年來在技術、教學與品格上展現卓越。'],
                    ];
                    foreach ($belts as $b):
                    ?>
                    <div class="cjj-panel rounded-2xl p-6 transition border-t-4 <?php echo $b['border']; ?>">
                        <h3 class="text-lg font-black text-slate-100 mb-4"><span class="uppercase tracking-wide"><?php echo htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8'); ?> 帶</span> <span class="text-slate-500 font-bold normal-case">— <?php echo htmlspecialchars($b['time'], ENT_QUOTES, 'UTF-8'); ?></span></h3>
                        <p class="text-xs uppercase tracking-wide text-violet-400 mb-2">學習解題</p>
                        <p class="text-slate-400 text-sm mb-4 leading-relaxed"><?php echo htmlspecialchars($b['learning'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs uppercase tracking-wide text-violet-400 mb-2">晉級前</p>
                        <p class="text-slate-400 text-sm leading-relaxed"><?php echo htmlspecialchars($b['before'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <p class="text-center text-slate-200 font-medium mt-12 max-w-2xl mx-auto leading-relaxed">在 Catch，每一條腰帶都有意義——正因為我們不輕易發放。</p>
                <p class="text-center text-sm text-slate-500 mt-10">晉級有疑問？課後問教練，或查看<a href="faq-zh.php" class="text-violet-400 hover:text-violet-300 underline">常見問題</a>。</p>
            </div>
        </section>

        <!-- ========= 7. SAFETY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-10">安全與監督</h2>
            <div class="rounded-2xl border border-amber-500/25 bg-amber-500/[0.06] p-8 md:p-10 mb-8">
                <p class="text-slate-200 text-center text-lg font-medium">採用限制引導式教學法，每堂課生動、有趣，而最重要的是——安全。</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $safety = [
                    ['title' => '教練在場與節奏', 'body' => '課程夠結構化，教練能在習慣變危險前介入——對新手尤其重要。'],
                    ['title' => '分級強度', 'body' => '高強度對練在同意與配對下進行。強度隨經驗與目標調整。'],
                    ['title' => '拍地文化', 'body' => '搭檔拍地或喊停就立刻停——邊界自主是長期訓練的基礎。'],
                    ['title' => '防傷習慣', 'body' => '結構化暖身、控制進入對練、衛生要求比照嚴肅運動計畫。'],
                    ['title' => '緊急應變', 'body' => '工作人員具急救預期；緊急聯絡人建檔；疏散路線與事件通報流程清楚。'],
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
                                <th class="px-4 py-3">星期</th>
                                <th class="px-4 py-3">時間</th>
                                <th class="px-4 py-3">課程</th>
                                <th class="px-4 py-3">年齡</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10 text-slate-300">
                            <?php foreach ($adultScheduleRows as $row): ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($adultDayZh[$row['day_of_week']] ?? (string) $row['day_of_week'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) ($row['_start_disp'] ?? $row['start_time']), ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string) ($row['_end_disp'] ?? $row['end_time']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string) ($row['name_zh'] ?: $row['name']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_program_ages_label('adult', 'zh'), ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="index-zh.php" class="inline-flex justify-center border border-white/15 hover:border-violet-500/40 text-slate-200 font-semibold py-3 px-6 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] transition">查看所有課程（首頁）</a>
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/30 transition">預約免費體驗</button>
                </div>
            </div>
        </section>

        <!-- ========= 9. FAQ ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-3xl">
            <h2 class="text-3xl font-bold text-slate-100 text-center mb-10">預約前有疑問？</h2>
            <div class="space-y-3">
                <?php
                $adultFaqs = [
                    ['q' => '我完全沒有武術基礎，真的可以嗎？', 'a' => '可以。我們從第一天就用專為成人新手設計的基礎課開始。許多會員從二十、三十，甚至四十歲後才開始——完全不需先前經驗。'],
                    ['q' => '會受傷嗎？', 'a' => '拍地文化在 Catch 沒有商量餘地——你一拍或喊停，我們立刻停。教練會把新手配給有經驗、負責任的搭檔。有教練帶領的進度與尊重界線的搭檔，受傷風險會明顯降低。'],
                    ['q' => '我體能不好怎麼辦？', 'a' => '柔術會讓你變強。從你現在的狀態開始，照自己的節奏練，體能會自然跟上。許多會員說持續訓練 2–3 個月後，睡眠更好、精力更足、力量可見提升。'],
                    ['q' => '這是不是只給想比賽的人？', 'a' => '不是。比賽完全自願。許多會員為體能、紓壓、信心與社群而練。教練同樣支持休閒與競賽路線。'],
                    ['q' => '我在其他道館練過怎麼辦？', 'a' => '我們先看你的習慣與安全，再整合到合適程度。寧可重建基礎，也不讓自我跳過步驟。多數轉館都很順利。'],
                    ['q' => '一週要練幾次？', 'a' => '每週兩次可維持穩定進步。三次以上若恢復得過來會更快。但先從每週 2 次開始，再慢慢增加。穩定比偶爾拼命重要。'],
                    ['q' => '第一堂課要帶什麼？', 'a' => '免費體驗：合身運動服（無拉鍊、無飾品）。之後上道服課可再買道服——工作人員可協助尺寸。無道服課穿緊身衣與短褲。'],
                    ['q' => '多久才會覺得自己知道在做什麼？', 'a' => '多數初學者在第 3–4 個月會感到稱職。你還不會是高手，但會理解位置、逃脫與如何安全對練。持續訓練後，真正的進步才會啟動。'],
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
            <p class="text-center mt-10 text-slate-500 text-sm">還有疑問？請見完整<a href="faq-zh.php" class="text-violet-400 hover:text-violet-300 underline">常見問題</a>，或傳訊息給我們——很樂意聊聊。</p>
        </section>

        <!-- ========= 10. PRICING — CONVERSION-FRIENDLY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-5xl">
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <h2 class="text-3xl font-bold text-slate-100 mb-2">費用與報名</h2>
                <p class="text-slate-400 mb-8">成人會員方案——新台幣計價。無長期綁約。先免費體驗，看看 Catch 是否適合你的生活。</p>

                <div class="grid md:grid-cols-2 gap-4 mb-10 max-w-2xl mx-auto">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">先試試</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">十堂券</p>
                        <p class="text-slate-400 text-sm mt-3 font-medium">NT$4,000</p>
                        <p class="text-slate-500 text-xs mt-1">三個月內使用</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">最適合長期投入</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">月票無限堂</p>
                        <p class="text-slate-400 text-sm mt-3 font-medium">NT$3,500<span class="text-xs">/月</span></p>
                        <p class="text-slate-500 text-xs mt-1">隨時可取消</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">每個方案都包含</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>所有成人柔術、柔道、摔角課程</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>教練設計的進度回饋</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>升帶考核與晉級路徑</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>社群活動與道館文化</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">我們的建議</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">先免費體驗。若感覺對了，買十堂券，看看教學法與社群是否符合你的目標。準備好了再升級月票。</p>
                        <p class="text-slate-400 text-xs">沒有壓力、沒有長期綁約。我們在你滿意時才賺到錢——不是把你綁住。</p>
                    </div>
                </div>

                <div class="text-center mt-10">
                    <p class="text-slate-400 text-sm mb-6">準備開始了嗎？</p>
                    <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-4 px-10 rounded-xl shadow-lg shadow-violet-900/40 transition hover:scale-[1.02]">預約免費體驗</button>
                </div>
            </div>
        </section>

        <!-- ========= 11. FINAL CTA — SUMMARY & URGENCY ========= -->
        <section class="container mx-auto px-4 pb-20 max-w-4xl">
            <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-violet-900/80 via-indigo-950 to-[#08080a] p-10 md:p-14 text-center shadow-2xl shadow-black/40">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">第一堂課免費</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">沒有加入壓力。來試試就好。教練會依你的程度調整強度、說明我們怎麼教，並回答你的每個問題。</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        學習限制引導式教學法
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        認識支持的搭檔
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        無懼、無評判地訓練
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-white text-violet-800 hover:bg-slate-100 font-bold py-4 px-12 rounded-xl shadow-lg transition hover:scale-[1.02]">預約體驗</button>
                    <a href="faq-zh.php" class="inline-flex justify-center border border-white/30 hover:border-white text-white font-semibold py-4 px-12 rounded-xl transition bg-white/5 hover:bg-white/10">先看常見問題</a>
                </div>

                <p class="text-white/60 text-sm mb-6">預約前有疑問？我們<button type="button" class="js-open-trial-modal inline-link-style text-white underline hover:text-violet-200">隨時解答</button>。</p>
                <hr class="border-white/10 mb-6">
                <p class="text-white/50 text-xs">
                    <a href="index-zh.php" class="hover:text-white">首頁</a>
                    · <a href="junior-grapplers-zh.php" class="hover:text-white">青少年（9–15）</a>
                    · <a href="youth-grapplers-zh.php" class="hover:text-white">幼兒（5–8）</a>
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
