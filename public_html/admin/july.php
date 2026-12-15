<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1920, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Catch Jiu-Jitsu — July 2026</title>

    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,700&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { gold:'#d4af37','gold-soft':'#e8c97e',crimson:'#e11d48',obsidian:'#04040a' },
                fontFamily: { sans:['Inter','Noto Sans TC','PingFang TC','Microsoft JhengHei','system-ui','sans-serif'] }
            }}
        };
    </script>

    <style>
        /* ══════════════════════════════════════════════════════════
           CATCH JIU-JITSU  ·  JULY 2026  ·  DIGITAL SIGNAGE
        ══════════════════════════════════════════════════════════ */
        :root {
            --gold:      #d4af37;
            --gold-soft: #e8c97e;
            --crimson:   #e11d48;
            --line:      rgba(255,255,255,0.07);
            --line-gold: rgba(212,175,55,0.20);
            --ease-lux:  cubic-bezier(0.22, 1, 0.36, 1);
            --card-bg:   linear-gradient(165deg, rgba(22,22,40,0.68) 0%, rgba(8,8,17,0.94) 65%);
            --ticker-h:  46px;
        }
        *, *::before, *::after { box-sizing:border-box; -webkit-font-smoothing:antialiased; text-rendering:optimizeLegibility; }
        html, body {
            height:100%; width:100%; margin:0; padding:0; overflow:hidden;
            background:#04040a; color:#e8e8f4;
            font-family:'Inter','Noto Sans TC','PingFang TC','Microsoft JhengHei',sans-serif;
            user-select:none; cursor:none;
        }

        /* ── Ambient backdrop ──────────────────────────────────── */
        #ambient {
            position:fixed; inset:0; z-index:0; pointer-events:none;
            background:
                radial-gradient(1100px 760px at 80% -10%, rgba(225,29,72,0.09), transparent 60%),
                radial-gradient(950px 680px at -5% 30%,  rgba(212,175,55,0.06), transparent 55%),
                radial-gradient(900px 900px at 50% 115%, rgba(76,29,149,0.08),  transparent 62%),
                #04040a;
        }
        #ambient::after {
            content:''; position:absolute; inset:0; opacity:0.4; mix-blend-mode:overlay;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.18'/%3E%3C/svg%3E");
        }

        /* ── Top ticker bar ───────────────────────────────────── */
        #ticker-bar {
            height: var(--ticker-h);
            flex-shrink: 0;
            background: linear-gradient(90deg, rgba(212,175,55,0.12) 0%, rgba(8,8,17,0.85) 20%, rgba(8,8,17,0.85) 80%, rgba(212,175,55,0.12) 100%);
            border-bottom: 1px solid rgba(212,175,55,0.18);
            display: flex;
            align-items: center;
            overflow: hidden;
            position: relative;
        }
        #ticker-bar::before {
            content: var(--ticker-label, 'CATCH JJ');
            position: absolute; left:0; top:0; bottom:0;
            width: 110px;
            background: linear-gradient(90deg, #04040a 70%, transparent);
            z-index: 2;
            display: flex; align-items: center; padding-left: 1rem;
            font-size: 0.6rem; font-weight: 900; letter-spacing: 0.22em;
            color: var(--gold); text-transform: uppercase;
        }
        #ticker-bar::after {
            content: '';
            position: absolute; right:0; top:0; bottom:0; width:60px;
            background: linear-gradient(270deg, #04040a 60%, transparent);
            z-index: 2;
        }
        #ticker-track-wrap { overflow:hidden; flex:1; margin-left:110px; }
        #ticker-track {
            display: flex;
            white-space: nowrap;
            animation: ticker-scroll 40s linear infinite;
        }
        #ticker-track.fast { animation-duration: 25s; }
        .ticker-item {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0 2rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: rgba(232,232,244,0.82);
        }
        .ticker-item .ti-icon { font-size: 1rem; flex-shrink:0; }
        .ticker-sep {
            display: inline-block;
            width: 4px; height: 4px; border-radius: 50%;
            background: rgba(212,175,55,0.4);
            margin: 0 0.5rem;
            vertical-align: middle;
        }
        @keyframes ticker-scroll {
            0%   { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        /* ── Glass card ───────────────────────────────────────── */
        .lux-card {
            position:relative; overflow:hidden; border-radius:1.25rem;
            border:1px solid var(--line); background:var(--card-bg);
            backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
            box-shadow: 0 1px 0 rgba(255,255,255,0.05) inset, 0 32px 72px -32px rgba(0,0,0,0.88);
        }
        .lux-card::before {
            content:''; position:absolute; top:0; left:1.5rem; right:1.5rem; height:1px;
            background:linear-gradient(90deg, transparent, rgba(212,175,55,0.28), transparent);
            pointer-events:none;
        }

        /* ── Gold divider ─────────────────────────────────────── */
        .gold-line { height:1px; background:linear-gradient(90deg, transparent, var(--line-gold), transparent); flex-shrink:0; }

        /* ── Section label ────────────────────────────────────── */
        .section-label { font-size:0.6rem; font-weight:700; text-transform:uppercase; letter-spacing:0.18em; color:var(--gold); }

        /* ── Class pill (left column) ─────────────────────────── */
        .class-pill { border-left:3px solid var(--gold); padding:0.45rem 0.65rem; border-radius:0 0.5rem 0.5rem 0; }
        .class-pill.is-now  { border-left-color:var(--crimson); background:rgba(225,29,72,0.10); }
        .class-pill.is-next { border-left-color:var(--crimson); background:rgba(225,29,72,0.06); }
        .class-pill.is-past { opacity:0.38; }

        /* ── Slide system ─────────────────────────────────────── */
        #slide-viewport { position:relative; height:100%; }
        .slide {
            position:absolute; inset:0; opacity:0; pointer-events:none;
            transition:opacity 0.9s var(--ease-lux); border-radius:1.25rem; overflow:hidden;
        }
        .slide.active { opacity:1; pointer-events:auto; }

        /* ── Progress bar ─────────────────────────────────────── */
        #progress-bar {
            position:absolute; bottom:0; left:0; height:3px;
            background:linear-gradient(90deg, var(--crimson), var(--gold));
            z-index:20;
        }

        /* ── Slide dots ───────────────────────────────────────── */
        .slide-dot { width:6px; height:6px; border-radius:50%; background:rgba(212,175,55,0.25); transition:background 0.4s, transform 0.4s; }
        .slide-dot.active { background:var(--gold); transform:scale(1.4); }

        /* ── Clock ────────────────────────────────────────────── */
        #clock { font-variant-numeric:tabular-nums; font-feature-settings:"tnum"; letter-spacing:0.03em; font-weight:800; }

        /* ── Schedule scroll ──────────────────────────────────── */
        .no-scroll { overflow-y:auto; scrollbar-width:none; }
        .no-scroll::-webkit-scrollbar { display:none; }

        /* ── Weather temp gradient ────────────────────────────── */
        .weather-temp {
            font-size:5.5rem; font-weight:900; line-height:1;
            background:linear-gradient(135deg, var(--gold-soft) 0%, var(--gold) 100%);
            -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;
        }

        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.3} }
    </style>
