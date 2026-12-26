<?php
$pageTitle = 'e-Scorer (Digital Scoresheet)';
$activeNav = 'livescore';
require __DIR__ . '/includes/auth.php';
requireAdminLogin();
$basePrefix = getBaseUrlPrefix();
$initialMatchId = (int)($_GET['match_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>e-Scoresheet — LIVE SCORE PBVSI</title>
  <link rel="icon" type="image/png" href="<?= $basePrefix ?>/uploads/logo_pbvsi.png">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/volley.css?v=16">
  <link rel="stylesheet" href="<?= $basePrefix ?>/assets/css/fivb-sheet.css?v=4">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>window.VOLLEY_BASE = <?= json_encode($basePrefix) ?>;</script>
  <style>
    body { background: #edf5fb; color: #312783; margin: 0; font-size: 12.5px; }
    .es-topbar {
      background: linear-gradient(90deg, #291F6C 0%, #312783 50%, #0057A5 100%);
      color: #fff;
      padding: 8px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      box-shadow: 0 3px 12px rgba(41, 31, 108, 0.25);
    }
    .es-menu-group { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .es-menu-btn {
      background: rgba(255, 255, 255, 0.14);
      color: #fff;
      border: 1px solid rgba(153, 215, 247, 0.35);
      border-radius: 7px;
      padding: 6px 10px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      text-decoration: none;
    }
    .es-menu-btn:hover { background: #00A9E8; border-color: #00A9E8; }
    .es-menu-btn.warn { background: #facc15; color: #291F6C; border-color: #facc15; }
    .es-menu-btn.ok { background: #16a34a; border-color: #16a34a; }

    .es-wrap { padding: 10px 12px 30px; max-width: 1520px; margin: 0 auto; }

    /* Top 3-Column Stage: Roster A | Integrated Court | Roster B */
    .es-stage {
      display: grid;
      grid-template-columns: 274px 1fr 274px;
      gap: 10px;
      align-items: stretch;
      margin-bottom: 10px;
    }
    .es-roster-box {
      background: #fff;
      border: 1.5px solid #291F6C;
      border-radius: 9px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }
    .es-roster-box.pink { border-color: #be185d; }
    .es-roster-code {
      background: linear-gradient(90deg, #291F6C, #0057A5);
      color: #fff;
      text-align: center;
      font-weight: 900;
      font-size: 14px;
      letter-spacing: 0.22em;
      padding: 5px;
    }
    .es-roster-box.pink .es-roster-code { background: linear-gradient(90deg, #831843, #ec4899); }
    .es-drag-hint {
      background: #e6f5fd; color: #0057A5; font-size: 9.5px; font-weight: 800;
      text-align: center; padding: 3px 4px; border-bottom: 1px solid #cde4f5;
    }
    .es-roster-tbl { width: 100%; border-collapse: collapse; font-size: 10px; table-layout: fixed; }
    .es-roster-tbl th {
      background: #f1f5f9; color: #312783; border: 1px solid #cbd5e1; padding: 3px 2px; font-weight: 800;
    }
    .es-roster-tbl td {
      border: 1px solid #e2e8f0; padding: 2.5px 3px; white-space: nowrap; font-weight: 600;
    }
    .es-roster-tbl td.col-no, .es-roster-tbl th.col-no {
      width: 24px; text-align: center; padding: 2px 1px; font-size: 9.5px;
    }
    .es-roster-tbl td.col-name {
      padding: 2px 4px; overflow: visible; letter-spacing: -0.015em;
    }
    .es-roster-tbl tr.draggable-row { cursor: grab; transition: background 0.12s; }
    .es-roster-tbl tr.draggable-row:hover { background: #e6f5fd; }
    .es-roster-tbl tr.draggable-row:active { cursor: grabbing; }
    .es-roster-tbl tr.is-libero td { background: #f5f3ff; color: #6b21a8; }
    .es-roster-tbl tr.is-on-court td { background: #f0fdf4; }
    .es-roster-tbl tr.is-closed-out td { background: #fee2e2; color: #991b1b; opacity: 0.65; text-decoration: line-through; cursor: not-allowed; }
    .es-roster-tbl tr.sec-row td { background: #f1f5f9; text-align: center; font-weight: 900; font-size: 9px; color: #312783; }
    .es-cap-ring {
      display: inline-flex; align-items: center; justify-content: center;
      width: 18px; height: 18px; border-radius: 50%;
      border: 1.5px solid #0057A5; font-weight: 900; color: #0057A5; font-size: 9px;
    }
    .es-pair-tag {
      font-size: 8.5px; font-weight: 900; padding: 0 4px; border-radius: 4px; margin-left: 3px;
      background: #fef08a; color: #854d0e;
    }
    .es-pair-tag.closed { background: #dc2626; color: #fff; }

    /* Center Integrated Arena */
    .es-center-box {
      background: #fff;
      border: 1.5px solid #99D7F7;
      border-radius: 10px;
      padding: 10px 12px;
      display: flex;
      flex-direction: column;
      gap: 9px;
      box-shadow: 0 4px 16px rgba(41, 31, 108, 0.08);
    }
    .es-clocks-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      flex-wrap: wrap;
    }
    .es-clock-card {
      border: 1.5px solid #312783;
      border-radius: 6px;
      overflow: hidden;
      text-align: center;
      min-width: 88px;
    }
    .es-clock-head { background: #fef08a; color: #291F6C; font-size: 9.5px; font-weight: 800; padding: 2px 7px; }
    .es-clock-val { background: #fff; color: #0057A5; font-size: 13.5px; font-weight: 900; padding: 2px 7px; font-variant-numeric: tabular-nums; }

    /* ===== SCOREBOARD-MIRRORED HEADER & MAIN STATS (matches scoreboard.php) ===== */
    .es-sb-header {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      gap: 10px;
    }
    .es-sb-plate {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      height: 44px;
      border-radius: 7px;
      background: linear-gradient(180deg, #312783 0%, #291F6C 60%, #1d1552 100%);
      color: #fff;
      border: 2px solid #99D7F7;
      box-shadow: 0 4px 12px rgba(41, 31, 108, 0.22);
      padding: 0 4px 0 14px;
      min-width: 0;
    }
    .es-sb-plate.right {
      background: linear-gradient(180deg, #0057A5 0%, #25378D 60%, #1d1552 100%);
      padding: 0 14px 0 4px;
      flex-direction: row-reverse;
    }
    .es-sb-plate.pink {
      background: linear-gradient(180deg, #ec4899 0%, #be185d 60%, #831843 100%);
      border-color: #fbcfe8;
    }
    .es-sb-plate.serving {
      border-color: #facc15;
      box-shadow: 0 0 14px rgba(250, 204, 21, 0.6), 0 4px 12px rgba(41, 31, 108, 0.22);
    }
    .es-sb-team-name {
      font-weight: 900;
      font-size: 14.5px;
      letter-spacing: 0.03em;
      text-transform: uppercase;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .es-sb-logo {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      background: #fff;
      border: 2.5px solid #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      flex-shrink: 0;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.24);
    }
    .es-sb-plate.left .es-sb-logo { margin-right: -6px; }
    .es-sb-plate.right .es-sb-logo { margin-left: -6px; }
    .es-sb-logo img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block; }
    .es-sb-clock {
      background: linear-gradient(180deg, #334155 0%, #1e293b 100%);
      color: #fff;
      border: 2px solid #cbd5e1;
      border-radius: 7px;
      padding: 6px 14px;
      font-size: 19px;
      font-weight: 900;
      letter-spacing: 0.05em;
      font-variant-numeric: tabular-nums;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.22);
      min-width: 112px;
      text-align: center;
      line-height: 1.05;
    }

    .es-sb-main {
      display: grid;
      grid-template-columns: 1fr 194px 1fr;
      align-items: stretch;
      gap: 12px;
      padding: 4px 6px 2px;
    }
    .es-sb-score-col {
      display: flex;
      align-items: stretch;
      justify-content: center;
    }
    .es-sb-score-btn {
      width: 100%;
      background: transparent;
      border: 2px dashed transparent;
      border-radius: 12px;
      color: #dc2626;
      font-family: Georgia, 'Times New Roman', serif;
      font-size: 112px;
      font-weight: 900;
      line-height: 0.9;
      padding: 0 8px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-variant-numeric: tabular-nums;
      text-shadow: 3px 4px 0 rgba(15, 23, 42, 0.22);
      transition: background 0.12s, border-color 0.12s, transform 0.08s;
    }
    .es-sb-score-btn.is-light-color {
      -webkit-text-stroke: 2.5px #1e293b;
      text-shadow: 3px 4px 0 rgba(15, 23, 42, 0.35);
    }
    .es-sb-score-btn:hover:not(:disabled) {
      background: #e6f5fd;
      border-color: #00A9E8;
      transform: scale(1.02);
    }
    .es-sb-score-btn:disabled { cursor: not-allowed; opacity: 0.65; }

    .es-sb-stack {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 5px;
      width: 100%;
    }
    .es-sb-sets-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 5px;
      width: 72%;
      background: linear-gradient(180deg, #e2e8f0, #94a3b8);
      padding: 3px;
      border-radius: 7px;
      box-shadow: 0 3px 8px rgba(15, 23, 42, 0.18);
    }
    .es-sb-set-box {
      background: linear-gradient(180deg, #ff1e2d 0%, #c8000f 100%);
      color: #fff;
      border-radius: 4px;
      text-align: center;
      font-family: Georgia, serif;
      font-size: 24px;
      font-weight: 900;
      line-height: 1.1;
      padding: 2px 0;
    }
    .es-sb-set-box.pink { background: linear-gradient(180deg, #ec4899 0%, #be185d 100%); }
    .es-sb-stat-row {
      width: 100%;
      background: linear-gradient(180deg, #4f5f75 0%, #334155 100%);
      border: 1.5px solid #cbd5e1;
      border-radius: 6px;
      display: grid;
      grid-template-columns: 40px 1fr 40px;
      align-items: center;
      overflow: hidden;
      color: #fff;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.18);
    }
    .es-sb-stat-btn {
      background: transparent;
      border: none;
      color: #fff;
      font-family: Georgia, serif;
      font-size: 18px;
      font-weight: 900;
      line-height: 1;
      padding: 6px 2px;
      cursor: pointer;
      transition: background 0.12s;
    }
    .es-sb-stat-btn:hover:not(:disabled) { background: rgba(0, 169, 232, 0.35); }
    .es-sb-stat-btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .es-sb-stat-lbl {
      text-align: center;
      line-height: 1;
      padding: 3px 2px;
      border-left: 1px solid rgba(255, 255, 255, 0.16);
      border-right: 1px solid rgba(255, 255, 255, 0.16);
    }
    .es-sb-stat-lbl b { display: block; font-size: 12.5px; letter-spacing: 0.05em; }
    .es-sb-stat-lbl small { display: block; font-size: 6.8px; letter-spacing: 0.06em; opacity: 0.85; margin-top: 1px; font-weight: 700; }

    @media (max-width: 640px) {
      .es-sb-header { grid-template-columns: 1fr; gap: 5px; }
      .es-sb-clock { justify-self: center; font-size: 15px; padding: 4px 12px; }
      .es-sb-plate.left .es-sb-logo, .es-sb-plate.right .es-sb-logo { margin: 0; width: 38px; height: 38px; }
      .es-sb-main { grid-template-columns: 1fr 1fr; gap: 6px; }
      .es-sb-stack { grid-column: 1 / -1; order: 3; }
      .es-sb-score-btn { font-size: 48px; }
    }

    /* UNIFIED VOLLEYBALL COURT — FIVB Aqua/Peach/Orange Theme + Official AVC Zone Layout */
    .es-full-court {
      background: #6fd3ed;
      border: 2px solid #291F6C;
      border-radius: 10px;
      padding: 16px 20px;
      position: relative;
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.35);
    }
    .es-full-court.pink { border-color: #be185d; }
    .es-court-inner {
      display: grid;
      grid-template-columns: 1fr 12px 1fr;
      border: 3px solid #ffffff;
      background: #f7b191;
      min-height: 242px;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.12);
    }
    .es-court-half {
      display: grid;
      grid-template-columns: 1.55fr 1fr;
      min-height: 236px;
    }
    .es-court-half.is-right {
      grid-template-columns: 1fr 1.55fr;
    }
    .es-zone-strip {
      display: grid;
      grid-template-rows: repeat(3, 1fr);
      gap: 8px;
      padding: 10px;
      align-items: center;
      justify-items: center;
    }
    .es-zone-strip.back {
      background: #f7b191;
    }
    .es-zone-strip.front {
      background: #f27d4e;
    }
    .es-court-half.is-left .es-zone-strip.back {
      border-right: 3px solid #ffffff;
    }
    .es-court-half.is-right .es-zone-strip.front {
      border-right: 3px solid #ffffff;
    }
    .es-net-line {
      position: relative;
      background:
        repeating-linear-gradient(0deg, rgba(255,255,255,0.92) 0px, rgba(255,255,255,0.92) 2px, rgba(148,163,184,0.35) 2px, rgba(148,163,184,0.35) 6px),
        repeating-linear-gradient(90deg, rgba(255,255,255,0.92) 0px, rgba(255,255,255,0.92) 2px, rgba(148,163,184,0.35) 2px, rgba(148,163,184,0.35) 6px);
      border-left: 2.5px solid #ffffff;
      border-right: 2.5px solid #ffffff;
    }
    .es-net-line::before,
    .es-net-line::after {
      content: "";
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #1e293b;
      border: 2px solid #dc2626;
    }
    .es-net-line::before { top: -8px; }
    .es-net-line::after { bottom: -8px; border-color: #1e293b; }

    .es-zone-slot {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    /* Stagger backcourt like official AVC serving/receive formation */
    .es-court-half.is-left .es-zone-slot.z-4,
    .es-court-half.is-left .es-zone-slot.z-5 { justify-content: flex-end; padding-right: 4px; }
    .es-court-half.is-left .es-zone-slot.z-0 { justify-content: flex-start; padding-left: 2px; }
    .es-court-half.is-right .es-zone-slot.z-0 { justify-content: flex-end; padding-right: 2px; }
    .es-court-half.is-right .es-zone-slot.z-4,
    .es-court-half.is-right .es-zone-slot.z-5 { justify-content: flex-start; padding-left: 4px; }

    .es-zone {
      width: 76px;
      height: 68px;
      background: transparent;
      border: none;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      font-weight: 900;
      color: #0f172a;
      cursor: pointer;
      position: relative;
      transition: transform 0.14s ease, filter 0.14s ease;
      --jersey-fill: #ffffff;
      --jersey-stroke: #334155;
      --jersey-trim: #291F6C;
    }
    .es-court-half.is-right .es-zone { --jersey-trim: #0057A5; }
    .es-full-court.pink .es-zone { --jersey-trim: #be185d; }
    .es-zone:hover { transform: scale(1.08); filter: drop-shadow(0 4px 10px rgba(0, 87, 165, 0.35)); }
    .es-zone.drag-over {
      transform: scale(1.12);
      filter: drop-shadow(0 0 10px #00A9E8);
      --jersey-fill: #e0f2fe;
      --jersey-stroke: #00A9E8;
    }
    .es-zone.is-rotating {
      z-index: 30;
      filter: drop-shadow(0 8px 16px rgba(15, 23, 42, 0.32));
    }
    .es-zone svg.jersey-svg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      filter: drop-shadow(0 2px 4px rgba(15, 23, 42, 0.22));
    }
    .es-zone svg.jersey-svg .jersey-body {
      fill: var(--jersey-fill);
      stroke: var(--jersey-stroke);
      stroke-width: 2.3;
      stroke-linejoin: round;
    }
    .es-zone svg.jersey-svg .jersey-collar {
      fill: none;
      stroke: var(--jersey-trim);
      stroke-width: 3;
      stroke-linecap: round;
    }
    .es-zone span.znum {
      position: relative;
      z-index: 2;
      margin-top: 6px;
      line-height: 1;
      letter-spacing: -0.02em;
    }
    /* Position-based Jersey Color Indicators: MB=Yellow, S=Grey, L=Purple */
    .es-zone.pos-mb {
      --jersey-fill: #facc15;
      --jersey-stroke: #854d0e;
      --jersey-trim: #a16207;
      color: #0f172a;
    }
    .es-zone.pos-s {
      --jersey-fill: #9ca3af;
      --jersey-stroke: #374151;
      --jersey-trim: #1f2937;
      color: #0f172a;
    }
    .es-zone.is-libero,
    .es-zone.pos-l {
      --jersey-fill: #9333ea;
      --jersey-stroke: #581c87;
      --jersey-trim: #3b0764;
      color: #ffffff;
    }
    .es-zone.is-server svg.jersey-svg {
      filter: drop-shadow(0 0 8px rgba(250, 204, 21, 0.95)) drop-shadow(0 2px 4px rgba(15, 23, 42, 0.28));
    }
    .es-zone.is-sub-closed svg.jersey-svg .jersey-body {
      stroke: #dc2626;
      stroke-dasharray: 4 2;
    }
    .es-zone.is-captain > span.znum {
      border-bottom: 3px solid currentColor;
      padding-bottom: 2px;
    }
    .es-zone small {
      position: absolute;
      top: 0;
      left: 0;
      font-size: 7.5px;
      color: #0f172a;
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(15, 23, 42, 0.2);
      border-radius: 3px;
      padding: 0 3px;
      font-weight: 900;
      line-height: 1.2;
      z-index: 3;
    }
    .es-zone.is-libero small, .es-zone.pos-l small { color: #581c87; }
    .es-zone-mark.lib { background: #6b21a8; color: #fff; }
    /* On-court substitution / Libero replacement marking badge */
    .es-zone-mark {
      position: absolute;
      bottom: -7px;
      left: 50%;
      transform: translateX(-50%);
      background: #1e293b;
      color: #fef08a;
      border: 1.5px solid #ffffff;
      border-radius: 999px;
      font-size: 8.5px;
      font-weight: 900;
      line-height: 1;
      padding: 2px 5px;
      white-space: nowrap;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.25);
      z-index: 4;
    }
    .es-zone-mark.closed { background: #dc2626; color: #fff; }
    .es-zone-mark.lib { background: #9d174d; color: #fff; }
    .es-zone img.zball {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 30px;
      height: 30px;
      border-radius: 50%;
      pointer-events: none;
      filter: drop-shadow(0 1px 3px rgba(0, 0, 0, 0.25));
      z-index: 3;
    }
    .es-court-half.is-left .es-zone img.zball { left: calc(100% + 6px); }
    .es-court-half.is-right .es-zone img.zball { right: calc(100% + 6px); }

    @media (max-width: 640px) {
      .es-full-court { padding: 10px 8px; }
      .es-zone-strip { padding: 6px 4px; gap: 6px; }
      .es-zone { width: 54px; height: 48px; font-size: 16px; }
      .es-zone span.znum { margin-top: 4px; }
      .es-zone.is-captain > span.znum { border-bottom-width: 2px; padding-bottom: 1px; }
      .es-zone img.zball { width: 20px; height: 20px; }
    }

    /* TO / Sub / Chal ABOVE Libero & Captain */
    .es-controls-below-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    .es-ctrl-stack { display: flex; flex-direction: column; gap: 6px; }
    .es-stat-bar {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 6px;
    }
    .es-stat-pill {
      border: 1.5px solid #cbd5e1;
      border-radius: 6px;
      display: grid;
      grid-template-columns: 1fr 30px;
      overflow: hidden;
      cursor: pointer;
      background: #fef9c3;
      font-weight: 800;
      font-size: 11px;
      padding: 0;
    }
    .es-stat-pill span:first-child { padding: 5px 4px; text-align: center; color: #291F6C; }
    .es-stat-pill span:last-child { background: #fff; color: #dc2626; padding: 5px 2px; text-align: center; border-left: 1px solid #cbd5e1; font-weight: 900; }
    .es-stat-pill:hover:not(:disabled) { filter: brightness(0.95); }
    .es-stat-pill:disabled { opacity: 0.55; cursor: not-allowed; }
    .es-lib-cap-row {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap;
      min-height: 76px;
    }
    .es-bench-jersey {
      cursor: grab;
    }
    .es-bench-jersey:active { cursor: grabbing; }
    .es-bench-jersey.is-locked {
      opacity: 0.55;
      cursor: not-allowed;
    }
    .es-bench-jersey.is-missing-cap {
      --jersey-fill: #fee2e2;
      --jersey-stroke: #dc2626;
      --jersey-trim: #b91c1c;
      color: #991b1b;
    }
    .es-pos-legend {
      display: flex;
      gap: 10px;
      justify-content: center;
      flex-wrap: wrap;
      font-size: 10px;
      font-weight: 800;
      color: #475569;
    }
    .es-pos-dot {
      display: inline-block; width: 10px; height: 10px; border-radius: 3px;
      border: 1px solid #334155; vertical-align: middle; margin-right: 3px;
    }

    /* Official Bottom Scoresheet Tabs */
    .es-tabs { display: flex; gap: 3px; flex-wrap: wrap; margin-bottom: 0; }
    .es-tab {
      background: #e2e8f0; border: 1px solid #94a3b8; border-bottom: none;
      border-radius: 6px 6px 0 0; padding: 6px 12px; font-weight: 800;
      font-size: 11.5px; color: #334155; cursor: pointer;
    }
    .es-tab.active {
      background: #fff; color: #312783; border-color: #291F6C;
      position: relative; z-index: 2; margin-bottom: -1px; padding-bottom: 7px;
    }
    .es-sheet-card {
      background: #fff; border: 1.5px solid #291F6C;
      border-radius: 0 8px 8px 8px; padding: 12px; overflow-x: auto;
    }
    .es-sheet-grid { width: 100%; border-collapse: collapse; min-width: 980px; font-size: 11px; }
    .es-sheet-grid th, .es-sheet-grid td { border: 1px solid #334155; padding: 3px 4px; text-align: center; }
    .es-pts-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2px; font-size: 9px; font-weight: 800; }
    .es-pt-cell { border: 1px solid #cbd5e1; padding: 1px 2px; line-height: 1.15; }
    .es-pt-cell.scored {
      color: #0057A5; background: #e6f5fd;
      text-decoration: line-through; text-decoration-color: #dc2626; text-decoration-thickness: 2px;
    }
    .es-round-box { display: flex; flex-wrap: wrap; gap: 3px; justify-content: center; min-height: 22px; font-size: 10px; font-weight: 800; color: #0057A5; }
    .es-round-box .end-num { border: 1.5px solid #0057A5; border-radius: 50%; padding: 0 3px; color: #dc2626; }

    @media (max-width: 1180px) {
      .es-stage { grid-template-columns: 1fr; }
      .es-center-box { order: 1; }
      .es-roster-box { order: 2; }
    }
  </style>
</head>
<body>

<div class="es-topbar no-print">
  <div class="es-menu-group">
    <a href="<?= $basePrefix ?>/panel/livescore.php<?= $initialMatchId ? '?match_id=' . $initialMatchId : '' ?>" class="es-menu-btn"><i class="fa-solid fa-arrow-left"></i> Operator</a>
    <select id="es-match-select" class="es-menu-btn" style="background:#fff;color:#312783;max-width:250px;" onchange="loadEscorerMatch(this.value)">
      <option value="">-- Pilih Match --</option>
    </select>
    <button type="button" class="es-menu-btn" onclick="openMatchDataModal()"><i class="fa-solid fa-file-pen"></i> Match Data</button>
    <button type="button" class="es-menu-btn ok" onclick="openLineupModal()"><i class="fa-solid fa-users-rectangle"></i> Line Up</button>
    <button type="button" class="es-menu-btn" onclick="openActionListModal()"><i class="fa-solid fa-list-check"></i> Action List</button>
  </div>
  <div class="es-menu-group">
    <a id="es-print-link" href="<?= $basePrefix ?>/panel/scoresheet.php?match_id=<?= $initialMatchId ?>" target="_blank" class="es-menu-btn warn"><i class="fa-solid fa-print"></i> Official Scoresheet (PDF/Print)</a>
    <a id="es-tv-link" href="<?= $basePrefix ?>/scoreboard.php" target="_blank" class="es-menu-btn"><i class="fa-solid fa-tv"></i> Layar TV</a>
  </div>
</div>

<div class="es-wrap" id="es-root">
  <div class="card"><div class="empty-state">Memuat e-Scoresheet...</div></div>
</div>

<!-- MODAL: MATCH DATA -->
<div class="modal-overlay" id="es-meta-modal">
  <div class="modal-box" style="max-width:860px;">
    <div class="modal-header">
      <h3><i class="fa-solid fa-file-pen"></i> Match Data &amp; Wasit / Petugas</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('es-meta-modal')">&times;</button>
    </div>
    <div class="modal-body" id="es-meta-body"></div>
    <div class="modal-footer end">
      <button type="button" class="btn btn-outline btn-sm" onclick="VolleyApp.closeModal('es-meta-modal')">Batal</button>
      <button type="button" class="btn btn-primary btn-sm" onclick="saveMatchMeta()"><i class="fa-solid fa-floppy-disk"></i> Save Match Data</button>
    </div>
  </div>
</div>

<!-- MODAL: LINE UP -->
<div class="modal-overlay" id="es-lineup-modal">
  <div class="modal-box" style="max-width:740px;">
    <div class="modal-header">
      <h3><i class="fa-solid fa-users-rectangle"></i> Starting Line-Up (Zones I – VI)</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('es-lineup-modal')">&times;</button>
    </div>
    <div class="modal-body" id="es-lineup-body"></div>
    <div class="modal-footer end">
      <button type="button" class="btn btn-outline btn-sm" onclick="VolleyApp.closeModal('es-lineup-modal')">Batal</button>
      <button type="button" class="btn btn-success btn-sm" onclick="saveLineup()"><i class="fa-solid fa-check"></i> Simpan Line-Up</button>
    </div>
  </div>
</div>

<!-- MODAL: SUBSTITUTION -->
<div class="modal-overlay" id="es-sub-modal">
  <div class="modal-box" style="max-width:440px;">
    <div class="modal-header">
      <h3 id="es-sub-title">Substitusi Pemain</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('es-sub-modal')">&times;</button>
    </div>
    <div class="modal-body" id="es-sub-body"></div>
    <div class="modal-footer end">
      <button type="button" class="btn btn-outline btn-sm" onclick="VolleyApp.closeModal('es-sub-modal')">Batal</button>
      <button type="button" class="btn btn-primary btn-sm" onclick="submitSub()">Lakukan Sub</button>
    </div>
  </div>
</div>

<!-- MODAL: ACTION LIST -->
<div class="modal-overlay" id="es-actions-modal">
  <div class="modal-box" style="max-width:600px;">
    <div class="modal-header">
      <h3><i class="fa-solid fa-list-check"></i> Action List (Log Pertandingan)</h3>
      <button type="button" class="modal-close" onclick="VolleyApp.closeModal('es-actions-modal')">&times;</button>
    </div>
    <div class="modal-body" id="es-actions-body" style="max-height:60vh;overflow-y:auto;"></div>
    <div class="modal-footer end">
      <button type="button" class="btn btn-outline btn-sm" onclick="VolleyApp.closeModal('es-actions-modal')">Tutup</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<script src="<?= $basePrefix ?>/assets/js/volley-utils.js?v=16"></script>
<script src="<?= $basePrefix ?>/assets/js/fivb-sheet.js?v=3"></script>
<script>
const INITIAL_MATCH_ID = <?= $initialMatchId ?>;
let esMatch = null;
let esTab = 'SET-1';
let subCtx = { side: 'A', zone: 0 };
const ZONES_ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI'];

function getSetRec(setNo) {
  const s = (esMatch.escorer.sets || {})[String(setNo)];
  return s || {
    set_no: setNo, start_time: '', end_time: '', first_serve: 'A',
    starting_a: ['','','','','',''], starting_b: ['','','','','',''],
    rotation_a: ['','','','','',''], rotation_b: ['','','','','',''],
    subs_a: [], subs_b: [], pairs_a: [], pairs_b: [],
    timeouts_a: [], timeouts_b: [], challenges_a: [], challenges_b: [],
    rounds_a: [], rounds_b: [], point_log: []
  };
}

function formatDuration(startIso, endIso) {
  if (!startIso) return '00:00:00';
  const sMs = new Date(String(startIso).replace(' ', 'T')).getTime();
  if (isNaN(sMs)) return '00:00:00';
  const eMs = endIso ? new Date(String(endIso).replace(' ', 'T')).getTime() : Date.now();
  const sec = Math.max(0, Math.floor(((isNaN(eMs) ? Date.now() : eMs) - sMs) / 1000));
  const hh = String(Math.floor(sec / 3600)).padStart(2, '0');
  const mm = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
  const ss = String(sec % 60).padStart(2, '0');
  return `${hh}:${mm}:${ss}`;
}

function getPairStatusMap(pairs) {
  const map = {}; // jersey -> { label, mark, closed, partner }
  (pairs || []).forEach(pr => {
    if (pr.closed) {
      map[String(pr.sub)] = { label: 'OUT', mark: `OUT⇄${pr.starter}`, closed: true, partner: String(pr.starter), role: 'sub' };
      map[String(pr.starter)] = { label: 'LOCK', mark: `⇄${pr.sub}`, closed: true, partner: String(pr.sub), role: 'starter' };
    } else {
      map[String(pr.starter)] = { label: `⇄${pr.sub}`, mark: `⇄${pr.sub}`, closed: false, partner: String(pr.sub), role: 'starter' };
      map[String(pr.sub)] = { label: `⇄${pr.starter}`, mark: `⇄${pr.starter}`, closed: false, partner: String(pr.starter), role: 'sub' };
    }
  });
  return map;
}

// DRAG & DROP HANDLERS
function onPlayerDragStart(ev, side, jerseyNo) {
  ev.dataTransfer.setData('text/plain', JSON.stringify({ side, player: String(jerseyNo) }));
  ev.dataTransfer.effectAllowed = 'copyMove';
}
function onZoneDragOver(ev) {
  ev.preventDefault();
  ev.currentTarget.classList.add('drag-over');
}
function onZoneDragLeave(ev) {
  ev.currentTarget.classList.remove('drag-over');
}
async function onZoneDrop(ev, targetSide, zoneIdx) {
  ev.preventDefault();
  ev.currentTarget.classList.remove('drag-over');
  if (!esMatch || esMatch.status === 'finished') return;
  let data;
  try { data = JSON.parse(ev.dataTransfer.getData('text/plain')); } catch (e) { return; }
  if (!data || data.side !== targetSide) {
    VolleyApp.toast('Pemain harus di-drop ke area lapangan timnya sendiri!', 'error');
    return;
  }
  await esAction('assign_zone', { side: targetSide, zone: zoneIdx, player: data.player });
}

function resolveJerseyHex(colorVal, fallback) {
  const raw = String(colorVal || '').trim();
  if (!raw) return fallback;
  if (/^#[0-9a-f]{3,6}$/i.test(raw)) return raw;
  const k = raw.toLowerCase();
  const map = {
    'red': '#dc2626', 'merah': '#dc2626', 'maroon': '#881337', 'merah marun': '#881337',
    'blue': '#0057A5', 'biru': '#0057A5', 'navy': '#1e1b4b', 'biru tua': '#1e1b4b', 'biru muda': '#0284c7', 'cyan': '#0891b2', 'tosca': '#0d9488',
    'green': '#15803d', 'hijau': '#15803d', 'dark green': '#14532d',
    'yellow': '#eab308', 'kuning': '#eab308', 'gold': '#ca8a04', 'emas': '#ca8a04',
    'orange': '#ea580c', 'oranye': '#ea580c',
    'purple': '#7e22ce', 'ungu': '#7e22ce', 'violet': '#6d28d9',
    'pink': '#db2777', 'merah muda': '#db2777',
    'black': '#111827', 'hitam': '#111827',
    'white': '#f8fafc', 'putih': '#f8fafc',
    'grey': '#6b7280', 'gray': '#6b7280', 'abu': '#6b7280', 'abu-abu': '#6b7280',
    'brown': '#78350f', 'coklat': '#78350f'
  };
  return map[k] || fallback;
}

function isLightHex(hex) {
  const h = String(hex || '').replace('#', '');
  if (h.length !== 6 && h.length !== 3) return false;
  const full = h.length === 3 ? h.split('').map(c => c + c).join('') : h;
  const r = parseInt(full.slice(0, 2), 16);
  const g = parseInt(full.slice(2, 4), 16);
  const b = parseInt(full.slice(4, 6), 16);
  return (r * 0.299 + g * 0.587 + b * 0.114) > 205;
}

function jerseySvgMarkup() {
  return `<svg class="jersey-svg" viewBox="0 0 76 62" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
    <path class="jersey-body" d="M15 5 L28 5 Q38 15 48 5 L61 5 L73 16 L66 28 L61 23 L61 57 Q38 59 15 57 L15 23 L10 28 L3 16 Z"/>
    <path class="jersey-collar" d="M28 5 Q38 16 48 5"/>
  </svg>`;
}

function posColorClass(pos) {
  const p = String(pos || '').trim().toUpperCase();
  if (p === 'MB') return 'pos-mb';
  if (p === 'S') return 'pos-s';
  if (p === 'L') return 'pos-l';
  return '';
}

function autoNameFontSize(name) {
  const len = String(name || '').length;
  if (len <= 18) return '10px';
  if (len <= 23) return '9px';
  if (len <= 28) return '8.2px';
  if (len <= 34) return '7.4px';
  return '6.8px';
}

function renderRosterTable(side, code, roster, onCourt, pairs, isPink) {
  const { esc } = VolleyApp;
  const players = (roster.players || []).filter(p => String(p.position).toUpperCase() !== 'L');
  const liberos = (roster.players || []).filter(p => String(p.position).toUpperCase() === 'L');
  const officials = roster.officials || [];
  const pairMap = getPairStatusMap(pairs);
  const courtSet = new Set((onCourt || []).map(String));
  const allFilled = (onCourt || []).length >= 6 && (onCourt || []).every(x => String(x || '').trim() !== '');

  const renderRow = (p, isLib) => {
    const jStr = String(p.jersey_no);
    const pInfo = pairMap[jStr];
    const closedOut = pInfo && pInfo.closed && !courtSet.has(jStr);
    const isOn = courtSet.has(jStr);
    const libLockedBeforeLineup = isLib && !allFilled;
    const dragAttr = (esMatch.status === 'finished' || closedOut || libLockedBeforeLineup)
      ? ''
      : `draggable="true" ondragstart="onPlayerDragStart(event, '${side}', '${jStr}')"`;
    const cls = `${isLib ? 'is-libero' : ''} ${closedOut ? 'is-closed-out' : (isOn ? 'is-on-court' : '')} ${libLockedBeforeLineup ? '' : 'draggable-row'}`;
    const styleAttr = libLockedBeforeLineup ? 'style="cursor:not-allowed;opacity:0.72;"' : '';
    const fz = autoNameFontSize(p.full_name);
    const tag = pInfo
      ? `<span class="es-pair-tag ${pInfo.closed ? 'closed' : ''}">${esc(pInfo.label)}</span>`
      : (libLockedBeforeLineup ? `<span class="es-pair-tag closed" title="Lengkapi 6 pemain reguler dulu">NO START</span>` : '');
    const titleAttr = closedOut
      ? `${p.full_name} [${p.position}] — Terkunci (pasangan selesai di set ini)`
      : (libLockedBeforeLineup
          ? `${p.full_name} [L] — Aturan FIVB 19.3: Libero tidak boleh di Starting Line-Up`
          : `${p.full_name} [${p.position}] — ${isLib ? 'Drag Libero ke baris belakang (Zone I, V, atau VI)' : 'Drag & drop ke zona lapangan I–VI'}`);
    return `<tr class="${cls}" ${styleAttr} ${dragAttr} title="${esc(titleAttr)}">
      <td class="col-no">${Number(p.is_captain) ? `<span class="es-cap-ring">${p.jersey_no}</span>` : p.jersey_no}</td>
      <td class="col-name" style="font-size:${fz};">${esc(p.full_name)}${tag}</td>
    </tr>`;
  };

  return `<div class="es-roster-box ${isPink ? 'pink' : ''}">
    <div class="es-roster-code">${esc(code)} (${side})</div>
    <div class="es-drag-hint"><i class="fa-solid fa-hand-pointer"></i> Drag pemain ke zona I–VI</div>
    <table class="es-roster-tbl">
      <thead><tr><th class="col-no">N°</th><th>The Players</th></tr></thead>
      <tbody>
        ${players.length ? players.map(p => renderRow(p, false)).join('') : '<tr><td colspan="2" style="text-align:center;color:#94a3b8;padding:8px;">Belum ada pemain</td></tr>'}
        <tr class="sec-row"><td colspan="2">LIBERO ("L")</td></tr>
        ${liberos.length ? liberos.map(p => renderRow(p, true)).join('') : '<tr><td colspan="2" style="text-align:center;color:#94a3b8;">-</td></tr>'}
        <tr class="sec-row"><td colspan="2">OFFICIALS</td></tr>
        ${officials.length ? officials.map(o => `<tr>
          <td class="col-no" style="font-weight:900;background:#f1f5f9;font-size:8px;">${esc(o.bench || o.role)}</td>
          <td class="col-name" style="font-size:${autoNameFontSize(o.full_name)};">${esc(o.full_name)}</td>
        </tr>`).join('') : '<tr><td colspan="2" style="text-align:center;color:#94a3b8;">-</td></tr>'}
      </tbody>
    </table>
  </div>`;
}

function renderCourtHalf(side, rotation, roster, pairs, libState, isServing, isLeft) {
  // Backcourt zones vs Frontcourt (attack zone) separated by 3m white attack line
  const backOrder = isLeft ? [4, 5, 0] : [0, 5, 4];  // Left: V, VI, I | Right: I, VI, V
  const frontOrder = isLeft ? [3, 2, 1] : [1, 2, 3]; // Left: IV, III, II | Right: II, III, IV
  const players = roster.players || [];
  const pMap = {};
  players.forEach(p => { pMap[String(p.jersey_no)] = p; });
  const pairMap = getPairStatusMap(pairs);

  const renderTile = (zIdx) => {
    const num = String(rotation[zIdx] || '-');
    const pObj = pMap[num] || null;
    const pos = pObj ? String(pObj.position || '').toUpperCase() : '';
    const isServer = (isServing && zIdx === 0);
    const isLib = (pos === 'L');
    const isCap = pObj && Number(pObj.is_captain) === 1;
    const pInfo = pairMap[num];
    const cls = [
      'es-zone',
      posColorClass(pos),
      isLib ? 'is-libero' : '',
      !isLib && pInfo && pInfo.closed ? 'is-sub-closed' : '',
      !isLib && pInfo && !pInfo.closed ? 'is-sub-active' : '',
      !isLib && isServer ? 'is-server' : '',
      isCap ? 'is-captain' : ''
    ].filter(Boolean).join(' ');

    // Visible on-court marking badge showing who was replaced (e.g. ⇄3 or L⇄7)
    let markBadge = '';
    let extraNote = '';
    if (isLib && libState && String(libState.lib_no) === num && libState.replaced_player) {
      markBadge = `<span class="es-zone-mark lib" title="Libero #${VolleyApp.esc(num)} menggantikan #${VolleyApp.esc(libState.replaced_player)}">L⇄${VolleyApp.esc(libState.replaced_player)}</span>`;
      extraNote = ` (Menggantikan #${libState.replaced_player})`;
    } else if (!isLib && pInfo && pInfo.partner) {
      const mCls = pInfo.closed ? 'closed' : '';
      extraNote = pInfo.closed
        ? ` (Pasangan selesai dengan #${pInfo.partner} — terkunci di set ini)`
        : ` (Menggantikan #${pInfo.partner})`;
      markBadge = `<span class="es-zone-mark ${mCls}">${VolleyApp.esc(pInfo.mark)}</span>`;
    }

    const hoverTitle = pObj
      ? `#${num} ${pObj.full_name} [${pos || '-'}]${isCap ? ' (Captain)' : ''} — Zone ${ZONES_ROMAN[zIdx]}${extraNote} | Klik untuk substitusi`
      : `Zone ${ZONES_ROMAN[zIdx]} — Kosong (Drag pemain ke sini)`;
    const pKeyAttr = (num && num !== '-') ? `data-player-key="${side}:${VolleyApp.esc(num)}"` : '';

    return `<div class="es-zone-slot z-${zIdx}">
      <div class="${cls}" ${pKeyAttr}
           ondragover="onZoneDragOver(event)"
           ondragleave="onZoneDragLeave(event)"
           ondrop="onZoneDrop(event, '${side}', ${zIdx})"
           onclick="openSubModal('${side}', ${zIdx})"
           title="${VolleyApp.esc(hoverTitle)}">
        ${jerseySvgMarkup()}
        <small>${ZONES_ROMAN[zIdx]}</small>
        <span class="znum">${VolleyApp.esc(num)}</span>
        ${markBadge}
        ${isServer ? `<img class="zball" src="${window.VOLLEY_BASE}/uploads/ball.gif" alt="S">` : ''}
      </div>
    </div>`;
  };

  const backStrip = `<div class="es-zone-strip back">${backOrder.map(renderTile).join('')}</div>`;
  const frontStrip = `<div class="es-zone-strip front">${frontOrder.map(renderTile).join('')}</div>`;
  return `<div class="es-court-half ${isLeft ? 'is-left' : 'is-right'}">${isLeft ? backStrip + frontStrip : frontStrip + backStrip}</div>`;
}

function renderBelowTeamJerseys(side, code, roster, rot, libState, isRight) {
  const { esc } = VolleyApp;
  const players = roster.players || [];
  const pMap = {};
  players.forEach(p => { pMap[String(p.jersey_no)] = p; });
  const rotSet = new Set((rot || []).map(String));
  const allFilled = (rot || []).length >= 6 && (rot || []).every(x => String(x || '').trim() !== '');
  const libs = players.filter(p => String(p.position).toUpperCase() === 'L');
  const cap = players.find(p => Number(p.is_captain) === 1);
  const capNum = cap ? String(cap.jersey_no) : '';
  const capOnCourt = capNum !== '' && rotSet.has(capNum);

  const items = [];
  // Bench Liberos (purple jerseys, draggable to back row once 6 regulars filled!)
  libs.forEach((lp, i) => {
    const j = String(lp.jersey_no);
    if (rotSet.has(j)) return; // Already on court!
    const locked = !allFilled || (esMatch.status === 'finished');
    const dragAttr = locked ? '' : `draggable="true" ondragstart="onPlayerDragStart(event, '${side}', '${j}')"`;
    items.push(`<div class="es-zone pos-l is-libero es-bench-jersey ${locked ? 'is-locked' : ''}" ${dragAttr}
      title="#${j} ${esc(lp.full_name)} [L] — ${locked ? 'Isi 6 pemain reguler dulu' : 'Drag ke baris belakang (Zone I, V, atau VI)'}">
      ${jerseySvgMarkup()}
      <small>L${i + 1}</small>
      <span class="znum">${esc(j)}</span>
    </div>`);
  });

  // Replaced regular player sitting OUTSIDE court while Libero is on court (draggable back in!)
  if (libState && libState.replaced_player) {
    const rNo = String(libState.replaced_player);
    const rp = pMap[rNo];
    const rPos = rp ? String(rp.position || '').toUpperCase() : '';
    const locked = (esMatch.status === 'finished');
    const dragAttr = locked ? '' : `draggable="true" ondragstart="onPlayerDragStart(event, '${side}', '${rNo}')"`;
    items.push(`<div class="es-zone ${posColorClass(rPos)} ${rp && Number(rp.is_captain) ? 'is-captain' : ''} es-bench-jersey ${locked ? 'is-locked' : ''}" ${dragAttr}
      title="#${rNo} ${esc(rp ? rp.full_name : '')} [${esc(rPos)}] — Sedang digantikan Libero #${esc(libState.lib_no)}. Drag kembali ke zona Libero!">
      ${jerseySvgMarkup()}
      <small>OUT</small>
      <span class="znum">${esc(rNo)}</span>
      <span class="es-zone-mark lib">⇄L${esc(libState.lib_no)}</span>
    </div>`);
  }

  // Captain Jersey Badge (underlined number; click alerts if missing from court)
  const capCls = capNum
    ? `es-zone is-captain ${posColorClass(cap.position)} ${!capOnCourt && allFilled ? 'is-missing-cap' : ''}`
    : 'es-zone is-missing-cap';
  const capTip = cap
    ? `#${capNum} ${cap.full_name} [Captain] — ${capOnCourt ? 'Berada di lapangan' : 'TIDAK berada di lapangan!'}`
    : `Tim ${code} belum memiliki Kapten terdaftar`;
  const capEl = `<div class="${capCls}" style="cursor:pointer;" onclick="checkCaptainAlert('${side}', true)" title="${esc(capTip)}">
    ${jerseySvgMarkup()}
    <small>CAP</small>
    <span class="znum">${esc(capNum || '-')}</span>
  </div>`;

  if (isRight) items.unshift(capEl);
  else items.push(capEl);
  return items.join('');
}

function checkCaptainAlert(side, forceShow) {
  if (!esMatch) return;
  const curSet = getSetRec(esMatch.current_set);
  const rot = (side === 'A' ? curSet.rotation_a : curSet.rotation_b) || [];
  const roster = (side === 'A' ? esMatch.roster_a : esMatch.roster_b);
  const code = (side === 'A' ? esMatch.team_a_code : esMatch.team_b_code);
  const allFilled = rot.length >= 6 && rot.every(x => String(x || '').trim() !== '');
  if (!allFilled && !forceShow) return;

  const cap = (roster.players || []).find(p => Number(p.is_captain) === 1);
  if (!cap) {
    if (window.Swal) {
      Swal.fire({ icon: 'warning', title: `Kapten ${code} Belum Diatur`, text: 'Belum ada pemain yang ditandai sebagai Kapten pada tim ini.', confirmButtonColor: '#312783' });
    }
    return;
  }
  const onCourt = rot.map(String).includes(String(cap.jersey_no));
  if (!onCourt && window.Swal) {
    Swal.fire({
      icon: 'warning',
      title: `Kapten ${code} Tidak Di Lapangan!`,
      html: `Kapten tim <strong>#${VolleyApp.esc(cap.jersey_no)} ${VolleyApp.esc(cap.full_name)}</strong> saat ini tidak berada di dalam lapangan.<br><small>Sesuai aturan bola voli, tunjuk <strong>Game Captain</strong> di lapangan selama kapten utama berada di bench.</small>`,
      confirmButtonColor: '#312783',
      confirmButtonText: 'Mengerti'
    });
  } else if (forceShow && onCourt && window.Swal) {
    Swal.fire({
      icon: 'success',
      title: `Kapten ${code} Aktif`,
      text: `#${cap.jersey_no} ${cap.full_name} berada di lapangan.`,
      timer: 1600,
      showConfirmButton: false
    });
  }
}

function renderPoints1to36(score) {
  let cells = '';
  for (let col = 0; col < 3; col++) {
    cells += '<div>';
    for (let row = 1; row <= 12; row++) {
      const n = col * 12 + row;
      cells += `<div class="es-pt-cell ${n <= score ? 'scored' : ''}">${n}</div>`;
    }
    cells += '</div>';
  }
  return `<div class="es-pts-grid">${cells}</div>`;
}

function renderSetSheetTab(setNo) {
  const { esc } = VolleyApp;
  const s = getSetRec(setNo);
  const fin = (esMatch.set_scores || [])[setNo - 1];
  const sA = fin ? fin.a : (Number(esMatch.current_set) === setNo ? esMatch.live_score_a : 0);
  const sB = fin ? fin.b : (Number(esMatch.current_set) === setNo ? esMatch.live_score_b : 0);

  const teamBlock = (start, subs, rounds, tos, sideLabel, code) => `
    <td colspan="6" style="padding:0;vertical-align:top;">
      <table style="width:100%;border-collapse:collapse;font-size:10px;">
        <tr><th colspan="6" style="background:#f1f5f9;">TEAM ${sideLabel}: <strong>${esc(code)}</strong> (${s.first_serve === sideLabel ? 'S' : 'R'})</th></tr>
        <tr>${ZONES_ROMAN.map(r => `<th style="width:16.6%;">${r}</th>`).join('')}</tr>
        <tr>${[0,1,2,3,4,5].map(i => `<td style="font-size:13px;font-weight:900;color:#0057A5;height:24px;">${esc(start[i] || '-')}</td>`).join('')}</tr>
        <tr>${[0,1,2,3,4,5].map(i => {
          const sb = (subs||[]).filter(x => Number(x.zone) === i+1)[0];
          return `<td style="font-size:10px;color:#be185d;font-weight:800;height:18px;">${sb ? sb.in + ' (' + sb.score_a + ':' + sb.score_b + ')' : ':'}</td>`;
        }).join('')}</tr>
        <tr>
          <td colspan="6" style="text-align:left;padding:4px 6px;">
            <strong style="font-size:9px;color:#475569;">SERVICE ROUNDS:</strong>
            <div class="es-round-box">
              ${(rounds||[]).map(rd => `<span>[${esc(rd.server||'?')}: ${(rd.points||[]).join(',')}${rd.ended ? ` <b class="end-num">${rd.ended}</b>` : ''}]</span>`).join(' ') || '-'}
            </div>
          </td>
        </tr>
        <tr>
          <td colspan="6" style="background:#fefce8;">
            <strong>"T" TIME-OUTS (Max 2):</strong>
            ${(tos||[]).map(t => `<span style="margin-left:8px;font-weight:900;color:#0057A5;">${t.score_a}:${t.score_b}</span>`).join(' · ') || '-'}
          </td>
        </tr>
      </table>
    </td>`;

  return `<table class="es-sheet-grid">
    <tr>
      <th rowspan="2" style="width:46px;font-size:16px;background:#312783;color:#fff;">S<br>E<br>T<br>${setNo}</th>
      <th colspan="6" style="background:#e6f5fd;">START: <strong>${esc(s.start_time || '--:--')}</strong></th>
      <th style="width:105px;background:#e6f5fd;">POINTS (${esc(esMatch.team_a_code)})</th>
      <th colspan="6" style="background:#e6f5fd;">END: <strong>${esc(s.end_time || '--:--')}</strong></th>
      <th style="width:105px;background:#e6f5fd;">POINTS (${esc(esMatch.team_b_code)})</th>
    </tr>
    <tr>
      ${teamBlock(s.starting_a, s.subs_a, s.rounds_a, s.timeouts_a, 'A', esMatch.team_a_code)}
      <td style="vertical-align:top;padding:3px;">${renderPoints1to36(sA)}</td>
      ${teamBlock(s.starting_b, s.subs_b, s.rounds_b, s.timeouts_b, 'B', esMatch.team_b_code)}
      <td style="vertical-align:top;padding:3px;">${renderPoints1to36(sB)}</td>
    </tr>
  </table>`;
}

function renderBottomTabContent() {
  const { esc } = VolleyApp;
  const m = esMatch;

  if (esTab.startsWith('SET-')) {
    const setNo = Number(esTab.split('-')[1]);
    const bo = Number(m.best_of) === 3 ? 3 : 5;
    return `<div class="es-fivb-frame">${FivbSheet.renderSetBox(m, setNo, true, setNo === bo)}</div>`;
  }

  if (esTab === 'Title') {
    return `<div class="es-fivb-frame">${FivbSheet.renderTitleBox(m, false, '')}</div>`;
  }

  if (esTab === 'Results') {
    return `<div class="es-fivb-center">${FivbSheet.renderResultsBox(m)}</div>`;
  }

  if (esTab === 'Sanctions') {
    const list = m.escorer.sanctions || [];
    const delBar = list.length
      ? `<div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:center;margin-top:8px;">
          ${list.map((x, i) => `<span class="badge" style="background:#f1f5f9;color:#312783;border:1px solid #cbd5e1;gap:5px;">
            S${x.set} ${x.side === 'A' ? esc(m.team_a_code) : esc(m.team_b_code)} [${esc(x.type)}] ${esc(x.player)} (${esc(x.score)})
            <button type="button" onclick="deleteSanction(${i})" style="border:none;background:none;color:#dc2626;font-weight:900;cursor:pointer;padding:0 2px;">&times;</button>
          </span>`).join('')}
        </div>`
      : '';
    return `<div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;margin-bottom:10px;">
        <select id="san-side" class="form-control" style="width:120px;padding:5px;"><option value="A">${esc(m.team_a_code)} (A)</option><option value="B">${esc(m.team_b_code)} (B)</option></select>
        <select id="san-type" class="form-control" style="width:170px;padding:5px;">
          <option value="W">Warning (W)</option>
          <option value="P">Penalty (P)</option>
          <option value="E">Expulsion (E)</option>
          <option value="D">Disqual. (D)</option>
        </select>
        <input id="san-player" class="form-control" style="width:120px;padding:5px;" placeholder="N° / C / AC1 / D">
        <input id="san-note" class="form-control" style="width:200px;padding:5px;" placeholder="Catatan (opsional)">
        <button type="button" class="btn btn-primary btn-sm" onclick="addSanction()"><i class="fa-solid fa-plus"></i> Catat</button>
      </div>
      <div class="es-fivb-center">${FivbSheet.renderSanctionsBox(m, true)}</div>
      <div style="text-align:center;font-size:10.5px;color:#64748b;margin-top:6px;">Tip: Klik lingkaran <strong>A</strong> atau <strong>B</strong> pada <em>IMPROPER REQUEST</em> untuk menandai pelanggaran.</div>
      ${delBar}
    </div>`;
  }

  if (esTab === 'Remarks') {
    return `<div class="es-fivb-frame">${FivbSheet.renderRemarksBox(m, true)}</div>`;
  }

  return `<div class="es-fivb-center wide">${FivbSheet.renderApprovalBox(m, true)}</div>`;
}

let _prevCourtRenderKey = '';

function captureCourtPositions() {
  const map = {};
  document.querySelectorAll('.es-zone[data-player-key]').forEach(el => {
    const k = el.getAttribute('data-player-key');
    const r = el.getBoundingClientRect();
    if (k && r.width > 0) map[k] = { x: r.left, y: r.top };
  });
  return map;
}

function animateCourtRotation(prevRects) {
  if (!prevRects || !Object.keys(prevRects).length) return;
  document.querySelectorAll('.es-zone[data-player-key]').forEach(el => {
    const k = el.getAttribute('data-player-key');
    const prev = prevRects[k];
    if (!prev) return;
    const now = el.getBoundingClientRect();
    const dx = prev.x - now.x;
    const dy = prev.y - now.y;
    if (Math.abs(dx) < 3 && Math.abs(dy) < 3) return;

    el.classList.add('is-rotating');
    el.style.transition = 'none';
    el.style.transform = `translate(${dx}px, ${dy}px)`;
    void el.offsetWidth;

    requestAnimationFrame(() => {
      el.style.transition = 'transform 560ms cubic-bezier(0.22, 1, 0.36, 1)';
      el.style.transform = 'translate(0px, 0px)';
    });

    const cleanup = () => {
      el.classList.remove('is-rotating');
      el.style.transition = '';
      el.style.transform = '';
      el.removeEventListener('transitionend', cleanup);
    };
    el.addEventListener('transitionend', cleanup);
    setTimeout(cleanup, 650);
  });
}

function renderEscorer() {
  if (!esMatch) return;
  const m = esMatch;
  const curRenderKey = `${m.id}:${m.current_set}`;
  const prevCourtRects = (_prevCourtRenderKey === curRenderKey) ? captureCourtPositions() : null;
  _prevCourtRenderKey = curRenderKey;
  const { esc, renderLogo, isWomen } = VolleyApp;
  const isPink = isWomen(m.category);
  const isLocked = (m.status === 'finished');
  const curSet = getSetRec(m.current_set);
  const sw = Number(m.swapped) === 1;
  const bo = Number(m.best_of) === 5 ? 5 : 3;

  document.getElementById('es-tv-link').href = `${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}`;
  document.getElementById('es-print-link').href = `${window.VOLLEY_BASE}/panel/scoresheet.php?match_id=${m.id}`;

  const LSide = sw ? 'B' : 'A';
  const RSide = sw ? 'A' : 'B';
  const meta = m.escorer.meta || {};
  const makeSide = (side) => side === 'A'
    ? { side: 'A', name: m.team_a_name, code: m.team_a_code, logo: m.team_a_logo, score: m.live_score_a, wins: m.sets_won_a, to: m.timeouts_a, sub: m.sub_a, vc: m.vc_a, rot: curSet.rotation_a, pairs: curSet.pairs_a || [], libState: curSet.libero_a || null, roster: m.roster_a, color: resolveJerseyHex(meta.jersey_a || m.team_a_color, '#dc2626') }
    : { side: 'B', name: m.team_b_name, code: m.team_b_code, logo: m.team_b_logo, score: m.live_score_b, wins: m.sets_won_b, to: m.timeouts_b, sub: m.sub_b, vc: m.vc_b, rot: curSet.rotation_b, pairs: curSet.pairs_b || [], libState: curSet.libero_b || null, roster: m.roster_b, color: resolveJerseyHex(meta.jersey_b || m.team_b_color, '#0057A5') };
  const L = makeSide(LSide);
  const R = makeSide(RSide);

  const libsOf = (r) => (r.players || []).filter(p => String(p.position).toUpperCase() === 'L').map(p => p.jersey_no);
  const capOf = (r) => (r.players || []).find(p => Number(p.is_captain) === 1)?.jersey_no || '-';

  const setTabs = [];
  for (let i = 1; i <= bo; i++) setTabs.push('SET-' + i);
  const allTabs = ['Title', ...setTabs, 'Results', 'Sanctions', 'Remarks', 'Approval'];

  document.getElementById('es-root').innerHTML = `
    <div class="es-stage">
      ${renderRosterTable(L.side, L.code, L.roster, L.rot, L.pairs, isPink)}

      <div class="es-center-box">
        <!-- Compact Status & Match Action Bar -->
        <div class="es-clocks-row">
          <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
            <span class="badge badge-indigo">SET-${m.current_set} • BO${bo} • ${m.rules ? m.rules.target : 25} PTS</span>
            ${isLocked
              ? `<span class="badge badge-selesai"><i class="fa-solid fa-lock"></i> SELESAI • TERKUNCI</span>`
              : `<span class="badge ${m.rules && m.rules.state === 'deuce' ? 'badge-live' : 'badge-indigo'}">${m.rules && m.rules.label ? esc(m.rules.label) : 'ON PLAY'}</span>`}
          </div>
          <div style="display:flex;gap:5px;flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" ${isLocked ? 'disabled' : `onclick="esAction('swap')"`}><i class="fa-solid fa-right-left"></i> Side</button>
            <button type="button" class="btn btn-success btn-sm" ${isLocked ? 'disabled' : `onclick="esFinishSet()"`}><i class="fa-solid fa-floppy-disk"></i> Save Set</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="esTab='Remarks';renderEscorer();"><i class="fa-regular fa-note-sticky"></i> Remarks</button>
          </div>
        </div>

        <!-- SCOREBOARD-MIRRORED HEADER: TEAM A [LOGO] | 00:00:00 | [LOGO] TEAM B -->
        <div class="es-sb-header">
          <div class="es-sb-plate left ${isPink ? 'pink' : ''} ${m.serving === L.side && !isLocked ? 'serving' : ''}">
            <div class="es-sb-team-name">${esc(L.name)}</div>
            <div class="es-sb-logo">${renderLogo(L.logo, L.code, 44)}</div>
          </div>

          <div class="es-sb-clock" id="es-match-clock">${m.match_started_at ? formatDuration(m.match_started_at, isLocked ? m.updated_at : null) : '00:00:00'}</div>

          <div class="es-sb-plate right ${isPink ? 'pink' : ''} ${m.serving === R.side && !isLocked ? 'serving' : ''}">
            <div class="es-sb-team-name">${esc(R.name)}</div>
            <div class="es-sb-logo">${renderLogo(R.logo, R.code, 44)}</div>
          </div>
        </div>

        <!-- SCOREBOARD-MIRRORED MAIN AREA: SCORE A | SETS + VC + T-O + SUB | SCORE B -->
        <div class="es-sb-main">
          <div class="es-sb-score-col">
            <button type="button" class="es-sb-score-btn ${isLightHex(L.color) ? 'is-light-color' : ''}" style="color:${L.color};" ${isLocked ? 'disabled' : `onclick="esAction('rally',{side:'${L.side}'})"`} title="Klik untuk +1 poin ${esc(L.name)}">${L.score}</button>
          </div>

          <div class="es-sb-stack">
            <div class="es-sb-sets-row">
              <div class="es-sb-set-box ${isPink ? 'pink' : ''}" title="Set dimenangkan ${esc(L.code)}">${L.wins}</div>
              <div class="es-sb-set-box ${isPink ? 'pink' : ''}" title="Set dimenangkan ${esc(R.code)}">${R.wins}</div>
            </div>

            <div class="es-sb-stat-row">
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="esAction('challenge',{side:'${L.side}'})"`} title="Challenge ${esc(L.code)}">${L.vc}</button>
              <div class="es-sb-stat-lbl"><b>VC</b><small>VIDEO CHALLENGE</small></div>
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="esAction('challenge',{side:'${R.side}'})"`} title="Challenge ${esc(R.code)}">${R.vc}</button>
            </div>

            <div class="es-sb-stat-row">
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="esAction('timeout',{side:'${L.side}'})"`} title="Time-Out ${esc(L.code)} (${L.to}/2)">${L.to}</button>
              <div class="es-sb-stat-lbl"><b>T-O</b><small>TIME-OUTS (MAX 2)</small></div>
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="esAction('timeout',{side:'${R.side}'})"`} title="Time-Out ${esc(R.code)} (${R.to}/2)">${R.to}</button>
            </div>

            <div class="es-sb-stat-row">
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="openSubModal('${L.side}',0)"`} title="Substitusi ${esc(L.code)} (${L.sub}/8)">${L.sub}</button>
              <div class="es-sb-stat-lbl"><b>SUB</b><small>SUBSTITUTIONS (MAX 8)</small></div>
              <button type="button" class="es-sb-stat-btn" ${isLocked ? 'disabled' : `onclick="openSubModal('${R.side}',0)"`} title="Substitusi ${esc(R.code)} (${R.sub}/8)">${R.sub}</button>
            </div>
          </div>

          <div class="es-sb-score-col">
            <button type="button" class="es-sb-score-btn ${isLightHex(R.color) ? 'is-light-color' : ''}" style="color:${R.color};" ${isLocked ? 'disabled' : `onclick="esAction('rally',{side:'${R.side}'})"`} title="Klik untuk +1 poin ${esc(R.name)}">${R.score}</button>
          </div>
        </div>

        <!-- UNIFIED VOLLEYBALL COURT (Aqua Free Zone | Peach Backcourt | Orange Frontcourt | Net) -->
        <div class="es-full-court ${isPink ? 'pink' : ''}">
          <div class="es-court-inner">
            ${renderCourtHalf(L.side, L.rot, L.roster, L.pairs, L.libState, m.serving === L.side && !isLocked, true)}
            <div class="es-net-line" title="NET"></div>
            ${renderCourtHalf(R.side, R.rot, R.roster, R.pairs, R.libState, m.serving === R.side && !isLocked, false)}
          </div>
        </div>

        <!-- Position Color Legend + Bench Libero / Replaced Player / Captain Jerseys BELOW court -->
        <div class="es-pos-legend">
          <span><i class="es-pos-dot" style="background:#facc15;"></i>MB (Yellow)</span>
          <span><i class="es-pos-dot" style="background:#9ca3af;"></i>S (Grey)</span>
          <span><i class="es-pos-dot" style="background:#9333ea;"></i>L (Purple)</span>
          <span><i class="es-pos-dot" style="background:#ffffff;"></i>OH / OP</span>
        </div>
        <div class="es-controls-below-row">
          <div class="es-lib-cap-row">
            ${renderBelowTeamJerseys(L.side, L.code, L.roster, L.rot, L.libState, false)}
          </div>
          <div class="es-lib-cap-row" style="justify-content:flex-end;">
            ${renderBelowTeamJerseys(R.side, R.code, R.roster, R.rot, R.libState, true)}
          </div>
        </div>
      </div>

      ${renderRosterTable(R.side, R.code, R.roster, R.rot, R.pairs, isPink)}
    </div>

    <!-- OFFICIAL SCORESHEET TABS -->
    <div class="es-tabs no-print">
      ${allTabs.map(t => `<button type="button" class="es-tab ${esTab === t ? 'active' : ''}" onclick="esTab='${t}';renderEscorer();">${t}</button>`).join('')}
    </div>
    <div class="es-sheet-card">${renderBottomTabContent()}</div>
  `;
  if (prevCourtRects) animateCourtRotation(prevCourtRects);
}

async function esAction(action, payload = {}) {
  if (!esMatch) return;
  try {
    const res = await fetch(`${window.VOLLEY_BASE}/api/escorer.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: esMatch.id, ...payload })
    });
    const json = await res.json();
    if (!json.ok) {
      if (action === 'finish_set' && json.needs_confirm) {
        if (confirm(json.message + '\n\nPaksa simpan set ini?')) return esAction('finish_set', { force: true });
        return;
      }
      VolleyApp.toast(json.message || 'Gagal', 'error');
      return;
    }
    esMatch = json.data;
    if (action === 'finish_set' && esMatch.status !== 'finished') esTab = 'SET-' + esMatch.current_set;
    renderEscorer();
    if (['save_lineup', 'assign_zone', 'sub'].includes(action)) {
      const checkSide = payload.side || null;
      if (checkSide) {
        checkCaptainAlert(checkSide, false);
      } else {
        checkCaptainAlert('A', false);
        const sNow = getSetRec(esMatch.current_set);
        const rB = sNow.rotation_b || [];
        const bCap = (esMatch.roster_b.players || []).find(p => Number(p.is_captain) === 1);
        if (bCap && rB.length >= 6 && rB.every(x => String(x || '').trim() !== '') && !rB.map(String).includes(String(bCap.jersey_no))) {
          setTimeout(() => checkCaptainAlert('B', false), 150);
        }
      }
    }
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  }
}

function esFinishSet() {
  if (!esMatch) return;
  if (confirm(`Simpan Set ${esMatch.current_set} (${esMatch.live_score_a} - ${esMatch.live_score_b})?`)) esAction('finish_set');
}

function openLineupModal() {
  if (!esMatch) return;
  const s = getSetRec(esMatch.current_set);
  // Per FIVB Rule 19.3, Liberos cannot be placed in starting line-up I-VI
  const buildOpts = (roster, selected) => `<option value="">--</option>` + (roster.players || [])
    .filter(p => String(p.position).toUpperCase() !== 'L')
    .map(p => `<option value="${p.jersey_no}" ${String(p.jersey_no) === String(selected) ? 'selected' : ''}>#${p.jersey_no} ${VolleyApp.esc(p.jersey_name || p.full_name)}</option>`).join('');
  document.getElementById('es-lineup-body').innerHTML = `
    <div style="background:#e6f5fd;border:1px solid #00A9E8;border-radius:8px;padding:8px 10px;font-size:11.5px;color:#0057A5;margin-bottom:10px;">
      <strong><i class="fa-solid fa-shield-halved"></i> Aturan Resmi FIVB (Rule 7.3 &amp; 19.3):</strong> Starting Line-Up wajib <strong>6 pemain reguler berbeda</strong>. <strong>Libero tidak boleh masuk Starting Line-Up</strong> — hanya bisa menggantikan pemain baris belakang (Zone <strong>I, V, VI</strong>) setelah 6 posisi reguler terisi.
    </div>
    <div style="margin-bottom:12px;">
      <strong>First Serve Set ${esMatch.current_set}:</strong>
      <label style="margin-left:10px;"><input type="radio" name="lu-srv" value="A" ${s.first_serve !== 'B' ? 'checked' : ''}> ${VolleyApp.esc(esMatch.team_a_code)}</label>
      <label style="margin-left:10px;"><input type="radio" name="lu-srv" value="B" ${s.first_serve === 'B' ? 'checked' : ''}> ${VolleyApp.esc(esMatch.team_b_code)}</label>
    </div>
    <div class="form-grid-2">
      <div><h4>${VolleyApp.esc(esMatch.team_a_name)}</h4>${ZONES_ROMAN.map((z,i) => `<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><strong style="width:28px;">${z}</strong><select id="lu-a-${i}" class="form-control">${buildOpts(esMatch.roster_a, s.starting_a[i])}</select></div>`).join('')}</div>
      <div><h4>${VolleyApp.esc(esMatch.team_b_name)}</h4>${ZONES_ROMAN.map((z,i) => `<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;"><strong style="width:28px;">${z}</strong><select id="lu-b-${i}" class="form-control">${buildOpts(esMatch.roster_b, s.starting_b[i])}</select></div>`).join('')}</div>
    </div>`;
  VolleyApp.openModal('es-lineup-modal');
}

async function saveLineup() {
  const a = [0,1,2,3,4,5].map(i => document.getElementById('lu-a-' + i).value);
  const b = [0,1,2,3,4,5].map(i => document.getElementById('lu-b-' + i).value);
  const nonEmptyA = a.filter(Boolean);
  if (new Set(nonEmptyA).size !== nonEmptyA.length) {
    VolleyApp.toast('Tim A memiliki nomor pemain duplikat di Starting Line-Up!', 'error');
    return;
  }
  const nonEmptyB = b.filter(Boolean);
  if (new Set(nonEmptyB).size !== nonEmptyB.length) {
    VolleyApp.toast('Tim B memiliki nomor pemain duplikat di Starting Line-Up!', 'error');
    return;
  }
  const srv = document.querySelector('input[name="lu-srv"]:checked')?.value || 'A';
  await esAction('save_lineup', { starting_a: a, starting_b: b, first_serve: srv });
  VolleyApp.closeModal('es-lineup-modal');
  VolleyApp.toast('Line-Up disimpan!', 'success');
}

function openSubModal(side, zone) {
  if (!esMatch || esMatch.status === 'finished') return;
  subCtx = { side, zone };
  const roster = side === 'A' ? esMatch.roster_a : esMatch.roster_b;
  const code = side === 'A' ? esMatch.team_a_code : esMatch.team_b_code;
  const sRec = getSetRec(esMatch.current_set);
  const rot = (side === 'A' ? sRec.rotation_a : sRec.rotation_b).map(String);
  const pairs = (side === 'A' ? sRec.pairs_a : sRec.pairs_b) || [];
  const libState = (side === 'A' ? sRec.libero_a : sRec.libero_b) || null;
  const usedSubs = (side === 'A' ? (sRec.subs_a || []).length : (sRec.subs_b || []).length);
  const curNo = String(rot[zone] || '');
  const players = roster.players || [];
  const curPlayerObj = players.find(p => String(p.jersey_no) === curNo);
  const curIsLib = curPlayerObj && String(curPlayerObj.position).toUpperCase() === 'L';
  const pairMap = getPairStatusMap(pairs);
  const curPair = pairMap[curNo];
  const isBackRow = [0, 4, 5].includes(zone); // Zones I, V, VI

  // Show ONLY eligible / available bench players, mandatory pair partners, or back-row Liberos!
  const eligibleOpts = [];
  players.forEach(p => {
    const j = String(p.jersey_no);
    if (j === curNo) return;
    const isLib = String(p.position).toUpperCase() === 'L';
    const onCourt = rot.includes(j);
    const pr = pairMap[j];

    if (curIsLib) {
      if (libState && j === String(libState.replaced_player)) {
        eligibleOpts.push(`<option value="${j}" selected>#${j} [${VolleyApp.esc(p.position)}] ${VolleyApp.esc(p.full_name)} — ★ Kembali (Asal)</option>`);
      } else if (isLib && !onCourt) {
        eligibleOpts.push(`<option value="${j}">#${j} [L] ${VolleyApp.esc(p.full_name)} — Libero Swap</option>`);
      }
      return;
    }

    if (curPair && !curPair.closed && curPair.role === 'sub') {
      if (j === curPair.partner) {
        eligibleOpts.push(`<option value="${j}" selected>#${j} [${VolleyApp.esc(p.position)}] ${VolleyApp.esc(p.full_name)} — ★ Wajib Pasangan #${curNo}</option>`);
      } else if (isLib && isBackRow && !onCourt) {
        eligibleOpts.push(`<option value="${j}">#${j} [L] ${VolleyApp.esc(p.full_name)} — Libero (Bebas Kuota)</option>`);
      }
      return;
    }

    if (curPair && curPair.closed) {
      if (isLib && isBackRow && !onCourt) {
        eligibleOpts.push(`<option value="${j}">#${j} [L] ${VolleyApp.esc(p.full_name)} — Libero (Bebas Kuota)</option>`);
      }
      return;
    }

    // Normal player on court
    if (isLib) {
      if (isBackRow && !onCourt) {
        eligibleOpts.push(`<option value="${j}">#${j} [L] ${VolleyApp.esc(p.full_name)} — Libero (Bebas Kuota)</option>`);
      }
    } else if (!onCourt && !pr && usedSubs < 8) {
      eligibleOpts.push(`<option value="${j}">#${j} [${VolleyApp.esc(p.position)}] ${VolleyApp.esc(p.full_name)}</option>`);
    }
  });

  const submitBtn = document.querySelector('#es-sub-modal .btn-primary');
  if (submitBtn) submitBtn.disabled = (eligibleOpts.length === 0);

  document.getElementById('es-sub-title').textContent = `Substitusi ${code} — Zone ${ZONES_ROMAN[zone]} (Keluar: #${curNo || '-'})`;
  document.getElementById('es-sub-body').innerHTML = `
    <div style="background:#e6f5fd;border:1px solid #00A9E8;border-radius:8px;padding:8px 10px;font-size:11.5px;color:#0057A5;margin-bottom:10px;line-height:1.45;">
      <strong><i class="fa-solid fa-book"></i> Aturan Substitusi &amp; Libero:</strong><br>
      • Maksimum <strong>8x substitusi reguler / set</strong> (terpakai: <strong>${usedSubs}/8</strong>).<br>
      • Wajib berpasangan per set (cth: <strong>3→4→3</strong>, setelah itu keduanya terkunci di set ini).<br>
      • <strong>Libero</strong> hanya untuk baris belakang (Zone <strong>I, V, VI</strong>), tidak memotong kuota sub.
    </div>
    ${eligibleOpts.length
      ? `<div class="form-group">
           <label class="form-label">Pilih Pemain Masuk yang Tersedia</label>
           <select id="es-sub-in" class="form-control">${eligibleOpts.join('')}</select>
         </div>`
      : `<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:10px;font-size:12px;color:#991b1b;font-weight:700;text-align:center;">
           Tidak ada pemain yang tersedia / diizinkan untuk menggantikan #${VolleyApp.esc(curNo || '-')} di posisi ini.
         </div>`}`;
  VolleyApp.openModal('es-sub-modal');
}

async function submitSub() {
  const sel = document.getElementById('es-sub-in');
  if (!sel || !sel.value) return;
  await esAction('assign_zone', { side: subCtx.side, zone: subCtx.zone, player: sel.value });
  VolleyApp.closeModal('es-sub-modal');
}

function openMatchDataModal() {
  if (!esMatch) return;
  const m = esMatch.escorer.meta || {};
  const r = m.referees || {};
  const e = VolleyApp.esc;
  const refRow = (id, lbl, val, cid, cval) => `
    <div style="display:grid;grid-template-columns:1fr 78px;gap:6px;margin-bottom:6px;">
      <input id="${id}" class="form-control" placeholder="${lbl}" value="${e(val || '')}">
      <input id="${cid}" class="form-control" maxlength="3" style="text-transform:uppercase;text-align:center;" placeholder="INA" value="${e(cval || '')}">
    </div>`;
  document.getElementById('es-meta-body').innerHTML = `
    <div class="form-grid-2">
      <div>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">City</label><input id="md-city" class="form-control" value="${e(m.city || '')}"></div>
          <div class="form-group"><label class="form-label">Country Code</label><input id="md-cc" class="form-control" maxlength="3" style="text-transform:uppercase;" value="${e(m.country_code || 'INA')}"></div>
        </div>
        <div class="form-group"><label class="form-label">Hall / GOR</label><input id="md-hall" class="form-control" value="${e(m.hall || '')}"></div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Warna Jersey / Skor ${e(esMatch.team_a_code)} (A)</label>
            <select id="md-ja" class="form-control">
              ${buildJerseyOpts([esMatch.team_a_color, esMatch.team_a_color2, esMatch.team_a_color3], m.jersey_a || esMatch.team_a_color || 'RED')}
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Warna Jersey / Skor ${e(esMatch.team_b_code)} (B)</label>
            <select id="md-jb" class="form-control">
              ${buildJerseyOpts([esMatch.team_b_color, esMatch.team_b_color2, esMatch.team_b_color3], m.jersey_b || esMatch.team_b_color || 'BLUE')}
            </select>
          </div>
        </div>
        <div class="form-grid-3">
          <div class="form-group"><label class="form-label">Spectators</label><input id="md-spec" class="form-control" value="${e(m.spectators || '')}"></div>
          <div class="form-group"><label class="form-label">Temp (°C)</label><input id="md-temp" class="form-control" value="${e(m.temperature || '')}"></div>
          <div class="form-group"><label class="form-label">Humidity (%)</label><input id="md-hum" class="form-control" value="${e(m.humidity || '')}"></div>
        </div>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">Line Judge 1</label><input id="md-l1" class="form-control" value="${e(r.L1 || '')}"></div>
          <div class="form-group"><label class="form-label">Line Judge 2</label><input id="md-l2" class="form-control" value="${e(r.L2 || '')}"></div>
          <div class="form-group"><label class="form-label">Line Judge 3</label><input id="md-l3" class="form-control" value="${e(r.L3 || '')}"></div>
          <div class="form-group"><label class="form-label">Line Judge 4</label><input id="md-l4" class="form-control" value="${e(r.L4 || '')}"></div>
        </div>
        <div class="form-grid-2">
          <div class="form-group"><label class="form-label">TD (Technical Del.)</label><input id="md-td" class="form-control" value="${e(r.TD || '')}"></div>
          <div class="form-group"><label class="form-label">RD (Referee Del.)</label><input id="md-rd" class="form-control" value="${e(r.RD || '')}"></div>
        </div>
        <div class="form-group"><label class="form-label">Note</label><input id="md-note" class="form-control" value="${e(m.note || '')}"></div>
      </div>
      <div>
        <label class="form-label" style="display:flex;justify-content:space-between;"><span>Referees / Officials</span><span style="font-size:10px;color:#64748b;">Country</span></label>
        ${refRow('md-r1', '1st Referee (R1)', r.R1, 'md-r1c', r.R1_country || 'INA')}
        ${refRow('md-r2', '2nd Referee (R2)', r.R2, 'md-r2c', r.R2_country || 'INA')}
        ${refRow('md-rc', 'Challenge Ref (RC)', r.RC, 'md-rcc', r.RC_country)}
        ${refRow('md-r3', '3rd Referee (R3)', r.R3, 'md-r3c', r.R3_country)}
        ${refRow('md-sc', 'Scorer (SC)', r.SC, 'md-scc', r.SC_country || 'INA')}
        ${refRow('md-asc', 'Assistant Scorer (ASC)', r.ASC, 'md-ascc', r.ASC_country)}
      </div>
    </div>`;
  VolleyApp.openModal('es-meta-modal');
}

function buildJerseyOpts(teamColors, selected) {
  const base = ['RED','BLUE','GREEN','YELLOW','BLACK','WHITE','PURPLE','ORANGE','PINK','NAVY','MAROON','GREY'];
  const list = [];
  [...(teamColors || []), ...base].forEach(c => {
    const v = String(c || '').trim().toUpperCase();
    if (v && !list.includes(v)) list.push(v);
  });
  const sel = String(selected || '').trim().toUpperCase();
  return list.map(v => `<option value="${v}" ${v === sel ? 'selected' : ''}>${v}</option>`).join('');
}

async function saveMatchMeta() {
  await esAction('save_meta', {
    meta: {
      city: document.getElementById('md-city').value,
      country_code: document.getElementById('md-cc').value.toUpperCase(),
      hall: document.getElementById('md-hall').value,
      jersey_a: document.getElementById('md-ja').value,
      jersey_b: document.getElementById('md-jb').value,
      spectators: document.getElementById('md-spec').value,
      temperature: document.getElementById('md-temp').value,
      humidity: document.getElementById('md-hum').value,
      note: document.getElementById('md-note').value,
      referees: {
        R1: document.getElementById('md-r1').value, R1_country: document.getElementById('md-r1c').value.toUpperCase(),
        R2: document.getElementById('md-r2').value, R2_country: document.getElementById('md-r2c').value.toUpperCase(),
        RC: document.getElementById('md-rc').value, RC_country: document.getElementById('md-rcc').value.toUpperCase(),
        R3: document.getElementById('md-r3').value, R3_country: document.getElementById('md-r3c').value.toUpperCase(),
        SC: document.getElementById('md-sc').value, SC_country: document.getElementById('md-scc').value.toUpperCase(),
        ASC: document.getElementById('md-asc').value, ASC_country: document.getElementById('md-ascc').value.toUpperCase(),
        L1: document.getElementById('md-l1').value,
        L2: document.getElementById('md-l2').value,
        L3: document.getElementById('md-l3').value,
        L4: document.getElementById('md-l4').value,
        TD: document.getElementById('md-td').value,
        RD: document.getElementById('md-rd').value
      }
    }
  });
  VolleyApp.closeModal('es-meta-modal');
  VolleyApp.toast('Match Data tersimpan!', 'success');
}

function addSanction() {
  esAction('add_sanction', {
    side: document.getElementById('san-side').value,
    type: document.getElementById('san-type').value,
    player: document.getElementById('san-player').value,
    note: document.getElementById('san-note').value
  });
}
function deleteSanction(idx) { esAction('delete_sanction', { index: idx }); }
function saveRemarks() {
  esAction('save_remarks', { remarks: document.getElementById('es-remarks-txt').value });
  VolleyApp.toast('Remarks disimpan!', 'success');
}
function promptSignature(key, label) {
  const name = prompt(`Masukkan nama tanda tangan digital untuk ${label}:`);
  if (!name) return;
  const c = document.createElement('canvas'); c.width = 260; c.height = 60;
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, 260, 60);
  ctx.fillStyle = '#312783'; ctx.font = 'italic bold 26px Georgia, serif';
  ctx.fillText(name, 14, 40);
  esAction('save_signature', { sig_key: key, sig_data: c.toDataURL('image/png') });
}
function openActionListModal() {
  const acts = (esMatch?.escorer?.actions || []).slice().reverse();
  document.getElementById('es-actions-body').innerHTML = acts.length
    ? acts.map(a => `<div style="padding:6px 8px;border-bottom:1px solid #eef2f6;font-size:12px;"><strong>[${VolleyApp.esc(a.time)}]</strong> S${a.set} • ${VolleyApp.esc(a.text)}</div>`).join('')
    : '<div class="empty-state">Belum ada aksi tercatat.</div>';
  VolleyApp.openModal('es-actions-modal');
}

async function loadEscorerMatch(matchId) {
  if (!matchId) return;
  try {
    const res = await fetch(`${window.VOLLEY_BASE}/api/escorer.php?action=load&id=${matchId}&t=${Date.now()}`);
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    esMatch = json.data;
    esTab = 'SET-' + esMatch.current_set;
    const url = new URL(window.location.href);
    url.searchParams.set('match_id', matchId);
    window.history.replaceState({}, '', url.toString());
    renderEscorer();
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  }
}

async function initEscorer() {
  const res = await fetch(`${window.VOLLEY_BASE}/api/matches.php?action=list`);
  const json = await res.json();
  const list = json.data || [];
  const sel = document.getElementById('es-match-select');
  sel.innerHTML = list.map(m => `<option value="${m.id}">#${m.match_no} ${VolleyApp.esc(m.team_a_code)} vs ${VolleyApp.esc(m.team_b_code)} (${VolleyApp.esc(m.round_name)})</option>`).join('');
  const pick = INITIAL_MATCH_ID || (list.find(m => m.status === 'live')?.id) || (list[0]?.id) || 0;
  if (pick) {
    sel.value = pick;
    loadEscorerMatch(pick);
  }
}

setInterval(() => {
  const el = document.getElementById('es-match-clock');
  if (el && esMatch && esMatch.match_started_at && esMatch.status === 'live') {
    el.textContent = formatDuration(esMatch.match_started_at, null);
  }
}, 1000);

document.addEventListener('DOMContentLoaded', initEscorer);
</script>
</body>
</html>
