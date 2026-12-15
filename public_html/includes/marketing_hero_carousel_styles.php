<?php
/**
 * Marketing hero carousel styles — same as homepage hero.
 * Include once inside <head>.
 */
if (defined('CJJ_HERO_CAROUSEL_STYLES')) {
    return;
}
define('CJJ_HERO_CAROUSEL_STYLES', true);
?>
<style>
    .cjj-hero-cinematic {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        font-weight: 900;
        font-size: clamp(2.8rem, 8vw, 6rem);
        letter-spacing: -0.045em;
        text-transform: uppercase;
        color: #ffffff;
        line-height: 0.95;
        text-shadow: 0 2px 40px rgba(0,0,0,0.95), 0 1px 3px rgba(0,0,0,0.8);
        display: inline-block;
    }
    .cjj-hero-subtitle {
        font-weight: 300 !important;
        font-size: clamp(0.65rem, 1.4vw, 0.85rem) !important;
        letter-spacing: 0.22em !important;
        text-transform: uppercase !important;
        color: rgba(148, 163, 184, 0.85) !important;
        margin-top: 1.1rem !important;
        text-shadow: none !important;
    }
    .cjj-hero-cinematic--program {
        font-size: clamp(1.6rem, 4.5vw, 3rem);
        line-height: 1.05;
        letter-spacing: -0.04em;
    }
    .cjj-hero-cinematic--program .text-gradient {
        background-clip: text;
        -webkit-background-clip: text;
        color: transparent;
        background-image: linear-gradient(to right, #a78bfa, #6366f1, #c4b5fd);
    }
    .grapplers-hero-bg {
        transform: scale(1);
        animation: heroKenBurns 12s ease-out forwards;
    }
    @media (prefers-reduced-motion: reduce) {
        .grapplers-hero-bg {
            animation: none !important;
        }
    }
    .hero-carousel-shell {
        border: 1px solid rgba(255, 255, 255, 0.06);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    .hero-carousel-track {
        pointer-events: none;
    }
    .hero-slide {
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity 1.35s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 0;
    }
    .hero-slide.is-active {
        opacity: 1;
        z-index: 1;
    }
    .hero-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transform: scale(1);
    }
    @keyframes heroKenBurns {
        from { transform: scale(1); }
        to { transform: scale(1.12); }
    }
    .hero-slide.is-active img {
        animation: heroKenBurns 7s ease-out forwards;
    }
    @media (prefers-reduced-motion: reduce) {
        .hero-slide {
            transition-duration: 0.01ms !important;
        }
        .hero-slide.is-active img {
            animation: none !important;
        }
    }
</style>
