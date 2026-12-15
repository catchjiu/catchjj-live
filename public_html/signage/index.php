<?php
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Catch Jiu Jitsu</title>
<link rel="stylesheet" href="fonts/fonts.css">
<style>
  :root {
    --bg: #08080a;
    --ink: #f1f5f9;
    --muted: #94a3b8;
    --violet: #a78bfa;
    --line: rgba(255, 255, 255, 0.08);
    --hair: rgba(255, 255, 255, 0.2);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    overflow: hidden;
    background: #08080a;
    color: var(--ink);
    cursor: none;
    user-select: none;
    -webkit-text-size-adjust: 100%;
    text-size-adjust: 100%;
    font-family: "Inter", "Noto Sans TC", "PingFang TC", "Microsoft JhengHei", sans-serif;
  }
  ::-webkit-scrollbar { width: 0; height: 0; display: none; }
  .stage {
    position: absolute;
    left: 0;
    top: 0;
    width: 1920px;
    height: 1080px;
    overflow: hidden;
    background: #08080a;
    transform-origin: top left;
  }
  .wash {
    position: absolute;
    inset: 0 0 auto 0;
    height: 640px;
    background: linear-gradient(180deg, rgba(167, 139, 250, 0.08) 0%, rgba(167, 139, 250, 0.035) 32%, transparent 68%);
    pointer-events: none;
  }
  .frame {
    position: relative;
    height: 100%;
    padding: 64px 96px 56px;
    display: flex;
    flex-direction: column;
  }
  header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 48px;
    flex: none;
  }
  .brand { display: flex; align-items: center; gap: 18px; min-width: 0; }
  .brand-mark {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    overflow: hidden;
    flex: none;
  }
  .brand-mark img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
  }
  .brand span {
    font-size: 24px;
    font-weight: 500;
    letter-spacing: 0.04em;
    color: var(--muted);
    white-space: nowrap;
  }
  .clock {
    display: flex;
    align-items: center;
    gap: 28px;
    font-size: 28px;
    font-weight: 500;
    color: var(--muted);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .weather {
    display: none;
    align-items: center;
    gap: 12px;
  }
  .weather.on { display: flex; }
  .mat {
    display: none;
    align-items: baseline;
    gap: 10px;
  }
  .mat.on { display: flex; }
  .mat b { color: var(--muted); font-weight: 600; letter-spacing: .08em; font-size: .8em; }
  .mat .hot { color: #f97316; }
  .weather svg {
    width: 32px;
    height: 32px;
    display: block;
    flex: none;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.6;
    stroke-linecap: round;
    stroke-linejoin: round;
  }
  .offline {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #64748b;
    display: none;
    flex: none;
  }
  .offline.on { display: block; }
  .views {
    position: relative;
    flex: 1;
    min-height: 0;
  }
  .view {
    position: absolute;
    inset: 0;
    opacity: 0;
    transform: translateY(8px);
    transition: opacity 600ms ease, transform 600ms ease;
    display: flex;
    flex-direction: column;
    justify-content: safe center;
    padding-top: 64px;
    padding-bottom: 28px;
    min-height: 0;
    pointer-events: none;
  }
  .view.on { opacity: 1; transform: translateY(0); }
  .view[data-view="week"],
  .view[data-view="events"],
  .view[data-view="technique"],
  .view[data-view="news"],
  .view[data-view="shoutouts"] {
    justify-content: flex-start;
    padding-top: 179px;
  }
  .kicker {
    font-size: 28px;
    font-weight: 500;
    color: var(--muted);
    letter-spacing: 0.03em;
  }
  .next-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 520px;
    column-gap: 72px;
    align-items: center;
    min-width: 0;
  }
  .next-copy { min-width: 0; }
  .next-when {
    font-size: 28px;
    color: var(--muted);
  }
  .meta-block { margin-top: 22px; }
  .next-copy .hero-time { font-size: 156px; margin-top: 8px; }
  .next-copy .hero-name,
  .next-copy .hero-zh {
    white-space: normal;
    overflow: visible;
    text-overflow: unset;
  }
  .next-copy .hero-name { font-size: 52px; margin-top: 18px; }
  .next-copy .hero-zh { font-size: 32px; }
  .next-copy .status { margin-top: 22px; font-size: 40px; }
  .then {
    margin-top: 36px;
    padding-top: 28px;
    border-top: 1px solid var(--line);
  }
  .then-kicker {
    font-size: 24px;
    color: var(--muted);
    letter-spacing: 0.04em;
  }
  .then-line {
    margin-top: 8px;
    font-size: 32px;
    font-weight: 600;
  }
  .view-next.calm .hero-time { font-size: 120px; }
  .view-next.calm .kicker { font-size: 48px; color: var(--ink); font-weight: 600; letter-spacing: -0.03em; }
  .then-sub {
    margin-top: 4px;
    font-size: 28px;
    color: var(--violet);
  }
  .approach {
    margin-top: 16px;
    width: min(560px, 100%);
    height: 6px;
    border-radius: 99px;
    background: #1f1f24;
    overflow: hidden;
  }
  .approach > span {
    display: block;
    height: 100%;
    width: 0;
    border-radius: 99px;
    background: var(--violet);
  }
  .coach { text-align: center; }
  .coach-photo {
    width: 520px;
    height: 520px;
    margin: 0 auto;
    border-radius: 50%;
    border: 2px solid var(--violet);
    box-shadow: 0 0 72px rgba(167, 139, 250, 0.32);
    background: #141418;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .coach-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .coach-initial {
    font-size: 180px;
    line-height: 1;
    font-weight: 600;
    color: var(--violet);
  }
  .coach-name {
    margin-top: 24px;
    font-size: 44px;
    line-height: 1.15;
    font-weight: 600;
    letter-spacing: -0.02em;
  }
  .coach-rank {
    margin-top: 8px;
    font-size: 28px;
    line-height: 1.25;
    color: var(--muted);
  }
  .spots { min-width: 0; }
  .spots-line {
    display: flex;
    align-items: baseline;
    gap: 16px;
    flex-wrap: nowrap;
  }
  .spots-main {
    font-size: 28px;
    line-height: 1.2;
    font-weight: 600;
    color: var(--ink);
    white-space: nowrap;
  }
  .spots-count {
    font-size: 24px;
    color: var(--muted);
    font-variant-numeric: tabular-nums;
  }
  .spots-bar {
    margin-top: 10px;
    height: 6px;
    width: min(420px, 100%);
    border-radius: 99px;
    background: #1f1f24;
    overflow: hidden;
  }
  .spots-bar > span {
    display: block;
    height: 100%;
    border-radius: 99px;
    background: var(--violet);
  }
  .spots.hot .spots-main { color: var(--violet); }
  .spots.hot .spots-bar > span { background: var(--violet); }
  .spots.full .spots-main { color: var(--muted); font-weight: 500; }
  .spots.full .spots-bar > span { background: #64748b; }
  .spots-side { width: 480px; flex: none; }
  .spots-side .spots-bar { width: 100%; }
  .hero-time {
    margin-top: 12px;
    font-size: 220px;
    line-height: 0.9;
    font-weight: 600;
    letter-spacing: -0.045em;
    font-variant-numeric: tabular-nums;
  }
  .hero-name {
    margin-top: 28px;
    font-size: 64px;
    line-height: 1.1;
    font-weight: 600;
    letter-spacing: -0.02em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .hero-zh {
    margin-top: 8px;
    font-size: 40px;
    line-height: 1.25;
    font-weight: 500;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .meta {
    margin-top: 28px;
    font-size: 28px;
    line-height: 1.3;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .status {
    margin-top: 36px;
    font-size: 48px;
    line-height: 1.15;
    font-weight: 600;
    color: var(--violet);
    letter-spacing: -0.02em;
  }
  .status.live { animation: livePulse 2.8s ease-in-out infinite; }
  @keyframes livePulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.45; }
  }
  .bar {
    margin-top: 22px;
    width: min(720px, 100%);
    height: 4px;
    border-radius: 99px;
    background: rgba(255, 255, 255, 0.08);
    overflow: hidden;
  }
  .bar > span {
    display: block;
    height: 100%;
    width: 0;
    background: var(--violet);
  }
  .bar.off { visibility: hidden; }
  .view-title {
    font-size: 64px;
    line-height: 1.05;
    font-weight: 600;
    letter-spacing: -0.03em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    flex: none;
  }
  .days {
    margin-top: 28px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex: none;
    padding: 0 8px;
  }
  .day { width: 120px; text-align: center; }
  .day-letter, .day-zh {
    font-size: 24px;
    line-height: 1;
    font-weight: 500;
    color: var(--muted);
  }
  .day-zh { margin-top: 8px; }
  .day.on .day-letter, .day.on .day-zh { color: var(--violet); }
  .bubble {
    margin: 8px auto 0;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    border: 1px solid var(--hair);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--ink);
  }
  .day.on .bubble {
    background: var(--violet);
    border-color: var(--violet);
    color: #0b0b10;
  }
  .day.today:not(.on) .bubble { border: 2px solid var(--violet); }
  .rows {
    margin-top: 48px;
    min-height: 0;
    transition: opacity 300ms ease;
  }
  .class-list {
    display: flex;
    flex-direction: column;
    gap: 48px;
  }
  .row {
    display: flex;
    align-items: center;
    gap: 32px;
    min-height: 0;
  }
  .row.past { opacity: 0.4; }
  .when { width: 168px; flex: none; }
  .when-time {
    font-size: 40px;
    line-height: 1.05;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.03em;
  }
  .when-dur {
    margin-top: 2px;
    font-size: 28px;
    line-height: 1.15;
    color: var(--muted);
  }
  .tile { width: 248px; flex: none; }
  .tile-num {
    font-size: 64px;
    line-height: 0.9;
    font-weight: 600;
    letter-spacing: -0.04em;
    font-variant-numeric: tabular-nums;
  }
  .tile-mon {
    margin-top: 6px;
    font-size: 24px;
    letter-spacing: 0.14em;
    font-weight: 600;
    color: var(--muted);
  }
  .what { flex: 1; min-width: 0; }
  .what-en, .what-zh, .event-title {
    white-space: normal;
    overflow: visible;
  }
  .what-en {
    font-size: 40px;
    line-height: 1.15;
    font-weight: 600;
    letter-spacing: -0.02em;
  }
  .what-zh, .what-meta {
    margin-top: 2px;
    font-size: 28px;
    line-height: 1.2;
    color: var(--muted);
  }
  #event-rows .row { align-items: flex-start; }
  #event-rows .tag { margin-top: 4px; }
  .event-sessions { margin-top: 10px; }
  .event-session {
    font-size: 28px;
    line-height: 1.35;
    color: var(--muted);
  }
  .event-count {
    margin-top: 12px;
    font-size: 28px;
    font-weight: 600;
    color: var(--violet);
  }
  .pill, .tag {
    flex: none;
    max-width: 420px;
    border: 1px solid var(--hair);
    border-radius: 999px;
    padding: 10px 22px;
    font-size: 28px;
    line-height: 1.2;
    letter-spacing: 0.04em;
  }
  .tag {
    color: var(--violet);
    font-size: 24px;
    letter-spacing: 0.06em;
  }
  .empty {
    margin-top: 80px;
  }
  .empty-title {
    font-size: 48px;
    font-weight: 600;
    letter-spacing: -0.03em;
    color: var(--ink);
  }
  .empty-sub {
    margin-top: 16px;
    font-size: 28px;
    color: var(--muted);
  }
  .tech-card {
    display: grid;
    grid-template-columns: 760px minmax(0, 1fr);
    gap: 64px;
    align-items: center;
    margin-top: 36px;
  }
  .tech-card.no-photo { grid-template-columns: minmax(0, 1100px); }
  .tech-photo {
    width: 100%;
    aspect-ratio: 16 / 9;
    object-fit: cover;
    border-radius: 28px;
    background: #141418;
    display: block;
  }
  .tech-kicker {
    font-size: 24px;
    letter-spacing: 0.08em;
    color: var(--violet);
    font-weight: 600;
  }
  .tech-title {
    margin-top: 12px;
    font-size: 52px;
    line-height: 1.15;
    font-weight: 600;
    letter-spacing: -0.03em;
  }
  .tech-zh, .tech-desc {
    margin-top: 12px;
    font-size: 32px;
    line-height: 1.35;
    color: var(--muted);
  }
  .tech-video {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 28px;
    overflow: hidden;
    background: #141418;
  }
  .tech-video iframe {
    /* oversize 140% + centre inside overflow:hidden so YouTube's title bar, corner logo and bottom bar fall outside */
    position: absolute;
    left: -20%;
    top: -20%;
    width: 140%;
    height: 140%;
    border: 0;
    z-index: 1;
    pointer-events: none;
  }
  .tech-video .yt-cover {
    position: absolute;
    inset: 0;
    z-index: 2;
    background: #141418 center / cover no-repeat;
    opacity: 0;
    transition: opacity 400ms ease;
    pointer-events: none;
  }
  .tech-video .yt-cover.on { opacity: 1; }
  .shout-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 56px;
    margin-top: 36px;
  }
  .shout-col h3 {
    font-size: 24px;
    letter-spacing: 0.08em;
    color: var(--violet);
    font-weight: 600;
    margin-bottom: 20px;
  }
  .shout-list { display: flex; flex-direction: column; gap: 22px; }
  .shout-item { display: flex; align-items: center; gap: 24px; min-width: 0; }
  .shout-face {
    width: 96px; height: 96px; border-radius: 50%; flex: none;
    object-fit: cover; background: #141418;
    display: flex; align-items: center; justify-content: center;
    font-size: 40px; font-weight: 600; color: var(--violet);
  }
  .shout-item.today .shout-face { box-shadow: 0 0 0 4px var(--violet); }
  .shout-name { font-size: 44px; font-weight: 600; letter-spacing: -0.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .shout-sub { font-size: 26px; color: var(--muted); margin-top: 4px; }
  #tech-body {
    transition: opacity 600ms ease, transform 600ms ease;
  }
  #tech-body.swap {
    opacity: 0;
    transform: translateY(8px);
  }
  .news-list {
    display: flex;
    flex-direction: column;
    gap: 40px;
  }
  .news-item { min-width: 0; }
  .news-en {
    font-size: 40px;
    line-height: 1.25;
    font-weight: 600;
    letter-spacing: -0.02em;
  }
  .news-zh {
    margin-top: 6px;
    font-size: 28px;
    line-height: 1.3;
    color: var(--muted);
  }
  .progress {
    position: absolute;
    left: 96px;
    right: 96px;
    bottom: 28px;
    height: 4px;
    display: flex;
    gap: 12px;
    z-index: 2;
  }
  .progress i {
    flex: 1;
    height: 4px;
    border-radius: 99px;
    background: #1f1f24;
    overflow: hidden;
    display: block;
  }
  .progress i > span {
    display: block;
    height: 100%;
    width: 100%;
    border-radius: 99px;
    background: var(--violet);
    transform: scaleX(0);
    transform-origin: left center;
  }
  .progress i.done > span { transform: scaleX(1); }
  .progress i.now > span { animation: seg-fill var(--slide-ms, 15000ms) linear forwards; }
  @keyframes seg-fill {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
  .dim-veil {
    position: absolute;
    inset: 0;
    background: #000;
    opacity: 0;
    z-index: 4;
    pointer-events: none;
    transition: opacity 600ms linear;
  }
  .stage.dim .dim-veil { opacity: 0.7; }
  .stage.dim .views,
  .stage.dim .progress,
  .stage.dim .wash,
  .stage.dim .brand span,
  .stage.dim .weather,
  .stage.dim .mat,
  .stage.dim .offline { opacity: 0; }
  .stage.dim header {
    position: relative;
    z-index: 6;
  }
  .brand-mark, .clock { transition: transform 2.4s linear; }
  @media (prefers-reduced-motion: reduce) {
    .view, .rows, #tech-body, .brand-mark, .clock, .dim-veil { transition: none; }
    .progress i.now > span { animation: none; transform: scaleX(1); }
    .status.live { animation: none; }
  }
</style>
</head>
<body>
<div class="stage" id="stage">
  <div class="wash"></div>
  <div class="frame">
    <header>
      <div class="brand">
        <div class="brand-mark"><img src="img/catch-mark-256.png" alt="Catch Jiu Jitsu"></div>
        <span>Catch Jiu Jitsu Academy</span>
      </div>
      <div class="clock">
        <i class="offline" id="offline"></i>
        <span class="mat" id="mat" title="Mat room (gym sensor)">
          <b>MAT</b><span id="mat-text"></span>
        </span>
        <span class="weather" id="weather">
          <span id="weather-icon"></span>
          <span id="weather-text"></span>
        </span>
        <span id="clock">&#8212;</span>
      </div>
    </header>
    <div class="views">
      <section class="view view-next" data-view="next">
        <p class="kicker" id="next-kicker">Up next &#183; &#19979;&#19968;&#22530;&#35506;</p>
        <div id="next-body"></div>
      </section>
      <section class="view" data-view="week">
        <h2 class="view-title">This week &#183; &#26412;&#36913;&#35506;&#34920;</h2>
        <div class="days" id="week-days"></div>
        <div class="rows" id="week-rows"></div>
      </section>
      <section class="view" data-view="events">
        <h2 class="view-title">Events &#183; &#36817;&#26399;&#27963;&#21205;</h2>
        <div class="rows" id="event-rows"></div>
      </section>
      <section class="view" data-view="technique">
        <h2 class="view-title">Technique of the week &#183; &#26412;&#36913;&#25216;&#34899;</h2>
        <div id="tech-body"></div>
      </section>
      <section class="view" data-view="shoutouts">
        <h2 class="view-title">Shout-outs &#183; &#24685;&#21916;</h2>
        <div id="shout-body"></div>
      </section>
      <section class="view" data-view="news">
        <h2 class="view-title">News &#183; &#26368;&#26032;&#28040;&#24687;</h2>
        <div class="news-list" id="news-rows"></div>
      </section>
    </div>
  </div>
  <div class="progress" id="progress"></div>
  <div class="dim-veil" id="dim-veil"></div>
</div>
<script>
(function () {
  var CONFIG = {
    slideMs: 15000,
    techKidsMs: 8000,
    techAdultsMs: 7000,
    techVideoTotalMs: 30000,
    dimStartHour: 23,
    dimEndHour: 6,
    reopenLeadMin: 60,
    driftMs: 180000,
    driftPx: 10
  };
  var ALL = ['next', 'week', 'events', 'technique', 'shoutouts', 'news'];
  var MONTHS = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
  var WEEK_ZH = {
    Monday: '\u661f\u671f\u4e00',
    Tuesday: '\u661f\u671f\u4e8c',
    Wednesday: '\u661f\u671f\u4e09',
    Thursday: '\u661f\u671f\u56db',
    Friday: '\u661f\u671f\u4e94',
    Saturday: '\u661f\u671f\u516d',
    Sunday: '\u661f\u671f\u65e5'
  };
  var KINDS = {
    competition: 'Competition \u6bd4\u8cfd',
    seminar: 'Seminar \u8b1b\u5ea7',
    open_mat: 'Open Mat'
  };
  var params = new URLSearchParams(location.search);
  var pinned = ALL.indexOf(params.get('view')) >= 0 ? params.get('view') : '';
  var fakeBase = parseFake(params.get('now'));
  var openedAt = Date.now();
  var state = {
    data: null,
    anchor: fakeBase || Date.now(),
    anchoredAt: openedAt,
    view: pinned || 'next',
    techWho: '',
    techTimer: 0,
    techArmed: false,
    techHold: 0,
    weekIndex: -1,
    lockToday: false,
    weekVisits: 0
  };

  function parseFake(raw) {
    var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(raw || '');
    if (!m) return 0;
    return Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4] - 8, +m[5], 0);
  }

  function nowDate() {
    return new Date(state.anchor + (Date.now() - state.anchoredAt));
  }

  function parts(date) {
    var fmt = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Taipei',
      weekday: 'short',
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hourCycle: 'h23'
    });
    var bag = {};
    fmt.formatToParts(date).forEach(function (p) { bag[p.type] = p.value; });
    var ymdFmt = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Taipei',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit'
    });
    var ymd = ymdFmt.format(date);
    return {
      ymd: ymd,
      weekday: bag.weekday,
      day: bag.day,
      hour: +bag.hour,
      minute: +bag.minute,
      label: bag.weekday + ' ' + bag.day + ' ' + bag.month + ' \u00b7 ' + bag.hour + ':' + bag.minute
    };
  }

  function apiUrl() {
    if (!fakeBase) return '../api/signage.php';
    var p = parts(nowDate());
    return '../api/signage.php?now=' + encodeURIComponent(p.ymd + 'T' + String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0'));
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }

  function viewSize() {
    var w = window.innerWidth;
    var h = window.innerHeight;
    var vv = window.visualViewport;
    if (vv && vv.width > 0 && vv.height > 0) {
      w = Math.min(w, vv.width);
      h = Math.min(h, vv.height);
    }
    var root = document.documentElement;
    if (root.clientWidth > 0 && root.clientHeight > 0) {
      w = Math.min(w, root.clientWidth);
      h = Math.min(h, root.clientHeight);
    }
    return { w: w, h: h };
  }

  function fit() {
    var box = viewSize();
    if (!box.w || !box.h) return;
    var s = Math.min(box.w / 1920, box.h / 1080);
    var x = (box.w - 1920 * s) / 2;
    var y = (box.h - 1080 * s) / 2;
    var stage = document.getElementById('stage');
    stage.style.transformOrigin = 'top left';
    stage.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ')';
  }

  function hourNow() {
    return parts(nowDate()).hour;
  }

  function isDim() {
    var hour = hourNow();
    return hour >= CONFIG.dimStartHour || hour < CONFIG.dimEndHour;
  }

  function activeViews() {
    var data = state.data || {};
    var list = ['next', 'week'];
    if ((data.events || []).length) list.push('events');
    var tech = data.technique || {};
    if (tech.kids || tech.adults) list.push('technique');
    var so = data.shoutouts || {};
    if ((so.birthdays || []).length || (so.milestones || []).length) list.push('shoutouts');
    if ((data.news || []).length) list.push('news');
    return list;
  }

  function ensureView() {
    if (pinned) {
      state.view = pinned;
      return;
    }
    var list = activeViews();
    if (list.indexOf(state.view) < 0) state.view = list[0] || 'next';
  }

  function paintProgress() {
    var bar = document.getElementById('progress');
    if (!bar) return;
    var signature = isDim() ? 'dim' : (activeViews().join(',') + '|' + state.view);
    if (paintProgress.last === signature) return;
    paintProgress.last = signature;
    if (isDim()) {
      bar.innerHTML = '';
      return;
    }
    var list = activeViews();
    if (pinned && list.indexOf(state.view) < 0) list = [state.view];
    var cur = list.indexOf(state.view);
    if (cur < 0) cur = 0;
    var html = '';
    for (var i = 0; i < list.length; i++) {
      var cls = i < cur ? ' done' : (i === cur ? ' now' : '');
      html += '<i class="' + cls + '"><span></span></i>';
    }
    bar.style.setProperty('--slide-ms', (state.view === 'technique' && techHasVideo() ? CONFIG.techVideoTotalMs : CONFIG.slideMs) + 'ms');
    bar.innerHTML = html;
  }

  function applyView() {
    document.querySelectorAll('.view').forEach(function (el) {
      el.classList.toggle('on', el.dataset.view === state.view);
    });
    paintProgress();
  }

  function driftMarks() {
    if (!isDim()) return;
    var n = CONFIG.driftPx;
    var mark = document.querySelector('.brand-mark');
    var clock = document.getElementById('clock');
    function nudge(el) {
      if (!el) return;
      var x = Math.round((Math.random() * 2 - 1) * n);
      var y = Math.round((Math.random() * 2 - 1) * n);
      el.style.transform = 'translate(' + x + 'px,' + y + 'px)';
    }
    nudge(mark);
    nudge(clock);
  }

  function paintDim() {
    var stage = document.getElementById('stage');
    var dim = isDim();
    var was = stage.classList.contains('dim');
    stage.classList.toggle('dim', dim);
    if (dim && !was) driftMarks();
    if (!dim && was) {
      var mark = document.querySelector('.brand-mark');
      var clock = document.getElementById('clock');
      if (mark) mark.style.transform = '';
      if (clock) clock.style.transform = '';
      paintProgress();
    }
    if (dim) {
      var bar = document.getElementById('progress');
      if (bar) bar.innerHTML = '';
    }
  }

  function todayIndex(week) {
    for (var i = 0; i < week.length; i++) if (week[i].isToday) return i;
    return 0;
  }

  function syncWeek(data) {
    var today = todayIndex(data.week || []);
    var count = data.week && data.week[today] ? data.week[today].classes.length : 0;
    state.lockToday = count >= 6;
    if (state.weekIndex < 0 || state.lockToday) state.weekIndex = today;
    if (!data.week || state.weekIndex >= data.week.length) state.weekIndex = today;
  }

  function visibleClasses(day) {
    var all = day.classes || [];
    if (!day || !day.isToday) return all;
    var now = nowDate().getTime();
    return all.filter(function (c) { return Date.parse(c.endsAt) > now; });
  }

  function monthDay(iso) {
    var bits = String(iso || '').split('-');
    if (bits.length < 3) return { day: '', mon: '' };
    return { day: String(+bits[2]), mon: MONTHS[(+bits[1] || 1) - 1] || '' };
  }

  function dayCue(iso) {
    var when = parts(new Date(Date.parse(iso)));
    var now = parts(nowDate());
    if (!when.ymd || when.ymd === now.ymd) return '';
    return when.weekday + ' ' + when.day;
  }

  function spotsHtml(signed, capacity, side) {
    signed = signed || 0;
    var cls = 'spots' + (side ? ' spots-side' : '');
    if (!capacity || capacity <= 0) {
      return '<div class="' + cls + '"><p class="spots-main">' + signed + ' signed up</p></div>';
    }
    var ratio = signed / capacity;
    var left = Math.max(0, capacity - signed);
    var label;
    if (left === 0) {
      cls += ' full';
      label = 'Full \u00b7 \u984d\u6eff';
    } else if (ratio >= 0.8) {
      cls += ' hot';
      label = 'Almost full \u00b7 \u5feb\u6eff\u4e86';
    } else {
      label = left + ' spots left \u00b7 \u5269' + left + '\u4f4d';
    }
    var pct = Math.max(0, Math.min(100, Math.round(ratio * 100)));
    return '<div class="' + cls + '"><p class="spots-line"><span class="spots-main">' + label + '</span><span class="spots-count">' + signed + ' / ' + capacity + '</span></p><div class="spots-bar"><span style="width:' + pct + '%"></span></div></div>';
  }

  function approachPct(start, now) {
    var mins = (start - now) / 60000;
    if (mins <= 0) return 100;
    if (mins >= 180) return 0;
    return Math.round((180 - mins) / 180 * 100);
  }

  function startsInText(start, now) {
    var mins = Math.max(1, Math.round((start - now) / 60000));
    if (now >= start) mins = 0;
    if (mins >= 2880) return 'Starts in ' + Math.round(mins / 1440) + ' days';
    if (mins >= 60) {
      var h = Math.floor(mins / 60);
      var m = mins % 60;
      return m ? ('Starts in ' + h + ' hr ' + m + ' min') : ('Starts in ' + h + ' hr');
    }
    return 'Starts in ' + mins + ' min';
  }

  function coachCaption(c) {
    var label = c.coachLabel || (c.coach ? ('Coach ' + c.coach) : 'Catch');
    var rank = c.coachRank ? '<p class="coach-rank">' + esc(c.coachRank) + '</p>' : '';
    return '<p class="coach-name">' + esc(label) + '</p>' + rank;
  }

  function coachFace(c) {
    if (c.coachPhoto) return '<img src="' + esc(c.coachPhoto) + '" alt="">';
    var initial = String(c.coach || '').trim().charAt(0).toUpperCase();
    if (initial) return '<span class="coach-initial">' + esc(initial) + '</span>';
    return '<img src="img/catch-mark-256.png" alt="">';
  }

  function addDaysYmd(date, days) {
    var p = parts(new Date(date.getTime() + days * 86400000));
    return p.ymd;
  }

  function closedState(data) {
    var now = nowDate().getTime();
    var today = null;
    (data.week || []).forEach(function (day) { if (day.isToday) today = day; });
    var classes = (today && today.classes) || [];
    for (var i = 0; i < classes.length; i++) {
      if (Date.parse(classes[i].endsAt) > now) return null;
    }
    var next = data.nextClass;
    if (!next || !next.startsAt) return { next: null };
    var mins = (Date.parse(next.startsAt) - now) / 60000;
    if (mins <= CONFIG.reopenLeadMin) return null;
    return { next: next };
  }

  var closedShown = null;

  function paintClosed() {
    if (!state.data) return;
    var closed = !!closedState(state.data);
    if (closedShown === closed) return;
    renderNext();
  }

  function closedGreeting(next) {
    if (!next || !next.startsAt) return 'See you soon';
    var startYmd = parts(new Date(Date.parse(next.startsAt))).ymd;
    if (startYmd === addDaysYmd(nowDate(), 1)) return 'See you tomorrow \u00b7 \u660e\u5929\u898b';
    var day = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'long' }).format(new Date(Date.parse(next.startsAt)));
    return 'See you ' + day + ' \u00b7 ' + (WEEK_ZH[day] || '') + '\u898b';
  }

  function renderNext() {
    var body = document.getElementById('next-body');
    var kicker = document.getElementById('next-kicker');
    var section = document.querySelector('.view-next');
    var data = state.data || {};
    var closed = closedState(data);
    closedShown = !!closed;
    if (closed) {
      if (section) section.classList.add('calm');
      if (kicker) kicker.textContent = closedGreeting(closed.next);
      if (!closed.next) {
        body.innerHTML = '<div class="empty"><p class="empty-title">No class coming up</p><p class="empty-sub">\u76ee\u524d\u6c92\u6709\u5373\u5c07\u958b\u59cb\u7684\u8ab2\u7a0b</p></div>';
        return;
      }
      var later = closed.next;
      var laterZh = later.nameZh ? '<p class="hero-zh">' + esc(later.nameZh) + '</p>' : '';
      body.innerHTML = '<p class="hero-time">' + esc(later.start) + '</p><p class="hero-name">' + esc(later.name) + '</p>' + laterZh;
      return;
    }
    if (section) section.classList.remove('calm');
    if (kicker) kicker.textContent = 'Up next \u00b7 \u4e0b\u4e00\u5802\u8ab2';
    var c = data.nextClass;
    if (!c) {
      body.innerHTML = '<div class="empty"><p class="empty-title">No class coming up</p><p class="empty-sub">\u76ee\u524d\u6c92\u6709\u5373\u5c07\u958b\u59cb\u7684\u8ab2\u7a0b</p></div>';
      return;
    }
    var zh = c.nameZh ? '<p class="hero-zh">' + esc(c.nameZh) + '</p>' : '';
    var cue = dayCue(c.startsAt);
    var when = cue ? '<p class="next-when">' + esc(cue) + '</p>' : '';
    var then = '';
    var nxt = data.followingClass;
    if (nxt) {
      then = '<div class="then" data-start="' + esc(nxt.startsAt) + '"><p class="then-kicker">Then \u00b7 \u63a5\u8457</p><p class="then-line">' + esc(nxt.start) + ' \u00b7 ' + esc(nxt.name) + '</p><p class="then-sub"></p></div>';
    }
    body.innerHTML = '<div class="next-layout"><div class="next-copy" data-start="' + esc(c.startsAt) + '">' +
      when +
      '<p class="hero-time">' + esc(c.start) + '</p>' +
      '<p class="hero-name">' + esc(c.name) + '</p>' +
      zh +
      '<div class="meta-block">' + spotsHtml(c.signedUp, c.capacity, false) + '</div>' +
      '<p class="status"></p>' +
      '<div class="approach"><span></span></div>' +
      then +
      '</div><div class="coach"><div class="coach-photo">' + coachFace(c) + '</div>' + coachCaption(c) + '</div></div>';
    paintCountdown();
  }

  function paintCountdown() {
    var now = nowDate().getTime();
    var main = document.querySelector('#next-body .next-copy');
    if (main) {
      var start = Date.parse(main.dataset.start || '');
      var status = main.querySelector('.status');
      var fill = main.querySelector('.approach > span');
      if (status && start) status.textContent = startsInText(start, now);
      if (fill && start) fill.style.width = approachPct(start, now) + '%';
    }
    var then = document.querySelector('#next-body .then');
    if (then) {
      var sub = then.querySelector('.then-sub');
      var tStart = Date.parse(then.dataset.start || '');
      if (sub && tStart) sub.textContent = startsInText(tStart, now);
    }
    document.querySelectorAll('.event-count').forEach(function (el) {
      el.textContent = eventCountdown(el.dataset.date || '');
    });
  }

  function classRow(c) {
    var past = Date.parse(c.endsAt) <= nowDate().getTime();
    var zh = c.nameZh ? '<p class="what-zh">' + esc(c.nameZh) + '</p>' : '';
    return '<div class="row' + (past ? ' past' : '') + '" data-end="' + esc(c.endsAt) + '">' +
      '<div class="when"><div class="when-time">' + esc(c.start) + '</div><div class="when-dur">' + esc(c.durationMin) + ' min</div></div>' +
      '<div class="what"><p class="what-en">' + esc(c.name) + '</p>' + zh + '</div>' +
      spotsHtml(c.signedUp, c.capacity, true) + '</div>';
  }

  function renderWeek(fade) {
    var data = state.data;
    var days = document.getElementById('week-days');
    var rows = document.getElementById('week-rows');
    if (!data || !data.week) return;
    var today = todayIndex(data.week);
    var html = '';
    data.week.forEach(function (day, i) {
      var cls = 'day' + (i === today ? ' on today' : '');
      html += '<div class="' + cls + '"><div class="day-letter">' + esc(day.letter) + '</div>' +
        '<div class="bubble">' + esc(day.dayNum) + '</div>' +
        '<div class="day-zh">' + esc(day.letterZh) + '</div></div>';
    });
    days.innerHTML = html;
    var paint = function () {
      var day = data.week[today];
      var todayClasses = visibleClasses(day || { classes: [], isToday: true }).slice(0, 3);
      rows.innerHTML = todayClasses.length
        ? '<div class="class-list">' + todayClasses.map(classRow).join('') + '</div>'
        : '<div class="empty"><p class="empty-title">No classes</p><p class="empty-sub">\u9019\u4e00\u5929\u6c92\u6709\u8ab2\u7a0b</p></div>';
    };
    if (fade) {
      rows.style.opacity = '0';
      setTimeout(function () { paint(); rows.style.opacity = '1'; }, 280);
    } else {
      rows.style.opacity = '1';
      paint();
    }
  }

  function sessionLine(s) {
    var md = monthDay(s.date);
    var mon = md.mon ? md.mon.charAt(0) + md.mon.slice(1).toLowerCase() : '';
    var when = new Date(String(s.date).slice(0, 10) + 'T12:00:00+08:00');
    var wd = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'short' }).format(when);
    var bit = wd + ' ' + md.day + ' ' + mon;
    if (s.style) bit += ' \u00b7 ' + s.style;
    if (s.time) bit += ' \u00b7 ' + s.time;
    return bit;
  }

  function eventRange(ev) {
    var dates = [ev.date];
    (ev.sessions || []).forEach(function (s) { if (s.date) dates.push(s.date); });
    if (ev.endDate) dates.push(ev.endDate);
    dates = dates.filter(Boolean).sort();
    var start = monthDay(dates[0] || ev.date);
    var end = monthDay(dates[dates.length - 1] || ev.date);
    if (!dates.length || dates[0] === dates[dates.length - 1]) {
      return { num: start.day, mon: start.mon, range: false };
    }
    return {
      num: start.day + '\u2013' + end.day,
      mon: start.mon === end.mon ? start.mon : (start.mon + '\u2013' + end.mon),
      range: true
    };
  }

  function eventCountdown(dateStr) {
    var start = Date.parse(String(dateStr).slice(0, 10) + 'T00:00:00+08:00');
    if (!start) return '';
    var days = Math.round((start - nowDate().getTime()) / 86400000);
    if (days <= 0) return 'Today \u00b7 \u4eca\u5929';
    if (days === 1) return 'Tomorrow \u00b7 \u660e\u5929';
    return 'in ' + days + ' days \u00b7 \u9084\u6709' + days + '\u5929';
  }

  function eventCard(ev) {
    var range = eventRange(ev);
    var zh = ev.nameZh ? '<p class="what-zh">' + esc(ev.nameZh) + '</p>' : '';
    var sessions = (ev.sessions || []).map(function (s) {
      return '<p class="event-session">' + esc(sessionLine(s)) + '</p>';
    }).join('');
    var sessionsHtml = sessions ? '<div class="event-sessions">' + sessions + '</div>' : '';
    var loc = ev.location ? '<p class="what-meta">' + esc(ev.location) + '</p>' : '';
    return '<div class="row"><div class="tile"><div class="tile-num">' + esc(range.num) + '</div><div class="tile-mon">' + esc(range.mon) + '</div></div>' +
      '<div class="what"><p class="event-title what-en">' + esc(ev.name) + '</p>' + zh + loc + sessionsHtml +
      '<p class="event-count" data-date="' + esc(ev.date) + '"></p></div>' +
      '<div class="tag">' + esc(KINDS[ev.kind] || KINDS.seminar) + '</div></div>';
  }

  function renderEvents() {
    var rows = document.getElementById('event-rows');
    var list = (state.data && state.data.events) || [];
    if (!list.length) {
      rows.innerHTML = '<div class="empty"><p class="empty-title">No upcoming events</p><p class="empty-sub">\u76ee\u524d\u6c92\u6709\u5373\u5c07\u5230\u4f86\u7684\u6d3b\u52d5</p></div>';
      return;
    }
    rows.innerHTML = '<div class="class-list">' + list.slice(0, 3).map(eventCard).join('') + '</div>';
    paintCountdown();
  }

  function techCard(item, label) {
    var vid = /^[A-Za-z0-9_-]{11}$/.test(item.videoId || '') ? item.videoId : '';
    var photo = vid
      ? '<div class="tech-video"><iframe src="https://www.youtube-nocookie.com/embed/' + vid +
        '?autoplay=0&mute=1&controls=0&playsinline=1&modestbranding=1&rel=0&iv_load_policy=3' +
        '&disablekb=1&fs=0&cc_load_policy=0&hl=en&enablejsapi=1&origin=' + encodeURIComponent(location.origin) + '"' +
        ' class="yt-tech" allow="autoplay; encrypted-media" frameborder="0" tabindex="-1"></iframe>' +
        '<div class="yt-cover on" style="background-image:url(&quot;' + esc(item.image || ('https://i.ytimg.com/vi/' + vid + '/hqdefault.jpg')) + '&quot;)"></div></div>'
      : (item.image ? '<img class="tech-photo" src="' + esc(item.image) + '" alt="">' : '');
    var hasMedia = !!(vid || item.image);
    var zh = item.titleZh ? '<p class="tech-zh">' + esc(item.titleZh) + '</p>' : '';
    var desc = item.descEn || item.descZh
      ? '<p class="tech-desc">' + esc(item.descEn || '') + (item.descEn && item.descZh ? ' ' : '') + esc(item.descZh || '') + '</p>'
      : '';
    return '<article class="tech-card' + (hasMedia ? '' : ' no-photo') + '">' + photo +
      '<div class="tech-copy"><p class="tech-kicker">' + esc(label) + '</p>' +
      '<p class="tech-title">' + esc(item.titleEn || item.titleZh || '') + '</p>' +
      zh + desc + '</div></article>';
  }

  function techniqueOrder() {
    var tech = (state.data && state.data.technique) || {};
    var list = [];
    if (tech.kids) list.push('kids');
    if (tech.adults) list.push('adults');
    return list;
  }

  function techHasVideo() {
    var tech = (state.data && state.data.technique) || {};
    return techniqueOrder().some(function (k) { return tech[k] && /^[A-Za-z0-9_-]{11}$/.test(tech[k].videoId || ''); });
  }

  function techDurations() {
    var n = techniqueOrder().length;
    if (!techHasVideo()) return [CONFIG.techKidsMs, CONFIG.techAdultsMs];
    var total = CONFIG.techVideoTotalMs;
    return n >= 2 ? [total / 2, total / 2] : [total, 0];
  }

  function stopTechnique() {
    clearTimeout(state.techTimer);
    state.techTimer = 0;
    state.techArmed = false;
    ytPauseAll();
  }

  function renderTechnique(fade) {
    var box = document.getElementById('tech-body');
    if (!box) return;
    var tech = (state.data && state.data.technique) || {};
    var list = techniqueOrder();
    var who = list.indexOf(state.techWho) >= 0 ? state.techWho : (list[0] || '');
    var labels = { kids: 'Kids \u00b7 \u5152\u7ae5', adults: 'Adults \u00b7 \u6210\u4eba' };
    var html = who && tech[who]
      ? techCard(tech[who], labels[who])
      : '<div class="empty"><p class="empty-title">No technique this week</p><p class="empty-sub">\u672c\u9031\u9084\u6c92\u6709\u6280\u8853</p></div>';
    if (!fade) {
      box.classList.remove('swap');
      if (box.dataset.html !== html) { box.innerHTML = html; box.dataset.html = html; wireYouTube(box); }
      return;
    }
    box.dataset.html = html;
    setTimeout(function () { wireYouTube(box); }, 650);
    box.classList.add('swap');
    setTimeout(function () {
      box.innerHTML = html;
      requestAnimationFrame(function () {
        requestAnimationFrame(function () { box.classList.remove('swap'); });
      });
    }, 600);
  }

  function armTechnique() {
    stopTechnique();
    state.techArmed = true;
    var list = techniqueOrder();
    var dur = techDurations();
    // rotate() ticks every slideMs; skip enough ticks to reach the longer video total
    state.techHold = techHasVideo() ? Math.max(0, Math.ceil(CONFIG.techVideoTotalMs / CONFIG.slideMs) - 1) : 0;
    paintProgress.last = '';
    state.techWho = list[0] || '';
    renderTechnique(false);
    applyView();
    ytPlayAll(document.getElementById('tech-body'));
    if (list.length < 2) {
      if (pinned === 'technique' && techHasVideo()) state.techTimer = setTimeout(armTechnique, dur[0]);
      return;
    }
    state.techTimer = setTimeout(function () {
      state.techWho = list[1];
      renderTechnique(true);
      if (pinned === 'technique') {
        state.techTimer = setTimeout(armTechnique, dur[1]);
      }
    }, dur[0]);
  }


  // YouTube IFrame API: muted, captions off, play once per showing.
  var ytQueue = [];
  function ytReady(fn) {
    if (window.YT && window.YT.Player) { fn(); return; }
    ytQueue.push(fn);
    if (!document.getElementById('yt-api')) {
      var prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = function () {
        if (prev) prev();
        ytQueue.splice(0).forEach(function (f) { f(); });
      };
      var s = document.createElement('script');
      s.id = 'yt-api';
      s.src = 'https://www.youtube.com/iframe_api';
      document.head.appendChild(s);
    }
  }
  function noCaptions(p) {
    try { p.unloadModule('captions'); } catch (x) {}
    try { p.unloadModule('cc'); } catch (x) {}
    try { p.setOption('captions', 'track', {}); } catch (x) {}
    try { p.setOption('cc', 'track', {}); } catch (x) {}
  }
  function ytCover(f, on) {
    var c = f && f.parentNode && f.parentNode.querySelector('.yt-cover');
    if (c) c.classList.toggle('on', !!on);
  }
  function ytStart(f) {
    var p = f._yt;
    if (!p || !f._ready) return;
    f._firstPlay = true;
    ytCover(f, true);
    try { p.mute(); noCaptions(p); p.seekTo(0, true); p.playVideo(); } catch (x) {}
  }
  function ytPlayAll(root) {
    Array.prototype.forEach.call((root || document).querySelectorAll('iframe.yt-tech'), function (f) {
      if (f._ready) ytStart(f); else f._wantPlay = true;
    });
  }
  function ytPauseAll() {
    Array.prototype.forEach.call(document.querySelectorAll('iframe.yt-tech'), function (f) {
      f._wantPlay = false;
      f._firstPlay = false;
      ytCover(f, true);
      try { if (f._yt && f._ready) f._yt.pauseVideo(); } catch (x) {}
    });
  }
  // Each showing plays the clip once from the start. The cover (technique image or YouTube
  // thumbnail) hides YouTube's play button / pause / end screens whenever it is not PLAYING.
  function wireYouTube(root) {
    var frames = (root || document).querySelectorAll('iframe.yt-tech');
    if (!frames.length) return;
    ytReady(function () {
      Array.prototype.forEach.call(frames, function (f) {
        if (f.dataset.wired) return;
        f.dataset.wired = '1';
        if (state.view === 'technique') f._wantPlay = true;
        try {
          f._yt = new YT.Player(f, { events: {
            onReady: function (e) {
              f._ready = true;
              e.target.mute();
              noCaptions(e.target);
              [500, 1500, 3000, 5000].forEach(function (ms) { setTimeout(function () { noCaptions(e.target); }, ms); });
              if (f._wantPlay && state.view === 'technique') ytStart(f);
            },
            onApiChange: function (e) { noCaptions(e.target); },
            onStateChange: function (e) {
              var S = YT.PlayerState;
              clearTimeout(f._bufTimer);
              if (!e.target.isMuted()) e.target.mute();
              if (e.data === S.PLAYING) {
                noCaptions(e.target);
                ytCover(f, false);
              } else if (e.data === S.BUFFERING) {
                noCaptions(e.target);
                f._bufTimer = setTimeout(function () { ytCover(f, true); }, 1000);
              } else if (e.data === S.ENDED) {
                f._firstPlay = false; // play once: stay on the cover, no restart
                ytCover(f, true);
              } else {
                ytCover(f, true); // PAUSED, CUED, UNSTARTED
                if (f._firstPlay && state.view === 'technique' && (e.data === S.PAUSED || e.data === S.CUED)) {
                  e.target.playVideo(); // nudge only while the first play is starting
                }
              }
            }
          } });
        } catch (x) {}
      });
    });
  }
  function shoutFace(p) {
    return p.photo
      ? '<img class="shout-face" src="' + esc(p.photo) + '" alt="">'
      : '<span class="shout-face">' + esc((p.name || '?').charAt(0)) + '</span>';
  }

  function renderShoutouts() {
    var box = document.getElementById('shout-body');
    if (!box) return;
    var so = (state.data && state.data.shoutouts) || {};
    var bdays = (so.birthdays || []).slice(0, 6);
    var miles = (so.milestones || []).slice(0, 6);
    var DAY = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    var DAY_ZH = ['\u65e5', '\u4e00', '\u4e8c', '\u4e09', '\u56db', '\u4e94', '\u516d'];
    function col(title, items, sub) {
      if (!items.length) return '';
      return '<div class="shout-col"><h3>' + title + '</h3><div class="shout-list">' +
        items.map(function (p) {
          return '<div class="shout-item' + (p.isToday ? ' today' : '') + '">' + shoutFace(p) +
            '<div style="min-width:0"><p class="shout-name">' + esc(p.name) + '</p><p class="shout-sub">' + sub(p) + '</p></div></div>';
        }).join('') + '</div></div>';
    }
    var html = col('Birthdays this week \u00b7 \u672c\u9031\u58fd\u661f', bdays, function (p) {
      if (p.isToday) return 'Today! \u00b7 \u4eca\u5929\u751f\u65e5\u5feb\u6a02';
      var d = new Date(p.date + 'T12:00:00+08:00').getUTCDay();
      return DAY[d] + ' \u00b7 \u661f\u671f' + DAY_ZH[d];
    }) + col('Class milestones \u00b7 \u4e0a\u8ab2\u91cc\u7a0b\u7891', miles, function (p) {
      return esc(p.count) + ' classes \u00b7 ' + esc(p.count) + ' \u5802\u8ab2';
    });
    if (!html) {
      html = '<div class="empty"><p class="empty-title">No shout-outs this week</p></div>';
    } else if (!bdays.length || !miles.length) {
      html = '<div class="shout-grid" style="grid-template-columns:minmax(0,1100px)">' + html + '</div>';
    } else {
      html = '<div class="shout-grid">' + html + '</div>';
    }
    box.innerHTML = html;
  }

  function renderNews() {
    var box = document.getElementById('news-rows');
    if (!box) return;
    var list = ((state.data && state.data.news) || []).slice(0, 4);
    if (!list.length) {
      box.innerHTML = '<div class="empty"><p class="empty-title">No news</p><p class="empty-sub">\u76ee\u524d\u6c92\u6709\u6700\u65b0\u6d88\u606f</p></div>';
      return;
    }
    box.innerHTML = list.map(function (item) {
      var zh = item.messageZh && item.messageZh !== item.message ? '<p class="news-zh">' + esc(item.messageZh) + '</p>' : '';
      return '<article class="news-item"><p class="news-en">' + esc(item.message || item.messageZh || '') + '</p>' + zh + '</article>';
    }).join('');
  }

  function paintClock() {
    var el = document.getElementById('clock');
    if (el) el.textContent = parts(nowDate()).label;
  }

  function weatherSvg(kind) {
    var marks = {
      clear: '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4"/>',
      partly: '<circle cx="7.2" cy="7.2" r="2.3"/><path d="M7.2 2.6v1.5M2.6 7.2h1.5M4.1 4.1l1 1"/><path d="M9.2 18h8.2a2.9 2.9 0 0 0 .3-5.8 4.2 4.2 0 0 0-8 1.2 2.7 2.7 0 0 0-.5 4.6z"/>',
      cloud: '<path d="M7.2 18h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4A3.2 3.2 0 0 0 7.2 18z"/>',
      fog: '<path d="M7.2 12.5h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4 3.2 3.2 0 0 0-.2 5.4z"/><path d="M4 16.2h16M6 19.2h12"/>',
      drizzle: '<path d="M7.2 14h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4A3.2 3.2 0 0 0 7.2 14z"/><path d="M8.5 16.4 7.6 18.6M12.2 16.4 11.3 18.6M15.9 16.4 15 18.6"/>',
      rain: '<path d="M7.2 13.2h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4 3.2 3.2 0 0 0-.2 5.4z"/><path d="M8.6 15.4 7.2 19M12.2 15.4 10.8 19M15.8 15.4 14.4 19"/>',
      snow: '<path d="M7.2 13.2h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4 3.2 3.2 0 0 0-.2 5.4z"/><path d="M8.2 16.2v2.6M7 17.5h2.4M12.2 16.2v2.6M11 17.5h2.4M16.2 16.2v2.6M15 17.5h2.4"/>',
      storm: '<path d="M7.2 13.4h9.4a3.4 3.4 0 0 0 .4-6.8 5 5 0 0 0-9.6 1.4 3.2 3.2 0 0 0-.2 5.4z"/><path d="M12.6 13.2 10.2 17h2.2L10.6 21"/>'
    };
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' + (marks[kind] || marks.cloud) + '</svg>';
  }

  function weatherKind(code) {
    if (code === 0) return 'clear';
    if (code === 1 || code === 2) return 'partly';
    if (code === 3) return 'cloud';
    if (code === 45 || code === 48) return 'fog';
    if (code >= 51 && code <= 57) return 'drizzle';
    if ((code >= 61 && code <= 67) || (code >= 80 && code <= 82)) return 'rain';
    if ((code >= 71 && code <= 77) || code === 85 || code === 86) return 'snow';
    if (code >= 95) return 'storm';
    return 'cloud';
  }

  function paintWeather(data) {
    var box = document.getElementById('weather');
    var current = data && data.current;
    if (!box || !current || current.temperature_2m == null) return;
    document.getElementById('weather-icon').innerHTML = weatherSvg(weatherKind(current.weather_code));
    document.getElementById('weather-text').textContent = Math.round(current.temperature_2m) + '\u00b0';
    box.classList.add('on');
  }

  // Mat room temp / humidity / feels-like, pushed by the gym ESP32 to api/env-latest.php
  function paintMat(d) {
    var box = document.getElementById('mat');
    if (!box) return;
    var l = d && d.latest;
    if (!l || d.stale || l.temp_c == null) { box.classList.remove('on'); return; }
    var hi = l.heat_index_c != null ? Math.round(l.heat_index_c) : null;
    var t = document.getElementById('mat-text');
    t.textContent = Math.round(l.temp_c) + '\u00b0 \u00b7 ' + Math.round(l.humidity) + '%' +
      (hi != null && hi !== Math.round(l.temp_c) ? ' \u00b7 feels ' + hi + '\u00b0' : '');
    t.className = (l.temp_c > 30 || l.humidity > 75) ? 'hot' : '';
    box.classList.add('on');
  }

  function loadMat() {
    fetch('../api/env-latest.php?hours=0', { cache: 'no-store' }).then(function (res) {
      return res.json();
    }).then(paintMat).catch(function () { paintMat(null); });
  }

  function loadWeather() {
    var url = 'https://api.open-meteo.com/v1/forecast?latitude=22.6273&longitude=120.2964&current=temperature_2m,weather_code&timezone=Asia%2FTaipei';
    fetch(url, { cache: 'no-store' }).then(function (res) {
      return res.json();
    }).then(paintWeather).catch(function () {});
  }

  function paintPast() {
    var now = nowDate().getTime();
    document.querySelectorAll('#week-rows .row').forEach(function (row) {
      var end = Date.parse(row.dataset.end || '');
      if (!end) return;
      row.classList.toggle('past', end <= now);
    });
  }

  function renderAll() {
    ensureView();
    renderNext();
    renderWeek(false);
    renderEvents();
    if (state.view === 'technique' && !state.techArmed) armTechnique();
    else renderTechnique(false);
    renderShoutouts();
    renderNews();
    paintClock();
    paintDim();
    applyView();
  }

  function showOffline(on) {
    document.getElementById('offline').classList.toggle('on', !!on);
  }

  function refresh() {
    return fetch(apiUrl(), { cache: 'no-store' }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok || !data || !Array.isArray(data.week)) throw new Error('bad');
        var serverNow = Date.parse(data.now);
        if (!fakeBase && serverNow) {
          state.anchor = serverNow;
          state.anchoredAt = Date.now();
        }
        state.data = data;
        syncWeek(data);
        showOffline(false);
        renderAll();
      });
    }).catch(function () {
      showOffline(true);
    });
  }

  function onShowWeek() {
    if (!state.data || !state.data.week) {
      applyView();
      return;
    }
    renderWeek(false);
    applyView();
  }

  function rotate() {
    if (isDim()) return;
    if (pinned === 'week') {
      onShowWeek();
      return;
    }
    if (pinned) return;
    var list = activeViews();
    if (!list.length) return;
    var i = list.indexOf(state.view);
    if (state.view === 'technique' && state.techHold > 0) { state.techHold--; return; }
    if (state.view === 'technique') stopTechnique();
    state.view = list[(i + 1) % list.length];
    if (state.view === 'week') onShowWeek();
    else if (state.view === 'technique') armTechnique();
    else applyView();
  }

  function maybeReload() {
    if (fakeBase) return;
    var p = parts(new Date());
    if (p.hour !== 4 || p.minute > 1) return;
    try {
      if (localStorage.getItem('catchjj-signage-reload') === p.ymd) return;
      localStorage.setItem('catchjj-signage-reload', p.ymd);
    } catch (e) {
      return;
    }
    location.reload();
  }

  loadWeather();
  setInterval(loadWeather, 600000);
  loadMat();
  setInterval(loadMat, 60000);
  fit();
  window.addEventListener('resize', fit);
  window.addEventListener('orientationchange', fit);
  window.addEventListener('pageshow', fit);
  window.addEventListener('load', fit);
  if (window.visualViewport) visualViewport.addEventListener('resize', fit);
  requestAnimationFrame(fit);
  setTimeout(fit, 300);
  applyView();
  paintClock();
  refresh();
  setInterval(refresh, 60000);
  setInterval(function () {
    paintClock();
    paintCountdown();
    paintPast();
    paintDim();
    paintClosed();
    maybeReload();
  }, 1000);
  var rotateTimer = setInterval(rotate, CONFIG.slideMs);

  function jump(dir) {
    if (isDim()) return;
    var list = activeViews();
    if (list.length < 2) return;
    var i = list.indexOf(state.view);
    if (state.view === 'technique') stopTechnique();
    state.view = list[((i < 0 ? 0 : i) + dir + list.length) % list.length];
    pinned = '';
    clearInterval(rotateTimer);
    rotateTimer = setInterval(rotate, CONFIG.slideMs);
    paintProgress.last = '';
    if (state.view === 'week') onShowWeek();
    else if (state.view === 'technique') armTechnique();
    else applyView();
  }

  var NEXT_KEYS = { ArrowRight: 1, PageDown: 1, MediaTrackNext: 1, MediaFastForward: 1, ArrowDown: 1, ' ': 1 };
  var PREV_KEYS = { ArrowLeft: 1, PageUp: 1, MediaTrackPrevious: 1, MediaRewind: 1, ArrowUp: 1 };
  document.addEventListener('keydown', function (e) {
    var k = e.key, c = e.keyCode;
    var dir = (NEXT_KEYS[k] || c === 22 || c === 39 || c === 34 || c === 176) ? 1
      : (PREV_KEYS[k] || c === 21 || c === 37 || c === 33 || c === 177) ? -1 : 0;
    if (!dir) return;
    e.preventDefault();
    jump(dir);
  });
  document.addEventListener('click', function (e) {
    var w = window.innerWidth || 1;
    if (e.clientX < w / 3) jump(-1);
    else if (e.clientX > w * 2 / 3) jump(1);
  });
  setInterval(driftMarks, CONFIG.driftMs);
})();
</script>
</body>
</html>
