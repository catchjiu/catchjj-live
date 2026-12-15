<?php
/**
 * Shared dark theme for 1to1 pages — matches marketing + member dashboard.
 */
?>
<style>
    :root {
        --gold: #d4af37;
        --gold-soft: #e8c97e;
        --crimson: #e11d48;
        --line-gold: rgba(212,175,55,0.16);
        --bg: #08080a;
        --panel: rgba(18, 18, 22, 0.95);
        --ease-lux: cubic-bezier(0.22, 1, 0.36, 1);
    }
    body {
        font-family: 'Inter', system-ui, sans-serif;
        background: #08080a;
        color: #cbd5e1;
        min-height: 100vh;
        -webkit-font-smoothing: antialiased;
    }
    .oto-bg {
        background:
            radial-gradient(ellipse 80% 50% at 50% -20%, rgba(124,58,237,0.18), transparent 55%),
            radial-gradient(ellipse 50% 40% at 100% 0%, rgba(225,29,72,0.08), transparent 50%),
            radial-gradient(ellipse 45% 35% at 0% 100%, rgba(212,175,55,0.06), transparent 50%),
            #08080a;
    }
    .cjj-page-title {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        font-weight: 900;
        font-size: clamp(1.75rem, 4vw, 2.75rem);
        letter-spacing: -0.035em;
        text-transform: uppercase;
        color: #ffffff;
        line-height: 1.05;
    }
    .cjj-page-subtitle {
        font-weight: 300 !important;
        font-size: clamp(0.65rem, 1.4vw, 0.85rem) !important;
        letter-spacing: 0.22em !important;
        text-transform: uppercase !important;
        color: rgba(148, 163, 184, 0.85) !important;
        margin-top: 0.85rem !important;
    }
    .cjj-hero-cinematic {
        font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
        font-weight: 900;
        font-size: clamp(2.4rem, 7vw, 4.5rem);
        letter-spacing: -0.045em;
        text-transform: uppercase;
        color: #ffffff;
        line-height: 0.95;
    }
    .dash-card {
        position: relative;
        border-radius: 1.25rem;
        border: 1px solid rgba(255,255,255,0.08);
        background: linear-gradient(155deg, rgba(16,16,32,0.96) 0%, rgba(6,6,13,0.99) 42%, rgba(12,11,24,0.97) 100%);
        box-shadow: 0 0 0 1px rgba(255,255,255,0.035) inset, 0 28px 80px -28px rgba(0,0,0,0.85);
        overflow: hidden;
    }
    .dash-card::before {
        content: '';
        position: absolute; inset: 0; pointer-events: none;
        background: radial-gradient(ellipse 70% 50% at 50% -20%, rgba(212,175,55,0.07), transparent 60%);
    }
    .dash-card > * { position: relative; z-index: 1; }
    .cjj-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
        text-decoration: none;
        box-shadow: 0 10px 25px -8px rgba(91, 33, 182, 0.55);
        transition: background 0.25s ease, transform 0.2s ease;
    }
    .cjj-btn-primary:hover { background: #8b5cf6; transform: translateY(-1px); color: #fff; }
    .btn-soft {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 0.5rem 0.9rem; border-radius: 0.65rem; font-weight: 700; font-size: 0.8rem;
        border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.04); color: #cbd5e1;
        transition: border-color .2s, color .2s;
    }
    .btn-soft:hover { border-color: var(--line-gold); color: #fdf6e6; }
    .btn-ok { background: #059669; color: #fff; border: none; padding: 0.5rem 0.9rem; border-radius: 0.65rem; font-weight: 700; font-size: 0.8rem; }
    .btn-warn { background: #dc2626; color: #fff; border: none; padding: 0.5rem 0.9rem; border-radius: 0.65rem; font-weight: 700; font-size: 0.8rem; }
    .btn-dark { background: #7c3aed; color: #fff; border: none; padding: 0.5rem 0.9rem; border-radius: 0.65rem; font-weight: 700; font-size: 0.8rem; }
    .btn-dark:hover { background: #8b5cf6; }
    .text-gold-soft { color: var(--gold-soft); }
    .hairline-gold { height: 1px; background: linear-gradient(90deg, rgba(212,175,55,0.4), rgba(225,29,72,0.25), transparent); }
    .cjj-input, .oto-input {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #f1f5f9;
        border-radius: 0.75rem;
        width: 100%;
        padding: 0.65rem 0.9rem;
        font-size: 0.875rem;
    }
    .cjj-input:focus, .oto-input:focus {
        outline: none;
        border-color: rgba(167, 139, 250, 0.55);
        box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
    }
    .slot {
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: .65rem;
        padding: .45rem .35rem;
        font-size: .72rem;
        text-align: center;
        min-height: 2.6rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .15rem;
        background: rgba(255,255,255,0.03);
    }
    .slot-available { cursor: pointer; border-color: rgba(167,139,250,0.35); color: #e2e8f0; }
    .slot-available:hover { border-color: rgba(212,175,55,0.45); background: rgba(212,175,55,0.08); }
    .slot-pending { background: rgba(251,146,60,0.12); border-color: rgba(251,146,60,0.4); color: #fdba74; }
    .slot-confirmed { background: rgba(16,185,129,0.12); border-color: rgba(52,211,153,0.4); color: #6ee7b7; }
    .slot-taken, .slot-past { opacity: 0.4; color: #64748b; cursor: not-allowed; }
    .modal-bg { background: rgba(0,0,0,.65); }
    table.oto-table th { color: #94a3b8; font-size: 0.7rem; letter-spacing: 0.12em; text-transform: uppercase; }
    table.oto-table td { border-top: 1px solid rgba(255,255,255,0.06); }
</style>
<?php