</head>
<body>
<div id="ambient"></div>

<!-- ══════════════════════════════════════════════════════════
     PAGE WRAPPER: ticker on top, main content below
══════════════════════════════════════════════════════════════ -->
<div style="position:relative;z-index:1;display:flex;flex-direction:column;height:100vh;">

    <!-- ════════════ TOP TICKER BAR ════════════ -->
    <div id="ticker-bar">
        <div id="ticker-track-wrap">
            <div id="ticker-track">
                <!-- JS fills this with two copies for seamless loop -->
                <span class="ticker-item"><span class="ti-icon">⭐</span> Loading announcements...</span>
            </div>
        </div>
    </div>

    <!-- ════════════ MAIN CONTENT ════════════ -->
    <div style="flex:1;min-height:0;display:flex;gap:0.875rem;padding:0.75rem 0.875rem 0.875rem;">

        <!-- ════════════ LEFT COLUMN — PERSISTENT ════════════ -->
        <div style="width:38%;display:flex;flex-direction:column;gap:0.75rem;min-height:0;flex-shrink:0;">

            <!-- Logo + Clock -->
            <div class="lux-card" style="padding:1.1rem 1.5rem;text-align:center;flex-shrink:0;">
                <div style="margin-bottom:0.6rem;">
                    <img id="logo-img" src="/logo.png" alt="Catch Jiu-Jitsu"
                         style="height:48px;width:auto;margin:0 auto;display:block;object-fit:contain;"
                         onerror="this.replaceWith(document.getElementById('logo-fallback').content.cloneNode(true))">
                    <template id="logo-fallback">
                        <div style="font-size:1.4rem;font-weight:900;letter-spacing:0.15em;text-transform:uppercase;background:linear-gradient(135deg,#e8c97e,#d4af37);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">CATCH JJ</div>
                    </template>
                </div>
                <div id="clock" style="font-size:3.4rem;color:var(--gold);line-height:1;">00:00:00</div>
                <div id="date-en" style="font-size:0.95rem;font-weight:500;color:#e8e8f4;margin-top:0.25rem;"></div>
                <div id="date-zh" style="font-size:0.78rem;color:rgba(232,200,126,0.65);margin-top:0.1rem;"></div>
            </div>

            <!-- Today's Classes -->
            <div class="lux-card" style="flex:1;min-height:0;padding:1rem 1.25rem;display:flex;flex-direction:column;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.5rem;flex-shrink:0;">
                    <div>
                        <div class="section-label" style="margin-bottom:0.12rem;">今日課表</div>
                        <div style="font-size:1rem;font-weight:700;color:#fff;line-height:1.2;">Today's Classes</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:0.3rem;margin-top:0.2rem;">
                        <span style="width:6px;height:6px;border-radius:50%;background:var(--crimson);display:inline-block;animation:pulse 2s ease-in-out infinite;"></span>
                        <span style="font-size:0.55rem;color:rgba(255,255,255,0.35);font-weight:600;text-transform:uppercase;letter-spacing:0.1em;">Live</span>
                    </div>
                </div>
                <div class="gold-line" style="margin-bottom:0.55rem;"></div>
                <div id="today-schedule" class="no-scroll" style="flex:1;min-height:0;display:flex;flex-direction:column;gap:0.4rem;">
                    <div style="color:rgba(255,255,255,0.3);font-size:0.85rem;">Loading...</div>
                </div>
            </div>

        </div>

        <!-- ════════════ RIGHT COLUMN — ROTATING SLIDES ════════════ -->
        <div style="flex:1;min-height:0;position:relative;">
            <div id="slide-viewport" class="lux-card">

                <div id="progress-bar" style="width:0%;"></div>

                <!-- ── Slide 0: This Week's Schedule ── -->
                <div class="slide active" id="slide-0" data-slide-key="schedule" style="padding:1.3rem 1.5rem;display:flex;flex-direction:column;">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div class="section-label" style="margin-bottom:0.18rem;">本週課表 · Weekly Schedule</div>
                        <div style="font-size:1.5rem;font-weight:800;color:#fff;line-height:1.1;" id="week-heading">This Week</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.75rem;"></div>
                    <div id="week-grid" style="flex:1;min-height:0;display:grid;grid-template-columns:repeat(7,1fr);gap:0.45rem;overflow:hidden;">
                        <!-- JS fills -->
                    </div>
                </div>

                <!-- ── Slide 1: Competition Spotlight ── -->
                <div class="slide" id="slide-1" data-slide-key="competitions"
                     style="padding:1.3rem 1.5rem;display:flex;flex-direction:column;background:linear-gradient(155deg,rgba(225,29,72,0.12) 0%,rgba(8,8,17,0.0) 55%);">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div class="section-label" style="margin-bottom:0.18rem;color:var(--crimson);">🏆 Competition Spotlight · 競技賽事</div>
                        <div style="font-size:1.5rem;font-weight:900;color:#fff;line-height:1.1;">Upcoming <span style="color:var(--crimson);">Competitions</span></div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.7rem;"></div>
                    <div id="comp-list" style="flex:1;min-height:0;display:flex;flex-direction:column;gap:0.55rem;overflow:hidden;">
                        <div style="color:rgba(255,255,255,0.3);font-size:0.9rem;">Loading...</div>
                    </div>
                    <div style="flex-shrink:0;margin-top:0.7rem;padding:0.7rem 1rem;border-radius:0.75rem;background:rgba(212,175,55,0.07);border:1px solid rgba(212,175,55,0.15);display:flex;align-items:center;gap:0.75rem;">
                        <span id="comp-cta-icon" style="font-size:1.2rem;">🥋</span>
                        <div>
                            <div id="comp-cta-title" style="font-size:0.88rem;font-weight:700;color:var(--gold-soft);">Ready to compete? 準備好比賽了嗎？</div>
                            <div id="comp-cta-sub" style="font-size:0.76rem;color:rgba(255,255,255,0.45);">Speak to your coach or visit the front desk · 向教練或前台詢問</div>
                        </div>
                    </div>
                </div>

                <!-- ── Slide 2: Social Media + QR Codes ── -->
                <div class="slide" id="slide-2" data-slide-key="social"
                     style="padding:1.3rem 1.5rem;display:flex;flex-direction:column;background:linear-gradient(155deg,rgba(212,175,55,0.07) 0%,transparent 55%);">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div id="social-label" class="section-label" style="margin-bottom:0.18rem;">Follow Us · 追蹤我們</div>
                        <div id="social-title" style="font-size:1.5rem;font-weight:900;color:#fff;">Scan &amp; Connect</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.85rem;"></div>

                    <!-- Two QR codes: Instagram + Facebook -->
                    <div style="flex:1;display:flex;gap:1.25rem;align-items:center;min-height:0;">

                        <!-- Instagram -->
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.6rem;padding:1rem;border-radius:1rem;background:rgba(225,48,108,0.06);border:1px solid rgba(225,48,108,0.18);">
                            <div style="font-size:1.7rem;line-height:1;">📸</div>
                            <div style="font-size:0.72rem;font-weight:800;text-transform:uppercase;letter-spacing:0.12em;background:linear-gradient(90deg,#f58529,#dd2a7b,#8134af);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">Instagram</div>
                            <div id="qr-instagram" style="background:#fff;border-radius:0.5rem;padding:6px;display:inline-flex;"></div>
                            <div id="ig-handle" style="font-size:0.92rem;font-weight:700;color:#fff;">@catchjiujitsu</div>
                            <div id="ig-url-text" style="font-size:0.68rem;color:rgba(255,255,255,0.38);text-align:center;">instagram.com/catchjiujitsu</div>
                        </div>

                        <!-- Facebook -->
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.6rem;padding:1rem;border-radius:1rem;background:rgba(24,119,242,0.06);border:1px solid rgba(24,119,242,0.22);">
                            <div style="font-size:1.7rem;line-height:1;">👍</div>
                            <div style="font-size:0.72rem;font-weight:800;text-transform:uppercase;letter-spacing:0.12em;color:#1877F2;">Facebook</div>
                            <div id="qr-facebook" style="background:#fff;border-radius:0.5rem;padding:6px;display:inline-flex;"></div>
                            <div id="fb-handle" style="font-size:0.92rem;font-weight:700;color:#fff;">@catchjiujitsu</div>
                            <div id="fb-url-text" style="font-size:0.68rem;color:rgba(255,255,255,0.38);text-align:center;">facebook.com/catchjiujitsu</div>
                        </div>

                    </div>
                    <div style="flex-shrink:0;margin-top:0.7rem;text-align:center;">
                        <div id="social-footer" style="font-size:0.82rem;color:rgba(255,255,255,0.38);">
                            Scan to follow · tag your training photos &amp; videos<br>
                            <span style="font-size:0.75rem;">掃描追蹤 · 分享你的訓練照片與影片</span>
                        </div>
                    </div>
                </div>

                <!-- ── Slide 3: Kaohsiung Weather ── -->
                <div class="slide" id="slide-3" data-slide-key="weather" style="padding:1.3rem 1.5rem;display:flex;flex-direction:column;justify-content:center;">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div class="section-label" style="margin-bottom:0.18rem;">高雄天氣 · Kaohsiung Weather</div>
                        <div style="font-size:1.1rem;font-weight:600;color:rgba(255,255,255,0.55);" id="weather-updated">Fetching...</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:1.1rem;"></div>
                    <div style="display:flex;align-items:center;gap:2rem;margin-bottom:1.25rem;">
                        <div style="text-align:center;">
                            <div id="weather-icon" style="font-size:4.5rem;line-height:1;">⛅</div>
                            <div id="weather-desc" style="font-size:0.85rem;color:rgba(255,255,255,0.55);margin-top:0.4rem;max-width:120px;line-height:1.4;">—</div>
                        </div>
                        <div>
                            <div class="weather-temp" id="weather-temp">--°C</div>
                            <div style="display:flex;flex-direction:column;gap:0.3rem;margin-top:0.7rem;">
                                <div style="font-size:0.9rem;color:rgba(255,255,255,0.45);">💧 Humidity <span id="weather-humidity" style="color:#e8e8f4;font-weight:600;">--%</span></div>
                                <div style="font-size:0.9rem;color:rgba(255,255,255,0.45);">💨 Wind <span id="weather-wind" style="color:#e8e8f4;font-weight:600;">-- km/h</span></div>
                            </div>
                        </div>
                    </div>
                    <!-- Summer Training Tip — content from signage_data.php -->
                    <div style="padding:0.85rem 1.1rem;border-radius:0.75rem;background:rgba(212,175,55,0.07);border:1px solid rgba(212,175,55,0.18);display:flex;align-items:flex-start;gap:0.75rem;">
                        <span id="tip-icon" style="font-size:1.35rem;flex-shrink:0;">🥤</span>
                        <div>
                            <div id="tip-title" style="font-size:0.88rem;font-weight:700;color:var(--gold-soft);">Summer Training Tip · 夏日訓練提醒</div>
                            <div id="tip-text" style="font-size:0.78rem;color:rgba(255,255,255,0.5);margin-top:0.2rem;line-height:1.5;">Stay hydrated! Drink water before, during &amp; after class.<br>記得補充水分！課前、中、後都要喝水。</div>
                        </div>
                    </div>
                </div>

            </div><!-- end slide-viewport -->

            <!-- Slide dots (built dynamically) -->
            <div id="slide-dots" style="position:absolute;bottom:-0.1rem;left:0;right:0;display:flex;justify-content:center;gap:0.5rem;padding:0.5rem;z-index:30;"></div>
        </div>

    </div><!-- end main content -->
