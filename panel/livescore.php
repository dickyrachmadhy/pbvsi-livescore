<?php
$pageTitle = 'Live Score Operator';
$activeNav = 'livescore';
require __DIR__ . '/includes/header.php';
$initialMatchId = (int)($_GET['match_id'] ?? 0);
?>

<!-- STEP 1: TOURNAMENT & SCHEDULE PICKER VIEW -->
<div id="op-list-view">
  <div class="page-head">
    <div>
      <h1 class="page-title"><i class="fa-solid fa-sliders" style="color:#0057A5;"></i> LIVE SCORE OPERATOR</h1>
      <p class="page-subtitle">Pilih turnamen dan klik <strong>Update Score</strong> pada jadwal pertandingan untuk mulai mengupdate skor ke publik.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <a href="<?= $basePrefix ?>/panel/escorer.php" class="btn btn-royal btn-sm"><i class="fa-solid fa-clipboard-list"></i> e-Scorer</a>
      <a href="<?= $basePrefix ?>/panel/sponsors.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-images"></i> Sponsor TV</a>
      <a href="<?= $basePrefix ?>/index.php" target="_blank" class="btn btn-primary btn-sm"><i class="fa-solid fa-globe"></i> Lihat Publik</a>
    </div>
  </div>

  <div class="card" style="padding:12px 14px;margin-bottom:14px;">
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <input type="text" id="op-search-input" class="filter-input" style="flex:1 1 180px;" placeholder="Cari turnamen, tim, atau babak..." oninput="renderTournamentScheduleList()">
      <select id="op-status-filter" class="filter-select" style="flex:0 1 160px;" onchange="renderTournamentScheduleList()">
        <option value="ALL">Semua Status</option>
        <option value="live">Sedang LIVE</option>
        <option value="scheduled">Terjadwal</option>
        <option value="finished">Selesai</option>
      </select>
    </div>
  </div>

  <div id="op-tournament-list">
    <div class="card"><div class="empty-state">Memuat daftar turnamen &amp; jadwal...</div></div>
  </div>
</div>

<!-- STEP 2: ACTIVE LIVE SCORE OPERATOR CONSOLE -->
<div id="op-console-view" style="display:none;">
  <div class="page-head">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      <button type="button" class="btn btn-outline btn-sm" onclick="backToMatchList()"><i class="fa-solid fa-arrow-left"></i> Daftar Jadwal</button>
      <div>
        <h1 class="page-title" style="font-size:18px;"><i class="fa-solid fa-tower-broadcast" style="color:#00A9E8;"></i> UPDATE SCORE LIVE</h1>
        <p class="page-subtitle" id="op-active-meta">Semua perubahan otomatis tampil di Live Score Publik &amp; Layar TV.</p>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <a id="escorer-link" href="<?= $basePrefix ?>/panel/escorer.php" class="btn btn-royal btn-sm"><i class="fa-solid fa-clipboard-list"></i> e-Scorer</a>
      <a href="<?= $basePrefix ?>/panel/sponsors.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-images"></i> Sponsor TV</a>
      <a id="tv-board-link" href="<?= $basePrefix ?>/scoreboard.php" target="_blank" class="btn btn-primary btn-sm"><i class="fa-solid fa-tv"></i> Layar TV / OBS</a>
    </div>
  </div>

  <div id="operator-area"></div>

  <div class="card" style="background:#f2f9fe;border-color:#99D7F7;margin-top:14px;padding:10px 16px;">
    <div style="font-size:12px;color:#312783;">
      <strong><i class="fa-solid fa-keyboard" style="color:#0057A5;"></i> Pintasan Keyboard:</strong>
      <code>ArrowLeft</code> / <code>Q</code> = +1 Kiri &nbsp;|&nbsp;
      <code>ArrowRight</code> / <code>P</code> = +1 Kanan &nbsp;|&nbsp;
      <code>Z</code> = Undo &nbsp;|&nbsp;
      <code>S</code> = Swap Sisi
    </div>
  </div>
</div>

<script>
let allMatchesCache = [];
let activeMatch = null;
let actionBusy = false;
let sponsorLogos = [];
let opCollapsed = {};
const INITIAL_MATCH_ID = <?= $initialMatchId ?>;

// Operator Display Settings (gear menu)
const opCfg = {
  open: false,
  mode: 25,
  showSponsor: false,
  showLogo: true,
  showTimer: true,
  showHistory: true,
  showSetWon: true,
  showTO: true,
  showSUB: true,
  showVC: true
};

