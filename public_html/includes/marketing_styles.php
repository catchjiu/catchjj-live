<?php
/**
 * Shared marketing-site styles (homepage, FAQ, login, etc.).
 * Include inside <head> after Tailwind + Inter font links.
 */
?>
<style>
    body { background: #08080a; color: #cbd5e1; }

    * { -webkit-font-smoothing: antialiased; box-sizing: border-box; }

    body {
        font-family: 'Inter', sans-serif;
        padding-top: 80px;
        background: #08080a;
        color: #cbd5e1;
    }

    .container {
        max-width: 1280px;
        margin-left: auto;
        margin-right: auto;
        padding: 1rem;
    }
    @media (min-width: 768px) {
        .container { padding: 2rem; }
    }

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

    .cjj-hero-subtitle,
    .cjj-page-subtitle {
        font-weight: 300 !important;
        font-size: clamp(0.65rem, 1.4vw, 0.85rem) !important;
        letter-spacing: 0.22em !important;
        text-transform: uppercase !important;
        color: rgba(148, 163, 184, 0.85) !important;
        margin-top: 0.85rem !important;
        text-shadow: none !important;
    }

    .cjj-page-title {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        font-weight: 900;
        font-size: clamp(1.75rem, 4vw, 2.75rem);
        letter-spacing: -0.035em;
        text-transform: uppercase;
        color: #ffffff;
        line-height: 1.05;
        text-shadow: 0 1px 20px rgba(0, 0, 0, 0.55);
    }

    .cjj-form-label {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: rgba(248, 250, 252, 0.9);
    }

    .cjj-panel {
        background: rgba(18, 18, 22, 0.95);
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.07), 0 25px 50px -12px rgba(0, 0, 0, 0.6);
        transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
    }
    @supports (backdrop-filter: blur(1px)) {
        .cjj-panel {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
    }

    .cjj-input {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #f1f5f9;
        border-radius: 0.75rem;
        width: 100%;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .cjj-input:focus {
        outline: none;
        border-color: rgba(167, 139, 250, 0.55);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
    }
    .cjj-input::placeholder {
        color: #64748b;
    }

    .cjj-btn-primary {
        display: block;
        width: 100%;
        background: #7c3aed;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.75rem;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        padding: 0.85rem 1.5rem;
        border-radius: 0.75rem;
        border: none;
        cursor: pointer;
        box-shadow: 0 10px 25px -8px rgba(91, 33, 182, 0.55);
        transition: background 0.25s ease, transform 0.2s ease;
    }
    .cjj-btn-primary:hover {
        background: #8b5cf6;
    }

    .cjj-lang-toggle button {
        font-size: 0.75rem;
        background: none;
        border: none;
        cursor: pointer;
        padding: 0.25rem 0.35rem;
        color: #64748b;
        transition: color 0.2s ease;
    }
    .cjj-lang-toggle button.is-active {
        color: #a78bfa;
        font-weight: 700;
    }
    .cjj-lang-toggle button:hover {
        color: #c4b5fd;
    }

    .cjj-lang-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        min-width: 44px;
        padding: 0.35rem 0.8rem;
        border-radius: 0.65rem;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        border: 1px solid rgba(212, 175, 55, 0.35);
        background: rgba(212, 175, 55, 0.08);
        color: #e8c97e;
        text-decoration: none;
        cursor: pointer;
        font-family: inherit;
        line-height: 1;
    }
    .cjj-lang-pill:hover,
    .cjj-lang-pill:focus-visible {
        background: rgba(212, 175, 55, 0.14);
        border-color: rgba(212, 175, 55, 0.5);
        color: #f5e3b0;
        outline: none;
    }
</style>
<?php require_once __DIR__ . '/marketing_heading_styles.php'; ?>