</div><!-- end page wrapper -->

<script>
'use strict';

// ════════════════════════════════════════════════
//  CONSTANTS
// ════════════════════════════════════════════════
const DAYS_EN   = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
const DAYS_ZH   = ['週日','週一','週二','週三','週四','週五','週六'];
const MONTHS_EN = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const MONTHS_ZH = ['1月','2月','3月','4月','5月','6月','7月','8月','9月','10月','11月','12月'];
const MONTHS_S  = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const SLIDE_KEYS = ['schedule', 'competitions', 'social', 'weather'];
const SLIDE_SETTING = {
    schedule:     'show_slide_schedule',
    competitions: 'show_slide_competitions',
    social:       'show_slide_social',
    weather:      'show_slide_weather',
};
let SLIDE_MS = 12000;
let visibleSlideIds = [0, 1, 2, 3];
let currentSlideIdx = 0;
let signageSettings = {};
let weatherCoords = { lat: 22.6273, lon: 120.3014 };

const WMO = {
    0:['Clear Sky','晴天','☀️'], 1:['Mainly Clear','多雲偶晴','🌤️'], 2:['Partly Cloudy','局部多雲','⛅'], 3:['Overcast','陰天','☁️'],
    45:['Foggy','有霧','🌫️'], 48:['Rime Fog','霧淞','🌫️'],
    51:['Light Drizzle','輕毛雨','🌦️'], 53:['Drizzle','毛毛雨','🌦️'], 55:['Heavy Drizzle','大毛雨','🌧️'],
    61:['Light Rain','小雨','🌧️'], 63:['Rain','雨','🌧️'], 65:['Heavy Rain','大雨','🌧️'],
    71:['Light Snow','小雪','🌨️'], 73:['Snow','雪','❄️'], 75:['Heavy Snow','大雪','❄️'],
    80:['Showers','陣雨','🌦️'], 81:['Rain Showers','陣雨','🌦️'], 82:['Heavy Showers','強陣雨','⛈️'],
    95:['Thunderstorm','雷雨','⛈️'], 96:['Thunderstorm+Hail','雷雨夾雹','⛈️'], 99:['Thunderstorm+Hail','強雷雨夾雹','⛈️'],
};

