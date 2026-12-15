<?php
/**
 * Gym TV: muted YouTube playlist with a next-class plate and a rotating banner.
 * Same public feed as signage/index.php. ?list= overrides the playlist.
 * ?now=2026-11-02T18:30 is Asia/Taipei, same as the other boards.
 */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$videoSignDefault = 'https://youtube.com/playlist?list=PLGaqPZr5HxWM&si=J8IOT_pzOzUDWQk4';
$videoSignRaw = isset($_GET['list']) ? (string) $_GET['list'] : $videoSignDefault;

function video_sign_playlist(string $raw): string
{
    $raw = trim($raw);
    if (preg_match('/[?&]list=([A-Za-z0-9_-]+)/', $raw, $m)) {
        return $m[1];
    }
    if (preg_match('/^[A-Za-z0-9_-]{8,}$/', $raw)) {
        return $raw;
    }
    return '';
}

$videoSignList = video_sign_playlist($videoSignRaw);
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
    position: fixed; inset: 0; overflow: hidden; background: #000; color: #fff;
    cursor: none; user-select: none;
    font-family: Inter, "Noto Sans TC", "PingFang TC", "Microsoft JhengHei", sans-serif;
  }
  .stage {
    position: absolute; left: 0; top: 0; width: 1920px; height: 1080px;
    overflow: hidden; background: #0b0d12; transform-origin: top left;
  }
  .player {
    position: absolute; left: -15%; top: -15%; width: 130%; height: 130%;
    z-index: 0; pointer-events: none;
  }
  .player iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
  .shield { position: absolute; inset: 0; z-index: 1; }
  .top {
    position: absolute; left: 40px; right: 40px; top: 32px; z-index: 3;
    display: flex; align-items: center; gap: 12px;
  }
  .lg { width: 52px; height: 52px; border-radius: 50%; overflow: hidden; background: #fff; flex: none; box-shadow: 0 8px 24px rgba(0,0,0,.35); }
  .lg img { width: 100%; height: 100%; object-fit: contain; display: block; }
  .clk {
    margin-left: auto; font-size: 32px; font-weight: 700; font-variant-numeric: tabular-nums;
    letter-spacing: -0.03em; background: rgba(8,10,14,.72); border-radius: 999px; padding: 8px 16px;
  }
  .chip {
    background: rgba(8, 10, 14, .72); border-radius: 999px; padding: 8px 14px;
    font-size: 18px; color: #fff;
  }
  .chip.off { display: none; }
  .chip.hot { color: #fdba74; }
  .plate {
    position: absolute; z-index: 3; background: rgba(8, 10, 14, .82);
    border-radius: 16px; box-shadow: 0 16px 40px rgba(0,0,0,.4);
  }
  .class { right: 40px; bottom: 40px; width: 560px; padding: 22px 26px 20px; }
  .k { font-size: 14px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #93c5fd; }
  .k.live { color: #86efac; }
  .class h2 { font-size: 36px; line-height: 1.12; letter-spacing: -0.03em; margin-top: 6px; }
  .zh { margin-top: 2px; font-size: 22px; color: #cbd5e1; }
  .cd { margin-top: 8px; font-size: 92px; font-weight: 700; letter-spacing: -0.045em; line-height: .9; font-variant-numeric: tabular-nums; }
  .foot { display: flex; align-items: center; gap: 12px; margin-top: 14px; min-width: 0; }
  .class .meta { margin-top: 8px; font-size: 20px; color: #e2e8f0; }
  .foot .meta { margin-top: 0; font-size: 18px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
  .face { width: 44px; height: 44px; border-radius: 50%; overflow: hidden; background: #1e293b; flex: none; display: grid; place-items: center; font-size: 18px; font-weight: 700; margin-left: auto; }
  .face img { width: 100%; height: 100%; object-fit: cover; }
  .banner { left: 40px; bottom: 40px; width: max-content; max-width: 620px; padding: 16px 20px 14px; }
  .banner h3 { font-size: 28px; line-height: 1.2; letter-spacing: -0.02em; margin-top: 4px; }
  .banner .sub { margin-top: 2px; font-size: 18px; color: #cbd5e1; }
  .seg { margin: 12px -20px -14px; height: 3px; background: rgba(255,255,255,.18); overflow: hidden; border-radius: 0 0 16px 16px; }
  .seg i { display: block; height: 100%; width: 100%; background: #fff; transform: scaleX(0); transform-origin: left center; animation: seg 15s linear forwards; }
  @keyframes seg { to { transform: scaleX(1); } }
  .dim-veil { position: absolute; inset: 0; background: #000; opacity: 0; z-index: 4; pointer-events: none; transition: opacity .6s linear; }
  .stage.dim .dim-veil { opacity: .88; }
  .stage.dim .player, .stage.dim .class, .stage.dim .banner, .stage.dim .chip { opacity: 0; }
  .stage.dim .top { z-index: 6; }
  .lg, .clk { transition: transform 2.4s linear; }
  @media (prefers-reduced-motion: reduce) {
    .dim-veil, .lg, .clk { transition: none; }
    .seg i { animation: none; transform: scaleX(1); }
  }
</style>
</head>
<body>
<div class="stage" id="stage">
  <div class="player"><div id="player"></div></div>
  <div class="shield"></div>
  <header class="top">
    <div class="lg" id="mark"><img src="img/catch-mark-256.png" alt="Catch Jiu Jitsu"></div>
    <span class="chip off" id="wx"></span>
    <span class="chip off" id="gym"></span>
    <span class="clk" id="clk">—</span>
  </header>
  <section class="plate banner" id="banner" hidden></section>
  <section class="plate class" id="class"></section>
  <div class="dim-veil"></div>
</div>
<script>
(function () {
  var LIST = <?= json_encode($videoSignList) ?>;
  var CONFIG = { slideMs: 15000, dimStartHour: 23, dimEndHour: 6, reopenLeadMin: 60, driftMs: 180000, driftPx: 10 };
  var WEEK_ZH = { Monday: '星期一', Tuesday: '星期二', Wednesday: '星期三', Thursday: '星期四', Friday: '星期五', Saturday: '星期六', Sunday: '星期日' };
  var params = new URLSearchParams(location.search);
  var fakeBase = parseFake(params.get('now'));
  var openedAt = Date.now();
  var player = null;
  var coachCache = {};
  var bannerItems = [];
  var bannerAt = 0;
  var state = { data: null, anchor: fakeBase || Date.now(), anchoredAt: openedAt, classSig: '' };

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
    return { weekday: bag.weekday, day: bag.day, month: bag.month, hour: +bag.hour, minute: +bag.minute,
      ymd: new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Taipei', year: 'numeric', month: '2-digit', day: '2-digit' }).format(date) };
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function fit() {
    var w = window.innerWidth, h = window.innerHeight;
    var s = Math.min(w / 1920, h / 1080);
    document.getElementById('stage').style.transform = 'translate(' + ((w - 1920 * s) / 2) + 'px,' + ((h - 1080 * s) / 2) + 'px) scale(' + s + ')';
  }
  function isDim() {
    var hour = parts(nowDate()).hour;
    return hour >= CONFIG.dimStartHour || hour < CONFIG.dimEndHour;
  }
  function apiUrl() {
    if (!fakeBase) return '../api/signage.php';
    var p = parts(nowDate());
    return '../api/signage.php?now=' + encodeURIComponent(p.ymd + 'T' + String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0'));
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
    for (var i = 0; i < classes.length; i++) if (Date.parse(classes[i].endsAt) > now) return null;
    var next = data.nextClass;
    if (!next || !next.startsAt) return { next: null };
    if ((Date.parse(next.startsAt) - now) / 60000 <= CONFIG.reopenLeadMin) return null;
    return { next: next };
  }
  function fmtCd(s) {
    s = Math.max(0, Math.floor(s));
    var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return (h ? h + ':' + String(m).padStart(2, '0') : String(m).padStart(2, '0')) + ':' + String(x).padStart(2, '0');
  }
  function rememberCoach(c) {
    if (!c || !c.startsAt || !(c.coach || c.coachPhoto)) return;
    coachCache[c.startsAt + '|' + c.name] = c;
  }
  function withCoach(c) {
    if (!c || c.coach || c.coachPhoto) return c;
    return Object.assign({}, c, coachCache[c.startsAt + '|' + c.name] || {});
  }
  function spotsLine(c) {
    var n = c.signedUp || 0, cap = c.capacity || 0;
    if (!cap) return n + ' signed up';
    var left = Math.max(0, cap - n);
    if (left === 0) return 'Full · 額滿 · ' + n + '/' + cap;
    return left + ' spots left · ' + n + '/' + cap;
  }
  function faceHtml(c) {
    var letter = esc((c.coach || 'C').trim().charAt(0).toUpperCase() || 'C');
    if (!c.coachPhoto) return '<div class="face"><span>' + letter + '</span></div>';
    return '<div class="face"><img src="' + esc(c.coachPhoto) + '" alt=""></div>';
  }

  function renderClass() {
    var el = document.getElementById('class');
    var data = state.data;
    if (!data) { el.innerHTML = '<div class="k">Schedule</div><h2>Loading…</h2>'; return; }
    rememberCoach(data.nextClass);
    rememberCoach(data.followingClass);
    var closed = closedState(data);
    var live = liveClass(data);
    var c = withCoach(live || (closed ? closed.next : data.nextClass));
    var sig = (live ? 'L' : closed ? 'C' : 'N') + ((c && c.startsAt) || '') + ((c && c.name) || '') + ((c && c.signedUp) || '');
    if (sig === state.classSig) return;
    state.classSig = sig;
    if (!c) {
      el.innerHTML = '<div class="k">Schedule</div><h2>No class coming up</h2><p class="zh">目前沒有即將開始的課程</p>';
      return;
    }
    if (closed) {
      var when = parts(new Date(Date.parse(c.startsAt)));
      var tomorrow = parts(new Date(nowDate().getTime() + 86400000)).ymd;
      var greet = 'See you soon';
      if (when.ymd === tomorrow) greet = 'See you tomorrow · 明天見';
      else {
        var day = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Taipei', weekday: 'long' }).format(new Date(Date.parse(c.startsAt)));
        greet = 'See you ' + day + ' · ' + (WEEK_ZH[day] || '') + '見';
      }
      el.innerHTML = '<div class="k">' + esc(greet) + '</div><div class="cd">' + esc(c.start) + '</div><h2>' + esc(c.name) + '</h2>' +
        (c.nameZh ? '<p class="zh">' + esc(c.nameZh) + '</p>' : '') +
        '<p class="meta">' + esc(when.weekday + ' ' + when.day + ' ' + when.month) + '</p>';
      return;
    }
    var target = live ? Date.parse(c.endsAt) : Date.parse(c.startsAt);
    var who = (c.coach || c.coachPhoto) ? faceHtml(c) : '';
    var coachName = c.coach ? (c.coachLabel || ('Coach ' + c.coach)) : '';
    el.innerHTML = '<div class="k' + (live ? ' live' : '') + '">' + (live ? 'In progress' : 'Next class') + '</div><h2>' + esc(c.name) + '</h2>' +
      (c.nameZh ? '<p class="zh">' + esc(c.nameZh) + '</p>' : '') +
      '<div class="cd" id="cd" data-at="' + target + '">' + fmtCd((target - nowDate().getTime()) / 1000) + '</div>' +
      '<div class="foot">' +
        '<span class="meta">' + esc(c.start) + '–' + esc(c.end) + ' · ' + esc(spotsLine(c)) + (coachName ? ' · ' + esc(coachName) : '') + '</span>' +
        who + '</div>';
  }
  function paintCountdown() {
    var cd = document.getElementById('cd');
    if (cd && cd.dataset.at) cd.textContent = fmtCd((+cd.dataset.at - nowDate().getTime()) / 1000);
  }

  function eventWhen(ev) {
    var start = Date.parse(String(ev.date).slice(0, 10) + 'T00:00:00+08:00');
    if (!start) return ev.location || '';
    var days = Math.round((start - nowDate().getTime()) / 86400000);
    var when = days <= 0 ? 'Today' : days === 1 ? 'Tomorrow' : 'in ' + days + ' days';
    return when + (ev.location ? ' · ' + ev.location : '');
  }
  function buildBanners() {
    var data = state.data || {};
    var items = [];
    (data.events || []).slice(0, 3).forEach(function (ev) {
      items.push({ k: ev.kind === 'competition' ? 'Competition' : 'Event', title: ev.name, sub: eventWhen(ev) });
    });
    (data.news || []).slice(0, 2).forEach(function (n) {
      items.push({ k: 'News', title: n.message || n.messageZh || '', sub: n.message && n.messageZh && n.messageZh !== n.message ? n.messageZh : '' });
    });
    var so = data.shoutouts || {};
    (so.birthdays || []).slice(0, 2).forEach(function (p) {
      items.push({ k: 'Birthday', title: p.name, sub: p.isToday ? 'Today · 今天生日' : 'This week' });
    });
    (so.milestones || []).slice(0, 2).forEach(function (p) {
      items.push({ k: 'Milestone', title: p.name, sub: p.count + ' classes' });
    });
    return items.filter(function (it) { return it.title; });
  }
  function showBanner(reset) {
    var el = document.getElementById('banner');
    bannerItems = buildBanners();
    if (!bannerItems.length) { el.hidden = true; el.innerHTML = ''; return; }
    if (reset || bannerAt >= bannerItems.length) bannerAt = 0;
    var it = bannerItems[bannerAt];
    el.hidden = false;
    el.innerHTML = '<div class="k">' + esc(it.k) + '</div><h3>' + esc(it.title) + '</h3>' +
      (it.sub ? '<p class="sub">' + esc(it.sub) + '</p>' : '') + '<div class="seg"><i></i></div>';
  }

  function paintClock() {
    var p = parts(nowDate());
    document.getElementById('clk').textContent = String(p.hour).padStart(2, '0') + ':' + String(p.minute).padStart(2, '0');
  }
  function drift() {
    if (!isDim()) return;
    var n = CONFIG.driftPx;
    [document.getElementById('mark'), document.getElementById('clk')].forEach(function (el) {
      if (!el) return;
      el.style.transform = 'translate(' + Math.round((Math.random() * 2 - 1) * n) + 'px,' + Math.round((Math.random() * 2 - 1) * n) + 'px)';
    });
  }
  function setPlay(on) {
    if (!player || !player.playVideo) return;
    try { if (on) { player.mute(); player.playVideo(); } else player.pauseVideo(); } catch (e) {}
  }
  function paintDim() {
    var stage = document.getElementById('stage');
    var dim = isDim();
    var was = stage.classList.contains('dim');
    stage.classList.toggle('dim', dim);
    if (dim && !was) { drift(); setPlay(false); }
    if (!dim && was) {
      document.getElementById('mark').style.transform = '';
      document.getElementById('clk').style.transform = '';
      setPlay(true);
    }
  }
  function kickPlaylist() {
    if (!player || !player.getPlayerState || isDim() || !window.YT) return;
    var S = YT.PlayerState, st;
    try { st = player.getPlayerState(); } catch (e) { return; }
    if (st === S.PLAYING || st === S.BUFFERING) return;
    try {
      var pl = player.getPlaylist() || [];
      var i = player.getPlaylistIndex();
      if (st === S.ENDED && pl.length && i >= pl.length - 1) player.playVideoAt(0);
      else if (st === S.ENDED) player.nextVideo();
      else { player.mute(); player.playVideo(); }
    } catch (e2) {}
  }

  var WX = { 0: '☀', 1: '🌤', 2: '⛅', 3: '☁', 45: '🌫', 48: '🌫', 51: '🌦', 61: '🌧', 80: '🌦', 95: '⛈' };
  function loadWeather() {
    fetch('https://api.open-meteo.com/v1/forecast?latitude=22.6273&longitude=120.3014&current=temperature_2m,weather_code&timezone=Asia%2FTaipei', { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var c = j && j.current;
        if (!c || c.temperature_2m == null) return;
        var el = document.getElementById('wx');
        el.classList.remove('off');
        el.textContent = (WX[c.weather_code] || '🌡') + ' ' + Math.round(c.temperature_2m) + '°';
      }).catch(function () {});
  }
  function loadMat() {
    var g = document.getElementById('gym');
    fetch('../api/env-latest.php?hours=0', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      var l = j && j.latest;
      if (!l || j.stale || l.temp_c == null) { g.classList.add('off'); return; }
      g.classList.remove('off');
      g.classList.toggle('hot', l.temp_c > 30 || l.humidity > 75);
      g.textContent = 'Mat ' + Math.round(l.temp_c) + '° · ' + Math.round(l.humidity) + '%';
    }).catch(function () { g.classList.add('off'); });
  }
  function refresh() {
    fetch(apiUrl(), { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (data) {
      if (!data || !Array.isArray(data.week)) throw new Error('bad');
      var serverNow = Date.parse(data.now);
      if (!fakeBase && serverNow) { state.anchor = serverNow; state.anchoredAt = Date.now(); }
      state.data = data;
      state.classSig = '';
      renderClass();
      showBanner(bannerItems.length === 0);
    }).catch(function () {
      if (!state.data) document.getElementById('class').innerHTML = '<div class="k">Schedule</div><h2>Waiting for the schedule</h2>';
    });
  }

  function noCaptions(p) {
    try { p.unloadModule('captions'); } catch (x) {}
    try { p.unloadModule('cc'); } catch (x) {}
    try { p.setOption('captions', 'track', {}); } catch (x) {}
    try { p.setOption('cc', 'track', {}); } catch (x) {}
  }
  window.onYouTubeIframeAPIReady = function () {
    if (!LIST) return;
    player = new YT.Player('player', {
      playerVars: {
        listType: 'playlist', list: LIST, autoplay: 1, mute: 1, controls: 0, playsinline: 1,
        modestbranding: 1, rel: 0, disablekb: 1, fs: 0, iv_load_policy: 3, cc_load_policy: 0,
        loop: 1, origin: location.origin
      },
      events: {
        onReady: function (e) {
          e.target.mute();
          noCaptions(e.target);
          [500, 1500, 3000, 5000].forEach(function (ms) { setTimeout(function () { noCaptions(e.target); }, ms); });
          if (!isDim()) e.target.playVideo(); else e.target.pauseVideo();
        },
        onApiChange: function (e) { noCaptions(e.target); },
        onStateChange: function (e) {
          noCaptions(e.target);
          if (e.data === YT.PlayerState.PLAYING) {
            [200, 800, 2000].forEach(function (ms) { setTimeout(function () { noCaptions(e.target); }, ms); });
          }
          if (e.data !== YT.PlayerState.ENDED || isDim()) return;
          var pl = [], i = 0;
          try { pl = e.target.getPlaylist() || []; i = e.target.getPlaylistIndex(); } catch (err) {}
          setTimeout(function () {
            try {
              if (e.target.getPlayerState() !== YT.PlayerState.ENDED) return;
              if (pl.length && i >= pl.length - 1) e.target.playVideoAt(0);
              else e.target.nextVideo();
            } catch (err2) {}
          }, 600);
        }
      }
    });
  };
  if (LIST) {
    var s = document.createElement('script');
    s.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(s);
  }

  fit();
  window.addEventListener('resize', fit);
  paintClock();
  renderClass();
  refresh();
  loadWeather();
  loadMat();
  setInterval(paintClock, 1000);
  setInterval(function () { paintCountdown(); paintDim(); }, 1000);
  setInterval(refresh, 60000);
  setInterval(loadWeather, 600000);
  setInterval(loadMat, 60000);
  setInterval(function () { bannerAt++; showBanner(false); }, CONFIG.slideMs);
  setInterval(kickPlaylist, 4000);
  setInterval(drift, CONFIG.driftMs);
})();
</script>
</body>
</html>