function volleyBallSvg(sizeClass = 'op-serve-ball') {
  return `<img class="${sizeClass}" src="${window.VOLLEY_BASE}/uploads/mikasaV200W.gif" alt="Volleyball" style="object-fit:contain;border-radius:50%;">`;
}

function toggleSettingsPopover() {
  opCfg.open = !opCfg.open;
  const el = document.getElementById('op-settings-popover');
  if (el) el.classList.toggle('open', opCfg.open);
}

function updateOpCfg(key, val) {
  opCfg[key] = val;
  renderOperatorBoard();
}

function toggleOpFullscreen() {
  const shell = document.getElementById('op-shell');
  if (!shell) return;
  if (!document.fullscreenElement) {
    shell.requestFullscreen().catch(() => {});
  } else {
    document.exitFullscreen().catch(() => {});
  }
}

function formatTimerText() {
  if (!activeMatch) return '00:00:00';
  const hasScore = (Number(activeMatch.live_score_a || 0) > 0 || Number(activeMatch.live_score_b || 0) > 0 || (activeMatch.set_scores && activeMatch.set_scores.length > 0));
  if (!activeMatch.match_started_at || !hasScore || activeMatch.status === 'scheduled') {
    return '00:00:00';
  }
  const startMs = new Date(String(activeMatch.match_started_at).replace(' ', 'T')).getTime();
  if (isNaN(startMs)) return '00:00:00';
  const endMs = (activeMatch.status === 'finished' && activeMatch.updated_at)
    ? new Date(String(activeMatch.updated_at).replace(' ', 'T')).getTime()
    : Date.now();
  const diff = Math.max(0, Math.floor(((isNaN(endMs) ? Date.now() : endMs) - startMs) / 1000));
  const hh = String(Math.floor(diff / 3600)).padStart(2, '0');
  const mm = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
  const ss = String(diff % 60).padStart(2, '0');
  return `${hh}:${mm}:${ss}`;
}