// ════════════════════════════════════════════════
//  CLOCK & DATE
// ════════════════════════════════════════════════
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    document.getElementById('clock').textContent = `${h}:${m}:${s}`;
    document.getElementById('date-en').textContent = `${DAYS_EN[now.getDay()]}, ${MONTHS_EN[now.getMonth()]} ${now.getDate()}`;
    document.getElementById('date-zh').textContent = `${now.getFullYear()}年 ${MONTHS_ZH[now.getMonth()]} ${now.getDate()}日 ${DAYS_ZH[now.getDay()]}`;
}
setInterval(updateClock, 1000);
updateClock();

// ════════════════════════════════════════════════
//  HELPERS
// ════════════════════════════════════════════════
function fmt12(t) {
    if (!t) return '';
    const [h, m] = t.split(':').map(Number);
    return `${h % 12 || 12}:${String(m).padStart(2,'0')} ${h >= 12 ? 'PM' : 'AM'}`;
}
function timeToMin(t) { if (!t) return 0; const [h,m] = t.split(':').map(Number); return h*60+m; }
function nowMin() { const n = new Date(); return n.getHours()*60+n.getMinutes(); }
function escH(s) { return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function classTitleHTML(c, enStyle, zhStyle) {
    const en = String(c.name ?? '').trim();
    const zh = String(c.name_zh ?? '').trim();
    let html = '';
    if (en) html += `<div style="${enStyle}">${escH(en)}</div>`;
    if (zh && zh !== en) html += `<div style="${zhStyle}">${escH(zh)}</div>`;
    else if (!en && zh) html += `<div style="${enStyle}">${escH(zh)}</div>`;
    return html || `<div style="${enStyle}">Class · 課程</div>`;
}

function signupCountHTML(c) {
    const count = Number(c.booking_count ?? 0);
    const cap = Number(c.capacity ?? 0);
    if (cap > 0) {
        return `<div style="font-size:0.72rem;font-weight:700;color:var(--gold-soft);white-space:nowrap;flex-shrink:0;letter-spacing:0.02em;">${count}/${cap}</div>`;
    }
    return `<div style="font-size:0.72rem;font-weight:700;color:var(--gold-soft);white-space:nowrap;flex-shrink:0;">${count}</div>`;
}

// ════════════════════════════════════════════════
//  SIGNAGE DATA (announcements + settings)
// ════════════════════════════════════════════════
async function fetchSignageData() {
    try {
        const res  = await fetch('/admin/signage_data.php');
        const data = await res.json();
        if (!data.success) {
            if (data.enabled === false) showSignageDisabled();
            else renderTickerFallback();
            return;
        }
        signageSettings = data.settings || {};
        renderTicker(data.announcements);
        applySettings(signageSettings);
    } catch (_) {
        renderTickerFallback();
    }
}

function showSignageDisabled() {
    document.body.innerHTML = '<div style="height:100vh;display:flex;align-items:center;justify-content:center;background:#04040a;color:rgba(255,255,255,0.5);font-family:Inter,sans-serif;text-align:center;padding:2rem;"><div><div style="font-size:3rem;margin-bottom:1rem;">📺</div><div style="font-size:1.5rem;font-weight:700;color:#fff;margin-bottom:0.5rem;">Signage Temporarily Unavailable</div><div style="font-size:0.95rem;">顯示器暫時關閉 · Please contact staff</div></div></div>';
}

function applySettings(s) {
    if (!s) return;

    if (s.page_title) document.title = s.page_title;

    const root = document.documentElement;
    if (s.color_gold)       root.style.setProperty('--gold', s.color_gold);
    if (s.color_gold_soft)  root.style.setProperty('--gold-soft', s.color_gold_soft);
    if (s.color_crimson)    root.style.setProperty('--crimson', s.color_crimson);
    if (s.color_background) {
        root.style.setProperty('--bg', s.color_background);
        document.body.style.background = s.color_background;
        const amb = document.getElementById('ambient');
        if (amb) amb.style.backgroundColor = s.color_background;
    }
    if (s.ticker_label) root.style.setProperty('--ticker-label', `'${String(s.ticker_label).replace(/'/g, "\\'")}'`);

    const logo = document.getElementById('logo-img');
    if (logo && s.logo_url) logo.src = s.logo_url;

    const tipEl   = document.getElementById('tip-text');
    const iconEl  = document.getElementById('tip-icon');
    const tipTitle = document.getElementById('tip-title');
    const tipEn   = s.summer_tip_en ?? '';
    const tipZh   = s.summer_tip_zh ?? '';
    const tipIcon = s.tip_icon ?? '🥤';
    const tipTitleEn = s.tip_title_en ?? 'Summer Training Tip';
    const tipTitleZh = s.tip_title_zh ?? '夏日訓練提醒';
    if (tipTitle) tipTitle.textContent = tipTitleEn + (tipTitleZh ? ' · ' + tipTitleZh : '');
    if (tipEl && (tipEn || tipZh)) {
        tipEl.innerHTML = escH(tipEn) + (tipZh ? `<br>${escH(tipZh)}` : '');
    }
    if (iconEl && tipIcon) iconEl.textContent = tipIcon;

    const compIcon = document.getElementById('comp-cta-icon');
    const compTitle = document.getElementById('comp-cta-title');
    const compSub = document.getElementById('comp-cta-sub');
    if (compIcon && s.comp_cta_icon) compIcon.textContent = s.comp_cta_icon;
    if (compTitle) {
        const tEn = s.comp_cta_title_en ?? '';
        const tZh = s.comp_cta_title_zh ?? '';
        compTitle.textContent = tEn + (tZh ? ' ' + tZh : '');
    }
    if (compSub) {
        const sEn = s.comp_cta_sub_en ?? '';
        const sZh = s.comp_cta_sub_zh ?? '';
        compSub.textContent = sEn + (sZh ? ' · ' + sZh : '');
    }

    const socialLabel = document.getElementById('social-label');
    const socialTitle = document.getElementById('social-title');
    const socialFooter = document.getElementById('social-footer');
    if (socialLabel) socialLabel.textContent = (s.social_label_en ?? 'Follow Us') + (s.social_label_zh ? ' · ' + s.social_label_zh : '');
    if (socialTitle && s.social_title_en) socialTitle.textContent = s.social_title_en;
    if (socialFooter) {
        const fEn = s.social_footer_en ?? '';
        const fZh = s.social_footer_zh ?? '';
        socialFooter.innerHTML = escH(fEn) + (fZh ? `<br><span style="font-size:0.75rem;">${escH(fZh)}</span>` : '');
    }

    const igHandle = document.getElementById('ig-handle');
    const igUrlText = document.getElementById('ig-url-text');
    const fbHandle = document.getElementById('fb-handle');
    const fbUrlText = document.getElementById('fb-url-text');
    const igUrl = s.instagram_url || 'https://www.instagram.com/catchjiujitsu';
    const fbUrl = s.facebook_url || 'https://www.facebook.com/catchjiujitsu';
    if (igHandle && s.instagram_handle) igHandle.textContent = s.instagram_handle;
    if (fbHandle && s.facebook_handle) fbHandle.textContent = s.facebook_handle;
    if (igUrlText) igUrlText.textContent = igUrl.replace(/^https?:\/\/(www\.)?/, '');
    if (fbUrlText) fbUrlText.textContent = fbUrl.replace(/^https?:\/\/(www\.)?/, '');
    rebuildQRCodes(igUrl, fbUrl);

    if (s.weather_lat && s.weather_lon) {
        weatherCoords = { lat: parseFloat(s.weather_lat), lon: parseFloat(s.weather_lon) };
        fetchWeather();
    }

    const speed = parseInt(s.ticker_speed_sec, 10);
    const track = document.getElementById('ticker-track');
    if (track && speed >= 5) {
        track.style.animationDuration = speed + 's';
        track.classList.toggle('fast', speed <= 25);
    }

    const slideSec = parseInt(s.slide_duration_sec, 10);
    if (slideSec >= 5) SLIDE_MS = slideSec * 1000;

    applySlideVisibility(s);
}

// ════════════════════════════════════════════════
//  TICKER (top bar)
// ════════════════════════════════════════════════
function buildTickerHTML(items) {
    return items.map(item =>
        `<span class="ticker-item"><span class="ti-icon">${escH(item.icon||'⭐')}</span>${escH(item.message)}${item.message_zh ? ' · ' + escH(item.message_zh) : ''}</span><span class="ticker-sep"></span>`
    ).join('');
}

function renderTicker(items) {
    if (!items || !items.length) { renderTickerFallback(); return; }
    const html = buildTickerHTML(items);
    // Duplicate for seamless loop
    document.getElementById('ticker-track').innerHTML = html + html;
    // Adjust speed based on item count
    if (items.length >= 5) document.getElementById('ticker-track').classList.add('fast');
}

function applySlideVisibility(s) {
    const slideMap = { schedule: 0, competitions: 1, social: 2, weather: 3 };
    visibleSlideIds = SLIDE_KEYS
        .filter(key => (s[SLIDE_SETTING[key]] ?? '1') === '1')
        .map(key => slideMap[key]);

    for (let i = 0; i < 4; i++) {
        const el = document.getElementById('slide-' + i);
        if (el) el.style.display = visibleSlideIds.includes(i) ? '' : 'none';
    }

    const dotsEl = document.getElementById('slide-dots');
    if (dotsEl) {
        dotsEl.innerHTML = visibleSlideIds.map((_, idx) =>
            `<div class="slide-dot${idx === 0 ? ' active' : ''}" id="dot-${idx}"></div>`
        ).join('');
    }

    currentSlideIdx = 0;
    for (let i = 0; i < 4; i++) {
        const el = document.getElementById('slide-' + i);
        if (el) el.classList.remove('active');
    }
    if (visibleSlideIds.length) {
        document.getElementById('slide-' + visibleSlideIds[0]).classList.add('active');
        restartSlideshow();
    }
}

function rebuildQRCodes(igUrl, fbUrl) {
    ['qr-instagram', 'qr-facebook'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = '';
    });
    makeQR('qr-instagram', igUrl);
    makeQR('qr-facebook', fbUrl);
}
function renderTickerFallback() {
    const fallback = [
        {icon:'🎯', message:'Free trial class available — book today', message_zh:'免費試聽課開放預約'},
        {icon:'🥋', message:"Kaohsiung's premier Jiu-Jitsu academy", message_zh:'高雄頂級巴西柔術學院'},
        {icon:'⭐', message:'5-star reviewed on Google', message_zh:'Google 五星好評'},
    ];
    renderTicker(fallback);
}

