<?php
/**
 * Public Blog Listing Page
 * Displays all published blog posts with multilingual support
 */

require_once 'db_config.php';
require_once 'blog_language_handler.php';

$canonical_url = 'https://catchjj.com/blog';
$blog_meta_description = 'News, training notes, and gym updates from Catch Jiu Jitsu in Kaohsiung.';
$blog_page_title = 'Catch Jiu Jitsu Blog | BJJ news from Kaohsiung';

// Load all posts initially for infinite scroll
$posts_per_page = 100; // Load all posts initially
$offset = 0;

// Build query with filters based on current language
$current_lang = getBlogLanguage();
if ($current_lang === 'zh') {
    // In Chinese mode, only show posts with verified Chinese translations
    $sql = "SELECT bp.*, 
            GROUP_CONCAT(bc.name SEPARATOR ', ') as categories,
            GROUP_CONCAT(bc.slug SEPARATOR ', ') as category_slugs
            FROM blog_posts bp
            LEFT JOIN blog_post_categories bpc ON bp.id = bpc.post_id
            LEFT JOIN blog_categories bc ON bpc.category_id = bc.id
            WHERE bp.status = 'published' 
            AND (
                (bp.title IS NOT NULL AND bp.title != '' AND bp.translation_checked = 1)
                OR 
                (bp.title_zh IS NOT NULL AND bp.title_zh != '' AND bp.content_zh IS NOT NULL AND bp.content_zh != '' AND bp.translation_checked = 1 AND (bp.title IS NULL OR bp.title = ''))
            )";
} else {
    // In English mode, show all English posts
    $sql = "SELECT bp.*, 
            GROUP_CONCAT(bc.name SEPARATOR ', ') as categories,
            GROUP_CONCAT(bc.slug SEPARATOR ', ') as category_slugs
            FROM blog_posts bp
            LEFT JOIN blog_post_categories bpc ON bp.id = bpc.post_id
            LEFT JOIN blog_categories bc ON bpc.category_id = bc.id
            WHERE bp.status = 'published' 
            AND (
                (bp.title IS NOT NULL AND bp.title != '')
                OR 
                (bp.title_zh IS NOT NULL AND bp.title_zh != '' AND bp.content_zh IS NOT NULL AND bp.content_zh != '' AND bp.translation_checked = 1 AND (bp.title IS NULL OR bp.title = ''))
            )";
}

$sql .= " GROUP BY bp.id ORDER BY bp.published_at DESC, bp.created_at DESC LIMIT $posts_per_page OFFSET $offset";

$result = mysqli_query($link, $sql);

