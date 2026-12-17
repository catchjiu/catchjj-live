<?php
/**
 * SEO Helper Functions
 * Provides structured data (Schema.org), Open Graph, and Twitter Card generation
 */

require_once "db_config.php";

// Business information
define('SITE_NAME', 'Catch Jiu Jitsu');
if (!defined('SITE_URL')) {
    define('SITE_URL', rtrim(app_url(''), '/'));
}
define('SITE_DESCRIPTION', 'Premier Brazilian Jiu Jitsu & Judo academy in Kaohsiung, Taiwan. Expert BJJ and Judo training for children and adults in Qianjin District. 高雄市前金區頂級巴西柔術與柔道道場，提供兒童及成人專業訓練。地址：高雄市前金區中華三路79號3樓。');
define('BUSINESS_ADDRESS', [
    'streetAddress'   => '3F, No. 79, Jhonghua 3rd Rd',
    'addressLocality' => 'Qianjin District',
    'addressRegion'   => 'Kaohsiung City',
    'postalCode'      => '801',
    'addressCountry'  => 'TW',
]);
define('BUSINESS_PHONE', '+886-921-404-172');
define('BUSINESS_GEO', [
    'latitude'  => '22.6272741',
    'longitude' => '120.2964735',
]);
define('BUSINESS_GOOGLE_MAPS_URL', 'https://www.google.com/maps/place/?q=place_id:ChIJlzDMkA4FbjQRh9bo-rH4_1A');
define('BUSINESS_SOCIAL', [
    'facebook'  => 'https://www.facebook.com/catchjiujitsu',
    'instagram' => 'https://www.instagram.com/catchjiujitsu',
    'line'      => 'https://line.me/R/ti/p/@catchjiujitsu',
]);

/**
 * Generate Organization Schema (SportsOrganization)
 */
function getOrganizationSchema() {
    return [
        '@context'      => 'https://schema.org',
        '@type'         => 'SportsOrganization',
        '@id'           => SITE_URL . '/#organization',
        'name'          => SITE_NAME,
        'alternateName' => 'Catch 巴西柔術',
        'description'   => SITE_DESCRIPTION,
        'url'           => SITE_URL,
        'logo'          => [
            '@type'  => 'ImageObject',
            'url'    => SITE_URL . '/logo.png',
            'width'  => 512,
            'height' => 512,
        ],
        'image'         => SITE_URL . '/logo.png',
        'telephone'     => BUSINESS_PHONE,
        'address'       => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => BUSINESS_ADDRESS['streetAddress'],
            'addressLocality' => BUSINESS_ADDRESS['addressLocality'],
            'addressRegion'   => BUSINESS_ADDRESS['addressRegion'],
            'postalCode'      => BUSINESS_ADDRESS['postalCode'],
            'addressCountry'  => BUSINESS_ADDRESS['addressCountry'],
        ],
        'geo' => [
            '@type'     => 'GeoCoordinates',
            'latitude'  => BUSINESS_GEO['latitude'],
            'longitude' => BUSINESS_GEO['longitude'],
        ],
        'founder' => [
            '@type'       => 'Person',
            'name'        => 'Daniel Reid',
            'jobTitle'    => 'Head Coach | 總教練',
            'description' => '3rd Degree BJJ Black Belt, Judo Black Belt, undefeated MMA (5-0), Marianas Pro Taiwan champion.',
        ],
        'knowsLanguage' => ['en', 'zh-Hant'],
        'award' => [
            'Taiwan International Open — 1st Place Team Award, Adult Gi',
            'Taiwan International Open — 1st Place Team Award, Adult No-Gi',
        ],
        'sameAs' => array_values(BUSINESS_SOCIAL),
    ];
}

/**
 * Opening hours matching the Kaohsiung Google Business listing.
 * Days with two sessions get two OpeningHoursSpecification entries.
 */
