<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- Fixed 1920-wide viewport — prevents mobile scaling on lobby TV browsers -->
    <meta name="viewport" content="width=1920, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Catch Jiu-Jitsu — July 2026</title>

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,700&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- QR Code generator -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gold:     '#d4af37',
                        'gold-soft': '#e8c97e',
                        crimson:  '#e11d48',
                        obsidian: '#04040a',
                    },
                    fontFamily: {
                        sans: ['Inter', 'Noto Sans TC', 'PingFang TC', 'Microsoft JhengHei', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>

    <style>
        /* ══════════════════════════════════════════════════════════
           CATCH JIU-JITSU  ·  JULY 2026  ·  DIGITAL SIGNAGE
        ══════════════════════════════════════════════════════════ */
        :root {
            --gold:        #d4af37;
            --gold-soft:   #e8c97e;
            --crimson:     #e11d48;
            --line:        rgba(255,255,255,0.07);
            --line-gold:   rgba(212,175,55,0.20);
            --ease-lux:    cubic-bezier(0.22, 1, 0.36, 1);
            --card-bg:     linear-gradient(165deg, rgba(22,22,40,0.68) 0%, rgba(8,8,17,0.94) 65%);
        }

        *, *::before, *::after {
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        html, body {
            height: 100%; width: 100%;
            margin: 0; padding: 0;
            overflow: hidden;
            background: #04040a;
            color: #e8e8f4;
            font-family: 'Inter','Noto Sans TC','PingFang TC','Microsoft JhengHei',sans-serif;
            user-select: none;
            /* Hide cursor on kiosk/TV display */
            cursor: none;
        }

        /* ── Ambient backdrop ──────────────────────────────────── */
        #ambient {
            position: fixed; inset: 0; z-index: 0; pointer-events: none;
            background:
                radial-gradient(1100px 760px at 80% -10%, rgba(225,29,72,0.09), transparent 60%),
                radial-gradient(950px 680px at -5% 30%,  rgba(212,175,55,0.06), transparent 55%),
                radial-gradient(900px 900px at 50% 115%, rgba(76,29,149,0.08),  transparent 62%),
                #04040a;
        }
        #ambient::after {
            content: ''; position: absolute; inset: 0; opacity: 0.4; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.18'/%3E%3C/svg%3E");
        }

        /* ── Glass card ───────────────────────────────────────── */
        .lux-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.25rem;
            border: 1px solid var(--line);
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow:
                0 1px 0 rgba(255,255,255,0.05) inset,
                0 32px 72px -32px rgba(0,0,0,0.88);
        }
        .lux-card::before {
            content: ''; position: absolute;
            top: 0; left: 1.5rem; right: 1.5rem; height: 1px;
            background: linear-gradient(90deg, transparent, rgba(212,175,55,0.28), transparent);
            pointer-events: none;
        }

        /* ── Gold divider ─────────────────────────────────────── */
        .gold-line {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--line-gold), transparent);
            flex-shrink: 0;
        }

        /* ── Section label ────────────────────────────────────── */
        .section-label {
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: var(--gold);
        }

        /* ── Class pill ───────────────────────────────────────── */
        .class-pill {
            border-left: 3px solid var(--gold);
            padding: 0.45rem 0.65rem;
            border-radius: 0 0.5rem 0.5rem 0;
            transition: background 0.3s;
        }
        .class-pill.is-now {
            border-left-color: var(--crimson);
            background: rgba(225,29,72,0.10);
        }
        .class-pill.is-next {
            border-left-color: var(--crimson);
            background: rgba(225,29,72,0.06);
        }
        .class-pill.is-past {
            opacity: 0.38;
        }

        /* ── Slide system ─────────────────────────────────────── */
        #slide-viewport {
            position: relative;
            height: 100%;
        }
        .slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.9s var(--ease-lux);
            border-radius: 1.25rem;
            overflow: hidden;
        }
        .slide.active {
            opacity: 1;
            pointer-events: auto;
        }

        /* ── Slide progress bar ───────────────────────────────── */
        #progress-bar {
            position: absolute;
            bottom: 0; left: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crimson), var(--gold));
            border-radius: 0 0 0 0;
            z-index: 20;
            transition: width 0.1s linear;
        }

        /* ── Slide indicators ─────────────────────────────────── */
        .slide-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: rgba(212,175,55,0.25);
            transition: background 0.4s, transform 0.4s;
        }
        .slide-dot.active {
            background: var(--gold);
            transform: scale(1.4);
        }

        /* ── Clock ────────────────────────────────────────────── */
        #clock {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
            letter-spacing: 0.03em;
            font-weight: 800;
        }

        /* ── Schedule scroll ──────────────────────────────────── */
        .no-scroll { overflow-y: auto; scrollbar-width: none; }
        .no-scroll::-webkit-scrollbar { display: none; }

        /* ── Weather temp gradient ────────────────────────────── */
        .weather-temp {
            font-size: 5.5rem;
            font-weight: 900;
            line-height: 1;
            background: linear-gradient(135deg, var(--gold-soft) 0%, var(--gold) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ── Comp badge ───────────────────────────────────────── */
        .comp-badge {
            display: inline-block;
            padding: 0.2rem 0.65rem;
            border-radius: 2rem;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
        }

        /* ── Calendar ─────────────────────────────────────────── */
        .cal-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .cal-day.has-class {
            background: rgba(212,175,55,0.15);
            border: 1px solid rgba(212,175,55,0.25);
            color: var(--gold-soft);
            font-weight: 700;
        }
        .cal-day.today {
            background: var(--crimson) !important;
            border-color: var(--crimson) !important;
            color: #fff !important;
            font-weight: 800;
        }
        .cal-day.empty {
            opacity: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div id="ambient"></div>

    <!-- ══════════════════════════════════════════════════════════
         MAIN LAYOUT: LEFT 40%  |  RIGHT 60%
    ══════════════════════════════════════════════════════════════ -->
    <div style="position:relative;z-index:1;display:flex;height:100vh;gap:0.875rem;padding:0.875rem;">

        <!-- ════════════ LEFT COLUMN — PERSISTENT ════════════ -->
        <div style="width:38%;display:flex;flex-direction:column;gap:0.75rem;min-height:0;flex-shrink:0;">

            <!-- Logo + Clock card -->
            <div class="lux-card" style="padding:1.25rem 1.5rem;text-align:center;flex-shrink:0;">
                <!-- Logo -->
                <div style="margin-bottom:0.75rem;">
                    <img
                        src="/logo.png"
                        alt="Catch Jiu-Jitsu"
                        style="height:52px;width:auto;margin:0 auto;display:block;object-fit:contain;"
                        onerror="this.replaceWith(document.getElementById('logo-fallback').content.cloneNode(true))">
                    <template id="logo-fallback">
                        <div style="font-size:1.4rem;font-weight:900;letter-spacing:0.15em;text-transform:uppercase;background:linear-gradient(135deg,#e8c97e,#d4af37);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">CATCH JJ</div>
                    </template>
                </div>

                <!-- Digital clock -->
                <div id="clock" style="font-size:3.6rem;color:var(--gold);line-height:1;">00:00:00</div>

                <!-- Date EN -->
                <div id="date-en" style="font-size:1rem;font-weight:500;color:#e8e8f4;margin-top:0.3rem;"></div>
                <!-- Date ZH -->
                <div id="date-zh" style="font-size:0.8rem;color:rgba(232,200,126,0.65);margin-top:0.1rem;"></div>
            </div>

            <!-- Today's Classes card -->
            <div class="lux-card" style="flex:1;min-height:0;padding:1.1rem 1.25rem;display:flex;flex-direction:column;gap:0;">
                <!-- Header -->
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:0.6rem;flex-shrink:0;">
                    <div>
                        <div class="section-label" style="margin-bottom:0.15rem;">今日課表</div>
                        <div style="font-size:1rem;font-weight:700;color:#fff;line-height:1.2;">Today's Classes</div>
                    </div>
                    <div id="live-dot" style="display:flex;align-items:center;gap:0.3rem;margin-top:0.25rem;">
                        <span style="width:6px;height:6px;border-radius:50%;background:var(--crimson);display:inline-block;animation:pulse 2s ease-in-out infinite;"></span>
                        <span style="font-size:0.55rem;color:rgba(255,255,255,0.35);font-weight:600;text-transform:uppercase;letter-spacing:0.1em;">Live</span>
                    </div>
                </div>
                <div class="gold-line" style="margin-bottom:0.6rem;"></div>

                <!-- Schedule list -->
                <div id="today-schedule" class="no-scroll" style="flex:1;min-height:0;display:flex;flex-direction:column;gap:0.4rem;">
                    <div style="color:rgba(255,255,255,0.3);font-size:0.85rem;">Loading...</div>
                </div>
            </div>

        </div>

        <!-- ════════════ RIGHT COLUMN — ROTATING SLIDES ════════════ -->
        <div style="flex:1;min-height:0;position:relative;">
            <div id="slide-viewport" class="lux-card">

                <!-- Progress bar -->
                <div id="progress-bar" style="width:0%;"></div>

                <!-- ── Slide 0: This Week's Schedule ── -->
                <div class="slide active" id="slide-0" style="padding:1.4rem 1.6rem;display:flex;flex-direction:column;">
                    <div style="flex-shrink:0;margin-bottom:0.7rem;">
                        <div class="section-label" style="margin-bottom:0.2rem;">本週課表 · Weekly Schedule</div>
                        <div style="font-size:1.6rem;font-weight:800;color:#fff;line-height:1.1;" id="week-heading">This Week</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.8rem;"></div>
                    <div id="week-grid" style="flex:1;min-height:0;display:grid;grid-template-columns:repeat(7,1fr);gap:0.5rem;overflow:hidden;">
                        <!-- JS fills this -->
                    </div>
                </div>

                <!-- ── Slide 1: Announcements ── -->
                <div class="slide" id="slide-1" style="padding:1.4rem 1.6rem;display:flex;flex-direction:column;justify-content:center;">
                    <div style="flex-shrink:0;margin-bottom:0.8rem;">
                        <div class="section-label" style="margin-bottom:0.2rem;">公告 · Announcements</div>
                        <div style="font-size:1.6rem;font-weight:800;color:#fff;">What's New</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:1rem;"></div>
                    <div id="announcements-list" style="display:flex;flex-direction:column;gap:0.65rem;">
                        <div style="color:rgba(255,255,255,0.3);font-size:0.9rem;">Loading...</div>
                    </div>
                </div>

                <!-- ── Slide 2: Competition Spotlight ── -->
                <div class="slide" id="slide-2"
                     style="padding:1.4rem 1.6rem;display:flex;flex-direction:column;background:linear-gradient(155deg,rgba(225,29,72,0.12) 0%,rgba(8,8,17,0.0) 55%);">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div class="section-label" style="margin-bottom:0.2rem;color:var(--crimson);">🏆 Competition Spotlight · 競技賽事</div>
                        <div style="font-size:1.55rem;font-weight:900;color:#fff;line-height:1.1;">Upcoming <span style="color:var(--crimson);">Competitions</span></div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.75rem;"></div>
                    <!-- Filled by JS -->
                    <div id="comp-list" style="flex:1;min-height:0;display:flex;flex-direction:column;gap:0.55rem;overflow:hidden;">
                        <div style="color:rgba(255,255,255,0.3);font-size:0.9rem;">Loading competitions...</div>
                    </div>
                    <!-- Always-visible CTA at the bottom -->
                    <div style="flex-shrink:0;margin-top:0.75rem;padding:0.75rem 1rem;border-radius:0.75rem;background:rgba(212,175,55,0.07);border:1px solid rgba(212,175,55,0.15);display:flex;align-items:center;gap:0.75rem;">
                        <span style="font-size:1.3rem;">🥋</span>
                        <div>
                            <div style="font-size:0.9rem;font-weight:700;color:var(--gold-soft);">Ready to compete? 準備好比賽了嗎？</div>
                            <div style="font-size:0.78rem;color:rgba(255,255,255,0.45);">Speak to your coach or visit the front desk · 向教練或前台詢問</div>
                        </div>
                    </div>
                </div>

                <!-- ── Slide 3: Social Media + QR Codes ── -->
                <div class="slide" id="slide-3"
                     style="padding:1.4rem 1.6rem;display:flex;flex-direction:column;background:linear-gradient(155deg,rgba(212,175,55,0.07) 0%,transparent 55%);">
                    <div style="flex-shrink:0;margin-bottom:0.6rem;">
                        <div class="section-label" style="margin-bottom:0.2rem;">Follow Us · 追蹤我們</div>
                        <div style="font-size:1.55rem;font-weight:900;color:#fff;">Scan &amp; Connect</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:0.9rem;"></div>
                    <!-- Two QR codes side by side -->
                    <div style="flex:1;display:flex;gap:1.25rem;align-items:center;min-height:0;">

                        <!-- Instagram -->
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.65rem;padding:1rem;border-radius:1rem;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);">
                            <div style="font-size:1.8rem;line-height:1;">📸</div>
                            <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:var(--gold);">Instagram</div>
                            <!-- QR container — filled by JS -->
                            <div id="qr-instagram" style="background:#fff;border-radius:0.5rem;padding:6px;display:inline-flex;"></div>
                            <div style="font-size:0.95rem;font-weight:700;color:#fff;">@catchjiujitsu</div>
                            <div style="font-size:0.72rem;color:rgba(255,255,255,0.4);text-align:center;">instagram.com/<br>catchjiujitsu</div>
                        </div>

                        <!-- Line -->
                        <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:0.65rem;padding:1rem;border-radius:1rem;background:rgba(6,199,85,0.06);border:1px solid rgba(6,199,85,0.18);">
                            <div style="font-size:1.8rem;line-height:1;">💬</div>
                            <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:#06C755;">LINE</div>
                            <!-- QR container — filled by JS -->
                            <div id="qr-line" style="background:#fff;border-radius:0.5rem;padding:6px;display:inline-flex;"></div>
                            <div style="font-size:0.95rem;font-weight:700;color:#fff;">@catchjiujitsu</div>
                            <div style="font-size:0.72rem;color:rgba(255,255,255,0.4);text-align:center;">Add us on LINE<br>加入我們的 LINE</div>
                        </div>

                    </div>
                    <!-- Bottom tagline -->
                    <div style="flex-shrink:0;margin-top:0.75rem;text-align:center;">
                        <div style="font-size:0.85rem;color:rgba(255,255,255,0.4);">
                            Scan to follow · tag your training photos &amp; videos<br>
                            <span style="font-size:0.78rem;">掃描追蹤 · 分享你的訓練照片與影片</span>
                        </div>
                    </div>
                </div>

                <!-- ── Slide 4: Kaohsiung Weather ── -->
                <div class="slide" id="slide-4" style="padding:1.4rem 1.6rem;display:flex;flex-direction:column;justify-content:center;">
                    <div style="flex-shrink:0;margin-bottom:0.7rem;">
                        <div class="section-label" style="margin-bottom:0.2rem;">高雄天氣 · Kaohsiung Weather</div>
                        <div style="font-size:1.2rem;font-weight:600;color:rgba(255,255,255,0.6);" id="weather-updated">Fetching...</div>
                    </div>
                    <div class="gold-line" style="margin-bottom:1.25rem;"></div>

                    <!-- Main weather row -->
                    <div style="display:flex;align-items:center;gap:2rem;margin-bottom:1.5rem;">
                        <div style="text-align:center;">
                            <div id="weather-icon" style="font-size:5rem;line-height:1;">⛅</div>
                            <div id="weather-desc" style="font-size:0.9rem;color:rgba(255,255,255,0.55);margin-top:0.4rem;max-width:120px;line-height:1.4;">—</div>
                        </div>
                        <div>
                            <div class="weather-temp" id="weather-temp">--°C</div>
                            <div style="display:flex;flex-direction:column;gap:0.3rem;margin-top:0.75rem;">
                                <div style="font-size:0.9rem;color:rgba(255,255,255,0.45);">
                                    💧 Humidity <span id="weather-humidity" style="color:#e8e8f4;font-weight:600;">--%</span>
                                </div>
                                <div style="font-size:0.9rem;color:rgba(255,255,255,0.45);">
                                    💨 Wind <span id="weather-wind" style="color:#e8e8f4;font-weight:600;">-- km/h</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tip -->
                    <div style="padding:0.9rem 1.1rem;border-radius:0.75rem;background:rgba(212,175,55,0.07);border:1px solid rgba(212,175,55,0.18);display:flex;align-items:flex-start;gap:0.75rem;">
                        <span style="font-size:1.4rem;flex-shrink:0;">🥤</span>
                        <div>
                            <div style="font-size:0.9rem;font-weight:700;color:var(--gold-soft);">Summer Training Tip · 夏日訓練提醒</div>
                            <div style="font-size:0.8rem;color:rgba(255,255,255,0.5);margin-top:0.2rem;line-height:1.5;">Stay hydrated! Drink water before, during &amp; after class.<br>記得補充水分！課前、中、後都要喝水。</div>
                        </div>
                    </div>
                </div>

            </div><!-- end #slide-viewport -->

            <!-- Slide indicators -->
            <div style="position:absolute;bottom:-0.1rem;left:0;right:0;display:flex;justify-content:center;gap:0.5rem;padding:0.5rem;z-index:30;">
                <div class="slide-dot active" id="dot-0"></div>
                <div class="slide-dot" id="dot-1"></div>
                <div class="slide-dot" id="dot-2"></div>
                <div class="slide-dot" id="dot-3"></div>
                <div class="slide-dot" id="dot-4"></div>
            </div>
        </div>

    </div><!-- end main layout -->

    <style>
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
    </style>

    <script>
    'use strict';

    // ════════════════════════════════════════════════
    //  CONSTANTS
    // ════════════════════════════════════════════════
    const DAYS_EN    = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    const DAYS_ZH    = ['週日','週一','週二','週三','週四','週五','週六'];
    const MONTHS_EN  = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    const MONTHS_ZH  = ['1月','2月','3月','4月','5月','6月','7月','8月','9月','10月','11月','12月'];
    const SLIDE_MS   = 12000;  // 12 seconds per slide
    const TOTAL_SLIDES = 5;

    // WMO weather code → [English, 中文, emoji]
    const WMO = {
        0:  ['Clear Sky',           '晴天',    '☀️'],
        1:  ['Mainly Clear',        '多雲偶晴', '🌤️'],
        2:  ['Partly Cloudy',       '局部多雲', '⛅'],
        3:  ['Overcast',            '陰天',    '☁️'],
        45: ['Foggy',               '有霧',    '🌫️'],
        48: ['Depositing Rime Fog', '霧淞',    '🌫️'],
        51: ['Light Drizzle',       '輕毛毛雨', '🌦️'],
        53: ['Drizzle',             '毛毛雨',  '🌦️'],
        55: ['Heavy Drizzle',       '大毛毛雨', '🌧️'],
        61: ['Light Rain',          '小雨',    '🌧️'],
        63: ['Rain',                '雨',      '🌧️'],
        65: ['Heavy Rain',          '大雨',    '🌧️'],
        71: ['Light Snow',          '小雪',    '🌨️'],
        73: ['Snow',                '雪',      '❄️'],
        75: ['Heavy Snow',          '大雪',    '❄️'],
        80: ['Showers',             '陣雨',    '🌦️'],
        81: ['Rain Showers',        '陣雨',    '🌦️'],
        82: ['Violent Showers',     '強陣雨',  '⛈️'],
        95: ['Thunderstorm',        '雷雨',    '⛈️'],
        96: ['Thunderstorm + Hail', '雷雨夾雹', '⛈️'],
        99: ['Thunderstorm + Hail', '強雷雨夾雹','⛈️'],
    };

    // ════════════════════════════════════════════════
    //  CLOCK & DATE
    // ════════════════════════════════════════════════
    function updateClock() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('clock').textContent = `${h}:${m}:${s}`;

        const day   = now.getDay();
        const date  = now.getDate();
        const month = now.getMonth();
        const year  = now.getFullYear();
        document.getElementById('date-en').textContent =
            `${DAYS_EN[day]}, ${MONTHS_EN[month]} ${date}`;
        document.getElementById('date-zh').textContent =
            `${year}年 ${MONTHS_ZH[month]} ${date}日 ${DAYS_ZH[day]}`;
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ════════════════════════════════════════════════
    //  HELPERS
    // ════════════════════════════════════════════════
    function fmt12(t) {
        if (!t) return '';
        const [h, m] = t.split(':').map(Number);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12  = h % 12 || 12;
        return `${h12}:${String(m).padStart(2, '0')} ${ampm}`;
    }

    function timeToMin(t) {
        if (!t) return 0;
        const [h, m] = t.split(':').map(Number);
        return h * 60 + m;
    }

    function nowMin() {
        const n = new Date();
        return n.getHours() * 60 + n.getMinutes();
    }

    // ════════════════════════════════════════════════
    //  CLASS SCHEDULE — left column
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
        const classes   = (data.schedule[todayName] || [])
            .slice()
            .sort((a, b) => a.start_time.localeCompare(b.start_time));
        const nm = nowMin();

        const el = document.getElementById('today-schedule');
        if (!classes.length) {
            el.innerHTML = '<div style="color:rgba(255,255,255,0.35);font-size:0.9rem;padding:0.5rem 0;">No classes scheduled today<br><span style="font-size:0.8rem;color:rgba(255,255,255,0.22);">今日無課</span></div>';
            return;
        }

        // Find first future class (next up)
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

            return `<div class="class-pill${isNow ? ' is-now' : isNext ? ' is-next' : isPast ? ' is-past' : ''}">
                ${badge}
                <div style="font-size:0.95rem;font-weight:700;color:#fff;">${c.name}</div>
                ${c.name_zh ? `<div style="font-size:0.75rem;color:rgba(232,200,126,0.65);margin-top:0.05rem;">${c.name_zh}</div>` : ''}
                <div style="font-size:0.75rem;color:rgba(255,255,255,0.42);margin-top:0.1rem;">${fmt12(c.start_time)}${c.end_time ? ' – ' + fmt12(c.end_time) : ''}</div>
            </div>`;
        }).join('');
    }

    // ════════════════════════════════════════════════
    //  WEEK GRID — slide 0
    // ════════════════════════════════════════════════
    function renderWeekGrid(data) {
        const todayName = DAYS_EN[new Date().getDay()];
        const dayOrder  = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
        const dayZh     = {Monday:'週一',Tuesday:'週二',Wednesday:'週三',Thursday:'週四',Friday:'週五',Saturday:'週六',Sunday:'週日'};

        // Update heading
        if (data.week_start && data.week_end) {
            const ws = new Date(data.week_start + 'T12:00:00');
            const we = new Date(data.week_end   + 'T12:00:00');
            document.getElementById('week-heading').textContent =
                `${MONTHS_EN[ws.getMonth()]} ${ws.getDate()} – ${MONTHS_EN[we.getMonth()]} ${we.getDate()}`;
        }

        const grid = document.getElementById('week-grid');
        grid.innerHTML = dayOrder.map(day => {
            const classes  = (data.schedule[day] || []).sort((a,b) => a.start_time.localeCompare(b.start_time));
            const isToday  = day === todayName;
            const dayShort = day.slice(0, 3).toUpperCase();

            return `<div style="display:flex;flex-direction:column;gap:0.3rem;${isToday ? 'background:rgba(212,175,55,0.07);border-radius:0.6rem;padding:0.4rem;border:1px solid rgba(212,175,55,0.14);' : 'padding:0.4rem 0;'}">
                <div style="text-align:center;margin-bottom:0.2rem;">
                    <div style="font-size:0.58rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;color:${isToday ? 'var(--gold)' : 'rgba(255,255,255,0.35)'};">${dayShort}</div>
                    <div style="font-size:0.52rem;color:${isToday ? 'rgba(212,175,55,0.6)' : 'rgba(255,255,255,0.2)'};">${dayZh[day]}</div>
                </div>
                ${classes.length === 0
                    ? `<div style="font-size:0.55rem;color:rgba(255,255,255,0.18);text-align:center;padding:0.3rem 0;">休</div>`
                    : classes.map(c => `<div style="background:rgba(212,175,55,0.08);border:1px solid rgba(212,175,55,0.12);border-radius:0.35rem;padding:0.25rem 0.3rem;">
                        <div style="font-size:0.6rem;font-weight:700;color:rgba(255,255,255,0.85);">${fmt12(c.start_time)}</div>
                        <div style="font-size:0.55rem;color:rgba(232,200,126,0.6);line-height:1.3;margin-top:0.1rem;">${c.name_zh || c.name}</div>
                    </div>`).join('')
                }
            </div>`;
        }).join('');
    }

    fetchSchedule();
    setInterval(fetchSchedule, 5 * 60 * 1000);
    // Refresh "now/next" highlighting every minute
    setInterval(() => { if (cachedSchedule) renderTodaySchedule(cachedSchedule); }, 60 * 1000);

    // ════════════════════════════════════════════════
    //  ANNOUNCEMENTS — slide 1
    // ════════════════════════════════════════════════
    async function fetchAnnouncements() {
        try {
            const [resEn, resZh] = await Promise.all([
                fetch('/api/ticker.php?lang=en'),
                fetch('/api/ticker.php?lang=zh'),
            ]);
            const en = await resEn.json();
            const zh = await resZh.json();

            const el = document.getElementById('announcements-list');
            const items = en.slice(0, 5);
            if (!items.length) throw new Error('empty');

            el.innerHTML = items.map((item, i) => {
                const zhMsg = zh[i]?.message ?? '';
                const isDiff = zhMsg && zhMsg !== item.message;
                return `<div style="display:flex;align-items:flex-start;gap:0.9rem;padding:0.75rem 1rem;border-radius:0.75rem;background:rgba(212,175,55,0.06);border:1px solid rgba(212,175,55,0.13);">
                    <span style="font-size:1.5rem;line-height:1;flex-shrink:0;">${item.icon || '⭐'}</span>
                    <div>
                        <div style="font-size:0.95rem;font-weight:600;color:#fff;line-height:1.4;">${item.message}</div>
                        ${isDiff ? `<div style="font-size:0.8rem;color:rgba(232,200,126,0.55);margin-top:0.15rem;">${zhMsg}</div>` : ''}
                    </div>
                </div>`;
            }).join('');
        } catch (_) {
            document.getElementById('announcements-list').innerHTML = `
                <div style="display:flex;align-items:center;gap:0.9rem;padding:0.75rem 1rem;border-radius:0.75rem;background:rgba(212,175,55,0.06);border:1px solid rgba(212,175,55,0.13);">
                    <span style="font-size:1.5rem;">🎯</span>
                    <div style="font-size:0.95rem;font-weight:600;color:#fff;">Free trial class available — book today<br><span style="font-size:0.8rem;color:rgba(232,200,126,0.55);">免費試聽課開放預約，立即預約</span></div>
                </div>
                <div style="display:flex;align-items:center;gap:0.9rem;padding:0.75rem 1rem;border-radius:0.75rem;background:rgba(212,175,55,0.06);border:1px solid rgba(212,175,55,0.13);">
                    <span style="font-size:1.5rem;">🥋</span>
                    <div style="font-size:0.95rem;font-weight:600;color:#fff;">Kaohsiung's premier Jiu-Jitsu academy<br><span style="font-size:0.8rem;color:rgba(232,200,126,0.55);">高雄頂級巴西柔術學院</span></div>
                </div>`;
        }
    }
    fetchAnnouncements();
    setInterval(fetchAnnouncements, 10 * 60 * 1000);

    // ════════════════════════════════════════════════
    //  COMPETITIONS — slide 2
    // ════════════════════════════════════════════════
    const MONTHS_SHORT = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    function formatCompDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr + 'T12:00:00');
        return `${MONTHS_SHORT[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
    }

    function formatCompDateRange(start, end) {
        if (!start) return '';
        const s = new Date(start + 'T12:00:00');
        const e = new Date(end   + 'T12:00:00');
        if (start === end) return formatCompDate(start);
        if (s.getMonth() === e.getMonth() && s.getFullYear() === e.getFullYear()) {
            return `${MONTHS_SHORT[s.getMonth()]} ${s.getDate()}–${e.getDate()}, ${e.getFullYear()}`;
        }
        return `${formatCompDate(start)} – ${formatCompDate(end)}`;
    }

    function isPastComp(endDate) {
        return endDate && new Date(endDate + 'T23:59:59') < new Date();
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
        // Filter to upcoming (not past), show max 3
        const upcoming = comps.filter(c => !isPastComp(c.end_date)).slice(0, 3);

        if (!upcoming.length) {
            el.innerHTML = `
                <div style="padding:1rem;border-radius:0.75rem;background:rgba(225,29,72,0.07);border:1px solid rgba(225,29,72,0.15);text-align:center;">
                    <div style="font-size:1rem;font-weight:600;color:rgba(255,255,255,0.6);">No upcoming competitions at this time</div>
                    <div style="font-size:0.8rem;color:rgba(255,255,255,0.3);margin-top:0.25rem;">Check with your coach for future events · 向教練詢問未來賽事</div>
                </div>`;
            return;
        }

        el.innerHTML = upcoming.map((c, i) => {
            const dateRange = formatCompDateRange(c.start_date, c.end_date);
            const hasLink   = c.signup_url && c.signup_url.trim();

            return `<div style="padding:0.75rem 1rem;border-radius:0.75rem;background:${i === 0 ? 'rgba(225,29,72,0.09)' : 'rgba(255,255,255,0.03)'};border:1px solid ${i === 0 ? 'rgba(225,29,72,0.22)' : 'rgba(255,255,255,0.07)'};display:flex;flex-direction:column;gap:0.2rem;">
                <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                    ${i === 0 ? '<span style="font-size:0.6rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;background:var(--crimson);color:#fff;padding:0.15rem 0.5rem;border-radius:2rem;">NEXT UP</span>' : ''}
                    <div style="font-size:${i === 0 ? '1.05' : '0.95'}rem;font-weight:700;color:#fff;line-height:1.3;">${escXml(c.name)}</div>
                </div>
                <div style="font-size:0.8rem;color:var(--gold-soft);">📅 ${dateRange}</div>
                ${c.description ? `<div style="font-size:0.75rem;color:rgba(255,255,255,0.4);margin-top:0.1rem;line-height:1.4;">${escXml(c.description.slice(0, 90))}${c.description.length > 90 ? '…' : ''}</div>` : ''}
                ${hasLink ? `<div style="font-size:0.72rem;color:rgba(212,175,55,0.5);margin-top:0.1rem;">🔗 Registration open · 報名已開放</div>` : ''}
            </div>`;
        }).join('');
    }

    function escXml(str) {
        return String(str ?? '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    fetchCompetitions();
    setInterval(fetchCompetitions, 15 * 60 * 1000); // refresh every 15 min

    // ════════════════════════════════════════════════
    //  QR CODES — slide 3 (Instagram + Line)
    // ════════════════════════════════════════════════
    function makeQR(elementId, url) {
        const el = document.getElementById(elementId);
        if (!el || typeof QRCode === 'undefined') return;
        new QRCode(el, {
            text:           url,
            width:          140,
            height:         140,
            colorDark:      '#000000',
            colorLight:     '#ffffff',
            correctLevel:   QRCode.CorrectLevel.M,
        });
    }

    // Build QR codes once the library is ready
    window.addEventListener('load', () => {
        makeQR('qr-instagram', 'https://www.instagram.com/catchjiujitsu');
        makeQR('qr-line',      'https://line.me/R/ti/p/@catchjiujitsu');
    });

    // ════════════════════════════════════════════════
    //  WEATHER — slide 4
    // ════════════════════════════════════════════════
    async function fetchWeather() {
        try {
            const url = 'https://api.open-meteo.com/v1/forecast'
                + '?latitude=22.6273&longitude=120.3014'
                + '&current=temperature_2m,weather_code,relative_humidity_2m,wind_speed_10m'
                + '&timezone=Asia%2FTaipei';
            const res  = await fetch(url);
            const data = await res.json();
            const cur  = data.current;
            const code = cur.weather_code;
            const info = WMO[code] ?? ['—', '—', '🌡️'];

            document.getElementById('weather-icon').textContent     = info[2];
            document.getElementById('weather-temp').textContent     = `${Math.round(cur.temperature_2m)}°C`;
            document.getElementById('weather-desc').textContent     = `${info[0]} · ${info[1]}`;
            document.getElementById('weather-humidity').textContent = `${cur.relative_humidity_2m}%`;
            document.getElementById('weather-wind').textContent     = `${Math.round(cur.wind_speed_10m)} km/h`;

            const now = new Date();
            document.getElementById('weather-updated').textContent =
                `Updated ${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}`;
        } catch (_) {
            document.getElementById('weather-updated').textContent = 'Weather unavailable';
        }
    }
    fetchWeather();
    setInterval(fetchWeather, 10 * 60 * 1000);

    // ════════════════════════════════════════════════
    //  SLIDE ROTATOR + PROGRESS BAR
    // ════════════════════════════════════════════════
    let currentSlide  = 0;
    let slideTimer    = null;
    let progressTimer = null;
    let progressStart = 0;

    function goToSlide(n) {
        const prev = currentSlide;
        currentSlide = ((n % TOTAL_SLIDES) + TOTAL_SLIDES) % TOTAL_SLIDES;

        document.getElementById(`slide-${prev}`).classList.remove('active');
        document.getElementById(`dot-${prev}`).classList.remove('active');
        document.getElementById(`slide-${currentSlide}`).classList.add('active');
        document.getElementById(`dot-${currentSlide}`).classList.add('active');

        startProgress();
    }

    function startProgress() {
        clearInterval(progressTimer);
        progressStart = performance.now();
        const bar = document.getElementById('progress-bar');
        bar.style.transition = 'none';
        bar.style.width = '0%';

        progressTimer = setInterval(() => {
            const elapsed = performance.now() - progressStart;
            const pct = Math.min((elapsed / SLIDE_MS) * 100, 100);
            bar.style.width = pct + '%';
            if (pct >= 100) clearInterval(progressTimer);
        }, 50);
    }

    function startSlideshow() {
        clearInterval(slideTimer);
        slideTimer = setInterval(() => goToSlide(currentSlide + 1), SLIDE_MS);
        startProgress();
    }

    startSlideshow();

    // ════════════════════════════════════════════════
    //  TV / KIOSK UTILITIES
    // ════════════════════════════════════════════════

    // Disable right-click context menu
    document.addEventListener('contextmenu', e => e.preventDefault());

    // Disable drag
    document.addEventListener('dragstart', e => e.preventDefault());

    // Midnight page reload — refreshes the date, schedule, and content for the new day
    function scheduleReload() {
        const now   = new Date();
        const next  = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 0, 0, 5);
        const delay = next - now;
        setTimeout(() => location.reload(), delay);
    }
    scheduleReload();

    // Also do a hard reload every 6 hours to pick up any PHP/DB changes
    setTimeout(() => location.reload(), 6 * 60 * 60 * 1000);
    </script>
</body>
</html>
