<?php
/**
 * Homepage-style hero image carousel.
 *
 * Required:
 *   $heroTitle    — main heading (plain text, rendered in .cjj-hero-cinematic)
 * Optional:
 *   $heroSubtitle — .cjj-hero-subtitle line
 *   $heroDescription — smaller supporting text below subtitle
 *   $heroId       — element id (default: home)
 *   $heroCtaLabel — if set, shows CTA button linking to homepage #contact
 *   $heroCtaHref  — CTA href (default: index.php#contact or index-zh.php#contact)
 */
$heroId = $heroId ?? 'home';
$heroDescription = $heroDescription ?? '';
$heroCtaLabel = $heroCtaLabel ?? '';
$heroCtaHref = $heroCtaHref ?? '';
?>
<header class="hero-carousel-shell relative overflow-hidden rounded-3xl shadow-lg min-h-[300px] md:min-h-[380px] lg:min-h-[460px] flex items-center justify-center isolate" id="<?php echo htmlspecialchars($heroId, ENT_QUOTES, 'UTF-8'); ?>">
    <div aria-hidden="true" class="absolute inset-0 z-0 bg-[#0c0c0f]" id="hero-carousel-track"></div>
    <div class="absolute inset-0 z-[1] bg-gradient-to-b from-black/70 via-[#08080a]/80 to-[#08080a] pointer-events-none"></div>
    <div class="hero-carousel-copy relative z-[2] text-center py-12 md:py-16 px-4 w-full max-w-4xl mx-auto">
        <h1 class="text-4xl md:text-6xl font-black text-slate-100 tracking-tight">
            <span class="cjj-hero-cinematic"><?php echo htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        </h1>
        <?php if (!empty($heroSubtitle)): ?>
        <p class="cjj-hero-subtitle mt-4 text-lg md:text-2xl font-semibold text-slate-100"><?php echo htmlspecialchars($heroSubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($heroDescription !== ''): ?>
        <p class="mt-4 text-slate-400 max-w-2xl mx-auto text-sm md:text-base leading-relaxed font-normal normal-case tracking-normal"><?php echo htmlspecialchars($heroDescription, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($heroCtaLabel !== '' && $heroCtaHref !== ''): ?>
        <a class="inline-block mt-6 bg-violet-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-violet-900/40 transition hover:bg-violet-500 hover:scale-105" href="<?php echo htmlspecialchars($heroCtaHref, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($heroCtaLabel, ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endif; ?>
    </div>
</header>
<script>
(function initHeroCarousel() {
    var track = document.getElementById('hero-carousel-track');
    if (!track) return;

    var galleryImages = [
        { src: 'dan-comp.jpg', alt: 'Head Coach Dan Reid competing in BJJ — Catch Jiu Jitsu Kaohsiung' },
        { src: 'Untitled-2.jpg', alt: 'Kids BJJ class training at Catch Jiu Jitsu Kaohsiung' },
        { src: '4a4f8e22-dd0b-494c-8c02-71b2b65d1a25.jpg', alt: 'Youth grappling training session — Catch Jiu Jitsu Kaohsiung' },
        { src: '4c91677d-27ee-4e09-a2de-9176a97a56ff.jpg', alt: 'Junior BJJ students sparring at Catch Jiu Jitsu Kaohsiung' },
        { src: 'e3e4346e-9a39-41e6-a9f4-63f4eff4edde.jpg', alt: 'Kids martial arts class Kaohsiung — Brazilian Jiu Jitsu for children' },
        { src: 'Untitled-1.jpg', alt: 'Catch Jiu Jitsu Kaohsiung gym — BJJ classes for all ages' }
    ];

    galleryImages.forEach(function (item, i) {
        var slide = document.createElement('div');
        slide.className = 'hero-slide' + (i === 0 ? ' is-active' : '');
        var img = document.createElement('img');
        img.src = item.src;
        img.alt = item.alt;
        img.loading = i === 0 ? 'eager' : 'lazy';
        img.decoding = 'async';
        if (i === 0 && 'fetchPriority' in img) {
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
})();
</script>