function renderOperatorBoard() {
  const box = document.getElementById('operator-area');
  if (!activeMatch) {
    box.innerHTML = '<div class="card"><div class="empty-state"><strong>Belum ada pertandingan dipilih</strong>Pilih pertandingan pada dropdown di atas.</div></div>';
    return;
  }

  const m = activeMatch;
  document.getElementById('tv-board-link').href = `${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}`;
  const escLink = document.getElementById('escorer-link');
  if (escLink) escLink.href = `${window.VOLLEY_BASE}/panel/escorer.php?match_id=${m.id}`;
  const { esc, mediaUrl } = VolleyApp;

  const sw = Number(m.swapped) === 1;
  const leftSide = sw ? 'B' : 'A';
  const rightSide = sw ? 'A' : 'B';

  const makeTeam = (side) => side === 'A'
    ? { side: 'A', name: m.team_a_name, code: m.team_a_code, logo: m.team_a_logo, score: m.live_score_a, sets: m.sets_won_a, to: m.timeouts_a || 0, sub: m.sub_a || 0, vc: m.vc_a || 0, foul: m.foul_a || 0 }
    : { side: 'B', name: m.team_b_name, code: m.team_b_code, logo: m.team_b_logo, score: m.live_score_b, sets: m.sets_won_b, to: m.timeouts_b || 0, sub: m.sub_b || 0, vc: m.vc_b || 0, foul: m.foul_b || 0 };

  const L = makeTeam(leftSide);
  const R = makeTeam(rightSide);
  const lServe = m.serving === L.side && m.status !== 'finished';
  const rServe = m.serving === R.side && m.status !== 'finished';

  const logoTag = (t) => {
    if (!opCfg.showLogo) return '';
    const url = mediaUrl(t.logo);
    if (url) return `<div class="op-logo-circle has-img"><img src="${esc(url)}" alt="${esc(t.code)}"></div>`;
    return `<div class="op-logo-circle">${esc((t.code || 'LOGO').slice(0, 4))}</div>`;
  };

  // Official FIVB/PBVSI rule: 25 pts (regular set), 15 pts (Rubber Set: Set 3 in BO3 / Set 5 in BO5), always win by 2 (Deuce!)
  const boNum = Number(m.best_of) === 5 ? 5 : 3;
  const isRubber = Number(m.current_set) >= boNum;
  const target = (m.rules && m.rules.target) ? Number(m.rules.target) : (isRubber ? 15 : 25);
  const winsNeeded = (boNum === 5) ? 3 : 2;
  const sA = Number(m.live_score_a || 0);
  const sB = Number(m.live_score_b || 0);
  const diff = Math.abs(sA - sB);
  const setComplete = Math.max(sA, sB) >= target && diff >= 2;
  const setWinnerSide = setComplete ? (sA > sB ? 'A' : 'B') : null;
  const setWinnerCode = setWinnerSide === 'A' ? m.team_a_code : (setWinnerSide === 'B' ? m.team_b_code : '');

  let alertLabel = '';
  let alertBg = '#00A9E8';
  let alertColor = '#fff';
  if (m.status === 'finished') {
    alertLabel = 'MATCH FINISHED';
    alertBg = '#312783';
  } else if (setComplete) {
    const winAfter = (setWinnerSide === 'A' ? Number(m.sets_won_a) : Number(m.sets_won_b)) + 1;
    alertLabel = winAfter >= winsNeeded
      ? `MATCH WON — ${setWinnerCode} (${sA}-${sB}) • KLIK SAVE SET!`
      : `SET ${m.current_set} SELESAI — ${setWinnerCode} MENANG (${sA}-${sB}) • KLIK SAVE SET!`;
    alertBg = '#16a34a';
  } else if (sA >= target - 1 && sB >= target - 1 && sA === sB) {
    alertLabel = `DEUCE (${sA}-${sB}) — WAJIB UNGGUL 2 POIN`;
    alertBg = '#dc2626';
  } else if (sA >= target - 1 && sA > sB) {
    const isMp = (Number(m.sets_won_a) + 1 >= winsNeeded);
    alertLabel = isMp ? `MATCH POINT — ${m.team_a_code}` : `SET POINT — ${m.team_a_code}`;
    alertBg = isMp ? '#facc15' : '#00A9E8';
    alertColor = isMp ? '#291F6C' : '#fff';
  } else if (sB >= target - 1 && sB > sA) {
    const isMp = (Number(m.sets_won_b) + 1 >= winsNeeded);
    alertLabel = isMp ? `MATCH POINT — ${m.team_b_code}` : `SET POINT — ${m.team_b_code}`;
    alertBg = isMp ? '#facc15' : '#00A9E8';
    alertColor = isMp ? '#291F6C' : '#fff';
  }

  // Bottom SET history cards follow tournament phase format: BO3 (3 sets) or BO5 (5 sets)
  const isBo5 = Number(m.best_of) === 5;
  const boLabel = isBo5 ? 'BO5' : 'BO3';
  const completed = (m.set_scores || []).map(s => ({ a: sw ? s.b : s.a, b: sw ? s.a : s.b }));
  const totalSlots = isBo5 ? 5 : 3;
  let histHtml = '';
  for (let i = 0; i < totalSlots; i++) {
    const sNo = i + 1;
    const isDone = Boolean(completed[i]);
    const isAct = m.status === 'live' && sNo === m.current_set && !isDone;
    const body = isDone ? `${completed[i].a} - ${completed[i].b}` : (isAct ? `${L.score} - ${R.score}` : '- - -');
    histHtml += `<div class="op-hist-card ${isDone ? 'done' : (isAct ? 'active' : '')}">
      <div class="op-hist-head">SET ${sNo}</div>
      <div class="op-hist-body">${body}</div>
    </div>`;
  }

  const isLocked = (m.status === 'finished');
  const statRow = (show, valL, valR, abbr, sub, addOp, subOp) => {
    if (!show) return '';
    return `<div class="op-ctrl-row">
      <div class="op-mini-pm-col">
        <button type="button" class="op-mini-pm" ${isLocked ? 'disabled style="opacity:0.35;cursor:not-allowed;"' : `onclick="sendLiveOp('${addOp}','${L.side}')"`}>+</button>
        <button type="button" class="op-mini-pm" ${isLocked ? 'disabled style="opacity:0.35;cursor:not-allowed;"' : `onclick="sendLiveOp('${subOp}','${L.side}')"`}>-</button>
      </div>
      <div class="op-ctrl-val">${valL}</div>
      <div class="op-ctrl-lbl"><strong>${abbr}</strong><small>${sub}</small></div>
      <div class="op-ctrl-val">${valR}</div>
      <div class="op-mini-pm-col">
        <button type="button" class="op-mini-pm" ${isLocked ? 'disabled style="opacity:0.35;cursor:not-allowed;"' : `onclick="sendLiveOp('${addOp}','${R.side}')"`}>+</button>
        <button type="button" class="op-mini-pm" ${isLocked ? 'disabled style="opacity:0.35;cursor:not-allowed;"' : `onclick="sendLiveOp('${subOp}','${R.side}')"`}>-</button>
      </div>
    </div>`;
  };

  const sponsorStrip = opCfg.showSponsor
    ? `<div class="op-sponsor-bar"><div class="op-sponsor-pill">${
        sponsorLogos.length
          ? sponsorLogos.map(s => `<img src="${esc(mediaUrl(s.logo))}" alt="${esc(s.name)}">`).join('')
          : '<span style="font-size:11.5px;font-weight:700;color:#4b5d8c;">SPONSORSHIP MODE — Upload logo di menu Sponsor TV</span>'
      }</div></div>`
    : '';

  const pinkCls = VolleyApp.isWomen(m.category) ? 'theme-pink' : '';
  box.innerHTML = `
    <div class="op-shell ${pinkCls}" id="op-shell">
      ${sponsorStrip}

      <!-- Gear Settings Popover -->
      <div class="op-settings-popover ${opCfg.open ? 'open' : ''}" id="op-settings-popover">
        <h4>Pengaturan Score</h4>
        <div style="margin-bottom:10px;">
          <div style="font-size:11px;color:#99D7F7;margin-bottom:4px;font-weight:700;">Mode Olahraga:</div>
          <select class="form-control" style="background:#312783;color:#fff;border-color:#99D7F7;padding:6px 8px;font-size:12px;" onchange="updateOpCfg('mode', Number(this.value))">
            <option value="25" ${opCfg.mode === 25 ? 'selected' : ''}>Volleyball (25 Poin)</option>
            <option value="15" ${opCfg.mode === 15 ? 'selected' : ''}>Volleyball Set Penentu (15 Poin)</option>
            <option value="21" ${opCfg.mode === 21 ? 'selected' : ''}>Beach / Mini Volley (21 Poin)</option>
          </select>
        </div>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showSponsor ? 'checked' : ''} onchange="updateOpCfg('showSponsor', this.checked)"> Sponsorship Mode</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showLogo ? 'checked' : ''} onchange="updateOpCfg('showLogo', this.checked)"> Logo Tim</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showTimer ? 'checked' : ''} onchange="updateOpCfg('showTimer', this.checked)"> Timer Atas</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showHistory ? 'checked' : ''} onchange="updateOpCfg('showHistory', this.checked)"> History Set Bawah</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showSetWon ? 'checked' : ''} onchange="updateOpCfg('showSetWon', this.checked)"> Panel Set Won</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showTO ? 'checked' : ''} onchange="updateOpCfg('showTO', this.checked)"> Panel Time-Out</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showSUB ? 'checked' : ''} onchange="updateOpCfg('showSUB', this.checked)"> Panel Substitution</label>
        <label class="op-settings-check"><input type="checkbox" ${opCfg.showVC ? 'checked' : ''} onchange="updateOpCfg('showVC', this.checked)"> Panel Video Challenge</label>
        <button type="button" class="btn btn-danger btn-sm" style="width:100%;margin-top:10px;" onclick="toggleSettingsPopover()">Tutup</button>
      </div>

      <!-- Header Row: Gear | Team A | Timer + BO Badge | Team B | Fullscreen -->
      <div class="op-header-row">
        <button type="button" class="op-icon-btn" onclick="toggleSettingsPopover()" title="Pengaturan Score"><i class="fa-solid fa-gear"></i></button>

        <div class="op-team-strip team-a ${lServe ? 'is-serving' : ''}" ${isLocked ? '' : `onclick="sendLiveOp('set_serve','${L.side}')" title="Klik untuk pindahkan serve ke ${esc(L.name)}" style="cursor:pointer;"`}>
          <span class="op-team-strip-name">${esc(L.name)}</span>
          ${logoTag(L)}
        </div>

        <div class="op-center-meta" style="display:flex;flex-direction:column;align-items:center;gap:4px;">
          <div class="op-timer-pill" id="op-live-timer" style="${opCfg.showTimer ? '' : 'visibility:hidden;'}">${formatTimerText()}</div>
          <div style="display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:center;">
            <span class="badge" style="background:${isBo5 ? '#312783' : '#0057A5'};color:#fff;font-size:11px;padding:3px 10px;letter-spacing:0.06em;">${boLabel} • ${isBo5 ? '3 Win Sets' : '2 Win Sets'}</span>
            <span class="badge" style="background:${isLocked ? '#334155' : (isRubber ? '#dc2626' : '#e6f5fd')};color:${isLocked || isRubber ? '#fff' : '#312783'};border:1px solid ${isLocked ? '#334155' : (isRubber ? '#dc2626' : '#99D7F7')};font-size:11px;padding:3px 9px;">${isLocked ? '<i class="fa-solid fa-lock"></i> SELESAI • TERKUNCI' : (isRubber ? 'RUBBER SET • TARGET 15' : 'SET ' + m.current_set + ' • TARGET 25')}</span>
          </div>
        </div>

        <div class="op-team-strip team-b ${rServe ? 'is-serving' : ''}" ${isLocked ? '' : `onclick="sendLiveOp('set_serve','${R.side}')" title="Klik untuk pindahkan serve ke ${esc(R.name)}" style="cursor:pointer;"`}>
          <span class="op-team-strip-name">${esc(R.name)}</span>
          ${logoTag(R)}
        </div>

        <button type="button" class="op-icon-btn" onclick="toggleOpFullscreen()" title="Fullscreen"><i class="fa-solid fa-expand"></i></button>
      </div>

      ${isLocked
        ? `<div style="text-align:center;margin:0 0 10px;padding:9px 14px;background:#fef2f2;border:1.5px solid #fca5a5;color:#991b1b;border-radius:10px;font-size:12.5px;font-weight:800;"><i class="fa-solid fa-lock"></i> PERTANDINGAN SUDAH SELESAI — SKOR TERKUNCI (READ-ONLY)</div>`
        : (alertLabel ? `<div style="text-align:center;margin:-4px 0 10px;"><span class="op-alert-pill" style="background:${alertBg};color:${alertColor};">${esc(alertLabel)}</span></div>` : '')}

      <!-- Main Score Stage -->
      <div class="op-stage-grid">
        <div class="op-score-panel side-a ${lServe ? 'is-serving' : ''}" ${isLocked ? 'style="cursor:not-allowed;opacity:0.92;"' : `onclick="sendLiveOp('score_add','${L.side}')" title="Klik untuk +1 poin ${esc(L.name)}"`}>
          ${lServe ? volleyBallSvg('op-serve-ball') : ''}
          <div class="op-score-digit">${L.score}</div>
          ${isLocked ? '' : `<button type="button" class="op-score-minus-corner left" onclick="event.stopPropagation();sendLiveOp('score_sub','${L.side}')" title="Kurangi 1 poin ${esc(L.name)}">-1</button>`}
        </div>

        <div class="op-center-card">
          ${opCfg.showSetWon ? `<div class="op-setwon-bar">${L.sets} - ${R.sets}<div style="font-size:10px;font-weight:800;letter-spacing:0.12em;opacity:0.9;margin-top:2px;">SETS WON • ${boLabel}</div></div>` : ''}
          ${statRow(opCfg.showTO, L.to, R.to, 'T-O', 'TIME-OUTS', 'to_add', 'to_sub')}
          ${statRow(opCfg.showSUB, L.sub, R.sub, 'SUB', 'SUBSTITUTIONS', 'sub_add', 'sub_sub')}
          ${statRow(opCfg.showVC, L.vc, R.vc, 'VC', 'VIDEO CHALLENGE', 'vc_add', 'vc_sub')}
        </div>

        <div class="op-score-panel side-b ${rServe ? 'is-serving' : ''}" ${isLocked ? 'style="cursor:not-allowed;opacity:0.92;"' : `onclick="sendLiveOp('score_add','${R.side}')" title="Klik untuk +1 poin ${esc(R.name)}"`}>
          <div class="op-score-digit">${R.score}</div>
          ${rServe ? volleyBallSvg('op-serve-ball') : ''}
          ${isLocked ? '' : `<button type="button" class="op-score-minus-corner right" onclick="event.stopPropagation();sendLiveOp('score_sub','${R.side}')" title="Kurangi 1 poin ${esc(R.name)}">-1</button>`}
        </div>
      </div>

      <!-- Bottom Row: SET History Strip -->
      <div class="op-set-cards-row" style="width:100%;margin-top:4px;${opCfg.showHistory ? '' : 'display:none;'}">${histHtml}</div>

      <!-- Operator Action Dock -->
      <div class="op-dock">
        ${isLocked
          ? `<button type="button" class="btn btn-outline btn-sm" onclick="backToMatchList()"><i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Jadwal</button>
             <a href="${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}" target="_blank" class="btn btn-primary btn-sm"><i class="fa-solid fa-tv"></i> Lihat Layar TV</a>`
          : `${m.status === 'scheduled' ? `<button type="button" class="btn btn-primary btn-sm" onclick="sendLiveOp('start_live')"><i class="fa-solid fa-play"></i> Start Live</button>` : ''}
             <button type="button" class="btn btn-warning btn-sm" onclick="sendLiveOp('undo')" title="Undo (Z)"><i class="fa-solid fa-rotate-left"></i></button>
             <button type="button" class="btn btn-success btn-sm" style="${setComplete ? 'box-shadow:0 0 0 3px rgba(22,163,74,0.4);transform:scale(1.04);' : ''}" onclick="confirmFinishSet()">
               <i class="fa-solid fa-floppy-disk"></i> ${setComplete ? `Save Set ${m.current_set} (${setWinnerCode} Menang)` : `Save Set ${m.current_set}`}
             </button>
             <button type="button" class="btn btn-outline btn-sm" onclick="sendLiveOp('swap')" title="Tukar Sisi (S)"><i class="fa-solid fa-right-left"></i></button>
             <button type="button" class="btn btn-danger btn-sm" onclick="confirmResetLive()" title="Reset Skor"><i class="fa-solid fa-arrows-rotate"></i></button>
             <button type="button" class="btn btn-royal btn-sm" onclick="confirmFinishMatch()"><i class="fa-solid fa-trophy"></i> Finish Match</button>`}
      </div>
    </div>
  `;
}

