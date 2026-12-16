<?php
declare(strict_types=1);

/**
 * 青少年柔術班（9–15 歲）— 繁體中文版
 */

require_once __DIR__ . '/seo_helper.php';
require_once __DIR__ . '/includes/grapplers_schedule.php';

$pageLang = 'zh';
$grapplersProgram = 'junior';
$canonicalPath = '/junior-grapplers-zh.php';
$pageUrl = SITE_URL . $canonicalPath;
$altEn = SITE_URL . '/junior-grapplers.php';

$juniorDayZh = [
    'Monday' => '星期一',
    'Tuesday' => '星期二',
    'Wednesday' => '星期三',
    'Thursday' => '星期四',
    'Friday' => '星期五',
    'Saturday' => '星期六',
    'Sunday' => '星期日',
];

$juniorScheduleRows = (isset($link) && $link instanceof mysqli)
    ? grapplers_fetch_schedule($link, 'junior', true)
    : grapplers_schedule_fallback('junior', true);

$pageTitle = '青少年柔術班（9–15 歲）｜高雄巴西柔術｜Catch Jiu Jitsu';
$pageDescription = '高雄 9–15 歲巴西柔術：與幼兒班相同的腰帶標準，教學節奏貼近成長中的運動員。立即預約免費體驗。';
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
                    'name' => '青少年柔術班（9–15 歲）',
                    'item' => $pageUrl,
                ],
            ],
        ],
        [
            '@type' => 'Course',
            '@id' => $pageUrl . '#course',
            'name' => '青少年柔術班 — 巴西柔術（9–15 歲）',
            'alternateName' => 'Junior Grapplers — Brazilian Jiu-Jitsu (Ages 9–15)',
            'description' => '在高雄 Catch Jiu Jitsu，為青少年 Grapplers 提供扎實的巴西柔術——與幼兒班一致的腰帶框架，配合更成熟的對練節奏與賽事視野，文化仍以尊重與安全為核心。',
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
            'educationalLevel' => '初階至中階（9–15 歲）',
            'teaches' => [
                '適齡巴西柔術與摔角思維',
                '比賽節奏與基礎規則觀念',
                '限制式引導的問題解決',
                '搭檔尊重與拍手投降文化',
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
                ['@id' => $pageUrl . '#james'],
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
            'knowsAbout' => ['Brazilian Jiu-Jitsu', '柔道', '青少年武術教學', '運動員發展'],
            'award' => [
                'Marianas Pro Taiwan — 黑帶組冠軍',
                '職業 MMA 不敗戰績（5–0）',
            ],
            'description' => 'Catch Jiu Jitsu 總教練；練習巴西柔術近二十年，以黑帶競技實戰經驗帶領青少年柔術班，標準清楚、對成熟度有要求。',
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
                '青少年武術教學',
                '雙語教學',
                '道館營運',
            ],
            'award' => [
                '全國運動會代表（高雄）',
            ],
            'description' => 'Catch Jiu Jitsu 助理教練暨道館經理——紫帶與約十年訓練資歷，中英雙語；對青少年同樣要求高自主性，也懂家庭溝通。',
        ],
        [
            '@type' => 'Person',
            '@id' => $pageUrl . '#james',
            'name' => 'James',
            'jobTitle' => '助理教練',
            'image' => ['@id' => $jamesImageUrl . '#portrait'],
            'worksFor' => ['@id' => SITE_URL . '/#organization'],
            'telephone' => BUSINESS_PHONE,
            'knowsAbout' => [
                'Brazilian Jiu-Jitsu',
                '青少年教學',
                '賽前心理與基礎賽事準備',
            ],
            'description' => 'Catch Jiu Jitsu 助理教練——巴西柔術紫帶、約八年訓練；兩名孩子皆在青少年班訓練，賽場上曾奪金並以灰帶標準穩健前進。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $heroImageUrl . '#hero',
            'url' => $heroImageUrl,
            'contentUrl' => $heroImageUrl,
            'name' => '高雄 Catch Jiu Jitsu 青少年巴西柔術課程',
            'description' => '9–15 歲學員在高雄 Catch Jiu Jitsu 進行巴西柔術練習。',
            'caption' => 'Catch Jiu Jitsu 高雄青少年柔術班',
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
            'description' => '助理教練肖像 — 雙語青少年教學與道館經理。',
        ],
        [
            '@type' => 'ImageObject',
            '@id' => $jamesImageUrl . '#portrait',
            'url' => $jamesImageUrl,
            'contentUrl' => $jamesImageUrl,
            'name' => 'James — Catch Jiu Jitsu 高雄助理教練',
            'description' => '助理教練肖像 — 青少年柔術助教，與孩子一起訓練的家長教練。',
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
    <meta name="keywords" content="高雄青少年巴西柔術,9到15歲柔術,青少柔術班,Catch Jiu Jitsu,junior grapplers Kaohsiung">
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
$grapplersNavActive = 'junior';
include __DIR__ . '/includes/grapplers_site_nav.php';
?>

    <main>
        <!-- ========= 1. HERO ========= -->
        <section class="container mx-auto p-4 md:p-8 pb-12 md:pb-16">
<?php
$grapplersHeroImage = '4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg';
$grapplersHeroImageAlt = '9–15 歲學員在高雄 Catch Jiu Jitsu 進行青少年巴西柔術練習——技術訓練與團隊合作';
$grapplersHeroImageFallback = 'https://placehold.co/1200x800/1a1a22/a78bfa?text=Junior+BJJ';
$grapplersHeroEyebrow = '青少年柔術班 · 9–15 歲';
$grapplersHeroTitleHtml = '聰明練。<span class="text-gradient">真正的自信。</span>';
$grapplersHeroDescription = '高雄巴西柔術課程，針對 9-15 歲青少年設計。相同的腰帶標準，配合年齡增長的教學方式。安全、被尊重、真正有挑戰。';
$grapplersHeroCtaSecondary = '看看一堂課怎麼上';
include __DIR__ . '/includes/grapplers_hero.php';
?>
        </section>

        <!-- ========= 2. WHY JUNIOR (9–15) — THREE ANGLES ========= -->
        <section class="container mx-auto px-4 py-12 md:py-16 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">為什麼 9–15 歲的柔術「很不一樣」</h2>
                <p class="mt-4 text-slate-400 text-lg">身體更強壯、專注能拉長、情緒也更複雜——這個年紀最適合把摔角變成認真的運動習慣，同時保留尊重與玩心。</p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mb-12">
                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給擔心的孩子（和更擔心的家長）</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">如果你的孩子很緊張，你不孤單。很多孩子一開始遲疑，在墊上發現自信。我們慢慢來、說清楚，配對有耐心的夥伴。沒有人會被丟進深水區。</p>
                    <p class="text-slate-400 text-xs">拍地文化是底線——孩子一說停，我們就停。教練指導與配對合適的對手能大幅降低受傷風險。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">為真實成長（不只是腰帶）</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">青少年學會在壓力下解題、承認錯誤、帶領他人而不自大。這能用在學校壓力、處理同儕衝突、建立真實的自信上。</p>
                    <p class="text-slate-400 text-xs">Catch 的腰帶靠真實能力換來——不是參與獎。孩子看得出差別。</p>
                </div>

                <div class="cjj-panel rounded-2xl p-6 transition">
                    <h3 class="text-lg font-bold text-violet-400 mb-3">給需要理由放下螢幕的孩子</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-4">巴西柔術是少數真的能跟手機競爭的活動——因為你必須全神貫注。墊上一秒分心，就可能被壓制。這種專注不是被強迫的，是練出來的。家長常在幾週內就看見帶回生活中的改變。</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-8 items-start">
                <div class="space-y-4">
                    <h3 class="text-xl font-bold text-slate-100">你的學員真正得到什麼</h3>
                    <ul class="space-y-3 text-slate-300 text-sm">
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>安全的學習環境。</strong> 拍地文化是底線。教練為新學員配對有耐心的夥伴，強度隨經驗調整——不是隨自我。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>真正的解題能力。</strong> 不是同一招重複二十次，而是教練設定限制條件，學員在實戰壓力下自己找出答案——學習才會留下來。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>看得見的自信成長。</strong> 幾個月內，安靜的孩子敢開口，焦慮的孩子學會面對壓力，大家都能感受到自己真的在進步。</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="text-violet-400 font-bold shrink-0">✓</span>
                            <span><strong>重視品格的文化。</strong> 尊重、紀律、如何對待搭檔，和技術一樣重要。教練表揚的是正直，不是戲劇化。</span>
                        </li>
                    </ul>
                </div>
                <div class="grid gap-4">
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="青少年巴西柔術課程中，教練在高雄 Catch Jiu Jitsu 帶領技術示範"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Coaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">教學隨成熟度調整——口令清楚、回饋誠實。</figcaption>
                    </figure>
                    <figure class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg" alt="青少年柔術學員搭檔進行摔角練習 — Catch Jiu Jitsu"
                             class="w-full aspect-[3/2] object-cover" width="1200" height="800" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/1200x800/121216/94a3b8?text=Partner+drills';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">搭檔輪換有目的——每個人都對自己的回合負責。</figcaption>
                    </figure>
                </div>
            </div>

            <div class="text-center mt-12">
                <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/30 transition hover:scale-[1.02]">預約免費體驗課</button>
                <p class="text-slate-500 text-sm mt-4">無需承諾。教練會帶領新學員與家長。強度永遠配合經驗。</p>
            </div>
        </section>

        <?php
        $grapplersTimelineLayout = 'cards';
        $grapplersTimelineTitle = '青少年柔術班的一天';
        $grapplersTimelineIntro = '與幼兒班相同的節奏——到達、專注、暖身、限制式技巧、搭檔回合與列隊——但以更符合青少年的標準。';
        $grapplersTimelineBadge = '我們採用限制引導式教學：教練設計問題，學員在真實條件下找出解答。';
        $grapplersTimelineSteps = [
            ['icon' => 'arrival', 'title' => '到達與問候', 'text' => '教練會記住每位學員的名字並迎接他們。拖鞋、手部消毒，並用平穩的開始讓新同學在幾分鐘內感到被看見。'],
            ['icon' => 'focus', 'title' => '冥想時間', 'text' => '短暫冥想讓放學後的能量與課業思緒先落地，再用清楚的意圖進入訓練。'],
            ['icon' => 'warmup', 'title' => '暖身', 'text' => '用聚焦的暖身讓關節與心肺準備好進入操練與受控滾動。'],
            ['icon' => 'technique', 'title' => '限制式引導的技巧學習', 'text' => '我們相信最好的老師是實際經驗。教練團隊會設計情境，讓學員必須在墊上自己解決摔角難題。透過清楚而合理的限制條件，我們引導他們找出自己的答案——培養更敏銳的摔角直覺，也對練習有更深的投入感。'],
            ['icon' => 'partners', 'title' => '搭檔回合', 'text' => '兩人一組輪流進行有教練陪伴的回合；每堂課都強調拍手投降文化，讓學員能掌控強度與停止時機。'],
            ['icon' => 'lineup', 'title' => '列隊與回顧', 'text' => '下課前整隊分享當天重點，並公布當日 MVP（最有價值選手）——表揚態度與努力特別出色的學員。'],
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
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/a78bfa?text=Coach+Dan';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Dan Reid · 總教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">Dan Reid 以打造 Catch 的黑帶標準帶領青少年班——技術經得起壓力測試，溝通也經得起誠實檢視。</p>
                        <p>Dan 練習巴西柔術近二十年並持續在高水準賽場驗證——包含近期在台灣 Marianas Pro 的黑帶勝績。他也是職業 MMA 不敗選手（5–0），這份經驗讓他特別會教「回合不舒服時的沉著」。</p>
                        <p>面對青少年，他強調清晰：混戰裡真正重要的是什麼、失誤後如何重置、如何積極訓練卻不欺負搭檔。家長會聽見他像稱讚獎牌一樣大聲肯定「解題能力」與良好態度——因為到了青少年階段，真正決定能不能在墊上長期進步的，往往是這些特質。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術三段黑帶、柔道黑帶。</p>
                        <p><strong class="text-slate-100">安全理念：</strong> 在年輕學員拿到腰帶上第一條線（約 3–4 個月）之前，實戰訓練中不會被降伏，因此受傷機率非常低。Dan 將 Catch 的課程軸線（柔術＋柔道移動＋摔角基礎）串在一起，讓青少年累積能在賽場、校隊與日常生活中站得住腳的摔角智商。</p>
                        <p><strong class="text-slate-100">家長看得見的改變：</strong> 為自己發聲時更安定、事情不如預期時反應更冷靜，以及在硬回合後仍會互相確認的訓練夥伴。</p>
                    </div>
                </div>
            </div>

            <h3 class="text-2xl md:text-3xl font-bold text-slate-100 text-center mt-14 mb-8">助理教練</h3>
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="coach-emma.png" alt="Emma 教練 — Catch Jiu Jitsu 助理教練，雙語青少年教學與道館經理，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/c4b5fd?text=Coach+Emma';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">Emma 教練 · 助理教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">助理教練 · 雙語幼兒／青少年專長與道館經理</p>
                        <p>Emma 讓 Catch 每天穩定運轉——同時仍以紫帶身分站上墊子，用真實重複堆出來的段位，包含曾代表高雄參加全國運動會。</p>
                        <p>對青少年，她期待更多自主：整理當堂重點、記下技術筆記、在暖身時帶領同儕。她也仍讀得懂腰帶底下那個人——誰需要推一把、誰需要耐心——並依每個孩子調整。雙語能力讓家長能用「在家裡說的語言」掌握訊息。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術紫帶，約十年訓練經驗，全國運動會代表，中英文雙語，全職教學與道館管理。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 高信任溝通、個人化動機，以及讓青少年感到「被看見」的文化。</p>
                        <p><strong class="text-slate-100">孩子為什麼願意跟著她：</strong> 她把嚴謹標準與溫暖結合在一起——是真正在乎孩子的教練與經理。</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 cjj-panel rounded-2xl p-8 md:p-10 transition">
                <div class="grid lg:grid-cols-[280px_1fr] gap-10 items-start">
                    <figure class="mx-auto lg:mx-0">
                        <img src="james-pic.jpg" alt="James 教練 — Catch Jiu Jitsu 助理教練，青少年柔術助教，高雄"
                             class="rounded-2xl border border-white/10 w-full max-w-xs shadow-xl object-cover aspect-[4/5]"
                             width="400" height="500" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/400x500/121216/94a3b8?text=Coach+James';">
                        <figcaption class="text-center text-sm text-slate-500 mt-3">James 教練 · 助理教練</figcaption>
                    </figure>
                    <div class="text-slate-300 leading-relaxed space-y-4">
                        <p class="text-slate-100 font-semibold text-lg">助理教練 · 與孩子一起訓練的家長</p>
                        <p>James 是巴西柔術紫帶，累積約八年的墊子時間——沉著、細節控、也把競爭心收得很內斂。他不是從看台「空降」來當教練：他的兩個孩子都在青少年班訓練，如今都以灰帶標準穩健前進，賽場上也曾站上金牌頒獎台的最高階。</p>
                        <p>這頂「爸爸＋教練」的帽子，讓他更懂青少年在說什麼：課業與行程的拉扯、抽籤前緊繃的神經、忍不住跟隊友比較的心。灰帶基本功的慢火細熬之所以值得，因為他每天都看著自己的孩子用正確的方式把它們磨出來。</p>
                        <p>在墊上，他最不喜歡捷徑——他要的是在阻力下仍站得住的位置，以及在硬仗後仍站得穩的態度。對學員是直接回饋搭配鼓勵；對家長則清楚區分努力與成績。James 也讓「家庭感」延伸到每一位隊友：不嘲弄新手，輪到你帶操練時也不混水摸魚。</p>
                        <p><strong class="text-slate-100">資歷：</strong> 巴西柔術紫帶，約八年訓練經驗；深度參與青少年班的家長教練，兩名子女在競賽中獲獎並依 Catch 腰帶標準持續晉升。</p>
                        <p><strong class="text-slate-100">教學風格：</strong> 清楚的進階路徑、帶責任但不羞辱的回饋，以及在保有尊重與技術誠實的前提下，對比賽情境保持敏銳。</p>
                        <p><strong class="text-slate-100">青少年為什麼聽得進去：</strong> 他用生活示範——穩定訓練、陪著孩子當運動員，並讓大家看見：家裡的紀律與墊子上的紀律，其實是同一塊肌肉。</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 4.5 METHODOLOGY: HOW WE TEACH — DIFFERENTIATOR ========= -->
        <section class="container mx-auto px-4 py-14 md:py-20 max-w-6xl">
            <div class="text-center max-w-3xl mx-auto mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100">我們怎麼教青少年（以及為什麼重要）</h2>
                <p class="mt-4 text-slate-400 text-lg">多數課程反覆練招式。Catch 教年輕選手在墊上思考。</p>
            </div>

            <div class="grid md:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">限制引導式教學法</h3>
                        <p class="text-slate-300 leading-relaxed">不是「教你一招，重複二十次」，而是教練設計有明確限制的實戰回合——例如「不用手過 guard」或「只用框架逃離」。學員必須在真實抵抗下<em>找出</em>解法。青少年就是這樣真正學會角力。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">代表性學習</h3>
                        <p class="text-slate-300 leading-relaxed">每個練習都保持「活」的狀態。青少年不是對靜止搭檔打磨死招式——而是在會主動抵抗、會適應的對手身上解題。</p>
                    </div>

                    <div>
                        <h3 class="text-lg font-bold text-violet-400 mb-3">你的路線，不是一刀切</h3>
                        <p class="text-slate-300 leading-relaxed">新白帶與資深灰帶可以跑同一個限制遊戲，卻都在自己的層級學習。沒人偷懶，也沒人吃不消。進步可衡量、也靠實力換取。</p>
                    </div>

                    <p class="text-slate-400 text-sm italic">這就是讓孩子在道館感到無聊、停滯不前，與真正累積能在比賽與生活中站得住腳功夫的差別。</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl overflow-hidden border border-white/10 shadow-xl">
                        <img src="IMG_8762.jpg" alt="青少年柔術教學——強調在壓力下解題"
                             class="w-full aspect-[2/3] object-cover" width="800" height="1200" loading="lazy" decoding="async"
                             onerror="this.onerror=null;this.src='https://placehold.co/800x1200/121216/94a3b8?text=Teaching';">
                        <figcaption class="text-xs text-slate-500 px-3 py-2 bg-black/30">教練設定問題。學員找出解答。</figcaption>
                    </div>
                    <div class="rounded-2xl bg-gradient-to-br from-violet-900/20 to-indigo-900/10 border border-violet-500/25 p-6">
                        <p class="text-slate-200 font-medium text-sm mb-2">為什麼這對 9–15 歲很重要</p>
                        <ul class="text-slate-400 text-xs space-y-2">
                            <li>• 透過實作學習，而非死記招式</li>
                            <li>• 進步是靠實力換來的，不是隨便發放</li>
                            <li>• 拍地文化與配對降低受傷風險</li>
                            <li>• 自信能帶到學校、運動與比賽</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========= 5. TESTIMONIALS — PARENT FOCUS ========= -->
        <!-- [TESTIMONIALS: Replace with approved parent quotes & optional photos] -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-6xl">
            <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-4">家長怎麼說</h2>
            <p class="text-center text-slate-400 mb-12 max-w-2xl mx-auto">青少年與家人一起長大——專注、韌性，以及能挨過青春期的隊友情誼。</p>
            <div class="grid md:grid-cols-3 gap-6">
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「女兒以前很怕在別人面前失敗。三個月後她主動要求和年紀較大的孩子對練——不是因為無所畏懼，而是因為她現在相信自己了。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Jennifer</strong><br>
                        <span class="text-violet-400 text-xs font-medium">害怕 → 自信</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col">
                    <p class="text-slate-300 leading-relaxed flex-grow">「兒子以前黏著螢幕，也容易焦慮。柔術給了他真正的出口——回家累得很舒服，睡得好，也會跟我聊今天學到什麼。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Marcus</strong><br>
                        <span class="text-violet-400 text-xs font-medium">壓力大 → 踏實</span>
                    </footer>
                </blockquote>
                <blockquote class="cjj-panel rounded-2xl p-6 transition flex flex-col md:col-span-1">
                    <p class="text-slate-300 leading-relaxed flex-grow">「我們試過三家道館。這裡的差別？教練真的記得孩子的名字，也知道他們卡在哪。他們不只在教動作——也在帶年輕人長大。」</p>
                    <footer class="mt-6 pt-4 border-t border-white/10 text-sm">
                        <strong class="text-slate-100">Angela</strong><br>
                        <span class="text-violet-400 text-xs font-medium">陌生道館 → 真正的社群</span>
                    </footer>
                </blockquote>
            </div>
        </section>

        <!-- ========= 6. CURRICULUM / BELTS ========= -->
        <section class="bg-[#0c0c0f]/80 border-y border-white/[0.06] py-14 md:py-20">
            <div class="container mx-auto px-4 max-w-6xl">
                <p class="text-center text-violet-400 font-semibold text-sm uppercase tracking-wider mb-3">Catch Jiu Jitsu</p>
                <h2 class="text-3xl md:text-4xl font-bold text-slate-100 text-center mb-2">青少年腰帶晉升制度</h2>
                <p class="text-center text-slate-500 text-sm mb-10">適用年齡：9–15 歲 · 與幼兒班相同標準</p>

                <div class="max-w-3xl mx-auto text-slate-300 leading-relaxed space-y-4 mb-14">
                    <p>在 Catch，腰帶不是出席獎勵，而是對學員真實能力的認可——能夠在墊上察覺問題，並在真實對練條件下做出有效反應的能力。這個標準不因年齡、體型或出席時間長短而有所妥協。</p>
                    <p>這套課程同樣為長期發展而設計。一名九歲加入青少年班、最終獲得綠帶的學員，已投資多年培養真正有用的技能——而不是用條紋獎勵參與感。</p>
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
                <p class="text-slate-200 text-center text-lg font-medium">獻給會先問尖銳問題的家長——以下是我們在墊上如何回應。</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $safety = [
                    ['title' => '教練視野與節奏', 'body' => '青少年班墊上通常有 3–4 位教練，讓每位學員都能獲得一些一對一指導——在壞習慣變成傷害前先接住。'],
                    ['title' => '符合發展的強度', 'body' => '硬的回合在孩子準備好迎接挑戰時才會出現。強度隨準備度與體格現實調整。'],
                    ['title' => '拍手投降文化', 'body' => '我們訓練在搭檔拍手或口述停止的瞬間就停——對界線的掌握，才是青少年要學的真正勇敢。'],
                    ['title' => '預防受傷習慣', 'body' => '結構化暖身、受控進入滾動，以及對標認真運動員的衛生期待。'],
                    ['title' => '緊急應變', 'body' => '館內對急救與通報有清楚期待；留存緊急聯絡；動線清楚並有事件紀錄流程。'],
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
                            <?php foreach ($juniorScheduleRows as $row):
                                $dayZh = $juniorDayZh[(string)($row['day_of_week'] ?? '')] ?? (string)($row['day_of_week'] ?? '');
                                $classZh = trim((string)($row['name_zh'] ?? '')) !== '' ? trim((string)$row['name_zh']) : (string)($row['name'] ?? '');
                            ?>
                            <tr class="hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($dayZh, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars((string)($row['_start_disp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> – <?php echo htmlspecialchars((string)($row['_end_disp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($classZh, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars(grapplers_schedule_row_ages_label($row, 'junior', 'zh'), ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    <a href="index-zh.php" class="inline-flex justify-center border border-white/15 hover:border-violet-500/40 text-slate-200 font-semibold py-3 px-6 rounded-xl bg-white/[0.03] hover:bg-white/[0.06] transition">查看全部課程（首頁）</a>
                    <button type="button" class="js-open-trial-modal inline-flex justify-center bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/30 transition">預約免費體驗</button>
                </div>
            </div>
        </section>

        <!-- ========= 9. FAQ ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-3xl">
            <h2 class="text-3xl font-bold text-slate-100 text-center mb-10">預約前有疑問？</h2>
            <div class="space-y-3">
                <?php
                $juniorFaqs = [
                    ['q' => '孩子零基礎，準備好了嗎？', 'a' => '可以。我們從完全新手的基礎開始設計課程。教練會先評估孩子，逐步建立安全與基本功。我們最強的青少年學員，很多也是從零開始。'],
                    ['q' => '真的安全嗎？', 'a' => '是的。拍地文化是底線——孩子一拍手或喊停，我們立刻停止。教練會為新手配對有耐心、有尊重的夥伴，強度隨經驗調整。若孩子有舊傷或健康考量，請告訴我們，我們會調整。'],
                    ['q' => '如果孩子害怕或想放棄怎麼辦？', 'a' => '前幾週緊張很正常。教練會慢慢來、說清楚。我們建議至少上完 4–6 堂再決定。突破常出現在第 3–4 週，當他們發現自己真的做得到。'],
                    ['q' => '一週該練幾次？', 'a' => '我們接受的最低頻率是一週兩次；只練一週一次的孩子進步不夠，也會拖慢全班。一週三次或更多，你會明顯看見他們快速進步。'],
                    ['q' => '對學業壓力或焦慮有幫助嗎？', 'a' => '許多家長都有同感。可預測的結構、誠實回饋，以及在壓力下解題，能讓焦慮的孩子更踏實。有些孩子會寫訓練筆記，有些只是睡得更好了。'],
                    ['q' => '霸凌或小團體問題呢？', 'a' => '尊重與照顧搭檔在 Catch 不容妥協。我們主動避免小圈子，也會表揚願意幫助他人的孩子。教練記得每位學員的名字與困難點。若覺得哪裡不對，請立刻告訴我們。'],
                    ['q' => '第一堂課要帶什麼？', 'a' => '免費體驗：合身運動服（無拉鍊、無飾品）、水壺。入會後：品質好的青少年道服能保護手指、也代表投入——館內協助尺寸。衛生與修剪指甲是基本要求。'],
                ];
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
            <p class="text-center mt-10 text-slate-500 text-sm">還有疑問？請見完整<a href="faq-zh.php" class="text-violet-400 hover:text-violet-300 underline">常見問題</a>，或傳訊息給我們——很樂意聊聊。</p>
        </section>

        <!-- ========= 10. PRICING — CONVERSION-FRIENDLY ========= -->
        <section class="container mx-auto px-4 py-14 md:py-16 max-w-5xl">
            <div class="cjj-panel rounded-2xl p-8 md:p-10 transition">
                <h2 class="text-3xl font-bold text-slate-100 mb-2">如何開始（無壓力）</h2>
                <p class="text-slate-400 mb-8">免費體驗課，之後彈性月費方案。無長期綁約。許多家庭一起訓練，可享手足優惠。</p>

                <div class="grid md:grid-cols-3 gap-4 mb-10">
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">平日</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                        <p class="text-xs text-slate-500 mt-3">適合課業允許平日訓練的家庭</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-6 text-center hover:border-violet-500/40 transition">
                        <p class="text-slate-500 text-sm uppercase tracking-wide">假日</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,000</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                        <p class="text-xs text-slate-500 mt-3">週末課程最符合多數家庭作息</p>
                    </div>
                    <div class="rounded-xl border border-violet-500/40 bg-violet-500/10 p-6 text-center ring-1 ring-violet-500/20 hover:border-violet-400/60 transition">
                        <p class="text-violet-400 text-sm uppercase tracking-wide font-semibold">無限堂</p>
                        <p class="text-3xl font-black text-slate-100 mt-2">NT$3,500</p>
                        <p class="text-slate-400 text-sm mt-1">每月</p>
                        <p class="text-xs text-slate-500 mt-3">一週練 3 次以上最划算</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-8 mb-10">
                    <div>
                        <h3 class="font-bold text-slate-100 mb-4 text-lg">每個方案都包含</h3>
                        <ul class="text-slate-400 text-sm space-y-3">
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>依方案使用所有青少年課程時段</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>認證教練的限制引導式教學</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>結構化進度追蹤與誠實的成長回饋</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>準備好時的晉級考試</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-violet-400 font-bold shrink-0">✓</span>
                                <span>社群活動與重視品格的道館文化</span>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-xl bg-gradient-to-br from-amber-500/10 to-orange-500/5 border border-amber-500/30 p-6">
                        <h3 class="font-bold text-slate-100 mb-3">實話實說</h3>
                        <p class="text-slate-300 text-sm leading-relaxed mb-4">先免費體驗——不需信用卡。若孩子喜歡、你也看見成長，再選適合家庭作息與預算的方案。</p>
                        <p class="text-slate-400 text-xs mb-3">我們提供手足優惠——許多家庭一起訓練。彈性排課。無長期綁約。</p>
                        <p class="text-slate-400 text-xs italic">我們在家長滿意、看見真實進步時才成長——不是把你綁住。</p>
                    </div>
                </div>

                <div class="text-center mt-10">
                    <p class="text-slate-400 text-sm mb-6">準備開始了嗎？</p>
                    <button type="button" class="js-open-trial-modal inline-flex bg-violet-600 hover:bg-violet-500 text-white font-bold py-4 px-10 rounded-xl shadow-lg shadow-violet-900/40 transition hover:scale-[1.02]">預約免費體驗課</button>
                </div>
            </div>
        </section>

        <!-- ========= 11. FINAL CTA — SUMMARY & URGENCY ========= -->
        <section class="container mx-auto px-4 pb-20 max-w-4xl">
            <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-violet-900/80 via-indigo-950 to-[#08080a] p-10 md:p-14 text-center shadow-2xl shadow-black/40">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3">學員的第一堂課免費</h2>
                <p class="text-lg text-white/85 max-w-xl mx-auto mb-8">沒有入會壓力。來試試就好。教練會依經驗調整強度、說明我們怎麼教，並回答每位家長的問題。</p>

                <div class="grid md:grid-cols-3 gap-4 max-w-2xl mx-auto mb-10 text-left">
                    <div class="text-white/90 text-sm font-medium">
                        認識限制引導式教學法
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        與有禮貌、有企圖心的夥伴一起訓練
                    </div>
                    <div class="text-white/90 text-sm font-medium">
                        在沒有自大或霸凌下累積實力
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
                    · <a href="youth-grapplers-zh.php" class="hover:text-white">幼兒（5–8）</a>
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
