<?php
/**
 * Alternative gym-TV board. Same public data as signage/index.php (api/signage.php),
 * laid out like the front-desk calendar in admin/dash-cal.php:
 * schedule on the left, next class on the right, and a card along the bottom
 * for events, technique, shout-outs, and news.
 *
 * ?view=events|technique|shoutouts|news pins the bottom card.
 * ?now=2026-11-02T18:30 is Asia/Taipei, same as the original board.
 */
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
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: hidden;
    background: #f8f9fb;
    color: #0b3558;
    cursor: none;
    user-select: none;
    font-family: Inter, "Noto Sans TC", "PingFang TC", "Microsoft JhengHei", sans-serif;
  }
  body.dim { background: #000; }
  ::-webkit-scrollbar { width: 0; height: 0; display: none; }
  .stage {
    position: absolute;
    left: 0;
    top: 0;
    width: 1920px;
    height: 1080px;
    overflow: hidden;
    background: #f8f9fb;
    display: flex;
    flex-direction: column;
    transform-origin: top left;
  }
  .top {
    height: 80px;
    flex: none;
    background: #fff;
    border-bottom: 1px solid #e7edf3;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 14px;
    z-index: 6;
  }
  .lg {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #e6efff;
    overflow: hidden;
    flex: none;
    display: grid;
    place-items: center;
  }
  .lg img { width: 100%; height: 100%; object-fit: contain; display: block; }
  .top b { font-size: 26px; font-weight: 700; }
  .viewname { color: #476788; font-size: 22px; }
  .sp { margin-left: auto; display: flex; gap: 12px; align-items: center; }
  .chip {
    border: 1px solid #d4e0ed;
    border-radius: 8px;
    padding: 8px 14px;
    color: #476788;
    font-size: 18px;
    white-space: nowrap;
    background: #fff;
  }
  .chip.hot { color: #c2410c; border-color: #fdba74; }
  .chip.off { display: none; }
  #date { color: #476788; font-size: 20px; }
  .clk {
    font-size: 36px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.03em;
    min-width: 108px;
    text-align: right;
  }
  .board {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 14px 16px 16px;
  }
  .main {
    flex: 1;
    min-height: 0;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 700px;
    gap: 14px;
  }
  .card {
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 10px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-height: 0;
    min-width: 0;
  }
  .ch {
    padding: 16px 22px;
    border-bottom: 1px solid #e7edf3;
    font-size: 24px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
    flex: none;
  }
  .ch .r { margin-left: auto; font-size: 16px; font-weight: 400; color: #476788; }
  .list { padding: 4px 22px 18px; overflow: hidden; }
  .day { margin: 16px 0 8px; font-size: 22px; font-weight: 600; }
  .day span { color: #476788; font-weight: 400; }
  .today {
    background: #e6efff;
    color: #006bff;
    border-radius: 4px;
    padding: 3px 10px;
    font-size: 15px;
    margin-left: 8px;
    font-weight: 600;
  }
  .soon { color: #476788; font-size: 16px; font-weight: 500; margin-left: 8px; }
  .grp { border: 1px solid #d4e0ed; border-radius: 8px; overflow: hidden; }
  .empty { padding: 16px 18px; color: #476788; font-size: 20px; }
  .ev {
    display: flex;
    align-items: center;
    gap: 16px;
    border-left: 8px solid #006bff;
    padding: 12px 16px 12px 14px;
    border-bottom: 1px solid #e7edf3;
    min-width: 0;
  }
  .ev:last-child { border-bottom: 0; }
  .ev-main { min-width: 0; flex: 1; }
  .ev .n {
    font-size: 26px;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .ev .n i { font-style: normal; font-weight: 400; color: #476788; font-size: 20px; }
  .ev .t { color: #476788; font-size: 18px; margin-top: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .ev .c { margin-left: auto; text-align: right; font-size: 15px; color: #476788; flex: none; }
  .ev .c b { display: block; font-size: 26px; color: #0b3558; font-variant-numeric: tabular-nums; line-height: 1.1; }
  .ev.sel { outline: 3px solid #006bff; outline-offset: -3px; background: #f2f7ff; }
  .tag {
    display: inline-block;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: #006bff;
    background: #e6efff;
    border-radius: 4px;
    padding: 2px 8px;
    margin-right: 10px;
    vertical-align: 2px;
  }
  .more { padding: 8px 4px 0; color: #476788; font-size: 16px; }
  .dp { padding: 26px 32px; }
  .st { color: #006bff; font-weight: 700; font-size: 18px; letter-spacing: .02em; }
  .st.live { animation: livePulse 2.8s ease-in-out infinite; }
  @keyframes livePulse { 0%, 100% { opacity: 1; } 50% { opacity: .45; } }
  .dp h2 { font-size: 42px; line-height: 1.12; letter-spacing: -0.03em; margin: 8px 0 4px; }
  .zh { font-size: 26px; color: #476788; line-height: 1.3; }
  .m { color: #476788; font-size: 20px; line-height: 1.45; }
  .hero-time {
    margin: 12px 0 4px;
    font-size: 88px;
    line-height: .9;
    font-weight: 700;
    letter-spacing: -0.045em;
    font-variant-numeric: tabular-nums;
  }
  .cd {
    display: flex;
    align-items: baseline;
    gap: 16px;
    margin: 18px 0 8px;
    padding: 14px 18px;
    border: 1px solid #d4e0ed;
    border-radius: 8px;
  }
  .cd b {
    font-size: 72px;
    line-height: 1;
    color: #006bff;
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.03em;
  }
  .spots { margin-top: 16px; }
  .spots-line { display: flex; align-items: baseline; gap: 12px; }
  .spots-line b { font-size: 22px; }
  .spots-line span { margin-left: auto; color: #476788; font-size: 18px; font-variant-numeric: tabular-nums; }
  .spots.hot b { color: #c2410c; }
  .bar { height: 10px; border-radius: 6px; background: #e7edf3; margin-top: 8px; overflow: hidden; }
  .bar i { display: block; height: 100%; border-radius: 6px; background: #006bff; }
  .spots.hot .bar i { background: #c2410c; }
  .spots.full .bar i { background: #94a3b8; }
  .who { display: flex; align-items: center; gap: 16px; margin-top: 18px; }
  .face {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    padding: 3px;
    background: #006bff;
    flex: none;
  }
  .face img, .face span {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: grid;
    place-items: center;
    background: #e6efff;
    color: #006bff;
    font-size: 36px;
    font-weight: 700;
    border: 3px solid #fff;
  }
  .who b { display: block; font-size: 26px; }
  .who small { display: block; margin-top: 2px; color: #476788; font-size: 18px; }
  .then { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e7edf3; }
  .k {
    font-size: 14px;
    color: #476788;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
  }
  .then .line { margin-top: 4px; font-size: 24px; font-weight: 600; }
  .then .sub { margin-top: 2px; color: #006bff; font-size: 18px; font-weight: 600; }
  .band { height: 348px; flex: none; }
  .band.hide { display: none; }
  .band-body { flex: 1; min-height: 0; padding: 12px 22px 16px; overflow: hidden; }
  .segs { display: flex; gap: 8px; width: 200px; flex: none; }
  .segs i {
    flex: 1;
    height: 6px;
    border-radius: 99px;
    background: #e7edf3;
    overflow: hidden;
    display: block;
  }
  .segs i > span {
    display: block;
    height: 100%;
    width: 100%;
    background: #006bff;
    transform: scaleX(0);
    transform-origin: left center;
  }
  .segs i.done > span { transform: scaleX(1); }
  .segs i.now > span { animation: seg-fill var(--slide-ms, 15000ms) linear forwards; }
  @keyframes seg-fill { from { transform: scaleX(0); } to { transform: scaleX(1); } }
  .tile { width: 108px; flex: none; }
  .tile b { display: block; font-size: 32px; letter-spacing: -0.03em; line-height: 1; }
  .tile small { display: block; margin-top: 4px; color: #476788; font-size: 14px; font-weight: 700; letter-spacing: .12em; }
  .band .ev .n { font-size: 24px; }
  .band .ev .t { font-size: 16px; }
  .band .ev .c b { font-size: 18px; color: #006bff; }
  .techs { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; height: 100%; }
  .techs.one { grid-template-columns: 1fr; }
  .tech { display: grid; grid-template-columns: 280px minmax(0, 1fr); gap: 16px; align-items: center; min-width: 0; height: 100%; }
  .techs.one .tech { grid-template-columns: 520px minmax(0, 1fr); }
  .tech-media {
    height: 168px;
    border-radius: 8px;
    overflow: hidden;
    background: #e7edf3;
    position: relative;
  }
  .techs.one .tech-media { height: 260px; }
  .tech-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .tech-video { position: absolute; inset: 0; background: #0b3558 center / cover no-repeat; }
  .tech-video iframe {
    position: absolute;
    left: -20%;
    top: -20%;
    width: 140%;
    height: 140%;
    border: 0;
    z-index: 1;
    pointer-events: none;
  }
  .yt-cover {
    position: absolute;
    inset: 0;
    z-index: 2;
    background: #0b3558 center / cover no-repeat;
    opacity: 0;
    pointer-events: none;
  }
  .yt-cover.on { opacity: 1; }
  .tech h3 { font-size: 28px; line-height: 1.2; letter-spacing: -0.02em; margin-top: 6px; }
  .tech .zh { font-size: 20px; margin-top: 4px; }
  .tech .m { font-size: 18px; margin-top: 8px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
  .shout-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; height: 100%; }
  .shout-grid.one { grid-template-columns: 1fr; }
  .p { display: flex; align-items: center; gap: 14px; padding: 7px 0; min-width: 0; }
  .av {
    width: 56px;
    height: 56px;
    flex: none;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 22px;
    font-weight: 700;
    background: #e6efff;
    color: #006bff;
    object-fit: cover;
  }
  .p.today .av { box-shadow: 0 0 0 3px #006bff; }
  .p .who-name { min-width: 0; }
  .p b { display: block; font-size: 24px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .p small { color: #476788; font-size: 16px; }
  .news-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 32px; align-content: center; height: 100%; }
  .news { display: flex; gap: 14px; align-items: flex-start; min-width: 0; }
  .news .ic { font-size: 28px; width: 42px; flex: none; line-height: 1.2; }
  .news b { display: block; font-size: 22px; line-height: 1.3; font-weight: 600; }
  .news .m { font-size: 18px; margin-top: 4px; }
  .dim-veil {
    position: absolute;
    inset: 0;
    background: #000;
    opacity: 0;
    z-index: 4;
    pointer-events: none;
    transition: opacity 600ms linear;
  }
  .stage.dim .dim-veil { opacity: .78; }
  .stage.dim .board { opacity: 0; }
  .stage.dim .top { background: transparent; border-bottom-color: transparent; }
  .stage.dim .top b,
  .stage.dim .viewname,
  .stage.dim .chip,
  .stage.dim #date { opacity: 0; }
  .stage.dim .clk { color: #f8f9fb; }
  .lg, .clk { transition: transform 2.4s linear; }
  @media (prefers-reduced-motion: reduce) {
    .dim-veil, .lg, .clk { transition: none; }
    .segs i.now > span { animation: none; transform: scaleX(1); }
    .st.live { animation: none; }
  }
</style>
</head>
<body>
<div class="stage" id="stage">
  <header class="top">
    <div class="lg" id="mark"><img src="img/catch-mark-256.png" alt="Catch Jiu Jitsu"></div>
    <b>Catch Jiu Jitsu</b>
    <span class="viewname">· Schedule</span>
    <div class="sp">
      <span class="chip off" id="offline">Offline · retrying</span>
      <span class="chip" id="wx">Kaohsiung …</span>
      <span class="chip off" id="gym">Mat room …</span>
      <span id="date"></span>
      <span class="clk" id="clk">—</span>
    </div>
  </header>
  <div class="board">
    <div class="main">
      <section class="card">
        <div class="ch">Class schedule <span class="r" id="upd"></span></div>
        <div class="list" id="sched"></div>
      </section>
      <section class="card dp" id="detail"></section>
    </div>
    <section class="card band" id="band">
      <div class="ch"><span id="band-title">Events</span><span class="r segs" id="segs"></span></div>
      <div class="band-body" id="band-body"></div>
    </section>
  </div>
  <div class="dim-veil" id="dim-veil"></div>
</div>
<script>
(function () {
  var CONFIG = {
    slideMs: 15000,
    techVideoMs: 30000,
    dimStartHour: 23,
    dimEndHour: 6,
    reopenLeadMin: 60,
    driftMs: 180000,
    driftPx: 10,
    maxRows: 6
  };
  var BANDS = ['events', 'technique', 'shoutouts', 'news'];
  var MONTHS = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
  var WEEK_ZH = {
    Monday: '星期一', Tuesday: '星期二', Wednesday: '星期三', Thursday: '星期四',
    Friday: '星期五', Saturday: '星期六', Sunday: '星期日'
  };
  var KINDS = { competition: 'Competition', seminar: 'Seminar', open_mat: 'Open Mat' };
  var KIND_COLOR = { competition: '#006bff', seminar: '#f59e0b', open_mat: '#14b8a6' };
  var TITLES = {
    events: 'Events · 近期活動',
    technique: 'Technique of the week · 本週技術',
    shoutouts: 'Shout-outs · 恭喜',
    news: 'News · 最新消息'
  };
  var params = new URLSearchParams(location.search);
  var pinned = BANDS.indexOf(params.get('view')) >= 0 ? params.get('view') : '';
  var fakeBase = parseFake(params.get('now'));
  var openedAt = Date.now();
  var rotateTimer = 0;
  var seenBand = false;
  var coachCache = {};
  var state = {
    data: null,
    anchor: fakeBase || Date.now(),
    anchoredAt: openedAt,
    view: pinned || 'events',
    techHold: 0,
    schedSig: '',
    detailSig: ''
  };

  function parseFake(raw) {
    var m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(raw || '');
    if (!m) return 0;
    return Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4] - 8, +m[5], 0);
  }
  function nowDate() { return new Date(state.anchor + (Date.now() - state.anchoredAt)); }
  function parts(date) {
    var fmt = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Taipei', weekday: 'short', day: 'numeric', month: 'short',
      hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    });
    var bag = {};
    fmt.formatToParts(date).forEach(function (p) { bag[p.type] = p.value; });
    var ymd = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Taipei', year: 'numeric', month: '2-digit', day: '2-digit'
    }).format(date);
    return { ymd: ymd, weekday: bag.weekday, day: bag.day, month: bag.month, hour: +bag.hour, minute: +bag.minute };
  }
  function apiUrl() {
    if (!fakeBase) return '../api/signage.php';
    var p = parts(nowDate());
    return '../api/signage.php?now=' + encodeURIComponent(p.ymd + 'T' + String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0'));
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function viewSize() {
    var w = window.innerWidth, h = window.innerHeight, vv = window.visualViewport;
    if (vv && vv.width > 0 && vv.height > 0) { w = Math.min(w, vv.width); h = Math.min(h, vv.height); }
    var root = document.documentElement;
    if (root.clientWidth > 0 && root.clientHeight > 0) { w = Math.min(w, root.clientWidth); h = Math.min(h, root.clientHeight); }
    return { w: w, h: h };
  }
  function fit() {
    var box = viewSize();
    if (!box.w || !box.h) return;
    var s = Math.min(box.w / 1920, box.h / 1080);
    var x = (box.w - 1920 * s) / 2;
    var y = (box.h - 1080 * s) / 2;
    var stage = document.getElementById('stage');
    stage.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + s + ')';
  }
  function isDim() {
    var hour = parts(nowDate()).hour;
    return hour >= CONFIG.dimStartHour || hour < CONFIG.dimEndHour;
  }
  function classColor(name) {
    var n = String(name || '');
    if (/no[\s-]*gi/i.test(n)) return '#e55cff';
    if (/judo|柔道/i.test(n)) return '#f59e0b';
    if (/kid|junior|youth|兒童|幼兒|少兒/i.test(n)) return '#2fb36d';
    if (/open\s*mat|自由|wrestl|mma|mixed/i.test(n)) return '#14b8a6';
    return '#006bff';
  }
  function todayDay(data) {
    var week = (data && data.week) || [];
    for (var i = 0; i < week.length; i++) if (week[i].isToday) return week[i];
    return week[0] || null;
  }
  function liveClass(data) {
    var day = todayDay(data);
    if (!day) return null;
    var now = nowDate().getTime();
    var list = day.classes || [];
    for (var i = 0; i < list.length; i++) {
      if (Date.parse(list[i].startsAt) <= now && Date.parse(list[i].endsAt) > now) return list[i];
    }
    return null;
  }
  function closedState(data) {
    var now = nowDate().getTime();
    var day = todayDay(data);
    var classes = (day && day.classes) || [];
    for (var i = 0; i < classes.length; i++) {
      if (Date.parse(classes[i].endsAt) > now) return null;
    }
    var next = data.nextClass;
    if (!next || !next.startsAt) return { next: null };
    if ((Date.parse(next.startsAt) - now) / 60000 <= CONFIG.reopenLeadMin) return null;
    return { next: next };
  }
  function addDaysYmd(date, days) {
    return parts(new Date(date.getTime() + days * 86400000)).ymd;
  }
  function closedGreeting(next) {
    if (!next || !next.startsAt) return 'See you soon';
    var startYmd = parts(new Date(Date.parse(next.startsAt))).ymd;
    if (startYmd === addDaysYmd(nowDate(), 1)) return 'See you tomorrow · 明天見';
    var day = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'long' }).format(new Date(Date.parse(next.startsAt)));
    return 'See you ' + day + ' · ' + (WEEK_ZH[day] || '') + '見';
  }
  function fmtCd(s) {
    s = Math.max(0, Math.floor(s));
    var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(x).padStart(2, '0');
  }
  function startsInText(start, now) {
    var mins = Math.max(0, Math.round((start - now) / 60000));
    if (mins >= 2880) return 'Starts in ' + Math.round(mins / 1440) + ' days';
    if (mins >= 60) {
      var h = Math.floor(mins / 60), m = mins % 60;
      return m ? ('Starts in ' + h + ' hr ' + m + ' min') : ('Starts in ' + h + ' hr');
    }
    if (mins <= 0) return 'Starting now';
    return 'Starts in ' + mins + ' min';
  }
  function rememberCoach(c) {
    if (!c || !c.startsAt || !(c.coach || c.coachPhoto)) return;
    coachCache[c.startsAt + '|' + c.name] = {
      coach: c.coach, coachPhoto: c.coachPhoto, coachLabel: c.coachLabel, coachRank: c.coachRank
    };
  }
  function withCoach(c) {
    if (!c || c.coach || c.coachPhoto) return c;
    var extra = coachCache[c.startsAt + '|' + c.name];
    return extra ? Object.assign({}, c, extra) : c;
  }
  function focusKey(data) {
    var live = liveClass(data);
    if (live) return live.startsAt + '|' + live.name;
    var next = data && data.nextClass;
    return next ? next.startsAt + '|' + next.name : '';
  }
  function bookedBits(c) {
    var n = c.signedUp || 0;
    if (c.capacity > 0) return '<b>' + n + '/' + c.capacity + '</b>booked';
    return '<b>' + n + '</b>signed up';
  }
  function spotsBlock(c) {
    var n = c.signedUp || 0, cap = c.capacity || 0;
    if (!cap) return '<div class="spots"><div class="spots-line"><b>' + n + ' signed up</b></div></div>';
    var pct = Math.max(0, Math.min(100, Math.round(n / cap * 100)));
    var left = Math.max(0, cap - n);
    var cls = 'spots';
    var label = left + ' spots left · 剩' + left + '位';
    if (left === 0) { cls += ' full'; label = 'Full · 額滿'; }
    else if (n / cap >= 0.8) { cls += ' hot'; label = 'Almost full · 快滿了'; }
    return '<div class="' + cls + '"><div class="spots-line"><b>' + label + '</b><span>' + n + ' / ' + cap + '</span></div><div class="bar"><i style="width:' + pct + '%"></i></div></div>';
  }
  function faceHtml(c) {
    var letter = esc((c.coach || 'C').trim().charAt(0).toUpperCase() || 'C');
    if (c.coachPhoto) {
      return '<div class="face"><img src="' + esc(c.coachPhoto) + '" alt="" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'grid\'"><span style="display:none">' + letter + '</span></div>';
    }
    return '<div class="face"><span>' + letter + '</span></div>';
  }
  function whenLine(c) {
    var p = parts(new Date(Date.parse(c.startsAt)));
    var longDay = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(Date.parse(c.startsAt)));
    return longDay + '<br>' + esc(c.start) + ' – ' + esc(c.end) + (c.coach ? ' · ' + esc(c.coachLabel || ('Coach ' + c.coach)) : '');
  }

  function renderSched() {
    var data = state.data || {};
    var week = data.week || [];
    var idx = 0;
    for (var i = 0; i < week.length; i++) if (week[i].isToday) idx = i;
    var now = nowDate().getTime();
    var key = focusKey(data);
    var html = '';
    var rows = 0;
    var blocks = 0;
    for (var d = idx; d < week.length && blocks < 3 && rows < CONFIG.maxRows; d++) {
      var day = week[d];
      var upcoming = (day.classes || []).filter(function (c) { return Date.parse(c.endsAt) > now; });
      if (d !== idx && !upcoming.length) continue;
      var take = upcoming.slice(0, CONFIG.maxRows - rows);
      var more = upcoming.length - take.length;
      var label = new Date(day.date + 'T12:00:00+08:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'Asia/Taipei' });
      var mark = day.isToday ? '<span class="today">Today</span>' : (d === idx + 1 ? '<span class="soon">Tomorrow</span>' : '');
      html += '<div class="day">' + esc(day.weekday) + ' <span>' + esc(label) + '</span>' + mark + '</div>';
      if (!take.length) {
        var note = (day.classes || []).length ? 'Finished for today · 今天的課結束了' : 'No classes · 這一天沒有課';
        html += '<div class="grp"><div class="empty">' + note + '</div></div>';
        rows += 1;
      } else {
        html += '<div class="grp">' + take.map(function (c) {
          var id = c.startsAt + '|' + c.name;
          var live = Date.parse(c.startsAt) <= now && Date.parse(c.endsAt) > now;
          var tag = live ? '<span class="tag">In progress</span>' : (id === key ? '<span class="tag">Next</span>' : '');
          var zh = c.nameZh ? ' <i>' + esc(c.nameZh) + '</i>' : '';
          return '<div class="ev' + (id === key ? ' sel' : '') + '" style="border-left-color:' + classColor(c.name) + '">' +
            '<div class="ev-main"><div class="n">' + tag + esc(c.name) + zh + '</div>' +
            '<div class="t">' + esc(c.start) + ' – ' + esc(c.end) + ' · ' + esc(c.durationMin) + ' min</div></div>' +
            '<div class="c">' + bookedBits(c) + '</div></div>';
        }).join('') + '</div>';
        if (more > 0) html += '<div class="more">+' + more + ' more</div>';
        rows += take.length;
      }
      blocks++;
    }
    if (!html) html = '<div class="empty">No classes this week · 本週沒有課</div>';
    document.getElementById('sched').innerHTML = html;
    var p = parts(nowDate());
    document.getElementById('upd').textContent = 'updated ' + String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0');
  }

  function renderDetail() {
    var el = document.getElementById('detail');
    var data = state.data;
    if (!data) return;
    rememberCoach(data.nextClass);
    rememberCoach(data.followingClass);
    var closed = closedState(data);
    if (closed) {
      if (!closed.next) {
        el.innerHTML = '<div class="st">● Schedule</div><h2>No class coming up</h2><p class="m">目前沒有即將開始的課程</p>';
        return;
      }
      var later = closed.next;
      var laterWhen = parts(new Date(Date.parse(later.startsAt)));
      el.innerHTML = '<div class="st">' + esc(closedGreeting(later)) + '</div>' +
        '<p class="hero-time">' + esc(later.start) + '</p>' +
        '<h2>' + esc(later.name) + '</h2>' +
        (later.nameZh ? '<p class="zh">' + esc(later.nameZh) + '</p>' : '') +
        '<p class="m" style="margin-top:8px">' + esc(laterWhen.weekday + ' ' + laterWhen.day + ' ' + laterWhen.month) + '</p>';
      return;
    }
    var live = liveClass(data);
    var c = withCoach(live || data.nextClass);
    if (!c) {
      el.innerHTML = '<div class="st">● Schedule</div><h2>No class coming up</h2><p class="m">目前沒有即將開始的課程</p>';
      return;
    }
    var now = nowDate().getTime();
    var target = live ? Date.parse(c.endsAt) : Date.parse(c.startsAt);
    var label = live ? 'until class ends' : 'until start';
    var after = live ? data.nextClass : data.followingClass;
    var then = '';
    if (after && after.startsAt !== c.startsAt) {
      then = '<div class="then"><div class="k">Then · 接著</div><div class="line">' + esc(after.start) + ' · ' + esc(after.name) + '</div>' +
        '<div class="sub" id="then-sub" data-at="' + Date.parse(after.startsAt) + '"></div></div>';
    }
    var coach = '';
    if (c.coach || c.coachPhoto) {
      coach = '<div class="who">' + faceHtml(c) + '<div><b>' + esc(c.coachLabel || ('Coach ' + (c.coach || 'Catch'))) + '</b>' +
        (c.coachRank ? '<small>' + esc(c.coachRank) + '</small>' : '') + '</div></div>';
    }
    el.innerHTML = '<div class="st' + (live ? ' live' : '') + '">● ' + (live ? 'In progress' : 'Next class') + '</div>' +
      '<h2>' + esc(c.name) + '</h2>' +
      (c.nameZh ? '<p class="zh">' + esc(c.nameZh) + '</p>' : '') +
      '<p class="m" style="margin-top:8px">' + whenLine(c) + '</p>' +
      '<div class="cd"><b id="cd" data-at="' + target + '">' + fmtCd((target - now) / 1000) + '</b><span class="m">' + label + '</span></div>' +
      spotsBlock(c) + coach + then;
    paintCountdown();
  }

  function paintCountdown() {
    var now = nowDate().getTime();
    var cd = document.getElementById('cd');
    if (cd && cd.dataset.at) cd.textContent = fmtCd((+cd.dataset.at - now) / 1000);
    var then = document.getElementById('then-sub');
    if (then && then.dataset.at) then.textContent = startsInText(+then.dataset.at, now);
    document.querySelectorAll('.event-count').forEach(function (el) {
      el.textContent = eventCountdown(el.dataset.date || '');
    });
  }

  function monthDay(iso) {
    var bits = String(iso || '').split('-');
    if (bits.length < 3) return { day: '', mon: '' };
    return { day: String(+bits[2]), mon: MONTHS[(+bits[1] || 1) - 1] || '' };
  }
  function eventRange(ev) {
    var dates = [ev.date];
    (ev.sessions || []).forEach(function (s) { if (s.date) dates.push(s.date); });
    if (ev.endDate) dates.push(ev.endDate);
    dates = dates.filter(Boolean).sort();
    var start = monthDay(dates[0] || ev.date);
    var end = monthDay(dates[dates.length - 1] || ev.date);
    if (!dates.length || dates[0] === dates[dates.length - 1]) return { num: start.day, mon: start.mon };
    return { num: start.day + '–' + end.day, mon: start.mon === end.mon ? start.mon : (start.mon + '–' + end.mon) };
  }
  function sessionLine(s) {
    var md = monthDay(s.date);
    var mon = md.mon ? md.mon.charAt(0) + md.mon.slice(1).toLowerCase() : '';
    var when = new Date(String(s.date).slice(0, 10) + 'T12:00:00+08:00');
    var wd = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'short' }).format(when);
    var bit = wd + ' ' + md.day + ' ' + mon;
    if (s.style) bit += ' · ' + s.style;
    if (s.time) bit += ' · ' + s.time;
    return bit;
  }
  function eventCountdown(dateStr) {
    var start = Date.parse(String(dateStr).slice(0, 10) + 'T00:00:00+08:00');
    if (!start) return '';
    var days = Math.round((start - nowDate().getTime()) / 86400000);
    if (days <= 0) return 'Today';
    if (days === 1) return 'Tomorrow';
    return 'in ' + days + ' days';
  }
  function eventsHtml() {
    var list = ((state.data && state.data.events) || []).slice(0, 3);
    if (!list.length) return '<div class="empty">No upcoming events · 目前沒有即將到來的活動</div>';
    return '<div class="grp">' + list.map(function (ev) {
      var range = eventRange(ev);
      var zh = ev.nameZh ? ' <i>' + esc(ev.nameZh) + '</i>' : '';
      var meta = [];
      if (ev.location) meta.push(ev.location);
      (ev.sessions || []).slice(0, 2).forEach(function (s) { meta.push(sessionLine(s)); });
      return '<div class="ev" style="border-left-color:' + (KIND_COLOR[ev.kind] || '#006bff') + '">' +
        '<div class="tile"><b>' + esc(range.num) + '</b><small>' + esc(range.mon) + '</small></div>' +
        '<div class="ev-main"><div class="n">' + esc(ev.name) + zh + '</div><div class="t">' + esc(meta.join(' · ')) + '</div></div>' +
        '<div class="c"><b class="event-count" data-date="' + esc(ev.date) + '"></b>' + esc(KINDS[ev.kind] || 'Seminar') + '</div></div>';
    }).join('') + '</div>';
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
  function techCard(item, label, playVideo) {
    var vid = /^[A-Za-z0-9_-]{11}$/.test(item.videoId || '') ? item.videoId : '';
    var cover = item.image || (vid ? 'https://i.ytimg.com/vi/' + vid + '/hqdefault.jpg' : '');
    var media = '';
    if (playVideo && vid) {
      media = '<div class="tech-media"><div class="tech-video"><iframe src="https://www.youtube-nocookie.com/embed/' + vid +
        '?autoplay=0&mute=1&controls=0&playsinline=1&modestbranding=1&rel=0&iv_load_policy=3&disablekb=1&fs=0&cc_load_policy=0&hl=en&enablejsapi=1&origin=' +
        encodeURIComponent(location.origin) + '" class="yt-tech" allow="autoplay; encrypted-media" frameborder="0" tabindex="-1"></iframe>' +
        '<div class="yt-cover on"' + (cover ? ' style="background-image:url(\'' + esc(cover) + '\')"' : '') + '></div></div></div>';
    } else if (cover) {
      media = '<div class="tech-media"><img src="' + esc(cover) + '" alt=""></div>';
    }
    var desc = (item.descEn || item.descZh)
      ? '<p class="m">' + esc(item.descEn || '') + (item.descEn && item.descZh ? ' ' : '') + esc(item.descZh || '') + '</p>' : '';
    return '<article class="tech">' + media + '<div><div class="k">' + esc(label) + '</div><h3>' + esc(item.titleEn || item.titleZh || '') + '</h3>' +
      (item.titleZh && item.titleEn ? '<p class="zh">' + esc(item.titleZh) + '</p>' : '') + desc + '</div></article>';
  }
  function techniqueHtml() {
    var tech = (state.data && state.data.technique) || {};
    var list = techniqueOrder();
    if (!list.length) return '<div class="empty">No technique this week · 本週還沒有技術</div>';
    var labels = { kids: 'Kids · 兒童', adults: 'Adults · 成人' };
    var played = false;
    return '<div class="techs' + (list.length < 2 ? ' one' : '') + '">' + list.map(function (k) {
      var play = !played && /^[A-Za-z0-9_-]{11}$/.test(tech[k].videoId || '');
      if (play) played = true;
      return techCard(tech[k], labels[k], play);
    }).join('') + '</div>';
  }

  function shoutFace(p) {
    var letter = esc((p.name || '?').charAt(0));
    if (!p.photo) return '<span class="av">' + letter + '</span>';
    return '<img class="av" src="' + esc(p.photo) + '" alt="" onerror="this.outerHTML=\'<span class=&quot;av&quot;>' + letter + '</span>\'">';
  }
  function shoutoutsHtml() {
    var so = (state.data && state.data.shoutouts) || {};
    var bdays = (so.birthdays || []).slice(0, 3);
    var miles = (so.milestones || []).slice(0, 3);
    var DAY = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    function col(title, items, sub) {
      if (!items.length) return '';
      return '<div><div class="k">' + title + '</div>' + items.map(function (p) {
        return '<div class="p' + (p.isToday ? ' today' : '') + '">' + shoutFace(p) +
          '<div class="who-name"><b>' + esc(p.name) + '</b><small>' + sub(p) + '</small></div></div>';
      }).join('') + '</div>';
    }
    var html = col('Birthdays this week', bdays, function (p) {
      if (p.isToday) return 'Today · 今天生日';
      var d = new Date(p.date + 'T12:00:00+08:00').getUTCDay();
      return DAY[d];
    }) + col('Class milestones', miles, function (p) {
      return esc(p.count) + ' classes · ' + esc(p.count) + ' 堂課';
    });
    if (!html) return '<div class="empty">No shout-outs this week</div>';
    return '<div class="shout-grid' + ((!bdays.length || !miles.length) ? ' one' : '') + '">' + html + '</div>';
  }
  function newsHtml() {
    var list = ((state.data && state.data.news) || []).slice(0, 4);
    if (!list.length) return '<div class="empty">No news · 目前沒有最新消息</div>';
    return '<div class="news-grid">' + list.map(function (item) {
      var zh = item.messageZh && item.messageZh !== item.message ? '<p class="m">' + esc(item.messageZh) + '</p>' : '';
      return '<article class="news"><span class="ic">' + esc(item.icon || '⭐') + '</span><div><b>' +
        esc(item.message || item.messageZh || '') + '</b>' + zh + '</div></article>';
    }).join('') + '</div>';
  }
  function bandHtml() {
    if (state.view === 'technique') return techniqueHtml();
    if (state.view === 'shoutouts') return shoutoutsHtml();
    if (state.view === 'news') return newsHtml();
    return eventsHtml();
  }
  function bandViews() {
    var data = state.data || {};
    var list = [];
    if ((data.events || []).length) list.push('events');
    var tech = data.technique || {};
    if (tech.kids || tech.adults) list.push('technique');
    var so = data.shoutouts || {};
    if ((so.birthdays || []).length || (so.milestones || []).length) list.push('shoutouts');
    if ((data.news || []).length) list.push('news');
    return list;
  }
  function renderBand() {
    var band = document.getElementById('band');
    var list = bandViews();
    var show = !!(list.length || pinned);
    band.classList.toggle('hide', !show);
    if (!show) return;
    document.getElementById('band-title').textContent = TITLES[state.view] || TITLES.events;
    var box = document.getElementById('band-body');
    var html = bandHtml();
    if (box.dataset.html !== html || box.dataset.view !== state.view) {
      box.dataset.view = state.view;
      box.dataset.html = html;
      box.innerHTML = html;
      if (state.view === 'technique') { wireYouTube(box); ytPlayAll(box); }
      else ytPauseAll();
    }
    paintCountdown();
  }
  function paintProgress() {
    var bar = document.getElementById('segs');
    if (!bar) return;
    var list = bandViews();
    if (pinned && list.indexOf(state.view) < 0) list = [state.view];
    var ms = state.view === 'technique' && techHasVideo() ? CONFIG.techVideoMs : CONFIG.slideMs;
    var signature = isDim() ? 'dim' : (list.join(',') + '|' + state.view + '|' + ms);
    if (paintProgress.last === signature) return;
    paintProgress.last = signature;
    if (isDim() || list.length < 2) { bar.innerHTML = ''; return; }
    var cur = list.indexOf(state.view);
    if (cur < 0) cur = 0;
    var html = '';
    for (var i = 0; i < list.length; i++) {
      html += '<i class="' + (i < cur ? 'done' : (i === cur ? 'now' : '')) + '"><span></span></i>';
    }
    bar.style.setProperty('--slide-ms', ms + 'ms');
    bar.innerHTML = html;
  }
  function ensureBand() {
    var prev = state.view;
    if (pinned) state.view = pinned;
    else {
      var list = bandViews();
      if (!list.length) state.view = 'events';
      else if (list.indexOf(state.view) < 0) state.view = list[0];
    }
    if (state.view === 'technique' && (!seenBand || prev !== state.view)) state.techHold = techHasVideo() ? 1 : 0;
    seenBand = true;
  }
  function go(view) {
    if (state.view === 'technique' && view !== 'technique') ytPauseAll();
    state.view = view;
    if (view === 'technique') state.techHold = techHasVideo() ? 1 : 0;
    var box = document.getElementById('band-body');
    if (box) { box.dataset.html = ''; box.dataset.view = ''; }
    renderBand();
    paintProgress.last = '';
    paintProgress();
  }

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
              if (e.data === S.PLAYING) { noCaptions(e.target); ytCover(f, false); }
              else if (e.data === S.BUFFERING) {
                noCaptions(e.target);
                f._bufTimer = setTimeout(function () { ytCover(f, true); }, 1000);
              } else if (e.data === S.ENDED) { f._firstPlay = false; ytCover(f, true); }
              else {
                ytCover(f, true);
                if (f._firstPlay && state.view === 'technique' && (e.data === S.PAUSED || e.data === S.CUED)) e.target.playVideo();
              }
            }
          } });
        } catch (x2) {}
      });
    });
  }

  function paintClock() {
    var p = parts(nowDate());
    document.getElementById('clk').textContent = String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0');
    document.getElementById('date').textContent = p.weekday + ' ' + p.day + ' ' + p.month;
  }
  function driftMarks() {
    if (!isDim()) return;
    var n = CONFIG.driftPx;
    function nudge(el) {
      if (!el) return;
      el.style.transform = 'translate(' + Math.round((Math.random() * 2 - 1) * n) + 'px,' + Math.round((Math.random() * 2 - 1) * n) + 'px)';
    }
    nudge(document.getElementById('mark'));
    nudge(document.getElementById('clk'));
  }
  function paintDim() {
    var stage = document.getElementById('stage');
    var dim = isDim();
    var was = stage.classList.contains('dim');
    stage.classList.toggle('dim', dim);
    document.body.classList.toggle('dim', dim);
    if (dim && !was) { driftMarks(); ytPauseAll(); paintProgress.last = ''; paintProgress(); }
    if (!dim && was) {
      var mark = document.getElementById('mark');
      var clock = document.getElementById('clk');
      if (mark) mark.style.transform = '';
      if (clock) clock.style.transform = '';
      paintProgress.last = '';
      paintProgress();
      if (state.view === 'technique') ytPlayAll(document.getElementById('band-body'));
    }
  }
  var WX = { 0: '☀', 1: '🌤', 2: '⛅', 3: '☁', 45: '🌫', 48: '🌫', 51: '🌦', 53: '🌦', 55: '🌦', 61: '🌧', 63: '🌧', 65: '🌧', 80: '🌦', 81: '🌧', 82: '⛈', 95: '⛈', 96: '⛈', 99: '⛈' };
  function loadWeather() {
    fetch('https://api.open-meteo.com/v1/forecast?latitude=22.6273&longitude=120.3014&current=temperature_2m,weather_code&timezone=Asia%2FTaipei', { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var c = j && j.current;
        if (!c || c.temperature_2m == null) return;
        document.getElementById('wx').textContent = (WX[c.weather_code] || '🌡') + ' ' + Math.round(c.temperature_2m) + '° Kaohsiung';
      }).catch(function () {});
  }
  function loadMat() {
    var g = document.getElementById('gym');
    fetch('../api/env-latest.php?hours=0', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      var l = j && j.latest;
      if (!l || j.stale || l.temp_c == null) { g.classList.add('off'); return; }
      var hi = l.heat_index_c != null ? Math.round(l.heat_index_c) : null;
      g.classList.remove('off');
      g.classList.toggle('hot', l.temp_c > 30 || l.humidity > 75);
      g.textContent = '🌡 Mat room ' + Math.round(l.temp_c) + '° · 💧 ' + Math.round(l.humidity) + '%' + (hi != null ? ' · feels ' + hi + '°' : '');
    }).catch(function () { g.classList.add('off'); });
  }
  function scheduleSig() {
    var data = state.data || {};
    var live = liveClass(data);
    var next = data.nextClass;
    var day = todayDay(data);
    var left = 0;
    var now = nowDate().getTime();
    if (day) (day.classes || []).forEach(function (c) { if (Date.parse(c.endsAt) > now) left++; });
    return (live ? live.startsAt : '') + '|' + (next ? next.startsAt : '') + '|' + left;
  }
  function detailSig() {
    var data = state.data || {};
    var live = liveClass(data);
    var closed = closedState(data);
    return (live ? 'L' + live.startsAt : '') + (closed ? 'C' : 'O') + ((data.nextClass && data.nextClass.startsAt) || '');
  }
  function renderAll() {
    ensureBand();
    state.schedSig = scheduleSig();
    state.detailSig = detailSig();
    renderSched();
    renderDetail();
    renderBand();
    paintClock();
    paintDim();
    paintProgress();
  }
  function refresh() {
    return fetch(apiUrl(), { cache: 'no-store' }).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok || !data || !Array.isArray(data.week)) throw new Error('bad');
        var serverNow = Date.parse(data.now);
        if (!fakeBase && serverNow) { state.anchor = serverNow; state.anchoredAt = Date.now(); }
        state.data = data;
        document.getElementById('offline').classList.add('off');
        renderAll();
      });
    }).catch(function () {
      document.getElementById('offline').classList.remove('off');
    });
  }
  function rotate() {
    if (isDim() || pinned) return;
    var list = bandViews();
    if (list.length < 2) return;
    if (state.view === 'technique' && state.techHold > 0) { state.techHold--; return; }
    var i = list.indexOf(state.view);
    go(list[(i + 1) % list.length]);
  }
  function jump(dir) {
    if (isDim()) return;
    var list = bandViews();
    if (list.length < 2) return;
    var i = list.indexOf(state.view);
    pinned = '';
    clearInterval(rotateTimer);
    rotateTimer = setInterval(rotate, CONFIG.slideMs);
    go(list[((i < 0 ? 0 : i) + dir + list.length) % list.length]);
  }
  function maybeReload() {
    if (fakeBase) return;
    var p = parts(new Date());
    if (p.hour !== 4 || p.minute > 1) return;
    try {
      if (localStorage.getItem('catchjj-signage2-reload') === p.ymd) return;
      localStorage.setItem('catchjj-signage2-reload', p.ymd);
    } catch (e) { return; }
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
  paintClock();
  renderDetail();
  refresh();
  setInterval(refresh, 60000);
  setInterval(function () {
    paintClock();
    paintCountdown();
    paintDim();
    maybeReload();
    if (!state.data) return;
    var ss = scheduleSig();
    if (ss !== state.schedSig) { state.schedSig = ss; renderSched(); }
    var ds = detailSig();
    if (ds !== state.detailSig) { state.detailSig = ds; renderDetail(); }
  }, 1000);
  setInterval(driftMarks, CONFIG.driftMs);
  rotateTimer = setInterval(rotate, CONFIG.slideMs);
  var NEXT_KEYS = { ArrowRight: 1, PageDown: 1, MediaTrackNext: 1, MediaFastForward: 1, ArrowDown: 1, ' ': 1 };
  var PREV_KEYS = { ArrowLeft: 1, PageUp: 1, MediaTrackPrevious: 1, MediaRewind: 1, ArrowUp: 1 };
  document.addEventListener('keydown', function (e) {
    var dir = NEXT_KEYS[e.key] ? 1 : (PREV_KEYS[e.key] ? -1 : 0);
    if (!dir) return;
    e.preventDefault();
    jump(dir);
  });
  document.addEventListener('click', function (e) {
    var w = window.innerWidth || 1;
    if (e.clientX < w / 3) jump(-1);
    else if (e.clientX > w * 2 / 3) jump(1);
  });
})();
</script>
</body>
</html>