fetchSignageData();
setInterval(fetchSignageData, 10 * 60 * 1000);
fetchWeather();
setInterval(fetchWeather, 10 * 60 * 1000);

// ════════════════════════════════════════════════
//  CLASS SCHEDULE — left column + week grid
// ════════════════════════════════════════════════
let cachedSchedule = null;

async function fetchSchedule() {
    try {
        const res  = await fetch('/api/weekly-schedule.php');
        const data = await res.json();
        if (data.success) {
            cachedSchedule = data;
            renderTodaySchedule(data);
            renderWeekGrid(data);
        }
    } catch (_) {
        document.getElementById('today-schedule').innerHTML =
            '<div style="color:rgba(255,255,255,0.3);font-size:0.85rem;">Schedule unavailable · 課表暫時無法載入</div>';
    }
}

function renderTodaySchedule(data) {
    const todayName = DAYS_EN[new Date().getDay()];
    const classes   = (data.schedule[todayName] || []).slice().sort((a,b) => a.start_time.localeCompare(b.start_time));
    const nm = nowMin();
    const el = document.getElementById('today-schedule');

    if (!classes.length) {
        el.innerHTML = '<div style="color:rgba(255,255,255,0.35);font-size:0.9rem;padding:0.5rem 0;">No classes scheduled today<br><span style="font-size:0.8rem;color:rgba(255,255,255,0.22);">今日無課</span></div>';
        return;
    }

    let nextIdx = -1;
    for (let i = 0; i < classes.length; i++) {
        if (timeToMin(classes[i].start_time) > nm) { nextIdx = i; break; }
    }

    el.innerHTML = classes.map((c, i) => {
        const start = timeToMin(c.start_time);
        const end   = c.end_time ? timeToMin(c.end_time) : start + 60;
        const isNow  = nm >= start && nm < end;
        const isNext = !isNow && i === nextIdx;
        const isPast = end <= nm;
        let badge = '';
        if (isNow)  badge = `<div style="font-size:0.5rem;font-weight:800;text-transform:uppercase;letter-spacing:0.14em;color:var(--crimson);margin-bottom:0.15rem;">▶ NOW ON</div>`;
        if (isNext) badge = `<div style="font-size:0.5rem;font-weight:800;text-transform:uppercase;letter-spacing:0.14em;color:var(--crimson);margin-bottom:0.15rem;">NEXT UP</div>`;
        return `<div class="class-pill${isNow?' is-now':isNext?' is-next':isPast?' is-past':''}">
            ${badge}
            ${classTitleHTML(c,
                'font-size:0.95rem;font-weight:700;color:#fff;line-height:1.25;',
                'font-size:0.75rem;color:rgba(232,200,126,0.75);margin-top:0.06rem;line-height:1.25;')}
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-top:0.1rem;">
                <div style="font-size:0.75rem;color:rgba(255,255,255,0.42);">${fmt12(c.start_time)}${c.end_time?' – '+fmt12(c.end_time):''}</div>
                ${signupCountHTML(c)}
            </div>
        </div>`;
    }).join('');
}