$posts = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $posts[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include 'google_analytics.php'; ?>
    <title><?php echo htmlspecialchars($blog_page_title, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($blog_meta_description, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="en" href="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="zh-TW" href="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="alternate" hreflang="x-default" href="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="stylesheet" href="/css/catchjj.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap" rel="stylesheet">
    <?php require_once __DIR__ . '/includes/marketing_hero_carousel_styles.php'; ?>
    <?php require_once __DIR__ . '/includes/marketing_heading_styles.php'; ?>

    <!-- Open Graph Meta Tags for Social Media Sharing -->
    <meta property="og:locale" content="en_US">
    <meta property="og:locale:alternate" content="zh_TW">
    <meta property="og:title" content="<?php echo htmlspecialchars($blog_page_title, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($blog_meta_description, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image" content="https://catchjj.com/blog-og-image.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Catch Jiu Jitsu">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($blog_page_title, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($blog_meta_description, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image" content="https://catchjj.com/blog-og-image.jpg">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html,body{margin:0;padding:0}
        body{font-family:'Inter','Segoe UI',sans-serif;background:#08080a;color:#e2e8f0;line-height:1.6;min-height:100vh;-webkit-font-smoothing:antialiased}

        .blog-hero-wrap{max-width:1280px;margin:0 auto;padding:1rem}
        @media(min-width:768px){.blog-hero-wrap{padding:2rem}}

        /* Nav */
        #navbar{background:rgba(8,8,10,.92)!important;border-bottom:1px solid rgba(255,255,255,.06)!important;position:sticky;top:0;z-index:40;backdrop-filter:blur(12px)}
        #navbar a,#navbar button{text-decoration:none!important;border:none!important;background:none!important;cursor:pointer;font-family:'Inter',sans-serif}
        .nav-link-dark{padding:5px 10px;border-radius:7px;font-size:13px;font-weight:500;color:#64748b;transition:all .15s;text-decoration:none;white-space:nowrap}
        .nav-link-dark:hover{color:#e2e8f0;background:rgba(255,255,255,.05)}
        .nav-link-dark.active{color:#fff;background:rgba(124,58,237,.15)}

        /* Container */
        .blog-container{max-width:1200px;margin:40px auto;padding:0 20px;width:100%}

        /* Blog Grid */
        .blog-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;margin-bottom:50px}

        /* Blog Card */
        .blog-card{background:#111115;border:1px solid rgba(255,255,255,.06);border-radius:14px;overflow:hidden;transition:all .25s;text-decoration:none;color:inherit;display:block;animation:fadeInUp .5s ease-out}
        .blog-card:hover{transform:translateY(-4px);border-color:rgba(124,58,237,.3);box-shadow:0 8px 32px rgba(0,0,0,.4)}
        .blog-card-image{width:100%;height:220px;background:linear-gradient(135deg,#1e1040 0%,#2d1b69 100%);display:flex;align-items:center;justify-content:center;color:#a78bfa;font-size:48px;position:relative;overflow:hidden}
        .blog-card-image img{width:100%;height:100%;object-fit:cover}
        .blog-card-content{padding:20px}
        .blog-card-title{
            font-family:'Inter',ui-sans-serif,system-ui,sans-serif;
            font-weight:900;
            font-size:clamp(0.95rem,2.2vw,1.15rem);
            letter-spacing:-0.04em;
            text-transform:uppercase;
            color:#ffffff;
            line-height:1.1;
            text-shadow:0 1px 12px rgba(0,0,0,0.45);
            margin-bottom:10px;
        }
        .blog-card-excerpt{font-size:13px;color:#6b7280;margin-bottom:12px;line-height:1.6}
        .blog-card-meta{display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#4b5563;gap:8px;flex-wrap:wrap}
        .blog-card-author{font-weight:600;color:#a78bfa}
        .blog-card-date,.blog-card-views{display:flex;align-items:center;gap:4px}
        .blog-card-categories{margin-top:10px;font-size:12px;color:#4b5563}
        .blog-card-tags{margin-top:10px;display:flex;flex-wrap:wrap;gap:6px}
        .blog-tag{background:rgba(124,58,237,.12);color:#a78bfa;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600;text-decoration:none;border:1px solid rgba(124,58,237,.2)}
        .blog-tag:hover{background:rgba(124,58,237,.25)}

        /* Loading/End states */
        #loading-indicator{transition:all .3s ease;text-align:center;padding:30px;color:#6b7280}
        #loading-indicator.loading{opacity:1}
        #end-of-posts{transition:all .3s ease;opacity:0;transform:translateY(20px);text-align:center;padding:30px;color:#4b5563}
        #end-of-posts.show{opacity:1;transform:translateY(0)}

        @keyframes fadeInUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

        /* Empty State */
        .empty-state{text-align:center;padding:80px 20px}
        .empty-state-icon{font-size:60px;margin-bottom:16px}
        .empty-state h2{font-size:24px;color:#e2e8f0;margin-bottom:8px;font-weight:700}
        .empty-state p{font-size:15px;color:#6b7280}

        /* Footer */
        .footer{background:#0a0a0e;border-top:1px solid rgba(255,255,255,.06);color:#4b5563;text-align:center;padding:24px 20px;margin-top:60px}

        /* Lang buttons */
        .lang-btn-dark{padding:4px 10px;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s}
        .lang-btn-dark.active-lang{color:#a78bfa;font-weight:700}

        ::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:#111115}::-webkit-scrollbar-thumb{background:#2d2d3a;border-radius:3px}

        @media(max-width:768px){
            .blog-member-nav .member-nav-links{display:none!important}
            .blog-member-nav #mobile-menu-button{display:block!important}
            .blog-grid{grid-template-columns:1fr}
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/blog_site_nav.php'; ?>

<div class="blog-hero-wrap">
<?php
$heroCarouselTitle = t('blog_title', 'Catch Jiu Jitsu Blog');
$heroCarouselSubtitle = t('blog_subtitle', 'Latest news, training tips, and updates from Catch Jiu Jitsu');
$heroCarouselId = 'blog-hero';
require_once __DIR__ . '/includes/marketing_hero_carousel.php';
?>
</div>

<div class="blog-container">
        <?php if (empty($posts)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📄</div>
            <h2><?php echo t('no_posts_title', 'No blog posts yet'); ?></h2>
            <p><?php echo t('no_posts_desc', 'Check back soon for exciting content!'); ?></p>
        </div>
        <?php else: ?>
            <div class="blog-grid">
                <?php foreach ($posts as $post): 
                    $localized = getLocalizedPostContent($post);
                ?>
                    <a href="/blog/<?php echo rawurlencode($post['slug']); ?>" class="blog-card">
                        <div class="blog-card-image">
                            <?php if ($post['featured_image']): ?>
                                <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                     alt="<?php echo htmlspecialchars($localized['title']); ?>">
                            <?php else: ?>
                                📄
                            <?php endif; ?>
                        </div>
                        <div class="blog-card-content">
                            <div class="blog-card-title">
                                <?php echo htmlspecialchars($localized['title']); ?>
                            </div>
                            
                            <?php if ($localized['excerpt']): ?>
                                <div class="blog-card-excerpt">
                                    <?php echo htmlspecialchars(substr($localized['excerpt'], 0, 150)) . (strlen($localized['excerpt']) > 150 ? '...' : ''); ?>
                                </div>
                            <?php endif; ?>
                            <div class="blog-card-meta">
                                <div>
                                    <?php if ($post['author_name']): ?>
                                        <span class="blog-card-author">
                                            <?php echo t('by', 'By'); ?> <?php echo htmlspecialchars($post['author_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="blog-card-date">
                                    <?php echo formatDate($post['published_at'] ?? $post['created_at']); ?>
                                </div>
                                <div class="blog-card-views">
                                    <?php echo formatNumber($post['views']); ?> <?php echo t('views', 'views'); ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($post['categories'])): ?>
                                <div class="blog-card-categories">
                                    <?php echo htmlspecialchars($post['categories']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($post['tags'])): ?>
                                <div class="blog-card-tags">
                                    <?php 
                                    $post_tags = explode(',', $post['tags']);
                                    foreach ($post_tags as $tag): 
                                        if (!empty(trim($tag))): ?>
                                            <span class="blog-tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                        <?php endif; 
                                    endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <!-- Infinite scroll loading indicator -->
            <div id="loading-indicator" style="text-align: center; padding: 40px; color: #666;">
                <div style="font-size: 24px; margin-bottom: 10px;">⏳</div>
                <div>Loading more posts...</div>
            </div>
            
            <!-- End of posts indicator -->
            <div id="end-of-posts" style="display: none; text-align: center; padding: 40px; color: #999;">
                <div style="font-size: 24px; margin-bottom: 10px;">✨</div>
                <div>You've reached the end! No more posts to load.</div>
            </div>
        <?php endif; ?>
    </div>
    
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Catch Jiu Jitsu. All rights reserved.</p>
    </footer>

    <script>
    // Infinite scroll functionality
    let currentPage = 1;
    let isLoading = false;
    let hasMorePosts = true;
    const postsPerPage = 9;
    
    // Function to load more posts
    async function loadMorePosts() {
        if (isLoading || !hasMorePosts) {
            console.log('Load more posts blocked:', { isLoading, hasMorePosts });
            return;
        }
        
        console.log('Loading more posts, page:', currentPage + 1);
        isLoading = true;
        const loadingIndicator = document.getElementById('loading-indicator');
        if (loadingIndicator) {
            loadingIndicator.style.display = 'block';
            loadingIndicator.classList.add('loading');
        }
        
        try {
            const response = await fetch('load_more_posts.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `page=${currentPage + 1}`
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Received data:', data);
            
            if (data.success && data.posts.length > 0) {
                console.log('Adding', data.posts.length, 'new posts');
                // Add new posts to the grid with staggered animation
                const blogGrid = document.querySelector('.blog-grid');
                data.posts.forEach((post, index) => {
                    setTimeout(() => {
                        const postElement = createPostElement(post);
                        blogGrid.appendChild(postElement);
                    }, index * 100); // Stagger animation by 100ms per post
                });
                
                currentPage++;
                
                // Check if we've reached the end
                if (data.posts.length < postsPerPage) {
                    console.log('Reached end of posts');
                    hasMorePosts = false;
                    setTimeout(() => {
                        const endIndicator = document.getElementById('end-of-posts');
                        endIndicator.style.display = 'block';
                        endIndicator.classList.add('show');
                    }, data.posts.length * 100 + 200);
                }
            } else {
                console.log('No more posts or error');
                hasMorePosts = false;
                const endIndicator = document.getElementById('end-of-posts');
                endIndicator.style.display = 'block';
                endIndicator.classList.add('show');
            }
        } catch (error) {
            console.error('Error loading more posts:', error);
            hasMorePosts = false;
            
            // Show error message
            const loadingIndicator = document.getElementById('loading-indicator');
            loadingIndicator.innerHTML = `
                <div style="font-size: 24px; margin-bottom: 10px;">⚠️</div>
                <div>Failed to load more posts. Please try again.</div>
                <button onclick="retryLoadMore()" style="margin-top: 10px; padding: 8px 16px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer;">Retry</button>
            `;
        } finally {
            isLoading = false;
            if (loadingIndicator) {
                loadingIndicator.classList.remove('loading');
                setTimeout(() => {
                    loadingIndicator.style.display = 'none';
                }, 300);
            }
        }
    }
    
    // Retry function for failed loads
    function retryLoadMore() {
        hasMorePosts = true;
        const loadingIndicator = document.getElementById('loading-indicator');
        if (loadingIndicator) {
            loadingIndicator.innerHTML = `
                <div style="font-size: 24px; margin-bottom: 10px;">⏳</div>
                <div>Loading more posts...</div>
            `;
        }
        loadMorePosts();
    }
    
    // Function to create post element
    function createPostElement(post) {
        const postDiv = document.createElement('a');
        postDiv.href = `blog_post.php?slug=${encodeURIComponent(post.slug)}`;
        postDiv.className = 'blog-card';
        
        const imageHtml = post.featured_image ? 
            `<img src="${escapeHtml(post.featured_image)}" alt="${escapeHtml(post.title)}">` : 
            '📄';
        
        const excerptHtml = post.excerpt ? 
            `<div class="blog-card-excerpt">${escapeHtml(post.excerpt.substring(0, 150))}${post.excerpt.length > 150 ? '...' : ''}</div>` : 
            '';
        
        const authorHtml = post.author_name ? 
            `<span class="blog-card-author">By ${escapeHtml(post.author_name)}</span>` : 
            '';
        
        const categoriesHtml = post.categories ? 
            `<div class="blog-card-categories">${escapeHtml(post.categories)}</div>` : 
            '';
        
        const tagsHtml = post.tags ? 
            `<div class="blog-card-tags">${post.tags.split(',').map(tag => 
                `<span class="blog-tag">${escapeHtml(tag.trim())}</span>`
            ).join('')}</div>` : 
            '';
        
        postDiv.innerHTML = `
            <div class="blog-card-image">
                ${imageHtml}
            </div>
            <div class="blog-card-content">
                <div class="blog-card-title">
                    ${escapeHtml(post.title)}
                </div>
                ${excerptHtml}
                <div class="blog-card-meta">
                    <div>
                        ${authorHtml}
                    </div>
                    <div class="blog-card-date">
                        ${formatDate(post.published_at || post.created_at)}
                    </div>
                    <div class="blog-card-views">
                        ${formatNumber(post.views)} views
                    </div>
                </div>
                ${categoriesHtml}
                ${tagsHtml}
            </div>
        `;
        
        return postDiv;
    }
    
    // Helper functions
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric' 
        });
    }
    
    function formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
    
    // Intersection Observer for infinite scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && hasMorePosts && !isLoading) {
                loadMorePosts();
            }
        });
    }, {
        rootMargin: '100px'
    });
    
    // Start observing the loading indicator
    document.addEventListener('DOMContentLoaded', () => {
        const loadingIndicator = document.getElementById('loading-indicator');
        if (loadingIndicator) {
            // Hide loading indicator initially
            loadingIndicator.style.display = 'none';
            // Start observing for infinite scroll
            observer.observe(loadingIndicator);
        }
        
        // Since we're loading all posts initially, no need for auto-trigger
        hasMorePosts = false; // No more posts to load
        
        // Also add scroll-based infinite scroll as backup
        window.addEventListener('scroll', () => {
            if (isLoading || !hasMorePosts) return;
            
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            const windowHeight = window.innerHeight;
            const docHeight = document.documentElement.scrollHeight;
            
            // Trigger when user is 200px from bottom
            if (scrollTop + windowHeight >= docHeight - 200) {
                console.log('Scroll trigger: Loading more posts...');
                loadMorePosts();
            }
        });
        
        // Language switcher functionality
        const langEnDesktop = document.getElementById('lang-en-desktop');
        const langZhDesktop = document.getElementById('lang-zh-desktop');
        
        function switchLanguage(lang) {
            // Update URL to include language parameter
            const url = new URL(window.location);
            url.searchParams.set('lang', lang);
            window.location.href = url.toString();
        }
        
        if (langEnDesktop) {
            langEnDesktop.addEventListener('click', () => switchLanguage('en'));
        }
        if (langZhDesktop) {
            langZhDesktop.addEventListener('click', () => switchLanguage('zh'));
        }
    });
    </script>
</body>
</html>