function getDefaultOpeningHoursSpecification() {
    $sessions = [
        ['Monday',    '19:00', '20:00'],
        ['Tuesday',   '07:00', '08:30'],
        ['Tuesday',   '19:00', '21:30'],
        ['Wednesday', '11:00', '12:30'],
        ['Wednesday', '18:30', '20:40'],
        ['Thursday',  '07:00', '08:30'],
        ['Thursday',  '19:00', '21:30'],
        ['Friday',    '11:00', '12:30'],
        ['Friday',    '18:30', '22:00'],
        ['Saturday',  '13:00', '17:00'],
        ['Sunday',    '10:00', '15:00'],
    ];
    $hours = [];
    foreach ($sessions as $session) {
        $hours[] = [
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => $session[0],
            'opens'     => $session[1],
            'closes'    => $session[2],
        ];
    }
    return $hours;
}

/**
 * Generate LocalBusiness Schema
 */
function getLocalBusinessSchema($openingHours = null) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => SITE_NAME,
        'description' => SITE_DESCRIPTION,
        'url' => SITE_URL,
        'image' => SITE_URL . '/logo.png',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => BUSINESS_ADDRESS['streetAddress'],
            'addressLocality' => BUSINESS_ADDRESS['addressLocality'],
            'addressRegion' => BUSINESS_ADDRESS['addressRegion'],
            'postalCode' => BUSINESS_ADDRESS['postalCode'],
            'addressCountry' => BUSINESS_ADDRESS['addressCountry']
        ],
        'telephone' => BUSINESS_PHONE,
        'priceRange' => '$$',
        'sameAs' => array_values(BUSINESS_SOCIAL),
        'openingHoursSpecification' => $openingHours ?? getDefaultOpeningHoursSpecification(),
    ];
    
    return $schema;
}

/**
 * Generate Course Schema for classes/programs
 */
function getCourseSchema($courseName, $description, $provider = null) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Course',
        'name' => $courseName,
        'description' => $description,
        'provider' => $provider ?: [
            '@type' => 'Organization',
            'name' => SITE_NAME,
            'url' => SITE_URL
        ]
    ];
    
    return $schema;
}

/**
 * Generate Event Schema for competitions/events
 */
function getEventSchema($eventName, $description, $startDate, $endDate = null, $location = null, $image = null) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $eventName,
        'description' => $description,
        'startDate' => $startDate,
        'organizer' => [
            '@type' => 'Organization',
            'name' => SITE_NAME,
            'url' => SITE_URL
        ]
    ];
    
    if ($endDate) {
        $schema['endDate'] = $endDate;
    }
    
    if ($location) {
        $schema['location'] = is_array($location) ? $location : [
            '@type' => 'Place',
            'name' => $location,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => BUSINESS_ADDRESS['addressLocality'],
                'addressRegion' => BUSINESS_ADDRESS['addressRegion'],
                'addressCountry' => BUSINESS_ADDRESS['addressCountry']
            ]
        ];
    }
    
    if ($image) {
        $schema['image'] = $image;
    }
    
    return $schema;
}

/**
 * Generate Article Schema for blog posts
 */
function getArticleSchema($title, $description, $author, $publishedDate, $modifiedDate = null, $image = null, $url = null) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $title,
        'description' => $description,
        'author' => [
            '@type' => 'Person',
            'name' => $author
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => SITE_NAME,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => SITE_URL . '/logo.png'
            ]
        ],
        'datePublished' => $publishedDate
    ];
    
    if ($modifiedDate) {
        $schema['dateModified'] = $modifiedDate;
    }
    
    if ($image) {
        $schema['image'] = $image;
    }
    
    if ($url) {
        $schema['url'] = $url;
    }
    
    return $schema;
}

/**
 * Generate Review Schema for testimonials
 */
function getReviewSchema($reviewBody, $author, $rating, $datePublished = null) {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Review',
        'itemReviewed' => [
            '@type' => 'Organization',
            'name' => SITE_NAME
        ],
        'reviewBody' => $reviewBody,
        'author' => [
            '@type' => 'Person',
            'name' => $author
        ],
        'reviewRating' => [
            '@type' => 'Rating',
            'ratingValue' => $rating,
            'bestRating' => 5
        ]
    ];
    
    if ($datePublished) {
        $schema['datePublished'] = $datePublished;
    }
    
    return $schema;
}