function renderWeekGrid(data) {
    const todayName = DAYS_EN[new Date().getDay()];
    const dayOrder  = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    const dayZh     = {Monday:'週一',Tuesday:'週二',Wednesday:'週三',Thursday:'週四',Friday:'週五',Saturday:'週六',Sunday:'週日'};

    if (data.week_start && data.week_end) {
        const ws = new Date(data.week_start + 'T12:00:00');
        const we = new Date(data.week_end   + 'T12:00:00');
        document.getElementById('week-heading').textContent =
            `${MONTHS_EN[ws.getMonth()]} ${ws.getDate()} – ${MONTHS_EN[we.getMonth()]} ${we.getDate()}`;
    }

    const grid = document.getElementById('week-grid');
    grid.innerHTML = dayOrder.map(day => {
        const classes = (data.schedule[day] || []).sort((a,b) => a.start_time.localeCompare(b.start_time));
        const isToday = day === todayName;
        const dayShort = day.slice(0,3).toUpperCase();
        return `<div style="display:flex;flex-direction:column;gap:0.28rem;${isToday?'background:rgba(212,175,55,0.07);border-radius:0.6rem;padding:0.35rem;border:1px solid rgba(212,175,55,0.14);':'padding:0.35rem 0;'}">
            <div style="text-align:center;margin-bottom:0.15rem;">
                <div style="font-size:0.57rem;font-weight:800;text-transform:uppercase;letter-spacing:0.09em;color:${isToday?'var(--gold)':'rgba(255,255,255,0.35)'};">${dayShort}</div>
                <div style="font-size:0.5rem;color:${isToday?'rgba(212,175,55,0.6)':'rgba(255,255,255,0.2)'};">${dayZh[day]}</div>
            </div>
            ${classes.length===0
                ? `<div style="font-size:0.52rem;color:rgba(255,255,255,0.18);text-align:center;padding:0.25rem 0;">休</div>`
                : classes.map(c=>`<div style="background:rgba(212,175,55,0.08);border:1px solid rgba(212,175,55,0.12);border-radius:0.3rem;padding:0.22rem 0.28rem;">
                    <div style="font-size:0.58rem;font-weight:700;color:rgba(255,255,255,0.85);">${fmt12(c.start_time)}</div>
                    ${classTitleHTML(c,
                        'font-size:0.62rem;font-weight:700;color:#fff;line-height:1.2;margin-top:0.1rem;',
                        'font-size:0.58rem;font-weight:600;color:rgba(232,200,126,0.78);line-height:1.15;margin-top:0.06rem;')}
                </div>`).join('')
            }
        </div>`;
    }).join('');
}

