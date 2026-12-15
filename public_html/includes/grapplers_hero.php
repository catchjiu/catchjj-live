<?php
/**
 * Grappler landing pages — homepage hero *style*, program-specific content.
 *
 * Set before include:
 *   $grapplersHeroImage          Background image path
 *   $grapplersHeroImageAlt       Image alt text
 *   $grapplersHeroEyebrow        Small label above title
 *   $grapplersHeroTitleHtml      H1 inner HTML (text parts escaped; accent spans allowed)
 *   $grapplersHeroDescription    Supporting paragraph
 *   $grapplersHeroCtaPrimary     Primary button label
 *   $grapplersHeroCtaSecondary   Optional secondary link label
 *   $grapplersHeroCtaSecondaryHref Secondary link href (default #day-in-class)
 *   $grapplersHeroImageFallback  Placeholder on image error
 */
$grapplersHeroLang = $pageLang ?? $grapplersNavLang ?? 'en';
$isZhHero = $grapplersHeroLang === 'zh';

$grapplersHeroImage = $grapplersHeroImage ?? 'Untitled-2.jpg';
$grapplersHeroImageAlt = $grapplersHeroImageAlt ?? '';
$grapplersHeroEyebrow = $grapplersHeroEyebrow ?? '';
$grapplersHeroTitleHtml = $grapplersHeroTitleHtml ?? '';
$grapplersHeroDescription = $grapplersHeroDescription ?? '';
$grapplersHeroCtaPrimary = $grapplersHeroCtaPrimary ?? ($isZhHero ? '預約免費試聽課' : 'Book a Free Trial Class');
$grapplersHeroCtaSecondary = $grapplersHeroCtaSecondary ?? '';
$grapplersHeroCtaSecondaryHref = $grapplersHeroCtaSecondaryHref ?? '#day-in-class';
$grapplersHeroImageFallback = $grapplersHeroImageFallback ?? 'https://placehold.co/1200x800/1a1a22/a78bfa?text=BJJ';
?>
<div class="grapplers-hero-shell hero-carousel-shell relative overflow-hidden rounded-3xl shadow-lg min-h-[300px] md:min-h-[380px] lg:min-h-[460px] flex items-center justify-center isolate">
    <img src="<?php echo htmlspecialchars($grapplersHeroImage, ENT_QUOTES, 'UTF-8'); ?>"
         alt="<?php echo htmlspecialchars($grapplersHeroImageAlt, ENT_QUOTES, 'UTF-8'); ?>"
         class="grapplers-hero-bg absolute inset-0 w-full h-full object-cover"
         width="1200" height="800" loading="eager" decoding="async"
         onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($grapplersHeroImageFallback, ENT_QUOTES, 'UTF-8'); ?>';">
    <div class="absolute inset-0 z-[1] bg-gradient-to-b from-black/70 via-[#08080a]/80 to-[#08080a] pointer-events-none"></div>
    <div class="hero-carousel-copy relative z-[2] text-center py-12 md:py-16 px-4 w-full max-w-4xl mx-auto">
        <?php if ($grapplersHeroEyebrow !== ''): ?>
        <p class="cjj-hero-subtitle mb-4"><?php echo htmlspecialchars($grapplersHeroEyebrow, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($grapplersHeroTitleHtml !== ''): ?>
        <h1 class="text-4xl md:text-6xl font-black text-slate-100 tracking-tight">
            <span class="cjj-hero-cinematic cjj-hero-cinematic--program"><?php echo $grapplersHeroTitleHtml; ?></span>
        </h1>
        <?php endif; ?>
        <?php if ($grapplersHeroDescription !== ''): ?>
        <p class="mt-5 text-base md:text-lg text-slate-300 leading-relaxed max-w-2xl mx-auto"><?php echo htmlspecialchars($grapplersHeroDescription, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center items-center">
            <button type="button" class="js-open-trial-modal inline-flex justify-center bg-violet-600 hover:bg-violet-500 text-white font-bold py-3 px-8 rounded-xl shadow-lg shadow-violet-900/40 transition hover:scale-[1.02] text-center"><?php echo htmlspecialchars($grapplersHeroCtaPrimary, ENT_QUOTES, 'UTF-8'); ?></button>
            <?php if ($grapplersHeroCtaSecondary !== ''): ?>
            <a href="<?php echo htmlspecialchars($grapplersHeroCtaSecondaryHref, ENT_QUOTES, 'UTF-8'); ?>" class="inline-flex justify-center border border-white/15 hover:border-violet-500/50 text-slate-200 font-semibold py-3 px-8 rounded-xl transition bg-white/[0.03] hover:bg-white/[0.06] text-center"><?php echo htmlspecialchars($grapplersHeroCtaSecondary, ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