async function sendLiveOp(op, side = 'A', extra = {}) {
  if (!activeMatch || actionBusy) return;
  actionBusy = true;
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=live_action', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: activeMatch.id, op, side, ...extra })
    });
    const json = await res.json();
    if (!json.ok) {
      if (op === 'finish_set' && json.needs_confirm) {
        actionBusy = false;
        if (confirm(json.message + '\n\nTetap paksa simpan set ini (misal kasus khusus / walkover)?')) {
          return sendLiveOp('finish_set', side, { force: true });
        }
        return;
      }
      VolleyApp.toast(json.message || 'Gagal memproses aksi', 'error');
      return;
    }
    activeMatch = json.data;
    renderOperatorBoard();
    if (op === 'score_add' && activeMatch.rules && activeMatch.rules.is_deuce) {
      VolleyApp.toast(`DEUCE ${activeMatch.live_score_a}-${activeMatch.live_score_b}! Wajib unggul 2 poin.`, 'info');
    } else if (op === 'score_add' && activeMatch.rules && activeMatch.rules.set_complete) {
      const wCode = activeMatch.rules.set_winner === 'A' ? activeMatch.team_a_code : activeMatch.team_b_code;
      VolleyApp.toast(`Set ${activeMatch.current_set} selesai (${wCode} menang ${activeMatch.live_score_a}-${activeMatch.live_score_b}). Klik "Save Set"!`, 'success');
    } else if (op === 'finish_set' || op === 'finish_match') {
      VolleyApp.toast(op === 'finish_match' ? 'Pertandingan selesai & klasemen/bagan otomatis diperbarui!' : 'Set tersimpan!', 'success');
    } else if (op === 'undo' && json.message) {
      VolleyApp.toast(json.message, 'info');
    }
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  } finally {
    actionBusy = false;
  }
}