fetchSchedule();
setInterval(fetchSchedule, 5 * 60 * 1000);
setInterval(() => { if (cachedSchedule) renderTodaySchedule(cachedSchedule); }, 60 * 1000);

// ════════════════════════════════════════════════
//  COMPETITIONS — slide 1
// ════════════════════════════════════════════════
function fmtDateRange(start, end) {
    if (!start) return '';
    const s = new Date(start+'T12:00:00'), e = new Date(end+'T12:00:00');
    if (start===end) return `${MONTHS_S[s.getMonth()]} ${s.getDate()}, ${s.getFullYear()}`;
    if (s.getMonth()===e.getMonth()&&s.getFullYear()===e.getFullYear())
        return `${MONTHS_S[s.getMonth()]} ${s.getDate()}–${e.getDate()}, ${e.getFullYear()}`;
    return `${MONTHS_S[s.getMonth()]} ${s.getDate()} – ${MONTHS_S[e.getMonth()]} ${e.getDate()}, ${e.getFullYear()}`;
}

async function fetchCompetitions() {
    try {
        const res  = await fetch('/admin/signage_competitions.php');
        const data = await res.json();
        if (data.success) renderCompetitions(data.competitions);
    } catch (_) {
        document.getElementById('comp-list').innerHTML =
            '<div style="color:rgba(255,255,255,0.3);font-size:0.85rem;">Competition data unavailable</div>';
    }
}

