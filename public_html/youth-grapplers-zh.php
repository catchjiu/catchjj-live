<?php
declare(strict_types=1);

/**
 * 幼兒柔術班（5–8 歲）— 繁體中文版落地頁
 * Section comments mark areas for photo swaps and assistant coach bios.
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'zh';
$grapplersProgram = 'youth';
$canonicalPath = '/youth-grapplers-zh.php';
$pageUrl = SITE_URL . $canonicalPath;
$altEn = SITE_URL . '/youth-grapplers.php';

$youthDayZh = [
    'Monday' => '星期一',
    'Tuesday' => '星期二',
    'Wednesday' => '星期三',
    'Thursday' => '星期四',
    'Friday' => '星期五',
    'Saturday' => '星期六',
    'Sunday' => '星期日',
];

$youthScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'youth', true)
    : grapplers_schedule_fallback('youth', true);

$pageTitle = '幼兒柔術班（5–8 歲）｜高雄兒童巴西柔術｜Catch Jiu Jitsu';
$pageDescription = '高雄 5–8 歲兒童巴西柔術課程：在安全、有趣且注重技術的環境中建立自信與協調。立即預約免費試聽課。';
$ogImage = SITE_URL . '/Untitled-2.jpg';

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
            'inLanguage' => 'zh-Hant',
        ],
        [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => '首頁',
                    'item' => SITE_URL . '/',
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => '幼兒柔術班（5–8 歲）',
                    'item' => $pageUrl,
                ],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => '幼兒柔術班 — 巴西柔術（5–8 歲）',
            'alternateName' => 'Youth Grapplers — Brazilian Jiu-Jitsu (Ages 5–8)',
            'description' => '透過適齡的巴西柔術、柔道基本動作與摔角移動，在高雄前金區 Catch Jiu Jitsu 培養動作協調、專注與自信。',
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
            'educationalLevel' => '初階至中階（5–8 歲）',
            'teaches' => [
                '巴西柔術基礎',
                '安全倒地與移動',
                '搭檔合作與尊重',
                '透過摔角遊戲解題',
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
                ['@id' => $pageUrl . '#emma'],
                ['@id' => $pageUrl . '#zoe'],
            ],
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#dan-reid',
            'name' => 'Daniel Reid',
            'alternateName' => ['Dan Reid', '丹·瑞德'],
            'jobTitle' => '總教練',
            'image' => ['@id' => $danImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => ['Brazilian Jiu-Jitsu', '柔道', '兒童武術教學', '幼兒動作發展'],
            'award' => [
                'Marianas Pro Taiwan — 黑帶組冠軍',
                '職業 MMA 不敗戰績（5–0）',
            ],
            'description' => 'Catch Jiu Jitsu 總教練，練習巴西柔術近二十年，被視為亞洲頂尖柔術教練之一；將競技磨練與兒童發展取向結合，帶領幼兒柔術課程。',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#emma',
            'name' => 'Emma',
            'jobTitle' => '助理教練',
            'image' => ['@id' => $emmaImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                '兒童武術教學',
                '雙語教學',
                '道館營運',
            ],
            'award' => [
                '全國運動會代表（高雄）',
            ],
            'description' => 'Catch Jiu Jitsu 助理教練暨道館經理——巴西柔術紫帶、約十年訓練資歷，中英雙語，擅長以直覺與彈性引導幼兒。',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#zoe',
            'name' => 'Zoe',
            'jobTitle' => '助理教練',
            'image' => ['@id' => $zoeImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                '兒童武術教學',
                '體育教育',
                '幼兒動作發展',
            ],
            'award' => [
                '全國運動會代表（高雄）',
            ],
            'description' => 'Catch Jiu Jitsu 助理教練——巴西柔術紫帶、約十年摔角柔術經驗，高雄美國學校體育教師，幼兒柔術班專長。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => '高雄 Catch Jiu Jitsu 幼兒巴西柔術課程',
            'description' => '5–8 歲孩童在高雄 Catch Jiu Jitsu 進行巴西柔術課程。',
            'caption' => 'Catch Jiu Jitsu 高雄幼兒柔術班',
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
            '@id' => $emmaImageUrl . '#portrait',
            'url' => $emmaImageUrl,
            'contentUrl' => $emmaImageUrl,
            'name' => 'Emma — Catch Jiu Jitsu 高雄助理教練',
            'description' => '助理教練肖像 — 雙語幼兒教學與道館經理。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $zoeImageUrl . '#portrait',
            'url' => $zoeImageUrl,
            'contentUrl' => $zoeImageUrl,
            'name' => 'Zoe — Catch Jiu Jitsu 高雄助理教練',
            'description' => '助理教練肖像 — 幼兒柔術專長與體育教育背景。',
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
    <meta name="keywords" content="高雄兒童巴西柔術,幼兒柔術班,兒童柔術5到8歲,Catch Jiu Jitsu,youth grapplers Kaohsiung">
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
$grapplersNavActive = 'youth';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = 'Untitled-2.jpg';
$grapplersHeroImageAlt = '5–8 歲孩童在高雄 Catch Jiu Jitsu 幼兒巴西柔術課程中開心練習 — 安全遊戲與基礎動作';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Youth+BJJ';
$grapplersHeroEyebrow = '幼兒柔術班 · 5–8 歲';
$grapplersHeroTitleHtml = '建立自信、協調與勇氣 — <span class="text-gradient">兒童巴西柔術（5–8 歲）</span>';
$grapplersHeroDescription = '讓小摔跤手透過遊戲與解題發現潛能——教練團隊優先守護安全、尊重與真實技術。';
$grapplersHeroCtaSecondary = '看看一堂課怎麼上';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY YOUTH (5–8) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">為什麼 5–8 歲很適合開始柔術</h2>
                <p class="mt-4 text-slate-400 text-lg">這個階段的孩子愛動、能跟上簡單指令，又保有天生的玩心——非常適合用遊戲方式學習摔角，而不是死背招式。</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給家長：「5-8 歲會不會太小？」</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">五到八歲是很棒的起步年齡。孩子有勇敢嘗試的心，有能力跟上指令，卻還沒有自我。我們的課程會隨著每個孩子的成熟度調整——沒有壓力、不用裝硬。</p>
                    <p class="text-slate-400 text-xs">每個練習我們都會配對搭檔，盡量給孩子適當挑戰，也給他們最大的進步機會。拍手文化代表你的孩子永遠有停止鈕。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">為真實技能（不是家托所）</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">我們透過遊戲教真正的摔角基礎。孩子在真實壓力下解題、獲得肢體控制、硬闖腰帶。這份自信會帶到操場、教室，和人生其他地方。</p>
                    <p class="text-slate-400 text-xs">沒有參與獎。如果你的孩子晉升了，代表他做出真的功夫。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給尋求社群的家庭</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">你的孩子不只在學教練的招式——他在加入一個互相尊重的群體。家長在旁邊交起朋友。許多家庭訓練了好多年。手足還有優惠。</p>
                    <p class="text-slate-400 text-xs">這是孩子真正歸屬的地方，不是你丟下來就走的補習班。</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">你的孩子真正得到什麼</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>適齡的課程流程。</strong> 到館 → 靜心 → 暖身 → 解題練習 → 搭檔回合 → 列隊。孩子永遠知道下一步。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>玩出真功夫。</strong> 限制式遊戲先教平衡、倒地與尊重搭檔，再進入更進階的技巧。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>以孩子為先的教練。</strong> 蹲下說明、耐心節奏、先肯定努力再談結果。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>從第一天就建立拍地文化。</strong> 孩子學會立刻停止、設定界線、與信任的搭檔一起練。</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg" alt="幼兒柔術暖身——高雄 Catch Jiu Jitsu 兒童課程中的動作遊戲"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Warm-up';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">暖身同時也是協調遊戲。</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg" alt="孩童在安全搭檔練習中合作——Catch Jiu Jitsu 幼兒柔術課程"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Partner';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">搭檔練習強調團隊與尊重。</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">預約免費試聽課</button>
                <p class="text-slate-500 text-sm mt-4">無需承諾。教練會帶領新手孩子與家長。強度永遠配合準備度。</p>
            </div>
        </section>

        <?php
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = '幼兒柔術班的一天';
        $grapplersTimelineIntro = '每堂課依固定節奏進行——到達、靜心、暖身、解題與搭檔練習——孩子知道接下來會發生什麼。';
        $grapplersTimelineBadge = '我們採用限制引導式教學：教練設計謎題，孩子在墊上找出答案。';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => '到達與問候', 'text' => '教練會記住每位孩子的名字並迎接他們。拖鞋、手部消毒，並用平穩的開始讓緊張的新同學在幾分鐘內感到被看見。'],
            ['icon' => 'focus', 'title' => '冥想時間', 'text' => '由教練帶領短暫、適合孩子的冥想，幫助心情安定，把注意力帶進接下來的課程。'],
            ['icon' => 'warmup', 'title' => '暖身', 'text' => '用精簡的暖身活動喚醒身體、降低受傷風險，讓孩子準備好進入柔術練習。'],
            ['icon' => 'technique', 'title' => '限制式引導的技巧學習', 'text' => '我們相信最好的老師是實際經驗。教練團隊會設計情境，讓孩子必須在墊上自己解決摔角難題。透過清楚而合理的「限制條件」，我們引導他們一步步找出自己的解法——培養更熟練的小摔跤手（而且真的很有趣）。'],
            ['icon' => 'partners', 'title' => '搭檔回合', 'text' => '兩人一組輪流進行有教練陪伴的回合；每堂課都強調拍手投降文化，讓孩子能掌控強度與停止時機。'],
            ['icon' => 'lineup', 'title' => '列隊與回顧', 'text' => '下課前我們會整隊，分享當天學到什麼，並公布當日 MVP（最有價值小選手），表揚態度與努力特別出色的孩子。'],
        ];
        include __DIR__ . '/includes/grapplers_class_timeline.php';
        ?>

        <!-- ========= 4. MEET YOUR COACH ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-12">認識你的教練</h2>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="IMG_8762.jpg" alt="Dan Reid — Catch Jiu Jitsu 總教練，巴西柔術三段黑帶與柔道黑帶，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a78bfa?text=Coach';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Dan Reid · 總教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid 以競技磨練過的技術，搭配「孩子優先」的教學習慣帶領幼兒柔術班。</p>
                        <p>Dan 練習巴西柔術近二十年並持續參賽——包含近期在台灣 Marianas Pro 的黑帶勝場。獎牌之外，他也是職業 MMA 不敗選手（5–0），這份經驗讓他格外懂得如何教「壓力下的冷靜」。</p>
                        <p>但家長最先注意到的往往不是那些成就——而是他如何對孩子說話。Dan 習慣蹲下身、視線與孩子齊平，記住每位上垫孩子的名字，並先肯定努力再談結果。他設計孩子能重複執行的口令：<em>看到把位、找到重心、保護脖子、呼吸</em>。幾週後，害羞的同學開始主動舉手；精力旺盛的同學也學會為搭檔放慢節奏。</p>
                        <p><strong class="text-slate-100">資歷：</strong>巴西柔術三段黑帶、柔道黑帶，被視為亞洲頂尖柔術教練之一。</p>
                        <p><strong class="text-slate-100">安全理念：</strong>在年輕學員拿到腰帶上第一條線（約 3–4 個月）之前，實戰訓練中不會被降伏，因此受傷機率非常低。Dan 將 Catch 的課程軸線（柔術＋柔道移動＋摔角基礎）串在一起，讓幼兒柔術班的協調能力能轉移到任何地方。</p>
                        <p><strong class="text-slate-100">家長看得見的改變：</strong>原本害羞的孩子現在敢第一個排隊練習；總是在動的孩子能在口令下穩住站姿；兄弟姊妹在家輕柔對練，因為他們學會如何停下。這些訊號比短影音更重要——代表孩子把紀律慢慢內化成品格。</p>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl md:text-3xl font-bold text-slate-100 text-center mt-14 mb-8">助理教練</h3>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="coach-emma.png" alt="Emma 教練 — Catch Jiu Jitsu 助理教練，雙語幼兒教學與道館經理，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/c4b5fd?text=Coach+Emma';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Emma 教練 · 助理教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">助理教練 · 雙語幼兒專長與道館經理</p>
                        <p>Emma 是全職教練，也是 Catch Jiu Jitsu 營運的核心——她擁有十年訓練經驗，更有一份直覺，能讀懂每個孩子需要什麼動力。</p>
                        <p>身為曾代表高雄參加全國運動會的紫帶選手，Emma 深知進步需要付出多少努力。但她真正的長處，是看得見害羞、精力旺盛或完美主義型孩子各自的驅動力，並調整指導方式貼近他們。家長常發現 Emma 記住的不只是動作修正，還有那些小事：哪個孩子在被具體肯定時眼睛會亮起來、哪個孩子需要空間自己摸索、哪對兄弟姊妹分開或一起練效果最好。</p>
                        <p>她的中文與英文雙語能力，讓她能以家庭的母語溝通，幫助幼兒不靠猜測就聽懂指令。對多語環境的孩子來說，這份清楚感往往就是建立自信的第一步。</p>
                        <p>身為全職道館經理，Emma 也扛著 Catch 日常的文化——她熟悉每個家庭的時間表、為每次晉升喝采，新同學總能被叫出名字地歡迎。這份幕後的用心反映在墊子上：幼兒柔術班之所以能像默契良好的團隊運作，正因為 Emma 在意的是整體體驗，而不只是那一小時。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術紫帶，約十年訓練經驗，全國運動會代表，中英文雙語，全職教學與道館管理。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 直覺而彈性；細讀個人動機；雙語溝通清楚；安排練習讓每位孩子都能感到成功與被看見。</p>
                        <p><strong class="text-slate-100">孩子為什麼願意跟著她：</strong> Emma 看得見每個孩子的開關——無論是溫柔鼓勵、友善挑戰，還是安靜而穩定的信心。她教的是整個孩子，而不只是動作。</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="coach-zoe.png" alt="Zoe 教練 — Catch Jiu Jitsu 助理教練，幼兒柔術專長與體育教育者，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a5b4fc?text=Coach+Zoe';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Zoe 教練 · 助理教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">助理教練 · 幼兒柔術專長</p>
                        <p>Zoe 擁有約十年的摔角柔術經驗，以及體育老師對「孩子如何學會動作」的直覺——讓她與最年幼的學員特別合拍。</p>
                        <p>白天她在高雄美國學校教授體育，與 5–12 歲孩子一起進行各種運動與協調練習；到了晚上，她把同樣的耐心與清楚帶上墊子。她的紫帶代表扎實累積的進步（不靠捷徑），代表高雄參加全國運動會也說明她訓練態度認真——但她最大的喜悅，是看見害羞的五歲孩子突然願意相信身體，敢嘗試新的位置。</p>
                        <p>在幼兒柔術班，Zoe 的超能力是看見每個孩子「今天」需要什麼。有些孩子需要多一點挑戰；有些需要「卡關很正常」的安心感。她能在不打亂節奏、也不讓任何人覺得被點名的情況下即時調整。家長也常發現她記得小細節——孩子最愛的暖身遊戲、兄弟姊妹的名字、上週哪位同學緊張時什麼方式有效。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術紫帶，約十年訓練經驗，體育教學證照，全國運動會代表。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 鼓勵但不空洞稱讚；指令清楚；擅長調整難度，讓身材較小或經驗較少的孩子感到被包覆其中，而不是被晾在一旁。</p>
                        <p><strong class="text-slate-100">孩子為什麼願意跟著她：</strong> 她動起來貼近孩子的節奏，說話也與孩子對齊，並真誠為努力喝采。體育背景讓她比許多教練更早察覺姿勢與身體習慣。</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">我們怎麼教孩子（以及為什麼重要）</h2>
                <p class="mt-4 text-slate-400 text-lg">多數兒童課程像背閃卡一樣練招式。Catch 教小小摔跤手思考。</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">限制引導式教學法</h3>
                        <p class="text-slate-300 leading-relaxed">不是「跟著做這招十次」，而是教練設計有清楚規則、充滿趣味的挑戰——例如「背部不能碰地」或「只用腳逃離」。孩子必須在會動的搭檔身上<em>找出</em>答案。大腦就是這樣學會角力的。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">在玩中學習</h3>
                        <p class="text-slate-300 leading-relaxed">每個練習都保持「活」的狀態、也符合年齡。孩子不是對著不動的模型擺姿勢——而是在會抵抗、也在學習的朋友身上解題。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">每個孩子的層級</h3>
                        <p class="text-slate-300 leading-relaxed">五歲和八歲可以玩同一個限制遊戲，卻都在自己的層級成功。沒人無聊，也沒人吃不消。教練調整搭檔與強度，讓進步是真實的。</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">這就是「記住外形」的課程，與「建立持久自信」的課程之間的差別。</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="幼兒柔術教學——透過遊戲解題"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">教練設定謎題。孩子找出答案。</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">為什麼這對 5–8 歲很重要</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• 透過實作學習，而非死記招式</li>
                            <li>• 自信來自墊上的真實小勝利</li>
                            <li>• 搭檔學會停止與重置，訓練更安全</li>
                            <li>• 技能能帶到學校專注與其他運動</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">家長怎麼說</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">真實故事來自在 Catch 訓練的家庭——自信、專注與友誼。</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「女兒以前到新環境都會黏著我——不到一個月她就敢自己走上垫子。每堂課教練都會留意小小的進步。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Laura</strong><br>
                        <span class="text-violet-400 text-xs font-medium">害羞 → 自信</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「以前輸遊戲就會崩潰。柔術讓他學會面對——拍手投降、重整心情，跟隊友笑一笑再來。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">James</strong><br>
                        <span class="text-violet-400 text-xs font-medium">情緒起伏大 → 健康重置</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">「小班制孩子不會淹沒在人潮裡。下課後會收到具體建議——在家怎麼練，又不會有壓力。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Kevin</strong><br>
                        <span class="text-violet-400 text-xs font-medium">過度刺激 → 專注重複</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">青幼年腰帶晉升制度</h2>
                <p class="text-center text-slate-500 text-sm mb-10">適用年齡：5–8 歲</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>在 Catch，腰帶不是出席獎勵，而是對學員真實能力的認可——能夠在墊上察覺問題，並在真實對練條件下做出有效反應的能力。這個標準不因年齡、體型或出席時間長短而有所妥協。</p>
                    <p>這套課程是為長期發展而設計的。一名從五歲開始訓練、最終獲得綠帶的學員，已將童年中相當重要的一段時光投入在真實技能的培養上。這正是這套制度的意義所在。</p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php
                    $belts = [
                        ['name' => '白', 'border' => 'border-slate-300/80', 'time' => '2–3 年', 'learning' => '如何在墊上安全且有效率地移動；如何在壓力下維持結構性防架；如何在被壓制時完成蝦式移動、橋式與重新站位；如何在不恐懼的情況下倒地。', 'before' => '能不需提醒即遵守停／開始指令；能主動合作訓練，不需反覆督促；動作有目的，而非慌亂掙扎。'],
                        ['name' => '灰', 'border' => 'border-slate-500/80', 'time' => '2–3 年', 'learning' => '如何在被壓制的位置存活並恢復；如何在壓力下維持護衛；如何在站姿握持交換中不立即崩潰。', 'before' => '能及早且毫不猶豫地拍手投降；能獨立帶領暖身；框架與蝦行已成反射，而非每一步都要思索。'],
                        ['name' => '黃', 'border' => 'border-yellow-500/70', 'time' => '2–3 年', 'learning' => '如何在位置對練中帶著明確目標運作；如何識別並嘗試基本掃倒；如何在對練時調整自己的力道輸出。', 'before' => '對練時帶著真實意圖；運動家精神穩定；開始「讀」搭檔而不只是被動反應。'],
                        ['name' => '橘', 'border' => 'border-orange-500/70', 'time' => '2–3 年', 'learning' => '如何串聯動作流暢轉換位置；如何識別降伏技施展時機並安全執行。', 'before' => '不需指示也能主動推進；以課程標準要求自己也提醒搭檔；能以行為示範。'],
                        ['name' => '綠', 'border' => 'border-green-500/70', 'time' => '2–3 年', 'learning' => '如何主導比賽節奏；如何帶著能隨機應變的計畫管理整場比賽；如何在照顧訓練夥伴需求的同時不失去自身成長動力。', 'before' => '穩定參與競賽；沉著而有計畫；逐漸形塑屬於自己且真實的風格；開始能自我指導。'],
                    ];
                    foreach ($belts as $b):
                    ?>
                    <div class="cjj-panel rounded-2xl p-6 transition border-t-4 <?php echo $b['border']; ?>">
                        <h3 class="text-lg font-black text-slate-100 mb-4"><?php echo htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8'); ?>帶 <span class="text-slate-500 font-bold">— <?php echo htmlspecialchars($b['time'], ENT_QUOTES, 'UTF-8'); ?></span></h3>
                        <p class="text-xs tracking-wide text-violet-400 mb-2">學員正在學習解決的問題</p>
                        <p class="text-slate-400 text-sm mb-4 leading-relaxed"><?php echo htmlspecialchars($b['learning'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs tracking-wide text-violet-400 mb-2">晉升前應具備</p>
                        <p class="text-slate-400 text-sm leading-relaxed"><?php echo htmlspecialchars($b['before'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <p class="text-center text-slate-200 font-medium mt-12 max-w-2xl mx-auto leading-relaxed">在 Catch，每條腰帶都有其意義。這只有在我們不輕易給出腰帶的前提下才得以成立。</p>
                <p class="text-center text-sm text-slate-500 mt-10">晉升相關問題？下課後問教練，或至<a href="faq-zh.php" class="text-violet-400 hover:text-violet-300 underline">常見問題</a>。</p>
            </div>
        </section>

        <!-- ========= 7. SAFETY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-10">安全與監督</h2>
            <div class="rounded-2xl border border-amber-500/25 bg-amber-500/[0.06] p-8 md:p-10 mb-8">
                <p class="text-slate-200 text-center text-lg font-medium">這個區塊獻給會先問尖銳問題的家長——以下是我們在垫上如何回答。</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $safety = [
                    ['title' => '小班制與清楚看見教練', 'body' => '幼兒班維持足夠小班的規模，教練能即時調整姿勢並在風險角度升級前介入。'],
                    ['title' => '適齡課程設計', 'body' => '沒有成人強度的降伏技或魯莽練習——技巧會依發育中的身體調整。'],
                    ['title' => '拍手投降文化', 'body' => '孩子練習在搭檔拍手或喊停時立刻停止——對身體的自主權不容妥協。'],
                    ['title' => '預防受傷習慣', 'body' => '暖身涵蓋手腕與頸部；受控進入滾動；每日檢查垫子並強調衛生。'],
                    ['title' => '緊急應變', 'body' => '工作人員具備急救訓練期待；留存緊急聯絡；動線清楚並有事件通報流程。'],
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
                            <?php foreach ($youthScheduleRows as $row):
                                $dayZh = $youthDayZh[(string)($row['day_of_week'] ?? '')] ?? (string)($row['day_of_week'] ?? '');
                                $classZh = trim((string)($row['name_zh'] ?? '')) !== '' ? trim((string)$row['name_zh']) : (string)($row['name'] ?? '');
                            ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($dayZh, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string)($row['_start_disp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string)($row['_end_disp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($classZh, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_schedule_row_ages_label($row, 'youth', 'zh'), ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="index-zh.php" class="inline-flex justify-center border border-white/15 hover:border-violet-500/40 text-slate-200 font-semibold py-3 px-6 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] transition">查看全部課程（首頁）</a>
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/30 transition">預約免費試聽</button>
                </div>
            </div>
        </section>

        <!-- ========= 9. FAQ ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-3xl">
            <h2 class="text-3xl font-bold text-slate-100 text-center mb-10">預約前有疑問？</h2>
            <div class="space-y-3">
                <?php
                $youthFaqs = [
                    ['q' => '如果孩子個子很小或看起來比同齡更年幼怎麼辦？', 'a' => '我們依技巧與成熟度分組，而非衣服尺寸。小巧的孩子在柔術裡往往很有優勢——槓桿本來就是這項運動的核心。若不確定，先預約試聽；我們會觀察注意力與對肢體運動的適應度，再建議頻率。'],
                    ['q' => '如何支持焦慮或過動的孩子？', 'a' => '可預測的課程結構能降低焦慮；大量動的段落能把過動能量轉成有效輸出。需要時教練會安排「安靜角落」重置，並用心安排搭檔——絕非懲罰。若家裡有有效的方法，也歡迎分享；我們會盡量在語言上呼應。'],
                    ['q' => '對新環境緊張怎麼辦？', 'a' => '提早五分鐘到，在旁邊觀看即可。孩子可以先觀察，直到好奇心勝過緊張——多數會在暖身中段加入，因為他們發現看起來很好玩、並不可怕。您可以留在館內或暫時離開；信任建立後兩種都可以。'],
                    ['q' => '一週該來幾次？', 'a' => '我們接受的最低頻率是一週兩次；只練一週一次的孩子容易落後，也會拖慢其他孩子的進度。一週三次或更多，能明顯加快孩子的進步速度。'],
                    ['q' => '需要基礎嗎？', 'a' => '不需要。幼兒柔術班假設零背景。我們會先教禮儀、倒地與對搭檔的尊重，再進入「好看」的技巧。'],
                    ['q' => '該穿什麼？', 'a' => '試聽課：合身運動服，避免拉鍊與飾品。確認入會後，合身幼兒道服能保護手指——館內會協助尺寸。垫上請赤腳。'],
                    ['q' => '柔術對幼兒安全嗎？', 'a' => '在適齡教學下通常是——往往不比主流肢體運動更危險。我們強調受控練習、拍手文化，並逐步引入滾動。隨時問教練我們如何依個別孩子調整強度。'],
                    ['q' => '幼兒班與青少年班（9–15）差在哪？', 'a' => '青少年班與成人班採用與幼兒班相同的訓練方法——那些培養出許多全國冠軍的練習與遊戲，也用在最年幼的孩子身上。強度與專注度可能不同，但遊戲與練習核心是一樣的。'],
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
            <p class="text-center mt-10 text-slate-500 text-sm">還有疑問？請見完整<a href="faq-zh.php" class="text-violet-400 hover:text-violet-300 underline">常見問題</a>，或傳訊息給我們——很樂意聊聊。</p>
        </section>

        <!-- ========= 10. PRICING — CONVERSION-FRIENDLY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-5xl">
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <h2 class="text-3xl font-bold text-slate-100 mb-2">方案與入會</h2>
                <p class="text-slate-400 mb-8">幼兒會員（5–8 歲）——新台幣計價。無長期綁約。先免費試聽，看看 Catch 是否適合你的家庭。</p>

                <div class="grid md:grid-cols-3 gap-4 mb-10">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">平日</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">假日</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">無限堂</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,500</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">每個方案都包含</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>教練帶領的幼兒柔術課程</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>依方案使用排定的兒童課程時段</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>結構化進度回饋與準備好時的晉級考試</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>社群活動與以尊重為核心的館內文化</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">我們的建議</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">先免費試聽。若孩子喜歡，選適合你們作息的方案。可洽詢手足優惠——許多家庭一起訓練。</p>
                        <p class="text-slate-400 text-xs">沒有壓力、沒有長期綁約。我們在你滿意時才成長——不是把你綁住。</p>
                    </div>
                </div>

                <div class="text-center mt-10">
                    <p class="text-slate-400 text-sm mb-6">準備開始了嗎？</p>
                    <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-4 px-10 rounded-xl shadow-lg shadow-violet-900/40 transition hover:scale-[1.02]">預約免費試聽課</button>
                </div>
            </div>
        </section>

        <!-- ========= 11. FINAL CTA — SUMMARY & URGENCY ========= -->
        <section class="container mx-auto px-4 pb-20 max-w-4xl">
            <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-violet-900/80 via-indigo-950 to-[#08080a] p-10 md:p-14 text-center shadow-2xl shadow-black/40">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">孩子的第一堂課免費</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">沒有入會壓力。來試試就好。教練會依孩子程度調整強度、說明我們怎麼教，並回答每位家長的問題。</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        透過遊戲式解題學習
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        認識耐心、以孩子為先的教練
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        在沒有壓力下建立自信
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center mb-8">
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-white text-violet-800 hover:bg-slate-100 font-bold py-4 px-12 rounded-xl shadow-lg transition hover:scale-[1.02]">預約試聽</button>
                    <a href="faq-zh.php" class="inline-flex justify-center border border-white/30 hover:border-white text-white font-semibold py-4 px-12 rounded-xl transition bg-white/5 hover:bg-white/10">先看常見問題</a>
                </div>

                <p class="text-white/60 text-sm mb-6">預約前有疑問？我們<button type="button" class="js-open-trial-modal inline-link-style text-white underline hover:text-violet-200">隨時解答</button>。</p>
                <hr class="border-white/10 mb-6">
                <p class="text-white/50 text-xs">
                    <a href="index-zh.php" class="hover:text-white">首頁</a>
                    · <a href="junior-grapplers-zh.php" class="hover:text-white">青少年（9–15）</a>
                    · <a href="adult-grapplers-zh.php" class="hover:text-white">成人（16+）</a>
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
