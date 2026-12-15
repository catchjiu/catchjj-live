<?php
/**
 * Homepage cinematic heading typography — h2, h3, h4.
 * Include once inside <head> on marketing / grappler / FAQ pages.
 */
if (defined('CJJ_MARKETING_HEADING_STYLES')) {
    return;
}
define('CJJ_MARKETING_HEADING_STYLES', true);
?>
<style>
    /* Section headings — matches homepage */
    .container h2,
    main h2,
    .faq-section-title,
    .age-groups-title,
    #weekly-schedule h2,
    #location h2 {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
        font-weight: 900 !important;
        font-size: clamp(1.35rem, 3.2vw, 2rem) !important;
        letter-spacing: -0.035em !important;
        text-transform: uppercase !important;
        color: #ffffff !important;
        line-height: 1.05 !important;
        border-bottom-width: 0 !important;
        padding-bottom: 0 !important;
        text-shadow: 0 1px 20px rgba(0, 0, 0, 0.55);
    }

    .container h3,
    main h3,
    .cjj-panel h3,
    #weekly-schedule .cjj-sched-day-head h3,
    .cjj-pricing-glass h3 {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
        font-weight: 900 !important;
        font-size: clamp(0.95rem, 2vw, 1.2rem) !important;
        letter-spacing: 0.04em !important;
        text-transform: uppercase !important;
        color: #ffffff !important;
        line-height: 1.15 !important;
        text-shadow: 0 1px 12px rgba(0, 0, 0, 0.45);
    }

    .container h4,
    main h4,
    .modal h3,
    .modal h4 {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif !important;
        font-weight: 700 !important;
        font-size: clamp(0.8rem, 1.5vw, 0.95rem) !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: rgba(248, 250, 252, 0.95) !important;
        line-height: 1.25 !important;
    }

    .modal h3 {
        font-weight: 900 !important;
        font-size: clamp(1.1rem, 2.5vw, 1.5rem) !important;
        letter-spacing: -0.02em !important;
        color: #ffffff !important;
    }

    #weekly-schedule h2 {
        font-size: clamp(1.75rem, 4.5vw, 3rem) !important;
        letter-spacing: -0.04em !important;
    }

    .age-group-card h3 {
        font-size: clamp(1.05rem, 2.2vw, 1.35rem) !important;
        letter-spacing: 0.02em !important;
        color: #ffffff !important;
    }
</style>