function renderCompetitions(comps) {
    const el = document.getElementById('comp-list');
    const now = new Date();
    const upcoming = comps.filter(c => new Date(c.end_date+'T23:59:59') >= now).slice(0,3);
    if (!upcoming.length) {
        el.innerHTML = `<div style="padding:1rem;border-radius:0.75rem;background:rgba(225,29,72,0.07);border:1px solid rgba(225,29,72,0.15);text-align:center;">
            <div style="font-size:1rem;font-weight:600;color:rgba(255,255,255,0.6);">No upcoming competitions at this time</div>
            <div style="font-size:0.8rem;color:rgba(255,255,255,0.3);margin-top:0.25rem;">Check with your coach for future events · 向教練詢問未來賽事</div>
        </div>`;
        return;
    }
    el.innerHTML = upcoming.map((c,i) => `
        <div style="padding:0.7rem 0.9rem;border-radius:0.75rem;background:${i===0?'rgba(225,29,72,0.09)':'rgba(255,255,255,0.03)'};border:1px solid ${i===0?'rgba(225,29,72,0.22)':'rgba(255,255,255,0.07)'};display:flex;flex-direction:column;gap:0.18rem;">
            <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
                ${i===0?'<span style="font-size:0.58rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;background:var(--crimson);color:#fff;padding:0.12rem 0.45rem;border-radius:2rem;">NEXT UP</span>':''}
                <div style="font-size:${i===0?'1.02':'0.92'}rem;font-weight:700;color:#fff;line-height:1.3;">${escH(c.name)}</div>
            </div>
            <div style="font-size:0.78rem;color:var(--gold-soft);">📅 ${fmtDateRange(c.start_date,c.end_date)}</div>
            ${c.description?`<div style="font-size:0.73rem;color:rgba(255,255,255,0.4);line-height:1.4;">${escH(c.description.slice(0,90))}${c.description.length>90?'…':''}</div>`:''}
            ${c.signup_url?`<div style="font-size:0.7rem;color:rgba(212,175,55,0.5);">🔗 Registration open · 報名已開放</div>`:''}
        </div>`).join('');
}

fetchCompetitions();
setInterval(fetchCompetitions, 15 * 60 * 1000);

// ════════════════════════════════════════════════
//  QR CODES — slide 2
// ════════════════════════════════════════════════
function makeQR(id, url) {
    const el = document.getElementById(id);
    if (!el || typeof QRCode === 'undefined') return;
    new QRCode(el, { text:url, width:140, height:140, colorDark:'#000', colorLight:'#fff', correctLevel:QRCode.CorrectLevel.M });
}

// ════════════════════════════════════════════════
//  WEATHER — slide 3
// ════════════════════════════════════════════════
async function fetchWeather() {
    try {
        const { lat, lon } = weatherCoords;
        const res  = await fetch(`https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&current=temperature_2m,weather_code,relative_humidity_2m,wind_speed_10m&timezone=Asia%2FTaipei`);
        const data = await res.json();
        const cur  = data.current;
        const info = WMO[cur.weather_code] ?? ['—','—','🌡️'];
        document.getElementById('weather-icon').textContent     = info[2];
        document.getElementById('weather-temp').textContent     = `${Math.round(cur.temperature_2m)}°C`;
        document.getElementById('weather-desc').textContent     = `${info[0]} · ${info[1]}`;
        document.getElementById('weather-humidity').textContent = `${cur.relative_humidity_2m}%`;
        document.getElementById('weather-wind').textContent     = `${Math.round(cur.wind_speed_10m)} km/h`;
        const now = new Date();
        document.getElementById('weather-updated').textContent  = `Updated ${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}`;
    } catch (_) {
        document.getElementById('weather-updated').textContent = 'Weather unavailable';
    }
}

// ════════════════════════════════════════════════
//  SLIDE ROTATOR + PROGRESS BAR
// ════════════════════════════════════════════════
let slideTimer = null, progressTimer = null, progressStart = 0;

function goToSlide(idx) {
    if (!visibleSlideIds.length) return;
    const prevIdx = currentSlideIdx;
    currentSlideIdx = ((idx % visibleSlideIds.length) + visibleSlideIds.length) % visibleSlideIds.length;
    const prevSlide = visibleSlideIds[prevIdx];
    const nextSlide = visibleSlideIds[currentSlideIdx];
    document.getElementById('slide-' + prevSlide).classList.remove('active');
    const prevDot = document.getElementById('dot-' + prevIdx);
    if (prevDot) prevDot.classList.remove('active');
    document.getElementById('slide-' + nextSlide).classList.add('active');
    const nextDot = document.getElementById('dot-' + currentSlideIdx);
    if (nextDot) nextDot.classList.add('active');
    startProgress();
}

function startProgress() {
    clearInterval(progressTimer);
    progressStart = performance.now();
    const bar = document.getElementById('progress-bar');
    bar.style.transition = 'none'; bar.style.width = '0%';
    progressTimer = setInterval(() => {
        const pct = Math.min(((performance.now()-progressStart)/SLIDE_MS)*100, 100);
        bar.style.width = pct + '%';
        if (pct >= 100) clearInterval(progressTimer);
    }, 50);
}

function restartSlideshow() {
    clearInterval(slideTimer);
    clearInterval(progressTimer);
    if (!visibleSlideIds.length) return;
    slideTimer = setInterval(() => goToSlide(currentSlideIdx + 1), SLIDE_MS);
    startProgress();
}

applySlideVisibility({ show_slide_schedule:'1', show_slide_competitions:'1', show_slide_social:'1', show_slide_weather:'1' });

// ════════════════════════════════════════════════
//  TV / KIOSK UTILITIES
// ════════════════════════════════════════════════
document.addEventListener('contextmenu', e => e.preventDefault());
document.addEventListener('dragstart',   e => e.preventDefault());

function scheduleReload() {
    const now  = new Date();
    const next = new Date(now.getFullYear(), now.getMonth(), now.getDate()+1, 0, 0, 5);
    setTimeout(() => location.reload(), next - now);
}
scheduleReload();
setTimeout(() => location.reload(), 6 * 60 * 60 * 1000);
</script>
</body>
</html>