/**
 * Generate SportsActivityLocation Schema
 * Covers the gym as a physical location with bilingual service listings.
 *
 * @param array|null $openingHours  Array of OpeningHoursSpecification objects (optional override)
 */
function getSportsActivityLocationSchema($openingHours = null) {
    return [
        '@context'      => 'https://schema.org',
        '@type'         => 'SportsActivityLocation',
        '@id'           => SITE_URL . '/#gym',
        'name'          => SITE_NAME,
        'alternateName' => 'Catch 巴西柔術',
        'description'   => SITE_DESCRIPTION,
        'url'           => SITE_URL . '/',
        'telephone'     => BUSINESS_PHONE,
        'logo'          => [
            '@type'  => 'ImageObject',
            'url'    => SITE_URL . '/logo.png',
            'width'  => 512,
            'height' => 512,
        ],
        'image'         => SITE_URL . '/logo.png',
        'address'       => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => BUSINESS_ADDRESS['streetAddress'],
            'addressLocality' => BUSINESS_ADDRESS['addressLocality'],
            'addressRegion'   => 'Kaohsiung City',
            'postalCode'      => BUSINESS_ADDRESS['postalCode'],
            'addressCountry'  => BUSINESS_ADDRESS['addressCountry'],
        ],
        'geo' => [
            '@type'     => 'GeoCoordinates',
            'latitude'  => BUSINESS_GEO['latitude'],
            'longitude' => BUSINESS_GEO['longitude'],
        ],
        'openingHoursSpecification' => $openingHours ?? getDefaultOpeningHoursSpecification(),
        'knowsLanguage' => ['en', 'zh-Hant'],
        'priceRange'    => 'NT$600',
        'currenciesAccepted' => 'TWD',
        'award' => [
            'Taiwan International Open — 1st Place Team Award, Adult Gi',
            'Taiwan International Open — 1st Place Team Award, Adult No-Gi',
            'Recognized as one of the top competitive youth teams in Asia',
        ],
        'founder' => [
            '@type'    => 'Person',
            'name'     => 'Daniel Reid',
            'jobTitle' => 'Head Coach | 總教練',
        ],
        'employee' => [
            [
                '@type'    => 'Person',
                'name'     => 'Daniel Reid',
                'jobTitle' => 'Head BJJ Coach | 巴西柔術總教練',
            ],
            [
                '@type'    => 'Person',
                'name'     => 'Steven Lee',
                'jobTitle' => 'Judo Coach | 柔道教練',
            ],
        ],
        'parentOrganization' => ['@id' => SITE_URL . '/#organization'],
        'sameAs'        => array_merge(array_values(BUSINESS_SOCIAL), [BUSINESS_GOOGLE_MAPS_URL]),
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name'  => 'BJJ & Judo Classes | 巴西柔術與柔道課程',
            'itemListElement' => [
                [
                    '@type'       => 'Offer',
                    'itemOffered' => [
                        '@type'         => 'Service',
                        'name'          => 'Adult BJJ | 成人巴西柔術',
                        'alternateName' => '成人巴西柔術',
                        'description'   => 'Award-winning Gi & No-Gi grappling programs for adults of all levels. | 適合各程度成人的得獎有衣與無衣擒抱課程。',
                        'audience'      => [
                            '@type'        => 'Audience',
                            'audienceType' => 'Adults | 成人',
                        ],
                    ],
                ],
                [
                    '@type'       => 'Offer',
                    'itemOffered' => [
                        '@type'           => 'Service',
                        'name'            => 'Youth BJJ Kaohsiung | 高雄青少年巴西柔術',
                        'alternateName'   => '青少年巴西柔術',
                        'description'     => 'Specialized BJJ classes for ages 5–8 focusing on movement and fundamentals using the Constraints-Led Approach. | 針對5至8歲的專業課程，採用約束導向教學法。',
                        'audience'        => [
                            '@type'           => 'PeopleAudience',
                            'audienceType'    => 'Youth | 青少年',
                            'suggestedMinAge' => 5,
                            'suggestedMaxAge' => 8,
                        ],
                    ],
                ],
                [
                    '@type'       => 'Offer',
                    'itemOffered' => [
                        '@type'           => 'Service',
                        'name'            => 'Junior BJJ Kaohsiung | 高雄兒童巴西柔術',
                        'alternateName'   => '兒童巴西柔術',
                        'description'     => 'BJJ classes for ages 9–15 combining BJJ, Judo, and Wrestling for full grappling development. | 9至15歲青少年結合巴西柔術、柔道與摔跤的全面訓練課程。',
                        'audience'        => [
                            '@type'           => 'PeopleAudience',
                            'audienceType'    => 'Children | 兒童',
                            'suggestedMinAge' => 9,
                            'suggestedMaxAge' => 15,
                        ],
                    ],
                ],
                [
                    '@type'       => 'Offer',
                    'itemOffered' => [
                        '@type'           => 'Service',
                        'name'            => 'Children\'s Judo Kaohsiung | 高雄兒童柔道',
                        'alternateName'   => '高雄兒童柔道',
                        'description'     => 'Olympic Judo for children in Kaohsiung taught by national champion Steven Lee. Builds explosive power, discipline, and mutual benefit. | 高雄兒童柔道課程，由全國冠軍教練義翔指導，培養爆發力、紀律與精力善用精神。',
                        'audience'        => [
                            '@type'           => 'PeopleAudience',
                            'audienceType'    => 'Children | 兒童',
                            'suggestedMinAge' => 5,
                        ],
                        'provider' => [
                            '@type'    => 'Person',
                            'name'     => 'Steven Lee',
                            'jobTitle' => '高雄兒童柔道教練 — 全國冠軍、國手代表',
                        ],
                    ],
                ],
            ],
        ],
    ];
}