function confirmFinishSet() {
  if (!activeMatch) return;
  if (confirm(`Simpan Set ${activeMatch.current_set} dengan skor ${activeMatch.live_score_a} - ${activeMatch.live_score_b}?`)) {
    sendLiveOp('finish_set');
  }
}

function confirmFinishMatch() {
  if (!activeMatch) return;
  if (confirm('Akhiri pertandingan ini dan otomatis perbarui klasemen / bagan Knockout?')) {
    sendLiveOp('finish_match');
  }
}

function confirmResetLive() {
  if (!activeMatch) return;
  if (confirm('Reset seluruh skor, set, TO, SUB, dan VC pertandingan ini?')) {
    sendLiveOp('reset_live');
  }
}

function toggleOpTourney(tid) {
  opCollapsed[tid] = !opCollapsed[tid];
  renderTournamentScheduleList();
}

function renderTournamentScheduleList() {
  const { esc, renderLogo, statusBadge, formatDateTimeShort, isWomen } = VolleyApp;
  const box = document.getElementById('op-tournament-list');
  const q = (document.getElementById('op-search-input')?.value || '').trim().toLowerCase();
  const stFilter = document.getElementById('op-status-filter')?.value || 'ALL';

  // Group matches by tournament
  const groups = {};
  allMatchesCache.forEach(m => {
    if (stFilter !== 'ALL' && m.status !== stFilter) return;
    if (q) {
      const hay = `${m.tournament_name} ${m.team_a_name} ${m.team_b_name} ${m.team_a_code} ${m.team_b_code} ${m.round_name}`.toLowerCase();
      if (!hay.includes(q)) return;
    }
    if (!groups[m.tournament_id]) {
      groups[m.tournament_id] = {
        id: m.tournament_id,
        name: m.tournament_name,
        province: m.tournament_province || '',
        venue: m.tournament_venue || '',
        start_date: m.tournament_start || '',
        end_date: m.tournament_end || '',
        division: m.tournament_division || 'Man',
        logo: m.tournament_logo || '',
        matches: []
      };
    }
    groups[m.tournament_id].matches.push(m);
  });

  const groupArr = Object.values(groups);
  if (!groupArr.length) {
    box.innerHTML = `<div class="card"><div class="empty-state">
      <strong>Tidak ada turnamen atau jadwal ditemukan</strong>
      Buat turnamen &amp; fase jadwal di menu <a href="${window.VOLLEY_BASE}/panel/turnamen.php" style="color:#0057A5;font-weight:700;">Turnamen</a> atau ubah filter pencarian.
    </div></div>`;
    return;
  }

  box.innerHTML = groupArr.map(g => {
    const pink = isWomen(g.division);
    const isCol = Boolean(opCollapsed[g.id]);
    const liveCnt = g.matches.filter(x => x.status === 'live').length;

    const matchRows = g.matches.map(m => {
      const mPink = isWomen(m.category);
      const bo = Number(m.best_of) === 5 ? 'BO5' : 'BO3';
      const setChips = (m.set_scores || []).map(s => `<span class="ps-chip">${s.a}-${s.b}</span>`).join('');
      const aWin = m.status === 'finished' && Number(m.sets_won_a) > Number(m.sets_won_b);
      const bWin = m.status === 'finished' && Number(m.sets_won_b) > Number(m.sets_won_a);
      const scoreHtml = m.status === 'live'
        ? `<span class="ps-num live">${m.live_score_a}</span><span class="ps-sep">:</span><span class="ps-num live">${m.live_score_b}</span>`
        : `<span class="ps-num ${aWin ? 'win' : ''}">${m.sets_won_a}</span><span class="ps-sep">-</span><span class="ps-num ${bWin ? 'win' : ''}">${m.sets_won_b}</span>`;

      return `<div class="pub-sched-card ${mPink ? 'theme-pink' : ''}" style="margin:0;">
        <div class="pub-sched-head">
          <span>#${m.match_no} • ${esc(m.round_name)} (${bo}) • ${esc(m.category)} ${esc(m.division)}</span>
          ${statusBadge(m.status)}
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 10px 0;font-size:11px;color:#4b5d8c;font-weight:600;flex-wrap:wrap;">
          <span><i class="fa-regular fa-clock"></i> ${formatDateTimeShort(m.match_datetime)}</span>
          <span><i class="fa-solid fa-location-dot"></i> ${esc(m.venue || g.venue)}</span>
        </div>
        <div class="pub-sched-vs" style="padding:8px 10px 6px;">
          <div class="pub-sched-team left">
            <span class="pub-sched-name">${esc(m.team_a_name)}</span>
            ${renderLogo(m.team_a_logo, m.team_a_code, 30)}
          </div>
          <div class="pub-sched-score">${scoreHtml}</div>
          <div class="pub-sched-team right">
            ${renderLogo(m.team_b_logo, m.team_b_code, 30)}
            <span class="pub-sched-name">${esc(m.team_b_name)}</span>
          </div>
        </div>
        ${setChips ? `<div class="pub-sched-sets">${setChips}</div>` : ''}
        <div style="display:flex;gap:8px;padding:0 10px 10px;">
          ${m.status === 'finished'
            ? `<button type="button" class="btn btn-outline btn-sm" style="flex:1;background:#f1f5f9;color:#475569;border-color:#cbd5e1;" onclick="openMatchOperator(${m.id})">
                 <i class="fa-solid fa-lock"></i> Terkunci (Lihat Hasil)
               </button>`
            : `<button type="button" class="btn ${m.status === 'live' ? 'btn-danger' : 'btn-primary'} btn-sm" style="flex:1;" onclick="openMatchOperator(${m.id})">
                 <i class="fa-solid fa-pen-to-square"></i> ${m.status === 'live' ? 'Lanjutkan Update Score' : 'Update Score'}
               </button>`}
          <a href="${window.VOLLEY_BASE}/scoreboard.php?match_id=${m.id}" target="_blank" class="btn btn-outline btn-sm" title="Buka Layar TV"><i class="fa-solid fa-tv"></i></a>
        </div>
      </div>`;
    }).join('');

    return `<div class="pub-tgroup-card ${pink ? 'theme-pink' : ''} ${isCol ? 'collapsed' : ''}" style="margin-bottom:16px;">
      <div class="pub-tgroup-head" onclick="toggleOpTourney(${g.id})">
        <div style="display:flex;align-items:center;gap:10px;min-width:0;">
          ${renderLogo(g.logo, g.name.slice(0, 3), 34)}
          <div style="min-width:0;">
            <div class="pub-tgroup-title">${esc(g.name)}</div>
            <div style="font-size:11px;opacity:0.88;">${esc(g.province)} • ${esc(g.venue)} • ${g.matches.length} Jadwal ${liveCnt > 0 ? `• <span style="color:#fde047;font-weight:800;">${liveCnt} LIVE</span>` : ''}</div>
          </div>
        </div>
        <span class="pub-tgroup-toggle">${isCol ? '+' : '−'}</span>
      </div>
      <div class="pub-tgroup-body" style="background:#f8fbfe;">
        ${matchRows}
      </div>
    </div>`;
  }).join('');
}

