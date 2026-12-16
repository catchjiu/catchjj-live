<?php
/**
 * Marketing hero carousel markup + JS — same as homepage hero.
 *
 * Optional:
 *   $heroCarouselTitle     Main heading
 *   $heroCarouselSubtitle Subtitle (omit if empty)
 *   $heroCarouselId        Shell element id (default: marketing-hero)
 *   $heroCarouselCtaLabel  Optional CTA button label
 *   $heroCarouselCtaClass  CTA button class (default: js-open-trial-modal)
 */
$heroCarouselTitle = $heroCarouselTitle ?? 'Catch Jiu Jitsu';
$heroCarouselSubtitle = $heroCarouselSubtitle ?? '';
$heroCarouselId = $heroCarouselId ?? 'marketing-hero';
$heroCarouselCtaLabel = $heroCarouselCtaLabel ?? '';
$heroCarouselCtaClass = $heroCarouselCtaClass ?? 'js-open-trial-modal';
$heroTrackId = $heroCarouselId . '-track';
?>
<header class="hero-carousel-shell relative overflow-hidden rounded-3xl shadow-lg min-h-[300px] md:min-h-[380px] lg:min-h-[460px] flex items-center justify-center isolate" id="<?php echo htmlspecialchars($heroCarouselId, ENT_QUOTES, 'UTF-8'); ?>">
    <div aria-hidden="true" class="hero-carousel-track absolute inset-0 z-0 bg-[#0c0c0f]" id="<?php echo htmlspecialchars($heroTrackId, ENT_QUOTES, 'UTF-8'); ?>"></div>
    <div class="absolute inset-0 z-[1] bg-gradient-to-b from-black/70 via-[#08080a]/80 to-[#08080a] pointer-events-none"></div>
    <div class="hero-carousel-copy relative z-[2] text-center py-12 md:py-16 px-4 w-full max-w-4xl mx-auto">
        <h1 class="text-4xl md:text-6xl font-black text-slate-100 tracking-tight">
            <span class="cjj-hero-cinematic"><?php echo htmlspecialchars($heroCarouselTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        </h1>
        <?php if ($heroCarouselSubtitle !== ''): ?>
        <p class="cjj-hero-subtitle mt-4 text-lg md:text-2xl font-semibold text-slate-100"><?php echo htmlspecialchars($heroCarouselSubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($heroCarouselCtaLabel !== ''): ?>
        <button type="button" class="<?php echo htmlspecialchars($heroCarouselCtaClass, ENT_QUOTES, 'UTF-8'); ?> mt-6 bg-violet-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/40 transition hover:bg-violet-500 hover:scale-105"><?php echo htmlspecialchars($heroCarouselCtaLabel, ENT_QUOTES, 'UTF-8'); ?></button>
        <?php endif; ?>
    </div>
</header>
<script>
(function initMarketingHeroCarousel() {
    var trackId = <?php echo json_encode($heroTrackId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var track = document.getElementById(trackId);
    if (!track) return;

    var galleryImages = [
        { src: '/dan-comp.webp', fallback: '/dan-comp.jpg', alt: 'Head Coach Dan Reid competing in BJJ — Catch Jiu Jitsu Kaohsiung' },
        { src: '/Untitled-2.webp', fallback: '/Untitled-2.jpg', alt: 'Kids BJJ class training at Catch Jiu Jitsu Kaohsiung' },
        { src: '/4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.webp', fallback: '/4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg', alt: 'Youth grappling training session — Catch Jiu Jitsu Kaohsiung' },
        { src: '/4c91677d-27ee-4e09-a2de-9176a97a56ff.webp', fallback: '/4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg', alt: 'Junior BJJ students sparring at Catch Jiu Jitsu Kaohsiung' },
        { src: '/e3e4346e-9a39-41e6-a9f4-63f4eff4edde.webp', fallback: '/e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg', alt: 'Kids martial arts class Kaohsiung — Brazilian Jiu Jitsu for children' },
        { src: '/Untitled-1.webp', fallback: '/Untitled-1.jpg', alt: 'Catch Jiu Jitsu Kaohsiung gym — BJJ classes for all ages' }
    ];

    galleryImages.forEach(function (item, i) {
        var slide = document.createElement('div');
        slide.className = 'hero-slide' + (i === 0 ? ' is-active' : '');
        var img = document.createElement('img');
        img.src = item.src;
        img.alt = item.alt;
        img.width = 1280;
        img.height = 720;
        if (item.fallback) { img.onerror = function () { this.onerror = null; this.src = item.fallback; }; }
        img.loading = i === 0 ? 'eager' : 'lazy';
        img.decoding = 'async';
        if (i === 0) {
            img.fetchPriority = 'high';
        }
        slide.appendChild(img);
        track.appendChild(slide);
    });

    var slides = track.querySelectorAll('.hero-slide');
    if (slides.length < 2) return;

    var idx = 0;
    var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    var reducedMotion = motionQuery ? motionQuery.matches : false;

    function advanceHero() {
        slides[idx].classList.remove('is-active');
        var prevImg = slides[idx].querySelector('img');
        if (prevImg) prevImg.style.animation = 'none';

        idx = (idx + 1) % slides.length;
        slides[idx].classList.add('is-active');
        var activeImg = slides[idx].querySelector('img');
        if (activeImg) {
            void activeImg.offsetWidth;
            activeImg.style.animation = '';
        }
    }

    if (!reducedMotion) {
        window.setTimeout(function () {
            window.setInterval(advanceHero, 6000);
        }, 3000);
    }
    if (motionQuery && motionQuery.addEventListener) {
        motionQuery.addEventListener('change', function () {
            reducedMotion = motionQuery.matches;
        });
    } else if (motionQuery && motionQuery.addListener) {
        motionQuery.addListener(function (e) {
            reducedMotion = e.matches;
        });
    }
})();
</script>
