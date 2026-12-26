<?php
require_once __DIR__ . '/config/database.php';
$basePrefix = getBaseUrlPrefix();
$matchId = (int)($_GET['match_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TV Scoreboard — Live Score Volleyball Profesional</title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800;900&family=Oswald:wght@600;700&family=Playfair+Display:wght@700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <script>window.VOLLEY_BASE = <?= json_encode($basePrefix) ?>;</script>
  <style>
    * { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0;
      width: 100%; height: 100%;
      overflow: hidden;
      font-family: 'Oswald', 'Segoe UI', Arial, sans-serif;
      background: #e9ecf2;
      color: #1e293b;
    }

    /* LED Videotron Broadcast Arena Background (matches uploaded photo) */
    .tv-canvas {
      position: relative;
      width: 100vw;
      height: 100vh;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      background:
        repeating-linear-gradient(
          -55deg,
          rgba(148, 163, 184, 0.14) 0px,
          rgba(148, 163, 184, 0.14) 2px,
          transparent 2px,
          transparent 12px
        ),
        linear-gradient(135deg, #f8fafc 0%, #dde3ee 48%, #f1f5f9 100%);
    }

    /* Bold Diagonal Red Broadcast Corners */
    .tv-corner-tl {
      position: absolute;
      top: 0; left: 0;
      width: 24vw; height: 68vh;
      background: linear-gradient(135deg, #e10613 0%, #b8000c 100%);
      clip-path: polygon(0 0, 56% 0, 0 64%);
      z-index: 1;
    }
    .tv-corner-bl {
      position: absolute;
      bottom: 0; left: 0;
      width: 26vw; height: 55vh;
      background: linear-gradient(45deg, #d90416 0%, #ef233c 100%);
      clip-path: polygon(0 28%, 42% 100%, 0 100%);
      z-index: 1;
    }
    .tv-corner-tr {
      position: absolute;
      top: 0; right: 0;
      width: 26vw; height: 60vh;
      background: linear-gradient(225deg, #e10613 0%, #c1000b 100%);
      clip-path: polygon(52% 0, 100% 0, 100% 72%);
      z-index: 1;
    }
    .tv-corner-br {
      position: absolute;
      bottom: 0; right: 0;
      width: 22vw; height: 42vh;
      background: linear-gradient(315deg, #d90416 0%, #ef233c 100%);
      clip-path: polygon(100% 25%, 100% 100%, 48% 100%);
      z-index: 1;
    }
    .tv-slash-left {
      position: absolute;
      top: 0; left: 10vw;
      width: 14vw; height: 100vh;
      background: linear-gradient(180deg, rgba(148,163,184,0.22), rgba(100,116,139,0.28));
      transform: skewX(-24deg);
      z-index: 0;
    }
    .tv-slash-right {
      position: absolute;
      top: 0; right: 12vw;
      width: 12vw; height: 100vh;
      background: linear-gradient(180deg, rgba(148,163,184,0.18), rgba(100,116,139,0.24));
      transform: skewX(-24deg);
      z-index: 0;
    }

    .tv-layer {
      position: relative;
      z-index: 5;
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: clamp(10px, 1.8vh, 22px) clamp(12px, 2vw, 32px) clamp(14px, 2.4vh, 28px);
    }

    /* 1. TOP SPONSORSHIP BAR */
    .tv-sponsor-wrap {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: clamp(50px, 8.5vh, 88px);
    }
    .tv-sponsor-strip {
      background: rgba(255, 255, 255, 0.96);
      border: 2px solid rgba(148, 163, 184, 0.35);
      border-radius: 14px;
      padding: clamp(6px, 1vh, 12px) clamp(18px, 3vw, 44px);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: clamp(16px, 3vw, 44px);
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14);
      max-width: 82vw;
      flex-wrap: wrap;
    }
    .tv-sponsor-strip img {
      height: clamp(32px, 5.5vh, 62px);
      max-width: clamp(90px, 15vw, 220px);
      object-fit: contain;
    }
    .tv-sponsor-empty {
      font-family: 'Segoe UI', Arial, sans-serif;
      font-size: clamp(11px, 1.1vw, 14px);
      font-weight: 700;
      color: #64748b;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    /* 2. TEAM A | TIMER | TEAM B HEADER BAR */
    .tv-teams-bar {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      gap: clamp(10px, 1.4vw, 22px);
      margin-top: clamp(2px, 0.8vh, 10px);
    }
    .tv-team-plate {
      position: relative;
      display: flex;
      align-items: center;
      background: linear-gradient(180deg, #334155 0%, #1e293b 55%, #0f172a 100%);
      color: #fff;
      height: clamp(46px, 7.6vh, 78px);
      border-radius: 6px;
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.35), inset 0 1px 0 rgba(255,255,255,0.22);
      border: 2px solid #94a3b8;
    }
    .tv-team-plate.left {
      justify-content: space-between;
      padding: 0 clamp(4px, 0.5vw, 8px) 0 clamp(14px, 2vw, 34px);
    }
    .tv-team-plate.right {
      justify-content: space-between;
      padding: 0 clamp(14px, 2vw, 34px) 0 clamp(4px, 0.5vw, 8px);
    }
    .tv-team-plate.serving {
      border-color: #facc15;
      box-shadow: 0 0 24px rgba(250, 204, 21, 0.55), 0 8px 20px rgba(15, 23, 42, 0.35);
    }
    .tv-team-label {
      font-family: 'Cinzel', 'Playfair Display', Georgia, serif;
      font-size: clamp(18px, 3vw, 44px);
      font-weight: 800;
      letter-spacing: 0.03em;
      text-transform: uppercase;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      text-shadow: 0 2px 6px rgba(0,0,0,0.5);
    }
    .tv-team-logo-wrap {
      width: clamp(56px, 9.6vh, 98px);
      height: clamp(56px, 9.6vh, 98px);
      border-radius: 50%;
      background: #fff;
      border: 3px solid #cbd5e1;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      flex-shrink: 0;
      box-shadow: 0 6px 16px rgba(0,0,0,0.35);
    }
    .tv-team-plate.left .tv-team-logo-wrap { margin-right: -8px; }
    .tv-team-plate.right .tv-team-logo-wrap { margin-left: -8px; }
    .tv-team-logo-wrap img {
      width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block;
    }
    .tv-logo-fallback {
      font-family: 'Oswald', sans-serif;
      font-weight: 700;
      font-size: clamp(14px, 1.8vw, 24px);
      color: #1e293b;
    }
    .tv-timer-box {
      background: linear-gradient(180deg, #3f4756 0%, #1f2937 100%);
      color: #fff;
      border: 2px solid #cbd5e1;
      border-radius: 6px;
      padding: clamp(6px, 1.2vh, 14px) clamp(14px, 2vw, 28px);
      font-size: clamp(20px, 3.2vw, 46px);
      font-weight: 700;
      letter-spacing: 0.06em;
      font-variant-numeric: tabular-nums;
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.35);
      min-width: clamp(120px, 15vw, 230px);
      text-align: center;
      line-height: 1;
    }

    /* 3. CENTER GIANT SCORES & STATS STACK (Anchored cleanly toward lower half like reference) */
    .tv-main-grid {
      display: grid;
      grid-template-columns: 1fr clamp(190px, 21vw, 330px) 1fr;
      align-items: end;
      gap: clamp(10px, 2vw, 32px);
      flex: 1;
      min-height: 0;
      padding-bottom: clamp(14px, 3.2vh, 36px);
    }
    .tv-big-score-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      position: relative;
      padding-bottom: clamp(18px, 2.8vh, 34px);
    }
    .tv-big-score {
      font-family: 'Playfair Display', Georgia, 'Times New Roman', serif;
      font-size: clamp(110px, 26vh, 300px);
      font-weight: 900;
      line-height: 0.88;
      color: #e60012;
      text-shadow:
        6px 8px 0 rgba(51, 65, 85, 0.72),
        10px 14px 28px rgba(15, 23, 42, 0.25);
      font-variant-numeric: tabular-nums;
      user-select: none;
    }
    .tv-serve-dot {
      position: absolute;
      bottom: clamp(-14px, -0.8vh, -6px);
      left: 50%;
      transform: translateX(-50%);
      background: #e60012;
      color: #fff;
      font-size: clamp(11px, 1.15vw, 15px);
      font-weight: 700;
      letter-spacing: 0.14em;
      padding: 4px 16px;
      border-radius: 999px;
      white-space: nowrap;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.28);
      opacity: 0;
      transition: opacity 0.2s;
    }
    .tv-serve-dot.show { opacity: 1; }

    /* Center Sets + VC + T-O + SUB */
    .tv-stats-stack {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: clamp(5px, 0.9vh, 10px);
      width: 100%;
    }
    .tv-sets-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: clamp(5px, 0.7vw, 10px);
      width: 74%;
      background: linear-gradient(180deg, #e2e8f0, #94a3b8);
      padding: 4px;
      border-radius: 8px;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.25);
      margin-bottom: clamp(1px, 0.4vh, 4px);
    }
    .tv-set-won-box {
      background: linear-gradient(180deg, #ff1e2d 0%, #c8000f 100%);
      color: #fff;
      border-radius: 5px;
      text-align: center;
      font-family: 'Playfair Display', Georgia, serif;
      font-size: clamp(32px, 6.2vh, 72px);
      font-weight: 900;
      line-height: 1.05;
      padding: clamp(2px, 0.5vh, 6px) 0;
      text-shadow: 0 2px 6px rgba(0,0,0,0.35);
    }
    .tv-stat-row {
      width: 100%;
      background: linear-gradient(180deg, #64748b 0%, #475569 55%, #334155 100%);
      border: 2px solid #cbd5e1;
      border-radius: 7px;
      display: grid;
      grid-template-columns: clamp(36px, 4vw, 56px) 1fr clamp(36px, 4vw, 56px);
      align-items: center;
      padding: clamp(4px, 0.8vh, 9px) clamp(8px, 1vw, 14px);
      color: #fff;
      box-shadow: 0 6px 14px rgba(15, 23, 42, 0.25);
    }
    .tv-stat-num {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: clamp(26px, 4.6vh, 54px);
      font-weight: 900;
      text-align: center;
      line-height: 1;
      text-shadow: 0 2px 4px rgba(0,0,0,0.4);
    }
    .tv-stat-label {
      text-align: center;
      line-height: 1;
    }
    .tv-stat-abbr {
      display: block;
      font-size: clamp(20px, 3.6vh, 42px);
      font-weight: 700;
      letter-spacing: 0.04em;
    }
    .tv-stat-sub {
      display: block;
      font-size: clamp(8px, 0.95vh, 11px);
      letter-spacing: 0.1em;
      opacity: 0.9;
      margin-top: 2px;
      font-family: 'Segoe UI', Arial, sans-serif;
      font-weight: 700;
    }

    /* 4. BOTTOM SET CARDS ROW */
    .tv-sets-footer {
      display: grid;
      gap: clamp(10px, 1.8vw, 28px);
      width: 100%;
      padding: 0 clamp(4px, 1vw, 18px);
    }
    .tv-set-card {
      background: rgba(255, 255, 255, 0.96);
      border-radius: 6px;
      overflow: hidden;
      border: 2px solid #cbd5e1;
      box-shadow: 0 8px 18px rgba(15, 23, 42, 0.18);
      text-align: center;
    }
    .tv-set-card.is-current {
      border-color: #facc15;
      box-shadow: 0 0 18px rgba(250, 204, 21, 0.55), 0 8px 18px rgba(15, 23, 42, 0.18);
    }
    .tv-set-card-head {
      background: linear-gradient(180deg, #ff1e2d 0%, #d90416 100%);
      color: #fff;
      font-family: 'Cinzel', Georgia, serif;
      font-size: clamp(12px, 1.6vw, 22px);
      font-weight: 800;
      padding: clamp(3px, 0.6vh, 7px) 8px;
      letter-spacing: 0.08em;
    }
    .tv-set-card-score {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: clamp(20px, 3vw, 40px);
      font-weight: 900;
      padding: clamp(5px, 1vh, 10px) 6px;
      line-height: 1;
      color: #334155;
      font-variant-numeric: tabular-nums;
    }
    .tv-set-card-score .win { color: #e60012; }
    .tv-set-card-score .dash { color: #64748b; margin: 0 6px; font-weight: 700; }

    /* Subtle Hover Controls for Operator/Admin */
    .tv-hover-controls {
      position: fixed;
      top: 12px;
      right: 12px;
      z-index: 50;
      display: flex;
      gap: 8px;
      opacity: 0;
      transition: opacity 0.25s;
    }

    /* Pink Theme for Women / Putri matches on TV Board */
    body.theme-pink .tv-corner-tl,
    body.theme-pink .tv-corner-bl,
    body.theme-pink .tv-corner-tr,
    body.theme-pink .tv-corner-br {
      background: linear-gradient(135deg, #ec4899 0%, #be185d 100%);
    }
    body.theme-pink .tv-big-score {
      color: #db2777;
      text-shadow: 6px 8px 0 rgba(131, 24, 67, 0.7), 10px 14px 28px rgba(131, 24, 67, 0.25);
    }
    body.theme-pink .tv-set-won-box,
    body.theme-pink .tv-set-card-head {
      background: linear-gradient(180deg, #ec4899 0%, #be185d 100%);
    }
    body.theme-pink .tv-set-card-score .win { color: #db2777; }
    body.theme-pink .tv-serve-dot { background: #db2777; }
    body:hover .tv-hover-controls { opacity: 1; }
    .tv-ctrl-btn {
      background: rgba(15, 23, 42, 0.78);
      color: #fff;
      text-decoration: none;
      border: 1px solid rgba(255,255,255,0.28);
      padding: 6px 12px;
      border-radius: 999px;
      font-family: 'Segoe UI', Arial, sans-serif;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
    }
    .tv-ctrl-btn:hover { background: #0f172a; }

    @media (max-width: 768px) {
      .tv-layer { padding: 8px 10px 12px; }
      .tv-sponsor-wrap { min-height: 38px; }
      .tv-sponsor-strip { padding: 5px 12px; gap: 10px; max-width: 96vw; }
      .tv-sponsor-strip img { height: 24px; }
      .tv-teams-bar { grid-template-columns: 1fr; gap: 6px; margin-top: 4px; }
      .tv-team-plate { height: 40px; }
      .tv-team-plate.left .tv-team-logo-wrap,
      .tv-team-plate.right .tv-team-logo-wrap { margin: 0; }
      .tv-team-label { font-size: 16px; }
      .tv-team-logo-wrap { width: 38px; height: 38px; }
      .tv-timer-box { justify-self: center; font-size: 18px; padding: 5px 14px; min-width: 110px; }
      .tv-main-grid { grid-template-columns: 1fr 1fr; gap: 8px; align-items: center; padding-bottom: 6px; }
      .tv-big-score-col { padding-bottom: 20px; }
      .tv-serve-dot { bottom: -2px; font-size: 10px; padding: 2px 10px; }
      .tv-stats-stack { grid-column: 1 / -1; order: 3; gap: 5px; }
      .tv-sets-row { width: 65%; padding: 3px; }
      .tv-set-won-box { font-size: 26px; }
      .tv-stat-row { padding: 4px 8px; }
      .tv-stat-num { font-size: 22px; }
      .tv-stat-abbr { font-size: 18px; }
      .tv-big-score { font-size: 58px; text-shadow: 3px 4px 0 rgba(51,65,85,0.72); }
      .tv-sets-footer { grid-template-columns: repeat(2, 1fr) !important; gap: 6px; }
      .tv-set-card-head { font-size: 11px; padding: 3px 4px; }
      .tv-set-card-score { font-size: 17px; padding: 4px 4px; }
    }
  </style>
</head>
<body>

<div class="tv-hover-controls">
  <a href="<?= $basePrefix ?>/panel/sponsors.php" target="_blank" class="tv-ctrl-btn"><i class="fa-solid fa-images"></i> Atur Sponsor</a>
  <button type="button" class="tv-ctrl-btn" onclick="toggleFullscreen()"><i class="fa-solid fa-expand"></i> Fullscreen</button>
</div>

<div class="tv-canvas">
  <div class="tv-slash-left"></div>
  <div class="tv-slash-right"></div>
  <div class="tv-corner-tl"></div>
  <div class="tv-corner-bl"></div>
  <div class="tv-corner-tr"></div>
  <div class="tv-corner-br"></div>

  <div class="tv-layer">
    <!-- 1. SPONSORSHIP BAR -->
    <div class="tv-sponsor-wrap">
      <div class="tv-sponsor-strip" id="tv-sponsor-strip">
        <span class="tv-sponsor-empty">SPACE SPONSOR — Atur di Menu Sponsor &amp; TV Board</span>
      </div>
    </div>

    <!-- 2. TEAM A | TIMER | TEAM B -->
    <div class="tv-teams-bar" id="tv-teams-bar">
      <div class="tv-team-plate left">
        <div class="tv-team-label" id="tv-name-a">TEAM A</div>
        <div class="tv-team-logo-wrap" id="tv-logo-a"><span class="tv-logo-fallback">A</span></div>
      </div>

      <div class="tv-timer-box" id="tv-timer">00:00:00</div>
      <div id="tv-rule-badge" style="display:none;position:fixed;top:clamp(14px,2vh,26px);right:clamp(16px,2vw,34px);z-index:20;padding:7px 16px;border-radius:999px;font-family:'Segoe UI',Arial,sans-serif;font-weight:900;font-size:clamp(12px,1.2vw,16px);letter-spacing:0.08em;box-shadow:0 8px 20px rgba(0,0,0,0.3);"></div>

      <div class="tv-team-plate right">
        <div class="tv-team-logo-wrap" id="tv-logo-b"><span class="tv-logo-fallback">B</span></div>
        <div class="tv-team-label" id="tv-name-b">TEAM B</div>
      </div>
    </div>

    <!-- 3. GIANT SCORES | SETS + VC + T-O + SUB -->
    <div class="tv-main-grid">
      <div class="tv-big-score-col">
        <div class="tv-big-score" id="tv-score-a">0</div>
        <div class="tv-serve-dot" id="tv-serve-a"><img src="<?= $basePrefix ?>/uploads/mikasaV200W.gif" alt="Ball" style="width:18px;height:18px;vertical-align:middle;margin-right:6px;border-radius:50%;">SERVING</div>
      </div>

      <div class="tv-stats-stack">
        <div class="tv-sets-row">
          <div class="tv-set-won-box" id="tv-sets-a">0</div>
          <div class="tv-set-won-box" id="tv-sets-b">0</div>
        </div>

        <div class="tv-stat-row">
          <div class="tv-stat-num" id="tv-vc-a">0</div>
          <div class="tv-stat-label">
            <span class="tv-stat-abbr">VC</span>
            <span class="tv-stat-sub">VIDEO CHALLENGE</span>
          </div>
          <div class="tv-stat-num" id="tv-vc-b">0</div>
        </div>

        <div class="tv-stat-row">
          <div class="tv-stat-num" id="tv-to-a">0</div>
          <div class="tv-stat-label">
            <span class="tv-stat-abbr">T-O</span>
            <span class="tv-stat-sub">TIME-OUTS</span>
          </div>
          <div class="tv-stat-num" id="tv-to-b">0</div>
        </div>

        <div class="tv-stat-row">
          <div class="tv-stat-num" id="tv-sub-a">0</div>
          <div class="tv-stat-label">
            <span class="tv-stat-abbr">SUB</span>
            <span class="tv-stat-sub">SUBSTITUTIONS</span>
          </div>
          <div class="tv-stat-num" id="tv-sub-b">0</div>
        </div>
      </div>

      <div class="tv-big-score-col">
        <div class="tv-big-score" id="tv-score-b">0</div>
        <div class="tv-serve-dot" id="tv-serve-b"><img src="<?= $basePrefix ?>/uploads/mikasaV200W.gif" alt="Ball" style="width:18px;height:18px;vertical-align:middle;margin-right:6px;border-radius:50%;">SERVING</div>
      </div>
    </div>

    <!-- 4. BOTTOM SET CARDS -->
    <div class="tv-sets-footer" id="tv-sets-footer" style="grid-template-columns: repeat(4, 1fr);"></div>
  </div>
</div>

<script>
const TARGET_MATCH_ID = <?= $matchId ?>;
let currentStartedAt = null;
let currentUpdatedAt = null;
let currentHasScore = false;
let currentMatchStatus = 'scheduled';

function esc(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function mediaUrl(path) {
  if (!path) return '';
  if (/^https?:/i.test(path)) return path;
  return window.VOLLEY_BASE + '/' + String(path).replace(/^\/+/, '');
}
function renderLogoInto(elId, path, code) {
  const el = document.getElementById(elId);
  if (!path) {
    el.innerHTML = `<span class="tv-logo-fallback">${esc((code || '?').slice(0, 4))}</span>`;
    return;
  }
  el.innerHTML = `<img src="${esc(mediaUrl(path))}" alt="${esc(code)}" onerror="this.outerHTML='<span class=&quot;tv-logo-fallback&quot;>${esc((code||'?').slice(0,4))}</span>'">`;
}

function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(() => {});
  } else {
    document.exitFullscreen().catch(() => {});
  }
}

function tickClock() {
  const el = document.getElementById('tv-timer');
  if (!currentStartedAt || !currentHasScore || currentMatchStatus === 'scheduled') {
    el.textContent = '00:00:00';
    return;
  }
  const startMs = new Date(String(currentStartedAt).replace(' ', 'T')).getTime();
  if (isNaN(startMs)) {
    el.textContent = '00:00:00';
    return;
  }
  const endMs = (currentMatchStatus === 'finished' && currentUpdatedAt)
    ? new Date(String(currentUpdatedAt).replace(' ', 'T')).getTime()
    : Date.now();
  const diffSec = Math.max(0, Math.floor(((isNaN(endMs) ? Date.now() : endMs) - startMs) / 1000));
  const hh = String(Math.floor(diffSec / 3600)).padStart(2, '0');
  const mm = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
  const ss = String(diffSec % 60).padStart(2, '0');
  el.textContent = `${hh}:${mm}:${ss}`;
}

async function refreshSponsors() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=sponsors&t=' + Date.now());
    const json = await res.json();
    const list = json.sponsors || [];
    const strip = document.getElementById('tv-sponsor-strip');
    if (!list.length) {
      strip.innerHTML = '<span class="tv-sponsor-empty">SPACE SPONSOR — Import logo di menu Sponsor &amp; TV Board</span>';
      return;
    }
    strip.innerHTML = list.map(s => `<img src="${esc(mediaUrl(s.logo))}" alt="${esc(s.name)}">`).join('');
  } catch (err) {
    // Keep previous strip
  }
}

async function refreshScoreboard() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=livescore&t=' + Date.now());
    const json = await res.json();
    const pool = [...(json.live || []), ...(json.upcoming || []), ...(json.recent || [])];
    const m = TARGET_MATCH_ID
      ? pool.find(x => Number(x.id) === TARGET_MATCH_ID)
      : ((json.live && json.live[0]) || pool[0]);

    if (!m) return;

    const isWomenMatch = /(women|putri)/i.test(String(m.category || ''));
    document.body.classList.toggle('theme-pink', isWomenMatch);

    currentStartedAt = m.match_started_at || null;
    currentUpdatedAt = m.updated_at || null;
    currentHasScore = (Number(m.team_a.score || 0) > 0 || Number(m.team_b.score || 0) > 0 || (m.set_scores && m.set_scores.length > 0));
    currentMatchStatus = m.status || 'scheduled';

    const sw = Boolean(m.swapped);
    const L = sw ? m.team_b : m.team_a;
    const R = sw ? m.team_a : m.team_b;
    const lServe = m.status === 'live' && m.serving === (sw ? 'B' : 'A');
    const rServe = m.status === 'live' && m.serving === (sw ? 'A' : 'B');

    document.getElementById('tv-name-a').textContent = L.name || 'TEAM A';
    document.getElementById('tv-name-b').textContent = R.name || 'TEAM B';
    renderLogoInto('tv-logo-a', L.logo, L.code);
    renderLogoInto('tv-logo-b', R.logo, R.code);

    document.querySelector('.tv-team-plate.left').classList.toggle('serving', lServe);
    document.querySelector('.tv-team-plate.right').classList.toggle('serving', rServe);
    document.getElementById('tv-serve-a').classList.toggle('show', lServe);
    document.getElementById('tv-serve-b').classList.toggle('show', rServe);

    document.getElementById('tv-score-a').textContent = L.score;
    document.getElementById('tv-score-b').textContent = R.score;
    document.getElementById('tv-sets-a').textContent = L.sets;
    document.getElementById('tv-sets-b').textContent = R.sets;
    document.getElementById('tv-vc-a').textContent = L.vc ?? 0;
    document.getElementById('tv-vc-b').textContent = R.vc ?? 0;
    document.getElementById('tv-to-a').textContent = L.timeouts ?? 0;
    document.getElementById('tv-to-b').textContent = R.timeouts ?? 0;
    document.getElementById('tv-sub-a').textContent = L.sub ?? 0;
    document.getElementById('tv-sub-b').textContent = R.sub ?? 0;

    // Show DEUCE / SET POINT / MATCH POINT / RUBBER SET badge on TV Board
    const rb = document.getElementById('tv-rule-badge');
    if (rb) {
      const r = m.rules || {};
      if (m.status === 'live' && r.label && r.state !== 'normal') {
        const focusTeam = r.focus_side === 'A' ? m.team_a.code : (r.focus_side === 'B' ? m.team_b.code : '');
        const txt = r.state === 'deuce' ? 'DEUCE' : `${r.label}${focusTeam ? ' — ' + focusTeam : ''}`;
        rb.textContent = txt;
        rb.style.background = r.state === 'deuce' ? '#e60012' : (r.state === 'set_complete' ? '#16a34a' : '#facc15');
        rb.style.color = (r.state === 'deuce' || r.state === 'set_complete') ? '#fff' : '#0f172a';
        rb.style.display = 'inline-flex';
      } else if (m.status === 'live' && r.is_rubber) {
        rb.textContent = 'RUBBER SET • 15 PTS';
        rb.style.background = '#0f172a';
        rb.style.color = '#facc15';
        rb.style.display = 'inline-flex';
      } else {
        rb.style.display = 'none';
      }
    }

    // Bottom SET cards (show completed sets + active set, minimum 4 slots or best_of)
    const completed = (m.set_scores || []).map(s => ({ a: sw ? s.b : s.a, b: sw ? s.a : s.b }));
    const totalCards = Math.max(m.best_of === 5 ? 4 : 3, completed.length + (m.status === 'live' && completed.length < m.best_of ? 1 : 0));
    const displayCount = Math.min(m.best_of, Math.max(completed.length, totalCards));

    const footer = document.getElementById('tv-sets-footer');
    footer.style.gridTemplateColumns = `repeat(${displayCount}, 1fr)`;

    let cardsHtml = '';
    for (let i = 0; i < displayCount; i++) {
      const setNo = i + 1;
      const isCurrent = m.status === 'live' && setNo === m.current_set && i >= completed.length;
      let aVal = null, bVal = null;
      if (completed[i]) {
        aVal = Number(completed[i].a);
        bVal = Number(completed[i].b);
      } else if (isCurrent) {
        aVal = Number(L.score);
        bVal = Number(R.score);
      }

      let scoreHtml = '<span style="color:#cbd5e1;">- : -</span>';
      if (aVal !== null && bVal !== null) {
        const aWin = aVal > bVal;
        const bWin = bVal > aVal;
        scoreHtml = `<span class="${aWin ? 'win' : ''}">${aVal}</span><span class="dash">-</span><span class="${bWin ? 'win' : ''}">${bVal}</span>`;
      }

      cardsHtml += `
        <div class="tv-set-card ${isCurrent ? 'is-current' : ''}">
          <div class="tv-set-card-head">SET ${setNo}</div>
          <div class="tv-set-card-score">${scoreHtml}</div>
        </div>
      `;
    }
    footer.innerHTML = cardsHtml;
  } catch (err) {
    console.error(err);
  }
}

refreshSponsors();
refreshScoreboard();
tickClock();
setInterval(refreshScoreboard, 1500);
setInterval(refreshSponsors, 10000);
setInterval(tickClock, 1000);
</script>
</body>
</html>