/**
 * Generate FAQPage Schema
 * Matches the visible FAQ section on index.php (English | Traditional Chinese).
 */
function getFAQSchema() {
    $faqs = [
        [
            'q' => 'What is Brazilian Jiu Jitsu (BJJ)? | 什麼是巴西柔術（BJJ）？',
            'a' => 'Brazilian Jiu Jitsu is a grappling art focused on positional control and ground fighting—not punches and kicks. Students learn technique and leverage in a safe, controlled setting. At Catch Jiu Jitsu we combine BJJ with Judo and Wrestling so kids build real grappling skills through guided practice. | 巴西柔術是以摔跤與地面控制為核心的武術，而不是拳打腳踢。孩子在安全、受控的環境中學習技術與槓桿原理。在 Catch，我們將巴西柔術結合柔道與摔跤，透過引導式練習建立完整的地面技術。',
        ],
        [
            'q' => 'How is BJJ different from Karate, Taekwondo, or other martial arts? | 巴西柔術和空手道、跆拳道等其他武術有什麼不同？',
            'a' => 'Striking arts score punches and kicks; Brazilian Jiu Jitsu emphasizes positional control and submissions—skills many parents want if a confrontation goes to the ground. Judo is closely related with different rules. Catch teaches BJJ, Judo, and Wrestling together for a complete toolkit. | 擊打類武術著重在拳腳得分；巴西柔術著重位置控制與降服技巧——許多家長認為這對「進入地面」的情境特別實用。柔道與巴西柔術相近但規則與重點不同。Catch 同時教授巴西柔術、柔道與摔跤，讓孩子有完整的技術組合。',
        ],
        [
            'q' => 'What are the real benefits of BJJ for children? | 巴西柔術對兒童的真正好處是什麼？',
            'a' => 'Physically: strength, flexibility, balance, and cardio without high-impact striking. Mentally: resilience, problem-solving ("human chess"), confidence, focus, and emotional regulation. Socially: friendships and a healthy understanding of winning and losing alongside teammates. | 身體方面：增強肌力、柔軟度、平衡與心肺，且不必承受擊打類運動的高衝撞。心理方面：培養韌性、解決問題能力（像「身體象棋」）、自信、專注與情緒調節。社交方面：建立友誼，並在團隊中健康理解勝負。',
        ],
        [
            'q' => 'Will BJJ make my child more aggressive? | 巴西柔術會讓我的孩子變得更具攻擊性嗎？',
            'a' => 'Usually the opposite: kids discover strength comes from control and technique, not bullying. BJJ gives a healthy outlet for energy and teaches proportional responses. From day one we emphasize respect, sportsmanship, and protecting others—not hurting them. | 通常是相反：孩子會發現真正的力量來自控制與技術，而不是欺負他人。巴西柔術提供宣洩能量的健康管道，也學習適度的應對方式。從第一天起，我們就強調尊重、運動精神，以及保護他人而非傷害他人。',
        ],
        [
            'q' => 'Is Brazilian Jiu Jitsu safe for young children? | 巴西柔術對幼童來說安全嗎？',
            'a' => 'Yes—when coaching is age-appropriate. Our Youth (5–8) curriculum emphasizes fundamentals and games; tapping teaches instant communication; rolling stays supervised and progresses gradually; coaches prioritize culture and control. Well-taught BJJ often compares favourably to mainstream sports for injury risk. | 安全——前提是訓練符合年齡。幼兒（5–8）課程著重基礎與遊戲；拍壓認輸讓孩子立即表達不適；對練受監督並循序漸進；教練團隊重視文化與控制力。在教學得當的情況下，巴西柔術的受傷風險往往不比一般運動高。',
        ],
    ];

    $entities = [];
    foreach ($faqs as $faq) {
        $entities[] = [
            '@type'          => 'Question',
            'name'           => $faq['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => $faq['a'],
            ],
        ];
    }

    return [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

/**
 * Output structured data as JSON-LD script tag
 */
function outputStructuredData($schema) {
    echo '<script type="application/ld+json">' . "\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    echo "\n" . '</script>' . "\n";
}

/**
 * Generate Open Graph meta tags
 */
function getOpenGraphTags($title, $description, $image = null, $url = null, $type = 'website', $locale = 'en_US') {
    $imageUrl = $image ?: SITE_URL . '/logo.png';
    $locale = ($locale === 'zh_TW' || $locale === 'zh-TW') ? 'zh_TW' : 'en_US';
    $altLocale = $locale === 'zh_TW' ? 'en_US' : 'zh_TW';
    $tags = [
        '<meta property="og:locale" content="' . $locale . '">',
        '<meta property="og:locale:alternate" content="' . $altLocale . '">',
        '<meta property="og:type" content="' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:site_name" content="' . htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:url" content="' . htmlspecialchars($url ?: SITE_URL, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:image" content="' . htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') . '">',
        '<meta property="og:image:width" content="1200">',
        '<meta property="og:image:height" content="630">',
        '<meta property="og:image:type" content="image/png">',
        '<meta property="og:image:alt" content="' . htmlspecialchars(SITE_NAME . ' — Kids BJJ & Judo Kaohsiung | 高雄兒童巴西柔術', ENT_QUOTES, 'UTF-8') . '">',
    ];

    return implode("\n    ", $tags);
}

/**
 * Generate Twitter Card meta tags
 */
function getTwitterCardTags($title, $description, $image = null, $cardType = 'summary_large_image') {
    $imageUrl = $image ?: SITE_URL . '/logo.png';
    $tags = [
        '<meta name="twitter:card" content="' . htmlspecialchars($cardType, ENT_QUOTES, 'UTF-8') . '">',
        '<meta name="twitter:site" content="@catchjiujitsu">',
        '<meta name="twitter:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">',
        '<meta name="twitter:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">',
        '<meta name="twitter:image" content="' . htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') . '">',
        '<meta name="twitter:image:alt" content="' . htmlspecialchars(SITE_NAME . ' — Kids BJJ Kaohsiung', ENT_QUOTES, 'UTF-8') . '">',
    ];

    return implode("\n    ", $tags);
}

/**
 * Output complete SEO meta tags (Open Graph + Twitter Cards)
 */
function outputSEOTags($title, $description, $image = null, $url = null, $type = 'website', $locale = 'en_US') {
    require_once __DIR__ . '/google_analytics.php';
    outputGoogleAnalytics();
    echo getOpenGraphTags($title, $description, $image, $url, $type, $locale) . "\n";
    echo getTwitterCardTags($title, $description, $image) . "\n";
}

?>






