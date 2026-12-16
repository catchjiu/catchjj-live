<?php
/**
 * Dynamic sitemap — includes all published blog posts.
 * Uses xhtml:link hreflang to tell Google each URL serves both EN and zh-TW,
 * which triggers Googlebot to crawl each page in both language contexts.
 */

header('Content-Type: application/xml; charset=utf-8');
require_once 'db_config.php';

$baseUrl = 'https://catchjj.com';

$staticUrls = [
    ['/',                  'weekly',  '1.0'],
    ['/index-zh',         'weekly',  '1.0'],
    ['/blog',             'daily',   '0.9'],
    ['/attendance_public','daily',   '0.8'],
    ['/champions',        'weekly',  '0.8'],
    ['/events_public',    'daily',   '0.8'],
    ['/store',            'weekly',  '0.7'],
    ['/competition',      'weekly',  '0.8'],
];

// Fetch all published blog posts from the database
$blogPosts = [];
if (isset($link) && $link) {
    $sql  = "SELECT slug, updated_at, created_at
             FROM blog_posts
             WHERE status = 'published'
             ORDER BY created_at DESC";
    $result = mysqli_query($link, $sql);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $blogPosts[] = $row;
        }
    }
}

// ---- Output ----
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"\n";
echo "        xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";

// Static pages
foreach ($staticUrls as $url) {
    $loc  = htmlspecialchars($baseUrl . $url[0], ENT_XML1, 'UTF-8');
    $freq = htmlspecialchars($url[1],             ENT_XML1, 'UTF-8');
    $pri  = htmlspecialchars($url[2],             ENT_XML1, 'UTF-8');

    echo "  <url>\n";
    echo "    <loc>$loc</loc>\n";
    if ($url[0] === '/' || $url[0] === '/index-zh') {
        $homeEn = htmlspecialchars($baseUrl . '/', ENT_XML1, 'UTF-8');
        $homeZh = htmlspecialchars($baseUrl . '/index-zh', ENT_XML1, 'UTF-8');
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"en\"    href=\"$homeEn\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"zh-TW\" href=\"$homeZh\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$homeEn\"/>\n";
    } else {
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"en\"    href=\"$loc\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"zh-TW\" href=\"$loc\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$loc\"/>\n";
    }
    echo "    <lastmod>" . date('c') . "</lastmod>\n";
    echo "    <changefreq>$freq</changefreq>\n";
    echo "    <priority>$pri</priority>\n";
    echo "  </url>\n";
}

// Dedicated EN/ZH FAQ URLs — separate canonical pages with cross-language alternates
$bilingualFaqPairs = [
    ['/faq-en.php', '/faq-zh.php'],
    ['/youth-grapplers.php', '/youth-grapplers-zh.php'],
    ['/junior-grapplers.php', '/junior-grapplers-zh.php'],
    ['/adult-grapplers.php', '/adult-grapplers-zh.php'],
];
foreach ($bilingualFaqPairs as [$enPath, $zhPath]) {
    $locEn = htmlspecialchars($baseUrl . $enPath, ENT_XML1, 'UTF-8');
    $locZh = htmlspecialchars($baseUrl . $zhPath, ENT_XML1, 'UTF-8');
    foreach ([['loc' => $locEn, 'freq' => 'weekly', 'pri' => '0.85'], ['loc' => $locZh, 'freq' => 'weekly', 'pri' => '0.85']] as $row) {
        echo "  <url>\n";
        echo "    <loc>{$row['loc']}</loc>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"en\"    href=\"$locEn\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"zh-TW\" href=\"$locZh\"/>\n";
        echo "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$locEn\"/>\n";
        echo '    <lastmod>' . date('c') . "</lastmod>\n";
        echo "    <changefreq>{$row['freq']}</changefreq>\n";
        echo "    <priority>{$row['pri']}</priority>\n";
        echo "  </url>\n";
    }
}

// Blog posts — each one declared for both EN and zh-TW
foreach ($blogPosts as $post) {
    $slugEncoded = rawurlencode($post['slug']);
    $loc         = htmlspecialchars($baseUrl . '/blog/' . $slugEncoded, ENT_XML1, 'UTF-8');
    $lastmod     = date('c', strtotime($post['updated_at'] ?: $post['created_at']));

    echo "  <url>\n";
    echo "    <loc>$loc</loc>\n";
    echo "    <xhtml:link rel=\"alternate\" hreflang=\"en\"    href=\"$loc\"/>\n";
    echo "    <xhtml:link rel=\"alternate\" hreflang=\"zh-TW\" href=\"$loc\"/>\n";
    echo "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$loc\"/>\n";
    echo "    <lastmod>$lastmod</lastmod>\n";
    echo "    <changefreq>monthly</changefreq>\n";
    echo "    <priority>0.7</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