async function openMatchOperator(matchId) {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=detail&id=' + matchId + '&t=' + Date.now());
    const json = await res.json();
    if (!json.ok) throw new Error(json.message);
    activeMatch = json.data;
    document.getElementById('op-list-view').style.display = 'none';
    document.getElementById('op-console-view').style.display = 'block';
    document.getElementById('op-active-meta').textContent = `${activeMatch.tournament_name} • ${activeMatch.round_name} • Match #${activeMatch.match_no}`;

    const url = new URL(window.location.href);
    url.searchParams.set('match_id', matchId);
    window.history.replaceState({}, '', url.toString());

    renderOperatorBoard();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  }
}

function backToMatchList() {
  activeMatch = null;
  document.getElementById('op-console-view').style.display = 'none';
  document.getElementById('op-list-view').style.display = 'block';
  const url = new URL(window.location.href);
  url.searchParams.delete('match_id');
  window.history.replaceState({}, '', url.toString());
  loadMatchList();
}

async function loadMatchList() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/matches.php?action=list&t=' + Date.now());
    const json = await res.json();
    allMatchesCache = json.data || [];
    renderTournamentScheduleList();
  } catch (err) {
    VolleyApp.toast(err.message, 'error');
  }
}

document.addEventListener('keydown', (e) => {
  if (!activeMatch || activeMatch.status === 'finished' || ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;
  const sw = Number(activeMatch.swapped) === 1;
  const leftSide = sw ? 'B' : 'A';
  const rightSide = sw ? 'A' : 'B';
  if (e.key === 'ArrowLeft' || e.key.toLowerCase() === 'q') { e.preventDefault(); sendLiveOp('score_add', leftSide); }
  else if (e.key === 'ArrowRight' || e.key.toLowerCase() === 'p') { e.preventDefault(); sendLiveOp('score_add', rightSide); }
  else if (e.key.toLowerCase() === 'z') { e.preventDefault(); sendLiveOp('undo'); }
  else if (e.key.toLowerCase() === 's') { e.preventDefault(); sendLiveOp('swap'); }
});

setInterval(() => {
  const el = document.getElementById('op-live-timer');
  if (el && opCfg.showTimer) el.textContent = formatTimerText();
}, 1000);

async function loadSponsorsCache() {
  try {
    const res = await fetch(window.VOLLEY_BASE + '/api/public.php?type=sponsors&t=' + Date.now());
    const json = await res.json();
    sponsorLogos = json.sponsors || [];
  } catch (e) {}
}

document.addEventListener('DOMContentLoaded', () => {
  loadSponsorsCache();
  if (INITIAL_MATCH_ID > 0) {
    openMatchOperator(INITIAL_MATCH_ID);
  } else {
    loadMatchList();
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
